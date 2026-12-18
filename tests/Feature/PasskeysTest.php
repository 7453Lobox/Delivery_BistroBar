<?php

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Events\PasskeyVerified;
use Laravel\Passkeys\Passkey;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

/*
| F1-07: passkeys. La firma criptográfica del dispositivo (WebAuthn) la valida
| el paquete laravel/passkeys; aquí se simula para probar lo nuestro: quién
| puede entrar, la confirmación de contraseña, la bitácora y las pantallas.
*/

beforeEach(function () {
    sembrarRoles();
    $this->user = usuarioConRol('operador');
});

function crearPasskey(User $user, string $nombre = 'Mi celular'): Passkey
{
    return $user->passkeys()->create([
        'name' => $nombre,
        'credential_id' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        'credential' => ['dummy' => true],
    ]);
}

/** Simula un dispositivo que firma correctamente con la passkey dada. */
function dispositivoQueFirmaCon(Passkey $passkey): void
{
    app()->instance(VerifyPasskey::class, new class($passkey) extends VerifyPasskey
    {
        public function __construct(private Passkey $pk) {}

        public function __invoke(PublicKeyCredential $credential, PublicKeyCredentialRequestOptions $options, ?PasskeyUser $user = null): Passkey
        {
            $this->pk->forceFill(['last_used_at' => now()])->save();
            event(new PasskeyVerified($this->pk->user, $this->pk));

            return $this->pk;
        }
    });
}

/** Credencial con la forma que manda el navegador (el contenido lo valida el doble). */
function b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function credencialDePrueba(): array
{
    $b64 = fn ($s) => b64url($s);

    return [
        'id' => $b64('credencial'),
        'rawId' => $b64('credencial'),
        'type' => 'public-key',
        'response' => [
            'clientDataJSON' => $b64('{"type":"webauthn.get","challenge":"'.$b64(random_bytes(32)).'","origin":"http://localhost"}'),
            'authenticatorData' => $b64(str_repeat("\0", 37)),
            'signature' => $b64('firma'),
            'userHandle' => $b64('usuario'),
        ],
    ];
}

/** Atestación "none" en CBOR con una llave EC2 de prueba (la firma no se valida aquí). */
function objetoAtestacionDePrueba(): string
{
    $bstr = fn (string $b) => (strlen($b) < 24 ? chr(0x40 + strlen($b)) : (strlen($b) < 256 ? "\x58".chr(strlen($b)) : "\x59".pack('n', strlen($b)))).$b;
    $llave = "\xA5\x01\x02\x03\x26\x20\x01\x21".$bstr(random_bytes(32))."\x22".$bstr(random_bytes(32));
    $idCred = random_bytes(16);
    $authData = hash('sha256', 'localhost', true)."\x45".pack('N', 0).str_repeat("\0", 16).pack('n', strlen($idCred)).$idCred.$llave;

    return "\xA3\x63fmt\x64none\x67attStmt\xA0\x68authData".$bstr($authData);
}

function entrarConPasskey($test, array $extra = [])
{
    $test->getJson(route('passkey.login-options'))->assertOk();

    return $test->postJson(route('passkey.login'), ['credential' => credencialDePrueba()] + $extra);
}

// ---------- Login ----------

it('el login muestra el botón "Entrar con passkey"', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('Entrar con passkey')
        ->assertSee('js/passkeys.js', false);
});

it('entrega opciones de login sin revelar usuarios', function () {
    crearPasskey($this->user);

    $opciones = $this->getJson(route('passkey.login-options'))->assertOk()->json('options');

    expect($opciones)->toHaveKeys(['challenge', 'rpId'])
        ->and($opciones['userVerification'])->toBe('required') // huella/PIN obligatorio
        ->and($opciones['allowCredentials'] ?? [])->toBeEmpty();
});

it('entra con una passkey válida y queda en la bitácora', function () {
    dispositivoQueFirmaCon(crearPasskey($this->user));

    entrarConPasskey($this)->assertOk()->assertJsonStructure(['redirect']);

    $this->assertAuthenticatedAs($this->user);
    $this->assertDatabaseHas('activity_log', ['log_name' => 'seguridad', 'event' => 'passkey_login']);
    $this->assertDatabaseHas('activity_log', ['log_name' => 'seguridad', 'event' => 'inicio_sesion']);
});

