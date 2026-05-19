<?php include('includes.php');
require_once __DIR__ . '/inc/choferes_reparto.php';

asegurarAsignacionChoferVehiculoSchema();
$datosVehiculos = obtenerVehiculosConChoferAsignado();
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-truck"></i> Gestión de Vehículos</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Vehículos</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
  <section class="content">
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado de Vehículos</h3>
              <div class="card-tools">
                <a class="btn btn-sm btn-success" href="vehiculo_alta">
                  <i class="fas fa-plus"></i> Nuevo Vehículo
                </a>
                <a class="btn btn-sm btn-primary" href="usuarios">
                  <i class="fas fa-user-plus"></i> Reparto
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <?php 
                $datos = $datosVehiculos;
                if (empty($datos)) : ?>
                  <div class="alert alert-warning mb-0">
                    <i class="fas fa-info-circle"></i> No hay vehículos registrados. Creá uno con el botón "Nuevo Vehículo" para comenzar a asignar stock.
                  </div>
              <?php else: ?>
              <div class="row">
                <?php foreach ($datos as $key => $value) {
                  $idVehiculo = $value['idVehiculo'];
                  $estadisticas = getEstadisticasVehiculo($idVehiculo);
                  $productosEnStock = $estadisticas['stock']['productosUnicos'] ?? 0;
                  $valorStockRaw = $estadisticas['stock']['valorStock'] ?? 0;
                  $valorStock = is_numeric($valorStockRaw) ? $valorStockRaw : 0;
                  
                  // Token activo
                  $token = consultar(['idVehiculo'=>$idVehiculo], 'SELECT * FROM chofer_token WHERE idVehiculo = :idVehiculo AND activo = 1 ORDER BY fechaCreacion DESC LIMIT 1');
                  $tokenActivo = !empty($token) ? $token[0] : null;
                  $tokenExpirado = false;
                  if ($tokenActivo && !empty($tokenActivo['fechaExpiracion'])) {
                    $tokenExpirado = strtotime($tokenActivo['fechaExpiracion']) < time();
                  }
                  
                  // Color del card según stock
                  $cardColor = $productosEnStock > 5 ? 'success' : ($productosEnStock > 0 ? 'warning' : 'secondary');
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                  <div class="card card-outline card-<?=$cardColor?> shadow-sm" style="min-height:320px;">
                    <div class="card-body text-center">
                      <div class="mb-3">
                        <i class="fas fa-truck fa-4x text-<?=$cardColor?>"></i>
                      </div>
                      <h5 class="font-weight-bold mb-1"><?=htmlspecialchars($value['patente'])?></h5>
                      <p class="text-muted small mb-3"><?=htmlspecialchars($value['descripcion'])?></p>
                          <div class="mb-2" style="min-height:40px;">
                            <?php if (intval($value['idUsuarioChoferAsignado'] ?? 0) > 0) { ?>
                              <span class="badge badge-success"><i class="fas fa-user"></i> <?=htmlspecialchars($value['choferNombre'])?></span>
                              <?php if (!empty($value['choferCelular'])) { ?><div class="small text-muted mt-1"><?=htmlspecialchars($value['choferCelular'])?></div><?php } ?>
                            <?php } else { ?>
                              <span class="badge badge-secondary">Sin reparto asignado</span>
                            <?php } ?>
                          </div>
                      
                      <div class="row mb-2">
                        <div class="col-6 border-right">
                          <div class="text-muted small">Productos</div>
                          <div class="font-weight-bold"><?=$productosEnStock?></div>
                        </div>
                        <div class="col-6">
                          <div class="text-muted small">Valor Stock</div>
                          <div class="font-weight-bold">$<?=number_format($valorStock,0,'.',',')?></div>
                        </div>
                      </div>
                      
                    </div>
                    <div class="card-footer p-2">
                      <div class="btn-group btn-group-sm d-flex" role="group">
                        <a class="btn btn-primary flex-fill" href="vehiculo_stock?idVehiculo=<?=$idVehiculo?>" data-toggle="tooltip" title="Stock">
                          <i class="fas fa-boxes"></i>
                        </a>
                        <a class="btn btn-warning flex-fill" href="vehiculo?idVehiculo=<?=$idVehiculo?>" data-toggle="tooltip" title="Editar">
                          <i class="fas fa-edit"></i>
                        </a>
                        <a class="btn btn-info flex-fill" href="vehiculo_movimientos?idVehiculo=<?=$idVehiculo?>" data-toggle="tooltip" title="Movimientos">
                          <i class="fas fa-history"></i>
                        </a>
                      </div>
                      <div class="btn-group btn-group-sm d-flex mt-1" role="group">
                        <a class="btn btn-secondary flex-fill" href="vehiculo_clientes.php?idVehiculo=<?=$idVehiculo?>" data-toggle="tooltip" title="Clientes">
                          <i class="fas fa-user-friends"></i>
                        </a>
                        <a class="btn btn-dark flex-fill" href="usuarios?idVehiculo=<?=$idVehiculo?>" data-toggle="tooltip" title="Asignar reparto">
                          <i class="fas fa-id-badge"></i>
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
                <?php } ?>
              </div>
              <?php endif; ?>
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
    $('[data-toggle="tooltip"]').tooltip();
});
</script>