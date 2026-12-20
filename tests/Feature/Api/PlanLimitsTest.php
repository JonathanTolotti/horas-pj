<?php

use App\Models\Company;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user, ['projects:write', 'companies:write']);
});

dataset('recursos limitados', [
    'projetos' => ['/api/v1/projects', Project::class, []],
    'empresas' => ['/api/v1/companies', Company::class, ['cnpj' => '12.345.678/0001-90']],
]);

test('plano gratuito cria o primeiro e é bloqueado no segundo', function (string $url, string $model, array $extra) {
    $this->postJson($url, ['name' => 'Primeiro', ...$extra])
        ->assertCreated()
        ->assertJsonPath('data.active', true);

    $this->postJson($url, ['name' => 'Segundo', ...$extra])
        ->assertForbidden()
        ->assertJsonPath('error', 'premium_required');

    expect($model::forUser($this->user->id)->count())->toBe(1);
})->with('recursos limitados');

test('registros de outro usuário não contam para o limite', function (string $url, string $model, array $extra) {
    $model::create(['user_id' => User::factory()->create()->id, 'name' => 'De outro', 'active' => true, ...$extra]);

    $this->postJson($url, ['name' => 'Meu', ...$extra])->assertCreated();
})->with('recursos limitados');

test('plano gratuito continua podendo editar o registro existente', function (string $url, string $model, array $extra) {
    $record = $model::create(['user_id' => $this->user->id, 'name' => 'Antigo', 'active' => true, ...$extra]);

    $this->putJson("{$url}/{$record->id}", ['name' => 'Novo', ...$extra])->assertOk();

    expect($record->fresh()->name)->toBe('Novo');
})->with('recursos limitados');

test('premium cria sem limite', function (string $url, string $model, array $extra) {
    Subscription::create([
        'user_id' => $this->user->id, 'plan' => 'premium', 'status' => 'active',
        'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
    ]);

    $this->postJson($url, ['name' => 'Primeiro', ...$extra])->assertCreated();
    $this->postJson($url, ['name' => 'Segundo', ...$extra])->assertCreated();
})->with('recursos limitados');
