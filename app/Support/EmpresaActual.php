<?php

namespace App\Support;

use App\Models\Empresa;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * La empresa con la que se está trabajando (F2-03).
 *
 * Se resuelve en este orden:
 *  1. La fijada a mano con fijar() o con(): trabajos en cola, comandos, pruebas.
 *  2. La del usuario conectado (web o API).
 *     Un super-admin no tiene empresa: trabaja sobre la que eligió en el panel
 *     de la plataforma ("Entrar", F2-13), guardada en su sesión. Sin elegir,
 *     no ve datos de ninguna empresa (el middleware empresa.elegida lo manda
 *     al panel).
 *  3. La de la dirección (crm-happywok.xatrix.co), para quien aún no entró:
 *     la pantalla de login de esa empresa (IdentificarEmpresaPorHost).
 *  4. La "por defecto": solo la usan los seeders y las pruebas.
 *
 * Si no hay ninguna (consola sin fijar), id() devuelve null: las consultas
 * no se filtran y crear un registro de una empresa falla (SinEmpresa).
 *
 * Vive en el contenedor como "scoped": se reinicia en cada petición y prueba.
 */
class EmpresaActual
{
    /** Clave de sesión con la empresa en la que entró el super-admin (F2-13). */
    public const SESION = 'plataforma.empresa_id';

    private ?int $fijada = null;

    private ?int $porDefecto = null;

    private ?int $delHost = null;

    /** @var array<int, int|null> */
    private array $porUsuario = [];

    /** @var array<int, Empresa|null> empresas ya leídas en esta petición */
    private array $cargadas = [];

    public static function instancia(): self
    {
        return app(self::class);
    }

    public static function id(): ?int
    {
        return self::instancia()->resolver();
    }

    public static function empresa(): ?Empresa
    {
        $id = self::id();

        if (! $id) {
            return null;
        }
        $yo = self::instancia();

        return array_key_exists($id, $yo->cargadas) ? $yo->cargadas[$id] : $yo->cargadas[$id] = Empresa::find($id);
    }

    /** Descarta la empresa leída (tras cambiarle el plan, los módulos o el estado). */
    public static function olvidar(int $id): void
    {
        unset(self::instancia()->cargadas[$id]);
    }

    /** Fija la empresa hasta nuevo aviso (null la suelta). */
    public static function fijar(Empresa|int|null $empresa): void
    {
        self::instancia()->fijada = $empresa instanceof Empresa ? $empresa->id : $empresa;
    }

    /** Empresa de la dirección de la petición (la fija IdentificarEmpresaPorHost). */
    public static function delHost(?int $empresa): void
    {
        self::instancia()->delHost = $empresa;
    }

    /** Empresa a usar cuando no hay usuario conectado (seeders y pruebas). */
    public static function porDefecto(Empresa|int|null $empresa): void
    {
        self::instancia()->porDefecto = $empresa instanceof Empresa ? $empresa->id : $empresa;
    }

    /**
     * Ejecuta algo dentro de una empresa y deja todo como estaba.
     *
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    public static function con(Empresa|int $empresa, Closure $accion): mixed
    {
        $yo = self::instancia();
        $antes = $yo->fijada;
        $yo->fijada = $empresa instanceof Empresa ? $empresa->id : $empresa;

        try {
            return $accion();
        } finally {
            $yo->fijada = $antes;
        }
    }

    public function resolver(): ?int
    {
        if ($this->fijada !== null) {
            return $this->fijada;
        }

        $user = Auth::user();
        if ($user instanceof User) {
            return $this->porUsuario[$user->id] ??= $this->deUsuario($user);
        }

        return $this->delHost ?? $this->porDefecto;
    }

    private function deUsuario(User $user): ?int
    {
        if ($user->empresa_id !== null) {
            return $user->empresa_id;
        }

        if ($user->hasRole('super-admin')) {
            return self::elegidaEnSesion() ?? $this->porDefecto;
        }

        return $this->porDefecto;
    }

    /** F2-13: empresa en la que entró el super-admin (si sigue existiendo). */
    public static function elegidaEnSesion(): ?int
    {
        $request = app()->bound('request') ? request() : null;
        if (! $request || ! $request->hasSession()) {
            return null;
        }

        $id = $request->session()->get(self::SESION);

        return is_int($id) && Empresa::whereKey($id)->exists() ? $id : null;
    }

    /** F2-13: guarda la empresa elegida por el super-admin en su sesión. */
    public static function elegir(?Empresa $empresa): void
    {
        $empresa
            ? request()->session()->put(self::SESION, $empresa->id)
            : request()->session()->forget(self::SESION);

        $yo = self::instancia();
        $yo->porUsuario = [];
    }
}
