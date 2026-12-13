<?php
declare(strict_types=1);
require_once __DIR__ . '/persona.php';
require_once __DIR__ . '/../config/conexiondb.php';

class UsuarioSistema extends Persona {
    private string $perfil; // 'Administrador' | 'Bibliotecario'
    private bool $activo;

    public function __construct(string $nombre, string $correo, string $perfil, bool $activo = true, ?int $id = null) {
        parent::__construct($nombre, $correo, $id);
        $this->perfil = $perfil;
        $this->activo = $activo;
    }

    public function obtenerRolDescriptivo(): string {
        return "Personal de Biblioteca - Perfil: {$this->perfil}";
    }

    // HU01: Autenticación segura con password_verify()
    public static function iniciarSesion(string $correo, string $passwordPlano, string $perfilSeleccionado): ?self {
        $pdo = ConexionBD::obtenerConexion();
        $stmt = $pdo->prepare("SELECT * FROM usuarios_sistema WHERE correo_institucional = :correo AND perfil = :perfil AND activo = 1 LIMIT 1");
        $stmt->execute([':correo' => $correo, ':perfil' => $perfilSeleccionado]);
        $fila = $stmt->fetch();

        if ($fila && password_verify($passwordPlano, $fila['password_hash'])) {
            return new self(
                $fila['nombre_completo'],
                $fila['correo_institucional'],
                $fila['perfil'],
                (bool)$fila['activo'],
                (int)$fila['id_usuario']
            );
        }
        return null;
    }

    // HU13: Registrar nuevo usuario administrativo con password_hash()
    public function registrar(string $passwordPlano): bool {
        $pdo = ConexionBD::obtenerConexion();
        $hash = password_hash($passwordPlano, PASSWORD_BCRYPT);
        $sql = "INSERT INTO usuarios_sistema (nombre_completo, correo_institucional, password_hash, perfil, activo)
                VALUES (:nombre, :correo, :hash, :perfil, :activo)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':nombre' => $this->nombre,
            ':correo' => $this->correo,
            ':hash'   => $hash,
            ':perfil' => $this->perfil,
            ':activo' => $this->activo ? 1 : 0
        ]);
    }
}
