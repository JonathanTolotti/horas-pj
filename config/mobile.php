<?php

/*
 * App mobile. As versões em produção são geridas no painel admin (tabela app_versions).
 */
return [
    // Vale só enquanto a plataforma ainda não foi cadastrada no painel
    'default_version' => '1.0.0',

    // APK distribuído pelo site
    'apk' => [
        // Pacote aceito neste servidor. O app de teste (sandbox) é br.com.horaspj.app.teste
        'package' => env('MOBILE_APK_PACKAGE') ?: 'br.com.horaspj.app',

        // SHA-256 do certificado de assinatura. Sem ele, o primeiro APK publicado
        // define o certificado aceito nos próximos.
        'cert_sha256' => env('MOBILE_APK_CERT_SHA256'),
    ],
];
