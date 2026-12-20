<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * F1-22: comprueba la conexión con Cloudflare R2 (escribe, lee y borra un archivo
 * de prueba) y lista los backups guardados allí.
 */
class ProbarR2 extends Command
{
    protected $signature = 'crm:probar-r2 {--disco=r2 : Disco a probar}';

    protected $description = 'Comprueba la conexión con Cloudflare R2 y lista los backups guardados';

    public function handle(): int
    {
        $nombreDisco = (string) $this->option('disco');
        $config = config("filesystems.disks.{$nombreDisco}");

        if (! is_array($config)) {
            $this->error("No existe el disco {$nombreDisco} en config/filesystems.php.");

            return self::FAILURE;
        }

        $this->table(['Ajuste', 'Valor'], [
            ['Bucket (R2_BUCKET)', $config['bucket'] ?: '(vacío)'],
            ['Endpoint (R2_ENDPOINT)', $config['endpoint'] ?: '(vacío)'],
            ['Llave (R2_ACCESS_KEY_ID)', filled($config['key']) ? '(configurada)' : '(vacía)'],
            ['Secreto (R2_SECRET_ACCESS_KEY)', filled($config['secret']) ? '(configurado)' : '(vacío)'],
            ['Backups a (BACKUP_DISCOS)', implode(', ', (array) config('backup.backup.destination.disks'))],
            ['Cifrado (BACKUP_ARCHIVE_PASSWORD)', filled(config('backup.backup.password')) ? '(configurado)' : 'SIN CIFRAR'],
        ]);

        if (blank($config['bucket']) || blank($config['endpoint']) || blank($config['key']) || blank($config['secret'])) {
            $this->error('Faltan datos de R2 en el .env. Después de ponerlos: php artisan optimize');

            return self::FAILURE;
        }

        $disco = Storage::disk($nombreDisco);
        $prueba = 'prueba-conexion/'.Str::random(12).'.txt';

        try {
            $disco->put($prueba, 'prueba '.now()->toIso8601String());
            $leido = $disco->get($prueba);
            $disco->delete($prueba);
        } catch (\Throwable $e) {
            $this->error('No se pudo usar R2: '.Str::limit($e->getMessage(), 300));
            $this->line('Revisa el endpoint, el nombre del bucket y que el token tenga Object Read & Write sobre ese bucket.');

            return self::FAILURE;
        }

        if (! is_string($leido) || ! str_starts_with($leido, 'prueba ')) {
            $this->error('Se escribió en R2 pero no se pudo leer lo mismo.');

            return self::FAILURE;
        }

        $this->info('Conexión con R2 correcta (escribir, leer y borrar).');

        if (! in_array($nombreDisco, (array) config('backup.backup.destination.disks'), true)) {
            $this->warn("Los backups todavía no se copian a {$nombreDisco}: pon BACKUP_DISCOS=local,{$nombreDisco} en el .env.");
        }
        if (blank(config('backup.backup.password'))) {
            $this->warn('Los backups no están cifrados: pon BACKUP_ARCHIVE_PASSWORD en el .env (y guárdala fuera del servidor).');
        }

        $backups = collect($disco->allFiles(config('backup.backup.name')))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))->sort()->values();

        if ($backups->isEmpty()) {
            $this->line('Aún no hay backups en R2. Para crear uno ahora: php artisan backup:run');
        } else {
            $this->table(['Backup en R2', 'Tamaño'], $backups->map(fn ($f) => [
                $f, number_format($disco->size($f) / 1048576, 2).' MB',
            ])->all());
        }

        return self::SUCCESS;
    }
}
