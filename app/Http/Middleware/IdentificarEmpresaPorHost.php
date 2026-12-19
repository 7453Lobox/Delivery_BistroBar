<?php

namespace App\Http\Middleware;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use App\Support\HostEmpresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reconoce la empresa por la dirección (crm-happywok.xatrix.co → "happywok").
 * Va al principio del grupo web, antes de la sesión y del enlace de modelos.
 *
 * - Dirección que no sigue el patrón (la principal): no hace nada.
 * - Empresa que no existe: 404 (no se dice si existió).
 * - Empresa suspendida o cancelada: página de aviso (403).
 */
class IdentificarEmpresaPorHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $subdominio = HostEmpresa::subdominioDe($request->getHost());
        if ($subdominio === null) {
            return $next($request);
        }

        $empresa = Empresa::with('plan')->where('subdominio', $subdominio)->first();
        abort_if($empresa === null, 404);

        if (! $empresa->puedeOperar()) {
            return response()->view('errors.empresa-no-disponible', ['empresa' => $empresa], 403);
        }

        $request->attributes->set(HostEmpresa::ATRIBUTO, $empresa);
        EmpresaActual::delHost($empresa->id);

        return $next($request);
    }
}
