<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Estatísticas do ciclo (TimeCalculatorService::getMonthlyStats) com números como número.
 *
 * @property array $resource
 */
class StatsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $s = $this->resource;
        $f = fn (string $key) => (float) ($s[$key] ?? 0);

        return [
            'total_hours' => $f('total_hours'),
            'hourly_rate' => $f('hourly_rate'),
            'extra_value' => $f('extra_value'),
            'discount_value' => $f('discount_value'),
            'total_revenue' => $f('total_revenue'),
            'total_with_extra' => $f('total_with_extra'),
            'total_final' => $f('total_final'),
            'company_revenues' => collect($s['company_revenues'] ?? [])
                ->map(fn (array $c) => [
                    'id' => $c['id'],
                    'name' => $c['name'],
                    'cnpj' => $c['cnpj'] ?? null,
                    'revenue' => (float) $c['revenue'],
                ])
                ->values()
                ->all(),
            'unassigned_revenue' => $f('unassigned_revenue'),
            'on_call_hours' => $f('on_call_hours'),
            'on_call_revenue' => $f('on_call_revenue'),
            'total_final_with_on_call' => $f('total_final_with_on_call'),
        ];
    }
}
