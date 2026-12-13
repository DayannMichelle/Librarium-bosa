<?php
declare(strict_types=1);

class ConexionBD {
    private static ?PDO $instancia = null;
    private function __construct() {}

    public static function obtenerConexion(): PDO {
        if (self::$instancia === null) {
            $host     = getenv('AZURE_MYSQL_HOST') ?: 'localhost';
            $db       = getenv('AZURE_MYSQL_DBNAME') ?: 'librarium_bosa';
            $usuario  = getenv('AZURE_MYSQL_USERNAME') ?: 'root';
            $password = getenv('AZURE_MYSQL_PASSWORD') ?: '';
            $puerto   = getenv('AZURE_MYSQL_PORT') ?: '3306';

            $connStr = getenv('MYSQLCONNSTR_AZURE_MYSQL_CONNECTIONSTRING') ?: getenv('AZURE_MYSQL_CONNECTIONSTRING') ?: '';
            if ($connStr !== '') {
                preg_match('/(?:Server|Data Source)=([^;]+)/i', $connStr, $mHost);
                preg_match('/User Id=([^;]+)/i', $connStr, $mUser);
                preg_match('/Password=([^;]+)/i', $connStr, $mPass);
                $host     = $mHost[1] ?? $host;
                $usuario  = $mUser[1] ?? $usuario;
                $password = $mPass[1] ?? $password;
                $db       = 'librarium_bosa';
            }

            $dsn = "mysql:host={$host};port={$puerto};charset=utf8mb4";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            if ($host !== 'localhost') {
                $opciones[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }

            $pdo = new PDO($dsn, $usuario, $password, $opciones);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$db}`");
            self::$instancia = $pdo;
        }
        return self::$instancia;
    }
}
