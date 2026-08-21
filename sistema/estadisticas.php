<?php include('includes.php');

// Estadísticas generales del sistema
$totalVentas = consultar([], "SELECT COUNT(*) as total, COALESCE(SUM(total),0) as monto FROM ventas")[0];
$totalVentasConductor = consultar([], "SELECT COUNT(*) as total, COALESCE(SUM(total),0) as monto FROM ventas_chofer")[0];
$totalProductos = consultar([], "SELECT COUNT(*) as total FROM productos WHERE activo=1")[0]['total'];
$totalClientes = consultar([], "SELECT COUNT(*) as total FROM clientes")[0]['total'];
$totalVehiculos = consultar([], "SELECT COUNT(*) as total FROM vehiculos")[0]['total'];

// Ventas por mes (últimos 6 meses) — online + choferes
$ventasPorMes = consultar([], "
  SELECT mes, SUM(cantidad) as cantidad, SUM(monto) as monto FROM (
    SELECT DATE_FORMAT(fechaAlta, '%Y-%m') as mes, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto
    FROM ventas
    WHERE fechaAlta >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY mes
    UNION ALL
    SELECT DATE_FORMAT(fecha, '%Y-%m') as mes, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto
    FROM ventas_chofer
    WHERE fecha >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY mes
  ) t
  GROUP BY mes
  ORDER BY mes ASC
");

// Productos más vendidos
$topProductos = consultar([], "
  SELECT p.nombre, COUNT(vd.idProducto) as veces,
         COALESCE(SUM(vd.cantidad),0) as totalCant,
         COALESCE(SUM(vd.totalLinea),0) as totalMonto
  FROM venta_detalle vd
  INNER JOIN productos p ON p.idProducto = vd.idProducto
  GROUP BY vd.idProducto
  ORDER BY veces DESC
  LIMIT 10
");

// Ventas por vehículo
$ventasPorVehiculo = consultar([], "
  SELECT v.patente, v.descripcion, COUNT(vc.idVentaConductor) as ventas, COALESCE(SUM(vc.total),0) as monto
  FROM ventas_chofer vc
  INNER JOIN vehiculos v ON v.idVehiculo = vc.idVehiculo
  GROUP BY vc.idVehiculo
  ORDER BY ventas DESC
");

// Ventas últimos 7 días — online + choferes
$ventasUltimos7DiasRaw = consultar([], "
  SELECT dia, SUM(cantidad) as cantidad, SUM(monto) as monto FROM (
    SELECT DATE(fechaAlta) as dia, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto
    FROM ventas
    WHERE fechaAlta >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY dia
    UNION ALL
    SELECT DATE(fecha) as dia, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto
    FROM ventas_chofer
    WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY dia
  ) t
  GROUP BY dia
  ORDER BY dia ASC
");

// Completar los 7 días aunque no haya ventas
$ventasPorDiaMap = [];
foreach ($ventasUltimos7DiasRaw as $row) {
  $ventasPorDiaMap[$row['dia']] = $row;
}
$ventasUltimos7Dias = [];
for ($i = 6; $i >= 0; $i--) {
  $dia = date('Y-m-d', strtotime("-{$i} days"));
  $ventasUltimos7Dias[] = [
    'dia' => $dia,
    'cantidad' => isset($ventasPorDiaMap[$dia]) ? (int)$ventasPorDiaMap[$dia]['cantidad'] : 0,
    'monto' => isset($ventasPorDiaMap[$dia]) ? (float)$ventasPorDiaMap[$dia]['monto'] : 0,
  ];
}

// Preparar datos para Chart.js (números como float/int para JSON)
$mesesLabels = json_encode(array_column($ventasPorMes, 'mes'));
$mesesCantidad = json_encode(array_map('intval', array_column($ventasPorMes, 'cantidad')));
$mesesMonto = json_encode(array_map('floatval', array_column($ventasPorMes, 'monto')));

$diasLabels = json_encode(array_map(function ($v) {
  return date('d/m', strtotime($v['dia']));
}, $ventasUltimos7Dias));
$diasCantidad = json_encode(array_map('intval', array_column($ventasUltimos7Dias, 'cantidad')));

$topProdLabels = json_encode(array_column($topProductos, 'nombre'));
$topProdVeces = json_encode(array_map('intval', array_column($topProductos, 'veces')));

?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-chart-bar"></i> Estadísticas</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Estadísticas</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">
      <!-- KPIs -->
      <div class="row">
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box bg-info">
            <span class="info-box-icon"><i class="fas fa-shopping-cart"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Ventas Online</span>
              <span class="info-box-number"><?=$totalVentas['total']?></span>
              <span class="progress-description">$<?=number_format($totalVentas['monto'],0,'.',',')?></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box bg-success">
            <span class="info-box-icon"><i class="fas fa-truck"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Ventas Choferes</span>
              <span class="info-box-number"><?=$totalVentasConductor['total']?></span>
              <span class="progress-description">$<?=number_format($totalVentasConductor['monto'],0,'.',',')?></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box bg-warning">
            <span class="info-box-icon"><i class="fas fa-box"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Productos Activos</span>
              <span class="info-box-number"><?=$totalProductos?></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box bg-danger">
            <span class="info-box-icon"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Clientes</span>
              <span class="info-box-number"><?=$totalClientes?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Gráficos -->
      <div class="row">
        <div class="col-12 col-md-8">
          <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-line"></i> Ventas por Mes (últimos 6 meses)</h3></div>
            <div class="card-body">
              <?php if (empty($ventasPorMes)) { ?>
                <div class="alert alert-warning mb-0">Sin ventas en los últimos 6 meses</div>
              <?php } else { ?>
                <canvas id="chartVentasMes" style="height:250px"></canvas>
              <?php } ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="card card-info card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-week"></i> Últimos 7 días</h3></div>
            <div class="card-body">
              <canvas id="chartUltimos7Dias" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12 col-md-6">
          <div class="card card-warning card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-star"></i> Top 10 Productos Más Vendidos</h3></div>
            <div class="card-body">
              <?php if (empty($topProductos)) { ?>
                <div class="alert alert-warning mb-0">Sin productos vendidos registrados</div>
              <?php } else { ?>
                <canvas id="chartTopProductos" style="height:300px"></canvas>
              <?php } ?>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="card card-success card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-truck"></i> Ventas por Vehículo</h3></div>
            <div class="card-body">
              <?php if (empty($ventasPorVehiculo)) { ?>
                <div class="alert alert-warning">Sin ventas de conductores registradas</div>
              <?php } else { ?>
                <table class="table table-sm table-hover">
                  <thead class="thead-light">
                    <tr><th>Vehículo</th><th>Ventas</th><th>Monto</th></tr>
                  </thead>
                  <tbody>
                    <?php foreach ($ventasPorVehiculo as $v) { ?>
                      <tr>
                        <td><strong><?=htmlspecialchars($v['patente'])?></strong><br><small class="text-muted"><?=htmlspecialchars($v['descripcion'])?></small></td>
                        <td><span class="badge badge-success"><?=$v['ventas']?></span></td>
                        <td><strong>$<?=number_format($v['monto'],0,'.',',')?></strong></td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              <?php } ?>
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
  if (typeof Chart === 'undefined') {
    console.error('Chart.js no está cargado');
    return;
  }

  // Ventas por mes (Chart.js v2)
  var elMes = document.getElementById('chartVentasMes');
  if (elMes) {
    new Chart(elMes.getContext('2d'), {
      type: 'line',
      data: {
        labels: <?=$mesesLabels ?: '[]'?>,
        datasets: [{
          label: 'Cantidad de Ventas',
          data: <?=$mesesCantidad ?: '[]'?>,
          borderColor: 'rgb(54, 162, 235)',
          backgroundColor: 'rgba(54, 162, 235, 0.1)',
          lineTension: 0.3,
          yAxisID: 'y-cantidad',
          fill: true
        }, {
          label: 'Monto Total ($)',
          data: <?=$mesesMonto ?: '[]'?>,
          borderColor: 'rgb(75, 192, 192)',
          backgroundColor: 'rgba(75, 192, 192, 0.1)',
          lineTension: 0.3,
          yAxisID: 'y-monto',
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        tooltips: { mode: 'index', intersect: false },
        legend: { display: true, position: 'top' },
        scales: {
          yAxes: [
            {
              id: 'y-cantidad',
              type: 'linear',
              position: 'left',
              ticks: { beginAtZero: true, precision: 0 },
              scaleLabel: { display: true, labelString: 'Cantidad' }
            },
            {
              id: 'y-monto',
              type: 'linear',
              position: 'right',
              ticks: { beginAtZero: true },
              gridLines: { drawOnChartArea: false },
              scaleLabel: { display: true, labelString: 'Monto ($)' }
            }
          ]
        }
      }
    });
  }

  // Últimos 7 días
  var elDias = document.getElementById('chartUltimos7Dias');
  if (elDias) {
    new Chart(elDias.getContext('2d'), {
      type: 'bar',
      data: {
        labels: <?=$diasLabels ?: '[]'?>,
        datasets: [{
          label: 'Ventas',
          data: <?=$diasCantidad ?: '[]'?>,
          backgroundColor: 'rgba(54, 162, 235, 0.6)',
          borderColor: 'rgb(54, 162, 235)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: { display: false },
        scales: {
          yAxes: [{ ticks: { beginAtZero: true, stepSize: 1, precision: 0 } }]
        }
      }
    });
  }

  // Top productos (barra horizontal en Chart.js v2)
  var elProd = document.getElementById('chartTopProductos');
  if (elProd) {
    new Chart(elProd.getContext('2d'), {
      type: 'horizontalBar',
      data: {
        labels: <?=$topProdLabels ?: '[]'?>,
        datasets: [{
          label: 'Veces vendido',
          data: <?=$topProdVeces ?: '[]'?>,
          backgroundColor: [
            'rgba(255, 99, 132, 0.6)', 'rgba(54, 162, 235, 0.6)', 'rgba(255, 206, 86, 0.6)',
            'rgba(75, 192, 192, 0.6)', 'rgba(153, 102, 255, 0.6)', 'rgba(255, 159, 64, 0.6)',
            'rgba(199, 199, 199, 0.6)', 'rgba(83, 102, 255, 0.6)', 'rgba(255, 99, 255, 0.6)',
            'rgba(99, 255, 132, 0.6)'
          ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: { display: false },
        scales: {
          xAxes: [{ ticks: { beginAtZero: true, precision: 0 } }]
        }
      }
    });
  }
})();
</script>
