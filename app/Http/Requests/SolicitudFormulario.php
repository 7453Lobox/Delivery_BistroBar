<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * F1-14: base de todos los formularios del sistema.
 *
 * Aquí solo se valida la forma de los datos. Quién puede enviarlos lo deciden
 * los permisos de la ruta (can:...) y las policies del controlador, así que
 * authorize() devuelve true. Los controladores usan $request->validated():
 * nada que no esté en rules() llega a la base de datos.
 */
abstract class SolicitudFormulario extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
