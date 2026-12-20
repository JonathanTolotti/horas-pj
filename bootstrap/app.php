<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'premium'    => \App\Http\Middleware\EnsurePremium::class,
            'admin'      => \App\Http\Middleware\EnsureAdmin::class,
            'supervisor.access' => \App\Http\Middleware\EnsureSupervisorAccess::class,
            'two_factor' => \App\Http\Middleware\EnsureTwoFactorAuthenticated::class,
            'ability'    => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'abilities'  => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'verified.api' => \App\Http\Middleware\EnsureEmailIsVerifiedApi::class,
            'idempotency' => \App\Http\Middleware\Idempotency::class,
        ]);

        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureTwoFactorAuthenticated::class);

        // Primeiros do grupo: o header sai também nos erros (401, 429...) e a versão é
        // conferida antes da autenticação
        $middleware->prependToGroup('api', [
            \App\Http\Middleware\AddServerTimeHeader::class,
            \App\Http\Middleware\EnsureMobileAppVersion::class,
        ]);

        // Excluir webhook do CSRF
        $middleware->validateCsrfTokens(except: [
            'webhook/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->booted(function () {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // App mobile: login, 2FA e recuperação de senha (por IP)
        RateLimiter::for('mobile-auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // App mobile: cadastro sem reCAPTCHA, compensado por limite por IP
        RateLimiter::for('mobile-register', function (Request $request) {
            return Limit::perHour(3)->by($request->ip());
        });

        // App mobile: reenvio do e-mail de confirmação (1 por minuto por usuário)
        RateLimiter::for('mobile-verification', function (Request $request) {
            return Limit::perMinute(1)->by($request->user()?->id ?: $request->ip())
                ->response(fn () => response()->json([
                    'message' => 'Aguarde um minuto antes de pedir um novo e-mail de confirmação.',
                ], 429));
        });

        // Exclusão de conta: impede descobrir a senha por tentativas com um token vazado
        RateLimiter::for('account-deletion', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Muitas tentativas. Aguarde um minuto e tente novamente.',
                ], 429, $headers));
        });
    })
    ->create();
