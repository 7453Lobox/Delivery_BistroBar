<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Avatar con iniciales generado en el servidor (F1-17).
 *
 * Reemplaza a ui-avatars.com: no hay que permitir un dominio externo en la CSP y los
 * nombres de clientes, usuarios y repartidores ya no se envían a un tercero.
 * Devuelve un SVG como data: URI, listo para <img src="...">.
 */
class Avatar
{
    public const AZUL = '#0D6EFD';

    public const VERDE = '#198754';

    public static function iniciales(?string $nombre): string
    {
        $palabras = preg_split('/\s+/u', trim((string) $nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $iniciales = collect($palabras)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');

        return $iniciales === '' ? '?' : Str::upper($iniciales);
    }

    public static function url(?string $nombre, string $fondo = self::AZUL): string
    {
        $texto = htmlspecialchars(self::iniciales($nombre), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $fondo = preg_match('/^#[0-9A-Fa-f]{6}$/', $fondo) ? $fondo : self::AZUL;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            .'<rect width="128" height="128" fill="'.$fondo.'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#fff" '
            .'font-family="Segoe UI, Arial, sans-serif" font-size="52">'.$texto.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
