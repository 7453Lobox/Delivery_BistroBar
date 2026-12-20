<?php

namespace App\Http\Requests\Clientes;

use App\Http\Requests\SolicitudFormulario;
use App\Rules\CodigoPostalValido;
use App\Rules\TelefonoValido;
use App\Support\EnEmpresa;

/** Crear o editar un cliente. */
class GuardarClienteRequest extends SolicitudFormulario
{
    /** F3-05: se guardan en E.164 */
    protected array $telefonos = ['telefono', 'telefono_alt'];

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'apellido' => 'nullable|string|max:100',
            'email' => ['nullable', 'email', 'max:150', EnEmpresa::unico('clientes', 'email')->ignore($this->route('cliente'))],
            'telefono' => ['required', 'string', 'max:20', new TelefonoValido],
            'telefono_alt' => ['nullable', 'string', 'max:20', new TelefonoValido],
            'direccion' => 'required|string|max:500',
            'referencia' => 'nullable|string|max:255',
            'distrito' => 'nullable|string|max:80',
            'ciudad' => 'nullable|string|max:80',
            'codigo_postal' => ['nullable', 'string', 'max:10', new CodigoPostalValido], // F3-06
            'tipo' => 'required|in:regular,frecuente,vip',
            'notas' => 'nullable|string|max:2000',
            'activo' => 'sometimes|boolean',
        ];
    }
}
