<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['activo']) ){

  setProductoActivo($_POST['activo'], $_POST['idProducto']);


}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tienda']) ){

  setProductoTienda($_POST['tienda'], $_POST['idProducto']);


}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['destacado']) ){
  


  setProductoDestacado($_POST['destacado'], $_POST['idProducto']);

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['enviar_tv']) ){
  setProductoEnTv($_POST['enviar_tv'], $_POST['idProducto']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar']) ){


$resu=borraProducto($_POST['idProducto']);
if ($resu) {
  alertar("Producto eliminado correctamente", "success");
}
}


?>
<style>
  #example1 th.col-precio,
  #example1 td.col-precio {
    min-width: 170px;
    width: 170px;
    white-space: nowrap;
  }

  #example1 .precio-input-group {
    min-width: 150px;
    width: 100%;
    flex-wrap: nowrap;
  }

  #example1 .precio-input-group .input-group-text {
    min-width: 48px;
    justify-content: center;
    font-weight: 700;
  }

  #example1 .precio-input {
    min-width: 95px;
    width: 100%;
    text-align: right;
    font-weight: 700;
  }
</style>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-box"></i> Gestión de Productos</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Productos</li>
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
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado de Productos</h3>
              <div class="card-tools">
                <a class="btn btn-success" href="producto_alta"> 
                  <i class="fas fa-plus"></i> Nuevo Producto
                </a>
                <a class="btn btn-warning" href="productos_precios"> 
                  <i class="fas fa-tags"></i> Precios masivos
                </a>
                <a class="btn btn-info" href="stock_general"> 
                  <i class="fas fa-warehouse"></i> Ver Stock
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table table-sm table-bordered table-hover table-striped">
                <thead class="bg-dark">
                <tr>
                  <th style="width: 50px;">Foto</th>
                  <th>Nombre</th>
                  <th>Detalle</th>
                  <th class="col-precio">Precio $</th>
                  <th style="width: 80px;">Stock</th>
                  <th style="width: 70px;">Activo</th>
                  <th style="width: 90px;">Destacado</th>
                  <th style="width: 70px;">Tienda</th>
                  <th style="width: 150px;">Acciones</th>
                </tr>
                </thead>
                <tbody></tbody>
             </table>
               <tfoot>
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
<script type="text/javascript" src="js/js.js">

