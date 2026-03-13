<?php  include('includes.php');

if (isset($_GET['idMarca'])) {

  $idMarca=$_GET['idMarca'];
  $marca=getMarca($idMarca)[0];

 if ( empty($marca) ) {
   alertar("Marca no existente", "error");
   exit();

 }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST'){

foreach ($_FILES as $key => $value) {
  echo "string";
}

  if ( $_FILES['file']['name'][0] != '') {
    borraFoto('marca_foto', $idMarca, 'idMarca');
   $resu=altaFotos($_FILES, $idMarca,'marca_foto','idMarca');
if ($resu) {
  alertar("Fotos guardadas con exito", "success");
  
}
  }

  if (isset($_POST['eliminar'])) {
    $idAEliminar=$_POST['eliminar'];
  
 $resu=borraFoto('marca_banners', $idAEliminar, 'idBanner');
    alertar("Foto borrada con exito", "warning");
  }



}
/*
$nombre=$_POST['nombre'];
$descripcion=$_POST['descripcion'];
$descripcionCorta=$_POST['descripcionCorta'];
$descripcion=$_POST['descripcion'];
$precio=$_POST['precio'];
$stock=$_POST['stock'];
$activo=0;
$resu1=altaProducto(1, $nombre, $descripcionCorta, $descripcion, $activo, $precio, $stock); //a altaProducto en el primer campo le pasamos 1 para insert o 0 para update

if($resu1){
  alertar("Producto guardado correctamente con el nro: ".$resu1, "success");
  redireccionarLento('Productos');
}

}*/
?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Fotos marca <?=$marca['nombre']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Fotos marca <?=$marca['nombre']?></li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
   


    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <!-- left column -->
          <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Fotos</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->

                <div class="card-body">
                    <div class="col-12 col-sm-6">
              <h3 class="d-inline-block d-sm-none"><?=$marca['nombre'];?></h3>
                <form method="post" enctype="multipart/form-data">
         
                       <input type="file" name="file[]" multiple>   
                       <button class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Guardar </button>
              
  
                <?php $fotos=getBannersMarca($idMarca);
               
             
                ?>
               
          
              <div class="col-12 product-image-thumbs">
                <?php foreach ($fotos as $key => $value) {
                      $foto="../marca_banners/".$value['nombre'];
                  ?>
   


                      <div class="product-image-thumb" style="height: 150px; width:150px;">
                  
                        <div class="form-group">
                      

             <img src="../marca_banners/<?=$foto;?>">
                                 
                                   <?php if ($value['nombre']!="default.jpg") { ?>

<p>
  <button class="btn btn-sm btn-danger" name="eliminar" value="<?=$value['idBanner']?>">Eliminar</button>
</p>

               
              
                <?php } ?>
                        </div>
                 
                        
                     
                   


   </div>
                  <?php
                } ?>
               
              </div>
            </form>
            </div>
        
                 
                </div>
                <!-- /.card-body -->
          
              <div class="col-3">
               <a class="btn btn-warning" href="marcas"><i class="fas fa-arrow-left"></i> Volver</a> 
              </div>
              
            </div>
            <!-- /.card -->
            </div>
          <!--/.col (left) -->
          <!-- right column -->
          <div class="col-md-6">

          </div>
          <!--/.col (right) -->
        </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->






    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
<script>
    $('#main-sidebar').css("display", "none");
  var archivos= [];
/*  Dropzone.options.myGreatDropzone = { // camelized version of the `id`
    paramName: "file", // The name that will be used to transfer the file
    maxFilesize: 2, // MB
    addRemoveLinks: true,
    accept: function(file, done) {
      if (file.name == "justinbieber.jpg") {

      }
      else { done();
      console.log ('asdsad');
       }
   
    }
  };
*/



</script>