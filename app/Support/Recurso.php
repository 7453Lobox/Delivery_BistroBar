<?php

namespace App\Support;

/**
 * Dirección de un archivo de public/ con su versión (fecha de modificación),
 * para que el navegador descargue el nuevo después de cada actualización en
 * vez de usar la copia guardada.
 */
final class Recurso
{
    public static function url(string $ruta): string
    {
        $archivo = public_path($ruta);

        return asset($ruta).(is_file($archivo) ? '?v='.filemtime($archivo) : '');
    }
}
