<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexiondb.php';

class Ejemplar {
    private int $idMaterial;
    private string $codigoBarras;
    private string $ubicacionFisica;
    private string $estado;

    public function __construct(int $idMaterial, string $codigoBarras, string $ubicacionFisica, string $estado = 'Disponible') {
        $this->idMaterial = $idMaterial;
        $this->codigoBarras = strtoupper(trim($codigoBarras));
        $this->ubicacionFisica = trim($ubicacionFisica);
        $this->estado = $estado;
    }

    // HU05: Registrar múltiples ejemplares físicos con códigos correlativos únicos
    public static function registrarLote(int $idMaterial, int $cantidad, string $codigoInicial, string $ubicacion, string $estado = 'Disponible'): int {
        $pdo = ConexionBD::obtenerConexion();
        preg_match('/^([A-Za-z\-]+)(\d+)$/', $codigoInicial, $partes);
        $prefijo = $partes[1] ?? 'LB-';
        $numeroBase = isset($partes[2]) ? (int)$partes[2] : 1;
        $longitud = isset($partes[2]) ? strlen($partes[2]) : 5;

        $sql = "INSERT INTO ejemplares (id_material, codigo_barras, ubicacion_fisica, estado)
                VALUES (:id_material, :codigo, :ubicacion, :estado)";
        $stmt = $pdo->prepare($sql);

        $creados = 0;
        for ($i = 0; $i < $cantidad; $i++) {
            $codigoGenerado = $prefijo . str_pad((string)($numeroBase + $i), $longitud, '0', STR_PAD_LEFT);
            $stmt->execute([
                ':id_material' => $idMaterial,
                ':codigo'      => $codigoGenerado,
                ':ubicacion'   => $ubicacion,
                ':estado'      => $estado
            ]);
            $creados++;
        }
        return $creados;
    }
}