it('un usuario desactivado no entra con passkey', function () {
    $pk = crearPasskey($this->user);
    $this->user->update(['activo' => false]);
    dispositivoQueFirmaCon($pk);

    entrarConPasskey($this)->assertStatus(422)->assertJsonValidationErrors('credential');

    $this->assertGuest();
});

it('sin pedir opciones antes, el login con passkey falla', function () {
    dispositivoQueFirmaCon(crearPasskey($this->user));

    $this->postJson(route('passkey.login'), ['credential' => credencialDePrueba()])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['credential' => 'La verificación venció. Inténtalo de nuevo.']);

    $this->assertGuest();
});

it('limita los intentos de passkey por IP', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->getJson(route('passkey.login-options'))->assertOk();
    }

    $this->getJson(route('passkey.login-options'))->assertStatus(429);
});

// ---------- Administración en el perfil ----------

it('agregar una passkey exige confirmar la contraseña', function () {
    $this->actingAs($this->user)->getJson(route('passkey.registration-options'))->assertStatus(423);
});

it('con la contraseña confirmada entrega opciones de registro', function () {
    crearPasskey($this->user);

    $opciones = $this->actingAs($this->user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('passkey.registration-options'))
        ->assertOk()->json('options');

    expect($opciones['user']['name'])->toBe($this->user->email)
        ->and($opciones['authenticatorSelection']['userVerification'])->toBe('required')
        ->and($opciones['excludeCredentials'])->toHaveCount(1); // no registrar dos veces el mismo dispositivo
});

it('guarda la passkey nueva y la anota en la bitácora', function () {
    app()->instance(StorePasskey::class, new class extends StorePasskey
    {
        public function __invoke(Authenticatable $user, string $name, PublicKeyCredential $credential, PublicKeyCredentialCreationOptions $options): Passkey
        {
            $pk = crearPasskey($user, $name);
            event(new PasskeyRegistered($user, $pk));

            return $pk;
        }
    });

    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('passkey.registration-options'))->assertOk();

    $credencial = credencialDePrueba();
    $credencial['response'] = [
        'clientDataJSON' => b64url('{"type":"webauthn.create","challenge":"'.b64url(random_bytes(32)).'","origin":"http://localhost"}'),
        'attestationObject' => b64url(objetoAtestacionDePrueba()),
    ];

    $this->postJson(route('passkey.store'), ['name' => 'Portátil oficina', 'credential' => $credencial])
        ->assertOk()->assertJson(['status' => 'passkey-registered', 'name' => 'Portátil oficina']);

    expect($this->user->passkeys()->pluck('name')->all())->toBe(['Portátil oficina']);
    $this->assertDatabaseHas('activity_log', ['event' => 'passkey_agregada']);
});

it('elimina una passkey propia', function () {
    $pk = crearPasskey($this->user);

    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('profile.edit'))
        ->delete(route('passkey.destroy', $pk))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', 'passkey-deleted');

    expect(Passkey::find($pk->id))->toBeNull();
    $this->assertDatabaseHas('activity_log', ['event' => 'passkey_eliminada']);
});

it('no puede eliminar la passkey de otra persona', function () {
    $ajena = crearPasskey(usuarioConRol('operador'));

    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $ajena))
        ->assertForbidden();

    expect(Passkey::find($ajena->id))->not->toBeNull();
});

it('el perfil lista las passkeys y pide la contraseña para administrarlas', function () {
    crearPasskey($this->user, 'Celular de prueba');

    $this->actingAs($this->user)->get(route('profile.edit'))->assertOk()
        ->assertSee('Passkeys (entrar sin contraseña)')
        ->assertSee('Celular de prueba')
        ->assertSee('Administrar passkeys')
        ->assertDontSee('id="formPasskey"', false);

    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('profile.edit'))
        ->assertSee('id="formPasskey"', false)
        ->assertSee(route('passkey.destroy', $this->user->passkeys()->first()), false);
});

it('el nombre de la passkey se muestra escapado', function () {
    crearPasskey($this->user, '<script>alert(1)</script>');

    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('profile.edit'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});
