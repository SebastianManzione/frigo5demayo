<?php 
$web=1;
include('sistema/includes.php');

$post=getContactoWeb();





if ($_SERVER['REQUEST_METHOD'] == 'POST'){
    $recaptchaActiva = function_exists('appRecaptchaActiva') ? appRecaptchaActiva() : true;
    $email; $comment; $captcha;

    if(isset($_POST['email']))
        $email=$_POST['email'];
    if(isset($_POST['name']))
        $name=$_POST['name'];
    if(isset($_POST['mensaje']))
        $mensaje=$_POST['mensaje'];
        $telefono=$_POST['telefono'];
    if(isset($_POST['g-recaptcha-response']))
        $captcha=$_POST['g-recaptcha-response'];

        if($recaptchaActiva && !$captcha){
        echo '<h2>Please check the the captcha form.</h2>';
        exit;
    }

        $response = ['success' => !$recaptchaActiva];
        if ($recaptchaActiva) {
            $verifyUrl = "https://www.google.com/recaptcha/api/siteverify?secret=6Ld0NBUqAAAAABLyb4xRSAuGRQcmgmSXV3rIYTRR&response=".$captcha."&remoteip=".$_SERVER['REMOTE_ADDR'];
            $verifyResponse = @file_get_contents($verifyUrl);
            $verifyData = $verifyResponse ? json_decode($verifyResponse, true) : null;
            if (is_array($verifyData)) {
                $response = $verifyData;
            }
        }
  
    if($response['success'] == false)
    {
       alertar("Error al enviar su consulta, intentelo nuevamente", "warning");
       redireccionarLento('contacto');
    }
    else
    {
       $resu1=altaContacto($name,$email,$mensaje, $telefono);


if($resu1){
  alertar("Su consulta fue guardada correctamente, pronto nos contactaremos con usted", "success");
 redireccionarLento('index');
 exit();
}
    }


}
$m="";
if (isset($_GET['m'])) {
    $m=$_GET['m'];
}

$recaptchaActiva = function_exists('appRecaptchaActiva') ? appRecaptchaActiva() : true;

 ?>
<?php
// Inyectar variables de color del sitio para unificar estilos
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
        <div id="page-content" class="page-static">
            <div class="tesggg">
                <div class="container breadcrumbs">
                    <a href="index" title="Volver al inicio">Inicio</a>
                    <span aria-hidden="true">›</span>
                    <span>Contacto</span>
                </div>
            </div>
        <div class="collection-box section">
                        <div class="container">
            
                                    <div class="col-12 mb-3">
                                        <div class="ck-content" style="padding:1rem; border-radius:8px; background:rgba(255,248,220,0.35); border:1px solid rgba(240,230,140,0.45); color:#1a1a1a;">
                                            <?php 
                                            // Renderizar contenido de forma segura sin provocar "Array to string conversion"
                                                // Panel informativo removido: contacto no lleva contenido editorial
                                                echo '<!-- Panel informativo removido: contacto no lleva contenido editorial -->';
                                            ?>
                                        </div>
                                    </div>
         
         
                           <div class="row">
               
            
                    <div class="col-12">
                        <div class="about-details-cap">
                           
                    
                               
                                      
                    <div class="col-12">
                        <h2 class="contact-title">Ponete en contacto con nosotros</h2>
                    </div>
                    <div class="col-12">
                      <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                        <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                          <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-paper-plane mr-2"></i>Enviar mensaje</h5>
                        </div>
                        <div class="card-body" style="padding:1.25rem;">
                        <form name="contacto" id="contacto" class="form-contact contact_form" method="post" novalidate="novalidate">
                            <div class="row">
                                <div class="col-12">
                                    <div class="form-group">
                                            <label for="name" style="color:#fff; font-weight:500;">Nombre</label>
                                            <input class="form-control valid" name="name" id="name" type="text" placeholder="Ingresá tu nombre" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="email" style="color:#fff; font-weight:500;">Email</label>
                                            <input class="form-control valid" name="email" id="email" type="email" placeholder="Ingresá tu email" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="telefono" style="color:#fff; font-weight:500;">Teléfono</label>
                                            <input class="form-control valid" name="telefono" id="telefono" type="text" placeholder="Ingresá tu teléfono" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="mensaje" style="color:#fff; font-weight:500;">Mensaje</label>
                                            <textarea class="form-control w-100" name="mensaje" id="mensaje" cols="30" rows="6" placeholder="Escribí tu mensaje" required style="border-radius:6px; padding:.75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;"></textarea>
                                        </div>
                                    </div>
                            
                            </div>
                            <div class="form-group mt-3">
                                <button type="<?= $recaptchaActiva ? 'button' : 'submit' ?>" class="btn btn-lg<?= $recaptchaActiva ? ' g-recaptcha' : '' ?>" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;" 
        <?= $recaptchaActiva ? 'data-sitekey="6Ld0NBUqAAAAAD4DQBR6llVd4JJqfU-d0GU72E-g" data-callback="onSubmit" data-action="submit"' : '' ?>>Enviar</button>
                            </div>
                        </form>
                        </form>
                        </div>
                      </div>
                    </div>
                    
              
                                 
                          
                     
                        
                       
                        </div>
                    </div>
                </div>
             

            </div>
        </div>
  
        

 


    
   
        
    </div>
<?php if ($recaptchaActiva): ?>
              <script src="https://www.google.com/recaptcha/api.js"></script>
<?php endif; ?>

    <script>
   function onSubmit(token) {
     document.getElementById("contacto").submit();
   }
 </script>
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>