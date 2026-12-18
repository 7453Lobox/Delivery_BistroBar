/*
 * F1-07: passkeys (WebAuthn) sin dependencias.
 * Convierte las opciones del servidor (base64url) a binario para el navegador
 * y la respuesta del dispositivo de vuelta a JSON.
 */
window.CrmPasskeys = (function () {
    'use strict';

    const aBinario = (s) => {
        s = s.replace(/-/g, '+').replace(/_/g, '/');
        s += '='.repeat((4 - (s.length % 4)) % 4);
        return Uint8Array.from(atob(s), (c) => c.charCodeAt(0)).buffer;
    };

    const aTexto = (b) => btoa(String.fromCharCode(...new Uint8Array(b)))
        .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value || '';

    function soportado() {
        return window.isSecureContext && typeof window.PublicKeyCredential === 'function';
    }

    async function pedir(url, metodo = 'GET', cuerpo = null) {
        const r = await fetch(url, {
            method: metodo,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf(),
            },
            body: cuerpo ? JSON.stringify(cuerpo) : null,
        });
        const datos = await r.json().catch(() => ({}));
        if (!r.ok) {
            const e = new Error(
                (datos.errors && Object.values(datos.errors)[0]?.[0]) || datos.message || 'Error ' + r.status
            );
            e.status = r.status;
            throw e;
        }
        return datos;
    }

    function credencialAJson(c) {
        const r = c.response;
        const json = { id: c.id, rawId: aTexto(c.rawId), type: c.type, response: { clientDataJSON: aTexto(r.clientDataJSON) } };
        if (r.attestationObject) {
            json.response.attestationObject = aTexto(r.attestationObject);
            if (typeof r.getTransports === 'function') json.response.transports = r.getTransports();
        }
        if (r.authenticatorData) {
            json.response.authenticatorData = aTexto(r.authenticatorData);
            json.response.signature = aTexto(r.signature);
            if (r.userHandle) json.response.userHandle = aTexto(r.userHandle);
        }
        if (c.authenticatorAttachment) json.authenticatorAttachment = c.authenticatorAttachment;
        return json;
    }

    /** Registra una passkey nueva para el usuario con sesión iniciada. */
    async function registrar(urls, nombre) {
        const { options: o } = await pedir(urls.opciones);
        o.challenge = aBinario(o.challenge);
        o.user.id = aBinario(o.user.id);
        (o.excludeCredentials || []).forEach((c) => { c.id = aBinario(c.id); });
        const credencial = await navigator.credentials.create({ publicKey: o });
        return pedir(urls.guardar, 'POST', { name: nombre, credential: credencialAJson(credencial) });
    }

    /** Inicia sesión con una passkey; devuelve { redirect }. */
    async function entrar(urls, recordar) {
        const { options: o } = await pedir(urls.opciones);
        o.challenge = aBinario(o.challenge);
        (o.allowCredentials || []).forEach((c) => { c.id = aBinario(c.id); });
        const credencial = await navigator.credentials.get({ publicKey: o });
        return pedir(urls.entrar, 'POST', { credential: credencialAJson(credencial), remember: !!recordar });
    }

    function mensajeError(e) {
        switch (e && e.name) {
            case 'NotAllowedError': return 'Se canceló o se agotó el tiempo. Inténtalo de nuevo.';
            case 'InvalidStateError': return 'Este dispositivo ya tiene una passkey registrada en tu cuenta.';
            case 'SecurityError': return 'Las passkeys solo funcionan en la dirección oficial del sistema (con HTTPS).';
            case 'AbortError': return 'Se canceló la operación.';
        }
        if (e && e.status === 423) return 'Por seguridad, confirma tu contraseña y vuelve a intentarlo.';
        if (e && e.status === 429) return 'Demasiados intentos. Espera un minuto.';
        return (e && e.message) || 'No se pudo completar la operación.';
    }

    return { soportado, registrar, entrar, mensajeError };
})();
