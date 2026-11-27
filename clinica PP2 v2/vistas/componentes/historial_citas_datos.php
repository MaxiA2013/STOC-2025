<?php
/* HISTORIAL DE CITAS (DOCTOR): DATOS Y LISTA DE CITAS (funciones php para el funcionamiento de la pag)
   Lo usan dos lugares, para que la lista se arme siempre igual:
     1) la vista historial_citas (al cargar la página)
     2) cita_controlador.php, acción "refrescar" (cada vez que se
        guarda o cambia algo, para actualizar la pantalla sin recargar) */

date_default_timezone_set('America/Argentina/Buenos_Aires');

require_once __DIR__ . "/../../modelos/doctor.php";
require_once __DIR__ . "/../../modelos/turno.php";
require_once __DIR__ . "/../../modelos/cita.php";
require_once __DIR__ . "/../../modelos/ficha_compartida.php";
require_once __DIR__ . "/../../config/citas.php";


/* Id del doctor que tiene la sesión iniciada (0 si no es doctor) */
function historialCitasIdDoctorSesion()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $doctorModel = new Doctor();

    $doctor = $doctorModel->obtenerPorUsuarioId((int)($_SESSION['id_usuario'] ?? 0));

    return $doctor ? (int)$doctor['id_doctor'] : 0;
}

/* Nombre del estado en minúsculas y sin tildes, para compararlo */
function historialCitasNormalizarEstado($texto)
{
    return strtr(
        mb_strtolower(trim((string)$texto)),
        ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']
    );
}

/* null => null, cualquier otro valor => entero */
function historialCitasEntero($valor)
{
    return $valor === null ? null : (int)$valor;
}

/* Pastilla de estado para el seguimiento (Pac. / Dr.) */
function historialCitasPill($etiqueta, $valor, $textos)
{
    if ($valor === null) {
        $clase = 'pend';
        $icono = 'bi-hourglass-split';
        $texto = $textos[2];
    } elseif ((int)$valor === 1) {
        $clase = 'si';
        $icono = 'bi-check-circle-fill';
        $texto = $textos[0];
    } else {
        $clase = 'no';
        $icono = 'bi-x-circle-fill';
        $texto = $textos[1];
    }

    return '<span class="seg-pill ' . $clase . '" title="' .
        htmlspecialchars($etiqueta . ': ' . $texto) . '"><i class="bi ' . $icono . '"></i>' .
        htmlspecialchars($etiqueta) . '</span>';
}


