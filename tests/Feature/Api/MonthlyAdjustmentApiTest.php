<?php

use App\Models\MonthlyAdjustment;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 100, 'extra_value' => 0, 'discount_value' => 0,
    ]);
    TimeEntry::create([
        'user_id' => $this->user->id, 'date' => '2026-03-16', 'start_time' => '09:00', 'end_time' => '11:00',
        'hours' => 2, 'description' => 'Trabalho', 'month_reference' => '2026-03',
    ]);
    Sanctum::actingAs($this->user, ['adjustments:write']);
});

test('salva os ajustes do ciclo e devolve o fechamento recalculado', function () {
    $this->putJson('/api/v1/monthly-adjustments/2026-03', [
        'hourly_rate' => 150, 'extra_value' => 50, 'discount_value' => 20,
    ])->assertOk()
        ->assertJsonPath('data.month', '2026-03')
        ->assertJsonPath('data.stats.hourly_rate', 150)
        ->assertJsonPath('data.stats.total_revenue', 300)
        ->assertJsonPath('data.stats.total_final', 330);

    expect(MonthlyAdjustment::where('month_reference', '2026-03')->count())->toBe(1);
});

test('valida os valores', function () {
    $this->putJson('/api/v1/monthly-adjustments/2026-03', ['hourly_rate' => -1])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['hourly_rate', 'extra_value', 'discount_value']);
});

test('mês em formato inválido não encontra a rota', function () {
    $this->putJson('/api/v1/monthly-adjustments/2026-13', [
        'hourly_rate' => 150, 'extra_value' => 0, 'discount_value' => 0,
    ])->assertNotFound();
});

test('exige a ability adjustments:write', function () {
    Sanctum::actingAs($this->user, ['time-entries:read']);

    $this->putJson('/api/v1/monthly-adjustments/2026-03', [
        'hourly_rate' => 150, 'extra_value' => 0, 'discount_value' => 0,
    ])->assertForbidden();
});
