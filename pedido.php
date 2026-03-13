<?php 
$web=1;
include('sistema/includes.php');

// Inyectar variables de color desde config para alinear la UI con la tabla someliermeats.config
try {
  // Preferir explícitamente el dorado configurado en colorTexto
  $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
    (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
      (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : (
        (isset($config['colorDorado']) && $config['colorDorado']) ? $config['colorDorado'] : ((isset($config['colorTextoSecundario']) && $config['colorTextoSecundario']) ? $config['colorTextoSecundario'] : '#4b5563')
      )
    )
  );
  // Si seguimos con el slate por defecto, forzamos un dorado visible
  if (!$primaryColor || strtolower($primaryColor) === '#4b5563') {
    $primaryColor = '#d4af37'; // dorado fallback
  }
  // Normalizar y calcular contraste legible (blanco o casi negro) para textos sobre el primario
  $hex = trim($primaryColor);
  if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
  if (strlen($hex) === 4) { // #abc -> #aabbcc
    $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2);
  }
  $r = 75; $g = 85; $b = 99; // fallback slate
  if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) {
    $rgb = $m[1];
    $r = hexdec(substr($rgb,0,2));
    $g = hexdec(substr($rgb,2,2));
    $b = hexdec(substr($rgb,4,2));
  }
  $luminance = 0.299*$r + 0.587*$g + 0.114*$b;
  $contrast = ($luminance > 186) ? '#111111' : '#ffffff';
  echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}



if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['codigo'])){
    $codigo=$_GET['codigo'];
    
    if (strlen($codigo)==8) {
       $pedido=getVentaByCod($codigo);
       if (count($pedido)==1) {
           $pedido=$pedido[0];
                    $usuarioVenta=getUsuario($pedido['idUsuario']);
                $condicionIva=getCondicionIva($usuarioVenta[0]['idCondicionIva']);
                $localidad=getLocalidad($pedido['idLocalidad']);
                $provincia=getProvincia($pedido['idProvincia']);
               
                   $estadoVenta=getEstadoVenta($pedido['idEstadoVenta'])[0]['nombre_estado'];
    $claseEstado='';
        $claseTr='';
    switch ($pedido['idEstadoVenta']) {
      case 4:
      $claseTr='bg-danger line-through';
       $claseEstado='bg-danger';
        break;    
         case 2:
      $claseTr='';
       $claseEstado='bg-success';
        break;

          case 1:
      $claseTr='';
       $claseEstado='bg-warning';
        break;  
         case 0:
      $claseTr='';
       $claseEstado='bg-primary';
        break;
      
      default:
        // code...
        break;
    }
         
       }
       else{
          alertarNew('Error','El pedido no existe', "warning");
    redireccionarLento('mis_pedidos');
        exit();
    } // else  if (count($pedido)==1) {
    }
    else{
     alertarNew('Error','El codigo es invalido', "warning");
    redireccionarLento('mis_pedidos');
        exit();
    }

}
else{
    alertarNew('Error', 'Error al cargar el pedido, intente nuevamente', 'warning');
    redireccionarLento('mis_pedidos');
    exit();
}

if (0) {//!isset($_SESSION['login']['idUsuario'])
   redireccionarLento('login');
    alertarNew('Error','Debe estar logueado para poder acceder a esta seccion','warning');
    exit();
    
}
//$usuario=getUsuario($_SESSION['login']['idUsuario'])[0];
$idVenta=$pedido['idVenta'];
  $fecha=date("d-m-Y", strtotime($pedido['fechaAlta']));
$idEstadoVenta=$pedido['idEstadoVenta'];


 ?>
  <!--Body Content-->
     <!--Body Content-->
    <div id="page-content">
      <!--MainContent-->

       <div class="tesggg">
          <div class="container breadcrumbs">
            <a href="index" title="Volver al inicio">Inicio</a>
            <span aria-hidden="true">›</span>
            <span>Pedido</span>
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





