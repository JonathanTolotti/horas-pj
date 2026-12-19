<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTimeEntryRequest;
use App\Models\Company;
use App\Models\Notice;
use App\Models\OnCallPeriod;
use App\Models\Project;
use App\Models\Setting;
use App\Models\SupervisorInvitation;
use App\Models\TimeEntry;
use App\Services\CycleDashboardService;
use App\Services\TimeCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimeEntryController extends Controller
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    public function index(Request $request): View
    {
        $defaultPeriod = $this->calculator->getCurrentPeriod(auth()->id());
        $monthReference = $request->session()->get('month_reference', $defaultPeriod);

        if ($request->has('month')) {
            $monthReference = $request->input('month');
            $request->session()->put('month_reference', $monthReference);
        }

        $cycleDay = $this->calculator->getCycleDay(auth()->id());

        // Query base para o mês
        $baseQuery = TimeEntry::forUser(auth()->id())
            ->forMonth($monthReference, $cycleDay)
            ->with('project')
            ->withCount('taskNotes')
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc');

        // Paginado para visualização por batidas
        $entries = (clone $baseQuery)->paginate(10);

        // Todos os registros para visualização por dia (sem paginação)
        $allEntries = (clone $baseQuery)->get();

        $stats = $this->calculator->getMonthlyStats(auth()->id(), $monthReference);
        $projects = Project::forUser(auth()->id())->active()->orderBy('name')->get();
        $companies = Company::forUser(auth()->id())->active()->orderBy('name')->get();
        $defaultProject = Project::getDefault(auth()->id());

        $user = auth()->user();
        $canViewByDay = $user->canUseFeature('view_by_day');
        $canUseOnCall = $user->canUseFeature('on_call');
        $entriesByDay = $canViewByDay ? $this->groupEntriesByDay($allEntries, $stats['hourly_rate']) : [];

        // Buscar períodos de sobreaviso
        $onCallPeriods = OnCallPeriod::forUser(auth()->id())
            ->forMonth($monthReference, $cycleDay)
            ->with('project')
            ->orderBy('start_datetime', 'desc')
            ->get();

        // Buscar avisos ativos
        $activeNotices = Notice::forUser(auth()->id())
            ->visible()
            ->orderBy('start_date')
            ->get();

        // Convites de supervisão pendentes
        $pendingInvitationsCount = 0;
        if ($user->isPremium()) {
            $pendingInvitationsCount = SupervisorInvitation::where('supervisor_id', auth()->id())
                ->where('status', 'pending')
                ->count();
        }

        $userSettings = Setting::forUser($user->id);

        return view('dashboard', [
            'entries' => $entries,
            'entriesByDay' => $entriesByDay,
            'stats' => $stats,
            'currentMonth' => $monthReference,
            'months' => $this->getAvailableMonths(),
            'projects' => $projects,
            'companies' => $companies,
            'defaultProjectId' => $defaultProject?->id,
            'canViewByDay' => $canViewByDay,
            'canUseOnCall' => $canUseOnCall,
            'isPremium' => $user->isPremium(),
            'subscriptionAlert' => $user->getSubscriptionAlert(),
            'onCallPeriods' => $onCallPeriods,
            'activeNotices' => $activeNotices,
            'pendingInvitationsCount' => $pendingInvitationsCount,
            'standardDayPeriods' => $userSettings->standard_day_periods ?? [],
            'standardDayProjectId' => $userSettings->standard_day_project_id,
            'standardDayDescription' => $userSettings->standard_day_description ?? '',
        ]);
    }

    /**
     * Painel novo (Beta): mesma base de dados do dashboard clássico,
     * organizado como uma folha de ponto do ciclo.
     */
    public function beta(Request $request, CycleDashboardService $dashboard): View
    {
        $user = auth()->user();
        $monthReference = $request->session()->get('month_reference', $this->calculator->getCurrentPeriod($user->id));

        $months = $dashboard->availableMonths($user);

        if ($request->has('month') && in_array($request->input('month'), array_column($months, 'value'), true)) {
            $monthReference = $request->input('month');
            $request->session()->put('month_reference', $monthReference);
        }

        return view('dashboard-beta', $dashboard->build($user, $monthReference, $months));
    }

    public function store(StoreTimeEntryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $date = Carbon::parse($validated['date']);

        if ($this->calculator->hasOverlappingEntry(
            auth()->id(),
            $validated['date'],
            $validated['start_time'],
            $validated['end_time']
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Já existe um lançamento neste horário.',
            ], 422);
        }

        $hours = $this->calculator->calculateHours(
            $validated['start_time'],
            $validated['end_time']
        );

        $cycleDay = (int) (\App\Models\Setting::forUser(auth()->id())->billing_cycle_day ?? 1);
        $monthRef = $this->calculator->getPeriodForDate($date, $cycleDay);

        $entry = TimeEntry::create([
            'user_id' => auth()->id(),
            'project_id' => $validated['project_id'] ?? null,
            'date' => $validated['date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'hours' => $hours,
            'description' => $validated['description'],
            'month_reference' => $monthRef,
        ]);

        // Vinculo com sobreaviso e feito automaticamente pelo TimeEntryObserver

        $entry->refresh();
        $entry->load('project');

        $stats = $this->calculator->getMonthlyStats(
            auth()->id(),
            $monthRef
        );

        return response()->json([
            'success' => true,
            'entry' => [
                'id' => $entry->id,
                'date' => $entry->date->format('Y-m-d'),
                'date_formatted' => $entry->date->format('d/m/Y'),
                'start_time' => substr($entry->start_time, 0, 5),
                'end_time' => substr($entry->end_time, 0, 5),
                'hours' => $entry->hours,
                'description' => $entry->description,
                'project_id' => $entry->project_id,
                'project_name' => $entry->project?->name,
            ],
            'stats' => $stats,
        ]);
    }

    public function destroy(TimeEntry $timeEntry): JsonResponse
    {
        if ($timeEntry->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Não autorizado.',
            ], 403);
        }

        $monthReference = $timeEntry->month_reference;

        // Desvinculo com sobreaviso e feito automaticamente pelo TimeEntryObserver
        $timeEntry->delete();

        $stats = $this->calculator->getMonthlyStats(auth()->id(), $monthReference);

        return response()->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $monthReference = $request->input('month', Carbon::now()->format('Y-m'));
        $stats = $this->calculator->getMonthlyStats(auth()->id(), $monthReference);

        return response()->json($stats);
    }

    protected function getAvailableMonths(): array
    {
        return app(CycleDashboardService::class)->availableMonths(auth()->user());
    }

    protected function groupEntriesByDay($entries, float $hourlyRate): array
    {
        return $entries->groupBy(fn($e) => $e->date->format('Y-m-d'))
            ->map(function ($dayEntries) use ($hourlyRate) {
                $totalHours = round((float) $dayEntries->sum('hours'), 2);
                $totalMinutes = (int) round($totalHours * 60);
                $totalValue = round(($totalMinutes / 60) * $hourlyRate, 2);

                return [
                    'date' => $dayEntries->first()->date,
                    'entries' => $dayEntries,
                    'total_hours' => $totalHours,
                    'total_value' => $totalValue,
                    'entries_count' => $dayEntries->count(),
                ];
            })
            ->toArray();
    }
}
