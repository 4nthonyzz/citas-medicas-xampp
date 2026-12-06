# Sistema de Gestión y Agendamiento de Citas Médicas

<p align="center">
  <img src="docs/assets/reagendar-cita.jpg" width="850" alt="Interfaz de reagendamiento de citas y disponibilidad del médico">
</p>

<p align="center"><strong>Aplicación web académica de gestión hospitalaria</strong><br>ESPOCH · Ingeniería de Software · Aplicaciones Informáticas I</p>

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)

[Instalación local](#instalación-local) · [Capturas](#capturas-de-la-aplicación) · [Arquitectura](#estructura-del-proyecto) · [Limitaciones](#alcance-y-limitaciones)

## Descripción

Sistema web que simula el flujo de citas médicas de un centro hospitalario, desde la gestión de usuarios y la disponibilidad horaria hasta el registro de atenciones, el seguimiento de pacientes y la generación de reportes PDF. Cuenta con interfaces diferenciadas para administrador, médico y paciente.

Desarrollado como proyecto académico de quinto semestre de Ingeniería de Software en la Escuela Superior Politécnica de Chimborazo (ESPOCH), Riobamba, Ecuador.

## Funcionalidades

| Rol | Funcionalidades |
| --- | --- |
| Administrador | Panel de estadísticas, creación y gestión de usuarios, agendamiento y reagendamiento, consultas y reportes PDF. |
| Médico | Agenda de citas pendientes, registro de atenciones, historial de pacientes, reagendamiento, citas de seguimiento y fichas de evolución. |
| Paciente | Agendamiento por especialidad, médico y horario, consulta de citas, reagendamiento, cancelación, historial y ticket PDF. |

### Reglas de negocio

- Consulta de disponibilidad por médico y fecha.
- Restricción de 24 horas entre citas según la lógica de agendamiento implementada.
- Cancelación con al menos 48 horas de anticipación.
- Control de reservas duplicadas mediante una restricción única de médico, fecha y hora en la base de datos.
- Estados de cita: confirmada, atendida y cancelada.

### Reagendamiento y consistencia (actualización del 2 de diciembre de 2026)

- Reagendamiento transaccional sobre la misma cita, sin cancelar previamente ni cambiar el paciente o el médico en el flujo médico.
- Verificación de titularidad, estado e historial de atención; bloqueo de la fila y reversión ante errores.
- Control de conflictos de horario mediante la restricción única de la base de datos.
- La configuración establece la zona horaria `America/Guayaquil`.

### Reportes y datos

Los módulos incluyen estadísticas de citas, reportes de pacientes, historiales y fichas clínicas de ejemplo. Chart.js se utiliza para visualizaciones y FPDF 1.82 para documentos PDF.

## Capturas de la aplicación

Capturas proporcionadas por el autor, correspondientes a un entorno local de pruebas. No constituyen una demostración alojada ni acreditan una nueva ejecución de pruebas.

| Inicio de sesión | Mis citas — paciente |
| :---: | :---: |
| <img src="docs/assets/login.jpg" width="420" alt="Pantalla de inicio de sesión"> | <img src="docs/assets/mis-citas.jpg" width="420" alt="Listado de citas y acciones del paciente"> |

La captura de portada muestra el reagendamiento de una cita, con horarios libres, ocupados y seleccionados.

## Tecnologías

| Componente | Tecnología |
| --- | --- |
| Backend | PHP, MySQLi |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap, Bootstrap Icons |
| Base de datos | MySQL / MariaDB |
| Gráficos y reportes | Chart.js, FPDF 1.82 |
| Entorno local | Apache, XAMPP, phpMyAdmin |

## Instalación local

### 1. Requisitos

- [XAMPP](https://www.apachefriends.org/) con Apache, PHP, MySQL/MariaDB y la extensión MySQLi (con soporte para `mysqli_stmt_get_result`).
- Git (opcional si descargas el ZIP del repositorio).
- Navegador web moderno.

### 2. Descargar el código

En Windows, abre una terminal y ejecuta:

```bat
cd /d C:\xampp\htdocs
git clone https://github.com/4nthonyzz/citas-medicas-xampp.git
```

### 3. Importar la base de datos

1. Inicia Apache y MySQL desde el panel de XAMPP.
2. Abre [phpMyAdmin](http://localhost/phpmyadmin/).
3. En la opción **Importar**, selecciona [`sql/practica.sql`](sql/practica.sql) dentro del repositorio.
4. Ejecuta el script. Crea la base `practica`, sus tablas y cuentas de ejemplo.

> [!WARNING]
> El script contiene `DROP DATABASE IF EXISTS practica`. No lo ejecutes sobre una base de datos que necesites conservar sin realizar una copia de seguridad. Utiliza un entorno exclusivo de pruebas.

### 4. Revisar la conexión

El archivo real de configuración es [`config/Cconexiones.php`](config/Cconexiones.php). La configuración predeterminada de desarrollo utiliza `localhost`, usuario `root`, contraseña vacía y la base `practica`.

Si tu entorno local usa otros valores, ajusta ese archivo. No utilices esta configuración para producción.

### 5. Abrir la aplicación

[http://localhost/citas-medicas-xampp/Index.html](http://localhost/citas-medicas-xampp/Index.html)

Se utiliza `Index.html` explícitamente, respetando las mayúsculas del nombre del archivo.

## Cuentas de prueba

El script SQL incluye usuarios de ejemplo para los tres roles. Consulta las sentencias `INSERT INTO` y sus comentarios en [`sql/practica.sql`](sql/practica.sql). No uses datos ni contraseñas reales.

**Incidencia conocida de la versión local revisada:** el administrador inicial usa el identificador `admin`, pero el formulario de inicio de sesión exige diez dígitos. Hasta corregir esta validación, puedes usar un identificador numérico ficticio para esa cuenta en tu base local de pruebas. Después de importar el SQL, ejecuta en phpMyAdmin:

```sql
USE practica;
UPDATE usuarios SET cedula = '0000000001'
WHERE cedula = 'admin' AND rol = 'Administrador';
```

Usa ese identificador y la contraseña de prueba documentada en el SQL. Este ajuste no modifica la contraseña ni el rol y debe hacerse exclusivamente en una base de pruebas nueva. La alternativa permanente es adaptar la validación del login para admitir también el identificador de administrador.

## Estructura del proyecto

```text
citas-medicas-xampp/
├── Index.html          # Inicio de sesión
├── config/             # Configuración MySQLi
├── controller/         # Autenticación, citas, roles y reportes
├── Models/             # Acceso a datos y lógica del dominio
├── view/               # Vistas de administrador, médico y paciente
├── public/             # CSS, JavaScript y fuentes locales
├── sql/practica.sql    # Esquema y datos de prueba
├── fpdf182/            # Biblioteca para generación PDF
└── docs/assets/        # Capturas de la aplicación
```

La organización separa modelos, controladores y vistas siguiendo un enfoque MVC. La base de datos utiliza las tablas `usuarios`, `citas` y `atenciones`, relacionadas mediante claves foráneas.

## Validación documentada

El informe `REPORTE_CORRECCION_REAGENDAMIENTO.md` incluido en la versión local del 2 de diciembre de 2026 registra 12 casos repetidos tres veces (36 ejecuciones conformes), con PHP 8.2.12, MariaDB 10.4.32 y Chrome 158 en un entorno aislado. Incluye pruebas de titularidad, horarios ocupados, fechas inválidas, reversión de transacciones y concurrencia. Estos resultados corresponden al informe de esa versión, no a una nueva ejecución.

## Validación sugerida

Después de instalar, comprueba el acceso de los tres roles, la creación de citas, la disponibilidad, las restricciones temporales, el reagendamiento, la cancelación, el registro de atenciones y la exportación de PDF. Estas son pruebas recomendadas, no una declaración de resultados ejecutados en esta revisión.

## Alcance y limitaciones

Proyecto académico para ejecución local con datos ficticios; no es un sistema clínico listo para producción. Antes de un despliegue real, se requiere una revisión de seguridad, privacidad y protección de datos, especialmente de la autorización de endpoints, las contraseñas (migración de SHA-256 a `password_hash` / `password_verify`), sesiones, CSRF, configuración y manejo de datos sanitarios.

No se ha verificado una versión pública desplegada. GitHub Pages no ejecuta el backend PHP ni la base de datos MySQL.

## Contexto académico y licencia

Proyecto desarrollado para Aplicaciones Informáticas I, quinto semestre de Ingeniería de Software, ESPOCH, Riobamba, Ecuador. El repositorio no contiene una licencia independiente del proyecto; no se presume una licencia de software libre. FPDF incluye su propio archivo de licencia.
