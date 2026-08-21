<?php include('includes.php');

require $_GLOBALS['path'] . '/sistema/clases/conexion.php';
require_once $_GLOBALS['path'] . '/sistema/clases/stockUbicaciones.php';

asegurarEstructuraStockUbicaciones();

if (!function_exists('stockGeneralEscape')) {
    function stockGeneralEscape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('stockGeneralMoney')) {
    function stockGeneralMoney($value)
    {
        return '$' . number_format((float)$value, 2, ',', '.');
    }
}

if (!function_exists('stockGeneralWeight')) {
    function stockGeneralWeight($value)
    {
        return number_format((float)$value, 3, ',', '.') . ' kg';
    }
}

if (!function_exists('stockGeneralDate')) {
    function stockGeneralDate($value)
    {
        if (empty($value)) {
            return 'Sin fecha';
        }

        $timestamp = strtotime((string)$value);
        if (!$timestamp) {
            return 'Sin fecha';
        }

        return date('d/m/Y H:i', $timestamp);
    }
}

$estadoFiltro = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
if (!in_array($estadoFiltro, ['todos', 'disponible', 'vendida'], true)) {
    $estadoFiltro = 'todos';
}

$idProductoFiltro = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
$idDepositoFiltro = isset($_GET['idDeposito']) ? (int)$_GET['idDeposito'] : 0;

$productos = consultarNodata("SELECT idProducto, nombre FROM productos WHERE activo = 1 ORDER BY nombre ASC");
if (!is_array($productos)) {
    $productos = [];
}

$depositos = consultarNodata("SELECT idUbicacion, nombre FROM stock_ubicaciones WHERE activo = 1 AND tipo = 'deposito' ORDER BY nombre ASC");
if (!is_array($depositos)) {
  $depositos = [];
}

if ($idDepositoFiltro > 0) {
  $depositoValido = false;
  foreach ($depositos as $depTmp) {
    if ((int)($depTmp['idUbicacion'] ?? 0) === $idDepositoFiltro) {
      $depositoValido = true;
      break;
    }
  }
  if (!$depositoValido) {
    $idDepositoFiltro = 0;
  }
}

$tablasDisponibles = [];
$tablas = consultarNodata("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('stock_ingresos_mercaderia', 'stock_salidas_mercaderia', 'stock_ubicaciones_piezas', 'stock_ubicaciones', 'ventas', 'proveedores', 'usuario', 'producto_precio_proveedor')");
if (is_array($tablas)) {
    foreach ($tablas as $tabla) {
        if (!empty($tabla['table_name'])) {
            $tablasDisponibles[$tabla['table_name']] = true;
        }
    }
}

$tieneIngresos = isset($tablasDisponibles['stock_ingresos_mercaderia']);
$tieneSalidas = isset($tablasDisponibles['stock_salidas_mercaderia']);
$tieneUbicaciones = isset($tablasDisponibles['stock_ubicaciones_piezas']) && isset($tablasDisponibles['stock_ubicaciones']);
$tieneVentas = isset($tablasDisponibles['ventas']);
$tieneProveedores = isset($tablasDisponibles['proveedores']);
$tieneUsuarios = isset($tablasDisponibles['usuario']);
$tienePreciosProveedor = isset($tablasDisponibles['producto_precio_proveedor']);

$stockDepositos = [];
$kgDepositos = 0.0;
$valorDepositos = 0.0;
$itemsDepositos = 0;

$paramsDepositos = [];
$whereDepositos = [
  "su.activo = 1",
  "su.tipo = 'deposito'",
];
if ($idDepositoFiltro > 0) {
  $whereDepositos[] = 'su.idUbicacion = :idDeposito';
  $paramsDepositos[':idDeposito'] = $idDepositoFiltro;
}
if ($idProductoFiltro > 0) {
  $whereDepositos[] = 'sup.idProducto = :idProductoDep';
  $paramsDepositos[':idProductoDep'] = $idProductoFiltro;
}

$sqlDepositos = "
  SELECT
    su.idUbicacion,
    su.nombre AS depositoNombre,
    sup.idProducto,
    p.nombre AS productoNombre,
    COALESCE(sup.cantidad, 0) AS cantidad,
    COALESCE(p.precioCosto, 0) AS costoBase,
    (
      SELECT sim.precioCosto
      FROM stock_ingresos_mercaderia sim
      WHERE sim.idUbicacion = su.idUbicacion
        AND sim.idProducto = sup.idProducto
        AND sim.precioCosto IS NOT NULL
        AND sim.precioCosto > 0
      ORDER BY sim.idIngresoStock DESC
      LIMIT 1
    ) AS costoUltIngreso
  FROM stock_ubicaciones_productos sup
  INNER JOIN stock_ubicaciones su ON su.idUbicacion = sup.idUbicacion
  INNER JOIN productos p ON p.idProducto = sup.idProducto
  WHERE " . implode(' AND ', $whereDepositos) . "
    AND COALESCE(sup.cantidad, 0) > 0
  ORDER BY su.nombre ASC, p.nombre ASC
