<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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

        // IP real del visitante detrás de Cloudflare (y del proxy local de Hestia).
        // Sin esto, la bitácora y los límites de intentos verían la IP de Cloudflare
        // y un bloqueo por IP afectaría a todos los usuarios a la vez.
        // Rangos publicados por Cloudflare: https://www.cloudflare.com/ips/
        $middleware->trustProxies(
            at: array_filter(array_merge(
                ['127.0.0.1', '::1'],
                [
                    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
                    '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
                    '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
                    '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
                    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
                    '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
                ],
                explode(',', (string) env('PROXIES_CONFIABLES', ''))
            )),
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
        );

        // Cabeceras de seguridad en todas las respuestas
        $middleware->append(\App\Http\Middleware\CabecerasSeguridad::class);

        // Bitácora: agrupa los cambios de una misma petición
        $middleware->web(append: [\App\Http\Middleware\AgruparBitacora::class]);
        $middleware->api(append: [\App\Http\Middleware\AgruparBitacora::class]);

        // Límite general de la API (limitador 'api' en AppServiceProvider)
        $middleware->throttleApi();

        // Alias del paquete spatie/laravel-permission
        $middleware->alias([
            'role'              => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'        => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'=> \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            // Expulsa usuarios desactivados con sesión o token abiertos
            'activo'            => \App\Http\Middleware\AsegurarUsuarioActivo::class,
            // Obliga a super-admin y admin a tener doble factor
            'exigir2fa'         => \App\Http\Middleware\ExigirDobleFactor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Reglas de negocio rechazadas: cambio de estado no permitido (F4-01) o
        // stock insuficiente (F4-02). El mensaje ya está en español.
        $reglaDeNegocio = function (\DomainException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage())->withInput();
        };
        $exceptions->dontReport([\App\Exceptions\TransicionInvalida::class, \App\Exceptions\StockInsuficiente::class, \App\Exceptions\CuponInvalido::class, \App\Exceptions\PagoInvalido::class]);
        $exceptions->render(fn (\App\Exceptions\TransicionInvalida $e, \Illuminate\Http\Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (\App\Exceptions\StockInsuficiente $e, \Illuminate\Http\Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (\App\Exceptions\CuponInvalido $e, \Illuminate\Http\Request $r) => $reglaDeNegocio($e, $r));
        $exceptions->render(fn (\App\Exceptions\PagoInvalido $e, \Illuminate\Http\Request $r) => $reglaDeNegocio($e, $r));
    })->create();
