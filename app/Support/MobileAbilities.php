<?php

namespace App\Support;

/**
 * Abilities concedidas ao token emitido pelo login do app mobile.
 * Ver .app/PLANEJAMENTO.md, seção 2.5.
 */
class MobileAbilities
{
    public const ALL = [
        'time-entries:read',
        'time-entries:write',
        'projects:read',
        'projects:write',
        'companies:read',
        'companies:write',
        'settings:read',
        'settings:write',
        'tracking',
        'on-call:read',
        'on-call:write',
        'analytics:read',
        'dashboard:read',
        'adjustments:write',
        'devices:write',
    ];

    /**
     * Nome do token: "mobile:{aparelho}", visível na tela de Tokens de API da web.
     */
    public static function tokenName(string $deviceName): string
    {
        return 'mobile:' . mb_substr(trim($deviceName), 0, 100);
    }
}
