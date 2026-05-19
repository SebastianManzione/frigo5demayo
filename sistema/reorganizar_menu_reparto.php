<?php
/**
 * Script para depurar el menú de Reparto.
 *
 * El reparto móvil actual solo necesita accesos administrativos mínimos:
 * - Vehículos
 * - Generar link de reparto
 * - Consulta de ventas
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
    
    echo "<br><h3>Paso 2: Limpiar subitems viejos y dejar solo accesos vigentes</h3>";

    // Eliminar "Consulta de Ventas" del menú principal si existe
    $stmt = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE nombre_archivo = 'consulta_ventas_conductor'");
    $itemPrincipal = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($itemPrincipal) {
        // Eliminar del menú principal
        $pdo->exec("DELETE FROM items_sidebar WHERE nombre_archivo = 'consulta_ventas_conductor'");
        echo "<p>✓ Eliminado del menú principal</p>";
    }
    
    $subitemsObsoletos = [
        'vehiculo_stock_alta',
        'clientes',
        'conductor_ventas',
        'conductor_alta',
        'vehiculo_clientes'
    ];
    $stmt = $pdo->prepare("DELETE FROM items_sidebar_sub WHERE idItemSidebar = :idItemSidebar AND nombre_archivo = :nombre_archivo");
    foreach ($subitemsObsoletos as $archivoObsoleto) {
        $stmt->execute([
            'idItemSidebar' => $idReparto,
            'nombre_archivo' => $archivoObsoleto,
        ]);
        if ($stmt->rowCount() > 0) {
            echo "<p>✓ Eliminado subitem obsoleto: {$archivoObsoleto}</p>";
        }
    }

    $subitemsDeseados = [
        [
            'nombre_archivo' => 'vehiculos',
            'nombre' => 'Vehículos',
            'icono' => '<i class="fas fa-truck"></i>',
            'orden' => 10,
        ],
        [
            'nombre_archivo' => 'vehiculo_generar_link',
            'nombre' => 'Generar Link Reparto',
            'icono' => '<i class="fas fa-link"></i>',
            'orden' => 20,
        ],
        [
            'nombre_archivo' => 'consulta_ventas_conductor',
            'nombre' => 'Consulta de Ventas',
            'icono' => '<i class="fas fa-chart-line"></i>',
            'orden' => 30,
        ],
    ];

    foreach ($subitemsDeseados as $subitemDeseado) {
        $stmt = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE idItemSidebar = :idItemSidebar AND nombre_archivo = :nombre_archivo LIMIT 1");
        $stmt->execute([
            'idItemSidebar' => $idReparto,
            'nombre_archivo' => $subitemDeseado['nombre_archivo'],
        ]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existente) {
            $stmtUpdate = $pdo->prepare("UPDATE items_sidebar_sub
                SET nombre = :nombre,
                    icono = :icono,
                    orden = :orden,
                    activo = 1
                WHERE idItemSidebarSub = :idItemSidebarSub");
            $stmtUpdate->execute([
                'nombre' => $subitemDeseado['nombre'],
                'icono' => $subitemDeseado['icono'],
                'orden' => $subitemDeseado['orden'],
                'idItemSidebarSub' => $existente['idItemSidebarSub'],
            ]);
            echo "<p style='color: green;'>✓ Actualizado: {$subitemDeseado['nombre']}</p>";
        } else {
            $stmtInsert = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre, nombre_archivo, icono, orden, activo)
                VALUES (:idItemSidebar, :nombre, :nombre_archivo, :icono, :orden, 1)");
            $stmtInsert->execute([
                'idItemSidebar' => $idReparto,
                'nombre' => $subitemDeseado['nombre'],
                'nombre_archivo' => $subitemDeseado['nombre_archivo'],
                'icono' => $subitemDeseado['icono'],
                'orden' => $subitemDeseado['orden'],
            ]);
            echo "<p style='color: green;'>✓ Insertado: {$subitemDeseado['nombre']}</p>";
        }
    }

    // 3. Mostrar estado final del menú Reparto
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
    echo "<li>✓ Reparto quedó reducido a accesos administrativos vigentes</li>";
    echo "<li>✓ Se eliminaron subitems del flujo viejo de stock/clientes</li>";
    echo "<li>✓ Se conservaron Vehículos, Generar Link Reparto y Consulta de Ventas</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #f8d7da; border: 1px solid #dc3545; margin: 10px 0;'>";
    echo "❌ <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "<hr><p><a href='index.php'>← Volver al sistema</a></p>";
?>
