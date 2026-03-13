<?php include('includes.php');

if(isset($_GET['idCliente']) && is_numeric($_GET['idCliente'])){
    $idCliente = $_GET['idCliente'];
    $cliente = get('clientes', $idCliente, 'idCliente');
    
    if(count($cliente) == 1){     
        $cliente = $cliente[0];
        $datos = get('ctacte', $idCliente, 'idCliente');
        
        if($datos == 'false' || $cliente['ctaCte'] == 0){
            alertarNew('Error', 'El cliente no tiene cuenta corriente habilitada', 'danger');
            redireccionarLento('clientes');
            exit();
        }
    } else {
        alertarNew('Error', 'Cliente no encontrado', 'danger');
        redireccionarLento('clientes');
        exit();
    }
} else {
    alertarNew('Error', 'Debe especificar un cliente', 'danger');
    redireccionarLento('clientes');
    exit();
}

// Calcular totales y saldo
$totalDebe = 0;
$totalHaber = 0;
$saldoActual = 0;

foreach ($datos as $mov) {
    $totalDebe += (float)$mov['debe'];
    $totalHaber += (float)$mov['haber'];
}

$saldoActual = $totalHaber - $totalDebe;
$cantMovimientos = count($datos);

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-file-invoice-dollar"></i> Cuenta Corriente</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
              <li class="breadcrumb-item active"><?=htmlspecialchars($cliente['nombre'])?></li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Info del Cliente -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="card card-primary card-outline">
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4">
                    <h4><i class="fas fa-user"></i> <?=htmlspecialchars($cliente['nombre'])?></h4>
                    <p class="text-muted mb-1">
                      <i class="fas fa-phone"></i> <?=htmlspecialchars($cliente['telefono'] ?? 'Sin teléfono')?>
                    </p>
                    <p class="text-muted">
                      <i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($cliente['direccion'] ?? 'Sin dirección')?>
                    </p>
                  </div>
                  <div class="col-md-8">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="info-box bg-info">
                          <span class="info-box-icon"><i class="fas fa-list"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Movimientos</span>
                            <span class="info-box-number"><?=$cantMovimientos?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="info-box bg-danger">
                          <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Debe</span>
                            <span class="info-box-number">$<?=number_format($totalDebe, 2, '.', ',')?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="info-box bg-success">
                          <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Haber</span>
                            <span class="info-box-number">$<?=number_format($totalHaber, 2, '.', ',')?></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Saldo Actual -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="alert <?=($saldoActual >= 0) ? 'alert-success' : 'alert-danger'?> alert-dismissible">
              <h5>
                <i class="icon fas <?=($saldoActual >= 0) ? 'fa-check' : 'fa-exclamation-triangle'?>"></i>
                Saldo Actual
              </h5>
              <h3>
                <?php if ($saldoActual > 0) { ?>
                  A favor del cliente: <strong>$<?=number_format($saldoActual, 2, '.', ',')?></strong>
                <?php } elseif ($saldoActual < 0) { ?>
                  Debe: <strong>$<?=number_format(abs($saldoActual), 2, '.', ',')?></strong>
                <?php } else { ?>
                  Saldado: <strong>$0.00</strong>
                <?php } ?>
              </h3>
            </div>
          </div>
        </div>
        
        <!-- Tabla de Movimientos -->
        <div class="row">
        <div class="col-12">
          <div class="card card-success card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list-alt"></i> Historial de Movimientos</h3>
              <div class="card-tools">
                <a class="btn btn-success btn-sm" href="movimiento_alta?idCliente=<?=$cliente['idCliente']?>">
                  <i class="fas fa-plus"></i> Nuevo Movimiento
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead class="thead-dark">
                <tr>
                  <th><i class="fas fa-hashtag"></i> Nro</th>
                  <th><i class="fas fa-calendar"></i> Fecha</th>
                  <th><i class="fas fa-arrow-down text-danger"></i> Debe</th>
                  <th><i class="fas fa-arrow-up text-success"></i> Haber</th>
                  <th><i class="fas fa-balance-scale"></i> Saldo Parcial</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $saldoParcial = 0;
                  foreach ($datos as $key => $value) {
                    $debe = (float)$value['debe'];
                    $haber = (float)$value['haber'];
                    $movimiento = $haber - $debe;
                    $saldoParcial += $movimiento;
                    
                    // Color de la fila según el tipo de movimiento
                    $rowClass = '';
                    if ($debe > 0) {
                      $rowClass = 'table-danger';
                    } elseif ($haber > 0) {
                      $rowClass = 'table-success';
                    }
                  ?>
                <tr class="<?=$rowClass?>">
                  <td><strong>#<?=$value['idMovimiento']?></strong></td>
                  <td><?=date("d/m/Y H:i", strtotime($value["fecha"]))?></td>
                  <td class="text-right">
                    <?php if ($debe > 0) { ?>
                      <span class="badge badge-danger">$<?=number_format($debe, 2, '.', ',')?></span>
                    <?php } else { ?>
                      <span class="text-muted">-</span>
                    <?php } ?>
                  </td>
                  <td class="text-right">
                    <?php if ($haber > 0) { ?>
                      <span class="badge badge-success">$<?=number_format($haber, 2, '.', ',')?></span>
                    <?php } else { ?>
                      <span class="text-muted">-</span>
                    <?php } ?>
                  </td>
                  <td class="text-right">
                    <strong class="<?=($saldoParcial >= 0) ? 'text-success' : 'text-danger'?>">
                      $<?=number_format($saldoParcial, 2, '.', ',')?>
                    </strong>
                  </td>
                </tr>
                  <?php } ?>
                </tbody>
                <tfoot class="thead-dark">
                  <tr>
                    <th colspan="2" class="text-right">TOTALES:</th>
                    <th class="text-right">
                      <span class="badge badge-danger">$<?=number_format($totalDebe, 2, '.', ',')?></span>
                    </th>
                    <th class="text-right">
                      <span class="badge badge-success">$<?=number_format($totalHaber, 2, '.', ',')?></span>
                    </th>
                    <th class="text-right">
                      <strong class="<?=($saldoActual >= 0) ? 'text-success' : 'text-danger'?>">
                        $<?=number_format($saldoActual, 2, '.', ',')?>
                      </strong>
                    </th>
                  </tr>
                </tfoot>
              </table>
            </div>
            <!-- /.card-body -->
            <div class="card-footer">
              <a href="clientes" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver a Clientes
              </a>
              <a href="cliente?idCliente=<?=$cliente['idCliente']?>" class="btn btn-info">
                <i class="fas fa-eye"></i> Ver Cliente
              </a>
            </div>
          </div>
          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  
 include('inc/footer.php');
?>
<script>
$(document).ready(function() {
    $('#example3').DataTable({
        stateSave: true,
        pageLength: 50,
        order: [[1, 'desc']], // Ordenar por fecha descendente (más recientes primero)
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
        },
        columnDefs: [
            { className: "text-right", targets: [2, 3, 4] } // Alinear a la derecha columnas numéricas
        ],
        footerCallback: function(row, data, start, end, display) {
            // Actualizar totales en el footer si es necesario
        }
    });
});
</script>