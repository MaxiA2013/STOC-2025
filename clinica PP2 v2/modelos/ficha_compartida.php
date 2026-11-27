<?php
require_once 'conexion.php';

/* Fichas médicas compartidas entre doctores, solo lectura para quien recibe.
Solo el doctor que creó la ficha puede modificarla */

class FichaCompartida
{
    private $id_ficha_compartida;
    private $ficha_medica_id_ficha_medica;
    private $doctor_origen_id_doctor;
    private $doctor_destino_id_doctor;
    private $mensaje;


    private function unionesFicha()
    {
        return "INNER JOIN ficha_medica fm
                    ON fc.ficha_medica_id_ficha_medica = fm.id_ficha_medica
                INNER JOIN cita ci
                    ON fm.cita_id_cita = ci.id_cita
                INNER JOIN agenda_turno at
                    ON ci.agenda_turno_id_agenda_turno = at.id_agenda_turno
                INNER JOIN turno t
                    ON at.turno_id_turnos = t.id_turnos
                INNER JOIN paciente p
                    ON at.paciente_id_paciente = p.id_paciente
                INNER JOIN usuario up
                    ON p.usuario_id_usuario = up.id_usuario
                INNER JOIN persona perp
                    ON up.persona_id_persona = perp.id_persona";
    }

    // Un doctor (origen o destino) -> nombre
    private function unionesDoctor($columnaDoctor)
    {
        return "INNER JOIN doctor d
                    ON $columnaDoctor = d.id_doctor
                INNER JOIN usuario ud
                    ON d.usuario_id_usuario = ud.id_usuario
                INNER JOIN persona perd
                    ON ud.persona_id_persona = perd.id_persona";
    }

    // COMPARTIR / DEJAR DE COMPARTIR

    /* Comparte una ficha con otro doctor. Si ya la había compartido antes y
      luego dejó de compartirla, se vuelve a activar con el mensaje nuevo.
      Devuelve el id del registro o false.
     */
    public function compartir($id_ficha, $id_origen, $id_destino, $mensaje)
    {
        $con = new Conexion();

        $id_ficha = intval($id_ficha);
        $id_origen = intval($id_origen);
        $id_destino = intval($id_destino);

        if ($id_ficha <= 0 || $id_origen <= 0 || $id_destino <= 0 || $id_origen === $id_destino) {
            return false;
        }

        $mensaje = trim((string) $mensaje);
        $mensajeSql = $mensaje === '' ? 'NULL' : "'" . addslashes($mensaje) . "'";

        $existente = $this->obtenerPorFichaYDestino($id_ficha, $id_destino);

        if ($existente) {

            $id = intval($existente['id_ficha_compartida']);

            $sql = "UPDATE ficha_compartida
                    SET doctor_origen_id_doctor = $id_origen,
                        mensaje = $mensajeSql,
                        activa = 1,
                        fecha_compartida = NOW(),
                        fecha_visto = NULL,
                        fecha_revocada = NULL
                    WHERE id_ficha_compartida = $id";

            return ($con->actualizar($sql) === false) ? false : $id;
        }

        $sql = "INSERT INTO ficha_compartida
                    (ficha_medica_id_ficha_medica, doctor_origen_id_doctor,
                     doctor_destino_id_doctor, mensaje)
                VALUES
                    ($id_ficha, $id_origen, $id_destino, $mensajeSql)";

        return $con->insertar($sql);
    }

    // Dejar de compartir (solo lo puede hacer el doctor que la compartió)
    public function revocar($id_ficha_compartida, $id_origen)
    {
        $con = new Conexion();

        $id_ficha_compartida = intval($id_ficha_compartida);
        $id_origen = intval($id_origen);

        $sql = "UPDATE ficha_compartida
                SET activa = 0,
                    fecha_revocada = NOW()
                WHERE id_ficha_compartida = $id_ficha_compartida
                  AND doctor_origen_id_doctor = $id_origen
                  AND activa = 1";

        return $con->actualizar($sql);
    }

