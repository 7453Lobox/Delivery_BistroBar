<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * F1-22: saca el volcado SQL de un backup de spatie/laravel-backup.
 *
 * El backup es un .zip (cifrado con BACKUP_ARCHIVE_PASSWORD si está puesta) que
 * trae db-dumps/<conexion>-<base>.sql.gz y los archivos subidos. También se
 * aceptan un .sql.gz o un .sql sueltos.
 */
final class ArchivoBackup
{
    public static function sql(string $ruta, ?string $clave = null): string
    {
        $nombre = strtolower($ruta);

        if (str_ends_with($nombre, '.zip')) {
            return self::desdeZip($ruta, $clave);
        }

        $contenido = (string) file_get_contents($ruta);

        return str_ends_with($nombre, '.gz') ? self::descomprimir($contenido, $ruta) : $contenido;
    }

    private static function desdeZip(string $ruta, ?string $clave): string
    {
        $zip = new ZipArchive;
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException(__('No se pudo abrir el backup :archivo.', ['archivo' => basename($ruta)]));
        }

        try {
            if (filled($clave)) {
                $zip->setPassword((string) $clave);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                // Un backup hecho en Windows usa \ en las rutas
                $entrada = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (! str_starts_with($entrada, 'db-dumps/') || ! preg_match('/\.sql(\.gz)?$/', $entrada)) {
                    continue;
                }

                $contenido = $zip->getFromIndex($i);
                if ($contenido === false) {
                    throw new RuntimeException(__('No se pudo leer el volcado del backup: revisa BACKUP_ARCHIVE_PASSWORD.'));
                }

                return str_ends_with($entrada, '.gz') ? self::descomprimir($contenido, $entrada) : $contenido;
            }
        } finally {
            $zip->close();
        }

        throw new RuntimeException(__('El backup no trae un volcado de la base de datos.'));
    }

    private static function descomprimir(string $contenido, string $nombre): string
    {
        $sql = @gzdecode($contenido);
        if ($sql === false) {
            throw new RuntimeException(__('El volcado :archivo está dañado.', ['archivo' => basename($nombre)]));
        }

        return $sql;
    }
}
