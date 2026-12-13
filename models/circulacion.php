<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexiondb.php';

class Circulacion {
    private const MAX_PRESTAMOS_ESTUDIANTE = 3;
    private const MAX_RENOVACIONES = 1;

    // HU07: Registrar nuevo préstamo validando disponibilidad y límite del lector
    public function registrarPrestamo(int $idEjemplar, int $idLector, int $idBibliotecario, int $diasPrestamo = 14): bool {
        $pdo = ConexionBD::obtenerConexion();
        try {
            $pdo->beginTransaction();

            // 1. Verificar que el ejemplar esté 'Disponible'
            $stmtEj = $pdo->prepare("SELECT estado FROM ejemplares WHERE id_ejemplar = :id FOR UPDATE");
            $stmtEj->execute([':id' => $idEjemplar]);
            $estadoEjemplar = $stmtEj->fetchColumn();

            if ($estadoEjemplar !== 'Disponible') {
                throw new RuntimeException("El ejemplar no está disponible (Estado actual: {$estadoEjemplar}).");
            }

            // 2. Verificar préstamos activos del lector
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM prestamos WHERE id_lector = :lector AND estado_prestamo = 'Activo'");
            $stmtCount->execute([':lector' => $idLector]);
            if ((int)$stmtCount->fetchColumn() >= self::MAX_PRESTAMOS_ESTUDIANTE) {
                throw new RuntimeException("El usuario alcanzó el límite máximo de préstamos simultáneos.");
            }

            // 3. Insertar préstamo y actualizar ejemplar a 'Prestado'
            $hoy = date('Y-m-d');
            $vencimiento = date('Y-m-d', strtotime("+{$diasPrestamo} days"));

            $stmtIns = $pdo->prepare("INSERT INTO prestamos (id_ejemplar, id_lector, id_bibliotecario, fecha_prestamo, fecha_prevista_devolucion)
                                      VALUES (:ej, :lec, :bib, :fp, :fpd)");
            $stmtIns->execute([
                ':ej'  => $idEjemplar,
                ':lec' => $idLector,
                ':bib' => $idBibliotecario,
                ':fp'  => $hoy,
                ':fpd' => $vencimiento
            ]);

            $stmtUpd = $pdo->prepare("UPDATE ejemplares SET estado = 'Prestado' WHERE id_ejemplar = :id");
            $stmtUpd->execute([':id' => $idEjemplar]);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // HU08: Registrar devolución y actualizar estado físico del ejemplar
    public function registrarDevolucion(int $idPrestamo, string $estadoFisico = 'Disponible', string $observacion = 'Buen estado'): bool {
        $pdo = ConexionBD::obtenerConexion();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id_ejemplar FROM prestamos WHERE id_prestamo = :id AND estado_prestamo != 'Devuelto'");
            $stmt->execute([':id' => $idPrestamo]);
            $idEjemplar = $stmt->fetchColumn();

            if (!$idEjemplar) {
                throw new RuntimeException("No se encontró un préstamo activo con ese identificador.");
            }

            $stmtUpdP = $pdo->prepare("UPDATE prestamos 
                                       SET estado_prestamo = 'Devuelto', fecha_devolucion_real = CURDATE(), observacion_devolucion = :obs 
                                       WHERE id_prestamo = :id");
            $stmtUpdP->execute([':obs' => $observacion, ':id' => $idPrestamo]);

            // Si no presenta novedades pasa a 'Disponible'; si tiene daños pasa a 'En reparacion'
            $nuevoEstado = ($estadoFisico === 'Disponible') ? 'Disponible' : 'En reparacion';
            $stmtUpdE = $pdo->prepare("UPDATE ejemplares SET estado = :est WHERE id_ejemplar = :ej");
            $stmtUpdE->execute([':est' => $nuevoEstado, ':ej' => $idEjemplar]);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // HU09: Renovar préstamo si no está vencido y no supera el máximo de renovaciones
    public function renovarPrestamo(int $idPrestamo, int $diasExtension = 14): bool {
        $pdo = ConexionBD::obtenerConexion();
        $stmt = $pdo->prepare("SELECT fecha_prevista_devolucion, renovaciones, estado_prestamo FROM prestamos WHERE id_prestamo = :id");
        $stmt->execute([':id' => $idPrestamo]);
        $prestamo = $stmt->fetch();

        if (!$prestamo || $prestamo['estado_prestamo'] !== 'Activo') {
            throw new RuntimeException("El préstamo no está activo.");
        }
        if ($prestamo['fecha_prevista_devolucion'] < date('Y-m-d')) {
            throw new RuntimeException("No es posible renovar un préstamo vencido.");
        }
        if ((int)$prestamo['renovaciones'] >= self::MAX_RENOVACIONES) {
            throw new RuntimeException("El préstamo ya alcanzó el límite de renovaciones permitidas.");
        }

        $nuevaFecha = date('Y-m-d', strtotime($prestamo['fecha_prevista_devolucion'] . " +{$diasExtension} days"));
        $upd = $pdo->prepare("UPDATE prestamos SET fecha_prevista_devolucion = :nf, renovaciones = renovaciones + 1 WHERE id_prestamo = :id");
        return $upd->execute([':nf' => $nuevaFecha, ':id' => $idPrestamo]);
    }
}