";

try {
  $stmtDepositos = $pdo->prepare($sqlDepositos);
  $stmtDepositos->execute($paramsDepositos);
  $stockDepositos = $stmtDepositos->fetchAll(PDO::FETCH_ASSOC);
  if (!is_array($stockDepositos)) {
    $stockDepositos = [];
  }
} catch (Throwable $e) {
  $stockDepositos = [];
}

foreach ($stockDepositos as &$filaDeposito) {
  $cantidadDep = (float)($filaDeposito['cantidad'] ?? 0);
  $costoDep = (float)($filaDeposito['costoUltIngreso'] ?? 0);
  if ($costoDep <= 0) {
    $costoDep = (float)($filaDeposito['costoBase'] ?? 0);
  }
  $filaDeposito['costoUnitario'] = $costoDep;
  $filaDeposito['valorTotal'] = $cantidadDep * $costoDep;

  $kgDepositos += $cantidadDep;
  $valorDepositos += (float)$filaDeposito['valorTotal'];
  $itemsDepositos++;
}
unset($filaDeposito);

$select = [
    'ps.idProductoStock',
    'ps.idProducto',
    'ps.unidades',
    'ps.vendido',
    'ps.detalle AS detallePieza',
    'ps.fechaAlta AS fechaAltaPieza',
    'prod.nombre AS productoNombre',
    'COALESCE(prod.precioCosto, 0) AS costoBaseProducto',
];

$joins = [
    'INNER JOIN productos prod ON prod.idProducto = ps.idProducto',
];

if ($tieneUbicaciones) {
    $select[] = 'sup.estado AS estadoUbicacion';
    $select[] = 'sup.fechaAlta AS fechaUbicacion';
  if ($tieneIngresos) {
    $select[] = 'COALESCE(su.nombre, suIng.nombre) AS ubicacionNombre';
    $select[] = 'COALESCE(su.tipo, suIng.tipo) AS ubicacionTipo';
  } else {
    $select[] = 'su.nombre AS ubicacionNombre';
    $select[] = 'su.tipo AS ubicacionTipo';
  }
    $joins[] = 'LEFT JOIN stock_ubicaciones_piezas sup ON sup.idProductoStock = ps.idProductoStock';
    $joins[] = 'LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sup.idUbicacion';
} else {
    $select[] = 'NULL AS estadoUbicacion';
    $select[] = 'NULL AS fechaUbicacion';
    $select[] = 'NULL AS ubicacionNombre';
    $select[] = 'NULL AS ubicacionTipo';
}

if ($tieneIngresos) {
    $joins[] = "LEFT JOIN (
        SELECT sim1.*
        FROM stock_ingresos_mercaderia sim1
        INNER JOIN (
            SELECT idProductoStock, MAX(idIngresoStock) AS maxIdIngreso
            FROM stock_ingresos_mercaderia
            WHERE idProductoStock IS NOT NULL
            GROUP BY idProductoStock
        ) sim2 ON sim2.maxIdIngreso = sim1.idIngresoStock
    ) ing ON ing.idProductoStock = ps.idProductoStock";
    $select[] = 'ing.idIngresoStock';
    $select[] = 'ing.idProveedor AS idProveedorIngreso';
    $select[] = 'ing.fechaAlta AS fechaIngreso';
    $select[] = 'COALESCE(ing.precioCosto, 0) AS costoIngreso';
    $select[] = 'ing.detalle AS detalleIngreso';
    $select[] = 'ing.fuente_sistema AS fuenteIngreso';

    if ($tieneUbicaciones) {
      $joins[] = 'LEFT JOIN stock_ubicaciones suIng ON suIng.idUbicacion = ing.idUbicacion';
    }

    if ($tieneProveedores) {
        $joins[] = 'LEFT JOIN proveedores prov ON prov.idProveedor = ing.idProveedor';
        $select[] = 'prov.nombre AS proveedorNombre';
    } else {
        $select[] = 'NULL AS proveedorNombre';
    }

    if ($tienePreciosProveedor) {
      $joins[] = 'LEFT JOIN producto_precio_proveedor ppp ON ppp.idProducto = ps.idProducto AND ppp.idProveedor = ing.idProveedor';
      $select[] = 'COALESCE(ppp.precio, 0) AS costoProveedorProducto';
    } else {
      $select[] = '0 AS costoProveedorProducto';
    }

    if ($tieneUsuarios) {
        $joins[] = 'LEFT JOIN usuario uing ON uing.idUsuario = ing.idUsuario';
        $select[] = 'uing.nombre AS usuarioIngreso';
    } else {
        $select[] = 'NULL AS usuarioIngreso';
    }
} else {
    $select[] = 'NULL AS idIngresoStock';
  $select[] = 'NULL AS idProveedorIngreso';
    $select[] = 'NULL AS fechaIngreso';
    $select[] = '0 AS costoIngreso';
    $select[] = 'NULL AS detalleIngreso';
    $select[] = 'NULL AS fuenteIngreso';
    $select[] = 'NULL AS proveedorNombre';
  $select[] = '0 AS costoProveedorProducto';
    $select[] = 'NULL AS usuarioIngreso';
}

