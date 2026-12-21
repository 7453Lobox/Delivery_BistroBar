<?php

use App\Models\Actividad;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/*
| Desactivar, eliminar y restaurar usuarios. Sin historial se borra del todo;
| con historial queda en "Usuarios eliminados" y el historial lo sigue nombrando.
*/

beforeEach(function () {
    sembrarRoles();
    Notification::fake();
    $this->admin = usuarioConRol('admin');
});

it('desactivar lo deja en la lista sin poder entrar', function () {
    $user = usuarioConRol('operador');

    $this->actingAs($this->admin)->post(route('usuarios.desactivar', $user))->assertRedirect(route('usuarios.index'));

    expect($user->fresh()->activo)->toBeFalse()->and($user->fresh()->trashed())->toBeFalse();
    $this->actingAs($this->admin)->get(route('usuarios.index'))->assertSee($user->email);
});

it('un usuario sin historial (invitación sin aceptar) se borra definitivamente', function () {
    $this->actingAs($this->admin)->post(route('usuarios.store'), ['name' => 'Error', 'email' => 'mal@escrito.com', 'rol' => 'operador']);
    $user = User::where('email', 'mal@escrito.com')->firstOrFail();

    $this->actingAs($this->admin)->delete(route('usuarios.destroy', $user))
        ->assertSessionHas('success', __('Usuario :nombre eliminado definitivamente (no tenía historial).', ['nombre' => 'Error']));

    expect(User::withTrashed()->where('email', 'mal@escrito.com')->exists())->toBeFalse();

    // El correo queda libre para crearlo bien escrito o de nuevo
    $this->actingAs($this->admin)->post(route('usuarios.store'), ['name' => 'Otra vez', 'email' => 'mal@escrito.com', 'rol' => 'operador'])
        ->assertSessionHasNoErrors();
});

it('un usuario con historial sale de la lista pero sus datos quedan y la bitácora lo nombra', function () {
    $user = usuarioConRol('operador');
    $user->forceFill(['name' => 'Carlos Histórico'])->save();
    activity('seguridad')->causedBy($user)->event('inicio_sesion')->log('inició sesión');
    $token = $user->createToken('app')->plainTextToken;

    $this->actingAs($this->admin)->delete(route('usuarios.destroy', $user))->assertRedirect(route('usuarios.index'));

    $guardado = User::withTrashed()->find($user->id);
    expect($guardado)->not->toBeNull()->and($guardado->trashed())->toBeTrue()
        ->and($guardado->tokens()->count())->toBe(0);

    $this->actingAs($this->admin)->get(route('usuarios.index'))
        ->assertDontSee($user->email)->assertSee(__('Usuarios eliminados (:cantidad)', ['cantidad' => 1]));
    $this->actingAs($this->admin)->get(route('usuarios.index', ['eliminados' => 1]))
        ->assertSee($user->email)->assertSee(__('Restaurar'));

    $entrada = Actividad::withoutGlobalScopes()->where('causer_id', $user->id)->where('event', 'inicio_sesion')->first();
    expect($entrada->causer?->name)->toBe('Carlos Histórico');
});

it('un usuario eliminado no puede entrar', function () {
    $user = usuarioConRol('operador', con2fa: false);
    $user->forceFill(['email' => 'sale@ejemplo.com', 'password' => bcrypt('Clave-Segura-2026!')])->save();
    activity('seguridad')->causedBy($user)->log('algo');
    $user->eliminar();

    $this->post('/login', ['email' => 'sale@ejemplo.com', 'password' => 'Clave-Segura-2026!']);
    $this->assertGuest();
});

it('se puede restaurar un usuario eliminado', function () {
    $user = usuarioConRol('operador');
    activity('seguridad')->causedBy($user)->log('algo');
    $user->eliminar();

    $this->actingAs($this->admin)->post(route('usuarios.restaurar', $user))->assertRedirect(route('usuarios.index'));

    expect($user->fresh()->trashed())->toBeFalse();
    $this->actingAs($this->admin)->get(route('usuarios.index'))->assertSee($user->email);
});

it('crear con el correo de un usuario eliminado explica cómo restaurarlo', function () {
    $user = usuarioConRol('operador');
    activity('seguridad')->causedBy($user)->log('algo');
    $user->eliminar();

    $this->actingAs($this->admin)->post(route('usuarios.store'), ['name' => 'Copia', 'email' => $user->email, 'rol' => 'operador'])
        ->assertSessionHasErrors(['email' => __('Ese correo ya está registrado. Si era de un usuario eliminado, restáuralo desde «Usuarios eliminados».')]);
});

it('nadie se elimina ni se desactiva a sí mismo', function () {
    $this->actingAs($this->admin)->delete(route('usuarios.destroy', $this->admin))->assertSessionHas('error');
    $this->actingAs($this->admin)->post(route('usuarios.desactivar', $this->admin))->assertSessionHas('error');

    expect($this->admin->fresh()->activo)->toBeTrue()->and($this->admin->fresh()->trashed())->toBeFalse();
});

it('un operador no puede eliminar, desactivar ni restaurar', function () {
    $operador = usuarioConRol('operador');
    $otro = usuarioConRol('operador');

    $this->actingAs($operador)->delete(route('usuarios.destroy', $otro))->assertForbidden();
    $this->actingAs($operador)->post(route('usuarios.desactivar', $otro))->assertForbidden();
    $this->actingAs($operador)->post(route('usuarios.restaurar', $otro))->assertForbidden();
});
