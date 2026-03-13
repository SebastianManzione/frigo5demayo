<?php 
$web=1;
include('sistema/includes.php');


 ?>

<?php
// Inyectar variables de color desde config para alinear la UI del sitio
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


<script src="sistema/js/sweetalert2.all.min.js"></script> 

<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css
" rel="stylesheet">
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

      <div class="tesggg">
        <div class="container breadcrumbs">
          <a href="index" title="Volver al inicio">Inicio</a>
          <span aria-hidden="true">›</span>
          <span>Login</span>
        </div>
      </div>
          
  <div class="container">
          <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 main-col offset-md-3">
                  <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                    <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                        <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-user-lock mr-2"></i>Ingresar a mi cuenta</h5>
                    </div>
                    <div class="card-body" style="padding:1.25rem;">





<?php 


if ( isset($_POST['cerrarSesion'])){
  unset($_SESSION['login']);
  alertarNew('Hasta luego', 'Gracias por utilizar '.$config['nombre_empresa'], 'success');
 redireccionarLento('./index');
exit();
}
if ( isset($_GET['cerrarSesion'])){
  unset($_SESSION['login']);
  alertarNew('Hasta luego', 'Gracias por utilizar '.$config['nombre_empresa'], 'success');
 redireccionarLento('./index');
exit();
}

if ( isset($_POST['email'])&& isset( $_POST['clave'])) {
 
  if(login($_POST['email'],md5($_POST['clave']))){

  alertar("Bienvenido a ".$config['nombre_empresa']." ".$_POST["email"],"success");
  
  redireccionarLento('index');
  }
  else{
    alertar("Usuario o Contraseña incorrectos", "warning");
  }
}


if ( isset($_GET['codActivacion'])&& isset( $_GET['email'])) {
    $email=$_GET['email'];
$codActivacion=$_GET['codActivacion'];
 $usuario=getUsuarioEmailYCodRecuperacion($email, $codActivacion);

  if (count($usuario)==1) {

$resu=setActivo($usuario[0]['idUsuario'], $codActivacion);

 $resuLogin=login($usuario[0]['email'],$usuario[0]['clave']);

  if($resuLogin){
     alertarNew('Bienvenido', 'La cuenta se activo correctamente!', 'success');
     redireccionarLento('mi_cuenta');
     exit();
  }

  }
  else{
    alertarNew('Error', 'El codigo de recuperacion o el email son invalidos, solicite un nuevo codigo', 'warning');
    redireccionarLento('registro');
    exit();
  }



}


 ?>


                       <form method="post" action="#" id="CustomerLoginForm" accept-charset="UTF-8" class="contact-form"> 
                          <div class="row">
                            <div class="input-group mb-3" style="background:transparent;">
                              <input type="email" class="form-control" placeholder="Email" name="email" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                              <div class="input-group-append">
                                <div class="input-group-text" style="background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                                  <span class="fas fa-envelope"></span>
                                </div>
                              </div>
                            </div>
                            <div class="input-group mb-3" style="background:transparent;">
                              <input type="password" class="form-control" placeholder="Contraseña" name="clave" id="clave" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                              <div class="input-group-append">
                                <div class="input-group-text" onclick="mostrarContrasena()" style="cursor:pointer; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                                  <span class="fas fa-lock"></span>
                                </div>
                              </div>
                            </div>
                          </div>
                          <div class="row">
                            <div class="text-center col-12 col-sm-12 col-md-12 col-lg-12">
                                <button type="submit" class="btn btn-lg" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;">
                                  Iniciar Sesión
                                </button>
                                <p class="mb-2 mt-3" style="opacity:.9;">
                                  <a href="recuperar_contrasena" id="RecoverPassword">¿Olvidó su contraseña?</a> &nbsp; | &nbsp;
                                  <a href="registro" id="customer_register_link">Registrarse</a>
                                </p>
                            </div>
                         </div>
                     </form>
                    </div>
                  </div>
                </div>
            </div>
        </div>
        
    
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
    }else if( email === ""){
      Swal.fire("Error", "El email no puede estar vacio" ,"warning");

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
    <script type="text/javascript">
      function mostrarContrasena(){
      var tipo = document.getElementById("clave");
      if(tipo.type == "password"){
          tipo.type = "text";
      }else{
          tipo.type = "password";
      }
  }
    </script>
   