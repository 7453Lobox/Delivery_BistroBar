<?php

use App\Support\ArchivoBackup;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/*
| F1-22: backups cifrados en R2 y restauración desde el .zip.
*/

function zipDeBackup(string $ruta, string $sql, ?string $clave): void
{
    $zip = new ZipArchive;
    $zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('db-dumps/mysql-delivery_crm.sql.gz', gzencode($sql));
    $zip->addFromString('public/logo.png', 'imagen');
    if ($clave) {
        $zip->setPassword($clave);
        foreach (['db-dumps/mysql-delivery_crm.sql.gz', 'public/logo.png'] as $nombre) {
            $zip->setEncryptionName($nombre, ZipArchive::EM_AES_256);
        }
    }
    $zip->close();
}

beforeEach(function () {
    $this->carpeta = storage_path('framework/testing/backups-'.uniqid());
    File::ensureDirectoryExists($this->carpeta);
});

afterEach(fn () => File::deleteDirectory($this->carpeta));

it('saca el volcado SQL de un backup cifrado con la contraseña', function () {
    $ruta = $this->carpeta.'/backup.zip';
    zipDeBackup($ruta, 'INSERT INTO prueba VALUES (1);', 'Clave-Larga-2026');

    expect(ArchivoBackup::sql($ruta, 'Clave-Larga-2026'))->toBe('INSERT INTO prueba VALUES (1);');
});

it('con la contraseña equivocada avisa en vez de restaurar basura', function () {
    $ruta = $this->carpeta.'/backup.zip';
    zipDeBackup($ruta, 'SELECT 1;', 'Clave-Larga-2026');

    expect(fn () => ArchivoBackup::sql($ruta, 'otra'))->toThrow(RuntimeException::class);
});

it('lee backups sin cifrar y volcados .sql.gz sueltos', function () {
    zipDeBackup($this->carpeta.'/simple.zip', 'SELECT 2;', null);
    File::put($this->carpeta.'/volcado.sql.gz', gzencode('SELECT 3;'));

    expect(ArchivoBackup::sql($this->carpeta.'/simple.zip'))->toBe('SELECT 2;')
        ->and(ArchivoBackup::sql($this->carpeta.'/volcado.sql.gz'))->toBe('SELECT 3;');
});

it('el disco r2 y el comando de prueba están configurados', function () {
    expect(config('filesystems.disks.r2.driver'))->toBe('s3')
        ->and(config('filesystems.disks.r2.region'))->toBe('auto')
        ->and(config('backup.backup.destination.continue_on_failure'))->toBeTrue();

    config(['filesystems.disks.r2.key' => null]);
    $this->artisan('crm:probar-r2')->expectsOutputToContain('Faltan datos de R2')->assertFailed();
});

it('crm:probar-r2 escribe, lee, borra y lista los backups', function () {
    Storage::fake('r2');
    config([
        'filesystems.disks.r2.key' => 'k', 'filesystems.disks.r2.secret' => 's',
        'filesystems.disks.r2.bucket' => 'b', 'filesystems.disks.r2.endpoint' => 'https://x.r2.cloudflarestorage.com',
        'backup.backup.destination.disks' => ['local', 'r2'], 'backup.backup.password' => 'x',
    ]);
    Storage::disk('r2')->put('crm-delivery/2026-12-20-01-30-00.zip', 'zip');

    $this->artisan('crm:probar-r2')
        ->expectsOutputToContain('Conexión con R2 correcta')
        ->expectsOutputToContain('2026-12-20-01-30-00.zip')
        ->assertSuccessful();

    expect(Storage::disk('r2')->allFiles('prueba-conexion'))->toBe([]);
});

it('lee un backup hecho en Windows (rutas con \\)', function () {
    $ruta = $this->carpeta.'/windows.zip';
    $zip = new ZipArchive;
    $zip->open($ruta, ZipArchive::CREATE);
    $zip->addFromString('db-dumps\\mysql-delivery_crm.sql.gz', gzencode('SELECT 4;'));
    $zip->close();

    expect(ArchivoBackup::sql($ruta))->toBe('SELECT 4;');
});
