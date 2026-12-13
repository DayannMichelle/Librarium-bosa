CREATE DATABASE IF NOT EXISTS librarium_bosa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE librarium_bosa;

-- Usuarios del sistema (Administrador / Bibliotecario) - HU01, HU13
CREATE TABLE usuarios_sistema (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(120) NOT NULL,
    correo_institucional VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    perfil ENUM('Administrador', 'Bibliotecario') NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Usuarios de la biblioteca (Estudiantes / Docentes) - HU06
CREATE TABLE lectores (
    id_lector INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(80) NOT NULL,
    apellidos VARCHAR(80) NOT NULL,
    documento VARCHAR(30) NOT NULL UNIQUE,
    tipo_usuario ENUM('Estudiante', 'Docente') NOT NULL,
    grado_area VARCHAR(50) NOT NULL,
    correo VARCHAR(120) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    estado ENUM('Activo', 'Sancionado') DEFAULT 'Activo'
);

-- Títulos bibliográficos (Catalogación Grado 1) - HU03, HU04
CREATE TABLE materiales_bibliograficos (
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
);

-- Ejemplares físicos individuales - HU05
CREATE TABLE ejemplares (
    id_ejemplar INT AUTO_INCREMENT PRIMARY KEY,
    id_material INT NOT NULL,
    codigo_barras VARCHAR(30) NOT NULL UNIQUE,
    ubicacion_fisica VARCHAR(80) NOT NULL,
    estado ENUM('Disponible', 'Prestado', 'Perdido', 'En reparacion') DEFAULT 'Disponible',
    FOREIGN KEY (id_material) REFERENCES materiales_bibliograficos(id_material) ON DELETE RESTRICT
);

-- Circulación (Préstamos, Devoluciones y Renovaciones) - HU07, HU08, HU09
CREATE TABLE prestamos (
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
);

-- Jornadas de Inventario y Confrontación Física - HU10, HU11
CREATE TABLE jornadas_inventario (
    id_jornada INT AUTO_INCREMENT PRIMARY KEY,
    nombre_periodo VARCHAR(100) NOT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_cierre DATETIME NULL,
    estado ENUM('En progreso', 'Finalizada') DEFAULT 'En progreso'
);

CREATE TABLE detalle_inventario (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_jornada INT NOT NULL,
    codigo_escaneado VARCHAR(30) NOT NULL,
    id_ejemplar INT NULL,
    resultado_confrontacion ENUM('Encontrado', 'No registrado', 'Con novedades') NOT NULL,
    fecha_escaneo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_jornada) REFERENCES jornadas_inventario(id_jornada) ON DELETE CASCADE,
    FOREIGN KEY (id_ejemplar) REFERENCES ejemplares(id_ejemplar)
);
