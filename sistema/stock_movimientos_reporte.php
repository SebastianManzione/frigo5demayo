<?php include('includes.php'); ?>
<?php
require $_GLOBALS['path'] . '/sistema/clases/conexion.php';
require_once $_GLOBALS['path'] . '/sistema/clases/stockUbicaciones.php';
asegurarEstructuraStockUbicaciones();

$hoy = date('Y-m-d');
$hace90 = date('Y-m-d', strtotime('-90 days'));

$rango = isset($_GET['rango']) ? strtolower(trim((string)$_GET['rango'])) : '90d';
if (!in_array($rango, ['hoy', '7d', '30d', '90d', 'mes', 'todo', 'custom'], true)) {
  $rango = '90d';
}

if ($rango === 'hoy') {
  $desdeDefault = $hoy;
  $hastaDefault = $hoy;
} elseif ($rango === '7d') {
  $desdeDefault = date('Y-m-d', strtotime('-7 days'));
  $hastaDefault = $hoy;
} elseif ($rango === '30d') {
  $desdeDefault = date('Y-m-d', strtotime('-30 days'));
  $hastaDefault = $hoy;
} elseif ($rango === 'mes') {
  $desdeDefault = date('Y-m-01');
  $hastaDefault = $hoy;
} elseif ($rango === 'todo') {
  $desdeDefault = '2000-01-01';
  $hastaDefault = $hoy;
} else {
  $desdeDefault = $hace90;
  $hastaDefault = $hoy;
}

$desde = isset($_GET['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde']) ? $_GET['desde'] : $desdeDefault;
$hasta = isset($_GET['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta']) ? $_GET['hasta'] : $hastaDefault;
if ($desde > $hasta) {
  $tmpFecha = $desde;
  $desde = $hasta;
  $hasta = $tmpFecha;
}
$tipo = $_GET['tipo'] ?? 'todos';
if (!in_array($tipo, ['todos', 'entrada', 'salida'], true)) {
    $tipo = 'todos';
}
$idProductoFiltro = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
$idUbicacionFiltro = isset($_GET['idUbicacion']) ? (int)$_GET['idUbicacion'] : 0;

$productos = consultarNodata("SELECT idProducto, nombre FROM productos WHERE activo = 1 ORDER BY nombre ASC");
if (!is_array($productos)) $productos = [];

$ubicaciones = consultarNodata("SELECT idUbicacion, tipo, nombre FROM stock_ubicaciones WHERE activo = 1 ORDER BY FIELD(tipo, 'deposito', 'sucursal'), nombre ASC");
if (!is_array($ubicaciones)) $ubicaciones = [];

$tablas = consultarNodata("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('stock_ingresos_mercaderia', 'stock_salidas_mercaderia')");
$tablaIngresosExiste = false;
$tablaSalidasExiste = false;
$tablaVentasExiste = false;
$tablaVentaDetalleExiste = false;
if (is_array($tablas)) {
    foreach ($tablas as $t) {
        if (($t['table_name'] ?? '') === 'stock_ingresos_mercaderia') $tablaIngresosExiste = true;
        if (($t['table_name'] ?? '') === 'stock_salidas_mercaderia') $tablaSalidasExiste = true;
    }
}

$tablasLegacy = consultarNodata("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('ventas', 'venta_detalle')");
if (is_array($tablasLegacy)) {
  foreach ($tablasLegacy as $tl) {
    if (($tl['table_name'] ?? '') === 'ventas') $tablaVentasExiste = true;
    if (($tl['table_name'] ?? '') === 'venta_detalle') $tablaVentaDetalleExiste = true;
  }
}

$colVentaDetalle = consultarNodata("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'venta_detalle'");
$colsVD = [];
if (is_array($colVentaDetalle)) {
  foreach ($colVentaDetalle as $cVD) {
    $nomCol = (string)($cVD['column_name'] ?? '');
    if ($nomCol !== '') {
      $colsVD[$nomCol] = true;
    }
  }
}
$vdTieneCostoUnitario = isset($colsVD['costoUnitario']);
$vdTieneCostoTotal = isset($colsVD['costoTotal']);

$usoFallbackSalidasLegacy = false;

$movimientos = [];
$cantidadSalidas = 0;

