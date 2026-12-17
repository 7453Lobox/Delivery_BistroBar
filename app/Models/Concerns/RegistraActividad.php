<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Registra en la bitácora la creación, cambios y eliminación del modelo,
 * guardando solo los campos que cambiaron (antes → después).
 *
 * Cada modelo puede definir:
 *   protected static array $bitacoraIgnorar   = [...];  // campos que nunca se registran
 *   protected static array $bitacoraSilenciar = [...];  // si SOLO cambian estos, no se registra
 *   protected static string $bitacoraModulo   = 'pedidos';
 */
trait RegistraActividad
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $ignorar = array_merge(
            ['created_at', 'updated_at', 'deleted_at', 'password', 'remember_token',
             'two_factor_secret', 'two_factor_recovery_codes'],
            static::$bitacoraIgnorar ?? []
        );

        $opciones = LogOptions::defaults()
            ->logAll()
            ->logExcept($ignorar)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(static::$bitacoraModulo ?? 'general')
            ->setDescriptionForEvent(fn (string $evento) => match ($evento) {
                'created'  => 'creó',
                'updated'  => 'modificó',
                'deleted'  => 'eliminó',
                'restored' => 'restauró',
                default    => $evento,
            });

        if (! empty(static::$bitacoraSilenciar)) {
            // updated_at cambia siempre junto con el resto, así que se incluye
            $opciones->dontLogIfAttributesChangedOnly(array_merge(static::$bitacoraSilenciar, ['updated_at']));
        }

        return $opciones;
    }
}
