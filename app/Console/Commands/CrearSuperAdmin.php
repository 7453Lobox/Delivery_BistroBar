<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/**
 * Crea el super-admin, o cambia su contraseña si el correo ya existe.
 * Reemplaza las cuentas de prueba con contraseña "password" fuera del entorno local (F0-02).
 */
class CrearSuperAdmin extends Command
{
    protected $signature = 'crm:crear-superadmin
                            {--email= : Correo del super-admin}
                            {--nombre= : Nombre a mostrar}';

    protected $description = 'Crea el usuario super-admin o cambia su contraseña';

    public function handle(): int
    {
        if (! Role::where('name', 'super-admin')->exists()) {
            $this->error('No existe el rol super-admin. Ejecuta primero: php artisan db:seed --class=RolesPermisoSeeder');

            return self::FAILURE;
        }

        $email = $this->option('email') ?: $this->ask('Correo del super-admin');
        $existente = User::where('email', $email)->first();
        $nombre = $existente?->name
            ?? ($this->option('nombre') ?: $this->ask('Nombre', 'Super Administrador'));

        $password = $this->secret('Contraseña (mínimo 12 caracteres)');
        $confirmacion = $this->secret('Repite la contraseña');

        $validador = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirmacion],
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            ]
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $nombre,
                'password' => Hash::make($password),
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );

        // F2-04: el super-admin es de la plataforma (sin empresa, equipo de permisos 0).
        if ($user->empresa_id !== null) {
            $user->syncRoles([]);
            $user->forceFill(['empresa_id' => null])->save();
        }
        $user->syncRoles(['super-admin']);
        $user->tokens()->delete();

        $this->info($existente
            ? "Contraseña actualizada para {$email}."
            : "Super-admin {$email} creado.");

        return self::SUCCESS;
    }
}
