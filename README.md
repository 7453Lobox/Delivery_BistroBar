# CRM Delivery

Sistema web para negocios de delivery: pedidos, clientes, productos e inventario, repartidores y entregas, pagos, cupones, zonas, reportes y comprobantes en PDF. Incluye una API para la app del repartidor.

Producción prevista: `https://delibistro.xatrix.co` (VPS con HestiaCP detrás de Cloudflare). País de lanzamiento: Colombia.

## Tecnología

- PHP 8.3+ y Laravel 13
- MySQL 8.4
- Laravel Fortify (login, doble factor, recuperación de contraseña), Sanctum (API), spatie/laravel-permission (roles)
- Blade + Bootstrap 5 (migración a Tailwind 4 + Livewire planificada)

## Instalación local (Laragon)

```
composer install
copy .env.example .env
php artisan key:generate
```

Crear la base `delivery_crm` en MySQL y luego:

```
php artisan migrate --seed
php artisan storage:link
php -S 127.0.0.1:8000 -t public
```

En local (`APP_ENV=local`) el seeder crea cuentas de prueba. Super-admin y admin deben activar el doble factor al entrar.

## Producción

- Plantilla de variables: `deploy/produccion.env.example` (nunca subir el `.env` real).
- Sin datos de demostración: `php artisan db:seed` solo crea roles, configuración y categorías.
- Crear el super-admin: `php artisan crm:crear-superadmin`
- Restaurar un backup (solo por consola): `php artisan crm:restaurar-backup archivo.sql`

## Seguridad aplicada

- Usuarios desactivados bloqueados en web y API, también con sesión o token abiertos.
- Límite de intentos: login 5/min por correo e IP; API 60/min; GPS 12/min.
- Doble factor obligatorio para super-admin y admin (web y API).
- Contraseñas de mínimo 12 caracteres con letras y números; en producción se rechazan claves filtradas.
- Cabeceras de seguridad, CSP (modo reporte hasta migrar el frontend), `noindex` y `robots.txt` bloqueando rastreadores.

El plan de trabajo completo y su avance se llevan en el documento "Plan de trabajo — CRM Delivery SaaS".
