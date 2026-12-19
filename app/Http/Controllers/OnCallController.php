<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOnCallRequest;
use App\Models\OnCallPeriod;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Services\OnCallService;
use App\Services\TimeCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OnCallController extends Controller
{
    protected TimeCalculatorService $timeCalculator;

    public function __construct(TimeCalculatorService $timeCalculator)
    {
        $this->timeCalculator = $timeCalculator;
    }

    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $monthReference = $request->get('month', now()->format('Y-m'));

        $periods = OnCallPeriod::forUser($userId)
            ->forMonth($monthReference)
            ->with('project')
            ->orderBy('start_datetime', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'periods' => $periods,
        ]);
    }

    public function store(StoreOnCallRequest $request, OnCallService $onCallService): JsonResponse
    {
        $period = $onCallService->create(Auth::id(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Período de sobreaviso criado com sucesso.',
            'period' => $period,
        ]);
    }

    public function update(StoreOnCallRequest $request, OnCallPeriod $onCall, OnCallService $onCallService): JsonResponse
    {
        if ($onCall->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Não autorizado.'], 403);
        }

        $period = $onCallService->update($onCall, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Período de sobreaviso atualizado com sucesso.',
            'period' => $period,
        ]);
    }

    public function destroy(OnCallPeriod $onCall, OnCallService $onCallService): JsonResponse
    {
        if ($onCall->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Não autorizado.'], 403);
        }

        $onCallService->delete($onCall);

        return response()->json([
            'success' => true,
            'message' => 'Período de sobreaviso excluído com sucesso.',
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $monthReference = $request->get('month', now()->format('Y-m'));

        $stats = $this->timeCalculator->getOnCallStats($userId, $monthReference);

        return response()->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    public static function linkEntryToOnCallPeriod(TimeEntry $entry): void
    {
        $periods = OnCallPeriod::forUser($entry->user_id)
            ->where('start_datetime', '<=', $entry->date->format('Y-m-d') . ' 23:59:59')
            ->where('end_datetime', '>=', $entry->date->format('Y-m-d') . ' 00:00:00')
            ->get();

        // Normalizar o formato de hora (garantir que seja H:i)
        $startTime = substr($entry->start_time, 0, 5);
        $endTime = substr($entry->end_time, 0, 5);

        foreach ($periods as $period) {
            $overlapHours = $period->getOverlapHours(
                $entry->date->format('Y-m-d'),
                $startTime,
                $endTime
            );

            if ($overlapHours > 0) {
                $entry->on_call_period_id = $period->id;
                $entry->save();
                $period->recalculateHours();
                break;
            }
        }
    }

    public static function unlinkEntryFromOnCallPeriod(TimeEntry $entry): void
    {
        if ($entry->on_call_period_id) {
            $period = OnCallPeriod::find($entry->on_call_period_id);
            $entry->on_call_period_id = null;
            $entry->save();

            if ($period) {
                $period->recalculateHours();
            }
        }
    }

    public function recalculate(Request $request, OnCallService $onCallService): JsonResponse
    {
        $userId = Auth::id();
        $monthReference = $request->get('month', $this->timeCalculator->getCurrentPeriod($userId));

        $count = $onCallService->recalculate($userId, $monthReference);

        return response()->json([
            'success' => true,
            'message' => 'Períodos de sobreaviso recalculados com sucesso.',
            'periods_count' => $count,
        ]);
    }
}
