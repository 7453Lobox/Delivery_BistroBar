/*
 * Comportamientos comunes del CRM sin JavaScript en línea (F1-17, CSP estricta).
 * La CSP bloquea onclick="...", onsubmit="..." y onchange="...": en su lugar las
 * vistas usan estos atributos data-*.
 *
 *   <form data-confirmar="¿Eliminar?">            pide confirmación antes de enviar
 *   <button type="submit" data-confirmar="...">   igual, solo para ese botón
 *   <button type="submit" data-cargando="Generando...">  se desactiva con un spinner
 *   <select data-autoenviar>                      envía su formulario al cambiar
 *   <select data-autoenviar="con-valor">          ...solo si eligió un valor
 */
(function () {
    'use strict';

    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) {
            return;
        }
        const form = e.target;
        const boton = e.submitter || null;

        const mensaje = (boton && boton.dataset.confirmar) || form.dataset.confirmar;
        if (mensaje && !window.confirm(mensaje)) {
            e.preventDefault();
            return;
        }

        if (boton && boton.dataset.cargando) {
            const texto = boton.dataset.cargando;
            // Después del envío, para que el valor del botón vaya en el formulario.
            setTimeout(function () {
                boton.disabled = true;
                boton.textContent = '';
                const spinner = document.createElement('span');
                spinner.className = 'spinner-border spinner-border-sm me-2';
                boton.append(spinner, texto);
            }, 0);
        }
    });

    document.addEventListener('change', function (e) {
        const campo = e.target;
        if (!campo.matches || !campo.matches('[data-autoenviar]') || !campo.form) {
            return;
        }
        if (campo.dataset.autoenviar === 'con-valor' && !campo.value) {
            return;
        }
        campo.form.requestSubmit ? campo.form.requestSubmit() : campo.form.submit();
    });
})();
