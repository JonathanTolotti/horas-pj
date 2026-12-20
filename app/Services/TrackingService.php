<?php

namespace App\Services;

use App\Exceptions\TrackingConflictException;
use App\Models\ActiveTracking;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TimeEntry;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Regras do cronômetro (tracking no servidor), compartilhadas entre a web e a API.
 */
class TrackingService
{
    public function __construct(
        protected TimeCalculatorService $calculator
    ) {}

    public function current(int $userId): ?ActiveTracking
    {
        return ActiveTracking::getForUser($userId);
    }

    /**
     * Inicia o cronômetro. Se já houver um em andamento, devolve o existente
     * (idempotente) e informa que não foi criado agora.
     *
     * @param  ?Carbon  $startedAt  horário do aparelho (início offline); padrão: agora
     * @param  ?string  $clientUuid  identificador do cronômetro no aparelho
     * @return array{tracking: ActiveTracking, created: bool}
     *
     * @throws TrackingConflictException se o cronômetro ativo for outro
     */
    public function start(int $userId, ?Carbon $startedAt = null, ?string $clientUuid = null): array
    {
        $existing = ActiveTracking::getForUser($userId);

        if ($existing) {
            if ($clientUuid && $existing->client_uuid !== $clientUuid) {
                throw new TrackingConflictException($existing);
            }

            return ['tracking' => $existing, 'created' => false];
        }

        return ['tracking' => ActiveTracking::startForUser($userId, $startedAt, $clientUuid), 'created' => true];
    }

    /**
     * Para o cronômetro. Com $save = true e o auto-save ligado nas configurações,
     * cria os lançamentos (divididos por dia quando o intervalo passa da meia-noite).
     *
     * Retorna null se não houver cronômetro ativo ou se, com $clientUuid, o ativo for outro
     * (uma parada atrasada do aparelho não pode encerrar o cronômetro iniciado depois).
     *
     * @return array{
     *     date: string, start_time: string, started_at: Carbon, stopped_at: Carbon, end_time: string,
     *     crossed_midnight: bool, auto_saved: bool, entries: TimeEntry[], month_reference: ?string, project: ?Project
     * }|null
     */
    public function stop(int $userId, ?Carbon $stoppedAt = null, bool $save = true, ?string $clientUuid = null): ?array
    {
        $tracking = ActiveTracking::getForUser($userId);

        if (! $tracking || ($clientUuid && $tracking->client_uuid !== $clientUuid)) {
            return null;
        }

        $now = $stoppedAt ?? now();
        $startedAt = $tracking->started_at;

        if ($stoppedAt && $stoppedAt->lt($startedAt)) {
            throw ValidationException::withMessages([
                'stopped_at' => 'O horário de término deve ser posterior ao de início.',
            ]);
        }

        $settings = Setting::where('user_id', $userId)->first();
        $autoSave = $save && ($settings?->auto_save_tracking ?? false);
        $crossedMidnight = ! $startedAt->isSameDay($now);

        $result = [
            'date' => $tracking->date->format('Y-m-d'),
            'start_time' => substr($tracking->start_time, 0, 5),
            'started_at' => $startedAt,
            'stopped_at' => $now,
            'end_time' => $now->format('H:i'),
            'crossed_midnight' => $crossedMidnight,
            'auto_saved' => false,
            'entries' => [],
            'month_reference' => null,
            'project' => null,
        ];

        if ($autoSave) {
            $project = Project::getDefault($userId);
            $description = $project?->default_description ?? 'Trabalho';
            $cycleDay = (int) ($settings?->billing_cycle_day ?? 1);

            $segments = $this->segments($startedAt, $now);

            foreach ($segments as [$segmentStart, $segmentEnd, $endTime]) {
                // Usar segundos e converter para horas; mínimo de 1 minuto para evitar lançamentos de 0 horas
                $diffSeconds = $segmentStart->diffInSeconds($segmentEnd);

                // Ao dividir na meia-noite, ignora trechos de menos de 1 minuto
                if (count($segments) > 1 && $diffSeconds < 60) {
                    continue;
                }
                $hours = $diffSeconds / 3600;
                if ($diffSeconds > 0 && $hours < (1 / 60)) {
                    $hours = 1 / 60;
                }

                if ($hours <= 0) {
                    continue;
                }

                $monthReference = $this->calculator->getPeriodForDate($segmentStart, $cycleDay);

                $result['entries'][] = TimeEntry::create([
                    'user_id' => $userId,
                    'project_id' => $project?->id,
                    'date' => $segmentStart->toDateString(),
                    'start_time' => $segmentStart->format('H:i'),
                    'end_time' => $endTime,
                    'hours' => $hours,
                    'description' => $description,
                    'month_reference' => $monthReference,
                ]);
                $result['month_reference'] = $monthReference;
            }

            $result['auto_saved'] = count($result['entries']) > 0;
            $result['project'] = $project;
        }

        $tracking->delete();

        return $result;
    }

    /**
     * Divide o intervalo em trechos de um dia cada (até 23:59 e a partir de 00:00).
     *
     * @return array<int, array{0: Carbon, 1: Carbon, 2: string}>
     */
    protected function segments(Carbon $start, Carbon $end): array
    {
        $segments = [];
        $cursor = $start->copy();

        while (! $cursor->isSameDay($end) && $cursor->lt($end)) {
            $endOfDay = $cursor->copy()->endOfDay();
            $segments[] = [$cursor->copy(), $endOfDay, '23:59'];
            $cursor = $endOfDay->copy()->addSecond()->startOfDay();
        }

        $segments[] = [$cursor, $end->copy(), $end->format('H:i')];

        return $segments;
    }
}
