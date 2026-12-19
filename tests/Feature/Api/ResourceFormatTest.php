<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 120.5, 'extra_value' => 10, 'discount_value' => 0,
    ]);
});

test('/me devolve o usuário no formato do app', function () {
    Sanctum::actingAs($this->user, []);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.plan', 'free')
        ->assertJsonPath('data.is_trial', false)
        ->assertJsonPath('data.trial_ends_at', null)
        ->assertJsonPath('data.features.on_call', false)
        ->assertJsonMissingPath('data.password');
});

test('configurações chegam com números e sem campos internos', function () {
    Sanctum::actingAs($this->user, ['settings:read']);

    $response = $this->getJson('/api/v1/settings')->assertOk()->assertJsonMissingPath('data.user_id');

    expect($response->json('data.hourly_rate'))->toBe(120.5)
        ->and($response->json('data.billing_cycle_day'))->toBe(1)
        ->and($response->json('data.auto_save_tracking'))->toBeFalse();
});

test('projetos chegam pelo resource', function () {
    Project::create([
        'user_id' => $this->user->id, 'name' => 'Alpha', 'active' => true, 'is_default' => true,
    ]);
    Sanctum::actingAs($this->user, ['projects:read']);

    $this->getJson('/api/v1/projects')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Alpha')
        ->assertJsonPath('data.0.is_default', true)
        ->assertJsonMissingPath('data.0.user_id');
});
