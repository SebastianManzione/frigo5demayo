<?php
include('includes.php');

// ── Filtros con valores por defecto ──────────────────────────
$desde           = isset($_GET['desde'])          && $_GET['desde']          !== '' ? $_GET['desde']          : date('Y-m-01');
$hasta           = isset($_GET['hasta'])          && $_GET['hasta']          !== '' ? $_GET['hasta']          : date('Y-m-d');
$filtro_cliente  = isset($_GET['filtro_cliente']) ? trim($_GET['filtro_cliente']) : '';
$filtro_origen   = isset($_GET['filtro_origen'])  ? trim($_GET['filtro_origen'])  : '';
$filtro_estado   = isset($_GET['filtro_estado'])  && $_GET['filtro_estado']  !== '' ? (int)$_GET['filtro_estado']  : '';
$filtro_metodo   = isset($_GET['filtro_metodo'])  ? trim($_GET['filtro_metodo'])  : '';

// ── Query con filtros en SQL ──────────────────────────────────
require __DIR__ . "/clases/conexion.php";

$where  = ['DATE(v.fechaAlta) BETWEEN :desde AND :hasta'];
$params = [':desde' => $desde, ':hasta' => $hasta];

if ($filtro_cliente !== '') {
    $where[]              = 'v.nombre LIKE :cliente';
    $params[':cliente']   = '%' . $filtro_cliente . '%';
}
if ($filtro_origen !== '') {
    $where[]              = 'v.origen = :origen';
    $params[':origen']    = $filtro_origen;
}
if ($filtro_estado !== '') {
    $where[]                   = 'v.idEstadoVenta = :estado';
    $params[':estado']         = $filtro_estado;
}
if ($filtro_metodo !== '') {
    $where[]                   = 'v.metodoPago LIKE :metodo';
    $params[':metodo']         = '%' . $filtro_metodo . '%';
}

$sql = "SELECT v.*,
               COALESCE(u.nombre, '-') AS nombre_vendedor,
               COALESCE(u.txtCondicionIva2, 'Consumidor Final') AS condicion_iva,
               COALESCE(ev.nombre_estado, '') AS nombre_estado_venta
        FROM ventas v
        LEFT JOIN usuario u ON u.idUsuario = v.idUsuario
        LEFT JOIN estados_venta ev ON ev.idEstadoVenta = v.idEstadoVenta
        WHERE " . implode(' AND ', $where) . "
        ORDER BY v.idVenta DESC";

$stmt   = $pdo->prepare($sql);
$stmt->execute($params);
$ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$codigosVenta        = array_values(array_filter(array_map(fn($v) => trim((string)($v['codVenta'] ?? '')), $ventas)));
$balmanzMetaPorCodigo = getBalmanzVentasMetaByCodigos($codigosVenta);

// ── Métodos de pago disponibles para el select ────────────────
$stmtMetodos = $pdo->query("SELECT DISTINCT metodoPago FROM ventas WHERE metodoPago IS NOT NULL AND metodoPago != '' ORDER BY metodoPago");
$metodosDisponibles = $stmtMetodos->fetchAll(PDO::FETCH_COLUMN);

