<?php
/**
 * migrar_ctacte_proveedores.php
 * Migración: agrega cuenta corriente a proveedores.
 * - Columnas ctaCte, saldoCtaCte, limiteSaldoAcreedor a tabla proveedores
 * - Crea tabla ctacte_proveedores
 * Ejecutar una sola vez desde el navegador o CLI.
 */
include('clases/conexion.php');

$pasos  = [];
$errores = [];

// ── 1. Columna ctaCte en proveedores ─────────────────────────────────────────
try {
    $col = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'ctaCte'")->fetchColumn();
    if (!$col) {
        $pdo->exec("ALTER TABLE proveedores ADD COLUMN ctaCte TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Tiene cuenta corriente habilitada'");
        $pasos[] = "✅ Columna <code>proveedores.ctaCte</code> creada";
    } else {
        $pasos[] = "ℹ️ Columna <code>proveedores.ctaCte</code> ya existe";
    }
} catch (PDOException $e) {
    $errores[] = "❌ ctaCte en proveedores: " . $e->getMessage();
}

// ── 2. Columna saldoCtaCte en proveedores ────────────────────────────────────
try {
    $col = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'saldoCtaCte'")->fetchColumn();
    if (!$col) {
        $pdo->exec("ALTER TABLE proveedores ADD COLUMN saldoCtaCte DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Saldo acumulado de cuenta corriente (negativo = le debemos)'");
        $pasos[] = "✅ Columna <code>proveedores.saldoCtaCte</code> creada";
    } else {
        $pasos[] = "ℹ️ Columna <code>proveedores.saldoCtaCte</code> ya existe";
    }
} catch (PDOException $e) {
    $errores[] = "❌ saldoCtaCte en proveedores: " . $e->getMessage();
}

// ── 3. Columna limiteSaldoAcreedor en proveedores ────────────────────────────
try {
    $col = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'limiteSaldoAcreedor'")->fetchColumn();
    if (!$col) {
        $pdo->exec("ALTER TABLE proveedores ADD COLUMN limiteSaldoAcreedor DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Límite de deuda máxima al proveedor (0 = sin límite)'");
        $pasos[] = "✅ Columna <code>proveedores.limiteSaldoAcreedor</code> creada";
    } else {
        $pasos[] = "ℹ️ Columna <code>proveedores.limiteSaldoAcreedor</code> ya existe";
    }
} catch (PDOException $e) {
    $errores[] = "❌ limiteSaldoAcreedor en proveedores: " . $e->getMessage();
}

// ── 4. Tabla ctacte_proveedores ──────────────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS ctacte_proveedores (
        idMovimiento   INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        debe           DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Recibimos mercadería: le debemos al proveedor',
        haber          DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Pagamos al proveedor',
        concepto       VARCHAR(500)  DEFAULT NULL,
        id_lote        INT(11)       DEFAULT NULL COMMENT 'Lote de ingreso origen (si aplica)',
        id_usuario     INT(11)       DEFAULT NULL,
        fecha          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha),
        INDEX idx_lote (id_lote)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
      COMMENT='Cuenta corriente de proveedores — debe=recibimos merch, haber=pagamos'");
    $pasos[] = "✅ Tabla <code>ctacte_proveedores</code> creada (o ya existía)";
} catch (PDOException $e) {
    $errores[] = "❌ Tabla ctacte_proveedores: " . $e->getMessage();
}

?><!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Migración CTA CTE Proveedores</title>
<style>
  body{font-family:monospace;padding:24px;background:#111;color:#e2e8f0}
  h2{color:#d4af37}
  .ok{color:#4ade80}.err{color:#f87171}.info{color:#94a3b8}
  ul{line-height:2}
</style>
</head>
<body>
<h2>Migración: Cuenta Corriente de Proveedores</h2>
<?php if (!empty($errores)): ?>
  <h3 class="err">⚠️ Errores (<?= count($errores) ?>)</h3>
  <ul><?php foreach ($errores as $e): ?><li class="err"><?= $e ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!empty($pasos)): ?>
  <h3 class="ok">Resultados</h3>
  <ul><?php foreach ($pasos as $p): ?><li><?= $p ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<p class="info">Ahora podés activar la cuenta corriente de cada proveedor desde su página de detalle.</p>
<p><a href="proveedores" style="color:#d4af37">← Volver a Proveedores</a></p>
</body>
</html>
