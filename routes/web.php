<?php

use App\Http\Controllers\ArchivoController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\InvitacionController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\CuponController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\FacturacionConfigController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\IntegracionController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\Plataforma\AjustesController as PlataformaAjustesController;
use App\Http\Controllers\Plataforma\AltaEmpresaController;
use App\Http\Controllers\Plataforma\EmpresaController as PlataformaEmpresaController;
use App\Http\Controllers\Plataforma\PlanController as PlataformaPlanController;
use App\Http\Controllers\Plataforma\SoporteController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProteccionDatosController;
use App\Http\Controllers\RepartidorController;
use App\Http\Controllers\RepartidorPanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ZonaController;
use App\Support\EmpresaActual;
use Illuminate\Support\Facades\Route;

// Redirect raíz al dashboard
Route::get('/', fn () => redirect()->route('inicio'));

// F3-10: política de tratamiento de datos (pública: la de la empresa de la dirección visitada)
Route::get('/politica-de-datos', [ProteccionDatosController::class, 'politica'])->name('politica-datos');

// F1-06: entrar con Google (solo usuarios ya invitados). El regreso de Google es
// siempre en la dirección principal; "entrar" recibe el enlace de un solo uso en
// la dirección de la empresa.
Route::middleware(['guest', 'throttle:login-google'])->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirigir'])->name('google.redirigir');
    Route::get('/auth/google/callback', [GoogleController::class, 'regreso'])->name('google.regreso');
    Route::get('/auth/google/entrar/{token}', [GoogleController::class, 'entrar'])
        ->where('token', '[A-Za-z0-9]{48}')->name('google.entrar');
});

// F1-06: la persona invitada crea su contraseña con el enlace firmado del correo.
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/invitacion/{invitado}', [InvitacionController::class, 'mostrar'])->name('invitacion.mostrar');
    Route::post('/invitacion/{invitado}', [InvitacionController::class, 'aceptar'])->name('invitacion.aceptar');
});

// Página de inicio según el rol: el repartidor va a su panel, el resto al dashboard
Route::get('/inicio', function () {
    // F2-13: el super-admin sin empresa elegida empieza en el panel de la plataforma
    if (auth()->user()->hasRole('super-admin') && EmpresaActual::id() === null) {
        return redirect()->route('plataforma.empresas.index');
    }

    return auth()->user()->can('ver dashboard')
        ? redirect()->route('dashboard')
        : redirect()->route('repartidor.index');
})->middleware(['auth', 'inactividad', 'activo', 'exigir2fa'])->name('inicio');