if ($tablaIngresosExiste && $tipo !== 'salida') {
    $sqlIngresos = "SELECT
            'entrada' AS tipo_mov,
            sim.idIngresoStock AS id_mov,
            sim.fechaAlta,
            sim.idProducto,
            prod.nombre AS producto,
            sim.cantidad,
            COALESCE(sim.precioCosto, 0) AS costo_unitario,
            COALESCE(sim.precioCosto, 0) * sim.cantidad AS costo_total,
            NULL AS precio_venta_unit,
            NULL AS total_venta,
            NULL AS margen,
            su.nombre AS ubicacion,
            su.tipo AS tipo_ubicacion,
            COALESCE(prov.nombre, '—') AS proveedor,
            COALESCE(u.nombre, 'Sistema') AS usuario,
            sim.detalle,
            sim.fuente_sistema,
            NULL AS idVenta
        FROM stock_ingresos_mercaderia sim
        INNER JOIN productos prod ON prod.idProducto = sim.idProducto
        LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
        LEFT JOIN proveedores prov ON prov.idProveedor = sim.idProveedor
        LEFT JOIN usuario u ON u.idUsuario = sim.idUsuario
        WHERE DATE(sim.fechaAlta) BETWEEN :desde AND :hasta";

    $paramsIngresos = [':desde' => $desde, ':hasta' => $hasta];
    if ($idProductoFiltro > 0) {
        $sqlIngresos .= " AND sim.idProducto = :idProducto";
        $paramsIngresos[':idProducto'] = $idProductoFiltro;
    }
    if ($idUbicacionFiltro > 0) {
      $sqlIngresos .= " AND sim.idUbicacion = :idUbicacion";
      $paramsIngresos[':idUbicacion'] = $idUbicacionFiltro;
    }

    $stmtIngresos = $pdo->prepare($sqlIngresos);
    $stmtIngresos->execute($paramsIngresos);
    $rowsIngresos = $stmtIngresos->fetchAll(PDO::FETCH_ASSOC);
    if (is_array($rowsIngresos)) {
        $movimientos = array_merge($movimientos, $rowsIngresos);
    }
}

if ($tablaSalidasExiste && $tipo !== 'entrada') {
    $sqlSalidas = "SELECT
            'salida' AS tipo_mov,
            s.idSalidaStock AS id_mov,
            s.fechaAlta,
            s.idProducto,
            prod.nombre AS producto,
            s.cantidad,
            COALESCE(s.costoUnitario, 0) AS costo_unitario,
            COALESCE(s.costoTotal, 0) AS costo_total,
            COALESCE(s.precioVenta, 0) AS precio_venta_unit,
            COALESCE(s.precioVenta, 0) * s.cantidad AS total_venta,
            (COALESCE(s.precioVenta, 0) * s.cantidad) - COALESCE(s.costoTotal, 0) AS margen,
            NULL AS ubicacion,
            NULL AS tipo_ubicacion,
            CONCAT('Venta #', COALESCE(s.idVenta, 0)) AS proveedor,
            COALESCE(u.nombre, 'Sistema') AS usuario,
            s.detalle,
            NULL AS fuente_sistema,
            s.idVenta
        FROM stock_salidas_mercaderia s
        INNER JOIN productos prod ON prod.idProducto = s.idProducto
        LEFT JOIN usuario u ON u.idUsuario = s.idUsuario
        WHERE DATE(s.fechaAlta) BETWEEN :desde AND :hasta";

    $paramsSalidas = [':desde' => $desde, ':hasta' => $hasta];
    if ($idProductoFiltro > 0) {
        $sqlSalidas .= " AND s.idProducto = :idProducto";
        $paramsSalidas[':idProducto'] = $idProductoFiltro;
    }

    $stmtSalidas = $pdo->prepare($sqlSalidas);
    $stmtSalidas->execute($paramsSalidas);
    $rowsSalidas = $stmtSalidas->fetchAll(PDO::FETCH_ASSOC);
    if (is_array($rowsSalidas)) {
      $cantidadSalidas = count($rowsSalidas);
        $movimientos = array_merge($movimientos, $rowsSalidas);
    }

    if ($cantidadSalidas === 0 && $tablaVentasExiste && $tablaVentaDetalleExiste) {
      $exprCostoUnit = $vdTieneCostoUnitario ? 'COALESCE(vd.costoUnitario, 0)' : '0';
      $exprCostoTotal = $vdTieneCostoTotal ? 'COALESCE(vd.costoTotal, 0)' : '0';

      $sqlSalidasLegacy = "SELECT
          'salida' AS tipo_mov,
          vd.idVentaDetalle AS id_mov,
          v.fechaAlta,
          vd.idProducto,
          COALESCE(vd.nombre, prod.nombre) AS producto,
          vd.cantidad,
          $exprCostoUnit AS costo_unitario,
          $exprCostoTotal AS costo_total,
          COALESCE(vd.precio, 0) AS precio_venta_unit,
          COALESCE(vd.totalLinea, COALESCE(vd.precio,0) * vd.cantidad) AS total_venta,
          COALESCE(vd.totalLinea, COALESCE(vd.precio,0) * vd.cantidad) - $exprCostoTotal AS margen,
          NULL AS ubicacion,
          NULL AS tipo_ubicacion,
          CONCAT('Venta #', COALESCE(v.idVenta, 0)) AS proveedor,
          COALESCE(u.nombre, 'Sistema') AS usuario,
          CONCAT('Salida legacy de venta #', COALESCE(v.idVenta, 0)) AS detalle,
          NULL AS fuente_sistema,
          v.idVenta AS idVenta
        FROM venta_detalle vd
        INNER JOIN ventas v ON v.idVenta = vd.idVenta
        LEFT JOIN productos prod ON prod.idProducto = vd.idProducto
        LEFT JOIN usuario u ON u.idUsuario = v.idUsuario
        WHERE DATE(v.fechaAlta) BETWEEN :desde AND :hasta";

      $paramsLegacy = [':desde' => $desde, ':hasta' => $hasta];
      if ($idProductoFiltro > 0) {
        $sqlSalidasLegacy .= " AND vd.idProducto = :idProducto";
        $paramsLegacy[':idProducto'] = $idProductoFiltro;
      }

      $stmtSalidasLegacy = $pdo->prepare($sqlSalidasLegacy);
      $stmtSalidasLegacy->execute($paramsLegacy);
      $rowsSalidasLegacy = $stmtSalidasLegacy->fetchAll(PDO::FETCH_ASSOC);
      if (is_array($rowsSalidasLegacy) && !empty($rowsSalidasLegacy)) {
        $usoFallbackSalidasLegacy = true;
        $cantidadSalidas = count($rowsSalidasLegacy);
        $movimientos = array_merge($movimientos, $rowsSalidasLegacy);
      }
    }
}

