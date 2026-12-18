<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity as ModeloActividad;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Registra en la bitácora la creación, cambios y eliminación del modelo,
 * guardando solo los campos que cambiaron (antes → después).
 *
 * Cada modelo puede definir:
 *   protected static array $bitacoraIgnorar   = [...];  // campos que nunca se registran
 *   protected static array $bitacoraSilenciar = [...];  // si SOLO cambian estos, no se registra
 *   protected static array $bitacoraProtegidos = [...]; // se registra que cambiaron, sin su valor
 *   protected static string $bitacoraModulo   = 'pedidos';
 */
trait RegistraActividad
{
    use LogsActivity;

    /** Valor que se guarda en la bitácora en lugar de un dato protegido. */
    public const PROTEGIDO = '[protegido]';

    public function getActivitylogOptions(): LogOptions
    {
        $ignorar = array_merge(
            ['created_at', 'updated_at', 'deleted_at', 'ulid', 'password', 'remember_token',
                'two_factor_secret', 'two_factor_recovery_codes'],
            static::opcionBitacora('bitacoraIgnorar', [])
        );

        $opciones = LogOptions::defaults()
            ->logAll()
            ->logExcept($ignorar)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(static::opcionBitacora('bitacoraModulo', 'general'))
            ->setDescriptionForEvent(fn (string $evento) => match ($evento) {
                'created' => 'creó',
                'updated' => 'modificó',
                'deleted' => 'eliminó',
                'restored' => 'restauró',
                default => $evento,
            });

        $silenciar = static::opcionBitacora('bitacoraSilenciar', []);
        if (! empty($silenciar)) {
            // updated_at cambia siempre junto con el resto, así que se incluye
            $opciones->dontLogIfAttributesChangedOnly(array_merge($silenciar, ['updated_at']));
        }

        return $opciones;
    }

    /**
     * F1-20: los campos de $bitacoraProtegidos (datos cifrados) quedan en la bitácora
     * como "[protegido]": se sabe que cambiaron, pero su valor no sale de la tabla
     * cifrada. Spatie llama a este método antes de guardar la actividad.
     */
    public function tapActivity(Activity $activity, string $evento): void
    {
        $protegidos = static::opcionBitacora('bitacoraProtegidos', []);
        // El registro real es App\Models\Actividad (modelo de Spatie); el contrato no
        // declara properties.
        if (empty($protegidos) || ! $activity instanceof ModeloActividad || $activity->properties === null) {
            return;
        }

        $propiedades = $activity->properties;
        foreach (['attributes', 'old'] as $clave) {
            $valores = $propiedades->get($clave);
            if (! is_array($valores)) {
                continue;
            }
            foreach ($protegidos as $campo) {
                if (array_key_exists($campo, $valores)) {
                    $valores[$campo] = self::PROTEGIDO;
                }
            }
            $propiedades->put($clave, $valores);
        }
        $activity->properties = $propiedades;
    }

    /** Lee $bitacoraModulo / $bitacoraIgnorar / $bitacoraSilenciar si el modelo los define. */
    protected static function opcionBitacora(string $nombre, mixed $porDefecto): mixed
    {
        return property_exists(static::class, $nombre) ? static::${$nombre} : $porDefecto;
    }
}
