<?php

namespace App\Exceptions;

use DomainException;

/**
 * F4-04: el cupón no se puede usar (no existe, vencido, sin usos, monto mínimo...).
 * El mensaje se muestra tal cual al usuario.
 */
class CuponInvalido extends DomainException
{
}
