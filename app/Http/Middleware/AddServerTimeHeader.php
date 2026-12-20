<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Informa a hora do servidor, para o app detectar relógio do aparelho errado.
 */
class AddServerTimeHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Server-Time', now()->toIso8601String());

        return $response;
    }
}
