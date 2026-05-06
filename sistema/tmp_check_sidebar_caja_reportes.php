<?php
require __DIR__ . '/clases/conexion.php';
$sql = "SELECT 'main' AS t, idItemSidebar AS id, nombre, nombre_archivo, orden, activo FROM items_sidebar WHERE nombre_archivo='caja_reportes'
UNION ALL
SELECT 'sub' AS t, idItemSidebarSub AS id, nombre, nombre_archivo, orden, activo FROM items_sidebar_sub WHERE nombre_archivo='caja_reportes'
ORDER BY t, activo DESC, orden ASC";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
