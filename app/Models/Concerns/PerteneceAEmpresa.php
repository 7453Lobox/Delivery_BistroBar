<?php

namespace App\Models\Concerns;

use App\Exceptions\SinEmpresa;
use App\Models\Empresa;
use App\Models\Scopes\EmpresaScope;
use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro que pertenece a una empresa (F2-03).
 *
 * - Agrega el filtro EmpresaScope a todas las consultas.
 * - Al crear, llena `empresa_id` con la empresa actual (no se toma del formulario).
 * - Un registro no se puede mover a otra empresa.
 *
 * Para una consulta de plataforma (super-admin, mantenimiento) usar
 * Modelo::withoutGlobalScope(EmpresaScope::class) a conciencia.
 *
 * @property int $empresa_id
 */
trait PerteneceAEmpresa
{
    public static function bootPerteneceAEmpresa(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Model $modelo) {
            if (empty($modelo->getAttribute('empresa_id'))) {
                $modelo->setAttribute('empresa_id', EmpresaActual::id() ?? throw SinEmpresa::alCrear(class_basename($modelo)));
            }
        });

        static::updating(function (Model $modelo) {
            if ($modelo->isDirty('empresa_id') && $modelo->getOriginal('empresa_id') !== null) {
                throw SinEmpresa::alMover(class_basename($modelo));
            }
        });
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
