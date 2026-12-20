<?php

namespace App\Exceptions;

use DomainException;

/**
 * F3-09: la factura no se puede emitir (faltan datos fiscales, no hay resolución
 * vigente, se agotó el rango, el pedido está cancelado...). El mensaje se muestra
 * tal cual al usuario.
 */
class FacturaInvalida extends DomainException {}
