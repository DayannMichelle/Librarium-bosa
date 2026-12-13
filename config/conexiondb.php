<?php
declare(strict_types=1);

class ConexionBD {
    private static ?PDO $instancia = null;

    private function __construct() {}

    public static function obtenerConexion(): PDO {
        if (self::$instancia === null) {
            // Lee variables de entorno de Azure si existen; si no, usa XAMPP local
            $host     = getenv('AZURE_MYSQL_HOST') ?: 'localhost';
            $db       = getenv('AZURE_MYSQL_DBNAME') ?: 'librarium_bosa';
            $usuario  = getenv('AZURE_MYSQL_USERNAME') ?: 'root';
            $password = getenv('AZURE_MYSQL_PASSWORD') ?: '';
            $puerto   = getenv('AZURE_MYSQL_PORT') ?: '3306';
            $charset  = 'utf8mb4';

            $dsn = "mysql:host={$host};port={$puerto};dbname={$db};charset={$charset}";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            // En Azure MySQL Flexible Server se requiere SSL
            if (getenv('AZURE_MYSQL_HOST')) {
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }

            self::$instancia = new PDO($dsn, $usuario, $password, $opciones);
        }
        return self::$instancia;
    }
}
