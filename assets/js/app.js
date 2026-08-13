/**
 * app.js — Funcionalidades JavaScript del sistema
 * Sistema de Gestión de Juicios Evaluativos — SENA
 */

(function () {
    'use strict';

    /* ----------------------------------------------------------
       1. Sidebar: toggle hamburguesa en móvil
       ---------------------------------------------------------- */
    const btnMenu         = document.getElementById('btnMenu');
    const sidebar         = document.getElementById('sidebar');
    const overlay         = document.getElementById('sidebarOverlay');

    function abrirSidebar() {
        sidebar?.classList.add('abierto');
        overlay?.classList.add('activo');
        btnMenu?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function cerrarSidebar() {
        sidebar?.classList.remove('abierto');
        overlay?.classList.remove('activo');
        btnMenu?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    btnMenu?.addEventListener('click', function () {
        const abierto = sidebar?.classList.contains('abierto');
        abierto ? cerrarSidebar() : abrirSidebar();
    });

    overlay?.addEventListener('click', cerrarSidebar);

    // Cerrar con Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarSidebar();
    });

    /* ----------------------------------------------------------
       2. Confirmación de eliminación
       Los botones con .btn-eliminar deben tener data-nombre="..."
       ---------------------------------------------------------- */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-eliminar');
        if (!btn) return;

        const nombre = btn.dataset.nombre || 'este registro';
        const confirmado = window.confirm(
            '¿Estás seguro de que deseas eliminar ' + nombre + '?\n\nEsta acción no se puede deshacer.'
        );
        if (!confirmado) e.preventDefault();
    });

    /* ----------------------------------------------------------
       3. Filtrado en vivo de tablas
       Añade <input data-tabla="tablaId"> para filtrar una tabla.
       ---------------------------------------------------------- */
    const inputsFiltro = document.querySelectorAll('[data-tabla]');

    inputsFiltro.forEach(function (input) {
        input.addEventListener('input', function () {
            const tablaId = input.dataset.tabla;
            const tabla   = document.getElementById(tablaId);
            if (!tabla) return;

            const termino = input.value.trim().toLowerCase();
            const filas   = tabla.querySelectorAll('tbody tr');

            filas.forEach(function (fila) {
                if (fila.classList.contains('tabla-vacia')) return;
                const texto = fila.textContent.toLowerCase();
                fila.style.display = texto.includes(termino) ? '' : 'none';
            });
        });
    });

    /* ----------------------------------------------------------
       4. Validación de formularios antes del submit
       Marca campos vacíos requeridos con la clase error-campo.
       ---------------------------------------------------------- */
    const formularios = document.querySelectorAll('form[novalidate]');

    formularios.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            let valido = true;

            // Limpiar errores previos de JS
            form.querySelectorAll('.error-campo-js').forEach(function (el) {
                el.classList.remove('error-campo', 'error-campo-js');
            });
            form.querySelectorAll('.form-error-js').forEach(function (el) {
                el.remove();
            });

            const campos = form.querySelectorAll('input[required], select[required], textarea[required]');

            campos.forEach(function (campo) {
                const valor = campo.value.trim();
                if (valor === '') {
                    marcarError(campo, 'Este campo es obligatorio.');
                    valido = false;
                } else if (campo.type === 'email' && !validarEmail(campo.value)) {
                    marcarError(campo, 'Introduce un correo electrónico válido.');
                    valido = false;
                }
            });

            if (!valido) {
                e.preventDefault();
                // Scroll al primer error
                const primerError = form.querySelector('.error-campo');
                if (primerError) {
                    primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    primerError.focus();
                }
            }
        });
    });

    function marcarError(campo, mensaje) {
        campo.classList.add('error-campo', 'error-campo-js');
        const span = document.createElement('span');
        span.className = 'form-error form-error-js';
        span.textContent = mensaje;
        campo.parentNode.appendChild(span);
    }

    function validarEmail(valor) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
    }

    /* ----------------------------------------------------------
       5. Auto-dismiss de alertas flash (después de 5 s)
       ---------------------------------------------------------- */
    const alertas = document.querySelectorAll('.alerta-exito, .alerta-info');
    alertas.forEach(function (alerta) {
        setTimeout(function () {
            alerta.style.transition = 'opacity .4s ease';
            alerta.style.opacity = '0';
            setTimeout(function () { alerta.remove(); }, 420);
        }, 5000);
    });

    /* ----------------------------------------------------------
       6. Marcar enlace activo del sidebar según URL actual
       (refuerzo por si el PHP no lo detecta correctamente)
       ---------------------------------------------------------- */
    const rutaActual = window.location.pathname;
    document.querySelectorAll('.sidebar-enlace').forEach(function (enlace) {
        const href = enlace.getAttribute('href') || '';
        if (href !== '/' && rutaActual.includes(href.split('/').slice(-2, -1)[0] || '__')) {
            enlace.classList.add('activo');
        }
    });

    /* ----------------------------------------------------------
       7. Tablas: highlight de fila al hacer click en acciones
       ---------------------------------------------------------- */
    document.querySelectorAll('.tabla tbody tr').forEach(function (fila) {
        fila.addEventListener('mouseenter', function () {
            this.style.cursor = 'default';
        });
    });

    /* ----------------------------------------------------------
       8. Tooltips simples con title en celdas truncadas
       ---------------------------------------------------------- */
    document.querySelectorAll('td[title], span[title]').forEach(function (el) {
        if (!el.title) return;
        el.style.cursor = 'help';
    });

    /* ----------------------------------------------------------
       9. Confirmar salida si hay cambios sin guardar en formularios
       ---------------------------------------------------------- */
    const formsConCambios = document.querySelectorAll('form#formAprendiz, form#formJuicio, form#formFuncionario, form#formFicha, form#formCompetencia, form#formResultado');

    formsConCambios.forEach(function (form) {
        let modificado = false;
        let enviado    = false;

        form.addEventListener('input', function () { modificado = true; });
        form.addEventListener('submit', function () { enviado = true; });

        window.addEventListener('beforeunload', function (e) {
            if (modificado && !enviado) {
                e.preventDefault();
                e.returnValue = 'Tienes cambios sin guardar. ¿Deseas salir de todas formas?';
            }
        });
    });

}());

