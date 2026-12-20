<?php

namespace App\Console\Commands;

use App\Models\AppVersion;
use Illuminate\Console\Command;

class MobileRelease extends Command
{
    protected $signature = 'mobile:release
        {platform : ios ou android}
        {release : Versão já liberada na loja (ex.: 1.3.0)}
        {--min= : Versão mínima aceita; sem a opção, mantém a atual}
        {--notes= : Novidades da versão}';

    protected $description = 'Registra a versão do app mobile em produção';

    public function handle(): int
    {
        $platform = $this->argument('platform');
        $version = $this->argument('release');
        $min = $this->option('min');

        if (! isset(AppVersion::PLATFORMS[$platform])) {
            $this->error('Plataforma inválida. Use ios ou android.');

            return self::FAILURE;
        }

        foreach (array_filter([$version, $min], fn ($value) => $value !== null) as $value) {
            if (! preg_match(AppVersion::VERSION_REGEX, $value)) {
                $this->error("Versão inválida: \"{$value}\". Use o formato 1.2.3.");

                return self::FAILURE;
            }
        }

        $record = AppVersion::forPlatform($platform);

        if ($platform === 'android' && ! $record->store_url) {
            $this->error('O Android é distribuído por APK. Publique a versão no painel admin.');

            return self::FAILURE;
        }

        $min ??= $record->min_version;

        if (AppVersion::isLower($version, $min)) {
            $this->error("A versão mínima ({$min}) não pode ser maior que a versão em produção ({$version}).");

            return self::FAILURE;
        }

        // Sem --notes, as novidades da versão anterior não valem para a nova
        $notes = $this->option('notes')
            ?? ($record->latest_version === $version ? $record->release_notes : null);

        $record->fill([
            'latest_version' => $version,
            'min_version' => $min,
            'release_notes' => $notes,
        ])->save();

        $this->info(AppVersion::PLATFORMS[$platform].": versão {$version} em produção, mínima {$min}.");

        return self::SUCCESS;
    }
}
