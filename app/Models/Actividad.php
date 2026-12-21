<?php

namespace App\Models;

use App\Models\Scopes\EmpresaScope;
use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * Registro de la bitácora (F1-21).
 *
 * Columnas propias, agregadas a activity_log:
 *
 * @property string|null $ip
 * @property string|null $user_agent
 * @property string|null $origen web | api | consola
 * @property string|null $url
 * @property string|null $hash
 * @property string|null $hash_anterior
 * @property int|null $empresa_id
 *
 * - Guarda desde dónde se hizo el cambio (IP, navegador, web/API/consola).
 * - Cada registro lleva una huella (hash) calculada con la del anterior:
 *   si alguien modifica o borra un registro directamente en la base de datos,
 *   la cadena se rompe y la verificación lo detecta.
 * - Desde la aplicación no se puede editar ni borrar (solo la depuración por antigüedad).
 * - F2-03: cada registro guarda su empresa y la pantalla solo muestra los de la
 *   empresa actual. La verificación de la cadena recorre todos (sin filtro).
 */
class Actividad extends Activity
{
    /**
     * Quién lo hizo, aunque después lo hayan eliminado: la bitácora sigue
     * mostrando su nombre (los usuarios con historial solo se eliminan "suave").
     *
     * @return MorphTo<Model, $this>
     */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScope(SoftDeletingScope::class);
    }

    protected $table = 'activity_log';

    protected static function booted(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Actividad $a) {
            $a->empresa_id ??= $a->empresaDelRegistro();

            $request = app()->runningInConsole() ? null : request();

            $a->ip = $request?->ip();
            $a->user_agent = $request ? mb_substr((string) $request->userAgent(), 0, 255) : null;
            $a->origen = $request ? ($request->is('api/*') ? 'api' : 'web') : 'consola';
            $a->url = $request ? mb_substr($request->method().' '.$request->path(), 0, 255) : null;

            // Hora fijada antes de calcular la huella
            $a->created_at = $a->created_at ?? now();
            $a->updated_at = $a->created_at;

            DB::transaction(function () use ($a) {
                // La cadena es global: el anterior se busca sin filtro de empresa.
                $anterior = static::withoutGlobalScope(EmpresaScope::class)->lockForUpdate()->latest('id')->value('hash');
                $a->hash_anterior = $anterior;
                $a->hash = $a->calcularHash();
            });
        });

        static::updating(fn () => throw new \LogicException('La bitácora no se puede modificar.'));
        static::deleting(fn () => throw new \LogicException('La bitácora no se puede borrar desde la aplicación.'));
    }

    /**
     * Empresa del registro: la del objeto afectado (o la empresa misma); si no, la empresa actual;
     * si no, la de quien hizo la acción. Los eventos de plataforma quedan sin empresa.
     */
    private function empresaDelRegistro(): ?int
    {
        $subject = $this->relationLoaded('subject') ? $this->getRelation('subject') : null;

        // F2-11: lo que se hace sobre una empresa (estado, plan, módulos) queda en su
        // propia bitácora; los planes son de la plataforma (sin empresa).
        if ($subject instanceof Empresa) {
            return $subject->id;
        }
        if ($subject instanceof Plan) {
            return null;
        }

        $deSubject = $subject instanceof Model ? $subject->getAttribute('empresa_id') : null;
        if ($deSubject !== null) {
            return (int) $deSubject;
        }

        $actual = EmpresaActual::id();
        if ($actual !== null) {
            return $actual;
        }

        $causer = $this->relationLoaded('causer') ? $this->getRelation('causer') : null;

        return $causer instanceof User ? $causer->empresa_id : null;
    }

    /** Huella del registro: sus datos + la huella del registro anterior. */
    public function calcularHash(): string
    {
        $props = $this->properties;
        $props = $props instanceof Collection ? $props->toArray() : (array) $props;

        return hash('sha256', json_encode([
            $this->hash_anterior,
            $this->log_name,
            $this->description,
            $this->event,
            $this->subject_type,
            (string) $this->subject_id,
            $this->causer_type,
            (string) $this->causer_id,
            $this->ordenar($props),
            $this->ip,
            $this->created_at?->format('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Orden y formato estables: MySQL reordena las claves de un JSON y puede
     * cambiar cómo escribe un número, así que todo se compara como texto ordenado.
     */
    private function ordenar(array $datos): array
    {
        ksort($datos);
        foreach ($datos as $k => $v) {
            $datos[$k] = match (true) {
                is_array($v) => $this->ordenar($v),
                is_bool($v) => $v ? '1' : '0',
                is_null($v) => null,
                is_float($v) => rtrim(rtrim(number_format($v, 6, '.', ''), '0'), '.'),
                default => (string) $v,
            };
        }

        return $datos;
    }
}
