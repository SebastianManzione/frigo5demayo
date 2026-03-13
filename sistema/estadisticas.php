<?php include('includes.php');

// Estadísticas generales del sistema
$totalVentas = consultar([], "SELECT COUNT(*) as total, COALESCE(SUM(total),0) as monto FROM ventas")[0];
$totalVentasConductor = consultar([], "SELECT COUNT(*) as total, COALESCE(SUM(total),0) as monto FROM ventas_chofer")[0];
$totalProductos = consultar([], "SELECT COUNT(*) as total FROM productos WHERE activo=1")[0]['total'];
$totalClientes = consultar([], "SELECT COUNT(*) as total FROM clientes")[0]['total'];
$totalVehiculos = consultar([], "SELECT COUNT(*) as total FROM vehiculos")[0]['total'];

// Ventas por mes (últimos 6 meses)
$ventasPorMes = consultar([], "SELECT DATE_FORMAT(fechaAlta, '%Y-%m') as mes, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto FROM ventas WHERE fechaAlta >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY mes ORDER BY mes ASC");

// Productos más vendidos
$topProductos = consultar([], "SELECT p.nombre, COUNT(vd.idProducto) as veces, COALESCE(SUM(vd.cantidad),0) as totalCant, COALESCE(SUM(vd.totalLinea),0) as totalMonto FROM venta_detalle vd INNER JOIN productos p ON p.idProducto = vd.idProducto GROUP BY vd.idProducto ORDER BY veces DESC LIMIT 10");

// Ventas por vehículo
$ventasPorVehiculo = consultar([], "SELECT v.patente, v.descripcion, COUNT(vc.idVentaConductor) as ventas, COALESCE(SUM(vc.total),0) as monto FROM ventas_chofer vc INNER JOIN vehiculos v ON v.idVehiculo = vc.idVehiculo GROUP BY vc.idVehiculo ORDER BY ventas DESC");

// Ventas últimos 7 días
$ventasUltimos7Dias = consultar([], "SELECT DATE(fechaAlta) as dia, COUNT(*) as cantidad, COALESCE(SUM(total),0) as monto FROM ventas WHERE fechaAlta >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY dia ORDER BY dia ASC");

// Preparar datos para Chart.js
$mesesLabels = json_encode(array_column($ventasPorMes, 'mes'));
$mesesCantidad = json_encode(array_column($ventasPorMes, 'cantidad'));
$mesesMonto = json_encode(array_column($ventasPorMes, 'monto'));

$diasLabels = json_encode(array_map(function($v){ return date('d/m', strtotime($v['dia'])); }, $ventasUltimos7Dias));
$diasCantidad = json_encode(array_column($ventasUltimos7Dias, 'cantidad'));

$topProdLabels = json_encode(array_column($topProductos, 'nombre'));
$topProdVeces = json_encode(array_column($topProductos, 'veces'));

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
              <canvas id="chartVentasMes" style="height:250px"></canvas>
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
              <canvas id="chartTopProductos" style="height:300px"></canvas>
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
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Ventas por mes
const ctxMes = document.getElementById('chartVentasMes').getContext('2d');
new Chart(ctxMes, {
  type: 'line',
  data: {
    labels: <?=$mesesLabels?>,
    datasets: [{
      label: 'Cantidad de Ventas',
      data: <?=$mesesCantidad?>,
      borderColor: 'rgb(54, 162, 235)',
      backgroundColor: 'rgba(54, 162, 235, 0.1)',
      tension: 0.3,
      yAxisID: 'y'
    }, {
      label: 'Monto Total ($)',
      data: <?=$mesesMonto?>,
      borderColor: 'rgb(75, 192, 192)',
      backgroundColor: 'rgba(75, 192, 192, 0.1)',
      tension: 0.3,
      yAxisID: 'y1'
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { display: true, position: 'top' } },
    scales: {
      y: { type: 'linear', display: true, position: 'left', title: { display: true, text: 'Cantidad' } },
      y1: { type: 'linear', display: true, position: 'right', title: { display: true, text: 'Monto ($)' }, grid: { drawOnChartArea: false } }
    }
  }
});

// Últimos 7 días
const ctxDias = document.getElementById('chartUltimos7Dias').getContext('2d');
new Chart(ctxDias, {
  type: 'bar',
  data: {
    labels: <?=$diasLabels?>,
    datasets: [{
      label: 'Ventas',
      data: <?=$diasCantidad?>,
      backgroundColor: 'rgba(54, 162, 235, 0.6)',
      borderColor: 'rgb(54, 162, 235)',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
  }
});

// Top productos
const ctxProd = document.getElementById('chartTopProductos').getContext('2d');
new Chart(ctxProd, {
  type: 'bar',
  data: {
    labels: <?=$topProdLabels?>,
    datasets: [{
      label: 'Veces vendido',
      data: <?=$topProdVeces?>,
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
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: { x: { beginAtZero: true } }
  }
});
</script>
