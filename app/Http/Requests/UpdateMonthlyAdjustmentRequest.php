<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMonthlyAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hourly_rate'    => ['required', 'numeric', 'min:0'],
            'extra_value'    => ['required', 'numeric', 'min:0'],
            'discount_value' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'hourly_rate.required'    => 'O valor por hora é obrigatório.',
            'hourly_rate.numeric'     => 'O valor por hora deve ser numérico.',
            'hourly_rate.min'         => 'O valor por hora não pode ser negativo.',
            'extra_value.required'    => 'O acréscimo é obrigatório.',
            'extra_value.numeric'     => 'O acréscimo deve ser numérico.',
            'extra_value.min'         => 'O acréscimo não pode ser negativo.',
            'discount_value.required' => 'O desconto é obrigatório.',
            'discount_value.numeric'  => 'O desconto deve ser numérico.',
            'discount_value.min'      => 'O desconto não pode ser negativo.',
        ];
    }
}
