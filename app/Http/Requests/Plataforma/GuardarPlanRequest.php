<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use App\Support\Modulos;
use Illuminate\Validation\Rule;

/** F2-12: nombre, topes (vacío = sin límite) y módulos opcionales de un plan. */
class GuardarPlanRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        $tope = ['nullable', 'integer', 'min:1', 'max:10000000'];

        return [
            'nombre' => ['required', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['boolean'],
            'max_usuarios' => $tope,
            'max_repartidores' => $tope,
            'max_pedidos_mes' => $tope,
            'max_sucursales' => $tope,
            'modulos' => ['array'],
            'modulos.*' => [Rule::in(Modulos::opcionales())],
        ];
    }

    public function attributes(): array
    {
        return [
            'max_usuarios' => __('usuarios'), 'max_repartidores' => __('repartidores'),
            'max_pedidos_mes' => __('pedidos al mes'), 'max_sucursales' => __('sucursales'),
        ];
    }
}
