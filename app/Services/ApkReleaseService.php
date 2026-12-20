<?php

namespace App\Services;

use App\Exceptions\InvalidApkException;
use App\Models\AppVersion;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Valida e publica, como a versão Android em produção, o APK colocado manualmente no
 * servidor, na pasta storage/app/private/apk-uploads (FTP, SSH ou gerenciador de arquivos).
 * Os arquivos ficam no disco privado; o download passa pelo AppDownloadController.
 */
class ApkReleaseService
{
    public const UPLOAD_DIR = 'apk-uploads';

    private const RELEASE_DIR = 'app-releases';

    public function __construct(private ApkInspector $inspector) {}

    /**
     * APKs que aguardam publicação.
     *
     * @return list<array{name: string, size: int, modified_at: int}>
     */
    public function pending(): array
    {
        return array_map(fn (string $path) => [
            'name' => basename($path),
            'size' => Storage::size($path),
            'modified_at' => Storage::lastModified($path),
        ], $this->pendingPaths());
    }

    /**
     * Valida o arquivo da pasta e o publica no lugar do atual. Um arquivo recusado
     * continua na pasta, para ser substituído.
     *
     * @throws InvalidApkException
     */
    public function publish(int $userId, ?string $notes): AppVersion
    {
        $pending = $this->pendingPaths();

        if (count($pending) !== 1) {
            throw new InvalidApkException($pending
                ? 'Há mais de um APK na pasta. Deixe só o que será publicado.'
                : 'Nenhum APK encontrado na pasta do servidor.');
        }

        $upload = $pending[0];
        $version = AppVersion::forPlatform('android');

        try {
            $apk = $this->inspector->inspect(Storage::path($upload));
            $this->ensureAllowed($version, $apk);
        } catch (InvalidApkException $e) {
            Log::warning('APK recusado', ['user_id' => $userId, 'reason' => $e->getMessage()]);

            throw $e;
        }

        $previous = $version->apk_path;
        $path = self::RELEASE_DIR.'/'.Str::uuid().'.apk';

        if (! Storage::move($upload, $path)) {
            throw new InvalidApkException('O servidor não conseguiu mover o APK. Confira as permissões da pasta storage/app/private.');
        }

        $version->fill([
            'latest_version' => $apk['version_name'],
            'release_notes' => $notes,
            'apk_path' => $path,
            'apk_version' => $apk['version_name'],
            'apk_version_code' => $apk['version_code'],
            'apk_size' => $apk['size'],
            'apk_sha256' => $apk['sha256'],
            'apk_cert_sha256' => $apk['cert_sha256'],
            'apk_uploaded_at' => now(),
        ])->save();

        if ($previous) {
            Storage::delete($previous);
        }

        Log::info('APK publicado', ['user_id' => $userId, ...$apk]);

        return $version;
    }

    /** @return list<string> */
    private function pendingPaths(): array
    {
        return array_values(array_filter(
            Storage::files(self::UPLOAD_DIR),
            fn (string $path) => str_ends_with(strtolower($path), '.apk'),
        ));
    }

    private function ensureAllowed(AppVersion $version, array $apk): void
    {
        $package = config('mobile.apk.package');

        if ($apk['package'] !== $package) {
            throw new InvalidApkException("Este APK é de outro aplicativo ({$apk['package']}). Este servidor aceita só o {$package}.");
        }

        if (! preg_match(AppVersion::VERSION_REGEX, $apk['version_name'])) {
            throw new InvalidApkException("A versão do APK ({$apk['version_name']}) deve estar no formato 1.2.3.");
        }

        // O Android só atualiza um app por outro com o mesmo certificado
        $certificate = config('mobile.apk.cert_sha256') ?: $version->apk_cert_sha256;

        if ($certificate && strtolower(str_replace([':', ' '], '', $certificate)) !== $apk['cert_sha256']) {
            throw new InvalidApkException('O APK foi assinado com um certificado diferente do esperado.');
        }

        // ...e com versionCode maior
        if ($version->apk_version_code !== null && $apk['version_code'] <= $version->apk_version_code) {
            throw new InvalidApkException("O versionCode do APK ({$apk['version_code']}) deve ser maior que o atual ({$version->apk_version_code}).");
        }

        // Sem versão maior, o app instalado não percebe que há atualização
        if ($version->apk_version && ! AppVersion::isLower($version->apk_version, $apk['version_name'])) {
            throw new InvalidApkException("A versão do APK ({$apk['version_name']}) deve ser maior que a atual ({$version->apk_version}).");
        }

        if (AppVersion::isLower($apk['version_name'], $version->min_version)) {
            throw new InvalidApkException("A versão do APK ({$apk['version_name']}) é menor que a mínima exigida ({$version->min_version}).");
        }
    }
}
