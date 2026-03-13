<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['idCategoria'])&& is_numeric($_GET['idCategoria'])){
$idCategoria=$_GET['idCategoria'];
$categoria=getCategoria($idCategoria);
if(count($categoria)!=1){
    alertarNew("La categoria no existe", "La categoria no existe por favor intente nuevamente", "warning");
    redireccionarLento("categorias");
    exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idCategoria'])&& is_numeric($_POST['idCategoria'])){
$idCategoria=$_POST['idCategoria'];
$categoria=getCategoria($idCategoria);
if ($categoria[0]['idCategoriaPadre']==0) {
     $data=["idCategoria"=>$_POST['idCategoria'],  "nombre"=>$_POST['nombre']];
      $resul=insertarOActualizar($data, 'categorias', 'idCategoria', $idCategoria);
      if($resul){ alertarNew('Actualizado correctamente', 'Categoria actualizada con exito', 'success');  }
}
else{
$data=["idCategoria"=>$_POST['idCategoria'], "idCategoriaPadre"=>$_POST['idCategoriaPadre'], "nombre"=>$_POST['nombre']];
      $resul=insertarOActualizar($data, 'categorias', 'idCategoria', $idCategoria);
      if($resul){ alertarNew('Actualizado correctamente', 'Categoria actualizada con exito', 'success');  }
}




 
    $categoria=getCategoria($idCategoria);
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
              <li class="breadcrumb-item active">Categorias</li>
              <li class="breadcrumb-item active">Editar Categoria</li>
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
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Editar categoría</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" class="dropzone">
                <input type="hidden" name="idCategoria" value="<?=$idCategoria?>">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre" value="<?=$categoria[0]['nombre']?>">
                  </div>
           
 
                
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
              <a class="btn btn-warning" href="categorias"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                </div>
              </form>
            </div>
         
     
          <!-- ./col -->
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
