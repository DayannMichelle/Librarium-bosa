<?php
declare(strict_types=1);

class ConexionBD {
    private static ?PDO $instancia = null;
    private string $host = 'localhost';
    private string $db = 'librarium_bosa';
    private string $usuario = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';

    private function __construct() {}

    public static function obtenerConexion(): PDO {
        if (self::$instancia === null) {
            $config = new self();
            $dsn = "mysql:host={$config->host};dbname={$config->db};charset={$config->charset}";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            self::$instancia = new PDO($dsn, $config->usuario, $config->password, $opciones);
        }
        return self::$instancia;
    }
}
