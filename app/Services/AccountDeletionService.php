<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Exclusão definitiva da conta (site e API).
 */
class AccountDeletionService
{
    public function delete(User $user): void
    {
        $userId = $user->id;

        DB::transaction(function () use ($user) {
            // Tabelas sem chave estrangeira para users: a cascata do banco não as alcança
            $user->tokens()->delete();

            DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            // Os demais dados saem por cascata; payment_logs fica sem vínculo (user_id nulo)
            $user->delete();
        });

        // Só depois do commit: se o banco falhar, a conta continua com os arquivos dela
        $this->deleteFiles($userId);
    }

    /**
     * A conta já foi excluída: uma falha aqui vai para o log e não vira erro para o usuário.
     */
    protected function deleteFiles(int $userId): void
    {
        $directories = [
            "invoices/{$userId}" => Storage::disk(),
            "company-docs/{$userId}" => Storage::disk('local'),
        ];

        foreach ($directories as $directory => $disk) {
            $error = null;

            try {
                $deleted = $disk->deleteDirectory($directory);
            } catch (Throwable $e) {
                $deleted = false;
                $error = $e->getMessage();
            }

            if (! $deleted) {
                Log::error('Arquivos de conta excluída não foram removidos', [
                    'directory' => $directory,
                    'error' => $error,
                ]);
            }
        }
    }
}
