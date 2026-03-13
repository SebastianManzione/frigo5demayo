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

  if (isset($_FILES['file']) && $_FILES['file']['name'][0] != '') {
   $resu=altaFotos($_FILES, $idMarca,'marca_banners', 'idMarca');
if ($resu) {
  alertar("Fotos guardadas con exito", "success");
  
}
  }

  if (isset($_POST['eliminar'])) {
    $idAEliminar=$_POST['eliminar'];
  
 $resu=borraFoto('marca_banners', $idAEliminar, 'idBanner');
    alertar("Foto borrada con exito", "warning");
  }  
  $activo=0;
  if (isset($_POST['link'])) {
    $link=$_POST['link'];
    if (isset($_POST['activo'])) {
     $activo=1;
    }
  
  $data=['link'=>$_POST['link'], 'activo'=>$activo];
  
 $resu=insertarOActualizar($data,'marca_banners', 'idBanner', $_POST['idBanner']);
    alertar("Link actualizado con exito", "success");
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
 <script src="https://unpkg.com/htmx.org@1.9.2"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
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
                  </form>

<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/@shopify/draggable@1.0.0-beta.8/lib/draggable.bundle.js"></script>
  <script>
const sortable = new Draggable.Sortable(
    document.querySelector('#xxx'), {
      draggable: 'span',
    }
  )
  sortable.on('sortable:start', () => {
    console.log('sortable:start')
  })
  sortable.on('sortable:sort', () => {
    console.log('sortable:sort')
  })
  sortable.on('sortable:sorted', () => {
    console.log('sortable:sorted')
  })
  sortable.on('sortable:stop', () => {
    console.log('sortable:stop')
  })


</script>
                <?php $fotos=getAllBannersMarca($idMarca);
               
             
                ?>
               
     
              <div class="col-12 product-image-thumbs" >
<ul class="list-group" >

     <table>

<div id="xxx">
  

                <?php foreach ($fotos as $key => $value) {
                    $activo='';
                  if($value['activo']){
                    $activo='checked';

                  }
                      $foto="../marca_banners/".$value['nombre'];
                  ?>
             <tr  data-index="<?=$value['idBanner']?>" data-position="<?=$value['orden']?>">
    <form method="post">   
 
       
                    <li class="list-group-item" style="border: 1px solid black;">
      <input type="hidden" name="idBanner" value="<?=$value['idBanner']?>">
                  <label>link</label>
   <input type="text" name="link" value="<?=$value['link']?>">
 <img src="../marca_banners/<?=$foto;?>" style="height: 150px; width:500px;">





                                 <div class="form-inline">
                                   <label>Activo</label>
 <input type="checkbox" name="activo" value="" <?=$activo?>>
                                                    <?php if ($value['nombre']!="default.jpg") { ?>

  <button style="margin-left: 25px;" class="btn btn-sm btn-info" name="guardar" value="<?=$value['idBanner']?>">Guardar</button>
    <button style="margin-left: 10px;" class="btn btn-sm btn-danger" name="eliminar" value="<?=$value['idBanner']?>">Eliminar</button>
                <?php } ?>

                                 </div>
                  
  </li>
      

  


                   
                  
                        
             
                        
             </form>       
      </tr>
                  <?php
                } ?> 

                   </table>
                </ul>
              </div>
       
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