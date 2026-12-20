<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TrackingConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StartTrackingRequest;
use App\Http\Requests\Api\StopTrackingRequest;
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
     * Com "client_uuid" diferente do cronômetro ativo, responde 409 com o que está rodando.
     */
    public function start(StartTrackingRequest $request): JsonResponse
    {
        try {
            ['tracking' => $tracking, 'created' => $created] = $this->tracking->start(
                $request->user()->id,
                $request->startedAt(),
                $request->validated('client_uuid'),
            );
        } catch (TrackingConflictException $e) {
            return response()->json([
                'error' => 'tracking_conflict',
                'message' => $e->getMessage(),
                'active' => $this->present($e->active),
            ], 409);
        }

        return response()->json(['data' => $this->present($tracking)], $created ? 201 : 200);
    }

    /**
     * Para o cronômetro. Com "save": false, apenas encerra (o app cria o lançamento).
     * Sem o parâmetro, aplica o auto-save das configurações, como a web.
     * Com "client_uuid", só encerra o cronômetro correspondente (senão, 404).
     */
    public function stop(StopTrackingRequest $request): JsonResponse
    {
        $result = $this->tracking->stop(
            $request->user()->id,
            $request->stoppedAt(),
            $request->boolean('save', true),
            $request->validated('client_uuid'),
        );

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
            'client_uuid' => $tracking->client_uuid,
            'date' => $tracking->date->format('Y-m-d'),
            'start_time' => substr((string) $tracking->start_time, 0, 5),
            'started_at' => $tracking->started_at->toIso8601String(),
        ];
    }
}
