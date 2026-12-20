<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublishApkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige admin
    }

    public function rules(): array
    {
        return [
            'upload_id' => ['required', 'uuid'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
            // Uma sessão aberta não basta para distribuir um app a todos os usuários
            'password' => ['required', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'upload_id.*' => 'Envio inválido. Recarregue a página e tente de novo.',
            'release_notes.max' => 'As novidades devem ter no máximo 2000 caracteres.',
            'password.required' => 'Confirme sua senha para publicar.',
            'password.current_password' => 'Senha incorreta.',
        ];
    }
}
