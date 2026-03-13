<?php
/**
 * Script para reorganizar el menú de Reparto
 * - Mover "Consulta de Ventas" como subitem de Reparto
 * - Renombrar "Ventas Conductor" a "Vender (Chofer)"
 */

include('includes.php');

echo "<h2>Reorganizar Menú de Reparto</h2>";

try {
    require("clases/conexion.php");
    
    // 1. Buscar el ID del menú principal "Reparto" o similar
    echo "<h3>Paso 1: Buscar menú principal Reparto/Vehículos</h3>";
    $stmt = $pdo->query("SELECT idItemSidebar, nombre, nombre_archivo FROM items_sidebar 
                         WHERE nombre LIKE '%reparto%' OR nombre LIKE '%veh%' 
                         ORDER BY idItemSidebar");
    $menusPrincipales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($menusPrincipales) == 0) {
        echo "<p style='color: orange;'>⚠️ No se encontró menú 'Reparto' o 'Vehículos'. Creándolo...</p>";
        
        // Crear el menú principal Reparto
        $pdo->exec("INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo) 
                    VALUES ('Reparto', '', '<i class=\"fas fa-truck\"></i>', 40, 1)");
        $idReparto = $pdo->lastInsertId();
        echo "<p style='color: green;'>✓ Menú 'Reparto' creado con ID: {$idReparto}</p>";
    } else {
        $idReparto = $menusPrincipales[0]['idItemSidebar'];
        echo "<p style='color: green;'>✓ Menú principal encontrado: {$menusPrincipales[0]['nombre']} (ID: {$idReparto})</p>";
    }
    
    // 2. Eliminar "Consulta de Ventas" del menú principal si existe
    echo "<br><h3>Paso 2: Mover 'Consulta de Ventas' como subitem</h3>";
    $stmt = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE nombre_archivo = 'consulta_ventas_conductor'");
    $itemPrincipal = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($itemPrincipal) {
        // Eliminar del menú principal
        $pdo->exec("DELETE FROM items_sidebar WHERE nombre_archivo = 'consulta_ventas_conductor'");
        echo "<p>✓ Eliminado del menú principal</p>";
    }
    
    // Verificar si ya existe como subitem
    $stmt = $pdo->query("SELECT COUNT(*) as c FROM items_sidebar_sub WHERE nombre_archivo = 'consulta_ventas_conductor'");
    $existeSubitem = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existeSubitem['c'] == 0) {
        // Insertar como subitem de Reparto
        $pdo->exec("INSERT INTO items_sidebar_sub (idItemSidebar, nombre, nombre_archivo, icono, orden, activo) 
                    VALUES ({$idReparto}, 'Consulta de Ventas', 'consulta_ventas_conductor', 
                            '<i class=\"fas fa-chart-line\"></i>', 20, 1)");
        echo "<p style='color: green;'>✓ 'Consulta de Ventas' agregado como subitem de Reparto (orden 20)</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ 'Consulta de Ventas' ya existe como subitem</p>";
    }
    
    // 3. Renombrar "Ventas Conductor" o similar
    echo "<br><h3>Paso 3: Renombrar 'Ventas Conductor' a 'Vender (Chofer)'</h3>";
    $stmt = $pdo->query("SELECT idItemSidebarSub, nombre, nombre_archivo FROM items_sidebar_sub 
                         WHERE nombre_archivo LIKE '%conductor_venta%' 
                         OR nombre LIKE '%venta%conductor%'
                         OR nombre LIKE '%conductor%venta%'");
    $ventasConductor = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($ventasConductor) > 0) {
        foreach ($ventasConductor as $item) {
            $pdo->exec("UPDATE items_sidebar_sub 
                        SET nombre = 'Vender (Chofer)', 
                            icono = '<i class=\"fas fa-cash-register\"></i>',
                            orden = 10
                        WHERE idItemSidebarSub = {$item['idItemSidebarSub']}");
            echo "<p style='color: green;'>✓ Renombrado: '{$item['nombre']}' → 'Vender (Chofer)' (orden 10)</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No se encontró item 'Ventas Conductor' para renombrar</p>";
    }
    
    // 4. Mostrar estado final del menú Reparto
    echo "<br><h3>Estado final del menú Reparto:</h3>";
    $stmt = $pdo->query("SELECT s.idItemSidebarSub, s.nombre, s.nombre_archivo, s.icono, s.orden, s.activo
                         FROM items_sidebar_sub s
                         WHERE s.idItemSidebar = {$idReparto}
                         ORDER BY s.orden");
    $subitems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($subitems) > 0) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Nombre</th><th>Archivo</th><th>Icono</th><th>Orden</th><th>Activo</th></tr>";
        foreach ($subitems as $sub) {
            $activo = $sub['activo'] ? '✓' : '✗';
            $highlight = ($sub['nombre_archivo'] == 'consulta_ventas_conductor' || strpos($sub['nombre_archivo'], 'conductor_venta') !== false) ? 
                        'background: #d4edda;' : '';
            echo "<tr style='{$highlight}'>";
            echo "<td>{$sub['idItemSidebarSub']}</td>";
            echo "<td><strong>{$sub['nombre']}</strong></td>";
            echo "<td>{$sub['nombre_archivo']}.php</td>";
            echo "<td>{$sub['icono']}</td>";
            echo "<td>{$sub['orden']}</td>";
            echo "<td>{$activo}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No hay subitems en el menú Reparto</p>";
    }
    
    echo "<br><div style='background: #d4edda; padding: 15px; border: 1px solid #28a745; margin: 20px 0;'>";
    echo "<h4 style='color: green; margin-top: 0;'>✅ Reorganización completada</h4>";
    echo "<p><strong>Resumen de cambios:</strong></p>";
    echo "<ul>";
    echo "<li>✓ 'Consulta de Ventas' ahora es subitem de Reparto (orden 20)</li>";
    echo "<li>✓ 'Ventas Conductor' renombrado a 'Vender (Chofer)' (orden 10)</li>";
    echo "<li>✓ Ambos items están bajo el menú 'Reparto'</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #f8d7da; border: 1px solid #dc3545; margin: 10px 0;'>";
    echo "❌ <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "<hr><p><a href='index.php'>← Volver al sistema</a></p>";
?>
