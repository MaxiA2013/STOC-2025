<?php
require_once 'conexion.php';

class Cita
{
    private $id_cita;
    private $razon;
    private $asistencia_doctor;      // TINYINT(1) NULL/0/1
    private $asistencia_paciente;    // TINYINT(1) NULL/0/1
    private $agenda_turno_id_agenda_turno;

    // ==========================================
    // CREAR / OBTENER
    // ==========================================

    // Crear la cita de un agenda_turno (hay una sola por turno asignado)
    public function crearParaAgendaTurno($id_agenda_turno)
    {
        $con = new Conexion();
        $id_agenda_turno = intval($id_agenda_turno);

        if ($id_agenda_turno <= 0) {
            return false;
        }

        $sql = "INSERT INTO cita (asistencia_doctor, asistencia_paciente, agenda_turno_id_agenda_turno)
                VALUES (NULL, NULL, $id_agenda_turno)";

        return $con->insertar($sql);
    }

    // Obtener por id
    public function obtenerPorId($id_cita)
    {
        $con = new Conexion();
        $id_cita = intval($id_cita);

        $sql = "SELECT * FROM cita WHERE id_cita = $id_cita LIMIT 1";
        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    // Obtener por agenda_turno
    public function obtenerPorAgendaTurno($id_agenda_turno)
    {
        $con = new Conexion();
        $id_agenda_turno = intval($id_agenda_turno);

        $sql = "SELECT * FROM cita
                WHERE agenda_turno_id_agenda_turno = $id_agenda_turno
                LIMIT 1";
        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    /**
     * Devuelve la cita del agenda_turno y, si todavía no existe, la crea.
     * Si otro proceso la creó en el medio, el UNIQUE evita el duplicado
     * y simplemente se vuelve a leer.
     */
    public function obtenerOCrearPorAgendaTurno($id_agenda_turno)
    {
        $cita = $this->obtenerPorAgendaTurno($id_agenda_turno);

        if ($cita) {
            return $cita;
        }

        $this->crearParaAgendaTurno($id_agenda_turno);

        return $this->obtenerPorAgendaTurno($id_agenda_turno);
    }

    /**
     * Datos necesarios para validar permisos y notificar:
     * quién es el paciente, quién es el doctor, cuándo es el turno
     * y en qué estado está la asignación.
     */
    public function obtenerContextoAgendaTurno($id_agenda_turno)
    {
        $con = new Conexion();
        $id_agenda_turno = intval($id_agenda_turno);

        $sql = "SELECT
                    at.id_agenda_turno,
                    at.paciente_id_paciente,
                    at.estados_id_estados,

                    t.id_turnos,
                    t.fecha_hora,
                    t.minutos_turnos,

                    a.doctor_id_doctor,

                    p.usuario_id_usuario AS paciente_usuario_id,
                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,

                    d.usuario_id_usuario AS doctor_usuario_id,
                    perd.nombre AS doctor_nombre,
                    perd.apellido AS doctor_apellido

                FROM agenda_turno at

                INNER JOIN turno t
                    ON at.turno_id_turnos = t.id_turnos

                INNER JOIN agenda a
                    ON t.agenda_id_agenda = a.id_agenda

                INNER JOIN paciente p
                    ON at.paciente_id_paciente = p.id_paciente

                INNER JOIN usuario up
                    ON p.usuario_id_usuario = up.id_usuario

                INNER JOIN persona perp
                    ON up.persona_id_persona = perp.id_persona

                INNER JOIN doctor d
                    ON a.doctor_id_doctor = d.id_doctor

                INNER JOIN usuario ud
                    ON d.usuario_id_usuario = ud.id_usuario

                INNER JOIN persona perd
                    ON ud.persona_id_persona = perd.id_persona

                WHERE at.id_agenda_turno = $id_agenda_turno
                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    // ==========================================
    // ASISTENCIA
    // ==========================================

    /**
     * Registra la asistencia de una de las dos partes.
     *
     * $esPaciente = true  -> asistencia del paciente
     * $esPaciente = false -> asistencia del doctor
     * $valor              -> 1 presente / 0 ausente
     * $porDoctor          -> solo aplica a la asistencia del paciente:
     *                        true si la marcó el doctor en su nombre.
     */
    public function registrarAsistencia($id_cita, $esPaciente, $valor, $porDoctor = false)
    {
        $con = new Conexion();

        $id_cita = intval($id_cita);
        $valor = $valor ? 1 : 0;

        if ($esPaciente) {

            $porDoctorSql = $porDoctor ? 1 : 0;

            $sql = "UPDATE cita
                    SET asistencia_paciente = $valor,
                        fecha_asistencia_paciente = NOW(),
                        asistencia_paciente_por_doctor = $porDoctorSql
                    WHERE id_cita = $id_cita";
        } else {

            $sql = "UPDATE cita
                    SET asistencia_doctor = $valor,
                        fecha_asistencia_doctor = NOW()
                    WHERE id_cita = $id_cita";
        }

        return $con->actualizar($sql);
    }

    // ¿Ambos estuvieron presentes? (habilita la ficha médica)
    public function ambosAsistieron($id_cita)
    {
        $data = $this->obtenerPorId($id_cita);

        if (!$data) {
            return false;
        }

        return ($data['asistencia_paciente'] !== null
            && $data['asistencia_doctor'] !== null
            && intval($data['asistencia_paciente']) === 1
            && intval($data['asistencia_doctor']) === 1);
    }

    // Marca el momento en que se cerró la cita
    public function marcarFinalizada($id_cita)
    {
        $con = new Conexion();
        $id_cita = intval($id_cita);

        $sql = "UPDATE cita
                SET fecha_finalizacion = NOW()
                WHERE id_cita = $id_cita";

        return $con->actualizar($sql);
    }

    // Motivo de la cita
    public function actualizarRazon($id_cita, $razon)
    {
        $con = new Conexion();

        $id_cita = intval($id_cita);
        $razon = addslashes(trim((string) $razon));

        $sql = "UPDATE cita
                SET razon = '$razon'
                WHERE id_cita = $id_cita";

        return $con->actualizar($sql);
    }

    // ==========================================
    // LISTADOS
    // ==========================================

    /**
     * Citas del doctor para la vista "Historial de citas":
     * turnos asignados desde N días atrás (por defecto 90), con paciente, cobertura,
     * confirmación y asistencia.
     *
     * Para sumar DNI y teléfono del paciente agregar al SELECT
     * (con los nombres reales de las columnas de persona):
     *     perp.dni AS paciente_dni,
     *     perp.telefono AS paciente_telefono,
     */
    public function listarCitasDoctor($id_doctor, $dias_atras = 90)
    {
        $con = new Conexion();
        $id_doctor = intval($id_doctor);

        $dias_atras = max(1, intval($dias_atras));

        if ($id_doctor <= 0) {
            return [];
        }

        $sql = "SELECT
                    at.id_agenda_turno,
                    at.estados_id_estados,
                    e.tipo_estado,

                    t.id_turnos,
                    t.fecha_hora,
                    t.minutos_turnos,
                    t.con_obra_social,
                    os.nombre_obra_social,

                    p.id_paciente,
                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,

                    c.id_confirmacion,
                    c.confirmacion_paciente,
                    c.confirmacion_doctor,

                    ci.id_cita,
                    ci.razon,
                    ci.asistencia_paciente,
                    ci.asistencia_doctor,
                    ci.asistencia_paciente_por_doctor

                FROM agenda_turno at

                INNER JOIN turno t
                    ON at.turno_id_turnos = t.id_turnos

                INNER JOIN agenda a
                    ON t.agenda_id_agenda = a.id_agenda

                INNER JOIN paciente p
                    ON at.paciente_id_paciente = p.id_paciente

                INNER JOIN usuario up
                    ON p.usuario_id_usuario = up.id_usuario

                INNER JOIN persona perp
                    ON up.persona_id_persona = perp.id_persona

                INNER JOIN estados e
                    ON at.estados_id_estados = e.id_estados

                LEFT JOIN obra_social os
                    ON t.obra_social_id_obra_social = os.id_obra_social

                LEFT JOIN confirmacion c
                    ON c.agenda_turno_id_agenda_turno = at.id_agenda_turno

                LEFT JOIN cita ci
                    ON ci.agenda_turno_id_agenda_turno = at.id_agenda_turno

                WHERE a.doctor_id_doctor = $id_doctor
                  AND a.estados_id_estados <> 3
                  AND t.fecha_hora >= DATE_SUB(CURDATE(), INTERVAL $dias_atras DAY)

                ORDER BY t.fecha_hora ASC";

        return $con->consultarArray($sql);
    }

    // ==========================================
    // ESTADO DEL TURNO ASIGNADO
    // ==========================================

    // Id de un estado a partir de su nombre (por ejemplo 'Finalizado'). false si no existe.
    public function obtenerIdEstadoPorNombre($nombre)
    {
        $con = new Conexion();

        $nombre = addslashes(trim((string) $nombre));

        $sql = "SELECT id_estados FROM estados
                WHERE tipo_estado = '$nombre'
                LIMIT 1";

        $res = $con->consultarArray($sql);

        return isset($res[0]['id_estados'])
            ? intval($res[0]['id_estados'])
            : false;
    }

    // Cambiar el estado de un agenda_turno
    public function cambiarEstadoAgendaTurno($id_agenda_turno, $id_estado)
    {
        $con = new Conexion();

        $id_agenda_turno = intval($id_agenda_turno);
        $id_estado = intval($id_estado);

        $sql = "UPDATE agenda_turno
                SET estados_id_estados = $id_estado
                WHERE id_agenda_turno = $id_agenda_turno";

        return $con->actualizar($sql);
    }

    // Liberar el turno: vuelve a quedar disponible y sin obra social
    public function liberarTurno($id_turno)
    {
        $con = new Conexion();

        $id_turno = intval($id_turno);

        $sql = "UPDATE turno
                SET disponible = 1,
                    con_obra_social = 0,
                    obra_social_id_obra_social = NULL
                WHERE id_turnos = $id_turno";

        return $con->actualizar($sql);
    }

    // ==========================================
    // CANCELACIÓN Y REPROGRAMACIÓN
    // ==========================================

    // Cobertura (obra social) con la que se tomó un turno
    public function obtenerCoberturaTurno($id_turno)
    {
        $con = new Conexion();
        $id_turno = intval($id_turno);

        $sql = "SELECT con_obra_social, obra_social_id_obra_social
                FROM turno
                WHERE id_turnos = $id_turno
                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    // Ocupar un turno (queda no disponible) con la cobertura indicada
    public function ocuparTurno($id_turno, $con_obra_social, $obra_social_id)
    {
        $con = new Conexion();

        $id_turno = intval($id_turno);
        $obra_social_id = intval($obra_social_id);
        $conObra = ($con_obra_social && $obra_social_id > 0) ? 1 : 0;
        $obraSql = $conObra === 1 ? $obra_social_id : 'NULL';

        $sql = "UPDATE turno
                SET disponible = 0,
                    con_obra_social = $conObra,
                    obra_social_id_obra_social = $obraSql
                WHERE id_turnos = $id_turno";

        return $con->actualizar($sql);
    }

    // Bloquear un turno: no disponible y sin paciente (el doctor no puede atender ahí)
    public function bloquearTurno($id_turno)
    {
        $con = new Conexion();

        $id_turno = intval($id_turno);

        $sql = "UPDATE turno
                SET disponible = 0,
                    con_obra_social = 0,
                    obra_social_id_obra_social = NULL
                WHERE id_turnos = $id_turno";

        return $con->actualizar($sql);
    }

    /**
     * Busca el turno de reemplazo para una cita que cancela el doctor:
     * el turno disponible del MISMO doctor más cercano en fecha y con un
     * horario parecido al original.
     *
     * - Solo turnos futuros, disponibles, sin asignación activa y de agendas abiertas.
     * - Dentro de los próximos $dias días.
     * - Con una diferencia de horario (dentro del día) de hasta $max_minutos.
     * - Que no se superpongan con otro turno activo/pendiente del paciente.
     * - Se ordenan por: (días de distancia * $penalizacion_dia) + minutos de diferencia de horario.
     *
     * Devuelve el turno elegido o null si no hay ninguno.
     */
    public function buscarTurnoReemplazo(
        $id_doctor,
        $id_paciente,
        $fecha_original,
        $id_turno_excluir,
        $dias,
        $max_minutos,
        $penalizacion_dia
    ) {
        $con = new Conexion();

        $id_doctor = intval($id_doctor);
        $id_paciente = intval($id_paciente);
        $id_turno_excluir = intval($id_turno_excluir);
        $dias = max(1, intval($dias));
        $max_segundos = max(0, intval($max_minutos)) * 60;
        $penalizacion_dia = max(0, intval($penalizacion_dia));
        $fecha = addslashes(trim((string) $fecha_original));

        $sql = "SELECT
                    t.id_turnos,
                    t.fecha_hora,
                    t.minutos_turnos,
                    t.agenda_id_agenda
                FROM turno t

                INNER JOIN agenda a
                    ON t.agenda_id_agenda = a.id_agenda

                WHERE a.doctor_id_doctor = $id_doctor
                  AND a.estados_id_estados <> 3
                  AND t.disponible = 1
                  AND t.id_turnos <> $id_turno_excluir
                  AND t.fecha_hora > NOW()
                  AND t.fecha_hora <= DATE_ADD(NOW(), INTERVAL $dias DAY)
                  AND ABS(TIME_TO_SEC(TIME(t.fecha_hora)) - TIME_TO_SEC(TIME('$fecha'))) <= $max_segundos

                  AND NOT EXISTS (
                        SELECT 1
                        FROM agenda_turno y
                        WHERE y.turno_id_turnos = t.id_turnos
                          AND y.estados_id_estados IN (1, 2)
                  )

                  AND NOT EXISTS (
                        SELECT 1
                        FROM agenda_turno x
                        INNER JOIN turno tx
                            ON x.turno_id_turnos = tx.id_turnos
                        WHERE x.paciente_id_paciente = $id_paciente
                          AND x.estados_id_estados IN (1, 2)
                          AND tx.fecha_hora = t.fecha_hora
                  )

                ORDER BY
                    (ABS(DATEDIFF(DATE(t.fecha_hora), DATE('$fecha'))) * $penalizacion_dia
                     + ABS(TIME_TO_SEC(TIME(t.fecha_hora)) - TIME_TO_SEC(TIME('$fecha'))) / 60) ASC,
                    t.fecha_hora ASC

                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    /**
     * Citas del doctor que ya tuvieron la presencia de AMBOS registrada
     * pero todavía no se finalizaron (siguen abiertas).
     * Se usa para el aviso al cerrar sesión.
     *
     * $estados: ids de estado que se consideran "abiertos" (por defecto, Activo).
     */
    public function listarSinFinalizarDoctor($id_doctor, $estados = [1], $limite = 50)
    {
        $con = new Conexion();

        $id_doctor = intval($id_doctor);
        $limite = max(1, intval($limite));

        $ids = [];

        foreach ((array) $estados as $estado) {

            if (intval($estado) > 0) {
                $ids[] = intval($estado);
            }
        }

        if ($id_doctor <= 0 || empty($ids)) {
            return [];
        }

        $listaEstados = implode(',', $ids);

        $sql = "SELECT
                    at.id_agenda_turno,
                    t.fecha_hora,
                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,
                    ci.id_cita,
                    fm.id_ficha_medica

                FROM agenda_turno at

                INNER JOIN turno t
                    ON at.turno_id_turnos = t.id_turnos

                INNER JOIN agenda a
                    ON t.agenda_id_agenda = a.id_agenda

                INNER JOIN paciente p
                    ON at.paciente_id_paciente = p.id_paciente

                INNER JOIN usuario up
                    ON p.usuario_id_usuario = up.id_usuario

                INNER JOIN persona perp
                    ON up.persona_id_persona = perp.id_persona

                INNER JOIN cita ci
                    ON ci.agenda_turno_id_agenda_turno = at.id_agenda_turno

                LEFT JOIN ficha_medica fm
                    ON fm.cita_id_cita = ci.id_cita

                WHERE a.doctor_id_doctor = $id_doctor
                  AND a.estados_id_estados <> 3
                  AND at.estados_id_estados IN ($listaEstados)
                  AND ci.asistencia_paciente = 1
                  AND ci.asistencia_doctor = 1

                ORDER BY t.fecha_hora ASC

                LIMIT $limite";

        return $con->consultarArray($sql);
    }

    // ==========================================
    // GETTERS Y SETTERS
    // ==========================================

    public function getId_cita()
    {
        return $this->id_cita;
    }

    public function setId_cita($id_cita)
    {
        $this->id_cita = $id_cita;

        return $this;
    }

    public function getRazon()
    {
        return $this->razon;
    }

    public function setRazon($razon)
    {
        $this->razon = $razon;

        return $this;
    }

    public function getAsistencia_doctor()
    {
        return $this->asistencia_doctor;
    }

    public function setAsistencia_doctor($asistencia_doctor)
    {
        $this->asistencia_doctor = $asistencia_doctor;

        return $this;
    }

    public function getAsistencia_paciente()
    {
        return $this->asistencia_paciente;
    }

    public function setAsistencia_paciente($asistencia_paciente)
    {
        $this->asistencia_paciente = $asistencia_paciente;

        return $this;
    }

    public function getAgenda_turno_id_agenda_turno()
    {
        return $this->agenda_turno_id_agenda_turno;
    }

    public function setAgenda_turno_id_agenda_turno($agenda_turno_id_agenda_turno)
    {
        $this->agenda_turno_id_agenda_turno = $agenda_turno_id_agenda_turno;

        return $this;
    }
}