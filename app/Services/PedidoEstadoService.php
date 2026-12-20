<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Exceptions\TransicionInvalida;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Único punto para cambiar el estado de un pedido (F4-01).
 *
 * Panel de pedidos, asignación de repartidor, panel del repartidor y API pasan
 * por aquí: se valida la transición, se bloquea la fila para que dos personas no
 * cambien el mismo pedido a la vez y se guarda el cambio en pedido_estados.
 */
class PedidoEstadoService
{
    public const ORIGEN_WEB = 'web';

    public const ORIGEN_REPARTIDOR = 'repartidor';

    public const ORIGEN_API = 'api';

    public const ORIGEN_SISTEMA = 'sistema';

    /**
     * Cambia el estado del pedido o lanza TransicionInvalida con un mensaje legible.
     */
    public function cambiar(
        Pedido $pedido,
        EstadoPedido|string $nuevo,
        ?string $motivo = null,
        ?User $usuario = null,
        string $origen = self::ORIGEN_WEB,
    ): Pedido {
        $nuevo = $nuevo instanceof EstadoPedido ? $nuevo : $this->estadoDesdeTexto($nuevo);
        $usuario ??= auth()->user();
        $motivo = trim((string) $motivo) ?: null;

        DB::transaction(function () use ($pedido, $nuevo, $motivo, $usuario, $origen) {
            // Estado real en la base de datos, con la fila bloqueada hasta el final.
            $bloqueado = Pedido::whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $actual = EstadoPedido::from($bloqueado->estado);

            $this->validar($actual, $nuevo, $motivo, $usuario);

            $datos = ['estado' => $nuevo->value];
            if ($nuevo === EstadoPedido::Cancelado) {
                $datos['motivo_cancelacion'] = $motivo;
            }
            if ($nuevo === EstadoPedido::Entregado && ! $bloqueado->fecha_entrega) {
                $datos['fecha_entrega'] = now();
            }
            $pedido->forceFill($datos)->save();

            PedidoEstado::create([
                'pedido_id' => $pedido->id,
                'estado_anterior' => $actual->value,
                'estado_nuevo' => $nuevo->value,
                'user_id' => $usuario?->id,
                'origen' => $origen,
                'motivo' => $motivo,
            ]);

            $this->efectos($pedido, $actual, $nuevo);
        });

        // El aviso al cliente sale solo si el cambio quedó guardado, y va en cola
        // (F4-08). Si ni siquiera se puede encolar, se registra sin romper el cambio.
        DB::afterCommit(function () use ($pedido) {
            try {
                app(NotificacionService::class)->cambioEstadoPedido($pedido);
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return $pedido;
    }

    /**
     * Refleja en el pedido el nuevo estado de una de sus entregas.
     * Si el pedido ya está en el estado que corresponde, no hace nada.
     */
    public function sincronizarDesdeEntrega(
        Pedido $pedido,
        string $estadoEntrega,
        ?User $usuario = null,
        string $origen = self::ORIGEN_REPARTIDOR,
    ): void {
        $destino = match ($estadoEntrega) {
            'recogido', 'en_camino' => EstadoPedido::EnCamino,
            'entregado' => EstadoPedido::Entregado,
            default => null, // asignado, fallido: el pedido no cambia; devuelto lo maneja EntregaService
        };

        $actual = $pedido->fresh()->estado;
        if ($destino === null || $actual === $destino->value) {
            return;
        }

        // Al asignar, el pedido sigue en confirmado/preparando/listo (F4-03). Si el
        // repartidor marca "entregado" sin haber marcado "en camino", el pedido pasa
        // por "en camino" primero para que el historial quede completo.
        if ($destino === EstadoPedido::Entregado && $actual !== EstadoPedido::EnCamino->value
            && EstadoPedido::from($actual)->puedePasarA(EstadoPedido::EnCamino)) {
            $this->cambiar($pedido, EstadoPedido::EnCamino, null, $usuario, $origen);
        }

        $this->cambiar($pedido, $destino, null, $usuario, $origen);
    }

    /** Guarda la primera fila del historial al crear el pedido. */
    public function registrarCreacion(Pedido $pedido, ?User $usuario = null, string $origen = self::ORIGEN_WEB): void
    {
        PedidoEstado::create([
            'pedido_id' => $pedido->id,
            'estado_anterior' => null,
            'estado_nuevo' => $pedido->estado ?? EstadoPedido::Pendiente->value,
            'user_id' => ($usuario ?? auth()->user())?->id,
            'origen' => $origen,
        ]);
    }

    private function validar(EstadoPedido $actual, EstadoPedido $nuevo, ?string $motivo, ?User $usuario): void
    {
        if ($actual === $nuevo) {
            throw new TransicionInvalida(__('El pedido ya está en estado ":estado".', ['estado' => $actual->texto()]));
        }

        if (! $actual->puedePasarA($nuevo)) {
            $mensaje = __('Un pedido ":actual" no puede pasar a ":nuevo".', ['actual' => $actual->texto(), 'nuevo' => $nuevo->texto()]);

            if ($actual->esFinal()) {
                $mensaje .= ' '.__('Es un estado final.');
            } elseif ($nuevo === EstadoPedido::EnCamino && $actual === EstadoPedido::Pendiente) {
                $mensaje .= ' '.__('Confírmalo primero.');
            } elseif (! in_array($nuevo, [EstadoPedido::Cancelado, EstadoPedido::Devuelto], true)) {
                $mensaje .= ' '.__('Los pedidos no retroceden: si hay un error, cancélalo y crea uno nuevo.');
            }

            throw new TransicionInvalida($mensaje);
        }

        if (EstadoPedido::soloAdmin($actual, $nuevo) && ! $usuario?->hasAnyRole(EstadoPedido::ROLES_ADMIN)) {
            throw new TransicionInvalida(__('Solo un administrador puede pasar un pedido ":actual" a ":nuevo".', ['actual' => $actual->texto(), 'nuevo' => $nuevo->texto()]));
        }

        if ($nuevo->exigeMotivo() && $motivo === null) {
            throw new TransicionInvalida(__('Indica el motivo para dejar el pedido como ":estado".', ['estado' => $nuevo->texto()]));
        }
    }

    /** Lo que pasa además del cambio de estado. */
    private function efectos(Pedido $pedido, EstadoPedido $actual, EstadoPedido $nuevo): void
    {
        // Stock (F4-02). Al confirmar se descuenta (es la reserva): solo se llega a
        // "confirmado" desde "pendiente", así que ocurre una vez. Si un producto no
        // alcanza, StockInsuficiente deshace también el cambio de estado.
        if ($nuevo === EstadoPedido::Confirmado) {
            $pedido->load('items.producto');
            StockService::descontarPedido($pedido);
        }

        // Al cancelar se devuelve lo descontado. Un pedido devuelto por el cliente
        // no repone stock solo: la comida suele perderse; si se puede reutilizar,
        // se registra una entrada en Inventario.
        if ($nuevo === EstadoPedido::Cancelado) {
            StockService::devolverPedido($pedido, 'Cancelación');

            // F4-04: el uso del cupón vuelve a quedar libre.
            app(CuponService::class)->liberar($pedido);
        }

        // Entregas abiertas (F4-06): se cierran con las mismas reglas que usa el
        // repartidor (hora, tiempo, contador de entregas) y su repartidor queda
        // libre si no tiene otras entregas abiertas.
        $entregas = app(EntregaService::class);
        match ($nuevo) {
            EstadoPedido::Entregado => $entregas->cerrarAbiertas($pedido, 'entregado'),
            EstadoPedido::Cancelado => $entregas->cerrarAbiertas($pedido, 'fallido', 'Pedido cancelado'),
            EstadoPedido::Devuelto => $entregas->cerrarAbiertas($pedido, 'devuelto', 'Pedido devuelto'),
            default => null,
        };

        // Si el pedido termina sin entregas abiertas (p. ej. cancelado), el
        // repartidor asignado queda libre cuando no tiene otro pedido en curso.
        if (in_array($nuevo, [EstadoPedido::Entregado, EstadoPedido::Devuelto, EstadoPedido::Cancelado], true)
            && $pedido->repartidor) {
            $entregas->liberarSiNoTieneOtras($pedido->repartidor->fresh());
        }
    }

    private function estadoDesdeTexto(string $valor): EstadoPedido
    {
        return EstadoPedido::tryFrom($valor)
            ?? throw new TransicionInvalida(__('El estado ":estado" no existe.', ['estado' => $valor]));
    }
}
