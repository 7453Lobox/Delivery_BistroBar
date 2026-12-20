<?php

use App\Support\Telefono;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * F3-05: los teléfonos guardados pasan a E.164 (+573001234567) con el país
 * de su empresa. Los que no se entienden como teléfono quedan como estaban.
 * El índice de búsqueda (últimos 9 dígitos) no cambia: el número es el mismo.
 * No hay vuelta atrás (down vacío): E.164 sigue siendo un teléfono válido.
 */
return new class extends Migration
{
    public function up(): void
    {
        $paises = DB::table('empresas')->pluck('pais', 'id');

        // Clientes: cifrados (cast encrypted = Crypt::encryptString)
        DB::table('clientes')->select(['id', 'empresa_id', 'telefono', 'telefono_alt'])->orderBy('id')
            ->chunkById(200, function ($clientes) use ($paises) {
                foreach ($clientes as $c) {
                    $cambios = [];
                    foreach (['telefono', 'telefono_alt'] as $campo) {
                        if ($c->{$campo} === null) {
                            continue;
                        }
                        try {
                            $actual = Crypt::decryptString($c->{$campo});
                        } catch (DecryptException) {
                            continue;
                        }
                        $nuevo = Telefono::normalizar($actual, $paises[$c->empresa_id] ?? 'CO');
                        if ($nuevo !== null && $nuevo !== $actual) {
                            $cambios[$campo] = Crypt::encryptString($nuevo);
                        }
                    }
                    if ($cambios) {
                        DB::table('clientes')->where('id', $c->id)->update($cambios);
                    }
                }
            });

        foreach (['repartidores' => ['telefono', 'telefono_alt'], 'users' => ['telefono']] as $tabla => $campos) {
            DB::table($tabla)->select(array_merge(['id', 'empresa_id'], $campos))->orderBy('id')
                ->chunkById(200, function ($filas) use ($tabla, $campos, $paises) {
                    foreach ($filas as $f) {
                        $cambios = [];
                        foreach ($campos as $campo) {
                            $nuevo = Telefono::normalizar($f->{$campo}, $paises[$f->empresa_id] ?? 'CO');
                            if ($f->{$campo} !== null && $nuevo !== $f->{$campo}) {
                                $cambios[$campo] = $nuevo;
                            }
                        }
                        if ($cambios) {
                            DB::table($tabla)->where('id', $f->id)->update($cambios);
                        }
                    }
                });
        }
    }

    public function down(): void {}
};
