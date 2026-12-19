<?php

use App\Models\Project;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(10, 0));

    $this->user = User::factory()->create();
    $this->settings = Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 100, 'extra_value' => 0, 'discount_value' => 0,
    ]);
    Sanctum::actingAs($this->user, ['time-entries:read', 'time-entries:write']);
});

test('cria lançamento e devolve números como número', function () {
    $this->postJson('/api/v1/time-entries', [
        'date' => '2026-03-16', 'start_time' => '09:00', 'end_time' => '12:30', 'description' => 'Revisão',
    ])->assertCreated()
        ->assertJsonPath('data.hours', 3.5)
        ->assertJsonPath('data.start_time', '09:00')
        ->assertJsonPath('data.month_reference', '2026-03');
});

test('month_reference respeita o dia de início do ciclo', function () {
    $this->settings->update(['billing_cycle_day' => 15]);

    $this->postJson('/api/v1/time-entries', [
        'date' => '2026-03-10', 'start_time' => '09:00', 'end_time' => '10:00', 'description' => 'Antes do dia 15',
    ])->assertCreated()->assertJsonPath('data.month_reference', '2026-02');
});

test('recusa lançamento sobreposto', function () {
    TimeEntry::create([
        'user_id' => $this->user->id, 'date' => '2026-03-16', 'start_time' => '09:00', 'end_time' => '12:00',
        'hours' => 3, 'description' => 'Existente', 'month_reference' => '2026-03',
    ]);

    $this->postJson('/api/v1/time-entries', [
        'date' => '2026-03-16', 'start_time' => '11:00', 'end_time' => '13:00', 'description' => 'Sobreposto',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Já existe um lançamento neste horário.');

    expect(TimeEntry::count())->toBe(1);
});

test('não aceita projeto de outro usuário', function () {
    $other = Project::create(['user_id' => User::factory()->create()->id, 'name' => 'Alheio', 'active' => true]);

    $this->postJson('/api/v1/time-entries', [
        'date' => '2026-03-16', 'start_time' => '09:00', 'end_time' => '10:00', 'description' => 'X',
        'project_id' => $other->id,
    ])->assertStatus(422)->assertJsonValidationErrors('project_id');
});

test('listagem usa o ciclo atual por padrão', function () {
    $this->settings->update(['billing_cycle_day' => 15]);
    TimeEntry::create([
        'user_id' => $this->user->id, 'date' => '2026-03-16', 'start_time' => '09:00', 'end_time' => '10:00',
        'hours' => 1, 'description' => 'No ciclo atual', 'month_reference' => '2026-03',
    ]);
    TimeEntry::create([
        'user_id' => $this->user->id, 'date' => '2026-03-05', 'start_time' => '09:00', 'end_time' => '10:00',
        'hours' => 1, 'description' => 'No ciclo anterior', 'month_reference' => '2026-02',
    ]);

    $this->getJson('/api/v1/time-entries')
        ->assertOk()
        ->assertJsonPath('meta.month', '2026-03')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.description', 'No ciclo atual');
});

test('não exclui lançamento de outro usuário', function () {
    $entry = TimeEntry::create([
        'user_id' => User::factory()->create()->id, 'date' => '2026-03-16', 'start_time' => '09:00',
        'end_time' => '10:00', 'hours' => 1, 'description' => 'Alheio', 'month_reference' => '2026-03',
    ]);

    $this->deleteJson("/api/v1/time-entries/{$entry->id}")->assertNotFound();

    expect(TimeEntry::count())->toBe(1);
});
