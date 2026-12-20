<?php

namespace App\Services;

use App\Models\OnCallPeriod;
use App\Models\Setting;
use App\Models\TimeEntry;
use Carbon\Carbon;

/**
 * Regras dos períodos de sobreaviso, compartilhadas entre a web e a API.
 */
class OnCallService
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    /**
     * Valor/hora padrão: o do sobreaviso nas configurações ou 1/3 do valor/hora normal.
     */
    public function defaultHourlyRate(int $userId): float
    {
        $settings = Setting::forUser($userId);

        return (float) ($settings->on_call_hourly_rate ?? ($settings->hourly_rate / 3));
    }

    /**
     * @param  array{start_datetime: string, end_datetime: string, project_id?: ?int, hourly_rate?: mixed, description?: ?string, client_uuid?: ?string}  $data
     */
    public function create(int $userId, array $data): OnCallPeriod
    {
        $start = Carbon::parse($data['start_datetime']);
        $end = Carbon::parse($data['end_datetime']);
        $totalHours = round($start->diffInSeconds($end) / 3600, 2);

        $period = OnCallPeriod::create([
            'user_id' => $userId,
            'client_uuid' => $data['client_uuid'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'start_datetime' => $start,
            'end_datetime' => $end,
            // Mesma regra da web: valor vazio ou zero usa o padrão
            'hourly_rate' => ! empty($data['hourly_rate'])
                ? $data['hourly_rate']
                : $this->defaultHourlyRate($userId),
            'total_hours' => $totalHours,
            'worked_hours' => 0,
            'on_call_hours' => $totalHours,
            'month_reference' => $start->format('Y-m'),
            'description' => $data['description'] ?? null,
        ]);

        // Vincular lançamentos existentes que estão dentro do período
        $this->linkExistingEntries($period);

        return $period->fresh('project');
    }

    /**
     * Sem valor/hora informado, mantém o atual.
     */
    public function update(OnCallPeriod $period, array $data): OnCallPeriod
    {
        $start = Carbon::parse($data['start_datetime']);
        $end = Carbon::parse($data['end_datetime']);

        // Desvincular lançamentos anteriores
        TimeEntry::where('on_call_period_id', $period->id)->update(['on_call_period_id' => null]);

        $period->update([
            'project_id' => $data['project_id'] ?? null,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'hourly_rate' => $this->filled($data['hourly_rate'] ?? null) ? $data['hourly_rate'] : $period->hourly_rate,
            'total_hours' => round($start->diffInSeconds($end) / 3600, 2),
            'month_reference' => $start->format('Y-m'),
            'description' => $data['description'] ?? null,
        ]);

        // Revincular lançamentos (recalcula horas trabalhadas e de sobreaviso)
        $this->linkExistingEntries($period);

        return $period->fresh('project');
    }

    public function delete(OnCallPeriod $period): void
    {
        TimeEntry::where('on_call_period_id', $period->id)->update(['on_call_period_id' => null]);

        $period->delete();
    }

    /**
     * Refaz os vínculos de todos os períodos do ciclo. Retorna quantos períodos foram recalculados.
     */
    public function recalculate(int $userId, string $monthReference): int
    {
        $periods = OnCallPeriod::forUser($userId)
            ->forMonth($monthReference, $this->calculator->getCycleDay($userId))
            ->get();

        foreach ($periods as $period) {
            TimeEntry::where('on_call_period_id', $period->id)->update(['on_call_period_id' => null]);
            $this->linkExistingEntries($period);
        }

        return $periods->count();
    }

    public function linkExistingEntries(OnCallPeriod $period): void
    {
        $entries = TimeEntry::forUser($period->user_id)
            ->whereBetween('date', [$period->start_datetime->format('Y-m-d'), $period->end_datetime->format('Y-m-d')])
            ->get();

        foreach ($entries as $entry) {
            $overlapHours = $period->getOverlapHours(
                $entry->date->format('Y-m-d'),
                substr($entry->start_time, 0, 5),
                substr($entry->end_time, 0, 5)
            );

            if ($overlapHours > 0 && $entry->on_call_period_id !== $period->id) {
                $entry->on_call_period_id = $period->id;
                $entry->save();
            }
        }

        $period->recalculateHours();
    }

    protected function filled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }
}
