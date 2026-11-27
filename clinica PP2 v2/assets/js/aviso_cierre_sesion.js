/* =====================================================================
   Cuando el doctor toca "Cerrar sesión" y tiene citas con ambas
   asistencias registradas que todavía no finalizó, se muestra un cuadro
   con la lista y dos opciones:
       - "Ir a finalizar"      -> lo lleva al historial de citas
       - "Cerrar sesión igual" -> cierra la sesión normalmente
   Cerrar el cuadro (X o Esc) deja al doctor donde estaba.
===================================================================== */
(function () {

    var URL_CITAS = 'controladores/cita/cita_controlador.php';
    var URL_HISTORIAL = 'index.php?page=historial_citas';
    var URL_SWEETALERT = 'assets/js/sweetalert2@11.js';
    var PATRON_ENLACE = /(logout|cerrar[_-]?sesion|salir)/i;
    var MAXIMO_EN_LISTA = 6;

    var omitirAviso = false;   // true cuando hay que dejar pasar el clic (cierre confirmado)
    var consultando = false;   // evita consultas repetidas por clics seguidos

    function escapar(texto) {
        var d = document.createElement('div');
        d.textContent = texto;
        return d.innerHTML;
    }

    // Carga SweetAlert si la página todavía no lo tiene
    function asegurarSweetAlert() {

        if (typeof Swal !== 'undefined') {
            return Promise.resolve(true);
        }

        return new Promise(function (resolve) {
            var s = document.createElement('script');
            s.src = URL_SWEETALERT;
            s.onload = function () { resolve(true); };
            s.onerror = function () { resolve(false); };
            document.head.appendChild(s);
        });
    }

    function consultarPendientes() {

        return fetch(URL_CITAS, {
                method: 'POST',
                body: new URLSearchParams({ action: 'pendientes_cierre' })
            })
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                return (data && data.success && Array.isArray(data.pendientes)) ?
                    data :
                    { pendientes: [], total: 0 };
            })
            .catch(function () {
                return { pendientes: [], total: 0 };
            });
    }

    // Deja pasar el clic original: cierra la sesión normalmente
    function continuar(elemento) {
        omitirAviso = true;
        elemento.click();
    }

    function armarLista(datos) {

        var pendientes = datos.pendientes;
        var total = datos.total || pendientes.length;

        var html =
            '<p style="text-align:left;margin:0 0 10px;">Antes de cerrar sesión, revisá estas citas:</p>' +
            '<ul style="list-style:none;padding:0;margin:0;max-height:260px;overflow-y:auto;text-align:left;">';

        pendientes.slice(0, MAXIMO_EN_LISTA).forEach(function (p) {

            var faltaFicha = !p.ficha_guardada;

            html +=
                '<li style="display:flex;justify-content:space-between;align-items:center;gap:10px;' +
                'padding:8px 10px;margin-bottom:6px;border:1px solid #edf0f4;border-radius:10px;font-size:.88rem;">' +
                '<span><strong>' + escapar(p.paciente) + '</strong><br>' +
                '<small style="color:#8999AE;">' + escapar(p.fecha) + ' · ' + escapar(p.hora) + ' hs</small></span>' +
                '<span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:20px;white-space:nowrap;' +
                (faltaFicha ?
                    'background:rgba(240,173,78,.18);color:#b87912;' :
                    'background:rgba(0,125,198,.12);color:#024296;') + '">' +
                (faltaFicha ? 'Falta guardar la ficha' : 'Falta finalizar') + '</span></li>';
        });

        html += '</ul>';

        if (total > MAXIMO_EN_LISTA) {
            html += '<p style="text-align:left;margin:4px 0 0;font-size:.82rem;color:#59697c;">' +
                'y ' + (total - MAXIMO_EN_LISTA) + ' más.</p>';
        }

        html +=
            '<p style="text-align:left;margin:12px 0 0;font-size:.8rem;color:#8999AE;">' +
            'Si cerrás sesión igual, las citas quedan abiertas y podés finalizarlas cuando vuelvas a ingresar.</p>';

        return html;
    }

    function revisarYCerrar(elemento) {

        if (consultando) {
            return;
        }

        consultando = true;

        consultarPendientes().then(function (datos) {

            consultando = false;

            if (!datos.pendientes.length) {
                continuar(elemento);
                return;
            }

            asegurarSweetAlert().then(function (disponible) {

                if (!disponible) {
                    continuar(elemento);
                    return;
                }

                Swal.fire({
                    icon: 'warning',
                    title: datos.pendientes.length === 1 ?
                        'Tenés una cita sin finalizar' :
                        'Tenés citas sin finalizar',
                    html: armarLista(datos),
                    showDenyButton: true,
                    showCloseButton: true,
                    confirmButtonText: 'Ir a finalizar',
                    denyButtonText: 'Cerrar sesión igual',
                    confirmButtonColor: '#007DC6',
                    denyButtonColor: '#8999AE'
                }).then(function (r) {

                    if (r.isConfirmed) {
                        window.location.href = URL_HISTORIAL;
                    } else if (r.isDenied) {
                        continuar(elemento);
                    }
                });
            });
        });
    }

    // Fase de captura: se revisa antes que cualquier otro manejador del clic
    document.addEventListener('click', function (e) {

        var elemento = e.target.closest('[data-cerrar-sesion], a[href]');

        if (!elemento) {
            return;
        }

        var esCierre = elemento.hasAttribute('data-cerrar-sesion') ||
            PATRON_ENLACE.test(elemento.getAttribute('href') || '');

        if (!esCierre) {
            return;
        }

        if (omitirAviso) {
            omitirAviso = false;
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        revisarYCerrar(elemento);

    }, true);

})();