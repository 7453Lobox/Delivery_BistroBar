<?php

namespace App\Exceptions;

use LogicException;

/** Se intentó crear un registro de empresa sin saber a qué empresa pertenece. */
class SinEmpresa extends LogicException
{
    public static function alCrear(string $modelo): self
    {
        return new self("No se puede crear {$modelo} sin una empresa: fija una con EmpresaActual::fijar() o EmpresaActual::con().");
    }

    public static function alMover(string $modelo): self
    {
        return new self("Un registro de {$modelo} no se puede pasar a otra empresa.");
    }
}
