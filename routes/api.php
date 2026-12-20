<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MonthlyAdjustmentController;
use App\Http\Controllers\Api\V1\OnCallController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\TimeEntryController;
use App\Http\Controllers\Api\V1\TrackingController;
use App\Http\Middleware\EnsureMobileAppVersion;
use App\Http\Middleware\RecordMobileAppVersion;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Versão em produção e links do app (público; liberado para versões bloqueadas)
    Route::get('/app/config', AppConfigController::class)
        ->middleware('throttle:api')
        ->withoutMiddleware(EnsureMobileAppVersion::class);

    // ------------------------------------------------------------------
    // Autenticação do app mobile (público)
    // ------------------------------------------------------------------
    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:mobile-auth')->group(function () {
            Route::post('/login', [AuthController::class, 'login']);
            Route::post('/two-factor', [AuthController::class, 'twoFactor']);
            Route::post('/two-factor/resend', [AuthController::class, 'resendTwoFactor']);
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        });

        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:mobile-register');
    });

    Route::middleware(['auth:sanctum', 'throttle:api', RecordMobileAppVersion::class])->group(function () {

        // --------------------------------------------------------------
        // Liberado mesmo com e-mail não confirmado
        // --------------------------------------------------------------
        Route::get('/me', [MeController::class, 'show']);
        Route::delete('/me', [MeController::class, 'destroy'])
            ->middleware('throttle:account-deletion')
            ->withoutMiddleware(EnsureMobileAppVersion::class);
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->withoutMiddleware(EnsureMobileAppVersion::class);
        Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:mobile-verification');

        // --------------------------------------------------------------
        // Exige e-mail confirmado
        // --------------------------------------------------------------
        Route::middleware(['verified.api', 'idempotency'])->group(function () {

            // Painel do ciclo (Dashboard Beta)
            Route::get('/dashboard', [DashboardController::class, 'show'])->middleware('ability:dashboard:read');

            // Lançamentos de horas — leitura
            Route::middleware('ability:time-entries:read')->group(function () {
                Route::get('/time-entries', [TimeEntryController::class, 'index']);
                Route::get('/time-entries/stats', [TimeEntryController::class, 'stats']);
            });

            // Lançamentos de horas — escrita
            Route::middleware('ability:time-entries:write')->group(function () {
                Route::post('/time-entries', [TimeEntryController::class, 'store']);
                Route::delete('/time-entries/{id}', [TimeEntryController::class, 'destroy'])->whereNumber('id');
                Route::delete('/time-entries/by-client-uuid/{uuid}', [TimeEntryController::class, 'destroyByClientUuid'])->whereUuid('uuid');
            });

            // Ajustes do ciclo
            Route::put('/monthly-adjustments/{month}', [MonthlyAdjustmentController::class, 'update'])
                ->where('month', '\d{4}-(0[1-9]|1[0-2])')
                ->middleware('ability:adjustments:write');

            // Projetos — leitura
            Route::middleware('ability:projects:read')->group(function () {
                Route::get('/projects', [ProjectController::class, 'index']);
            });

            // Projetos — escrita
            Route::middleware('ability:projects:write')->group(function () {
                Route::post('/projects', [ProjectController::class, 'store']);
                Route::put('/projects/{id}', [ProjectController::class, 'update'])->whereNumber('id');
                Route::delete('/projects/{id}', [ProjectController::class, 'destroy'])->whereNumber('id');
            });

            // Empresas — leitura
            Route::middleware('ability:companies:read')->group(function () {
                Route::get('/companies', [CompanyController::class, 'index']);
                Route::get('/companies/{id}', [CompanyController::class, 'show'])->whereNumber('id');
            });

            // Empresas — escrita
            Route::middleware('ability:companies:write')->group(function () {
                Route::post('/companies', [CompanyController::class, 'store']);
                Route::put('/companies/{id}', [CompanyController::class, 'update'])->whereNumber('id');
                Route::delete('/companies/{id}', [CompanyController::class, 'destroy'])->whereNumber('id');
            });

            // Configurações — leitura
            Route::middleware('ability:settings:read')->group(function () {
                Route::get('/settings', [SettingsController::class, 'show']);
            });

            // Configurações — escrita
            Route::middleware('ability:settings:write')->group(function () {
                Route::put('/settings', [SettingsController::class, 'update']);
            });

            // Tracking
            Route::middleware('ability:tracking')->group(function () {
                Route::get('/tracking', [TrackingController::class, 'status']);
                Route::post('/tracking/start', [TrackingController::class, 'start']);
                Route::post('/tracking/stop', [TrackingController::class, 'stop']);
            });

            // Sobreaviso (Premium) — leitura
            Route::middleware(['premium:on_call', 'ability:on-call:read'])->group(function () {
                Route::get('/on-call', [OnCallController::class, 'index']);
                Route::get('/on-call/stats', [OnCallController::class, 'stats']);
            });

            // Sobreaviso (Premium) — escrita
            Route::middleware(['premium:on_call', 'ability:on-call:write'])->group(function () {
                Route::post('/on-call', [OnCallController::class, 'store']);
                Route::post('/on-call/recalculate', [OnCallController::class, 'recalculate']);
                Route::put('/on-call/{id}', [OnCallController::class, 'update'])->whereNumber('id');
                Route::delete('/on-call/{id}', [OnCallController::class, 'destroy'])->whereNumber('id');
                Route::delete('/on-call/by-client-uuid/{uuid}', [OnCallController::class, 'destroyByClientUuid'])->whereUuid('uuid');
            });
        });
    });
});
