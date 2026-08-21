<?php 
$web=1;
include('sistema/includes.php');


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


<script src="sistema/js/sweetalert2.all.min.js"></script> 

<link href="sistema/js/sweetalert2.min.css" rel="stylesheet">

<?php 

$recaptchaActiva = function_exists('appRecaptchaActiva') ? appRecaptchaActiva() : true;





if ( isset($_GET['codActivacion'])&& isset( $_GET['email'])) {
    $email=$_GET['email'];
$codActivacion=$_GET['codActivacion'];

 $usuario=getUsuarioEmailYCodRecuperacion($email, $codActivacion);

  if (count($usuario)==1) {


 $resuLogin=login($usuario[0]['nombre'],$usuario[0]['clave']);

  }
  else{
    alertarNew('Error', 'El codigo de recuperacion o el email son invalidos, solicite un nuevo codigo', 'warning');
    redireccionarLento('./recuperar_contrasena');
    exit();
  }



}


if ( isset($_POST['codActivacion'])&& isset( $_POST['email'])) {
    $email=$_POST['email'];
$codActivacion=$_POST['codActivacion'];
$contrasena=$_POST['contrasena'];
 $usuario=getUsuarioEmailYCodRecuperacion($email, $codActivacion);

 $resul=setPassword($usuario[0]['idUsuario'], md5($contrasena));
 limpiarCodigoRecuperacionUsuario($usuario[0]['idUsuario']);
if ($resul) {
  alertarNew('Nueva contraseña', 'Contraseña cambiada correctamente <br> en instantes sera redirigido al login', 'success');
  redireccionarLento('login');
  exit();
}



}









 ?>
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

      <div class="tesggg">
        <div class="container breadcrumbs">
          <a href="index" title="Volver al inicio">Inicio</a>
          <span aria-hidden="true">›</span>
          <span>Reestablecer Contraseña</span>
        </div>
      </div>
       
  <div class="container">
          <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 main-col offset-md-3">
                  <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                    <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                      <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-key mr-2"></i>Reestablecer contraseña</h5>
                    </div>
                    <div class="card-body" style="padding:1.25rem;">


                       <form method="post" action="#" id="contacto" accept-charset="UTF-8" class="contact-form"> 
                          <div class="row">
                            <div class="input grup mb-3">
                                    <p class="login-box-msg">Bienvenido <?=$usuario[0]['nombre']?>, ingresa una nueva contraseña.</p>
                            </div> 

                   <div class="input-group mb-3">
          <input type="password" class="form-control" placeholder="Contraseña" name="contrasena" id="contrasena" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text" onclick="mostrarContrasena()">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>      

        <div class="input-group mb-3">
          <input type="password" class="form-control" placeholder="Confirmar Contraseña" name="contrasena2" id="contrasena2" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text" onclick="mostrarContrasena()">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
                         
        <input type="hidden" name="codActivacion" value="<?=$_GET['codActivacion']?>">
        <input type="hidden" name="email" value="<?=$_GET['email']?>">
          

                       
     
            </div>
                          <div class="row">
                            <div class="text-center col-12 col-sm-12 col-md-12 col-lg-12">
                       
                                                <button class="btn btn-lg<?= $recaptchaActiva ? ' g-recaptcha' : '' ?>" type="button" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;" 
        <?= $recaptchaActiva ? 'data-sitekey="6Ld0NBUqAAAAAD4DQBR6llVd4JJqfU-d0GU72E-g" data-callback="onSubmit" data-action="submit"' : 'onclick="return onSubmit();"' ?>>Cambiar mi contraseña</button>
                      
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

<?php if ($recaptchaActiva): ?>
              <script src="https://www.google.com/recaptcha/api.js"></script>
<?php endif; ?>

    <script>
   function onSubmit(token) {



  var contrasena=   $('#contrasena').val();
    var contrasena2= $('#contrasena2').val(); 
   var comprobacion = false;
 

   if( contrasena  === "" || contrasena2  === ""){
      Swal.fire("Error", "Las contraseñas no pueden estar vacias" ,"warning");

      comprobacion = false;
    } else if( contrasena != contrasena2){
      Swal.fire("Error", "Las contraseñas no coinciden" ,"warning");

      comprobacion = false;
    } else{
       comprobacion = true; 
    }



     if(comprobacion){
   document.getElementById("contacto").submit();
    }

  
   }
 </script>

    <script type="text/javascript">
      function mostrarContrasena(){
      var tipo = document.getElementById("contrasena");
      if(tipo.type == "password"){
          tipo.type = "text";
      }else{
          tipo.type = "password";
      }   var tipo = document.getElementById("contrasena2");
      if(tipo.type == "password"){
          tipo.type = "text";
      }else{
          tipo.type = "password";
      }
  }
    </script>