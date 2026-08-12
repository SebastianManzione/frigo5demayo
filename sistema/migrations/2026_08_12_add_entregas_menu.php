<?php
/**
 * Agrega "Entregas" e "Historial entregas" al menú Preparación.
 * Ejecutar una vez: sistema/migrations/2026_08_12_add_entregas_menu.php
 */
include __DIR__ . '/../clases/conexion.php';

try {
    $idPadre = (int)$pdo->query("
        SELECT idItemSidebar FROM items_sidebar
        WHERE activo = 1 AND (nombre = 'Preparación' OR LOWER(nombre) LIKE '%preparaci%')
        ORDER BY (nombre = 'Preparación') DESC, orden ASC, idItemSidebar ASC
        LIMIT 1
    ")->fetchColumn();

    if ($idPadre <= 0) {
        $maxOrden = (int)$pdo->query("SELECT COALESCE(MAX(orden),0) FROM items_sidebar")->fetchColumn();
        $pdo->prepare("
            INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo)
            VALUES ('Preparación', '', '<i class=\"nav-icon fas fa-clipboard-list\"></i>', :o, 1)
        ")->execute([':o' => $maxOrden + 1]);
        $idPadre = (int)$pdo->lastInsertId();
    }

    $items = [
        [
            'archivo' => 'pedidos_entrega',
            'nombre' => 'Entregas',
            'icono' => '<i class="nav-icon fas fa-hand-holding"></i>',
            'orden' => 5,
        ],
        [
            'archivo' => 'pedidos_entrega_historial',
            'nombre' => 'Historial entregas',
            'icono' => '<i class="nav-icon fas fa-history"></i>',
            'orden' => 6,
        ],
    ];

    $msgs = [];
    foreach ($items as $item) {
        $rowsSub = $pdo->prepare("
            SELECT idItemSidebarSub FROM items_sidebar_sub
            WHERE nombre_archivo = ?
            ORDER BY idItemSidebarSub ASC
        ");
        $rowsSub->execute([$item['archivo']]);
        $existentes = $rowsSub->fetchAll(PDO::FETCH_ASSOC);

        if (empty($existentes)) {
            $ins = $pdo->prepare("
                INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
                VALUES (:id, :arch, :n, :i, :o, 1)
            ");
            $ins->execute([
                ':id' => $idPadre,
                ':arch' => $item['archivo'],
                ':n' => $item['nombre'],
                ':i' => $item['icono'],
                ':o' => $item['orden'],
            ]);
            $msgs[] = $item['archivo'] . '=insertado';
        } else {
            $idKeep = (int)$existentes[0]['idItemSidebarSub'];
            $upd = $pdo->prepare("
                UPDATE items_sidebar_sub
                SET idItemSidebar = :id, nombre = :n, icono = :i, orden = :o, activo = 1
                WHERE idItemSidebarSub = :sub
            ");
            $upd->execute([
                ':id' => $idPadre,
                ':n' => $item['nombre'],
                ':i' => $item['icono'],
                ':o' => $item['orden'],
                ':sub' => $idKeep,
            ]);
            $msgs[] = $item['archivo'] . '=actualizado';
        }
    }

    try {
        $col = $pdo->query("SHOW COLUMNS FROM config LIKE 'entrega_local_modo'")->fetch();
        if (!$col) {
            $pdo->exec("ALTER TABLE config ADD COLUMN entrega_local_modo VARCHAR(20) NOT NULL DEFAULT 'prep'");
            $msgs[] = 'config.entrega_local_modo=creado';
        }
        $pdo->exec("UPDATE config SET entrega_local_modo = 'prep' WHERE idConfig = 1 AND (entrega_local_modo IS NULL OR TRIM(entrega_local_modo) = '')");
    } catch (Throwable $e) {
        $msgs[] = 'config_warn=' . $e->getMessage();
    }

    echo 'OK: ' . implode(', ', $msgs) . " idPadre={$idPadre}";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
