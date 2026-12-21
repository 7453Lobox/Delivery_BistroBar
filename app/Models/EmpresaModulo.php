<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ajuste de una empresa sobre los módulos de su plan (F2-08):
 * activo = true activa un módulo que el plan no trae; false lo bloquea.
 * Lo maneja la plataforma (super-admin), no la empresa: no lleva el filtro
 * de empresa y se consulta siempre desde $empresa.
 *
 * @property int $empresa_id
 * @property string $modulo
 * @property bool $activo
 * @property string|null $motivo
 * @property int|null $user_id
 */
class EmpresaModulo extends Model
{
    protected $table = 'empresa_modulo';

    protected $fillable = ['empresa_id', 'modulo', 'activo', 'motivo', 'user_id'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
    }
}
