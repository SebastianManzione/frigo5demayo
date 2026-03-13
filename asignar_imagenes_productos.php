<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('max_execution_time', 300); // 5 minutos

require_once 'sistema/clases/conexion.php';

echo "<h1>Asignar Imágenes a Productos sin Foto</h1>";

// Obtener productos sin foto
$sql = "SELECT p.idProducto, p.nombre, p.descripcion 
        FROM productos p 
        WHERE p.idProducto NOT IN (
            SELECT DISTINCT idProducto FROM producto_foto WHERE idProducto IS NOT NULL
        )
        OR p.idProducto IN (
            SELECT idProducto FROM producto_foto WHERE nombre IS NULL OR nombre = ''
        )
        ORDER BY p.nombre
        LIMIT 50";

$stmt = $pdo->query($sql);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>Encontrados: " . count($productos) . " productos sin foto</p>";

if (count($productos) == 0) {
    echo "<p>¡Todos los productos tienen foto!</p>";
    exit;
}

echo "<h2>Productos encontrados:</h2>";
echo "<table border='1' style='width:100%; border-collapse: collapse;'>";
echo "<tr style='background: #f0f0f0;'>
        <th>ID</th>
        <th>Nombre</th>
        <th>Descripción</th>
        <th>Acción</th>
      </tr>";

foreach ($productos as $producto) {
    echo "<tr>";
    echo "<td>" . $producto['idProducto'] . "</td>";
    echo "<td>" . htmlspecialchars($producto['nombre']) . "</td>";
    echo "<td>" . htmlspecialchars(substr($producto['descripcion'] ?? '', 0, 100)) . "...</td>";
    echo "<td><button onclick='asignarImagen(" . $producto['idProducto'] . ", \"" . addslashes($producto['nombre']) . "\")'>Buscar y Asignar Imagen</button></td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<button onclick='asignarTodasLasImagenes()' style='padding: 10px 20px; background: #28a745; color: white; font-size: 16px; border: none; cursor: pointer;'>Asignar Imágenes a TODOS los Productos</button>";

echo "<div id='resultado' style='margin-top: 20px;'></div>";
?>

<script>
function asignarImagen(idProducto, nombre) {
    document.getElementById('resultado').innerHTML = '<p>Procesando producto: ' + nombre + '...</p>';
    
    fetch('asignar_imagen_producto.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            idProducto: idProducto,
            nombre: nombre
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('resultado').innerHTML = '<p style="color: green;">✓ Imagen asignada a: ' + nombre + '</p>';
            setTimeout(() => location.reload(), 1000);
        } else {
            document.getElementById('resultado').innerHTML = '<p style="color: red;">✗ Error: ' + data.error + '</p>';
        }
    })
    .catch(error => {
        document.getElementById('resultado').innerHTML = '<p style="color: red;">Error: ' + error + '</p>';
    });
}

function asignarTodasLasImagenes() {
    if (!confirm('¿Estás seguro de asignar imágenes automáticamente a todos los productos sin foto?')) {
        return;
    }
    
    document.getElementById('resultado').innerHTML = '<p>Procesando todos los productos...</p>';
    
    fetch('asignar_imagen_producto.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            all: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('resultado').innerHTML = '<p style="color: green;">✓ Procesados ' + data.count + ' productos</p>';
            setTimeout(() => location.reload(), 2000);
        } else {
            document.getElementById('resultado').innerHTML = '<p style="color: red;">✗ Error: ' + data.error + '</p>';
        }
    });
}
</script>
