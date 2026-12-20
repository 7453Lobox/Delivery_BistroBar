<?php

namespace App\Providers;

use App\Facturacion\ProveedorFacturacion;
use App\Listeners\RegistrarEventosSeguridad;
use App\Models\Empresa;
use App\Support\Busqueda;
use App\Support\CargadorTraducciones;
use App\Support\EmpresaActual;
use App\Support\Modulos;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Translation\FileLoader;
use Illuminate\Validation\Rules\Password;
use Laravel\Pennant\Feature;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // F2-03: empresa actual, una por petición, trabajo en cola o prueba
        $this->app->scoped(EmpresaActual::class);

        // F3-09: proveedor de facturación electrónica (config/facturacion.php)
        $this->app->bind(ProveedorFacturacion::class, function () {
            $clave = (string) config('facturacion.proveedor');
            $clase = config("facturacion.proveedores.{$clave}") ?? throw new \RuntimeException("Proveedor de facturación desconocido: {$clave}");

            return $this->app->make($clase);
        });

        // F3-02: lang/es_CO.json (y las demás variantes) sobre lang/es.json
        // (extend: el proveedor de traducciones es diferido y volvería a registrar el suyo)
        $this->app->extend('translation.loader', fn (FileLoader $original, $app) => (new CargadorTraducciones(
            $app['files'], [base_path('vendor/laravel/framework/src/Illuminate/Translation/lang'), $app['path.lang']]
        ))->desde($original));
    }

    public function boot(): void
    {
        // F1-23: /up (para UptimeRobot) también comprueba la base de datos; si no
        // responde, /up da 500 y llega la alerta de caída.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));

        // IP real detrás de Cloudflare (lista en config/app.php)
        TrustProxies::at(config('app.proxies_confiables'));

        // Usar Bootstrap 5 para la paginación
        Paginator::useBootstrapFive();

        $this->definirModulos();

        $this->configurarLimitesDePeticiones();

        // Búsquedas LIKE con comodines escapados (F1-16)
        Busqueda::registrarMacro();

        // CSP (F1-17): <script @nonce> y <style @nonce> imprimen el nonce de la petición.
        Blade::directive('nonce', fn () => '<?php echo \'nonce="\'.e(\\Illuminate\\Support\\Facades\\Vite::cspNonce()).\'"\'; ?>');

        // Bitácora: eventos de seguridad (login, intentos fallidos, doble factor...)
        Event::subscribe(RegistrarEventosSeguridad::class);

        // Contraseñas (F1-01): mínimo 12 caracteres con letras y números; en producción
        // además se rechazan claves que aparecen en filtraciones conocidas.
        Password::defaults(function () {
            $regla = Password::min(12)->letters()->numbers();

            return app()->environment('production') ? $regla->uncompromised() : $regla;
        });
    }

    /**
     * Límites de peticiones (F0-09 y parte de F1-10 del plan de trabajo).
     */
    private function configurarLimitesDePeticiones(): void
    {
        // Login web y API: 5 intentos por minuto por correo + IP,
        // y 20 por minuto por IP (frena a quien prueba muchos correos).
        RateLimiter::for('login', function (Request $request) {
            $correo = Str::transliterate(Str::lower((string) $request->input('email')));

            $respuesta = function (Request $request, array $headers) {
                $segundos = (int) ($headers['Retry-After'] ?? 60);
                $mensaje = __('Demasiados intentos. Vuelve a intentarlo en :segundos segundos.', ['segundos' => $segundos]);

                activity('seguridad')->event('login_bloqueado')
                    ->withProperties(['correo' => mb_substr((string) $request->input('email'), 0, 120)])
                    ->log('bloqueo temporal por exceso de intentos de inicio de sesión');

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json(['message' => $mensaje], 429, $headers);
                }

                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors(['email' => $mensaje]);
            };

            return [
                Limit::perMinute(5)->by('correo:'.$correo.'|'.$request->ip())->response($respuesta),
                Limit::perMinute(20)->by('ip:'.$request->ip())->response($respuesta),
            ];
        });

        // API general: 60 peticiones por minuto por usuario (o por IP sin sesión).
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Passkeys (F1-07): opciones y verificación, 10 por minuto por IP.
        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Entrar con Google (F1-06): 10 por minuto por IP en cada paso del viaje.
        RateLimiter::for('login-google', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Ubicación GPS del repartidor: hasta 12 envíos por minuto (uno cada 5 s).
        RateLimiter::for('gps', function (Request $request) {
            return Limit::perMinute(12)->by($request->user()?->id ?: $request->ip());
        });
    }

    /**
     * F2-08: cada módulo es una "feature" de Pennant cuyo alcance es la empresa.
     * Feature::active('inventario') pregunta por la empresa actual;
     * Feature::for($empresa)->active('inventario') por otra.
     * La verdad está en planes, plan_modulo y empresa_modulo: Pennant usa el
     * driver "array" (solo recuerda durante la petición) para no guardar copias
     * que queden viejas al cambiar un plan.
     */
    private function definirModulos(): void
    {
        Feature::resolveScopeUsing(fn () => app(EmpresaActual::class)->empresa());

        foreach (Modulos::claves() as $clave) {
            Feature::define($clave, fn (?Empresa $empresa) => $empresa
                ? $empresa->tieneModulo($clave)
                : Modulos::esBasico($clave));
        }
    }
}
