<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['bail', 'required', 'string', 'current_password:sanctum'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Informe sua senha para excluir a conta.',
            'password.string' => 'Senha inválida.',
            'password.current_password' => 'Senha incorreta.',
        ];
    }
}
