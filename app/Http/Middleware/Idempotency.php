<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Escritas com o header Idempotency-Key: repetir a mesma chave devolve a resposta
 * guardada, sem executar de novo. Só respostas de sucesso são guardadas, para que uma
 * operação recusada (ex.: 422) possa ser corrigida e reenviada com a mesma chave.
 */
class Idempotency
{
    private const TTL_HOURS = 24;

    private const LOCK_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key || $request->isMethodSafe()) {
            return $next($request);
        }

        $cacheKey = 'idempotency:'.$request->user()->id.':'.hash('sha256', $key);
        $fingerprint = hash('sha256', $request->method().'|'.$request->getRequestUri().'|'.$request->getContent());

        $lock = Cache::lock($cacheKey.':lock', self::LOCK_SECONDS);

        if (! $lock->get()) {
            return response()->json([
                'message' => 'Esta operação ainda está sendo processada. Tente de novo em instantes.',
            ], 429, ['Retry-After' => 2]);
        }

        try {
            if ($stored = Cache::get($cacheKey)) {
                return $this->replay($stored, $fingerprint);
            }

            $response = $next($request);

            if ($response->isSuccessful()) {
                Cache::put($cacheKey, [
                    'fingerprint' => $fingerprint,
                    'status' => $response->getStatusCode(),
                    'content' => $response->getContent(),
                ], now()->addHours(self::TTL_HOURS));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    private function replay(array $stored, string $fingerprint): Response
    {
        if ($stored['fingerprint'] !== $fingerprint) {
            return response()->json([
                'message' => 'Esta operação já foi registrada com outros dados. Atualize a tela e tente de novo.',
            ], 422);
        }

        return JsonResponse::fromJsonString($stored['content'] ?: '{}', $stored['status'])
            ->header('Idempotency-Replayed', 'true');
    }
}
