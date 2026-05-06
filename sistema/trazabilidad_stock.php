<?php include('includes.php'); ?>
<?php
require $_GLOBALS['path'] . '/sistema/clases/conexion.php';
require_once $_GLOBALS['path'] . '/sistema/clases/stockUbicaciones.php';
asegurarEstructuraStockUbicaciones();

$hoy = date('Y-m-d');

$rango = isset($_GET['rango']) ? strtolower(trim((string)$_GET['rango'])) : 'todo';
if (!in_array($rango, ['hoy', '7d', '30d', '90d', 'mes', 'todo', 'custom'], true)) {
    $rango = 'todo';
}

if ($rango === 'hoy') {
    $desdeDefault = $hoy; $hastaDefault = $hoy;
} elseif ($rango === '7d') {
    $desdeDefault = date('Y-m-d', strtotime('-7 days')); $hastaDefault = $hoy;
} elseif ($rango === '30d') {
    $desdeDefault = date('Y-m-d', strtotime('-30 days')); $hastaDefault = $hoy;
} elseif ($rango === '90d') {
    $desdeDefault = date('Y-m-d', strtotime('-90 days')); $hastaDefault = $hoy;
} elseif ($rango === 'mes') {
    $desdeDefault = date('Y-m-01'); $hastaDefault = $hoy;
} else { // todo / custom
    $desdeDefault = '2000-01-01'; $hastaDefault = $hoy;
}

$desde = isset($_GET['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde']) ? $_GET['desde'] : $desdeDefault;
$hasta = isset($_GET['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta']) ? $_GET['hasta'] : $hastaDefault;
if ($desde > $hasta) { [$desde, $hasta] = [$hasta, $desde]; }

$idProductoFiltro = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;

// ── Productos para filtro ──────────────────────────────────────────────────
$productos = consultarNodata("SELECT idProducto, nombre FROM productos WHERE activo = 1 ORDER BY nombre ASC");
if (!is_array($productos)) $productos = [];

// ── Resumen por producto ───────────────────────────────────────────────────
$condProd = $idProductoFiltro > 0 ? " AND p.idProducto = $idProductoFiltro" : '';

$sqlResumen = "
    SELECT
        p.idProducto,
        p.nombre AS producto,
        p.stock AS stock_actual,

        -- Ingresos (compras)
        COALESCE(i.kg_ingresado, 0)         AS kg_ingresado,
        COALESCE(i.costo_total_compra, 0)   AS costo_total_compra,
        CASE WHEN COALESCE(i.kg_ingresado,0) > 0
             THEN ROUND(i.costo_total_compra / i.kg_ingresado, 2)
             ELSE NULL END                  AS costo_prom_compra,

        -- Salidas (ventas)
        COALESCE(s.kg_vendido, 0)           AS kg_vendido,
        COALESCE(s.total_venta, 0)          AS total_venta,
        CASE WHEN COALESCE(s.kg_vendido,0) > 0
             THEN ROUND(s.total_venta / s.kg_vendido, 2)
             ELSE NULL END                  AS precio_prom_venta,

        -- Costo asignado a lo vendido
        CASE WHEN COALESCE(i.kg_ingresado,0) > 0
             THEN ROUND((i.costo_total_compra / i.kg_ingresado) * COALESCE(s.kg_vendido,0), 2)
             ELSE COALESCE(s.costo_total_ventas, 0) END AS costo_ventas,

        -- Ganancia bruta
        CASE WHEN COALESCE(i.kg_ingresado,0) > 0
             THEN ROUND(COALESCE(s.total_venta,0) - (i.costo_total_compra / i.kg_ingresado) * COALESCE(s.kg_vendido,0), 2)
             ELSE ROUND(COALESCE(s.total_venta,0) - COALESCE(s.costo_total_ventas,0), 2) END AS ganancia_bruta

    FROM productos p
    LEFT JOIN (
        SELECT idProducto,
               SUM(cantidad)                            AS kg_ingresado,
               SUM(COALESCE(precioCosto,0) * cantidad)  AS costo_total_compra
        FROM stock_ingresos_mercaderia
        WHERE DATE(fechaAlta) BETWEEN :desde1 AND :hasta1
        GROUP BY idProducto
    ) i ON i.idProducto = p.idProducto
    LEFT JOIN (
        SELECT idProducto,
               SUM(cantidad)                              AS kg_vendido,
               SUM(COALESCE(precioVenta,0) * cantidad)    AS total_venta,
               SUM(COALESCE(costoUnitario,0) * cantidad)  AS costo_total_ventas
        FROM stock_salidas_mercaderia
        WHERE DATE(fechaAlta) BETWEEN :desde2 AND :hasta2
        GROUP BY idProducto
    ) s ON s.idProducto = p.idProducto
    WHERE p.activo = 1
      AND (i.kg_ingresado IS NOT NULL OR s.kg_vendido IS NOT NULL)
      $condProd
    ORDER BY ganancia_bruta DESC
