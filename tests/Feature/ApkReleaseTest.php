<?php

use App\Models\AppVersion;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/** Par de chaves e certificado para assinar APKs de teste. */
function apkKey(string $cn = 'Horas PJ'): array
{
    static $keys = [];

    return $keys[$cn] ??= (function () use ($cn) {
        // O openssl.cnf não existe em toda instalação do PHP no Windows
        $conf = tempnam(sys_get_temp_dir(), 'cnf');
        file_put_contents($conf, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $conf, 'private_key_bits' => 2048, 'digest_alg' => 'sha256'];
        $key = openssl_pkey_new($options);
        $cert = openssl_csr_sign(openssl_csr_new(['CN' => $cn], $key, $options), null, $key, 365, $options);
        openssl_x509_export($cert, $pem);
        unlink($conf);
        $der = fn (string $pem) => base64_decode(preg_replace('/-----.*?-----|\s/', '', $pem));

        return ['key' => $key, 'cert' => $der($pem), 'public' => $der(openssl_pkey_get_details($key)['key'])];
    })();
}

/** Manifesto binário (AXML) com <manifest> e <application>. */
function apkManifest(array $o): string
{
    $strings = ['versionCode', 'versionName', 'debuggable', 'package', 'manifest', 'application', $o['package'], $o['version']];
    $offsets = $data = '';
    foreach ($strings as $s) {
        $offsets .= pack('V', strlen($data));
        $data .= pack('v', strlen($s)).mb_convert_encoding($s, 'UTF-16LE').pack('v', 0);
    }
    $data = str_pad($data, (int) ceil(strlen($data) / 4) * 4, "\0");
    $chunk = fn (int $type, int $header, string $body) => pack('vvV', $type, $header, strlen($body) + 8).$body;
    $pool = $chunk(0x0001, 28, pack('V5', count($strings), 0, 0, 28 + strlen($offsets), 0).$offsets.$data);
    $ids = $chunk(0x0180, 8, pack('V3', 0x0101021B, 0x0101021C, 0x0101000F));
    $none = 0xFFFFFFFF;
    $attr = fn (int $name, int $type, int $value) => pack('V3vCCV', $none, $name, $none, 8, 0, $type, $value);
    $tag = fn (int $name, array $attrs) => $chunk(0x0102, 16, pack('V4', 1, $none, $none, $name)
        .pack('v6', 20, 20, count($attrs), 0, 0, 0).implode('', $attrs));

    return $chunk(0x0003, 8, $pool.$ids
        .$tag(4, [$attr(0, 0x10, $o['code']), $attr(1, 0x03, 7), $attr(3, 0x03, 6)])
        .$tag(5, [$attr(2, 0x12, $o['debuggable'] ? $none : 0)]));
}

/** APK mínimo com assinatura v2 válida. */
function makeApk(array $options = []): string
{
    $o = $options + [
        'package' => 'br.com.horaspj.app', 'version' => '1.1.0', 'code' => 10,
        'debuggable' => false, 'cn' => 'Horas PJ', 'signed' => true, 'dex' => true,
    ];
    $path = tempnam(sys_get_temp_dir(), 'apk');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('AndroidManifest.xml', apkManifest($o));
    if ($o['dex']) {
        $zip->addFromString('classes.dex', random_bytes(1500000)); // mais de um bloco de 1 MB
    }
    $zip->close();
    $raw = file_get_contents($path);
    unlink($path);

    if (! $o['signed']) {
        return $raw;
    }

    $eocdAt = strlen($raw) - 22;
    $cdAt = unpack('V', $raw, $eocdAt + 16)[1];
    $parts = [substr($raw, 0, $cdAt), substr($raw, $cdAt, $eocdAt - $cdAt), substr($raw, $eocdAt)];
    $digests = [];
    foreach ($parts as $part) {
        foreach (str_split($part, 1048576) as $c) {
            $digests[] = hash('sha256', "\xa5".pack('V', strlen($c)).$c, true);
        }
    }
    $digest = hash('sha256', "\x5a".pack('V', count($digests)).implode('', $digests), true);

    $lp = fn (string $s) => pack('V', strlen($s)).$s;
    $key = apkKey($o['cn']);
    $signedData = $lp($lp(pack('V', 0x0103).$lp($digest))).$lp($lp($key['cert'])).$lp('');
    openssl_sign($signedData, $signature, $key['key'], OPENSSL_ALGO_SHA256);
    $signer = $lp($signedData).$lp($lp(pack('V', 0x0103).$lp($signature))).$lp($key['public']);
    $value = $lp($lp($signer));
    $pair = pack('P', strlen($value) + 4).pack('V', 0x7109871A).$value;
    $size = pack('P', strlen($pair) + 24);
    $block = $size.$pair.$size.'APK Sig Block 42';

    return $parts[0].$block.$parts[1].substr_replace($parts[2], pack('V', $cdAt + strlen($block)), 16, 4);
}

