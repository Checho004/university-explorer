- Explorador de Universidades del Mundo
Aplicación fullstack PHP-JavaScript que permite explorar universidades por país, generar PDFs y mantener un historial de descargas.
- Características

✅ Sistema de autenticación con PHP Sessions
✅ Búsqueda de universidades por país (API externa)
✅ Generación de PDFs con jsPDF
✅ Almacenamiento de PDFs en el servidor
✅ Registro de descargas en base de datos MySQL
✅ Historial de descargas por usuario
✅ Interfaz responsive y moderna

- Tecnologías utilizadas
Frontend

HTML5
CSS3 (Vanilla)
JavaScript (Vanilla)
jsPDF 2.5.1

Backend

PHP 8+
MySQL / MariaDB
PDO para conexión a base de datos

API Externa

Hipolabs Universities API


- Instalación
1. Clonar el repositorio
bashgit clone https://github.com/tu-usuario/university-explorer.git
cd university-explorer

2. Requisitos previos

Apache 2.4+
PHP 8.0+
MySQL 5.7+ 
Extensiones PHP: PDO, PDO_MySQL

3. Configurar la base de datos
Ejecuta el siguiente script SQL:

CREATE DATABASE university_explorer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE university_explorer;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE descargas_pdf (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pais VARCHAR(100) NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    fecha DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

4. Configurar conexión a la base de datos

Edita config/database.php con tus credenciales:
phpdefine('DB_HOST', 'localhost');
define('DB_NAME', 'university_explorer');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_contraseña');

5. Configurar permisos
Configura los permisos de la carpeta pdfs/ para que cuando se descarguen los archivos pdf, estos se puedan crear y guardar dentro de ella.
Windows: Propiedades > Seguridad > Editar > Marcar "Modificar"

6. Crear usuario de prueba
Accede a tu servidor y ejecuta este SQL para crear un usuario de prueba:
Contraseña: test123
INSERT INTO usuarios (username, password_hash) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

7. Acceder a la aplicación
Accede desde tu navegador:
http://localhost/university-explorer/login.html

Uso
Credenciales de prueba

Usuario: admin
Contraseña: test123

Flujo de uso

Accede a login.html
Inicia sesión con las credenciales
Selecciona un país del dropdown
Haz clic en "Buscar Universidades"
Revisa los resultados
Haz clic en "Descargar PDF"
El PDF se descarga y se guarda en el servidor
Puedes ver tu historial en la sección "Historial"

- Características destacadas
Generación de PDF

Encabezado con país y fecha/hora
Lista completa de universidades
Nombre, dominio y sitio web

Nombrado de archivos
Formato: SESSIONID_YYYYMMDD_HHMMSS.pdf
Ejemplo: abc123_20241222_143055.pdf



----- Autor ------
Sergio Andrés Arenas Castaño

Este proyecto fue desarrollado como prueba técnica.

Fecha de desarrollo: Diciembre 2024