";

$stmtResumen = $pdo->prepare($sqlResumen);
$stmtResumen->execute([':desde1' => $desde, ':hasta1' => $hasta, ':desde2' => $desde, ':hasta2' => $hasta]);
$resumen = $stmtResumen->fetchAll(PDO::FETCH_ASSOC);
if (!is_array($resumen)) $resumen = [];

// Totales globales
$totKgIngresado  = 0; $totCostoCompra  = 0;
$totKgVendido    = 0; $totVenta        = 0;
$totGanancia     = 0;
foreach ($resumen as $r) {
    $totKgIngresado += (float)$r['kg_ingresado'];
    $totCostoCompra += (float)$r['costo_total_compra'];
    $totKgVendido   += (float)$r['kg_vendido'];
    $totVenta       += (float)$r['total_venta'];
    $totGanancia    += (float)$r['ganancia_bruta'];
}

// ── Movimientos detallados (para el panel expandible) ─────────────────────
$condMovProd = $idProductoFiltro > 0 ? " AND idProducto = $idProductoFiltro" : '';

$stmtIng = $pdo->prepare("
    SELECT sim.fechaAlta, p.nombre AS producto, prov.nombre AS proveedor,
           su.nombre AS ubicacion, sim.cantidad, sim.precioCosto,
           ROUND(COALESCE(sim.precioCosto,0) * sim.cantidad, 2) AS subtotal,
           sim.detalle
    FROM stock_ingresos_mercaderia sim
    INNER JOIN productos p ON p.idProducto = sim.idProducto
    LEFT  JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
    LEFT  JOIN proveedores prov ON prov.idProveedor = sim.idProveedor
    WHERE DATE(sim.fechaAlta) BETWEEN :desde AND :hasta $condMovProd
    ORDER BY sim.fechaAlta DESC
    LIMIT 2000
");
$stmtIng->execute([':desde' => $desde, ':hasta' => $hasta]);
$ingresos = $stmtIng->fetchAll(PDO::FETCH_ASSOC);
if (!is_array($ingresos)) $ingresos = [];

$stmtSal = $pdo->prepare("
    SELECT ss.fechaAlta, p.nombre AS producto, v.idVenta,
           ss.cantidad, ss.precioVenta,
           ROUND(COALESCE(ss.precioVenta,0) * ss.cantidad, 2) AS total_venta,
           ss.costoUnitario,
           ROUND(COALESCE(ss.costoUnitario,0) * ss.cantidad, 2) AS costo_total,
           ROUND((COALESCE(ss.precioVenta,0) - COALESCE(ss.costoUnitario,0)) * ss.cantidad, 2) AS ganancia,
           ss.detalle
    FROM stock_salidas_mercaderia ss
    INNER JOIN productos p ON p.idProducto = ss.idProducto
    LEFT  JOIN ventas v ON v.idVenta = ss.idVenta
    WHERE DATE(ss.fechaAlta) BETWEEN :desde AND :hasta $condMovProd
    ORDER BY ss.fechaAlta DESC
    LIMIT 2000
");
$stmtSal->execute([':desde' => $desde, ':hasta' => $hasta]);
$salidas = $stmtSal->fetchAll(PDO::FETCH_ASSOC);
if (!is_array($salidas)) $salidas = [];

// ── Helpers ───────────────────────────────────────────────────────────────
function trz_h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function trz_money($v) { return '$&nbsp;' . number_format((float)$v, 2, ',', '.'); }
function trz_kg($v)    { return number_format((float)$v, 3, ',', '.') . ' kg'; }
function trz_pct($ganancia, $venta) {
    if ($venta == 0) return '—';
    return number_format((float)$ganancia / (float)$venta * 100, 1, ',', '.') . '%';
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-7">
          <h1 class="m-0"><i class="fas fa-route text-warning"></i> Trazabilidad de Stock</h1>
          <small class="text-muted">Costo de compra vs precio de venta por producto</small>
        </div>
        <div class="col-sm-5">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="stock">Stock</a></li>
            <li class="breadcrumb-item active">Trazabilidad</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- ── Filtros ─────────────────────────────────────────────────────── -->
      <div class="card card-outline card-warning mb-3">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3></div>
        <div class="card-body">
          <form method="get" class="row align-items-end">
            <div class="col-md-2">
              <label>Rango rápido</label>
              <select name="rango" id="selRango" class="form-control form-control-sm">
                <option value="todo"  <?= $rango==='todo'  ? 'selected':'' ?>>Todo el historial</option>
                <option value="mes"   <?= $rango==='mes'   ? 'selected':'' ?>>Mes actual</option>
                <option value="30d"   <?= $rango==='30d'   ? 'selected':'' ?>>Últimos 30 días</option>
                <option value="90d"   <?= $rango==='90d'   ? 'selected':'' ?>>Últimos 90 días</option>
                <option value="7d"    <?= $rango==='7d'    ? 'selected':'' ?>>Últimos 7 días</option>
                <option value="hoy"   <?= $rango==='hoy'   ? 'selected':'' ?>>Hoy</option>
                <option value="custom"<?= $rango==='custom'? 'selected':'' ?>>Personalizado</option>
              </select>
            </div>
            <div class="col-md-2 fechaCustom" style="display:<?= $rango==='custom'?'block':'none' ?>">
              <label>Desde</label>
              <input type="date" name="desde" class="form-control form-control-sm" value="<?= trz_h($desde) ?>">
            </div>
            <div class="col-md-2 fechaCustom" style="display:<?= $rango==='custom'?'block':'none' ?>">
              <label>Hasta</label>
              <input type="date" name="hasta" class="form-control form-control-sm" value="<?= trz_h($hasta) ?>">
            </div>
            <div class="col-md-3">
              <label>Producto</label>
              <select name="idProducto" class="form-control form-control-sm">
                <option value="0">Todos los productos</option>
                <?php foreach ($productos as $prod): ?>
                  <option value="<?= (int)$prod['idProducto'] ?>" <?= ((int)$prod['idProducto']===$idProductoFiltro)?'selected':'' ?>>
                    <?= trz_h($prod['nombre']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-warning btn-sm btn-block"><i class="fas fa-search"></i> Filtrar</button>
            </div>
          </form>
        </div>
      </div>

      <!-- ── Tarjetas resumen ────────────────────────────────────────────── -->
      <div class="row mb-3">
        <div class="col-md-3">
          <div class="info-box bg-info">
            <span class="info-box-icon"><i class="fas fa-arrow-circle-down"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total ingresado</span>
              <span class="info-box-number"><?= trz_kg($totKgIngresado) ?></span>
              <span class="progress-description">Costo total: <?= trz_money($totCostoCompra) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box bg-danger">
            <span class="info-box-icon"><i class="fas fa-arrow-circle-up"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total vendido</span>
              <span class="info-box-number"><?= trz_kg($totKgVendido) ?></span>
              <span class="progress-description">Facturado: <?= trz_money($totVenta) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box <?= $totGanancia >= 0 ? 'bg-success' : 'bg-danger' ?>">
            <span class="info-box-icon"><i class="fas fa-dollar-sign"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Ganancia bruta</span>
              <span class="info-box-number"><?= trz_money($totGanancia) ?></span>
              <span class="progress-description"><?= trz_pct($totGanancia, $totVenta) ?> del total facturado</span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box bg-secondary">
            <span class="info-box-icon"><i class="fas fa-boxes"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Productos</span>
              <span class="info-box-number"><?= count($resumen) ?></span>
              <span class="progress-description">con movimientos en el período</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Tabla resumen por producto ─────────────────────────────────── -->
      <div class="card card-outline card-warning">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-table"></i> Resumen por producto</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
        </div>
        <div class="card-body p-0">
          <?php if (empty($resumen)): ?>
            <div class="p-4 text-center text-muted">
              <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
              No hay movimientos registrados en el período seleccionado.
            </div>
          <?php else: ?>
          <div class="table-responsive">
            <table id="tblResumen" class="table table-sm table-hover table-striped mb-0">
              <thead class="thead-dark">
                <tr>
                  <th>Producto</th>
                  <th class="text-right">Stock actual</th>
                  <th class="text-right">KG ingresado</th>
                  <th class="text-right">Costo prom.</th>
                  <th class="text-right">Total compra</th>
                  <th class="text-right">KG vendido</th>
                  <th class="text-right">Precio prom.</th>
                  <th class="text-right">Total venta</th>
                  <th class="text-right">Ganancia</th>
                  <th class="text-right">Margen %</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($resumen as $r):
                    $gan = (float)$r['ganancia_bruta'];
                    $claseGan = $gan > 0 ? 'text-success' : ($gan < 0 ? 'text-danger' : 'text-muted');
                    $costoProm = $r['costo_prom_compra'] !== null ? trz_money($r['costo_prom_compra']) . '/kg' : '<span class="text-muted">—</span>';
                    $precioProm = $r['precio_prom_venta'] !== null ? trz_money($r['precio_prom_venta']) . '/kg' : '<span class="text-muted">—</span>';
                ?>
                <tr>
                  <td><strong><?= trz_h($r['producto']) ?></strong></td>
                  <td class="text-right"><?= trz_kg($r['stock_actual']) ?></td>
                  <td class="text-right"><?= (float)$r['kg_ingresado'] > 0 ? trz_kg($r['kg_ingresado']) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= $costoProm ?></td>
                  <td class="text-right"><?= (float)$r['costo_total_compra'] > 0 ? trz_money($r['costo_total_compra']) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= (float)$r['kg_vendido'] > 0 ? trz_kg($r['kg_vendido']) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right"><?= $precioProm ?></td>
                  <td class="text-right"><?= (float)$r['total_venta'] > 0 ? trz_money($r['total_venta']) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-right <?= $claseGan ?>"><strong><?= trz_money($gan) ?></strong></td>
                  <td class="text-right <?= $claseGan ?>"><?= trz_pct($gan, $r['total_venta']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot class="bg-dark text-white">
                <tr>
                  <th>TOTAL</th>
                  <th></th>
                  <th class="text-right"><?= trz_kg($totKgIngresado) ?></th>
                  <th></th>
                  <th class="text-right"><?= trz_money($totCostoCompra) ?></th>
                  <th class="text-right"><?= trz_kg($totKgVendido) ?></th>
                  <th></th>
                  <th class="text-right"><?= trz_money($totVenta) ?></th>
                  <th class="text-right <?= $totGanancia >= 0 ? 'text-success' : 'text-danger' ?>"><strong><?= trz_money($totGanancia) ?></strong></th>
                  <th class="text-right"><?= trz_pct($totGanancia, $totVenta) ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── Detalle de movimientos (tabs) ──────────────────────────────── -->
      <div class="card card-outline card-secondary">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Movimientos detallados</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
        </div>
        <div class="card-body">
          <ul class="nav nav-tabs mb-3" id="tabMovs" role="tablist">
            <li class="nav-item">
              <a class="nav-link active" id="tab-ing" data-toggle="tab" href="#panelIngresos" role="tab">
                <i class="fas fa-arrow-circle-down text-info"></i> Ingresos (<?= count($ingresos) ?>)
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" id="tab-sal" data-toggle="tab" href="#panelSalidas" role="tab">
                <i class="fas fa-arrow-circle-up text-danger"></i> Salidas (<?= count($salidas) ?>)
              </a>
            </li>
          </ul>

          <div class="tab-content">
            <!-- Ingresos -->
            <div class="tab-pane fade show active" id="panelIngresos" role="tabpanel">
              <?php if (empty($ingresos)): ?>
                <p class="text-muted text-center py-3">No hay ingresos en el período.</p>
              <?php else: ?>
              <div class="table-responsive">
                <table id="tblIngresos" class="table table-sm table-striped table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Fecha</th>
                      <th>Producto</th>
                      <th>Proveedor</th>
                      <th>Depósito</th>
                      <th class="text-right">Cantidad</th>
                      <th class="text-right">Costo unit.</th>
                      <th class="text-right">Subtotal</th>
                      <th>Detalle</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($ingresos as $ing): ?>
                    <tr>
                      <td><?= trz_h(date('d/m/Y H:i', strtotime($ing['fechaAlta']))) ?></td>
                      <td><?= trz_h($ing['producto']) ?></td>
                      <td><?= trz_h($ing['proveedor'] ?? '—') ?></td>
                      <td><?= trz_h($ing['ubicacion'] ?? '—') ?></td>
                      <td class="text-right"><?= trz_kg($ing['cantidad']) ?></td>
                      <td class="text-right"><?= $ing['precioCosto'] !== null ? trz_money($ing['precioCosto']) : '<span class="text-muted">—</span>' ?></td>
                      <td class="text-right"><?= (float)$ing['subtotal'] > 0 ? trz_money($ing['subtotal']) : '<span class="text-muted">—</span>' ?></td>
                      <td><?= trz_h($ing['detalle'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php endif; ?>
            </div>

            <!-- Salidas -->
            <div class="tab-pane fade" id="panelSalidas" role="tabpanel">
              <?php if (empty($salidas)): ?>
                <p class="text-muted text-center py-3">No hay salidas en el período.</p>
              <?php else: ?>
              <div class="table-responsive">
                <table id="tblSalidas" class="table table-sm table-striped table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Fecha</th>
                      <th>Producto</th>
                      <th class="text-right">KG</th>
                      <th class="text-right">Precio venta</th>
                      <th class="text-right">Total venta</th>
                      <th class="text-right">Costo unit.</th>
                      <th class="text-right">Costo total</th>
                      <th class="text-right">Ganancia</th>
                      <th>Detalle</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($salidas as $sal):
                        $gan = (float)$sal['ganancia'];
                        $clsGan = $gan > 0 ? 'text-success' : ($gan < 0 ? 'text-danger' : '');
                        $tieneCosto = $sal['costoUnitario'] !== null;
                    ?>
                    <tr>
                      <td><?= trz_h(date('d/m/Y H:i', strtotime($sal['fechaAlta']))) ?></td>
                      <td><?= trz_h($sal['producto']) ?></td>
                      <td class="text-right"><?= trz_kg($sal['cantidad']) ?></td>
                      <td class="text-right"><?= $sal['precioVenta'] !== null ? trz_money($sal['precioVenta']) : '<span class="text-muted">—</span>' ?></td>
                      <td class="text-right"><?= trz_money($sal['total_venta']) ?></td>
                      <td class="text-right"><?= $tieneCosto ? trz_money($sal['costoUnitario']) : '<span class="badge badge-secondary">sin costo</span>' ?></td>
                      <td class="text-right"><?= $tieneCosto ? trz_money($sal['costo_total']) : '—' ?></td>
                      <td class="text-right <?= $clsGan ?>">
                        <?= $tieneCosto ? '<strong>' . trz_money($gan) . '</strong>' : '<span class="text-muted">—</span>' ?>
                      </td>
                      <td><?= trz_h($sal['detalle'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php endif; ?>
            </div>
          </div><!-- /tab-content -->
        </div>
      </div>

    </div><!-- /container-fluid -->
  </section>
</div><!-- /content-wrapper -->

<script>
$(document).ready(function () {
    // Mostrar/ocultar fechas personalizadas
    $('#selRango').on('change', function () {
        var mostrar = $(this).val() === 'custom';
        $('.fechaCustom').toggle(mostrar);
    });

    // DataTables
    if ($('#tblResumen tbody tr').length > 0) {
        $('#tblResumen').DataTable({
            paging: false,
            searching: true,
            ordering: true,
            order: [[8, 'desc']],
            language: { url: '<?= $_GLOBALS['pathJS'] ?>/sistema/plugins/datatables/lang/es.json' },
            columnDefs: [
                { orderable: false, targets: [0] }
            ]
        });
    }
    if ($('#tblIngresos tbody tr').length > 0) {
        $('#tblIngresos').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: { url: '<?= $_GLOBALS['pathJS'] ?>/sistema/plugins/datatables/lang/es.json' }
        });
    }
    if ($('#tblSalidas tbody tr').length > 0) {
        $('#tblSalidas').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: { url: '<?= $_GLOBALS['pathJS'] ?>/sistema/plugins/datatables/lang/es.json' }
        });
    }
});
</script>

<?php include('inc/footer.php'); ?>
