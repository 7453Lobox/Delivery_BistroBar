<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * F4-08: correo de texto simple que se envía en cola (nunca dentro de la
 * petición del usuario). Si el envío falla se reintenta; si sigue fallando,
 * queda en failed_jobs y en el log como error (no se oculta).
 */
class CorreoTexto extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Intentos y espera entre ellos (segundos). */
    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(
        public string $asunto,
        public string $cuerpo,
    ) {
        // Solo se encola si la transacción que lo pidió se guardó.
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.texto');
    }

    /** Último intento fallido. */
    public function failed(\Throwable $e): void
    {
        Log::error('No se pudo enviar el correo "' . $this->asunto . '" tras ' . $this->tries . ' intentos: ' . $e->getMessage());
    }
}
