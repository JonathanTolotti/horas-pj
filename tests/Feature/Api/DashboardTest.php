<?php

use App\Models\OnCallPeriod;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\TimeEntry;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(10, 0));

    $this->user = User::factory()->create();
    Setting::create([
        'user_id' => $this->user->id,
        'hourly_rate' => 100,
        'extra_value' => 0,
        'discount_value' => 0,
    ]);
    $this->project = Project::create([
        'user_id' => $this->user->id, 'name' => 'Projeto Alpha', 'active' => true, 'is_default' => true,
    ]);
});

function makePremium(User $user): void
{
    Subscription::create([
        'user_id' => $user->id, 'plan' => 'premium', 'status' => 'active',
        'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
    ]);
}

test('devolve o painel do ciclo atual no formato do app', function () {
    makePremium($this->user);
    TimeEntry::create([
        'user_id' => $this->user->id, 'project_id' => $this->project->id, 'date' => '2026-03-16',
        'start_time' => '09:00', 'end_time' => '12:00', 'hours' => 3, 'description' => 'Revisão',
        'month_reference' => '2026-03',
    ]);
    Sanctum::actingAs($this->user, ['dashboard:read']);

    $response = $this->getJson('/api/v1/dashboard');

    $response->assertOk()
        ->assertJsonPath('data.current_month', '2026-03')
        ->assertJsonPath('data.current_label', 'Março de 2026')
        ->assertJsonPath('data.cycle_start', '2026-03-01')
        ->assertJsonPath('data.cycle_end', '2026-03-31')
        ->assertJsonPath('data.is_current_cycle', true)
        ->assertJsonPath('data.entries_count', 1)
        ->assertJsonPath('data.entries_by_day.0.date', '2026-03-16')
        ->assertJsonPath('data.entries_by_day.0.entries.0.start_time', '09:00')
        ->assertJsonPath('data.entries_by_day.0.entries.0.project_name', 'Projeto Alpha')
        ->assertJsonPath('data.permissions.can_project', true)
        ->assertJsonPath('data.default_project_id', $this->project->id)
        ->assertJsonStructure(['data' => [
            'months', 'days', 'stats' => ['total_hours', 'company_revenues', 'total_final_with_on_call'],
            'projection' => ['projected_total', 'remaining_dates'], 'standard_day', 'projects', 'on_call_periods',
        ]]);

    // Números chegam como número, não como string (o JSON não distingue 3 de 3.0)
    expect($response->json('data.stats.total_hours'))->toBe(3)
        ->and($response->json('data.stats.total_revenue'))->toBe(300)
        ->and($response->json('data.entries_by_day.0.entries.0.hours'))->toBe(3)
        ->and($response->json('data.days'))->toHaveCount(31);
});

test('usuário gratuito não recebe projeção nem sobreaviso e vê só 2 ciclos', function () {
    OnCallPeriod::create([
        'user_id' => $this->user->id, 'start_datetime' => '2026-03-14 18:00', 'end_datetime' => '2026-03-15 18:00',
        'hourly_rate' => 30, 'total_hours' => 24, 'worked_hours' => 0, 'on_call_hours' => 24, 'month_reference' => '2026-03',
    ]);
    Sanctum::actingAs($this->user, ['dashboard:read']);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.projection', null)
        ->assertJsonPath('data.on_call_periods', [])
        ->assertJsonPath('data.permissions.is_premium', false)
        ->assertJsonPath('data.permissions.can_use_on_call', false)
        ->assertJsonCount(2, 'data.months');
});

test('respeita o dia de início do ciclo', function () {
    Setting::where('user_id', $this->user->id)->update(['billing_cycle_day' => 15]);
    Sanctum::actingAs($this->user, ['dashboard:read']);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.current_month', '2026-03')
        ->assertJsonPath('data.current_label', '15/03 – 14/04/2026')
        ->assertJsonPath('data.cycle_start', '2026-03-15')
        ->assertJsonPath('data.cycle_end', '2026-04-14');
});

test('mês fora do histórico do plano cai no ciclo atual', function () {
    Sanctum::actingAs($this->user, ['dashboard:read']);

    $this->getJson('/api/v1/dashboard?month=2025-01')
        ->assertOk()
        ->assertJsonPath('data.current_month', '2026-03');

    $this->getJson('/api/v1/dashboard?month=2026-02')
        ->assertOk()
        ->assertJsonPath('data.current_month', '2026-02');
});

test('token sem a ability dashboard:read é recusado', function () {
    Sanctum::actingAs($this->user, ['time-entries:read']);

    $this->getJson('/api/v1/dashboard')->assertForbidden();
});

test('painel web Beta continua funcionando', function () {
    $this->actingAs($this->user)
        ->get('/dashboard/beta')
        ->assertOk()
        ->assertViewHas(['days', 'stats', 'entriesByDay', 'currentLabel']);
});
