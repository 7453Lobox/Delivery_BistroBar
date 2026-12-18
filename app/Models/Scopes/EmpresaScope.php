<?php

namespace App\Models\Scopes;

use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Filtro automático por empresa (F2-03): toda consulta Eloquent del modelo
 * ve solo los registros de la empresa actual. Así una pantalla, la API o un
 * enlace con el ULID de otra empresa responden como si el registro no
 * existiera (404).
 *
 * - Usuario conectado sin empresa resoluble: no ve nada (falla cerrado).
 * - Consola o cola sin empresa fijada: sin filtro (tareas de mantenimiento).
 */
class EmpresaScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $empresa = EmpresaActual::id();

        if ($empresa !== null) {
            $builder->where($model->qualifyColumn('empresa_id'), $empresa);
        } elseif (Auth::check()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
