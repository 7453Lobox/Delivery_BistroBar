<?php

namespace App\Support;

use App\Models\AjustePlataforma;
use App\Models\Empresa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Nombre y logo que se muestran en pantalla.
 *
 * - Con sesión: los de la empresa con la que se trabaja (la del usuario, o
 *   aquella en la que entró el super-admin); el super-admin fuera de una
 *   empresa ve los de la plataforma.
 * - Sin sesión: los de la empresa de la dirección (crm-happywok.xatrix.co)
 *   o, en la dirección principal, los de la plataforma.
 * Sin logo, las vistas muestran el ícono de siempre.
 */
final class Marca
{
    public const NOMBRE_POR_DEFECTO = 'CRM Delivery';

    /** @return array{nombre: string, logo: string|null} */
    public static function actual(): array
    {
        $empresa = Auth::check() ? EmpresaActual::empresa() : HostEmpresa::actual();

        return $empresa instanceof Empresa
            ? ['nombre' => $empresa->nombre, 'logo' => $empresa->logoUrl()]
            : self::plataforma();
    }

    /** @return array{nombre: string, logo: string|null} */
    public static function plataforma(): array
    {
        $logo = AjustePlataforma::obtener('logo');

        return [
            'nombre' => AjustePlataforma::obtener('nombre') ?: self::NOMBRE_POR_DEFECTO,
            'logo' => $logo ? Storage::disk('public')->url($logo) : null,
        ];
    }
}
