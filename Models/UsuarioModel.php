<?php
/**
 * UsuarioModel.php
 * Modelo para gestión de usuarios del sistema hospitalario.
 * Maneja autenticación, CRUD y consultas de usuarios.
 * Usa MySQLi con sentencias preparadas.
 */
class UsuarioModel {

    private $conexion;

    /**
     * Constructor: recibe la conexión MySQLi
     */
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    // ──────────────────────────────────────
    // AUTENTICACIÓN
    // ──────────────────────────────────────

    /**
     * Autenticar usuario por cédula y contraseña (SHA-256)
     * @param string $cedula
     * @param string $contrasena (texto plano, se hashea internamente)
     * @return array|null Datos del usuario o null si falla
     */
    public function login($cedula, $contrasena) {
        $hash = hash('sha256', $contrasena);
        $stmt = mysqli_prepare($this->conexion,
            "SELECT id_usuario, cedula, nombre, apellido, email, telefono,
                    direccion, rol, especialidad, estado
             FROM usuarios
             WHERE cedula = ? AND contrasena = ? AND estado = 1"
        );
        mysqli_stmt_bind_param($stmt, 'ss', $cedula, $hash);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $usuario ?: null;
    }

    // ──────────────────────────────────────
    // CREAR USUARIO
    // ──────────────────────────────────────

    /**
     * Crear un nuevo usuario (Paciente o Médico)
     * @param array $datos [cedula, nombre, apellido, email, telefono, direccion, contrasena, rol, especialidad]
     * @return array ['exito' => bool, 'mensaje' => string, 'id' => int|null]
     */
    public function crearUsuario($datos) {
        // Verificar si la cédula ya existe
        if ($this->obtenerUsuarioPorCedula($datos['cedula'])) {
            return ['exito' => false, 'mensaje' => 'La cédula ya está registrada en el sistema.', 'id' => null];
        }

        $hash = hash('sha256', $datos['contrasena']);
        $especialidad = isset($datos['especialidad']) ? $datos['especialidad'] : null;

        $stmt = mysqli_prepare($this->conexion,
            "INSERT INTO usuarios (cedula, nombre, apellido, email, telefono, direccion, contrasena, rol, especialidad)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sssssssss',
            $datos['cedula'],
            $datos['nombre'],
            $datos['apellido'],
            $datos['email'],
            $datos['telefono'],
            $datos['direccion'],
            $hash,
            $datos['rol'],
            $especialidad
        );

        if (mysqli_stmt_execute($stmt)) {
            $id = mysqli_insert_id($this->conexion);
            mysqli_stmt_close($stmt);
            return ['exito' => true, 'mensaje' => 'Usuario creado exitosamente.', 'id' => $id];
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Error al crear usuario: ' . $error, 'id' => null];
        }
    }

    // ──────────────────────────────────────
    // LEER USUARIOS
    // ──────────────────────────────────────

