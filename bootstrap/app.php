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
        //
    })->create();
