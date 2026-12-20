<?php

use App\Exceptions\CuponInvalido;
use App\Exceptions\FacturaInvalida;
use App\Exceptions\LimiteDelPlan;
use App\Exceptions\PagoInvalido;
use App\Exceptions\StockInsuficiente;
use App\Exceptions\TransicionInvalida;
use App\Http\Middleware\AgruparBitacora;
use App\Http\Middleware\AplicarIdioma;
use App\Http\Middleware\AsegurarUsuarioActivo;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\CerrarSesionPorInactividad;
use App\Http\Middleware\DescartarFiltrosEnLista;
use App\Http\Middleware\ExigirDobleFactor;
use App\Http\Middleware\ExigirEmpresaElegida;
use App\Http\Middleware\ExigirModulo;
use App\Http\Middleware\ExigirModuloIntegraciones;
use App\Http\Middleware\ExigirUsuarioDeLaEmpresaDelHost;
use App\Http\Middleware\IdentificarEmpresaPorHost;
use App\Http\Middleware\VerificarTurnstile;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Sentry\Laravel\Integration;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // F2-09: el módulo se revisa después de autenticar y antes de buscar el
        // registro de la URL: sin el módulo responde 403 con su mensaje (no 404).
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ExigirModulo::class);
        // F3-02: el idioma sale de la empresa del usuario: después de autenticar (en la API, el token)
        $middleware->appendToPriorityList(after: AuthenticatesRequests::class, append: AplicarIdioma::class);

        // IP real del visitante detrás de Cloudflare (y del proxy local de Hestia).
        // Sin esto, la bitácora y los límites de intentos verían la IP de Cloudflare
        // y un bloqueo por IP afectaría a todos los usuarios a la vez.
        // Rangos publicados por Cloudflare: https://www.cloudflare.com/ips/
        // La lista está en config('app.proxies_confiables') y se aplica en
        // AppServiceProvider (aquí la configuración todavía no está cargada).
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );

        // Cabeceras de seguridad en todas las respuestas
        $middleware->append(CabecerasSeguridad::class);

        // Bitácora: agrupa los cambios de una misma petición
        // Empresa por la dirección (crm-happywok.xatrix.co): se reconoce antes de la sesión;
        // con la sesión ya abierta, solo se permiten usuarios de esa empresa.
        $middleware->web(
            prepend: [IdentificarEmpresaPorHost::class, DescartarFiltrosEnLista::class],
            append: [ExigirUsuarioDeLaEmpresaDelHost::class, AplicarIdioma::class, AgruparBitacora::class, VerificarTurnstile::class],
        );
        $middleware->api(prepend: [DescartarFiltrosEnLista::class], append: [AplicarIdioma::class, AgruparBitacora::class]);

        // Límite general de la API (limitador 'api' en AppServiceProvider)
        $middleware->throttleApi();

        // Alias del paquete spatie/laravel-permission
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            // Expulsa usuarios desactivados con sesión o token abiertos
            'activo' => AsegurarUsuarioActivo::class,
            // Obliga a super-admin y admin a tener doble factor
            'exigir2fa' => ExigirDobleFactor::class,
            // Cierra la sesión web tras un tiempo sin uso (F1-02)
            'inactividad' => CerrarSesionPorInactividad::class,
            // Abilities de los tokens de Sanctum (F1-11)
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            // Módulos contratados por la empresa (F2-09)
            'modulo' => ExigirModulo::class,
            'llave.integracion' => ExigirModuloIntegraciones::class,
            // El super-admin elige la empresa antes de ver datos de un negocio (F2-13)
            'empresa.elegida' => ExigirEmpresaElegida::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // F1-23: los errores se envían a Sentry si hay SENTRY_LARAVEL_DSN (sin él, no hace nada)
        Integration::handles($exceptions);

        // Reglas de negocio rechazadas: cambio de estado no permitido (F4-01) o
        // stock insuficiente (F4-02). El mensaje ya está en español.
        $reglaDeNegocio = function (DomainException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage())->withInput();
        };
        $exceptions->dontReport([TransicionInvalida::class, StockInsuficiente::class, CuponInvalido::class, PagoInvalido::class, LimiteDelPlan::class, FacturaInvalida::class]);
        $exceptions->render(fn (FacturaInvalida $e, Request $r) => $reglaDeNegocio($e, $r)); // F3-09
        $exceptions->render(fn (TransicionInvalida $e, Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (LimiteDelPlan $e, Request $r) => $reglaDeNegocio($e, $r)); // F2-10
        $exceptions->render(fn (StockInsuficiente $e, Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (CuponInvalido $e, Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (PagoInvalido $e, Request $r) => $reglaDeNegocio($e, $r));
    })->create();
