<?php
/**
 * CitasController.php
 * Controlador de Citas: Endpoints AJAX para disponibilidad,
 * búsqueda de pacientes por cédula y operaciones compartidas.
 * Retorna JSON para las peticiones AJAX del frontend.
 */
session_start();

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/CitaModel.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';

$citaModel    = new CitaModel($conexion);
$usuarioModel = new UsuarioModel($conexion);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Establecer header JSON para respuestas AJAX
header('Content-Type: application/json; charset=utf-8');

switch ($action) {

    // ──────────────────────────────────────
    // OBTENER DISPONIBILIDAD HORARIA (AJAX)
    // GET: ?action=disponibilidad&id_medico=X&fecha=YYYY-MM-DD
    // ──────────────────────────────────────
    case 'disponibilidad':
        $id_medico = intval($_GET['id_medico'] ?? 0);
        $fecha     = $_GET['fecha'] ?? '';

        if ($id_medico <= 0 || empty($fecha)) {
            echo json_encode(['error' => 'Parámetros incompletos.']);
            exit;
        }

        // Validar formato de fecha
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            echo json_encode(['error' => 'Formato de fecha inválido.']);
            exit;
        }

        $disponibilidad = $citaModel->obtenerDisponibilidad($id_medico, $fecha);
        echo json_encode([
            'exito'          => true,
            'disponibilidad' => $disponibilidad,
            'fecha'          => $fecha,
            'id_medico'      => $id_medico
        ]);
        break;

    // ──────────────────────────────────────
    // BUSCAR PACIENTE POR CÉDULA (AJAX - Admin)
    // GET: ?action=buscar_paciente&cedula=XXXXX
    // ──────────────────────────────────────
    case 'buscar_paciente':
        try {
            // Solo Admin puede buscar pacientes por cédula
            if ($_SESSION['rol'] !== 'Administrador') {
                http_response_code(403);
                echo json_encode(['error' => 'No autorizado.']);
                exit;
            }

            $cedula = trim($_GET['cedula'] ?? '');
            if (empty($cedula)) {
                echo json_encode(['error' => 'Ingrese un número de cédula.']);
                exit;
            }

            $paciente = $usuarioModel->obtenerUsuarioPorCedula($cedula);

            if ($paciente && $paciente['rol'] === 'Paciente' && $paciente['estado'] == 1) {
                echo json_encode([
                    'exito'    => true,
                    'paciente' => [
                        'id'       => $paciente['id_usuario'],
                        'cedula'   => $paciente['cedula'],
                        'nombre'   => $paciente['nombre'],
                        'apellido' => $paciente['apellido'],
                        'email'    => $paciente['email'],
                        'telefono' => $paciente['telefono']
                    ]
                ]);
            } else {
                echo json_encode([
                    'exito'   => false,
                    'mensaje' => 'No se encontró un paciente activo con esa cédula.'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'exito' => false,
                'error' => 'Error en el servidor: ' . $e->getMessage()
            ]);
        }
        break;

    // ──────────────────────────────────────
    // OBTENER CITA ACTUAL DEL PACIENTE (Para reagendar)
    // GET: ?action=cita_actual_paciente&id_paciente=X
    // ──────────────────────────────────────
    case 'cita_actual_paciente':
        $id_paciente = intval($_GET['id_paciente'] ?? 0);
        if ($id_paciente <= 0) {
            echo json_encode(['error' => 'ID de paciente inválido.']);
            exit;
        }

        $citas = $citaModel->obtenerCitasPorPaciente($id_paciente);
        $cita_actual = null;
        // Buscar la primera cita confirmada
        foreach ($citas as $c) {
            if ($c['estado'] === 'Confirmada') {
                $cita_actual = $c;
                break;
            }
        }

        if ($cita_actual) {
            echo json_encode(['exito' => true, 'cita' => $cita_actual]);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'El paciente no tiene citas activas (Confirmadas).']);
        }
        break;

    // ──────────────────────────────────────
    // AGENDAR CITA (POST AJAX)
    // ──────────────────────────────────────
    case 'agendar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Método no permitido.']);
            exit;
        }

        $datos = [
            'fecha'       => trim($_POST['fecha'] ?? ''),
            'hora'        => trim($_POST['hora'] ?? ''),
            'id_paciente' => intval($_POST['id_paciente'] ?? 0),
            'id_medico'   => intval($_POST['id_medico'] ?? 0)
        ];

        // Validaciones
        if (empty($datos['fecha']) || empty($datos['hora']) || $datos['id_paciente'] <= 0 || $datos['id_medico'] <= 0) {
            echo json_encode(['exito' => false, 'mensaje' => 'Todos los campos son obligatorios.']);
            exit;
        }

        // Verificar permisos: Admin puede agendar a cualquiera, Paciente solo a sí mismo
        if ($_SESSION['rol'] === 'Paciente' && $datos['id_paciente'] != $_SESSION['id_usuario']) {
            echo json_encode(['exito' => false, 'mensaje' => 'No puede agendar citas para otros pacientes.']);
            exit;
        }

        // Médico solo puede agendar seguimiento al paciente que está atendiendo
        if ($_SESSION['rol'] === 'Medico') {
            $datos['id_medico'] = $_SESSION['id_usuario'];
        }

        $resultado = $citaModel->crearCita($datos);
        echo json_encode($resultado);
        break;

    // ──────────────────────────────────────
    // CANCELAR CITA (POST AJAX)
    // ──────────────────────────────────────
    case 'cancelar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Método no permitido.']);
            exit;
        }

        $id_cita = intval($_POST['id_cita'] ?? 0);
        if ($id_cita <= 0) {
            echo json_encode(['exito' => false, 'mensaje' => 'ID de cita inválido.']);
            exit;
        }

        // Solo Admin puede cancelar directamente
        if ($_SESSION['rol'] !== 'Administrador') {
            echo json_encode(['exito' => false, 'mensaje' => 'Solo el Administrador puede cancelar citas.']);
            exit;
        }

        $resultado = $citaModel->cancelarCita($id_cita);
        echo json_encode([
            'exito'   => $resultado,
            'mensaje' => $resultado ? 'Cita cancelada exitosamente.' : 'Error al cancelar la cita.'
        ]);
        break;

    // ──────────────────────────────────────
    // REAGENDAR CITA (POST AJAX - Solo Admin)
    // ──────────────────────────────────────
    case 'reagendar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Método no permitido.']);
            exit;
        }

        // Admin o Médico pueden reagendar
        if (!in_array($_SESSION['rol'], ['Administrador', 'Medico'])) {
            echo json_encode(['exito' => false, 'mensaje' => 'No autorizado para reagendar.']);
            exit;
        }

        $id_cita     = intval($_POST['id_cita'] ?? 0);
        $nueva_fecha = trim($_POST['nueva_fecha'] ?? '');
        $nueva_hora  = trim($_POST['nueva_hora'] ?? '');
        $id_medico   = intval($_POST['id_medico'] ?? 0);

        if ($id_cita <= 0 || empty($nueva_fecha) || empty($nueva_hora)) {
            echo json_encode(['exito' => false, 'mensaje' => 'Datos incompletos para reagendar.']);
            exit;
        }

        $resultado = $citaModel->reagendarCita($id_cita, $nueva_fecha, $nueva_hora, $id_medico > 0 ? $id_medico : null);
        echo json_encode($resultado);
        break;

    // ──────────────────────────────────────
    // OBTENER MÉDICOS (AJAX)
    // ──────────────────────────────────────
    case 'obtener_medicos':
        $medicos = $usuarioModel->obtenerMedicos();
        echo json_encode(['exito' => true, 'medicos' => $medicos]);
        break;

    // ──────────────────────────────────────
    // DEFAULT
    // ──────────────────────────────────────
    default:
        echo json_encode(['error' => 'Acción no válida.']);
        break;
}
?>
