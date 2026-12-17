<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Activitylog\Facades\LogBatch;
use Symfony\Component\HttpFoundation\Response;

/**
 * Agrupa en un mismo "lote" todos los cambios hechos en una misma petición
 * (por ejemplo: crear un pedido y descontar el stock de sus productos),
 * para que la bitácora los muestre como una sola operación.
 */
class AgruparBitacora
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        LogBatch::startBatch();

        try {
            return $next($request);
        } finally {
            LogBatch::endBatch();
        }
    }
}