    // Registra la primera vez que el doctor destino abrió la ficha
    public function marcarVista($id_ficha_compartida)
    {
        $con = new Conexion();

        $id_ficha_compartida = intval($id_ficha_compartida);

        $sql = "UPDATE ficha_compartida
                SET fecha_visto = NOW()
                WHERE id_ficha_compartida = $id_ficha_compartida
                  AND fecha_visto IS NULL";

        return $con->actualizar($sql);
    }

    public function obtenerPorId($id_ficha_compartida)
    {
        $con = new Conexion();
        $id_ficha_compartida = intval($id_ficha_compartida);

        $sql = "SELECT * FROM ficha_compartida
                WHERE id_ficha_compartida = $id_ficha_compartida
                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    public function obtenerPorFichaYDestino($id_ficha, $id_destino)
    {
        $con = new Conexion();

        $id_ficha = intval($id_ficha);
        $id_destino = intval($id_destino);

        $sql = "SELECT * FROM ficha_compartida
                WHERE ficha_medica_id_ficha_medica = $id_ficha
                  AND doctor_destino_id_doctor = $id_destino
                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    // Fichas que otros doctores compartieron con este doctor
    public function listarRecibidas($id_doctor)
    {
        $con = new Conexion();
        $id_doctor = intval($id_doctor);

        $sql = "SELECT
                    fc.id_ficha_compartida,
                    fc.mensaje,
                    fc.fecha_compartida,
                    fc.fecha_visto,
                    t.fecha_hora AS fecha_consulta,
                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,
                    perd.nombre AS doctor_nombre,
                    perd.apellido AS doctor_apellido

                FROM ficha_compartida fc

                " . $this->unionesFicha() . "

                " . $this->unionesDoctor('fc.doctor_origen_id_doctor') . "

                WHERE fc.doctor_destino_id_doctor = $id_doctor
                  AND fc.activa = 1

                ORDER BY fc.fecha_compartida DESC";

        return $con->consultarArray($sql);
    }

    // Fichas que un doctor compartió con otros
    public function listarEnviadas($id_doctor)
    {
        $con = new Conexion();
        $id_doctor = intval($id_doctor);

        $sql = "SELECT
                    fc.id_ficha_compartida,
                    fc.mensaje,
                    fc.fecha_compartida,
                    fc.fecha_visto,
                    t.fecha_hora AS fecha_consulta,
                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,
                    perd.nombre AS doctor_nombre,
                    perd.apellido AS doctor_apellido

                FROM ficha_compartida fc

                " . $this->unionesFicha() . "

                " . $this->unionesDoctor('fc.doctor_destino_id_doctor') . "

                WHERE fc.doctor_origen_id_doctor = $id_doctor
                  AND fc.activa = 1

                ORDER BY fc.fecha_compartida DESC";

        return $con->consultarArray($sql);
    }

    // Con quién está compartida una ficha (para mostrarlo dentro de la ficha)
    public function listarEnviadasDeFicha($id_ficha, $id_origen)
    {
        $con = new Conexion();

        $id_ficha = intval($id_ficha);
        $id_origen = intval($id_origen);

        $sql = "SELECT
                    fc.id_ficha_compartida,
                    fc.fecha_compartida,
                    fc.fecha_visto,
                    perd.nombre AS doctor_nombre,
                    perd.apellido AS doctor_apellido

                FROM ficha_compartida fc

                " . $this->unionesDoctor('fc.doctor_destino_id_doctor') . "

                WHERE fc.ficha_medica_id_ficha_medica = $id_ficha
                  AND fc.doctor_origen_id_doctor = $id_origen
                  AND fc.activa = 1

                ORDER BY fc.fecha_compartida DESC";

        return $con->consultarArray($sql);
    }

    /* Datos completos de una ficha compartida, solo si el doctor indicado es
     el destinatario y la ficha sigue compartida. Si no, devuelve null. */
    public function obtenerDetalleRecibido($id_ficha_compartida, $id_destino)
    {
        $con = new Conexion();

        $id_ficha_compartida = intval($id_ficha_compartida);
        $id_destino = intval($id_destino);

        $sql = "SELECT
                    fc.id_ficha_compartida,
                    fc.mensaje,
                    fc.fecha_compartida,
                    fc.fecha_visto,

                    fm.id_ficha_medica,
                    fm.altura,
                    fm.peso,
                    fm.medicacion_actual,
                    fm.observaciones,
                    fm.diagnostico,
                    fm.indicaciones,
                    fm.tratamiento,
                    fm.proximo_control,
                    fm.fecha_registro,
                    fm.fecha_modificacion,

                    ci.razon,
                    t.fecha_hora AS fecha_consulta,

                    perp.nombre AS paciente_nombre,
                    perp.apellido AS paciente_apellido,

                    perd.nombre AS doctor_nombre,
                    perd.apellido AS doctor_apellido,
                    d.numero_matricula_profesional AS doctor_matricula

                FROM ficha_compartida fc

                " . $this->unionesFicha() . "

                " . $this->unionesDoctor('fc.doctor_origen_id_doctor') . "

                WHERE fc.id_ficha_compartida = $id_ficha_compartida
                  AND fc.doctor_destino_id_doctor = $id_destino
                  AND fc.activa = 1

                LIMIT 1";

        $res = $con->consultarArray($sql);
        return $res[0] ?? null;
    }

    // Cantidad de fichas recibidas y cuántas todavía no se abrieron
    public function resumenRecibidas($id_doctor)
    {
        $con = new Conexion();
        $id_doctor = intval($id_doctor);

        $sql = "SELECT
                    COUNT(*) AS recibidas,
                    SUM(CASE WHEN fecha_visto IS NULL THEN 1 ELSE 0 END) AS no_vistas
                FROM ficha_compartida
                WHERE doctor_destino_id_doctor = $id_doctor
                  AND activa = 1";

        $res = $con->consultarArray($sql);

        return [
            'recibidas' => intval($res[0]['recibidas'] ?? 0),
            'no_vistas' => intval($res[0]['no_vistas'] ?? 0)
        ];
    }

    // Doctores a los que se puede compartir (todos menos el propio)
    public function listarDoctores($excluir_id_doctor)
    {
        $con = new Conexion();
        $excluir_id_doctor = intval($excluir_id_doctor);

        $sql = "SELECT
                    d.id_doctor,
                    d.numero_matricula_profesional,
                    perd.nombre,
                    perd.apellido

                FROM doctor d

                INNER JOIN usuario ud
                    ON d.usuario_id_usuario = ud.id_usuario

                INNER JOIN persona perd
                    ON ud.persona_id_persona = perd.id_persona

                WHERE d.id_doctor <> $excluir_id_doctor

                ORDER BY perd.apellido ASC, perd.nombre ASC";

        return $con->consultarArray($sql);
    }

    // GETTERS Y SETTERS

    public function getId_ficha_compartida()
    {
        return $this->id_ficha_compartida;
    }

    public function setId_ficha_compartida($id_ficha_compartida)
    {
        $this->id_ficha_compartida = $id_ficha_compartida;

        return $this;
    }

    public function getFicha_medica_id_ficha_medica()
    {
        return $this->ficha_medica_id_ficha_medica;
    }

    public function setFicha_medica_id_ficha_medica($ficha_medica_id_ficha_medica)
    {
        $this->ficha_medica_id_ficha_medica = $ficha_medica_id_ficha_medica;

        return $this;
    }

    public function getDoctor_origen_id_doctor()
    {
        return $this->doctor_origen_id_doctor;
    }

    public function setDoctor_origen_id_doctor($doctor_origen_id_doctor)
    {
        $this->doctor_origen_id_doctor = $doctor_origen_id_doctor;

        return $this;
    }

    public function getDoctor_destino_id_doctor()
    {
        return $this->doctor_destino_id_doctor;
    }

    public function setDoctor_destino_id_doctor($doctor_destino_id_doctor)
    {
        $this->doctor_destino_id_doctor = $doctor_destino_id_doctor;

        return $this;
    }

    public function getMensaje()
    {
        return $this->mensaje;
    }

    public function setMensaje($mensaje)
    {
        $this->mensaje = $mensaje;

        return $this;
    }
}