<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

/**
 * F1-04: prueba el envío de correo en el momento (sin cola) y muestra el
 * error exacto si falla. Nunca muestra la contraseña del SMTP.
 *
 *   php artisan crm:probar-correo tu@correo.com
 *   php artisan crm:probar-correo usuario@empresa.com --recuperacion
 */
class ProbarCorreo extends Command
{
    protected $signature = 'crm:probar-correo
                            {correo : A dónde enviar la prueba}
                            {--recuperacion : Envía un enlace real para restablecer la contraseña de ese usuario}';

    protected $description = 'Envía un correo de prueba para comprobar la configuración SMTP';

    public function handle(): int
    {
        $correo = (string) $this->argument('correo');
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        $this->mostrarConfiguracion();

        try {
            if ($this->option('recuperacion')) {
                $user = User::where('email', $correo)->first();
                if (! $user) {
                    $this->error('No hay ningún usuario con ese correo.');

                    return self::FAILURE;
                }
                // Mismo enlace que pide el usuario en "¿Olvidaste tu contraseña?", pero sin ocultar errores.
                $user->notify(new ResetPassword(Password::broker()->createToken($user)));
                $this->info("Enlace de recuperación enviado a {$correo}. Vence en "
                    .config('auth.passwords.users.expire', 60).' minutos.');
            } else {
                Mail::raw(
                    'Correo de prueba de '.config('app.name').' enviado el '
                    .now(config('app.zona_horaria_visual'))->format('d/m/Y h:i a')
                    .'. Si lo recibes, el SMTP está bien configurado.',
                    fn ($m) => $m->to($correo)->subject('Prueba de correo — '.config('app.name'))
                );
                $this->info("Correo de prueba enviado a {$correo}. Revisa también la carpeta de spam.");
            }
        } catch (\Throwable $e) {
            report($e);
            $this->error('No se pudo enviar: '.$e->getMessage());
            $this->line('Revisa MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD y MAIL_SCHEME (smtps para el puerto 465) en el .env '
                .'y después ejecuta: php artisan config:clear');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function mostrarConfiguracion(): void
    {
        $mailer = config('mail.default');
        $c = config("mail.mailers.{$mailer}", []);

        $this->table(['Ajuste', 'Valor'], [
            ['Envío (MAIL_MAILER)', $mailer],
            ['Servidor', ($c['host'] ?? '—').':'.($c['port'] ?? '—')],
            ['Cifrado', $c['scheme'] ?? $c['encryption'] ?? 'automático'],
            ['Usuario', filled($c['username'] ?? null) ? $c['username'] : '—'],
            ['Contraseña', filled($c['password'] ?? null) ? '(configurada)' : '(vacía)'],
            ['Remitente', config('mail.from.address').' — '.config('mail.from.name')],
            ['Enlaces (APP_URL)', config('app.url')],
        ]);

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("Con MAIL_MAILER={$mailer} el correo NO sale: queda en el log. En producción usa smtp.");
        }
    }
}
