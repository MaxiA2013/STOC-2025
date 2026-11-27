<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('America/Argentina/Buenos_Aires');

require_once "../../modelos/conexion.php";
require_once "../../modelos/turno.php";
require_once "../../modelos/paciente.php";
require_once "../../modelos/doctor.php";
require_once "../../modelos/confirmacion.php";
require_once "../../modelos/cita.php";
require_once "../../modelos/ficha_medica.php";
require_once "../../modelos/signos_vitales.php";
require_once "../../modelos/agenda_turno.php";
require_once "../../modelos/actualizador_turnos.php";
require_once "../../modelos/notificacion.php";
require_once __DIR__ . "/../../vistas/componentes/historial_citas_datos.php";

// Reglas de tiempo (HORAS_ANTICIPACION_CONFIRMACION, MINUTOS_ANTICIPACION_ASISTENCIA y MINUTOS_LIMITE_CAMBIO_CONFIRMACION)
require_once "../../config/citas.php";

// Páginas a las que llevan las notificaciones (ajustar al nombre real de cada página)
const URL_NOTIF_PACIENTE = 'index.php?page=miperfil_paciente';
const URL_NOTIF_DOCTOR   = 'index.php?page=historial_citas';

/* FUNCIONES AUXILIARES */

/* Responde con un error en formato JSON y corta la ejecución */
function fallar($error)
{
    echo json_encode([
        "success" => false,
        "error" => $error
    ]);
    exit();
}

/* Datos de la sesión del usuario: para el registro de historial */
function usuarioActual()
{
    return [
        'id'     => $_SESSION['id_usuario'] ?? null,
        'nombre' => $_SESSION['nombre_usuario'] ?? 'Sistema',
        'perfil' => $_SESSION['nombre_perfil'] ?? null
    ];
}

