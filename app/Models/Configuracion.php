<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Support\EmpresaActual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Configuracion extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;

    protected static string $bitacoraModulo = 'configuracion';

    protected $fillable = ['clave', 'valor', 'tipo', 'grupo', 'descripcion'];

    protected $table = 'configuraciones';

    /** Cada empresa tiene su propia configuración: la caché se separa por empresa (F2-03). */
    private static function llaveCache(string $clave): string
    {
        return 'config_'.(EmpresaActual::id() ?? 'sin-empresa').'_'.$clave;
    }

    public static function obtener(string $clave, mixed $default = null): mixed
    {
        return Cache::remember(self::llaveCache($clave), 3600, function () use ($clave, $default) {
            $config = static::where('clave', $clave)->first();

            return $config ? $config->valor : $default;
        });
    }

    /** Limpia de la caché todas las claves de la empresa actual. */
    public static function olvidarCache(): void
    {
        foreach (static::query()->pluck('clave') as $clave) {
            Cache::forget(self::llaveCache($clave));
        }
    }

    public static function establecer(string $clave, mixed $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        Cache::forget(self::llaveCache($clave));
    }
}
