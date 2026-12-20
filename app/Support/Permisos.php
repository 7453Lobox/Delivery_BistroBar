<?php

namespace App\Support;

/**
 * F1-08: matriz única de roles y permisos.
 *
 * La usan el seeder y el comando crm:sincronizar-permisos, que corre en cada
 * despliegue (deploy/actualizar.sh): cambiar un permiso aquí basta para que
 * llegue al servidor. No hay pantalla para editar permisos a mano.
 *
 * - super-admin: dueño de la PLATAFORMA. Todo, más copias de seguridad y
 *   reinicio de datos (y en la fase 2, el panel de empresas).
 * - admin: dueño o gerente de la EMPRESA. Administra todo su negocio:
 *   usuarios, configuración, zonas, cupones y bitácora. No puede crear ni
 *   tocar a un super-admin (UsuarioController).
 * - operador: atiende pedidos día a día (clientes, pedidos, asignar
 *   repartidor, cobrar). No borra datos ni ve reportes, usuarios o ajustes.
 * - repartidor: solo sus entregas (panel propio y app).
 */
final class Permisos
{
    public const ROLES = ['super-admin', 'admin', 'operador', 'repartidor'];

    /** Nombre visible de cada rol. */
    public const NOMBRES = [
        'super-admin' => 'Super administrador (plataforma)',
        'admin' => 'Administrador de la empresa',
        'operador' => 'Operador',
        'repartidor' => 'Repartidor',
    ];

    /** Permiso => descripción. */
    public const PERMISOS = [
        'ver dashboard' => 'Ver el panel principal',
        'ver clientes' => 'Ver clientes',
        'crear clientes' => 'Crear clientes',
        'editar clientes' => 'Editar clientes',
        'eliminar clientes' => 'Eliminar clientes',
        'gestionar datos personales' => 'Exportar y borrar los datos personales de un cliente (F3-10)',
        'ver productos' => 'Ver productos, categorías e inventario',
        'crear productos' => 'Crear productos y categorías',
        'editar productos' => 'Editar productos, categorías y ajustar stock',
        'eliminar productos' => 'Eliminar productos y categorías',
        'ver pedidos' => 'Ver pedidos',
        'crear pedidos' => 'Crear pedidos',
        'editar pedidos' => 'Editar pedidos y cambiar su estado',
        'cancelar pedidos' => 'Cancelar pedidos',
        'ver repartidores' => 'Ver repartidores',
        'crear repartidores' => 'Crear repartidores',
        'editar repartidores' => 'Editar repartidores',
        'eliminar repartidores' => 'Eliminar repartidores',
        'ver entregas' => 'Ver entregas',
        'asignar entregas' => 'Asignar repartidor a un pedido',
        'actualizar entregas' => 'Cambiar el estado de una entrega',
        'ver pagos' => 'Ver pagos',
        'registrar pagos' => 'Registrar pagos',
        'facturar' => 'Ver y emitir facturas electrónicas (F3-09)',
        'gestionar cupones' => 'Crear, editar y eliminar cupones',
        'ver reportes' => 'Ver y exportar reportes',
        'ver usuarios' => 'Ver usuarios',
        'crear usuarios' => 'Crear usuarios',
        'editar usuarios' => 'Editar usuarios y su rol',
        'eliminar usuarios' => 'Desactivar usuarios',
        'ver configuracion' => 'Ver configuración y zonas',
        'editar configuracion' => 'Cambiar configuración y zonas',
        'ver bitacora' => 'Ver y exportar la bitácora',
        'gestionar integraciones' => 'Crear y revocar llaves de API para integraciones',
    ];

    /** Rol => permisos. '*' = todos. */
    public const MATRIZ = [
        'super-admin' => ['*'],

        'admin' => [
            'ver dashboard',
            'ver clientes', 'crear clientes', 'editar clientes', 'eliminar clientes', 'gestionar datos personales',
            'ver productos', 'crear productos', 'editar productos', 'eliminar productos',
            'ver pedidos', 'crear pedidos', 'editar pedidos', 'cancelar pedidos',
            'ver repartidores', 'crear repartidores', 'editar repartidores', 'eliminar repartidores',
            'ver entregas', 'asignar entregas', 'actualizar entregas',
            'ver pagos', 'registrar pagos',
            'facturar',
            'gestionar cupones',
            'ver reportes',
            'ver usuarios', 'crear usuarios', 'editar usuarios', 'eliminar usuarios',
            'ver configuracion', 'editar configuracion',
            'ver bitacora',
            'gestionar integraciones',
        ],

        'operador' => [
            'ver dashboard',
            'ver clientes', 'crear clientes', 'editar clientes',
            'ver productos',
            'ver pedidos', 'crear pedidos', 'editar pedidos',
            'ver repartidores',
            'ver entregas', 'asignar entregas',
            'ver pagos', 'registrar pagos',
        ],

        'repartidor' => [
            'ver entregas', 'actualizar entregas',
        ],
    ];

    /** Permisos efectivos de un rol. */
    public static function de(string $rol): array
    {
        $lista = self::MATRIZ[$rol] ?? [];

        return $lista === ['*'] ? array_keys(self::PERMISOS) : $lista;
    }

    public static function nombre(string $rol): string
    {
        return isset(self::NOMBRES[$rol]) ? __(self::NOMBRES[$rol]) : ucfirst($rol);
    }
}
