<?php
/**
 * Agrega "Panel Cocina" al menú Preparación en el sidebar.
 * Ejecutar una vez: sistema/migrations/2026_07_31_add_pedidos_preparacion_panel_menu.php
 */
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();

    $idPadre = (int)$pdo->query("
        SELECT idItemSidebar FROM items_sidebar
        WHERE activo = 1 AND (nombre = 'Preparación' OR LOWER(nombre) LIKE '%preparaci%')
        ORDER BY (nombre = 'Preparación') DESC, orden ASC, idItemSidebar ASC
        LIMIT 1
    ")->fetchColumn();

    if ($idPadre <= 0) {
        throw new RuntimeException('No se encontró el grupo Preparación en items_sidebar');
    }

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
        $msg = 'insertado';
    } else {
        $idKeep = (int)$rowsSub[0]['idItemSidebarSub'];
        $upd = $pdo->prepare("
            UPDATE items_sidebar_sub
            SET idItemSidebar = :id, nombre = :n, icono = :i, orden = :o, activo = :ac
            WHERE idItemSidebarSub = :sub
        ");
        $upd->execute([
            ':id' => $idPadre,
            ':n' => 'Panel Cocina',
            ':i' => '<i class="nav-icon fas fa-th-large"></i>',
            ':o' => 3,
            ':ac' => 1,
            ':sub' => $idKeep,
        ]);
        $msg = 'actualizado';
    }

    $pdo->commit();
    echo "OK: menu pedidos_preparacion_panel {$msg} en idPadre={$idPadre}";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
