<?php
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();

    $idPadre = null;
    $padres = $pdo->query("SELECT idItemSidebar, nombre FROM items_sidebar WHERE activo=1 ORDER BY orden ASC, nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($padres as $p) {
        $n = mb_strtolower((string)($p['nombre'] ?? ''), 'UTF-8');
        if (strpos($n, 'cliente') !== false) {
            $idPadre = (int)$p['idItemSidebar'];
            break;
        }
    }

    if (!$idPadre) {
        $rowsCfg = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE nombre LIKE '%Config%' ORDER BY orden ASC LIMIT 1")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rowsCfg)) $idPadre = (int)$rowsCfg[0]['idItemSidebar'];
    }

    if (!$idPadre) {
        $insPadre = $pdo->prepare("INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo) VALUES (:n,:a,:i,:o,:ac)");
        $insPadre->execute([
            ':n' => 'Clientes y Prov.',
            ':a' => '',
            ':i' => '<i class="nav-icon fas fa-handshake"></i>',
            ':o' => 20,
            ':ac' => 1,
        ]);
        $idPadre = (int)$pdo->lastInsertId();
    }

    $st = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE idItemSidebar=:id AND nombre_archivo=:arch LIMIT 1");

    // estadisticas_clientes
    $st->execute([':id' => $idPadre, ':arch' => 'estadisticas_clientes']);
    $rowsCli = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rowsCli)) {
        $updCli = $pdo->prepare("UPDATE items_sidebar_sub SET nombre=:n, icono=:i, orden=:o, activo=:ac WHERE idItemSidebarSub=:id");
        $updCli->execute([
            ':n' => 'Estadísticas de Clientes',
            ':i' => '<i class="fas fa-chart-bar"></i>',
            ':o' => 6,
            ':ac' => 1,
            ':id' => (int)$rowsCli[0]['idItemSidebarSub'],
        ]);
    } else {
        $insCli = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo) VALUES (:id,:a,:n,:i,:o,:ac)");
        $insCli->execute([
            ':id' => $idPadre,
            ':a' => 'estadisticas_clientes',
            ':n' => 'Estadísticas de Clientes',
            ':i' => '<i class="fas fa-chart-bar"></i>',
            ':o' => 6,
            ':ac' => 1,
        ]);
    }

    // estadisticas_proveedores
    $st->execute([':id' => $idPadre, ':arch' => 'estadisticas_proveedores']);
    $rowsProv = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rowsProv)) {
        $updProv = $pdo->prepare("UPDATE items_sidebar_sub SET nombre=:n, icono=:i, orden=:o, activo=:ac WHERE idItemSidebarSub=:id");
        $updProv->execute([
            ':n' => 'Estadísticas de Proveedores',
            ':i' => '<i class="fas fa-chart-line"></i>',
            ':o' => 7,
            ':ac' => 1,
            ':id' => (int)$rowsProv[0]['idItemSidebarSub'],
        ]);
    } else {
        $insProv = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo) VALUES (:id,:a,:n,:i,:o,:ac)");
        $insProv->execute([
            ':id' => $idPadre,
            ':a' => 'estadisticas_proveedores',
            ':n' => 'Estadísticas de Proveedores',
            ':i' => '<i class="fas fa-chart-line"></i>',
            ':o' => 7,
            ':ac' => 1,
        ]);
    }

    $msg = 'Clientes/Proveedores actualizados';

    $pdo->commit();
    echo "OK: {$msg} menú estadísticas clientes en idPadre={$idPadre}";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
