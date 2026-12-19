<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use App\Support\MobileAbilities;
use Illuminate\Auth\Notifications\ResetPassword;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'pj@example.com',
        'password' => bcrypt('segredo123'),
    ]);
});

describe('Login do app', function () {
    test('login correto devolve token com as abilities do app e o usuário', function () {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com',
            'password' => 'segredo123',
            'device_name' => 'iPhone 15 (ios)',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email', 'email_verified', 'is_premium', 'plan', 'features']]])
            ->assertJsonPath('data.user.email', 'pj@example.com')
            ->assertJsonPath('data.user.email_verified', true);

        $token = PersonalAccessToken::first();
        expect($token->name)->toBe('mobile:iPhone 15 (ios)')
            ->and($token->abilities)->toBe(MobileAbilities::ALL);
    });

    test('e-mail não diferencia maiúsculas', function () {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'PJ@Example.com',
            'password' => 'segredo123',
            'device_name' => 'Pixel',
        ])->assertOk();
    });

    test('senha errada devolve 422 com mensagem genérica', function () {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com',
            'password' => 'errada',
            'device_name' => 'Pixel',
        ])->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'E-mail ou senha inválidos.');

        expect(PersonalAccessToken::count())->toBe(0);
    });

    test('bloqueia depois de 5 tentativas erradas', function () {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'pj@example.com', 'password' => 'errada', 'device_name' => 'Pixel',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com', 'password' => 'segredo123', 'device_name' => 'Pixel',
        ])->assertStatus(429);
    });

    test('device_name é obrigatório', function () {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com', 'password' => 'segredo123',
        ])->assertStatus(422)->assertJsonValidationErrors('device_name');
    });
});

describe('Verificação em duas etapas', function () {
    beforeEach(function () {
        Mail::fake();
        $this->user->update(['two_factor_enabled' => true]);
    });

    test('login com 2FA devolve desafio e envia o código; o código correto libera o token', function () {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com', 'password' => 'segredo123', 'device_name' => 'Pixel',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonMissingPath('data.token');

        $code = null;
        Mail::assertSent(TwoFactorCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;
            return true;
        });

        expect(PersonalAccessToken::count())->toBe(0);

        $this->postJson('/api/v1/auth/two-factor', [
            'challenge' => $response->json('data.challenge'),
            'code' => $code,
        ])->assertOk()->assertJsonStructure(['data' => ['token', 'user']]);

        expect(PersonalAccessToken::first()->name)->toBe('mobile:Pixel');
    });

    test('código errado informa as tentativas restantes', function () {
        $challenge = $this->postJson('/api/v1/auth/login', [
            'email' => 'pj@example.com', 'password' => 'segredo123', 'device_name' => 'Pixel',
        ])->json('data.challenge');

        $this->postJson('/api/v1/auth/two-factor', ['challenge' => $challenge, 'code' => '000000'])
            ->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Código incorreto. 2 tentativa(s) restante(s).');
    });

    test('desafio inexistente é recusado', function () {
        $this->postJson('/api/v1/auth/two-factor', ['challenge' => 'nao-existe', 'code' => '123456'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('challenge');
    });
});

describe('Cadastro', function () {
    test('cria conta com trial, envia verificação e devolve token', function () {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Maria Souza',
            'email' => 'Maria@Example.com',
            'phone' => '(11) 99999-9999',
            'tax_id' => '12.345.678/0001-90',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'device_name' => 'Pixel',
            'accepted_terms' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'maria@example.com')
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonPath('data.user.is_trial', true)
            ->assertJsonPath('data.user.is_premium', true);

        $user = User::where('email', 'maria@example.com')->first();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    });

    test('exige aceite dos termos', function () {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Maria', 'email' => 'maria@example.com', 'phone' => '11999999999', 'tax_id' => '123',
            'password' => 'SenhaForte123!', 'password_confirmation' => 'SenhaForte123!', 'device_name' => 'Pixel',
        ])->assertStatus(422)->assertJsonValidationErrors('accepted_terms');
    });
});

describe('Senha, logout e verificação de e-mail', function () {
    test('esqueci a senha responde igual para e-mail existente e inexistente', function () {
        Notification::fake();

        $existing = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'pj@example.com'])->assertOk();
        $missing = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ninguem@example.com'])->assertOk();

        expect($existing->json('message'))->toBe($missing->json('message'));
        Notification::assertSentTo($this->user, ResetPassword::class);
    });

    test('logout revoga apenas o token atual', function () {
        $current = $this->user->createToken('mobile:A', MobileAbilities::ALL)->plainTextToken;
        $this->user->createToken('mobile:B', MobileAbilities::ALL);

        $this->withToken($current)->postJson('/api/v1/auth/logout')->assertNoContent();

        expect(PersonalAccessToken::pluck('name')->all())->toBe(['mobile:B']);
    });

    test('e-mail não confirmado acessa /me mas é bloqueado no restante da API', function () {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('mobile:A', MobileAbilities::ALL)->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email_verified', false);

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('error', 'email_unverified');
    });

    test('reenvia o e-mail de confirmação', function () {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('mobile:A', MobileAbilities::ALL)->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/email/verification-notification')->assertOk();

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    });
});
