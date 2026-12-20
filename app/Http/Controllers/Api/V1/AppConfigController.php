<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppConfigController extends Controller
{
    /**
     * Público: versão em produção e links do app.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', Rule::in(array_keys(AppVersion::PLATFORMS))],
        ], [
            'platform.required' => 'Informe a plataforma (ios ou android).',
            'platform.in' => 'Plataforma inválida. Use ios ou android.',
        ]);

        return response()->json(['data' => [
            ...AppVersion::cached($data['platform']),
            'privacy_url' => config('mobile.privacy_url'),
            'terms_url' => config('mobile.terms_url'),
            'server_time' => now()->toIso8601String(),
        ]]);
    }
}
