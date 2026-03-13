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
          <span>Registro</span>
        </div>
      </div>
          
        <div class="container">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 main-col offset-md-3">
                    <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                      <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                        <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-user-plus mr-2"></i>Crear mi cuenta</h5>
                      </div>
                      <div class="card-body" style="padding:1.25rem;">
            <form name="formu1" id="formu1" method="post">
        <div class="input-group mb-3">
          <input type="text" class="form-control" id="nombre" name="nombre" placeholder="Tu nombre y Apellido" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-user"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="email" name="email" id="email" class="form-control" placeholder="Email" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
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
         <input type="password" name="contrasena2" class="form-control show" id="contrasena2" placeholder="Repetir contraseña" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">


         
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-eye" onclick="mostrarPass()"></span> 
           
            </div>  
             <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
               <div class="input-group mb-3">

<select class="form-control" name="idCondicionIva" id="idCondicionIva" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
 
  <?php 
$condiciones_iva=get('condiciones_iva');
foreach ($condiciones_iva as $key => $value) {
 ?>
<option value="<?=$value['idCondicionIva']?>" ><?=$value['nombre']?></option>
 <?php
}
   ?>
  
  
</select>

       
        </div>      

         <div class="input-group mb-3">
        
  <input type="text" name="txtCondicionIva1" id="txtCondicionIva1"  placeholder="CUIT" class="form-control" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
  <input type="text" name="txtCondicionIva2" id="txtCondicionIva2"  class="form-control"  placeholder="R. SOCIAL" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">
        </div>
               

     <div class="input-group mb-3">
         <input type="text" name="celular" class="form-control show" id="celular" placeholder="Celular" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#fff;">


         
          <div class="input-group-append">
           
             <div class="input-group-text">
           <i class="fas fa-phone"></i>
            </div>
          </div>
        </div>


        <div class="row">
          <div class="col-6">
                       
<?php 
if (isset($_POST['nombre']) && is_numeric($_POST['celular'])){

 $nombre=  $_POST['nombre'];
  $email= $_POST['email'];
  $usuarioOld=getUsuarioEmail($_POST['email']);
  
  if (count($usuarioOld)>0) {
    alertarNew('Error','El mail ya existe, intenta reestablecer la contraseña', 'warning');
    redireccionarLento('login');
    exit();

  }
  $contrasena=  $_POST['contrasena'];
$resul=altaUsuario($nombre, $email, md5($contrasena));
$data=['idCondicionIva'=>$_POST['idCondicionIva'], 'txtCondicionIva1'=>$_POST['txtCondicionIva1'], 'txtCondicionIva2'=>$_POST['txtCondicionIva2'], 'celular'=>$_POST['celular']];
insertarOActualizar($data, 'usuario', $resul, 'idUsuario');
$codigoRecuperacion=GeneradorAleatorio(10,10);
$resuCodigo=setCodigoRecuperacion($resul, $codigoRecuperacion);

  $cuerpo='Gracias por registrarte en '.$config['nombre_empresa'].'<br>'.
  'Hace click en el siguiente enlace para activar tu cuenta en '.$config['nombre_empresa'];
      $href=$config['urlWeb']."/login?codActivacion=".$codigoRecuperacion.'&email='.$email;
      $textoBoton="Activar mi cuenta";
$emailDestinatario=$email;
    require_once($GLOBALS['path'].'/sistema/email/mensajeEmail.php');
$cuerpo=getCuerpoEmail1($cuerpo, $href, $textoBoton);   
             $resu2l=       enviaMail($emailDestinatario, 'Gracias por registrarte en '.$config['nombre_empresa'], $cuerpo);
if ($resul>0) {
  alertarNew('Gracias por registrarte', 'Enviamos un email a '.$email.' revisa tu correo para confirmar la cuenta y acceder a '.$config['nombre_empresa'], 'success');
  redireccionarLento('./index');
  exit();
}
 } ?>
          </div>
          <!-- /.col -->
          
          <!-- /.col -->
        </div>
      </form>
            <button onclick="valida()" class="btn btn-lg" style="background:var(--sm-primary); color:var(--sm-primary-contrast); border:none; border-radius:8px; padding:.75rem 1.25rem; font-weight:700;">Registrarme</button>
          </div>
        </div>
                </div>
            </div>
        </div>
        
    </div>
     
   <!-- end page content -->
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>

   <script type="text/javascript">
   function mostrarPass(){
  const passwordInput = document.querySelector('#contra1');
 passwordInput.type = 'text';  
 const passwordInput2 = document.querySelector('#contrasena2');
 passwordInput2.type = 'text';

   }



      function valida(){



  var nombre=   $('#nombre').val();
    var email= $('#email').val(); 
  var contrasena=   $('#contra1').val();
    var contrasena2= $('#contrasena2').val(); 
    var idCondicionIva= $('#idCondicionIva').val();
    var txtCondicionIva1= $('#txtCondicionIva1').val();
    var txtCondicionIva2= $('#txtCondicionIva2').val();
    var celular= $('#celular').val(); 
 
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
    }  else if(idCondicionIva== null){
 Swal.fire("Error", "Debe seleccionar una condicion frente al iva" ,"warning");
   comprobacion = false;
    }  else if(txtCondicionIva1 === ""){
 Swal.fire("Error", "Debe completar el CUIT o DNI" ,"warning");
   comprobacion = false;
    }  
    else if(txtCondicionIva2=== ""){
 Swal.fire("Error", "Debe completar la razon social" ,"warning");
  
   comprobacion = false;
    }  else if(isNaN(celular)){
 Swal.fire("Error", "Debe completar el nro de telefono, solo numeros por favor" ,"warning");
  
   comprobacion = false;
    } else if(Number.isInteger(celular)){
 Swal.fire("Error", "Debe completar el nro de telefono, solo numeros por favor" ,"warning");
  
   comprobacion = false;
    }


    else{
       comprobacion = true; 
    }



     if(comprobacion){
$('form#formu1').submit();
    }
 

}
    </script>
    <script type="text/javascript">
$('#idCondicionIva').change(function(){
  var data= $(this).val();
 
  if (data==4) {
     $('#txtCondicionIva1').attr("placeholder", "DNI");
     $('#txtCondicionIva2').attr("placeholder", "NOMBRE");
  } else {
     $('#txtCondicionIva1').attr("placeholder", "CUIT");
     $('#txtCondicionIva2').attr("placeholder", "R. SOCIAL");
  }
});
</script>