/* Paciente asociado al usuario logueado (o null) */
function pacienteSesion()
{
    try {

        $idUsuario = intval($_SESSION['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            return null;
        }

        $pacienteModel = new Paciente();

        return $pacienteModel->obtenerPorUsuario($idUsuario);
    } catch (\Throwable $e) {

        error_log('Error al obtener paciente de sesión: ' . $e->getMessage());

        return null;
    }
}

/* Doctor asociado al usuario logueado (o null) */
function doctorSesion()
{
    try {

        $idUsuario = intval($_SESSION['id_usuario'] ?? 0);

        if ($idUsuario <= 0) {
            return null;
        }

        $doctorModel = new Doctor();

        return $doctorModel->obtenerPorUsuarioId($idUsuario);
    } catch (\Throwable $e) {

        error_log('Error al obtener doctor de sesión: ' . $e->getMessage());

        return null;
    }
}

/* Rol del usuario logueado respecto de ESTE turno:
 * 'paciente' si es el paciente del turno, 'doctor' si es su doctor,
 * null si no tiene relación con el turno. */
function rolEnTurno($ctx)
{
    $paciente = pacienteSesion();

    if (
        $paciente &&
        intval($paciente['id_paciente']) === intval($ctx['paciente_id_paciente'])
    ) {
        return 'paciente';
    }

    $doctor = doctorSesion();

    if (
        $doctor &&
        intval($doctor['id_doctor']) === intval($ctx['doctor_id_doctor'])
    ) {
        return 'doctor';
    }

    return null;
}

/* El turno debe estar Activo (estado 1) y ser de hoy */
function validarTurnoActivoDeHoy($ctx)
{
    if (intval($ctx['estados_id_estados']) !== 1) {
        fallar("Solo los turnos Activos admiten esta acción.");
    }

    if (date('Y-m-d', strtotime($ctx['fecha_hora'])) !== date('Y-m-d')) {
        fallar("Esta acción solo está disponible el día del turno.");
    }
}

/* El turno debe estar Activo (estado 1) */
function validarTurnoActivo($ctx)
{
    if (intval($ctx['estados_id_estados']) !== 1) {
        fallar("Solo los turnos Activos admiten esta acción.");
    }
}

/* La confirmación se habilita desde HORAS_ANTICIPACION_CONFIRMACION horas antes del turno.
 * - Paciente: puede confirmar hasta que comienza el turno.
 * - Doctor:   puede confirmar mientras la cita siga abierta. */
function validarVentanaConfirmacion($ctx, $esPaciente)
{
    $inicio = strtotime($ctx['fecha_hora']);
    $desde = $inicio - (HORAS_ANTICIPACION_CONFIRMACION * 3600);

    if (time() < $desde) {
        fallar(
            "Todavía no se puede confirmar. Se habilita desde el " .
            date('d/m', $desde) . " a las " . date('H:i', $desde) . "."
        );
    }

    if ($esPaciente && time() >= $inicio) {
        fallar(
            "La confirmación cerró cuando comenzó el turno. Si ya estás en el consultorio, " .
            "avisale al doctor para que registre tu asistencia."
        );
    }
}

/* La asistencia se registra a partir de unos minutos antes del turno */
function validarVentanaAsistencia($ctx)
{
    $desde = strtotime($ctx['fecha_hora']) - (MINUTOS_ANTICIPACION_ASISTENCIA * 60);

    if (time() < $desde) {
        fallar(
            "Todavía no se puede registrar la asistencia. Se habilita desde las " .
            date('H:i', $desde) . "."
        );
    }
}

function aEntero($valor)
{
    return $valor === null ? null : intval($valor);
}

function textoConfirmacion($valor)
{
    if ($valor === null) {
        return 'Sin respuesta';
    }

    return intval($valor) === 1 ? 'Confirmó' : 'No asistirá';
}

function textoAsistencia($valor)
{
    if ($valor === null) {
        return 'Sin registrar';
    }

    return intval($valor) === 1 ? 'Presente' : 'Ausente';
}

/* Registra el cambio en el historial del turno sin romper el flujo si falla */
function registrarHistorialSeguro($id_turno, $campo, $anterior, $nuevo, $detalle = null, $accion = 'modificado')
{
    try {

        $turno = new Turno();

        $turno->registrarHistorial(
            $id_turno,
            usuarioActual(),
            $accion,
            $campo,
            $anterior,
            $nuevo,
            $detalle
        );
    } catch (\Throwable $e) {

        error_log('Error al registrar historial: ' . $e->getMessage());
    }
}

/* Notifica a un usuario sin romper el flujo si falla */
function notificarUsuario($usuario_id, $titulo, $mensaje, $tipo, $url)
{
    try {

        if (intval($usuario_id) <= 0) {
            return;
        }

        $notificacion = new Notificacion();

        $notificacion->crearYNotificar(
            $usuario_id,
            $titulo,
            $mensaje,
            $tipo,
            $url
        );
    } catch (\Throwable $e) {

        error_log('Error al notificar: ' . $e->getMessage());
    }
}


/* La ficha médica se habilita cuando paciente y doctor marcaron "presente" */
function citaConAmbasAsistencias($cita)
{
    return $cita
        && $cita['asistencia_paciente'] !== null
        && $cita['asistencia_doctor'] !== null
        && intval($cita['asistencia_paciente']) === 1
        && intval($cita['asistencia_doctor']) === 1;
}

/* Devuelve la cita del turno si la ficha está habilitada; si no, corta con un error */
function citaConFichaHabilitada($id_agenda_turno)
{
    $citaModel = new Cita();

    $cita = $citaModel->obtenerPorAgendaTurno($id_agenda_turno);

    if (!citaConAmbasAsistencias($cita)) {
        fallar("La ficha se habilita cuando el paciente y el doctor registran su asistencia.");
    }

    return $cita;
}

/* Solo el doctor del turno puede continuar */
function requerirDoctorDelTurno($ctx)
{
    if (rolEnTurno($ctx) !== 'doctor') {
        fallar("Solo el doctor del turno puede realizar esta acción.");
    }
}

/* Texto opcional con largo máximo: devuelve el texto sin espacios sobrantes */
function textoOpcional($valor, $max, $etiqueta)
{
    $valor = trim((string) $valor);

    if (mb_strlen($valor) > $max) {
        fallar($etiqueta . " no puede superar los " . $max . " caracteres.");
    }

    return $valor;
}

/* Número opcional dentro de un rango (acepta coma o punto).
 * Devuelve '' si está vacío. */
function numeroOpcional($valor, $min, $max, $etiqueta, $decimales = 0)
{
    $valor = str_replace(',', '.', trim((string) $valor));

    if ($valor === '') {
        return '';
    }

    if (!is_numeric($valor)) {
        fallar($etiqueta . " debe ser un número.");
    }

    $numero = (float) $valor;

    if ($numero < $min || $numero > $max) {
        fallar($etiqueta . " debe estar entre " . $min . " y " . $max . ".");
    }

    if ($decimales > 0) {
        return rtrim(rtrim(number_format($numero, $decimales, '.', ''), '0'), '.');
    }

    return (string) intval(round($numero));
}


/* ==========================================================
   ACCIONES
========================================================== */

$action = $_POST["action"] ?? $_GET["action"] ?? null;

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fallar("Método no permitido.");
    }

    switch ($action) {

        // ==========================================================
        // CONFIRMAR ASISTENCIA (día del turno)
        //
        // Paciente: responde su propia confirmación.
        // Doctor:   responde la suya.
        // La fila de "confirmacion" la crea el aviso diario
        // (enviar_confirmaciones.php).
        // ==========================================================
        case "confirmar":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);
            $respuesta = intval($_POST["respuesta"] ?? -1);

            if ($id_agenda_turno <= 0 || !in_array($respuesta, [0, 1], true)) {
                fallar("Parámetros inválidos.");
            }

            $citaModel = new Cita();

            $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

            if (!$ctx) {
                fallar("El turno asignado no existe.");
            }

            $rol = rolEnTurno($ctx);

            if ($rol === null) {
                fallar("No tenés permiso para responder sobre este turno.");
            }

            validarTurnoActivo($ctx);
            validarVentanaConfirmacion($ctx, $rol === 'paciente');

            $confModel = new Confirmacion();

            $conf = $confModel->obtenerPorAgendaTurno($id_agenda_turno);

            // La fila se crea al momento si el aviso automático todavía no la creó
            if (!$conf) {

                $confModel->crearParaAgendaTurno($id_agenda_turno);

                $conf = $confModel->obtenerPorAgendaTurno($id_agenda_turno);
            }

            if (!$conf) {
                fallar("No se pudo registrar la confirmación del turno.");
            }

            $esPaciente = ($rol === 'paciente');

            $campo = $esPaciente
                ? 'confirmacion_paciente'
                : 'confirmacion_doctor';

            $anterior = $conf[$campo];

            // El paciente puede cambiar una respuesta ya dada hasta cierta hora antes del turno
            if ($esPaciente && $anterior !== null) {

                $limiteCambio = strtotime($ctx['fecha_hora'])
                    - (MINUTOS_LIMITE_CAMBIO_CONFIRMACION * 60);

                if (time() > $limiteCambio) {
                    fallar(
                        "Ya no se puede cambiar la respuesta. El límite era a las " .
                        date('H:i', $limiteCambio) . "."
                    );
                }
            }

            $resultado = $confModel->actualizarConfirmacion(
                $conf['id_confirmacion'],
                $esPaciente,
                $respuesta
            );

            if ($resultado === false) {
                fallar("No se pudo registrar la respuesta.");
            }

            registrarHistorialSeguro(
                $ctx['id_turnos'],
                $campo,
                textoConfirmacion($anterior),
                textoConfirmacion($respuesta),
                $esPaciente
                    ? 'Respuesta del paciente al aviso del día.'
                    : 'Respuesta del doctor al aviso del día.'
            );

            // Si alguien indica que no asistirá, se avisa a la otra parte
            if ($respuesta === 0) {

                $hora = date('H:i', strtotime($ctx['fecha_hora']));

                if ($esPaciente) {

                    notificarUsuario(
                        $ctx['doctor_usuario_id'],
                        'Un paciente no asistirá',
                        trim($ctx['paciente_nombre'] . ' ' . $ctx['paciente_apellido']) .
                            ' indicó que no asistirá a la cita de las ' . $hora . '.',
                        'confirmacion_turno',
                        URL_NOTIF_DOCTOR
                    );
                } else {

                    notificarUsuario(
                        $ctx['paciente_usuario_id'],
                        'Tu doctor no podrá asistir',
                        'El Dr. ' . trim($ctx['doctor_apellido']) .
                            ' indicó que no podrá asistir a la cita de las ' . $hora . '.',
                        'confirmacion_turno',
                        URL_NOTIF_PACIENTE
                    );
                }
            }

            $confActual = $confModel->obtenerPorId($conf['id_confirmacion']);

            echo json_encode([
                "success" => true,
                "confirmacion_paciente" => aEntero($confActual['confirmacion_paciente']),
                "confirmacion_doctor"   => aEntero($confActual['confirmacion_doctor'])
            ]);

            exit();


        // ==========================================================
        // REGISTRAR ASISTENCIA (check a la hora de la cita)
        //
        // Paciente: marca su propia asistencia.
        // Doctor:   marca la suya, o la del paciente cuando este no
        //           hizo el check (parte = paciente).
        // Cuando ambas son "presente", la ficha médica queda habilitada.
        // ==========================================================
        case "asistencia":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);
            $valor = intval($_POST["valor"] ?? -1);
            $parte = $_POST["parte"] ?? '';

            if ($id_agenda_turno <= 0 || !in_array($valor, [0, 1], true)) {
                fallar("Parámetros inválidos.");
            }

            $citaModel = new Cita();

            $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

            if (!$ctx) {
                fallar("El turno asignado no existe.");
            }

            $rol = rolEnTurno($ctx);

            if ($rol === null) {
                fallar("No tenés permiso para registrar la asistencia de este turno.");
            }

            validarTurnoActivoDeHoy($ctx);
            validarVentanaAsistencia($ctx);

            // A quién corresponde la asistencia que se está registrando
            if ($rol === 'paciente') {

                $esPaciente = true;
                $porDoctor = false;
            } else {

                $esPaciente = ($parte === 'paciente');
                $porDoctor = $esPaciente;
            }

            // Cada parte debe confirmar su asistencia ANTES de registrar su presencia.
            // (El doctor sí puede registrar al paciente aunque este no haya confirmado.)
            if (!$porDoctor) {

                $confModelAsistencia = new Confirmacion();

                $confAsistencia = $confModelAsistencia->obtenerPorAgendaTurno($id_agenda_turno);

                $campoConfirmacion = $esPaciente
                    ? 'confirmacion_paciente'
                    : 'confirmacion_doctor';

                $respuestaConfirmacion = $confAsistencia ? $confAsistencia[$campoConfirmacion] : null;

                if ($respuestaConfirmacion === null) {
                    fallar("Primero tenés que confirmar tu asistencia al turno.");
                }

                if (intval($respuestaConfirmacion) !== 1) {
                    fallar("Indicaste que no vas a asistir. Cambiá tu respuesta para poder registrar tu asistencia.");
                }
            }

            $cita = $citaModel->obtenerOCrearPorAgendaTurno($id_agenda_turno);

            if (!$cita) {
                fallar("No se pudo abrir la cita.");
            }

            // El doctor solo marca al paciente si este no hizo su propio check
            if (
                $porDoctor &&
                $cita['asistencia_paciente'] !== null &&
                intval($cita['asistencia_paciente_por_doctor']) !== 1
            ) {
                fallar("El paciente ya registró su propia asistencia.");
            }

            $campo = $esPaciente
                ? 'asistencia_paciente'
                : 'asistencia_doctor';

            $anterior = $cita[$campo];

            $resultado = $citaModel->registrarAsistencia(
                $cita['id_cita'],
                $esPaciente,
                $valor,
                $porDoctor
            );

            if ($resultado === false) {
                fallar("No se pudo registrar la asistencia.");
            }

            registrarHistorialSeguro(
                $ctx['id_turnos'],
                $campo,
                textoAsistencia($anterior),
                textoAsistencia($valor),
                $porDoctor
                    ? 'Asistencia del paciente marcada por el doctor.'
                    : 'Asistencia registrada por la propia parte.'
            );

            // Aviso a la otra parte cuando alguien registra presencia
            if ($valor === 1) {

                $hora = date('H:i', strtotime($ctx['fecha_hora']));

                if ($esPaciente && !$porDoctor) {

                    notificarUsuario(
                        $ctx['doctor_usuario_id'],
                        'Paciente presente',
                        trim($ctx['paciente_nombre'] . ' ' . $ctx['paciente_apellido']) .
                            ' registró su asistencia a la cita de las ' . $hora . '.',
                        'asistencia_turno',
                        URL_NOTIF_DOCTOR
                    );
                } elseif ($porDoctor) {

                    notificarUsuario(
                        $ctx['paciente_usuario_id'],
                        'Asistencia registrada',
                        'El Dr. ' . trim($ctx['doctor_apellido']) .
                            ' registró tu asistencia a la cita de las ' . $hora . '.',
                        'asistencia_turno',
                        URL_NOTIF_PACIENTE
                    );
                } else {

                    notificarUsuario(
                        $ctx['paciente_usuario_id'],
                        'Tu doctor ya está en la consulta',
                        'El Dr. ' . trim($ctx['doctor_apellido']) .
                            ' registró su asistencia a la cita de las ' . $hora . '.',
                        'asistencia_turno',
                        URL_NOTIF_PACIENTE
                    );
                }
            }

            $citaActual = $citaModel->obtenerPorId($cita['id_cita']);

            $asistePaciente = aEntero($citaActual['asistencia_paciente']);
            $asisteDoctor = aEntero($citaActual['asistencia_doctor']);

            echo json_encode([
                "success" => true,
                "id_cita" => intval($citaActual['id_cita']),
                "asistencia_paciente" => $asistePaciente,
                "asistencia_doctor" => $asisteDoctor,
                "asistencia_paciente_por_doctor" => intval($citaActual['asistencia_paciente_por_doctor']),
                "ficha_habilitada" => ($asistePaciente === 1 && $asisteDoctor === 1)
            ]);

            exit();


        // ==========================================================
        // FINALIZAR CITA (solo el doctor del turno)
        //
        // Requisitos: la cita está Activa, ambos marcaron presente y la
        // ficha médica ya fue guardada. El turno pasa a "Finalizado".
        // ==========================================================
        case "finalizar":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);

            if ($id_agenda_turno <= 0) {
                fallar("Parámetros inválidos.");
            }

            $citaModel = new Cita();

            $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

            if (!$ctx) {
                fallar("El turno asignado no existe.");
            }

            requerirDoctorDelTurno($ctx);

            $estadoFinalizado = $citaModel->obtenerIdEstadoPorNombre('Finalizado');

            if (!$estadoFinalizado) {
                fallar("No existe el estado «Finalizado» en la tabla de estados.");
            }

            $estadoActual = intval($ctx['estados_id_estados']);

            if ($estadoActual === $estadoFinalizado) {
                fallar("La cita ya está finalizada.");
            }

            // Estados desde los que se puede finalizar: Activo y, si el actualizador
            // automático ya la marcó "No asistió", también ese (la asistencia real
            // de ambos queda registrada en la cita y se valida más abajo).
            $estadosPermitidos = [1];

            if (class_exists('ActualizadorTurnos')) {

                $idsEstados = ActualizadorTurnos::obtenerIdsEstados();

                if (is_array($idsEstados) && isset($idsEstados['no_asistio'])) {
                    $estadosPermitidos[] = intval($idsEstados['no_asistio']);
                }
            }

            if (!in_array($estadoActual, $estadosPermitidos, true)) {
                fallar("Solo se puede finalizar una cita Activa.");
            }

            $cita = citaConFichaHabilitada($id_agenda_turno);

            $fichaModel = new FichaMedica();

            if (!$fichaModel->obtenerPorCita($cita['id_cita'])) {
                fallar("Guardá la ficha médica antes de finalizar la cita.");
            }

            $resultado = $citaModel->cambiarEstadoAgendaTurno($id_agenda_turno, $estadoFinalizado);

            if ($resultado === false) {
                fallar("No se pudo finalizar la cita.");
            }

            $citaModel->marcarFinalizada($cita['id_cita']);

            registrarHistorialSeguro(
                $ctx['id_turnos'],
                'estados_id_estados',
                $estadoActual,
                $estadoFinalizado,
                'Cita finalizada por el doctor.'
            );

            notificarUsuario(
                $ctx['paciente_usuario_id'],
                'Cita finalizada',
                'El Dr. ' . trim($ctx['doctor_apellido']) .
                    ' finalizó tu cita de las ' . date('H:i', strtotime($ctx['fecha_hora'])) . '.',
                'cita_finalizada',
                URL_NOTIF_PACIENTE
            );

            echo json_encode([
                "success" => true,
                "finalizada" => true
            ]);

            exit();


        // ==========================================================
        // ACTIVAR TURNO PENDIENTE (solo el doctor del turno)
        //
        // El paciente reserva y el turno queda Pendiente (2). El doctor lo
        // aprueba y pasa a Activo (1): recién ahí entra en el aviso del día.
        // ==========================================================
        case "activar":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);

            if ($id_agenda_turno <= 0) {
                fallar("Parámetros inválidos.");
            }

            $citaModel = new Cita();

            $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

            if (!$ctx) {
                fallar("El turno asignado no existe.");
            }

            requerirDoctorDelTurno($ctx);

            if (intval($ctx['estados_id_estados']) !== 2) {
                fallar("Solo se puede activar un turno Pendiente.");
            }

            $finTurno = strtotime($ctx['fecha_hora']) + (intval($ctx['minutos_turnos']) * 60);

            if ($finTurno <= time()) {
                fallar("El horario de este turno ya pasó, no se puede activar.");
            }

            $resultado = $citaModel->cambiarEstadoAgendaTurno($id_agenda_turno, 1);

            if ($resultado === false) {
                fallar("No se pudo activar el turno.");
            }

            registrarHistorialSeguro(
                $ctx['id_turnos'],
                'estados_id_estados',
                2,
                1,
                'El doctor activó el turno.'
            );

            notificarUsuario(
                $ctx['paciente_usuario_id'],
                'Turno confirmado',
                'El Dr. ' . trim($ctx['doctor_apellido']) . ' aprobó tu turno del ' .
                    date('d/m', strtotime($ctx['fecha_hora'])) . ' a las ' .
                    date('H:i', strtotime($ctx['fecha_hora'])) . '.',
                'turno_modificado',
                URL_NOTIF_PACIENTE
            );

            echo json_encode([
                "success" => true,
                "activado" => true
            ]);

            exit();


        // ==========================================================
        // CANCELAR CITA (solo el doctor del turno)
        //
        // - Cita ACTIVA: se cancela y el turno del paciente se REPROGRAMA
        //   al turno disponible más cercano del mismo doctor y con un
        //   horario parecido (ver config/citas.php). Si no hay ninguno,
        //   solo se cancela y se avisa al paciente.
        //   El turno cancelado queda bloqueado (o libre, según la config).
        // - Turno PENDIENTE: es una solicitud que el doctor rechaza. No se
        //   reprograma y el turno vuelve a estar disponible.
        // No se puede cancelar si ya se registró asistencia.
        // ==========================================================
        case "cancelar":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);

            if ($id_agenda_turno <= 0) {
                fallar("Parámetros inválidos.");
            }

            $citaModel = new Cita();

            $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

            if (!$ctx) {
                fallar("El turno asignado no existe.");
            }

            requerirDoctorDelTurno($ctx);

            $estadoActual = intval($ctx['estados_id_estados']);

            if (!in_array($estadoActual, [1, 2], true)) {
                fallar("Solo se pueden cancelar citas Activas o Pendientes.");
            }

            $cita = $citaModel->obtenerPorAgendaTurno($id_agenda_turno);

            if (
                $cita &&
                ($cita['asistencia_paciente'] !== null || $cita['asistencia_doctor'] !== null)
            ) {
                fallar("No se puede cancelar: ya se registró asistencia en esta cita.");
            }

            $esRechazo = ($estadoActual === 2);

            $inicioOriginal = strtotime($ctx['fecha_hora']);
            $textoOriginal = date('d/m', $inicioOriginal) . ' a las ' . date('H:i', $inicioOriginal);

            // Cobertura con la que se había tomado el turno (se traslada al nuevo)
            $cobertura = $citaModel->obtenerCoberturaTurno($ctx['id_turnos']);
            $conObra = $cobertura ? intval($cobertura['con_obra_social']) : 0;
            $obraId = $cobertura ? intval($cobertura['obra_social_id_obra_social']) : 0;

            // ---------- Búsqueda del turno de reemplazo ----------
            $reemplazo = null;

            if (!$esRechazo) {

                $reemplazo = $citaModel->buscarTurnoReemplazo(
                    $ctx['doctor_id_doctor'],
                    $ctx['paciente_id_paciente'],
                    $ctx['fecha_hora'],
                    $ctx['id_turnos'],
                    DIAS_BUSQUEDA_REEMPLAZO,
                    MINUTOS_MAX_DIFERENCIA_HORARIO,
                    MINUTOS_PENALIZACION_POR_DIA
                );
            }

            $idAgendaTurnoNuevo = null;
            $agendaTurnoNueva = null;

            if ($reemplazo) {

                // 1) Reservar el turno nuevo para el paciente, con el mismo estado
                $agendaTurnoNueva = new AgendaTurno();

                $agendaTurnoNueva->setPaciente_id_paciente($ctx['paciente_id_paciente']);
                $agendaTurnoNueva->setTurno_id_turnos($reemplazo['id_turnos']);
                $agendaTurnoNueva->setEstados_id_estados($estadoActual);

                $idAgendaTurnoNuevo = $agendaTurnoNueva->insertar();

                if (!$idAgendaTurnoNuevo) {
                    fallar("No se pudo reprogramar la cita. No se realizó ningún cambio.");
                }

                // 2) Ocupar el turno nuevo con la misma cobertura
                $ocupado = $citaModel->ocuparTurno($reemplazo['id_turnos'], $conObra, $obraId);

                if ($ocupado === false) {

                    $agendaTurnoNueva->eliminar($idAgendaTurnoNuevo);

                    fallar("No se pudo reprogramar la cita. No se realizó ningún cambio.");
                }
            }

            // 3) Cancelar la cita original
            $resultado = $citaModel->cambiarEstadoAgendaTurno($id_agenda_turno, 3);

            if ($resultado === false) {

                // Se deshace la reserva del turno nuevo
                if ($idAgendaTurnoNuevo) {
                    $agendaTurnoNueva->eliminar($idAgendaTurnoNuevo);
                    $citaModel->liberarTurno($reemplazo['id_turnos']);
                }

                fallar("No se pudo cancelar la cita.");
            }

            // 4) Turno original: libre si es un rechazo (o si así se configuró),
            //    bloqueado si lo cancela el doctor
            $turnoLiberado = ($esRechazo || LIBERAR_TURNO_AL_CANCELAR_DOCTOR);

            if ($turnoLiberado) {
                $citaModel->liberarTurno($ctx['id_turnos']);
            } else {
                $citaModel->bloquearTurno($ctx['id_turnos']);
            }

            // ---------- Historial ----------
            registrarHistorialSeguro(
                $ctx['id_turnos'],
                'estados_id_estados',
                $estadoActual,
                3,
                $esRechazo
                    ? 'El doctor rechazó la solicitud del turno.'
                    : 'El doctor canceló la cita.',
                'cancelado'
            );

            if ($turnoLiberado) {

                registrarHistorialSeguro(
                    $ctx['id_turnos'],
                    'disponible',
                    'No',
                    'Sí',
                    'El turno quedó disponible nuevamente.',
                    'liberado'
                );
            }

            if ($reemplazo) {

                registrarHistorialSeguro(
                    $ctx['id_turnos'],
                    'turno_id_turnos',
                    $ctx['id_turnos'],
                    $reemplazo['id_turnos'],
                    'El doctor canceló la cita y el paciente fue reprogramado a otro turno.',
                    'reasignado'
                );

                registrarHistorialSeguro(
                    $reemplazo['id_turnos'],
                    'paciente_id',
                    null,
                    $ctx['paciente_id_paciente'],
                    'Turno asignado por reprogramación de una cita cancelada por el doctor.',
                    'asignado'
                );
            }

            // ---------- Aviso al paciente ----------
            $doctorApellido = trim($ctx['doctor_apellido']);

            if ($esRechazo) {

                notificarUsuario(
                    $ctx['paciente_usuario_id'],
                    'Turno rechazado',
                    'El Dr. ' . $doctorApellido . ' no pudo aprobar tu solicitud de turno del ' .
                        $textoOriginal . '. Podés sacar otro desde «Sacar turno».',
                    'turno_cancelado',
                    URL_NOTIF_PACIENTE
                );
            } elseif ($reemplazo) {

                $inicioNuevo = strtotime($reemplazo['fecha_hora']);

                notificarUsuario(
                    $ctx['paciente_usuario_id'],
                    'Tu turno fue reprogramado',
                    'El Dr. ' . $doctorApellido . ' no podrá atenderte el ' . $textoOriginal .
                        '. Tu nuevo turno es el ' . date('d/m', $inicioNuevo) .
                        ' a las ' . date('H:i', $inicioNuevo) . '.',
                    'turno_modificado',
                    URL_NOTIF_PACIENTE
                );
            } else {

                notificarUsuario(
                    $ctx['paciente_usuario_id'],
                    'Turno cancelado',
                    'El Dr. ' . $doctorApellido . ' canceló tu turno del ' . $textoOriginal .
                        ' y no hay un horario similar disponible. Podés sacar uno nuevo desde «Sacar turno».',
                    'turno_cancelado',
                    URL_NOTIF_PACIENTE
                );
            }

            echo json_encode([
                "success" => true,
                "cancelado" => true,
                "rechazado" => $esRechazo,
                "reprogramado" => (bool) $reemplazo,
                "nueva_fecha" => $reemplazo ? date('d/m/Y', strtotime($reemplazo['fecha_hora'])) : null,
                "nueva_hora" => $reemplazo ? date('H:i', strtotime($reemplazo['fecha_hora'])) : null
            ]);

            exit();


        // ==========================================================
        // CITAS SIN FINALIZAR (para el aviso al cerrar sesión)
        //
        // Devuelve las citas del doctor con la presencia de ambos registrada
        // que todavía no se finalizaron. Si quien consulta no es doctor,
        // devuelve una lista vacía (no es un error).
        // ==========================================================
        case "pendientes_cierre":

            $doctorCierre = doctorSesion();

            if (!$doctorCierre) {

                echo json_encode([
                    "success" => true,
                    "pendientes" => [],
                    "total" => 0
                ]);

                exit();
            }

            // Activo y, si el actualizador automático ya la marcó "No asistió",
            // también ese (ambos registraron presencia, así que sigue abierta)
            $estadosAbiertos = [1];

            if (class_exists('ActualizadorTurnos')) {

                $idsEstadosCierre = ActualizadorTurnos::obtenerIdsEstados();

                if (is_array($idsEstadosCierre) && isset($idsEstadosCierre['no_asistio'])) {
                    $estadosAbiertos[] = intval($idsEstadosCierre['no_asistio']);
                }
            }

            $citaModelCierre = new Cita();

            $filasCierre = $citaModelCierre->listarSinFinalizarDoctor(
                intval($doctorCierre['id_doctor']),
                $estadosAbiertos
            );

            if (!is_array($filasCierre)) {
                $filasCierre = [];
            }

            $pendientesCierre = [];

            foreach ($filasCierre as $fila) {

                $inicioCierre = strtotime($fila['fecha_hora']);

                $pendientesCierre[] = [
                    "id_agenda_turno" => intval($fila['id_agenda_turno']),
                    "paciente" => trim($fila['paciente_nombre'] . ' ' . $fila['paciente_apellido']),
                    "fecha" => date('d/m/Y', $inicioCierre),
                    "hora" => date('H:i', $inicioCierre),
                    "ficha_guardada" => !empty($fila['id_ficha_medica'])
                ];
            }

            echo json_encode([
                "success" => true,
                "pendientes" => $pendientesCierre,
                "total" => count($pendientesCierre)
            ], JSON_UNESCAPED_UNICODE);

            exit();


        // ==========================================================
        // REFRESCAR (solo doctor)
        //
        // Devuelve la lista de citas ya armada, los eventos del calendario,
        // los contadores y los pacientes, para actualizar la pantalla sin
        // recargar la página después de cada acción.
        // ==========================================================
        case "refrescar":

            $doctorRefresco = doctorSesion();

            if (!$doctorRefresco) {
                fallar("Solo un doctor puede ver el historial de citas.");
            }

            $datosRefresco = historialCitasDatos(intval($doctorRefresco['id_doctor']));

            echo json_encode([
                "success" => true,
                "html" => historialCitasRenderLista($datosRefresco['citas']),
                "citas" => (object) $datosRefresco['citasJs'],
                "eventos" => $datosRefresco['eventos'],
                "pacientes" => $datosRefresco['pacientes'],
                "conteos" => $datosRefresco['conteos']
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            exit();


        default:

            fallar("Acción no válida.");
    }
} catch (\Throwable $ex) {

    echo json_encode([
        "success" => false,
        "error" => $ex->getMessage()
    ]);
    exit();
}