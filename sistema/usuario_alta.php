<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST'){

$nombre=$_POST['nombre'];

$email=$_POST['email'];
$clave=$_POST['contrasena'];
$rol = isset($_POST['rol']) ? (int)$_POST['rol'] : 5;
$idUsuario=altaUsuario($nombre, $email, $clave, $rol);
$data=['mayorista'=>$_POST['mayorista'] , 'idCondicionIva'=>$_POST['idCondicionIva'], 'txtCondicionIva1'=>$_POST['txtCondicionIva1'], 'txtCondicionIva2'=>$_POST['txtCondicionIva2'] ];
insertarOActualizar($data, 'usuario', 'idUsuario', $idUsuario);
setModulosUsuario($idUsuario, getModulosDefault($rol));
if($idUsuario){
  alertar("Usuario Guardado correctamente", "success");
  redireccionarLento('usuario?idUsuario='.$idUsuario);
  exit();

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
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Nuevo Usuario</li>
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
                <h3 class="card-title">Nuevo Usuario</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" id="formu1">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre" >
                  </div>
                  <div class="form-group">
                    <label for="exampleInputEmail1">Email</label>
                    <input type="text" class="form-control"  placeholder="Email" name="email" >
                  </div>   
                  <div class="form-group">
                    <label for="exampleInputEmail1">Rol</label>
                    <select name="rol" class="form-control">
                      <?php
                        $rolesSistema = getRolesSistema();
                        foreach ($rolesSistema as $rolId => $rolNombre) {
                          $sel = ($rolId === 5) ? 'selected' : '';
                          echo "<option value=\"{$rolId}\" {$sel}>{$rolNombre}</option>";
                        }
                      ?>
                    </select>
                  </div>
         <div class="form-group">
                    <label for="exampleInputEmail1">Mayorista</label>
                  <select name="mayorista"  class="form-control" >
                    <?php 
                    $mayoristaArr=[0=>'Minorista', 1=>'Mayorista'];
                    foreach ($mayoristaArr as $key => $value) {
                      $selected="";
                      if ($usuario[0]['mayorista']==$key) {
                        $selected="selected";
                      }
                      ?>
<option value="<?=$key?>" <?=$selected?>><?=$value?></option>
                      <?php
                    }
                     ?>
                  </select>
                  </div>   

                  <div class="form-group">
                    <label for="exampleInputEmail1">Contraseña</label>
                    <input type="password" class="form-control"   name="contrasena" id="contrasena" >
                  </div> 

                   <div class="form-group">
                    <label for="exampleInputEmail1">Confirmar Contraseña</label>
                    <input type="password" class="form-control"  name="contrasena2" id="contrasena2" >
                  </div>


              <div class="form-group">
                    <label for="exampleInputEmail1">Condicion Frente al iva</label>
                 
<select class="form-control" name="idCondicionIva" id="idCondicionIva" required>
  
  <?php 
$condiciones_iva=get('condiciones_iva');
foreach ($condiciones_iva as $key => $value) {
  $selected="";
  if ($value['idCondicionIva']==$usuario[0]['idCondicionIva']) {
    $selected="selected";
  }
 ?>
<option value="<?=$value['idCondicionIva']?>" <?=$selected?>><?=$value['nombre']?></option>
 <?php
}
   ?>
  
  
</select>
                  </div> 
                    <div class="form-group">
                    <label for="exampleInputEmail1">CUIT</label>
                    <input type="text" class="form-control"  name="txtCondicionIva1"  >
                  </div>
                    <div class="form-group">
                    <label for="exampleInputEmail1">R. Social</label>
                    <input type="text" class="form-control"  name="txtCondicionIva2"   >
                  </div>

                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="usuarios"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <a onclick="valida()" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</a>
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

    <script type="text/javascript">
   
      function valida(){



  var contrasena=   $('#contrasena').val();
    var contrasena2= $('#contrasena2').val(); 
   var comprobacion = true;


     if( contrasena != contrasena2){
      Swal.fire("Error", "Las contraseñas no coinciden" ,"warning");

 var comprobacion = false;
    }



     if(comprobacion){
$('form#formu1').submit();
    }
 

}
    </script>