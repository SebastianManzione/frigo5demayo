<?php include('includes.php');

$q = trim($_GET['q'] ?? '');
$estadoSaldo = $_GET['estadoSaldo'] ?? 'todos';
$ctaCteFiltro = $_GET['ctaCte'] ?? 'todos';
$fechaDesde = $_GET['fechaDesde'] ?? date('Y-m-01');
$fechaHasta = $_GET['fechaHasta'] ?? date('Y-m-d');
$topLimite = (int)($_GET['top'] ?? 20);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
  $fechaDesde = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
  $fechaHasta = date('Y-m-d');
}
if ($fechaDesde > $fechaHasta) {
  $tmp = $fechaDesde;
  $fechaDesde = $fechaHasta;
  $fechaHasta = $tmp;
}

$topsPermitidos = [10, 20, 50, 100];
if (!in_array($topLimite, $topsPermitidos, true)) {
  $topLimite = 20;
}

$estadosPermitidos = ['todos', 'deudores', 'a_favor', 'sin_saldo'];
if (!in_array($estadoSaldo, $estadosPermitidos, true)) {
  $estadoSaldo = 'todos';
}

$ctaPermitidos = ['todos', 'si', 'normal', 'reparto', 'no'];
if (!in_array($ctaCteFiltro, $ctaPermitidos, true)) {
  $ctaCteFiltro = 'todos';
}

$whereClientes = ['1=1'];
$paramsClientes = [];

if ($q !== '') {
  $whereClientes[] = '(c.nombre LIKE :q OR c.telefono LIKE :q OR c.direccion LIKE :q)';
  $paramsClientes[':q'] = '%' . $q . '%';
}

if ($ctaCteFiltro === 'si') {
  $whereClientes[] = 'c.ctaCte = 1';
} elseif ($ctaCteFiltro === 'normal') {
  $whereClientes[] = "c.ctaCte = 1 AND COALESCE(c.tipoCtaCte, 'normal') = 'normal'";
} elseif ($ctaCteFiltro === 'reparto') {
  $whereClientes[] = "c.ctaCte = 1 AND COALESCE(c.tipoCtaCte, 'normal') = 'reparto'";
} elseif ($ctaCteFiltro === 'no') {
  $whereClientes[] = 'c.ctaCte = 0';
}

if ($estadoSaldo === 'deudores') {
  $whereClientes[] = 'c.ctaCte = 1 AND c.saldoCtaCte > 0';
} elseif ($estadoSaldo === 'a_favor') {
  $whereClientes[] = 'c.ctaCte = 1 AND c.saldoCtaCte < 0';
} elseif ($estadoSaldo === 'sin_saldo') {
  $whereClientes[] = 'c.ctaCte = 1 AND c.saldoCtaCte = 0';
}

$sqlWhereClientes = implode(' AND ', $whereClientes);

$totalClientes    = (int)(consultar($paramsClientes, "SELECT COUNT(*) total FROM clientes c WHERE $sqlWhereClientes")[0]['total'] ?? 0);
$clientesCtaCte   = (int)(consultar($paramsClientes, "SELECT COUNT(*) total FROM clientes c WHERE $sqlWhereClientes AND c.ctaCte = 1")[0]['total'] ?? 0);
$clientesDeudores = (int)(consultar($paramsClientes, "SELECT COUNT(*) total FROM clientes c WHERE $sqlWhereClientes AND c.ctaCte = 1 AND c.saldoCtaCte > 0")[0]['total'] ?? 0);
$clientesAFavor   = (int)(consultar($paramsClientes, "SELECT COUNT(*) total FROM clientes c WHERE $sqlWhereClientes AND c.ctaCte = 1 AND c.saldoCtaCte < 0")[0]['total'] ?? 0);

$saldoDeudor = (float)(consultar($paramsClientes, "SELECT COALESCE(SUM(c.saldoCtaCte),0) total FROM clientes c WHERE $sqlWhereClientes AND c.ctaCte = 1 AND c.saldoCtaCte > 0")[0]['total'] ?? 0);
$saldoAFavor = (float)(consultar($paramsClientes, "SELECT COALESCE(SUM(ABS(c.saldoCtaCte)),0) total FROM clientes c WHERE $sqlWhereClientes AND c.ctaCte = 1 AND c.saldoCtaCte < 0")[0]['total'] ?? 0);

