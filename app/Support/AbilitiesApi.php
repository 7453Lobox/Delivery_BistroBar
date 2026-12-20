<?php

namespace App\Support;

use App\Models\User;

/**
 * F1-11: qué puede hacer cada token de la API (Sanctum "abilities").
 *
 * Un token solo recibe las abilities cuyo permiso tiene su usuario, y cada
 * ruta revisa además el permiso en el momento (si al usuario le quitan el
 * permiso, el token deja de servir para eso aunque no haya vencido).
 */
final class AbilitiesApi
{
    /** ability => [permiso necesario, descripción] */
    public const TODAS = [
        'catalogo:leer' => ['ver productos', 'Leer categorías y productos'],
        'pedidos:leer' => ['ver pedidos', 'Leer pedidos'],
        'entregas:leer' => ['ver entregas', 'Ver sus entregas (repartidor)'],
        'entregas:actualizar' => ['actualizar entregas', 'Cambiar el estado de sus entregas (repartidor)'],
        'ubicacion:enviar' => ['actualizar entregas', 'Enviar su ubicación GPS (repartidor)'],
    ];

    /** Las que se pueden dar a una llave de integración (sistemas externos). */
    public const INTEGRACION = ['catalogo:leer', 'pedidos:leer'];

    /** Abilities para el token de la app según los permisos del usuario. */
    public static function paraUsuario(User $user): array
    {
        return array_values(array_filter(
            array_keys(self::TODAS),
            fn (string $a) => $user->can(self::TODAS[$a][0])
        ));
    }

    public static function descripcion(string $ability): string
    {
        return isset(self::TODAS[$ability]) ? __(self::TODAS[$ability][1]) : $ability;
    }
}
