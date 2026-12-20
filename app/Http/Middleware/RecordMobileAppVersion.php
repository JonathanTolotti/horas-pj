<?php

namespace App\Http\Middleware;

use App\Models\AppVersion;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda no token (um por login do app) a plataforma e a versão em uso.
 * Só grava quando mudam. Headers ausentes ou inválidos são ignorados.
 */
class RecordMobileAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $platform = (string) $request->header('X-Platform');
        $version = (string) $request->header('X-App-Version');
        $token = $request->user()?->currentAccessToken();

        if (
            $token instanceof PersonalAccessToken
            && isset(AppVersion::PLATFORMS[$platform])
            && strlen($version) <= 30
            && preg_match('/^\d{1,4}\.\d{1,4}\.\d{1,4}([-+][0-9A-Za-z.+-]+)?$/D', $version)
        ) {
            $token->forceFill(['app_platform' => $platform, 'app_version' => $version]);

            if ($token->isDirty()) {
                $token->save();
            }
        }

        return $next($request);
    }
}
