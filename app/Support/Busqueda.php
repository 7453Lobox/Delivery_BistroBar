<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * Búsquedas de texto con LIKE (F1-16).
 *
 * El texto del usuario siempre va como parámetro enlazado (nunca concatenado al SQL)
 * y sus comodines % y _ se escapan, para que buscar "%" no devuelva toda la tabla.
 * Se usa ESCAPE '!' porque se escribe igual en MySQL/MariaDB y en SQLite (pruebas);
 * la barra invertida no sirve en ambos.
 *
 * Uso: $query->whereBuscar(['nombre', 'telefono'], $request->buscar)
 */
class Busqueda
{
    /** Largo máximo del texto buscado: más no aporta y encarece la consulta. */
    public const LARGO_MAXIMO = 100;

    /**
     * Patrón "%texto%" con los comodines escapados, o null si no hay nada que buscar
     * (vacío o un tipo que no es texto, p. ej. ?buscar[]=x).
     */
    public static function patron(mixed $texto): ?string
    {
        if (! is_string($texto) && ! is_numeric($texto)) {
            return null;
        }

        $texto = mb_substr(trim((string) $texto), 0, self::LARGO_MAXIMO);
        if ($texto === '') {
            return null;
        }

        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto).'%';
    }

    /**
     * Registra la macro whereBuscar en el query builder (Eloquent la hereda).
     * Las columnas vienen del código, nunca del usuario.
     */
    public static function registrarMacro(): void
    {
        Builder::macro('whereBuscar', function (array $columnas, mixed $texto) {
            /** @var Builder $this */
            $patron = Busqueda::patron($texto);
            if ($patron === null) {
                return $this;
            }

            return $this->where(function (Builder $q) use ($columnas, $patron) {
                foreach ($columnas as $columna) {
                    $q->orWhereRaw($q->getGrammar()->wrap($columna)." LIKE ? ESCAPE '!'", [$patron]);
                }
            });
        });
    }
}
