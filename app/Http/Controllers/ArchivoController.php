<?php

namespace App\Http\Controllers;

use App\Models\Repartidor;
use App\Support\ArchivosEmpresa;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega archivos privados de la empresa (F2-06).
 *
 * El modelo llega por su ULID y con el filtro de empresa: el de otra empresa
 * responde 404 antes de llegar aquí. Además se comprueba que el archivo esté
 * en la carpeta de esa empresa.
 */
class ArchivoController extends Controller
{
    public function fotoRepartidor(Repartidor $repartidor): StreamedResponse
    {
        $ruta = $repartidor->foto;
        $disco = Storage::disk(ArchivosEmpresa::PRIVADO);

        abort_unless(
            $ruta && $repartidor->empresa && ArchivosEmpresa::esDeEmpresa($ruta, $repartidor->empresa) && $disco->exists($ruta),
            404
        );

        return $disco->response($ruta, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
