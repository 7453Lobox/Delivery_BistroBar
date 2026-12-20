<?php

namespace App\Http\Requests\Clientes;

use App\Http\Requests\SolicitudFormulario;
use App\Rules\CodigoPostalValido;
use App\Rules\TelefonoValido;
use App\Support\EnEmpresa;
use App\Support\ProteccionDatos;
use Illuminate\Validation\Rule;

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
            // F3-09: documento para la factura electrónica (sin documento = consumidor final)
            'tipo_documento' => ['nullable', 'required_with:numero_documento', Rule::in(array_keys(config('facturacion.tipos_documento')))],
            'numero_documento' => 'nullable|alpha_num|max:20',
            // F3-10: autorización para tratar sus datos (Ley 1581) y para publicidad
            'autoriza_datos' => 'nullable|boolean',
            'autoriza_datos_medio' => ['nullable', 'required_if_accepted:autoriza_datos', Rule::in(array_keys(ProteccionDatos::MEDIOS))],
            'acepta_publicidad' => 'nullable|boolean',
            'activo' => 'sometimes|boolean',
        ];
    }
}
