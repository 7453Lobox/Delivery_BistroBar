<?php

namespace App\Models;

use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Avatar;
use App\Support\EmpresaActual;
use App\Support\HostEmpresa;
use App\Support\LimitesPlan;
use App\Support\Permisos;
use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int|null $empresa_id Empresa del usuario; null = super-admin de la plataforma (F2-02).
 */
class User extends Authenticatable implements PasskeyUser
{
    use RegistraActividad;

    // Usuarios con historial se eliminan "suave" (ver eliminar()).
    use SoftDeletes;
    use TieneUlid;

    protected static string $bitacoraModulo = 'usuarios';

    // F1-06: vincular o quitar Google se anota aparte en la bitácora de seguridad.
    protected static array $bitacoraIgnorar = ['google_id'];

    protected static array $bitacoraSilenciar = ['google_vinculado_at', 'invitado_at'];

    // PasskeyAuthenticatable: entrar con passkey (F1-07)
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;
    use HasRoles {
        assignRole as protected asignarRolSpatie;
        givePermissionTo as protected darPermisoSpatie;
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'telefono',
        'avatar',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'google_id',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
        'google_vinculado_at' => 'datetime',
        'invitado_at' => 'datetime',
    ];

    /**
     * F2-04: equipo de permisos del usuario. Es su empresa, o 0 si no tiene
     * (super-admin de la plataforma). Sus roles viven en ese equipo.
     */
    protected static function booted(): void
    {
        // F2-10: un usuario activo más (nuevo, reactivado o movido de empresa) cuenta para el límite del plan.
        static::saving(function (User $user) {
            if (LimitesPlan::empiezaAContar($user)) {
                LimitesPlan::verificar('usuarios', $user->empresa_id);
            }
        });
    }

    public function equipo(): int
    {
        return $this->empresa_id ?? 0;
    }

    /**
     * Roles del usuario en SU equipo (F2-04).
     *
     * Reemplaza la relación de spatie, que filtra por un "equipo actual" global:
     * aquí el equipo sale del propio usuario, así que hasRole(), el listado de
     * usuarios o la bitácora dan el mismo resultado sin importar quién mire.
     *
     * @return MorphToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        $pivote = config('permission.table_names.model_has_roles');
        $tablaRoles = config('permission.table_names.roles');
        $llave = config('permission.column_names.model_morph_key');

        $relacion = $this->morphToMany(Role::class, 'model', $pivote, $llave, 'role_id')
            ->withPivot('team_id')
            // Roles globales (plantillas) o propios del mismo equipo
            ->where(fn ($q) => $q->whereNull($tablaRoles.'.team_id')->orWhereColumn($tablaRoles.'.team_id', $pivote.'.team_id'));

        if ($this->exists) {
            return $relacion->wherePivot('team_id', $this->equipo());
        }

        // Carga en lote (with('roles'), whereHas): el equipo de cada fila sale de su usuario.
        return $relacion->whereExists(fn ($q) => $q->selectRaw('1')
            ->from($this->getTable().' as duenio_rol')
            ->whereColumn('duenio_rol.id', $pivote.'.'.$llave)
            ->whereRaw('COALESCE(duenio_rol.empresa_id, 0) = '.$pivote.'.team_id'));
    }

    /**
     * Permisos directos del usuario en SU equipo (igual que roles()).
     *
     * @return MorphToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        $pivote = config('permission.table_names.model_has_permissions');
        $llave = config('permission.column_names.model_morph_key');

        $relacion = $this->morphToMany(Permission::class, 'model', $pivote, $llave, 'permission_id')
            ->withPivot('team_id');

        if ($this->exists) {
            return $relacion->wherePivot('team_id', $this->equipo());
        }

        return $relacion->whereExists(fn ($q) => $q->selectRaw('1')
            ->from($this->getTable().' as duenio_permiso')
            ->whereColumn('duenio_permiso.id', $pivote.'.'.$llave)
            ->whereRaw('COALESCE(duenio_permiso.empresa_id, 0) = '.$pivote.'.team_id'));
    }

    /** Da permisos directos en el equipo del usuario. */
    public function givePermissionTo(...$permissions): static
    {
        return $this->enSuEquipo(fn () => $this->darPermisoSpatie(...$permissions));
    }

    /** Asigna roles en el equipo del usuario (spatie usaría el equipo global). */
    public function assignRole(...$roles): static
    {
        return $this->enSuEquipo(fn () => $this->asignarRolSpatie(...$roles));
    }