/**
 * inicializarSeleccionMultiple — Habilita checkboxes de selección masiva en tablas.
 * Debe llamarse desde cada listar.php con: inicializarSeleccionMultiple({ urlEliminar: 'eliminar_lote.php' })
 *
 * @param {{ urlEliminar: string }} config
 */
function inicializarSeleccionMultiple(config) {
    const checkTodos  = document.getElementById('checkTodos');
    const barra       = document.getElementById('barraAcciones');
    const contador    = document.getElementById('contadorSeleccion');
    const btnEliminar = document.getElementById('btnEliminarSeleccionados');
    const btnCancelar = document.getElementById('btnLimpiarSeleccion');

    if (!checkTodos || !barra) return;

    function checks() {
        return document.querySelectorAll('.check-fila');
    }
    function seleccionados() {
        return document.querySelectorAll('.check-fila:checked');
    }

    function actualizarEstadoFilas() {
        checks().forEach(function (c) {
            const fila = c.closest('tr');
            if (fila) fila.classList.toggle('fila-seleccionada', c.checked);
        });
    }

    function actualizarBarra() {
        const n = seleccionados().length;
        const total = checks().length;
        contador.textContent = n;
        barra.classList.toggle('oculto', n === 0);
        if (btnEliminar) btnEliminar.disabled = n === 0;
        checkTodos.indeterminate = n > 0 && n < total;
        checkTodos.checked = total > 0 && n === total;
        actualizarEstadoFilas();
    }

    // Click en toda la fila para seleccionar (excepto enlaces/botones)
    document.addEventListener('click', function (e) {
        if (e.target.closest('a, button, .tabla-acciones, .acciones-celda')) return;
        const fila = e.target.closest('tbody tr');
        if (!fila) return;
        const chk = fila.querySelector('.check-fila');
        if (!chk) return;
        chk.checked = !chk.checked;
        actualizarBarra();
    });

    checkTodos.addEventListener('change', function () {
        checks().forEach(function (c) { c.checked = checkTodos.checked; });
        actualizarBarra();
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('check-fila')) actualizarBarra();
    });

    btnEliminar && btnEliminar.addEventListener('click', function () {
        const ids = Array.from(seleccionados()).map(function (c) { return c.value; });
        if (ids.length === 0) return;
        if (!confirm('¿Eliminar ' + ids.length + ' registro(s)? Esta acción no se puede deshacer.')) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = config.urlEliminar;
        ids.forEach(function (id) {
            const input = document.createElement('input');
            input.type  = 'hidden';
            input.name  = 'ids[]';
            input.value = id;
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    });

    btnCancelar && btnCancelar.addEventListener('click', function () {
        checkTodos.checked = false;
        checkTodos.indeterminate = false;
        checks().forEach(function (c) { c.checked = false; });
        actualizarBarra();
    });
}
