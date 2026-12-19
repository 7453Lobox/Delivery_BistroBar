<?php

namespace App\Support;

use App\Exceptions\SinEmpresa;
use App\Models\Empresa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Archivos de cada empresa en su propia carpeta (F2-06):
 * empresas/{ulid de la empresa}/{tipo}/{nombre aleatorio}.
 *
 * Dos discos según quién debe verlos:
 *  - PUBLICO ("public", storage/app/public): imágenes del catálogo (productos,
 *    logo), que se muestran a clientes y por la API de integraciones.
 *  - PRIVADO ("local", storage/app/private): datos personales (fotos de
 *    repartidores). No tienen URL pública: los entrega ArchivoController
 *    solo a usuarios conectados de la misma empresa.
 *
 * El nombre del archivo lo pone Laravel (40 caracteres aleatorios), nunca el usuario.
 */
class ArchivosEmpresa
{
    public const PUBLICO = 'public';

    public const PRIVADO = 'local';

    public static function carpeta(string $tipo, ?Empresa $empresa = null): string
    {
        $empresa ??= EmpresaActual::empresa() ?? throw SinEmpresa::alCrear("archivos de {$tipo}");

        return 'empresas/'.$empresa->ulid.'/'.$tipo;
    }

    /** Guarda el archivo subido en la carpeta de la empresa actual y devuelve su ruta. */
    public static function guardar(UploadedFile $archivo, string $tipo, string $disco): string
    {
        $ruta = $archivo->store(self::carpeta($tipo), $disco);

        if (! is_string($ruta)) {
            throw new RuntimeException("No se pudo guardar el archivo de {$tipo}.");
        }

        return $ruta;
    }

    /**
     * URL de un archivo del disco público en la dirección desde la que se está
     * viendo (la principal o la de la empresa). Storage::url() usaría siempre
     * APP_URL, y en crm-happywok.xatrix.co la CSP (img-src 'self') bloquearía
     * una imagen de delibistro.xatrix.co.
     */
    public static function urlPublica(string $ruta): string
    {
        return asset('storage/'.ltrim($ruta, '/'));
    }

    public static function borrar(?string $ruta, string $disco): void
    {
        if ($ruta) {
            Storage::disk($disco)->delete($ruta);
        }
    }

    /** La ruta está dentro de la carpeta de esa empresa (defensa extra al servir archivos). */
    public static function esDeEmpresa(string $ruta, Empresa $empresa): bool
    {
        return str_starts_with($ruta, 'empresas/'.$empresa->ulid.'/') && ! str_contains($ruta, '..');
    }
}
