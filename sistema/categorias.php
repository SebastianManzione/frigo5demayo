<?php  include('includes.php');

if (isset($_GET['destacar'])&& is_numeric($_GET['destacar'])) {
  $idCategoria=$_GET['destacar'];
  destacarCategoria($idCategoria);
}

if (isset($_GET['quitarDestacado'])&& is_numeric($_GET['quitarDestacado'])) {
  $idCategoria=$_GET['quitarDestacado'];
  quitarDestacadoCategoria($idCategoria);
}

if (isset($_POST['idCategoria']) && isset($_FILES)){
 $idCategoria=$_POST['idCategoria'];
  updateFotoCategoria($_FILES, $idCategoria);
  
  
}


if (isset($_GET['eliminaFoto'])&& is_numeric($_GET['eliminaFoto'])) {
  $idCategoria=$_GET['eliminaFoto'];
$nombre_fichero = '../categoria_foto/'.$idCategoria.'.png';
unlink($nombre_fichero);
}
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Categorías</li>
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
              <h3 class="card-title">Categorías</h3>
              <div class="float-right">
    


<a class="btn btn-sm btn-success" type="submit" name="clonar" href="categoria_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>IdCategoria</th>
                  <th>Nombre</th>
                
                  <th>Acción</th>
                  <th>Acción</th>
                  <th>Destacar</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
             
                  $categorias=(getCategorias());
                  foreach ($categorias as $key => $value) {
                                      $idCategoria=$value['idCategoria'];
                                  
          $btnDestacar='<a class="btn btn-info btn-sm" href="categorias?destacar='.$idCategoria.'"><i class="fas fa-arrow-up"></i> Destacar</a>';
          if ($value['destacar']==1) {
            $btnDestacar='<a class="btn btn-danger btn-sm" href="categorias?quitarDestacado='.$idCategoria.'"><i class="fas fa-times"></i> Ocultar</a>';
          }
                                     // print_r($idCategoria);
$nombre_fichero = '../categoria_foto/'.$idCategoria.'.png';
$foto="";
if (file_exists($nombre_fichero)) {

  $foto=

   <<<HTML

<label> $idCategoria</label>
   <img src="$nombre_fichero" class="img-thumbnail" width="50" height="50">
<a class="btn " href="categorias?eliminaFoto=$idCategoria"><i class="fas fa-times"></i></a>
HTML;


}
else{
            $foto=


          <<<HTML
<label> $idCategoria</label>
<form enctype="multipart/form-data" method="post" class="form-group">

  <input type="hidden" name="idCategoria" value="$idCategoria">
  <input type="file" name="file" class="form-control-sm">
  <button class="btn btn-xs btn-success"><i class="fas fa-save"></i> Guardar</button>
</form>

HTML;
}


                    
                   ?>
                 
                <tr>
     
                  <td><?=$foto?>      </td>
                  <td><?=$value['nombre'];?>  </td> 
          
                  <td><a class="btn btn-info btn-sm" href="categoriasSub?idCategoria=<?=$idCategoria;?>" ><i class="fas fa-eye"></i> Ver</a></td>
                   <td><a class="btn btn-success btn-sm" href="categoria?idCategoria=<?=$idCategoria;?>" ><i class="fas fa-edit"></i> Editar</a></td>
                   <td> <div class = "input-group input-group-xs"><?=$btnDestacar?></div></td>
                 
              
                 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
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
<script type="text/javascript">

function calcula(){
calculaDiff();
}

function calculaDiff(){
      var pIngreso = $('#pIngreso').val();
    var pEgreso = $('#pEgreso').val();
    var diferencia= pIngreso - pEgreso;
    var litrosProducto= (diferencia*1)/0.91
         $('#diferencia').val(diferencia.toFixed(2));
         $('#litrosProducto').val(litrosProducto.toFixed(2));
}

  $(function () {
    $("#example").DataTable({
    
     "pagingType": "numbers",
      "paging": true,
      "searching": true,
      "ordering": true,
      "info": false,
      "savestate": true;
        "lengthMenu": [[ 50, 1, 5, 10, -1], [50 ,1, 5, 10,  "All"]],
        language: {
        info: '',
        infoEmpty: 'No records available',
        infoFiltered: '(filtered from _MAX_ total records)',
        lengthMenu: 'Ver _MENU_ categorias',
        zeroRecords: 'Nothing found - sorry',
        search: 'Buscar por nombre: '
    }
    });

  });
</script>
<script src="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>