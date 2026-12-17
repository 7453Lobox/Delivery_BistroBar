<?php

namespace App\Policies;

use App\Models\Entrega;
use App\Models\User;

/**
 * Un repartidor solo ve y actualiza sus propias entregas (F1-09).
 * El personal de despacho (quien puede asignar entregas) ve todas.
 */
class EntregaPolicy
{
    public static function esPersonal(User $user): bool
    {
        return $user->can('asignar entregas');
    }

    public function view(User $user, Entrega $entrega): bool
    {
        return self::esPersonal($user) || $this->esSuya($user, $entrega);
    }

    public function update(User $user, Entrega $entrega): bool
    {
        if (! $user->can('actualizar entregas')) {
            return false;
        }

        return self::esPersonal($user) || $this->esSuya($user, $entrega);
    }

    private function esSuya(User $user, Entrega $entrega): bool
    {
        return $entrega->repartidor && (int) $entrega->repartidor->user_id === (int) $user->id;
    }
}
