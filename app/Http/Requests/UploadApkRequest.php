<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Uma parte do APK. O arquivo é enviado em partes pequenas para não depender do
 * limite de upload do servidor.
 */
class UploadApkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige admin
    }

    public function rules(): array
    {
        return [
            'upload_id' => ['required', 'uuid'],
            'offset' => ['required', 'integer', 'min:0'],
            'chunk' => ['required', 'file', 'max:1024'],
        ];
    }

    public function messages(): array
    {
        return [
            'chunk.*' => 'Não foi possível enviar o arquivo. Tente de novo.',
            'upload_id.*' => 'Envio inválido. Recarregue a página e tente de novo.',
            'offset.*' => 'Envio inválido. Recarregue a página e tente de novo.',
        ];
    }
}
