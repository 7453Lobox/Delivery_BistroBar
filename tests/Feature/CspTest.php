<?php

use App\Models\User;
use App\Support\Avatar;
use Illuminate\Support\Facades\File;

/*
| F1-17: CSP estricta. Sin 'unsafe-inline' en scripts, nonce por petición, sin CDN
| y sin manejadores de eventos en el HTML.
*/

function cspDe($respuesta): string
{
    return (string) $respuesta->headers->get('Content-Security-Policy');
}

it('envía la CSP en modo estricto con un nonce y sin unsafe-inline en scripts', function () {
    $csp = cspDe($this->get('/login'));

    expect($csp)->toContain("script-src 'self' 'nonce-")
        ->and($csp)->toContain("script-src-attr 'none'")
        ->and($csp)->toContain("object-src 'none'");

    preg_match('/script-src ([^;]+)/', $csp, $m);
    expect($m[1])->not->toContain('unsafe-inline')
        ->and($csp)->not->toContain('cdn.jsdelivr.net')
        ->and($csp)->not->toContain('ui-avatars.com');
});

it('cada petición lleva un nonce distinto y las etiquetas <script> lo usan', function () {
    $r1 = $this->get('/login');
    $r2 = $this->get('/login');
    preg_match("/'nonce-([^']+)'/", cspDe($r1), $n1);
    preg_match("/'nonce-([^']+)'/", cspDe($r2), $n2);

    expect($n1[1])->not->toBe($n2[1])
        ->and(strlen($n1[1]))->toBeGreaterThanOrEqual(16);

    // Todo <script> y <style> de la página lleva el nonce de esa petición.
    preg_match_all('/<(script|style)\b[^>]*>/i', $r1->getContent(), $etiquetas);
    expect($etiquetas[0])->not->toBeEmpty();
    foreach ($etiquetas[0] as $etiqueta) {
        expect($etiqueta)->toContain('nonce="'.$n1[1].'"');
    }
});

it('las pantallas internas también llevan el nonce en sus scripts', function () {
    sembrarRoles();
    $r = $this->actingAs(usuarioConRol('admin'))->get('/dashboard');
    $r->assertOk();
    preg_match("/'nonce-([^']+)'/", cspDe($r), $n);

    preg_match_all('/<script\b[^>]*>/i', $r->getContent(), $etiquetas);
    expect($etiquetas[0])->not->toBeEmpty();
    foreach ($etiquetas[0] as $etiqueta) {
        expect($etiqueta)->toContain('nonce="'.$n[1].'"');
    }
});

it('CSP_MODO=reporte vuelve a solo reporte', function () {
    config(['app.csp_modo' => 'reporte']);
    $r = $this->get('/login');

    expect($r->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($r->headers->get('Content-Security-Policy-Report-Only'))->toContain("'nonce-");
});

it('ninguna vista usa onclick=, onsubmit=… ni librerías de un CDN', function () {
    $malos = [];
    foreach (File::allFiles(resource_path('views')) as $archivo) {
        $codigo = $archivo->getContents();
        if (preg_match('/\son[a-z]+\s*=\s*["\']/i', $codigo)) {
            $malos[] = $archivo->getRelativePathname().': manejador en línea';
        }
        if (preg_match('/href\s*=\s*["\']javascript:/i', $codigo)) {
            $malos[] = $archivo->getRelativePathname().': javascript:';
        }
        if (preg_match('#(cdn\.jsdelivr\.net|unpkg\.com|cdnjs\.|fonts\.(googleapis|bunny)|ui-avatars\.com)#i', $codigo)) {
            $malos[] = $archivo->getRelativePathname().': recurso externo';
        }
    }

    expect($malos)->toBe([]);
});

it('los avatares se generan en el servidor con las iniciales', function () {
    $url = Avatar::url('ana maría <b>');
    expect($url)->toStartWith('data:image/svg+xml;base64,');

    $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')));
    expect($svg)->toContain('>AM<')
        ->and($svg)->not->toContain('<b>')
        ->and(Avatar::iniciales(''))->toBe('?');

    expect((new User(['name' => 'Luis Pérez']))->avatar_url)->toStartWith('data:image/svg+xml');
});

it('las páginas de error (404) también llevan el nonce en su <style>', function () {
    $r = $this->get('/no-existe-esta-pagina');
    $r->assertNotFound();
    preg_match("/'nonce-([^']+)'/", cspDe($r), $n);

    preg_match_all('/<style\b[^>]*>/i', $r->getContent(), $etiquetas);
    expect($etiquetas[0])->not->toBeEmpty();
    foreach ($etiquetas[0] as $etiqueta) {
        expect($etiqueta)->toContain('nonce="'.$n[1].'"');
    }
});
