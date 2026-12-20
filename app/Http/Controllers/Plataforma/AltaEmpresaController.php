<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EstadoEmpresa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\AltaEmpresaAdminRequest;
use App\Http\Requests\Plataforma\AltaEmpresaDatosRequest;
use App\Http\Requests\Plataforma\AltaEmpresaPlanRequest;
use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\User;
use App\Support\EmpresaActual;
use App\Support\Paises;
use Database\Seeders\CategoriasSeeder;
use Database\Seeders\ConfiguracionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * F2-14: alta de una empresa paso a paso (solo super-admin).
 *
 *  1. Datos: nombre, subdominio (se propone desde el nombre) y país.
 *  2. Región y plan: moneda, zona horaria e idioma (los propone el país), plan y estado.
 *  3. Administrador: nombre y correo del dueño de la empresa.
 *  4. Resumen y crear.
 *
 * Lo elegido se guarda en la sesión hasta el último paso; nada se crea antes.
 * Al crear: empresa (con su secuencia de pedidos), configuración y categorías
 * base, y el administrador con una contraseña al azar: recibe por correo un
 * enlace para definir la suya (y el super-admin lo ve una vez, por si el
 * correo aún no está configurado). Al entrar, el sistema le pide el doble factor.
 */
class AltaEmpresaController extends Controller
{
    public const SESION = 'plataforma.alta_empresa';

    public const PASOS = [1 => 'Datos', 2 => 'Región y plan', 3 => 'Administrador', 4 => 'Confirmar'];

    public function mostrar(Request $request, int $paso = 1)
    {
        $datos = $request->session()->get(self::SESION, []);
        if ($paso > ($disponible = $this->pasoDisponible($datos))) {
            return redirect()->route('plataforma.empresas.alta', $disponible);
        }

        $region = Paises::datos($datos['pais'] ?? Paises::POR_DEFECTO);

        return view('plataforma.empresas.alta', [
            'paso' => $paso,
            'pasos' => array_map(fn (string $paso) => __($paso), self::PASOS),
            'datos' => $datos + ['moneda' => $region['moneda'], 'zona_horaria' => $region['zona_horaria'], 'idioma' => $region['idioma']],
            'planes' => Plan::activos()->get(),
            'paises' => Paises::LISTA,
        ]);
    }

    public function guardarDatos(AltaEmpresaDatosRequest $request)
    {
        $anterior = $request->session()->get(self::SESION, []);
        $nuevos = $request->validated();

        // Si cambia el país, la región vuelve a proponerse desde el nuevo país.
        if (($anterior['pais'] ?? null) !== $nuevos['pais']) {
            unset($anterior['moneda'], $anterior['zona_horaria'], $anterior['idioma']);
        }

        return $this->siguiente($request, array_merge($anterior, $nuevos), 2);
    }

    public function guardarPlan(AltaEmpresaPlanRequest $request)
    {
        return $this->siguiente($request, array_merge($request->session()->get(self::SESION, []), $request->validated()), 3);
    }

    public function guardarAdmin(AltaEmpresaAdminRequest $request)
    {
        $admin = $request->validated();

        return $this->siguiente($request, array_merge($request->session()->get(self::SESION, []), [
            'admin_nombre' => $admin['name'], 'admin_email' => $admin['email'], 'admin_telefono' => $admin['telefono'] ?? null,
        ]), 4);
    }

    public function crear(Request $request)
    {
        $datos = $request->session()->get(self::SESION, []);
        if ($this->pasoDisponible($datos) < 4) {
            return redirect()->route('plataforma.empresas.alta')->with('error', __('Faltan datos del alta.'));
        }

        // Se vuelve a validar todo: entre un paso y otro alguien pudo tomar el subdominio o el correo.
        $validador = validator($datos, [
            'subdominio' => ['unique:empresas,subdominio'],
            'admin_email' => ['unique:users,email'],
            'plan_id' => ['exists:planes,id'],
        ], [], ['subdominio' => __('subdominio'), 'admin_email' => __('correo del administrador')]);
        if ($validador->fails()) {
            return redirect()->route('plataforma.empresas.alta', $validador->errors()->has('admin_email') ? 3 : 1)
                ->withErrors($validador);
        }

        [$empresa, $admin] = DB::transaction(function () use ($datos) {
            $empresa = new Empresa([
                'nombre' => $datos['nombre'], 'subdominio' => $datos['subdominio'], 'pais' => $datos['pais'],
                'moneda' => $datos['moneda'], 'zona_horaria' => $datos['zona_horaria'], 'idioma' => $datos['idioma'],
                'estado' => EstadoEmpresa::from($datos['estado']),
            ]);
            $empresa->plan()->associate(Plan::findOrFail($datos['plan_id']));
            $empresa->save();

            $admin = EmpresaActual::con($empresa, function () use ($empresa, $datos) {
                app(ConfiguracionSeeder::class)->run();
                app(CategoriasSeeder::class)->run();
                Configuracion::establecer('empresa_nombre', $empresa->nombre);
                Configuracion::establecer('empresa_email', $datos['admin_email']);

                $admin = new User([
                    'name' => $datos['admin_nombre'], 'email' => $datos['admin_email'], 'telefono' => $datos['admin_telefono'],
                    'password' => Hash::make(Str::password(40)), 'activo' => true,
                ]);
                $admin->empresa_id = $empresa->id;
                $admin->save();
                $admin->assignRole('admin');

                return $admin;
            });

            return [$empresa, $admin];
        });

        $request->session()->forget(self::SESION);

        // Enlace para que el administrador defina su contraseña (fuera de la transacción:
        // si el correo falla, la empresa ya quedó creada y el enlace se muestra igual).
        $token = Password::broker()->createToken($admin);
        try {
            $admin->notify(new ResetPassword($token));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('plataforma.empresas.show', $empresa)
            ->with('success', __('Empresa :empresa creada. Se envió a :correo un enlace para definir su contraseña.', ['empresa' => $empresa->nombre, 'correo' => $admin->email]))
            ->with('enlace_admin', route('password.reset', ['token' => $token, 'email' => $admin->email]));
    }

    public function cancelar(Request $request)
    {
        $request->session()->forget(self::SESION);

        return redirect()->route('plataforma.empresas.index')->with('success', __('Alta de empresa cancelada.'));
    }

    /** @param array<string, mixed> $datos */
    private function siguiente(Request $request, array $datos, int $paso)
    {
        $request->session()->put(self::SESION, $datos);

        return redirect()->route('plataforma.empresas.alta', $paso);
    }

    /** Primer paso que falta completar (4 = todo listo para confirmar). @param array<string, mixed> $datos */
    private function pasoDisponible(array $datos): int
    {
        return match (true) {
            ! isset($datos['nombre'], $datos['subdominio'], $datos['pais']) => 1,
            ! isset($datos['plan_id'], $datos['estado'], $datos['moneda'], $datos['zona_horaria'], $datos['idioma']) => 2,
            ! isset($datos['admin_nombre'], $datos['admin_email']) => 3,
            default => 4,
        };
    }
}
