<?php
declare(strict_types=1);
require_once __DIR__ . '/config/conexiondb.php';

try {
    $pdo = ConexionBD::obtenerConexion();

    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios_sistema (
        id_usuario INT AUTO_INCREMENT PRIMARY KEY,
        nombre_completo VARCHAR(120) NOT NULL,
        correo_institucional VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        perfil ENUM('Administrador', 'Bibliotecario') NOT NULL,
        activo TINYINT(1) DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS lectores (
        id_lector INT AUTO_INCREMENT PRIMARY KEY,
        nombres VARCHAR(80) NOT NULL,
        apellidos VARCHAR(80) NOT NULL,
        documento VARCHAR(30) NOT NULL UNIQUE,
        tipo_usuario ENUM('Estudiante', 'Docente') NOT NULL,
        grado_area VARCHAR(50) NOT NULL,
        correo VARCHAR(120) NOT NULL,
        telefono VARCHAR(20) NOT NULL,
        password_hash VARCHAR(255) NULL,
        estado ENUM('Activo', 'Sancionado') DEFAULT 'Activo'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS materiales_bibliograficos (
        id_material INT AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(200) NOT NULL,
        autor VARCHAR(150) NOT NULL,
        editorial VARCHAR(120) NOT NULL,
        anio_publicacion YEAR NOT NULL,
        isbn VARCHAR(20) NOT NULL UNIQUE,
        clasificacion_dewey VARCHAR(30) NOT NULL,
        signatura_topografica VARCHAR(50) NOT NULL,
        materias TEXT NOT NULL,
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS ejemplares (
        id_ejemplar INT AUTO_INCREMENT PRIMARY KEY,
        id_material INT NOT NULL,
        codigo_barras VARCHAR(30) NOT NULL UNIQUE,
        ubicacion_fisica VARCHAR(80) NOT NULL,
        estado ENUM('Disponible', 'Prestado', 'Perdido', 'En reparacion') DEFAULT 'Disponible',
        FOREIGN KEY (id_material) REFERENCES materiales_bibliograficos(id_material) ON DELETE RESTRICT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS prestamos (
        id_prestamo INT AUTO_INCREMENT PRIMARY KEY,
        id_ejemplar INT NOT NULL,
        id_lector INT NOT NULL,
        id_bibliotecario INT NOT NULL,
        fecha_prestamo DATE NOT NULL,
        fecha_prevista_devolucion DATE NOT NULL,
        fecha_devolucion_real DATE NULL,
        renovaciones INT DEFAULT 0,
        estado_prestamo ENUM('Activo', 'Devuelto', 'Vencido') DEFAULT 'Activo',
        observacion_devolucion VARCHAR(255) NULL,
        FOREIGN KEY (id_ejemplar) REFERENCES ejemplares(id_ejemplar),
        FOREIGN KEY (id_lector) REFERENCES lectores(id_lector),
        FOREIGN KEY (id_bibliotecario) REFERENCES usuarios_sistema(id_usuario)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS jornadas_inventario (
        id_jornada INT AUTO_INCREMENT PRIMARY KEY,
        nombre_periodo VARCHAR(100) NOT NULL,
        fecha_inicio DATETIME NOT NULL,
        fecha_cierre DATETIME NULL,
        estado ENUM('En progreso', 'Finalizada') DEFAULT 'En progreso'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS detalle_inventario (
        id_detalle INT AUTO_INCREMENT PRIMARY KEY,
        id_jornada INT NOT NULL,
        codigo_escaneado VARCHAR(30) NOT NULL,
        id_ejemplar INT NULL,
        resultado_confrontacion ENUM('Encontrado', 'No registrado', 'Con novedades') NOT NULL,
        fecha_escaneo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_jornada) REFERENCES jornadas_inventario(id_jornada) ON DELETE CASCADE,
        FOREIGN KEY (id_ejemplar) REFERENCES ejemplares(id_ejemplar)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS reservas (
        id_reserva INT AUTO_INCREMENT PRIMARY KEY,
        id_material INT NOT NULL,
        id_lector INT NOT NULL,
        fecha_reserva DATETIME DEFAULT CURRENT_TIMESTAMP,
        estado_reserva ENUM('Activa', 'Atendida', 'Cancelada') DEFAULT 'Activa',
        FOREIGN KEY (id_material) REFERENCES materiales_bibliograficos(id_material),
        FOREIGN KEY (id_lector) REFERENCES lectores(id_lector)
    )");

    // Crear tus dos cuentas principales (Administrador y Bibliotecario)
    $hashAdmin = password_hash('Dayanna1520*', PASSWORD_BCRYPT);
    $hashBib   = password_hash('Librarium2026*', PASSWORD_BCRYPT);

    $stmtU = $pdo->prepare("INSERT IGNORE INTO usuarios_sistema (nombre_completo, correo_institucional, password_hash, perfil, activo) VALUES (?, ?, ?, ?, 1)");
    $stmtU->execute(['Dayanna Michelle Caldón', 'dcaldona@estudiante.ibero.edu.co', $hashAdmin, 'Administrador']);
    $stmtU->execute(['María Fernanda López', 'maria.biblioteca@colegio.edu.co', $hashBib, 'Bibliotecario']);

    // Poblar 10 libros, 15 ejemplares y 10 usuarios de prueba
    $pdo->exec("INSERT IGNORE INTO materiales_bibliograficos (id_material, titulo, autor, editorial, anio_publicacion, isbn, clasificacion_dewey, signatura_topografica, materias) VALUES
        (1, 'Cien años de soledad', 'García Márquez, Gabriel', 'Editorial Sudamericana', 2017, '978-9580474724', '863.44', 'GAR c.1', 'Literatura colombiana; Novela'),
        (2, 'El coronel no tiene quien le escriba', 'García Márquez, Gabriel', 'Literatura Random House', 2015, '978-9588894010', '863.44', 'GAR e.1', 'Literatura colombiana; Novela corta'),
        (3, 'La vorágine', 'Rivera, José Eustasio', 'Panamericana Editorial', 2018, '978-9583001420', '863.4', 'RIV v.1', 'Literatura colombiana; Clásicos'),
        (4, 'María', 'Isaacs, Jorge', 'Educar Editores', 2016, '978-9580512349', '863.3', 'ISA m.1', 'Literatura colombiana; Romanticismo'),
        (5, 'Delirio', 'Restrepo, Laura', 'Alfaguara', 2019, '978-9587581232', '863.44', 'RES d.1', 'Literatura colombiana; Novela contemporánea'),
        (6, 'El olvido que seremos', 'Abad Faciolince, Héctor', 'Planeta', 2020, '978-9584256126', '863.44', 'ABA o.1', 'Biografía novelada; Memoria'),
        (7, 'Don Quijote de la Mancha', 'Cervantes Saavedra, Miguel de', 'Real Academia Española', 2015, '978-8420412146', '863.3', 'CER d.1', 'Literatura española; Clásicos'),
        (8, 'Breves respuestas a las grandes preguntas', 'Hawking, Stephen', 'Crítica', 2018, '978-9584274564', '523.1', 'HAW b.1', 'Cosmología; Física'),
        (9, 'Álgebra de Baldor', 'Baldor, Aurelio', 'Grupo Editorial Patria', 2017, '978-6077445722', '512', 'BAL a.1', 'Matemáticas; Álgebra'),
        (10, 'Historia mínima de Colombia', 'Melo, Jorge Orlando', 'El Colegio de México', 2018, '978-6076282151', '986.1', 'MEL h.1', 'Historia de Colombia')");

    $pdo->exec("INSERT IGNORE INTO ejemplares (id_material, codigo_barras, ubicacion_fisica, estado) VALUES
        (1, 'LB-00101', 'Sala General - Estante A1', 'Disponible'), (1, 'LB-00102', 'Sala General - Estante A1', 'Disponible'),
        (2, 'LB-00103', 'Sala General - Estante A1', 'Disponible'), (3, 'LB-00104', 'Sala General - Estante A2', 'Disponible'),
        (4, 'LB-00105', 'Sala General - Estante A2', 'Disponible'), (5, 'LB-00106', 'Sala General - Estante A3', 'Disponible'),
        (6, 'LB-00107', 'Sala General - Estante A3', 'Disponible'), (7, 'LB-00108', 'Sala Clásicos - Estante B1', 'Disponible'),
        (7, 'LB-00109', 'Sala Clásicos - Estante B1', 'Disponible'), (8, 'LB-00110', 'Sala Ciencias - Estante C1', 'Disponible'),
        (8, 'LB-00111', 'Sala Ciencias - Estante C1', 'Disponible'), (9, 'LB-00112', 'Sala Matemáticas - Estante C2', 'Disponible'),
        (9, 'LB-00113', 'Sala Matemáticas - Estante C2', 'Disponible'), (10, 'LB-00114', 'Sala Sociales - Estante D1', 'Disponible'),
        (10, 'LB-00115', 'Sala Sociales - Estante D1', 'Disponible')");

    $pdo->exec("INSERT IGNORE INTO lectores (nombres, apellidos, documento, tipo_usuario, grado_area, correo, telefono, estado) VALUES
        ('Camila Andrea', 'Gómez Ríos', '1023456701', 'Estudiante', '1001', 'camila.gomez@colegio.edu.co', '3104567801', 'Activo'),
        ('Santiago', 'Rodríguez Pérez', '1023456702', 'Estudiante', '1002', 'santiago.rodriguez@colegio.edu.co', '3104567802', 'Activo'),
        ('Valentina', 'Martínez Castro', '1023456703', 'Estudiante', '1101', 'valentina.martinez@colegio.edu.co', '3104567803', 'Activo'),
        ('Juan Sebastián', 'López Torres', '1023456704', 'Estudiante', '1102', 'juan.lopez@colegio.edu.co', '3104567804', 'Activo'),
        ('Mariana', 'Hernández Díaz', '1023456705', 'Estudiante', '901', 'mariana.hernandez@colegio.edu.co', '3104567805', 'Activo'),
        ('Andrés Felipe', 'Moreno Vargas', '1023456706', 'Estudiante', '902', 'andres.moreno@colegio.edu.co', '3104567806', 'Activo'),
        ('Sofía', 'Ramírez Ortiz', '1023456707', 'Estudiante', '801', 'sofia.ramirez@colegio.edu.co', '3104567807', 'Activo'),
        ('Mateo', 'Cárdenas Silva', '1023456708', 'Estudiante', '802', 'mateo.cardenas@colegio.edu.co', '3104567808', 'Activo'),
        ('Laura Patricia', 'Sánchez Mora', '52890123', 'Docente', 'Lengua Castellana', 'laura.sanchez@colegio.edu.co', '3112345601', 'Activo'),
        ('Carlos Alberto', 'Mendoza Ruiz', '79890456', 'Docente', 'Ciencias Naturales', 'carlos.mendoza@colegio.edu.co', '3112345602', 'Activo')");

    echo "<h2>✅ Base de datos instalada y poblada exitosamente en Azure.</h2>";
    echo "<p><a href='index.php'>Ir a iniciar sesión en Librarium →</a></p>";
} catch (Throwable $e) {
    echo "<h2>❌ Error:</h2><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
