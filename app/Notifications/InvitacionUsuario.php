<?php

namespace App\Notifications;

use App\Support\Invitacion;
use App\Support\LoginGoogle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** F1-06: correo de invitación a un usuario nuevo (en cola, como los demás correos: F4-08). */
class InvitacionUsuario extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public string $enlace,
        public string $empresa,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $correo = (new MailMessage)
            ->subject(__('Te invitaron a :empresa', ['empresa' => $this->empresa]))
            ->greeting(__('Hola, :nombre', ['nombre' => $notifiable->name]))
            ->line(__('Te crearon un usuario en :empresa con el correo :correo.', ['empresa' => $this->empresa, 'correo' => $notifiable->email]))
            ->action(__('Crear mi contraseña'), $this->enlace)
            ->line(__('El enlace vence en :dias días y sirve una sola vez.', ['dias' => Invitacion::dias()]));

        if (LoginGoogle::activo()) {
            $correo->line(__('También puedes entrar con el botón «Entrar con Google» si tu cuenta de Google usa este mismo correo.'));
        }

        return $correo->line(__('Si no esperabas esta invitación, ignora este correo.'));
    }
}
