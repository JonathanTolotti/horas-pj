<?php

namespace App\Http\Controllers;

use App\Models\ActiveTracking;
use App\Services\TimeCalculatorService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}
    public function status(): JsonResponse
    {
        $tracking = ActiveTracking::getForUser(auth()->id());

        if (!$tracking) {
            return response()->json([
                'active' => false,
            ]);
        }

        return response()->json([
            'active' => true,
            'date' => $tracking->date->format('Y-m-d'),
            'start_time' => substr($tracking->start_time, 0, 5),
            'started_at' => $tracking->started_at->timestamp * 1000,
        ]);
    }

    public function start(): JsonResponse
    {
        $tracking = ActiveTracking::startForUser(auth()->id());

        return response()->json([
            'success' => true,
            'date' => $tracking->date->format('Y-m-d'),
            'start_time' => substr($tracking->start_time, 0, 5),
            'started_at' => $tracking->started_at->timestamp * 1000,
        ]);
    }

    public function stop(Request $request, TrackingService $trackingService): JsonResponse
    {
        $userId = auth()->id();
        $result = $trackingService->stop($userId);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhum tracking ativo.',
            ], 404);
        }

        $response = [
            'success' => true,
            'end_time' => $result['end_time'],
            'tracking' => [
                'date' => $result['date'],
                'start_time' => $result['start_time'],
                'started_at' => $result['started_at']->timestamp * 1000,
            ],
            'auto_saved' => $result['auto_saved'],
        ];

        if ($result['auto_saved']) {
            $entry = $result['entries'][0];
            $response['entry'] = [
                'id' => $entry->id,
                'date' => $entry->date->format('Y-m-d'),
                'date_formatted' => $entry->date->format('d/m/Y'),
                'start_time' => substr($entry->start_time, 0, 5),
                'end_time' => substr($entry->end_time, 0, 5),
                'hours' => $entry->hours,
                'description' => $entry->description,
                'project_id' => $entry->project_id,
                'project_name' => $result['project']?->name,
            ];
            $response['stats'] = $this->calculator->getMonthlyStats($userId, $result['month_reference']);
        }

        return response()->json($response);
    }
}
