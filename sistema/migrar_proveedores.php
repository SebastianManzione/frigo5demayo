<?php
/**
 * Migración: tabla proveedores + secciones de menú
 * Ejecutar una sola vez desde el navegador o CLI
 */
include('clases/conexion.php');

$pasos = [];
$errores = [];

// ─────────────────────────────────────────────────────────────
// 1. Crear tabla proveedores
// ─────────────────────────────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedores (
        idProveedor   INT(11) NOT NULL AUTO_INCREMENT,
        nombre        VARCHAR(500) NOT NULL,
        contacto      VARCHAR(120) DEFAULT NULL,
        telefono      VARCHAR(120) DEFAULT NULL,
        email         VARCHAR(250) DEFAULT NULL,
        direccion     VARCHAR(250) DEFAULT NULL,
        cuit          VARCHAR(30)  DEFAULT NULL,
        condicionIva  VARCHAR(80)  DEFAULT NULL,
        notas         TEXT         DEFAULT NULL,
        activo        INT(1)       NOT NULL DEFAULT 1,
        fechaAlta     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idProveedor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $pasos[] = "✅ Tabla <code>proveedores</code> creada (o ya existía)";
} catch (PDOException $e) {
    $errores[] = "❌ Error creando tabla proveedores: " . $e->getMessage();
}

// ─────────────────────────────────────────────────────────────
// 2. Obtener max orden actual en items_sidebar
// ─────────────────────────────────────────────────────────────
$maxOrden = (int)$pdo->query("SELECT COALESCE(MAX(orden),0) FROM items_sidebar")->fetchColumn();

// ─────────────────────────────────────────────────────────────
// 3. Agregar grupo padre "Clientes y Prov."
// ─────────────────────────────────────────────────────────────
$idGrupo = null;
try {
    // Verificar si ya existe
    $check = $pdo->prepare("SELECT idItemSidebar FROM items_sidebar WHERE nombre = ?");
    $check->execute(['Clientes y Prov.']);
    $existing = $check->fetchColumn();
    if ($existing) {
        $idGrupo = $existing;
        $pasos[] = "ℹ️ Grupo <em>Clientes y Prov.</em> ya existe (id=$idGrupo)";
    } else {
        $stmt = $pdo->prepare("INSERT INTO items_sidebar (nombre, nombre_archivo, icono, activo, orden)
                               VALUES (?, ?, ?, 1, ?)");
        $stmt->execute([
            'Clientes y Prov.',
            '',
            '<i class="nav-icon fas fa-handshake"></i>',
            $maxOrden + 1
        ]);
        $idGrupo = $pdo->lastInsertId();
        $pasos[] = "✅ Grupo <em>Clientes y Prov.</em> creado (id=$idGrupo)";
    }
} catch (PDOException $e) {
    $errores[] = "❌ Error creando grupo sidebar: " . $e->getMessage();
}

// ─────────────────────────────────────────────────────────────
// 4. Agregar subitems
// ─────────────────────────────────────────────────────────────
if ($idGrupo) {
    $subitems = [
        ['nombre' => 'Clientes',         'archivo' => 'clientes',       'icono' => '<i class="far fa-circle nav-icon"></i>', 'orden' => 1],
        ['nombre' => 'Nuevo Cliente',    'archivo' => 'cliente_alta',   'icono' => '<i class="far fa-circle nav-icon"></i>', 'orden' => 2],
        ['nombre' => 'Proveedores',      'archivo' => 'proveedores',    'icono' => '<i class="far fa-circle nav-icon"></i>', 'orden' => 3],
        ['nombre' => 'Nuevo Proveedor',  'archivo' => 'proveedor_alta', 'icono' => '<i class="far fa-circle nav-icon"></i>', 'orden' => 4],
    ];

    foreach ($subitems as $sub) {
        try {
            $checkSub = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub
                                       WHERE idItemSidebar = ? AND nombre_archivo = ?");
            $checkSub->execute([$idGrupo, $sub['archivo']]);
            if ($checkSub->fetchColumn()) {
                $pasos[] = "ℹ️ Subitem <em>{$sub['nombre']}</em> ya existe";
                continue;
            }
            $stmt2 = $pdo->prepare("INSERT INTO items_sidebar_sub
                                    (idItemSidebar, nombre, nombre_archivo, icono, activo, orden)
                                    VALUES (?, ?, ?, ?, 1, ?)");
            $stmt2->execute([$idGrupo, $sub['nombre'], $sub['archivo'], $sub['icono'], $sub['orden']]);
            $pasos[] = "✅ Subitem <em>{$sub['nombre']}</em> agregado";
        } catch (PDOException $e) {
            $errores[] = "❌ Error en subitem {$sub['nombre']}: " . $e->getMessage();
        }
    }
}

// ─────────────────────────────────────────────────────────────
// 5. Mostrar resultado
// ─────────────────────────────────────────────────────────────
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Migración Clientes y Proveedores</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 40px auto; background: #f4f6f9; }
    .card { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
    h2 { color: #3d9970; margin-top:0; }
    ul { list-style: none; padding: 0; }
    li { padding: 6px 0; border-bottom: 1px solid #eee; font-size: 15px; }
    .err { color: #c0392b; }
    .ok { margin-top: 20px; padding: 12px 20px; background: #27ae60; color: #fff;
          border-radius: 5px; font-weight: bold; text-align: center; }
    .links a { display: inline-block; margin: 8px 6px 0; padding: 8px 18px;
               background: #3d9970; color: #fff; border-radius: 4px; text-decoration: none; }
    .links a:hover { background: #2ecc71; }
  </style>
</head>
<body>
  <div class="card">
    <h2>🚀 Migración: Clientes y Proveedores</h2>
    <ul>
      <?php foreach ($pasos as $p): ?>
        <li><?= $p ?></li>
      <?php endforeach; ?>
      <?php foreach ($errores as $e): ?>
        <li class="err"><?= $e ?></li>
      <?php endforeach; ?>
    </ul>

    <?php if (empty($errores)): ?>
      <div class="ok">✅ Migración completada correctamente</div>
      <div class="links">
        <a href="clientes">Ver Clientes</a>
        <a href="proveedores">Ver Proveedores</a>
        <a href="proveedor_alta">Nuevo Proveedor</a>
      </div>
    <?php else: ?>
      <div style="background:#c0392b;color:#fff;padding:12px;border-radius:5px;margin-top:15px;">
        ⚠️ Se produjeron errores. Revise los mensajes de arriba.
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