<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
          <div class="card h-100" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
            <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
              <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="far fa-file-alt mr-2"></i>Pedido #<?=$pedido['codVenta']?> <small class="ml-2" style="color:#fff; opacity:.8;"><?= $fecha; ?></small></h5>
            </div>
            <div class="card-body" style="padding:1.25rem;">
 <p class="lead">
    <div class="row" >
        <div class="col-6 invoice-col">
            
                  <address>
                  
                  <b>Razon Social:</b> <?=$usuarioVenta[0]['txtCondicionIva2']?><br>
                 <b> Condicion IVA:</b> <?=$condicionIva[0]['nombre']?><br>
                  <b><?=$condicionIva[0]['dato']?>:</b><?=$usuarioVenta[0]['txtCondicionIva1']?><br>  
                 <b> Direccion:</b><?=$pedido['direccion']?><br>  
                  <b>Localidad:</b><?=$localidad[0]['nombre']?><br>  
                                 
                  </address>
                </div>
                <!-- /.col -->
            
                <!-- /.col -->
                <div class="col-6 invoice-col">
                <b> Venta </b> #<?=$pedido['codVenta']?><br>
                
                  <b>Email:</b> <?=$usuarioVenta[0]['email'];?><br>
                  <b>Estado pedido: </b><?=$estadoVenta?>
                  
            
                 <br>
              <b>Celular:</b> <?=$pedido['celular'];?><br>
              <b>Provincia:</b><?=$provincia[0]['nombre']?><br> 
                </div>
    </div>
        
                <!-- /.col -->
                <p class="lead" style="opacity:.9;">Si tenés una duda o consulta <a href="contacto.php"> comunicate</a> <br>con nosotros en los horarios de atención y podremos asesorarte.</p>
                            <div class="table-responsive-sm order-table"> 
                                <table class="table table-sm" style="margin-bottom:1rem; color:#fff;">
                                      <thead style="background:#000 !important; border-bottom:2px solid rgba(255,255,255,.2);">
                <tr style="background:#000 !important;">
                  <th class="text-left" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Nombre</th>
                  <th class="text-center" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Fraccionamiento</th>
                  <th class="text-right" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">P. Unitario</th>
                  <th class="text-right" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Cantidad</th>
                  <th class="text-right" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Total</th>
                </tr>
                </thead>
                                        <tbody>
                  <?php 
                  $totalVenta=0;
                  $venta=getVenta($idVenta);
                  $ventaDetalle=getVentaDetalle($idVenta);
          foreach ($ventaDetalle as $key => $value) {
          $totalVenta += $value['totalLinea'];
          
          // Obtener símbolo de unidad si es posible
          $simbolo_unidad = '';
          if (isset($value['idProducto']) && $value['idProducto']) {
            $productoTmp = getProducto($value['idProducto']);
            if ($productoTmp && isset($productoTmp['idUnidad'])) {
              $unidadTmp = getUnidad($productoTmp['idUnidad']);
              if ($unidadTmp && isset($unidadTmp[0]['simbolo'])) {
                $simbolo_unidad = $unidadTmp[0]['simbolo'];
              }
            }
          }
          
          // Obtener tipo de fraccionamiento
          $tipoFraccionamiento = '';
          if (isset($value['idFraccionamiento']) && $value['idFraccionamiento'] > 0) {
            $fraccionamiento = getFraccionamiento($value['idFraccionamiento']);
            if (is_array($fraccionamiento) && count($fraccionamiento) > 0 && isset($fraccionamiento[0]['nombre'])) {
              $tipoFraccionamiento = $fraccionamiento[0]['nombre'];
            }
          }
                   ?>
                <tr>
                   
          <td class="text-left"><?=$value["nombre"];?> <?=$value["detalle"];?></td>
          <td class="text-center"><?=$tipoFraccionamiento ?: '-';?></td>
          <td class="text-right">$<?=number_format((float)$value['precio'],2,'.',',');?></td>
          <td class="text-right"><?=$value['cantidad'];?> <?=$simbolo_unidad?></td>
                 
          <td class="text-right">$<?=number_format((float)$value['totalLinea'],2,'.',',');?></td>
                 
              
                 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
                  <tfoot class="font-weight-600" style="background:rgba(255,255,255,.08); border-top:2px solid rgba(255,255,255,.2);">
                    <tr>
                      <td colspan="3" class="text-right" style="padding:.75rem 1rem; font-size:1.05rem; font-weight:700; color:#fff;">Total</td>
                      <td class="text-right" style="padding:.75rem 1rem; font-size:1.15rem; font-weight:700; color:var(--sm-primary);">$<?=$totalVenta;?> </td>
                    </tr>
                  </tfoot>
                                </table>
                <div class="col-12" style="border:1px solid rgba(255,255,255,.15); background:rgba(255,255,255,.03); border-radius:8px; padding:1rem;">
                                    <?php 
                                        $consulta=get('metodos_pago', $pedido['metodoElegido'], 'idMetodoPago')[0];
                                        

                                     ?>
                                     <?=$consulta['contenido'];?>
                                     
                                     <?php
                                     // Obtener TODOS los comprobantes de esta venta (historial de pagos)
                                     $sqlComps = "SELECT c.*, o.nombre as origenNombre 
                                                  FROM comprobantes_pago c
                                                  LEFT JOIN origenes_comprobantes o ON o.idOrigenComprobante = c.idOrigenComprobante
                                                  WHERE c.idVenta = :idVenta 
                                                  ORDER BY c.fechaSubida DESC";
                                     $stmtComps = $pdo->prepare($sqlComps);
                                     $stmtComps->execute(['idVenta' => $idVenta]);
                                     $comprobantes = $stmtComps->fetchAll(PDO::FETCH_ASSOC);
                                     
                                     // Comprobante más reciente para botón de subir
                                     $comprobante = !empty($comprobantes) ? $comprobantes[0] : null;
                                     ?>
                                     
                                     <?php if (!empty($comprobantes)): ?>
                                        <div style="margin-top: 20px; padding: 15px; background: rgba(255,255,255,0.05); border-radius: 8px;">
                                            <h4 style="color: #fff; margin-bottom: 15px;">
                                                <i class="fas fa-history"></i> Historial de Pagos
                                            </h4>
                                            <?php foreach ($comprobantes as $comp): ?>
                                                <div style="background: <?= $comp['estado'] == 'pendiente' ? '#fff3cd' : ($comp['estado'] == 'aprobado' ? '#d4edda' : '#f8d7da') ?>; color: <?= $comp['estado'] == 'pendiente' ? '#856404' : ($comp['estado'] == 'aprobado' ? '#155724' : '#721c24') ?>; padding: 12px; border-radius: 5px; margin-bottom: 10px;">
                                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                                        <div>
                                                            <strong>
                                                                <?php if ($comp['estado'] == 'pendiente'): ?>
                                                                    <i class="fas fa-clock"></i> En Revisión
                                                                <?php elseif ($comp['estado'] == 'aprobado'): ?>
                                                                    <i class="fas fa-check-circle"></i> Pago Aprobado
                                                                <?php else: ?>
                                                                    <i class="fas fa-times-circle"></i> Rechazado
                                                                <?php endif; ?>
                                                            </strong>
                                                            <br>
                                                            <small>
                                                                <?= htmlspecialchars($comp['origenNombre'] ?? 'N/A') ?>
                                                                <?php if ($comp['monto']): ?>
                                                                    - $<?= number_format($comp['monto'], 2) ?>
                                                                <?php endif; ?>
                                                            </small>
                                                            <br>
                                                            <small>Subido el <?= date('d/m/Y H:i', strtotime($comp['fechaSubida'])) ?></small>
                                                            <?php if ($comp['fechaAprobacion']): ?>
                                                                <br><small>Procesado el <?= date('d/m/Y H:i', strtotime($comp['fechaAprobacion'])) ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($comp['archivo']): ?>
                                                            <a href="comprobantes/<?= $comp['archivo'] ?>" target="_blank" class="btn btn-sm" style="background: rgba(0,0,0,0.2); color: inherit;">
                                                                <i class="fas fa-eye"></i> Ver
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($comp['observaciones']): ?>
                                                        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(0,0,0,0.1);">
                                                            <small><strong>Observaciones:</strong> <?= htmlspecialchars($comp['observaciones']) ?></small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                     <?php endif; ?>
                                     
                                     <?php if ($pedido['metodoElegido'] == 1): // Transferencia bancaria ?>
                                        
                                        <div style="margin-top: 20px; padding: 15px; background: rgba(255,255,255,0.05); border-radius: 8px;">
                                            <?php if ($comprobante && in_array($comprobante['estado'], ['pendiente', 'aprobado'])): ?>
                                                <!-- Ya tiene comprobante pendiente o aprobado, no mostrar botón -->
                                            <?php else: ?>
                                                <p style="color: #fff; margin-bottom: 10px;">
                                                    <i class="fas fa-info-circle"></i> Para confirmar tu pago, por favor subí el comprobante de transferencia
                                                </p>
                                                <a href="subir_comprobante?codigo=<?= $codigo ?>" class="btn btn-primary" style="background: var(--sm-primary); border: none;">
                                                    <i class="fas fa-upload"></i> Subir Comprobante de Transferencia
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                     <?php endif; ?>
                                </div>
                            </div>
            </div>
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