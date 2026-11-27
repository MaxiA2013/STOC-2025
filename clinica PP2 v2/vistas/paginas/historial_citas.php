<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Argentina/Buenos_Aires');

require_once "vistas/componentes/historial_citas_datos.php";

$fechaActual = date('d/m/Y');

$idDoctor = historialCitasIdDoctorSesion();
$datos = historialCitasDatos($idDoctor);

$citas = $datos['citas'];
$conteos = $datos['conteos'];
$compartidos = historialCompartidosResumen($idDoctor);

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

$eventosJson = json_encode($datos['eventos'], $jsonFlags) ?: '[]';
$citasJson = json_encode((object)$datos['citasJs'], $jsonFlags) ?: '{}';
$pacientesJson = json_encode($datos['pacientes'], $jsonFlags) ?: '[]';
?>
<head>
    <link rel="stylesheet" href="assets/css/historial_citas.css">
</head>

<div class="historial-doctor container-fluid py-4 px-4">

    <!-- ENCABEZADO -->
    <div class="dashboard-header mb-4">
        <div class="row align-items-center">

            <div class="col-lg-8">
                <h1 class="h3 mb-1">Historial de citas</h1>
                <p>Consulte los turnos del día y los próximos desde el calendario.</p>
            </div>

            <div class="col-lg-4 d-flex justify-content-lg-end">
                <div class="dashboard-date">
                    <i class="bi bi-calendar3 me-2"></i>
                    <?= htmlspecialchars($fechaActual) ?>
                </div>
            </div>

        </div>
    </div>

    <!-- BUSCADOR DE PACIENTES -->
    <div class="buscador-pacientes mb-4">

        <div class="buscador-caja">
            <i class="bi bi-search"></i>

            <input type="search"
                id="buscadorPacientes"
                class="buscador-input"
                placeholder="Buscar paciente por nombre, DNI o teléfono"
                autocomplete="off"
                role="combobox"
                aria-expanded="false"
                aria-controls="buscadorResultados"
                aria-label="Buscar paciente">

            <button type="button" class="buscador-limpiar" id="buscadorLimpiar"
                aria-label="Limpiar búsqueda" style="display:none;">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="buscador-resultados" id="buscadorResultados" role="listbox" style="display:none;"></div>

    </div>

    <div class="row g-4">

        <!-- =====================================================
             CALENDARIO (aprox. 3/4)
        ====================================================== -->
        <div class="col-xl-8">

            <div class="dashboard-card">

                <div class="dashboard-card-header">
                    <h5>
                        <i class="bi bi-calendar3 me-2" style="color:#007DC6;"></i>
                        Calendario de citas
                    </h5>
                    <p>Seleccione una cita para ver los datos del paciente y del turno.</p>
                </div>

                <div class="calendario-body">

                    <div id="calendarioDoctor"></div>

                    <div class="calendario-leyenda">
                        <div class="calendario-leyenda-item">
                            <span class="calendario-leyenda-dot dot-activo"></span>
                            Activo / confirmado
                        </div>
                        <div class="calendario-leyenda-item">
                            <span class="calendario-leyenda-dot dot-pendiente"></span>
                            Pendiente
                        </div>
                        <div class="calendario-leyenda-item">
                            <span class="calendario-leyenda-dot dot-cancelado"></span>
                            Cancelado
                        </div>
                        <div class="calendario-leyenda-item">
                            <span class="calendario-leyenda-dot dot-finalizado"></span>
                            Finalizado
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <!-- COLUMNA DE CITAS -->
        <div class="col-xl-4">
            <div class="dashboard-card citas-card">
                <div class="dashboard-card-header">
                    <h5>
                        <i class="bi bi-list-check me-2" style="color:#007DC6;"></i>
                        Citas
                    </h5>
                    <p>Gestione cada turno desde esta lista.</p>

                    <div class="citas-filtros">
                        <button type="button" class="cita-filtro activo" data-filtro="hoy">
                            Hoy<span class="cita-filtro-n">(<?= $conteos['hoy'] ?>)</span>
                        </button>
                        <button type="button" class="cita-filtro" data-filtro="proximas">
                            Próximas<span class="cita-filtro-n">(<?= $conteos['proximas'] ?>)</span>
                        </button>
                        <button type="button" class="cita-filtro<?= $conteos['pendientes'] > 0 ? ' con-alerta' : '' ?>" data-filtro="pendientes">
                            Pendientes<span class="cita-filtro-n">(<?= $conteos['pendientes'] ?>)</span>
                        </button>
                        <button type="button" class="cita-filtro" data-filtro="finalizadas">
                            Finalizadas<span class="cita-filtro-n">(<?= $conteos['finalizadas'] ?>)</span>
                        </button>
                        <button type="button" class="cita-filtro" data-filtro="todos">
                            Todas<span class="cita-filtro-n">(<?= $conteos['todos'] ?>)</span>
                        </button>
                        <button type="button" class="cita-filtro<?= $compartidos['no_vistas'] > 0 ? ' con-alerta' : '' ?>" data-filtro="compartidos">
                            Compartidos<span class="cita-filtro-n"></span>(<?= (int)$compartidos['recibidas'] ?>)
                        </button>
                    </div>

                    <div class="citas-info-busqueda" id="citasInfoBusqueda" style="display:none;"></div>
                </div>

                <div class="citas-lista" id="citasLista">
                    <?= historialCitasRenderLista($citas) ?>

                    <div class="citas-vacio" id="citasVacio" style="display:none;">
                        <i class="bi bi-calendar-x"></i>
                        <span id="citasVacioTexto">No hay citas para mostrar en esta sección.</span>
                    </div>
                </div>
                
                <div class="citas-lista" id="compartidosPanel" style="display:none;">
                    <div class="compartidos-subtabs">
                        <button type="button" class="compartidos-subtab activo" data-vista="recibidas">
                            Recibidas<span class="cita-filtro-n" id="compartidosNRecibidas">(0)</span>
                        </button>
                        <button type="button" class="compartidos-subtab" data-vista="enviadas">
                            Enviadas<span class="cita-filtro-n" id="compartidosNEnviadas">(0)</span>
                        </button>
                    </div>

                    <div id="compartidosLista"></div>
                </div>
            </div>

        </div>

    </div>

</div>


<!-- =========================================================
     OFFCANVAS FICHA MÉDICA (2/4 de la pantalla)
