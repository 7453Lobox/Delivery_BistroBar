<?php

namespace App\Support;

use App\Services\EntregaService;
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
 * php artisan crm:traducciones agrega a es.json las claves nuevas de las vistas,
 * del código (app/, bootstrap/) y de los catálogos que se traducen al mostrarlos
 * (Modulos, Bitacora, LimitesPlan, Valores...): ver clavesDeCatalogos().
 */
final class Traducciones
{
    public const ARCHIVO = 'es.json';

    /**
     * Claves usadas con la función de traducción (comillas simples o dobles) en vistas y código, más los catálogos.
     *
     * @return list<string>
     */
    public static function claves(): array
    {
        $claves = self::clavesDeCatalogos();
        $archivos = array_merge(
            File::allFiles(resource_path('views')),
            File::allFiles(app_path()),
            [new \SplFileInfo(base_path('bootstrap/app.php'))],
        );
        foreach ($archivos as $archivo) {
            if (! str_ends_with($archivo->getFilename(), '.php')) {
                continue;
            }
            $codigo = File::get($archivo->getPathname());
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

    /**
     * Textos de constantes que se traducen al mostrarlos con __($texto): el
     * buscador de llamadas con texto fijo no los ve.
     *
     * @return list<string>
     */
    public static function clavesDeCatalogos(): array
    {
        return array_merge(
            array_column(Modulos::CATALOGO, 0),
            array_column(Modulos::CATALOGO, 1),
            array_values(Bitacora::MODULOS),
            array_column(Bitacora::EVENTOS, 0),
            array_values(Bitacora::CAMPOS),
            array_column(LimitesPlan::LIMITES, 0),
            array_column(AbilitiesApi::TODAS, 1),
            array_column(Paises::LISTA, 'nombre'),
            array_values(Permisos::NOMBRES),
            array_values(Valores::TEXTOS),
            array_values(EntregaService::TEXTOS),
        );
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
        return array_values(array_diff(self::claves(), array_keys(self::leer())));
    }
}
