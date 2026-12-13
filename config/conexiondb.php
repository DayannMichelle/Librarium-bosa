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

            // Si Azure guardó los datos en "Cadenas de conexión" (MYSQLCONNSTR_...)
            foreach ($_SERVER as $clave => $valor) {
                if (str_starts_with($clave, 'MYSQLCONNSTR_') && is_string($valor)) {
                    preg_match('/Data Source=([^;]+)/i', $valor, $mHost);
                    preg_match('/Database=([^;]+)/i', $valor, $mDb);
                    preg_match('/User Id=([^;]+)/i', $valor, $mUser);
                    preg_match('/Password=([^;]+)/i', $valor, $mPass);
                    $host     = $mHost[1] ?? $host;
                    $db       = $mDb[1] ?? $db;
                    $usuario  = $mUser[1] ?? $usuario;
                    $password = $mPass[1] ?? $password;
                    break;
                }
            }

            $dsn = "mysql:host={$host};port={$puerto};dbname={$db};charset=utf8mb4";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            if ($host !== 'localhost') {
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }

            self::$instancia = new PDO($dsn, $usuario, $password, $opciones);
        }
        return self::$instancia;
    }
}
