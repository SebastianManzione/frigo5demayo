<?php  include('includes.php');



?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Ventas</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Home</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Listado de ventas</h3>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <form method="GET" class="mb-3">
                <div class="row">
                  <div class="col-md-3">
                    <label>Filtrar por origen:</label>
                    <select name="filtro_origen" class="form-control">
                      <option value="">Todos</option>
                      <option value="vendedor" <?=isset($_GET['filtro_origen']) && $_GET['filtro_origen']=='vendedor'?'selected':''?>>Vendedor</option>
                      <option value="web" <?=isset($_GET['filtro_origen']) && $_GET['filtro_origen']=='web'?'selected':''?>>Web</option>
                      <option value="reparto" <?=isset($_GET['filtro_origen']) && $_GET['filtro_origen']=='reparto'?'selected':''?>>Reparto</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label>Filtrar por estado:</label>
                    <select name="filtro_estado" class="form-control">
                      <option value="">Todos</option>
                      <option value="completada" <?=isset($_GET['filtro_estado']) && $_GET['filtro_estado']=='completada'?'selected':''?>>Completada</option>
                      <option value="pendiente" <?=isset($_GET['filtro_estado']) && $_GET['filtro_estado']=='pendiente'?'selected':''?>>Pendiente</option>
                      <option value="anulada" <?=isset($_GET['filtro_estado']) && $_GET['filtro_estado']=='anulada'?'selected':''?>>Anulada</option>
                    </select>
                  </div>
                  <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
                  </div>
                </div>
              </form>
              <table id="example3" class="table table-sm table-bordered table-hover">
                <thead>
                <tr>
                  <th>N° Venta</th>
                  <th>Fecha</th>
                  <th>Cliente</th>
                  <th>Origen</th>
                  <th>Ref. origen</th>
                  <th>Vendedor</th>
                  <th>Estado</th>
                  <th>Total</th>
                  <th>Ver</th>
                  <th>Exportar</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $totalVentas=0;
                  $ventas=getVentas();
                  $codigosVenta = array_values(array_filter(array_map(function($venta){
                    return trim((string)($venta['codVenta'] ?? ''));
                  }, $ventas)));
                  $balmanzMetaPorCodigo = getBalmanzVentasMetaByCodigos($codigosVenta);
                  // Filtros
                  $filtro_origen = isset($_GET['filtro_origen']) ? $_GET['filtro_origen'] : '';
                  $filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';
                  foreach ($ventas as $key => $value) {
                    if ($filtro_origen && (!isset($value['origen']) || $value['origen'] != $filtro_origen)) continue;
                    if ($filtro_estado && (!isset($value['estado']) || $value['estado'] != $filtro_estado)) continue;
                   $idVenta=$value['idVenta'];
                $total=getTotalVenta($idVenta);
                 $totalVentas+=$total;
              $usuarioVentaArr = isset($value['idUsuario']) ? getUsuario($value['idUsuario']) : [];
              $usuarioVenta = (is_array($usuarioVentaArr) && count($usuarioVentaArr) > 0) ? $usuarioVentaArr[0] : null;
            $estadoVenta= getEstadoVenta($value['idEstadoVenta']);
            $estadoVentaNombre = (is_array($estadoVenta) && count($estadoVenta) > 0 && isset($estadoVenta[0]['nombre_estado'])) ? $estadoVenta[0]['nombre_estado'] : '';
    $claseEstado='';
        $claseTr='';
    switch ($value['idEstadoVenta']) {
      case 4: 
      $claseTr='bg-danger line-through';
       $claseEstado='bg-danger';
        break;    
         case 2:
      $claseTr='';
       $claseEstado='bg-success';
        break;
   case 3:
      $claseTr='';
       $claseEstado='bg-secondary';
        break;
          case 1:
      $claseTr='';
       $claseEstado='bg-warning';
        break;  
         case 0:
      $claseTr='';
       $claseEstado='bg-primary';
        break;
      
      default:
        // code...
        break;
    }
                   ?>
                <tr class="<?=$claseTr;?>">
                  <td class="<?=$claseTr;?>"> <?=$value['codVenta'];?></td>
                  <td data-order="<?=$idVenta?>"> <?=date("d/m/Y | H:i", strtotime($value['fechaAlta']));?> </td>
                  <td>
                    <?=htmlspecialchars($value['nombre']);?> |
                    <?=htmlspecialchars($usuarioVenta['txtCondicionIva2'] ?? 'Consumidor Final')?>
                  </td>
                  <td>
                    <?php
                      if (isset($value['origen'])) {
                        switch ($value['origen']) {
                          case 'vendedor': echo '<span class="badge badge-success"><i class="fas fa-user-tie"></i> Vendedor</span>'; break;
                          case 'web': echo '<span class="badge badge-primary"><i class="fas fa-globe"></i> Web</span>'; break;
                          case 'reparto': echo '<span class="badge badge-warning"><i class="fas fa-truck"></i> Reparto</span>'; break;
                          default: echo '<span class="badge badge-secondary"><i class="fas fa-question"></i> '.ucfirst($value['origen']).'</span>'; break;
                        }
                      } else {
                        echo '<span class="badge badge-light"><i class="fas fa-minus"></i> -</span>';
                      }
                    ?>
                  </td>
                  <td>
                    <?php
                      $codVenta = isset($value['codVenta']) ? (string)$value['codVenta'] : '';
                      $origenVenta = isset($value['origen']) ? strtolower((string)$value['origen']) : '';
                      $metaBalmanz = $balmanzMetaPorCodigo[$codVenta] ?? [
                        'es_balmanz' => ($origenVenta === 'vendedor' && preg_match('/^V\d{14,}$/', $codVenta)),
                        'modo_venta' => '',
                      ];
                      $esBalmanz = !empty($metaBalmanz['es_balmanz']);
                      $modoBalmanz = strtolower((string)($metaBalmanz['modo_venta'] ?? ''));
                      $modoTexto = $modoBalmanz === 'mayorista' ? 'Mayorista' : ($modoBalmanz === 'minorista' ? 'Minorista' : 'Sin dato');
                      $modoClase = $modoBalmanz === 'mayorista' ? 'badge-warning' : ($modoBalmanz === 'minorista' ? 'badge-success' : 'badge-secondary');
                      if ($esBalmanz) {
                        echo '<span class="badge badge-info"><i class="fas fa-cash-register"></i> Balmanz</span> '
                          . '<span class="badge ' . $modoClase . '">' . $modoTexto . '</span><br>'
                          . '<small class="text-muted">' . htmlspecialchars($codVenta) . '</small>';
                      } elseif ($origenVenta !== '') {
                        echo '<small class="text-muted">' . htmlspecialchars($codVenta ?: '-') . '</small>';
                      } else {
                        echo '<span class="text-muted">-</span>';
                      }
                    ?>
                  </td>
                  <td>
                    <?php
                      // Mostrar nombre del vendedor si existe
                      if ($usuarioVenta && isset($usuarioVenta['nombre'])) {
                        echo htmlspecialchars($usuarioVenta['nombre']);
                      } else {
                        echo '-';
                      }
                    ?>
                  </td>
                  <td class="<?=$claseEstado?>"><?=$estadoVentaNombre;?>  </td>
                  <td>$<?=$total;?>  </td>
                  <td>
                    <a class="btn btn-sm btn-primary mb-1" href="venta?idVenta=<?=$idVenta?>"><i class="fas fa-eye"></i> Ver</a>
                    <a class="btn btn-sm btn-info mb-1" href="venta_ticket.php?idVenta=<?=$idVenta?>" title="Ticket rápido" target="_blank"><i class="fas fa-receipt"></i> Ticket</a>
                  </td>  
                  <td><a class="btn btn-sm btn-success" href="ventaExportaExcel?idVenta=<?=$idVenta?>"><i class="far fa-file-excel"></i> Exporta Excel</a></td>
                </tr>
                   <?php
                  } ?>
           
               </tbody>
             <tfoot>
                  <tr>
                    <th></th>    
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>

                    <th></th>
                    
                    <th>Total ventas </th>
                   
                    <th>$<?=$totalVentas;?></th>
               
                  </tr>
                  </tfoot>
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
 <?php  include('inc/footer.php');
?>

<script>
$(document).ready(function() {



    $('#example3').DataTable( {
       stateSave: true,  "pageLength": 50,
       order: [[1, 'desc']]
    
      
    } );
} );
</script>
