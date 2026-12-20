<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EstadoEmpresa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Configuracion\ActualizarLogoRequest;
use App\Http\Requests\Plataforma\ActualizarEmpresaRequest;
use App\Http\Requests\Plataforma\AjustarModuloEmpresaRequest;
use App\Http\Requests\Plataforma\CambiarEstadoEmpresaRequest;
use App\Http\Requests\Plataforma\CambiarPlanEmpresaRequest;
use App\Http\Requests\Plataforma\VaciarEmpresaRequest;
use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\Scopes\EmpresaScope;
use App\Models\User;
use App\Support\DatosDemo;
use App\Support\LimitesPlan;
use App\Support\Modulos;
use App\Support\Paises;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * F2-11: panel de empresas del super-admin (solo rol super-admin, ver rutas).
 * Lista, ficha con uso del plan, datos, estado (suspender/reactivar), plan y
 * (F2-12) ajustes de módulos por empresa.
 */
class EmpresaController extends Controller
{
    public function index(Request $request)
    {
        $empresas = Empresa::with('plan')
            ->withCount(['usuarios as usuarios_activos' => fn ($q) => $q->where('activo', true)])
            ->whereBuscar(['nombre', 'subdominio'], $request->input('buscar'))
            ->when(is_string($request->input('estado')) && EstadoEmpresa::tryFrom($request->input('estado')),
                fn ($q) => $q->where('estado', $request->input('estado')))
            ->when($request->filled('plan'), fn ($q) => $request->input('plan') === 'ninguno'
                ? $q->whereNull('plan_id')
                : $q->whereHas('plan', fn ($p) => $p->where('clave', (string) $request->input('plan'))))
            ->orderBy('nombre')
            ->paginate(20)->withQueryString();

        $pedidosMes = $empresas->getCollection()
            ->mapWithKeys(fn (Empresa $e) => [$e->id => LimitesPlan::uso($e, 'pedidos_mes')]);

        $totales = [
            'empresas' => Empresa::count(),
            'operativas' => Empresa::operativas()->count(),
            'suspendidas' => Empresa::where('estado', EstadoEmpresa::Suspendida->value)->count(),
        ];

        return view('plataforma.empresas.index', [
            'empresas' => $empresas,
            'pedidosMes' => $pedidosMes,
            'totales' => $totales,
            'planes' => Plan::orderBy('orden')->get(),
            'estados' => EstadoEmpresa::cases(),
        ]);
    }

    public function show(Empresa $empresa)
    {
        $empresa->load('plan', 'ajustesModulos.usuario');

        $administradores = User::where('empresa_id', $empresa->id)->conRol('admin')->orderBy('name')->get();
        $actividad = Actividad::withoutGlobalScope(EmpresaScope::class)
            ->with('causer')
            ->where('subject_type', Empresa::class)->where('subject_id', $empresa->id)
            ->latest('id')->limit(15)->get();

        return view('plataforma.empresas.show', [
            'empresa' => $empresa,
            'uso' => LimitesPlan::resumen($empresa),
            'administradores' => $administradores,
            'actividad' => $actividad,
            'planes' => Plan::orderBy('orden')->get(),
            'estados' => EstadoEmpresa::cases(),
            'paises' => Paises::LISTA,
            'datos' => DatosDemo::conteo($empresa),
            'vacia' => DatosDemo::vacia($empresa),
        ]);
    }

    /** Carga datos de prueba (solo en una empresa sin datos del negocio). */
    public function cargarDemo(Empresa $empresa)
    {
        try {
            $creado = DatosDemo::cargar($empresa);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Datos de prueba cargados: :pedidos pedidos, :clientes clientes y :productos productos.', $creado));
    }

    /** Borra todos los datos del negocio de la empresa (pide escribir el subdominio). */
    public function vaciar(VaciarEmpresaRequest $request, Empresa $empresa)
    {
        $borrado = DatosDemo::vaciar($empresa);

        return back()->with('success', __('Se borraron los datos de la empresa (:pedidos pedidos, :clientes clientes). La configuración y los usuarios se conservan.', [
            'pedidos' => $borrado['pedidos'] ?? 0, 'clientes' => $borrado['clientes'] ?? 0,
        ]));
    }

    public function update(ActualizarEmpresaRequest $request, Empresa $empresa)
    {
        $empresa->update($request->validated());

        return back()->with('success', __('Datos de la empresa guardados.'));
    }

    public function cambiarEstado(CambiarEstadoEmpresaRequest $request, Empresa $empresa)
    {
        $datos = $request->validated();
        $estado = EstadoEmpresa::from($datos['estado']);
        $empresa->cambiarEstado($estado, $datos['motivo'] ?? null);

        return back()->with('success', __('La empresa quedó «:estado».', ['estado' => $estado->texto()]));
    }

    public function cambiarPlan(CambiarPlanEmpresaRequest $request, Empresa $empresa)
    {
        $plan = ($id = $request->validated('plan_id')) ? Plan::findOrFail($id) : null;
        $empresa->cambiarPlan($plan);

        return back()->with('success', $plan ? __('Plan cambiado a :plan.', ['plan' => $plan->nombre]) : __('La empresa quedó sin plan (solo módulos básicos).'));
    }

    /** Logo de la empresa (también lo puede cambiar su administrador en Configuración). */
    public function logo(ActualizarLogoRequest $request, Empresa $empresa)
    {
        $archivo = $request->boolean('quitar_logo') ? null : $request->file('logo');
        $empresa->cambiarLogo($archivo instanceof UploadedFile ? $archivo : null);

        return back()->with('success', $archivo ? __('Logo actualizado.') : __('Logo quitado.'));
    }

    /** F2-12: activar aparte, bloquear o devolver al plan un módulo (con bitácora). */
    public function ajustarModulo(AjustarModuloEmpresaRequest $request, Empresa $empresa)
    {
        $datos = $request->validated();
        $modulo = (string) $datos['modulo'];
        $motivo = $datos['motivo'] ?? null;

        if ($datos['accion'] === 'activar') {
            $empresa->activarModulo($modulo, $motivo);
            $hecho = __(':modulo: activado aparte del plan.', ['modulo' => Modulos::nombre($modulo)]);
        } elseif ($datos['accion'] === 'bloquear') {
            $empresa->bloquearModulo($modulo, $motivo);
            $hecho = __(':modulo: bloqueado.', ['modulo' => Modulos::nombre($modulo)]);
        } else {
            $empresa->restablecerModulo($modulo);
            $hecho = __(':modulo: vuelve a depender del plan.', ['modulo' => Modulos::nombre($modulo)]);
        }

        return back()->with('success', $hecho);
    }
}
