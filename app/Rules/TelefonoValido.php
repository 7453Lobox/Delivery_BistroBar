<?php

namespace App\Rules;

use App\Support\Telefono;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * F3-05: el teléfono se entiende como número del país de la empresa (o trae
 * su prefijo internacional). El formulario lo guarda luego en E.164.
 */
class TelefonoValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! Telefono::esValido($value)) {
            $fail(__('El teléfono no es válido. Si es de otro país, escríbelo con su prefijo (+57, +52, +34...).'));
        }
    }
}
