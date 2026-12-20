<?php

namespace App\Http\Requests\Pedidos;

use App\Http\Requests\SolicitudFormulario;
use App\Models\Zona;
use App\Rules\CodigoPostalValido;
use App\Support\EnEmpresa;
use App\Support\MetodosPago;
use App\Support\Modulos;
use Illuminate\Validation\Rule;

/** Crear un pedido. Los precios, el envío y el descuento del cupón se calculan en el servidor. */
class CrearPedidoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', EnEmpresa::existe('clientes')],
            'direccion_entrega' => 'required|string|max:500',
            'referencia_entrega' => 'nullable|string|max:255',
            'distrito_entrega' => 'nullable|string|max:80',
            'ciudad_entrega' => 'nullable|string|max:80', // F3-06
            'codigo_postal_entrega' => ['nullable', 'string', 'max:10', new CodigoPostalValido],
            'tipo_pago' => ['required', Rule::in(MetodosPago::activos())], // F3-08
            // F4-05: con zonas activas el costo sale de la zona; sin zonas se escribe a mano.
            // F2-09: sin el módulo de zonas, la zona no se pide y se ignora.
            'zona_id' => [Modulos::activo('zonas') && Zona::activas()->exists() ? 'required' : 'nullable', EnEmpresa::existe('zonas')->where('activo', true)],
            'costo_delivery' => 'nullable|numeric|min:0|max:99999999',
            'descuento' => 'nullable|numeric|min:0|max:99999999',
            'codigo_cupon' => 'nullable|string|max:30',
            'notas' => 'nullable|string|max:2000',
            'fecha_programada' => 'nullable|date|after_or_equal:today',
            'items' => 'required|array|min:1|max:100',
            'items.*.producto_id' => ['required', 'integer', EnEmpresa::existe('productos')],
            'items.*.cantidad' => 'required|integer|min:1|max:9999',
            'items.*.notas' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => __('Agrega al menos un producto al pedido.'),
            'zona_id.required' => __('Elige la zona de entrega.'),
            'fecha_programada.after_or_equal' => __('La fecha programada no puede ser anterior a hoy.'),
        ];
    }
}
