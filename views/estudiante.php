<?php
declare(strict_types=1);
session_start();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['perfil'] !== 'Estudiante') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/conexiondb.php';
require_once __DIR__ . '/../models/materialbibliografico.php';
require_once __DIR__ . '/../models/circulacion.php';
require_once __DIR__ . '/../models/reserva.php';

$usuario = $_SESSION['usuario'];
$idLector = (int)$usuario['id_lector'];
$modulo = $_GET['modulo'] ?? 'catalogo';
$mensaje = '';
$tipoMensaje = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'reservar_libro') {
            Reserva::crear((int)$_POST['id_material'], $idLector);
            $mensaje = 'Reserva registrada exitosamente. Puedes reclamar el ejemplar en biblioteca.';
        } elseif ($accion === 'renovar_mi_prestamo') {
            $circ = new Circulacion();
            $circ->renovarPrestamo((int)$_POST['id_prestamo'], 14);
            $mensaje = 'Tu préstamo fue renovado por 14 días adicionales.';
        }
    } catch (Throwable $e) {
        $mensaje = $e->getMessage();
        $tipoMensaje = 'error';
    }
}

$pdo = ConexionBD::obtenerConexion();
$catalogo = MaterialBibliografico::buscar($_GET['q'] ?? '');

$stmtPrestamos = $pdo->prepare("SELECT p.id_prestamo, e.codigo_barras, m.titulo, m.autor, p.fecha_prestamo, p.fecha_prevista_devolucion, p.renovaciones
                                FROM prestamos p
                                INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                                INNER JOIN materiales_bibliograficos m ON e.id_material = m.id_material
                                WHERE p.id_lector = :id AND p.estado_prestamo = 'Activo'
                                ORDER BY p.fecha_prevista_devolucion ASC");
$stmtPrestamos->execute([':id' => $idLector]);
$misPrestamos = $stmtPrestamos->fetchAll();

$misReservas = Reserva::listarPorLector($idLector);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Librarium - Portal Estudiante</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { display: flex; min-height: 100vh; background: #f1f5f9; color: #0f172a; }
        .sidebar { width: 245px; background: #0f172a; color: #e2e8f0; display: flex; flex-direction: column; justify-content: space-between; padding: 1.5rem 1rem; }
        .marca { display: flex; align-items: center; gap: 0.75rem; padding: 0 0.5rem 1.5rem; border-bottom: 1px solid #1e293b; }
        .marca-icono { background: #2563eb; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
        .menu { list-style: none; margin-top: 1.2rem; }
        .menu li a { display: block; padding: 0.7rem 0.9rem; color: #cbd5e1; text-decoration: none; border-radius: 8px; font-size: 0.9rem; margin-bottom: 0.25rem; }
        .menu li a.activo, .menu li a:hover { background: #2563eb; color: #ffffff; font-weight: 600; }
        .perfil-box { background: #1e293b; padding: 0.85rem; border-radius: 10px; font-size: 0.82rem; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .seccion { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.4rem; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem; }
        th, td { text-align: left; padding: 0.75rem; border-bottom: 1px solid #e2e8f0; }
        th { color: #64748b; font-size: 0.78rem; text-transform: uppercase; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 0.45rem 0.85rem; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.82rem; }
        .badge { background: #eff6ff; color: #1d4ed8; padding: 0.2rem 0.55rem; border-radius: 6px; font-weight: 600; font-size: 0.8rem; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div>
            <div class="marca">
                <div class="marca-icono">📖</div>
                <div>
                    <div style="font-weight: 700; color: #fff;">Librarium</div>
                    <div style="font-size: 0.75rem; color: #94a3b8;">Portal Estudiante</div>
                </div>
            </div>
            <ul class="menu">
                <li><a href="?modulo=catalogo" class="<?= $modulo === 'catalogo' ? 'activo' : '' ?>">Consultar Catálogo</a></li>
                <li><a href="?modulo=prestamos" class="<?= $modulo === 'prestamos' ? 'activo' : '' ?>">Mis Préstamos (<?= count($misPrestamos) ?>)</a></li>
                <li><a href="?modulo=reservas" class="<?= $modulo === 'reservas' ? 'activo' : '' ?>">Mis Reservas (<?= count($misReservas) ?>)</a></li>
            </ul>
        </div>
        <div class="perfil-box">
            <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($usuario['nombre']) ?></div>
            <div style="color: #94a3b8; margin-bottom: 0.6rem;">Estudiante</div>
            <a href="?logout=1" style="color: #f87171; text-decoration: none; font-weight: 600;">Cerrar sesión →</a>
        </div>
    </aside>

    <main class="main">
        <h2 style="margin-bottom: 1rem;">Hola, <?= htmlspecialchars($usuario['nombre']) ?></h2>

        <?php if ($mensaje !== ''): ?>
            <div style="padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 1rem; background: <?= $tipoMensaje === 'ok' ? '#dcfce7' : '#fee2e2' ?>; color: <?= $tipoMensaje === 'ok' ? '#166534' : '#991b1b' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($modulo === 'catalogo'): ?>
        <section class="seccion">
            <h3>Catálogo Bibliográfico – Consulta y Reserva de Libros</h3>
            <form method="GET" style="margin-top:0.8rem; display:flex; gap:0.5rem;">
                <input type="hidden" name="modulo" value="catalogo">
                <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Buscar por título, autor o ISBN..." style="padding:0.5rem; border:1px solid #cbd5e1; border-radius:8px; flex:1;">
                <button type="submit" class="btn">Buscar</button>
            </form>
            <table>
                <thead><tr><th>Título / Autor</th><th>ISBN</th><th>Signatura</th><th>Disponibles</th><th>Reservar</th></tr></thead>
                <tbody>
                    <?php foreach ($catalogo as $item): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($item['titulo']) ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($item['autor']) ?></small></td>
                        <td><?= htmlspecialchars($item['isbn']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($item['signatura_topografica']) ?></span></td>
                        <td><?= (int)$item['disponibles'] ?> / <?= (int)$item['total_ejemplares'] ?></td>
                        <td>
                            <form method="POST" action="?modulo=catalogo">
                                <input type="hidden" name="accion" value="reservar_libro">
                                <input type="hidden" name="id_material" value="<?= $item['id_material'] ?>">
                                <button type="submit" class="btn">Reservar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <?php endif; ?>

        <?php if ($modulo === 'prestamos'): ?>
        <section class="seccion">
            <h3>Libros en mi poder y Fechas de Vencimiento</h3>
            <table>
                <thead><tr><th>Código</th><th>Título</th><th>Fecha Préstamo</th><th>Vencimiento</th><th>Renovaciones</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php if (empty($misPrestamos)): ?>
                        <tr><td colspan="6" style="color:#64748b;">No tienes libros prestados actualmente.</td></tr>
                    <?php else: ?>
                        <?php foreach ($misPrestamos as $p): ?>
                        <tr>
                            <td><span class="badge"><?= htmlspecialchars($p['codigo_barras']) ?></span></td>
                            <td><?= htmlspecialchars($p['titulo']) ?></td>
                            <td><?= htmlspecialchars($p['fecha_prestamo']) ?></td>
                            <td><strong><?= htmlspecialchars($p['fecha_prevista_devolucion']) ?></strong></td>
                            <td><?= (int)$p['renovaciones'] ?> / 1</td>
                            <td>
                                <form method="POST" action="?modulo=prestamos">
                                    <input type="hidden" name="accion" value="renovar_mi_prestamo">
                                    <input type="hidden" name="id_prestamo" value="<?= $p['id_prestamo'] ?>">
                                    <button type="submit" class="btn">Renovar (+14 días)</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php endif; ?>

        <?php if ($modulo === 'reservas'): ?>
        <section class="seccion">
            <h3>Mis Reservas Activas</h3>
            <table>
                <thead><tr><th>Título</th><th>Autor</th><th>Signatura</th><th>Fecha Reserva</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php if (empty($misReservas)): ?>
                        <tr><td colspan="5" style="color:#64748b;">No tienes reservas activas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($misReservas as $r): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['titulo']) ?></strong></td>
                            <td><?= htmlspecialchars($r['autor']) ?></td>
                            <td><span class="badge"><?= htmlspecialchars($r['signatura_topografica']) ?></span></td>
                            <td><?= htmlspecialchars($r['fecha_reserva']) ?></td>
                            <td><span class="badge"><?= htmlspecialchars($r['estado_reserva']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php endif; ?>
    </main>
</body>
</html>
