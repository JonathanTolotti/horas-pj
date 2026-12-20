<?php

namespace App\Services;

use App\Exceptions\InvalidApkException;
use ZipArchive;

/**
 * Lê e valida um APK sem extraí-lo nem executá-lo:
 * estrutura do ZIP, manifesto (pacote, versão, modo de depuração) e assinatura v2/v3.
 *
 * Formato da assinatura: https://source.android.com/docs/security/features/apksigning/v2
 */
class ApkInspector
{
    private const MAX_MANIFEST_BYTES = 2 * 1024 * 1024;

    private const MAX_SIGNING_BLOCK_BYTES = 16 * 1024 * 1024;

    private const DIGEST_CHUNK = 1024 * 1024;

    private const SCHEME_V2 = 0x7109871A;

    private const SCHEME_V3 = 0xF05368C0;

    /** Algoritmos que o PHP verifica: id => [hash do conteúdo, algoritmo do OpenSSL] */
    private const ALGORITHMS = [
        0x0103 => ['sha256', OPENSSL_ALGO_SHA256], // RSA PKCS#1 v1.5
        0x0104 => ['sha512', OPENSSL_ALGO_SHA512],
        0x0201 => ['sha256', OPENSSL_ALGO_SHA256], // ECDSA
        0x0202 => ['sha512', OPENSSL_ALGO_SHA512],
    ];

    /** Ids dos atributos no manifesto binário (android.R.attr) */
    private const ATTRIBUTES = [
        0x0101000F => 'debuggable',
        0x01010272 => 'test_only',
        0x0101021B => 'version_code',
        0x0101021C => 'version_name',
    ];

    /**
     * @return array{package: string, version_name: string, version_code: int, cert_sha256: string, sha256: string, size: int}
     *
     * @throws InvalidApkException
     */
    public function inspect(string $path): array
    {
        $manifest = $this->parseManifest($this->readManifest($path));

        foreach (['package', 'version_name', 'version_code'] as $field) {
            if (! isset($manifest[$field])) {
                throw new InvalidApkException('Não foi possível ler o pacote e a versão no manifesto do APK.');
            }
        }

        if (! empty($manifest['debuggable']) || ! empty($manifest['test_only'])) {
            throw new InvalidApkException('Este APK é de desenvolvimento. Gere um build de produção (release).');
        }

        return [
            'package' => $manifest['package'],
            'version_name' => $manifest['version_name'],
            'version_code' => $manifest['version_code'],
            'cert_sha256' => $this->verifySignature($path),
            'sha256' => hash_file('sha256', $path),
            'size' => filesize($path),
        ];
    }

