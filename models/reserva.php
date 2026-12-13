<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexiondb.php';

class Reserva {
    // Crear reserva validando que el estudiante no tenga ya una reserva activa del mismo título
    public static function crear(int $idMaterial, int $idLector): bool {
        $pdo = ConexionBD::obtenerConexion();
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE id_material = :mat AND id_lector = :lec AND estado_reserva = 'Activa'");
        $check->execute([':mat' => $idMaterial, ':lec' => $idLector]);
        if ((int)$check->fetchColumn() > 0) {
            throw new RuntimeException("Ya tienes una reserva activa para este título.");
        }

        $stmt = $pdo->prepare("INSERT INTO reservas (id_material, id_lector) VALUES (:mat, :lec)");
        return $stmt->execute([':mat' => $idMaterial, ':lec' => $idLector]);
    }

    // Listar reservas activas del estudiante
    public static function listarPorLector(int $idLector): array {
        $pdo = ConexionBD::obtenerConexion();
        $sql = "SELECT r.id_reserva, m.titulo, m.autor, m.signatura_topografica, r.fecha_reserva, r.estado_reserva
                FROM reservas r
                INNER JOIN materiales_bibliograficos m ON r.id_material = m.id_material
                WHERE r.id_lector = :lec AND r.estado_reserva = 'Activa'
                ORDER BY r.fecha_reserva DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':lec' => $idLector]);
        return $stmt->fetchAll();
    }
}
