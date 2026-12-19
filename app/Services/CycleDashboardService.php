<?php

namespace App\Services;

use App\Models\OnCallPeriod;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\Carbon;

/**
 * Monta os dados do painel do ciclo (Dashboard Beta).
 * Usado pela view web (TimeEntryController@beta) e pela API (GET /api/v1/dashboard).
 */
class CycleDashboardService
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    /**
     * Ciclos disponíveis para o usuário, do atual para trás (limitado pelo plano).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function availableMonths(User $user): array
    {
        $months = [];
        $limit = $user->getLimit('history_months') ?? 12;
        $cycleDay = $this->calculator->getCycleDay($user->id);
        $currentPeriod = $this->calculator->getCurrentPeriod($user->id);

        for ($i = 0; $i < $limit; $i++) {
            $periodValue = Carbon::parse($currentPeriod . '-01')->subMonths($i)->format('Y-m');
            $months[] = [
                'value' => $periodValue,
                'label' => $this->calculator->getPeriodLabel($periodValue, $cycleDay),
            ];
        }

        return $months;
    }

    /**
     * Retorna o ciclo pedido se ele estiver entre os disponíveis; senão, o ciclo atual.
     */
    public function resolveMonth(User $user, ?string $requested, ?array $months = null): string
    {
        $months ??= $this->availableMonths($user);

        if ($requested !== null && in_array($requested, array_column($months, 'value'), true)) {
            return $requested;
        }

        return $this->calculator->getCurrentPeriod($user->id);
    }

    /**
     * Todos os dados do painel para um ciclo.
     * As chaves seguem os nomes de variáveis da view dashboard-beta.
     */
    public function build(User $user, string $monthReference, ?array $months = null): array
    {
        $userId = $user->id;
        $months ??= $this->availableMonths($user);

        $cycleDay = $this->calculator->getCycleDay($userId);
        [$cycleStart, $cycleEnd] = $this->calculator->getPeriodDateRange($monthReference, $cycleDay);

        $entries = TimeEntry::forUser($userId)
            ->forMonth($monthReference, $cycleDay)
            ->with('project')
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $stats = $this->calculator->getMonthlyStats($userId, $monthReference);
        $settings = Setting::forUser($userId);
        $today = Carbon::today();

        // Horas por dia do ciclo (faixa de dias do topo)
        $hoursByDate = $entries->groupBy(fn ($e) => $e->date->format('Y-m-d'))
            ->map(fn ($day) => round((float) $day->sum('hours'), 2));

        $canUseOnCall = $user->canUseFeature('on_call');
        $onCallPeriods = OnCallPeriod::forUser($userId)
            ->forMonth($monthReference, $cycleDay)
            ->with('project')
            ->orderBy('start_datetime', 'desc')
            ->get();

        // Projeção do ciclo (mesma regra do Analytics, feature premium 'analytics')
        $canProject = $user->canUseFeature('analytics');
        $projection = $canProject ? $this->calculator->getCycleProjection($userId, $monthReference) : null;
        $projectedDates = $projection ? array_flip($projection['remaining_dates']) : [];

        $days = [];
        for ($d = $cycleStart->copy(); $d->lte($cycleEnd); $d->addDay()) {
            $key = $d->format('Y-m-d');
            $dayStart = $d->copy()->startOfDay();
            $dayEnd = $d->copy()->endOfDay();
            $days[] = [
                'projected' => isset($projectedDates[$key]),
                'on_call' => $onCallPeriods->contains(
                    fn ($p) => $p->start_datetime->lte($dayEnd) && $p->end_datetime->gt($dayStart)
                ),
                'key' => $key,
                'day' => $d->day,
                'weekday' => $d->isoFormat('ddd'),
                'label' => ucfirst($d->isoFormat('dddd, DD/MM')),
                'hours' => $hoursByDate[$key] ?? 0,
                'weekend' => $d->isWeekend(),
                'today' => $d->isSameDay($today),
                'future' => $d->gt($today),
            ];
        }

        $isCurrentCycle = $today->between($cycleStart, $cycleEnd);
        $workdaysLeft = 0;
        if ($isCurrentCycle) {
            for ($d = $today->copy()->addDay(); $d->lte($cycleEnd); $d->addDay()) {
                if (! $d->isWeekend()) {
                    $workdaysLeft++;
                }
            }
        }

        $currentLabel = collect($months)->firstWhere('value', $monthReference)['label']
            ?? $this->calculator->getPeriodLabel($monthReference, $cycleDay);

        return [
            'entriesByDay' => $entries->groupBy(fn ($e) => $e->date->format('Y-m-d')),
            'entriesCount' => $entries->count(),
            'days' => $days,
            'daysWorked' => $hoursByDate->filter(fn ($h) => $h > 0)->count(),
            'stats' => $stats,
            'currentMonth' => $monthReference,
            'currentLabel' => $currentLabel,
            'months' => $months,
            'cycleStart' => $cycleStart,
            'cycleEnd' => $cycleEnd,
            'isCurrentCycle' => $isCurrentCycle,
            'workdaysLeft' => $workdaysLeft,
            'projects' => Project::forUser($userId)->active()->orderBy('name')->get(),
            'defaultProjectId' => Project::getDefault($userId)?->id,
            'isPremium' => $user->isPremium(),
            'canUseOnCall' => $canUseOnCall,
            'canProject' => $canProject,
            'projection' => $projection,
            'todayHours' => (float) TimeEntry::forUser($userId)->whereDate('date', $today)->sum('hours'),
            'autoSaveTracking' => (bool) $settings->auto_save_tracking,
            'onCallPeriods' => $onCallPeriods,
            'standardDayPeriods' => $settings->standard_day_periods ?? [],
            'standardDayProjectId' => $settings->standard_day_project_id,
            'standardDayDescription' => $settings->standard_day_description ?? '',
        ];
    }
}
