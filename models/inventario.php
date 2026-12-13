<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexiondb.php';

class Inventario {
    // HU10: Iniciar una nueva jornada de inventario
    public function iniciarJornada(string $nombrePeriodo): int {
        $pdo = ConexionBD::obtenerConexion();
        $stmt = $pdo->prepare("INSERT INTO jornadas_inventario (nombre_periodo, fecha_inicio) VALUES (:nombre, NOW())");
        $stmt->execute([':nombre' => trim($nombrePeriodo)]);
        return (int)$pdo->lastInsertId();
    }

    // HU11: Escanear código de barras y confrontar en tiempo real contra catálogo
    public function escanearYConfrontar(int $idJornada, string $codigoBarras): array {
        $pdo = ConexionBD::obtenerConexion();
        $codigo = strtoupper(trim($codigoBarras));

        $stmt = $pdo->prepare("SELECT e.id_ejemplar, e.estado, m.titulo, m.signatura_topografica 
                               FROM ejemplares e 
                               INNER JOIN materiales_bibliograficos m ON e.id_material = m.id_material 
                               WHERE e.codigo_barras = :cod LIMIT 1");
        $stmt->execute([':cod' => $codigo]);
        $ejemplar = $stmt->fetch();

        if (!$ejemplar) {
            $resultado = 'No registrado';
            $idEjemplar = null;
        } elseif ($ejemplar['estado'] !== 'Disponible') {
            $resultado = 'Con novedades'; // Ejemplar figura prestado o perdido pero apareció físico
            $idEjemplar = (int)$ejemplar['id_ejemplar'];
        } else {
            $resultado = 'Encontrado';
            $idEjemplar = (int)$ejemplar['id_ejemplar'];
        }

        $ins = $pdo->prepare("INSERT INTO detalle_inventario (id_jornada, codigo_escaneado, id_ejemplar, resultado_confrontacion)
                              VALUES (:jornada, :codigo, :id_ej, :res)");
        $ins->execute([
            ':jornada' => $idJornada,
            ':codigo'  => $codigo,
            ':id_ej'   => $idEjemplar,
            ':res'     => $resultado
        ]);

        return [
            'codigo'    => $codigo,
            'resultado' => $resultado,
            'detalle'   => $ejemplar ?: 'Código sin registro en catálogo'
        ];
    }

    // HU11: Obtener resumen de confrontación (Encontrados, Faltantes, No registrados, Con novedades)
    public function obtenerResumenConfrontacion(int $idJornada): array {
        $pdo = ConexionBD::obtenerConexion();
        $totalCatalogo = (int)$pdo->query("SELECT COUNT(*) FROM ejemplares")->fetchColumn();

        $stmt = $pdo->prepare("SELECT resultado_confrontacion, COUNT(*) as cantidad 
                               FROM detalle_inventario WHERE id_jornada = :j GROUP BY resultado_confrontacion");
        $stmt->execute([':j' => $idJornada]);
        $conteos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $encontrados = (int)($conteos['Encontrado'] ?? 0);
        $novedades = (int)($conteos['Con novedades'] ?? 0);
        $noRegistrados = (int)($conteos['No registrado'] ?? 0);
        $faltantes = max(0, $totalCatalogo - ($encontrados + $novedades));

        return [
            'encontrados'    => $encontrados,
            'faltantes'      => $faltantes,
            'no_registrados' => $noRegistrados,
            'con_novedades'  => $novedades
        ];
    }
}
