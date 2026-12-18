<?php

namespace App\Exceptions;

use DomainException;

/**
 * Cambio de estado no permitido por la máquina de estados (F4-01).
 * Su mensaje está en español y se puede mostrar tal cual al usuario:
 * bootstrap/app.php lo convierte en un 422 (JSON) o en un aviso de error (web).
 */
class TransicionInvalida extends DomainException
{
}
