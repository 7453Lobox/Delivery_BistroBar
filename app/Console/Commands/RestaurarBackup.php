<?php

namespace App\Console\Commands;

use App\Support\ArchivoBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Restaura un backup .sql usando el cliente oficial de MySQL.
 * Reemplaza la restauración que antes se hacía desde el navegador (F0-05).
 */
class RestaurarBackup extends Command
{
    protected $signature = 'crm:restaurar-backup
                            {archivo : Backup (.zip, .sql.gz o .sql): ruta completa, nombre en storage/app/backups o, con --disco, ruta dentro de ese disco}
                            {--disco= : Descarga el backup de ese disco (p. ej. r2) antes de restaurar}
                            {--mysql=mysql : Ruta del ejecutable de MySQL si no está en el PATH}
                            {--force : No pedir confirmación}';

    protected $description = 'Restaura la base de datos desde un backup .zip (cifrado o no), .sql.gz o .sql (sobrescribe los datos actuales)';

    public function handle(): int
    {
        $archivo = (string) $this->argument('archivo');
        $temporal = null;

        if ($disco = $this->option('disco')) {
            // F1-22: trae el backup de R2 (u otro disco) a una carpeta temporal
            if (! Storage::disk($disco)->exists($archivo)) {
                $this->error("No está '{$archivo}' en el disco {$disco}. Mira la lista con: php artisan crm:probar-r2");

                return self::FAILURE;
            }
            $temporal = storage_path('app/backup-temp/'.basename($archivo));
            File::ensureDirectoryExists(dirname($temporal));
            File::put($temporal, (string) Storage::disk($disco)->get($archivo));
            $ruta = $temporal;
        } else {
            $ruta = File::exists($archivo)
                ? $archivo
                : storage_path('app/backups/'.basename($archivo));
        }

        if (! File::exists($ruta)) {
            $this->error("No se encontró el archivo: {$ruta}");

            return self::FAILURE;
        }

        $conexion = config('database.default');
        $db = config("database.connections.{$conexion}");

        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            $this->error('Este comando solo funciona con MySQL o MariaDB.');

            return self::FAILURE;
        }

        $this->warn("Se va a restaurar '{$ruta}' sobre la base '{$db['database']}'.");
        $this->warn('Todos los datos actuales de esa base serán reemplazados.');

        if (! $this->option('force') && ! $this->confirm('¿Continuar?', false)) {
            File::delete(array_filter([$temporal]));
            $this->info('Restauración cancelada.');

            return self::SUCCESS;
        }

        try {
            $sql = ArchivoBackup::sql($ruta, config('backup.backup.password'));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            if ($temporal) {
                File::delete($temporal);
            }
        }

        $resultado = Process::timeout(600)
            ->env(['MYSQL_PWD' => (string) ($db['password'] ?? '')])
            ->input($sql)
            ->run([
                $this->option('mysql'),
                '--host='.$db['host'],
                '--port='.$db['port'],
                '--user='.$db['username'],
                '--default-character-set=utf8mb4',
                $db['database'],
            ]);

        if ($resultado->failed()) {
            $this->error('La restauración falló:');
            $this->line($resultado->errorOutput());

            return self::FAILURE;
        }

        Artisan::call('cache:clear');
        $this->info('Backup restaurado. Los usuarios deben volver a iniciar sesión.');

        return self::SUCCESS;
    }
}
