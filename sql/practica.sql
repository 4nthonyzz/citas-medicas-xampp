-- ============================================
-- SISTEMA DE GESTIÓN HOSPITALARIA
-- Base de datos: practica
-- Autor: Sistema MVC PHP
-- ============================================

DROP DATABASE IF EXISTS practica;
CREATE DATABASE practica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE practica;

-- ============================================
-- TABLA: usuarios
-- Maneja 3 roles: Administrador, Medico, Paciente
-- ============================================
CREATE TABLE usuarios (
    id_usuario      INT AUTO_INCREMENT PRIMARY KEY,
    cedula          VARCHAR(20)  NOT NULL UNIQUE,
    nombre          VARCHAR(100) NOT NULL,
    apellido        VARCHAR(100) NOT NULL,
    email           VARCHAR(150) DEFAULT NULL,
    telefono        VARCHAR(20)  DEFAULT NULL,
    direccion       VARCHAR(255) DEFAULT NULL,
    contrasena      VARCHAR(255) NOT NULL,
    rol             ENUM('Administrador','Medico','Paciente') NOT NULL,
    especialidad    VARCHAR(100) DEFAULT NULL COMMENT 'Solo aplica para rol Medico',
    estado          TINYINT(1)   DEFAULT 1 COMMENT '1=Activo, 0=Inactivo',
    fecha_registro  DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: citas
-- Agendamiento de citas médicas con franjas de 1 hora
-- Estado por defecto: Confirmada
-- Constraint UNIQUE para evitar doble reserva
-- ============================================
CREATE TABLE citas (
    id_cita         INT AUTO_INCREMENT PRIMARY KEY,
    fecha           DATE NOT NULL,
    hora            TIME NOT NULL COMMENT 'Franjas: 08:00 a 16:00 (9 intervalos de 1h)',
    estado          ENUM('Confirmada','Atendida','Cancelada') DEFAULT 'Confirmada',
    id_paciente     INT NOT NULL,
    id_medico       INT NOT NULL,
    fecha_creacion  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_paciente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_medico)   REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    UNIQUE KEY uk_medico_fecha_hora (id_medico, fecha, hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: atenciones
-- Historial clínico: diagnóstico + receta médica
-- Relación 1:1 con citas (UNIQUE en id_cita)
-- ============================================
CREATE TABLE atenciones (
    id_atencion     INT AUTO_INCREMENT PRIMARY KEY,
    id_cita         INT NOT NULL UNIQUE,
    diagnostico     TEXT NOT NULL,
    receta_medica   TEXT NOT NULL,
    fecha_atencion  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DATOS INICIALES DE PRUEBA
-- Contraseñas almacenadas con SHA2-256
-- ============================================

-- Administrador del sistema (cédula: admin / contraseña: admin123)
INSERT INTO usuarios (cedula, nombre, apellido, contrasena, rol, estado) VALUES
('admin', 'Administrador', 'Sistema', SHA2('admin123', 256), 'Administrador', 1);

-- Médicos de ejemplo (contraseña: medico123)
INSERT INTO usuarios (cedula, nombre, apellido, email, telefono, contrasena, rol, especialidad, estado) VALUES
('1234567890', 'Carlos',  'Mendoza',  'carlos.mendoza@hospital.com',  '0991234567', SHA2('medico123', 256),  'Medico', 'Medicina General', 1),
('0987654321', 'María',   'Fernández','maria.fernandez@hospital.com', '0997654321', SHA2('medico123', 256),  'Medico', 'Pediatría',        1),
('1357924680', 'Roberto', 'Guzmán',   'roberto.guzman@hospital.com',  '0993579246', SHA2('medico123', 256),  'Medico', 'Cardiología',      1);

-- Pacientes de ejemplo (contraseña: paciente123)
INSERT INTO usuarios (cedula, nombre, apellido, email, telefono, direccion, contrasena, rol, estado) VALUES
('1122334455', 'Juan',    'Pérez',   'juan.perez@email.com',   '0981122334', 'Av. Principal 123',     SHA2('paciente123', 256), 'Paciente', 1),
('5544332211', 'Ana',     'López',   'ana.lopez@email.com',    '0985544332', 'Calle Secundaria 456',  SHA2('paciente123', 256), 'Paciente', 1),
('6677889900', 'Pedro',   'Ramírez', 'pedro.ramirez@email.com','0986677889', 'Urbanización Norte 78', SHA2('paciente123', 256), 'Paciente', 1);
