<?php

namespace App\Http\Requests;

use App\Models\AppVersion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAppVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige admin
    }

    protected function prepareForValidation(): void
    {
        // Sem loja, a versão em produção do Android é a do APK publicado
        if ($this->route('platform') === 'android' && ! $this->store_url) {
            $this->merge(['latest_version' => $this->current()->latest_version]);
        }
    }

    private function current(): AppVersion
    {
        return AppVersion::forPlatform($this->route('platform'));
    }

    public function rules(): array
    {
        return [
            'latest_version' => ['required', 'string', 'regex:'.AppVersion::VERSION_REGEX],
            'min_version' => ['required', 'string', 'regex:'.AppVersion::VERSION_REGEX],
            'store_url' => ['nullable', 'url:https', 'max:255'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (AppVersion::isLower($this->latest_version, $this->min_version)) {
                $validator->errors()->add('min_version', 'A versão mínima não pode ser maior que a versão em produção.');

                return;
            }

            // Não bloquear usuários sem dar um link para atualizar
            $current = $this->current();
            if (AppVersion::isLower($current->min_version, $this->min_version) && ! $this->store_url && ! $current->apk_path) {
                $validator->errors()->add('min_version', 'Informe o link da loja ou publique um APK antes de exigir uma versão.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'latest_version.required' => 'Informe a versão em produção.',
            'latest_version.regex' => 'Use o formato 1.2.3 na versão em produção.',
            'min_version.required' => 'Informe a versão mínima.',
            'min_version.regex' => 'Use o formato 1.2.3 na versão mínima.',
            'store_url.url' => 'O link da loja deve começar com https://.',
            'store_url.max' => 'O link da loja deve ter no máximo 255 caracteres.',
            'release_notes.max' => 'As novidades devem ter no máximo 2000 caracteres.',
        ];
    }
}
