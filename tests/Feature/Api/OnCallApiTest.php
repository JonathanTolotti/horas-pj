<?php

use App\Models\OnCallPeriod;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\TimeEntry;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(10, 0));

    $this->user = User::factory()->create();
    $this->settings = Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 90, 'extra_value' => 0, 'discount_value' => 0,
        'on_call_hourly_rate' => 40,
    ]);
    Subscription::create([
        'user_id' => $this->user->id, 'plan' => 'premium', 'status' => 'active',
        'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
    ]);
    Sanctum::actingAs($this->user, ['on-call:read', 'on-call:write', 'time-entries:write']);
});

test('usuário gratuito recebe premium_required', function () {
    $free = User::factory()->create();
    Sanctum::actingAs($free, ['on-call:read']);

    $this->getJson('/api/v1/on-call')
        ->assertForbidden()
        ->assertJsonPath('error', 'premium_required');
});

test('sem valor/hora usa o valor de sobreaviso das configurações', function () {
    $this->postJson('/api/v1/on-call', [
        'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-22 18:00',
    ])->assertCreated()
        ->assertJsonPath('data.hourly_rate', 40)
        ->assertJsonPath('data.total_hours', 48)
        ->assertJsonPath('data.on_call_hours', 48);
});

test('sem valor de sobreaviso nas configurações usa 1/3 do valor/hora', function () {
    $this->settings->update(['on_call_hourly_rate' => null]);

    $this->postJson('/api/v1/on-call', [
        'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-21 18:00',
    ])->assertCreated()->assertJsonPath('data.hourly_rate', 30);
});

test('vincula lançamentos que já existiam dentro do período', function () {
    TimeEntry::create([
        'user_id' => $this->user->id, 'date' => '2026-03-21', 'start_time' => '10:00', 'end_time' => '14:00',
        'hours' => 4, 'description' => 'Acionamento', 'month_reference' => '2026-03',
    ]);

    $this->postJson('/api/v1/on-call', [
        'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-22 18:00',
    ])->assertCreated()
        ->assertJsonPath('data.worked_hours', 4)
        ->assertJsonPath('data.on_call_hours', 44);
});

test('lista os períodos do ciclo respeitando o dia de início', function () {
    $this->settings->update(['billing_cycle_day' => 15]);
    OnCallPeriod::create([
        'user_id' => $this->user->id, 'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-21 18:00',
        'hourly_rate' => 40, 'total_hours' => 24, 'worked_hours' => 0, 'on_call_hours' => 24, 'month_reference' => '2026-03',
    ]);
    OnCallPeriod::create([
        'user_id' => $this->user->id, 'start_datetime' => '2026-03-05 18:00', 'end_datetime' => '2026-03-06 18:00',
        'hourly_rate' => 40, 'total_hours' => 24, 'worked_hours' => 0, 'on_call_hours' => 24, 'month_reference' => '2026-03',
    ]);

    $this->getJson('/api/v1/on-call')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.start_datetime', '2026-03-20T18:00:00-03:00');
});

test('recalcular devolve quantos períodos foram atualizados', function () {
    OnCallPeriod::create([
        'user_id' => $this->user->id, 'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-21 18:00',
        'hourly_rate' => 40, 'total_hours' => 24, 'worked_hours' => 0, 'on_call_hours' => 24, 'month_reference' => '2026-03',
    ]);

    $this->postJson('/api/v1/on-call/recalculate?month=2026-03')
        ->assertOk()
        ->assertJsonPath('data.periods_updated', 1);
});

test('não altera período de outro usuário', function () {
    $other = OnCallPeriod::create([
        'user_id' => User::factory()->create()->id, 'start_datetime' => '2026-03-20 18:00',
        'end_datetime' => '2026-03-21 18:00', 'hourly_rate' => 40, 'total_hours' => 24, 'worked_hours' => 0,
        'on_call_hours' => 24, 'month_reference' => '2026-03',
    ]);

    $this->putJson("/api/v1/on-call/{$other->id}", [
        'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-22 18:00',
    ])->assertNotFound();
});
