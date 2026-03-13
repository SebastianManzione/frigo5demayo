<?php
require_once 'sistema/clases/conexion.php';

// Buscar "asado"
$buscar = isset($_GET['buscar']) ? $_GET['buscar'] : 'asado';

echo "<h1>Diagnóstico de Fotos - Buscando: " . htmlspecialchars($buscar) . "</h1>";

// 1. Buscar el producto
$sql = "SELECT idProducto, nombre, descripcion FROM productos WHERE nombre LIKE :buscar";
$stmt = $pdo->prepare($sql);
$stmt->execute(['buscar' => '%' . $buscar . '%']);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>1. Productos encontrados:</h2>";
foreach ($productos as $prod) {
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
    echo "<strong>ID:</strong> " . $prod['idProducto'] . "<br>";
    echo "<strong>Nombre:</strong> " . htmlspecialchars($prod['nombre']) . "<br>";
    
    // 2. Buscar sus fotos en BD
    $sqlFotos = "SELECT * FROM producto_foto WHERE idProducto = :id";
    $stmtFotos = $pdo->prepare($sqlFotos);
    $stmtFotos->execute(['id' => $prod['idProducto']]);
    $fotos = $stmtFotos->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Fotos en Base de Datos:</h3>";
    if (count($fotos) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nombre Archivo</th><th>ID Variante</th><th>Orden</th><th>¿Existe archivo?</th><th>Preview</th></tr>";
        foreach ($fotos as $foto) {
            $rutaArchivo = 'producto_foto/' . $foto['nombre'];
            $existe = file_exists($rutaArchivo);
            $color = $existe ? 'lightgreen' : 'lightcoral';
            
            echo "<tr style='background: $color;'>";
            echo "<td>" . $foto['idProductoFoto'] . "</td>";
            echo "<td>" . htmlspecialchars($foto['nombre']) . "</td>";
            echo "<td>" . $foto['idProductoVariante'] . "</td>";
            echo "<td>" . $foto['orden'] . "</td>";
            echo "<td>" . ($existe ? '✓ SÍ' : '✗ NO') . "</td>";
            echo "<td>";
            if ($existe) {
                echo "<img src='" . htmlspecialchars($rutaArchivo) . "' width='100' onerror=\"this.src='producto_foto/default.png'\">";
            } else {
                echo "<span style='color: red;'>Archivo no encontrado en: " . htmlspecialchars($rutaArchivo) . "</span>";
            }
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>NO TIENE FOTOS EN LA BASE DE DATOS</p>";
    }
    
    // 3. Probar la función getFotosProducto
    echo "<h3>Test función getFotosProducto():</h3>";
    require_once 'sistema/clases/productos.php';
    $fotosFunc = getFotosProducto($prod['idProducto']);
    echo "<pre>";
    print_r($fotosFunc);
    echo "</pre>";
    
    // 4. Verificar directorio producto_foto
    echo "<h3>Info del directorio producto_foto/:</h3>";
    if (is_dir('producto_foto')) {
        echo "✓ Directorio existe<br>";
        echo "✓ Permisos: " . substr(sprintf('%o', fileperms('producto_foto')), -4) . "<br>";
        
        // Listar archivos recientes
        $archivos = glob('producto_foto/*');
        if ($archivos) {
            usort($archivos, function($a, $b) {
                return filemtime($b) - filemtime($a);
            });
            
            echo "<strong>Últimos 10 archivos en producto_foto/:</strong><br>";
            echo "<ul>";
            for ($i = 0; $i < min(10, count($archivos)); $i++) {
                $nombre = basename($archivos[$i]);
                $fecha = date("Y-m-d H:i:s", filemtime($archivos[$i]));
                echo "<li>$nombre - <small>$fecha</small></li>";
            }
            echo "</ul>";
        }
    } else {
        echo "✗ <span style='color: red;'>Directorio NO existe</span><br>";
    }
    
    echo "</div>";
}

echo "<hr>";
echo "<form method='GET'>";
echo "Buscar otro producto: <input type='text' name='buscar' value='" . htmlspecialchars($buscar) . "'>";
echo "<button type='submit'>Buscar</button>";
echo "</form>";
?>
