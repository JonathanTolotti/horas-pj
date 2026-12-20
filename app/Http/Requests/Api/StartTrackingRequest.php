<?php

namespace App\Http\Requests\Api;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StartTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_uuid' => ['nullable', 'uuid'],
            // Horário do aparelho: tolera 2 min de relógio adiantado e até 7 dias offline
            'started_at' => [
                'nullable', 'date',
                'before_or_equal:'.now()->addMinutes(2)->toIso8601String(),
                'after_or_equal:'.now()->subDays(7)->toIso8601String(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'client_uuid.uuid' => 'Identificador do cronômetro inválido.',
            'started_at.date' => 'Horário de início inválido.',
            'started_at.before_or_equal' => 'O horário de início não pode estar no futuro.',
            'started_at.after_or_equal' => 'O horário de início não pode ter mais de 7 dias.',
        ];
    }

    public function startedAt(): ?Carbon
    {
        $value = $this->validated('started_at');

        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }
}