/** Coloca o APK na pasta do servidor e publica pelo painel. */
function publishApk(string $apk, array $data = [])
{
    Storage::put('apk-uploads/app.apk', $apk);

    return test()->postJson('/admin/app-versions/android/apk', ['password' => 'password', ...$data]);
}

beforeEach(function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('publica o APK e libera o download público', function () {
    $apk = makeApk();

    publishApk($apk, ['release_notes' => 'Primeira versão'])->assertOk();

    $version = AppVersion::sole();
    expect($version->latest_version)->toBe('1.1.0')
        ->and($version->apk_version_code)->toBe(10)
        ->and($version->apk_sha256)->toBe(hash('sha256', $apk))
        ->and($version->apk_cert_sha256)->toBe(hash('sha256', apkKey()['cert']))
        ->and(Storage::files('apk-uploads'))->toBeEmpty();

    auth()->logout();

    $this->get('/baixar-app')->assertOk()->assertSee('1.1.0')->assertSee('Primeira versão')->assertSee($version->apk_sha256);

    $response = $this->get('/baixar-app/android')
        ->assertOk()
        ->assertDownload('horas-pj-1.1.0.apk')
        ->assertHeader('Content-Type', 'application/vnd.android.package-archive')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(file_get_contents($response->baseResponse->getFile()->getPathname()))->toBe($apk);

    $this->get('/')->assertSee(route('app.download'));
});

test('o link público vai na atualização opcional e na obrigatória', function () {
    publishApk(makeApk())->assertOk();

    $this->getJson('/api/v1/app/config?platform=android')
        ->assertJsonPath('data.latest_version', '1.1.0')
        ->assertJsonPath('data.store_url', route('app.download'));

    $this->putJson('/admin/app-versions/android', ['min_version' => '1.1.0'])->assertOk();

    $this->getJson('/api/v1/me', ['X-Platform' => 'android', 'X-App-Version' => '1.0.0'])
        ->assertStatus(426)
        ->assertJsonPath('store_url', route('app.download'));
});

test('o link da loja, quando existir, tem prioridade', function () {
    publishApk(makeApk())->assertOk();

    $this->putJson('/admin/app-versions/android', [
        'latest_version' => '1.1.0', 'min_version' => '1.0.0', 'store_url' => 'https://play.google.com/x',
    ])->assertOk();

    $this->getJson('/api/v1/app/config?platform=android')->assertJsonPath('data.store_url', 'https://play.google.com/x');
});

test('nova versão substitui o arquivo anterior', function () {
    publishApk(makeApk())->assertOk();
    publishApk(makeApk(['version' => '1.2.0', 'code' => 11]))->assertOk();

    expect(Storage::files('app-releases'))->toHaveCount(1)
        ->and(AppVersion::sole()->apk_version)->toBe('1.2.0');
});

test('recusa APK inválido e o mantém na pasta', function (Closure $apk, string $message) {
    publishApk($apk())->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, $message));

    expect(AppVersion::count())->toBe(0)
        ->and(Storage::allFiles())->toBe(['apk-uploads/app.apk']);
})->with([
    'não é APK' => [fn () => 'MZ programa qualquer', 'não é um APK'],
    'zip comum' => [fn () => makeApk(['dex' => false]), 'não é um APK completo'],
    'sem assinatura' => [fn () => makeApk(['signed' => false]), 'não tem assinatura'],
    'adulterado' => [function () {
        $apk = makeApk();
        $apk[700000] = $apk[700000] ^ "\x01";

        return $apk;
    }, 'alterado depois de assinado'],
    'outro aplicativo' => [fn () => makeApk(['package' => 'com.outro.app']), 'outro aplicativo'],
    'modo de depuração' => [fn () => makeApk(['debuggable' => true]), 'desenvolvimento'],
    'chave de depuração' => [fn () => makeApk(['cn' => 'Android Debug']), 'chave de depuração'],
    'versão fora do formato' => [fn () => makeApk(['version' => '1.1']), 'formato 1.2.3'],
    'abaixo da mínima' => [fn () => makeApk(['version' => '0.9.0']), 'menor que a mínima'],
]);

