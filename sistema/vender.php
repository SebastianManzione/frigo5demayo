<?php
// POS legacy retirado: redirigir al flujo actual de caja.
header('Location: cajero.php', true, 302);
exit;

include('includes.php');

// Verificar sesión
$idUsuario = isset($_SESSION['login']['idUsuario']) ? $_SESSION['login']['idUsuario'] : 0;

if ($idUsuario == 0) {
    alertarNew('Error', 'Debe iniciar sesión para realizar ventas', 'error');
    redireccionarLento('login');
    exit();
}

// Procesar venta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizarVenta'])) {
    try {
        require __DIR__ . "/clases/conexion.php";
        
        $carrito = json_decode($_POST['carritoData'], true);
        $total = floatval($_POST['totalVenta']);
        $nombreCliente = isset($_POST['nombreCliente']) && trim($_POST['nombreCliente']) != '' ? trim($_POST['nombreCliente']) : 'Cliente Anónimo';
        $emailCliente = isset($_POST['emailCliente']) && trim($_POST['emailCliente']) != '' ? trim($_POST['emailCliente']) : null;
        $telefonoCliente = isset($_POST['telefonoCliente']) && trim($_POST['telefonoCliente']) != '' ? trim($_POST['telefonoCliente']) : null;
        $idMetodoPago = intval($_POST['idMetodoPago']);
        $observaciones = isset($_POST['observaciones']) && trim($_POST['observaciones']) != '' ? trim($_POST['observaciones']) : null;
        $idCliente = isset($_POST['idCliente']) && intval($_POST['idCliente']) > 0 ? (int)$_POST['idCliente'] : null;
        
        // Usuario asignado (opcional)
        $idUsuarioVenta = isset($_POST['idUsuarioVenta']) && $_POST['idUsuarioVenta'] !== ''
          ? (int)$_POST['idUsuarioVenta']
          : null;

        // Generar código de venta con formato 4 letras + 4 números (ej: ABCD1234)
        // y verificar que no exista ya en la tabla ventas
        $intentos = 0;
        do {
          $codVenta = function_exists('GeneradorAleatorio') ? GeneradorAleatorio(4,4) : (strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'),0,4)) . str_pad((string)rand(0,9999),4,'0',STR_PAD_LEFT));
          $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM ventas WHERE codVenta = :cod");
          $stmtCheck->execute([':cod' => $codVenta]);
          $existeCod = (int)$stmtCheck->fetchColumn();
          $intentos++;
        } while ($existeCod > 0 && $intentos < 5);

        // Detectar columnas disponibles en 'ventas'
        $colsStmt = $pdo->query("SHOW COLUMNS FROM ventas");
        $cols = array_map(function($r){ return $r['Field']; }, $colsStmt->fetchAll(PDO::FETCH_ASSOC));

        // Construir INSERT dinámico según columnas existentes
        $insertCols = ['codVenta','nombre','total','fechaAlta','origen'];
        $params = [
          ':codVenta' => $codVenta,
          ':nombre' => $nombreCliente,
          ':total' => $total,
          ':origen' => 'manual'
        ];
        
        // Agregar idCliente si existe
        if ($idCliente && in_array('idCliente', $cols)) {
          $insertCols[] = 'idCliente';
          $params[':idCliente'] = $idCliente;
        }

        // fechaAlta se usa como NOW() en SQL

        if (in_array('idMetodoPago', $cols)) {
          $insertCols[] = 'idMetodoPago';
          $params[':idMetodoPago'] = $idMetodoPago;
        } elseif (in_array('metodoElegido', $cols)) {
          $insertCols[] = 'metodoElegido';
          $params[':metodoElegido'] = $idMetodoPago;
        }

        if ($idUsuarioVenta !== null && in_array('idUsuario', $cols)) {
          $insertCols[] = 'idUsuario';
          $params[':idUsuario'] = $idUsuarioVenta;
        }

        if ($observaciones && in_array('nota', $cols)) {
          $insertCols[] = 'nota';
          $params[':nota'] = $observaciones;
        }

        if ($telefonoCliente && in_array('celular', $cols)) {
          $insertCols[] = 'celular';
          $params[':celular'] = $telefonoCliente;
        }

        // Armar SQL
        $placeholders = array_map(function($c){
          if ($c === 'fechaAlta') return 'NOW()';
          return ':' . $c;
        }, $insertCols);

        // Mapear nombres de parámetros cuando difieren de columnas
        // Reemplazar :metodoElegido y :idMetodoPago según caso
        $sqlCols = [];
        $sqlVals = [];
        foreach ($insertCols as $c) {
          $sqlCols[] = $c;
          if ($c === 'fechaAlta') { $sqlVals[] = 'NOW()'; continue; }
          if ($c === 'metodoElegido' && isset($params[':metodoElegido'])) { $sqlVals[] = ':metodoElegido'; continue; }
          if ($c === 'idMetodoPago' && isset($params[':idMetodoPago'])) { $sqlVals[] = ':idMetodoPago'; continue; }
          if ($c === 'nota' && isset($params[':nota'])) { $sqlVals[] = ':nota'; continue; }
          if ($c === 'celular' && isset($params[':celular'])) { $sqlVals[] = ':celular'; continue; }
          if ($c === 'idUsuario' && isset($params[':idUsuario'])) { $sqlVals[] = ':idUsuario'; continue; }
          if ($c === 'idCliente' && isset($params[':idCliente'])) { $sqlVals[] = ':idCliente'; continue; }
          if ($c === 'codVenta') { $sqlVals[] = ':codVenta'; continue; }
          if ($c === 'nombre') { $sqlVals[] = ':nombre'; continue; }
          if ($c === 'total') { $sqlVals[] = ':total'; continue; }
          if ($c === 'origen') { $sqlVals[] = ':origen'; continue; }
        }

        $sql = 'INSERT INTO ventas (' . implode(',', $sqlCols) . ') VALUES (' . implode(',', $sqlVals) . ')';
        $stmt = $pdo->prepare($sql);

        $pdo->exec("CREATE TABLE IF NOT EXISTS stock_salidas_mercaderia (
          idSalidaStock INT NOT NULL AUTO_INCREMENT,
          idVenta INT DEFAULT NULL,
          idProducto INT NOT NULL,
          idProductoStock INT DEFAULT NULL,
          cantidad DECIMAL(12,3) NOT NULL,
          precioVenta DECIMAL(12,2) NOT NULL DEFAULT 0,
          costoUnitario DECIMAL(12,2) DEFAULT NULL,
          costoTotal DECIMAL(14,2) DEFAULT NULL,
          idUsuario INT DEFAULT NULL,
          detalle VARCHAR(500) DEFAULT NULL,
          fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (idSalidaStock),
          KEY idx_stock_salidas_producto (idProducto),
          KEY idx_stock_salidas_venta (idVenta),
          KEY idx_stock_salidas_fecha (fechaAlta)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        try { $pdo->exec("ALTER TABLE venta_detalle ADD COLUMN IF NOT EXISTS costoUnitario DECIMAL(12,2) NULL DEFAULT NULL AFTER precio"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE venta_detalle ADD COLUMN IF NOT EXISTS costoTotal DECIMAL(14,2) NULL DEFAULT NULL AFTER costoUnitario"); } catch (Exception $e) {}

        $pdo->beginTransaction();
        $stmt->execute($params);
        $idVenta = (int)$pdo->lastInsertId();
        if (!$idVenta) { throw new Exception('No se pudo obtener el ID de la venta.'); }

        // Preparar inserción dinámica para venta_detalle
        $colsVDStmt = $pdo->query("SHOW COLUMNS FROM venta_detalle");
        $colsVD = array_map(function($r){ return $r['Field']; }, $colsVDStmt->fetchAll(PDO::FETCH_ASSOC));
        $vdCols = ['idVenta','idProducto','cantidad','precio','totalLinea'];
        if (in_array('nombre', $colsVD)) $vdCols[] = 'nombre';
        if (in_array('detalle', $colsVD)) $vdCols[] = 'detalle';
        if (in_array('codProd', $colsVD)) $vdCols[] = 'codProd';
        if (in_array('codSubProd', $colsVD)) $vdCols[] = 'codSubProd';
        if (in_array('idProductoStock', $colsVD)) $vdCols[] = 'idProductoStock';
        if (in_array('idFraccionamiento', $colsVD)) $vdCols[] = 'idFraccionamiento';
        if (in_array('costoUnitario', $colsVD)) $vdCols[] = 'costoUnitario';
        if (in_array('costoTotal', $colsVD)) $vdCols[] = 'costoTotal';

        $vdSql = 'INSERT INTO venta_detalle (' . implode(',', $vdCols) . ') VALUES (' . implode(',', array_map(function($c){ return ':' . $c; }, $vdCols)) . ')';
        $vdStmt = $pdo->prepare($vdSql);

        // Requiere precios.php para getPrecioParaCliente()
        require_once __DIR__ . "/clases/precios.php";
        
        foreach ($carrito as $item) {
          $idProducto = (int)$item['idProducto'];
          $cantidad = (float)$item['cantidad'];
          
          // Usar precio por cliente si existe cliente seleccionado
          if ($idCliente) {
            $precioUnit = (float)getPrecioParaCliente($idProducto, $idCliente);
          } else {
            $precioUnit = (float)$item['precio'];
          }
          $totalLinea = (float)$item['subtotal'];
          $idPS = isset($item['idProductoStock']) && $item['idProductoStock'] ? (int)$item['idProductoStock'] : null;
          $idFrac = isset($item['idFraccionamiento']) && $item['idFraccionamiento'] ? (int)$item['idFraccionamiento'] : null;

          // Datos del producto para completar opcionales
          $prodStmt = $pdo->prepare('SELECT nombre, detalle, codProd, codSubProd, precioCosto FROM productos WHERE idProducto = :id');
          $prodStmt->execute([':id'=>$idProducto]);
          $pinfo = $prodStmt->fetch(PDO::FETCH_ASSOC) ?: [];
          $costoUnitario = isset($item['costoUnitario']) ? (float)$item['costoUnitario'] : (float)($pinfo['precioCosto'] ?? 0);
          $costoTotal = $costoUnitario > 0 ? ($costoUnitario * $cantidad) : 0;

          $vdParams = [
            ':idVenta' => $idVenta,
            ':idProducto' => $idProducto,
            ':cantidad' => $cantidad,
            ':precio' => $precioUnit,
            ':totalLinea' => $totalLinea,
          ];
          if (in_array('nombre',$vdCols)) { $vdParams[':nombre'] = $item['nombre'] ?? ($pinfo['nombre'] ?? null); }
          if (in_array('detalle',$vdCols)) { $vdParams[':detalle'] = $pinfo['detalle'] ?? null; }
          if (in_array('codProd',$vdCols)) { $vdParams[':codProd'] = $pinfo['codProd'] ?? null; }
          if (in_array('codSubProd',$vdCols)) { $vdParams[':codSubProd'] = $pinfo['codSubProd'] ?? null; }
          if (in_array('idProductoStock',$vdCols)) { $vdParams[':idProductoStock'] = $idPS; }
          if (in_array('idFraccionamiento',$vdCols)) { $vdParams[':idFraccionamiento'] = $idFrac; }
          if (in_array('costoUnitario',$vdCols)) { $vdParams[':costoUnitario'] = $costoUnitario > 0 ? $costoUnitario : null; }
          if (in_array('costoTotal',$vdCols)) { $vdParams[':costoTotal'] = $costoTotal > 0 ? $costoTotal : null; }

          $vdStmt->execute($vdParams);

          $stmtSalida = $pdo->prepare("INSERT INTO stock_salidas_mercaderia (idVenta, idProducto, idProductoStock, cantidad, precioVenta, costoUnitario, costoTotal, idUsuario, detalle)
            VALUES (:idVenta, :idProducto, :idProductoStock, :cantidad, :precioVenta, :costoUnitario, :costoTotal, :idUsuario, :detalle)");
          $stmtSalida->execute([
            ':idVenta' => $idVenta,
            ':idProducto' => $idProducto,
            ':idProductoStock' => $idPS,
            ':cantidad' => $cantidad,
            ':precioVenta' => $precioUnit,
            ':costoUnitario' => $costoUnitario > 0 ? $costoUnitario : null,
            ':costoTotal' => $costoTotal > 0 ? $costoTotal : null,
            ':idUsuario' => $idUsuarioVenta !== null ? $idUsuarioVenta : $idUsuario,
            ':detalle' => 'Venta #' . $idVenta,
          ]);

          if ($idPS) {
            $stmtStock = $pdo->prepare("UPDATE producto_stock SET vendido = 1 WHERE idProductoStock = :id");
            $stmtStock->execute([':id' => $idPS]);
          }
        }

        $pdo->commit();
        alertarNew('Venta Exitosa', 'Venta ' . $codVenta . ' registrada correctamente por $' . number_format($total, 2), 'success');
        echo '<script>limpiarCarrito();</script>';
    } catch (Exception $e) {
      if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
      }
      alertarNew('Error', 'No se pudo procesar la venta: ' . $e->getMessage(), 'error');
    }
}

// Obtener productos activos
$productos = consultar([], "SELECT * FROM productos WHERE activo = 1 AND tienda = 1 ORDER BY nombre ASC");

// Obtener métodos de pago
$metodosPago = get('metodos_pago');
// Obtener fraccionamientos disponibles (opcional)
$fraccionamientos = [];
try {
  $fraccionamientos = get('fraccionamiento');
} catch (Exception $e) {
  $fraccionamientos = [];
}

// Calcular estadísticas de ventas del día
require __DIR__ . "/clases/conexion.php";

$ventasHoy = 0;
$cantidadVentas = 0;
$totalProductosVendidos = 0;
$usuarios = [];

// Cargar usuarios del sistema para asignar vendedor (opcional)
try {
  $stmtUsuarios = $pdo->query("SELECT idUsuario, nombre FROM usuario ORDER BY nombre");
  $usuarios = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
  $usuarios = [];
}

try {
    $statsQuery = $pdo->query("SELECT COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total 
                                FROM ventas 
                                WHERE DATE(fechaAlta) = CURDATE() AND origen = 'manual'");
    $stats = $statsQuery->fetch(PDO::FETCH_ASSOC);
    
    if ($stats) {
        $cantidadVentas = $stats['cantidad'];
        $ventasHoy = $stats['total'];
    }
    
    $productosQuery = $pdo->query("SELECT COALESCE(SUM(vd.cantidad), 0) as total 
                                   FROM venta_detalle vd
                                   INNER JOIN ventas v ON vd.idVenta = v.idVenta
                                   WHERE DATE(v.fechaAlta) = CURDATE() AND v.origen = 'manual'");
    $productos_stats = $productosQuery->fetch(PDO::FETCH_ASSOC);
    
    if ($productos_stats) {
        $totalProductosVendidos = $productos_stats['total'];
    }
} catch (Exception $e) {
    // Si hay error, las variables quedan en 0
}

?>

<style>
  .stats-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
  }
  
  .producto-item {
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 10px;
    margin-bottom: 10px;
  }
  
  .producto-item:hover {
    background-color: #f8f9fa;
    border-color: #667eea;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  }
  
  .carrito-item {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 10px;
    margin-bottom: 10px;
  }
  
  .btn-quitar {
    background: #dc3545;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 3px;
    cursor: pointer;
  }
  
  .btn-quitar:hover {
    background: #c82333;
  }
  
  #inputBarcode {
    font-size: 18px;
    padding: 15px;
    border: 2px solid #667eea;
    border-radius: 5px;
  }
  
  #inputBarcode:focus {
    border-color: #764ba2;
    box-shadow: 0 0 10px rgba(102, 126, 234, 0.3);
  }
  
  .total-venta {
    font-size: 32px;
    font-weight: bold;
    color: #28a745;
  }
  
  .barcode-hint {
    color: #6c757d;
    font-size: 12px;
    font-style: italic;
  }
  
  .stat-card {
    text-align: center;
    padding: 10px;
  }
  
  .stat-number {
    font-size: 24px;
    font-weight: bold;
  }
  
  .stat-label {
    font-size: 12px;
    opacity: 0.9;
  }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fa fa-shopping-cart"></i> Ventas Manuales</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Vender</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      
      <!-- Estadísticas del día -->
      <div class="row">
        <div class="col-md-12">
          <div class="stats-header">
            <div class="row">
              <div class="col-md-4 stat-card">
                <div class="stat-number"><?= $cantidadVentas ?></div>
                <div class="stat-label">Ventas Hoy</div>
              </div>
              <div class="col-md-4 stat-card">
                <div class="stat-number">$<?= number_format($ventasHoy, 2) ?></div>
                <div class="stat-label">Total Vendido Hoy</div>
              </div>
              <div class="col-md-4 stat-card">
                <div class="stat-number"><?= number_format($totalProductosVendidos, 0) ?></div>
                <div class="stat-label">Productos Vendidos</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <!-- Panel Izquierdo: Búsqueda y Productos -->
        <div class="col-md-7">
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-barcode"></i> Escanear / Buscar Producto</h3>
            </div>
            <div class="box-body">
              <!-- Input para lector de código de barras -->
              <div class="form-group">
                <label>Código de Barras / Buscar</label>
                <input type="text" id="inputBarcode" class="form-control" placeholder="Escanee el código de barras o escriba para buscar..." autofocus>
                <small class="barcode-hint">
                  <i class="fa fa-info-circle"></i> Escanee el ticket con el lector de código de barras o escriba el nombre del producto
                </small>
              </div>
              
              <!-- Lista de productos filtrados -->
              <div id="listaProductos" style="max-height: 500px; overflow-y: auto;">
                <?php foreach ($productos as $producto): 
                  $fotos = getFotosProducto($producto['idProducto']);
                  $fotoNombre = isset($fotos[0]['nombre']) ? $fotos[0]['nombre'] : 'default.png';
                  $precioVenta = $producto['precio'];
                ?>
                <div class="producto-item" data-producto='<?= json_encode($producto) ?>' onclick="agregarAlCarrito(this)">
                  <div class="row">
                    <div class="col-md-2">
                      <img src="../producto_foto/<?= $fotoNombre ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                    </div>
                    <div class="col-md-7">
                      <strong><?= htmlspecialchars($producto['nombre']) ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($producto['detalle']) ?></small>
                    </div>
                    <div class="col-md-3 text-right">
                      <h4 class="text-success mb-0">$<?= number_format($precioVenta, 2) ?></h4>
                      <small class="text-muted">
                        <?= !empty($producto['stockPieza']) ? 'Stock por pieza' : ((isset($producto['idUnidad']) && (int)$producto['idUnidad'] === 2) ? 'Por kg' : 'Por unidad') ?>
                      </small>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel Derecho: Carrito y Total -->
        <div class="col-md-5">
          <div class="box box-success">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-shopping-cart"></i> Carrito de Venta</h3>
              <button class="btn btn-sm btn-warning pull-right" onclick="limpiarCarrito()">
                <i class="fa fa-trash"></i> Limpiar
              </button>
            </div>
            <div class="box-body">
              <div id="carritoItems" style="max-height: 300px; overflow-y: auto; margin-bottom: 20px;">
                <p class="text-center text-muted">
                  <i class="fa fa-shopping-basket" style="font-size: 48px; opacity: 0.3;"></i><br>
                  Carrito vacío
                </p>
              </div>
              
              <hr>
              
              <div class="row mb-3">
                <div class="col-6">
                  <strong>TOTAL:</strong>
                </div>
                <div class="col-6 text-right">
                  <span class="total-venta" id="totalVenta">$0.00</span>
                </div>
              </div>
              
              <!-- Formulario de venta -->
              <form method="post" id="formVenta">
                <input type="hidden" name="carritoData" id="carritoData">
                <input type="hidden" name="totalVenta" id="totalVentaInput">
                <input type="hidden" name="idCliente" id="idCliente" value="">
                
                <!-- Búsqueda de cliente existente -->
                <div class="form-group">
                  <label>Cliente Mayorista (opcional - aplica precios especiales)</label>
                  <div class="input-group">
                    <input type="text" id="buscarCliente" class="form-control" placeholder="Buscar por nombre, ID, teléfono...">
                    <span class="input-group-btn">
                      <button type="button" class="btn btn-default" onclick="abrirBuscadorCliente()">
                        <i class="fa fa-search"></i> Buscar
                      </button>
                    </span>
                  </div>
                  <small class="form-text text-muted">Presione Enter o haga clic en Buscar. Seleccione un cliente para aplicar precios mayoristas.</small>
                  
                  <!-- Resultados de búsqueda -->
                  <div id="resultadosCliente" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;">
                  </div>
                  
                  <!-- Cliente seleccionado -->
                  <div id="clienteSeleccionado" class="alert alert-info mt-2" style="display: none;">
                    <strong>Cliente seleccionado:</strong> <span id="nombreClienteSeleccionado"></span>
                    <button type="button" class="btn btn-sm btn-warning float-right" onclick="limpiarClienteSeleccionado()">
                      Cambiar
                    </button>
                  </div>
                </div>
                
                <div class="form-group">
                  <label>Nombre del Cliente <span class="text-danger">*</span></label>
                  <input type="text" name="nombreCliente" id="nombreCliente" class="form-control" placeholder="Ingrese el nombre" required>
                </div>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Email (Opcional)</label>
                      <input type="email" name="emailCliente" class="form-control" placeholder="email@ejemplo.com">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Teléfono (Opcional)</label>
                      <input type="text" name="telefonoCliente" class="form-control" placeholder="Ej: 1123456789">
                    </div>
                  </div>
                </div>
                
                <div class="form-group">
                  <label>Asignar a Usuario (opcional)</label>
                  <select name="idUsuarioVenta" class="form-control">
                    <option value="">-- Sin asignar --</option>
                    <option value="<?= (int)$idUsuario ?>">Mi usuario (<?= htmlspecialchars($_SESSION['login']['nombre'] ?? 'Actual') ?>)</option>
                    <?php foreach ($usuarios as $u): ?>
                      <option value="<?= (int)$u['idUsuario'] ?>"><?= htmlspecialchars($u['nombre']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group">
                  <label>Método de Pago <span class="text-danger">*</span></label>
                  <select name="idMetodoPago" class="form-control" required>
                    <option value="">-- Seleccione --</option>
                    <?php foreach ($metodosPago as $metodo): ?>
                      <option value="<?= $metodo['idMetodoPago'] ?>">
                        <?= htmlspecialchars($metodo['nombre']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <label>Observaciones (Opcional)</label>
                  <textarea name="observaciones" class="form-control" rows="2" placeholder="Notas adicionales sobre la venta..."></textarea>
                </div>
                
                <button type="button" onclick="finalizarVenta()" class="btn btn-success btn-block btn-lg" id="btnFinalizar" disabled>
                  <i class="fa fa-check-circle"></i> Finalizar Venta
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
      
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
let carrito = [];
// Opciones de fraccionamiento disponibles para el carrito
const FRACCIONES = <?php echo json_encode($fraccionamientos ?: []); ?>;

// Modal para seleccionar pieza
const modalPiezasHtml = `
<div class="modal fade" id="modalPiezas" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-cut"></i> Elegir pieza</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="piezasContainer">
          <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Cargando piezas...</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
      </div>
    </div>
  </div>
</div>`;

// Inyectar modal si no existe (independiente del estado de carga)
function ensureModalPiezas(){
  if (!document.getElementById('modalPiezas')) {
    document.body.insertAdjacentHTML('beforeend', modalPiezasHtml);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', ensureModalPiezas);
} else {
  ensureModalPiezas();
}

// Auto-focus en el input del código de barras
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('inputBarcode').focus();
});

// Buscar producto mientras se escribe
document.getElementById('inputBarcode').addEventListener('input', function(e) {
    const termino = e.target.value.toLowerCase();
    const items = document.querySelectorAll('.producto-item');
    
    items.forEach(item => {
        const producto = JSON.parse(item.dataset.producto);
        const nombre = producto.nombre.toLowerCase();
        const detalle = producto.detalle ? producto.detalle.toLowerCase() : '';
        
        if (nombre.includes(termino) || detalle.includes(termino)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
});

// Detectar ENTER para agregar producto (simulación de escaneo)
document.getElementById('inputBarcode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const termino = this.value.trim();
        
        if (termino !== '') {
            // Buscar primer producto visible
            const items = document.querySelectorAll('.producto-item');
            for (let item of items) {
                if (item.style.display !== 'none') {
                    agregarAlCarrito(item);
                    this.value = '';
                    this.focus();
                    break;
                }
            }
        }
    }
});

function agregarAlCarrito(elemento) {
    const producto = JSON.parse(elemento.dataset.producto);

    // Si el producto usa stock por pieza, abrir modal para elegir la pieza
    if (producto.stockPieza && Number(producto.stockPieza) === 1) {
      console.log('[POS] Producto por pieza detectado:', producto.nombre, producto.idProducto);
      cargarPiezasProducto(producto);
        return;
    }

    // Producto normal: agregar/incrementar cantidad
    const existe = carrito.findIndex(item => item.idProducto === producto.idProducto && !item.idProductoStock);
    if (existe >= 0) {
        carrito[existe].cantidad += 1;
        carrito[existe].subtotal = carrito[existe].cantidad * carrito[existe].precio;
    } else {
      carrito.push({
        idProducto: producto.idProducto,
        nombre: producto.nombre,
        precio: parseFloat(producto.precio),
        cantidad: 1,
        subtotal: parseFloat(producto.precio),
        idProductoStock: null,
        idFraccionamiento: null,
        fracciones: null,
        fraccionesLoading: false
      });
      const idx = carrito.length - 1;
      cargarFraccionamientosProducto(idx, producto.idProducto);
        
    }
    actualizarCarrito();
    const ib = document.getElementById('inputBarcode');
    if (ib) { ib.value=''; ib.focus(); }
}

function cargarPiezasProducto(producto){
    ensureModalPiezas();
    const cont = document.getElementById('piezasContainer');
    if (cont) cont.innerHTML = '<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Cargando piezas...</div>';
    // Abrir modal
    try {
      if (window.jQuery && typeof jQuery.fn.modal === 'function') {
        jQuery('#modalPiezas').modal('show');
      } else {
        // Fallback simple
        const m = document.getElementById('modalPiezas');
        if (m) { m.classList.add('show'); m.style.display = 'block'; m.removeAttribute('aria-hidden'); }
      }
    } catch(e) {
      const m = document.getElementById('modalPiezas');
      if (m) { m.classList.add('show'); m.style.display = 'block'; m.removeAttribute('aria-hidden'); }
    }
    // Traer piezas
    fetch('ajax_piezas_producto.php?idProducto=' + encodeURIComponent(producto.idProducto), { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : Promise.reject())
      .then(data => {
        if (!data || !data.ok) throw new Error('Sin datos');
        const piezas = data.piezas || [];
        if (piezas.length === 0) {
          if (cont) cont.innerHTML = '<div class="alert alert-warning">No hay piezas disponibles para este producto.</div>';
          return;
        }
        const precio = parseFloat(producto.precio);
        const filas = piezas.map(p => {
          const unidades = parseFloat(p.unidades);
          const estimado = (unidades * precio).toFixed(2);
          return `
            <tr>
              <td><button class="btn btn-sm btn-primary" data-idps="${p.idProductoStock}" data-unidades="${unidades}" data-nombre="${producto.nombre}">Elegir</button></td>
              <td>${unidades.toFixed(3)}</td>
              <td>$${estimado}</td>
            </tr>`;
        }).join('');
        const html = `
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th></th><th>Peso/Unidades</th><th>Estimado</th></tr></thead>
              <tbody>${filas}</tbody>
            </table>
          </div>`;
        if (cont) cont.innerHTML = html;
        // Bind botones
        if (cont) {
          cont.querySelectorAll('button[data-idps]').forEach(btn => {
            btn.addEventListener('click', () => {
              const idps = parseInt(btn.getAttribute('data-idps'), 10);
              const unidades = parseFloat(btn.getAttribute('data-unidades'));
              const nombre = btn.getAttribute('data-nombre');
              agregarPiezaAlCarrito({ idProducto: producto.idProducto, nombre, precio: parseFloat(producto.precio), idProductoStock: idps, unidades });
              $('#modalPiezas').modal('hide');
            });
          });
        }
      })
      .catch(() => {
        if (cont) cont.innerHTML = '<div class="alert alert-danger">Error al cargar piezas.</div>';
      });
}

function agregarPiezaAlCarrito({ idProducto, nombre, precio, idProductoStock, unidades }){
    // Evitar duplicar la misma pieza
    const ya = carrito.findIndex(it => it.idProductoStock && it.idProductoStock === idProductoStock);
    if (ya >= 0) {
        // Ya en carrito, no duplicar
        return;
    }
    const subtotal = parseFloat(precio) * parseFloat(unidades);
    carrito.push({
        idProducto,
        nombre,
        precio: parseFloat(precio),
        cantidad: parseFloat(unidades),
        subtotal: parseFloat(subtotal.toFixed(2)),
        idProductoStock: idProductoStock,
        idFraccionamiento: null,
        fracciones: null,
        fraccionesLoading: false
    });
    const idx = carrito.length - 1;
    cargarFraccionamientosProducto(idx, idProducto);
    actualizarCarrito();
}

function actualizarCarrito() {
    const container = document.getElementById('carritoItems');
    
    if (carrito.length === 0) {
        container.innerHTML = `
            <p class="text-center text-muted">
                <i class="fa fa-shopping-basket" style="font-size: 48px; opacity: 0.3;"></i><br>
                Carrito vacío
            </p>
        `;
        document.getElementById('totalVenta').textContent = '$0.00';
        document.getElementById('btnFinalizar').disabled = true;
        return;
    }
    
    let html = '';
    let total = 0;
    
    carrito.forEach((item, index) => {
        total += item.subtotal;
      const esPieza = !!item.idProductoStock;
      let fraccionSelect = '';
      if (item.fracciones === null && !item.fraccionesLoading) {
        cargarFraccionamientosProducto(index, item.idProducto);
        fraccionSelect = `
        <div class="row mt-1"><div class="col-12">
          <small class="text-muted">Cargando fraccionamientos...</small>
        </div></div>`;
      } else if (Array.isArray(item.fracciones) && item.fracciones.length > 0) {
        fraccionSelect = `
        <div class="row mt-1">
          <div class="col-12">
            <label style="margin-bottom:2px; font-size:12px; color:#666;">Fraccionamiento</label>
            <select class="form-control form-control-sm" onchange="setFraccion(${index}, this.value)">
              <option value="">-- Ninguno --</option>
              ${item.fracciones.map(f => `<option value="${f.idFraccionamiento}" ${item.idFraccionamiento==f.idFraccionamiento?'selected':''}>${f.nombre}</option>`).join('')}
            </select>
          </div>
        </div>`;
      }
      html += `
            <div class="carrito-item">
                <div class="row">
                    <div class="col-6">
                        <strong>${item.nombre}</strong><br>
              <small>$${item.precio.toFixed(2)} x ${esPieza ? item.cantidad.toFixed(3) : item.cantidad}${esPieza ? '' : ''}</small>
                    </div>
                    <div class="col-4 text-right">
                        <strong>$${item.subtotal.toFixed(2)}</strong>
                    </div>
                    <div class="col-2 text-right">
                        <button class="btn-quitar" onclick="quitarDelCarrito(${index})">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                </div>
          ${fraccionSelect}
          ${esPieza ? '' : `
          <div class="row mt-2">
            <div class="col-12">
            <div class="btn-group btn-group-sm">
              <button class="btn btn-default" onclick="cambiarCantidad(${index}, -1)"><i class=\"fa fa-minus\"></i></button>
              <button class="btn btn-default disabled">${item.cantidad}</button>
              <button class="btn btn-default" onclick="cambiarCantidad(${index}, 1)"><i class=\"fa fa-plus\"></i></button>
            </div>
            </div>
          </div>`}
            </div>
        `;
    });
    
    container.innerHTML = html;
    document.getElementById('totalVenta').textContent = '$' + total.toFixed(2);
    document.getElementById('btnFinalizar').disabled = false;
}

function cambiarCantidad(index, cambio) {
    carrito[index].cantidad += cambio;
    
    if (carrito[index].cantidad <= 0) {
        carrito.splice(index, 1);
    } else {
        carrito[index].subtotal = carrito[index].cantidad * carrito[index].precio;
    }
    
    actualizarCarrito();
}

function quitarDelCarrito(index) {
    carrito.splice(index, 1);
    actualizarCarrito();
}

function limpiarCarrito() {
    if (carrito.length > 0) {
        if (confirm('¿Está seguro de limpiar el carrito?')) {
            carrito = [];
            actualizarCarrito();
        }
    }
}

function finalizarVenta() {
    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }
    
    const total = carrito.reduce((sum, item) => sum + item.subtotal, 0);
    
    if (confirm(`¿Finalizar venta por $${total.toFixed(2)}?`)) {
        document.getElementById('carritoData').value = JSON.stringify(carrito);
        document.getElementById('totalVentaInput').value = total.toFixed(2);
        
        // Agregar campo hidden para finalizar venta
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'finalizarVenta';
        input.value = '1';
        document.getElementById('formVenta').appendChild(input);
        
        document.getElementById('formVenta').submit();
    }
}

function setFraccion(index, val){
  const idf = parseInt(val, 10);
  carrito[index].idFraccionamiento = isNaN(idf) ? null : idf;
}

function cargarFraccionamientosProducto(index, idProducto){
  if (!carrito[index]) return;
  if (carrito[index].fraccionesLoading || carrito[index].fracciones !== null) return;
  carrito[index].fraccionesLoading = true;
  fetch('ajax_fraccionamientos_producto.php?idProducto=' + encodeURIComponent(idProducto), { credentials: 'same-origin' })
    .then(r => r.ok ? r.json() : Promise.reject())
    .then(data => {
      const rows = (data && data.ok && Array.isArray(data.fraccionamientos)) ? data.fraccionamientos : [];
      carrito[index].fracciones = rows;
      carrito[index].fraccionesLoading = false;
      // Auto-seleccionar el primer fraccionamiento si no hay uno elegido
      if (rows.length > 0 && (carrito[index].idFraccionamiento === null || typeof carrito[index].idFraccionamiento === 'undefined')) {
        carrito[index].idFraccionamiento = rows[0].idFraccionamiento;
      }
      actualizarCarrito();
    })
    .catch(() => {
      carrito[index].fracciones = [];
      carrito[index].fraccionesLoading = false;
      actualizarCarrito();
    });
}

// Funciones para búsqueda y selección de cliente mayorista
function abrirBuscadorCliente() {
  const query = document.getElementById('buscarCliente').value.trim();
  if (query.length < 2) {
    alert('Ingrese al menos 2 caracteres para buscar');
    return;
  }
  
  fetch('api_servidor.php?action=buscar_clientes&query=' + encodeURIComponent(query), {
    credentials: 'same-origin'
  })
  .then(r => r.ok ? r.json() : Promise.reject())
  .then(data => {
    const results = data.clientes || [];
    const resultDiv = document.getElementById('resultadosCliente');
    
    if (results.length === 0) {
      resultDiv.innerHTML = '<div class="list-group-item">No se encontraron clientes</div>';
      resultDiv.style.display = 'block';
      return;
    }
    
    let html = '';
    results.forEach(cliente => {
      html += `
        <a href="javascript:void(0)" class="list-group-item" onclick="seleccionarCliente(${cliente.idCliente}, '${cliente.nombre.replace(/'/g, "\\'")}', '${cliente.telefono || ''}')">
          <strong>${cliente.nombre}</strong><br>
          <small class="text-muted">
            ID: ${cliente.idCliente} | 
            Teléfono: ${cliente.telefono || 'N/A'} | 
            Dirección: ${cliente.direccion || 'N/A'}
          </small>
        </a>
      `;
    });
    
    resultDiv.innerHTML = html;
    resultDiv.style.display = 'block';
  })
  .catch(err => {
    console.error('Error buscando clientes:', err);
    document.getElementById('resultadosCliente').innerHTML = '<div class="list-group-item text-danger">Error al buscar clientes</div>';
    document.getElementById('resultadosCliente').style.display = 'block';
  });
}

function seleccionarCliente(idCliente, nombre, telefono) {
  document.getElementById('idCliente').value = idCliente;
  document.getElementById('nombreCliente').value = nombre;
  document.getElementById('nombreClienteSeleccionado').textContent = nombre;
  document.getElementById('clienteSeleccionado').style.display = 'block';
  document.getElementById('resultadosCliente').style.display = 'none';
  document.getElementById('buscarCliente').value = '';
}

function limpiarClienteSeleccionado() {
  document.getElementById('idCliente').value = '';
  document.getElementById('nombreCliente').value = '';
  document.getElementById('clienteSeleccionado').style.display = 'none';
  document.getElementById('buscarCliente').value = '';
  document.getElementById('resultadosCliente').innerHTML = '';
  document.getElementById('resultadosCliente').style.display = 'none';
}

// Enter en campo de búsqueda dispara búsqueda
document.addEventListener('DOMContentLoaded', function() {
  const buscarInput = document.getElementById('buscarCliente');
  if (buscarInput) {
    buscarInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        abrirBuscadorCliente();
      }
    });
  }
});

</script>
