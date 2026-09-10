<?php include('includes.php'); ?>

<?php
require $_GLOBALS['path'] . '/sistema/clases/conexion.php';
asegurarEstructuraStockUbicaciones();

$ingresos = [];
$errorCarga = '';

try {
  $consulta = "SELECT sim.*,
    prod.nombre AS producto,
    su.nombre AS ubicacion,
    su.tipo AS tipoUbicacion,
    COALESCE(u.nombre, 'Sistema') AS usuarioNombre,
    COALESCE(prov.nombre, '—') AS proveedorNombre
    FROM stock_ingresos_mercaderia sim
    INNER JOIN productos prod ON prod.idProducto = sim.idProducto
    LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
    LEFT JOIN usuario u ON u.idUsuario = sim.idUsuario
    LEFT JOIN proveedores prov ON prov.idProveedor = sim.idProveedor
    ORDER BY sim.idIngresoStock DESC
    LIMIT 1000";

  $ingresos = consultarNodata($consulta);
} catch (Throwable $e) {
  // Fallback para bases desactualizadas sin tablas/columnas auxiliares.
  try {
    $consultaFallback = "SELECT sim.*,
      prod.nombre AS producto,
      COALESCE(su.nombre, '—') AS ubicacion,
      COALESCE(su.tipo, '—') AS tipoUbicacion,
      'Sistema' AS usuarioNombre,
      '—' AS proveedorNombre
      FROM stock_ingresos_mercaderia sim
      INNER JOIN productos prod ON prod.idProducto = sim.idProducto
      LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
      ORDER BY sim.idIngresoStock DESC
      LIMIT 1000";
    $ingresos = consultarNodata($consultaFallback);
    $errorCarga = 'Se cargó una versión reducida del historial porque faltan tablas auxiliares en la base.';
  } catch (Throwable $e2) {
    $ingresos = [];
    $errorCarga = 'No se pudo cargar el historial de ingresos. Verificá la estructura de stock y la conexión a la base.';
  }
}

if (!is_array($ingresos)) {
  $ingresos = [];
}

if (count($ingresos) === 0) {
  try {
    $consultaLegacy = "SELECT
        ps.idProductoStock AS idIngresoStock,
        ps.idProducto,
        NULL AS idUbicacion,
        NULL AS idUsuario,
        NULL AS idProveedor,
        ps.unidades AS cantidad,
        ps.detalle,
        ps.fechaAlta,
        'pieza' AS tipoStock,
        NULL AS precioCosto,
        NULL AS fuente_sistema,
        prod.nombre AS producto,
        '—' AS ubicacion,
        'legacy' AS tipoUbicacion,
        'Sistema' AS usuarioNombre,
        '—' AS proveedorNombre
      FROM producto_stock ps
      INNER JOIN productos prod ON prod.idProducto = ps.idProducto
      ORDER BY ps.idProductoStock DESC
      LIMIT 1000";

    $ingresosLegacy = consultarNodata($consultaLegacy);
    if (is_array($ingresosLegacy) && count($ingresosLegacy) > 0) {
      $ingresos = $ingresosLegacy;
      if ($errorCarga === '') {
        $errorCarga = 'No hay ingresos en el nuevo historial; se muestran registros históricos de producto_stock.';
      }
    }
  } catch (Throwable $e3) {
    // Sin fallback adicional.
  }
}

