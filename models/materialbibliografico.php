<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexiondb.php';

class MaterialBibliografico {
    private ?int $idMaterial;
    private string $titulo;
    private string $autor;
    private string $editorial;
    private int $anioPublicacion;
    private string $isbn;
    private string $clasificacionDewey;
    private string $signaturaTopografica;
    private string $materias;

    public function __construct(
        string $titulo,
        string $autor,
        string $editorial,
        int $anioPublicacion,
        string $isbn,
        string $clasificacionDewey,
        string $signaturaTopografica,
        string $materias,
        ?int $idMaterial = null
    ) {
        if (empty(trim($titulo)) || empty(trim($autor)) || empty(trim($isbn))) {
            throw new InvalidArgumentException("Los campos Título, Autor e ISBN son obligatorios en Catalogación Grado 1.");
        }
        $this->idMaterial = $idMaterial;
        $this->titulo = trim($titulo);
        $this->autor = trim($autor);
        $this->editorial = trim($editorial);
        $this->anioPublicacion = $anioPublicacion;
        $this->isbn = trim($isbn);
        $this->clasificacionDewey = trim($clasificacionDewey);
        $this->signaturaTopografica = trim($signaturaTopografica);
        $this->materias = trim($materias);
    }

    // HU03: Guardar nuevo registro bibliográfico
    public function guardar(): bool {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "INSERT INTO materiales_bibliograficos 
                (titulo, autor, editorial, anio_publicacion, isbn, clasificacion_dewey, signatura_topografica, materias)
                VALUES (:titulo, :autor, :editorial, :anio, :isbn, :dewey, :signatura, :materias)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':titulo'    => $this->titulo,
            ':autor'     => $this->autor,
            ':editorial' => $this->editorial,
            ':anio'      => $this->anioPublicacion,
            ':isbn'      => $this->isbn,
            ':dewey'     => $this->clasificacionDewey,
            ':signatura' => $this->signaturaTopografica,
            ':materias'  => $this->materias
        ]);
    }

    // HU04: Buscar por título, autor o ISBN incluyendo conteo de ejemplares
    public static function buscar(string $criterio = ''): array {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "SELECT m.*, 
                       COUNT(e.id_ejemplar) AS total_ejemplares,
                       SUM(CASE WHEN e.estado = 'Disponible' THEN 1 ELSE 0 END) AS disponibles
                FROM materiales_bibliograficos m
                LEFT JOIN ejemplares e ON m.id_material = e.id_material
                WHERE m.titulo LIKE :q1 OR m.autor LIKE :q2 OR m.isbn LIKE :q3
                GROUP BY m.id_material
                ORDER BY m.titulo ASC";
        $stmt = $pdo->prepare($sql);
        $busqueda = "%{$criterio}%";
        $stmt->execute([':q1' => $busqueda, ':q2' => $busqueda, ':q3' => $busqueda]);

        return $stmt->fetchAll();
    }

    // HU04: Eliminar registro verificando que no tenga ejemplares activos asociados
    public static function eliminar(int $idMaterial): bool {
        $pdo = ConexionBD::obtenerConexion();
        $check = $pdo->prepare("SELECT COUNT(*) FROM ejemplares WHERE id_material = :id");
        $check->execute([':id' => $idMaterial]);
        if ((int)$check->fetchColumn() > 0) {
            throw new RuntimeException("No se puede dar de baja el título porque tiene ejemplares físicos asociados.");
        }
        $stmt = $pdo->prepare("DELETE FROM materiales_bibliograficos WHERE id_material = :id");
        return $stmt->execute([':id' => $idMaterial]);
    }
}
