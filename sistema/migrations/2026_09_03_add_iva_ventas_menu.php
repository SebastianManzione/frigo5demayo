<?php
include __DIR__ . '/../clases/conexion.php';
try {
    $pdo->beginTransaction();
    $stPadre = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE LOWER(nombre) LIKE '%arca%' OR LOWER(nombre) LIKE '%afip%' OR nombre_archivo IN ('facturas_arca', 'config_arca', 'iva_ventas') ORDER BY (nombre_archivo = '') DESC, idItemSidebar ASC LIMIT 1");
    $idPadre = $stPadre ? (int)$stPadre->fetchColumn() : 0;
    if ($idPadre <= 0) {
        $stPadre = $pdo->query("SELECT idItemSidebar FROM items_sidebar_sub WHERE nombre_archivo IN ('facturas_arca', 'config_arca') LIMIT 1");
        $idPadre = $stPadre ? (int)$stPadre->fetchColumn() : 0;
    }
    if ($idPadre <= 0) {
        throw new Exception("No se encontró el menú padre ARCA.");
    }
    $stSub = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE nombre_archivo = 'iva_ventas'");
    $stSub->execute();
    $idSub = (int)$stSub->fetchColumn();
    if ($idSub > 0) {
        $pdo->prepare("UPDATE items_sidebar_sub SET idItemSidebar = :idPadre, nombre = 'IVA Ventas', icono = '<i class=\"fas fa-book\"></i>', orden = 2, activo = 1 WHERE idItemSidebarSub = :idSub")->execute([':idPadre' => $idPadre, ':idSub' => $idSub]);
        echo "OK: iva_ventas actualizado bajo padre {$idPadre}\n";
    } else {
        $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo) VALUES (:idPadre, 'iva_ventas', 'IVA Ventas', '<i class=\"fas fa-book\"></i>', 2, 1)")->execute([':idPadre' => $idPadre]);
        echo "OK: iva_ventas insertado bajo padre {$idPadre}\n";
    }
    $pdo->prepare("UPDATE items_sidebar_sub SET orden = 3 WHERE idItemSidebar = :idPadre AND nombre_archivo = 'config_arca'")->execute([':idPadre' => $idPadre]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