// ── Totales ───────────────────────────────────────────────────
$totalVentas    = 0;
$cantidadVentas = count($ventas);
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-shopping-cart text-primary mr-2"></i>Ventas</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Ventas</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-12">

            <!-- Filtros -->
            <div class="card card-outline card-primary collapsed-card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-1"></i>Filtros</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <form method="GET" id="formFiltros">
                  <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Desde</label>
                        <input type="date" name="desde" class="form-control form-control-sm" value="<?=htmlspecialchars($desde)?>">
                      </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Hasta</label>
                        <input type="date" name="hasta" class="form-control form-control-sm" value="<?=htmlspecialchars($hasta)?>">
                      </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-user mr-1 text-muted"></i>Cliente</label>
                        <input type="text" name="filtro_cliente" class="form-control form-control-sm" placeholder="Buscar cliente..." value="<?=htmlspecialchars($filtro_cliente)?>">
                      </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-tag mr-1 text-muted"></i>Origen</label>
                        <select name="filtro_origen" class="form-control form-control-sm">
                          <option value="">Todos</option>
                          <option value="vendedor"<?=$filtro_origen==='vendedor'?' selected':''?>>Vendedor</option>
                          <option value="web"<?=$filtro_origen==='web'?' selected':''?>>Web</option>
                          <option value="reparto"<?=$filtro_origen==='reparto'?' selected':''?>>Reparto</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-2 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-info-circle mr-1 text-muted"></i>Estado</label>
                        <select name="filtro_estado" class="form-control form-control-sm">
                          <option value="">Todos</option>
                          <option value="0"<?=$filtro_estado===0?' selected':''?>>Recibido</option>
                          <option value="1"<?=$filtro_estado===1?' selected':''?>>En camino</option>
                          <option value="2"<?=$filtro_estado===2?' selected':''?>>Entregado</option>
                          <option value="3"<?=$filtro_estado===3?' selected':''?>>Cargado</option>
                          <option value="4"<?=$filtro_estado===4?' selected':''?>>Cancelado</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                      <div class="form-group mb-2">
                        <label class="mb-1"><i class="fas fa-money-bill-wave mr-1 text-muted"></i>Método de pago</label>
                        <select name="filtro_metodo" class="form-control form-control-sm">
                          <option value="">Todos</option>
                          <?php foreach ($metodosDisponibles as $m): ?>
                            <option value="<?=htmlspecialchars($m)?>"<?=$filtro_metodo===$m?' selected':''?>><?=htmlspecialchars($m)?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-auto mb-2 d-flex gap-2">
                      <button type="submit" class="btn btn-primary btn-sm mr-1"><i class="fas fa-search mr-1"></i>Buscar</button>
                      <a href="ventas" class="btn btn-secondary btn-sm"><i class="fas fa-times mr-1"></i>Limpiar</a>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            <!-- /Filtros -->

            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  Listado de ventas
                  <span class="badge badge-secondary ml-2"><?=$cantidadVentas?> resultado<?=$cantidadVentas!==1?'s':''?></span>
                  <small class="text-muted ml-2"><?=date('d/m/Y', strtotime($desde))?> – <?=date('d/m/Y', strtotime($hasta))?></small>
                </h3>
              </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example3" class="table table-sm table-bordered table-hover">
                <thead>
                <tr>
                  <th>N° Venta</th>
                  <th>Fecha</th>
                  <th>Cliente</th>
                  <th>Origen</th>
                  <th>Ref. origen</th>
                  <th>Vendedor</th>
                  <th>Método pago</th>
                  <th>Estado</th>
                  <th>Total</th>
                  <th>Ver</th>
                  <th>Exportar</th>
                </tr>
                </thead>
                <tbody>
                  <?php foreach ($ventas as $value):
                    $idVenta            = $value['idVenta'];
                    $total              = (float)($value['total'] ?? 0);
                    $totalVentas       += $total;
                    $estadoVentaNombre  = $value['nombre_estado_venta'];
                    $claseEstado = '';
                    $claseTr     = '';
                    switch ((int)$value['idEstadoVenta']) {
                      case 4: $claseTr = 'bg-danger line-through'; $claseEstado = 'bg-danger';    break;
                      case 2: $claseEstado = 'bg-success';   break;
                      case 3: $claseEstado = 'bg-secondary'; break;
                      case 1: $claseEstado = 'bg-warning';   break;
                      case 0: $claseEstado = 'bg-primary';   break;
                    }
                   ?>
                <tr class="<?=$claseTr?>">
                  <td><?=htmlspecialchars($value['codVenta'])?></td>
                  <td data-order="<?=$idVenta?>"><?=date('d/m/Y | H:i', strtotime($value['fechaAlta']))?></td>
                  <td>
                    <?=htmlspecialchars($value['nombre'])?> |
                    <?=htmlspecialchars($value['condicion_iva'])?>
                  </td>
                  <td>
                    <?php
                      $origV = strtolower((string)($value['origen'] ?? ''));
                      switch ($origV) {
                        case 'vendedor': echo '<span class="badge badge-success"><i class="fas fa-user-tie"></i> Vendedor</span>'; break;
                        case 'web':      echo '<span class="badge badge-primary"><i class="fas fa-globe"></i> Web</span>'; break;
                        case 'reparto':  echo '<span class="badge badge-warning"><i class="fas fa-truck"></i> Reparto</span>'; break;
                        default:
                          if ($origV !== '') echo '<span class="badge badge-secondary"><i class="fas fa-question"></i> ' . htmlspecialchars(ucfirst($origV)) . '</span>';
                          else echo '<span class="badge badge-light"><i class="fas fa-minus"></i> -</span>';
                      }
                    ?>
                  </td>
                  <td>
                    <?php
                      $codVenta    = trim((string)($value['codVenta'] ?? ''));
                      $metaBalmanz = $balmanzMetaPorCodigo[$codVenta] ?? [
                        'es_balmanz' => ($origV === 'vendedor' && preg_match('/^V\d{14,}$/', $codVenta)),
                        'modo_venta' => '',
                      ];
                      $esBalmanz   = !empty($metaBalmanz['es_balmanz']);
                      $modoBalmanz = strtolower((string)($metaBalmanz['modo_venta'] ?? ''));
                      $modoTexto   = $modoBalmanz === 'mayorista' ? 'Mayorista' : ($modoBalmanz === 'minorista' ? 'Minorista' : 'Sin dato');
                      $modoClase   = $modoBalmanz === 'mayorista' ? 'badge-warning' : ($modoBalmanz === 'minorista' ? 'badge-success' : 'badge-secondary');
                      if ($esBalmanz) {
                        echo '<span class="badge badge-info"><i class="fas fa-cash-register"></i> Balmanz</span> '
                          . '<span class="badge ' . $modoClase . '">' . $modoTexto . '</span><br>'
                          . '<small class="text-muted">' . htmlspecialchars($codVenta) . '</small>';
                      } elseif ($origV !== '') {
                        echo '<small class="text-muted">' . htmlspecialchars($codVenta ?: '-') . '</small>';
                      } else {
                        echo '<span class="text-muted">-</span>';
                      }
                    ?>
                  </td>
                  <td><?=htmlspecialchars($value['nombre_vendedor'])?></td>
                  <td><small><?=htmlspecialchars($value['metodoPago'] ?: '-')?></small></td>
                  <td class="<?=$claseEstado?>"><?=htmlspecialchars($estadoVentaNombre)?></td>
                  <td>$<?=number_format($total, 2, ',', '.')?></td>
                  <td>
                    <a class="btn btn-sm btn-primary mb-1" href="venta?idVenta=<?=$idVenta?>"><i class="fas fa-eye"></i> Ver</a>
                    <a class="btn btn-sm btn-info mb-1" href="venta_ticket.php?idVenta=<?=$idVenta?>" title="Ticket rápido" target="_blank"><i class="fas fa-receipt"></i> Ticket</a>
                  </td>
                  <td><a class="btn btn-sm btn-success" href="ventaExportaExcel?idVenta=<?=$idVenta?>"><i class="far fa-file-excel"></i> Excel</a></td>
                </tr>
                  <?php endforeach; ?>
               </tbody>
             <tfoot>
                  <tr>
                    <th colspan="8" class="text-right">Total <?=$cantidadVentas?> venta<?=$cantidadVentas!==1?'s':''?>:</th>
                    <th>$<?=number_format($totalVentas, 2, ',', '.')?></th>
                    <th colspan="2"></th>
                  </tr>
                  </tfoot>
              </table>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

        </div>
        <!-- /.col -->
      </div>
      <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function() {
    var hayFiltros = <?=(($filtro_cliente !== '' || $filtro_origen !== '' || $filtro_estado !== '' || $filtro_metodo !== '' || $desde !== date('Y-m-01') || $hasta !== date('Y-m-d')) ? 'true' : 'false')?>;
    if (hayFiltros) {
        var $card = $('#formFiltros').closest('.card');
        $card.removeClass('collapsed-card');
        $card.find('[data-card-widget="collapse"] i').removeClass('fa-plus').addClass('fa-minus');
        $card.find('.card-body').show();
    }

    $('#example3').DataTable({
        stateSave: false,
        pageLength: 50,
        order: [[1, 'desc']],
        columnDefs: [
            { orderable: false, targets: [9, 10] }
        ]
    });
});
</script>
