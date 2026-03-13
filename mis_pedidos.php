<?php 
$web=1;
include('sistema/includes.php');

// Inyectar variables de color para unificar tema
try {
  $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
    (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
      (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : (
        (isset($config['colorDorado']) && $config['colorDorado']) ? $config['colorDorado'] : ((isset($config['colorTextoSecundario']) && $config['colorTextoSecundario']) ? $config['colorTextoSecundario'] : '#4b5563')
      )
    )
  );
  if (!$primaryColor || strtolower($primaryColor) === '#4b5563') {
    $primaryColor = '#d4af37';
  }
  $hex = trim($primaryColor);
  if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
  if (strlen($hex) === 4) {
    $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2);
  }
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






if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idProducto'])){
//    unset($_SESSION['carrito']);
$carrito=$_SESSION['carrito'];
foreach ($_POST['idProducto'] as $key => $value) {
   $cantidad=($_POST['cant'][$key]);
   if ($cantidad>0) {
    array_push($carrito, ['idProducto'=>$value, 'cantidad'=>$cantidad]);      
   }
 
    
}
$_SESSION['carrito']=$carrito;
//print_r($carrito);
}


if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['eliminar'])){
unset($_SESSION['carrito'][$_GET['eliminar']]);
 //   print_r($_POST['eliminar']);
}

if (!isset($_SESSION['login']['idUsuario'])) {
   redireccionarLento('login');
    alertarNew('Error','Debe estar logueado para poder acceder a esta seccion','danger');
    exit();
    
}
$usuario=getUsuario($_SESSION['login']['idUsuario'])[0];


 ?>
    <!--Body Content-->
         <!--Body Content-->
    <div id="page-content">
      <!--MainContent-->

       <div class="tesggg">
          <div class="container breadcrumbs">
            <a href="index" title="Volver al inicio">Inicio</a>
            <span aria-hidden="true">›</span>
            <span>Mis Pedidos</span>
          </div>
        </div>
          
         <div class="container mt-3">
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



<?php 
$ventas=getVentasIdUsuario($_SESSION['login']['idUsuario']);
if (count($ventas)>0) {
?>

  <div class="card" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
    <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
      <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-list-alt mr-2"></i>Mis Pedidos</h5>
    </div>
    <div class="card-body" style="padding:1.25rem;">
      <table id="example2" class="table table-sm" style="margin-bottom:0; color:#fff;">
        <thead style="background:#000 !important; border-bottom:2px solid rgba(255,255,255,.2);">
          <tr style="background:#000 !important;">
            <th style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Código</th>
            <th style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Estado</th>
            <th style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Fecha</th>
            <th class="text-right" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Total</th>
            <th class="text-center" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Ver...</th>
          </tr>
        </thead>
        <tbody>
          <?php 
            foreach ($ventas as $key => $value) {
              $idVenta = $value['idVenta'];
              $total = getTotalVenta($idVenta);
              $codVenta = $value['codVenta'];
              $estadoNombre = '';
              if (isset($value['idEstadoVenta'])) {
                $estado = getEstadoVenta($value['idEstadoVenta']);
                if ($estado && isset($estado[0]['nombre_estado'])) { $estadoNombre = $estado[0]['nombre_estado']; }
              }
          ?>
          <tr>
            <td class="text-uppercase"><?=$codVenta;?></td>
            <td class="text-capitalize"><?=$estadoNombre ? $estadoNombre : '-';?></td>
            <td><?=date("d/m/Y | H:i", strtotime($value['fechaAlta']));?></td>
            <td class="text-right">$<?=number_format((float)$total,2,'.',',');?></td>
            <td class="text-center"><a class="btn btn-sm" style="background:var(--sm-primary); color:#111; font-weight:700; border:none; border-radius:6px;" href="pedido?codigo=<?=$codVenta?>">Ver</a></td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

<?php
 } else{  //if (count($ventas)<1) {

?>
<h3 class="text-center" style="opacity:.9;">Todavía no tenés pedidos</h3>

<?php
  } //else if (count($ventas)<1) {


 ?>
            



                  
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