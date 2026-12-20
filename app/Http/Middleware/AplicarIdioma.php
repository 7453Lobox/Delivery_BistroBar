<?php

namespace App\Http\Middleware;

use App\Support\Idioma;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F3-02: la interfaz usa la variante del idioma de la empresa (es_CO, es_MX,
 * es_ES). Lo que la variante no trae sale de lang/es.json. Sin empresa (panel
 * del super-admin, login de la dirección principal): español general.
 */
class AplicarIdioma
{
    public function handle(Request $request, Closure $next): Response
    {
        Idioma::aplicar(Idioma::deEmpresaActual());

        return $next($request);
    }
}