    private function readManifest(string $path): string
    {
        if (file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            throw new InvalidApkException('O arquivo não é um APK.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidApkException('O APK está corrompido ou incompleto.');
        }

        try {
            $seen = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i, ZipArchive::FL_UNCHANGED);

                // Nomes repetidos permitem mostrar um conteúdo aqui e outro no aparelho
                if ($name === false || isset($seen[$name]) || str_contains($name, '..') || str_starts_with($name, '/')) {
                    throw new InvalidApkException('O APK contém arquivos com nomes inválidos ou repetidos.');
                }
                $seen[$name] = true;
            }

            if (! isset($seen['classes.dex'])) {
                throw new InvalidApkException('O arquivo não é um APK completo (classes.dex ausente).');
            }

            $stat = $zip->statName('AndroidManifest.xml');

            if (! $stat || $stat['size'] > self::MAX_MANIFEST_BYTES) {
                throw new InvalidApkException('O manifesto do APK está ausente ou é grande demais.');
            }

            return (string) $zip->getFromName('AndroidManifest.xml', self::MAX_MANIFEST_BYTES);
        } finally {
            $zip->close();
        }
    }

    /**
     * Lê os atributos necessários das tags <manifest> e <application> do XML binário do Android.
     */
    private function parseManifest(string $data): array
    {
        if ($this->u16($data, 0) !== 0x0003) {
            throw new InvalidApkException('O manifesto do APK está em um formato desconhecido.');
        }

        $strings = [];
        $resourceIds = [];
        $result = [];
        $length = strlen($data);

        for ($offset = 8; $offset + 8 <= $length; $offset += $size) {
            $type = $this->u16($data, $offset);
            $size = $this->u32($data, $offset + 4);

            if ($size < 8 || $offset + $size > $length) {
                throw new InvalidApkException('O manifesto do APK está corrompido.');
            }

            $chunk = substr($data, $offset, $size);

            if ($type === 0x0001) {
                $strings = $this->parseStrings($chunk);
            } elseif ($type === 0x0180) {
                $resourceIds = array_values(unpack('V*', substr($chunk, 8)) ?: []);
            } elseif ($type === 0x0102) {
                $tag = $strings[$this->u32($chunk, 20)] ?? null;

                if ($tag === 'manifest' || $tag === 'application') {
                    $result += $this->parseAttributes($chunk, $strings, $resourceIds);
                }
                if ($tag === 'application') {
                    break;
                }
            }
        }

        return $result;
    }

    private function parseAttributes(string $chunk, array $strings, array $resourceIds): array
    {
        $result = [];
        $start = 16 + $this->u16($chunk, 24);
        $step = $this->u16($chunk, 26);
        $count = $this->u16($chunk, 28);

        for ($i = 0; $i < $count; $i++) {
            $at = $start + $i * $step;
            $nameIndex = $this->u32($chunk, $at + 4);
            $valueType = ord($this->bytes($chunk, $at + 15, 1));
            $value = $this->u32($chunk, $at + 16);

            $field = self::ATTRIBUTES[$resourceIds[$nameIndex] ?? 0]
                ?? (($strings[$nameIndex] ?? null) === 'package' ? 'package' : null);

            $result += match (true) {
                $field === null => [],
                $valueType === 0x03 => [$field => $strings[$value] ?? null],         // texto
                $valueType === 0x12 => [$field => $value !== 0],                     // booleano
                $valueType === 0x10, $valueType === 0x11 => [$field => $value],      // inteiro
                default => throw new InvalidApkException('O manifesto do APK usa valores que não podem ser conferidos.'),
            };
        }

        return $result;
    }

    /** @return string[] */
    private function parseStrings(string $chunk): array
    {
        $count = $this->u32($chunk, 8);
        $utf8 = ($this->u32($chunk, 16) & 0x100) !== 0;
        $base = $this->u32($chunk, 20);
        $strings = [];

        if (28 + $count * 4 > strlen($chunk)) {
            throw new InvalidApkException('O manifesto do APK está corrompido.');
        }

        for ($i = 0; $i < $count; $i++) {
            $at = $base + $this->u32($chunk, 28 + $i * 4);

            if ($utf8) {
                // Dois tamanhos: em caracteres e em bytes, com 1 ou 2 bytes cada
                $at += (ord($this->bytes($chunk, $at, 1)) & 0x80) ? 2 : 1;
                $len = ord($this->bytes($chunk, $at++, 1));
                if ($len & 0x80) {
                    $len = (($len & 0x7F) << 8) | ord($this->bytes($chunk, $at++, 1));
                }
                $strings[] = $this->bytes($chunk, $at, $len);
            } else {
                $len = $this->u16($chunk, $at);
                $at += 2;
                if ($len & 0x8000) {
                    $len = (($len & 0x7FFF) << 16) | $this->u16($chunk, $at);
                    $at += 2;
                }
                $strings[] = mb_convert_encoding($this->bytes($chunk, $at, $len * 2), 'UTF-8', 'UTF-16LE');
            }
        }

        return $strings;
    }

    /**
     * Confere a assinatura e o conteúdo assinado. Devolve o SHA-256 do certificado.
     */
    private function verifySignature(string $path): string
    {
        $file = fopen($path, 'rb');

        try {
            [$blockStart, $centralDir, $eocd, $eocdBytes, $pairs] = $this->signingBlock($file, filesize($path));

            $schemes = array_intersect_key($pairs, [self::SCHEME_V2 => 1, self::SCHEME_V3 => 1]);

            if (! $schemes) {
                throw new InvalidApkException('O APK não tem assinatura v2 ou v3.');
            }

            $digests = [];
            $certificates = [];

            foreach ($schemes as $id => $block) {
                $signers = $this->sequence($this->prefixed($block));

                if (count($signers) !== 1) {
                    throw new InvalidApkException('O APK deve ter exatamente um assinante.');
                }

                [$algorithm, $expected, $certificate] = $this->verifySigner($signers[0], $id === self::SCHEME_V3);

                // No cálculo, o EOCD aponta para o início do bloco de assinatura
                $digests[$algorithm] ??= $this->contentDigest($file, $algorithm, [
                    [0, $blockStart],
                    [$centralDir, $eocd],
                ], substr_replace($eocdBytes, pack('V', $blockStart), 16, 4));

                if (! hash_equals($digests[$algorithm], $expected)) {
                    throw new InvalidApkException('O conteúdo do APK foi alterado depois de assinado.');
                }

                $certificates[] = hash('sha256', $certificate);
            }

            if (count(array_unique($certificates)) !== 1) {
                throw new InvalidApkException('As assinaturas do APK usam certificados diferentes.');
            }

            return $certificates[0];
        } finally {
            fclose($file);
        }
    }

    /**
     * @param  resource  $file
     * @return array{0: int, 1: int, 2: int, 3: string, 4: array<int, string>}
     */
    private function signingBlock($file, int $size): array
    {
        $tailSize = min($size, 65557); // EOCD + comentário máximo
        $tail = $this->read($file, $size - $tailSize, $tailSize);

        for ($at = strrpos($tail, "PK\x05\x06"); $at !== false; $at = $at > 0 ? strrpos(substr($tail, 0, $at + 3), "PK\x05\x06") : false) {
            if ($at + 22 <= $tailSize && $at + 22 + $this->u16($tail, $at + 20) === $tailSize) {
                break;
            }
        }

        if ($at === false) {
            throw new InvalidApkException('O APK está corrompido ou incompleto.');
        }

        $eocdBytes = substr($tail, $at);
        $eocd = $size - $tailSize + $at;
        $centralDir = $this->u32($eocdBytes, 16);

        if ($centralDir + $this->u32($eocdBytes, 12) !== $eocd || $centralDir < 32) {
            throw new InvalidApkException('O APK está corrompido ou incompleto.');
        }

        $footer = $this->read($file, $centralDir - 24, 24);

        if (substr($footer, 8) !== 'APK Sig Block 42') {
            throw new InvalidApkException('O APK não tem assinatura v2 ou v3.');
        }

        $blockSize = $this->u64($footer, 0);
        $blockStart = $centralDir - $blockSize - 8;

        if ($blockSize < 24 || $blockSize > self::MAX_SIGNING_BLOCK_BYTES || $blockStart < 0
            || $this->u64($this->read($file, $blockStart, 8), 0) !== $blockSize) {
            throw new InvalidApkException('A assinatura do APK está corrompida.');
        }

        $body = $this->read($file, $blockStart + 8, $blockSize - 24);
        $pairs = [];

        for ($offset = 0; $offset < strlen($body); $offset += 8 + $length) {
            $length = $this->u64($body, $offset);

            if ($length < 4) {
                throw new InvalidApkException('A assinatura do APK está corrompida.');
            }

            $pairs[$this->u32($body, $offset + 8)] ??= $this->bytes($body, $offset + 12, $length - 4);
        }

        return [$blockStart, $centralDir, $eocd, $eocdBytes, $pairs];
    }

    /**
     * @return array{0: string, 1: string, 2: string} hash do conteúdo, valor esperado e certificado (DER)
     */
    private function verifySigner(string $signer, bool $v3): array
    {
        $signedData = $this->prefixed($signer);
        $offset = 4 + strlen($signedData) + ($v3 ? 8 : 0); // v3: minSdk e maxSdk
        $signatures = $this->prefixed($signer, $offset);
        $publicKey = $this->prefixed($signer, $offset + 4 + strlen($signatures));

        $digests = $this->prefixed($signedData);
        $certificates = $this->sequence($this->prefixed($signedData, 4 + strlen($digests)));
        $expected = [];

        foreach ($this->sequence($digests) as $digest) {
            $expected[$this->u32($digest, 0)] = $this->prefixed($digest, 4);
        }

        $certificate = $certificates[0] ?? throw new InvalidApkException('O APK não tem certificado.');
        $key = openssl_pkey_get_public($this->pem('CERTIFICATE', $certificate));

        if (! $key || trim(openssl_pkey_get_details($key)['key']) !== trim($this->pem('PUBLIC KEY', $publicKey))) {
            throw new InvalidApkException('O certificado do APK é inválido.');
        }

        if ((openssl_x509_parse($this->pem('CERTIFICATE', $certificate))['subject']['CN'] ?? '') === 'Android Debug') {
            throw new InvalidApkException('O APK está assinado com a chave de depuração. Gere um build de produção (release).');
        }

        foreach ($this->sequence($signatures) as $signature) {
            $id = $this->u32($signature, 0);

            if (! isset(self::ALGORITHMS[$id], $expected[$id])) {
                continue;
            }

            [$hash, $algorithm] = self::ALGORITHMS[$id];

            if (openssl_verify($signedData, $this->prefixed($signature, 4), $key, $algorithm) !== 1) {
                throw new InvalidApkException('A assinatura do APK é inválida.');
            }

            return [$hash, $expected[$id], $certificate];
        }

        throw new InvalidApkException('O APK usa um algoritmo de assinatura não suportado.');
    }

    /**
     * Hash do conteúdo em blocos de 1 MB, como definido pelo esquema v2.
     *
     * @param  resource  $file
     * @param  array<int, array{0: int, 1: int}>  $ranges
     */
    private function contentDigest($file, string $hash, array $ranges, string $eocd): string
    {
        $digests = '';
        $count = 0;

        foreach ($ranges as [$start, $end]) {
            for ($at = $start; $at < $end; $at += self::DIGEST_CHUNK) {
                $chunk = $this->read($file, $at, min(self::DIGEST_CHUNK, $end - $at));
                $digests .= hash($hash, "\xa5".pack('V', strlen($chunk)).$chunk, true);
                $count++;
            }
        }

        $digests .= hash($hash, "\xa5".pack('V', strlen($eocd)).$eocd, true);

        return hash($hash, "\x5a".pack('V', $count + 1).$digests, true);
    }

    private function pem(string $label, string $der): string
    {
        return "-----BEGIN {$label}-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END {$label}-----\n";
    }

    /** Conteúdo precedido pelo tamanho (uint32). */
    private function prefixed(string $data, int $offset = 0): string
    {
        return $this->bytes($data, $offset + 4, $this->u32($data, $offset));
    }

    /** @return string[] */
    private function sequence(string $data): array
    {
        $items = [];

        for ($offset = 0; $offset < strlen($data); $offset += 4 + strlen($item)) {
            $items[] = $item = $this->prefixed($data, $offset);
        }

        return $items;
    }

    /** @param  resource  $file */
    private function read($file, int $offset, int $length): string
    {
        fseek($file, $offset);
        $data = $length > 0 ? stream_get_contents($file, $length) : '';

        return $this->bytes((string) $data, 0, $length);
    }

    private function u16(string $data, int $offset): int
    {
        return unpack('v', $this->bytes($data, $offset, 2))[1];
    }

    private function u32(string $data, int $offset): int
    {
        return unpack('V', $this->bytes($data, $offset, 4))[1];
    }

    private function u64(string $data, int $offset): int
    {
        return unpack('P', $this->bytes($data, $offset, 8))[1];
    }

    private function bytes(string $data, int $offset, int $length): string
    {
        if ($offset < 0 || $length < 0 || $offset + $length > strlen($data)) {
            throw new InvalidApkException('O APK está corrompido ou incompleto.');
        }

        return substr($data, $offset, $length);
    }
}