if ($tieneSalidas) {
    $joins[] = "LEFT JOIN (
        SELECT ss1.*
        FROM stock_salidas_mercaderia ss1
        INNER JOIN (
            SELECT idProductoStock, MAX(idSalidaStock) AS maxIdSalida
            FROM stock_salidas_mercaderia
            WHERE idProductoStock IS NOT NULL
            GROUP BY idProductoStock
        ) ss2 ON ss2.maxIdSalida = ss1.idSalidaStock
    ) sal ON sal.idProductoStock = ps.idProductoStock";
    $select[] = 'sal.idSalidaStock';
    $select[] = 'sal.idVenta';
    $select[] = 'sal.fechaAlta AS fechaSalida';
    $select[] = 'COALESCE(sal.costoUnitario, 0) AS costoSalidaUnitario';
    $select[] = 'COALESCE(sal.costoTotal, 0) AS costoSalidaTotal';
    $select[] = 'COALESCE(sal.precioVenta, 0) AS precioVentaUnitario';
    $select[] = 'sal.detalle AS detalleSalida';

    if ($tieneVentas) {
        $joins[] = 'LEFT JOIN ventas v ON v.idVenta = sal.idVenta';
        $select[] = 'v.codVenta';
    } else {
        $select[] = 'NULL AS codVenta';
    }

    if ($tieneUsuarios) {
        $joins[] = 'LEFT JOIN usuario usal ON usal.idUsuario = sal.idUsuario';
        $select[] = 'usal.nombre AS usuarioSalida';
    } else {
        $select[] = 'NULL AS usuarioSalida';
    }
} else {
    $select[] = 'NULL AS idSalidaStock';
    $select[] = 'NULL AS idVenta';
    $select[] = 'NULL AS fechaSalida';
    $select[] = '0 AS costoSalidaUnitario';
    $select[] = '0 AS costoSalidaTotal';
    $select[] = '0 AS precioVentaUnitario';
    $select[] = 'NULL AS detalleSalida';
    $select[] = 'NULL AS codVenta';
    $select[] = 'NULL AS usuarioSalida';
}

$sql = "SELECT\n    " . implode(",\n    ", $select) . "\nFROM producto_stock ps\n" . implode("\n", $joins);

$where = [];
$params = [];
if ($idProductoFiltro > 0) {
    $where[] = 'ps.idProducto = :idProducto';
    $params[':idProducto'] = $idProductoFiltro;
}
if ($estadoFiltro === 'disponible') {
    $where[] = 'ps.vendido = 0';
}
if ($estadoFiltro === 'vendida') {
    $where[] = 'ps.vendido = 1';
}
if ($idDepositoFiltro > 0 && $tieneUbicaciones) {
    $where[] = 'sup.idUbicacion = :idDepositoPieza';
    $params[':idDepositoPieza'] = $idDepositoFiltro;
}
if (!empty($where)) {
    $sql .= "\nWHERE " . implode(' AND ', $where);
}
$sql .= "\nORDER BY ps.idProductoStock DESC";

$stmtStock = $pdo->prepare($sql);
$stmtStock->execute($params);
$stockBruto = $stmtStock->fetchAll(PDO::FETCH_ASSOC);
if (!is_array($stockBruto)) {
    $stockBruto = [];
}

