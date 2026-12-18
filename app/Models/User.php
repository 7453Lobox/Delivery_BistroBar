<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Concerns\RegistraActividad;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use RegistraActividad;

    protected static string $bitacoraModulo = 'usuarios';

    use HasApiTokens, HasFactory, Notifiable, HasRoles, TwoFactorAuthenticatable;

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
        return $this->getRoleNames()->first() ?? 'Sin rol';
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        $inicial = strtoupper(substr($this->name, 0, 1));
        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=0D6EFD&color=fff&size=128';
    }
}
