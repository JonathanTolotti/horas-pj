<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Painel do ciclo para o app (formato DashboardPayload de .app/PLANEJAMENTO.md, seção 2.4).
 * Recebe o array de CycleDashboardService::build().
 *
 * @property array $resource
 */
class DashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $d = $this->resource;
        $projection = $d['projection'];

        return [
            'current_month' => $d['currentMonth'],
            'current_label' => $d['currentLabel'],
            'months' => array_values($d['months']),
            'cycle_start' => $d['cycleStart']->format('Y-m-d'),
            'cycle_end' => $d['cycleEnd']->format('Y-m-d'),
            'is_current_cycle' => (bool) $d['isCurrentCycle'],
            'workdays_left' => (int) $d['workdaysLeft'],
            'today_hours' => (float) $d['todayHours'],
            'days_worked' => (int) $d['daysWorked'],
            'entries_count' => (int) $d['entriesCount'],
            'stats' => new StatsResource($d['stats']),
            'days' => array_map(fn (array $day) => [
                'key' => $day['key'],
                'day' => $day['day'],
                'weekday' => $day['weekday'],
                'label' => $day['label'],
                'hours' => (float) $day['hours'],
                'weekend' => $day['weekend'],
                'today' => $day['today'],
                'future' => $day['future'],
                'projected' => $day['projected'],
                'on_call' => $day['on_call'],
            ], $d['days']),
            'entries_by_day' => $d['entriesByDay']
                ->map(fn ($entries, $date) => [
                    'date' => $date,
                    'total_hours' => round((float) $entries->sum('hours'), 2),
                    'entries' => TimeEntryResource::collection($entries),
                ])
                ->values(),
            'on_call_periods' => $d['canUseOnCall'] ? OnCallPeriodResource::collection($d['onCallPeriods']) : [],
            'projection' => $projection ? [
                'current_revenue' => (float) $projection['current_revenue'],
                'weekdays_worked' => (int) $projection['weekdays_worked'],
                'elapsed_weekdays' => (int) $projection['elapsed_weekdays'],
                'remaining_weekdays' => (int) $projection['remaining_weekdays'],
                'total_weekdays' => (int) $projection['total_weekdays'],
                'daily_average_revenue' => (float) $projection['daily_average_revenue'],
                'daily_average_hours' => (float) $projection['daily_average_hours'],
                'projected_total' => (float) $projection['projected_total'],
                'remaining_dates' => array_values($projection['remaining_dates']),
                'is_past' => (bool) $projection['is_past'],
            ] : null,
            'permissions' => [
                'is_premium' => (bool) $d['isPremium'],
                'can_use_on_call' => (bool) $d['canUseOnCall'],
                'can_project' => (bool) $d['canProject'],
            ],
            'standard_day' => [
                'periods' => array_values($d['standardDayPeriods'] ?? []),
                'project_id' => $d['standardDayProjectId'],
                'description' => $d['standardDayDescription'],
            ],
            'auto_save_tracking' => (bool) $d['autoSaveTracking'],
            'projects' => ProjectResource::collection($d['projects']),
            'default_project_id' => $d['defaultProjectId'],
        ];
    }
}
