<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use App\Support\Paises;
use App\Support\Subdominio;
use Closure;
use Illuminate\Validation\Rule;

/** F2-14, paso 1: nombre, subdominio y país de la empresa nueva. */
class AltaEmpresaDatosRequest extends SolicitudFormulario
{
    protected function prepareForValidation(): void
    {
        $subdominio = trim((string) $this->input('subdominio'));
        $this->merge([
            'subdominio' => $subdominio === '' ? Subdominio::desdeNombre((string) $this->input('nombre')) : strtolower($subdominio),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'subdominio' => [
                'required', 'string', 'max:'.Subdominio::MAXIMO,
                function (string $atributo, mixed $valor, Closure $falla) {
                    if (! is_string($valor) || ! Subdominio::esValido($valor)) {
                        $falla(__('El subdominio solo admite minúsculas, números y guiones (3 a 63 caracteres) y no puede ser un nombre reservado.'));
                    }
                },
                Rule::unique('empresas', 'subdominio'),
            ],
            'pais' => ['required', Rule::in(Paises::codigos())],
        ];
    }
}
