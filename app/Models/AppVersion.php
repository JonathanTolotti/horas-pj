<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Versão do app mobile publicada em cada loja.
 */
class AppVersion extends Model
{
    public const PLATFORMS = ['android' => 'Android', 'ios' => 'iOS'];

    /** Formato aceito no cadastro: major.minor.patch */
    public const VERSION_REGEX = '/^\d{1,4}\.\d{1,4}\.\d{1,4}$/';

    /** Período considerado na lista de versões em uso. */
    public const USAGE_DAYS = 30;

    protected $fillable = [
        'platform',
        'latest_version',
        'min_version',
        'store_url',
        'release_notes',
        'apk_path',
        'apk_version',
        'apk_version_code',
        'apk_size',
        'apk_sha256',
        'apk_cert_sha256',
        'apk_uploaded_at',
    ];

    protected $casts = [
        'apk_version_code' => 'integer',
        'apk_size' => 'integer',
        'apk_uploaded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $forget = fn (self $version) => Cache::forget(self::cacheKey($version->platform));

        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * Registro da plataforma ou, se ainda não houver, um novo com os valores padrão (não salvo).
     */
    public static function forPlatform(string $platform): self
    {
        return static::firstOrNew(['platform' => $platform], [
            'latest_version' => config('mobile.default_version'),
            'min_version' => config('mobile.default_version'),
        ]);
    }

    /**
     * Onde o usuário atualiza o app: a loja, se houver link, ou a página pública do APK.
     */
    public function downloadUrl(): ?string
    {
        return $this->store_url ?: ($this->apk_path ? route('app.download') : null);
    }

    /**
     * Dados usados a cada requisição do app, em cache por 5 minutos (limpo ao salvar).
     *
     * @return array{platform: string, latest_version: string, min_version: string, store_url: ?string, release_notes: ?string}
     */
    public static function cached(string $platform): array
    {
        return Cache::remember(self::cacheKey($platform), now()->addMinutes(5), function () use ($platform) {
            $version = static::forPlatform($platform);

            return [
                'platform' => $platform,
                'latest_version' => $version->latest_version,
                'min_version' => $version->min_version,
                'store_url' => $version->downloadUrl(),
                'release_notes' => $version->release_notes,
            ];
        });
    }

    /**
     * Versões usadas nos últimos dias, da mais nova para a mais antiga.
     *
     * @return Collection<int, object{app_version: string, users: int}>
     */
    public static function inUse(string $platform, int $days = self::USAGE_DAYS): Collection
    {
        return PersonalAccessToken::query()
            ->where('app_platform', $platform)
            ->where('last_used_at', '>=', now()->subDays($days))
            ->groupBy('app_version')
            ->selectRaw('app_version, count(distinct tokenable_id) as users')
            ->toBase()
            ->get()
            ->sort(fn (object $a, object $b) => self::parts($b->app_version) <=> self::parts($a->app_version))
            ->values();
    }

    /**
     * Compara major.minor.patch e ignora sufixos, como o app (src/version/semver.ts).
     */
    public static function isLower(string $a, string $b): bool
    {
        return self::parts($a) < self::parts($b);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function parts(string $version): array
    {
        $numbers = array_map('intval', explode('.', preg_split('/[-+]/', $version)[0]));

        return array_slice(array_pad($numbers, 3, 0), 0, 3);
    }

    private static function cacheKey(string $platform): string
    {
        return "app_version:{$platform}";
    }
}
