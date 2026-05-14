<?php
/**
 * Renumera idCliente e idProveedor para que coincidan con nroCliente/nroProveedor
 * Actualiza también todas las tablas relacionadas.
 */

$host   = 'localhost';
$dbname = 'frigo5demayo';
$user   = 'root';
$pass   = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Error de conexion: " . $e->getMessage() . "\n");
}

$OFFSET = 100000; // Offset temporal para evitar colisiones durante la transición

// ============================
// RENUMERAR CLIENTES
// ============================
echo "=== RENUMERANDO CLIENTES ===\n";

// Obtener mapeo: old idCliente → new idCliente (nroCliente)
$rows = $pdo->query("SELECT idCliente, nroCliente FROM clientes WHERE nroCliente IS NOT NULL ORDER BY idCliente")->fetchAll(PDO::FETCH_ASSOC);
$mapClientes = [];
foreach ($rows as $r) {
    $mapClientes[(int)$r['idCliente']] = (int)$r['nroCliente'];
}

echo "  Clientes a renumerar: " . count($mapClientes) . "\n";

// Detectar duplicados en nroCliente
$usados = [];
$dupes  = [];
foreach ($mapClientes as $old => $new) {
    if (isset($usados[$new])) {
        $dupes[] = "nroCliente=$new aparece en idCliente=$old y idCliente={$usados[$new]}";
    } else {
        $usados[$new] = $old;
    }
}
if ($dupes) {
    echo "  ADVERTENCIA duplicados:\n";
    foreach ($dupes as $d) echo "    $d\n";
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

// Paso 1: Desplazar todos los idCliente por OFFSET
echo "  Paso 1: Desplazando idCliente por +$OFFSET...\n";
$pdo->exec("UPDATE clientes SET idCliente = idCliente + $OFFSET");
$pdo->exec("UPDATE ctacte SET idCliente = idCliente + $OFFSET WHERE idCliente IS NOT NULL");
$pdo->exec("UPDATE producto_precio_cliente SET idCliente = idCliente + $OFFSET");
$pdo->exec("UPDATE ventas SET idCliente = idCliente + $OFFSET WHERE idCliente IS NOT NULL");

// Paso 2: Asignar los nuevos IDs
echo "  Paso 2: Asignando IDs definitivos...\n";
$stmtCli   = $pdo->prepare("UPDATE clientes SET idCliente = :new WHERE idCliente = :old");
$stmtCta   = $pdo->prepare("UPDATE ctacte SET idCliente = :new WHERE idCliente = :old");
$stmtPpc   = $pdo->prepare("UPDATE producto_precio_cliente SET idCliente = :new WHERE idCliente = :old");
$stmtVen   = $pdo->prepare("UPDATE ventas SET idCliente = :new WHERE idCliente = :old AND idCliente IS NOT NULL");

$yaUsados = [];
foreach ($mapClientes as $old => $new) {
    if (isset($yaUsados[$new])) {
        echo "    SKIP idCliente=$old → $new (ya asignado a otro)\n";
        continue;
    }
    $oldOff = $old + $OFFSET;
    $stmtCli->execute([':new' => $new, ':old' => $oldOff]);
    $stmtCta->execute([':new' => $new, ':old' => $oldOff]);
    $stmtPpc->execute([':new' => $new, ':old' => $oldOff]);
    $stmtVen->execute([':new' => $new, ':old' => $oldOff]);
    $yaUsados[$new] = $old;
}

// Paso 3: Fix AUTO_INCREMENT
$maxId = $pdo->query("SELECT MAX(idCliente) FROM clientes")->fetchColumn();
$pdo->exec("ALTER TABLE clientes AUTO_INCREMENT = " . ($maxId + 1));

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "  AUTO_INCREMENT → " . ($maxId + 1) . "\n";
echo "  OK\n\n";

// ============================
// RENUMERAR PROVEEDORES
// ============================
echo "=== RENUMERANDO PROVEEDORES ===\n";

$rows = $pdo->query("SELECT idProveedor, nroProveedor FROM proveedores WHERE nroProveedor IS NOT NULL ORDER BY idProveedor")->fetchAll(PDO::FETCH_ASSOC);
$mapProveedores = [];
foreach ($rows as $r) {
    $mapProveedores[(int)$r['idProveedor']] = (int)$r['nroProveedor'];
}

echo "  Proveedores a renumerar: " . count($mapProveedores) . "\n";

// Detectar duplicados en nroProveedor
$usados = [];
$dupes  = [];
foreach ($mapProveedores as $old => $new) {
    if (isset($usados[$new])) {
        // Obtener nombres para informar
        $nom1 = $pdo->query("SELECT nombre FROM proveedores WHERE idProveedor = $old")->fetchColumn();
        $nom2 = $pdo->query("SELECT nombre FROM proveedores WHERE idProveedor = {$usados[$new]}")->fetchColumn();
        $dupes[] = "nroProveedor=$new → idProveedor=$old ($nom1) duplicado con idProveedor={$usados[$new]} ($nom2) — se omite el segundo";
    } else {
        $usados[$new] = $old;
    }
}
if ($dupes) {
    echo "  ADVERTENCIA duplicados (el segundo queda con id desplazado):\n";
    foreach ($dupes as $d) echo "    $d\n";
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

// Paso 1: Desplazar todos los idProveedor por OFFSET
echo "  Paso 1: Desplazando idProveedor por +$OFFSET...\n";
$pdo->exec("UPDATE proveedores SET idProveedor = idProveedor + $OFFSET");
$pdo->exec("UPDATE producto_precio_proveedor SET idProveedor = idProveedor + $OFFSET");
// ctacte puede no tener idProveedor, lo intentamos silenciosamente
try { $pdo->exec("UPDATE ctacte SET idProveedor = idProveedor + $OFFSET WHERE idProveedor IS NOT NULL"); } catch (Exception $e) {}
try { $pdo->exec("UPDATE compras SET idProveedor = idProveedor + $OFFSET WHERE idProveedor IS NOT NULL"); } catch (Exception $e) {}

// Paso 2: Asignar los nuevos IDs
echo "  Paso 2: Asignando IDs definitivos...\n";
$stmtProv = $pdo->prepare("UPDATE proveedores SET idProveedor = :new WHERE idProveedor = :old");
$stmtPpp  = $pdo->prepare("UPDATE producto_precio_proveedor SET idProveedor = :new WHERE idProveedor = :old");

$yaUsados = [];
foreach ($mapProveedores as $old => $new) {
    if (isset($yaUsados[$new])) {
        echo "    SKIP idProveedor=$old → $new (duplicado, queda con id desplazado)\n";
        continue;
    }
    $oldOff = $old + $OFFSET;
    $stmtProv->execute([':new' => $new, ':old' => $oldOff]);
    $stmtPpp->execute([':new' => $new, ':old' => $oldOff]);
    try {
        $pdo->exec("UPDATE ctacte SET idProveedor = $new WHERE idProveedor = $oldOff");
        $pdo->exec("UPDATE compras SET idProveedor = $new WHERE idProveedor = $oldOff");
    } catch (Exception $e) {}
    $yaUsados[$new] = $old;
}

// Paso 3: Fix AUTO_INCREMENT
$maxId = $pdo->query("SELECT MAX(idProveedor) FROM proveedores")->fetchColumn();
$pdo->exec("ALTER TABLE proveedores AUTO_INCREMENT = " . ($maxId + 1));

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "  AUTO_INCREMENT → " . ($maxId + 1) . "\n";
echo "  OK\n\n";

// ============================
// VERIFICACIÓN FINAL
// ============================
echo "=== VERIFICACION FINAL ===\n";
echo "Clientes:\n";
$r = $pdo->query("SELECT COUNT(*) as total, MIN(idCliente) as min_id, MAX(idCliente) as max_id FROM clientes")->fetch(PDO::FETCH_ASSOC);
echo "  total={$r['total']}, min_id={$r['min_id']}, max_id={$r['max_id']}\n";

echo "Proveedores:\n";
$r = $pdo->query("SELECT COUNT(*) as total, MIN(idProveedor) as min_id, MAX(idProveedor) as max_id FROM proveedores")->fetch(PDO::FETCH_ASSOC);
echo "  total={$r['total']}, min_id={$r['min_id']}, max_id={$r['max_id']}\n";

$r = $pdo->query("SELECT idCliente, nombre, nroCliente FROM clientes WHERE nombre IN ('CONSUMIDOR FINAL','DAVID TIKET','EZEQUIEL ROMANO') ORDER BY idCliente")->fetchAll(PDO::FETCH_ASSOC);
echo "Muestra clientes:\n";
foreach ($r as $row) {
    echo "  idCliente={$row['idCliente']}, nroCliente={$row['nroCliente']}, nombre={$row['nombre']}\n";
}

$r = $pdo->query("SELECT idProveedor, nombre, nroProveedor FROM proveedores ORDER BY idProveedor LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
echo "Muestra proveedores:\n";
foreach ($r as $row) {
    echo "  idProveedor={$row['idProveedor']}, nroProveedor={$row['nroProveedor']}, nombre={$row['nombre']}\n";
}
