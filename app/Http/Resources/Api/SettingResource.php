<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Setting
 */
class SettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nullableFloat = fn ($v) => $v === null ? null : (float) $v;

        return [
            'hourly_rate' => (float) $this->hourly_rate,
            'extra_value' => (float) $this->extra_value,
            'discount_value' => (float) $this->discount_value,
            'on_call_hourly_rate' => $nullableFloat($this->on_call_hourly_rate),
            'auto_save_tracking' => (bool) $this->auto_save_tracking,
            'billing_cycle_day' => (int) ($this->billing_cycle_day ?? 1),
            'standard_day_periods' => $this->standard_day_periods ?? [],
            'standard_day_project_id' => $this->standard_day_project_id,
            'standard_day_description' => $this->standard_day_description,
            'annual_revenue_limit' => $nullableFloat($this->annual_revenue_limit),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
