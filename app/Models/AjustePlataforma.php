<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Ajuste de la plataforma (clave → valor), sin empresa. Se leen todos juntos
 * y se guardan en caché; establecer() limpia la caché.
 *
 * @property string $clave
 * @property string|null $valor
 */
class AjustePlataforma extends Model
{
    protected $table = 'ajustes_plataforma';

    protected $fillable = ['clave', 'valor'];

    private const CACHE = 'plataforma.ajustes';

    public static function obtener(string $clave, ?string $porDefecto = null): ?string
    {
        $todos = Cache::rememberForever(self::CACHE, fn () => Schema::hasTable('ajustes_plataforma')
            ? static::query()->pluck('valor', 'clave')->all()
            : []);

        return $todos[$clave] ?? $porDefecto;
    }

    public static function establecer(string $clave, ?string $valor): void
    {
        static::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        Cache::forget(self::CACHE);
    }
}
