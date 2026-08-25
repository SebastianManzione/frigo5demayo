<?php
/**
 * Crea el menú padre ARCA y mueve ahí Facturas / Configuración.
 * Ejecutar una vez: sistema/migrations/2026_08_22_move_arca_sidebar_menu.php
 */
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();
    $msgs = [];

    $stPadre = $pdo->query("
        SELECT idItemSidebar, orden FROM items_sidebar
        WHERE LOWER(nombre) LIKE '%arca%' OR LOWER(nombre) LIKE '%afip%'
           OR nombre_archivo IN ('facturas_arca', 'config_arca')
        ORDER BY (nombre_archivo = '') DESC, idItemSidebar ASC
        LIMIT 1
    ");
    $rowPadre = $stPadre ? $stPadre->fetch(PDO::FETCH_ASSOC) : false;
    $idPadre = $rowPadre ? (int)$rowPadre['idItemSidebar'] : 0;

    $ordenVentas = (int)$pdo->query("
        SELECT COALESCE(MIN(orden), 3) FROM items_sidebar
        WHERE LOWER(nombre) LIKE '%venta%' OR nombre_archivo IN ('ventas', 'comprobantes')
    ")->fetchColumn();
    $ordenArca = $ordenVentas > 0 ? $ordenVentas + 1 : 4;

    $iconoPadre = '<i class="nav-icon fas fa-file-invoice-dollar"></i>';

    if ($idPadre > 0) {
        $pdo->prepare("
            UPDATE items_sidebar
            SET nombre = 'ARCA', nombre_archivo = '', icono = :i, activo = 1, orden = :o
            WHERE idItemSidebar = :id
        ")->execute([
            ':i' => $iconoPadre,
            ':o' => $ordenArca,
            ':id' => $idPadre,
        ]);
        $msgs[] = 'padre=actualizado';
    } else {
        $pdo->prepare("
            INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo)
            VALUES ('ARCA', '', :i, :o, 1)
        ")->execute([
            ':i' => $iconoPadre,
            ':o' => $ordenArca,
        ]);
        $idPadre = (int)$pdo->lastInsertId();
        $msgs[] = 'padre=insertado';
    }

    $subItemsObjetivo = [
        [
            'archivo' => 'facturas_arca',
            'nombre' => 'Facturas ARCA',
            'icono' => '<i class="fas fa-file-invoice"></i>',
            'orden' => 1,
        ],
        [
            'archivo' => 'config_arca',
            'nombre' => 'Configuración',
            'icono' => '<i class="fas fa-sliders-h"></i>',
            'orden' => 2,
        ],
    ];

    $stSubGlobal = $pdo->prepare("
        SELECT idItemSidebarSub FROM items_sidebar_sub
        WHERE nombre_archivo = :arch
        ORDER BY (idItemSidebar = :idPadre) DESC, activo DESC, orden ASC, idItemSidebarSub ASC
    ");
    $updSub = $pdo->prepare("
        UPDATE items_sidebar_sub
        SET idItemSidebar = :idPadre, nombre = :n, icono = :i, orden = :o, activo = 1
        WHERE idItemSidebarSub = :idSub
    ");
    $insSub = $pdo->prepare("
        INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
        VALUES (:idPadre, :arch, :n, :i, :o, 1)
    ");
    $desactivarDuplicados = $pdo->prepare("
        UPDATE items_sidebar_sub SET activo = 0
        WHERE nombre_archivo = :arch AND idItemSidebarSub <> :idSub
    ");

    foreach ($subItemsObjetivo as $sub) {
        $stSubGlobal->execute([
            ':arch' => $sub['archivo'],
            ':idPadre' => $idPadre,
        ]);
        $rowsSub = $stSubGlobal->fetchAll(PDO::FETCH_ASSOC);
        $idSub = !empty($rowsSub) ? (int)$rowsSub[0]['idItemSidebarSub'] : 0;

        if ($idSub > 0) {
            $updSub->execute([
                ':idPadre' => $idPadre,
                ':n' => $sub['nombre'],
                ':i' => $sub['icono'],
                ':o' => $sub['orden'],
                ':idSub' => $idSub,
            ]);
            $desactivarDuplicados->execute([
                ':arch' => $sub['archivo'],
                ':idSub' => $idSub,
            ]);
            $msgs[] = $sub['archivo'] . '=movido';
        } else {
            $insSub->execute([
                ':idPadre' => $idPadre,
                ':arch' => $sub['archivo'],
                ':n' => $sub['nombre'],
                ':i' => $sub['icono'],
                ':o' => $sub['orden'],
            ]);
            $idSubInsertado = (int)$pdo->lastInsertId();
            $desactivarDuplicados->execute([
                ':arch' => $sub['archivo'],
                ':idSub' => $idSubInsertado,
            ]);
            $msgs[] = $sub['archivo'] . '=insertado';
        }
    }

    $pdo->commit();
    echo 'OK: menú ARCA listo (idPadre=' . $idPadre . ') ' . implode(', ', $msgs) . "\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
