<?php

namespace App\Support;

use TCPDF2DBarcode;

/**
 * QR code em SVG, gerado no servidor (o endereço não vai para serviços externos).
 */
class QrCode
{
    /** Margem clara exigida pela especificação, em módulos. */
    private const QUIET_ZONE = 4;

    public static function svg(string $text): string
    {
        $code = (new TCPDF2DBarcode($text, 'QRCODE,M'))->getBarcodeArray();
        $size = $code['num_cols'] + 2 * self::QUIET_ZONE;
        $path = '';

        foreach ($code['bcode'] as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M'.($x + self::QUIET_ZONE).' '.($y + self::QUIET_ZONE).'h1v1h-1z';
                }
            }
        }

        // Sempre escuro sobre branco: leitores falham com as cores invertidas do tema escuro
        return '<svg viewBox="0 0 '.$size.' '.$size.'" role="img" aria-label="QR code para baixar o app" shape-rendering="crispEdges">'
            .'<path fill="#fff" d="M0 0h'.$size.'v'.$size.'H0z"/><path fill="#000" d="'.$path.'"/></svg>';
    }
}