========================================================== -->
<div class="offcanvas offcanvas-end offcanvas-ficha" tabindex="-1"
    id="offcanvasFichaMedica" aria-labelledby="offcanvasFichaMedicaLabel">

    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasFichaMedicaLabel">
            <i class="bi bi-file-earmark-medical me-2"></i>
            Ficha médica
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>

    <div class="offcanvas-body">

        <form id="formFicha" autocomplete="off" onsubmit="return false;">

            <!-- Paciente -->
            <div class="ficha-paciente">
                <div class="ficha-avatar" id="fichaIniciales">--</div>
                <div>
                    <div class="ficha-nombre" id="fichaNombre">Paciente</div>
                    <div class="ficha-meta" id="fichaMeta">DNI · Cobertura</div>
                </div>
            </div>

            <div class="ficha-compartida-banner d-none" id="fichaCompartidaBanner">
                <div class="ficha-compartida-titulo">
                    <i class="bi bi-share-fill me-1"></i>
                    Ficha compartida por <strong id="fichaCompartidaDoctor">-</strong>
                </div>
                <div class="ficha-compartida-fecha" id="fichaCompartidaFecha">-</div>

                <div class="ficha-compartida-mensaje d-none" id="fichaCompartidaMensajeCaja">
                    <i class="bi bi-chat-left-text me-1"></i>
                    <span id="fichaCompartidaMensaje"></span>
                </div>

                <div class="ficha-compartida-nota">
                    <i class="bi bi-eye me-1"></i>
                    Solo lectura: únicamente el profesional que creó la ficha puede modificarla.
                </div>
            </div>

            <!-- Cita actual (tabla cita) -->
            <div class="ficha-seccion">
                <div class="ficha-seccion-titulo">
                    <i class="bi bi-calendar2-check"></i> Cita actual
                </div>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="ficha-dato-label">Fecha</div>
                        <div class="ficha-dato-valor" id="fichaFecha">-</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ficha-dato-label">Horario</div>
                        <div class="ficha-dato-valor" id="fichaHorario">-</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ficha-dato-label">Duración</div>
                        <div class="ficha-dato-valor" id="fichaDuracion">-</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="ficha-dato-label">Estado</div>
                        <div class="ficha-dato-valor" id="fichaEstado">-</div>
                    </div>
                    <div class="col-12">
                        <label class="ficha-label" for="fichaMotivo">Motivo de consulta</label>
                        <textarea class="form-control" id="fichaMotivo" rows="2" maxlength="500"
                            placeholder="Motivo por el que el paciente consulta."></textarea>
                        <div class="ficha-ayuda">El paciente también puede cargar o modificar este motivo.</div>
                    </div>
                </div>
            </div>

            <!-- Antecedentes y alertas (datos de persona) -->
            <div class="ficha-seccion ficha-solo-editable">
                <div class="ficha-seccion-titulo">
                    <i class="bi bi-clipboard2-pulse"></i> Antecedentes y alertas
                </div>

                <div id="fichaAntecedentes">
                    <span class="ficha-chip alerta">Alergia a la penicilina</span>
                    <span class="ficha-chip">Hipertensión</span>
                </div>

                <div class="ficha-ayuda">
                    Estos datos los completa el paciente desde su perfil.
                    Si no los cargó, puede agregarlos aquí.
                </div>

                <button type="button" class="ficha-toggle"
                    data-bs-toggle="collapse" data-bs-target="#fichaAntecedentesForm"
                    aria-expanded="false" aria-controls="fichaAntecedentesForm">
                    <i class="bi bi-plus-circle me-1"></i> Completar o editar antecedentes
                </button>

                <div class="collapse mt-3" id="fichaAntecedentesForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="ficha-label" for="fichaAlergias">Alergias</label>
                            <textarea class="form-control" id="fichaAlergias" rows="2">Alergia a la penicilina</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="ficha-label" for="fichaCondiciones">Condiciones o enfermedades</label>
                            <textarea class="form-control" id="fichaCondiciones" rows="2">Hipertensión</textarea>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <button type="button" class="btn-ficha-primario" id="btnGuardarAntecedentes">
                            Guardar en el perfil del paciente
                        </button>
                    </div>
                </div>
            </div>

            <!-- Datos de la consulta (tablas ficha_medica y signos_vitales) -->
            <div class="ficha-seccion">
                <div class="ficha-seccion-titulo">
                    <i class="bi bi-heart-pulse"></i> Datos de la consulta
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="fichaUsaSignos">
                    <label class="form-check-label ficha-switch-label" for="fichaUsaSignos">
                        Registrar medidas y signos vitales en esta consulta
                    </label>
                </div>

                <div class="row g-3" id="fichaSignosBloque" style="display:none;">
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaAltura">Altura (cm)</label>
                        <input type="number" class="form-control" id="fichaAltura" min="30" max="250" step="1">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaPeso">Peso (kg)</label>
                        <input type="number" class="form-control" id="fichaPeso" min="1" max="400" step="0.1">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaImc">IMC</label>
                        <input type="text" class="form-control" id="fichaImc" readonly placeholder="Automático">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaPresion">Presión (mmHg)</label>
                        <input type="text" class="form-control" id="fichaPresion" placeholder="120/80">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaFc">Frec. cardíaca (lpm)</label>
                        <input type="number" class="form-control" id="fichaFc" min="20" max="250">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaTemp">Temperatura (°C)</label>
                        <input type="number" class="form-control" id="fichaTemp" min="30" max="45" step="0.1">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="ficha-label" for="fichaSat">Saturación O₂ (%)</label>
                        <input type="number" class="form-control" id="fichaSat" min="50" max="100">
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <label class="ficha-label" for="fichaMedicacion">Medicación actual</label>
                        <textarea class="form-control" id="fichaMedicacion" rows="2" maxlength="500"
                            placeholder="Medicamentos que toma actualmente y su dosis."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="ficha-label" for="fichaObservaciones">Observaciones</label>
                        <textarea class="form-control" id="fichaObservaciones" rows="3" maxlength="500"
                            placeholder="Evolución y hallazgos de esta consulta."></textarea>
                    </div>
                </div>
            </div>

            <!-- Diagnóstico e indicaciones -->
            <div class="ficha-seccion">
                <div class="ficha-seccion-titulo">
                    <i class="bi bi-prescription2"></i> Diagnóstico e indicaciones
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="ficha-label" for="fichaDiagnostico">Diagnóstico</label>
                        <textarea class="form-control" id="fichaDiagnostico" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="ficha-label" for="fichaIndicaciones">Indicaciones</label>
                        <textarea class="form-control" id="fichaIndicaciones" rows="3"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="ficha-label" for="fichaTratamiento">Tratamiento</label>
                        <textarea class="form-control" id="fichaTratamiento" rows="3"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="ficha-label" for="fichaProximoControl">Próximo control</label>
                        <input type="date" class="form-control" id="fichaProximoControl">
                    </div>
                </div>
            </div>

            <!-- Historial -->
            <div class="ficha-seccion ficha-solo-editable">
                <div class="ficha-seccion-titulo">
                    <i class="bi bi-clock-history"></i> Consultas anteriores
                </div>
                <div class="ficha-timeline" id="fichaAnteriores"></div>
                <div class="ficha-ayuda" id="fichaAnterioresVacio" style="display:none;">
                    Este paciente no tiene consultas anteriores registradas con usted.
                </div>
            </div>

             <!-- Compartir la ficha con otro doctor -->
            <div class="ficha-seccion ficha-solo-editable" id="fichaCompartirSeccion" style="display:none;">

                <div class="ficha-seccion-titulo">
                    <i class="bi bi-share"></i> Compartir esta ficha
                </div>

                <div class="ficha-ayuda mt-0">
                    El profesional que elijas podrá <strong>ver</strong> esta ficha junto con tu mensaje,
                    pero no modificarla. Podés dejar de compartirla cuando quieras.
                    Para que tenga su propia ficha con el paciente, el paciente debe sacar un turno con él.
                </div>

                <label class="ficha-label" for="compartirBuscar">Profesional</label>
                <input type="search" class="form-control" id="compartirBuscar"
                    placeholder="Buscar por nombre o matrícula" autocomplete="off">

                <div class="compartir-doctores" id="compartirDoctores"></div>

                <label class="ficha-label mt-3" for="compartirMensaje">Mensaje para el profesional (opcional)</label>
                <textarea class="form-control" id="compartirMensaje" rows="3" maxlength="500"
                    placeholder="Por ejemplo: motivo por el que derivás al paciente o qué te gustaría que revise."></textarea>
                <div class="ficha-ayuda text-end mt-1"><span id="compartirContador">0</span>/500</div>

                <div class="text-end">
                    <button type="button" class="btn-ficha-primario" id="btnCompartirFicha" disabled>
                        <i class="bi bi-send me-1"></i> Compartir ficha
                    </button>
                </div>

                <div class="compartidas-con mt-3" id="compartidasConLista"></div>

            </div>

        </form>

    </div>

    <div class="offcanvas-footer">
        <button type="button" class="btn-ficha-claro" data-bs-dismiss="offcanvas">Cerrar</button>
        <button type="button" class="btn-ficha-claro ficha-solo-editable" id="btnIrACompartir" style="display:none;">
            <i class="bi bi-share me-1"></i> Compartir
        </button>
        <button type="button" class="btn-ficha-primario ficha-solo-editable" id="btnGuardarFicha">
            <i class="bi bi-save me-1"></i> Guardar ficha
        </button>
        <button type="button" class="btn-ficha-exito ficha-solo-editable" id="btnFinalizarDesdeFicha">
            <i class="bi bi-check2-circle me-1"></i> Finalizar cita
        </button>
    </div>
</div>


<!-- =========================================================
     MODAL VER TURNO
========================================================== -->
<div class="modal fade" id="modalVerCita" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-cita">

            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="cita-modal-icon">
                        <i class="bi bi-calendar2-week"></i>
                    </div>
                    <div>
                        <h5 class="cita-modal-title">Detalle de la cita</h5>
                        <div class="cita-modal-subtitle" id="verSubtitulo">Datos del paciente y del turno</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">

                <div class="cita-modal-seccion">
                    <div class="cita-modal-seccion-titulo">
                        <i class="bi bi-person"></i> Paciente
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Nombre</div>
                                <div class="cita-dato-valor" id="verPaciente">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">DNI</div>
                                <div class="cita-dato-valor" id="verDni">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Teléfono</div>
                                <div class="cita-dato-valor" id="verTelefono">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Cobertura</div>
                                <div class="cita-dato-valor" id="verCobertura">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cita-modal-seccion">
                    <div class="cita-modal-seccion-titulo">
                        <i class="bi bi-calendar2-check"></i> Turno
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Fecha</div>
                                <div class="cita-dato-valor" id="verFecha">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Horario</div>
                                <div class="cita-dato-valor" id="verHorario">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Duración</div>
                                <div class="cita-dato-valor" id="verDuracion">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Estado</div>
                                <div class="cita-dato-valor" id="verEstado">-</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Motivo de consulta</div>
                                <div class="cita-dato-valor" id="verMotivo">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cita-modal-seccion">
                    <div class="cita-modal-seccion-titulo">
                        <i class="bi bi-patch-check"></i> Seguimiento de la cita
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Confirmación del paciente</div>
                                <div class="cita-dato-valor" id="verConfPac">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Su confirmación</div>
                                <div class="cita-dato-valor" id="verConfDoc">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Asistencia del paciente</div>
                                <div class="cita-dato-valor" id="verAsisPac">-</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="cita-dato">
                                <div class="cita-dato-label">Su asistencia</div>
                                <div class="cita-dato-valor" id="verAsisDoc">-</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-claro" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn-modal-primario" id="btnVerFicha">
                    <i class="bi bi-file-earmark-medical me-1"></i> Abrir ficha médica
                </button>
            </div>

        </div>
    </div>
</div>

<script src="assets/js/sweetalert2@11.js"></script>
<script src="assets/js/notificaciones/toast_sistema.js"></script>
<script src="assets/vendor/fullcalendar/index.global.min.js"></script>
<script>
    if (typeof FullCalendar === 'undefined') {
        document.write('<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.js"><\/script>');
    }
</script>
<!-- Idioma español del calendario -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/locales/es.global.min.js"></script>

