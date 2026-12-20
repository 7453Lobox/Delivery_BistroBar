<?php

namespace App\Http\Controllers;

use App\Http\Requests\Integraciones\CrearLlaveApiRequest;
use App\Models\User;
use App\Support\AbilitiesApi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * F1-13: llaves de API para integraciones (tienda web, contabilidad, etc.).
 *
 * Son tokens de Sanctum: en la base solo se guarda el hash SHA-256 y la
 * llave completa se muestra una sola vez. Tienen abilities limitadas
 * (App\Support\AbilitiesApi::INTEGRACION) y vencimiento obligatorio.
 * Pertenecen al usuario que las crea: si se desactiva, dejan de servir.
 */
class IntegracionController extends Controller
{
    public const PREFIJO = 'integración: ';

    public const DIAS = [30, 90, 180, 365];

    public function index()
    {
        $llaves = $this->llavesDeLaEmpresa()
            ->with('tokenable')
            ->latest()
            ->get();

        return view('integraciones.index', [
            'llaves' => $llaves,
            'abilities' => AbilitiesApi::INTEGRACION,
            'dias' => self::DIAS,
        ]);
    }

    public function store(CrearLlaveApiRequest $request)
    {
        $data = $request->validated();

        $user = $request->user();
        // Una llave no puede tener más de lo que permite el rol de quien la crea.
        $abilities = array_values(array_intersect($data['abilities'], AbilitiesApi::paraUsuario($user)));
        abort_if($abilities === [], 403, __('No tienes los permisos que pide esta llave.'));

        $nuevo = $user->createToken(self::PREFIJO.$data['nombre'], $abilities, now()->addDays((int) $data['dias']));

        activity('seguridad')->event('llave_api_creada')->causedBy($user)->performedOn($user)
            ->withProperties(['nombre' => $data['nombre'], 'abilities' => $abilities, 'dias' => (int) $data['dias']])
            ->log('creó una llave de API para integraciones');

        return redirect()->route('integraciones.index')
            ->with('llave_nueva', $nuevo->plainTextToken)
            ->with('success', __('Llave creada. Cópiala ahora: no se volverá a mostrar.'));
    }

    public function destroy(Request $request, int $llave)
    {
        $token = $this->llavesDeLaEmpresa()->findOrFail($llave);
        $nombre = substr($token->name, strlen(self::PREFIJO));
        $token->delete();

        activity('seguridad')->event('llave_api_revocada')->causedBy($request->user())
            ->withProperties(['nombre' => $nombre])
            ->log('revocó una llave de API');

        return back()->with('success', __('Llave «:nombre» revocada.', ['nombre' => $nombre]));
    }

    /**
     * F2-03: solo las llaves de usuarios de la empresa actual.
     *
     * @return Builder<PersonalAccessToken>
     */
    private function llavesDeLaEmpresa(): Builder
    {
        return PersonalAccessToken::query()
            ->where('name', 'like', self::PREFIJO.'%')
            ->whereHasMorph('tokenable', [User::class], fn ($q) => $q->deEmpresaActual());
    }
}
