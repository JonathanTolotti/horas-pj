<?php

use App\Models\ActiveTracking;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(9, 0));

    $this->user = User::factory()->create();
    $this->settings = Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 100, 'extra_value' => 0, 'discount_value' => 0,
    ]);
    Sanctum::actingAs($this->user, ['tracking']);
});

test('status sem cronômetro ativo', function () {
    $this->getJson('/api/v1/tracking')
        ->assertOk()
        ->assertExactJson(['data' => ['active' => false]]);
});

test('iniciar grava data e hora de início e é idempotente', function () {
    $first = $this->postJson('/api/v1/tracking/start')
        ->assertCreated()
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.date', '2026-03-18')
        ->assertJsonPath('data.start_time', '09:00');

    $this->travel(5)->minutes();

    $this->postJson('/api/v1/tracking/start')
        ->assertOk()
        ->assertJsonPath('data.started_at', $first->json('data.started_at'));

    expect(ActiveTracking::count())->toBe(1);

    $this->getJson('/api/v1/tracking')
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.start_time', '09:00');
});

test('parar sem auto-save só encerra o cronômetro', function () {
    $this->postJson('/api/v1/tracking/start');
    $this->travel(90)->minutes();

    $this->postJson('/api/v1/tracking/stop')
        ->assertOk()
        ->assertJsonPath('data.end_time', '10:30')
        ->assertJsonPath('data.tracking.start_time', '09:00')
        ->assertJsonPath('data.auto_saved', false)
        ->assertJsonPath('data.entries', []);

    expect(ActiveTracking::count())->toBe(0)
        ->and(TimeEntry::count())->toBe(0);
});

test('parar com auto-save cria o lançamento com o projeto padrão', function () {
    $this->settings->update(['auto_save_tracking' => true]);
    $project = Project::create([
        'user_id' => $this->user->id, 'name' => 'Padrão', 'active' => true, 'is_default' => true,
        'default_description' => 'Desenvolvimento',
    ]);

    $this->postJson('/api/v1/tracking/start');
    $this->travel(2)->hours();

    $this->postJson('/api/v1/tracking/stop')
        ->assertOk()
        ->assertJsonPath('data.auto_saved', true)
        ->assertJsonPath('data.entries.0.project_id', $project->id)
        ->assertJsonPath('data.entries.0.description', 'Desenvolvimento')
        ->assertJsonPath('data.entries.0.end_time', '11:00');

    expect((float) TimeEntry::first()->hours)->toBe(2.0);
});

test('com save=false não cria lançamento mesmo com auto-save ligado', function () {
    $this->settings->update(['auto_save_tracking' => true]);

    $this->postJson('/api/v1/tracking/start');
    $this->travel(1)->hours();

    $this->postJson('/api/v1/tracking/stop', ['save' => false])
        ->assertOk()
        ->assertJsonPath('data.auto_saved', false);

    expect(TimeEntry::count())->toBe(0);
});

test('cronômetro que passa da meia-noite vira dois lançamentos no auto-save', function () {
    $this->settings->update(['auto_save_tracking' => true]);
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(23, 30));

    $this->postJson('/api/v1/tracking/start');
    $this->travelTo(now()->setDate(2026, 3, 19)->setTime(1, 0));

    $this->postJson('/api/v1/tracking/stop')
        ->assertOk()
        ->assertJsonPath('data.crossed_midnight', true)
        ->assertJsonCount(2, 'data.entries')
        ->assertJsonPath('data.entries.0.date', '2026-03-18')
        ->assertJsonPath('data.entries.0.start_time', '23:30')
        ->assertJsonPath('data.entries.0.end_time', '23:59')
        ->assertJsonPath('data.entries.1.date', '2026-03-19')
        ->assertJsonPath('data.entries.1.start_time', '00:00')
        ->assertJsonPath('data.entries.1.end_time', '01:00');
});

test('parar sem cronômetro ativo devolve 404', function () {
    $this->postJson('/api/v1/tracking/stop')->assertNotFound();
});

test('cronômetro da web continua salvando automaticamente', function () {
    $this->settings->update(['auto_save_tracking' => true]);

    $this->actingAs($this->user)->postJson('/tracking/start')->assertOk();
    $this->travel(1)->hours();

    $this->actingAs($this->user)->postJson('/tracking/stop')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('auto_saved', true)
        ->assertJsonPath('entry.start_time', '09:00')
        ->assertJsonPath('entry.end_time', '10:00');
});
