<?php
/**
 * instalar_panel_cocina.php
 *
 * Ejecutar UNA VEZ en el servidor de producción (O:\) desde el navegador:
 *   http://TU_SERVIDOR/sistema/instalar_panel_cocina
 *
 * Agrega "Panel Cocina" al menú Preparación del sidebar.
 * No requiere login. Borrar este archivo después de usarlo.
 */
header('Content-Type: text/html; charset=utf-8');

$pasos = [];
$errores = [];
$advertencias = [];

function paso(string $msg): void
{
    global $pasos;
    $pasos[] = $msg;
}

function error(string $msg): void
{
    global $errores;
    $errores[] = $msg;
}

function advertencia(string $msg): void
{
    global $advertencias;
    $advertencias[] = $msg;
}

$archivosRequeridos = [
    'pedidos_preparacion_panel.php' => __DIR__ . '/pedidos_preparacion_panel.php',
    '../balmanz/cocina_panel.php' => __DIR__ . '/../balmanz/cocina_panel.php',
    '../balmanz/cocina_panel.js' => __DIR__ . '/../balmanz/cocina_panel.js',
    '../balmanz/cocina_panel.css' => __DIR__ . '/../balmanz/cocina_panel.css',
];

foreach ($archivosRequeridos as $rel => $abs) {
    if (is_file($abs)) {
        paso("Archivo OK: {$rel}");
    } else {
        advertencia("Falta copiar: {$rel}");
    }
}

$conexionPath = __DIR__ . '/clases/conexion.php';
if (!is_file($conexionPath)) {
    error('No se encontró clases/conexion.php');
} else {
    require_once $conexionPath;
    paso('Conexión a base de datos cargada');
}

$menuAntes = [];
$menuDespues = [];
$accionMenu = 'sin cambios';

