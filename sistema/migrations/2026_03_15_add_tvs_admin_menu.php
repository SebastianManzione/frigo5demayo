<?php
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();

    $idPadre = null;

    $rowsCfg = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE activo = 1 AND (LOWER(nombre) LIKE '%config%' OR LOWER(nombre_archivo) = 'config') ORDER BY orden ASC, idItemSidebar ASC")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rowsCfg)) {
        $idPadre = (int)$rowsCfg[0]['idItemSidebar'];
    }

    if (!$idPadre) {
        $rowsAny = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE activo = 1 ORDER BY orden ASC, idItemSidebar ASC LIMIT 1")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rowsAny)) {
            $idPadre = (int)$rowsAny[0]['idItemSidebar'];
        }
    }

    if (!$idPadre) {
        $insPadre = $pdo->prepare("INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo) VALUES (:n, :a, :i, :o, :ac)");
        $insPadre->execute([
            ':n' => 'Configuración',
            ':a' => '',
            ':i' => '<i class="nav-icon fas fa-cogs"></i>',
            ':o' => 90,
            ':ac' => 1,
        ]);
        $idPadre = (int)$pdo->lastInsertId();
    }

    $rowsSub = $pdo->query("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE nombre_archivo = 'tvs_admin' ORDER BY idItemSidebarSub ASC")->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rowsSub)) {
        $insSub = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo) VALUES (:id, :arch, :n, :i, :o, :ac)");
        $insSub->execute([
            ':id' => $idPadre,
            ':arch' => 'tvs_admin',
            ':n' => 'Gestión TVs',
            ':i' => '<i class="fas fa-tv"></i>',
            ':o' => 25,
            ':ac' => 1,
        ]);
        $msg = 'insertado';
    } else {
        $idKeep = (int)$rowsSub[0]['idItemSidebarSub'];

        $upd = $pdo->prepare("UPDATE items_sidebar_sub SET idItemSidebar = :id, nombre = :n, icono = :i, orden = :o, activo = :ac WHERE idItemSidebarSub = :sub");
        $upd->execute([
            ':id' => $idPadre,
            ':n' => 'Gestión TVs',
            ':i' => '<i class="fas fa-tv"></i>',
            ':o' => 25,
            ':ac' => 1,
            ':sub' => $idKeep,
        ]);

        if (count($rowsSub) > 1) {
            $idsDel = array_slice(array_map(function ($r) {
                return (int)$r['idItemSidebarSub'];
            }, $rowsSub), 1);
            if (!empty($idsDel)) {
                $pdo->exec("DELETE FROM items_sidebar_sub WHERE idItemSidebarSub IN (" . implode(',', $idsDel) . ")");
            }
        }
        $msg = 'actualizado';
    }

    $pdo->commit();
    echo "OK: menu tvs_admin {$msg} en idPadre={$idPadre}";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
