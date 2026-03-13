<?php
// Obtener lista de tablas LOCAL
$pdo = new PDO("mysql:host=localhost;dbname=someliermeats", "root", "");
$stmt = $pdo->query("SHOW TABLES");
$tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "=== TABLAS EN LOCAL (" . count($tablas) . ") ===\n";
foreach ($tablas as $tabla) {
    echo "$tabla\n";
}
?>
