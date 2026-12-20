<?php

namespace App\Services;

use App\Exceptions\FacturaInvalida;
use App\Facturacion\ProveedorFacturacion;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\ResolucionFacturacion;
use App\Support\EmpresaActual;
use App\Support\Secuencia;
use Illuminate\Support\Facades\DB;

/**
 * F3-09: emite la factura electrónica de un pedido.
 *
 * 1. Revisa que se pueda: módulo activo, datos fiscales de la empresa, pedido no
 *    cancelado y sin factura, resolución vigente con números disponibles.
 * 2. En una transacción toma el siguiente número del rango (con bloqueo) y crea la
 *    factura "pendiente" con los datos del momento.
 * 3. Fuera de la transacción la envía al proveedor y guarda la respuesta. Si el
 *    proveedor falla, la factura queda en "error" y se puede reintentar: el número
 *    ya está asignado y no se pierde ni se repite.
 */
class FacturacionService
{
    public function __construct(private ProveedorFacturacion $proveedor) {}

    public function emitir(Pedido $pedido): Factura
    {
        $empresa = EmpresaActual::empresa() ?? throw new FacturaInvalida(__('No hay empresa seleccionada.'));

        if (blank($empresa->nit) || blank($empresa->razon_social)) {
            throw new FacturaInvalida(__('Completa los datos fiscales de la empresa (NIT y razón social) en Configuración.'));
        }
        if ($pedido->estado === 'cancelado') {
            throw new FacturaInvalida(__('No se factura un pedido cancelado.'));
        }
        if (Factura::query()->where('pedido_id', $pedido->id)->exists()) {
            throw new FacturaInvalida(__('Este pedido ya tiene factura.'));
        }

        $resolucion = ResolucionFacturacion::query()->where('activa', true)->orderByDesc('id')->get()
            ->first(fn (ResolucionFacturacion $r) => $r->vigente())
            ?? throw new FacturaInvalida(__('No hay una resolución de facturación vigente. Agrégala en Configuración.'));

        $factura = DB::transaction(function () use ($pedido, $resolucion) {
            $numero = Secuencia::siguiente($resolucion->claveSecuencia());
            if ($numero > $resolucion->hasta) {
                throw new FacturaInvalida(__('Se agotó el rango de la resolución :resolucion (hasta el :hasta). Pide una nueva a la DIAN.', [
                    'resolucion' => $resolucion->numero_resolucion, 'hasta' => $resolucion->hasta,
                ]));
            }

            $cliente = $pedido->cliente;
            $final = config('facturacion.consumidor_final');
            $conDocumento = filled($cliente?->numero_documento);

            return Factura::create([
                'pedido_id' => $pedido->id,
                'resolucion_id' => $resolucion->id,
                'prefijo' => $resolucion->prefijo,
                'numero' => $numero,
                'numero_completo' => $resolucion->prefijo.$numero,
                'cliente_nombre' => $conDocumento ? $cliente->nombre_completo : __($final['nombre']),
                'cliente_tipo_documento' => $conDocumento ? $cliente->tipo_documento : $final['tipo'],
                'cliente_documento' => $conDocumento ? $cliente->numero_documento : $final['numero'],
                'cliente_email' => $cliente?->email,
                'subtotal' => $pedido->subtotal,
                'descuento' => $pedido->descuento,
                'costo_envio' => $pedido->costo_delivery,
                'impuesto' => $pedido->impuesto,
                'total' => $pedido->total,
                'moneda' => $pedido->moneda,
                'estado' => 'pendiente',
                'proveedor' => $this->proveedor->clave(),
                'user_id' => auth()->id(),
            ]);
        });

        return $this->enviar($factura);
    }

    /** Envía (o reenvía) la factura al proveedor y guarda el resultado. */
    public function enviar(Factura $factura): Factura
    {
        if (! $factura->reintentable()) {
            throw new FacturaInvalida(__('Esta factura ya fue emitida.'));
        }

        $factura->intentos++;
        try {
            $resultado = $this->proveedor->emitir($factura);
        } catch (\Throwable $e) {
            report($e);
            $factura->fill(['estado' => 'error', 'error' => mb_substr($e->getMessage(), 0, 1000)])->save();

            return $factura;
        }

        $factura->fill([
            'estado' => $resultado->aceptada ? ($this->proveedor->esReal() ? 'emitida' : 'simulada') : 'rechazada',
            'cufe' => $resultado->cufe,
            'emitida_at' => $resultado->aceptada ? now() : null,
            'respuesta' => $resultado->respuesta,
            'error' => $resultado->aceptada ? null : $resultado->mensaje,
            'proveedor' => $this->proveedor->clave(),
        ])->save();

        return $factura;
    }

    /** Números que le quedan a una resolución. */
    public static function disponibles(ResolucionFacturacion $resolucion): int
    {
        $usados = max(Secuencia::actual($resolucion->claveSecuencia()), $resolucion->desde - 1);

        return max(0, $resolucion->hasta - $usados);
    }
}
