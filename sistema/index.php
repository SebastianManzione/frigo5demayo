<?php
include('includes.php');

$_rolIndex = (int)($_SESSION['login']['rol'] ?? 0);
if ($_rolIndex !== 22) {
    alertar('Esta sección es solo para administración', 'warning');
    redireccionarLento('cajero');
    exit();
}

if (!function_exists('dashMoney')) {
    function dashMoney($n, $dec = 0) {
        return '$' . number_format((float)$n, $dec, ',', '.');
    }
}
if (!function_exists('dashFetch')) {
    function dashFetch(PDO $pdo, $sql, array $params = []) {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
if (!function_exists('dashOne')) {
    function dashOne(PDO $pdo, $sql, array $params = []) {
        $rows = dashFetch($pdo, $sql, $params);
        return $rows[0] ?? [];
    }
}

$hora = (int)date('H');
if ($hora >= 6 && $hora < 12) {
    $saludo = 'Buenos días';
} elseif ($hora >= 12 && $hora < 19) {
    $saludo = 'Buenas tardes';
} else {
    $saludo = 'Buenas noches';
}
$nombreUsuario = $_SESSION['login']['nombre'] ?? '';
$diasEs = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$mesesEs = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];
$mesesCortos = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
$fechaEs = $diasEs[(int)date('w')] . ' ' . date('j') . ' de ' . $mesesEs[(int)date('n')] . ' de ' . date('Y');

$ventasHoy = 0;
$montoHoy = 0.0;
$ventasAyer = 0;
$montoAyer = 0.0;
$ventasSemana = 0;
$montoSemana = 0.0;
$ventasMes = 0;
$montoMes = 0.0;
$ventasMesAnt = 0;
$montoMesAnt = 0.0;
$ventasRecientes = [];
$serie14d = [];
$serie6m = [];
$productosMasVendidos = [];
$topPeriodoLabel = 'histórico';
$productosActivos = 0;
$productosConStock = 0;
$stockKg = 0.0;
$totalStockPiezas = 0;
$pedidosPendientes = [];
$pedidosPendCount = 0;
$pedidosPendMonto = 0.0;
$clientesDeudores = 0;
$saldoDeudor = 0.0;
$topDeudores = [];
$cajasAbiertas = [];
$cobrosPend = ['c' => 0, 's' => 0.0];
$repartoNoRendido = ['c' => 0, 'm' => 0.0];
$totalClientes = 0;

try {
    require __DIR__ . '/clases/conexion.php';

    $noCancel = 'IFNULL(idEstadoVenta, 0) <> 4';

    $rowHoy = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m FROM ventas WHERE DATE(fechaAlta) = CURDATE() AND $noCancel");
    $ventasHoy = (int)($rowHoy['c'] ?? 0);
    $montoHoy = (float)($rowHoy['m'] ?? 0);

    $rowAyer = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m FROM ventas WHERE DATE(fechaAlta) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND $noCancel");
    $ventasAyer = (int)($rowAyer['c'] ?? 0);
    $montoAyer = (float)($rowAyer['m'] ?? 0);

    $rowSem = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m FROM ventas WHERE fechaAlta >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND $noCancel");
    $ventasSemana = (int)($rowSem['c'] ?? 0);
    $montoSemana = (float)($rowSem['m'] ?? 0);

    $rowMes = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m FROM ventas WHERE fechaAlta >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND $noCancel");
    $ventasMes = (int)($rowMes['c'] ?? 0);
    $montoMes = (float)($rowMes['m'] ?? 0);

    $rowMesAnt = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m FROM ventas
        WHERE fechaAlta >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')
          AND fechaAlta < DATE_FORMAT(CURDATE(), '%Y-%m-01')
          AND $noCancel");
    $ventasMesAnt = (int)($rowMesAnt['c'] ?? 0);
    $montoMesAnt = (float)($rowMesAnt['m'] ?? 0);

    $ventasRecientes = dashFetch($pdo, "SELECT v.idVenta, v.codVenta, v.fechaAlta AS fecha, v.total, v.nombre AS clienteNombre, v.origen, v.idEstadoVenta
        FROM ventas v
        WHERE $noCancel
        ORDER BY v.fechaAlta DESC
        LIMIT 8");

    $raw14 = dashFetch($pdo, "SELECT DATE(fechaAlta) dia, COUNT(*) cantidad, COALESCE(SUM(total),0) monto
        FROM ventas
        WHERE fechaAlta >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND $noCancel
        GROUP BY DATE(fechaAlta)");
    $map14 = [];
    foreach ($raw14 as $r) {
        $map14[$r['dia']] = $r;
    }
    for ($i = 13; $i >= 0; $i--) {
        $dia = date('Y-m-d', strtotime("-{$i} days"));
        $serie14d[] = [
            'dia' => $dia,
            'label' => date('d/m', strtotime($dia)),
            'cantidad' => isset($map14[$dia]) ? (int)$map14[$dia]['cantidad'] : 0,
            'monto' => isset($map14[$dia]) ? (float)$map14[$dia]['monto'] : 0,
        ];
    }

    $raw6 = dashFetch($pdo, "SELECT DATE_FORMAT(fechaAlta, '%Y-%m') mes, COUNT(*) cantidad, COALESCE(SUM(total),0) monto
        FROM ventas
        WHERE fechaAlta >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01') AND $noCancel
        GROUP BY mes
        ORDER BY mes ASC");
    $map6 = [];
    foreach ($raw6 as $r) {
        $map6[$r['mes']] = $r;
    }
    for ($i = 5; $i >= 0; $i--) {
        $mesKey = date('Y-m', strtotime(date('Y-m-01') . ' -' . $i . ' months'));
        $nMes = (int)date('n', strtotime($mesKey . '-01'));
        $serie6m[] = [
            'mes' => $mesKey,
            'label' => $mesesCortos[$nMes] . ' ' . date('Y', strtotime($mesKey . '-01')),
            'cantidad' => isset($map6[$mesKey]) ? (int)$map6[$mesKey]['cantidad'] : 0,
            'monto' => isset($map6[$mesKey]) ? (float)$map6[$mesKey]['monto'] : 0,
        ];
    }

    $sqlTop = "SELECT p.nombre, p.idProducto, p.idUnidad,
            COUNT(DISTINCT vd.idVenta) AS cantVentas,
            COALESCE(SUM(vd.cantidad),0) AS totalUnidades,
            COALESCE(SUM(vd.totalLinea),0) AS totalMonto
        FROM venta_detalle vd
        INNER JOIN ventas v ON v.idVenta = vd.idVenta
        INNER JOIN productos p ON p.idProducto = vd.idProducto
        WHERE IFNULL(v.idEstadoVenta, 0) <> 4
          AND v.fechaAlta >= :desde
        GROUP BY p.idProducto, p.nombre, p.idUnidad
        ORDER BY totalMonto DESC
        LIMIT 5";
    $productosMasVendidos = dashFetch($pdo, $sqlTop, [':desde' => date('Y-m-d', strtotime('-30 days'))]);
    if (!empty($productosMasVendidos)) {
        $topPeriodoLabel = 'últimos 30 días';
    } else {
        $productosMasVendidos = dashFetch($pdo, $sqlTop, [':desde' => date('Y-m-d', strtotime('-90 days'))]);
        $topPeriodoLabel = empty($productosMasVendidos) ? 'histórico' : 'últimos 90 días';
        if (empty($productosMasVendidos)) {
            $productosMasVendidos = dashFetch($pdo, $sqlTop, [':desde' => '2000-01-01']);
        }
    }

    $rowProd = dashOne($pdo, "SELECT
            SUM(activo = 1) activos,
            SUM(activo = 1 AND COALESCE(stock, 0) > 0) con_stock,
            COALESCE(SUM(CASE WHEN activo = 1 AND COALESCE(stock, 0) > 0 THEN stock ELSE 0 END), 0) kg
        FROM productos");
    $productosActivos = (int)($rowProd['activos'] ?? 0);
    $productosConStock = (int)($rowProd['con_stock'] ?? 0);
    $stockKg = (float)($rowProd['kg'] ?? 0);

    $rowPiezas = dashOne($pdo, 'SELECT COUNT(*) total FROM producto_stock WHERE vendido = 0');
    $totalStockPiezas = (int)($rowPiezas['total'] ?? 0);

    if (existeTablaSistemaVentas($pdo, 'pedidos_preparacion')) {
        $pedidosPendientes = dashFetch($pdo, "SELECT idPedidoPrep, codPedido, nombreCliente, estado, total, fechaAlta, fechaProgramada
            FROM pedidos_preparacion
            WHERE estado IN ('pendiente','en_preparacion','preparado','listo_para_entregar')
            ORDER BY COALESCE(fechaProgramada, DATE(fechaAlta)) ASC, fechaAlta ASC
            LIMIT 8");
        $rowPed = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m
            FROM pedidos_preparacion
            WHERE estado IN ('pendiente','en_preparacion','preparado','listo_para_entregar')");
        $pedidosPendCount = (int)($rowPed['c'] ?? 0);
        $pedidosPendMonto = (float)($rowPed['m'] ?? 0);
    }

    $rowCta = dashOne($pdo, 'SELECT COUNT(*) c, COALESCE(SUM(saldoCtaCte),0) m FROM clientes WHERE ctaCte = 1 AND saldoCtaCte > 0');
    $clientesDeudores = (int)($rowCta['c'] ?? 0);
    $saldoDeudor = (float)($rowCta['m'] ?? 0);
    $topDeudores = dashFetch($pdo, 'SELECT idCliente, nombre, saldoCtaCte FROM clientes WHERE ctaCte = 1 AND saldoCtaCte > 0 ORDER BY saldoCtaCte DESC LIMIT 5');
    $rowCli = dashOne($pdo, 'SELECT COUNT(*) c FROM clientes');
    $totalClientes = (int)($rowCli['c'] ?? 0);

    if (existeTablaSistemaVentas($pdo, 'balmanz_caja_turnos')) {
        $cajasAbiertas = dashFetch($pdo, "SELECT t.id_turno_caja, t.tipo_turno, t.opened_at, COALESCE(u.nombre, CONCAT('#', t.id_cajero)) AS cajero
            FROM balmanz_caja_turnos t
            LEFT JOIN usuario u ON u.idUsuario = t.id_cajero
            WHERE t.estado = 'abierto'
            ORDER BY t.opened_at ASC");
    }

    if (existeTablaSistemaVentas($pdo, 'balmanz_ventas')) {
        $cobrosPend = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(saldo_pendiente),0) s
            FROM balmanz_ventas
            WHERE estado_cobro IN ('pendiente','parcial')");
        $cobrosPend = ['c' => (int)($cobrosPend['c'] ?? 0), 's' => (float)($cobrosPend['s'] ?? 0)];
    }

    if (existeTablaSistemaVentas($pdo, 'ventas_chofer')) {
        $repartoNoRendido = dashOne($pdo, "SELECT COUNT(*) c, COALESCE(SUM(total),0) m
            FROM ventas_chofer
            WHERE rendido_at IS NULL AND estado_entrega IN ('entregado','cobrado')");
        $repartoNoRendido = ['c' => (int)($repartoNoRendido['c'] ?? 0), 'm' => (float)($repartoNoRendido['m'] ?? 0)];
    }
} catch (Exception $e) {
}

$varMesPct = null;
if ($montoMesAnt > 0) {
    $varMesPct = round((($montoMes - $montoMesAnt) / $montoMesAnt) * 100);
}

$maxTopMonto = 0.0;
if (!empty($productosMasVendidos)) {
    $maxTopMonto = (float)max(array_column($productosMasVendidos, 'totalMonto'));
}

$estadosPedidoLabel = [
    'pendiente' => 'Pendiente',
    'en_preparacion' => 'En preparación',
    'preparado' => 'Preparado',
    'listo_para_entregar' => 'Listo para entregar',
];
$estadosPedidoClass = [
    'pendiente' => 'badge-warning',
    'en_preparacion' => 'badge-info',
    'preparado' => 'badge-primary',
    'listo_para_entregar' => 'badge-success',
];
$origenLabel = [
    'vendedor' => 'Caja',
    'cajero_balmanz' => 'Caja',
    'manual' => 'Manual',
    'web' => 'Web',
    'reparto' => 'Reparto',
];

$chart14Labels = json_encode(array_column($serie14d, 'label'), JSON_UNESCAPED_UNICODE);
$chart14Monto = json_encode(array_map('floatval', array_column($serie14d, 'monto')));
$chart6Labels = json_encode(array_column($serie6m, 'label'), JSON_UNESCAPED_UNICODE);
$chart6Monto = json_encode(array_map('floatval', array_column($serie6m, 'monto')));
?>
<style>
.dash-home .small-box { border-radius: 10px; box-shadow: 0 6px 18px rgba(15,23,42,.08); }
.dash-home .small-box .inner h3 { font-weight: 800; letter-spacing: -.02em; }
.dash-home .dash-kpi-sub { opacity: .92; display: block; margin-top: 2px; }
.dash-home .dash-quick a { border-radius: 10px; }
.dash-home .dash-alert { border-radius: 10px; border: 0; }
.dash-home .dash-fill {
  height: 100%;
  border-radius: 4px;
  background: linear-gradient(90deg, #cba048, #e0c07a);
  min-width: 6px;
}
.dash-home .dash-bar { height: 8px; background: #ececec; border-radius: 4px; overflow: hidden; }
.dash-home .card { border-radius: 10px; }
.dash-home .dash-empty { padding: 1.6rem .75rem; color: #888; text-align: center; }
.dash-home .dash-delta-up { color: #16a34a; }
.dash-home .dash-delta-down { color: #dc2626; }
</style>

  <div class="content-wrapper dash-home">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-8">
            <h1 class="m-0">
              <i class="fas fa-tachometer-alt mr-2 text-primary"></i>
              <?=$saludo?><?=$nombreUsuario ? ', '.htmlspecialchars($nombreUsuario) : ''?>
            </h1>
            <small class="text-muted"><?=htmlspecialchars($fechaEs)?> &mdash; <?=htmlspecialchars($config['nombre_empresa'] ?? '')?></small>
          </div>
          <div class="col-sm-4">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <div class="row mb-1 dash-quick">
          <div class="col-12">
            <div class="card card-outline card-primary">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-bolt mr-1"></i> Accesos rápidos</h3>
              </div>
              <div class="card-body py-2">
                <div class="row text-center">
                  <?php
                  $accesos = [
                    ['url'=>'cajero', 'icon'=>'fas fa-cash-register', 'label'=>'Cajero', 'color'=>'success'],
                    ['url'=>'panel_central', 'icon'=>'fas fa-th-large', 'label'=>'Panel Central', 'color'=>'primary'],
                    ['url'=>'ventas', 'icon'=>'fas fa-shopping-cart', 'label'=>'Ventas', 'color'=>'danger'],
                    ['url'=>'carritos_cerrados', 'icon'=>'fas fa-receipt', 'label'=>'Cobros', 'color'=>'info'],
                    ['url'=>'pedidos_preparacion', 'icon'=>'fas fa-concierge-bell', 'label'=>'Pedidos', 'color'=>'warning'],
                    ['url'=>'estadisticas_clientes', 'icon'=>'fas fa-chart-bar', 'label'=>'Cta. cte.', 'color'=>'secondary'],
                    ['url'=>'productos', 'icon'=>'fas fa-box', 'label'=>'Productos', 'color'=>'dark'],
                    ['url'=>'config', 'icon'=>'fas fa-cog', 'label'=>'Config', 'color'=>'secondary'],
                  ];
                  foreach ($accesos as $ac): ?>
                  <div class="col-6 col-sm-3 col-md-3 col-lg mb-2">
                    <a href="<?=htmlspecialchars($ac['url'])?>" class="btn btn-outline-<?=$ac['color']?> btn-block py-2">
                      <i class="<?=$ac['icon']?> fa-lg d-block mb-1"></i>
                      <small><?=htmlspecialchars($ac['label'])?></small>
                    </a>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <?php if (!empty($cajasAbiertas) || $pedidosPendCount > 0 || (int)$cobrosPend['c'] > 0 || (int)$repartoNoRendido['c'] > 0): ?>
        <div class="row">
          <div class="col-12">
            <div class="alert alert-warning dash-alert py-2 px-3">
              <i class="fas fa-exclamation-triangle mr-1"></i>
              <strong>Atención:</strong>
              <?php if (!empty($cajasAbiertas)): ?>
                <a href="caja_actual" class="text-dark"><u><?=count($cajasAbiertas)?> caja<?=count($cajasAbiertas)===1?'':'s'?> abierta<?=count($cajasAbiertas)===1?'':'s'?></u></a>
              <?php endif; ?>
              <?php if ($pedidosPendCount > 0): ?>
                <?=!empty($cajasAbiertas) ? ' · ' : ''?>
                <a href="pedidos_preparacion" class="text-dark"><u><?=$pedidosPendCount?> pedido<?=$pedidosPendCount===1?'':'s'?> en curso</u></a>
              <?php endif; ?>
              <?php if ((int)$cobrosPend['c'] > 0): ?>
                <?=($pedidosPendCount > 0 || !empty($cajasAbiertas)) ? ' · ' : ''?>
                <a href="carritos_cerrados" class="text-dark"><u><?=(int)$cobrosPend['c']?> cobro<?=(int)$cobrosPend['c']===1?'':'s'?> pendiente<?=(int)$cobrosPend['c']===1?'':'s'?> (<?=dashMoney($cobrosPend['s'])?>)</u></a>
              <?php endif; ?>
              <?php if ((int)$repartoNoRendido['c'] > 0): ?>
                <?=($pedidosPendCount > 0 || !empty($cajasAbiertas) || (int)$cobrosPend['c'] > 0) ? ' · ' : ''?>
                <a href="rendicion_chofer" class="text-dark"><u><?=(int)$repartoNoRendido['c']?> reparto sin rendir (<?=dashMoney($repartoNoRendido['m'])?>)</u></a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=$ventasHoy?></h3>
                <p>Ventas de hoy</p>
                <small class="dash-kpi-sub"><?=dashMoney($montoHoy, 2)?> facturado<?=$ventasAyer || $montoAyer ? ' · ayer '.$ventasAyer.' ('.dashMoney($montoAyer, 2).')' : ''?></small>
              </div>
              <div class="icon"><i class="fas fa-calendar-day"></i></div>
              <a href="ventas" class="small-box-footer">Ver ventas <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
              <div class="inner">
                <h3><?=dashMoney($montoMes)?></h3>
                <p>Este mes · <?=$ventasMes?> venta<?=$ventasMes===1?'':'s'?></p>
                <small class="dash-kpi-sub">
                  <?php if ($varMesPct === null): ?>
                    Mes anterior <?=dashMoney($montoMesAnt)?>
                  <?php else: ?>
                    <span class="<?=$varMesPct >= 0 ? 'dash-delta-up' : 'dash-delta-down'?>" style="color:#fff">
                      <?=$varMesPct >= 0 ? '+' : ''?><?=$varMesPct?>% vs mes anterior (<?=dashMoney($montoMesAnt)?>)
                    </span>
                  <?php endif; ?>
                </small>
              </div>
              <div class="icon"><i class="fas fa-calendar-alt"></i></div>
              <a href="ventas" class="small-box-footer">Últimos 7 días: <?=$ventasSemana?> · <?=dashMoney($montoSemana)?> <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box <?=(int)$cobrosPend['c'] > 0 ? 'bg-danger' : 'bg-info'?>">
              <div class="inner">
                <h3><?=(int)$cobrosPend['c']?></h3>
                <p>Cobros pendientes</p>
                <small class="dash-kpi-sub"><?=dashMoney($cobrosPend['s'])?> de saldo</small>
              </div>
              <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
              <a href="carritos_cerrados" class="small-box-footer">Ver cobros <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 style="color:#fff"><?=$clientesDeudores?></h3>
                <p style="color:#fff">Deudores cta. cte.</p>
                <small class="dash-kpi-sub" style="color:#fff"><?=dashMoney($saldoDeudor)?> · <?=$totalClientes?> clientes</small>
              </div>
              <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
              <a href="estadisticas_clientes?estadoSaldo=deudores&ctaCte=si" class="small-box-footer" style="color:#fff">Ver cuentas <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-8">
            <div class="card card-outline card-primary">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-chart-line mr-1"></i> Facturación últimos 6 meses</h3>
              </div>
              <div class="card-body">
                <div style="height:220px"><canvas id="chartMeses"></canvas></div>
              </div>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="card card-outline card-info">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i> Últimos 14 días</h3>
              </div>
              <div class="card-body">
                <div style="height:220px"><canvas id="chart14d"></canvas></div>
                <small class="text-muted d-block mt-2">Semana: <?=$ventasSemana?> ventas · <?=dashMoney($montoSemana, 2)?></small>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-5">
            <div class="card card-outline card-warning">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-concierge-bell mr-1"></i> Pedidos en curso (<?=$pedidosPendCount?>)</h3>
                <?php if ($pedidosPendCount > 0): ?>
                  <div class="card-tools"><span class="badge badge-warning"><?=dashMoney($pedidosPendMonto, 2)?></span></div>
                <?php endif; ?>
              </div>
              <div class="card-body p-0">
                <?php if (empty($pedidosPendientes)): ?>
                  <div class="dash-empty"><i class="fas fa-check-circle text-success fa-2x mb-2 d-block"></i>No hay pedidos pendientes</div>
                <?php else: ?>
                  <table class="table table-sm table-striped mb-0">
                    <thead class="thead-light">
                      <tr><th>Pedido</th><th>Cliente</th><th>Estado</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pedidosPendientes as $p):
                      $est = (string)($p['estado'] ?? '');
                      $fechaPed = $p['fechaProgramada'] ?: substr((string)$p['fechaAlta'], 0, 10);
                    ?>
                      <tr>
                        <td>
                          <a href="pedidos_preparacion"><?=htmlspecialchars($p['codPedido'])?></a>
                          <br><small class="text-muted"><?=date('d/m', strtotime($fechaPed))?></small>
                        </td>
                        <td><?=htmlspecialchars($p['nombreCliente'] ?: 'Sin nombre')?></td>
                        <td><span class="badge <?=$estadosPedidoClass[$est] ?? 'badge-secondary'?>"><?=htmlspecialchars($estadosPedidoLabel[$est] ?? $est)?></span></td>
                        <td class="text-right"><strong><?=dashMoney($p['total'], 2)?></strong></td>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <div class="card-footer py-2">
                <a href="pedidos_preparacion" class="btn btn-sm btn-warning"><i class="fas fa-list mr-1"></i> Ir a pedidos</a>
              </div>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="card card-outline card-primary">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Últimas ventas</h3>
              </div>
              <div class="card-body p-0">
                <?php if (empty($ventasRecientes)): ?>
                  <div class="dash-empty"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>No hay ventas registradas</div>
                <?php else: ?>
                  <table class="table table-sm table-striped mb-0">
                    <thead class="thead-light">
                      <tr><th>Cód.</th><th>Cliente</th><th>Origen</th><th>Fecha</th><th class="text-right">Total</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ventasRecientes as $v):
                      $ori = strtolower(trim((string)($v['origen'] ?? '')));
                    ?>
                      <tr>
                        <td><span class="badge badge-info">#<?=htmlspecialchars($v['codVenta'])?></span></td>
                        <td><?=htmlspecialchars($v['clienteNombre'] ?: 'Sin registrar')?></td>
                        <td><small><?=htmlspecialchars($origenLabel[$ori] ?? ($ori !== '' ? ucfirst($ori) : 'Caja'))?></small></td>
                        <td><small><?=date('d/m H:i', strtotime($v['fecha']))?></small></td>
                        <td class="text-right"><strong><?=dashMoney($v['total'], 2)?></strong></td>
                        <td class="text-center">
                          <a href="venta?idVenta=<?=(int)$v['idVenta']?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i></a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <div class="card-footer py-2">
                <a href="ventas" class="btn btn-sm btn-primary"><i class="fas fa-list mr-1"></i> Ver todas</a>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-6">
            <div class="card card-outline card-success">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-trophy mr-1"></i> Top productos · <?=$topPeriodoLabel?></h3>
              </div>
              <div class="card-body">
                <?php if (empty($productosMasVendidos)): ?>
                  <div class="dash-empty py-3">Sin productos vendidos en el período</div>
                <?php else: ?>
                  <?php foreach ($productosMasVendidos as $idx => $pv):
                    $pct = $maxTopMonto > 0 ? round(((float)$pv['totalMonto'] / $maxTopMonto) * 100) : 0;
                    $unidadTexto = ((int)$pv['idUnidad'] === 2) ? 'kg' : 'uds';
                    $valorMostrar = ((int)$pv['idUnidad'] === 2)
                      ? number_format((float)$pv['totalUnidades'], 2, ',', '.')
                      : number_format((float)$pv['totalUnidades'], 0, ',', '.');
                  ?>
                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span><span class="badge badge-secondary mr-1">#<?=$idx+1?></span> <strong><?=htmlspecialchars($pv['nombre'])?></strong></span>
                      <strong><?=dashMoney($pv['totalMonto'])?></strong>
                    </div>
                    <div class="dash-bar"><div class="dash-fill" style="width:<?=$pct?>%"></div></div>
                    <small class="text-muted"><?=(int)$pv['cantVentas']?> venta<?=(int)$pv['cantVentas']===1?'':'s'?> · <?=$valorMostrar?> <?=$unidadTexto?></small>
                  </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="col-lg-3">
            <div class="card card-outline card-danger">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-users mr-1"></i> Top deudores</h3>
              </div>
              <div class="card-body p-0">
                <?php if (empty($topDeudores)): ?>
                  <div class="dash-empty py-3">Sin saldos deudores</div>
                <?php else: ?>
                  <table class="table table-sm mb-0">
                    <tbody>
                    <?php foreach ($topDeudores as $d): ?>
                      <tr>
                        <td><a href="ctaCte?idCliente=<?=(int)$d['idCliente']?>"><?=htmlspecialchars($d['nombre'])?></a></td>
                        <td class="text-right text-danger"><strong><?=dashMoney($d['saldoCtaCte'])?></strong></td>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <div class="card-footer py-2">
                <a href="estadisticas_clientes?estadoSaldo=deudores&ctaCte=si" class="btn btn-sm btn-default">Ver todos</a>
              </div>
            </div>
          </div>

          <div class="col-lg-3">
            <div class="card card-outline card-secondary">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-warehouse mr-1"></i> Stock y cajas</h3>
              </div>
              <div class="card-body">
                <p class="mb-2">
                  <strong><?=$productosConStock?></strong> productos con stock<br>
                  <small class="text-muted"><?=number_format($stockKg, 0, ',', '.')?> kg cargados · <?=$productosActivos?> activos</small>
                </p>
                <?php if ($totalStockPiezas > 0): ?>
                  <p class="mb-2"><strong><?=$totalStockPiezas?></strong> piezas disponibles</p>
                <?php endif; ?>
                <a href="stock_general" class="btn btn-xs btn-secondary mb-3">Ver stock</a>

                <hr>
                <p class="mb-1"><strong>Cajas abiertas</strong></p>
                <?php if (empty($cajasAbiertas)): ?>
                  <small class="text-muted">Ninguna caja abierta</small>
                <?php else: ?>
                  <?php foreach ($cajasAbiertas as $cj):
                    $diasAbierta = max(0, (int)floor((time() - strtotime($cj['opened_at'])) / 86400));
                    $tipoCaja = ((string)$cj['tipo_turno'] === 'admin_buzon') ? 'Buzón' : 'Cajero';
                  ?>
                    <div class="mb-1">
                      <small>
                        #<?=(int)$cj['id_turno_caja']?> · <?=htmlspecialchars($cj['cajero'])?> · <?=$tipoCaja?>
                        <span class="<?=$diasAbierta > 1 ? 'text-danger' : 'text-muted'?>">
                          (<?=$diasAbierta === 0 ? 'hoy' : $diasAbierta.' día'.($diasAbierta===1?'':'s')?>)
                        </span>
                      </small>
                    </div>
                  <?php endforeach; ?>
                  <a href="caja_actual" class="btn btn-xs btn-warning mt-1">Ir a caja</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>
<?php include('inc/footer.php'); ?>
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  var optsBase = {
    responsive: true,
    maintainAspectRatio: false,
    legend: { display: false },
    tooltips: {
      callbacks: {
        label: function (t) {
          var n = t.yLabel || 0;
          return '$' + Number(n).toLocaleString('es-AR', { maximumFractionDigits: 0 });
        }
      }
    },
    scales: {
      yAxes: [{ ticks: { beginAtZero: true, callback: function (v) { return '$' + Number(v).toLocaleString('es-AR', { maximumFractionDigits: 0 }); } } }]
    }
  };

  var elMes = document.getElementById('chartMeses');
  if (elMes) {
    new Chart(elMes.getContext('2d'), {
      type: 'line',
      data: {
        labels: <?=$chart6Labels ?: '[]'?>,
        datasets: [{
          label: 'Facturado',
          data: <?=$chart6Monto ?: '[]'?>,
          borderColor: '#cba048',
          backgroundColor: 'rgba(203,160,72,.15)',
          lineTension: 0.3,
          fill: true,
          pointRadius: 4
        }]
      },
      options: optsBase
    });
  }

  var el14 = document.getElementById('chart14d');
  if (el14) {
    new Chart(el14.getContext('2d'), {
      type: 'bar',
      data: {
        labels: <?=$chart14Labels ?: '[]'?>,
        datasets: [{
          label: 'Facturado',
          data: <?=$chart14Monto ?: '[]'?>,
          backgroundColor: 'rgba(54,162,235,.55)',
          borderColor: 'rgb(54,162,235)',
          borderWidth: 1
        }]
      },
      options: optsBase
    });
  }
})();
</script>
