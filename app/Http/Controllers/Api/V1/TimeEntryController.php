<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTimeEntryRequest;
use App\Http\Resources\Api\StatsResource;
use App\Http\Resources\Api\TimeEntryResource;
use App\Models\TimeEntry;
use App\Services\TimeCalculatorService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimeEntryController extends Controller
{
    public function __construct(private TimeCalculatorService $calculator) {}

    public function index(Request $request): JsonResponse
    {
        $user     = $request->user();
        $month    = $request->query('month', $this->calculator->getCurrentPeriod($user->id));
        $cycleDay = $this->calculator->getCycleDay($user->id);

        $entries = TimeEntry::forUser($user->id)
            ->forMonth($month, $cycleDay)
            ->with('project')
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate(50);

        return response()->json([
            'data' => TimeEntryResource::collection($entries->getCollection()),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page'    => $entries->lastPage(),
                'per_page'     => $entries->perPage(),
                'total'        => $entries->total(),
                'month'        => $month,
            ],
        ]);
    }

    public function store(StoreTimeEntryRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $clientUuid = $data['client_uuid'] ?? null;

        // Reenvio de um lançamento que já chegou: devolve o existente
        if ($clientUuid && $existing = $this->findByClientUuid($user->id, $clientUuid)) {
            return (new TimeEntryResource($existing))->response()->setStatusCode(200);
        }

        if ($this->calculator->hasOverlappingEntry($user->id, $data['date'], $data['start_time'], $data['end_time'])) {
            return response()->json([
                'message' => 'Já existe um lançamento neste horário.',
                'errors'  => ['start_time' => ['Já existe um lançamento neste horário.']],
            ], 422);
        }

        $hours = $this->calculator->calculateHours($data['start_time'], $data['end_time']);

        if ($hours <= 0) {
            return response()->json([
                'message' => 'O horário de término deve ser posterior ao de início.',
                'errors'  => ['end_time' => ['O horário de término deve ser posterior ao de início.']],
            ], 422);
        }

        $attributes = [
            'user_id'         => $user->id,
            'client_uuid'     => $clientUuid,
            'project_id'      => $data['project_id'] ?? null,
            'date'            => $data['date'],
            'start_time'      => $data['start_time'],
            'end_time'        => $data['end_time'],
            'hours'           => $hours,
            'description'     => $data['description'],
            // Ciclo da data, respeitando o dia de início do ciclo do usuário
            'month_reference' => $this->calculator->getPeriodForDate(
                Carbon::parse($data['date']),
                $this->calculator->getCycleDay($user->id)
            ),
        ];

        try {
            $entry = TimeEntry::create($attributes);
        } catch (UniqueConstraintViolationException $e) {
            // Duas requisições simultâneas com o mesmo client_uuid
            $existing = $clientUuid ? $this->findByClientUuid($user->id, $clientUuid) : null;

            return (new TimeEntryResource($existing ?? throw $e))->response()->setStatusCode(200);
        }

        // O vínculo com sobreaviso é feito pelo TimeEntryObserver
        return (new TimeEntryResource($entry->fresh('project')))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        return $this->deleteEntry(TimeEntry::forUser($request->user()->id)->find($id));
    }

    /**
     * Para quando o app ainda não conhece o id do servidor.
     */
    public function destroyByClientUuid(Request $request, string $uuid): JsonResponse
    {
        return $this->deleteEntry($this->findByClientUuid($request->user()->id, $uuid));
    }

    private function deleteEntry(?TimeEntry $entry): JsonResponse
    {
        if (! $entry) {
            return response()->json(['message' => 'Lançamento não encontrado.'], 404);
        }

        $entry->delete();

        return response()->json(['message' => 'Lançamento excluído com sucesso.']);
    }

    private function findByClientUuid(int $userId, string $uuid): ?TimeEntry
    {
        return TimeEntry::forUser($userId)->where('client_uuid', $uuid)->with('project')->first();
    }

    public function stats(Request $request): StatsResource
    {
        $user  = $request->user();
        $month = $request->query('month', $this->calculator->getCurrentPeriod($user->id));

        return new StatsResource($this->calculator->getMonthlyStats($user->id, $month));
    }
}