test('atualização precisa do mesmo certificado e de versão maior', function (array $options, string $message) {
    publishApk(makeApk())->assertOk();

    publishApk(makeApk($options))->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, $message));

    expect(AppVersion::sole()->apk_version)->toBe('1.1.0')
        ->and(Storage::files('app-releases'))->toHaveCount(1);
})->with([
    'outro certificado' => [['version' => '1.2.0', 'code' => 11, 'cn' => 'Outra pessoa'], 'certificado diferente'],
    'mesmo versionCode' => [['version' => '1.2.0', 'code' => 10], 'versionCode'],
    'mesma versão' => [['version' => '1.1.0', 'code' => 11], 'deve ser maior que a atual'],
]);

test('o certificado configurado vale já no primeiro APK', function () {
    config(['mobile.apk.cert_sha256' => strtoupper(implode(':', str_split(hash('sha256', apkKey()['cert']), 2)))]);

    publishApk(makeApk(['cn' => 'Outra pessoa']))->assertUnprocessable();
    publishApk(makeApk())->assertOk();
});

test('o sandbox aceita só o pacote do app de teste', function () {
    config(['mobile.apk.package' => 'br.com.horaspj.app.teste']);

    publishApk(makeApk())->assertUnprocessable();
    publishApk(makeApk(['package' => 'br.com.horaspj.app.teste']))->assertOk();
});

test('senha errada não publica e mantém o arquivo para nova tentativa', function () {
    publishApk(makeApk(), ['password' => 'errada'])->assertJsonValidationErrors('password');

    expect(AppVersion::count())->toBe(0)
        ->and(Storage::files('apk-uploads'))->toHaveCount(1);
});

test('só publica com exatamente um APK na pasta', function () {
    $publish = fn () => $this->postJson('/admin/app-versions/android/apk', ['password' => 'password']);

    $this->get('/admin/app-versions')->assertOk()->assertSee('Nenhum APK na pasta.');
    Storage::put('apk-uploads/leia-me.txt', 'x');
    $publish()->assertUnprocessable()->assertJsonPath('message', 'Nenhum APK encontrado na pasta do servidor.');

    Storage::put('apk-uploads/horas-1.1.0.APK', makeApk());
    $this->get('/admin/app-versions')->assertSee('horas-1.1.0.APK')->assertDontSee('Nenhum APK na pasta.');

    Storage::put('apk-uploads/outro.apk', 'x');
    $publish()->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'mais de um APK'));

    Storage::delete('apk-uploads/outro.apk');
    $publish()->assertOk();
    Storage::assertExists('apk-uploads/leia-me.txt');
});

test('só admin publica', function () {
    $this->actingAs(User::factory()->create(['is_admin' => false]));

    $this->postJson('/admin/app-versions/android/apk')->assertForbidden();
});

test('sem APK, a página avisa e o download devolve 404', function () {
    $this->get('/baixar-app')->assertOk()->assertSee('ainda não está disponível');
    $this->get('/baixar-app/android')->assertNotFound();
    $this->getJson('/api/v1/app/config?platform=android')->assertJsonPath('data.store_url', null);
});

test('a landing só divulga o app quando há link para baixar', function () {
    $admin = auth()->user();
    auth()->logout(); // quem está logado vai direto para o painel
    $this->get('/')->assertOk()->assertDontSee('Baixar para Android')->assertDontSee('href="#app"', false);

    $this->actingAs($admin);
    publishApk(makeApk())->assertOk();
    auth()->logout();

    $this->get('/')->assertOk()
        ->assertSee('Baixar para Android')
        ->assertSee('href="#app"', false)
        ->assertSee('href="'.route('app.download').'"', false)
        ->assertSee('QR code');
});

test('não exige versão sem ter um link para atualizar', function () {
    $this->putJson('/admin/app-versions/ios', ['latest_version' => '1.2.0', 'min_version' => '1.1.0'])
        ->assertJsonValidationErrors('min_version');
});

test('mobile:release não publica Android sem loja', function () {
    $this->artisan('mobile:release android 1.2.0')->assertFailed();
});
