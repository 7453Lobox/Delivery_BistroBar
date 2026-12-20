<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\App;

/**
 * F3-02: idioma de la interfaz.
 *
 * La empresa guarda el idioma en BCP 47 (es-CO); Laravel usa es_CO y busca
 * lang/es_CO.json. Las variantes solo traen los textos que cambian frente a
 * lang/es.json (el idioma de respaldo): ver Traducciones::VARIANTES.
 */
final class Idioma
{
    public const BASE = 'es';

    /** es-CO → es_CO; vacío → es. */
    public static function locale(?string $bcp47): string
    {
        $bcp47 = trim((string) $bcp47);

        return $bcp47 === '' ? self::BASE : str_replace('-', '_', $bcp47);
    }

    public static function deEmpresaActual(): string
    {
        return self::locale(EmpresaActual::empresa()?->idioma);
    }

    public static function aplicar(string $locale): void
    {
        App::setLocale($locale);
        Carbon::setLocale($locale);
    }
}
