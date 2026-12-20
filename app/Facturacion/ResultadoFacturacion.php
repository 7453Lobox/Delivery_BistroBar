<?php

namespace App\Facturacion;

/** F3-09: respuesta del proveedor al emitir una factura. */
final readonly class ResultadoFacturacion
{
    /**
     * @param  array<string, mixed>  $respuesta  lo que devolvió el proveedor (se guarda para revisar)
     */
    public function __construct(
        public bool $aceptada,
        public ?string $cufe = null,
        public ?string $mensaje = null,
        public array $respuesta = [],
    ) {}
}
