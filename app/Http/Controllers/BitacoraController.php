<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\User;
use App\Support\Bitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bitácora de auditoría (F1-21): quién cambió qué, cuándo y desde dónde.
 * Solo lectura: nadie puede editar ni borrar registros desde la aplicación.
 */
class BitacoraController extends Controller
{
    public function index(Request $request)
    {
        $registros = $this->consulta($request)
            ->with(['causer', 'subject'])
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        // Cuántos cambios tiene cada lote (operación) visible en la página
        $lotes = Actividad::query()
            ->whereIn('batch_uuid', $registros->pluck('batch_uuid')->filter()->unique())
            ->selectRaw('batch_uuid, COUNT(*) as total')
            ->groupBy('batch_uuid')
            ->pluck('total', 'batch_uuid');

        // "Hoy" según la hora local, aunque las fechas se guarden en UTC
        $hoy = now(config('app.zona_horaria_visual'))->startOfDay()->utc();
        $resumen = [
            'cambios_hoy'   => Actividad::where('created_at', '>=', $hoy)->where('log_name', '!=', 'seguridad')->count(),
            'fallidos_hoy'  => Actividad::where('created_at', '>=', $hoy)->whereIn('event', ['login_fallido', '2fa_fallido'])->count(),
            'bloqueos_hoy'  => Actividad::where('created_at', '>=', $hoy)->where('event', 'login_bloqueado')->count(),
            'usuarios_hoy'  => Actividad::where('created_at', '>=', $hoy)->whereNotNull('causer_id')->distinct('causer_id')->count('causer_id'),
            'alertas_7dias' => Actividad::where('created_at', '>=', now()->subDays(7))->whereIn('event', Bitacora::EVENTOS_ALERTA)->count(),
        ];

        $usuarios = User::orderBy('name')->get(['id', 'name']);

        return view('bitacora.index', compact('registros', 'lotes', 'resumen', 'usuarios'));
    }

    /** Exporta a CSV (abre en Excel) con los mismos filtros, hasta 20.000 filas. */
    public function exportar(Request $request): StreamedResponse
    {
        $consulta = $this->consulta($request)->with(['causer', 'subject'])->latest('id')->limit(20000);

        activity('seguridad')->event('bitacora_exportada')
            ->withProperties(['filtros' => array_filter($request->only(['usuario', 'modulo', 'evento', 'desde', 'hasta', 'buscar']))])
            ->log('exportó la bitácora');

        return response()->streamDownload(function () use ($consulta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
            fputcsv($out, ['ID', 'Fecha', 'Usuario', 'Módulo', 'Evento', 'Descripción', 'Registro', 'Cambios', 'IP', 'Dispositivo', 'Origen', 'Lote'], ';');

            foreach ($consulta->cursor() as $a) {
                $cambios = collect(Bitacora::cambios($a))
                    ->map(fn ($c) => $c[1] === '' ? "{$c[0]}: {$c[2]}" : "{$c[0]}: {$c[1]} → {$c[2]}")
                    ->implode(' | ');

                fputcsv($out, [
                    $a->id,
                    $a->created_at->timezone(config('app.zona_horaria_visual'))->format('Y-m-d H:i:s'),
                    $a->causer?->name ?? ($a->origen === 'consola' ? 'Sistema' : 'Anónimo'),
                    Bitacora::modulo($a->log_name),
                    Bitacora::evento($a->event)[0],
                    $a->description,
                    Bitacora::registro($a),
                    $cambios,
                    $a->ip,
                    Bitacora::dispositivo($a->user_agent),
                    $a->origen,
                    $a->batch_uuid,
                ], ';');
            }

            fclose($out);
        }, 'bitacora_'.now()->format('Y-m-d_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Verifica la cadena de huellas: detecta registros modificados o borrados
     * directamente en la base de datos.
     */
    public function verificar()
    {
        $anterior = null;
        $primero = true;
        $revisados = 0;
        $problema = null;

        Actividad::query()->orderBy('id')->chunkById(1000, function ($lote) use (&$anterior, &$primero, &$revisados, &$problema) {
            foreach ($lote as $a) {
                // El primer registro que queda puede tener un anterior ya depurado por antigüedad
                if (! $primero && $a->hash_anterior !== $anterior) {
                    $problema = "La cadena se rompe en el registro #{$a->id}: falta o se alteró el registro anterior.";
                    return false;
                }
                if ($a->hash !== $a->calcularHash()) {
                    $problema = "El registro #{$a->id} fue modificado después de guardarse.";
                    return false;
                }
                $anterior = $a->hash;
                $primero = false;
                $revisados++;
            }
        });

        activity('seguridad')->event('bitacora_verificada')
            ->withProperties(['resultado' => $problema ?? 'íntegra', 'registros' => $revisados])
            ->log('verificó la integridad de la bitácora');

        return $problema
            ? back()->with('error', "Verificación fallida. {$problema}")
            : back()->with('success', "Bitácora íntegra: se revisaron {$revisados} registros y ninguno fue alterado.");
    }

    private function consulta(Request $request): Builder
    {
        return Actividad::query()
            ->when($request->filled('usuario'), fn ($q) => $q->where('causer_type', User::class)->where('causer_id', $request->integer('usuario')))
            ->when($request->filled('modulo'), fn ($q) => $q->where('log_name', $request->modulo))
            ->when($request->filled('evento'), fn ($q) => $q->where('event', $request->evento))
            ->when($request->filled('desde'), fn ($q) => $q->where('created_at', '>=', $request->date('desde', null, config('app.zona_horaria_visual'))->startOfDay()->utc()))
            ->when($request->filled('hasta'), fn ($q) => $q->where('created_at', '<=', $request->date('hasta', null, config('app.zona_horaria_visual'))->endOfDay()->utc()))
            ->when($request->filled('lote'), fn ($q) => $q->where('batch_uuid', $request->lote))
            ->when($request->boolean('alertas'), fn ($q) => $q->whereIn('event', Bitacora::EVENTOS_ALERTA))
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $b = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->buscar).'%';
                $q->where(fn ($w) => $w->where('description', 'like', $b)
                    ->orWhere('properties', 'like', $b)
                    ->orWhere('ip', 'like', $b));
            });
    }
}