<script>
    (function() {

        const eventos = <?= $eventosJson ?>;
        const citas = <?= $citasJson ?>;
        const pacientes = <?= $pacientesJson ?>;

        let calendario = null;
        let citaActualId = null;

        const $ = function(id) {
            return document.getElementById(id);
        };

        function el(tag, clase, txt) {
            const n = document.createElement(tag);
            if (clase) {
                n.className = clase;
            }
            if (txt !== undefined) {
                n.textContent = txt;
            }
            return n;
        }

        function texto(id, valor) {
            const nodo = $(id);
            if (nodo) {
                nodo.textContent = valor || '-';
            }
        }

        // Evita inyectar HTML con datos que se muestran dentro de un Swal
        function escaparHtml(valor) {
            const d = document.createElement('div');
            d.textContent = valor;
            return d.innerHTML;
        }

        function aviso(titulo, mensaje, icono) {
            if (typeof Swal !== 'undefined') {
                Swal.fire(titulo, mensaje, icono || 'info');
            }
        }

        // Aviso breve (toast de Bootstrap): no interrumpe ni tapa la pantalla.
        // tipo: success | danger | warning | info
        function toast(mensaje, tipo) {

            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast(mensaje, tipo || 'success');
                return;
            }

            // Respaldo si assets/js/toast_sistema.js no se cargó
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: (tipo === 'danger') ? 'error' : (tipo || 'success'),
                    title: mensaje,
                    showConfirmButton: false,
                    timer: 3200
                });
            }
        }

        function normalizar(valor) {
            return String(valor || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase();
        }

        // Texto en el que se busca cada cita (nombre, DNI y teléfono)
        function prepararBusqueda() {

            Object.keys(citas).forEach(function(id) {
                const c = citas[id];

                c.busqueda = normalizar(
                    c.paciente + ' ' + c.dni + ' ' + String(c.dni).replace(/\D/g, '') +
                    ' ' + c.telefono + ' ' + String(c.telefono).replace(/\D/g, '')
                );
            });
        }

        prepararBusqueda();

        /* ------------------------------------------------------------
           CALENDARIO (igual al de miperfil_paciente)
        ------------------------------------------------------------ */
        function iniciarCalendario() {

            const contenedor = $('calendarioDoctor');

            if (!contenedor || calendario) {
                return;
            }

            if (typeof FullCalendar === 'undefined') {

                console.error('FullCalendar no está disponible en esta página.');

                contenedor.innerHTML =
                    '<div class="citas-vacio"><i class="bi bi-exclamation-triangle"></i>' +
                    'No se pudo cargar el calendario. Revise la conexión o la ruta de FullCalendar.</div>';

                return;
            }

            calendario = new FullCalendar.Calendar(contenedor, {
                initialView: 'dayGridMonth',
                locale: 'es',
                firstDay: 1,
                timeZone: 'America/Argentina/Buenos_Aires',
                height: 'auto',
                contentHeight: 'auto',
                dayMaxEvents: 3,
                moreLinkText: function(num) {
                    return '+' + num + ' más';
                },
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listWeek'
                },
                buttonText: {
                    today: 'Hoy',
                    month: 'Mes',
                    week: 'Semana',
                    list: 'Lista'
                },
                noEventsText: 'No hay turnos para mostrar.',
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                },
                events: function(info, exito) {
                    exito(eventos.slice());
                },
                eventClick: function(info) {
                    info.jsEvent.preventDefault();
                    abrirVerCita(info.event.id);
                }
            });

            calendario.render();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', iniciarCalendario);
        } else {
            iniciarCalendario();
        }

        /* ------------------------------------------------------------
           LISTA DE CITAS: SECCIONES Y BÚSQUEDA GLOBAL
           - Sin búsqueda: se muestra la sección elegida
             (Hoy / Próximas / Pendientes / Finalizadas / Todas).
           - Con búsqueda: se buscan citas en TODAS las secciones.
        ------------------------------------------------------------ */
        const lista = $('citasLista');
        const inputBusqueda = $('buscadorPacientes');
        const panelBusqueda = $('buscadorResultados');
        const btnLimpiar = $('buscadorLimpiar');

        let filtroActual = 'hoy';
        let palabrasBusqueda = [];

        let resultados = [];
        let indiceActivo = -1;

        // Hoy, Próximas y Pendientes van de la más cercana a la más lejana;
        // Finalizadas, Todas y las búsquedas, de la más reciente a la más antigua.
        function ordenarLista(descendente) {

            const items = Array.prototype.slice.call(lista.querySelectorAll('.cita-item'));

            items.sort(function(a, b) {
                const diferencia = parseInt(a.dataset.ts, 10) - parseInt(b.dataset.ts, 10);
                return descendente ? -diferencia : diferencia;
            });

            items.forEach(function(item) {
                lista.appendChild(item);
            });

            // El aviso de "lista vacía" siempre queda al final
            lista.appendChild($('citasVacio'));
        }

        function refrescarLista() {

            const buscando = palabrasBusqueda.length > 0;

            // La sección "Compartidos" tiene su propio panel (fichas compartidas)
            const verCompartidos = (filtroActual === 'compartidos') && !buscando;

            mostrarPanel(verCompartidos ? 'compartidos' : 'citas');

            if (verCompartidos) {

                document.querySelectorAll('.cita-filtro').forEach(function(btn) {
                    btn.classList.toggle('activo', btn.dataset.filtro === 'compartidos');
                });

                $('citasInfoBusqueda').style.display = 'none';

                return;
            }

            const descendente = buscando || filtroActual === 'finalizadas' || filtroActual === 'todos';

            ordenarLista(descendente);

            let visibles = 0;

            lista.querySelectorAll('.cita-item').forEach(function(item) {

                const c = citas[item.dataset.id];
                let mostrar;

                if (buscando) {
                    mostrar = !!c && palabrasBusqueda.every(function(w) {
                        return c.busqueda.indexOf(w) !== -1;
                    });
                } else {
                    mostrar = filtroActual === 'todos' || item.dataset.grupo === filtroActual;
                }

                item.style.display = mostrar ? '' : 'none';

                if (mostrar) {
                    visibles++;
                }
            });

            $('citasVacio').style.display = visibles === 0 ? '' : 'none';

            $('citasVacioTexto').textContent = buscando ?
                'No se encontraron citas para esa búsqueda.' :
                'No hay citas para mostrar en esta sección.';

            document.querySelectorAll('.cita-filtro').forEach(function(btn) {
                btn.classList.toggle('activo', !buscando && btn.dataset.filtro === filtroActual);
            });

            const info = $('citasInfoBusqueda');

            if (buscando) {
                info.style.display = '';
                info.textContent = visibles + (visibles === 1 ? ' cita encontrada' : ' citas encontradas') +
                    ' en todas las secciones.';
            } else {
                info.style.display = 'none';
            }
        }

        function limpiarBusqueda() {
            inputBusqueda.value = '';
            palabrasBusqueda = [];
            btnLimpiar.style.display = 'none';
            cerrarPanel();
        }

        // Elegir una sección sale de la búsqueda
        document.querySelectorAll('.cita-filtro').forEach(function(btn) {
            btn.addEventListener('click', function() {
                filtroActual = btn.dataset.filtro;
                limpiarBusqueda();
                refrescarLista();

                // "Compartidos" trae sus fichas del servidor cada vez que se abre
                if (filtroActual === 'compartidos') {
                    cargarCompartidos();
                }
            });
        });

        refrescarLista();
        activarTooltips();

        function resaltarCita(id) {

            const item = lista.querySelector('.cita-item[data-id="' + id + '"]');

            if (!item || item.style.display === 'none') {
                return;
            }

            item.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            item.classList.remove('resaltada');
            void item.offsetWidth;
            item.classList.add('resaltada');
        }

        /* ------------------------------------------------------------
           BUSCADOR DE PACIENTES
           Las sugerencias salen de TODOS los pacientes del doctor.
           Al escribir, la lista de citas se filtra en todas las secciones.
        ------------------------------------------------------------ */
        function filtrarPacientes(consulta) {

            const palabras = normalizar(consulta).split(/\s+/).filter(Boolean);

            return pacientes.filter(function(p) {

                const pajar = normalizar(
                    p.nombre + ' ' + p.dni + ' ' + String(p.dni).replace(/\D/g, '') +
                    ' ' + p.telefono + ' ' + String(p.telefono).replace(/\D/g, '')
                );

                return palabras.every(function(w) {
                    return pajar.indexOf(w) !== -1;
                });

            }).slice(0, 8);
        }

        function cerrarPanel() {
            panelBusqueda.style.display = 'none';
            panelBusqueda.innerHTML = '';
            inputBusqueda.setAttribute('aria-expanded', 'false');
            resultados = [];
            indiceActivo = -1;
        }

        function marcarActivo() {
            panelBusqueda.querySelectorAll('.res-item').forEach(function(fila, i) {
                fila.classList.toggle('activo', i === indiceActivo);
                if (i === indiceActivo) {
                    fila.scrollIntoView({
                        block: 'nearest'
                    });
                }
            });
        }

        function pintarResultados(consulta) {

            const q = consulta.trim();

            panelBusqueda.innerHTML = '';
            indiceActivo = -1;

            if (q.length < 2) {
                cerrarPanel();
                return;
            }

            resultados = filtrarPacientes(q);

            if (resultados.length === 0) {
                panelBusqueda.appendChild(
                    el('div', 'res-vacio', 'No se encontró ningún paciente para «' + q + '».')
                );
            }

            resultados.forEach(function(p, i) {

                const fila = el('div', 'res-item');
                fila.setAttribute('role', 'option');
                fila.dataset.indice = i;

                fila.appendChild(el('div', 'res-avatar', p.iniciales));

                const info = el('div', 'res-info');
                info.appendChild(el('div', 'res-nombre', p.nombre));

                const partes = [];

                if (p.dni) {
                    partes.push('DNI ' + p.dni);
                }
                if (p.cobertura) {
                    partes.push(p.cobertura);
                }
                if (!partes.length) {
                    partes.push(p.cantidad + (p.cantidad === 1 ? ' turno' : ' turnos'));
                }

                info.appendChild(el('div', 'res-detalle', partes.join(' · ')));
                fila.appendChild(info);

                if (p.proxima) {
                    fila.appendChild(el('span', 'res-meta proxima', 'Próxima: ' + p.proxima.texto));
                } else {
                    fila.appendChild(el('span', 'res-meta', 'Sin citas próximas'));
                }

                panelBusqueda.appendChild(fila);
            });

            panelBusqueda.style.display = '';
            inputBusqueda.setAttribute('aria-expanded', 'true');
        }

        function aplicarConsulta(valor) {

            const q = valor.trim();

            palabrasBusqueda = q.length >= 2 ?
                normalizar(q).split(/\s+/).filter(Boolean) :
                [];

            refrescarLista();
        }

        function elegirPaciente(p) {

            cerrarPanel();
            inputBusqueda.value = p.nombre;
            btnLimpiar.style.display = '';

            aplicarConsulta(p.nombre);

            if (p.proxima) {

                if (calendario) {
                    calendario.gotoDate(p.proxima.fecha);
                }

                resaltarCita(p.proxima.id);
            }
        }

        if (inputBusqueda) {

            inputBusqueda.addEventListener('input', function() {
                btnLimpiar.style.display = inputBusqueda.value ? '' : 'none';
                pintarResultados(inputBusqueda.value);
                aplicarConsulta(inputBusqueda.value);
            });

            inputBusqueda.addEventListener('keydown', function(e) {

                if (e.key === 'Escape') {
                    cerrarPanel();
                    return;
                }

                if (!resultados.length) {
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    indiceActivo = (indiceActivo + 1) % resultados.length;
                    marcarActivo();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    indiceActivo = (indiceActivo - 1 + resultados.length) % resultados.length;
                    marcarActivo();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    elegirPaciente(resultados[indiceActivo >= 0 ? indiceActivo : 0]);
                }
            });

            panelBusqueda.addEventListener('click', function(e) {
                const fila = e.target.closest('.res-item');
                if (fila) {
                    elegirPaciente(resultados[parseInt(fila.dataset.indice, 10)]);
                }
            });

            btnLimpiar.addEventListener('click', function() {
                limpiarBusqueda();
                refrescarLista();
                inputBusqueda.focus();
            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('.buscador-pacientes')) {
                    cerrarPanel();
                }
            });
        }

        /* ------------------------------------------------------------
           SEGUIMIENTO (confirmación y asistencia)
        ------------------------------------------------------------ */
        const ETIQUETAS = {
            confPac: ['Confirmó', 'No asistirá', 'Sin respuesta'],
            confDoc: ['Confirmado', 'No asistirá', 'Pendiente'],
            asisPac: ['Presente', 'Ausente', 'Sin registrar'],
            asisDoc: ['Presente', 'Ausente', 'Sin registrar']
        };

        function etiqueta(clave, valor) {
            const e = ETIQUETAS[clave];
            return valor === 1 ? e[0] : (valor === 0 ? e[1] : e[2]);
        }

        /* ------------------------------------------------------------
           VER TURNO (modal)
        ------------------------------------------------------------ */
        function abrirVerCita(id) {

            const c = citas[id];

            if (!c || typeof bootstrap === 'undefined') {
                return;
            }

            citaActualId = id;

            texto('verPaciente', c.paciente);
            texto('verDni', c.dni);
            texto('verTelefono', c.telefono);
            texto('verCobertura', c.cobertura);
            texto('verFecha', c.fecha);
            texto('verHorario', c.horario);
            texto('verDuracion', c.duracion);
            texto('verEstado', c.estado);
            texto('verMotivo', c.motivo);

            texto('verConfPac', etiqueta('confPac', c.confPac));
            texto('verConfDoc', etiqueta('confDoc', c.confDoc));
            texto('verAsisPac', etiqueta('asisPac', c.asisPac));
            texto('verAsisDoc', etiqueta('asisDoc', c.asisDoc));

            $('btnVerFicha').classList.toggle('bloqueado', !c.fichaLista);

            bootstrap.Modal.getOrCreateInstance($('modalVerCita')).show();
        }

        /* ------------------------------------------------------------
           COMUNICACIÓN CON ficha_medica_controlador.php
        ------------------------------------------------------------ */
        function pedirFicha(parametros) {

            return fetch('controladores/ficha/ficha_medica_controlador.php', {
                    method: 'POST',
                    body: new URLSearchParams(parametros)
                })
                .then(function(resp) {
                    return resp.json();
                })
                .catch(function() {
                    return {
                        success: false,
                        error: 'Error de red. Intente nuevamente.'
                    };
                });
        }

        function numero(valor) {
            return (valor === null || valor === undefined || valor === '') ? '' : parseFloat(valor);
        }

        /* ------------------------------------------------------------
           FICHA MÉDICA (offcanvas)
        ------------------------------------------------------------ */
        function calcularImc() {

            const altura = parseFloat($('fichaAltura').value);
            const peso = parseFloat($('fichaPeso').value);

            $('fichaImc').value = (altura > 0 && peso > 0) ?
                (peso / Math.pow(altura / 100, 2)).toFixed(1) :
                '';
        }

        ['fichaAltura', 'fichaPeso'].forEach(function(id) {
            $(id).addEventListener('input', calcularImc);
        });

        function mostrarSignos(visible) {
            $('fichaUsaSignos').checked = visible;
            $('fichaSignosBloque').style.display = visible ? '' : 'none';
        }

        $('fichaUsaSignos').addEventListener('change', function() {
            mostrarSignos(this.checked);
        });

        /* lista de consultas anteriores del paciente */
        function pintarAnteriores(lista) {

            const contenedor = $('fichaAnteriores');

            contenedor.innerHTML = '';

            lista.forEach(function(a) {

                const item = el('div', 'ficha-timeline-item');

                item.appendChild(el('div', 'ficha-timeline-fecha', a.fecha));

                [
                    ['Motivo', a.motivo],
                    ['Diagnóstico', a.diagnostico],
                    ['Indicaciones', a.indicaciones],
                    ['Tratamiento', a.tratamiento],
                    ['Observaciones', a.observaciones]
                ].forEach(function(par) {

                    if (!par[1]) {
                        return;
                    }

                    const linea = el('div', 'ficha-timeline-texto');
                    linea.appendChild(el('strong', null, par[0] + ': '));
                    linea.appendChild(document.createTextNode(par[1]));
                    item.appendChild(linea);
                });

                contenedor.appendChild(item);
            });

            $('fichaAnterioresVacio').style.display = lista.length ? 'none' : '';
        }

        // ¿La ficha de la cita abierta ya fue guardada alguna vez?
        let fichaExiste = false;

        // El botón dice "Guardar ficha" la primera vez y "Modificar ficha" después
        function actualizarBotonFicha() {

            $('btnGuardarFicha').innerHTML = fichaExiste ?
                '<i class="bi bi-pencil-square me-1"></i> Modificar ficha' :
                '<i class="bi bi-save me-1"></i> Guardar ficha';

            // Solo se puede compartir una ficha que ya fue guardada
            actualizarCompartir();
        }

        /* Pide al servidor la ficha de la cita y completa el formulario */
        function cargarFicha(id) {

            pedirFicha({
                action: 'obtener',
                id_agenda_turno: id
            }).then(function(data) {

                if (!data || !data.success) {
                    aviso(
                        'No se pudo cargar la ficha',
                        (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                        'error'
                    );
                    return;
                }

                // Evita pisar el formulario si ya se abrió otra cita
                if (citaActualId !== id) {
                    return;
                }

                const f = data.ficha || {};
                const s = data.signos;

                fichaExiste = !!data.ficha;
                actualizarBotonFicha();

                $('fichaMotivo').value = data.motivo || '';

                $('fichaAltura').value = numero(f.altura);
                $('fichaPeso').value = numero(f.peso);
                $('fichaMedicacion').value = f.medicacion_actual || '';
                $('fichaObservaciones').value = f.observaciones || '';
                $('fichaDiagnostico').value = f.diagnostico || '';
                $('fichaIndicaciones').value = f.indicaciones || '';
                $('fichaTratamiento').value = f.tratamiento || '';
                $('fichaProximoControl').value = f.proximo_control || '';

                if (s) {
                    $('fichaPresion').value = (s.presion_sistolica && s.presion_diastolica) ?
                        s.presion_sistolica + '/' + s.presion_diastolica :
                        '';
                    $('fichaFc').value = numero(s.frecuencia_cardiaca);
                    $('fichaTemp').value = numero(s.temperatura);
                    $('fichaSat').value = numero(s.saturacion_oxigeno);
                }

                pintarAnteriores(data.anteriores || []);

                calcularImc();
                mostrarSignos(!!s || !!f.altura || !!f.peso);
            });
        }

        function abrirFicha(id) {

            const c = citas[id];

            if (!c || typeof bootstrap === 'undefined') {
                return;
            }

            if (!c.fichaLista) {
                aviso(
                    'Ficha médica bloqueada',
                    'Se habilita cuando el paciente y usted registran su asistencia.',
                    'info'
                );
                return;
            }

            citaActualId = id;

            // Siempre se parte de un formulario limpio y se carga lo guardado
            $('formFicha').reset();
            mostrarSignos(false);
            calcularImc();
            $('fichaAnteriores').innerHTML = '';
            $('fichaAnterioresVacio').style.display = 'none';

            // Se sale del modo "ficha compartida" (solo lectura) y se limpia lo de compartir
            modoLectura = false;
            aplicarModoLectura();
            reiniciarCompartir();

            fichaExiste = false;
            actualizarBotonFicha();

            texto('fichaIniciales', c.iniciales);
            texto('fichaNombre', c.paciente);
            texto('fichaMeta', (c.dni ? 'DNI ' + c.dni + ' · ' : '') + c.cobertura);
            texto('fichaFecha', c.fecha);
            texto('fichaHorario', c.horario);
            texto('fichaDuracion', c.duracion);
            texto('fichaEstado', c.estado);

            $('fichaMotivo').value = c.motivo || '';

            // "Finalizar cita" solo aparece si la cita se puede finalizar
            $('btnFinalizarDesdeFicha').style.display = c.puedeFinalizar ? '' : 'none';

            bootstrap.Offcanvas.getOrCreateInstance($('offcanvasFichaMedica')).show();

            cargarFicha(id);
        }

        /* Guarda la ficha. Devuelve una promesa con true si salió bien. */
        function guardarFicha(silencioso) {

            const id = citaActualId;
            const boton = $('btnGuardarFicha');

            if (!id) {
                return Promise.resolve(false);
            }

            const eraModificacion = fichaExiste;

            boton.disabled = true;

            return pedirFicha({
                action: 'guardar',
                id_agenda_turno: id,
                usa_signos: $('fichaUsaSignos').checked ? 1 : 0,
                altura: $('fichaAltura').value,
                peso: $('fichaPeso').value,
                presion: $('fichaPresion').value,
                frecuencia_cardiaca: $('fichaFc').value,
                temperatura: $('fichaTemp').value,
                saturacion_oxigeno: $('fichaSat').value,
                medicacion_actual: $('fichaMedicacion').value,
                observaciones: $('fichaObservaciones').value,
                diagnostico: $('fichaDiagnostico').value,
                indicaciones: $('fichaIndicaciones').value,
                tratamiento: $('fichaTratamiento').value,
                proximo_control: $('fichaProximoControl').value,
                motivo: $('fichaMotivo').value
            }).then(function(data) {

                boton.disabled = false;

                if (data && data.success) {

                    // El modal "Ver turno" debe mostrar el motivo actualizado
                    if (citas[id]) {
                        citas[id].motivo = $('fichaMotivo').value.trim();
                    }

                    fichaExiste = true;
                    actualizarBotonFicha();

                    if (!silencioso) {
                        toast(eraModificacion ?
                            'La ficha médica se modificó correctamente.' :
                            'La ficha médica se guardó correctamente.');
                    }

                    return true;
                }

                aviso(
                    'No se pudo guardar',
                    (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                    'error'
                );

                return false;
            });
        }

        /* ------------------------------------------------------------
           FICHAS COMPARTIDAS ENTRE DOCTORES
           - Recibidas: fichas que otro doctor compartió conmigo (solo lectura)
           - Enviadas:  fichas que yo compartí (puedo dejar de compartirlas)
           - Dentro de mi ficha: elegir un doctor, escribir un mensaje y compartir
        ------------------------------------------------------------ */
        const URL_COMPARTIDAS = 'controladores/ficha/ficha_compartida_controlador.php';

        const hayCompartidos = !!$('compartidosPanel') && !!$('fichaCompartirSeccion') &&
            !!$('fichaCompartidaBanner') && !!$('btnIrACompartir') && !!$('btnCompartirFicha');

        let modoLectura = false;             // true mientras se mira una ficha compartida
        let doctoresCache = null;            // doctores a los que se puede compartir
        let doctorElegido = null;            // doctor seleccionado para compartir
        let compartidasCargadasPara = null;  // cita para la que ya se cargó "compartida con..."
        let vistaCompartidos = 'recibidas';

        const datosCompartidos = {
            recibidas: [],
            enviadas: []
        };

        function postCompartida(parametros) {

            return fetch(URL_COMPARTIDAS, {
                    method: 'POST',
                    body: new URLSearchParams(parametros)
                })
                .then(function(resp) {
                    return resp.json();
                })
                .catch(function() {
                    return {
                        success: false,
                        error: 'Error de red. Intente nuevamente.'
                    };
                });
        }

        // Caja amarilla de advertencia dentro de los cuadros de SweetAlert
        function avisoAmarillo(htmlInterno) {

            return '<div style="background:#fff8e1;border:1px solid #ffe08a;color:#7a5b00;' +
                'border-radius:10px;padding:10px 12px;font-size:.85rem;text-align:left;margin-top:10px;">' +
                '<i class="bi bi-exclamation-triangle-fill me-1"></i>' + htmlInterno + '</div>';
        }

        // Alterna entre la lista de citas y el panel de fichas compartidas
        function mostrarPanel(nombre) {

            const citasEl = $('citasLista');
            const compartidosEl = $('compartidosPanel');

            if (citasEl) {
                citasEl.style.display = (nombre === 'compartidos') ? 'none' : '';
            }

            if (compartidosEl) {
                compartidosEl.style.display = (nombre === 'compartidos') ? '' : 'none';
            }
        }

        function actualizarContadorCompartidos(total, noVistas) {

            const boton = document.querySelector('.cita-filtro[data-filtro="compartidos"]');

            if (!boton) {
                return;
            }

            const numero = boton.querySelector('.cita-filtro-n');

            if (numero) {
                numero.textContent = '(' + total + ')';
            }

            boton.classList.toggle('con-alerta', noVistas > 0);
        }

        /* ---------- Panel "Compartidos" ---------- */
        function tarjetaCompartida(c, recibida) {

            const item = el('div', 'compartido-item' + ((recibida && !c.fecha_visto) ? ' nueva' : ''));

            const arriba = el('div', 'cita-top');
            arriba.appendChild(el('div', 'cita-avatar', c.iniciales));

            const info = el('div', 'cita-info');
            info.appendChild(el('div', 'cita-paciente', c.paciente));
            info.appendChild(el('div', 'cita-detalle',
                (recibida ? 'Compartida por ' : 'Compartida con ') + c.doctor + ' · ' + c.fecha_compartida));
            arriba.appendChild(info);

            if (recibida && !c.fecha_visto) {
                arriba.appendChild(el('span', 'badge-nueva', 'Nueva'));
            }

            item.appendChild(arriba);

            item.appendChild(el('div', 'compartido-consulta', 'Consulta del ' + c.fecha_consulta));

            if (c.mensaje) {
                const mensaje = el('div', 'compartido-mensaje');
                mensaje.appendChild(el('i', 'bi bi-chat-left-text me-1'));
                mensaje.appendChild(document.createTextNode(c.mensaje));
                item.appendChild(mensaje);
            }

            if (!recibida) {
                item.appendChild(el('div', 'compartido-estado',
                    c.fecha_visto ? 'Vista el ' + c.fecha_visto : 'Todavía sin ver'));
            }

            const acciones = el('div', 'cita-acciones');

            const boton = el('button', recibida ?
                'btn-accion ver btn-ver-compartida' :
                'btn-accion revocar btn-revocar-compartida');

            boton.type = 'button';
            boton.dataset.id = c.id;
            boton.innerHTML = recibida ?
                '<i class="bi bi-eye"></i> Ver ficha' :
                '<i class="bi bi-x-circle"></i> Dejar de compartir';

            acciones.appendChild(boton);
            item.appendChild(acciones);

            return item;
        }

        function pintarCompartidos() {

            const recibida = (vistaCompartidos === 'recibidas');
            const items = recibida ? datosCompartidos.recibidas : datosCompartidos.enviadas;
            const contenedor = $('compartidosLista');

            contenedor.innerHTML = '';

            document.querySelectorAll('.compartidos-subtab').forEach(function(btn) {
                btn.classList.toggle('activo', btn.dataset.vista === vistaCompartidos);
            });

            if (!items.length) {

                const vacio = el('div', 'citas-vacio');
                vacio.appendChild(el('i', 'bi bi-share'));
                vacio.appendChild(document.createTextNode(recibida ?
                    'Todavía no te compartieron fichas.' :
                    'Todavía no compartiste ninguna ficha.'));

                contenedor.appendChild(vacio);

                return;
            }

            items.forEach(function(c) {
                contenedor.appendChild(tarjetaCompartida(c, recibida));
            });
        }

        function cargarCompartidos() {

            if (!hayCompartidos) {
                return Promise.resolve(false);
            }

            const contenedor = $('compartidosLista');

            contenedor.innerHTML = '';
            contenedor.appendChild(el('div', 'citas-vacio', 'Cargando fichas compartidas…'));

            return postCompartida({
                action: 'listar'
            }).then(function(data) {

                if (!data || !data.success) {

                    contenedor.innerHTML = '';

                    aviso(
                        'No se pudieron cargar las fichas compartidas',
                        (data && data.error) ? data.error : 'Intente nuevamente.',
                        'error'
                    );

                    return false;
                }

                datosCompartidos.recibidas = data.recibidas || [];
                datosCompartidos.enviadas = data.enviadas || [];

                $('compartidosNRecibidas').textContent = '(' + datosCompartidos.recibidas.length + ')';
                $('compartidosNEnviadas').textContent = '(' + datosCompartidos.enviadas.length + ')';

                const noVistas = datosCompartidos.recibidas.filter(function(c) {
                    return !c.fecha_visto;
                }).length;

                actualizarContadorCompartidos(datosCompartidos.recibidas.length, noVistas);

                pintarCompartidos();

                return true;
            });
        }

        // Deja de compartir una ficha (con confirmación previa)
        function dejarDeCompartir(id, alTerminar) {

            if (typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '¿Dejar de compartir esta ficha?',
                text: 'El profesional ya no podrá verla. Podés volver a compartirla cuando quieras.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, dejar de compartir',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (!r.isConfirmed) {
                    return;
                }

                postCompartida({
                    action: 'revocar',
                    id_ficha_compartida: id
                }).then(function(data) {

                    if (!(data && data.success)) {

                        aviso(
                            'No se pudo completar',
                            (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                            'error'
                        );

                        return;
                    }

                    toast('Dejaste de compartir la ficha.', 'info');

                    cargarCompartidos();

                    if (typeof alTerminar === 'function') {
                        alTerminar();
                    }
                });
            });
        }

        /* ---------- Ficha compartida (solo lectura) ---------- */
        // En modo lectura: campos bloqueados, sin botones de guardar/finalizar/compartir
        function aplicarModoLectura() {

            if (!hayCompartidos) {
                return;
            }

            $('formFicha').querySelectorAll('input, textarea, select').forEach(function(campo) {
                campo.disabled = modoLectura;
            });

            document.querySelectorAll('#offcanvasFichaMedica .ficha-solo-editable').forEach(function(nodo) {
                nodo.classList.toggle('d-none', modoLectura);
            });

            $('fichaCompartidaBanner').classList.toggle('d-none', !modoLectura);

            $('offcanvasFichaMedicaLabel').innerHTML = modoLectura ?
                '<i class="bi bi-share-fill me-2"></i>Ficha médica compartida' :
                '<i class="bi bi-file-earmark-medical me-2"></i>Ficha médica';
        }

        function abrirFichaCompartida(id) {

            if (!hayCompartidos || typeof bootstrap === 'undefined') {
                return;
            }

            // Es la ficha de otro profesional: no se guarda ni se finaliza nada desde acá
            citaActualId = null;
            fichaExiste = false;
            doctorElegido = null;
            compartidasCargadasPara = null;

            $('formFicha').reset();
            mostrarSignos(false);
            calcularImc();
            $('fichaAnteriores').innerHTML = '';
            $('fichaAnterioresVacio').style.display = 'none';

            modoLectura = true;
            aplicarModoLectura();

            texto('fichaIniciales', '..');
            texto('fichaNombre', 'Cargando…');
            texto('fichaMeta', '');
            texto('fichaFecha', '-');
            texto('fichaHorario', '-');
            texto('fichaDuracion', '-');
            texto('fichaEstado', '-');

            bootstrap.Offcanvas.getOrCreateInstance($('offcanvasFichaMedica')).show();

            postCompartida({
                action: 'ver',
                id_ficha_compartida: id
            }).then(function(data) {

                if (!data || !data.success) {

                    aviso(
                        'No se pudo abrir la ficha',
                        (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                        'error'
                    );

                    const panel = bootstrap.Offcanvas.getInstance($('offcanvasFichaMedica'));

                    if (panel) {
                        panel.hide();
                    }

                    return;
                }

                const f = data.ficha || {};
                const s = data.signos;

                texto('fichaIniciales', data.iniciales);
                texto('fichaNombre', data.paciente);
                texto('fichaMeta', 'Consulta del ' + data.fecha_consulta);
                texto('fichaFecha', data.fecha_consulta);

                $('fichaMotivo').value = data.motivo || '';

                $('fichaAltura').value = numero(f.altura);
                $('fichaPeso').value = numero(f.peso);
                $('fichaMedicacion').value = f.medicacion_actual || '';
                $('fichaObservaciones').value = f.observaciones || '';
                $('fichaDiagnostico').value = f.diagnostico || '';
                $('fichaIndicaciones').value = f.indicaciones || '';
                $('fichaTratamiento').value = f.tratamiento || '';
                $('fichaProximoControl').value = f.proximo_control || '';

                if (s) {
                    $('fichaPresion').value = (s.presion_sistolica && s.presion_diastolica) ?
                        s.presion_sistolica + '/' + s.presion_diastolica :
                        '';
                    $('fichaFc').value = numero(s.frecuencia_cardiaca);
                    $('fichaTemp').value = numero(s.temperatura);
                    $('fichaSat').value = numero(s.saturacion_oxigeno);
                }

                calcularImc();
                mostrarSignos(!!s || !!f.altura || !!f.peso);

                // Quién la compartió y el mensaje que adjuntó
                const compartida = data.compartida;

                $('fichaCompartidaDoctor').textContent = compartida.doctor +
                    (compartida.matricula ? ' (Mat. ' + compartida.matricula + ')' : '');

                $('fichaCompartidaFecha').textContent = 'Compartida el ' + compartida.fecha;

                const caja = $('fichaCompartidaMensajeCaja');

                if (compartida.mensaje) {
                    $('fichaCompartidaMensaje').textContent = compartida.mensaje;
                    caja.classList.remove('d-none');
                } else {
                    caja.classList.add('d-none');
                }

                // Ya se abrió: se actualiza la etiqueta "Nueva" y el contador
                cargarCompartidos();
            });
        }

        /* ---------- Compartir MI ficha con otro doctor ---------- */
        function reiniciarCompartir() {

            if (!hayCompartidos) {
                return;
            }

            doctorElegido = null;
            compartidasCargadasPara = null;

            $('compartirBuscar').value = '';
            $('compartirMensaje').value = '';
            $('compartirContador').textContent = '0';
            $('btnCompartirFicha').disabled = true;
            $('compartirDoctores').innerHTML = '';
            $('compartidasConLista').innerHTML = '';
        }

        // La sección "Compartir" solo existe para una ficha ya guardada y propia
        function actualizarCompartir() {

            if (!hayCompartidos) {
                return;
            }

            const visible = fichaExiste && !modoLectura;

            $('fichaCompartirSeccion').style.display = visible ? '' : 'none';
            $('btnIrACompartir').style.display = visible ? '' : 'none';

            if (visible && compartidasCargadasPara !== citaActualId) {

                compartidasCargadasPara = citaActualId;

                cargarDoctores().then(function() {
                    pintarDoctores();
                });

                cargarCompartidasDeFicha();
            }
        }

        function cargarDoctores() {

            if (doctoresCache) {
                return Promise.resolve(doctoresCache);
            }

            return postCompartida({
                action: 'doctores'
            }).then(function(data) {

                if (data && data.success && Array.isArray(data.doctores)) {
                    doctoresCache = data.doctores;
                    return doctoresCache;
                }

                return [];
            });
        }

        function pintarDoctores() {

            const contenedor = $('compartirDoctores');
            const palabras = normalizar($('compartirBuscar').value).split(/\s+/).filter(Boolean);

            const opciones = (doctoresCache || []).filter(function(d) {

                const pajar = normalizar(d.nombre + ' ' + d.matricula);

                return palabras.every(function(w) {
                    return pajar.indexOf(w) !== -1;
                });
            });

            contenedor.innerHTML = '';

            if (!opciones.length) {

                contenedor.appendChild(el('div', 'compartir-vacio',
                    (doctoresCache && doctoresCache.length) ?
                    'No se encontró ningún profesional.' :
                    'No hay otros profesionales disponibles.'));

                return;
            }

            opciones.forEach(function(d) {

                const fila = el('div', 'doctor-opcion' +
                    ((doctorElegido && doctorElegido.id === d.id) ? ' elegido' : ''));

                fila.dataset.id = d.id;

                fila.appendChild(el('div', 'doctor-opcion-avatar', d.iniciales));

                const info = el('div');
                info.appendChild(el('div', 'doctor-opcion-nombre', 'Dr. ' + d.nombre));
                info.appendChild(el('div', 'doctor-opcion-detalle',
                    d.matricula ? 'Matrícula ' + d.matricula : 'Sin matrícula cargada'));

                fila.appendChild(info);
                contenedor.appendChild(fila);
            });
        }

        // "Compartida con..." dentro de la ficha, con la opción de dejar de compartir
        function cargarCompartidasDeFicha() {

            const id = citaActualId;
            const contenedor = $('compartidasConLista');

            contenedor.innerHTML = '';

            if (!id) {
                return;
            }

            postCompartida({
                action: 'compartidas_de_ficha',
                id_agenda_turno: id
            }).then(function(data) {

                if (citaActualId !== id || !data || !data.success) {
                    return;
                }

                contenedor.innerHTML = '';

                if (!data.compartidas.length) {
                    return;
                }

                contenedor.appendChild(el('div', 'compartida-con-titulo', 'Compartida con'));

                data.compartidas.forEach(function(c) {

                    const fila = el('div', 'compartida-con-item');

                    const info = el('div');
                    info.appendChild(el('span', null, c.doctor));
                    info.appendChild(el('small', null,
                        'Desde el ' + c.fecha_compartida +
                        (c.fecha_visto ? ' · Vista el ' + c.fecha_visto : ' · Todavía sin ver')));

                    fila.appendChild(info);

                    const boton = el('button', 'btn-dejar-compartir', 'Dejar de compartir');
                    boton.type = 'button';
                    boton.dataset.id = c.id;

                    fila.appendChild(boton);
                    contenedor.appendChild(fila);
                });
            });
        }

        function compartirFicha() {

            const id = citaActualId;

            if (!id || !doctorElegido || typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '¿Compartir esta ficha?',
                html: '<p>Se compartirá con el <strong>Dr. ' + escaparHtml(doctorElegido.nombre) + '</strong>.</p>' +
                    avisoAmarillo(
                        'Podrá ver la ficha completa (datos de la consulta, signos vitales, diagnóstico y ' +
                        'tratamiento) y tu mensaje, pero <strong>no modificarla</strong>. ' +
                        'Podés dejar de compartirla cuando quieras.'
                    ),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, compartir',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (!r.isConfirmed) {
                    return;
                }

                const boton = $('btnCompartirFicha');

                boton.disabled = true;

                postCompartida({
                    action: 'compartir',
                    id_agenda_turno: id,
                    id_doctor_destino: doctorElegido.id,
                    mensaje: $('compartirMensaje').value
                }).then(function(data) {

                    if (!(data && data.success)) {

                        boton.disabled = false;

                        aviso(
                            'No se pudo compartir',
                            (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                            'error'
                        );

                        return;
                    }

                    toast('Ficha compartida con ' + data.doctor + '.');

                    doctorElegido = null;
                    $('compartirBuscar').value = '';
                    $('compartirMensaje').value = '';
                    $('compartirContador').textContent = '0';
                    boton.disabled = true;

                    pintarDoctores();
                    cargarCompartidasDeFicha();
                    cargarCompartidos();
                });
            });
        }

        if (hayCompartidos) {

            // Recibidas / Enviadas, Ver ficha y Dejar de compartir (panel "Compartidos")
            $('compartidosPanel').addEventListener('click', function(e) {

                const sub = e.target.closest('.compartidos-subtab');

                if (sub) {
                    vistaCompartidos = sub.dataset.vista;
                    pintarCompartidos();
                    return;
                }

                const ver = e.target.closest('.btn-ver-compartida');

                if (ver) {
                    abrirFichaCompartida(ver.dataset.id);
                    return;
                }

                const revocar = e.target.closest('.btn-revocar-compartida');

                if (revocar) {
                    dejarDeCompartir(revocar.dataset.id);
                }
            });

            // Dejar de compartir desde dentro de la ficha
            $('compartidasConLista').addEventListener('click', function(e) {

                const boton = e.target.closest('.btn-dejar-compartir');

                if (boton) {
                    dejarDeCompartir(boton.dataset.id, cargarCompartidasDeFicha);
                }
            });

            $('compartirBuscar').addEventListener('input', pintarDoctores);

            $('compartirDoctores').addEventListener('click', function(e) {

                const fila = e.target.closest('.doctor-opcion');

                if (!fila) {
                    return;
                }

                const idDoctor = parseInt(fila.dataset.id, 10);

                doctorElegido = (doctoresCache || []).find(function(d) {
                    return d.id === idDoctor;
                }) || null;

                $('btnCompartirFicha').disabled = !doctorElegido;

                pintarDoctores();
            });

            $('compartirMensaje').addEventListener('input', function() {
                $('compartirContador').textContent = this.value.length;
            });

            // Botón "Compartir" del pie: lleva a la sección y deja listo el buscador
            $('btnIrACompartir').addEventListener('click', function() {

                $('fichaCompartirSeccion').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

                $('compartirBuscar').focus({
                    preventScroll: true
                });
            });

            $('btnCompartirFicha').addEventListener('click', compartirFicha);
        }

        /* ------------------------------------------------------------
           COMUNICACIÓN CON cita_controlador.php
        ------------------------------------------------------------ */
        function postCita(parametros) {

            return fetch('controladores/cita/cita_controlador.php', {
                    method: 'POST',
                    body: new URLSearchParams(parametros)
                })
                .then(function(resp) {
                    return resp.json();
                })
                .catch(function() {
                    return {
                        success: false,
                        error: 'Error de red. Intente nuevamente.'
                    };
                });
        }

        /* ------------------------------------------------------------
           ACTUALIZACIÓN DINÁMICA (sin recargar la página)
        ------------------------------------------------------------ */
        let accionEnCurso = false;

        // Los tooltips (los avisos pequeños con el signo de advertencia)
        function activarTooltips() {

            if (typeof bootstrap === 'undefined') {
                return;
            }

            document.querySelectorAll('#citasLista [data-bs-toggle="tooltip"]').forEach(function(nodo) {
                bootstrap.Tooltip.getOrCreateInstance(nodo);
            });
        }

        function desecharTooltips() {

            if (typeof bootstrap === 'undefined') {
                return;
            }

            document.querySelectorAll('#citasLista [data-bs-toggle="tooltip"]').forEach(function(nodo) {
                const tip = bootstrap.Tooltip.getInstance(nodo);

                if (tip) {
                    tip.dispose();
                }
            });
        }

        function actualizarContadores(conteos) {

            if (!conteos) {
                return;
            }

            ['hoy', 'proximas', 'pendientes', 'finalizadas', 'todos'].forEach(function(grupo) {

                const nodo = document.querySelector('.cita-filtro[data-filtro="' + grupo + '"] .cita-filtro-n');

                if (nodo && conteos[grupo] !== undefined) {
                    nodo.textContent = '(' + conteos[grupo] + ')';
                }
            });

            const pendientes = document.querySelector('.cita-filtro[data-filtro="pendientes"]');

            if (pendientes) {
                pendientes.classList.toggle('con-alerta', conteos.pendientes > 0);
            }
        }

        // Reemplaza lista, calendario, contadores y pacientes con los datos nuevos
        function aplicarDatos(data) {

            const vacio = $('citasVacio');

            desecharTooltips();

            lista.innerHTML = data.html;
            lista.appendChild(vacio);

            Object.keys(citas).forEach(function(id) {
                delete citas[id];
            });

            Object.assign(citas, data.citas);
            prepararBusqueda();

            pacientes.length = 0;
            Array.prototype.push.apply(pacientes, data.pacientes);

            eventos.length = 0;
            Array.prototype.push.apply(eventos, data.eventos);

            if (calendario) {
                calendario.refetchEvents();
            }

            actualizarContadores(data.conteos);
            refrescarLista();
            activarTooltips();
        }

        /* Pide al servidor las citas actualizadas y redibuja la pantalla */
        function refrescarDatos() {

            return postCita({
                action: 'refrescar'
            }).then(function(data) {

                if (!data || !data.success) {
                    aviso(
                        'No se pudo actualizar la lista',
                        (data && data.error) ? data.error : 'Recargue la página para ver los cambios.',
                        'error'
                    );
                    return false;
                }

                aplicarDatos(data);
                return true;
            });
        }

        /* Envía una acción y, si salió bien, avisa y actualiza la pantalla sin recargar.
           mensajeExito puede ser un texto o una función que recibe la respuesta.
           detallado = true muestra un cuadro en lugar de un aviso breve.
           Devuelve una promesa con true si salió bien. */
        function enviarCita(parametros, mensajeExito, detallado) {

            if (accionEnCurso) {
                return Promise.resolve(false);
            }

            accionEnCurso = true;

            return postCita(parametros).then(function(data) {

                if (!(data && data.success)) {

                    accionEnCurso = false;

                    aviso(
                        'No se pudo completar',
                        (data && data.error) ? data.error : 'Ocurrió un error inesperado.',
                        'error'
                    );

                    return false;
                }

                const mensaje = (typeof mensajeExito === 'function') ?
                    mensajeExito(data) :
                    mensajeExito;

                if (detallado) {
                    aviso('Listo', mensaje, 'success');
                } else {
                    toast(mensaje);
                }

                return refrescarDatos().then(function() {
                    accionEnCurso = false;
                    return true;
                });
            });
        }

        /* ------------------------------------------------------------
           ACCIONES DE LA CITA
        ------------------------------------------------------------ */

        // Confirmación del doctor ("voy a atender el turno")
        function pasoConfirmar(id) {

            const c = citas[id];

            if (!c || typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '¿Confirma que atenderá este turno?',
                html: '<p>Cita del <strong>' + escaparHtml(c.fecha) + '</strong>, ' +
                    escaparHtml(c.horario) + ', con ' + escaparHtml(c.paciente) + '.</p>' +
                    '<div style="background:#fff8e1;border:1px solid #ffe08a;color:#7a5b00;border-radius:10px;padding:10px 12px;font-size:.85rem;text-align:left;margin-top:10px;">' +
                    '<i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                    '<strong>Esto es solo una confirmación.</strong> No registra que ya esté en el ' +
                    'consultorio: la asistencia se registra el día del turno, desde unos minutos antes, ' +
                    'con el botón «Marcar mi asistencia».</div>',
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: 'Sí, asistiré',
                denyButtonText: 'No podré asistir',
                cancelButtonText: 'Volver'
            }).then(function(r) {

                if (r.isConfirmed) {
                    enviarCita({
                            action: 'confirmar',
                            id_agenda_turno: id,
                            respuesta: 1
                        },
                        'Su confirmación quedó registrada.'
                    );
                } else if (r.isDenied) {
                    enviarCita({
                            action: 'confirmar',
                            id_agenda_turno: id,
                            respuesta: 0
                        },
                        'Se avisó al paciente que usted no podrá asistir.'
                    );
                }
            });
        }

        // Asistencia: parte = 'doctor' (la suya) o 'paciente' (cuando no hizo su check)
        function pasoAsistencia(id, parte) {

            const c = citas[id];

            if (!c || typeof Swal === 'undefined') {
                return;
            }

            if (parte === 'paciente') {

                Swal.fire({
                    title: 'Asistencia del paciente',
                    text: c.paciente + ' todavía no registró su asistencia. ¿Se presentó a la cita?',
                    icon: 'question',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Sí, está presente',
                    denyButtonText: 'No se presentó',
                    cancelButtonText: 'Volver'
                }).then(function(r) {

                    if (r.isConfirmed) {
                        enviarCita({
                                action: 'asistencia',
                                id_agenda_turno: id,
                                valor: 1,
                                parte: 'paciente'
                            },
                            'Se registró al paciente como presente.'
                        );
                    } else if (r.isDenied) {
                        enviarCita({
                                action: 'asistencia',
                                id_agenda_turno: id,
                                valor: 0,
                                parte: 'paciente'
                            },
                            'Se registró al paciente como ausente.'
                        );
                    }
                });

                return;
            }

            Swal.fire({
                title: '¿Registrar su asistencia?',
                html: '<p>Quedará registrado que usted está presente en esta cita.</p>' +
                    '<div style="background:#fff8e1;border:1px solid #ffe08a;color:#7a5b00;border-radius:10px;padding:10px 12px;font-size:.85rem;text-align:left;margin-top:10px;">' +
                    '<i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                    'Registre su asistencia solo cuando esté en el consultorio. ' +
                    'No reemplaza la confirmación del turno.</div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, estoy presente',
                cancelButtonText: 'Volver'
            }).then(function(r) {

                if (r.isConfirmed) {
                    enviarCita({
                            action: 'asistencia',
                            id_agenda_turno: id,
                            valor: 1
                        },
                        'Su asistencia quedó registrada.'
                    );
                }
            });
        }

        // Pendiente -> Activo
        function activarCita(id) {

            const c = citas[id];

            if (!c || typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '¿Activar este turno?',
                html: 'El turno de <strong>' + escaparHtml(c.paciente) + '</strong> del ' +
                    escaparHtml(c.fecha) + ' (' + escaparHtml(c.horario) +
                    ') pasará a Activo y se le avisará al paciente.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, activar',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (r.isConfirmed) {
                    enviarCita({
                            action: 'activar',
                            id_agenda_turno: id
                        },
                        'El turno quedó activo y se avisó al paciente.'
                    );
                }
            });
        }

        // Finalizar (requiere asistencia de ambos y ficha guardada)
        function finalizarCita(id) {

            const c = citas[id];

            if (!c || typeof Swal === 'undefined') {
                return;
            }

            if (!c.fichaLista) {
                aviso(
                    'Todavía no se puede finalizar',
                    'Se habilita cuando el paciente y usted registran su asistencia.',
                    'info'
                );
                return;
            }

            Swal.fire({
                title: '¿Finalizar esta cita?',
                text: 'La cita pasará a Finalizada. Debe tener la ficha médica guardada.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, finalizar',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (r.isConfirmed) {
                    enviarCita({
                            action: 'finalizar',
                            id_agenda_turno: id
                        },
                        'La cita quedó finalizada.'
                    );
                }
            });
        }

        // Cancelar una cita Activa (se reprograma) o rechazar un turno Pendiente
        function cancelarCita(id) {

            const c = citas[id];

            if (!c || typeof Swal === 'undefined') {
                return;
            }

            const esPendiente = c.estadoId === 2;

            const detalle = esPendiente ?
                'Se rechazará la solicitud y el turno volverá a quedar disponible. Se le avisará al paciente.' :
                'Se intentará reprogramar el turno en la fecha disponible más cercana y con un horario ' +
                'similar. Si no hay ninguno, se le avisará al paciente para que saque uno nuevo.';

            Swal.fire({
                title: esPendiente ? '¿Rechazar este turno?' : '¿Cancelar esta cita?',
                html: '<p>' + (esPendiente ? 'Turno' : 'Cita') + ' de <strong>' + escaparHtml(c.paciente) +
                    '</strong> del ' + escaparHtml(c.fecha) + ' (' + escaparHtml(c.horario) + ').</p>' +
                    '<p style="font-size:.9rem;color:#59697c;">' + escaparHtml(detalle) + '</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: esPendiente ? 'Sí, rechazar' : 'Sí, cancelar cita',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (!r.isConfirmed) {
                    return;
                }

                enviarCita({
                        action: 'cancelar',
                        id_agenda_turno: id
                    },
                    function(data) {

                        if (data.rechazado) {
                            return 'La solicitud fue rechazada y el turno quedó disponible.';
                        }

                        if (data.reprogramado) {
                            return 'La cita fue cancelada y el turno del paciente se reprogramó para el ' +
                                data.nueva_fecha + ' a las ' + data.nueva_hora + ' hs.';
                        }

                        return 'La cita fue cancelada. No había un turno similar disponible, ' +
                            'por lo que se avisó al paciente.';
                    },
                    true
                );
            });
        }

        /* ------------------------------------------------------------
           EVENTOS DE LOS BOTONES
        ------------------------------------------------------------ */
        document.addEventListener('click', function(e) {

            const ver = e.target.closest('.btn-ver-cita');
            if (ver) {
                abrirVerCita(ver.dataset.id);
                return;
            }

            const ficha = e.target.closest('.btn-ficha-cita');
            if (ficha) {
                abrirFicha(ficha.dataset.id);
                return;
            }

            const paso = e.target.closest('.btn-paso-cita');
            if (paso) {
                const tipo = paso.dataset.paso;

                if (tipo === 'confirmar') {
                    pasoConfirmar(paso.dataset.id);
                } else if (tipo === 'asistencia_paciente') {
                    pasoAsistencia(paso.dataset.id, 'paciente');
                } else {
                    pasoAsistencia(paso.dataset.id, 'doctor');
                }
                return;
            }

            const bloqueado = e.target.closest('.btn-paso-bloqueado');
            if (bloqueado) {
                aviso(
                    'Todavía no disponible',
                    bloqueado.dataset.mensaje || 'Este paso todavía no está disponible.',
                    'info'
                );
                return;
            }

            const act = e.target.closest('.btn-activar-cita');
            if (act) {
                activarCita(act.dataset.id);
                return;
            }

            const fin = e.target.closest('.btn-finalizar-cita');
            if (fin) {
                finalizarCita(fin.dataset.id);
                return;
            }

            const can = e.target.closest('.btn-cancelar-cita');
            if (can) {
                cancelarCita(can.dataset.id);
                return;
            }
        });

        // Desde el modal "Ver turno" se puede pasar a la ficha médica
        $('btnVerFicha').addEventListener('click', function() {

            const id = citaActualId;
            const c = citas[id];

            if (!c || typeof bootstrap === 'undefined') {
                return;
            }

            if (!c.fichaLista) {
                abrirFicha(id);
                return;
            }

            const modalEl = $('modalVerCita');

            modalEl.addEventListener('hidden.bs.modal', function abrir() {
                modalEl.removeEventListener('hidden.bs.modal', abrir);
                abrirFicha(id);
            });

            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        });

        // Guardar la ficha (la primera vez) o modificarla (con confirmación previa)
        $('btnGuardarFicha').addEventListener('click', function() {

            if (!fichaExiste || typeof Swal === 'undefined') {
                guardarFicha(false);
                return;
            }

            Swal.fire({
                title: '¿Modificar la ficha médica?',
                text: 'Se actualizarán los datos guardados de esta consulta.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, modificar',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (r.isConfirmed) {
                    guardarFicha(false);
                }
            });
        });

        // Finalizar desde la ficha: primero guarda la ficha y después finaliza
        $('btnFinalizarDesdeFicha').addEventListener('click', function() {

            const id = citaActualId;

            if (!id || typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '¿Finalizar esta cita?',
                text: 'Se guardará la ficha y la cita pasará a Finalizada.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, guardar y finalizar',
                cancelButtonText: 'Volver',
                reverseButtons: true
            }).then(function(r) {

                if (!r.isConfirmed) {
                    return;
                }

                guardarFicha(true).then(function(guardada) {

                    if (!guardada) {
                        return;
                    }

                    enviarCita({
                            action: 'finalizar',
                            id_agenda_turno: id
                        },
                        'La cita quedó finalizada.'
                    ).then(function(ok) {

                        if (ok && typeof bootstrap !== 'undefined') {

                            const panel = bootstrap.Offcanvas.getInstance($('offcanvasFichaMedica'));

                            if (panel) {
                                panel.hide();
                            }
                        }
                    });
                });
            });
        });

        $('btnGuardarAntecedentes').addEventListener('click', function() {
            aviso('Interfaz de ejemplo', 'Los antecedentes se guardarán en el perfil del paciente más adelante.', 'info');
        });

    })();
</script>