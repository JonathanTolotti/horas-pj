<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia a API para usuários com e-mail não confirmado (decisão D3 do app mobile).
 */
class EnsureEmailIsVerifiedApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'error' => 'email_unverified',
                'message' => 'Confirme seu e-mail para continuar.',
            ], 403);
        }

        return $next($request);
    }
}
