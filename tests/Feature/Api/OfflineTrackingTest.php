<?php

use App\Models\ActiveTracking;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(9, 0));

    $this->user = User::factory()->create();
    Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 100, 'extra_value' => 0, 'discount_value' => 0,
    ]);
    $this->uuid = (string) Str::uuid();
});

describe('cronômetro com horário do aparelho', function () {
    beforeEach(fn () => Sanctum::actingAs($this->user, ['tracking']));

    test('iniciar usa o started_at do aparelho no fuso do sistema', function () {
        // 02:30 UTC = 23:30 do dia anterior em São Paulo
        $this->postJson('/api/v1/tracking/start', [
            'client_uuid' => $this->uuid, 'started_at' => '2026-03-18T02:30:00.000Z',
        ])->assertCreated()
            ->assertJsonPath('data.client_uuid', $this->uuid)
            ->assertJsonPath('data.date', '2026-03-17')
            ->assertJsonPath('data.start_time', '23:30')
            ->assertJsonPath('data.started_at', '2026-03-17T23:30:00-03:00');
    });

    test('started_at fora dos limites é recusado', function (string $startedAt) {
        $this->postJson('/api/v1/tracking/start', ['started_at' => $startedAt])
            ->assertJsonValidationErrors('started_at');

        expect(ActiveTracking::count())->toBe(0);
    })->with([
        'futuro' => '2026-03-18T09:03:00-03:00',
        'mais de 7 dias' => '2026-03-11T08:59:00-03:00',
    ]);

    test('started_at dentro da tolerância de 2 minutos é aceito', function () {
        $this->postJson('/api/v1/tracking/start', ['started_at' => '2026-03-18T09:01:30-03:00'])->assertCreated();
    });

    test('mesmo client_uuid é idempotente e outro gera conflito', function () {
        $this->postJson('/api/v1/tracking/start', ['client_uuid' => $this->uuid])->assertCreated();
        $this->postJson('/api/v1/tracking/start', ['client_uuid' => $this->uuid])->assertOk();

        $this->postJson('/api/v1/tracking/start', ['client_uuid' => (string) Str::uuid()])
            ->assertConflict()
            ->assertJsonPath('error', 'tracking_conflict')
            ->assertJsonPath('active.client_uuid', $this->uuid);

        expect(ActiveTracking::sole()->client_uuid)->toBe($this->uuid);
    });

    test('parar usa o stopped_at do aparelho', function () {
        $this->postJson('/api/v1/tracking/start', ['started_at' => '2026-03-18T07:00:00-03:00']);

        $this->postJson('/api/v1/tracking/stop', ['stopped_at' => '2026-03-18T11:15:00Z', 'save' => false])
            ->assertOk()
            ->assertJsonPath('data.end_time', '08:15')
            ->assertJsonPath('data.stopped_at', '2026-03-18T08:15:00-03:00');

        expect(ActiveTracking::count())->toBe(0);
    });

    test('parada atrasada de outro cronômetro não encerra o atual', function () {
        $this->postJson('/api/v1/tracking/start', ['client_uuid' => $this->uuid]);

        $this->postJson('/api/v1/tracking/stop', ['client_uuid' => (string) Str::uuid(), 'save' => false])
            ->assertNotFound();
        expect(ActiveTracking::count())->toBe(1);

        $this->postJson('/api/v1/tracking/stop', ['client_uuid' => $this->uuid, 'save' => false])->assertOk();
        expect(ActiveTracking::count())->toBe(0);
    });

    test('stopped_at inválido é recusado e mantém o cronômetro', function (string $stoppedAt) {
        $this->postJson('/api/v1/tracking/start', ['started_at' => '2026-03-18T08:00:00-03:00']);

        $this->postJson('/api/v1/tracking/stop', ['stopped_at' => $stoppedAt, 'save' => false])
            ->assertJsonValidationErrors('stopped_at');

        expect(ActiveTracking::count())->toBe(1);
    })->with([
        'antes do início' => '2026-03-18T07:59:00-03:00',
        'futuro' => '2026-03-18T09:03:00-03:00',
    ]);
});

describe('X-Server-Time', function () {
    test('vai em respostas de sucesso', function () {
        Sanctum::actingAs($this->user, ['tracking']);

        $this->getJson('/api/v1/tracking')->assertHeader('X-Server-Time', '2026-03-18T09:00:00-03:00');
    });

    test('vai também nos erros de autenticação', function () {
        $this->getJson('/api/v1/tracking')
            ->assertUnauthorized()
            ->assertHeader('X-Server-Time', '2026-03-18T09:00:00-03:00');
    });
});