// Rutas autenticadas
Route::middleware(['auth', 'auth.session', 'inactividad', 'activo', 'exigir2fa', 'empresa.elegida'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('can:ver dashboard');

    // Clientes
    Route::middleware('can:ver clientes')->group(function () {
        Route::resource('clientes', ClienteController::class);
        // F3-10: derechos de acceso y supresión del cliente
        Route::middleware('can:gestionar datos personales')->group(function () {
            Route::get('/clientes/{cliente}/datos-personales', [ProteccionDatosController::class, 'exportar'])->name('clientes.datos.exportar');
            Route::delete('/clientes/{cliente}/datos-personales', [ProteccionDatosController::class, 'suprimir'])->name('clientes.datos.suprimir');
        });
    });

    // Productos y Categorías
    Route::middleware('can:ver productos')->group(function () {
        Route::resource('productos', ProductoController::class);
        Route::resource('categorias', CategoriaController::class)->except(['create', 'edit', 'show']);

        // Inventario
        Route::middleware('modulo:inventario')->group(function () {
            Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
            Route::get('/inventario/{producto}/kardex', [InventarioController::class, 'kardex'])->name('inventario.kardex');
            Route::post('/inventario/{producto}/ajustar', [InventarioController::class, 'ajustar'])->name('inventario.ajustar');
        });
    });

    // Pedidos
    Route::middleware('can:ver pedidos')->group(function () {
        Route::resource('pedidos', PedidoController::class);
        Route::post('/pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado'])
            ->name('pedidos.cambiar-estado')
            ->middleware('can:editar pedidos');

        // Comprobantes PDF
        Route::get('/pedidos/{pedido}/ticket', [ComprobanteController::class, 'ticket'])
            ->name('pedidos.ticket');
        Route::get('/pedidos/{pedido}/comprobante', [ComprobanteController::class, 'comprobante'])
            ->name('pedidos.comprobante');

        // Notificación WhatsApp/Email
        Route::get('/pedidos/{pedido}/notificar', [PedidoController::class, 'notificarWhatsapp'])
            ->middleware('modulo:notificaciones')->name('pedidos.notificar');
    });

    // Reporte de ventas en PDF
    Route::middleware(['modulo:reportes', 'can:ver reportes'])->group(function () {
        Route::get('/reportes/ventas/pdf', [ComprobanteController::class, 'reporteVentas'])
            ->name('reportes.ventas.pdf');
    });

    // Repartidores
    Route::middleware(['modulo:repartidores', 'can:ver repartidores'])->group(function () {
        // El parámetro se nombra a mano: Laravel lo dejaría en {repartidore} y el
        // controlador (Repartidor $repartidor) recibiría una ficha vacía.
        Route::resource('repartidores', RepartidorController::class)->parameters(['repartidores' => 'repartidor']);
        Route::post('/repartidores/{repartidor}/estado', [RepartidorController::class, 'cambiarEstado'])
            ->name('repartidores.cambiar-estado');
    });

    // Entregas
    Route::middleware(['modulo:repartidores', 'can:ver entregas'])->group(function () {
        Route::get('/entregas', [EntregaController::class, 'index'])->name('entregas.index');
        Route::post('/entregas/asignar', [EntregaController::class, 'asignar'])
            ->name('entregas.asignar')
            ->middleware('can:asignar entregas');
        Route::post('/entregas/{entrega}/estado', [EntregaController::class, 'actualizarEstado'])
            ->name('entregas.actualizar-estado')
            ->middleware('can:actualizar entregas');
    });

    // Pagos
    Route::middleware(['modulo:pagos', 'can:ver pagos'])->group(function () {
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::post('/pagos', [PagoController::class, 'store'])
            ->name('pagos.store')
            ->middleware('can:registrar pagos');
    });

    // Reportes
    Route::middleware(['modulo:reportes', 'can:ver reportes'])->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('/ventas', [ReporteController::class, 'ventas'])->name('ventas');
        Route::get('/repartidores', [ReporteController::class, 'repartidores'])->name('repartidores');
        Route::get('/clientes', [ReporteController::class, 'clientes'])->name('clientes');
    });

    // Usuarios (solo admin/super-admin)
    Route::middleware('can:ver usuarios')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except(['show']);
        // F1-06: reenviar la invitación por correo a un usuario que todavía no ha entrado
        Route::post('/usuarios/{usuario}/invitacion', [UsuarioController::class, 'reenviarInvitacion'])
            ->middleware(['can:editar usuarios', 'throttle:6,1'])->name('usuarios.invitacion');
        // Desactivar (sigue en la lista) y restaurar un usuario eliminado
        Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
        Route::post('/usuarios/{usuario}/restaurar', [UsuarioController::class, 'restaurar'])
            ->withTrashed()->name('usuarios.restaurar');
    });

    // Cupones / promociones
    // F1-08: cupones con permiso propio (antes bastaba "editar pedidos")
    Route::middleware(['modulo:cupones', 'can:gestionar cupones'])->group(function () {
        Route::get('/cupones', [CuponController::class, 'index'])->name('cupones.index');
        Route::post('/cupones', [CuponController::class, 'store'])->name('cupones.store');
        Route::put('/cupones/{cupon}', [CuponController::class, 'update'])->name('cupones.update');
        Route::delete('/cupones/{cupon}', [CuponController::class, 'destroy'])->name('cupones.destroy');
    });
    Route::post('/cupones/validar', [CuponController::class, 'validar_codigo'])
        ->middleware(['modulo:cupones', 'can:crear pedidos', 'throttle:30,1'])->name('cupones.validar');

    // Zonas de delivery
    Route::middleware(['modulo:zonas', 'can:ver configuracion'])->group(function () {
        Route::get('/zonas', [ZonaController::class, 'index'])->name('zonas.index');
        // F1-08: crear, cambiar o borrar zonas exige "editar configuracion"
        Route::middleware('can:editar configuracion')->group(function () {
            Route::post('/zonas', [ZonaController::class, 'store'])->name('zonas.store');
            Route::put('/zonas/{zona}', [ZonaController::class, 'update'])->name('zonas.update');
            Route::delete('/zonas/{zona}', [ZonaController::class, 'destroy'])->name('zonas.destroy');
        });
    });
    Route::get('/zonas/{zona}/tarifa', [ZonaController::class, 'tarifa'])
        ->middleware(['modulo:zonas', 'can:crear pedidos'])->name('zonas.tarifa');

    // F3-09: facturación electrónica
    Route::middleware(['modulo:facturacion', 'can:facturar'])->group(function () {
        Route::get('/facturas', [FacturaController::class, 'index'])->name('facturas.index');
        Route::get('/facturas/{factura}', [FacturaController::class, 'show'])->name('facturas.show');
        Route::post('/facturas/{factura}/reintentar', [FacturaController::class, 'reintentar'])->name('facturas.reintentar');
        Route::post('/pedidos/{pedido}/factura', [FacturaController::class, 'emitir'])->name('facturas.emitir');
    });
    Route::middleware(['modulo:facturacion', 'can:editar configuracion'])->prefix('configuracion/facturacion')->name('facturacion.')->group(function () {
        Route::put('/datos-fiscales', [FacturacionConfigController::class, 'datosFiscales'])->name('datos-fiscales');
        Route::post('/resoluciones', [FacturacionConfigController::class, 'guardarResolucion'])->name('resoluciones.store');
        Route::patch('/resoluciones/{resolucion}/desactivar', [FacturacionConfigController::class, 'desactivarResolucion'])->name('resoluciones.desactivar');
    });

    // Configuración
    Route::middleware('can:ver configuracion')->group(function () {
        Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
        Route::put('/configuracion', [ConfiguracionController::class, 'update'])
            ->name('configuracion.update')
            ->middleware('can:editar configuracion');
        Route::post('/configuracion/logo', [ConfiguracionController::class, 'logo'])
            ->name('configuracion.logo')
            ->middleware('can:editar configuracion');
        // País y región: al cambiar el país se ajustan moneda, zona horaria, idioma, métodos de pago e impuesto sugerido
        Route::put('/configuracion/region', [ConfiguracionController::class, 'region'])
            ->name('configuracion.region')
            ->middleware('can:editar configuracion');
        // F3-10: política de tratamiento de datos de la empresa
        Route::put('/configuracion/politica-datos', [ProteccionDatosController::class, 'guardarPolitica'])
            ->name('configuracion.politica-datos')
            ->middleware('can:editar configuracion');
        // F3-08: métodos de pago que acepta la empresa
        Route::put('/configuracion/metodos-pago', [ConfiguracionController::class, 'metodosPago'])
            ->name('configuracion.metodos-pago')
            ->middleware('can:editar configuracion');
        // F3-07: impuestos de la empresa
        Route::put('/configuracion/impuestos', [ConfiguracionController::class, 'impuestos'])
            ->name('configuracion.impuestos')
            ->middleware('can:editar configuracion');
    });

    // Bitácora de auditoría (super-admin y admin)
    Route::middleware('can:ver bitacora')->prefix('bitacora')->name('bitacora.')->group(function () {
        Route::get('/', [BitacoraController::class, 'index'])->name('index');
        Route::get('/exportar', [BitacoraController::class, 'exportar'])->name('exportar');
        Route::post('/verificar', [BitacoraController::class, 'verificar'])->name('verificar');
    });

    // F1-13: llaves de API para integraciones (pide confirmar la contraseña al entrar)
    Route::middleware(['modulo:integraciones', 'can:gestionar integraciones'])->prefix('integraciones')->name('integraciones.')->group(function () {
        Route::get('/', [IntegracionController::class, 'index'])
            ->middleware('password.confirm')->name('index');
        Route::post('/', [IntegracionController::class, 'store'])
            ->middleware('throttle:10,1')->name('store');
        Route::delete('/{llave}', [IntegracionController::class, 'destroy'])
            ->whereNumber('llave')->name('destroy');
    });

    // F2-11..F2-14: panel de la plataforma (solo super-admin)
    Route::middleware('role:super-admin')->prefix('plataforma')->name('plataforma.')->group(function () {
        Route::get('/empresas', [PlataformaEmpresaController::class, 'index'])->name('empresas.index');
        // F2-14: alta paso a paso (antes de /empresas/{empresa} para que "nueva" no se lea como empresa)
        Route::get('/empresas/nueva/{paso?}', [AltaEmpresaController::class, 'mostrar'])->where('paso', '[1-4]')->name('empresas.alta');
        Route::post('/empresas/nueva/datos', [AltaEmpresaController::class, 'guardarDatos'])->name('empresas.alta.datos');
        Route::post('/empresas/nueva/plan', [AltaEmpresaController::class, 'guardarPlan'])->name('empresas.alta.plan');
        Route::post('/empresas/nueva/admin', [AltaEmpresaController::class, 'guardarAdmin'])->name('empresas.alta.admin');
        Route::post('/empresas/nueva/crear', [AltaEmpresaController::class, 'crear'])->name('empresas.alta.crear');
        Route::post('/empresas/nueva/cancelar', [AltaEmpresaController::class, 'cancelar'])->name('empresas.alta.cancelar');
        Route::get('/empresas/{empresa}', [PlataformaEmpresaController::class, 'show'])->name('empresas.show');
        Route::put('/empresas/{empresa}', [PlataformaEmpresaController::class, 'update'])->name('empresas.update');
        Route::post('/empresas/{empresa}/estado', [PlataformaEmpresaController::class, 'cambiarEstado'])->name('empresas.estado');
        Route::post('/empresas/{empresa}/plan', [PlataformaEmpresaController::class, 'cambiarPlan'])->name('empresas.plan');
        Route::post('/empresas/{empresa}/modulos', [PlataformaEmpresaController::class, 'ajustarModulo'])->name('empresas.modulos');
        Route::post('/empresas/{empresa}/logo', [PlataformaEmpresaController::class, 'logo'])->name('empresas.logo');
        // Datos de prueba para mostrar la empresa a un cliente, y vaciarla antes de entregarla
        Route::post('/empresas/{empresa}/datos-prueba', [PlataformaEmpresaController::class, 'cargarDemo'])->name('empresas.demo');
        Route::delete('/empresas/{empresa}/datos', [PlataformaEmpresaController::class, 'vaciar'])->name('empresas.vaciar');
        Route::get('/ajustes', [PlataformaAjustesController::class, 'index'])->name('ajustes.index');
        Route::put('/ajustes', [PlataformaAjustesController::class, 'update'])->name('ajustes.update');
        Route::post('/empresas/{empresa}/entrar', [SoporteController::class, 'entrar'])->name('empresas.entrar');
        Route::post('/salir', [SoporteController::class, 'salir'])->name('salir');
        Route::get('/planes', [PlataformaPlanController::class, 'index'])->name('planes.index');
        Route::put('/planes/{plan}', [PlataformaPlanController::class, 'update'])->name('planes.update');
    });

    // Backup / Restore / Reset (solo super-admin)
    Route::middleware('role:super-admin')->prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'crear'])->name('crear');
        Route::get('/descargar/{archivo}', [BackupController::class, 'descargar'])->name('descargar');
        Route::delete('/{archivo}', [BackupController::class, 'eliminar'])->name('eliminar');
        // Restaurar ya no está disponible desde la web: php artisan crm:restaurar-backup
        Route::post('/reset', [BackupController::class, 'reset'])->name('reset');
    });

    // Panel del repartidor (rol repartidor o admin)
    // F1-08: además de tener ficha de repartidor, exige los permisos de entregas
    Route::prefix('repartidor')->name('repartidor.')->middleware(['modulo:repartidores', 'can:ver entregas'])->group(function () {
        Route::get('/', [RepartidorPanelController::class, 'index'])->name('index');
        Route::get('/entrega/{entrega}', [RepartidorPanelController::class, 'detalle'])->name('entrega');
        Route::post('/entrega/{entrega}/estado', [RepartidorPanelController::class, 'actualizarEstado'])
            ->middleware('can:actualizar entregas')->name('actualizar');
        Route::post('/ubicacion', [RepartidorPanelController::class, 'ubicacion'])->name('ubicacion')
            ->middleware(['can:actualizar entregas', 'throttle:gps']);
    });

    // F2-06: archivos privados de la empresa (solo usuarios conectados de la misma empresa)
    Route::get('/archivos/repartidores/{repartidor}/foto', [ArchivoController::class, 'fotoRepartidor'])
        ->middleware('modulo:repartidores')->name('archivos.repartidor.foto');
    Route::get('/archivos/repartidores/{repartidor}/licencia', [ArchivoController::class, 'licenciaRepartidor'])
        ->middleware(['modulo:repartidores', 'can:ver repartidores'])->name('archivos.repartidor.licencia');

    // Perfil de usuario (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Pide la contraseña antes de activar o cambiar el doble factor y vuelve al perfil
    Route::get('/profile/confirmar', function () {
        session()->put('url.intended', route('profile.edit'));

        return redirect()->route('password.confirm');
    })->name('profile.confirmar');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // F1-02: cerrar la sesión en los demás dispositivos
    Route::post('/profile/sesiones/cerrar-otras', [ProfileController::class, 'cerrarOtrasSesiones'])
        ->middleware('throttle:5,1')->name('profile.sesiones.cerrar');
    // F1-06: quitar la cuenta de Google vinculada
    Route::delete('/profile/google', [ProfileController::class, 'desvincularGoogle'])->name('profile.google.desvincular');

    // F1-02: aviso de inactividad. "estado" solo consulta; "mantener" cuenta como actividad.
    Route::get('/sesion/estado', [ProfileController::class, 'estadoSesion'])->name('sesion.estado');
    Route::post('/sesion/mantener', [ProfileController::class, 'estadoSesion'])->name('sesion.mantener');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
