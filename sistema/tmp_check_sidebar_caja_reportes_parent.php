<?php
require __DIR__ . '/clases/conexion.php';
$sql = "SELECT s.idItemSidebarSub, s.nombre AS sub_nombre, s.activo AS sub_activo, s.orden AS sub_orden, s.idItemSidebar,
               p.nombre AS padre_nombre, p.nombre_archivo AS padre_archivo, p.activo AS padre_activo, p.orden AS padre_orden
        FROM items_sidebar_sub s
        LEFT JOIN items_sidebar p ON p.idItemSidebar = s.idItemSidebar
        WHERE s.nombre_archivo='caja_reportes'";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
