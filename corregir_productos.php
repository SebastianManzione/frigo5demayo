<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);

$web=1;

try {
    include('sistema/includes.php');
} catch (Exception $e) {
    die("<h1>Error al cargar includes: " . $e->getMessage() . "</h1>");
}

// Procesar formulario de corrección
$mensaje = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idProducto'])) {
    $idProducto = $_POST['idProducto'];
    
    try {
        if (isset($_POST['activar_tienda'])) {
            $data = ['idProducto' => $idProducto, 'tienda' => 1];
            insertarOActualizar($data, 'productos');
            $mensaje = "<div style='background-color: #d4edda; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px;'>✓ Producto habilitado para tienda</div>";
        }
        
        if (isset($_POST['activar_producto'])) {
            $data = ['idProducto' => $idProducto, 'activo' => 1];
            insertarOActualizar($data, 'productos');
            $mensaje = "<div style='background-color: #d4edda; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px;'>✓ Producto activado</div>";
        }
        
        if (isset($_POST['idCategoria']) && $_POST['idCategoria'] > 0) {
            // Verificar si ya existe la relación
            $existe = consultar(['idProducto' => $idProducto, 'idCategoria' => $_POST['idCategoria']], 
                               "SELECT * FROM producto_categoria WHERE idProducto=:idProducto AND idCategoria=:idCategoria");
            
            if (count($existe) == 0) {
                $data = ['idProducto' => $idProducto, 'idCategoria' => $_POST['idCategoria']];
                insertarOActualizar($data, 'producto_categoria');
                $mensaje = "<div style='background-color: #d4edda; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px;'>✓ Categoría asignada correctamente</div>";
            } else {
                $mensaje = "<div style='background-color: #fff3cd; color: #856404; padding: 15px; margin: 10px 0; border-radius: 5px;'>⚠ El producto ya tiene esa categoría asignada</div>";
            }
        }
    } catch (Exception $e) {
        $mensaje = "<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 5px;'>✗ Error: " . $e->getMessage() . "</div>";
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Corrector de Productos - Tienda</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; position: sticky; top: 0; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .problema { background-color: #ffcccc !important; }
        .ok { background-color: #ccffcc !important; }
        .warning { background-color: #ffffcc !important; }
        .btn { padding: 8px 12px; margin: 2px; border: none; cursor: pointer; border-radius: 4px; }
        .btn-success { background-color: #28a745; color: white; }
        .btn-primary { background-color: #007bff; color: white; }
        .btn-warning { background-color: #ffc107; color: black; }
        .filtro { margin: 20px 0; padding: 15px; background-color: #f8f9fa; border-radius: 5px; }
        select, input[type="text"] { padding: 8px; margin: 5px; }
    </style>
</head>
<body>

<h1>🔧 Corrector de Productos para Tienda</h1>

<?php echo $mensaje; ?>

<div class="filtro">
    <form method="get">
        <label>Buscar producto:</label>
        <input type="text" name="buscar" value="<?=isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : ''?>" placeholder="Nombre del producto...">
        
        <label>Mostrar:</label>
        <select name="filtro">
            <option value="todos" <?=(!isset($_GET['filtro']) || $_GET['filtro']=='todos') ? 'selected' : ''?>>Todos</option>
            <option value="problemas" <?=(isset($_GET['filtro']) && $_GET['filtro']=='problemas') ? 'selected' : ''?>>Solo con problemas</option>
            <option value="ok" <?=(isset($_GET['filtro']) && $_GET['filtro']=='ok') ? 'selected' : ''?>>Solo OK</option>
        </select>
        
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a href="corregir_productos.php" class="btn btn-warning">Limpiar</a>
    </form>
</div>

<?php

try {

// Construir consulta
$consultaWhere = "WHERE 1=1";
$dataConsulta = [];

if (isset($_GET['buscar']) && !empty($_GET['buscar'])) {
    $consultaWhere .= " AND nombre LIKE :buscar";
    $dataConsulta['buscar'] = '%' . $_GET['buscar'] . '%';
}

$consulta = "SELECT * FROM productos $consultaWhere ORDER BY nombre ASC";
$productos = empty($dataConsulta) ? consultarNoData($consulta) : consultar($dataConsulta, $consulta);

// Obtener todas las categorías para los select
$todasCategorias = getCategorias();

echo "<h2>Total de productos encontrados: " . count($productos) . "</h2>";

echo "<table>";
echo "<tr>
        <th>ID</th>
        <th>Nombre</th>
        <th>Tienda</th>
        <th>Activo</th>
        <th>Categorías</th>
        <th>Stock</th>
        <th>Precio</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>";

foreach ($productos as $producto) {
    $idProducto = $producto['idProducto'];
    $categorias = getCategoriasProducto($idProducto);
    $tieneCategorias = count($categorias) > 0;
    
    $categoriasTexto = "";
    foreach ($categorias as $cat) {
        $categoriasTexto .= $cat['nombre'] . "<br>";
    }
    
    // Evaluar problemas
    $problemas = [];
    $claseRow = "ok";
    
    if ($producto['tienda'] != 1) {
        $problemas[] = "No habilitado en tienda";
        $claseRow = "problema";
    }
    if ($producto['activo'] != 1) {
        $problemas[] = "Producto inactivo";
        $claseRow = "problema";
    }
    if (!$tieneCategorias) {
        $problemas[] = "Sin categorías";
        $claseRow = "problema";
    }
    if ($producto['precioMayorista'] <= 0 && $producto['precioUsdMayorista'] <= 0) {
        $problemas[] = "Sin precio";
        $claseRow = "warning";
    }
    
    // Aplicar filtro
    $mostrar = true;
    if (isset($_GET['filtro'])) {
        if ($_GET['filtro'] == 'problemas' && count($problemas) == 0) {
            $mostrar = false;
        } else if ($_GET['filtro'] == 'ok' && count($problemas) > 0) {
            $mostrar = false;
        }
    }
    
    if (!$mostrar) continue;
    
    // Stock info
    $stockInfo = tieneStockDisponible($idProducto) ? "✓ Con stock" : "✗ Sin stock";
    
    // Estado
    $estadoTexto = count($problemas) > 0 ? implode("<br>", $problemas) : "✓ OK - Aparece en tienda";
    
    echo "<tr class='$claseRow'>
            <td>{$producto['idProducto']}</td>
            <td><strong>{$producto['nombre']}</strong></td>
            <td>" . ($producto['tienda'] ? '✓ Sí' : '✗ NO') . "</td>
            <td>" . ($producto['activo'] ? '✓ Sí' : '✗ NO') . "</td>
            <td>" . ($categoriasTexto ?: '<em>Ninguna</em>') . "</td>
            <td>$stockInfo</td>
            <td>\${$producto['precioMayorista']}</td>
            <td>$estadoTexto</td>
            <td>";
    
    // Botones de acción
    echo "<form method='post' style='display:inline;'>";
    echo "<input type='hidden' name='idProducto' value='$idProducto'>";
    
    if ($producto['tienda'] != 1) {
        echo "<button type='submit' name='activar_tienda' class='btn btn-success'>Habilitar Tienda</button>";
    }
    if ($producto['activo'] != 1) {
        echo "<button type='submit' name='activar_producto' class='btn btn-success'>Activar Producto</button>";
    }
    if (!$tieneCategorias) {
        echo "<br><select name='idCategoria' required>";
        echo "<option value=''>Asignar categoría...</option>";
        foreach ($todasCategorias as $cat) {
            echo "<option value='{$cat['idCategoria']}'>{$cat['nombre']}</option>";
        }
        echo "</select>";
        echo "<button type='submit' class='btn btn-primary'>Asignar</button>";
    }
    
    echo "</form>";
    echo "</td></tr>";
}

echo "</table>";

} catch (Exception $e) {
    echo "<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<strong>Error:</strong> " . $e->getMessage();
    echo "<br><pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

?>

<br><br>
<div style="padding: 15px; background-color: #e7f3ff; border-left: 4px solid #2196F3;">
    <h3>ℹ️ Información</h3>
    <p><strong>Para que un producto aparezca en la tienda debe cumplir TODAS estas condiciones:</strong></p>
    <ol>
        <li>✓ Tener <code>tienda = 1</code></li>
        <li>✓ Tener <code>activo = 1</code></li>
        <li>✓ Tener al menos UNA categoría asignada en <code>producto_categoria</code></li>
        <li>✓ Tener precio mayor a 0 (en <code>precioMayorista</code> o <code>precioUsdMayorista</code>)</li>
    </ol>
</div>

<br>
<a href="tienda.php" class="btn btn-primary">Ver Tienda</a>
<a href="sistema/" class="btn btn-warning">Ir al Panel Admin</a>

</body>
</html>
