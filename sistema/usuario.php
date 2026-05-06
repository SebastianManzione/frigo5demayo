<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST'){

$nombre=$_POST['nombre'];
$idUsuario=$_GET['idUsuario'];
$email=$_POST['email'];
$clave=$_POST['contrasena'];
$rol = isset($_POST['rol']) ? (int)$_POST['rol'] : null;
$resu1=updateUsuario($idUsuario, $nombre, $email, $clave, $rol);
$data=['mayorista'=>$_POST['mayorista'], 'idCondicionIva'=>$_POST['idCondicionIva'],'celular'=>$_POST['celular'], 'txtCondicionIva1'=>$_POST['txtCondicionIva1'], 'txtCondicionIva2'=>$_POST['txtCondicionIva2']];
insertarOActualizar($data, 'usuario', 'idUsuario', $idUsuario);
$modulosPost = (isset($_POST['modulos']) && is_array($_POST['modulos'])) ? $_POST['modulos'] : [];
setModulosUsuario($idUsuario, $modulosPost);
if(1){
  alertarNew("Actualizacion Correcta","Usuario actualizado correctamente", "success");

}

}

if (isset($_GET['idUsuario'])) {
  $idUsuario=$_GET['idUsuario'];

}
  $usuario=getUsuario($idUsuario);
  if (count($usuario)!=1) {
    alertarNew('Error', 'Usuario no encontrado', 'danger');
    redireccionarLento('usuarios');
    exit();
  }
 // print_r($usuario);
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
              <li class="breadcrumb-item active">Editar Usuario</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
    
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Editar Usuario <?=$usuario[0]['nombre']?></h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <div class="card-body">
                <form method="post" id="formu1">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre Y Apellido</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre" value="<?=$usuario[0]['nombre']?>">
                  </div>
                  <div class="form-group">
                    <label for="exampleInputEmail1">Email</label>
                    <input type="text" class="form-control"  placeholder="Email" name="email" value="<?=$usuario[0]['email']?>">
                  </div>   
                  <div class="form-group">
                    <label for="exampleInputEmail1">Rol</label>
                    <select name="rol" class="form-control">
                      <?php 
                      $rolesSistema = getRolesSistema();
                      foreach ($rolesSistema as $rolId => $rolNombre) {
                        $selectedRol = ((int)$usuario[0]['rol'] === (int)$rolId) ? 'selected' : '';
                        ?>
                        <option value="<?=$rolId?>" <?=$selectedRol?>><?=$rolNombre?></option>
                        <?php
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
                    <input type="password" class="form-control"  name="contrasena2" id="contrasena2"  >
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
                    <input type="text" class="form-control"  name="txtCondicionIva1" value="<?=$usuario[0]['txtCondicionIva1']?>" >
                  </div>   
                   <div class="form-group">
                    <label for="exampleInputEmail1">Telefono</label>
                    <input type="text" class="form-control"  name="celular" value="<?=$usuario[0]['celular']?>" >
                  </div>
                    <div class="form-group">
                    <label for="exampleInputEmail1">R. Social</label>
                    <input type="text" class="form-control"  name="txtCondicionIva2"  value="<?=$usuario[0]['txtCondicionIva2']?>" >
                  </div>
                </div>
                <!-- /.card-body -->



                  <div class="form-group">
                    <label><i class="fas fa-unlock-alt mr-1"></i> Módulos del sistema</label>
                    <div class="card card-body bg-light border mb-0 p-3">
                      <div class="row">
                        <?php
                        $catalogoMods  = getCatalogoModulos();
                        $modulosActuales = getModulosUsuario($usuario[0]['idUsuario']);
                        foreach ($catalogoMods as $modKey => $modInfo):
                          $chk = in_array($modKey, $modulosActuales, true) ? 'checked' : '';
                        ?>
                        <div class="col-md-4 mb-2">
                          <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="mod_<?=$modKey?>" name="modulos[]" value="<?=$modKey?>" <?=$chk?>>
                            <label class="custom-control-label" for="mod_<?=$modKey?>"><i class="<?=$modInfo['icono']?> mr-1 text-info"></i><?=$modInfo['label']?></label>
                          </div>
                        </div>
                        <?php endforeach; ?>
                      </div>
                      <small class="text-muted mt-2"><i class="fas fa-info-circle"></i> Solo aplica a usuarios con rol <strong>Cajero</strong>. Los administradores tienen acceso completo.</small>
                    </div>
                  </div>

                <div class="card-footer">
                  <a class="btn btn-warning" href="usuarios"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <a onclick="valida()" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</a>
                </div>
              </form>
              </div>
              
            </div>
         
     
          <!-- ./col -->
        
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