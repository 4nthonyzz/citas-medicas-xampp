<?php
/**
 * CitaModel.php
 * Modelo para gestión de citas médicas.
 * Maneja agendamiento, disponibilidad horaria, reagendamiento y estadísticas.
 * Usa MySQLi con sentencias preparadas.
 */
class CitaModel
{

    private $conexion;

    /**
     * Franjas horarias disponibles (8:00 AM a 5:00 PM = 9 intervalos de 1 hora)
     */
    public static $FRANJAS_HORARIAS = [
        '08:00:00' => '8:00 AM - 9:00 AM',
        '09:00:00' => '9:00 AM - 10:00 AM',
        '10:00:00' => '10:00 AM - 11:00 AM',
        '11:00:00' => '11:00 AM - 12:00 PM',
        '12:00:00' => '12:00 PM - 1:00 PM',
        '13:00:00' => '1:00 PM - 2:00 PM',
        '14:00:00' => '2:00 PM - 3:00 PM',
        '15:00:00' => '3:00 PM - 4:00 PM',
        '16:00:00' => '4:00 PM - 5:00 PM',
    ];

    public function __construct($conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * Verifica si el paciente puede agendar una nueva cita respetando la regla de 24 horas.
     */
    private function puedeAgendarNuevaCita($id_paciente, $fecha, $hora)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT fecha, hora FROM citas
             WHERE id_paciente = ? AND estado IN ('Confirmada','Atendida')
             ORDER BY fecha DESC, hora DESC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$cita) {
            return ['exito' => true, 'mensaje' => ''];
        }

        $ultimaFechaHora = strtotime($cita['fecha'] . ' ' . $cita['hora']);
        $nuevaFechaHora = strtotime($fecha . ' ' . $hora);
        $minimoEspera = $ultimaFechaHora + 86400;

        if ($nuevaFechaHora < $minimoEspera) {
            return [
                'exito' => false,
                'mensaje' => 'Debe esperar al menos 24 horas desde la última cita para agendar otra nueva cita.'
            ];
        }