if (empty($errores) && isset($pdo)) {
    try {
        $stmtAntes = $pdo->query("
            SELECT s.idItemSidebarSub, s.nombre, s.nombre_archivo, s.orden, s.activo, p.nombre AS padre
            FROM items_sidebar_sub s
            INNER JOIN items_sidebar p ON p.idItemSidebar = s.idItemSidebar
            WHERE p.nombre = 'Preparación'
               OR s.nombre_archivo LIKE 'pedidos_preparacion%'
            ORDER BY p.nombre, s.orden, s.idItemSidebarSub
        ");
        $menuAntes = $stmtAntes ? $stmtAntes->fetchAll(PDO::FETCH_ASSOC) : [];

        $pdo->beginTransaction();

        $idPadre = (int)$pdo->query("
            SELECT idItemSidebar FROM items_sidebar
            WHERE activo = 1 AND (nombre = 'Preparación' OR LOWER(nombre) LIKE '%preparaci%')
            ORDER BY (nombre = 'Preparación') DESC, orden ASC, idItemSidebar ASC
            LIMIT 1
        ")->fetchColumn();

        if ($idPadre <= 0) {
            throw new RuntimeException('No se encontró el grupo "Preparación" en items_sidebar. Revisá el menú lateral en Gestión Menú.');
        }

        paso("Grupo sidebar Preparación encontrado (id={$idPadre})");

        $rowsSub = $pdo->query("
            SELECT idItemSidebarSub FROM items_sidebar_sub
            WHERE nombre_archivo = 'pedidos_preparacion_panel'
            ORDER BY idItemSidebarSub ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rowsSub)) {
            $pdo->prepare("
                UPDATE items_sidebar_sub
                SET orden = orden + 1
                WHERE idItemSidebar = ?
                  AND orden >= 3
                  AND nombre_archivo <> 'pedidos_preparacion_panel'
            ")->execute([$idPadre]);

            $insSub = $pdo->prepare("
                INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
                VALUES (:id, :arch, :n, :i, :o, :ac)
            ");
            $insSub->execute([
                ':id' => $idPadre,
                ':arch' => 'pedidos_preparacion_panel',
                ':n' => 'Panel Cocina',
                ':i' => '<i class="nav-icon fas fa-th-large"></i>',
                ':o' => 3,
                ':ac' => 1,
            ]);
            $accionMenu = 'insertado';
            paso('Ítem "Panel Cocina" agregado al menú Preparación');
        } else {
            $idKeep = (int)$rowsSub[0]['idItemSidebarSub'];
            $upd = $pdo->prepare("
                UPDATE items_sidebar_sub
                SET idItemSidebar = :id, nombre = :n, icono = :i, orden = :o, activo = 1
                WHERE idItemSidebarSub = :sub
            ");
            $upd->execute([
                ':id' => $idPadre,
                ':n' => 'Panel Cocina',
                ':i' => '<i class="nav-icon fas fa-th-large"></i>',
                ':o' => 3,
                ':sub' => $idKeep,
            ]);
            $accionMenu = 'actualizado';
            paso('Ítem "Panel Cocina" ya existía; se reactivó y ordenó correctamente');
        }

        $pdo->commit();

        $stmtDespues = $pdo->query("
            SELECT s.idItemSidebarSub, s.nombre, s.nombre_archivo, s.orden, s.activo, p.nombre AS padre
            FROM items_sidebar_sub s
            INNER JOIN items_sidebar p ON p.idItemSidebar = s.idItemSidebar
            WHERE p.idItemSidebar = {$idPadre}
            ORDER BY s.orden, s.idItemSidebarSub
        ");
        $menuDespues = $stmtDespues ? $stmtDespues->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error($e->getMessage());
    }
}

$ok = empty($errores);
$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/sistema'), '/\\');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instalar Panel Cocina</title>
  <style>
    body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; background: #0f1720; color: #e8eef4; }
    .wrap { max-width: 820px; margin: 0 auto; padding: 28px 20px 40px; }
    h1 { margin: 0 0 8px; font-size: 26px; }
    .sub { color: #9cb1c4; margin-bottom: 24px; }
    .card { background: #18232f; border: 1px solid rgba(255,255,255,.08); border-radius: 12px; padding: 18px 20px; margin-bottom: 16px; }
    .ok-box { background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.35); color: #86efac; padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; }
    .err-box { background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.35); color: #fca5a5; padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; }
    .warn-box { background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.35); color: #fcd34d; padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; }
    ul { margin: 8px 0 0; padding-left: 20px; }
    li { margin: 6px 0; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { border-bottom: 1px solid rgba(255,255,255,.08); padding: 8px 6px; text-align: left; }
    th { color: #9cb1c4; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; }
    .btn { display: inline-block; margin: 6px 8px 0 0; padding: 10px 16px; border-radius: 8px; background: #f59e0b; color: #111; text-decoration: none; font-weight: 700; }
    .btn.alt { background: #334155; color: #e2e8f0; }
    code { background: rgba(255,255,255,.06); padding: 2px 6px; border-radius: 4px; }
  </style>
</head>
<body>
<div class="wrap">
  <h1>Instalar Panel Cocina en sidebar</h1>
  <p class="sub">Script para producción (O:\). Ejecutar una sola vez.</p>

  <?php if ($ok): ?>
    <div class="ok-box">
      <strong>Instalación completada.</strong>
      Acción en menú: <code><?= htmlspecialchars($accionMenu, ENT_QUOTES, 'UTF-8') ?></code>.
      Recargá el sistema con Ctrl+F5 y buscá <strong>Preparación → Panel Cocina</strong>.
    </div>
  <?php else: ?>
    <div class="err-box">
      <strong>No se pudo completar.</strong> Revisá los errores abajo.
    </div>
  <?php endif; ?>

  <?php if ($advertencias): ?>
    <div class="warn-box">
      <strong>Advertencias (archivos):</strong>
      <ul>
        <?php foreach ($advertencias as $w): ?>
          <li><?= htmlspecialchars($w, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
      <p style="margin:10px 0 0">Copiá los archivos del panel desde el proyecto de desarrollo a <code>O:\sistema</code> y <code>O:\balmanz</code> antes de usar la pantalla.</p>
    </div>
  <?php endif; ?>

  <?php if ($errores): ?>
    <div class="card">
      <strong>Errores</strong>
      <ul>
        <?php foreach ($errores as $e): ?>
          <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($pasos): ?>
    <div class="card">
      <strong>Pasos ejecutados</strong>
      <ul>
        <?php foreach ($pasos as $p): ?>
          <li><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($menuDespues): ?>
    <div class="card">
      <strong>Menú Preparación (después)</strong>
      <table>
        <thead>
          <tr><th>Orden</th><th>Nombre</th><th>Archivo</th><th>Activo</th></tr>
        </thead>
        <tbody>
          <?php foreach ($menuDespues as $row): ?>
            <tr>
              <td><?= (int)$row['orden'] ?></td>
              <td><?= htmlspecialchars((string)$row['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><code><?= htmlspecialchars((string)$row['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?></code></td>
              <td><?= (int)$row['activo'] === 1 ? 'Sí' : 'No' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="card">
    <strong>Enlaces</strong><br>
    <a class="btn" href="<?= htmlspecialchars($baseUrl . '/pedidos_preparacion_panel', ENT_QUOTES, 'UTF-8') ?>">Abrir Panel Cocina</a>
    <a class="btn alt" href="<?= htmlspecialchars($baseUrl . '/index', ENT_QUOTES, 'UTF-8') ?>">Ir al inicio</a>
  </div>

  <div class="card">
    <strong>Importante</strong>
    <ul>
      <li>Este script no requiere login; <strong>borralo después</strong> de usarlo: <code>sistema/instalar_panel_cocina.php</code></li>
      <li>En la PC de cocina Balmanz el panel también está en <code>balmanz/cocina_panel.php</code></li>
    </ul>
  </div>
</div>
</body>
</html>