$stockGeneral = [];
$totalPiezas = 0;
$totalKg = 0.0;
$cantDisponibles = 0;
$cantVendidas = 0;
$kgDisponibles = 0.0;
$kgVendidas = 0.0;
$valorDisponible = 0.0;
$totalFacturado = 0.0;
$productosConPiezas = [];
$sinUbicacion = 0;
$sinSalida = 0;
$sinCosto = 0;

foreach ($stockBruto as $pieza) {
    $peso = (float)($pieza['unidades'] ?? 0);
    $vendida = isset($pieza['vendido']) ? (int)$pieza['vendido'] === 1 : false;
    $costoIngreso = (float)($pieza['costoIngreso'] ?? 0);
    $costoProveedorProducto = (float)($pieza['costoProveedorProducto'] ?? 0);
    $costoSalidaUnitario = (float)($pieza['costoSalidaUnitario'] ?? 0);
    $costoBase = (float)($pieza['costoBaseProducto'] ?? 0);
    $precioVentaUnitario = (float)($pieza['precioVentaUnitario'] ?? 0);

    $costoUnitario = 0.0;
    if ($costoIngreso > 0) {
        $costoUnitario = $costoIngreso;
    } elseif ($costoProveedorProducto > 0) {
      $costoUnitario = $costoProveedorProducto;
    } elseif ($costoBase > 0) {
        $costoUnitario = $costoBase;
    } elseif ($costoSalidaUnitario > 0) {
      $costoUnitario = $costoSalidaUnitario;
    }

    $costoTotal = $costoUnitario > 0 ? ($peso * $costoUnitario) : 0.0;
    $costoSalidaTotal = (float)($pieza['costoSalidaTotal'] ?? 0);
    if ($costoSalidaTotal > 0) {
        $costoTotal = $costoSalidaTotal;
    }

    $ventaTotal = $precioVentaUnitario > 0 ? ($peso * $precioVentaUnitario) : 0.0;
    $ubicacionNombre = trim((string)($pieza['ubicacionNombre'] ?? ''));
    $ubicacionTipo = trim((string)($pieza['ubicacionTipo'] ?? ''));
    $proveedorNombre = trim((string)($pieza['proveedorNombre'] ?? ''));
    $idProveedorIngreso = isset($pieza['idProveedorIngreso']) ? (int)$pieza['idProveedorIngreso'] : 0;
    $fuenteIngreso = trim((string)($pieza['fuenteIngreso'] ?? ''));
    $usuarioIngreso = trim((string)($pieza['usuarioIngreso'] ?? ''));
    $usuarioSalida = trim((string)($pieza['usuarioSalida'] ?? ''));
    $codVenta = trim((string)($pieza['codVenta'] ?? ''));
    $idVenta = isset($pieza['idVenta']) ? (int)$pieza['idVenta'] : 0;

    $estadoTexto = $vendida ? 'Vendida' : 'Disponible';
    $estadoClase = $vendida ? 'badge-secondary' : 'badge-success';
    if (!$vendida && $ubicacionNombre === '') {
        $estadoTexto = 'Disponible sin ubicacion';
        $estadoClase = 'badge-warning';
        $sinUbicacion++;
    }
    if ($vendida && $idVenta <= 0) {
        $estadoTexto = 'Vendida sin salida';
        $estadoClase = 'badge-warning';
        $sinSalida++;
    }
    if ($costoUnitario <= 0) {
        $sinCosto++;
    }

    $ubicacionTexto = 'Sin ubicacion registrada';
    if ($ubicacionNombre !== '') {
        $ubicacionTexto = ($ubicacionTipo !== '' ? ucfirst($ubicacionTipo) . ' - ' : '') . $ubicacionNombre;
    }

    $origenPartes = [];
    if ($proveedorNombre !== '') {
        $origenPartes[] = $proveedorNombre;
    }
    if ($fuenteIngreso !== '') {
        $origenPartes[] = ucfirst($fuenteIngreso);
    }
    if ($usuarioIngreso !== '') {
        $origenPartes[] = 'Carga: ' . $usuarioIngreso;
    }
    $origenTexto = !empty($origenPartes) ? implode(' | ', $origenPartes) : 'Sin origen registrado';

    $salidaPartes = [];
    if ($idVenta > 0) {
        $salidaPartes[] = 'Venta #' . ($codVenta !== '' ? $codVenta : $idVenta);
    }
    if (!empty($pieza['fechaSalida'])) {
        $salidaPartes[] = stockGeneralDate($pieza['fechaSalida']);
    }
    if ($usuarioSalida !== '') {
        $salidaPartes[] = 'Vendedor: ' . $usuarioSalida;
    }
    $salidaTexto = !empty($salidaPartes) ? implode(' | ', $salidaPartes) : ($vendida ? 'Sin salida registrada' : 'Aun en stock');

    $stockGeneral[] = [
        'idProductoStock' => (int)$pieza['idProductoStock'],
        'idProducto' => (int)$pieza['idProducto'],
        'productoNombre' => trim((string)($pieza['productoNombre'] ?? 'Sin producto')),
        'peso' => $peso,
        'vendida' => $vendida,
        'ubicacionTexto' => $ubicacionTexto,
        'fechaIngreso' => !empty($pieza['fechaIngreso']) ? (string)$pieza['fechaIngreso'] : (string)($pieza['fechaAltaPieza'] ?? ''),
        'detalleIngreso' => trim((string)($pieza['detalleIngreso'] ?? '')),
        'origenTexto' => $origenTexto,
        'proveedorNombre' => $proveedorNombre,
        'idProveedorIngreso' => $idProveedorIngreso,
        'costoUnitario' => $costoUnitario,
        'costoTotal' => $costoTotal,
        'precioVentaUnitario' => $precioVentaUnitario,
        'ventaTotal' => $ventaTotal,
        'salidaTexto' => $salidaTexto,
        'detalleSalida' => trim((string)($pieza['detalleSalida'] ?? '')),
        'estadoTexto' => $estadoTexto,
        'estadoClase' => $estadoClase,
        'idVenta' => $idVenta,
        'codVenta' => $codVenta,
    ];

    $totalPiezas++;
    $totalKg += $peso;
    $productosConPiezas[(int)$pieza['idProducto']] = true;

    if ($vendida) {
        $cantVendidas++;
        $kgVendidas += $peso;
        $totalFacturado += $ventaTotal;
    } else {
        $cantDisponibles++;
        $kgDisponibles += $peso;
        $valorDisponible += $costoTotal;
    }
}

