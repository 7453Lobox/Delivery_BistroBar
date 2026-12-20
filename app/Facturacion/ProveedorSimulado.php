<?php

namespace App\Facturacion;

use App\Models\Factura;

/**
 * F3-09: proveedor de prueba. No envía nada a la DIAN: genera un código parecido
 * al CUFE (SHA-384 de los datos) y marca la factura como "simulada" (sin validez
 * fiscal). Sirve para probar el flujo hasta que el contador elija el proveedor real.
 */
class ProveedorSimulado implements ProveedorFacturacion
{
    public function clave(): string
    {
        return 'simulado';
    }

    public function esReal(): bool
    {
        return false;
    }

    public function emitir(Factura $factura): ResultadoFacturacion
    {
        $cufe = hash('sha384', implode('|', [
            $factura->numero_completo, $factura->created_at?->toIso8601String(), $factura->total,
            $factura->impuesto, $factura->cliente_documento, $factura->empresa_id,
        ]));

        return new ResultadoFacturacion(true, $cufe, __('Factura simulada: no se envió a la DIAN.'), ['simulado' => true]);
    }
}