        return ['exito' => true, 'mensaje' => ''];
    }

    /**
     * Busca una cita cancelada en el mismo médico/fecha/hora para reutilizarla.
     */
    private function obtenerCitaCanceladaPorSlot($id_medico, $fecha, $hora)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT id_cita FROM citas
             WHERE id_medico = ? AND fecha = ? AND hora = ? AND estado = 'Cancelada'
             ORDER BY id_cita ASC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'iss', $id_medico, $fecha, $hora);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        return $cita ? $cita : null;
    }

    // ──────────────────────────────────────
    // CREAR CITA
    // ──────────────────────────────────────

    /**
     * Agendar una nueva cita médica.
     * Valida que la franja horaria no esté ocupada.
     * @param array $datos [fecha, hora, id_paciente, id_medico]
     * @return array ['exito' => bool, 'mensaje' => string]
     */
    public function crearCita($datos)
    {
        if (!isset($datos['fecha'], $datos['hora'], $datos['id_paciente'], $datos['id_medico'])) {
            return ['exito' => false, 'mensaje' => 'Datos incompletos para agendar.'];
        }

        // Validar que la hora sea una franja válida
        if (!array_key_exists($datos['hora'], self::$FRANJAS_HORARIAS)) {
            return ['exito' => false, 'mensaje' => 'Franja horaria no válida.'];
        }

        $validacion = $this->puedeAgendarNuevaCita($datos['id_paciente'], $datos['fecha'], $datos['hora']);
        if (!$validacion['exito']) {
            return ['exito' => false, 'mensaje' => $validacion['mensaje']];
        }

        // Verificar disponibilidad (que no exista cita Confirmada/Atendida en esa franja)
        if (!$this->estaDisponible($datos['id_medico'], $datos['fecha'], $datos['hora'])) {
            return ['exito' => false, 'mensaje' => 'La franja horaria seleccionada ya está reservada.'];
        }

        if (!mysqli_begin_transaction($this->conexion)) {
            return ['exito' => false, 'mensaje' => 'No se pudo iniciar la transacción.'];
        }

        $citaCancelada = $this->obtenerCitaCanceladaPorSlot($datos['id_medico'], $datos['fecha'], $datos['hora']);

        if ($citaCancelada) {
            $stmt = mysqli_prepare(
                $this->conexion,
                "UPDATE citas SET estado = 'Confirmada', id_paciente = ?, fecha = ?, hora = ? WHERE id_cita = ?"
            );
            mysqli_stmt_bind_param(
                $stmt,
                'issi',
                $datos['id_paciente'],
                $datos['fecha'],
                $datos['hora'],
                $citaCancelada['id_cita']
            );

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_rollback($this->conexion);
                return ['exito' => false, 'mensaje' => 'Error al reutilizar la cita cancelada.'];
            }

            mysqli_stmt_close($stmt);
            mysqli_commit($this->conexion);
            return ['exito' => true, 'mensaje' => 'Cita agendada exitosamente.', 'id' => $citaCancelada['id_cita']];
        }

        $stmt = mysqli_prepare(
            $this->conexion,
            "INSERT INTO citas (fecha, hora, id_paciente, id_medico) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            'ssii',
            $datos['fecha'],
            $datos['hora'],
            $datos['id_paciente'],
            $datos['id_medico']
        );

        if (mysqli_stmt_execute($stmt)) {
            $id = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt);
            mysqli_commit($this->conexion);
            return ['exito' => true, 'mensaje' => 'Cita agendada exitosamente.', 'id' => $id];
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            mysqli_rollback($this->conexion);
            return ['exito' => false, 'mensaje' => 'Error al agendar cita: ' . $error];
        }
    }

    // ──────────────────────────────────────
    // DISPONIBILIDAD HORARIA
    // ──────────────────────────────────────

    /**
     * Verificar si una franja horaria está disponible
     */
    public function estaDisponible($id_medico, $fecha, $hora)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT COUNT(*) as total FROM citas
             WHERE id_medico = ? AND fecha = ? AND hora = ? AND estado IN ('Confirmada','Atendida')"
        );
        mysqli_stmt_bind_param($stmt, 'iss', $id_medico, $fecha, $hora);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return (int) $fila['total'] === 0;
    }

    /**
     * Obtener la disponibilidad completa de un médico en una fecha.
     * Retorna array con todas las franjas y su estado (disponible/reservada).
     * @param int $id_medico
     * @param string $fecha (YYYY-MM-DD)
     * @return array [['hora' => '08:00:00', 'etiqueta' => '8:00 AM...', 'disponible' => bool], ...]
     */
    public function obtenerDisponibilidad($id_medico, $fecha)
    {
        // Obtener horas ocupadas
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT hora FROM citas
             WHERE id_medico = ? AND fecha = ? AND estado IN ('Confirmada','Atendida')"
        );
        mysqli_stmt_bind_param($stmt, 'is', $id_medico, $fecha);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        $ocupadas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $ocupadas[] = $fila['hora'];
        }
        mysqli_stmt_close($stmt);

        // Construir tabla de disponibilidad
        $disponibilidad = [];
        foreach (self::$FRANJAS_HORARIAS as $hora => $etiqueta) {
            $esDisponible = !in_array($hora, $ocupadas);
            $disponibilidad[] = [
                'hora' => $hora,
                'etiqueta' => $etiqueta,
                'disponible' => $esDisponible,
                'estado' => $esDisponible ? 'Libre' : 'Ocupada'
            ];
        }

        return $disponibilidad;
    }

    // ──────────────────────────────────────
    // LEER CITAS
    // ──────────────────────────────────────

    /**
     * Obtener cita por ID (con datos de paciente y médico)
     */
    public function obtenerCitaPorId($id_cita)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    p.cedula AS paciente_cedula, p.email AS paciente_email, p.telefono AS paciente_telefono,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas c
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE c.id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_cita);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $cita = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $cita;
    }

    /**
     * Obtener citas de un médico (filtro opcional por estado)
     */
    public function obtenerCitasPorMedico($id_medico, $estado = null)
    {
        if ($estado) {
            $stmt = mysqli_prepare(
                $this->conexion,
                "SELECT c.*,
                        p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                        p.cedula AS paciente_cedula
                 FROM citas c
                 INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
                 WHERE c.id_medico = ? AND c.estado = ?
                 ORDER BY c.fecha ASC, c.hora ASC"
            );
            mysqli_stmt_bind_param($stmt, 'is', $id_medico, $estado);
        } else {
            $stmt = mysqli_prepare(
                $this->conexion,
                "SELECT c.*,
                        p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                        p.cedula AS paciente_cedula
                 FROM citas c
                 INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
                 WHERE c.id_medico = ?
                 ORDER BY c.fecha DESC, c.hora ASC"
            );
            mysqli_stmt_bind_param($stmt, 'i', $id_medico);
        }
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    /**
     * Obtener citas de un paciente
     */
    public function obtenerCitasPorPaciente($id_paciente)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas c
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE c.id_paciente = ?
             ORDER BY c.fecha DESC, c.hora ASC"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_paciente);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    /**
     * Obtener todas las citas canceladas (para reagendamiento - Admin)
     */
    public function obtenerCitasCanceladas()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT c.*,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas c
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE c.estado = 'Cancelada'
             ORDER BY c.fecha DESC"
        );
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        return $citas;
    }

    /**
     * Obtener todas las citas (Admin - vista global)
     */
    public function obtenerTodasLasCitas($limite = 50)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "SELECT c.*,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    p.cedula AS paciente_cedula,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido,
                    m.especialidad AS medico_especialidad
             FROM citas c
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             ORDER BY c.fecha DESC, c.hora ASC
             LIMIT ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $limite);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $citas;
    }

    // ──────────────────────────────────────
    // ACTUALIZAR CITAS
    // ──────────────────────────────────────

    /**
     * Cambiar el estado de una cita
     */
    public function actualizarEstado($id_cita, $estado)
    {
        $stmt = mysqli_prepare(
            $this->conexion,
            "UPDATE citas SET estado = ? WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'si', $estado, $id_cita);
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado;
    }

    /**
     * Cancelar una cita (cambiar estado a 'Cancelada')
     */
    public function cancelarCita($id_cita)
    {
        return $this->actualizarEstado($id_cita, 'Cancelada');
    }

    /**
     * Determina si una cita confirmada puede cancelarse con 48 horas de anticipación.
     */
    public function puedeCancelarCita($id_cita)
    {
        $cita = $this->obtenerCitaPorId($id_cita);
        if (!$cita || $cita['estado'] !== 'Confirmada') {
            return ['exito' => false, 'mensaje' => 'La cita no está disponible para cancelar.'];
        }

        $citaFechaHora = strtotime($cita['fecha'] . ' ' . $cita['hora']);
        $ahora = time();
        $limiteCancelacion = $citaFechaHora - 172800;

        if ($ahora >= $limiteCancelacion) {
            return [
                'exito' => false,
                'mensaje' => 'Solo se puede cancelar con al menos 48 horas de anticipación. Debe asistir a la cita o se registrará como no asistida.'
            ];
        }

        return ['exito' => true, 'mensaje' => ''];
    }

    /**
     * Marca automáticamente como canceladas las citas confirmadas que ya vencieron.
     */
    public function autoCancelarCitasVencidasPorPaciente($id_paciente)
    {
        $ahora = date('Y-m-d H:i:s');
        $stmt = mysqli_prepare(
            $this->conexion,
            "UPDATE citas
             SET estado = 'Cancelada'
             WHERE id_paciente = ? AND estado = 'Confirmada' AND CONCAT(fecha, ' ', hora) < ?"
        );
        mysqli_stmt_bind_param($stmt, 'is', $id_paciente, $ahora);
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado;
    }

    /**
     * Reagendar una cita cancelada (nueva fecha/hora, vuelve a 'Confirmada')
     */
    public function reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico = null)
    {
        // Obtener la cita original
        $cita = $this->obtenerCitaPorId($id_cita);
        if (!$cita || $cita['estado'] !== 'Cancelada') {
            return ['exito' => false, 'mensaje' => 'Solo se pueden reagendar citas canceladas.'];
        }

        $medico_id = $id_medico ?: $cita['id_medico'];

        // Verificar disponibilidad en la nueva franja
        if (!$this->estaDisponible($medico_id, $nueva_fecha, $nueva_hora)) {
            return ['exito' => false, 'mensaje' => 'La nueva franja horaria no está disponible.'];
        }

        $stmt = mysqli_prepare(
            $this->conexion,
            "UPDATE citas SET fecha = ?, hora = ?, estado = 'Confirmada', id_medico = ? WHERE id_cita = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ssii', $nueva_fecha, $nueva_hora, $medico_id, $id_cita);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return ['exito' => true, 'mensaje' => 'Cita reagendada exitosamente.'];
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Error al reagendar: ' . $error];
        }
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS (para reportes)
    // ──────────────────────────────────────

    /**
     * Contar citas por estado
     */
    public function contarPorEstado()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT estado, COUNT(*) as total FROM citas GROUP BY estado"
        );
        $conteo = ['Confirmada' => 0, 'Atendida' => 0, 'Cancelada' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $conteo[$fila['estado']] = (int) $fila['total'];
        }
        return $conteo;
    }

    /**
     * Contar citas por médico
     */
    public function contarPorMedico()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT m.nombre, m.apellido, m.especialidad, COUNT(c.id_cita) as total
             FROM citas c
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

    /**
     * Contar citas por mes (últimos 6 meses)
     */
    public function contarPorMes()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes,
                    DATE_FORMAT(fecha, '%M %Y') as mes_nombre,
                    COUNT(*) as total
             FROM citas
             WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes
             ORDER BY mes ASC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Contar citas por mes y estado
     */
    public function contarPorMesEstado()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes, estado, COUNT(*) as total
             FROM citas
             WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes, estado
             ORDER BY mes ASC"
        );
        $datos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
        return $datos;
    }

    /**
     * Total de citas en el sistema
     */
    public function contarTotal()
    {
        $resultado = mysqli_query($this->conexion, "SELECT COUNT(*) as total FROM citas");
        $fila = mysqli_fetch_assoc($resultado);
        return (int) $fila['total'];
    }

    /**
     * Citas del día actual
     */
    public function citasDeHoy()
    {
        $resultado = mysqli_query(
            $this->conexion,
            "SELECT c.*,
                    p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    m.nombre AS medico_nombre, m.apellido AS medico_apellido
             FROM citas c
             INNER JOIN usuarios p ON c.id_paciente = p.id_usuario
             INNER JOIN usuarios m ON c.id_medico = m.id_usuario
             WHERE c.fecha = CURDATE() AND c.estado = 'Confirmada'
             ORDER BY c.hora ASC"
        );
        $citas = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $citas[] = $fila;
        }
        return $citas;
    }
}
?>