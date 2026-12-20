<?php

namespace App\Support;

use App\Models\Empresa;
use Laravel\Pennant\Feature;

/**
 * Catálogo de módulos de la plataforma (F2-08).
 *
 * El catálogo vive en el código, igual que los permisos (App\Support\Permisos):
 * un módulo existe porque hay pantallas y reglas que lo implementan. En la base
 * solo se guarda qué módulos trae cada plan (plan_modulo) y los ajustes de cada
 * empresa (empresa_modulo).
 *
 * - Básicos: sin ellos el CRM no funciona; siempre activos y no se pueden bloquear.
 * - Opcionales: dependen del plan y de los ajustes de la empresa.
 *
 * Se consultan con Laravel Pennant: Feature::active('inventario'), @feature en
 * Blade y, desde F2-09, el middleware modulo:inventario.
 */
final class Modulos
{
    /** clave => [nombre, descripción, básico] */
    public const CATALOGO = [
        'pedidos' => ['Pedidos', 'Pedidos, estados, tickets y comprobantes.', true],
        'clientes' => ['Clientes', 'Ficha e historial de clientes.', true],
        'productos' => ['Productos', 'Catálogo de productos y categorías.', true],
        'usuarios' => ['Usuarios', 'Usuarios y roles de la empresa.', true],
        'configuracion' => ['Configuración', 'Datos y ajustes de la empresa.', true],
        'bitacora' => ['Bitácora', 'Registro de actividad y seguridad.', true],
        'repartidores' => ['Repartidores y entregas', 'Repartidores, asignación de entregas y panel del repartidor.', false],
        'pagos' => ['Pagos', 'Registro de pagos y vuelto.', false],
        'zonas' => ['Zonas de envío', 'Costo de envío y pedido mínimo por zona.', false],
        'inventario' => ['Inventario', 'Control de stock, kardex y ajustes.', false],
        'cupones' => ['Cupones', 'Cupones y promociones.', false],
        'reportes' => ['Reportes', 'Reportes de ventas, clientes y repartidores.', false],
        'notificaciones' => ['Notificaciones', 'Avisos al cliente por WhatsApp y correo.', false],
        'integraciones' => ['Integraciones (API)', 'Llaves de API para conectar otros sistemas.', false],
        'facturacion' => ['Facturación electrónica', 'Facturas electrónicas de los pedidos con un proveedor autorizado (DIAN).', false],
    ];

    /** @return list<string> */
    public static function claves(): array
    {
        return array_keys(self::CATALOGO);
    }

    /** @return list<string> */
    public static function basicos(): array
    {
        return array_keys(array_filter(self::CATALOGO, fn ($m) => $m[2]));
    }

    /** @return list<string> */
    public static function opcionales(): array
    {
        return array_keys(array_filter(self::CATALOGO, fn ($m) => ! $m[2]));
    }

    /**
     * ¿La empresa (o la actual, si no se indica) tiene el módulo? Pasa por Pennant.
     */
    public static function activo(string $clave, ?Empresa $empresa = null): bool
    {
        return $empresa ? Feature::for($empresa)->active($clave) : Feature::active($clave);
    }

    public static function existe(string $clave): bool
    {
        return isset(self::CATALOGO[$clave]);
    }

    public static function esBasico(string $clave): bool
    {
        return (self::CATALOGO[$clave][2] ?? false) === true;
    }

    public static function nombre(string $clave): string
    {
        return isset(self::CATALOGO[$clave]) ? __(self::CATALOGO[$clave][0]) : $clave;
    }

    public static function descripcion(string $clave): string
    {
        return isset(self::CATALOGO[$clave]) ? __(self::CATALOGO[$clave][1]) : '';
    }
}
