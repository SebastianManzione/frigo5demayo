<?php
/**
 * Separa "Reportes de Caja" en Caja actual y Caja histórica.
 * Ejecutar una vez: sistema/migrations/2026_08_20_split_caja_reportes_menu.php
 */
include __DIR__ . '/../clases/conexion.php';

try {
    $msgs = [];

    $stPadre = $pdo->query("
        SELECT idItemSidebar FROM items_sidebar
        WHERE activo = 1 AND (
            nombre_archivo = 'caja_reportes'
            OR LOWER(nombre) LIKE '%caja%'
            OR LOWER(nombre) LIKE '%reporte%'
        )
        ORDER BY (nombre_archivo = 'caja_reportes') DESC, orden ASC, idItemSidebar ASC
        LIMIT 1
    ");
    $idPadre = (int)$stPadre->fetchColumn();

    $stSubPadre = $pdo->prepare("
        SELECT idItemSidebar FROM items_sidebar_sub
        WHERE nombre_archivo IN ('caja_reportes', 'caja_actual', 'caja_historica')
        ORDER BY idItemSidebar ASC
        LIMIT 1
    ");
    $stSubPadre->execute();
    $idPadreSub = (int)$stSubPadre->fetchColumn();
    if ($idPadreSub > 0) {
        $idPadre = $idPadreSub;
    }

    $updMain = $pdo->prepare("
        UPDATE items_sidebar
        SET nombre_archivo = 'caja_actual', nombre = 'Caja actual',
            icono = '<i class=\"nav-icon fas fa-cash-register\"></i>'
        WHERE nombre_archivo = 'caja_reportes'
    ");
    $updMain->execute();
    if ($updMain->rowCount() > 0) {
        $msgs[] = 'items_sidebar.caja_reportes=caja_actual';
    }

    $updSub = $pdo->prepare("
        UPDATE items_sidebar_sub
        SET nombre_archivo = 'caja_actual', nombre = 'Caja actual',
            icono = '<i class=\"nav-icon fas fa-cash-register\"></i>'
        WHERE nombre_archivo = 'caja_reportes'
    ");
    $updSub->execute();
    if ($updSub->rowCount() > 0) {
        $msgs[] = 'items_sidebar_sub.caja_reportes=caja_actual';
    }

    if ($idPadre <= 0) {
        $maxOrden = (int)$pdo->query("SELECT COALESCE(MAX(orden),0) FROM items_sidebar")->fetchColumn();
        $pdo->prepare("
            INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo)
            VALUES ('Caja actual', 'caja_actual', '<i class=\"nav-icon fas fa-cash-register\"></i>', :o, 1)
        ")->execute([':o' => $maxOrden + 1]);
        $idPadre = (int)$pdo->lastInsertId();
        $msgs[] = 'items_sidebar.caja_actual=insertado';
    }

    $stHistMain = $pdo->prepare("SELECT idItemSidebar FROM items_sidebar WHERE nombre_archivo = 'caja_historica' LIMIT 1");
    $stHistMain->execute();
    $idHistMain = (int)$stHistMain->fetchColumn();
    $stCajaActualMain = $pdo->prepare("SELECT idItemSidebar, orden FROM items_sidebar WHERE nombre_archivo = 'caja_actual' LIMIT 1");
    $stCajaActualMain->execute();
    $rowActualMain = $stCajaActualMain->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($rowActualMain && $idHistMain <= 0) {
        $ordenHist = (int)($rowActualMain['orden'] ?? 0) + 1;
        $pdo->prepare("
            INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo)
            VALUES ('Caja histórica', 'caja_historica', '<i class=\"nav-icon fas fa-history\"></i>', :o, 1)
        ")->execute([':o' => $ordenHist]);
        $msgs[] = 'items_sidebar.caja_historica=insertado';
    } elseif ($idHistMain > 0) {
        $pdo->prepare("
            UPDATE items_sidebar
            SET nombre = 'Caja histórica', activo = 1,
                icono = '<i class=\"nav-icon fas fa-history\"></i>'
            WHERE idItemSidebar = :id
        ")->execute([':id' => $idHistMain]);
        $msgs[] = 'items_sidebar.caja_historica=actualizado';
    }

    $stHistSub = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE nombre_archivo = 'caja_historica' LIMIT 1");
    $stHistSub->execute();
    $idHistSub = (int)$stHistSub->fetchColumn();
    if ($idPadreSub > 0 && $idHistSub <= 0) {
        $maxSub = (int)$pdo->query("SELECT COALESCE(MAX(orden),0) FROM items_sidebar_sub WHERE idItemSidebar = " . (int)$idPadre)->fetchColumn();
        $pdo->prepare("
            INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
            VALUES (:id, 'caja_historica', 'Caja histórica', '<i class=\"nav-icon fas fa-history\"></i>', :o, 1)
        ")->execute([
            ':id' => $idPadre,
            ':o' => $maxSub + 1,
        ]);
        $msgs[] = 'items_sidebar_sub.caja_historica=insertado';
    } elseif ($idHistSub > 0) {
        $pdo->prepare("
            UPDATE items_sidebar_sub
            SET nombre = 'Caja histórica', activo = 1,
                icono = '<i class=\"nav-icon fas fa-history\"></i>'
            WHERE idItemSidebarSub = :id
        ")->execute([':id' => $idHistSub]);
        $msgs[] = 'items_sidebar_sub.caja_historica=actualizado';
    }

    echo 'OK: ' . implode(', ', $msgs !== [] ? $msgs : ['sin cambios']);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