$cantProductos = count($productosConPiezas);
$pendientesTrazabilidad = $sinUbicacion + $sinSalida + $sinCosto;
$hayHistoricoPiezas = count($stockGeneral) > 0;
$hayStockDepositos = count($stockDepositos) > 0;

$productosEnDepositos = [];
foreach ($stockDepositos as $filaDepTmp) {
    $productosEnDepositos[(int)($filaDepTmp['idProducto'] ?? 0)] = true;
}
unset($productosEnDepositos[0]);
$cantProductosDepositos = count($productosEnDepositos);

$kpiPrincipalCantidad = $hayHistoricoPiezas ? $totalPiezas : $itemsDepositos;
$kpiPrincipalLabel = $hayHistoricoPiezas ? 'Piezas historicas' : 'Items en deposito';
$kpiKg = $hayHistoricoPiezas ? $kgDisponibles : $kgDepositos;
$kpiKgLabel = $hayHistoricoPiezas ? 'Kg disponibles (piezas)' : 'Kg en depositos';
$kpiValor = $hayHistoricoPiezas ? $valorDisponible : $valorDepositos;
$kpiValorLabel = $hayHistoricoPiezas ? 'Valorizado disponible a costo' : 'Valorizado en depositos';
$cantProductosMostrar = $hayHistoricoPiezas ? $cantProductos : $cantProductosDepositos;
?>
<link rel="stylesheet" href="plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">

