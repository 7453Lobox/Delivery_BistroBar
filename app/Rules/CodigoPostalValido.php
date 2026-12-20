<?php

namespace App\Rules;

use App\Support\Direccion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** F3-06: código postal con la forma del país de la empresa (5 dígitos en MX y ES). */
class CodigoPostalValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Direccion::codigoPostalValido($value)) {
            $fail(__('El código postal no es válido.'));
        }
    }
}
