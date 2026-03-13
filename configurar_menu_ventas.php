<?php
require_once 'sistema/clases/conexion.php';

echo "<h1>Configurar Menú Ventas como Desplegable</h1>";

try {
    // Ver estado actual de Ventas
    $check = $pdo->query("SELECT * FROM items_sidebar WHERE idItemSidebar = 24");
    $ventas = $check->fetch(PDO::FETCH_ASSOC);
    
    echo "<h2>Estado actual del item Ventas:</h2>";
    echo "<pre>";
    print_r($ventas);
    echo "</pre>";
    
    if ($ventas['nombre_archivo'] && strlen($ventas['nombre_archivo']) > 0) {
        echo "<p style='color: orange;'>⚠ El item Ventas tiene archivo asignado: <strong>" . $ventas['nombre_archivo'] . "</strong></p>";
        echo "<p>Para que sea un menú desplegable, el campo nombre_archivo debe estar vacío.</p>";
        
        echo "<form method='POST'>";
        echo "<button type='submit' name='convertir' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;'>Convertir Ventas en Menú Desplegable</button>";
        echo "</form>";
        
        if (isset($_POST['convertir'])) {
            // Primero, agregar "Ver Ventas" como subitem para no perder el link
            $checkSubVentas = $pdo->query("SELECT * FROM items_sidebar_sub WHERE idItemSidebar = 24 AND nombre_archivo = 'ventas'");
            if ($checkSubVentas->rowCount() == 0) {
                $sqlAddSub = "INSERT INTO items_sidebar_sub (idItemSidebar, nombre, nombre_archivo, icono, orden, activo) 
                              VALUES (24, 'Ver Ventas', 'ventas', '<i class=\"nav-icon fas fa-list\"></i>', 0, 1)";
                $pdo->exec($sqlAddSub);
                echo "<p style='color: green;'>✓ Agregado subitem 'Ver Ventas'</p>";
            }
            
            // Limpiar nombre_archivo del item principal
            $sqlUpdate = "UPDATE items_sidebar SET nombre_archivo = '' WHERE idItemSidebar = 24";
            $pdo->exec($sqlUpdate);
            
            echo "<p style='color: green; font-weight: bold;'>✓ Item Ventas convertido a menú desplegable</p>";
            echo "<p><a href='sistema/index'>Ir al sistema para ver el cambio</a></p>";
        }
    } else {
        echo "<p style='color: green;'>✓ El item Ventas ya está configurado como menú desplegable</p>";
    }
    
    // Mostrar subitems de Ventas
    echo "<h2>Subitems de Ventas:</h2>";
    $subs = $pdo->query("SELECT * FROM items_sidebar_sub WHERE idItemSidebar = 24 ORDER BY orden");
    $subitems = $subs->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($subitems)) {
        echo "<p style='color: red;'>No hay subitems bajo Ventas</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Archivo</th><th>Orden</th><th>Activo</th></tr>";
        foreach ($subitems as $sub) {
            echo "<tr>";
            echo "<td>" . $sub['idItemSidebarSub'] . "</td>";
            echo "<td>" . htmlspecialchars($sub['nombre']) . "</td>";
            echo "<td>" . htmlspecialchars($sub['nombre_archivo']) . "</td>";
            echo "<td>" . $sub['orden'] . "</td>";
            echo "<td>" . $sub['activo'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>Error: " . $e->getMessage() . "</p>";
}
?>