    /**
     * Ejecuta algo con el equipo de permisos de este usuario como equipo actual de spatie.
     *
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    public function enSuEquipo(Closure $accion): mixed
    {
        $registro = app(PermissionRegistrar::class);
        $antes = $registro->getPermissionsTeamId();
        $registro->setPermissionsTeamId($this->equipo());

        try {
            return $accion();
        } finally {
            $registro->setPermissionsTeamId($antes);
        }
    }

    /**
     * Usuarios que tienen alguno de estos roles en su propio equipo (reemplaza
     * el scope role() de spatie, que mira el equipo global).
     *
     * @param  Builder<User>  $query
     * @param  string|list<string>  $roles
     */
    public function scopeConRol(Builder $query, string|array $roles): void
    {
        $pivote = config('permission.table_names.model_has_roles');
        $tablaRoles = config('permission.table_names.roles');
        $llave = config('permission.column_names.model_morph_key');

        $query->whereExists(fn ($q) => $q->selectRaw('1')
            ->from($pivote)
            ->join($tablaRoles, $tablaRoles.'.id', '=', $pivote.'.role_id')
            ->whereColumn($pivote.'.'.$llave, $query->qualifyColumn('id'))
            ->where($pivote.'.model_type', $this->getMorphClass())
            ->whereRaw($pivote.'.team_id = COALESCE('.$query->getQuery()->getGrammar()->wrap($query->qualifyColumn('empresa_id')).', 0)')
            ->whereIn($tablaRoles.'.name', (array) $roles));
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Usuarios de la empresa actual (F2-03). El modelo User no lleva el filtro
     * automático porque el login lo necesita sin empresa; las pantallas usan
     * este scope. Un super-admin ve además a los otros super-admin.
     *
     * @param  Builder<User>  $query
     */
    /**
     * F2-07: un usuario en la URL (/usuarios/{ulid}) solo se encuentra si es de
     * la empresa actual. User no lleva el filtro global (lo necesita el login),
     * así que sin esto una ruta podría recibir el usuario de otra empresa y
     * validar el formulario antes de que el controlador lo rechace.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return static::query()->deEmpresaActual()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    /** Rutas con ->withTrashed() (restaurar un usuario eliminado): mismo filtro de empresa. */
    public function resolveSoftDeletableRouteBinding($value, $field = null)
    {
        return static::withTrashed()->deEmpresaActual()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    /**
     * Dejó rastro en el negocio o en la bitácora (pedidos, pagos, entregas,
     * movimientos de stock, facturas, módulos o acciones registradas).
     */
    public function tieneHistorial(): bool
    {
        $referencias = [
            ['pedidos', 'user_id'], ['pedido_estados', 'user_id'], ['movimientos_stock', 'user_id'],
            ['pagos', 'registrado_por'], ['entregas', 'asignado_por'], ['empresa_modulo', 'user_id'],
            ['facturas', 'user_id'],
        ];
        foreach ($referencias as [$tabla, $columna]) {
            if (DB::table($tabla)->where($columna, $this->getKey())->exists()) {
                return true;
            }
        }

        return DB::table(config('activitylog.table_name', 'activity_log'))
            ->where('causer_type', $this->getMorphClass())->where('causer_id', $this->getKey())->exists();
    }

    /**
     * Elimina el usuario. Sin historial (por ejemplo, una invitación que nunca
     * aceptó) se borra del todo; con historial queda guardado como eliminado:
     * no aparece en la lista ni puede entrar, pero el historial sigue diciendo
     * quién fue y se puede restaurar. Devuelve true si se borró del todo.
     */
    public function eliminar(): bool
    {
        $this->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->getKey())->delete();
        }

        if ($this->tieneHistorial()) {
            $this->forceFill(['invitado_at' => null])->save();
            $this->delete();

            return false;
        }

        $this->forceDelete();

        return true;
    }

    public function scopeDeEmpresaActual(Builder $query): void
    {
        $empresa = EmpresaActual::id();
        $verPlataforma = auth()->user()?->hasRole('super-admin') ?? false;

        $query->where(function (Builder $q) use ($empresa, $verPlataforma) {
            $q->where('empresa_id', $empresa ?? 0);
            if ($verPlataforma) {
                $q->orWhereNull('empresa_id');
            }
        });
    }

    /** Puede iniciar sesión: está activo y su empresa no está suspendida (F2-03). */
    public function puedeEntrar(): bool
    {
        return $this->activo && ($this->empresa_id === null || ($this->empresa?->puedeOperar() ?? false));
    }

    /** El usuario se puede ver o administrar desde la empresa actual. */
    public function esDeEmpresaActual(): bool
    {
        if ($this->empresa_id === null) {
            return auth()->user()?->hasRole('super-admin') ?? false;
        }

        return $this->empresa_id === EmpresaActual::id();
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** @return HasOne<Repartidor, $this> */
    public function repartidor(): HasOne
    {
        return $this->hasOne(Repartidor::class);
    }

    public function getNombreRolAttribute(): string
    {
        $rol = $this->getRoleNames()->first();

        return $rol ? Permisos::nombre($rol) : 'Sin rol';
    }

    /**
     * F1-04: envía el enlace para restablecer la contraseña. Si el servidor de
     * correo falla, se registra el error (no se oculta) pero la pantalla
     * responde igual que siempre: un error 500 delataría que el correo existe.
     * Para probar el SMTP: php artisan crm:probar-correo
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        // En la dirección de una empresa solo se recupera la cuenta de sus usuarios: a
        // otro (super-admin u otra empresa) el enlace le dejaría cambiar una contraseña
        // con la que no puede entrar ahí. La pantalla responde igual (no delata cuentas).
        $empresaHost = HostEmpresa::actual();
        if ($empresaHost && $this->empresa_id !== $empresaHost->id) {
            activity('seguridad')->event('enlace_recuperacion_otra_direccion')->causedBy($this)->performedOn($this)
                ->withProperties(['direccion' => $empresaHost->subdominio])
                ->log('pidió recuperar la contraseña desde la dirección de otra empresa (no se envió)');

            return;
        }

        try {
            $this->notify(new ResetPassword($token));

            activity('seguridad')->event('enlace_recuperacion')->causedBy($this)->performedOn($this)
                ->log('pidió un enlace para restablecer la contraseña');
        } catch (\Throwable $e) {
            report($e);

            activity('seguridad')->event('enlace_recuperacion_fallido')->causedBy($this)->performedOn($this)
                ->withProperties(['error' => mb_substr($e->getMessage(), 0, 200)])
                ->log('no se pudo enviar el enlace para restablecer la contraseña');
        }
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        return Avatar::url($this->name);
    }
}
