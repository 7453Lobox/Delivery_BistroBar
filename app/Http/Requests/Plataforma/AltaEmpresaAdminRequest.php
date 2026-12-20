<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;

/** F2-14, paso 3: primer administrador de la empresa (define su contraseña con un enlace). */
class AltaEmpresaAdminRequest extends SolicitudFormulario
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('nombre'), 'email' => __('correo')];
    }
}
