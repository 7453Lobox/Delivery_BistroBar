<?php

namespace App\Http\Requests;

use App\Support\Telefono;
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
    /**
     * F3-05: campos de teléfono que, ya validados (regla TelefonoValido), salen de
     * validated() en formato internacional E.164.
     *
     * @var list<string>
     */
    protected array $telefonos = [];

    public function authorize(): bool
    {
        return true;
    }

    /** Los datos validados, con los teléfonos en E.164. */
    public function validated($key = null, $default = null)
    {
        $datos = parent::validated();
        foreach ($this->telefonos as $campo) {
            if (array_key_exists($campo, $datos)) {
                $datos[$campo] = Telefono::normalizar($datos[$campo]);
            }
        }

        return $key === null ? $datos : data_get($datos, $key, $default);
    }
}
