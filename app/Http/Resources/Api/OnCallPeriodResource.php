<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\OnCallPeriod
 */
class OnCallPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'start_datetime' => $this->start_datetime->toIso8601String(),
            'end_datetime' => $this->end_datetime->toIso8601String(),
            'hourly_rate' => (float) $this->hourly_rate,
            'total_hours' => (float) $this->total_hours,
            'worked_hours' => (float) $this->worked_hours,
            'on_call_hours' => (float) $this->on_call_hours,
            'project_id' => $this->project_id,
            'project_name' => $this->project?->name,
            'description' => $this->description,
            'month_reference' => $this->month_reference,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
