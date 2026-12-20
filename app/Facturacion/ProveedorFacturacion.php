<?php

namespace App\Facturacion;

use App\Models\Factura;

/**
 * F3-09: lo que debe hacer un proveedor de facturación electrónica autorizado
 * (en Colombia, un proveedor tecnológico habilitado por la DIAN: Siigo, Alegra,
 * Factus...). Cada uno se conecta con una clase que implementa esta interfaz y
 * se registra en config/facturacion.php. El proveedor arma el XML (UBL 2.1),
 * lo firma, lo envía a la DIAN y devuelve el CUFE.
 */
interface ProveedorFacturacion
{
    /** Nombre corto que se guarda en la factura. */
    public function clave(): string;

    /** ¿Tiene validez fiscal? (el simulado no). */
    public function esReal(): bool;

    /** Envía la factura. No lanza excepciones por un rechazo: lo informa en el resultado. */
    public function emitir(Factura $factura): ResultadoFacturacion;
}
