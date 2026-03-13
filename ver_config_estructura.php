<?php
require 'sistema/clases/conexion.php';

echo "<h1>Estructura de tabla config</h1>";
$stmt = $pdo->query('DESCRIBE config');
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h1>Datos actuales</h1>";
$stmt = $pdo->query('SELECT * FROM config WHERE idConfig = 1');
$config = $stmt->fetch(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($config);
echo "</pre>";
?>
