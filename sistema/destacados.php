<?php  include('includes.php');


if ($_SERVER['REQUEST_METHOD'] == 'POST'){

foreach ($_POST['arr'] as $key => $value) {

  
  $idPost=$value['idPost'];
  $orden=$value['orden'];
  updateOrdenPost($orden, $idPost);
  alertar("Se actualizo el orden con exito", "success");
}






}
 
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Destacados</h1>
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
              <h3 class="card-title">Destacados</h3>
             
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <form method="post">
              <table id="" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>Nro</th>
                  <th>Titulo</th>
               <th>Accion</th>
               <th>Orden</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $posts=getPostsPaginaPrincipal();
                  $contador=0;
                  foreach ($posts as $key => $value) {
                    $idPost=$value['idPost'];
                    $destacado=$value['pagina_principal'];
                   ?>
                <tr>
               
                  <td><?=$idPost;?>  </td>
                  <td><?=$value['titulo'];?>  </td>
              <td><a class="btn btn-sm btn-info" href="post_ver?idPost=<?=$idPost?>">Editar</a></td>

              <td>
<input type="hidden" name="arr[<?=$contador?>][idPost]" value="<?=$idPost?>">
<input type="number" name="arr[<?=$contador?>][orden]" value="<?=$value['orden']?>">

  
  <input type="hidden" name="idRubro" value="<?=$idRubro?>">
  
 

                </td>
                 
                </tr>
                   <?php
                 $contador++; } ?>
           
               </tbody>
               <tfoot>

                </tfoot>

              </table><button class="btn btn-success">Guardar cambios</button>
            </form>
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
