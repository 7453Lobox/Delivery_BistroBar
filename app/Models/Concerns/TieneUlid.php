<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * Identificador público ULID (F1-18).
 *
 * - El id entero sigue siendo la clave primaria interna (llaves foráneas, autoincremento).
 * - La columna `ulid` se llena sola al crear y es la clave de las rutas:
 *   route('pedidos.show', $pedido) genera /pedidos/01jf..., nunca /pedidos/15.
 * - Un valor que no es un ULID válido en la URL responde 404 sin consultar la base.
 * - En la API, el "id" que se publica es el ULID.
 */
trait TieneUlid
{
    use HasUlids;

    /** Solo `ulid` es único y generado; `id` sigue siendo entero autoincremental. */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
