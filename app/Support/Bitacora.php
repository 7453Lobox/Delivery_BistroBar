<?php

namespace App\Support;

use App\Models\Actividad;
use Illuminate\Support\Facades\Route;

/**
 * Convierte los registros técnicos de la bitácora en texto legible:
 * nombres de módulos, campos y registros, con enlace a su ficha.
 */
class Bitacora
{
    public const MODULOS = [
        'seguridad' => 'Seguridad',
        'pedidos' => 'Pedidos',
        'pagos' => 'Pagos',
        'entregas' => 'Entregas',
        'productos' => 'Productos',
        'clientes' => 'Clientes',
        'repartidores' => 'Repartidores',
        'usuarios' => 'Usuarios',
        'cupones' => 'Cupones',
        'zonas' => 'Zonas',
        'empresas' => 'Empresas',
        'configuracion' => 'Configuración',
        'general' => 'General',
    ];

    public const EVENTOS = [
        'created' => ['Creación', 'success'],
        'updated' => ['Cambio', 'primary'],
        'deleted' => ['Eliminación', 'danger'],
        'restored' => ['Restauración', 'info'],
        'rol_cambiado' => ['Cambio de rol', 'warning'],
        'inicio_sesion' => ['Inicio de sesión', 'secondary'],
        'cierre_sesion' => ['Cierre de sesión', 'secondary'],
        'login_fallido' => ['Login fallido', 'danger'],
        'login_bloqueado' => ['Bloqueo por intentos', 'danger'],
        'clave_restablecida' => ['Contraseña restablecida', 'warning'],
        'enlace_recuperacion_otra_direccion' => ['Recuperación desde otra dirección', 'warning'],
        '2fa_iniciado' => ['2FA en configuración', 'info'],
        '2fa_activado' => ['2FA activado', 'success'],
        '2fa_desactivado' => ['2FA desactivado', 'danger'],
        '2fa_codigos' => ['Códigos 2FA regenerados', 'warning'],
        '2fa_codigo_recuperacion' => ['Entró con código de recuperación', 'warning'],
        '2fa_fallido' => ['Código 2FA incorrecto', 'danger'],
        'bitacora_exportada' => ['Bitácora exportada', 'info'],
        'bitacora_verificada' => ['Bitácora verificada', 'info'],
        'reset_sistema' => ['Reset del sistema', 'danger'],
        'modulo_activado' => ['Módulo activado', 'success'],
        'modulo_bloqueado' => ['Módulo bloqueado', 'warning'],
        'modulo_restablecido' => ['Módulo según el plan', 'info'],
        'plan_modulos' => ['Módulos del plan cambiados', 'warning'],
    ];

    /** Eventos que se muestran resaltados como alertas de seguridad. */
    public const EVENTOS_ALERTA = ['login_fallido', 'login_bloqueado', '2fa_desactivado', '2fa_fallido', '2fa_codigo_recuperacion', 'rol_cambiado', 'clave_restablecida'];

    public const CAMPOS = [
        'name' => 'Nombre', 'nombre' => 'Nombre', 'email' => 'Correo', 'telefono' => 'Teléfono',
        'activo' => 'Activo', 'rol' => 'Rol', 'two_factor_confirmed_at' => 'Doble factor confirmado',
        'numero' => 'Número', 'estado' => 'Estado', 'estado_pago' => 'Estado de pago', 'tipo_pago' => 'Tipo de pago',
        'subtotal' => 'Subtotal', 'descuento' => 'Descuento', 'costo_delivery' => 'Costo de envío', 'total' => 'Total',
        'impuesto' => 'Impuesto', 'impuesto_nombre' => 'Nombre del impuesto', 'impuesto_tasa' => 'Tasa de impuesto',
        'impuesto_activo' => 'Cobra impuesto', 'precios_con_impuesto' => 'Precios con impuesto incluido',
        'cliente_id' => 'Cliente', 'repartidor_id' => 'Repartidor', 'user_id' => 'Usuario', 'cupon_id' => 'Cupón',
        'direccion_entrega' => 'Dirección de entrega', 'referencia_entrega' => 'Referencia', 'distrito_entrega' => 'Distrito',
        'notas' => 'Notas', 'motivo_cancelacion' => 'Motivo de cancelación', 'fecha_programada' => 'Fecha programada',
        'fecha_entrega' => 'Fecha de entrega', 'precio' => 'Precio', 'precio_delivery' => 'Precio delivery',
        'stock' => 'Stock', 'codigo' => 'Código', 'disponible' => 'Disponible', 'categoria_id' => 'Categoría',
        'unidad' => 'Unidad', 'descripcion' => 'Descripción', 'imagen' => 'Imagen', 'monto' => 'Monto',
        'metodo' => 'Método', 'vuelto' => 'Vuelto', 'referencia' => 'Referencia', 'valor' => 'Valor', 'tipo' => 'Tipo',
        'monto_minimo' => 'Monto mínimo', 'descuento_maximo' => 'Descuento máximo', 'usos_maximos' => 'Usos máximos',
        'valido_desde' => 'Válido desde', 'valido_hasta' => 'Válido hasta', 'clave' => 'Clave',
        'tiempo_estimado_min' => 'Tiempo estimado (min)', 'monto_minimo_pedido' => 'Pedido mínimo',
        'observaciones' => 'Observaciones', 'documento' => 'Documento', 'direccion' => 'Dirección',
        'correo' => 'Correo intentado', 'foto' => 'Foto', 'plan_id' => 'Plan', 'licencia' => 'Licencia de conducción',
        'dni' => 'Documento', 'tipo_vehiculo' => 'Vehículo', 'placa' => 'Placa', 'dispositivo' => 'Dispositivo',
        'filtros' => 'Filtros', 'resultado' => 'Resultado', 'registros' => 'Registros', 'formato' => 'Formato',
    ];

