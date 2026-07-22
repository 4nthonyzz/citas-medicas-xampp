# 🏥 Sistema de Gestión y Agendamiento de Citas Médicas

![PHP](https://img.shields.io/badge/PHP-7.4%20%7C%208.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

Aplicación web desarrollada como proyecto académico para la simulación y gestión integral del flujo de citas médicas en un centro hospitalario. El sistema permite la administración de usuarios por roles (Administrador, Médico y Paciente), el agendamiento y reprogramación de citas, emisión de fichas de cancelación y generación de reportes.

---

## 🎓 Contexto Académico

* **Institución:** Escuela Superior Politécnica de Chimborazo (ESPOCH)
* **Sede:** Riobamba, Ecuador
* **Carrera:** Ingeniería de Software
* **Nivel:** Quinto Semestre
* **Asignatura:** Aplicaciones Informáticas I

---

## ✨ Características Principales

### 👥 1. Gestión de Roles y Permisos
* **Administrador (Módulo Central):**
  * Cuenta maestra predeterminada inicializada directamente desde el script de la base de datos.
  * Módulo de registro y alta de nuevos usuarios diferenciados por rol: **Médicos** y **Pacientes / Clientes**.
  * Control general del catálogo de personal médico y administración de accesos.
* **Médicos:**
  * Autenticación individual para consultar agenda médica e itinerario de citas asignadas.
  * Seguimiento de pacientes programados.
* **Pacientes / Clientes:**
  * Registro e inicio de sesión para agendamiento autónomo de citas médicas.
  * Consulta de estado de citas agendadas en tiempo real.

### 📅 2. Control Integral de Citas
* **Agendamiento:** Asignación de especialidad, médico, fecha y horario.
* **Reagendamiento:** Modificación y actualización de fechas/horas para citas activas.
* **Cancelación con Ficha:** Proceso de anulación de cita con generación de comprobante o **ficha de cancelación** justificativa.
* **Reportes y Consultas:** Visualización de fichas de resumen y estado general de atenciones.

---

## 🛠️ Tecnologías Utilizadas

* **Servidor Web Local:** XAMPP (Apache)
* **Lenguaje Backend:** PHP
* **Base de Datos:** MySQL / MariaDB (gestión vía phpMyAdmin)
* **Frontend:** HTML5, CSS3, JavaScript (Vanilla / Interacción dinámica)

---

## 🔑 Datos Iniciales y Credenciales de Prueba

El script `.sql` ubicado en la carpeta `database/` contiene la estructura relacional y los **datos de prueba inicializados** para ejecutar la aplicación inmediatamente tras la importación:

| Rol | Usuario / Credencial Inicial | Descripción / Función |
| :--- | :--- | :--- |
| **Administrador** | *Incluido en el script SQL* | Permite ingresar al panel principal para crear las cuentas de Médicos y Pacientes. |
| **Médico** | *Generado vía Admin* | Acceso al panel de atención médica y consulta de citas. |
| **Paciente** | *Generado vía Admin / Registro* | Acceso al panel de agendamiento, reagendamiento y cancelación. |

> **Nota:** Puedes consultar las sentencias `INSERT INTO` al final del archivo `.sql` para verificar las credenciales exactas del usuario Administrador registrado.

---

## 🚀 Guía de Instalación y Despliegue Local

Sigue estos pasos para ejecutar el proyecto en tu máquina local:

### 1. Requisitos Previos
* Tener instalado [XAMPP](https://www.apachefriends.org/) (con Apache y MySQL activos).
* Disponer de Git en tu sistema.

### 2. Clonar el Repositorio
Clona este proyecto dentro de la carpeta `htdocs` de XAMPP:

```bash
cd C:\xampp\htdocs
git clone https://github.com/4nthonyzz/citas-medicas-xampp.git
```

### 3. Configuración de la Base de Datos
1. Inicia los servicios **Apache** y **MySQL** desde el XAMPP Control Panel.
2. Ingresa a `http://localhost/phpmyadmin` en tu navegador.
3. Crea una nueva base de datos (por ejemplo: `citas_medicas_db`).
4. Haz clic en **Importar** y selecciona el archivo SQL ubicado en la ruta:
   `C:\xampp\htdocs\citas-medicas-xampp\database\citas_medicas.sql`
5. Haz clic en **Continuar** para ejecutar el script e importar las tablas y datos iniciales.

### 4. Ajustar Conexión PHP
Asegúrate de que tu archivo de conexión (ejemplo: `conexion.php`) contenga los parámetros correctos de tu entorno local:

```php
$host = "localhost";
$user = "root";      // Usuario por defecto en XAMPP
$pass = "";          // Contraseña vacía por defecto
$db   = "citas_medicas_db";
```

### 5. Ejecución
Abre tu navegador e ingresa a la siguiente dirección:
`http://localhost/citas-medicas-xampp`

---

## 📄 Licencia y Uso Académico

Este proyecto fue desarrollado con fines exclusivamente académicos para la asignatura de **Aplicaciones Informáticas I** de la **ESPOCH**. Queda libre su consulta y adaptación para propósitos educativos.
