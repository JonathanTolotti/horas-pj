<?php

/*
 * App mobile. As versões em produção são geridas no painel admin (tabela app_versions);
 * os valores abaixo valem só enquanto a plataforma ainda não foi cadastrada lá.
 */
return [
    'default_version' => '1.0.0',

    'store_urls' => [
        'android' => 'https://play.google.com/store/apps/details?id=br.com.horaspj.app',
        'ios' => null, // depende do APP_ID gerado pela App Store
    ],

    'privacy_url' => env('MOBILE_PRIVACY_URL'),
    'terms_url' => env('MOBILE_TERMS_URL'),
];
