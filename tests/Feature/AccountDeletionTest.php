<?php

use App\Models\AppVersion;
use App\Models\Company;
use App\Models\PaymentLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('mobile:Teste', ['time-entries:read'])->plainTextToken;
});

function seedAccount(User $user): void
{
    Project::create(['user_id' => $user->id, 'name' => 'Projeto', 'active' => true]);
    Company::create(['user_id' => $user->id, 'name' => 'Empresa', 'cnpj' => '11222333000181', 'active' => true]);
    Storage::put("invoices/{$user->id}/pool/nota.xml", '<xml/>');
    Storage::put("invoices/{$user->id}/1/danfse/nota.pdf", 'pdf');
    Storage::put("company-docs/{$user->id}/contrato.pdf", 'pdf');
    DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);
    DB::table('sessions')->insert(['id' => "sessao-{$user->id}", 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
}

function expectAccountGone(User $user): void
{
    expect(User::find($user->id))->toBeNull();

    foreach (Schema::getTableListing(schemaQualified: false) as $table) {
        if (Schema::hasColumn($table, 'user_id')) {
            expect(DB::table($table)->where('user_id', $user->id)->count())->toBe(0, "Sobrou registro em {$table}");
        }
    }

    expect(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count())->toBe(0)
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0)
        ->and(Storage::allFiles("invoices/{$user->id}"))->toBe([])
        ->and(Storage::allFiles("company-docs/{$user->id}"))->toBe([]);
}

describe('DELETE /api/v1/me', function () {
    test('apaga a conta, os arquivos, os tokens e as sessões, sem tocar em outro usuário', function () {
        config(['session.driver' => 'database']);
        $other = User::factory()->create();
        $other->createToken('mobile:Outro');
        seedAccount($this->user);
        seedAccount($other);

        $this->withToken($this->token)
            ->deleteJson('/api/v1/me', ['password' => 'password'])
            ->assertNoContent();

        expectAccountGone($this->user);

        expect(User::find($other->id))->not->toBeNull()
            ->and($other->tokens()->count())->toBe(1)
            ->and(Project::where('user_id', $other->id)->count())->toBe(1)
            ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1)
            ->and(DB::table('password_reset_tokens')->where('email', $other->email)->count())->toBe(1);
        Storage::assertExists([
            "invoices/{$other->id}/pool/nota.xml",
            "company-docs/{$other->id}/contrato.pdf",
        ]);

        // O token deixa de valer
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->getJson('/api/v1/me')->assertUnauthorized();
    });

    test('exige a senha correta', function (array $body, string $message) {
        seedAccount($this->user);

        $this->withToken($this->token)
            ->deleteJson('/api/v1/me', $body)
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', $message);

        expect(User::find($this->user->id))->not->toBeNull()
            ->and($this->user->tokens()->count())->toBe(1);
        Storage::assertExists("invoices/{$this->user->id}/pool/nota.xml");
    })->with([
        'sem senha' => [[], 'Informe sua senha para excluir a conta.'],
        'senha errada' => [['password' => 'errada'], 'Senha incorreta.'],
    ]);

    test('exige autenticação', function () {
        $this->deleteJson('/api/v1/me', ['password' => 'password'])->assertUnauthorized();
    });

    test('limita as tentativas de senha', function () {
        foreach (range(1, 5) as $i) {
            $this->withToken($this->token)->deleteJson('/api/v1/me', ['password' => 'errada'])->assertUnprocessable();
        }

        $this->withToken($this->token)
            ->deleteJson('/api/v1/me', ['password' => 'password'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        expect(User::find($this->user->id))->not->toBeNull();
    });

    test('funciona com e-mail não confirmado e em versão bloqueada do app', function () {
        $this->user->forceFill(['email_verified_at' => null])->save();
        AppVersion::forPlatform('android')->fill(['min_version' => '2.0.0', 'latest_version' => '2.0.0'])->save();
        $headers = ['X-Platform' => 'android', 'X-App-Version' => '1.0.0'];

        $this->withToken($this->token)->getJson('/api/v1/me', $headers)->assertStatus(426);
        $this->withToken($this->token)
            ->deleteJson('/api/v1/me', ['password' => 'password'], $headers)
            ->assertNoContent();

        expect(User::find($this->user->id))->toBeNull();
    });

    test('mantém os registros de pagamento sem vínculo com o usuário', function () {
        $log = PaymentLog::logWebhook(['event' => 'billing.paid'], '127.0.0.1', $this->user->id);

        $this->withToken($this->token)->deleteJson('/api/v1/me', ['password' => 'password'])->assertNoContent();

        expect($log->fresh())->not->toBeNull()->user_id->toBeNull();
    });
});

test('a exclusão pelo site também apaga arquivos e tokens', function () {
    seedAccount($this->user);
    config(['session.driver' => 'database']);

    $this->actingAs($this->user)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expectAccountGone($this->user);
});

test('a página de exclusão é pública e tem link nas páginas legais', function () {
    $this->get('/excluir-conta')
        ->assertOk()
        ->assertSee('Como excluir sua conta')
        ->assertSee(route('profile.edit'))
        ->assertDontSee('Última atualização');

    $this->get('/privacidade')->assertSee(route('legal.delete-account'));
    $this->get('/termos')->assertSee(route('legal.delete-account'));
});
