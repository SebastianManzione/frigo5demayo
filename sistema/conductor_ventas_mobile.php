<?php
// No cargar layout del admin, solo funciones básicas
session_start();
$GLOBALS['path'] = dirname(__DIR__);
require($GLOBALS['path'].'/sistema/clases/conexion.php');
require($GLOBALS['path'].'/sistema/clases/sql.php');

$token = isset($_GET['token']) ? $_GET['token'] : '';
$idVehiculo = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : 0;

function validarToken($token, $idVehiculo) {
    $rows = consultar(['token'=>$token], 'SELECT * FROM chofer_token WHERE token = :token AND activo = 1');
    if (empty($rows)) return [false, null];
    $row = $rows[0];
    if ($idVehiculo > 0 && intval($row['idVehiculo']) !== $idVehiculo) return [false, null];
    if (!empty($row['fechaExpiracion']) && strtotime($row['fechaExpiracion']) < time()) return [false, null];
    return [true, $row];
}

list($ok, $tk) = validarToken($token, $idVehiculo);
if (!$ok) {
    echo '<div style="max-width:640px;margin:20px auto;padding:20px;border:1px solid #ccc;border-radius:8px;">';
    echo '<h2>Link inválido o expirado</h2><p>Pedí un nuevo link al administrador.</p>';
    echo '</div>';
    exit;
}

$idVehiculo = intval($tk['idVehiculo']);
$idConductor = intval($tk['idUsuarioChofer'] ?? $tk['idUsuarioConductor']);

// Obtener datos del chofer
$choferData = consultar(['idUsuario'=>$idConductor], 'SELECT nombre FROM usuario WHERE idUsuario = :idUsuario');
$nombreChofer = !empty($choferData) ? $choferData[0]['nombre'] : 'Chofer';

// Obtener datos del vehículo
$vehiculoData = consultar(['idVehiculo'=>$idVehiculo], 'SELECT patente, descripcion FROM vehiculos WHERE idVehiculo = :idVehiculo');
$nombreVehiculo = !empty($vehiculoData) ? $vehiculoData[0]['patente'] : 'Vehículo';

// Registrar venta rápida por item (POST)
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vender_item'])) {
    $idStockVehiculo = intval($_POST['idStockVehiculo']);
    $idProducto = intval($_POST['idProducto']);
    $cantidad = floatval($_POST['cantidad']);
    $precio = floatval($_POST['precio']);
    $cliente = trim($_POST['cliente']);

    // Validaciones simples
    if ($idStockVehiculo < 1 || $idProducto < 1 || $cantidad <= 0 || $precio < 0) {
        $mensaje = 'Datos inválidos';
    } else {
        // Transacción de venta
        require($GLOBALS['path'].'/sistema/clases/conexion.php');
        try {
            $pdo->beginTransaction();
            // Crear venta
            $stmt = $pdo->prepare('INSERT INTO ventas_chofer (idVehiculo, idUsuarioChofer, cliente, total, nota, fecha) VALUES (:idVehiculo,:idUsuarioChofer,:cliente,:total,:nota,NOW())');
            $total = $cantidad * $precio;
            $stmt->execute(['idVehiculo'=>$idVehiculo,'idUsuarioChofer'=>$idConductor,'cliente'=>$cliente,'total'=>$total,'nota'=>'Venta móvil']);
            $idVenta = $pdo->lastInsertId();
            // Detalle
            $stmt = $pdo->prepare('INSERT INTO detalle_venta_chofer (idVentaConductor, idStockVehiculo, idProducto, cantidad, precio, subtotal) VALUES (:idVenta,:idStockVehiculo,:idProducto,:cantidad,:precio,:subtotal)');
            $stmt->execute(['idVenta'=>$idVenta,'idStockVehiculo'=>$idStockVehiculo,'idProducto'=>$idProducto,'cantidad'=>$cantidad,'precio'=>$precio,'subtotal'=>$total]);
            // Marcar stock como vendido
            $stmt = $pdo->prepare('UPDATE stock_vehiculo SET vendido = 1, fechaVenta = NOW() WHERE idStockVehiculo = :id');
            $stmt->execute(['id'=>$idStockVehiculo]);
            // Movimiento
            $stmt = $pdo->prepare('INSERT INTO movimientos_vehiculo (idVehiculo,idProducto,idProductoStock,tipo,cantidad,precio,idUsuario,fecha,nota,idVenta) VALUES (:idVehiculo,:idProducto,NULL,\'venta\',:cantidad,:precio,:idUsuario,NOW(),:nota,:idVenta)');
            $stmt->execute(['idVehiculo'=>$idVehiculo,'idProducto'=>$idProducto,'cantidad'=>$cantidad,'precio'=>$precio,'idUsuario'=>$idConductor,'nota'=>'Venta móvil','idVenta'=>$idVenta]);
            $pdo->commit();
            $mensaje = 'Venta registrada';
        } catch (Exception $e) {
            $pdo->rollBack();
            $mensaje = 'Error al registrar venta: ' . $e->getMessage();
        }
    }
}

