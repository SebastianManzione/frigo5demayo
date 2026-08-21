<?php
/**
 * Migración: Módulo Pedidos de Preparación
 * Ejecutar una sola vez: http://localhost/frigo5demayo/sistema/migrations/crear_pedidos_preparacion.php
 */
require_once __DIR__ . '/../clases/conexion.php';

header('Content-Type: text/html; charset=utf-8');
$errores = [];
$ok      = [];

function run(PDO $pdo, string $desc, string $sql): void {
    global $errores, $ok;
    try {
        $pdo->exec($sql);
        $ok[] = "✓ $desc";
    } catch (PDOException $e) {
        $errores[] = "✗ $desc — " . $e->getMessage();
    }
}

// ── 1. Tabla principal ─────────────────────────────────────────────────────
run($pdo, 'Crear tabla pedidos_preparacion', "
    CREATE TABLE IF NOT EXISTS pedidos_preparacion (
        idPedidoPrep     INT          NOT NULL AUTO_INCREMENT,
        codPedido        VARCHAR(20)  NOT NULL,
        nombreCliente    VARCHAR(200) NOT NULL DEFAULT 'Cliente',
        tipoPrecio       ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista',
        idCliente        INT          NULL,
        observaciones    TEXT         NULL,
        estado           ENUM('pendiente','en_preparacion','preparado','vendido') NOT NULL DEFAULT 'pendiente',
        idUsuario        INT          NULL,
        idUsuarioPrep    INT          NULL,
        idVenta          INT          NULL,
        total            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        fechaAlta        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fechaPreparado   TIMESTAMP    NULL,
        PRIMARY KEY (idPedidoPrep),
        UNIQUE KEY uq_codPedido (codPedido),
        KEY idx_idCliente (idCliente),
        KEY idx_estado    (estado),
        KEY idx_fechaAlta (fechaAlta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

// Compatibilidad: agregar columna tipoPrecio en instalaciones que ya tenían la tabla creada
try {
    $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_preparacion' AND COLUMN_NAME = 'tipoPrecio'");
    $stmtCol->execute();
    $tieneTipoPrecio = (int)$stmtCol->fetchColumn() > 0;
    if (!$tieneTipoPrecio) {
        run($pdo, 'Agregar columna tipoPrecio en pedidos_preparacion', "
            ALTER TABLE pedidos_preparacion
            ADD COLUMN tipoPrecio ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista' AFTER nombreCliente
        ");
    } else {
        $ok[] = '· Columna tipoPrecio ya existía, omitido.';
    }
} catch (PDOException $e) {
    $errores[] = "✗ Verificar/agregar columna tipoPrecio — " . $e->getMessage();
}

// Compatibilidad: agregar columna idCliente en instalaciones que ya tenían la tabla creada
try {
    $stmtColCli = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_preparacion' AND COLUMN_NAME = 'idCliente'");
    $stmtColCli->execute();
    $tieneIdCliente = (int)$stmtColCli->fetchColumn() > 0;
    if (!$tieneIdCliente) {
        run($pdo, 'Agregar columna idCliente en pedidos_preparacion', "
            ALTER TABLE pedidos_preparacion
            ADD COLUMN idCliente INT NULL AFTER tipoPrecio,
            ADD KEY idx_idCliente (idCliente)
        ");
    } else {
        $ok[] = '· Columna idCliente ya existía, omitido.';
    }
} catch (PDOException $e) {
    $errores[] = "✗ Verificar/agregar columna idCliente — " . $e->getMessage();
}

// ── 2. Tabla detalle ───────────────────────────────────────────────────────
run($pdo, 'Crear tabla pedidos_preparacion_detalle', "
    CREATE TABLE IF NOT EXISTS pedidos_preparacion_detalle (
        idDetalle       INT           NOT NULL AUTO_INCREMENT,
        idPedidoPrep    INT           NOT NULL,
        idProducto      INT           NULL,
        nombre          VARCHAR(200)  NOT NULL DEFAULT '',
        cantidad        DECIMAL(12,3) NOT NULL DEFAULT 1.000,
        precio          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        subtotal        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (idDetalle),
        KEY idx_idPedidoPrep (idPedidoPrep)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

// ── 3. Sidebar: ítem padre ─────────────────────────────────────────────────
// El ítem padre DEBE tener nombre_archivo='' para que el sidebar lo trate como grupo/dropdown
// (si nombre_archivo tiene valor, se renderiza como enlace directo, no como menú)
$pdo->exec("UPDATE items_sidebar SET nombre_archivo = '' WHERE nombre_archivo = 'preparacion_padre'");
$existe = (int)$pdo->query("SELECT COUNT(*) FROM items_sidebar WHERE nombre = 'Preparación' AND nombre_archivo = ''")->fetchColumn();
if ($existe === 0) {
    run($pdo, 'Insertar ítem padre sidebar (Preparación)', "
        INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo)
        VALUES ('Preparación', '', '<i class=\"nav-icon fas fa-utensils\"></i>', 20, 1)
    ");
} else {
    $ok[] = '· Ítem padre ya existía, omitido.';
}

// ── 4. Sidebar: sub-ítems ──────────────────────────────────────────────────
$idPadre = (int)$pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE nombre = 'Preparación' AND nombre_archivo = '' LIMIT 1")->fetchColumn();

if ($idPadre > 0) {
    $subItems = [
        ['Ingresar Pedido', 'pedidos_preparacion',          '<i class="nav-icon fas fa-plus-circle"></i>', 1],
        ['Vista Cocina',    'pedidos_preparacion_cocina',   '<i class="nav-icon fas fa-eye"></i>',         2],
        ['Panel Cocina',    'pedidos_preparacion_panel',    '<i class="nav-icon fas fa-th-large"></i>',    3],
        ['Historial',       'pedidos_preparacion_historial','<i class="nav-icon fas fa-history"></i>',     4],
    ];
    foreach ($subItems as [$nombre, $archivo, $icono, $orden]) {
        $existeSub = (int)$pdo->prepare("SELECT COUNT(*) FROM items_sidebar_sub WHERE nombre_archivo = ?")->execute([$archivo]);
        // Re-check properly
        $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM items_sidebar_sub WHERE nombre_archivo = ?");
        $stmtChk->execute([$archivo]);
        $existeSub = (int)$stmtChk->fetchColumn();
        if ($existeSub === 0) {
            run($pdo, "Insertar sub-ítem sidebar: $nombre", "
                INSERT INTO items_sidebar_sub (idItemSidebar, nombre, nombre_archivo, icono, orden, activo)
                VALUES ($idPadre, " . $pdo->quote($nombre) . ", " . $pdo->quote($archivo) . ", " . $pdo->quote($icono) . ", $orden, 1)
            ");
        } else {
            $ok[] = "· Sub-ítem '$nombre' ya existía, omitido.";
        }
    }
} else {
    $errores[] = '✗ No se encontró el idItemSidebar del padre. Verificar manualmente.';
}

// ── Mostrar resultado ──────────────────────────────────────────────────────
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Migración Pedidos de Preparación</title>
<style>
  body { font-family: monospace; padding: 30px; background: #0f1117; color: #e2e8f0; }
  h1   { color: #6366f1; }
  .ok  { color: #4ade80; }
  .err { color: #f87171; }
  .links a { display: inline-block; margin: 8px 4px 0; padding: 8px 18px;
             border-radius: 6px; background: #6366f1; color: #fff; text-decoration: none; font-size: 14px; }
</style>
</head>
<body>
<h1>Migración: Pedidos de Preparación</h1>
<?php foreach ($ok as $msg)     echo "<p class='ok'>$msg</p>"; ?>
<?php foreach ($errores as $msg) echo "<p class='err'>$msg</p>"; ?>
<?php if (empty($errores)): ?>
  <p class='ok'><strong>✓ Migración completada sin errores.</strong></p>
<?php else: ?>
  <p class='err'><strong>✗ Finalizó con errores. Revisar arriba.</strong></p>
<?php endif; ?>
<div class="links">
  <a href="../pedidos_preparacion">Ir a Ingresar Pedido</a>
  <a href="../pedidos_preparacion_cocina">Ir a Vista Cocina</a>
  <a href="../pedidos_preparacion_panel">Ir a Panel Cocina</a>
  <a href="../index">Ir al Sistema</a>
</div>
</body>
</html>
