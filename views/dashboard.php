<?php
declare(strict_types=1);
session_start();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

if (!isset($_SESSION['usuario'])) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/conexiondb.php';
require_once __DIR__ . '/../models/materialbibliografico.php';
require_once __DIR__ . '/../models/ejemplar.php';
require_once __DIR__ . '/../models/lector.php';
require_once __DIR__ . '/../models/circulacion.php';
require_once __DIR__ . '/../models/inventario.php';

$usuario = $_SESSION['usuario'];
$esAdmin = ($usuario['perfil'] === 'Administrador');
$moduloDefault = $esAdmin ? 'estadisticas' : 'dashboard';
$modulo = $_GET['modulo'] ?? $moduloDefault;

$mensaje = '';
$tipoMensaje = 'ok';
$resultadoEscaneo = null;

$pdo = ConexionBD::obtenerConexion();
if ($esAdmin && isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_librarium_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Titulo', 'Autor', 'ISBN', 'Dewey', 'Signatura', 'Total Ejemplares', 'Disponibles']);
    foreach (MaterialBibliografico::buscar() as $fila) {
        fputcsv($out, [$fila['titulo'], $fila['autor'], $fila['isbn'], $fila['clasificacion_dewey'], $fila['signatura_topografica'], $fila['total_ejemplares'], $fila['disponibles']]);
    }
    fclose($out);
    exit;
}

$stmtUser = $pdo->prepare("SELECT id_usuario FROM usuarios_sistema WHERE correo_institucional = :c LIMIT 1");
$stmtUser->execute([':c' => $usuario['correo']]);
$idBibliotecario = (int)$stmtUser->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') 
    {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'registrar_libro' && !$esAdmin) {
            $material = new MaterialBibliografico(
                $_POST['titulo'] ?? '', $_POST['autor'] ?? '', $_POST['editorial'] ?? '',
                (int)($_POST['anio'] ?? date('Y')), $_POST['isbn'] ?? '',
                $_POST['dewey'] ?? '', $_POST['signatura'] ?? '', $_POST['materias'] ?? ''
            );
            $material->guardar();
            $mensaje = 'Material bibliográfico registrado correctamente en el catálogo.';
        } elseif ($accion === 'registrar_ejemplares' && !$esAdmin) {
            $creados = Ejemplar::registrarLote(
                (int)$_POST['id_material'], (int)$_POST['cantidad'],
                $_POST['codigo_inicial'] ?? 'LB-00001', $_POST['ubicacion'] ?? 'Estantería General'
            );
            $mensaje = "Se generaron {$creados} ejemplares físicos con código de barras único.";
        } elseif ($accion === 'registrar_lector' && $esAdmin) {
            $lector = new Lector(
                $_POST['nombres'] ?? '', $_POST['apellidos'] ?? '', $_POST['documento'] ?? '',
                $_POST['tipo_usuario'] ?? 'Estudiante', $_POST['grado_area'] ?? '',
                $_POST['correo'] ?? '', $_POST['telefono'] ?? ''
            );
            $lector->registrar();
            $mensaje = 'Usuario de biblioteca (Estudiante / Docente) registrado exitosamente.';
        } elseif ($accion === 'registrar_prestamo' && !$esAdmin) {
            $circ = new Circulacion();
            $circ->registrarPrestamo((int)$_POST['id_ejemplar'], (int)$_POST['id_lector'], $idBibliotecario, (int)($_POST['dias'] ?? 14));
            $mensaje = 'Préstamo registrado. El ejemplar cambió a estado Prestado.';
        }  elseif ($accion === 'renovar_prestamo' && !$esAdmin) {
            $circ = new Circulacion();
            $circ->renovarPrestamo((int)$_POST['id_prestamo'], 14);
            $mensaje = 'Préstamo renovado por 14 días adicionales.';

        } elseif ($accion === 'registrar_devolucion' && !$esAdmin) {
            $circ = new Circulacion();
            $circ->registrarDevolucion((int)$_POST['id_prestamo'], $_POST['estado_fisico'] ?? 'Disponible', $_POST['observacion'] ?? 'Buen estado');
            $mensaje = 'Devolución procesada y estado del ejemplar actualizado.';
        } elseif ($accion === 'iniciar_jornada' && !$esAdmin) {
            $inv = new Inventario();
            $idJornada = $inv->iniciarJornada($_POST['nombre_periodo'] ?? 'Inventario General');
            $mensaje = "Jornada de inventario #{$idJornada} iniciada correctamente.";
        } elseif ($accion === 'escanear_codigo' && !$esAdmin) {
            $inv = new Inventario();
            $resultadoEscaneo = $inv->escanearYConfrontar((int)$_POST['id_jornada'], $_POST['codigo_barras'] ?? '');
            $mensaje = "Código {$resultadoEscaneo['codigo']} confrontado: {$resultadoEscaneo['resultado']}.";
                } elseif ($accion === 'eliminar_libro' && !$esAdmin) {
            MaterialBibliografico::eliminar((int)$_POST['id_material']);
            $mensaje = 'Título dado de baja del catálogo correctamente.';
        }
    } catch (Throwable $e) {
        $mensaje = $e->getMessage();
        $tipoMensaje = 'error';
    }
    }
