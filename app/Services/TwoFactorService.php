<?php

namespace App\Services;

use App\Mail\TwoFactorCodeMail;
use App\Models\TwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Verificação em duas etapas por código enviado por e-mail.
 * Usado pelo login web (TwoFactorController) e pelo login do app (Api\V1\AuthController).
 */
class TwoFactorService
{
    public const MAX_ATTEMPTS = 3;
    public const LOCK_MINUTES = 10;
    public const CODE_TTL_MINUTES = 10;
    public const RESEND_COOLDOWN_SECONDS = 60;

    public function sendCode(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        TwoFactorCode::updateOrCreate(
            ['user_id' => $user->id],
            [
                'code'         => Hash::make($code),
                'expires_at'   => now()->addMinutes(self::CODE_TTL_MINUTES),
                'attempts'     => 0,
                'locked_until' => null,
            ]
        );

        Mail::to($user->email)->send(new TwoFactorCodeMail($user, $code));
    }

    /**
     * Envia um código, a menos que o usuário esteja bloqueado por tentativas erradas.
     */
    public function sendCodeUnlessLocked(User $user): void
    {
        $existing = TwoFactorCode::where('user_id', $user->id)->first();

        if (! $existing || ! $existing->isLocked()) {
            $this->sendCode($user);
        }
    }

    public function lockedUntil(User $user): ?\Carbon\Carbon
    {
        $record = TwoFactorCode::where('user_id', $user->id)->first();

        return ($record && $record->isLocked()) ? $record->locked_until : null;
    }

    /**
     * Confere o código. Retorna null se estiver correto (e consome o código)
     * ou a mensagem de erro para exibir ao usuário.
     */
    public function verify(User $user, string $code): ?string
    {
        $record = TwoFactorCode::where('user_id', $user->id)->first();

        if (! $record) {
            return 'Código não encontrado. Solicite um novo código.';
        }

        if ($record->isLocked()) {
            $remaining = (int) ceil(now()->diffInSeconds($record->locked_until) / 60);

            return "Muitas tentativas incorretas. Tente novamente em {$remaining} minuto(s).";
        }

        if ($record->isExpired()) {
            return 'Código expirado. Clique em "Reenviar código" para receber um novo.';
        }

        if (! Hash::check($code, $record->code)) {
            $record->increment('attempts');

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->update(['locked_until' => now()->addMinutes(self::LOCK_MINUTES)]);

                return 'Muitas tentativas incorretas. Acesso bloqueado por ' . self::LOCK_MINUTES . ' minutos.';
            }

            $remaining = self::MAX_ATTEMPTS - $record->attempts;

            return "Código incorreto. {$remaining} tentativa(s) restante(s).";
        }

        $record->delete();

        return null;
    }

    /**
     * Reenvia o código respeitando o bloqueio e o intervalo mínimo.
     * Retorna null se enviou ou a mensagem de erro.
     */
    public function resend(User $user): ?string
    {
        $record = TwoFactorCode::where('user_id', $user->id)->first();

        if ($record && $record->isLocked()) {
            $remaining = (int) ceil(now()->diffInSeconds($record->locked_until) / 60);

            return "Conta bloqueada. Aguarde {$remaining} minuto(s) para solicitar novo código.";
        }

        if ($record && $record->updated_at->diffInSeconds(now()) < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - (int) $record->updated_at->diffInSeconds(now());

            return "Aguarde {$wait} segundo(s) antes de solicitar um novo código.";
        }

        $this->sendCode($user);

        return null;
    }
}
