<?php
/**
 * AuthController.php
 * Controlador de Autenticación: Login, Logout y manejo de sesiones.
 * Redirige al panel correspondiente según el rol del usuario.
 */
session_start();

require_once __DIR__ . '/../config/Cconexiones.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';

$usuarioModel = new UsuarioModel($conexion);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ──────────────────────────────────────
    // LOGIN
    // ──────────────────────────────────────
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../Index.html');
            exit;
        }

        $cedula    = trim($_POST['cedula'] ?? '');
        $contrasena = trim($_POST['contrasena'] ?? '');

        // Validaciones básicas
        if (empty($cedula) || empty($contrasena)) {
            header('Location: ../Index.html?error=' . urlencode('Todos los campos son obligatorios.'));
            exit;
        }

        // Intentar autenticación
        $usuario = $usuarioModel->login($cedula, $contrasena);

        if ($usuario) {
            // Crear sesión
            $_SESSION['id_usuario']   = $usuario['id_usuario'];
            $_SESSION['cedula']       = $usuario['cedula'];
            $_SESSION['nombre']       = $usuario['nombre'];
            $_SESSION['apellido']     = $usuario['apellido'];
            $_SESSION['rol']          = $usuario['rol'];
            $_SESSION['especialidad'] = $usuario['especialidad'] ?? '';
            $_SESSION['email']        = $usuario['email'] ?? '';

            // Redirigir según rol
            switch ($usuario['rol']) {
                case 'Administrador':
                    header('Location: AdminController.php?action=dashboard');
                    break;
                case 'Medico':
                    header('Location: MedicoController.php?action=dashboard');
                    break;
                case 'Paciente':
                    header('Location: PacienteController.php?action=dashboard');
                    break;
                default:
                    header('Location: ../Index.html?error=' . urlencode('Rol no reconocido.'));
                    break;
            }
            exit;
        } else {
            header('Location: ../Index.html?error=' . urlencode('Cédula o contraseña incorrectos.'));
            exit;
        }
        break;

    // ──────────────────────────────────────
    // LOGOUT
    // ──────────────────────────────────────
    case 'logout':
        // Destruir todas las variables de sesión
        $_SESSION = [];

        // Destruir la cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
        header('Location: ../Index.html?msg=' . urlencode('Sesión cerrada exitosamente.'));
        exit;
        break;

    // ──────────────────────────────────────
    // DEFAULT: Redirigir al login
    // ──────────────────────────────────────
    default:
        header('Location: ../Index.html');
        exit;
        break;
}
?>
