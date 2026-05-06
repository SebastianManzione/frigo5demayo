<?php
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();

    $sql = "SELECT s.idItemSidebarSub, s.idItemSidebar, s.nombre_archivo, s.nombre, s.icono, s.orden, s.activo,
                   p.nombre AS nombrePadre
            FROM items_sidebar_sub s
            LEFT JOIN items_sidebar p ON p.idItemSidebar = s.idItemSidebar
            WHERE s.nombre_archivo = 'clientes'
            ORDER BY s.activo DESC,
                     (LOWER(COALESCE(p.nombre, '')) LIKE '%cliente%') DESC,
                     s.orden ASC,
                     s.idItemSidebarSub ASC";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    if (count($rows) <= 1) {
        $pdo->commit();
        echo 'OK: sin duplicados de clientes para corregir.';
        exit;
    }

    $idMantener = (int)$rows[0]['idItemSidebarSub'];

    $updMantener = $pdo->prepare("UPDATE items_sidebar_sub SET activo=1, nombre='Clientes', icono='<i class=\"fas fa-users\"></i>' WHERE idItemSidebarSub=:id");
    $updMantener->execute([':id' => $idMantener]);

    $updApagar = $pdo->prepare("UPDATE items_sidebar_sub SET activo=0 WHERE nombre_archivo='clientes' AND idItemSidebarSub<>:id");
    $updApagar->execute([':id' => $idMantener]);

    $pdo->commit();
    echo 'OK: duplicado de clientes corregido (id activo=' . $idMantener . ').';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
