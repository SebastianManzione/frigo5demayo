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

if (isset($_POST["email"])) {
  // code...

$email =  filter_var($_POST["email"], FILTER_VALIDATE_EMAIL);
 $captchaValido = !$recaptchaActiva;
 if ($recaptchaActiva) {
    $captcha = trim((string)($_POST['g-recaptcha-response'] ?? ''));
    if ($captcha !== '') {
      $verifyUrl = "https://www.google.com/recaptcha/api/siteverify?secret=6Ld0NBUqAAAAABLyb4xRSAuGRQcmgmSXV3rIYTRR&response=".$captcha."&remoteip=".$_SERVER['REMOTE_ADDR'];
      $verifyResponse = @file_get_contents($verifyUrl);
      $verifyData = $verifyResponse ? json_decode($verifyResponse, true) : null;
      $captchaValido = !empty($verifyData['success']);
    }
 }
 if ($email && $captchaValido) {
    $usuario=getUsuarioEmail($_POST['email']);
    if (count($usuario)!=1) {
        alertar('Error el correo '.$_POST['email'].' no existe','warning');
        redireccionarLento('recuperar_contrasena');
        exit();
    }
    $codigoRecuperacion=GeneradorAleatorio(10,10);
   $resul=setCodigoRecuperacion($usuario[0]['idUsuario'], $codigoRecuperacion);
   $email=$usuario[0]['email'];


if ($resul) {
    $cuerpo='Su codigo de recuperacion '.$config['nombre_empresa'].'<br>'.
  'Hace click en el siguiente enlace para cambiar tu contraseña '.$config['nombre_empresa'];
      $href=$config['urlWeb']."/reestablecer_clave?codActivacion=".$codigoRecuperacion.'&email='.$email;
      $textoBoton="Reestablecer mi contraseña";
$emailDestinatario=$email;
    require_once($GLOBALS['path'].'/sistema/email/mensajeEmail.php');
$cuerpo=getCuerpoEmail1($cuerpo, $href, $textoBoton);   

             $resu2l=       enviaMail($emailDestinatario, 'Reestablecer tu contraseña '.$config['nombre_empresa'], $cuerpo);
if (1) {
  alertarNew('Recuperacion de contraseña', 'Enviamos un email a '.$email.' revisa tu correo para acceder a recuperar contraseña', 'success');
  redireccionarLento('./index');
  exit();
}
}
   
 }else{
    alertarNew('Recuperacion de contraseña', 'El email es invalido', 'success');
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
          <span>Recuperar Contraseña</span>
        </div>
      </div>
       
  <div class="container">
          <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 main-col offset-md-3">
                  <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                    <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                      <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-unlock-alt mr-2"></i>Recuperar contraseña</h5>
                    </div>
                    <div class="card-body" style="padding:1.25rem;">


                       <form method="post" action="#" id="contacto" accept-charset="UTF-8" class="contact-form"> 
                          <div class="row">
                            <div class="input grup mb-3">
                                    <p class="login-box-msg">Ingresa tu email, y te enviaremos un enlace para restablecer la contraseña.</p>
                            </div>
                        <div class="input-group mb-3">
          <input type="email" class="form-control" placeholder="Email" name="email" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-envelope"></span>
            </div>
          </div>
        </div>
            </div>
                          <div class="row">
                            <div class="text-center col-12 col-sm-12 col-md-12 col-lg-12">
                       
                                                <button class="btn btn-lg<?= $recaptchaActiva ? ' g-recaptcha' : '' ?>" type="<?= $recaptchaActiva ? 'button' : 'submit' ?>" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;"
        <?= $recaptchaActiva ? 'data-sitekey="6Ld0NBUqAAAAAD4DQBR6llVd4JJqfU-d0GU72E-g" data-callback="onSubmit" data-action="submit"' : '' ?>>Enviar codigo de recuperación</button>
                      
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
     document.getElementById("contacto").submit();
   }
 </script>