// Cargar stock disponible
$stock = consultar(['idVehiculo'=>$idVehiculo], 'SELECT sv.*, p.nombre FROM stock_vehiculo sv INNER JOIN productos p ON p.idProducto = sv.idProducto WHERE sv.idVehiculo = :idVehiculo AND sv.vendido = 0 ORDER BY sv.idStockVehiculo DESC');
// Cargar clientes asignados
$clientes = consultar(['idVehiculo'=>$idVehiculo], 'SELECT c.* FROM vehiculo_cliente vc INNER JOIN clientes c ON c.idCliente = vc.idCliente WHERE vc.idVehiculo = :idVehiculo ORDER BY c.nombre ASC');
// Estadísticas del día
$hoy = date('Y-m-d');
$statsHoy = consultar(['idVehiculo'=>$idVehiculo,'fecha'=>$hoy.'%'], 'SELECT COUNT(*) as cantVentas, COALESCE(SUM(total),0) as totalVentas FROM ventas_chofer WHERE idVehiculo = :idVehiculo AND fecha LIKE :fecha');
$cantVentas = $statsHoy[0]['cantVentas'] ?? 0;
$totalVentas = $statsHoy[0]['totalVentas'] ?? 0;
$valorStockDisp = 0;
foreach ($stock as $it) { $valorStockDisp += $it['unidades'] * $it['precio']; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ventas Móvil - Chofer</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <style>
    * { box-sizing: border-box; }
    body { 
      margin: 0; 
      padding: 0; 
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      min-height: 100vh;
    }
    .container {
      max-width: 720px;
      margin: 0 auto;
      padding: 0;
    }
    .header {
      background: rgba(255,255,255,0.95);
      backdrop-filter: blur(10px);
      color: #333;
      padding: 20px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
      border-radius: 0 0 24px 24px;
      margin-bottom: 16px;
    }
    .header h2 {
      margin: 0 0 8px 0;
      font-size: 24px;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .header h2 i {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      font-size: 28px;
    }
    .token-info {
      font-size: 13px;
      color: #666;
      display: flex;
      align-items: center;
      gap: 6px;
      margin-top: 4px;
    }
    .token-info strong {
      color: #333;
      font-weight: 700;
    }
    .content {
      padding: 0 16px 16px;
    }
    .alert-success {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
      padding: 14px 16px;
      border-radius: 12px;
      margin-bottom: 16px;
      font-size: 14px;
      font-weight: 500;
      box-shadow: 0 4px 12px rgba(17,153,142,0.3);
      animation: slideIn 0.3s ease-out;
    }
    @keyframes slideIn {
      from { transform: translateY(-20px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }
    .stats-card {
      background: rgba(255,255,255,0.95);
      border-radius: 16px;
      padding: 16px;
      margin-bottom: 16px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }
    .stats-title {
      font-size: 13px;
      color: #666;
      margin-bottom: 12px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .stats-grid {
      display: flex;
      gap: 12px;
    }
    .stat-item {
      flex: 1;
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      border-radius: 12px;
      padding: 14px;
      text-align: center;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .stat-item:active {
      transform: scale(0.95);
    }
    .stat-value {
      font-size: 22px;
      font-weight: 700;
      margin-bottom: 4px;
    }
    .stat-label {
      font-size: 11px;
      color: #666;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .stat-item:nth-child(1) .stat-value { color: #4caf50; }
    .stat-item:nth-child(2) .stat-value { color: #2196f3; }
    .stat-item:nth-child(3) .stat-value { color: #ff9800; }
    .client-card {
      background: white;
      border-radius: 16px;
      padding: 16px;
      margin-bottom: 16px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }
    .client-item {
      padding: 12px;
      border-radius: 10px;
      margin-bottom: 8px;
      cursor: pointer;
      transition: all 0.2s;
      border: 2px solid transparent;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .client-item:hover {
      background: #f8f9fa;
      border-color: #667eea;
      transform: translateX(4px);
    }
    .client-item:active {
      transform: scale(0.98);
    }
    .client-name {
      font-weight: 600;
      font-size: 15px;
      color: #333;
      margin-bottom: 4px;
    }
    .client-address {
      font-size: 13px;
      color: #666;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .selected-client {
      background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
      border: 2px solid #4caf50;
      border-radius: 12px;
      padding: 14px;
      margin-bottom: 16px;
      animation: slideIn 0.3s ease-out;
    }
    .product-card {
      background: white;
      border-radius: 16px;
      padding: 16px;
      margin-bottom: 12px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.08);
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .product-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    }
    .product-name {
      font-weight: 700;
      font-size: 16px;
      color: #333;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .input-group {
      display: flex;
      gap: 10px;
      align-items: center;
      margin-bottom: 12px;
    }
    .input-wrapper {
      flex: 1;
    }
    .input-label {
      display: block;
      font-size: 11px;
      color: #666;
      margin-bottom: 6px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .form-input {
      width: 100%;
      padding: 12px;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      font-size: 15px;
      transition: border-color 0.2s;
      font-weight: 600;
    }
    .form-input:focus {
      outline: none;
      border-color: #667eea;
    }
    .btn-sell {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      border: none;
      color: white;
      padding: 14px 24px;
      border-radius: 12px;
      font-size: 15px;
      font-weight: 700;
      box-shadow: 0 4px 12px rgba(17,153,142,0.3);
      cursor: pointer;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-sell:active {
      transform: scale(0.95);
    }
    .btn-change {
      background: white;
      border: 2px solid #4caf50;
      color: #4caf50;
      padding: 8px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 10px;
      transition: all 0.2s;
    }
    .btn-change:active {
      transform: scale(0.95);
    }
    .empty-state {
      text-align: center;
      padding: 60px 20px;
      background: white;
      border-radius: 16px;
      border: 2px dashed #ddd;
      color: #999;
    }
    .empty-icon {
      font-size: 64px;
      margin-bottom: 16px;
      opacity: 0.5;
    }
    .footer {
      text-align: center;
      color: rgba(255,255,255,0.8);
      font-size: 12px;
      margin-top: 24px;
      padding: 16px;
    }
    .scroll-container {
      max-height: 240px;
      overflow-y: auto;
      margin-top: 12px;
    }
    .scroll-container::-webkit-scrollbar {
      width: 6px;
    }
    .scroll-container::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }
    .scroll-container::-webkit-scrollbar-thumb {
      background: #667eea;
      border-radius: 10px;
    }
    .map-container {
      width: 100%;
      height: 200px;
      border-radius: 12px;
      overflow: hidden;
      margin: 12px 0;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      border: 2px solid #4caf50;
    }
    .btn-navigate {
      background: linear-gradient(135deg, #1976d2 0%, #42a5f5 100%);
      border: none;
      color: white;
      padding: 12px 20px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin-top: 10px;
      box-shadow: 0 4px 12px rgba(25,118,210,0.3);
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-navigate:active {
      transform: scale(0.95);
      box-shadow: 0 2px 8px rgba(25,118,210,0.4);
    }
    .btn-navigate i {
      font-size: 16px;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2><i class="fas fa-truck"></i> <?=$nombreVehiculo?></h2>
    <div class="token-info"><i class="fas fa-user"></i> Chofer: <strong><?=$nombreChofer?></strong></div>
    <div class="token-info"><i class="fas fa-clock"></i> Token válido hasta: <?=date('d/m/Y H:i',strtotime($tk['fechaExpiracion']))?></div>
  </div>
  
  <div class="content">
    <?php if ($mensaje) { ?>
      <div class="alert-success">
        <strong>✓</strong> <?=$mensaje?>
      </div>
    <?php } ?>
    
    <!-- Resumen del día -->
    <div class="stats-card">
      <div class="stats-title"><i class="fas fa-chart-line"></i> Resumen del día</div>
      <div class="stats-grid">
        <div class="stat-item">
          <div class="stat-value">$<?=number_format($totalVentas,0,'.',',')?></div>
          <div class="stat-label">Vendido hoy</div>
        </div>
        <div class="stat-item">
          <div class="stat-value"><?=$cantVentas?></div>
          <div class="stat-label">Ventas</div>
        </div>
        <div class="stat-item">
          <div class="stat-value">$<?=number_format($valorStockDisp,0,'.',',')?></div>
          <div class="stat-label">Stock restante</div>
        </div>
      </div>
    </div>
    
    <!-- Lista de clientes -->
    <?php if (!empty($clientes)) { ?>
    <div class="client-card">
      <div class="stats-title"><i class="fas fa-users"></i> Clientes asignados (<?=count($clientes)?>)</div>
      <div class="scroll-container">
        <?php foreach ($clientes as $c) { ?>
          <div class="client-item">
            <div onclick="seleccionarCliente('<?=htmlspecialchars($c['nombre'], ENT_QUOTES)?>', '<?=htmlspecialchars($c['direccion'], ENT_QUOTES)?>')" style="flex:1;cursor:pointer;">
              <div class="client-name"><?=htmlspecialchars($c['nombre'])?></div>
              <div class="client-address"><i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($c['direccion'])?></div>
            </div>
            <button onclick="event.stopPropagation(); abrirGoogleMapsDirect('<?=htmlspecialchars($c['direccion'], ENT_QUOTES)?>');" style="background:#1976d2;border:none;color:white;padding:8px 12px;border-radius:8px;cursor:pointer;margin-left:8px;display:flex;align-items:center;gap:4px;font-size:12px;font-weight:600;">
              <i class="fas fa-directions"></i> IR
            </button>
          </div>
        <?php } ?>
      </div>
    </div>
    <?php } ?>
    
    <div id="clienteSeleccionado" class="selected-client" style="display:none;">
      <div style="font-size:12px;color:#2e7d32;margin-bottom:6px;font-weight:600;"><i class="fas fa-check-circle"></i> Cliente seleccionado</div>
      <div id="clienteNombre" style="font-weight:700;font-size:15px;color:#1b5e20;margin-bottom:4px;"></div>
      <div id="clienteDireccion" style="font-size:13px;color:#2e7d32;display:flex;align-items:center;gap:6px;margin-bottom:12px;"><i class="fas fa-map-marker-alt"></i> <span></span></div>
      
      <!-- Mapa interactivo -->
      <div id="mapContainer" class="map-container"></div>
      
      <!-- Botón para abrir Google Maps -->
      <button onclick="abrirGoogleMaps()" class="btn-navigate">
        <i class="fas fa-directions"></i> Navegar con Google Maps
      </button>
      
      <button onclick="limpiarCliente()" class="btn-change">
        <i class="fas fa-times"></i> Cambiar cliente
      </button>
    </div>
    
    <?php if (empty($stock)) { ?>
      <div class="empty-state">
        <div class="empty-icon">📦</div>
        <div style="font-size:17px;font-weight:600;color:#666;">No hay stock cargado</div>
        <div style="font-size:14px;margin-top:8px;">Contactá al administrador para cargar productos</div>
      </div>
    <?php } else { ?>
      <div style="font-size:13px;color:rgba(255,255,255,0.9);margin-bottom:12px;font-weight:600;padding:0 4px;"><i class="fas fa-box-open"></i> Stock disponible (<?=count($stock)?> productos)</div>
  <?php foreach ($stock as $item) { $subtotal = $item['unidades'] * $item['precio']; ?>
      <form method="post" class="product-card">
        <input type="hidden" name="vender_item" value="1" />
        <input type="hidden" name="idStockVehiculo" value="<?=$item['idStockVehiculo']?>" />
        <input type="hidden" name="idProducto" value="<?=$item['idProducto']?>" />
        <div class="product-name"><i class="fas fa-box"></i> <?=htmlspecialchars($item['nombre'])?></div>
        <div class="input-group">
          <div class="input-wrapper">
            <label class="input-label">Cantidad</label>
            <input type="number" name="cantidad" min="0.001" step="0.001" value="<?=$item['unidades']?>" class="form-input">
          </div>
          <div class="input-wrapper">
            <label class="input-label">Precio</label>
            <input type="number" name="precio" min="0" step="0.01" value="<?=$item['precio']?>" class="form-input">
          </div>
          <div class="input-wrapper" style="text-align:right;">
            <label class="input-label">Subtotal</label>
            <div style="font-weight:700;font-size:20px;color:#4caf50;margin-top:6px;">$<?=number_format($subtotal,0,'.',',')?></div>
          </div>
        </div>
        <input type="hidden" name="cliente" class="cliente-input" id="clienteTxt<?=$item['idStockVehiculo']?>">
        <button type="submit" class="btn-sell">
          <i class="fas fa-hand-holding-usd"></i> Vender
        </button>
      </form>
    <?php } ?>
    <?php } ?>
  </div>
  <div class="footer">
    <i class="fas fa-lock"></i> Link seguro para chofer
  </div>
</div>

<script>
var clienteActual = { nombre: '', direccion: '', lat: null, lng: null };
var mapa = null;
var marcador = null;

// Inicializar mapa
function inicializarMapa(lat, lng) {
  if (mapa) {
    mapa.remove();
  }
  
  mapa = L.map('mapContainer').setView([lat, lng], 15);
  
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(mapa);
  
  marcador = L.marker([lat, lng]).addTo(mapa)
    .bindPopup('<b>' + clienteActual.nombre + '</b><br>' + clienteActual.direccion)
    .openPopup();
}

// Geocodificar dirección usando API de Nominatim (OpenStreetMap)
function geocodificarDireccion(direccion, callback) {
  var url = 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(direccion + ', Argentina');
  
  fetch(url)
    .then(response => response.json())
    .then(data => {
      if (data && data.length > 0) {
        callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
      } else {
        // Coordenadas por defecto (centro de Argentina)
        callback(-34.6037, -58.3816);
      }
    })
    .catch(error => {
      console.error('Error geocodificando:', error);
      // Coordenadas por defecto
      callback(-34.6037, -58.3816);
    });
}

function seleccionarCliente(nombre, direccion) {
  clienteActual.nombre = nombre;
  clienteActual.direccion = direccion;
  
  document.getElementById('clienteNombre').textContent = nombre;
  document.getElementById('clienteDireccion').querySelector('span').textContent = direccion;
  document.getElementById('clienteSeleccionado').style.display = 'block';
  
  // Actualizar todos los inputs de cliente
  var inputs = document.querySelectorAll('.cliente-input');
  inputs.forEach(function(input) {
    input.value = nombre + ' (' + direccion + ')';
  });
  
  // Geocodificar y mostrar mapa
  geocodificarDireccion(direccion, function(lat, lng) {
    clienteActual.lat = lat;
    clienteActual.lng = lng;
    setTimeout(function() {
      inicializarMapa(lat, lng);
    }, 100);
  });
}

function limpiarCliente() {
  clienteActual = { nombre: '', direccion: '', lat: null, lng: null };
  document.getElementById('clienteSeleccionado').style.display = 'none';
  var inputs = document.querySelectorAll('.cliente-input');
  inputs.forEach(function(input) {
    input.value = '';
  });
  
  if (mapa) {
    mapa.remove();
    mapa = null;
  }
}

function abrirGoogleMaps() {
  if (clienteActual.direccion) {
    var url = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(clienteActual.direccion + ', Argentina');
    window.open(url, '_blank');
  }
}

function abrirGoogleMapsDirect(direccion) {
  var url = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(direccion + ', Argentina');
  window.open(url, '_blank');
}
</script>
</body>
</html>
