<?php

namespace Tests\Feature;

use App\Actions\Fortify\ResetUserPassword;
use App\Exceptions\TransicionInvalida;
use App\Mail\CorreoTexto;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\User;
use App\Services\PedidoEstadoService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * F4-08: los correos salen en cola (no dentro de la petición) y los fallos
 * quedan registrados.
 */
class NotificacionColaTest extends TestCase
{
    use RefreshDatabase;

    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');
    }

    private function pedido(?string $email = 'ana@example.com', string $estado = 'listo'): Pedido
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1', 'email' => $email]);

        return Pedido::forceCreate([
            'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $this->operador->id,
            'direccion_entrega' => 'Calle 1', 'estado' => $estado, 'subtotal' => 20, 'total' => 20,
        ]);
    }

    public function test_el_cambio_de_estado_encola_el_correo_al_cliente(): void
    {
        Mail::fake();
        $pedido = $this->pedido();

        app(PedidoEstadoService::class)->cambiar($pedido, 'en_camino', null, $this->operador);

        Mail::assertQueued(CorreoTexto::class, fn (CorreoTexto $m) => $m->hasTo('ana@example.com')
            && str_contains($m->asunto, $pedido->numero)
            && str_contains($m->cuerpo, 'va en camino'));
        Mail::assertNothingSent(); // nada se envía dentro de la petición
    }

    public function test_el_correo_va_a_la_cola_de_verdad(): void
    {
        Queue::fake();
        $pedido = $this->pedido();

        app(PedidoEstadoService::class)->cambiar($pedido, 'en_camino', null, $this->operador);

        Queue::assertPushed(SendQueuedMailable::class);
    }

    public function test_sin_correo_del_cliente_no_se_encola_nada(): void
    {
        Mail::fake();

        app(PedidoEstadoService::class)->cambiar($this->pedido(null), 'en_camino', null, $this->operador);

        Mail::assertNothingQueued();
    }

    public function test_con_los_correos_desactivados_no_se_encola_nada(): void
    {
        Mail::fake();
        Configuracion::forceCreate(['clave' => 'notif_email', 'valor' => '0']);

        app(PedidoEstadoService::class)->cambiar($this->pedido(), 'en_camino', null, $this->operador);

        Mail::assertNothingQueued();
    }

    public function test_un_cambio_rechazado_no_avisa_al_cliente(): void
    {
        Mail::fake();

        try {
            app(PedidoEstadoService::class)->cambiar($this->pedido(), 'pendiente', null, $this->operador);
        } catch (TransicionInvalida) {
        }

        Mail::assertNothingQueued();
    }

    public function test_el_boton_de_whatsapp_no_reenvia_el_correo(): void
    {
        Mail::fake();
        $pedido = $this->pedido();

        $this->actingAs($this->operador)->getJson(route('pedidos.notificar', $pedido))
            ->assertOk()
            ->assertJsonPath('whatsapp', fn ($url) => str_starts_with($url, 'https://wa.me/'));

        Mail::assertNothingQueued();
    }

    public function test_el_aviso_de_cambio_de_contrasena_va_en_cola(): void
    {
        Mail::fake();
        $user = User::factory()->create(['activo' => true]);

        app(ResetUserPassword::class)->reset($user, ['password' => 'Clave-Nueva-2026!', 'password_confirmation' => 'Clave-Nueva-2026!']);

        Mail::assertQueued(CorreoTexto::class, fn (CorreoTexto $m) => $m->hasTo($user->email));
    }

    public function test_un_correo_que_falla_del_todo_queda_registrado_como_error(): void
    {
        Log::spy();

        (new CorreoTexto('Prueba', 'Hola'))->failed(new \RuntimeException('SMTP caído'));

        Log::shouldHaveReceived('error')->withArgs(fn ($mensaje) => str_contains($mensaje, 'SMTP caído'))->once();
    }

    public function test_el_correo_se_arma_con_el_texto_tal_cual(): void
    {
        $correo = new CorreoTexto('Asunto', 'Hola Ana, tu pedido *PED-1* va en camino. Total: S/ 20.00');

        $correo->assertHasSubject('Asunto');
        $correo->assertSeeInText('Hola Ana, tu pedido *PED-1* va en camino.');
    }

    public function test_el_scheduler_procesa_la_cola_cada_minuto(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('queue:work --stop-when-empty', Artisan::output());
    }
}
