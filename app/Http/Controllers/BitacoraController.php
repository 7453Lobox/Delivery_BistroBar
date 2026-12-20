<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bitacora\FiltrosBitacoraRequest;
use App\Models\Actividad;
use App\Models\Scopes\EmpresaScope;
use App\Models\User;
use App\Support\Bitacora;
use App\Support\ExcelSimple;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bitácora de auditoría (F1-21): quién cambió qué, cuándo y desde dónde.
 * Solo lectura: nadie puede editar ni borrar registros desde la aplicación.
 */
class BitacoraController extends Controller
{
    public function index(FiltrosBitacoraRequest $request)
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
            'cambios_hoy' => Actividad::where('created_at', '>=', $hoy)->where('log_name', '!=', 'seguridad')->count(),
            'fallidos_hoy' => Actividad::where('created_at', '>=', $hoy)->whereIn('event', ['login_fallido', '2fa_fallido'])->count(),
            'bloqueos_hoy' => Actividad::where('created_at', '>=', $hoy)->where('event', 'login_bloqueado')->count(),
            'usuarios_hoy' => Actividad::where('created_at', '>=', $hoy)->whereNotNull('causer_id')->distinct('causer_id')->count('causer_id'),
            'alertas_7dias' => Actividad::where('created_at', '>=', now()->subDays(7))->whereIn('event', Bitacora::EVENTOS_ALERTA)->count(),
        ];

        $usuarios = User::deEmpresaActual()->orderBy('name')->get(['id', 'name']);

        return view('bitacora.index', compact('registros', 'lotes', 'resumen', 'usuarios'));
    }

    /** Límite de filas por formato (el PDF es más pesado de generar). */
    private const LIMITES = ['csv' => 20000, 'xlsx' => 20000, 'txt' => 20000, 'pdf' => 2000];

    /**
     * Exporta la bitácora con los mismos filtros de la pantalla.
     * Formatos: xlsx (Excel), pdf, txt y csv.
     */
    public function exportar(FiltrosBitacoraRequest $request)
    {
        $formato = in_array($request->formato, ['xlsx', 'pdf', 'txt', 'csv'], true) ? $request->formato : 'xlsx';
        $limite = self::LIMITES[$formato];
        $filtros = array_filter(Arr::except($request->validated(), ['formato']));

        $consulta = $this->consulta($request)->with(['causer', 'subject'])->latest('id')->limit($limite);
        $total = (clone $this->consulta($request))->count();

        activity('seguridad')->event('bitacora_exportada')
            ->withProperties(['formato' => strtoupper($formato), 'filtros' => $filtros, 'registros' => min($total, $limite)])
            ->log('exportó la bitácora');

        $nombre = 'bitacora_'.now(config('app.zona_horaria_visual'))->format('Y-m-d_His');
        $encabezados = ['ID', __('Fecha'), __('Usuario'), __('Rol'), __('Módulo'), __('Evento'), __('Descripción'), __('Registro'), __('Cambios (antes → después)'), 'IP', __('Dispositivo'), __('Origen'), __('Operación')];

        return match ($formato) {
            'xlsx' => $this->exportarExcel($consulta, $encabezados, $nombre),
            'pdf' => $this->exportarPdf($consulta, $filtros, $total, $limite, $nombre),
            'txt' => $this->exportarTxt($consulta, $filtros, $total, $limite, $nombre),
            default => $this->exportarCsv($consulta, $encabezados, $nombre),
        };
    }

    private function exportarExcel(Builder $consulta, array $encabezados, string $nombre)
    {
        $ruta = tempnam(sys_get_temp_dir(), 'bitacora').'.xlsx';
        $filas = (function () use ($consulta) {
            foreach ($consulta->cursor() as $a) {
                yield $this->filaExportacion($a);
            }
        })();

        ExcelSimple::crear($ruta, __('Bitácora'), $encabezados, $filas, [8, 20, 22, 14, 14, 20, 30, 32, 60, 16, 20, 10, 38]);

        return response()->download($ruta, $nombre.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function exportarCsv(Builder $consulta, array $encabezados, string $nombre): StreamedResponse
    {
        return response()->streamDownload(function () use ($consulta, $encabezados) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
            fputcsv($out, $encabezados, ';');
            foreach ($consulta->cursor() as $a) {
                fputcsv($out, $this->filaExportacion($a), ';');
            }
            fclose($out);
        }, $nombre.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function exportarTxt(Builder $consulta, array $filtros, int $total, int $limite, string $nombre): StreamedResponse
    {
        return response()->streamDownload(function () use ($consulta, $filtros, $total, $limite) {
            $out = fopen('php://output', 'w');
            $linea = str_repeat('=', 78);
            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, __('BITÁCORA DE AUDITORÍA - :app', ['app' => config('app.name')])."\r\n");
            fwrite($out, __('Generado: :fecha por :usuario', ['fecha' => now(config('app.zona_horaria_visual'))->format('d/m/Y h:i:s a'), 'usuario' => auth()->user()->name])."\r\n");
            fwrite($out, __('Filtros: :filtros', ['filtros' => $this->describirFiltros($filtros)])."\r\n");
            fwrite($out, ($total > $limite
                ? __('Registros: :cantidad de :total (límite del formato)', ['cantidad' => min($total, $limite), 'total' => $total])
                : __('Registros: :cantidad', ['cantidad' => min($total, $limite)]))."\r\n");
            fwrite($out, $linea."\r\n");

            foreach ($consulta->cursor() as $a) {
                [$evento] = Bitacora::evento($a->event);
                $fecha = $a->created_at->timezone(config('app.zona_horaria_visual'))->format('d/m/Y h:i:s a');
                $usuario = $a->causer?->name ?? ($a->origen === 'consola' ? __('Sistema') : __('Sin sesión'));

                fwrite($out, "#{$a->id} | {$fecha} | {$usuario} | ".Bitacora::modulo($a->log_name)." | {$evento}\r\n");
                fwrite($out, '  '.__('Registro: :registro', ['registro' => Bitacora::registro($a)])."\r\n");
                fwrite($out, '  '.__('Qué pasó: :descripcion', ['descripcion' => $a->description])."\r\n");
                foreach (Bitacora::cambios($a) as [$campo, $antes, $despues]) {
                    fwrite($out, '    - '.$campo.': '.($antes === '' ? $despues : "{$antes} → {$despues}")."\r\n");
                }
                fwrite($out, '  '.__('Origen:').' '.($a->ip ?? '—').' · '.Bitacora::dispositivo($a->user_agent).' · '.strtoupper((string) $a->origen)."\r\n");
                fwrite($out, '  '.__('Huella: :huella', ['huella' => $a->hash])."\r\n");
                fwrite($out, str_repeat('-', 78)."\r\n");
            }
            fclose($out);
        }, $nombre.'.txt', ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function exportarPdf(Builder $consulta, array $filtros, int $total, int $limite, string $nombre)
    {
        $registros = $consulta->get();

        $pdf = Pdf::loadView('bitacora.pdf', [
            'registros' => $registros,
            'filtros' => $this->describirFiltros($filtros),
            'total' => $total,
            'limite' => $limite,
            'generadoEn' => now(config('app.zona_horaria_visual')),
            'generadoPor' => auth()->user()->name,
        ])->setPaper('a4', 'landscape')
            ->setOption('isFontSubsettingEnabled', true); // incrusta solo los caracteres usados

        return $pdf->download($nombre.'.pdf');
    }

    /** Fila común para Excel y CSV. */
    private function filaExportacion(Actividad $a): array
    {
        $cambios = collect(Bitacora::cambios($a))
            ->map(fn ($c) => $c[1] === '' ? "{$c[0]}: {$c[2]}" : "{$c[0]}: {$c[1]} → {$c[2]}")
            ->implode("\n");

        return [
            $a->id,
            $a->created_at->timezone(config('app.zona_horaria_visual'))->format('Y-m-d H:i:s'),
            $a->causer?->name ?? ($a->origen === 'consola' ? __('Sistema') : __('Sin sesión')),
            $a->causer?->getRoleNames()->first() ?? '',
            Bitacora::modulo($a->log_name),
            Bitacora::evento($a->event)[0],
            $a->description,
            Bitacora::registro($a),
            $cambios,
            (string) $a->ip,
            Bitacora::dispositivo($a->user_agent),
            strtoupper((string) $a->origen),
            (string) $a->batch_uuid,
        ];
    }

    private function describirFiltros(array $filtros): string
    {
        if (! $filtros) {
            return __('ninguno (toda la bitácora)');
        }

        return collect($filtros)->map(function ($valor, $clave) {
            return match ($clave) {
                'usuario' => __('usuario: :valor', ['valor' => User::find($valor)?->name ?? $valor]),
                'modulo' => __('módulo: :valor', ['valor' => Bitacora::modulo($valor)]),
                'evento' => __('evento: :valor', ['valor' => Bitacora::evento($valor)[0]]),
                'alertas' => __('solo alertas'),
                'lote' => __('una operación'),
                default => "{$clave}: {$valor}",
            };
        })->implode(' · ');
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

        // La cadena es una sola para toda la plataforma: se verifica completa, sin filtro de empresa.
        Actividad::withoutGlobalScope(EmpresaScope::class)->orderBy('id')->chunkById(1000, function ($lote) use (&$anterior, &$primero, &$revisados, &$problema) {
            foreach ($lote as $a) {
                // El primer registro que queda puede tener un anterior ya depurado por antigüedad
                if (! $primero && $a->hash_anterior !== $anterior) {
                    $problema = __('La cadena se rompe en el registro #:id: falta o se alteró el registro anterior.', ['id' => $a->id]);

                    return false;
                }
                if ($a->hash !== $a->calcularHash()) {
                    $problema = __('El registro #:id fue modificado después de guardarse.', ['id' => $a->id]);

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
            ? back()->with('error', __('Verificación fallida. :problema', ['problema' => $problema]))
            : back()->with('success', __('Bitácora íntegra: se revisaron :revisados registros y ninguno fue alterado.', ['revisados' => $revisados]));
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
            ->whereBuscar(['description', 'properties', 'ip'], $request->input('buscar'));
    }
}
