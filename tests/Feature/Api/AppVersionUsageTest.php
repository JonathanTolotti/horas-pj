<?php

use App\Models\AppVersion;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

/** Cria um token já com versão registrada. */
function usedToken(User $user, string $version, string $platform = 'android', int $daysAgo = 0): void
{
    $user->createToken('mobile:Teste')->accessToken->forceFill([
        'app_platform' => $platform,
        'app_version' => $version,
        'last_used_at' => now()->subDays($daysAgo),
    ])->save();
}

describe('registro da versão', function () {
    test('grava no token a plataforma e a versão e acompanha a atualização', function () {
        $token = $this->user->createToken('mobile:Teste');
        $other = $this->user->createToken('mobile:Outro')->accessToken;

        foreach (['1.2.0', '1.3.0'] as $version) {
            $this->withToken($token->plainTextToken)
                ->getJson('/api/v1/me', ['X-Platform' => 'android', 'X-App-Version' => $version])
                ->assertOk();

            expect($token->accessToken->fresh())
                ->app_platform->toBe('android')
                ->app_version->toBe($version);

            $this->app['auth']->forgetGuards();
        }

        expect($other->fresh()->app_version)->toBeNull();
    });

    test('ignora headers ausentes ou inválidos sem recusar a requisição', function (array $headers) {
        $token = $this->user->createToken('integração');

        $this->withToken($token->plainTextToken)->getJson('/api/v1/me', $headers)->assertOk();

        expect($token->accessToken->fresh())
            ->app_platform->toBeNull()
            ->app_version->toBeNull();
    })->with([
        'sem headers' => [[]],
        'só a plataforma' => [['X-Platform' => 'android']],
        'plataforma desconhecida' => [['X-Platform' => 'web', 'X-App-Version' => '1.2.0']],
        'versão inválida' => [['X-Platform' => 'android', 'X-App-Version' => '1.2.0<script>']],
        'versão longa demais' => [['X-Platform' => 'android', 'X-App-Version' => '1.2.0-'.str_repeat('a', 40)]],
    ]);
});

describe('versões em uso', function () {
    test('conta usuários por versão, em ordem, só dos últimos 30 dias', function () {
        $other = User::factory()->create();
        usedToken($this->user, '1.9.0');
        usedToken($this->user, '1.10.0');
        usedToken($this->user, '1.10.0'); // mesmo usuário, outro aparelho
        usedToken($other, '1.10.0');
        usedToken($other, '1.1.0', daysAgo: 31);
        usedToken($other, '2.0.0', 'ios');

        $usage = AppVersion::inUse('android');

        expect($usage->pluck('app_version')->all())->toBe(['1.10.0', '1.9.0'])
            ->and($usage->pluck('users')->map(intval(...))->all())->toBe([2, 1]);
    });

    test('o painel mostra as versões e marca as bloqueadas', function () {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/app-versions')
            ->assertOk()->assertSee('Nenhum uso registrado.');

        AppVersion::create(['platform' => 'android', 'latest_version' => '1.10.0', 'min_version' => '1.10.0']);
        usedToken($this->user, '1.10.0');
        $this->get('/admin/app-versions')->assertOk()->assertDontSee('Bloqueada');

        usedToken($this->user, '1.9.0');
        $this->get('/admin/app-versions')->assertOk()->assertSee('1.9.0')->assertSee('Bloqueada');

        $this->get("/admin/users/{$this->user->id}")->assertOk()->assertSee('App 1.9.0 (Android)');
    });
});
