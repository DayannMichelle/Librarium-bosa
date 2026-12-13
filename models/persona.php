<?php
declare(strict_types=1);

abstract class Persona {
    protected ?int $id;
    protected string $nombre;
    protected string $correo;

    public function __construct(string $nombre, string $correo, ?int $id = null) {
        $this->id = $id;
        $this->nombre = trim($nombre);
        $this->correo = strtolower(trim($correo));
    }

    public function getNombre(): string {
        return $this->nombre;
    }

    public function getCorreo(): string {
        return $this->correo;
    }

    // Método polimórfico obligatorio en las clases hijas
    abstract public function obtenerRolDescriptivo(): string;
}