    public static function modulo(?string $log): string
    {
        return isset(self::MODULOS[$log]) ? __(self::MODULOS[$log]) : ucfirst((string) $log);
    }

    /** [texto, color bootstrap] del evento */
    public static function evento(?string $evento): array
    {
        return isset(self::EVENTOS[$evento]) ? [__(self::EVENTOS[$evento][0]), self::EVENTOS[$evento][1]] : [ucfirst((string) $evento), 'secondary'];
    }

    public static function campo(string $campo): string
    {
        return isset(self::CAMPOS[$campo]) ? __(self::CAMPOS[$campo]) : ucfirst(str_replace('_', ' ', $campo));
    }

    public static function valor(mixed $v): string
    {
        return match (true) {
            is_null($v) => '—',
            is_bool($v) => $v ? __('Sí') : __('No'),
            is_array($v) && $v === [] => '—',
            is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE),
            default => mb_strimwidth((string) $v, 0, 120, '…'),
        };
    }

    /** Nombre legible del registro afectado. */
    public static function registro(Actividad $a): string
    {
        $s = $a->subject;
        $tipo = class_basename((string) $a->subject_type);

        if (! $a->subject_type) {
            return '—';
        }

        if (! $s) {
            return __(':tipo #:id (eliminado)', ['tipo' => $tipo, 'id' => $a->subject_id]);
        }

        return match ($tipo) {
            'Pedido' => __('Pedido :nombre', ['nombre' => $s->numero]),
            'User' => __('Usuario :nombre', ['nombre' => $s->name]),
            'Producto' => __('Producto :nombre', ['nombre' => $s->nombre]),
            'Cliente' => __('Cliente :nombre', ['nombre' => $s->nombre]),
            'Repartidor' => __('Repartidor :nombre', ['nombre' => $s->nombre]),
            'Categoria' => __('Categoría :nombre', ['nombre' => $s->nombre]),
            'Cupon' => __('Cupón :nombre', ['nombre' => $s->codigo]),
            'Zona' => __('Zona :nombre', ['nombre' => $s->nombre]),
            'Configuracion' => __('Configuración «:clave»', ['clave' => $s->clave]),
            'Pago' => $s->pedido ? __('Pago #:id del pedido :numero', ['id' => $s->id, 'numero' => $s->pedido->numero]) : __('Pago #:id', ['id' => $s->id]),
            'Entrega' => $s->pedido ? __('Entrega #:id del pedido :numero', ['id' => $s->id, 'numero' => $s->pedido->numero]) : __('Entrega #:id', ['id' => $s->id]),
            default => "{$tipo} #{$a->subject_id}",
        };
    }

    /** Enlace a la ficha del registro, si existe. */
    public static function enlace(Actividad $a): ?string
    {
        $s = $a->subject;
        if (! $s) {
            return null;
        }

        $ruta = match (class_basename($a->subject_type)) {
            'Pedido' => ['pedidos.show', $s],
            'Producto' => ['productos.show', $s],
            'Cliente' => ['clientes.show', $s],
            'Repartidor' => ['repartidores.show', $s],
            'User' => ['usuarios.edit', $s],
            'Pago', 'Entrega' => $s->pedido ? ['pedidos.show', $s->pedido] : null,
            default => null,
        };

        return $ruta && Route::has($ruta[0]) ? route($ruta[0], $ruta[1]) : null;
    }

    /**
     * Cambios como filas [campo, antes, después].
     */
    public static function cambios(Actividad $a): array
    {
        $props = $a->properties ? $a->properties->toArray() : [];
        $nuevos = $props['attributes'] ?? [];
        $viejos = $props['old'] ?? [];
        $filas = [];

        foreach (array_unique(array_merge(array_keys($viejos), array_keys($nuevos))) as $campo) {
            $filas[] = [
                self::campo($campo),
                array_key_exists($campo, $viejos) ? self::valor($viejos[$campo]) : ($a->event === 'created' ? '' : '—'),
                array_key_exists($campo, $nuevos) ? self::valor($nuevos[$campo]) : '—',
            ];
        }

        foreach (array_diff_key($props, ['attributes' => 1, 'old' => 1]) as $campo => $valor) {
            $filas[] = [self::campo($campo), '', self::valor($valor)];
        }

        return $filas;
    }

    /** Navegador y sistema a partir del user agent. */
    public static function dispositivo(?string $ua): string
    {
        if (! $ua) {
            return '—';
        }

        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => __('Otro'),
        };
        $so = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return trim("{$nav} · {$so}", ' ·');
    }
}
