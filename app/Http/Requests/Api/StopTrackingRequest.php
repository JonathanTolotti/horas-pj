<?php

namespace App\Http\Requests\Api;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StopTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'save' => ['sometimes', 'boolean'],
            'client_uuid' => ['nullable', 'uuid'],
            // A comparação com o início do cronômetro fica no TrackingService
            'stopped_at' => [
                'nullable', 'date',
                'before_or_equal:'.now()->addMinutes(2)->toIso8601String(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'save.boolean' => 'O campo "save" deve ser verdadeiro ou falso.',
            'client_uuid.uuid' => 'Identificador do cronômetro inválido.',
            'stopped_at.date' => 'Horário de término inválido.',
            'stopped_at.before_or_equal' => 'O horário de término não pode estar no futuro.',
        ];
    }

    public function stoppedAt(): ?Carbon
    {
        $value = $this->validated('stopped_at');

        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }
}
