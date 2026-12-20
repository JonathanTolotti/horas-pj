<?php

namespace App\Services;

use App\Exceptions\InvalidApkException;
use App\Models\AppVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Recebe o APK em partes, valida e publica como a versão Android em produção.
 * Os arquivos ficam no disco privado; o download passa pelo AppDownloadController.
 */
class ApkReleaseService
{
    private const UPLOAD_DIR = 'apk-uploads';

    private const RELEASE_DIR = 'app-releases';

    public function __construct(private ApkInspector $inspector) {}

    /**
     * Acrescenta uma parte ao envio. As partes chegam em ordem: $offset é o total já recebido.
     *
     * @return int bytes recebidos até agora
     */
    public function append(int $userId, string $uploadId, int $offset, UploadedFile $chunk): int
    {
        if ($offset === 0) {
            $this->discardOldUploads();
        }

        $path = $this->uploadPath($userId, $uploadId);
        Storage::makeDirectory(self::UPLOAD_DIR);

        $file = fopen(Storage::path($path), 'cb');

        try {
            flock($file, LOCK_EX);
            fseek($file, 0, SEEK_END);

            if (ftell($file) !== $offset) {
                throw new InvalidApkException('O envio foi interrompido. Envie o arquivo de novo.');
            }

            if ($offset + $chunk->getSize() > config('mobile.apk.max_mb') * 1024 * 1024) {
                throw new InvalidApkException('O APK deve ter no máximo '.config('mobile.apk.max_mb').' MB.');
            }

            fwrite($file, $chunk->getContent());

            return ftell($file);
        } finally {
            fclose($file);
        }
    }

    /**
     * Valida o arquivo enviado e o publica no lugar do atual.
     *
     * @throws InvalidApkException
     */
    public function publish(int $userId, string $uploadId, ?string $notes): AppVersion
    {
        $upload = $this->uploadPath($userId, $uploadId);

        if (! Storage::exists($upload)) {
            throw new InvalidApkException('Arquivo não encontrado. Envie o APK de novo.');
        }

        $version = AppVersion::forPlatform('android');

        try {
            $apk = $this->inspector->inspect(Storage::path($upload));
            $this->ensureAllowed($version, $apk);
        } catch (InvalidApkException $e) {
            Storage::delete($upload);
            Log::warning('APK recusado', ['user_id' => $userId, 'reason' => $e->getMessage()]);

            throw $e;
        }

        $previous = $version->apk_path;
        $path = self::RELEASE_DIR.'/'.Str::uuid().'.apk';
        Storage::move($upload, $path);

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

    private function ensureAllowed(AppVersion $version, array $apk): void
    {
        if ($apk['package'] !== config('mobile.apk.package')) {
            throw new InvalidApkException("Este APK é de outro aplicativo ({$apk['package']}).");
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

    private function discardOldUploads(): void
    {
        foreach (Storage::files(self::UPLOAD_DIR) as $file) {
            if (Storage::lastModified($file) < now()->subDay()->getTimestamp()) {
                Storage::delete($file);
            }
        }
    }

    private function uploadPath(int $userId, string $uploadId): string
    {
        return self::UPLOAD_DIR."/{$userId}-".strtolower($uploadId).'.part';
    }
}
