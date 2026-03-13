<?php
// Script para eliminar el ítem 'Exportar usuarios' y dejar solo 'Usuarios' sin submenú en la sidebar
require_once 'clases/conexion.php';

try {
    // Desactivar o eliminar el ítem 'Exportar usuarios'
    $sql1 = "UPDATE items_sidebar SET activo = 0 WHERE nombre LIKE '%Exportar%' OR nombre_archivo LIKE '%exportar%'";
    $pdo->exec($sql1);

    // Eliminar submenús de 'Usuarios'
    $sql2 = "UPDATE items_sidebar_sub SET activo = 0 WHERE nombre LIKE '%usuario%' OR nombre_archivo LIKE '%usuario%'";
    $pdo->exec($sql2);

    echo "Ítem 'Exportar usuarios' desactivado y submenús de 'Usuarios' eliminados. Solo queda 'Usuarios' principal en la sidebar.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