<style>
.stock-general-kpi .inner h3 {
  font-size: 2rem;
}
.stock-general-kpi .inner p {
  margin-bottom: 0;
}
.stock-general-chip {
  display: inline-flex;
  align-items: center;
  padding: .4rem .7rem;
  margin-right: .5rem;
  margin-bottom: .5rem;
  border-radius: 999px;
  background: #f4f6f9;
  color: #495057;
  font-size: .85rem;
  font-weight: 600;
}
.stock-general-chip i {
  margin-right: .4rem;
}
.stock-general-meta {
  color: #6c757d;
  font-size: .85rem;
}
.stock-general-detail {
  display: block;
  color: #6c757d;
  font-size: .82rem;
  margin-top: .2rem;
}
.stock-general-money {
  white-space: nowrap;
  font-weight: 600;
}
.stock-general-actions .btn {
  margin: 0 .15rem .15rem 0;
}
.stock-general-alert {
  border-left: 4px solid #f0ad4e;
}
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-warehouse mr-2"></i>Stock general</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="stock">Stock</a></li>
            <li class="breadcrumb-item active">Stock general</li>
          </ol>
        </div>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center">
        <div class="mb-2">
          <?php if ($hayHistoricoPiezas): ?>
            <span class="stock-general-chip"><i class="fas fa-history"></i><?=$totalPiezas?> piezas historicas</span>
            <span class="stock-general-chip"><i class="fas fa-check-circle"></i><?=$cantDisponibles?> disponibles</span>
            <span class="stock-general-chip"><i class="fas fa-receipt"></i><?=$cantVendidas?> vendidas</span>
          <?php else: ?>
            <span class="stock-general-chip"><i class="fas fa-warehouse"></i><?=$itemsDepositos?> items en deposito</span>
            <span class="stock-general-chip"><i class="fas fa-weight"></i><?=number_format($kgDepositos, 2, ',', '.')?> kg</span>
            <span class="stock-general-chip"><i class="fas fa-cubes"></i><?=$cantProductosDepositos?> productos</span>
          <?php endif; ?>
        </div>
        <div class="mb-2">
          <a href="stock" class="btn btn-outline-secondary btn-sm mr-2"><i class="fas fa-arrow-left mr-1"></i>Panel stock</a>
          <a href="stock_movimientos_reporte" class="btn btn-info btn-sm mr-2"><i class="fas fa-balance-scale mr-1"></i>Entradas/Salidas</a>
          <a href="productos" class="btn btn-primary btn-sm"><i class="fas fa-box-open mr-1"></i>Productos</a>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-info stock-general-kpi">
            <div class="inner">
              <h3><?=$kpiPrincipalCantidad?></h3>
              <p><?=$kpiPrincipalLabel?></p>
            </div>
            <div class="icon"><i class="fas fa-boxes"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-success stock-general-kpi">
            <div class="inner">
              <h3><?=number_format($kpiKg, 2, ',', '.')?></h3>
              <p><?=$kpiKgLabel?></p>
            </div>
            <div class="icon"><i class="fas fa-weight"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-primary stock-general-kpi">
            <div class="inner">
              <h3><?=stockGeneralMoney($kpiValor)?></h3>
              <p><?=$kpiValorLabel?></p>
            </div>
            <div class="icon"><i class="fas fa-coins"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-secondary stock-general-kpi">
            <div class="inner">
              <h3><?=stockGeneralMoney($totalFacturado)?></h3>
              <p>Facturado en piezas vendidas</p>
            </div>
            <div class="icon"><i class="fas fa-cash-register"></i></div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-12">
          <div class="card card-outline card-primary mb-0">
            <div class="card-body py-3">
              <div class="row align-items-center">
                <div class="col-lg-9 mb-2 mb-lg-0">
                  <span class="stock-general-chip"><i class="fas fa-cubes"></i><?=$cantProductosMostrar?> productos con stock</span>
                  <span class="stock-general-chip"><i class="fas fa-hourglass-half"></i><?=number_format($hayHistoricoPiezas ? $totalKg : $kgDepositos, 2, ',', '.')?> kg operativos</span>
                  <?php if ($hayHistoricoPiezas): ?>
                    <span class="stock-general-chip"><i class="fas fa-truck-loading"></i><?=number_format($kgVendidas, 2, ',', '.')?> kg vendidos</span>
                  <?php endif; ?>
                </div>
                <div class="col-lg-3 text-lg-right">
                  <button type="button" class="btn btn-success btn-sm" onclick="window.print()">
                    <i class="fas fa-print mr-1"></i>Imprimir
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php if ($pendientesTrazabilidad > 0): ?>
        <div class="alert alert-warning stock-general-alert">
          <strong>Trazabilidad pendiente:</strong>
          <?=$pendientesTrazabilidad?> registros necesitan revision.
          <?php if ($sinUbicacion > 0): ?>
            <span class="ml-2">Disponibles sin ubicacion: <?=$sinUbicacion?></span>
          <?php endif; ?>
          <?php if ($sinSalida > 0): ?>
            <span class="ml-2">Vendidas sin salida: <?=$sinSalida?></span>
          <?php endif; ?>
          <?php if ($sinCosto > 0): ?>
            <span class="ml-2">Sin costo resuelto: <?=$sinCosto?></span>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!$hayHistoricoPiezas && $hayStockDepositos): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i>
          El stock operativo está cargado por depósito. Abajo ves el detalle actual; el histórico por pieza solo aparece cuando se registran etiquetas individuales.
        </div>
      <?php endif; ?>

      <div class="card card-outline card-secondary mb-3">
        <div class="card-body py-3">
          <form method="get" class="row">
            <div class="col-md-4">
              <label>Producto</label>
              <select name="idProducto" class="form-control">
                <option value="0">Todos los productos</option>
                <?php foreach ($productos as $producto): ?>
                  <option value="<?=intval($producto['idProducto'])?>" <?= $idProductoFiltro === (int)$producto['idProducto'] ? 'selected' : '' ?>>
                    <?=stockGeneralEscape($producto['nombre'])?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label>Depósito</label>
              <select name="idDeposito" class="form-control">
                <option value="0">Todos los depósitos</option>
                <?php foreach ($depositos as $dep): ?>
                  <option value="<?=intval($dep['idUbicacion'])?>" <?= $idDepositoFiltro === (int)$dep['idUbicacion'] ? 'selected' : '' ?>>
                    <?=stockGeneralEscape($dep['nombre'])?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label>Estado piezas</label>
              <select name="estado" class="form-control">
                <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                <option value="disponible" <?= $estadoFiltro === 'disponible' ? 'selected' : '' ?>>Disponibles</option>
                <option value="vendida" <?= $estadoFiltro === 'vendida' ? 'selected' : '' ?>>Vendidas</option>
              </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary mr-2"><i class="fas fa-filter mr-1"></i>Filtrar</button>
              <a href="stock_general" class="btn btn-outline-secondary"><i class="fas fa-undo mr-1"></i>Limpiar</a>
            </div>
          </form>
        </div>
      </div>

      <div class="card card-info card-outline mb-3">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-warehouse mr-2"></i>Stock actual por depósito</h3>
        </div>
        <div class="card-body p-0">
          <div class="px-3 py-2 bg-light border-bottom">
            <span class="stock-general-chip"><i class="fas fa-weight"></i><?=number_format($kgDepositos, 3, ',', '.')?> kg en depósitos</span>
            <span class="stock-general-chip"><i class="fas fa-coins"></i><?=stockGeneralMoney($valorDepositos)?> valorizado</span>
            <span class="stock-general-chip"><i class="fas fa-cubes"></i><?=$itemsDepositos?> items con stock</span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Depósito</th>
                  <th>Producto</th>
                  <th class="text-right">Stock (kg)</th>
                  <th class="text-right">Costo unitario</th>
                  <th class="text-right">Valor total</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($stockDepositos)): ?>
                  <tr>
                    <td colspan="5" class="text-center text-muted py-3">No hay stock registrado en depósitos para el filtro actual.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($stockDepositos as $filaDep): ?>
                    <tr>
                      <td><?=stockGeneralEscape($filaDep['depositoNombre'])?></td>
                      <td><?=stockGeneralEscape($filaDep['productoNombre'])?></td>
                      <td class="text-right"><?=number_format((float)$filaDep['cantidad'], 3, ',', '.')?></td>
                      <td class="text-right">
                        <?= (float)($filaDep['costoUnitario'] ?? 0) > 0 ? stockGeneralMoney($filaDep['costoUnitario']) : '<span class="text-muted">Sin costo</span>' ?>
                      </td>
                      <td class="text-right stock-general-money"><?=stockGeneralMoney($filaDep['valorTotal'] ?? 0)?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list mr-2"></i>Historico de piezas</h3>
          <div class="card-tools text-muted" style="font-size:12px;">
            Trazabilidad por etiqueta individual
          </div>
        </div>
        <div class="card-body">
          <?php if (!$hayHistoricoPiezas): ?>
            <div class="alert alert-light border mb-0">
              No hay piezas individuales registradas para el filtro actual.
              <?php if ($hayStockDepositos): ?>
                El stock disponible se controla por depósito en la tabla anterior.
              <?php endif; ?>
            </div>
          <?php else: ?>
          <div class="table-responsive">
            <table id="stockGeneralTable" class="table table-sm table-bordered table-hover table-striped">
              <thead class="bg-dark">
                <tr>
                  <th style="width: 90px;">Pieza</th>
                  <th>Producto</th>
                  <th style="width: 110px;">Peso</th>
                  <th style="width: 220px;">Ubicacion</th>
                  <th style="width: 240px;">Ingreso</th>
                  <th style="width: 170px;">Costo</th>
                  <th style="width: 220px;">Salida / Venta</th>
                  <th style="width: 150px;">Estado</th>
                  <th style="width: 160px;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($stockGeneral as $pieza): ?>
                  <tr>
                    <td class="text-center" data-order="<?=$pieza['idProductoStock']?>">
                      <span class="badge badge-primary">#<?=$pieza['idProductoStock']?></span>
                    </td>
                    <td>
                      <strong><?=stockGeneralEscape($pieza['productoNombre'])?></strong>
                      <span class="stock-general-detail">Producto #<?=$pieza['idProducto']?></span>
                    </td>
                    <td class="text-center stock-general-money" data-order="<?=number_format($pieza['peso'], 3, '.', '')?>">
                      <?=stockGeneralWeight($pieza['peso'])?>
                    </td>
                    <td>
                      <?=stockGeneralEscape($pieza['ubicacionTexto'])?>
                    </td>
                    <td data-order="<?=stockGeneralEscape($pieza['fechaIngreso'])?>">
                      <strong><?=stockGeneralEscape(stockGeneralDate($pieza['fechaIngreso']))?></strong>
                      <span class="stock-general-detail">
                        <?= $pieza['proveedorNombre'] !== '' ? stockGeneralEscape('Proveedor: ' . $pieza['proveedorNombre']) : 'Proveedor: sin proveedor' ?>
                      </span>
                      <span class="stock-general-detail"><?=stockGeneralEscape($pieza['origenTexto'])?></span>
                      <?php if ($pieza['detalleIngreso'] !== ''): ?>
                        <span class="stock-general-detail"><?=stockGeneralEscape($pieza['detalleIngreso'])?></span>
                      <?php endif; ?>
                    </td>
                    <td class="text-right" data-order="<?=number_format($pieza['costoTotal'], 2, '.', '')?>">
                      <div class="stock-general-money"><?=stockGeneralMoney($pieza['costoTotal'])?></div>
                      <span class="stock-general-detail">
                        <?= $pieza['costoUnitario'] > 0 ? stockGeneralEscape(stockGeneralMoney($pieza['costoUnitario']) . ' / kg') : 'Sin costo registrado' ?>
                      </span>
                    </td>
                    <td data-order="<?= $pieza['idVenta'] > 0 ? $pieza['idVenta'] : 0 ?>">
                      <strong><?=stockGeneralEscape($pieza['salidaTexto'])?></strong>
                      <?php if ($pieza['vendida']): ?>
                        <span class="stock-general-detail">
                          <?= $pieza['ventaTotal'] > 0 ? stockGeneralEscape(stockGeneralMoney($pieza['ventaTotal'])) : 'Sin importe de venta' ?>
                        </span>
                      <?php endif; ?>
                      <?php if ($pieza['detalleSalida'] !== ''): ?>
                        <span class="stock-general-detail"><?=stockGeneralEscape($pieza['detalleSalida'])?></span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <span class="badge <?=$pieza['estadoClase']?>"><?=stockGeneralEscape($pieza['estadoTexto'])?></span>
                    </td>
                    <td class="text-center stock-general-actions">
                      <a class="btn btn-sm btn-outline-primary" href="producto?idProducto=<?=$pieza['idProducto']?>" title="Ver producto">
                        <i class="fas fa-box-open"></i>
                      </a>
                      <?php if (!$pieza['vendida']): ?>
                        <a class="btn btn-sm btn-success" href="ctrl/ctrl_impresion_stock?marcarNoImpreso=<?=$pieza['idProductoStock']?>" target="_blank" title="Imprimir etiqueta">
                          <i class="fas fa-print"></i>
                        </a>
                      <?php endif; ?>
                      <?php if ($pieza['idVenta'] > 0): ?>
                        <a class="btn btn-sm btn-info" href="venta?idVenta=<?=$pieza['idVenta']?>" title="Ver venta">
                          <i class="fas fa-receipt"></i>
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<?php if ($hayHistoricoPiezas): ?>
<script>
$(function () {
  $('#stockGeneralTable').DataTable({
    pagingType: 'numbers',
    paging: true,
    searching: true,
    ordering: true,
    info: true,
    stateSave: true,
    pageLength: 50,
    lengthMenu: [[50, 100, -1], [50, 100, 'Todos']],
    order: [[0, 'desc']],
    language: {
      info: 'Mostrando _START_ a _END_ de _TOTAL_ piezas',
      infoEmpty: 'No hay piezas para mostrar',
      infoFiltered: '(filtrado de _MAX_ total)',
      lengthMenu: 'Mostrar _MENU_ piezas por pagina',
      zeroRecords: 'No se encontraron resultados',
      search: 'Buscar:',
      paginate: {
        first: 'Primero',
        last: 'Ultimo',
        next: 'Siguiente',
        previous: 'Anterior'
      }
    }
  });
});
</script>
<?php endif; ?>