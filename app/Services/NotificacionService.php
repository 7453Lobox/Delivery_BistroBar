<?php

namespace App\Services;

use App\Mail\CorreoTexto;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Support\Modulos;
use Illuminate\Support\Facades\Mail;

class NotificacionService
{
    /**
     * Avisa al cliente del cambio de estado por correo, en cola (F4-08): la
     * petición no espera al servidor de correo y un fallo se reintenta y queda
     * registrado. El mensaje se arma ahora, con el estado de este momento.
     */
    public function cambioEstadoPedido(Pedido $pedido): void
    {
        $pedido->loadMissing('cliente', 'repartidor');
        $cliente = $pedido->cliente;

        if (! $cliente?->email || Configuracion::obtener('notif_email', '1') != '1'
            || ! Modulos::activo('notificaciones', $pedido->empresa)) { // F2-09
            return;
        }

        $asunto = "Pedido {$pedido->numero} — ".($pedido->estado_enum?->texto() ?? ucfirst($pedido->estado));
        Mail::to($cliente->email)->queue(new CorreoTexto($asunto, $this->construirMensaje($pedido)));
    }

    /**
     * Mensaje y enlace wa.me para que el operador avise por WhatsApp.
     * Solo arma el enlace: no envía nada (antes también reenviaba el correo).
     */
    public function whatsappPedido(Pedido $pedido): array
    {
        $pedido->loadMissing('cliente', 'repartidor');
        $mensaje = $this->construirMensaje($pedido);

        return [
            'mensaje' => $mensaje,
            'whatsapp' => $this->linkWhatsapp($pedido->cliente?->telefono, $mensaje),
        ];
    }

    /**
     * Mensaje plantilla por estado.
     */
    public function construirMensaje(Pedido $pedido): string
    {
        $empresa = Configuracion::obtener('empresa_nombre', 'Delivery');
        $nombre = $pedido->cliente->nombre ?? 'estimado cliente';

        return match ($pedido->estado) {
            'confirmado' => "Hola {$nombre}, tu pedido *{$pedido->numero}* fue *confirmado*. Total: S/ ".number_format((float) $pedido->total, 2).". ¡Lo estamos preparando! — {$empresa}",
            'preparando' => "Hola {$nombre}, estamos preparando tu pedido *{$pedido->numero}*. Pronto saldrá hacia ti. — {$empresa}",
            'listo' => "Tu pedido *{$pedido->numero}* está listo y será asignado al repartidor. — {$empresa}",
            'en_camino' => "¡Tu pedido *{$pedido->numero}* va en camino! 🛵 ".($pedido->repartidor ? "Repartidor: {$pedido->repartidor->nombre}." : '').
                             ($pedido->repartidor && $pedido->repartidor->telefono ? " Tel: {$pedido->repartidor->telefono}." : '')." — {$empresa}",
            'entregado' => "¡Pedido *{$pedido->numero}* entregado! Gracias por tu compra, {$nombre}. Cuéntanos qué tal tu experiencia. — {$empresa}",
            'cancelado' => "Tu pedido *{$pedido->numero}* fue cancelado. ".($pedido->motivo_cancelacion ? "Motivo: {$pedido->motivo_cancelacion}." : '')." — {$empresa}",
            default => "Tu pedido *{$pedido->numero}* tiene un nuevo estado: ".ucfirst($pedido->estado).". — {$empresa}",
        };
    }

    /**
     * Construye link wa.me con el mensaje urlencodeado.
     */
    public function linkWhatsapp(?string $telefono, string $mensaje): ?string
    {
        if (! $telefono) {
            return null;
        }
        $tel = preg_replace('/\D/', '', $telefono);
        if (strlen($tel) < 9) {
            return null;
        }
        // Si vino sin código de país, asumimos Perú (+51)
        if (strlen($tel) <= 9) {
            $tel = '51'.$tel;
        }

        return 'https://wa.me/'.$tel.'?text='.rawurlencode($mensaje);
    }
}