$totalRegistros   = count($ingresos);
$totalCantidad    = array_sum(array_column($ingresos, 'cantidad'));
$totalCosto       = 0;
$proveedoresUniq  = [];
$countMinorista   = 0;
$countMayorista   = 0;
$countSinFuente   = 0;
foreach ($ingresos as $ing) {
    $costo = (float)($ing['precioCosto'] ?? 0);
    $totalCosto += $costo * (float)$ing['cantidad'];
    if (!empty($ing['idProveedor'])) {
        $proveedoresUniq[(int)$ing['idProveedor']] = true;
    }
    $fuente = $ing['fuente_sistema'] ?? null;
    if ($fuente === 'minorista') $countMinorista++;
    elseif ($fuente === 'mayorista') $countMayorista++;
    else $countSinFuente++;
}
$totalProveedores = count($proveedoresUniq);
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-truck-loading text-warning"></i> Historial de Ingresos de Stock</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Ingresos de Stock</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if ($errorCarga !== ''): ?>
      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($errorCarga, ENT_QUOTES, 'UTF-8') ?>
      </div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3 style="color:white;"><?= $totalRegistros ?></h3>
              <p style="color:white;">Ingresos Registrados</p>
            </div>
            <div class="icon"><i class="fas fa-clipboard-list"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3><?= number_format($totalCantidad, 2) ?></h3>
              <p>Unidades / Kg Ingresados</p>
            </div>
            <div class="icon"><i class="fas fa-boxes"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3>$<?= number_format($totalCosto, 2) ?></h3>
              <p>Costo Total Ingresado</p>
            </div>
            <div class="icon"><i class="fas fa-dollar-sign"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-primary">
            <div class="inner">
              <h3><?= $totalProveedores ?></h3>
              <p>Proveedores Distintos</p>
            </div>
            <div class="icon"><i class="fas fa-truck"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3><?= $countMinorista ?></h3>
              <p>Ingresos Minorista</p>
            </div>
            <div class="icon"><i class="fas fa-store"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box" style="background:#6366f1;">
            <div class="inner">
              <h3 style="color:#fff;"><?= $countMayorista ?></h3>
              <p style="color:#e0e7ff;">Ingresos Mayorista</p>
            </div>
            <div class="icon"><i class="fas fa-boxes"></i></div>
          </div>
        </div>
      </div>

      <!-- Tabla -->
      <div class="row">
        <div class="col-12">
          <div class="card card-warning card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Últimos 1000 Ingresos</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                  <i class="fas fa-print"></i> Imprimir
                </button>
              </div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table id="tablaIngresos" class="table table-sm table-bordered table-hover table-striped mb-0">
                  <thead class="bg-dark">
                    <tr>
                      <th style="width:60px;">#</th>
                      <th>Fecha</th>
                      <th>Producto</th>
                      <th>Depósito / Sucursal</th>
                      <th style="width:90px;">Cantidad</th>
                      <th style="width:70px;">Tipo</th>
                      <th style="width:100px;">Origen</th>
                      <th>Proveedor</th>
                      <th style="width:110px;">Precio Costo</th>
                      <th>Detalle</th>
                      <th>Operador</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($ingresos)): ?>
                      <tr>
                        <td colspan="11" class="text-center text-muted py-4">No hay ingresos registrados.</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($ingresos as $ing): ?>
                        <?php
                          $tipoUbicacion = (string)($ing['tipoUbicacion'] ?? '');
                          if ($tipoUbicacion === 'deposito') {
                              $badgeTipo = '<span class="badge badge-secondary">Depósito</span>';
                          } elseif ($tipoUbicacion === 'sucursal') {
                              $badgeTipo = '<span class="badge badge-info">Sucursal</span>';
                          } else {
                              $badgeTipo = '<span class="badge badge-dark">Legacy</span>';
                          }
                          $badgeStock = ($ing['tipoStock'] === 'pieza')
                            ? '<span class="badge badge-warning">Pieza</span>'
                            : '<span class="badge badge-success">Normal</span>';
                          $precioCosto  = (float)($ing['precioCosto'] ?? 0);
                          $fechaAlta    = $ing['fechaAlta'] ?? '';
                          $fechaTs      = $fechaAlta ? strtotime($fechaAlta) : 0;
                          $fechaFmt     = $fechaTs ? date('d/m/Y H:i', $fechaTs) : '—';
                          $fuente = strtolower(trim((string)($ing['fuente_sistema'] ?? '')));
                          if ($fuente === 'tablet' || $fuente === 'balmanz_tablet') {
                              $badgeFuente = '<span class="badge badge-info" style="background:#0284c7;color:#fff;"><i class="fas fa-tablet-alt mr-1"></i>Tablet</span>';
                          } elseif ($fuente === 'minorista') {
                              $badgeFuente = '<span class="badge badge-success">Minorista</span>';
                          } elseif ($fuente === 'mayorista') {
                              $badgeFuente = '<span class="badge" style="background:#6366f1;color:#fff;">Mayorista</span>';
                          } else {
                              $badgeFuente = '<span class="badge badge-secondary">Manual</span>';
                          }
                          $idIngreso = (int)$ing['idIngresoStock'];
                          $cantidad  = (float)$ing['cantidad'];
                        ?>
                        <tr>
                          <td class="text-center" data-order="<?= $idIngreso ?>">
                            <span class="badge badge-secondary"><?= $idIngreso ?></span>
                          </td>
                          <td data-order="<?= (int)$fechaTs ?>"><?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><strong><?= htmlspecialchars($ing['producto'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                          <td>
                            <?= $badgeTipo ?>
                            <?= htmlspecialchars($ing['ubicacion'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-right" data-order="<?= $cantidad ?>">
                            <?= number_format($cantidad, 2) ?>
                          </td>
                          <td class="text-center"><?= $badgeStock ?></td>
                          <td class="text-center"><?= $badgeFuente ?></td>
                          <td><?= htmlspecialchars($ing['proveedorNombre'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-right" data-order="<?= $precioCosto ?>">
                            <?= $precioCosto > 0 ? '$' . number_format($precioCosto, 2) : '<span class="text-muted">—</span>' ?>
                          </td>
                          <td><?= htmlspecialchars($ing['detalle'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($ing['usuarioNombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
$(function () {
  if ($('#tablaIngresos tbody tr').length && !$('#tablaIngresos tbody td[colspan]').length) {
    $('#tablaIngresos').DataTable({
      stateSave: true,
      order: [[0, 'desc']],
      pageLength: 25,
      lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todos']],
      responsive: true,
      autoWidth: false,
      language: {
        url: 'plugins/datatables-i18n/es-AR.json'
      }
    });
  }
});
</script>