usort($movimientos, function ($a, $b) {
    return strtotime((string)($b['fechaAlta'] ?? '')) <=> strtotime((string)($a['fechaAlta'] ?? ''));
});

$totalEntradasCant = 0.0;
$totalEntradasCosto = 0.0;
$totalSalidasCant = 0.0;
$totalSalidasCosto = 0.0;
$totalVentas = 0.0;
$totalMargen = 0.0;

foreach ($movimientos as $mov) {
    $cantidad = (float)($mov['cantidad'] ?? 0);
    $costoTotal = (float)($mov['costo_total'] ?? 0);
    if (($mov['tipo_mov'] ?? '') === 'entrada') {
        $totalEntradasCant += $cantidad;
        $totalEntradasCosto += $costoTotal;
    } else {
        $venta = (float)($mov['total_venta'] ?? 0);
        $margen = (float)($mov['margen'] ?? 0);
        $totalSalidasCant += $cantidad;
        $totalSalidasCosto += $costoTotal;
        $totalVentas += $venta;
        $totalMargen += $margen;
    }
}

$totalMovimientos = count($movimientos);

$rangoLabel = 'Últimos 90 días';
if ($rango === 'hoy') $rangoLabel = 'Hoy';
if ($rango === '7d') $rangoLabel = 'Últimos 7 días';
if ($rango === '30d') $rangoLabel = 'Últimos 30 días';
if ($rango === 'mes') $rangoLabel = 'Mes actual';
if ($rango === 'todo') $rangoLabel = 'Todo el historial';
if ($rango === 'custom') $rangoLabel = 'Rango personalizado';

