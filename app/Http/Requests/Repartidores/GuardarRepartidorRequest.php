<?php

namespace App\Http\Requests\Repartidores;

use App\Http\Requests\SolicitudFormulario;
use App\Models\Repartidor;
use App\Models\User;
use App\Rules\TelefonoValido;
use App\Support\EmpresaActual;
use App\Support\EnEmpresa;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Crear o editar un repartidor. */
class GuardarRepartidorRequest extends SolicitudFormulario
{
    /** F3-05: se guardan en E.164 */
    protected array $telefonos = ['telefono', 'telefono_alt'];

    public function rules(): array
    {
        $repartidor = $this->route('repartidor');
        $editando = $repartidor !== null;

        return [
            // Solo un usuario con rol repartidor y que no esté vinculado a otra ficha.
            'user_id' => [
                'nullable',
                Rule::exists('model_has_roles', 'model_id')->where('model_type', User::class)
                    ->where('role_id', Role::where('name', 'repartidor')->value('id'))
                    ->where('team_id', EmpresaActual::id() ?? 0),
                Rule::unique('repartidores', 'user_id')->ignore($repartidor),
                EnEmpresa::existe('users'),
            ],
            'nombre' => 'required|string|max:100',
            'apellido' => 'required|string|max:100',
            'dni' => ['required', 'string', 'max:15', EnEmpresa::unico('repartidores', 'dni')->ignore($repartidor)],
            'telefono' => ['required', 'string', 'max:20', new TelefonoValido],
            'telefono_alt' => ['nullable', 'string', 'max:20', new TelefonoValido],
            'email' => 'nullable|email|max:150',
            'tipo_vehiculo' => 'required|in:moto,bicicleta,auto,pie',
            'placa' => 'nullable|string|max:10',
            'zona_asignada' => 'nullable|string|max:100',
            'estado' => [$editando ? 'required' : 'prohibited', 'in:disponible,ocupado,inactivo,descanso'],
            'activo' => 'sometimes|boolean',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            // Licencia de conducción: obligatoria para moto y auto si todavía no tiene una.
            'licencia' => [
                Rule::requiredIf(fn () => in_array($this->input('tipo_vehiculo'), Repartidor::VEHICULOS_CON_LICENCIA, true)
                    && ! ($repartidor instanceof Repartidor && $repartidor->licencia)),
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => __('Ese usuario ya está vinculado a otro repartidor.'),
            'licencia.required' => __('Sube la licencia de conducción: es obligatoria para moto y auto.'),
            'licencia.mimes' => __('La licencia debe ser una imagen (JPG, PNG, WEBP) o un PDF.'),
            'licencia.max' => __('La licencia no puede pesar más de 4 MB.'),
            'user_id.exists' => __('El usuario elegido no es un repartidor de esta empresa.'),
        ];
    }
}
