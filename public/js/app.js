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
 *   <input type="file" data-vista-previa="#id">   muestra la imagen elegida en los
 *                                                 [data-vista-img] de #id antes de subirla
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

    // Vista previa de una imagen antes de subirla (logo). Avisa si pesa más de lo permitido.
    document.addEventListener('change', function (e) {
        const campo = e.target;
        if (!campo.matches || !campo.matches('input[type=file][data-vista-previa]')) {
            return;
        }
        const vista = document.querySelector(campo.dataset.vistaPrevia);
        const aviso = campo.parentElement ? campo.parentElement.querySelector('[data-vista-aviso]') : null;
        const archivo = campo.files && campo.files[0];
        if (!vista || !archivo || !archivo.type.startsWith('image/')) {
            return;
        }
        const maximo = Number(campo.dataset.tamanoMaximo || 0);
        if (aviso) {
            const grande = maximo && archivo.size > maximo;
            aviso.textContent = grande ? 'La imagen pesa ' + (archivo.size / 1048576).toFixed(1) + ' MB: el máximo es ' + (maximo / 1048576).toFixed(0) + ' MB.' : '';
            aviso.classList.toggle('d-none', !grande);
        }
        const url = URL.createObjectURL(archivo);
        vista.querySelectorAll('[data-vista-img]').forEach(function (img) {
            img.src = url;
            img.classList.remove('d-none');
        });
        vista.querySelectorAll('[data-vista-vacio]').forEach(function (el) {
            el.classList.add('d-none');
        });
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
