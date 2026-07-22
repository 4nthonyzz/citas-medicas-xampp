<?php
/**
 * AtencionModel.php
 * Modelo para gestión de atenciones médicas (diagnóstico + receta).
 * Separa la atención de la cita: una cita genera una atención al ser atendida.
 * Usa MySQLi con sentencias preparadas.
 */
class AtencionModel {

    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // CREAR ATENCIÓN
    // ──────────────────────────────────────

    /**
     * Registrar una atención médica (diagnóstico + receta).
     * Cambia automáticamente el estado de la cita a 'Atendida'.
     * @param array $datos [id_cita, diagnostico, receta_medica]
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public function crearAtencion($datos) {
        // Verificar que la cita exista y esté confirmada
        $stmt = mysqli_prepare($this->conexion,
            "SELECT estado FROM citas WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $datos['id_cita']);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$cita) {
            return ['exito' => false, 'mensaje' => 'La cita no existe.'];
        }
        if ($cita['estado'] !== 'Confirmada') {
            return ['exito' => false, 'mensaje' => 'Solo se pueden atender citas con estado Confirmada.'];
        }

        // Verificar que no exista ya una atención para esta cita
        $stmt = mysqli_prepare($this->conexion,
            "SELECT id_atencion FROM atenciones WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $datos['id_cita']);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        if (mysqli_fetch_assoc($resultado)) {
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Esta cita ya fue atendida.'];
        }
        mysqli_stmt_close($stmt);

        // Iniciar transacción
        mysqli_begin_transaction($this->conexion);

        try {
            // 1. Insertar la atención
            $stmt = mysqli_prepare($this->conexion,
                "INSERT INTO atenciones (id_cita, diagnostico, receta_medica) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, 'iss',
                $datos['id_cita'],
                $datos['diagnostico'],
                $datos['receta_medica']
            );
            mysqli_stmt_execute($stmt);
            $id_atencion = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt);

            // 2. Cambiar estado de la cita a 'Atendida'
            $stmt = mysqli_prepare($this->conexion,
                "UPDATE citas SET estado = 'Atendida' WHERE id_cita = ?"
            );
            mysqli_stmt_bind_param($stmt, 'i', $datos['id_cita']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Confirmar transacción
            mysqli_commit($this->conexion);

            return [
                'exito' => true,
                'mensaje' => 'Atención médica registrada exitosamente. Cita marcada como Atendida.',
                'id' => $id_atencion
            ];
        } catch (Exception $e) {
            mysqli_rollback($this->conexion);
            return ['exito' => false, 'mensaje' => 'Error en la transacción: ' . $e->getMessage()];
        }
    }

    // ──────────────────────────────────────
    // LEER ATENCIONES
    // ──────────────────────────────────────

    /**
     * Obtener atención por ID de cita
     */
    public function obtenerAtencionPorCita($id_cita) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT a.*, c.fecha, c.hora, c.id_paciente, c.id_medico,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    p.cedula AS paciente_cedula, p.email AS paciente_email,
                    p.telefono AS paciente_telefono, p.direccion AS paciente_direccion,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM atenciones a
             INNER JOIN citas c ON a.id_cita = c.id_cita
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE a.id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_cita);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atencion = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $atencion;
    }

    /**
     * Obtener atención por ID de atención
     */
    public function obtenerAtencionPorId($id_atencion) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT a.*, c.fecha, c.hora, c.id_paciente, c.id_medico,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    p.cedula AS paciente_cedula, p.email AS paciente_email,
                    p.telefono AS paciente_telefono, p.direccion AS paciente_direccion,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM atenciones a
             INNER JOIN citas c ON a.id_cita = c.id_cita
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE a.id_atencion = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_atencion);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atencion = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $atencion;
    }

    /**
     * Obtener historial de un paciente (TODAS sus atenciones - Para vista Paciente)
     * @param int $id_paciente
     * @return array Lista de atenciones con datos de cita y médico
     */
    public function obtenerHistorialPaciente($id_paciente) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT a.*, c.fecha, c.hora,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM atenciones a
             INNER JOIN citas c ON a.id_cita = c.id_cita
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE c.id_paciente = ?
             ORDER BY c.fecha DESC, c.hora DESC"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atenciones = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $atenciones[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $atenciones;
    }

    /**
     * Obtener historial de un paciente con un médico específico
     * (Para vista Médico: solo ve atenciones que ÉL realizó)
     * @param int $id_paciente
     * @param int $id_medico
     * @return array Lista de atenciones filtradas por médico
     */
    public function obtenerHistorialPacientePorMedico($id_paciente, $id_medico) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT a.*, c.fecha, c.hora
             FROM atenciones a
             INNER JOIN citas c ON a.id_cita = c.id_cita
             WHERE c.id_paciente = ? AND c.id_medico = ?
             ORDER BY c.fecha DESC, c.hora DESC"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_paciente, $id_medico);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $atenciones = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $atenciones[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $atenciones;
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS
    // ──────────────────────────────────────

    /**
     * Contar total de atenciones realizadas
     */
    public function contarTotal() {
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM atenciones"
        );
        $fila = mysqli_fetch_assoc($resultado);
        return (int)$fila['total'];
    }

    /**
     * Atenciones por médico (para estadísticas)
     */
    public function contarPorMedico() {
        $resultado = mysqli_query($this->conexion,
            "SELECT m.nombre, m.apellido, m.especialidad, COUNT(a.id_atencion) as total
             FROM atenciones a
             INNER JOIN citas c ON a.id_cita = c.id_cita
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             GROUP BY c.id_medico
             ORDER BY total DESC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }
}
?>
