<?php

namespace App\Http\Middleware;

use App\Models\AppVersion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recusa versões do app abaixo da mínima. Integrações por token não enviam
 * X-Platform/X-App-Version e não são bloqueadas.
 */
class EnsureMobileAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $platform = (string) $request->header('X-Platform');
        $version = (string) $request->header('X-App-Version');

        if (! isset(AppVersion::PLATFORMS[$platform]) || ! preg_match('/^\d+(\.\d+)*/', $version)) {
            return $next($request);
        }

        $current = AppVersion::cached($platform);

        if (AppVersion::isLower($version, $current['min_version'])) {
            return response()->json([
                'error' => 'update_required',
                'message' => 'Atualize o Horas PJ para continuar.',
                'min_version' => $current['min_version'],
                'store_url' => $current['store_url'],
            ], 426);
        }

        return $next($request);
    }
}
