<?php include('includes.php');

// Obtener estadísticas de clientes
$totalClientes = consultar([], 'SELECT COUNT(*) as total FROM clientes')[0]['total'] ?? 0;
$clientesCtaCte = consultar([], 'SELECT COUNT(*) as total FROM clientes WHERE ctaCte = 1')[0]['total'] ?? 0;

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-users"></i> Gestión de Clientes</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Clientes</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Estadísticas -->
        <div class="row mb-3">
          <div class="col-lg-4 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$totalClientes?></h3>
                <p>Total Clientes</p>
              </div>
              <div class="icon">
                <i class="fas fa-users"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=$clientesCtaCte?></h3>
                <p>Con Cuenta Corriente</p>
              </div>
              <div class="icon">
                <i class="fas fa-file-invoice-dollar"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 style="color: white;"><?=($totalClientes - $clientesCtaCte)?></h3>
                <p style="color: white;">Sin Cuenta Corriente</p>
              </div>
              <div class="icon">
                <i class="fas fa-shopping-cart"></i>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Tabla de clientes -->
        <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado de Clientes</h3>
              <div class="card-tools">
                <a class="btn btn-success btn-sm" href="cliente_alta">
                  <i class="fas fa-user-plus"></i> Nuevo Cliente
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead class="thead-dark">
                <tr>
                  <th><i class="fas fa-hashtag"></i> ID</th>
                  <th><i class="fas fa-user"></i> Nombre</th>
                  <th><i class="fas fa-phone"></i> Teléfono</th>
                  <th><i class="fas fa-map-marker-alt"></i> Dirección</th>
                  <th><i class="fas fa-calendar"></i> Fecha Alta</th>
                  <th><i class="fas fa-tag"></i> Estado</th>
                  <th><i class="fas fa-balance-scale"></i> Saldo Cta Cte</th>
                  <th><i class="fas fa-cogs"></i> Acciones</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $datos = get('clientes');
                  foreach ($datos as $key => $value) {
                    $idCliente = $value['idCliente'];
                    
                    // Badge de cuenta corriente
                    $badgeEstado = '';
                    if ($value['ctaCte'] == 1) {
                      $saldo = (float)($value['saldoCtaCte'] ?? 0);
                      if ($saldo > 0) {
                        $badgeEstado = '<span class="badge badge-danger">Debe $' . number_format($saldo, 0, '.', ',') . '</span>';
                      } elseif ($saldo < 0) {
                        $badgeEstado = '<span class="badge badge-success">A favor $' . number_format(abs($saldo), 0, '.', ',') . '</span>';
                      } else {
                        $badgeEstado = '<span class="badge badge-success">Cta Cte</span>';
                      }
                    } else {
                      $badgeEstado = '<span class="badge badge-secondary">Contado</span>';
                    }
                  ?>
                <tr>
                  <td data-order="<?= $idCliente ?>"><small class="text-muted">#<?= $idCliente ?></small></td>
                  <td><strong><?=htmlspecialchars($value['nombre'])?></strong></td>
                  <td><?=htmlspecialchars($value['telefono'] ?? '-')?></td>
                  <td><?=htmlspecialchars($value['direccion'] ?? '-')?></td>
                  <td><?=date('d/m/Y', strtotime($value['fechaAlta']))?></td>
                  <td><?=$badgeEstado?></td>
                  <?php
                    $saldoVal = (float)($value['saldoCtaCte'] ?? 0);
                    if ($value['ctaCte'] != 1) {
                      $saldoHtml = '<span class="text-muted">—</span>';
                      $saldoOrder = 0;
                    } elseif ($saldoVal > 0) {
                      $saldoHtml = '<span class="text-danger font-weight-bold">$' . number_format($saldoVal, 2, ',', '.') . '</span>';
                      $saldoOrder = $saldoVal;
                    } elseif ($saldoVal < 0) {
                      $saldoHtml = '<span class="text-success font-weight-bold">$' . number_format(abs($saldoVal), 2, ',', '.') . '</span>';
                      $saldoOrder = $saldoVal;
                    } else {
                      $saldoHtml = '<span class="text-muted">$0</span>';
                      $saldoOrder = 0;
                    }
                  ?>
                  <td data-order="<?= $saldoOrder ?>"><?= $saldoHtml ?></td>
                  <td>
                    <div class="btn-group btn-group-sm" role="group">
                      <a class="btn btn-info" href="cliente?idCliente=<?=$idCliente?>" title="Ver detalles">
                        <i class="fas fa-eye"></i>
                      </a>
                      <?php if ($value['ctaCte'] == 1) { ?>
                        <a class="btn btn-success" href="ctaCte?idCliente=<?=$idCliente?>" title="Cuenta corriente">
                          <i class="fas fa-file-invoice-dollar"></i>
                        </a>
                      <?php } ?>
                    </div>
                  </td>
                </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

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
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
        },
        columnDefs: [
            { orderable: false, targets: 7 } // Deshabilitar ordenamiento en columna de acciones
        ],
        dom: 'Bfrtip',
        buttons: [
            {
                extend: 'excel',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6] // Exportar todas excepto acciones
                }
            },
            {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6]
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Imprimir',
                className: 'btn btn-info btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6]
                }
            }
        ]
    });
});
</script>