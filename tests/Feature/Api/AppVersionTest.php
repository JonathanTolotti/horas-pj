<?php

use App\Models\AppVersion;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function appHeaders(string $version, string $platform = 'android'): array
{
    return ['X-Platform' => $platform, 'X-App-Version' => $version];
}

function appVersion(array $data = []): AppVersion
{
    return AppVersion::create([
        'platform' => 'android', 'latest_version' => '1.10.0', 'min_version' => '1.9.0',
        'store_url' => 'https://play.google.com/store/apps/details?id=x', ...$data,
    ]);
}

describe('GET /app/config', function () {
    test('é público e devolve a versão cadastrada', function () {
        config(['mobile.privacy_url' => 'https://horas.test/privacidade']);
        appVersion(['release_notes' => 'Novidades']);

        $this->getJson('/api/v1/app/config?platform=android')
            ->assertOk()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.latest_version', '1.10.0')
            ->assertJsonPath('data.min_version', '1.9.0')
            ->assertJsonPath('data.release_notes', 'Novidades')
            ->assertJsonPath('data.privacy_url', 'https://horas.test/privacidade')
            ->assertJsonStructure(['data' => ['store_url', 'terms_url', 'server_time']]);
    });

    test('sem cadastro usa os valores padrão', function () {
        $this->getJson('/api/v1/app/config?platform=ios')
            ->assertOk()
            ->assertJsonPath('data.latest_version', '1.0.0')
            ->assertJsonPath('data.min_version', '1.0.0');
    });

    test('plataforma inválida é recusada', function () {
        $this->getJson('/api/v1/app/config?platform=web')->assertJsonValidationErrors('platform');
        $this->getJson('/api/v1/app/config')->assertJsonValidationErrors('platform');
    });

    test('reflete a alteração na hora, sem esperar o cache', function () {
        $version = appVersion();
        $this->getJson('/api/v1/app/config?platform=android')->assertJsonPath('data.latest_version', '1.10.0');

        $version->update(['latest_version' => '1.11.0']);

        $this->getJson('/api/v1/app/config?platform=android')->assertJsonPath('data.latest_version', '1.11.0');
    });
});

describe('bloqueio de versões antigas', function () {
    beforeEach(function () {
        appVersion();
        $this->user = User::factory()->create();
    });

    test('abaixo da mínima recebe 426', function () {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/me', appHeaders('1.8.9'))
            ->assertStatus(426)
            ->assertJsonPath('error', 'update_required')
            ->assertJsonPath('min_version', '1.9.0')
            ->assertJsonPath('store_url', 'https://play.google.com/store/apps/details?id=x')
            ->assertHeader('X-Server-Time');
    });

    test('bloqueia antes do login', function () {
        $this->postJson('/api/v1/auth/login', [], appHeaders('1.0.0'))->assertStatus(426);
    });

    test('não bloqueia', function (string $version, ?string $platform) {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/me', $platform ? appHeaders($version, $platform) : [])->assertOk();
    })->with([
        'versão mínima' => ['1.9.0', 'android'],
        'comparação numérica (1.10 > 1.9)' => ['1.10.0', 'android'],
        'sufixo ignorado' => ['1.9.0-beta.1', 'android'],
        'outra plataforma' => ['1.0.0', 'ios'],
        'versão em formato desconhecido' => ['dev', 'android'],
        'integração sem os headers' => ['', null],
    ]);

    test('app/config e logout continuam liberados', function () {
        $this->getJson('/api/v1/app/config?platform=android', appHeaders('1.0.0'))->assertOk();

        $token = $this->user->createToken('mobile:teste')->plainTextToken;
        $this->postJson('/api/v1/auth/logout', [], [...appHeaders('1.0.0'), 'Authorization' => "Bearer {$token}"])
            ->assertNoContent();

        expect($this->user->tokens()->count())->toBe(0);
    });
});

describe('painel admin', function () {
    beforeEach(function () {
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->data = [
            'latest_version' => '1.3.0', 'min_version' => '1.1.0',
            'store_url' => 'https://apps.apple.com/app/id1', 'release_notes' => 'Melhorias',
        ];
    });

    test('admin vê a tela e atualiza a versão', function () {
        $this->actingAs($this->admin)->get('/admin/app-versions')
            ->assertOk()
            ->assertSee('Versões do app')
            ->assertSee('Ainda não cadastrada');

        $this->putJson('/admin/app-versions/ios', $this->data)->assertOk();
        $this->assertDatabaseHas('app_versions', ['platform' => 'ios', ...$this->data]);

        $this->putJson('/admin/app-versions/ios', [...$this->data, 'latest_version' => '1.4.0'])->assertOk();
        expect(AppVersion::sole()->latest_version)->toBe('1.4.0');

        $this->get('/admin/app-versions')->assertOk()->assertSee('1.4.0')->assertSee('Atualizado em');
    });

    test('dados inválidos são recusados', function (array $override, string $field) {
        $this->actingAs($this->admin)
            ->putJson('/admin/app-versions/ios', [...$this->data, ...$override])
            ->assertJsonValidationErrors($field);
    })->with([
        'formato' => [['latest_version' => '1.3'], 'latest_version'],
        'mínima maior que a atual' => [['min_version' => '1.10.0'], 'min_version'],
        'link sem https' => [['store_url' => 'http://loja.test'], 'store_url'],
    ]);

    test('usuário comum não acessa', function () {
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        $this->get('/admin/app-versions')->assertForbidden();
        $this->putJson('/admin/app-versions/ios', $this->data)->assertForbidden();
    });
});

describe('mobile:release', function () {
    test('registra a versão e mantém a mínima quando não informada', function () {
        appVersion(['release_notes' => 'Antigas']);

        $this->artisan('mobile:release android 1.11.0')->assertSuccessful();

        $version = AppVersion::sole();
        expect($version->latest_version)->toBe('1.11.0')
            ->and($version->min_version)->toBe('1.9.0')
            ->and($version->release_notes)->toBeNull();
    });

    test('aceita mínima e novidades', function () {
        $this->artisan('mobile:release', [
            'platform' => 'ios', 'release' => '1.3.0', '--min' => '1.1.0', '--notes' => 'Melhorias',
        ])->assertSuccessful();

        $this->assertDatabaseHas('app_versions', [
            'platform' => 'ios', 'latest_version' => '1.3.0', 'min_version' => '1.1.0', 'release_notes' => 'Melhorias',
        ]);
    });

    test('recusa dados inválidos', function (string $command) {
        $this->artisan($command)->assertFailed();

        expect(AppVersion::count())->toBe(0);
    })->with([
        'plataforma' => 'mobile:release web 1.0.0',
        'versão' => 'mobile:release ios 1.0',
        'mínima maior' => 'mobile:release ios 1.0.0 --min=2.0.0',
    ]);
});
