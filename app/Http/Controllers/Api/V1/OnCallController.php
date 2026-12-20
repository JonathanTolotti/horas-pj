<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOnCallRequest;
use App\Http\Resources\Api\OnCallPeriodResource;
use App\Models\OnCallPeriod;
use App\Services\OnCallService;
use App\Services\TimeCalculatorService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OnCallController extends Controller
{
    public function __construct(
        private TimeCalculatorService $calculator,
        private OnCallService $onCall,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;
        $month  = $request->query('month', $this->calculator->getCurrentPeriod($userId));

        $periods = OnCallPeriod::forUser($userId)
            ->forMonth($month, $this->calculator->getCycleDay($userId))
            ->with('project')
            ->orderBy('start_datetime', 'desc')
            ->get();

        return OnCallPeriodResource::collection($periods);
    }

    public function store(StoreOnCallRequest $request): JsonResponse
    {
        $userId = $request->user()->id;
        $clientUuid = $request->validated('client_uuid');

        // Reenvio de um período que já chegou: devolve o existente
        if ($clientUuid && $existing = $this->findByClientUuid($userId, $clientUuid)) {
            return (new OnCallPeriodResource($existing))->response()->setStatusCode(200);
        }

        try {
            $period = $this->onCall->create($userId, $request->validated());
        } catch (UniqueConstraintViolationException $e) {
            // Duas requisições simultâneas com o mesmo client_uuid
            $existing = $clientUuid ? $this->findByClientUuid($userId, $clientUuid) : null;

            return (new OnCallPeriodResource($existing ?? throw $e))->response()->setStatusCode(200);
        }

        return (new OnCallPeriodResource($period))->response()->setStatusCode(201);
    }

    public function update(StoreOnCallRequest $request, int $id): OnCallPeriodResource
    {
        $period = OnCallPeriod::forUser($request->user()->id)->findOrFail($id);

        return new OnCallPeriodResource($this->onCall->update($period, $request->validated()));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        return $this->deletePeriod(OnCallPeriod::forUser($request->user()->id)->find($id));
    }

    /**
     * Para quando o app ainda não conhece o id do servidor.
     */
    public function destroyByClientUuid(Request $request, string $uuid): JsonResponse
    {
        return $this->deletePeriod($this->findByClientUuid($request->user()->id, $uuid));
    }

    private function deletePeriod(?OnCallPeriod $period): JsonResponse
    {
        if (! $period) {
            return response()->json(['message' => 'Período de sobreaviso não encontrado.'], 404);
        }

        $this->onCall->delete($period);

        return response()->json(['message' => 'Período de sobreaviso excluído com sucesso.']);
    }

    private function findByClientUuid(int $userId, string $uuid): ?OnCallPeriod
    {
        return OnCallPeriod::forUser($userId)->where('client_uuid', $uuid)->with('project')->first();
    }

    public function recalculate(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = $request->query('month', $this->calculator->getCurrentPeriod($userId));

        $count = $this->onCall->recalculate($userId, $month);

        return response()->json([
            'message' => 'Sobreaviso recalculado.',
            'data' => ['month' => $month, 'periods_updated' => $count],
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month  = $request->query('month', $this->calculator->getCurrentPeriod($userId));
        $stats  = $this->calculator->getOnCallStats($userId, $month);

        return response()->json([
            'data' => [
                'total_on_call_hours' => (float) $stats['total_on_call_hours'],
                'total_on_call_revenue' => (float) $stats['total_on_call_revenue'],
                'periods_count' => (int) $stats['periods_count'],
            ],
        ]);
    }
}
