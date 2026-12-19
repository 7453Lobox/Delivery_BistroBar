<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * F3-01: textos de las vistas en lang/es.json.
 *
 * Las vistas usan el texto en español como clave: {{ __('Nuevo pedido') }}.
 * lang/es.json tiene todas esas claves (aunque el valor sea el mismo texto):
 * es la lista completa de textos de la interfaz, y las variantes por país
 * (F3-02: es_CO, es_MX, es_ES) solo traen los que cambian; lo que les falte
 * sale de es.json.
 *
 * php artisan crm:traducciones agrega a es.json las claves nuevas de las vistas.
 */
final class Traducciones
{
    public const ARCHIVO = 'es.json';

    /**
     * Claves usadas con __('...') o __("...") en las vistas.
     *
     * @return list<string>
     */
    public static function clavesDeVistas(): array
    {
        $claves = [];
        foreach (File::allFiles(resource_path('views')) as $archivo) {
            if (! str_ends_with($archivo->getFilename(), '.blade.php')) {
                continue;
            }
            $codigo = $archivo->getContents();
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/u", $codigo, $simples);
            preg_match_all('/__\\(\\s*"((?:[^"\\\\]|\\\\.)*)"/u', $codigo, $dobles);
            foreach ($simples[1] as $clave) {
                $claves[] = str_replace(["\\'", '\\\\'], ["'", '\\'], $clave);
            }
            foreach ($dobles[1] as $clave) {
                $claves[] = stripcslashes($clave);
            }
        }

        $claves = array_values(array_unique(array_filter($claves, fn ($c) => $c !== '')));
        sort($claves, SORT_STRING);

        return $claves;
    }

    /** @return array<string, string> */
    public static function leer(string $archivo = self::ARCHIVO): array
    {
        $ruta = lang_path($archivo);

        return File::exists($ruta) ? (array) json_decode(File::get($ruta), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    /** @param array<string, string> $textos */
    public static function guardar(array $textos, string $archivo = self::ARCHIVO): void
    {
        File::put(lang_path($archivo), json_encode($textos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }

    /**
     * Claves de las vistas que no están en es.json.
     *
     * @return list<string>
     */
    public static function faltantes(): array
    {
        return array_values(array_diff(self::clavesDeVistas(), array_keys(self::leer())));
    }
}