$totalTitulos      = (int)$pdo->query("SELECT COUNT(*) FROM materiales_bibliograficos")->fetchColumn();
$totalEjemplares   = (int)$pdo->query("SELECT COUNT(*) FROM ejemplares")->fetchColumn();
$disponibles       = (int)$pdo->query("SELECT COUNT(*) FROM ejemplares WHERE estado = 'Disponible'")->fetchColumn();
$prestamosActivos  = (int)$pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_prestamo = 'Activo'")->fetchColumn();
$prestamosVencidos = (int)$pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_prestamo = 'Activo' AND fecha_prevista_devolucion < CURDATE()")->fetchColumn();
$totalLectores     = (int)$pdo->query("SELECT COUNT(*) FROM lectores")->fetchColumn();


$catalogo = MaterialBibliografico::buscar($_GET['q'] ?? '');
$lectores = Lector::buscar();
$ejemplaresDisponibles = $pdo->query("SELECT e.id_ejemplar, e.codigo_barras, m.titulo FROM ejemplares e INNER JOIN materiales_bibliograficos m ON e.id_material = m.id_material WHERE e.estado = 'Disponible' ORDER BY e.codigo_barras ASC")->fetchAll();
$listaPrestamosActivos = $pdo->query("SELECT p.id_prestamo, e.codigo_barras, m.titulo, CONCAT(l.nombres, ' ', l.apellidos) AS lector, p.fecha_prestamo, p.fecha_prevista_devolucion FROM prestamos p INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar INNER JOIN materiales_bibliograficos m ON e.id_material = m.id_material INNER JOIN lectores l ON p.id_lector = l.id_lector WHERE p.estado_prestamo = 'Activo' ORDER BY p.fecha_prevista_devolucion ASC")->fetchAll();
$jornadas = $pdo->query("SELECT * FROM jornadas_inventario ORDER BY id_jornada DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Librarium - <?= htmlspecialchars($usuario['perfil']) ?></title>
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
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .tarjetas { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1.8rem; }
        .card { background: #ffffff; padding: 1.2rem; border-radius: 12px; border: 1px solid #e2e8f0; }
        .card span { font-size: 0.8rem; color: #64748b; }
        .card h3 { font-size: 1.7rem; margin-top: 0.35rem; color: #0f172a; }
        .card.alerta h3 { color: #dc2626; }
        .seccion { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.4rem; margin-bottom: 1.5rem; }
        .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.9rem; margin-top: 1rem; }
        input, select { width: 100%; padding: 0.6rem 0.8rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; background: #fff; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 0.65rem 1.2rem; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-verde { background: #16a34a; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem; }
        th, td { text-align: left; padding: 0.75rem; border-bottom: 1px solid #e2e8f0; }
        th { color: #64748b; font-size: 0.78rem; text-transform: uppercase; }
        .badge { background: #eff6ff; color: #1d4ed8; padding: 0.2rem 0.55rem; border-radius: 6px; font-weight: 600; font-size: 0.8rem; }
        .badge-ok { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div>
            <div class="marca">
                <div class="marca-icono">📖</div>
                <div>
                    <div style="font-weight: 700; color: #fff;">Librarium</div>
                    <div style="font-size: 0.75rem; color: #94a3b8;"><?= htmlspecialchars($usuario['perfil']) ?></div>
                </div>
            </div>
            <ul class="menu">
                <?php if ($esAdmin): ?>
                    <li><a href="?modulo=estadisticas" class="<?= $modulo === 'estadisticas' ? 'activo' : '' ?>">Estadísticas</a></li>
                    <li><a href="?modulo=usuarios" class="<?= $modulo === 'usuarios' ? 'activo' : '' ?>">Usuarios / Estudiantes</a></li>
                <?php else: ?>
                    <li><a href="?modulo=dashboard" class="<?= $modulo === 'dashboard' ? 'activo' : '' ?>">Dashboard</a></li>
                    <li><a href="?modulo=catalogacion" class="<?= $modulo === 'catalogacion' ? 'activo' : '' ?>">Catalogación</a></li>
                    <li><a href="?modulo=ejemplares" class="<?= $modulo === 'ejemplares' ? 'activo' : '' ?>">Ejemplares</a></li>
                    <li><a href="?modulo=circulacion" class="<?= $modulo === 'circulacion' ? 'activo' : '' ?>">Circulación</a></li>
                    <li><a href="?modulo=inventario" class="<?= $modulo === 'inventario' ? 'activo' : '' ?>">Inventario</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="perfil-box">
            <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($usuario['nombre']) ?></div>
            <div style="color: #94a3b8; margin-bottom: 0.6rem;"><?= htmlspecialchars($usuario['perfil']) ?></div>
            <a href="?logout=1" style="color: #f87171; text-decoration: none; font-weight: 600;">Cerrar sesión →</a>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <span style="font-size: 0.75rem; color: #2563eb; font-weight: 700;">PERFIL <?= strtoupper(htmlspecialchars($usuario['perfil'])) ?> · <?= strtoupper(htmlspecialchars($modulo)) ?></span>
                <h2>Buenos días, <?= htmlspecialchars($usuario['nombre']) ?></h2>
            </div>
            <span style="font-size: 0.85rem; color: #64748b;"><?= date('d/m/Y') ?></span>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div style="padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 1rem; background: <?= $tipoMensaje === 'ok' ? '#dcfce7' : '#fee2e2' ?>; color: <?= $tipoMensaje === 'ok' ? '#166534' : '#991b1b' ?>;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($esAdmin): ?>
            <?php if ($modulo === 'estadisticas'): ?>
                <section class="tarjetas">
                    <div class="card"><span>Estudiantes / Docentes</span><h3><?= $totalLectores ?></h3></div>
                    <div class="card"><span>Títulos catalogados</span><h3><?= $totalTitulos ?></h3></div>
                    <div class="card"><span>Total ejemplares</span><h3><?= $totalEjemplares ?></h3></div>
                    <div class="card"><span>Préstamos activos</span><h3><?= $prestamosActivos ?></h3></div>
                    <div class="card alerta"><span>Préstamos vencidos</span><h3><?= $prestamosVencidos ?></h3></div>
                </section>
                <section class="seccion">
                    <h3>Indicadores de Gestión Institucional (Estadísticas)</h3> <a href="?modulo=estadisticas&exportar=csv" class="btn" style="text-decoration:none; display:inline-block; margin-top:0.6rem;">⬇ Descargar Reporte CSV</a>
                    <table>
                        <thead><tr><th>Indicador de Biblioteca</th><th>Valor Actual</th><th>Estado</th></tr></thead>
                        <tbody>
                            <tr><td>Tasa de disponibilidad de colección</td><td><?= $totalEjemplares > 0 ? round(($disponibles / $totalEjemplares) * 100, 1) : 0 ?> %</td><td><span class="badge badge-ok">Óptimo</span></td></tr>
                            <tr><td>Total de usuarios habilitados para préstamo</td><td><?= $totalLectores ?> usuarios</td><td><span class="badge">Activo</span></td></tr>
                            <tr><td>Ejemplares actualmente en circulación</td><td><?= $prestamosActivos ?> ejemplares</td><td><span class="badge">En curso</span></td></tr>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>

            <?php if ($modulo === 'usuarios'): ?>
                <section class="seccion">
                    <h3>Creación de Usuarios de Biblioteca (Estudiantes y Docentes - HU06)</h3>
                    <form method="POST" action="?modulo=usuarios" class="grid-form">
                        <input type="hidden" name="accion" value="registrar_lector">
                        <input type="text" name="nombres" placeholder="Nombres *" required>
                        <input type="text" name="apellidos" placeholder="Apellidos *" required>
                        <input type="text" name="documento" placeholder="Documento de identidad *" required>
                        <select name="tipo_usuario"><option value="Estudiante">Estudiante</option><option value="Docente">Docente</option></select>
                        <input type="text" name="grado_area" placeholder="Grado o Área (Ej: 1002 / Ciencias) *" required>
                        <input type="email" name="correo" placeholder="Correo electrónico *" required>
                        <input type="text" name="telefono" placeholder="Teléfono *" required>
                        <button type="submit" class="btn">+ Crear usuario</button>
                    </form>
                </section>
                <section class="seccion">
                    <h3>Directorio de Estudiantes y Docentes Registrados</h3>
                    <table>
                        <thead><tr><th>Nombre Completo</th><th>Documento</th><th>Tipo</th><th>Grado / Área</th><th>Préstamos Activos</th></tr></thead>
                        <tbody>
                            <?php if (empty($lectores)): ?>
                                <tr><td colspan="5" style="color: #64748b;">No hay usuarios registrados aún.</td></tr>
                            <?php else: ?>
                                <?php foreach ($lectores as $lec): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($lec['nombres'] . ' ' . $lec['apellidos']) ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($lec['correo']) ?></small></td>
                                    <td><?= htmlspecialchars($lec['documento']) ?></td>
                                    <td><span class="badge"><?= htmlspecialchars($lec['tipo_usuario']) ?></span></td>
                                    <td><?= htmlspecialchars($lec['grado_area']) ?></td>
                                    <td><?= (int)$lec['prestamos_activos'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$esAdmin): ?>
            <?php if ($modulo === 'dashboard'): ?>
            <section class="tarjetas">
                <div class="card"><span>Títulos registrados</span><h3><?= $totalTitulos ?></h3></div>
                <div class="card"><span>Total ejemplares</span><h3><?= $totalEjemplares ?></h3></div>
                <div class="card"><span>Disponibles</span><h3><?= $disponibles ?></h3></div>
                <div class="card"><span>Préstamos activos</span><h3><?= $prestamosActivos ?></h3></div>
                <div class="card alerta"><span>Préstamos vencidos</span><h3><?= $prestamosVencidos ?></h3></div>
            </section>
            <?php endif; ?>

            <?php if ($modulo === 'dashboard' || $modulo === 'catalogacion'): ?>
            <section class="seccion">
                <h3>Catalogación Grado 1 – Registrar Nuevo Material (HU03)</h3>
                <form method="POST" action="?modulo=catalogacion" class="grid-form">
                    <input type="hidden" name="accion" value="registrar_libro">
                    <input type="text" name="titulo" placeholder="Título de la obra *" required>
                    <input type="text" name="autor" placeholder="Autor *" required>
                    <input type="text" name="editorial" placeholder="Editorial *" required>
                    <input type="number" name="anio" placeholder="Año (Ej: 2024) *" required>
                    <input type="text" name="isbn" placeholder="ISBN (Ej: 978-9580474724) *" required>
                    <input type="text" name="dewey" placeholder="Clasificación Dewey (Ej: 863.44) *" required>
                    <input type="text" name="signatura" placeholder="Signatura topográfica (Ej: GAR c.1) *" required>
                    <input type="text" name="materias" placeholder="Materias separadas por ; *" required>
                    <button type="submit" class="btn">+ Guardar en catálogo</button>
                </form>
            </section>
            <section class="seccion">
                <h3>Catálogo Bibliográfico</h3>
                <table>
                    <thead><tr><th>Título / Autor</th><th>ISBN</th><th>Dewey</th><th>Signatura</th><th>Ejemplares</th><th>Disponibles</th></tr></thead>
                    <tbody>
                        <?php if (empty($catalogo)): ?>
                            <tr><td colspan="6" style="color: #64748b;">Aún no hay registros bibliográficos.</td></tr>
                        <?php else: ?>
                            <?php foreach ($catalogo as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['titulo']) ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($item['autor']) ?></small></td>
                                <td><?= htmlspecialchars($item['isbn']) ?></td>
                                <td><span class="badge"><?= htmlspecialchars($item['clasificacion_dewey']) ?></span></td>
                                <td><?= htmlspecialchars($item['signatura_topografica']) ?></td>
                                <td><?= (int)$item['total_ejemplares'] ?></td>
                                <td><?= (int)$item['disponibles'] ?></td>
                            </tr>
                            <td>
    <form method="POST" action="?modulo=catalogacion" onsubmit="return confirm('¿Desea dar de baja este título?');">
        <input type="hidden" name="accion" value="eliminar_libro">
        <input type="hidden" name="id_material" value="<?= (int)$item['id_material'] ?>">
        <button type="submit" class="btn" style="background:#dc2626; padding:0.35rem 0.65rem; font-size:0.8rem;">Eliminar</button>
    </form>
</td>

                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>

            <?php if ($modulo === 'ejemplares'): ?>
            <section class="seccion">
                <h3>Alta de Ejemplares Físicos por Lote (HU05)</h3>
                <form method="POST" action="?modulo=ejemplares" class="grid-form">
                    <input type="hidden" name="accion" value="registrar_ejemplares">
                    <select name="id_material" required>
                        <option value="">Seleccione un título catalogado *</option>
                        <?php foreach ($catalogo as $c): ?>
                            <option value="<?= $c['id_material'] ?>"><?= htmlspecialchars($c['titulo']) ?> (<?= htmlspecialchars($c['isbn']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="cantidad" min="1" max="50" value="1" placeholder="Cantidad de copias *" required>
                    <input type="text" name="codigo_inicial" placeholder="Código inicial (Ej: LB-00100) *" required>
                    <input type="text" name="ubicacion" placeholder="Ubicación física (Ej: Estante A-3) *" required>
                    <button type="submit" class="btn">+ Generar ejemplares</button>
                </form>
            </section>
            <section class="seccion">
                <h3>Ejemplares disponibles en estantería</h3>
                <table>
                    <thead><tr><th>Código de Barras</th><th>Título asociado</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach ($ejemplaresDisponibles as $ej): ?>
                        <tr>
                            <td><span class="badge"><?= htmlspecialchars($ej['codigo_barras']) ?></span></td>
                            <td><?= htmlspecialchars($ej['titulo']) ?></td>
                            <td><span class="badge badge-ok">Disponible</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>
                        <?php if ($modulo === 'circulacion'): ?>
            <section class="seccion">
                <h3>Registrar Nuevo Préstamo (HU07)</h3>
                <form method="POST" action="?modulo=circulacion" class="grid-form">
                    <input type="hidden" name="accion" value="registrar_prestamo">
                    <select name="id_ejemplar" required>
                        <option value="">Seleccione ejemplar disponible *</option>
                        <?php foreach ($ejemplaresDisponibles as $ej): ?>
                            <option value="<?= $ej['id_ejemplar'] ?>"><?= htmlspecialchars($ej['codigo_barras']) ?> - <?= htmlspecialchars($ej['titulo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_lector" required>
                        <option value="">Seleccione estudiante o docente *</option>
                        <?php foreach ($lectores as $lec): ?>
                            <option value="<?= $lec['id_lector'] ?>"><?= htmlspecialchars($lec['nombres'] . ' ' . $lec['apellidos']) ?> (<?= htmlspecialchars($lec['documento']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="dias" value="14" min="1" max="30" placeholder="Días de préstamo">
                    <button type="submit" class="btn">Confirmar préstamo</button>
                </form>
            </section>

            <section class="seccion">
                <h3>Gestión de Préstamos Activos: Devoluciones (HU08) y Renovaciones (HU09)</h3>
                <table>
                    <thead>
                        <tr><th>Código</th><th>Libro</th><th>Lector</th><th>Vencimiento</th><th>Devolución (Estado y Novedad)</th><th>Renovar</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listaPrestamosActivos)): ?>
                            <tr><td colspan="6" style="color: #64748b;">No hay préstamos activos en este momento.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listaPrestamosActivos as $p): ?>
                            <tr>
                                <td><span class="badge"><?= htmlspecialchars($p['codigo_barras']) ?></span></td>
                                <td><?= htmlspecialchars($p['titulo']) ?></td>
                                <td><?= htmlspecialchars($p['lector']) ?></td>
                                <td><?= htmlspecialchars($p['fecha_prevista_devolucion']) ?></td>
                                <td>
                                    <form method="POST" action="?modulo=circulacion" style="display:flex; gap:0.4rem; align-items:center;">
                                        <input type="hidden" name="accion" value="registrar_devolucion">
                                        <input type="hidden" name="id_prestamo" value="<?= $p['id_prestamo'] ?>">
                                        <select name="estado_fisico" style="padding:0.35rem; font-size:0.8rem; width:auto;">
                                            <option value="Disponible">Buen estado</option>
                                            <option value="En reparacion">Con daño / Reparación</option>
                                        </select>
                                        <input type="text" name="observacion" placeholder="Observación" value="Sin novedad" style="padding:0.35rem; font-size:0.8rem; width:120px;">
                                        <button type="submit" class="btn btn-verde" style="padding:0.35rem 0.65rem; font-size:0.8rem;">Devolver</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="?modulo=circulacion" style="display:inline;">
                                        <input type="hidden" name="accion" value="renovar_prestamo">
                                        <input type="hidden" name="id_prestamo" value="<?= $p['id_prestamo'] ?>">
                                        <button type="submit" class="btn" style="padding:0.35rem 0.65rem; font-size:0.8rem;">+14 días</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
            <?php endif; ?>


            <?php if ($modulo === 'inventario'): ?>
            <section class="seccion">
                <h3>Iniciar Jornada de Inventario Físico (HU10)</h3>
                <form method="POST" action="?modulo=inventario" class="grid-form">
                    <input type="hidden" name="accion" value="iniciar_jornada">
                    <input type="text" name="nombre_periodo" placeholder="Nombre de la jornada (Ej: Inventario 2026-2)" required>
                    <button type="submit" class="btn">+ Abrir jornada</button>
                </form>
            </section>
            <section class="seccion">
                <h3>Escaneo y Confrontación Física de Ejemplares (HU11)</h3>
                <form method="POST" action="?modulo=inventario" class="grid-form">
                    <input type="hidden" name="accion" value="escanear_codigo">
                    <select name="id_jornada" required>
                        <option value="">Seleccione jornada activa *</option>
                        <?php foreach ($jornadas as $j): ?>
                            <option value="<?= $j['id_jornada'] ?>">#<?= $j['id_jornada'] ?> - <?= htmlspecialchars($j['nombre_periodo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="codigo_barras" placeholder="Escanee o digite código (Ej: LB-00100) *" required>
                    <button type="submit" class="btn">Confrontar ejemplar</button>
                </form>
                                <?php if ($resultadoEscaneo): ?>
                    <?php $resumenInv = (new Inventario())->obtenerResumenConfrontacion((int)$_POST['id_jornada']); ?>
                    <div style="margin-top:1rem; padding:0.9rem; background:#eff6ff; border-radius:8px;">
                        <p><strong>Resultado del escaneo:</strong> <?= htmlspecialchars($resultadoEscaneo['resultado']) ?> — Código: <code><?= htmlspecialchars($resultadoEscaneo['codigo']) ?></code></p>
                        <p style="margin-top:0.5rem; font-size:0.88rem;">
                            <strong>Resumen de jornada:</strong>
                            Encontrados: <strong><?= $resumenInv['encontrados'] ?></strong> |
                            Faltantes: <strong><?= $resumenInv['faltantes'] ?></strong> |
                            No registrados: <strong><?= $resumenInv['no_registrados'] ?></strong> |
                            Con novedades: <strong><?= $resumenInv['con_novedades'] ?></strong>
                        </p>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
