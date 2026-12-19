<?php

namespace App\Exceptions;

use DomainException;

/**
 * F2-10: la empresa llegó al límite de su plan (usuarios, repartidores,
 * pedidos del mes...). El mensaje se muestra tal cual al usuario.
 */
class LimiteDelPlan extends DomainException
{
    public function __construct(string $mensaje, public readonly string $limite = '')
    {
        parent::__construct($mensaje);
    }
}
