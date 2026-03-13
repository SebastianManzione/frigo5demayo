<?php  include('includes.php');

// Obtener todas las etiquetas de impresión
$sql = "SELECT 
          psi.idProductoStockImpresion,
          psi.idProductoStock,
          psi.idProducto,
          psi.unidades,
          psi.vendido,
          psi.detalle,
          psi.fechaAlta,
          psi.impreso,
          p.nombre as nombreProducto,
          p.codProd as codigoProducto
        FROM producto_stock_impresion psi
        INNER JOIN productos p ON psi.idProducto = p.idProducto
        ORDER BY psi.impreso ASC, psi.fechaAlta DESC";

require __DIR__ . "/clases/conexion.php";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$etiquetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Etiquetas de Impresión</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Etiquetas</li>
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
              <h3 class="card-title">
                <i class="fas fa-print mr-2"></i>
                <?php 
                  $pendientes = array_filter($etiquetas, function($e) { return $e['impreso'] === null; });
                  $total = count($etiquetas);
                  $numPendientes = count($pendientes);
                ?>
                Etiquetas: <?=$numPendientes?> pendientes / <?=$total?> total
              </h3>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <?php if (count($etiquetas) > 0): ?>
              <table id="example" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>ID</th>
                  <th>Código</th>
                  <th>Producto</th>
                  <th>Nro Pieza</th>
                  <th>Unidades</th>
                  <th>Vendido</th>
                  <th>Detalle</th>
                  <th>Fecha Alta</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  foreach ($etiquetas as $etiqueta) {
                    $idProductoStockImpresion = $etiqueta['idProductoStockImpresion'];
                    $idProductoStock = $etiqueta['idProductoStock'];
                    $nombreProducto = $etiqueta['nombreProducto'];
                    $codigoProducto = $etiqueta['codigoProducto'];
                    $unidades = $etiqueta['unidades'];
                    $vendido = $etiqueta['vendido'];
                    $detalle = $etiqueta['detalle'];
                    $fechaAlta = $etiqueta['fechaAlta'];
                    $impreso = $etiqueta['impreso'];
                    
                    // Formatear fecha
                    $fecha = new DateTime($fechaAlta);
                    $fechaMostrar = $fecha->format('d/m/Y H:i');
                    
                    // Mostrar nro de pieza con formato p# o guion si es NULL
                    $nroPieza = ($idProductoStock && $idProductoStock > 0) ? 'p#'.$idProductoStock : '-';
                    
                    // Determinar estado y clase de fila
                    $estadoTexto = ($impreso === null) ? '<span class="badge badge-warning">Pendiente</span>' : '<span class="badge badge-success">Impreso</span>';
                    $rowClass = ($impreso === null) ? 'table-warning' : '';
                  ?>
                  <tr class="<?=$rowClass?>">
                    <td><?=$idProductoStockImpresion?></td>
                    <td><?=$codigoProducto?></td>
                    <td><?=$nombreProducto?></td>
                    <td><?=$nroPieza?></td>
                    <td><?=number_format($unidades, 2, ',', '.')?></td>
                    <td><?=$vendido?></td>
                    <td><?=$detalle?></td>
                    <td><?=$fechaMostrar?></td>
                    <td><?=$estadoTexto?></td>
                    <td>
                      <?php if ($impreso === null): ?>
                        <button class="btn btn-sm btn-warning marcar-impresa" 
                                data-id="<?=$idProductoStockImpresion?>" 
                                title="Cancelar impresión">
                          <i class="fas fa-times"></i> Cancelar
                        </button>
                      <?php else: ?>
                        <button class="btn btn-sm btn-primary reimprimir-etiqueta" 
                                data-id="<?=$idProductoStockImpresion?>" 
                                title="Reimprimir etiqueta">
                          <i class="fas fa-redo"></i> Reimprimir
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php } ?>
                </tbody>
              </table>
              <?php else: ?>
                <div class="alert alert-info">
                  <i class="fas fa-info-circle mr-2"></i>
                  No hay etiquetas pendientes de impresión.
                </div>
              <?php endif; ?>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->
        </div>
      </div>
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
<?php include('inc/footer.php');?>

<script>
$(document).ready(function() {
  // Inicializar DataTable
  $('#example').DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "stateSave": true, // Guardar estado (filtros, paginación, búsqueda)
    "language": {
      "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json"
    },
    "order": [[0, "desc"]] // Ordenar por ID descendente (últimas primero)
  });
  
  // Manejar click en botón Cancelar Impresión (usar delegación para DataTables)
  $(document).on('click', '.marcar-impresa', function() {
    var idEtiqueta = $(this).data('id');
    var $boton = $(this);
    
    Swal.fire({
      title: '¿Cancelar impresión?',
      text: "Esta acción marcará la etiqueta como impresa sin imprimirla",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#ffc107',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Sí, cancelar',
      cancelButtonText: 'Volver'
    }).then((result) => {
      if (result.isConfirmed) {
        // Enviar petición AJAX para marcar como impresa (impreso=1)
        $.ajax({
          url: 'marcar_etiqueta_impresa.php',
          method: 'POST',
          data: { idProductoStockImpresion: idEtiqueta, reimprimir: 0 },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              Swal.fire({
                icon: 'success',
                title: 'Listo',
                text: 'La etiqueta ha sido marcada como impresa',
                timer: 1500,
                showConfirmButton: false
              }).then(() => {
                location.reload();
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: response.message || 'No se pudo marcar la etiqueta'
              });
            }
          },
          error: function() {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'Error en la conexión con el servidor'
            });
          }
        });
      }
    });
  });
  
  // Manejar click en botón Reimprimir (usar delegación para DataTables)
  $(document).on('click', '.reimprimir-etiqueta', function() {
    var idEtiqueta = $(this).data('id');
    var $boton = $(this);
    
    Swal.fire({
      title: '¿Reimprimir etiqueta?',
      text: "Esta acción marcará la etiqueta como pendiente para que el sistema la vuelva a imprimir",
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Sí, reimprimir',
      cancelButtonText: 'Cancelar'
    }).then((result) => {
      if (result.isConfirmed) {
        // Enviar petición AJAX para marcar como pendiente (impreso=NULL)
        $.ajax({
          url: 'marcar_etiqueta_impresa.php',
          method: 'POST',
          data: { idProductoStockImpresion: idEtiqueta, reimprimir: 1 },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              Swal.fire({
                icon: 'success',
                title: 'Listo',
                text: 'La etiqueta ha sido marcada para reimpresión',
                timer: 1500,
                showConfirmButton: false
              }).then(() => {
                location.reload();
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: response.message || 'No se pudo marcar la etiqueta'
              });
            }
          },
          error: function() {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'Error en la conexión con el servidor'
            });
          }
        });
      }
    });
  });
});
</script>
