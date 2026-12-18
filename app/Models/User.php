<?php

namespace App\Models;

use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Avatar;
use App\Support\EmpresaActual;
use App\Support\Permisos;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int|null $empresa_id Empresa del usuario; null = super-admin de la plataforma (F2-02).
 */
class User extends Authenticatable implements PasskeyUser
{
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'usuarios';

    // PasskeyAuthenticatable: entrar con passkey (F1-07)
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
    ];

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
