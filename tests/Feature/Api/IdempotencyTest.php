<?php

use App\Models\OnCallPeriod;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

const ABILITIES = ['time-entries:write', 'on-call:write', 'adjustments:write', 'tracking'];

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 3, 18)->setTime(10, 0));

    $this->user = User::factory()->create();
    Setting::create([
        'user_id' => $this->user->id, 'hourly_rate' => 90, 'extra_value' => 0, 'discount_value' => 0,
    ]);
    Subscription::create([
        'user_id' => $this->user->id, 'plan' => 'premium', 'status' => 'active',
        'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
    ]);
    Sanctum::actingAs($this->user, ABILITIES);

    $this->uuid = (string) Str::uuid();
    $this->entry = [
        'client_uuid' => $this->uuid, 'date' => '2026-03-18',
        'start_time' => '09:00', 'end_time' => '10:00', 'description' => 'Offline',
    ];
    $this->period = [
        'client_uuid' => $this->uuid,
        'start_datetime' => '2026-03-20 18:00', 'end_datetime' => '2026-03-22 18:00',
    ];
});

describe('client_uuid', function () {
    test('reenviar o lançamento devolve o existente sem duplicar', function () {
        $id = $this->postJson('/api/v1/time-entries', $this->entry)
            ->assertCreated()
            ->assertJsonPath('data.client_uuid', $this->uuid)
            ->json('data.id');

        $this->postJson('/api/v1/time-entries', $this->entry)
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        expect(TimeEntry::count())->toBe(1);
    });

    test('reenviar o sobreaviso devolve o existente sem duplicar', function () {
        $id = $this->postJson('/api/v1/on-call', $this->period)->assertCreated()->json('data.id');

        $this->postJson('/api/v1/on-call', $this->period)
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.client_uuid', $this->uuid);

        expect(OnCallPeriod::count())->toBe(1);
    });

    test('usuários diferentes podem usar o mesmo client_uuid', function () {
        $this->postJson('/api/v1/time-entries', $this->entry)->assertCreated();

        Sanctum::actingAs(User::factory()->create(), ABILITIES);
        $this->postJson('/api/v1/time-entries', $this->entry)->assertCreated();

        expect(TimeEntry::count())->toBe(2);
    });

    test('client_uuid inválido é recusado', function () {
        $this->postJson('/api/v1/time-entries', [...$this->entry, 'client_uuid' => 'abc'])
            ->assertJsonValidationErrors('client_uuid');
    });

    test('exclui pelo client_uuid e devolve 404 quando já foi excluído', function (string $path, string $payload) {
        $this->postJson($path, $this->{$payload})->assertCreated();

        $this->deleteJson("{$path}/by-client-uuid/{$this->uuid}")->assertOk();
        $this->deleteJson("{$path}/by-client-uuid/{$this->uuid}")->assertNotFound();
    })->with([
        'lançamento' => ['/api/v1/time-entries', 'entry'],
        'sobreaviso' => ['/api/v1/on-call', 'period'],
    ]);

    test('não exclui registro de outro usuário', function () {
        $this->postJson('/api/v1/time-entries', $this->entry)->assertCreated();

        Sanctum::actingAs(User::factory()->create(), ABILITIES);
        $this->deleteJson("/api/v1/time-entries/by-client-uuid/{$this->uuid}")->assertNotFound();

        expect(TimeEntry::count())->toBe(1);
    });
});

describe('Idempotency-Key', function () {
    test('repetir a chave devolve a mesma resposta sem executar de novo', function () {
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $id = $this->postJson('/api/v1/time-entries', $this->entry)->json('data.id');

        $this->deleteJson("/api/v1/time-entries/{$id}", [], $headers)->assertOk();

        // Sem a chave guardada, a segunda exclusão seria 404
        $this->deleteJson("/api/v1/time-entries/{$id}", [], $headers)
            ->assertOk()
            ->assertHeader('Idempotency-Replayed', 'true')
            ->assertJsonPath('message', 'Lançamento excluído com sucesso.');
    });

    test('operação recusada pode ser corrigida e reenviada com a mesma chave', function () {
        $headers = ['Idempotency-Key' => (string) Str::uuid()];

        $this->postJson('/api/v1/time-entries', [...$this->entry, 'description' => ''], $headers)->assertUnprocessable();
        $this->postJson('/api/v1/time-entries', $this->entry, $headers)->assertCreated();
    });

    test('mesma chave com outros dados é recusada', function () {
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $data = ['hourly_rate' => 100, 'extra_value' => 0, 'discount_value' => 0];

        $this->putJson('/api/v1/monthly-adjustments/2026-03', $data, $headers)->assertOk();
        $this->putJson('/api/v1/monthly-adjustments/2026-03', [...$data, 'hourly_rate' => 200], $headers)
            ->assertUnprocessable();
    });

    test('a chave é separada por usuário', function () {
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $this->postJson('/api/v1/time-entries', $this->entry, $headers)->assertCreated();

        Sanctum::actingAs(User::factory()->create(), ABILITIES);
        $this->postJson('/api/v1/time-entries', $this->entry, $headers)
            ->assertCreated()
            ->assertHeaderMissing('Idempotency-Replayed');
    });

    test('chave ainda em processamento responde 429 com Retry-After', function () {
        $key = (string) Str::uuid();
        Cache::lock('idempotency:'.$this->user->id.':'.hash('sha256', $key).':lock', 60)->get();

        $this->postJson('/api/v1/time-entries', $this->entry, ['Idempotency-Key' => $key])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', 2);

        expect(TimeEntry::count())->toBe(0);
    });
});
