<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * F2-06: mueve los archivos que ya existen a la carpeta de su empresa.
 *
 *  - Imágenes de productos: productos/x.jpg → empresas/{ulid}/productos/x.jpg (disco público).
 *  - Fotos de repartidores: pasan del disco público al privado,
 *    empresas/{ulid}/repartidores/x.jpg. Si la foto ya no existe, se quita la
 *    referencia (se mostrarán las iniciales).
 *
 * Se puede repetir sin daño: lo que ya está en empresas/ no se toca.
 */
return new class extends Migration
{
    public function up(): void
    {
        $publico = Storage::disk('public');
        $privado = Storage::disk('local');
        $privado->makeDirectory('empresas'); // la copia de seguridad incluye esta carpeta

        $ulids = DB::table('empresas')->pluck('ulid', 'id');

        foreach (DB::table('productos')->whereNotNull('imagen')->where('imagen', 'not like', 'empresas/%')->get(['id', 'empresa_id', 'imagen']) as $p) {
            if (! $publico->exists($p->imagen) || ! isset($ulids[$p->empresa_id])) {
                continue;
            }
            $destino = 'empresas/'.$ulids[$p->empresa_id].'/productos/'.basename($p->imagen);
            if ($publico->move($p->imagen, $destino)) {
                DB::table('productos')->where('id', $p->id)->update(['imagen' => $destino]);
            }
        }

        foreach (DB::table('repartidores')->whereNotNull('foto')->where('foto', 'not like', 'empresas/%')->get(['id', 'empresa_id', 'foto']) as $r) {
            if (! $publico->exists($r->foto) || ! isset($ulids[$r->empresa_id])) {
                DB::table('repartidores')->where('id', $r->id)->update(['foto' => null]);

                continue;
            }
            $destino = 'empresas/'.$ulids[$r->empresa_id].'/repartidores/'.basename($r->foto);
            if ($privado->put($destino, (string) $publico->get($r->foto))) {
                $publico->delete($r->foto);
                DB::table('repartidores')->where('id', $r->id)->update(['foto' => $destino]);
            }
        }
    }

    public function down(): void
    {
        // Los archivos se quedan en las carpetas de empresa: el código anterior los
        // buscaría en las carpetas viejas, así que no se recomienda volver atrás.
    }
};