$ubicacionFiltroNombre = '';
if ($idUbicacionFiltro > 0) {
  foreach ($ubicaciones as $ubi) {
    if ((int)($ubi['idUbicacion'] ?? 0) === $idUbicacionFiltro) {
      $ubicacionFiltroNombre = trim((string)($ubi['nombre'] ?? ''));
      break;
    }
  }
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-7">
          <h1 class="m-0"><i class="fas fa-balance-scale text-primary"></i> Reporte Unificado de Stock (Entradas/Salidas)</h1>
        </div>
        <div class="col-sm-5">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="stock">Stock</a></li>
            <li class="breadcrumb-item active">Movimientos</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <div class="card card-outline card-primary">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
        </div>
        <div class="card-body">
          <form method="get" class="row">
            <div class="col-md-2">
              <label>Desde</label>
              <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
              <label>Hasta</label>
              <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
              <label>Rango rápido</label>
              <select name="rango" class="form-control">
                <option value="hoy" <?= $rango === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                <option value="7d" <?= $rango === '7d' ? 'selected' : '' ?>>7 días</option>
                <option value="30d" <?= $rango === '30d' ? 'selected' : '' ?>>30 días</option>
                <option value="90d" <?= $rango === '90d' ? 'selected' : '' ?>>90 días</option>
                <option value="mes" <?= $rango === 'mes' ? 'selected' : '' ?>>Mes actual</option>
                <option value="todo" <?= $rango === 'todo' ? 'selected' : '' ?>>Todo</option>
                <option value="custom" <?= $rango === 'custom' ? 'selected' : '' ?>>Custom</option>
              </select>
            </div>
            <div class="col-md-2">
              <label>Tipo</label>
              <select name="tipo" class="form-control">
                <option value="todos" <?= $tipo === 'todos' ? 'selected' : '' ?>>Todos</option>
                <option value="entrada" <?= $tipo === 'entrada' ? 'selected' : '' ?>>Entradas</option>
                <option value="salida" <?= $tipo === 'salida' ? 'selected' : '' ?>>Salidas</option>
              </select>
            </div>
            <div class="col-md-2">
              <label>Ubicación</label>
              <select name="idUbicacion" class="form-control">
                <option value="0">Todas</option>
                <?php foreach ($ubicaciones as $ubi): ?>
                  <option value="<?= (int)$ubi['idUbicacion'] ?>" <?= ((int)$ubi['idUbicacion'] === $idUbicacionFiltro) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(ucfirst((string)($ubi['tipo'] ?? '')) . ' - ' . (string)($ubi['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label>Producto</label>
              <select name="idProducto" class="form-control">
                <option value="0">Todos</option>
                <?php foreach ($productos as $prod): ?>
                  <option value="<?= (int)$prod['idProducto'] ?>" <?= ((int)$prod['idProducto'] === $idProductoFiltro) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-12 mt-3 d-flex">
              <button class="btn btn-primary mr-2" type="submit"><i class="fas fa-search"></i> Filtrar</button>
              <a class="btn btn-outline-secondary" href="stock_movimientos_reporte"><i class="fas fa-undo"></i> Limpiar</a>
            </div>
          </form>
        </div>
      </div>

      <div class="alert alert-light border">
        <strong>Vista actual:</strong> <?= htmlspecialchars($rangoLabel, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>)
        <?php if ($ubicacionFiltroNombre !== ''): ?>
          · <strong>Ubicación:</strong> <?= htmlspecialchars($ubicacionFiltroNombre, ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
        · <strong>Movimientos encontrados:</strong> <?= (int)$totalMovimientos ?>
      </div>

      <?php if ($idUbicacionFiltro > 0 && $tipo !== 'salida'): ?>
        <div class="alert alert-info py-2">
          <i class="fas fa-info-circle"></i> El filtro de ubicación aplica sobre entradas. Las salidas no siempre tienen ubicación directa registrada.
        </div>
      <?php endif; ?>

      <?php if (!$tablaSalidasExiste): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle"></i> La tabla de salidas todavía no existe. Se crea automáticamente al inicializar estructura de stock.
        </div>
      <?php elseif ($usoFallbackSalidasLegacy): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i> Las salidas se muestran desde ventas legacy (venta_detalle) porque no hay registros en stock_salidas_mercaderia para este rango.
        </div>
      <?php elseif ($tablaSalidasExiste && $cantidadSalidas === 0 && $tipo !== 'entrada'): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i> La tabla de salidas existe pero está vacía para el rango seleccionado. El reporte muestra solamente entradas hasta registrar ventas nuevas.
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-lg-2 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3><?= number_format($totalEntradasCant, 2) ?></h3>
              <p>Entradas (Cant.)</p>
            </div>
            <div class="icon"><i class="fas fa-arrow-down"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-teal">
            <div class="inner">
              <h3>$<?= number_format($totalEntradasCosto, 2) ?></h3>
              <p>Costo Entradas</p>
            </div>
            <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-danger">
            <div class="inner">
              <h3><?= number_format($totalSalidasCant, 2) ?></h3>
              <p>Salidas (Cant.)</p>
            </div>
            <div class="icon"><i class="fas fa-arrow-up"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3>$<?= number_format($totalSalidasCosto, 2) ?></h3>
              <p>Costo Salidas</p>
            </div>
            <div class="icon"><i class="fas fa-dolly"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-primary">
            <div class="inner">
              <h3>$<?= number_format($totalVentas, 2) ?></h3>
              <p>Venta Total</p>
            </div>
            <div class="icon"><i class="fas fa-cash-register"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box <?= $totalMargen >= 0 ? 'bg-info' : 'bg-secondary' ?>">
            <div class="inner">
              <h3>$<?= number_format($totalMargen, 2) ?></h3>
              <p>Margen Bruto</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-dark">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-table"></i> Movimientos</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
          </div>
        </div>
        <div class="card-body p-0">
          <?php if ($totalMovimientos === 0): ?>
            <div class="p-4 text-center text-muted">
              <i class="fas fa-inbox fa-2x mb-2"></i>
              <div>No hay movimientos para los filtros actuales.</div>
              <div class="small">Probá usar rango rápido "Todo" o ampliar fechas.</div>
            </div>
          <?php endif; ?>
          <table id="tablaMovimientosStock" class="table table-sm table-bordered table-striped table-hover mb-0">
            <thead class="bg-dark">
              <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Producto</th>
                <th class="text-right">Cantidad</th>
                <th class="text-right">Costo Unit.</th>
                <th class="text-right">Costo Total</th>
                <th class="text-right">Venta Unit.</th>
                <th class="text-right">Venta Total</th>
                <th class="text-right">Margen</th>
                <th>Ref / Proveedor</th>
                <th>Origen / Detalle</th>
                <th>Usuario</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($movimientos as $mov): ?>
                <?php
                  $esEntrada = ($mov['tipo_mov'] ?? '') === 'entrada';
                  $badge = $esEntrada
                    ? '<span class="badge badge-success">Entrada</span>'
                    : '<span class="badge badge-danger">Salida</span>';
                  $costoUnit = (float)($mov['costo_unitario'] ?? 0);
                  $costoTotal = (float)($mov['costo_total'] ?? 0);
                  $ventaUnit = (float)($mov['precio_venta_unit'] ?? 0);
                  $ventaTotal = (float)($mov['total_venta'] ?? 0);
                  $margen = (float)($mov['margen'] ?? 0);

                  $referencia = $esEntrada
                    ? (string)($mov['proveedor'] ?? '—')
                    : ((int)($mov['idVenta'] ?? 0) > 0 ? 'Venta #' . (int)$mov['idVenta'] : 'Salida manual');

                  if ($esEntrada) {
                    $origen = ucfirst((string)($mov['tipo_ubicacion'] ?? '')) . ' - ' . (string)($mov['ubicacion'] ?? '');
                    if (!empty($mov['fuente_sistema'])) {
                      $origen .= ' [' . strtoupper((string)$mov['fuente_sistema']) . ']';
                    }
                  } else {
                    $origen = (string)($mov['detalle'] ?? 'Venta');
                  }

                  $detalle = trim((string)($mov['detalle'] ?? ''));
                  if ($detalle !== '' && $esEntrada) {
                    $origen .= ' · ' . $detalle;
                  }
                ?>
                <tr>
                  <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$mov['fechaAlta'])), ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="text-center"><?= $badge ?></td>
                  <td><?= htmlspecialchars((string)($mov['producto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="text-right"><?= number_format((float)($mov['cantidad'] ?? 0), 2) ?></td>
                  <td class="text-right"><?= $costoUnit > 0 ? '$' . number_format($costoUnit, 2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= $costoTotal > 0 ? '$' . number_format($costoTotal, 2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= (!$esEntrada && $ventaUnit > 0) ? '$' . number_format($ventaUnit, 2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= (!$esEntrada && $ventaTotal > 0) ? '$' . number_format($ventaTotal, 2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= (!$esEntrada) ? ('$' . number_format($margen, 2)) : '<span class="text-muted">—</span>' ?></td>
                  <td><?= htmlspecialchars($referencia, ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($origen, ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string)($mov['usuario'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>

<script>
$(function () {
  $('#tablaMovimientosStock').DataTable({
    order: [[0, 'desc']],
    pageLength: 50,
    language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' }
  });
});
</script>

<?php include('inc/footer.php'); ?>
