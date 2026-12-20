<?php

namespace App\Support;

use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\Entrega;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

/**
 * F3-10: protección de datos personales (Ley 1581 de 2012 y Decreto 1377 de 2013
 * en Colombia; equivalentes en los demás países).
 *
 *  - Autorización: el cliente autoriza el tratamiento de sus datos (fecha y medio).
 *  - Derecho de acceso: exportar() reúne todos sus datos en un archivo.
 *  - Derecho de supresión: suprimir() borra sus datos personales. Los pedidos y
 *    pagos se conservan sin datos personales (contabilidad e impuestos).
 *  - Política de tratamiento: cada empresa publica la suya en /politica-de-datos.
 *
 * Los textos de la política son un BORRADOR: los revisa un abogado.
 */
final class ProteccionDatos
{
    /** Medios por los que el cliente dio la autorización. */
    public const MEDIOS = [
        'verbal' => 'De palabra (llamada o en persona)',
        'whatsapp' => 'Por WhatsApp',
        'escrito' => 'Por escrito o formulario',
        'otro' => 'Otro medio',
    ];

    public static function medio(?string $clave): string
    {
        return isset(self::MEDIOS[$clave]) ? __(self::MEDIOS[$clave]) : '—';
    }

    /** La política de la empresa, o el borrador de la plataforma con sus datos. */
    public static function politica(?Empresa $empresa): string
    {
        if ($empresa && filled($empresa->politica_datos)) {
            return (string) $empresa->politica_datos;
        }

        return self::borrador($empresa);
    }

    public static function borrador(?Empresa $empresa): string
    {
        $nombre = $empresa->nombre ?? config('app.name');
        $correo = $empresa ? EmpresaActual::con($empresa, fn () => Configuracion::obtener('empresa_email')) : null;

        return __("POLÍTICA DE TRATAMIENTO DE DATOS PERSONALES — BORRADOR (debe revisarlo un abogado antes de publicarlo)\n\n1. Responsable\n:empresa es responsable del tratamiento de los datos personales de sus clientes. Contacto para consultas y reclamos: :correo.\n\n2. Datos que tratamos\nNombre, teléfono, correo electrónico, dirección de entrega y el historial de pedidos y pagos.\n\n3. Para qué los usamos\nPara recibir, preparar, entregar y cobrar los pedidos, comunicarnos con el cliente sobre ellos y cumplir obligaciones contables y tributarias. Solo enviamos publicidad a quien lo haya autorizado expresamente.\n\n4. Derechos del titular\nConocer, actualizar, rectificar y suprimir sus datos, solicitar prueba de la autorización, ser informado del uso que se les da, revocar la autorización y presentar quejas ante la autoridad de protección de datos (en Colombia, la Superintendencia de Industria y Comercio).\n\n5. Cómo ejercerlos\nEscribiendo a :correo. Las consultas se responden en un máximo de diez (10) días hábiles y los reclamos en quince (15) días hábiles.\n\n6. Seguridad\nLos teléfonos y direcciones se guardan cifrados y solo los ve el personal que atiende los pedidos.\n\n7. Conservación\nLos datos se conservan mientras el cliente siga pidiendo o hasta que solicite su supresión. Los registros de pedidos y pagos se conservan sin datos personales el tiempo que exija la ley.\n\n8. Vigencia\nEsta política rige desde su publicación.", [
            'empresa' => $nombre,
            'correo' => $correo ?: __('el correo de contacto de la empresa'),
        ]);
    }

    /**
     * Todos los datos del cliente (derecho de acceso).
     *
     * @return array<string, mixed>
     */
    public static function exportar(Cliente $cliente): array
    {
        $pedidos = Pedido::query()->where('cliente_id', $cliente->id)->with(['items', 'pagos', 'entregas'])->orderBy('id')->get();

        return [
            'generado' => now()->toIso8601String(),
            'empresa' => EmpresaActual::empresa()?->nombre,
            'cliente' => [
                'nombre' => $cliente->nombre,
                'apellido' => $cliente->apellido,
                'email' => $cliente->email,
                'telefono' => $cliente->telefono,
                'telefono_alterno' => $cliente->telefono_alt,
                'direccion' => $cliente->direccion,
                'referencia' => $cliente->referencia,
                'barrio' => $cliente->distrito,
                'ciudad' => $cliente->ciudad,
                'codigo_postal' => $cliente->codigo_postal,
                'tipo' => $cliente->tipo,
                'notas' => $cliente->notas,
                'registrado' => $cliente->created_at?->toIso8601String(),
                'autorizacion_datos' => $cliente->autoriza_datos_at?->toIso8601String(),
                'autorizacion_medio' => $cliente->autoriza_datos_medio,
                'acepta_publicidad' => $cliente->acepta_publicidad,
            ],
            'pedidos' => $pedidos->map(fn (Pedido $p) => [
                'numero' => $p->numero,
                'fecha' => $p->created_at?->toIso8601String(),
                'estado' => $p->estado,
                'direccion_entrega' => $p->direccion_entrega,
                'referencia_entrega' => $p->referencia_entrega,
                'total' => $p->total,
                'moneda' => $p->moneda,
                'metodo_pago' => $p->tipo_pago,
                'notas' => $p->notas,
                'productos' => $p->items->map(fn ($i) => ['producto' => $i->nombre_producto, 'cantidad' => $i->cantidad, 'subtotal' => $i->subtotal])->all(),
                'pagos' => $p->pagos->map(fn ($pg) => ['fecha' => $pg->created_at?->toIso8601String(), 'metodo' => $pg->metodo, 'monto' => $pg->monto])->all(),
                'entregas' => $p->entregas->map(fn (Entrega $e) => ['estado' => $e->estado, 'comentario' => $e->comentario_cliente, 'calificacion' => $e->calificacion])->all(),
            ])->all(),
        ];
    }

    /**
     * Borra los datos personales del cliente (derecho de supresión). Los pedidos y
     * pagos quedan, sin dirección ni notas, para la contabilidad. Los cambios no
     * pasan por la bitácora (guardaría los datos viejos): queda un solo registro.
     */
    public static function suprimir(Cliente $cliente): void
    {
        DB::transaction(function () use ($cliente) {
            activity()->withoutLogs(function () use ($cliente) {
                $cliente->forceFill([
                    'nombre' => __('Cliente suprimido'),
                    'apellido' => null,
                    'email' => null,
                    'telefono' => '',
                    'telefono_hash' => null,
                    'telefono_alt' => null,
                    'telefono_alt_hash' => null,
                    'direccion' => '',
                    'referencia' => null,
                    'distrito' => null,
                    'codigo_postal' => null,
                    'latitud' => null,
                    'longitud' => null,
                    'notas' => null,
                    'activo' => false,
                    'acepta_publicidad' => false,
                    'anonimizado_at' => now(),
                ])->saveQuietly();

                Pedido::query()->where('cliente_id', $cliente->id)->get()->each(function (Pedido $pedido) {
                    $pedido->forceFill([
                        'direccion_entrega' => '',
                        'referencia_entrega' => null,
                        'codigo_postal_entrega' => null,
                        'notas' => null,
                    ])->saveQuietly();

                    $pedido->entregas()->get()->each(fn (Entrega $e) => $e->forceFill([
                        'observaciones' => null, 'comentario_cliente' => null, 'firma_cliente' => null, 'foto_evidencia' => null,
                    ])->saveQuietly());
                });
            });

            activity('clientes')->event('datos_suprimidos')->performedOn($cliente)
                ->log('suprimió los datos personales del cliente (derecho de supresión)');
        });
    }
}