/* DATOS DEL DOCTOR: citas, eventos del calendario, contadores y pacientes */
function historialCitasDatos($idDoctor)
{
    $idDoctor = (int)$idDoctor;
    $hoyYmd = date('Y-m-d');
    $ahoraTs = time();

    $citaModel = new Cita();

    $turnosBD = $idDoctor > 0 ? $citaModel->listarCitasDoctor($idDoctor) : [];

    if (!is_array($turnosBD)) {
        $turnosBD = [];
    }

    $estilosEstado = [
        'activo'      => ['clase' => 'activo',     'color' => '#198754'],
        'confirmado'  => ['clase' => 'activo',     'color' => '#198754'],
        'pendiente'   => ['clase' => 'pendiente',  'color' => '#f0ad4e'],
        'cancelado'   => ['clase' => 'cancelado',  'color' => '#dc3545'],
        'no asistio'  => ['clase' => 'cancelado',  'color' => '#dc3545'],
        'no aprobado' => ['clase' => 'cancelado',  'color' => '#dc3545'],
        'finalizado'  => ['clase' => 'finalizado', 'color' => '#8999AE'],
        'asistio'     => ['clase' => 'finalizado', 'color' => '#8999AE'],
        'atendido'    => ['clase' => 'finalizado', 'color' => '#8999AE'],
        'realizado'   => ['clase' => 'finalizado', 'color' => '#8999AE'],
        'vencido'     => ['clase' => 'finalizado', 'color' => '#8999AE'],
    ];

    // Estados que corresponden a una cita ya cerrada (sección "Finalizadas")
    $estadosCerrados = ['finalizado', 'asistio', 'no asistio', 'atendido', 'realizado'];

    $meses = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'
    ];

    $citas = [];
    $eventos = [];
    $citasJs = [];

    $conteos = [
        'hoy'         => 0,
        'proximas'    => 0,
        'pendientes'  => 0,
        'finalizadas' => 0,
        'todos'       => 0,
    ];

    foreach ($turnosBD as $r) {

        $inicio = new DateTime($r['fecha_hora']);
        $minutos = max(1, (int)$r['minutos_turnos']);
        $fin = (clone $inicio)->modify("+{$minutos} minutes");

        $inicioTs = $inicio->getTimestamp();
        $finTs = $fin->getTimestamp();

        $estadoTexto = trim($r['tipo_estado'] ?? 'Pendiente');
        $estadoNorm = historialCitasNormalizarEstado($estadoTexto);

        $estilo = $estilosEstado[$estadoNorm]
            ?? ['clase' => 'pendiente', 'color' => '#007DC6'];

        $nombreCompleto = trim(($r['paciente_nombre'] ?? '') . ' ' . ($r['paciente_apellido'] ?? ''));

        $iniciales = mb_strtoupper(
            mb_substr($r['paciente_nombre'] ?? '', 0, 1) .
                mb_substr($r['paciente_apellido'] ?? '', 0, 1)
        );

        $conObra = !empty($r['con_obra_social']);
        $cobertura = $conObra ? (($r['nombre_obra_social'] ?? '') ?: 'Obra social') : 'Particular';

        $dni = $r['paciente_dni'] ?? '';
        $telefono = $r['paciente_telefono'] ?? '';
        $motivo = $r['razon'] ?? '';

        $estadoId = (int)$r['estados_id_estados'];

        $confPac = historialCitasEntero($r['confirmacion_paciente'] ?? null);
        $confDoc = historialCitasEntero($r['confirmacion_doctor'] ?? null);
        $asisPac = historialCitasEntero($r['asistencia_paciente'] ?? null);
        $asisDoc = historialCitasEntero($r['asistencia_doctor'] ?? null);

        $esHoy = $inicio->format('Y-m-d') === $hoyYmd;
        $esCerrada = in_array($estadoNorm, $estadosCerrados, true);
        $yaTermino = $finTs <= $ahoraTs;

        $enCurso = $esHoy && $estadoId === 1;
        $fichaLista = ($asisPac === 1 && $asisDoc === 1);

        // CONFIRMACIÓN del doctor ("voy a atender el turno")
        // Se habilita desde HORAS_ANTICIPACION_CONFIRMACION horas antes y
        // mientras la cita siga abierta.
        $confirmacionDesde = $inicioTs - (HORAS_ANTICIPACION_CONFIRMACION * 3600);
        $ventanaConfirmacion = $estadoId === 1 && !$yaTermino && $ahoraTs >= $confirmacionDesde;
        $puedeConfirmar = $ventanaConfirmacion && $confDoc !== 1;

        // ASISTENCIA (presencia) del doctor: recién después de confirmar 
        $presenciaDesde = $inicioTs - (MINUTOS_ANTICIPACION_ASISTENCIA * 60);
        $mostrarMiAsistencia = $enCurso && $asisDoc === null;
        $bloqueoMiAsistencia = '';

        if ($mostrarMiAsistencia) {

            if ($confDoc === 0) {
                $bloqueoMiAsistencia = 'Indicó que no podrá asistir. Confirme su asistencia para poder registrarla.';
            } elseif ($confDoc === null) {
                $bloqueoMiAsistencia = 'Primero confirme su asistencia al turno.';
            } elseif ($ahoraTs < $presenciaDesde) {
                $bloqueoMiAsistencia = 'Se habilita a las ' . date('H:i', $presenciaDesde) . '.';
            }
        }

        // El doctor puede registrar al paciente si este no hizo su propio check
        $mostrarAsistPaciente = $enCurso && $asisPac === null;

        $mostrarSeg = $enCurso || $esCerrada || $ventanaConfirmacion;

        // Una cita "No asistió" marcada automáticamente pero con ambas asistencias
        // registradas todavía se puede finalizar
        $puedeFinalizar = $estadoId === 1 || ($estadoNorm === 'no asistio' && $fichaLista);
        $puedeActivar = $estadoId === 2 && !$yaTermino;
        $mostrarFicha = $estadoId === 1 || ($esCerrada && $fichaLista);
        $puedeCancelar = in_array($estadoId, [1, 2], true) && $asisPac === null && $asisDoc === null;

        // Sección de la lista a la que pertenece la cita
        if ($esCerrada) {
            $grupo = 'finalizadas';
        } elseif ($estadoId === 2) {
            $grupo = 'pendientes';
        } elseif ($estadoId === 1 && ($esHoy || $fichaLista)) {
            $grupo = 'hoy';   // incluye citas de días anteriores con ambas asistencias que faltan finalizar
        } elseif ($estadoId === 1 && $inicioTs > $ahoraTs) {
            $grupo = 'proximas';
        } else {
            $grupo = 'otras';   // canceladas o activas ya vencidas: solo aparecen en "Todas"
        }

        $conteos['todos']++;

        if (isset($conteos[$grupo])) {
            $conteos[$grupo]++;
        }

        $id = (int)$r['id_agenda_turno'];

        $citas[] = [
            'id'        => $id,
            'ts'        => $inicioTs,
            'hora'      => $inicio->format('H:i'),
            'dia'       => $inicio->format('d') . ' ' . $meses[(int)$inicio->format('n')],
            'grupo'     => $grupo,
            'paciente'  => $nombreCompleto,
            'iniciales' => $iniciales,
            'minutos'   => $minutos,
            'cobertura' => $cobertura,
            'estado'    => $estadoTexto,
            'clase'     => $estilo['clase'],
            'estadoId'  => $estadoId,
            'confPac'   => $confPac,
            'confDoc'   => $confDoc,
            'asisPac'   => $asisPac,
            'asisDoc'   => $asisDoc,
            'fichaLista' => $fichaLista,
            'mostrarSeg' => $mostrarSeg,
            'puedeConfirmar'      => $puedeConfirmar,
            'mostrarMiAsistencia' => $mostrarMiAsistencia,
            'bloqueoMiAsistencia' => $bloqueoMiAsistencia,
            'mostrarAsistPaciente' => $mostrarAsistPaciente,
            'puedeActivar'   => $puedeActivar,
            'puedeFinalizar' => $puedeFinalizar,
            'mostrarFicha'   => $mostrarFicha,
            'puedeCancelar'  => $puedeCancelar,
        ];

        $eventos[] = [
            'id'              => (string)$id,
            'title'           => $nombreCompleto,
            'start'           => $inicio->format('Y-m-d\TH:i:s'),
            'end'             => $fin->format('Y-m-d\TH:i:s'),
            'backgroundColor' => $estilo['color'],
            'borderColor'     => $estilo['color'],
            'textColor'       => '#ffffff',
        ];

        // Datos que consumen el modal "Ver turno" y el offcanvas de ficha médica
        $citasJs[$id] = [
            'paciente'  => $nombreCompleto,
            'iniciales' => $iniciales,
            'dni'       => $dni,
            'telefono'  => $telefono,
            'cobertura' => $cobertura,
            'motivo'    => $motivo,
            'fecha'     => $inicio->format('d/m/Y'),
            'horario'   => $inicio->format('H:i') . ' - ' . $fin->format('H:i') . ' hs',
            'duracion'  => $minutos . ' minutos',
            'estado'    => $estadoTexto,
            'estadoId'  => $estadoId,
            'confPac'   => $confPac,
            'confDoc'   => $confDoc,
            'asisPac'   => $asisPac,
            'asisDoc'   => $asisDoc,
            'fichaLista' => $fichaLista,
            'puedeFinalizar' => $puedeFinalizar,
        ];
    }

    // Pacientes para el buscador: todos los del doctor y su próxima cita 
    $pacientes = [];

    $turnoModel = new Turno();

    $listaPacientes = $idDoctor > 0 ? $turnoModel->obtenerPacientesDoctor($idDoctor) : [];

    if (!is_array($listaPacientes)) {
        $listaPacientes = [];
    }

    foreach ($listaPacientes as $p) {

        $pid = (int)$p['id_paciente'];

        $pacientes[$pid] = [
            'id'        => $pid,
            'nombre'    => trim($p['nombre'] . ' ' . $p['apellido']),
            'iniciales' => mb_strtoupper(mb_substr($p['nombre'], 0, 1) . mb_substr($p['apellido'], 0, 1)),
            'dni'       => '',
            'telefono'  => '',
            'cobertura' => '',
            'cantidad'  => (int)$p['cantidad_turnos'],
            'proxima'   => null,
        ];
    }

    foreach ($turnosBD as $r) {

        $pid = (int)$r['id_paciente'];

        if (!isset($pacientes[$pid])) {
            continue;
        }

        $inicio = new DateTime($r['fecha_hora']);
        $estadoId = (int)$r['estados_id_estados'];

        if (
            $inicio->getTimestamp() >= $ahoraTs &&
            in_array($estadoId, [1, 2], true) &&
            $pacientes[$pid]['proxima'] === null
        ) {
            $pacientes[$pid]['proxima'] = [
                'id'    => (int)$r['id_agenda_turno'],
                'fecha' => $inicio->format('Y-m-d'),
                'texto' => $inicio->format('d/m') . ' · ' . $inicio->format('H:i'),
            ];
        }
    }

    return [
        'citas'     => $citas,
        'eventos'   => $eventos,
        'citasJs'   => $citasJs,
        'conteos'   => $conteos,
        'pacientes' => array_values($pacientes),
    ];
}