$topDeudores = consultar($paramsClientes, "
  SELECT c.idCliente, c.nombre, c.saldoCtaCte
  FROM clientes c
  WHERE $sqlWhereClientes AND c.ctaCte = 1 AND c.saldoCtaCte > 0
  ORDER BY c.saldoCtaCte DESC
  LIMIT $topLimite
");

$paramsMov = $paramsClientes;
$paramsMov[':fechaDesdeMov'] = $fechaDesde . ' 00:00:00';
$paramsMov[':fechaHastaMov'] = $fechaHasta . ' 23:59:59';

$movMes = consultar($paramsMov, "
  SELECT DATE_FORMAT(ct.fecha, '%Y-%m') AS periodo,
         COUNT(*) cantMov,
         COALESCE(SUM(ct.debe),0) debe,
         COALESCE(SUM(ct.haber),0) haber
  FROM ctacte ct
  INNER JOIN clientes c ON c.idCliente = ct.idCliente
  WHERE $sqlWhereClientes
    AND ct.fecha BETWEEN :fechaDesdeMov AND :fechaHastaMov
  GROUP BY DATE_FORMAT(ct.fecha, '%Y-%m')
  ORDER BY periodo DESC
  LIMIT 12
");

$resumenMov = consultar($paramsMov, "
  SELECT COUNT(*) cantMov,
         COALESCE(SUM(ct.debe),0) totalDebe,
         COALESCE(SUM(ct.haber),0) totalHaber
  FROM ctacte ct
  INNER JOIN clientes c ON c.idCliente = ct.idCliente
  WHERE $sqlWhereClientes
    AND ct.fecha BETWEEN :fechaDesdeMov AND :fechaHastaMov
")[0] ?? ['cantMov' => 0, 'totalDebe' => 0, 'totalHaber' => 0];

$cantMovPeriodo   = (int)($resumenMov['cantMov'] ?? 0);
$totalDebePeriodo = (float)($resumenMov['totalDebe'] ?? 0);
$totalHaberPeriodo = (float)($resumenMov['totalHaber'] ?? 0);
$netoPeriodo = $totalHaberPeriodo - $totalDebePeriodo;

$estadoSaldoLabels = [
  'todos'    => 'Todos',
  'deudores' => 'Con deuda',
  'a_favor'  => 'A favor',
  'sin_saldo'=> 'Sin saldo',
];

$ctaLabels = [
  'todos'   => 'Todos',
  'si'      => 'Con cuenta corriente (Todas)',
  'normal'  => 'Cta. Cte. Normal',
  'reparto' => 'Cta. Cte. De Reparto',
  'no'      => 'Solo sin cuenta corriente',
];
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-users"></i> Estadísticas de Clientes</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
            <li class="breadcrumb-item active">Estadísticas</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <div class="card card-outline card-primary mb-3">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
        </div>
        <form method="get">
          <div class="card-body">
            <div class="row">
              <div class="col-md-4 mb-2">
                <label>Buscar cliente</label>
                <input type="text" class="form-control" name="q" value="<?=htmlspecialchars($q)?>" placeholder="Nombre, teléfono o dirección">
              </div>
              <div class="col-md-2 mb-2">
                <label>Estado saldo</label>
                <select class="form-control" name="estadoSaldo">
                  <?php foreach ($estadoSaldoLabels as $key => $label): ?>
                    <option value="<?=$key?>" <?=$estadoSaldo === $key ? 'selected' : ''?>><?=$label?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label>Cuenta corriente</label>
                <select class="form-control" name="ctaCte">
                  <?php foreach ($ctaLabels as $key => $label): ?>
                    <option value="<?=$key?>" <?=$ctaCteFiltro === $key ? 'selected' : ''?>><?=$label?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label>Top deudores</label>
                <select class="form-control" name="top">
                  <?php foreach ($topsPermitidos as $top): ?>
                    <option value="<?=$top?>" <?=$topLimite === $top ? 'selected' : ''?>>Top <?=$top?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label>Movimientos desde</label>
                <input type="date" class="form-control" name="fechaDesde" value="<?=$fechaDesde?>">
              </div>
              <div class="col-md-3 mb-2">
                <label>Movimientos hasta</label>
                <input type="date" class="form-control" name="fechaHasta" value="<?=$fechaHasta?>">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Aplicar</button>
            <a href="estadisticas_clientes" class="btn btn-default"><i class="fas fa-undo"></i> Limpiar</a>
            <span class="ml-3 text-muted">
              Período: <strong><?=date('d/m/Y', strtotime($fechaDesde))?></strong> — <strong><?=date('d/m/Y', strtotime($fechaHasta))?></strong>
            </span>
          </div>
        </form>
      </div>

      <div class="row mb-3">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner"><h3><?=$totalClientes?></h3><p>Clientes</p></div>
            <div class="icon"><i class="fas fa-users"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner"><h3><?=$clientesCtaCte?></h3><p>Con Cuenta Corriente</p></div>
            <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-danger">
            <div class="inner"><h3><?=$clientesDeudores?></h3><p>Con Deuda</p></div>
            <div class="icon"><i class="fas fa-arrow-up"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner" style="color:#fff;"><h3><?=$clientesAFavor?></h3><p>A Favor</p></div>
            <div class="icon"><i class="fas fa-arrow-down"></i></div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-3">
          <div class="info-box bg-light">
            <span class="info-box-icon bg-danger"><i class="fas fa-money-bill-wave"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Saldo deudor total</span>
              <span class="info-box-number">$<?=number_format($saldoDeudor, 2, '.', ',')?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box bg-light">
            <span class="info-box-icon bg-success"><i class="fas fa-hand-holding-usd"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Saldo a favor total</span>
              <span class="info-box-number">$<?=number_format($saldoAFavor, 2, '.', ',')?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box bg-light">
            <span class="info-box-icon bg-info"><i class="fas fa-random"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Movimientos en período</span>
              <span class="info-box-number"><?=number_format($cantMovPeriodo, 0, '.', ',')?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="info-box bg-light">
            <span class="info-box-icon <?=($netoPeriodo >= 0 ? 'bg-success' : 'bg-danger')?>"><i class="fas fa-balance-scale"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Neto período (haber − debe)</span>
              <span class="info-box-number <?=($netoPeriodo >= 0 ? 'text-success' : 'text-danger')?>">$<?=number_format($netoPeriodo, 2, '.', ',')?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-6">
          <div class="card card-danger card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list-ol"></i> Top <?=$topLimite?> clientes con mayor deuda</h3>
            </div>
            <div class="card-body table-responsive p-0" style="max-height: 480px;">
              <table class="table table-sm table-hover text-nowrap mb-0">
                <thead class="thead-dark">
                  <tr><th>#</th><th>Cliente</th><th class="text-right">Saldo</th><th></th></tr>
                </thead>
                <tbody>
                <?php if (empty($topDeudores)): ?>
                  <tr><td colspan="4" class="text-center text-muted">No hay deudores para los filtros seleccionados.</td></tr>
                <?php else: ?>
                  <?php foreach ($topDeudores as $i => $c): ?>
                    <tr>
                      <td><?=($i + 1)?></td>
                      <td><?=htmlspecialchars($c['nombre'])?></td>
                      <td class="text-right"><strong>$<?=number_format((float)$c['saldoCtaCte'], 2, '.', ',')?></strong></td>
                      <td class="text-right">
                        <a class="btn btn-xs btn-outline-info" href="cliente?idCliente=<?=(int)$c['idCliente']?>">
                          <i class="fas fa-eye"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Movimientos por mes (máx. 12)</h3>
            </div>
            <div class="card-body table-responsive p-0" style="max-height: 480px;">
              <table class="table table-sm table-striped table-hover mb-0">
                <thead class="thead-dark">
                  <tr>
                    <th>Período</th>
                    <th class="text-right">Movs</th>
                    <th class="text-right">Debe</th>
                    <th class="text-right">Haber</th>
                    <th class="text-right">Neto</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (empty($movMes)): ?>
                  <tr><td colspan="5" class="text-center text-muted">No hay movimientos en el período seleccionado.</td></tr>
                <?php else: ?>
                  <?php foreach ($movMes as $m):
                    $debe  = (float)$m['debe'];
                    $haber = (float)$m['haber'];
                    $neto  = $haber - $debe;
                  ?>
                    <tr>
                      <td><?=htmlspecialchars($m['periodo'])?></td>
                      <td class="text-right"><?=number_format((int)$m['cantMov'], 0, '.', ',')?></td>
                      <td class="text-right text-danger">$<?=number_format($debe, 2, '.', ',')?></td>
                      <td class="text-right text-success">$<?=number_format($haber, 2, '.', ',')?></td>
                      <td class="text-right <?=($neto >= 0 ? 'text-success' : 'text-danger')?>">
                        <strong>$<?=number_format($neto, 2, '.', ',')?></strong>
                      </td>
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
  </section>
</div>
<?php include('inc/footer.php'); ?>
