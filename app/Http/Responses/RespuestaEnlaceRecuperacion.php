<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * F1-04: "olvidé mi contraseña" responde SIEMPRE igual, exista o no el
 * correo y aunque se haya pedido hace poco. Así nadie puede averiguar qué
 * correos tienen cuenta probando en este formulario.
 */
class RespuestaEnlaceRecuperacion implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        /** @var Request $request */
        $mensaje = trans('passwords.sent');

        return $request->wantsJson()
            ? new JsonResponse(['message' => $mensaje], 200)
            : back()->with('status', $mensaje);
    }
}
