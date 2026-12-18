<?php

namespace App\Exceptions;

use DomainException;

/**
 * F4-07: el pago no se puede registrar (sobrepago, pedido cancelado o ya pagado...).
 * El mensaje se muestra tal cual al usuario.
 */
class PagoInvalido extends DomainException
{
}
