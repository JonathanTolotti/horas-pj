<?php

/*
 * Dados do responsável exibidos na Política de Privacidade e nos Termos de Uso.
 * Preencha no .env de produção antes de publicar as páginas.
 */
return [
    'name' => env('LEGAL_NAME'),         // nome completo ou razão social
    'document' => env('LEGAL_DOCUMENT'), // CPF ou CNPJ
    'email' => env('LEGAL_EMAIL'),       // canal de privacidade e suporte
    'forum' => env('LEGAL_FORUM'),       // comarca, ex.: "São Paulo/SP"

    // Atualize ao mudar o conteúdo das páginas
    'updated_at' => '2026-12-20',
];