/* LISTA DE CITAS (HTML de las tarjetas de la columna derecha) */
function historialCitasRenderLista($citas)
{
    // Explicación breve de la diferencia entre confirmar y registrar la asistencia
    $ayudaAsistencia =
        'Confirmar: avisa que atenderá el turno (se habilita desde ' . HORAS_ANTICIPACION_CONFIRMACION .
        ' h antes). Asistencia: registra que ya está en el consultorio (desde ' . MINUTOS_ANTICIPACION_ASISTENCIA .
        ' min antes del turno). Son dos pasos distintos.';

    ob_start();

    foreach ($citas as $c) {
        ?>
        <div class="cita-item estado-<?= $c['clase'] ?>"
            data-id="<?= (int)$c['id'] ?>"
            data-grupo="<?= $c['grupo'] ?>"
            data-ts="<?= (int)$c['ts'] ?>">

            <div class="cita-top">

                <div class="cita-hora">
                    <?= htmlspecialchars($c['hora']) ?>
                    <small><?= htmlspecialchars($c['dia']) ?></small>
                </div>

                <div class="cita-avatar">
                    <?= htmlspecialchars($c['iniciales']) ?>
                </div>

                <div class="cita-info">
                    <div class="cita-paciente">
                        <?= htmlspecialchars($c['paciente']) ?>
                    </div>
                    <div class="cita-detalle">
                        <?= (int)$c['minutos'] ?> min · <?= htmlspecialchars($c['cobertura']) ?>
                    </div>
                </div>

            </div>

            <div class="mt-2">
                <span class="estado-turno estado-<?= $c['clase'] ?>">
                    <?= htmlspecialchars($c['estado']) ?>
                </span>
            </div>

            <?php if ($c['mostrarSeg']): ?>
                <div class="cita-seguimiento">

                    <div class="seg-fila">
                        <span class="seg-titulo">Confirmación</span>
                        <span class="seg-grupo">
                            <?= historialCitasPill('Pac.', $c['confPac'], ['Confirmó', 'No asistirá', 'Sin respuesta']) ?>
                            <?= historialCitasPill('Dr.', $c['confDoc'], ['Confirmado', 'No asistirá', 'Pendiente']) ?>
                        </span>
                    </div>

                    <div class="seg-fila">
                        <span class="seg-titulo">Asistencia</span>
                        <span class="seg-grupo">
                            <?= historialCitasPill('Pac.', $c['asisPac'], ['Presente', 'Ausente', 'Sin registrar']) ?>
                            <?= historialCitasPill('Dr.', $c['asisDoc'], ['Presente', 'Ausente', 'Sin registrar']) ?>
                        </span>
                    </div>

                </div>
            <?php endif; ?>

            <?php if ($c['puedeConfirmar'] || $c['mostrarMiAsistencia'] || $c['mostrarAsistPaciente']): ?>
                <div class="cita-paso">

                    <?php if ($c['puedeConfirmar']): ?>
                        <button type="button" class="btn-paso btn-paso-cita"
                            data-paso="confirmar" data-id="<?= (int)$c['id'] ?>">
                            Confirmar mi asistencia
                        </button>
                    <?php endif; ?>

                    <?php if ($c['mostrarMiAsistencia']): ?>

                        <?php if ($c['bloqueoMiAsistencia'] !== ''): ?>
                            <button type="button" class="btn-paso principal bloqueado btn-paso-bloqueado"
                                data-mensaje="<?= htmlspecialchars($c['bloqueoMiAsistencia']) ?>"
                                title="<?= htmlspecialchars($c['bloqueoMiAsistencia']) ?>">
                                <i class="bi bi-lock"></i> Marcar mi asistencia
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-paso principal btn-paso-cita"
                                data-paso="asistencia" data-id="<?= (int)$c['id'] ?>">
                                Marcar mi asistencia
                            </button>
                        <?php endif; ?>

                    <?php endif; ?>

                    <?php if ($c['puedeConfirmar'] || $c['mostrarMiAsistencia']): ?>
                        <span class="aviso-asistencia" data-bs-toggle="tooltip" data-bs-placement="top"
                            title="<?= htmlspecialchars($ayudaAsistencia) ?>">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </span>
                    <?php endif; ?>

                    <?php if ($c['mostrarAsistPaciente']): ?>
                        <button type="button" class="btn-paso ancho btn-paso-cita"
                            data-paso="asistencia_paciente" data-id="<?= (int)$c['id'] ?>">
                            Registrar asistencia del paciente
                        </button>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <div class="cita-acciones">

                <button type="button" class="btn-accion ver btn-ver-cita"
                    data-id="<?= (int)$c['id'] ?>" title="Ver turno">
                    <i class="bi bi-eye"></i> Ver
                </button>

                <?php if ($c['puedeActivar']): ?>
                    <button type="button" class="btn-accion activar btn-activar-cita"
                        data-id="<?= (int)$c['id'] ?>" title="Activar turno">
                        <i class="bi bi-check-lg"></i> Activar
                    </button>
                <?php endif; ?>

                <?php if ($c['mostrarFicha']): ?>
                    <button type="button"
                        class="btn-accion ficha btn-ficha-cita<?= $c['fichaLista'] ? '' : ' bloqueado' ?>"
                        data-id="<?= (int)$c['id'] ?>"
                        title="<?= $c['fichaLista'] ? 'Ficha médica' : 'Se habilita cuando el paciente y usted registran su asistencia' ?>"
                        <?= $c['fichaLista'] ? '' : 'aria-disabled="true"' ?>>
                        <i class="bi <?= $c['fichaLista'] ? 'bi-file-earmark-medical' : 'bi-lock' ?>"></i> Ficha
                    </button>
                <?php endif; ?>

                <?php if ($c['puedeFinalizar']): ?>
                    <button type="button"
                        class="btn-accion finalizar btn-finalizar-cita<?= $c['fichaLista'] ? '' : ' bloqueado' ?>"
                        data-id="<?= (int)$c['id'] ?>"
                        title="<?= $c['fichaLista'] ? 'Finalizar cita' : 'Se habilita cuando el paciente y usted registran su asistencia' ?>"
                        <?= $c['fichaLista'] ? '' : 'aria-disabled="true"' ?>>
                        <i class="bi <?= $c['fichaLista'] ? 'bi-check2-circle' : 'bi-lock' ?>"></i>
                    </button>
                <?php endif; ?>

                <?php if ($c['puedeCancelar']): ?>
                    <button type="button" class="btn-accion cancelar btn-cancelar-cita"
                        data-id="<?= (int)$c['id'] ?>"
                        title="<?= $c['estadoId'] === 2 ? 'Rechazar turno' : 'Cancelar cita' ?>">
                        <i class="bi bi-x-circle"></i>
                    </button>
                <?php endif; ?>

            </div>

        </div>
        <?php
    }

    return ob_get_clean();
}


/* FICHAS COMPARTIDAS: cantidad de recibidas y cuántas todavía no se abrieron
   (para el contador de la pestaña "Compartidos") */
function historialCompartidosResumen($idDoctor)
{
    $idDoctor = (int)$idDoctor;

    if ($idDoctor <= 0) {
        return ['recibidas' => 0, 'no_vistas' => 0];
    }

    $modelo = new FichaCompartida();

    return $modelo->resumenRecibidas($idDoctor);
}