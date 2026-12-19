<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;

/**
 * Cria a conta de um novo usuário (web e app):
 * usuário + trial de 7 dias + evento Registered (dispara o e-mail de verificação).
 */
class RegisterUser
{
    /**
     * @param  array{name: string, email: string, phone: string, tax_id: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'tax_id' => $data['tax_id'],
            'password' => Hash::make($data['password']),
        ]);

        // Criar trial de 7 dias para novos usuários
        $user->createTrialSubscription();

        // Dispara evento Registered → envia e-mail de verificação automaticamente
        event(new Registered($user));

        return $user;
    }
}
