<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/models/usuariosistema.php';

if (isset($_SESSION['usuario'])) {
    header('Location: views/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $perfil = $_POST['perfil'] ?? 'Bibliotecario';

    try {
        $usuario = UsuarioSistema::iniciarSesion($correo, $password, $perfil);
        if ($usuario !== null) {
            $_SESSION['usuario'] = [
                'nombre' => $usuario->getNombre(),
                'correo' => $usuario->getCorreo(),
                'rol'    => $usuario->obtenerRolDescriptivo(),
                'perfil' => $perfil
            ];
            header('Location: views/dashboard.php');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos. Verifique los datos e inténtelo de nuevo.';
        }
    } catch (Throwable $e) {
        $error = 'Error de conexión con la base de datos: ' . $e->getMessage();
    }
        try {
        if ($perfil === 'Estudiante') {
            require_once __DIR__ . '/models/lector.php';
            $est = Lector::iniciarSesion($correo, $password);
            if ($est !== null) {
                $_SESSION['usuario'] = [
                    'id_lector' => (int)$est['id_lector'],
                    'nombre'    => $est['nombres'] . ' ' . $est['apellidos'],
                    'correo'    => $est['correo'],
                    'perfil'    => 'Estudiante'
                ];
                header('Location: views/estudiante.php');
                exit;
            }
        } else {
            $usuario = UsuarioSistema::iniciarSesion($correo, $password, $perfil);
            if ($usuario !== null) {
                $_SESSION['usuario'] = [
                    'nombre' => $usuario->getNombre(),
                    'correo' => $usuario->getCorreo(),
                    'rol'    => $usuario->obtenerRolDescriptivo(),
                    'perfil' => $perfil
                ];
                header('Location: views/dashboard.php');
                exit;
            }
        }
        $error = 'Usuario o contraseña incorrectos. Verifique los datos e inténtelo de nuevo.';
    } catch (Throwable $e) {
        $error = 'Error de conexión con la base de datos: ' . $e->getMessage();
    }

}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Librarium - Iniciar Sesión</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { display: flex; min-height: 100vh; background: #f8fafc; }
        .panel-izquierdo {
            flex: 1.1;
            background: linear-gradient(145deg, #0f172a 0%, #1e3a8a 65%, #2563eb 100%);
            color: #ffffff;
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .logo-caja {
            width: 48px; height: 48px; background: #3b82f6; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
        }
        .hero-texto h1 { font-size: 2.8rem; line-height: 1.15; margin: 1rem 0; font-weight: 700; }
        .hero-texto p { color: #cbd5e1; font-size: 1.05rem; max-width: 440px; line-height: 1.5; }
        .panel-derecho {
            flex: 1; background: #ffffff; display: flex; align-items: center;
            justify-content: center; padding: 2.5rem;
        }
        .form-contenedor { width: 100%; max-width: 400px; }
        .subtitulo { color: #2563eb; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.3rem; }
        h2 { font-size: 1.8rem; color: #0f172a; margin-bottom: 0.4rem; }
        .instruccion { color: #64748b; font-size: 0.9rem; margin-bottom: 1.5rem; }
        .alerta-error {
            background: #fef2f2; border: 1px solid #fecaca; color: #dc2626;
            padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1.2rem;
        }
        .grupo { margin-bottom: 1.1rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.4rem; }
        input, select {
            width: 100%; padding: 0.7rem 0.9rem; border: 1px solid #cbd5e1;
            border-radius: 8px; font-size: 0.95rem; color: #0f172a;
        }
        input:focus, select:focus { outline: none; border-color: #2563eb; }
        .btn-ingresar {
            width: 100%; padding: 0.8rem; background: #2563eb; color: #ffffff;
            border: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600;
            cursor: pointer; margin-top: 0.5rem;
        }
        .btn-ingresar:hover { background: #1d4ed8; }
        @media (max-width: 850px) { .panel-izquierdo { display: none; } }
    </style>
</head>
<body>
    <section class="panel-izquierdo">
        <div class="logo-caja">📖</div>
        <div class="hero-texto">
            <span style="font-size: 0.85rem; color: #93c5fd;">Sistema de gestión bibliotecaria</span>
            <h1>El conocimiento que transforma comunidades.</h1>
            <p>Una plataforma moderna para fortalecer los procesos técnicos, circulación e inventarios de las bibliotecas escolares de Bosa.</p>
        </div>
        <div style="font-size: 0.8rem; color: #94a3b8;">Bibliotecas Escolares · Localidad de Bosa, Bogotá D.C.</div>
    </section>

    <section class="panel-derecho">
        <div class="form-contenedor">
            <div class="subtitulo">Bienvenido a Librarium</div>
            <h2>Inicia sesión</h2>
            <p class="instruccion">Ingresa tus credenciales para acceder al sistema</p>

            <?php if ($error !== ''): ?>
                <div class="alerta-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="grupo">
                    <label for="correo">Usuario o correo institucional</label>
                    <input type="email" id="correo" name="correo" placeholder="maria.biblioteca@colegio.edu.co" required>
                </div>
                <div class="grupo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••••••" required>
                </div>
                <div class="grupo">
                    <label for="perfil">Perfil de acceso</label>
                    <select id="perfil" name="perfil">
                        <option value="Bibliotecario">Bibliotecario</option>
                        <option value="Administrador">Administrador</option>
                        <option value="Estudiante">Estudiante</option>
                    </select>
                </div>
                <button type="submit" class="btn-ingresar">Ingresar al sistema →</button>
            </form>
        </div>
    </section>
</body>
</html>