    /**
     * Obtener usuario por ID
     */
    public function obtenerUsuarioPorId($id) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT * FROM usuarios WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $usuario;
    }

    /**
     * Obtener usuario por cédula
     */
    public function obtenerUsuarioPorCedula($cedula) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT * FROM usuarios WHERE cedula = ?"
        );
        mysqli_stmt_bind_param($stmt, 's', $cedula);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $usuario;
    }

    /**
     * Listar usuarios filtrados por rol (opcional)
     * @param string|null $rol  Filtrar por rol: 'Medico', 'Paciente', 'Administrador'
     * @return array Lista de usuarios
     */
    public function obtenerUsuarios($rol = null) {
        if ($rol) {
            $stmt = mysqli_prepare($this->conexion,
                "SELECT id_usuario, cedula, nombre, apellido, email, telefono,
                        direccion, rol, especialidad, estado, fecha_registro
                 FROM usuarios WHERE rol = ? ORDER BY fecha_registro DESC"
            );
            mysqli_stmt_bind_param($stmt, 's', $rol);
        } else {
            $stmt = mysqli_prepare($this->conexion,
                "SELECT id_usuario, cedula, nombre, apellido, email, telefono,
                        direccion, rol, especialidad, estado, fecha_registro
                 FROM usuarios ORDER BY fecha_registro DESC"
            );
        }
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuarios = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $usuarios[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $usuarios;
    }

    /**
     * Obtener lista de médicos activos
     */
    public function obtenerMedicos() {
        return $this->obtenerUsuariosActivos('Medico');
    }

    /**
     * Obtener lista de pacientes activos
     */
    public function obtenerPacientes() {
        return $this->obtenerUsuariosActivos('Paciente');
    }

    /**
     * Obtener usuarios activos por rol
     */
    private function obtenerUsuariosActivos($rol) {
        $stmt = mysqli_prepare($this->conexion,
            "SELECT id_usuario, cedula, nombre, apellido, email, telefono,
                    direccion, especialidad
             FROM usuarios WHERE rol = ? AND estado = 1 ORDER BY apellido ASC"
        );
        mysqli_stmt_bind_param($stmt, 's', $rol);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuarios = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $usuarios[] = $fila;
        }
        mysqli_stmt_close($stmt);
        return $usuarios;
    }

    // ──────────────────────────────────────
    // ACTUALIZAR USUARIO
    // ──────────────────────────────────────

    /**
     * Actualizar datos de un usuario
     */
    public function actualizarUsuario($id, $datos) {
        $campos = [];
        $tipos = '';
        $valores = [];

        // Campos actualizables
        $permitidos = ['nombre', 'apellido', 'email', 'telefono', 'direccion', 'especialidad', 'estado'];
        foreach ($permitidos as $campo) {
            if (isset($datos[$campo])) {
                $campos[] = "$campo = ?";
                $tipos .= ($campo === 'estado') ? 'i' : 's';
                $valores[] = $datos[$campo];
            }
        }

        // Cambio de contraseña (opcional)
        if (!empty($datos['contrasena'])) {
            $campos[] = "contrasena = ?";
            $tipos .= 's';
            $valores[] = hash('sha256', $datos['contrasena']);
        }

        if (empty($campos)) {
            return ['exito' => false, 'mensaje' => 'No hay datos para actualizar.'];
        }

        $tipos .= 'i';
        $valores[] = $id;

        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id_usuario = ?";
        $stmt = mysqli_prepare($this->conexion, $sql);
        mysqli_stmt_bind_param($stmt, $tipos, ...$valores);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return ['exito' => true, 'mensaje' => 'Usuario actualizado exitosamente.'];
        } else {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['exito' => false, 'mensaje' => 'Error al actualizar: ' . $error];
        }
    }

    /**
     * Desactivar/Activar un usuario (soft delete)
     */
    public function cambiarEstado($id, $estado) {
        $stmt = mysqli_prepare($this->conexion,
            "UPDATE usuarios SET estado = ? WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $estado, $id);
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado;
    }

    // ──────────────────────────────────────
    // ESTADÍSTICAS
    // ──────────────────────────────────────

    /**
     * Contar usuarios por rol
     * @return array ['Administrador' => n, 'Medico' => n, 'Paciente' => n]
     */
    public function contarPorRol() {
        $resultado = mysqli_query($this->conexion,
            "SELECT rol, COUNT(*) as total FROM usuarios WHERE estado = 1 GROUP BY rol"
        );
        $conteo = ['Administrador' => 0, 'Medico' => 0, 'Paciente' => 0];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $conteo[$fila['rol']] = (int)$fila['total'];
        }
        return $conteo;
    }

    /**
     * Contar total de usuarios activos
     */
    public function contarActivos() {
        $resultado = mysqli_query($this->conexion,
            "SELECT COUNT(*) as total FROM usuarios WHERE estado = 1"
        );
        $fila = mysqli_fetch_assoc($resultado);
        return (int)$fila['total'];
    }
}
?>
