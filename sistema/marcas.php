<?php  include('includes.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre_empresa'])){


$data=["colorFondo"=>$_POST['colorFondo'], "nombre_empresa"=>$_POST['nombre_empresa']];
$resul=insertarOActualizar($data, 'config', 'idConfig', 1);

}
$config=getConfig();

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
              <li class="breadcrumb-item active">Productos</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
   <section class="content">
      <div class="container-fluid">
        <!-- SELECT2 EXAMPLE -->
        <div class="card card-default">
          <div class="card-header">
            <h3 class="card-title">Configuracion Site</h3>

            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
              </button>
              <button type="button" class="btn btn-tool" data-card-widget="remove">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>
          <form method="post"  enctype="multipart/form-data">
            <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre empresa</label>
                    <input type="text" class="form-control" name="nombre_empresa" value="<?=$config['nombre_empresa']?>">
                  </div>  
                 <div class="form-group">
                    <label for="exampleInputEmail1">Color fondo site</label>
                    <input type="color"  name="colorFondo" value="<?=$config['colorFondo']?>" />

                   
                  </div>
                <?php foreach ($marcas as $key => $marca) {
                 ?>
                 <div class=" card border border-light rounded">
                                 <div class="form-group">
                    <b for="exampleInputEmail1"><?=$marca['nombre']?></b>
               
       <div class="form-group">
                    <a class="btn-sm btn-info" href="marcas_foto_alta?idMarca=<?=$marca['idMarca']?>">Editar Banners <?=$marca['nombre']?></a>
                     <a class="btn-sm btn-info" href="marcas_foto_orden?idMarca=<?=$marca['idMarca']?>">Editar Orden Banners <?=$marca['nombre']?></a>
                     <a class="btn-sm btn-info" href="marcas_logo_alta?idMarca=<?=$marca['idMarca']?>">Editar Logo <?=$marca['nombre']?></a>
                    <div class="input-group">
                          <label >Logo marca</label>
                      
                      
               
                     
                    </div>
                  </div>

                 </div>
          


                 <?php
                } ?>
       
               
                </div>
                <button class="btn btn-success" >Guardar Cambios</button>
                </form>
          <!-- /.card-body -->
          <div class="card-footer">
          
          </div>
        </div>
        <!-- /.card -->



        <!-- /.row -->
   
        <!-- /.row -->
      </div>
      <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
<script type="text/javascript" src="js/js.js">

</script>
