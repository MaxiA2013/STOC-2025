<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('America/Argentina/Buenos_Aires');

require_once "../../modelos/conexion.php";
require_once "../../modelos/turno.php";
require_once "../../modelos/doctor.php";
require_once "../../modelos/cita.php";
require_once "../../modelos/ficha_medica.php";
require_once "../../modelos/signos_vitales.php";
require_once "../../modelos/ficha_compartida.php";
require_once "../../modelos/notificacion.php";

const MAX_MENSAJE_COMPARTIDA = 500;

// Página a la que lleva la notificación (ajustar al nombre real de la página)
const URL_NOTIF_COMPARTIDAS = 'index.php?page=historial_citas';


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

/* Registra el cambio en el historial del turno sin romper el flujo si falla */
function registrarHistorialSeguro($id_turno, $campo, $anterior, $nuevo, $detalle = null)
{
    try {

        $turno = new Turno();

        $turno->registrarHistorial(
            $id_turno,
            usuarioActual(),
            'modificado',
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

/* "2026-11-20 10:30:00" => "20/11/2026 10:30" (o null si está vacío) */
function formatoFecha($valor, $formato = 'd/m/Y H:i')
{
    if ($valor === null || $valor === '') {
        return null;
    }

    return date($formato, strtotime($valor));
}

function iniciales($nombre, $apellido)
{
    return mb_strtoupper(mb_substr((string) $nombre, 0, 1) . mb_substr((string) $apellido, 0, 1));
}

/* Arma el listado de tarjetas (recibidas o enviadas) */
function armarTarjetas($filas)
{
    $tarjetas = [];

    if (!is_array($filas)) {
        return $tarjetas;
    }

    foreach ($filas as $f) {

        $tarjetas[] = [
            "id" => intval($f['id_ficha_compartida']),
            "paciente" => trim($f['paciente_nombre'] . ' ' . $f['paciente_apellido']),
            "iniciales" => iniciales($f['paciente_nombre'], $f['paciente_apellido']),
            "doctor" => 'Dr. ' . trim($f['doctor_apellido']),
            "mensaje" => $f['mensaje'] ?? '',
            "fecha_compartida" => formatoFecha($f['fecha_compartida']),
            "fecha_consulta" => formatoFecha($f['fecha_consulta'], 'd/m/Y'),
            "fecha_visto" => formatoFecha($f['fecha_visto'])
        ];
    }

    return $tarjetas;
}

    /* La cita debe ser del doctor en sesión y tener ficha guardada.
    Devuelve [contexto del turno, cita, ficha]. */
function fichaPropiaDeLaCita($id_agenda_turno, $idDoctor)
{
    $citaModel = new Cita();

    $ctx = $citaModel->obtenerContextoAgendaTurno($id_agenda_turno);

    if (!$ctx) {
        fallar("El turno asignado no existe.");
    }

    if (intval($ctx['doctor_id_doctor']) !== intval($idDoctor)) {
        fallar("Solo el doctor de la cita puede compartir su ficha.");
    }

    $cita = $citaModel->obtenerPorAgendaTurno($id_agenda_turno);

    if (!$cita) {
        fallar("Esta cita todavía no tiene ficha médica.");
    }

    $fichaModel = new FichaMedica();

    $ficha = $fichaModel->obtenerPorCita($cita['id_cita']);

    if (!$ficha) {
        fallar("Guardá la ficha médica antes de compartirla.");
    }

    return [$ctx, $cita, $ficha];
}


/* ACCIONES (solo doctores) */

$action = $_POST["action"] ?? $_GET["action"] ?? null;

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fallar("Método no permitido.");
    }

    $doctor = doctorSesion();

    if (!$doctor) {
        fallar("Solo los doctores pueden usar esta función.");
    }

    $idDoctor = intval($doctor['id_doctor']);

    $compartidaModel = new FichaCompartida();

    switch ($action) {

        // DOCTORES A LOS QUE SE PUEDE COMPARTIR (todos menos el propio)
        case "doctores":

            $filas = $compartidaModel->listarDoctores($idDoctor);

            $doctores = [];

            foreach ((is_array($filas) ? $filas : []) as $f) {

                $doctores[] = [
                    "id" => intval($f['id_doctor']),
                    "nombre" => trim($f['nombre'] . ' ' . $f['apellido']),
                    "apellido" => $f['apellido'],
                    "matricula" => $f['numero_matricula_profesional'] ?? '',
                    "iniciales" => iniciales($f['nombre'], $f['apellido'])
                ];
            }

            echo json_encode([
                "success" => true,
                "doctores" => $doctores
            ], JSON_UNESCAPED_UNICODE);

            exit();

        // CON QUIÉN ESTÁ COMPARTIDA UNA FICHA (la ficha de la cita)
        case "compartidas_de_ficha":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);

            if ($id_agenda_turno <= 0) {
                fallar("Parámetros inválidos.");
            }

            list($ctx, $cita, $ficha) = fichaPropiaDeLaCita($id_agenda_turno, $idDoctor);

            $filas = $compartidaModel->listarEnviadasDeFicha($ficha['id_ficha_medica'], $idDoctor);

            $compartidas = [];

            foreach ((is_array($filas) ? $filas : []) as $f) {

                $compartidas[] = [
                    "id" => intval($f['id_ficha_compartida']),
                    "doctor" => 'Dr. ' . trim($f['doctor_apellido']),
                    "fecha_compartida" => formatoFecha($f['fecha_compartida']),
                    "fecha_visto" => formatoFecha($f['fecha_visto'])
                ];
            }

            echo json_encode([
                "success" => true,
                "compartidas" => $compartidas
            ], JSON_UNESCAPED_UNICODE);

            exit();

        // COMPARTIR UNA FICHA (solo el doctor que la creó)
        case "compartir":

            $id_agenda_turno = intval($_POST["id_agenda_turno"] ?? 0);
            $id_destino = intval($_POST["id_doctor_destino"] ?? 0);
            $mensaje = trim((string) ($_POST["mensaje"] ?? ''));

            if ($id_agenda_turno <= 0 || $id_destino <= 0) {
                fallar("Parámetros inválidos.");
            }

            if ($id_destino === $idDoctor) {
                fallar("No podés compartir la ficha con vos mismo.");
            }

            if (mb_strlen($mensaje) > MAX_MENSAJE_COMPARTIDA) {
                fallar("El mensaje no puede superar los " . MAX_MENSAJE_COMPARTIDA . " caracteres.");
            }

            list($ctx, $cita, $ficha) = fichaPropiaDeLaCita($id_agenda_turno, $idDoctor);

            $doctorModel = new Doctor();

            $destino = $doctorModel->obtenerPorId($id_destino);

            if (!$destino) {
                fallar("El doctor elegido no existe.");
            }

            $existente = $compartidaModel->obtenerPorFichaYDestino($ficha['id_ficha_medica'], $id_destino);

            if ($existente && intval($existente['activa']) === 1) {
                fallar(
                    "Ya compartiste esta ficha con ese doctor. " .
                    "Si querés enviarle otro mensaje, primero dejá de compartirla."
                );
            }

            $id_compartida = $compartidaModel->compartir(
                $ficha['id_ficha_medica'],
                $idDoctor,
                $id_destino,
                $mensaje
            );

            if (!$id_compartida) {
                fallar("No se pudo compartir la ficha.");
            }

            registrarHistorialSeguro(
                $ctx['id_turnos'],
                'ficha_compartida',
                null,
                'Dr. ' . trim($destino['apellido']),
                'El doctor compartió la ficha médica (solo lectura) con otro profesional.'
            );

            // La notificación no incluye datos del paciente (se puede ver en pantalla bloqueada)
            notificarUsuario(
                $destino['id_usuario'],
                'Te compartieron una ficha médica',
                'El Dr. ' . trim($doctor['apellido']) .
                    ' compartió una ficha contigo. Revisala en la sección «Compartidos» del historial de citas.',
                'ficha_compartida',
                URL_NOTIF_COMPARTIDAS
            );

            echo json_encode([
                "success" => true,
                "id_ficha_compartida" => intval($id_compartida),
                "doctor" => 'Dr. ' . trim($destino['apellido'])
            ], JSON_UNESCAPED_UNICODE);

            exit();


        // DEJAR DE COMPARTIR (solo el doctor que la compartió)
        case "revocar":

            $id_compartida = intval($_POST["id_ficha_compartida"] ?? 0);

            if ($id_compartida <= 0) {
                fallar("Parámetros inválidos.");
            }

            $registro = $compartidaModel->obtenerPorId($id_compartida);

            if (
                !$registro ||
                intval($registro['doctor_origen_id_doctor']) !== $idDoctor ||
                intval($registro['activa']) !== 1
            ) {
                fallar("Esta ficha ya no está compartida o no te pertenece.");
            }

            $resultado = $compartidaModel->revocar($id_compartida, $idDoctor);

            if ($resultado === false) {
                fallar("No se pudo dejar de compartir la ficha.");
            }

            echo json_encode([
                "success" => true
            ]);

            exit();

        // LISTAS DE LA SECCIÓN "COMPARTIDOS" (recibidas y enviadas)
        case "listar":

            $recibidas = armarTarjetas($compartidaModel->listarRecibidas($idDoctor));
            $enviadas = armarTarjetas($compartidaModel->listarEnviadas($idDoctor));

            echo json_encode([
                "success" => true,
                "recibidas" => $recibidas,
                "enviadas" => $enviadas
            ], JSON_UNESCAPED_UNICODE);

            exit();


        /* VER UNA FICHA RECIBIDA (solo lectura) Solo el doctor al que se la compartieron, 
        mientras siga compartida. Registra la primera vez que la abre. */
        case "ver":

            $id_compartida = intval($_POST["id_ficha_compartida"] ?? 0);

            if ($id_compartida <= 0) {
                fallar("Parámetros inválidos.");
            }

            $detalle = $compartidaModel->obtenerDetalleRecibido($id_compartida, $idDoctor);

            if (!$detalle) {
                fallar("No tenés acceso a esta ficha o ya no está compartida.");
            }

            $compartidaModel->marcarVista($id_compartida);

            $signosModel = new SignosVitales();

            $signos = $signosModel->obtenerPorFicha($detalle['id_ficha_medica']);

            echo json_encode([
                "success" => true,
                "compartida" => [
                    "doctor" => 'Dr. ' . trim($detalle['doctor_nombre'] . ' ' . $detalle['doctor_apellido']),
                    "matricula" => $detalle['doctor_matricula'] ?? '',
                    "fecha" => formatoFecha($detalle['fecha_compartida']),
                    "mensaje" => $detalle['mensaje'] ?? ''
                ],
                "paciente" => trim($detalle['paciente_nombre'] . ' ' . $detalle['paciente_apellido']),
                "iniciales" => iniciales($detalle['paciente_nombre'], $detalle['paciente_apellido']),
                "fecha_consulta" => formatoFecha($detalle['fecha_consulta'], 'd/m/Y'),
                "motivo" => $detalle['razon'] ?? '',
                "ficha" => [
                    "altura" => $detalle['altura'],
                    "peso" => $detalle['peso'],
                    "medicacion_actual" => $detalle['medicacion_actual'],
                    "observaciones" => $detalle['observaciones'],
                    "diagnostico" => $detalle['diagnostico'],
                    "indicaciones" => $detalle['indicaciones'],
                    "tratamiento" => $detalle['tratamiento'],
                    "proximo_control" => $detalle['proximo_control'],
                    "fecha_registro" => $detalle['fecha_registro'],
                    "fecha_modificacion" => $detalle['fecha_modificacion']
                ],
                "signos" => $signos
            ], JSON_UNESCAPED_UNICODE);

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