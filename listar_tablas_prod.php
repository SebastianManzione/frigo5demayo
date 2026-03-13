<?php
// Obtener lista de tablas PRODUCCIÓN
include 'sistema/clases/conexion.php';

$stmt = $pdo->query("SHOW TABLES");
$tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "=== TABLAS EN PRODUCCIÓN (" . count($tablas) . ") ===<br>";
foreach ($tablas as $tabla) {
    echo "$tabla<br>";
}
?>
