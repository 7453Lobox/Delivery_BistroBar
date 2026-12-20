<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Los filtros de los listados (?buscar=, ?estado=, ?page=...) son textos. Si alguien
 * manipula la URL y manda una lista (?buscar[]=x), las vistas y las consultas
 * fallaban con un error 500. En las peticiones GET se descartan esos valores, como
 * si el filtro no se hubiera enviado. Ningún formulario GET del CRM usa listas.
 */
class DescartarFiltrosEnLista
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            foreach ($request->query->all() as $clave => $valor) {
                if (is_array($valor)) {
                    $request->query->remove($clave);
                }
            }
        }

        return $next($request);
    }
}
