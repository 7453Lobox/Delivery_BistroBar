<?php

namespace App\Models;

use App\Enums\EstadoEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\ArchivosEmpresa;
use App\Support\EmpresaActual;
use App\Support\Impuestos;
use App\Support\Modulos;
use App\Support\Paises;
use App\Support\Secuencia;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/**
 * Empresa cliente de la plataforma (F2-01). Cada negocio de delivery es una
 * empresa; en F2-02 todos los datos (clientes, pedidos, productos...) pasan
 * a tener `empresa_id`.
 *
 * @property string $nombre
 * @property string $subdominio
 * @property string $pais
 * @property string $moneda
 * @property string $zona_horaria
 * @property string $idioma
 * @property string|null $logo
 * @property EstadoEmpresa $estado
 * @property int|null $plan_id
 * @property-read Plan|null $plan
 */
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'empresas';

    protected $table = 'empresas';

    protected $fillable = [
        'nombre', 'subdominio', 'pais', 'moneda', 'zona_horaria', 'idioma', 'logo', 'estado',
        'impuesto_activo', 'impuesto_nombre', 'impuesto_tasa', 'precios_con_impuesto', // F3-07
        'metodos_pago', // F3-08
        'politica_datos', 'politica_datos_at', // F3-10
        'nit', 'nit_dv', 'razon_social', 'regimen_fiscal', // F3-09
    ];

    protected $attributes = [
        'pais' => Paises::POR_DEFECTO,
        'moneda' => 'COP',
        'zona_horaria' => 'America/Bogota',
        'idioma' => 'es-CO',
        'estado' => 'activa',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoEmpresa::class,
            'impuesto_activo' => 'boolean',
            'precios_con_impuesto' => 'boolean',
            'metodos_pago' => 'array', // F3-08
            'politica_datos_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // F2-05: la secuencia de pedidos nace con la empresa (evita la carrera del primer pedido).
        static::created(fn (Empresa $empresa) => Secuencia::crear('pedidos', $empresa->id));

        static::saving(function (Empresa $empresa) {
            $empresa->subdominio = strtolower(trim($empresa->subdominio));
            $empresa->pais = strtoupper($empresa->pais);
            $empresa->moneda = strtoupper($empresa->moneda);

            // Al elegir o cambiar el país: sus métodos de pago (todos los del país) y,
            // si la empresa aún no cobra impuesto, el impuesto sugerido del país.
            if (! $empresa->exists || $empresa->isDirty('pais')) {
                $empresa->metodos_pago = null;
                if (! $empresa->impuesto_activo) {
                    [$empresa->impuesto_nombre, $empresa->impuesto_tasa] = Impuestos::sugerido($empresa->pais);
                }
            }
        });
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<EmpresaModulo, $this> */
    public function ajustesModulos(): HasMany
    {
        return $this->hasMany(EmpresaModulo::class);
    }

    /** @var list<string>|null módulos ya calculados en esta petición */
    private ?array $modulosCalculados = null;

    /**
     * Módulos activos (F2-08): los básicos, más los del plan, más los
     * activados aparte, menos los bloqueados. Sin plan: solo los básicos.
     * Úsese a través de Pennant (Feature::active('inventario')).
     *
     * @return list<string>
     */
    public function modulosActivos(): array
    {
        if ($this->modulosCalculados !== null) {
            return $this->modulosCalculados;
        }

        $activos = array_fill_keys($this->plan?->modulos() ?? [], true);
        foreach ($this->ajustesModulos()->get() as $ajuste) {
            if (Modulos::existe($ajuste->modulo) && ! Modulos::esBasico($ajuste->modulo)) {
                $activos[$ajuste->modulo] = $ajuste->activo;
            }
        }

        $opcionales = array_keys(array_filter($activos));

        return $this->modulosCalculados = array_values(array_filter(
            Modulos::claves(),
            fn ($clave) => Modulos::esBasico($clave) || in_array($clave, $opcionales, true)
        ));
    }

    public function tieneModulo(string $clave): bool
    {
        return in_array($clave, $this->modulosActivos(), true);
    }

    /** Activa un módulo que el plan no trae (o quita un bloqueo). */
    public function activarModulo(string $clave, ?string $motivo = null): void
    {
        $this->ajustarModulo($clave, true, $motivo);
    }

    /** Bloquea un módulo, aunque el plan lo traiga. Los básicos no se bloquean. */
    public function bloquearModulo(string $clave, ?string $motivo = null): void
    {
        $this->ajustarModulo($clave, false, $motivo);
    }

    /** Quita el ajuste: el módulo vuelve a depender solo del plan. */
    public function restablecerModulo(string $clave): void
    {
        $this->validarModuloOpcional($clave);
        $this->ajustesModulos()->where('modulo', $clave)->delete();
        $this->registrarCambioModulo('modulo_restablecido', $clave, null);
        $this->olvidarModulos();
    }

    /** Cambia el plan de la empresa (null: sin plan, solo módulos básicos). */
    public function cambiarPlan(?Plan $plan): void
    {
        $plan ? $this->plan()->associate($plan) : $this->plan()->dissociate();
        $this->save(); // la bitácora del modelo registra plan_id
        $this->olvidarModulos();
    }

    /**
     * F2-11: cambia el estado (activar, poner en prueba, suspender, cancelar) y deja
     * en la bitácora de la empresa el cambio con su motivo. Al suspender o cancelar,
     * sus usuarios quedan fuera en su siguiente petición (middleware 'activo').
     */
    public function cambiarEstado(EstadoEmpresa $estado, ?string $motivo = null): void
    {
        $antes = $this->estado;
        if ($antes === $estado) {
            return;
        }

        $this->disableLogging();
        try {
            $this->forceFill(['estado' => $estado])->save();
        } finally {
            $this->enableLogging();
        }
        EmpresaActual::olvidar($this->id);

        activity('empresas')->performedOn($this)->event('estado_cambiado')
            ->withProperties(array_filter([
                'old' => ['estado' => $antes->texto()],
                'attributes' => ['estado' => $estado->texto()],
                'motivo' => $motivo,
            ]))
            ->log(match ($estado) {
                EstadoEmpresa::Suspendida => 'suspendió la empresa',
                EstadoEmpresa::Cancelada => 'canceló la empresa',
                EstadoEmpresa::Prueba => 'puso la empresa en prueba',
                EstadoEmpresa::Activa => 'activó la empresa',
            });
    }

    /** Descarta lo calculado (aquí y en Pennant) tras un cambio de plan o de módulos. */
    public function olvidarModulos(): void
    {
        $this->modulosCalculados = null;
        $this->unsetRelation('plan');
        EmpresaActual::olvidar($this->id);
        Feature::for($this)->forget(Modulos::claves());
    }

    private function ajustarModulo(string $clave, bool $activo, ?string $motivo): void
    {
        $this->validarModuloOpcional($clave);
        $this->ajustesModulos()->updateOrCreate(
            ['modulo' => $clave],
            ['activo' => $activo, 'motivo' => $motivo, 'user_id' => auth()->id()]
        );
        $this->registrarCambioModulo($activo ? 'modulo_activado' : 'modulo_bloqueado', $clave, $motivo);
        $this->olvidarModulos();
    }

    private function validarModuloOpcional(string $clave): void
    {
        if (! Modulos::existe($clave)) {
            throw new InvalidArgumentException("El módulo «{$clave}» no existe.");
        }
        if (Modulos::esBasico($clave)) {
            throw new InvalidArgumentException('«'.Modulos::nombre($clave).'» es un módulo básico: siempre está activo.');
        }
    }

    private function registrarCambioModulo(string $evento, string $clave, ?string $motivo): void
    {
        activity('empresas')->performedOn($this)->event($evento)
            ->withProperties(array_filter(['modulo' => Modulos::nombre($clave), 'motivo' => $motivo]))
            ->log(match ($evento) {
                'modulo_activado' => 'activó el módulo '.Modulos::nombre($clave),
                'modulo_bloqueado' => 'bloqueó el módulo '.Modulos::nombre($clave),
                default => 'restableció el módulo '.Modulos::nombre($clave).' según el plan',
            });
    }

    /** @param Builder<Empresa> $query */
    public function scopeOperativas(Builder $query): void
    {
        $query->whereIn('estado', [EstadoEmpresa::Activa->value, EstadoEmpresa::Prueba->value]);
    }

    public function puedeOperar(): bool
    {
        return $this->estado->permiteOperar();
    }

    public function nombrePais(): string
    {
        return isset(Paises::LISTA[$this->pais]) ? __(Paises::LISTA[$this->pais]['nombre']) : $this->pais;
    }

    /**
     * Cambia el logo (null lo quita). Va al disco público, en la carpeta de la
     * empresa: se muestra en su pantalla de login. El anterior se borra.
     */
    public function cambiarLogo(?UploadedFile $archivo): void
    {
        $anterior = $this->logo;
        $this->logo = $archivo
            ? EmpresaActual::con($this, fn () => ArchivosEmpresa::guardar($archivo, 'logo', ArchivosEmpresa::PUBLICO))
            : null;
        $this->save();

        if ($anterior && $anterior !== $this->logo) {
            ArchivosEmpresa::borrar($anterior, ArchivosEmpresa::PUBLICO);
        }
        EmpresaActual::olvidar($this->id);
    }

    /** URL pública del logo, o null si no tiene. */
    public function logoUrl(): ?string
    {
        return $this->logo ? ArchivosEmpresa::urlPublica($this->logo) : null;
    }
}
