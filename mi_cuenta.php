<?php 
$web=1;
include('sistema/includes.php');






if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuario'])){
//    unset($_SESSION['carrito']);
    $idUsuario=$_POST['idUsuario'];
    $nombre=$_POST['nombre'];
    
    $email=$_POST['email'];
    $clave=$_POST['contrasena'];
$resul=updateUsuario($idUsuario, $nombre, $email, $clave);

/*updates varios*/



$data=[ "idCondicionIva"=>$_POST['idCondicionIva']]; 

 
 $consulta=insertarOActualizar($data,'usuario', "idUsuario", $idUsuario); //esto actualiza
/*fin updates varios*/



if (1) {
    alertarNew('Exito', 'Datos actualizados correctamente','success');
}
    
}


if (!isset($_SESSION['login']['idUsuario'])) {
   redireccionarLento('login');
    alertarNew('Error','Debe estar logueado para poder acceder a esta seccion','danger');
    exit();
    
}
$usuario=getUsuario($_SESSION['login']['idUsuario'])[0];


 ?>
<?php
// Inyectar variables de color del sitio
try {
  $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
    (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
      (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : (
        (isset($config['colorDorado']) && $config['colorDorado']) ? $config['colorDorado'] : ((isset($config['colorTextoSecundario']) && $config['colorTextoSecundario']) ? $config['colorTextoSecundario'] : '#4b5563')
      )
    )
  );
  if (!$primaryColor || strtolower($primaryColor) === '#4b5563') { $primaryColor = '#d4af37'; }
  $hex = trim($primaryColor);
  if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
  if (strlen($hex) === 4) { $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2); }
  $r=75;$g=85;$b=99;
  if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) {
    $rgb=$m[1];
    $r=hexdec(substr($rgb,0,2));
    $g=hexdec(substr($rgb,2,2));
    $b=hexdec(substr($rgb,4,2));
  }
  $luminance = 0.299*$r + 0.587*$g + 0.114*$b;
  $contrast = ($luminance > 186) ? '#111111' : '#ffffff';
  echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}
?>
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

      <div class="tesggg">
        <div class="container breadcrumbs">
          <a href="index" title="Volver al inicio">Inicio</a>
          <span aria-hidden="true">›</span>
          <span>Mi Cuenta</span>
        </div>
      </div>
          
         <div class="container">
            <div class="row">
                           <div class="col-12 col-sm-12 col-md-4 col-lg-4 cart__footer">
                    <div class="cart-note">
                     <?php 


                     include('includes/navbar_menu_usuario.php');
echo $navbar_menu_usuario;

                      ?>  

                  








                    </div>
                    

                </div>


                <div class="col-12 col-sm-12 col-md-8 col-lg-8 main-col">

                    <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                      <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                        <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-user-cog mr-2"></i>Datos de mi cuenta</h5>
                      </div>
                      <div class="card-body" style="padding:1.25rem;">
                    <form method="post" id="formu1" class="cart style2">
                      <div class="input-group mb-3">
                        <input type="hidden" name="idUsuario" value="<?=$usuario['idUsuario']?>">     
                        <input type="hidden" name="email" value="<?=$usuario['email']?>">
          <input type="text" class="form-control" id="nombre" name="nombre" value="<?=$usuario['nombre']?>" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-user"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="email" name="" id="" class="form-control" value="<?=$usuario['email']?>" disabled style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.12); color:#ddd;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-envelope"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="contrasena" class="form-control" id="contra1" placeholder="Contraseña" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="contrasena2" class="form-control" id="contrasena2" placeholder="Repetir contraseña" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>


  <select class="form-control" name="idCondicionIva" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
            <?php 


     
            foreach (getCondicionesIva() as $key => $value) {
                       $selected="";
                if ($usuario['idCondicionIva']==$value['idCondicionIva']) {
                    $selected="selected";
                }
        ?>
           <option value="<?=$value['idCondicionIva']?>" <?=$selected?> ><?=$value['nombre']?></option>
        <?php
            } ?>
      
        </select>
                    
                    <div class="currencymsg">.</div>
                    <hr>
                
                    
                    </form>       
                      <button onclick="valida()" class="btn btn-lg" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;">Guardar</button>
                      </div>
                    </div>
                </div>
     
            </div>
        </div>
     
    </div> <!-- end page content -->
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>

   <script type="text/javascript">
   
      function valida(){



  var nombre=   $('#nombre').val();
    var email= $('#email').val(); 
  var contrasena=   $('#contra1').val();
    var contrasena2= $('#contrasena2').val(); 
   var comprobacion = false;
 

     if( nombre === ""){
      Swal.fire("Error", "El nombre no puede estar vacio" ,"warning");

        comprobacion = false;
    } else if( contrasena  === "" || contrasena2  === ""){
      Swal.fire("Error", "Las contraseñas no pueden estar vacias" ,"warning");

      comprobacion = false;
    } else if( contrasena != contrasena2){
      Swal.fire("Error", "Las contraseñas no coinciden" ,"warning");

      comprobacion = false;
    } else{
       comprobacion = true; 
    }



     if(comprobacion){
        
$('form#formu1').submit();
    }
 

}
    </script>