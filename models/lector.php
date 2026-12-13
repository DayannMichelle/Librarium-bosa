<?php
declare(strict_types=1);
require_once __DIR__ . '/persona.php';
require_once __DIR__ . '/../config/conexiondb.php';

class Lector extends Persona {
    private string $apellidos;
    private string $documento;
    private string $tipoUsuario; // 'Estudiante' | 'Docente'
    private string $gradoArea;
    private string $telefono;
    private string $estado; // 'Activo' | 'Sancionado'

    public function __construct(
        string $nombres,
        string $apellidos,
        string $documento,
        string $tipoUsuario,
        string $gradoArea,
        string $correo,
        string $telefono,
        string $estado = 'Activo',
        ?int $id = null
    ) {
        if (empty(trim($nombres)) || empty(trim($apellidos)) || empty(trim($documento))) {
            throw new InvalidArgumentException("Los campos Nombres, Apellidos y Documento son obligatorios.");
        }
        parent::__construct($nombres, $correo, $id);
        $this->apellidos = trim($apellidos);
        $this->documento = trim($documento);
        $this->tipoUsuario = $tipoUsuario;
        $this->gradoArea = trim($gradoArea);
        $this->telefono = trim($telefono);
        $this->estado = $estado;
    }

    // Implementación polimórfica heredada de Persona
    public function obtenerRolDescriptivo(): string {
        return "Usuario de Biblioteca ({$this->tipoUsuario}) - Grado/Área: {$this->gradoArea}";
    }

    // HU06: Registrar un nuevo estudiante o docente en la biblioteca
    public function registrar(): bool {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "INSERT INTO lectores (nombres, apellidos, documento, tipo_usuario, grado_area, correo, telefono, estado)
                VALUES (:nombres, :apellidos, :documento, :tipo, :grado, :correo, :telefono, :estado)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':nombres'   => $this->nombre,
            ':apellidos' => $this->apellidos,
            ':documento' => $this->documento,
            ':tipo'      => $this->tipoUsuario,
            ':grado'     => $this->gradoArea,
            ':correo'    => $this->correo,
            ':telefono'  => $this->telefono,
            ':estado'    => $this->estado
        ]);
    }

    // HU06: Buscar usuarios por nombre, apellido o documento con conteo de préstamos activos
    public static function buscar(string $criterio = ''): array {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "SELECT l.*, 
                       COUNT(CASE WHEN p.estado_prestamo = 'Activo' THEN 1 END) AS prestamos_activos
                FROM lectores l
                LEFT JOIN prestamos p ON l.id_lector = p.id_lector
                WHERE l.nombres LIKE :q1 OR l.apellidos LIKE :q2 OR l.documento LIKE :q3
                GROUP BY l.id_lector
                ORDER BY l.apellidos ASC, l.nombres ASC";
        $stmt = $pdo->prepare($sql);
        $busqueda = "%{$criterio}%";
        $stmt->execute([':q1' => $busqueda, ':q2' => $busqueda, ':q3' => $busqueda]);
                return $stmt->fetchAll();
    }


    public static function obtenerHistorialPrestamos(int $idLector): array {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "SELECT p.id_prestamo, m.titulo, e.codigo_barras, p.fecha_prestamo, 
                       p.fecha_prevista_devolucion, p.fecha_devolucion_real, p.estado_prestamo
                FROM prestamos p
                INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                INNER JOIN materiales_bibliograficos m ON e.id_material = m.id_material
                WHERE p.id_lector = :id
                ORDER BY p.fecha_prestamo DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idLector]);
        return $stmt->fetchAll();
    }
        // Autenticación de Estudiante
    public static function iniciarSesion(string $correo, string $passwordPlano): ?array {
        $pdo = ConexionBD::obtenerConexion();
        $stmt = $pdo->prepare("SELECT * FROM lectores WHERE correo = :correo AND estado = 'Activo' LIMIT 1");
        $stmt->execute([':correo' => strtolower(trim($correo))]);
        $fila = $stmt->fetch();

        // Permite entrar con su password_hash o con su número de documento como clave inicial
        if ($fila && (($fila['password_hash'] && password_verify($passwordPlano, $fila['password_hash'])) || $passwordPlano === $fila['documento'])) {
            return $fila;
        }
        return null;
    }

}
