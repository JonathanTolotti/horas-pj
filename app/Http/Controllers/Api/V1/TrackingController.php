<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\TimeEntryResource;
use App\Models\ActiveTracking;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(private TrackingService $tracking) {}

    public function status(Request $request): JsonResponse
    {
        $tracking = $this->tracking->current($request->user()->id);

        return response()->json(['data' => $this->present($tracking)]);
    }

    /**
     * Idempotente: se já houver um cronômetro rodando, devolve o existente (200).
     */
    public function start(Request $request): JsonResponse
    {
        ['tracking' => $tracking, 'created' => $created] = $this->tracking->start($request->user()->id);

        return response()->json(['data' => $this->present($tracking)], $created ? 201 : 200);
    }

    /**
     * Para o cronômetro. Com "save": false, apenas encerra (o app cria o lançamento).
     * Sem o parâmetro, aplica o auto-save das configurações, como a web.
     */
    public function stop(Request $request): JsonResponse
    {
        $request->validate(['save' => ['sometimes', 'boolean']]);

        $result = $this->tracking->stop($request->user()->id, null, $request->boolean('save', true));

        if (! $result) {
            return response()->json(['message' => 'Nenhum cronômetro ativo.'], 404);
        }

        return response()->json([
            'data' => [
                'end_time' => $result['end_time'],
                'stopped_at' => $result['stopped_at']->toIso8601String(),
                'tracking' => [
                    'date' => $result['date'],
                    'start_time' => $result['start_time'],
                    'started_at' => $result['started_at']->toIso8601String(),
                ],
                'crossed_midnight' => $result['crossed_midnight'],
                'auto_saved' => $result['auto_saved'],
                'entries' => TimeEntryResource::collection(collect($result['entries'])->each->load('project')),
            ],
        ]);
    }

    private function present(?ActiveTracking $tracking): array
    {
        if (! $tracking) {
            return ['active' => false];
        }

        return [
            'active' => true,
            'date' => $tracking->date->format('Y-m-d'),
            'start_time' => substr((string) $tracking->start_time, 0, 5),
            'started_at' => $tracking->started_at->toIso8601String(),
        ];
    }
}