</script>
<script>
jQuery.fn.DataTable.ext.type.search.string = function ( data ) {
    return ! data ?
        '' :
        typeof data === 'string' ?
            data
                .replace( /έ/g, 'ε')
                .replace( /ύ/g, 'υ')
                .replace( /ό/g, 'ο')
                .replace( /ώ/g, 'ω')
                .replace( /ά/g, 'α')
                .replace( /ί/g, 'ι')
                .replace( /ή/g, 'η')
                .replace( /\n/g, ' ' )
                .replace( /[áÁ]/g, 'a' )
                .replace( /[éÉ]/g, 'e' )
                .replace( /[íÍ]/g, 'i' )
                .replace( /[óÓ]/g, 'o' )
                .replace( /[úÚ]/g, 'u' )
                .replace( /ê/g, 'e' )
                .replace( /î/g, 'i' )
                .replace( /ô/g, 'o' )
                .replace( /è/g, 'e' )
                .replace( /ï/g, 'i' )
                .replace( /ü/g, 'u' )
                .replace( /ã/g, 'a' )
                .replace( /õ/g, 'o' )
                .replace( /ç/g, 'c' )
                .replace( /ì/g, 'i' ) :
            data;
};

  jQuery(document).ready(function() {
      var table = jQuery('#example1').DataTable({
        processing: true,
        serverSide: true,
        stateSave: true,
        pageLength: 25,
        order: [[1, 'asc']],
        ajax: {
          url: './ctrl/ctrl_productos.php',
          type: 'POST',
          data: function(d){
            d.datatable_productos = 1;
          }
        },
        columnDefs: [
          { targets: [0,4,5,6,7,8], orderable: false, searchable: false },
          { targets: [0,4,5,6,7], className: 'text-center' }
        ],
      });

      if (jQuery.fn.dataTable && jQuery.fn.dataTable.Responsive) {
        new jQuery.fn.dataTable.Responsive(table);
      }
 
      // Remove accented character from search input as well
      jQuery('#example1_filter input').keyup( function () {
        table
          .search(
            jQuery.fn.DataTable.ext.type.search.string( this.value )
          )
          .draw();
      } );
      
      // Activar tooltips de Bootstrap
      jQuery('[data-toggle="tooltip"]').tooltip();

      jQuery('#example1').on('draw.dt', function() {
        jQuery('[data-toggle="tooltip"]').tooltip();
      });

      function renderEstadoFila($row, estado) {
        const id = parseInt(estado.idProducto || 0, 10);
        const activo = parseInt(estado.activo || 0, 10) === 1;
        const tienda = parseInt(estado.tienda || 0, 10) === 1;
        const destacado = parseInt(estado.destacado || 0, 10) === 1;
        const enTv = parseInt(estado.en_tv || 0, 10) === 1;

        const btnActivo = activo
          ? `<button type="button" class="btn btn-sm btn-success js-prod-action" data-action="activo" data-value="0" data-id="${id}" title="Activo - Click para desactivar"><i class="fas fa-check-circle"></i></button>`
          : `<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="activo" data-value="1" data-id="${id}" title="Inactivo - Click para activar"><i class="fas fa-times-circle"></i></button>`;

        const btnTienda = tienda
          ? `<button type="button" class="btn btn-sm btn-info js-prod-action" data-action="tienda" data-value="0" data-id="${id}" title="En tienda - Click para ocultar"><i class="fas fa-store"></i></button>`
          : `<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="tienda" data-value="1" data-id="${id}" title="No visible - Click para mostrar"><i class="fas fa-store-slash"></i></button>`;

        const btnDestacado = !tienda
          ? `<span class='text-muted'>-</span>`
          : (destacado
            ? `<button type="button" class="btn btn-sm btn-warning js-prod-action" data-action="destacado" data-value="0" data-id="${id}" title="Destacado - Click para quitar"><i class="fas fa-star"></i></button>`
            : `<button type="button" class="btn btn-sm btn-outline-warning js-prod-action" data-action="destacado" data-value="1" data-id="${id}" title="No destacado - Click para destacar"><i class="far fa-star"></i></button>`);

        const btnTv = enTv
          ? `<button type="button" class="btn btn-sm btn-danger js-prod-action js-tv-btn" data-action="enviar_tv" data-value="0" data-id="${id}" title="Quitar de TV"><i class="fas fa-tv"></i></button>`
          : `<button type="button" class="btn btn-sm btn-outline-danger js-prod-action js-tv-btn" data-action="enviar_tv" data-value="1" data-id="${id}" title="Enviar a TV"><i class="fas fa-tv"></i></button>`;

        const $cells = $row.children('td');
        if ($cells.length >= 9) {
          jQuery($cells[5]).html('<div class="col-ajax-activo">' + btnActivo + '</div>');
          jQuery($cells[6]).html('<div class="col-ajax-destacado">' + btnDestacado + '</div>');
          jQuery($cells[7]).html('<div class="col-ajax-tienda">' + btnTienda + '</div>');
          const $acciones = jQuery($cells[8]);
          const $tvWrap = $acciones.find('.js-tv-wrap');
          if ($tvWrap.length) {
            $tvWrap.html(btnTv);
          }
        } else {
          $row.find('.col-ajax-activo').html(btnActivo);
          $row.find('.col-ajax-destacado').html(btnDestacado);
          $row.find('.col-ajax-tienda').html(btnTienda);
          $row.find('.js-tv-wrap').html(btnTv);
        }
      }

      function accionProductoAjax($btn) {
        const idProducto = parseInt($btn.data('id') || 0, 10);
        const accion = String($btn.data('action') || '');
        const valor = parseInt($btn.data('value') || 0, 10);
        if (!idProducto || !accion) return;

        let $row = $btn.closest('tr');
        if ($row.hasClass('child')) {
          $row = $row.prev();
        }
        $btn.prop('disabled', true);

        jQuery.ajax({
          url: './ctrl/ctrl_productos.php',
          method: 'POST',
          dataType: 'json',
          data: { accion, idProducto, valor },
          success: function(resp) {
            if (resp && resp.ok && resp.estado) {
              renderEstadoFila($row, resp.estado);
              if (!$row || !$row.length) {
                table.ajax.reload(null, false);
              }
            } else {
              Swal.fire('Error', (resp && resp.error) ? resp.error : 'No se pudo aplicar la acción', 'error');
              $btn.prop('disabled', false);
            }
          },
          error: function() {
            Swal.fire('Error', 'Fallo de conexión al guardar cambios', 'error');
            $btn.prop('disabled', false);
          }
        });
      }

      jQuery('#example1 tbody').on('click', '.js-prod-action', function() {
        accionProductoAjax(jQuery(this));
      });
  } );



  function updatePrecioProducto(idProducto, precioMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioMayorista": precioMayorista}; 
  jQuery.post("./ctrl/ctrl_productos.php",
 parametros,
  function(data, status){
   console.log(data)
    if (data==1) {
    
  Swal.fire('Actualizado con exito', 'Producto actualizado con exito', 'success');
      }
  });
} 

 function updatePrecioProductoUsd(idProducto, precioUsdMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioUsdMayorista": precioUsdMayorista}; 
  jQuery.post("./ctrl/ctrl_productos.php",
 parametros,
  function(data, status){
   console.log(data)
    if (data==1) {
    
  Swal.fire('Actualizado con exito', 'Producto actualizado con exito', 'success');
      }
  });
}
</script>
<script type="text/javascript">
  function subir(){
jQuery('form#myForm').submit();

  }
</script>

<script type="text/javascript">

//esto es para que al apretar tab pase desde un txtPrecio a otro
// Selecciona todos los elementos <input> dentro del formulario
const inputs = document.querySelectorAll('.txtPrecio');

// Itera sobre cada <input> para agregar el listener
inputs.forEach(input => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
const inputs = document.querySelectorAll('.txtPrecio');
            e.preventDefault(); // Evita el comportamiento por defecto del Tab
            // Obtiene el siguiente <input> basado en el orden en el que aparecen en el HTML
            const nextIndex = Array.prototype.indexOf.call(inputs, input) + 1;
            console.log(nextIndex)
            if (nextIndex < inputs.length) {
              console.log(inputs[nextIndex] )
                inputs[nextIndex].focus(); // Cambia el foco al siguiente campo
            } else {
                inputs[0].focus(); // Si es el último campo, vuelve al primero
            }
        }
    });
});





</script>