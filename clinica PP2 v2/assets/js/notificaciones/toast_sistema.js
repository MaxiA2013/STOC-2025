/* =====================================================================
    Archivo de uso general para mostrar toast
===================================================================== */
(function () {

    if (typeof window.mostrarToast === 'function') {
        return;
    }

    var ICONOS = {
        success: 'bi-check-circle-fill',
        danger: 'bi-x-circle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill'
    };

    var MAXIMO_VISIBLES = 4;

    function obtenerContenedor() {

        var contenedor = document.getElementById('toastContainer');

        if (!contenedor) {
            contenedor = document.createElement('div');
            contenedor.id = 'toastContainer';
            contenedor.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            document.body.appendChild(contenedor);
        }

        return contenedor;
    }

    window.mostrarToast = function (mensaje, tipo, opciones) {

        tipo = ICONOS[tipo] ? tipo : 'success';
        opciones = opciones || {};

        if (typeof bootstrap === 'undefined' || !bootstrap.Toast) {
            console.warn('mostrarToast: Bootstrap no está cargado en esta página.');
            return null;
        }

        var urgente = (tipo === 'danger' || tipo === 'warning');
        var fondoOscuro = (tipo === 'success' || tipo === 'danger');

        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center text-bg-' + tipo + ' border-0';
        toastEl.setAttribute('role', urgente ? 'alert' : 'status');
        toastEl.setAttribute('aria-live', urgente ? 'assertive' : 'polite');
        toastEl.setAttribute('aria-atomic', 'true');

        var fila = document.createElement('div');
        fila.className = 'd-flex';

        var cuerpo = document.createElement('div');
        cuerpo.className = 'toast-body';

        var icono = document.createElement('i');
        icono.className = 'bi ' + (opciones.icono || ICONOS[tipo]) + ' me-2';
        cuerpo.appendChild(icono);

        if (opciones.titulo) {
            var titulo = document.createElement('strong');
            titulo.textContent = opciones.titulo + ' ';
            cuerpo.appendChild(titulo);
        }

        // textContent: el mensaje nunca se interpreta como HTML
        cuerpo.appendChild(document.createTextNode(String(mensaje)));

        var cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'btn-close me-2 m-auto' + (fondoOscuro ? ' btn-close-white' : '');
        cerrar.setAttribute('data-bs-dismiss', 'toast');
        cerrar.setAttribute('aria-label', 'Cerrar');

        fila.appendChild(cuerpo);
        fila.appendChild(cerrar);
        toastEl.appendChild(fila);

        var contenedor = obtenerContenedor();

        // Si hay demasiados a la vez, se quitan los más viejos
        while (contenedor.children.length >= MAXIMO_VISIBLES) {
            contenedor.removeChild(contenedor.firstChild);
        }

        contenedor.appendChild(toastEl);

        var toast = new bootstrap.Toast(toastEl, {
            delay: opciones.duracion || 4000,
            autohide: true
        });

        toastEl.addEventListener('hidden.bs.toast', function () {
            toastEl.remove();
        });

        toast.show();

        return toast;
    };

})();