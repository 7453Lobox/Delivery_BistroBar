<?php

use App\Support\IndiceBusqueda;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F1-20: teléfono y dirección de los clientes cifrados en la base, con un índice
 * ciego (HMAC) para poder seguir buscando por teléfono. También se cifra la dirección
 * de entrega que cada pedido copia del cliente.
 *
 * IMPORTANTE: los datos quedan cifrados con APP_KEY. Sin esa llave no se pueden leer,
 * tampoco desde un backup: guardar una copia segura del APP_KEY de producción.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Un valor cifrado ocupa ~200 caracteres: las columnas cortas pasan a text.
        Schema::table('clientes', function (Blueprint $t) {
            $t->text('telefono')->change();
            $t->text('telefono_alt')->nullable()->change();
            $t->text('referencia')->nullable()->change();
            $t->char('telefono_hash', 64)->nullable()->index()->after('telefono');
            $t->char('telefono_alt_hash', 64)->nullable()->index()->after('telefono_alt');
        });
        Schema::table('pedidos', function (Blueprint $t) {
            $t->text('referencia_entrega')->nullable()->change();
        });

        DB::table('clientes')->orderBy('id')
            ->select('id', 'telefono', 'telefono_alt', 'direccion', 'referencia')
            ->chunkById(200, function ($filas) {
                foreach ($filas as $f) {
                    $telefono = $this->descifrar($f->telefono);
                    $alterno = $this->descifrar($f->telefono_alt);
                    DB::table('clientes')->where('id', $f->id)->update([
                        'telefono' => $this->cifrar($telefono),
                        'telefono_alt' => $this->cifrar($alterno),
                        'direccion' => $this->cifrar($this->descifrar($f->direccion)),
                        'referencia' => $this->cifrar($this->descifrar($f->referencia)),
                        'telefono_hash' => IndiceBusqueda::telefono($telefono),
                        'telefono_alt_hash' => IndiceBusqueda::telefono($alterno),
                    ]);
                }
            });

        DB::table('pedidos')->orderBy('id')
            ->select('id', 'direccion_entrega', 'referencia_entrega')
            ->chunkById(200, function ($filas) {
                foreach ($filas as $f) {
                    DB::table('pedidos')->where('id', $f->id)->update([
                        'direccion_entrega' => $this->cifrar($this->descifrar($f->direccion_entrega)),
                        'referencia_entrega' => $this->cifrar($this->descifrar($f->referencia_entrega)),
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('clientes')->orderBy('id')
            ->select('id', 'telefono', 'telefono_alt', 'direccion', 'referencia')
            ->chunkById(200, function ($filas) {
                foreach ($filas as $f) {
                    DB::table('clientes')->where('id', $f->id)->update([
                        'telefono' => $this->descifrar($f->telefono),
                        'telefono_alt' => $this->descifrar($f->telefono_alt),
                        'direccion' => $this->descifrar($f->direccion),
                        'referencia' => $this->descifrar($f->referencia),
                    ]);
                }
            });
        DB::table('pedidos')->orderBy('id')
            ->select('id', 'direccion_entrega', 'referencia_entrega')
            ->chunkById(200, function ($filas) {
                foreach ($filas as $f) {
                    DB::table('pedidos')->where('id', $f->id)->update([
                        'direccion_entrega' => $this->descifrar($f->direccion_entrega),
                        'referencia_entrega' => $this->descifrar($f->referencia_entrega),
                    ]);
                }
            });

        Schema::table('clientes', function (Blueprint $t) {
            $t->dropIndex(['telefono_hash']);
            $t->dropIndex(['telefono_alt_hash']);
            $t->dropColumn(['telefono_hash', 'telefono_alt_hash']);
            $t->string('telefono', 20)->change();
            $t->string('telefono_alt', 20)->nullable()->change();
            $t->string('referencia', 255)->nullable()->change();
        });
        Schema::table('pedidos', function (Blueprint $t) {
            $t->string('referencia_entrega', 255)->nullable()->change();
        });
    }

    /** Igual que el cast "encrypted" de Eloquent. */
    private function cifrar(?string $valor): ?string
    {
        return $valor === null ? null : Crypt::encryptString($valor);
    }

    /** Devuelve el texto plano; si el valor no estaba cifrado, lo deja tal cual. */
    private function descifrar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        try {
            return Crypt::decryptString($valor);
        } catch (DecryptException) {
            return $valor;
        }
    }
};
