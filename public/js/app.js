/*
 * Comportamientos comunes del CRM sin JavaScript en línea (F1-17, CSP estricta).
 * La CSP bloquea onclick="...", onsubmit="..." y onchange="...": en su lugar las
 * vistas usan estos atributos data-*.
 *
 *   <form data-confirmar="¿Eliminar?">            pide confirmación antes de enviar (ventana
 *                                                 propia, no la del navegador)
 *   <button type="submit" data-confirmar="...">   igual, solo para ese botón
 *     data-confirmar-boton="Eliminar"             texto del botón que confirma (o "Aceptar")
 *     data-confirmar-peligro                      botón rojo (acciones que borran)
 *   <button type="submit" data-cargando="Generando...">  se desactiva con un spinner
 *   <select data-autoenviar>                      envía su formulario al cambiar
 *   <select data-autoenviar="con-valor">          ...solo si eligió un valor
 *   <input type="file" data-vista-previa="#id">   muestra la imagen elegida en los
 *                                                 [data-vista-img] de #id antes de subirla
 *
 * F3-04: CrmDinero.formato(n) escribe un monto con la moneda de la empresa
 * (<meta name="crm-moneda">, de App\Support\Dinero::paraJs()): "$ 25.000", "12,50 €".
 */
window.CrmDinero = (function () {
    'use strict';

    let datos = null;
    function config() {
        if (datos) {
            return datos;
        }
        const meta = document.querySelector('meta[name="crm-moneda"]');
        try {
            datos = JSON.parse(meta ? meta.content : '');
        } catch (e) {
            datos = null;
        }
        datos = datos || { codigo: 'COP', simbolo: '$', decimales: 0, despues: false, miles: '.', decimal: ',' };
        return datos;
    }

    function numero(valor) {
        const c = config();
        const n = Number(valor) || 0;
        const partes = Math.abs(n).toFixed(c.decimales).split('.');
        const entero = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.miles);
        const texto = partes.length > 1 ? entero + c.decimal + partes[1] : entero;
        return (n < 0 && /[1-9]/.test(texto) ? '-' : '') + texto;
    }

    function formato(valor) {
        const c = config();
        return c.despues ? numero(valor) + ' ' + c.simbolo : c.simbolo + ' ' + numero(valor);
    }

    return { formato: formato, numero: numero, config: config };
})();
(function () {
    'use strict';

    // Ventana de la plataforma (Bootstrap) para confirmar, pedir un dato o avisar.
    // Sin Bootstrap, las del navegador. Uso desde otras pantallas:
    //   CrmDialogo.confirmar('¿Seguro?', {boton: 'Eliminar', peligro: true}).then(ok => ...)
    //   CrmDialogo.pedir('Motivo:', {requerido: true}).then(texto => ...)   (null si cancela)
    //   CrmDialogo.avisar('No se pudo guardar.')
    let modal = null;
    function crearModal() {
        const raiz = document.createElement('div');
        raiz.className = 'modal fade';
        raiz.tabIndex = -1;
        raiz.setAttribute('aria-hidden', 'true');
        raiz.setAttribute('aria-labelledby', 'crmDialogoTitulo');

        const dialogo = document.createElement('div');
        dialogo.className = 'modal-dialog modal-dialog-centered';
        const contenido = document.createElement('form');
        contenido.className = 'modal-content';
        contenido.noValidate = true;

        const cabecera = document.createElement('div');
        cabecera.className = 'modal-header';
        const titulo = document.createElement('h5');
        titulo.className = 'modal-title';
        titulo.id = 'crmDialogoTitulo';
        const cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'btn-close';
        cerrar.setAttribute('data-bs-dismiss', 'modal');
        cerrar.setAttribute('aria-label', 'Cerrar');
        cabecera.append(titulo, cerrar);

        const cuerpo = document.createElement('div');
        cuerpo.className = 'modal-body';
        const texto = document.createElement('p');
        texto.className = 'mb-0';
        const campo = document.createElement('textarea');
        campo.className = 'form-control mt-3';
        campo.rows = 2;
        campo.maxLength = 255;
        const error = document.createElement('div');
        error.className = 'invalid-feedback';
        error.textContent = 'Este dato es obligatorio.';
        cuerpo.append(texto, campo, error);

        const pie = document.createElement('div');
        pie.className = 'modal-footer';
        const cancelar = document.createElement('button');
        cancelar.type = 'button';
        cancelar.className = 'btn btn-outline-secondary';
        cancelar.setAttribute('data-bs-dismiss', 'modal');
        cancelar.textContent = 'Cancelar';
        const aceptar = document.createElement('button');
        aceptar.type = 'submit';
        pie.append(cancelar, aceptar);

        contenido.append(cabecera, cuerpo, pie);
        dialogo.append(contenido);
        raiz.append(dialogo);
        document.body.append(raiz);

        const m = { raiz: raiz, form: contenido, titulo: titulo, texto: texto, campo: campo, cancelar: cancelar, aceptar: aceptar, bs: new bootstrap.Modal(raiz), alCerrar: null };
        // Al cerrarse (aceptar, cancelar, Esc o clic afuera) entrega el resultado.
        raiz.addEventListener('hidden.bs.modal', function () {
            const fin = m.alCerrar;
            m.alCerrar = null;
            if (fin) {
                fin();
            }
        });
        return m;
    }

    function abrir(tipo, mensaje, opciones) {
        opciones = opciones || {};
        if (!window.bootstrap || !bootstrap.Modal) {
            if (tipo === 'avisar') {
                window.alert(mensaje);
                return Promise.resolve(true);
            }
            if (tipo === 'pedir') {
                const valor = window.prompt(mensaje);
                return Promise.resolve(valor === null || (opciones.requerido && !valor.trim()) ? null : valor.trim());
            }
            return Promise.resolve(window.confirm(mensaje));
        }

        modal = modal || crearModal();
        const m = modal;
        m.titulo.textContent = opciones.titulo
            || (tipo === 'avisar' ? 'Aviso' : (opciones.peligro ? 'Confirmar eliminación' : 'Confirmar'));
        m.texto.textContent = mensaje;
        m.campo.value = '';
        m.campo.classList.remove('is-invalid');
        m.campo.hidden = tipo !== 'pedir';
        m.cancelar.hidden = tipo === 'avisar';
        m.aceptar.className = 'btn ' + (opciones.peligro ? 'btn-danger' : 'btn-primary');
        m.aceptar.textContent = opciones.boton || 'Aceptar';

        return new Promise(function (resolver) {
            let resultado = tipo === 'avisar' ? true : (tipo === 'pedir' ? null : false);
            m.alCerrar = function () { resolver(resultado); };
            m.form.onsubmit = function (ev) {
                ev.preventDefault();
                if (tipo === 'pedir') {
                    const valor = m.campo.value.trim();
                    if (opciones.requerido && !valor) {
                        m.campo.classList.add('is-invalid');
                        m.campo.focus();
                        return;
                    }
                    resultado = valor;
                } else {
                    resultado = true;
                }
                m.bs.hide();
            };
            m.raiz.addEventListener('shown.bs.modal', function () {
                (tipo === 'pedir' ? m.campo : m.aceptar).focus();
            }, { once: true });
            m.bs.show();
        });
    }

    window.CrmDialogo = {
        confirmar: function (mensaje, opciones) { return abrir('confirmar', mensaje, opciones); },
        pedir: function (mensaje, opciones) { return abrir('pedir', mensaje, opciones); },
        avisar: function (mensaje, opciones) { return abrir('avisar', mensaje, opciones); },
    };

    function confirmar(mensaje, opciones, alAceptar) {
        window.CrmDialogo.confirmar(mensaje, opciones).then(function (ok) {
            if (ok) {
                alAceptar();
            }
        });
    }

    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) {
            return;
        }
        const form = e.target;
        const boton = e.submitter || null;

        const mensaje = (boton && boton.dataset.confirmar) || form.dataset.confirmar;
        if (mensaje) {
            if (form.dataset.confirmado === '1') {
                delete form.dataset.confirmado;
            } else {
                e.preventDefault();
                const opciones = {
                    boton: (boton && boton.dataset.confirmarBoton) || form.dataset.confirmarBoton,
                    peligro: (boton && 'confirmarPeligro' in boton.dataset) || 'confirmarPeligro' in form.dataset,
                };
                confirmar(mensaje, opciones, function () {
                    form.dataset.confirmado = '1';
                    if (form.requestSubmit) {
                        form.requestSubmit(boton && boton.form === form ? boton : undefined);
                    } else {
                        form.submit();
                    }
                });
                return;
            }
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

    // País de la empresa: al elegirlo, propone su moneda, zona horaria e idioma en el
    // mismo formulario (se pueden cambiar a mano). <select data-pais-region='{"CO":{...}}'>
    document.addEventListener('change', function (e) {
        const campo = e.target;
        if (!campo.matches || !campo.matches('[data-pais-region]') || !campo.form) {
            return;
        }
        let paises = {};
        try { paises = JSON.parse(campo.dataset.paisRegion || '{}'); } catch (err) { return; }
        const datos = paises[campo.value];
        if (!datos) {
            return;
        }
        ['moneda', 'zona_horaria', 'idioma'].forEach(function (nombre) {
            const destino = campo.form.querySelector('[name="' + nombre + '"]');
            if (destino && datos[nombre]) {
                destino.value = datos[nombre];
                destino.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        const aviso = campo.form.querySelector('[data-pais-aviso]');
        if (aviso) {
            aviso.classList.remove('d-none');
        }
    });
})();
