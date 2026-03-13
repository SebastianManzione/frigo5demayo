<?php if ($GLOBALS['navbarActivada']== false) {
    $GLOBALS['navbarActivada']='display:none;';
  }

// Mapeo de colores para iconos según nombre del item
function colorizarIconoSidebar($nombre, $icono){
  $map = [
    'Dashboard' => 'text-primary',
    'Inicio' => 'text-primary',
    'Productos' => 'text-success',
    'Stock' => 'text-warning',
    'Stock General' => 'text-warning',
    'Ventas' => 'text-danger',
    'Clientes' => 'text-info',
    'Reparto' => 'text-teal',
    'Vehículos' => 'text-teal',
    'Cargar' => 'text-success',
    'Alta' => 'text-primary',
    'Piezas' => 'text-warning',
    'Movimientos' => 'text-secondary',
    'Configuración' => 'text-muted',
    'Config' => 'text-muted',
    'Categorías' => 'text-orange',
    'Usuarios' => 'text-purple',
    'Estadísticas' => 'text-info',
  'Chofer' => 'text-cyan',
    'Link' => 'text-yellow',
    'Métodos' => 'text-indigo'
  ];
  $clase = '';
  foreach($map as $clave=>$val){
    if (stripos($nombre, $clave)!==false){
      $clase = $val; break;
    }
  }
  if ($clase && strpos($icono,'text-')===false){
    // insertar clase sin romper otros atributos
    $icono = preg_replace('/<i(.*?)class="([^"]*)"/','<i$1class="$2 '.$clase.'"',$icono);
  }
  return $icono;
}

// Normaliza nombres de archivo quitando extensión y querystring
function normalizarArchivo($nombre){
  $nombre = trim($nombre);
  // quitar query string si existe
  $parts = explode('?', $nombre, 2);
  $nombre = $parts[0];
  // quitar extensión .php si existe
  if(substr($nombre,-4)=='.php'){ $nombre = substr($nombre,0,-4); }
  return strtolower($nombre);
}

// Archivo actual normalizado (usa variable global definida en includes.php)
global $archivo_actual;
$archivoActualNorm = normalizarArchivo($archivo_actual);

$rolUsuarioSidebar = (int)($_SESSION['login']['rol'] ?? 0);
$esRolCajero = ($rolUsuarioSidebar === 5);
$paginasPermitidasCajero = ['cajero', 'caja_reportes', 'panel_central', 'carritos_cerrados', 'config', 'lista_precios_tv'];

function permitidoParaRol($archivo, $esRolCajero, $paginasPermitidasCajero){
  if (!$esRolCajero) { return true; }
  $norm = normalizarArchivo((string)$archivo);
  return in_array($norm, $paginasPermitidasCajero, true);
}
?>





  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4" id="main-sidebar" style="<?=$GLOBALS['navbarActivada']?>">
    <!-- Brand Logo -->
    <a href="index" class="brand-link" style="text-align: center; display: block;">
      <?php 
      $logoPath = '../assets/images/logo.png';
      if (!is_file($logoPath)) {
        $logoPath = '../assets/images/favicon.png';
      }
      if (is_file($logoPath)) {
      ?>
        <img src="<?=$logoPath?>" alt="<?=$config['nombre_empresa']?>" style="max-width: 85%; max-height: 60px; height: auto; display: inline-block; margin: 0 auto;">
      <?php } else { ?>
        <span class="brand-text font-weight-light"><?=$config['nombre_empresa'];?></span>
      <?php } ?>
    </a>





    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="image">
          <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
        </div>
        <div class="info">
          <a href="#" class="d-block"><?=$_SESSION['login']['nombre'];?></a>
        </div>
      </div>

      <!-- SidebarSearch Form -->

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
<?php $itemsSidebar=getItemsSidebar();
// Normalizar y deduplicar items por idItemSidebar y ordenar por nombre
if (is_array($itemsSidebar)){
  $seen = [];
  $norm = [];
  foreach($itemsSidebar as $it){
    if (!isset($it['idItemSidebar'])) { continue; }
    $id = (string)$it['idItemSidebar'];
    if (isset($seen[$id])) { continue; }
    // Filtrar por activo si existe
    if (isset($it['activo']) && (string)$it['activo'] !== '1') { continue; }
    $seen[$id] = true;
    $norm[] = $it;
  }
  // Ordenar por 'orden' si existe, si no, por nombre
  usort($norm, function($a,$b){ 
    $oa = isset($a['orden']) && is_numeric($a['orden']) ? intval($a['orden']) : 9999;
    $ob = isset($b['orden']) && is_numeric($b['orden']) ? intval($b['orden']) : 9999;
    if ($oa === $ob) { return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? ''); }
    return $oa <=> $ob; 
  });
  $itemsSidebar = $norm;
}

      foreach ($itemsSidebar as $key => $value) {
        $idItemSidebar=$value['idItemSidebar'];

          $archivo=$value['nombre_archivo'];
            $tmp= archivoActual($archivo,$archivo_actual); //pasamos el filename y $archivo_actual y devuelve archivoActual()['filename'], archivoActual['active']
            if (strlen($archivo)>0) { //si  tiene nombre de archivos desplegamos una li
              if (!permitidoParaRol($archivo, $esRolCajero, $paginasPermitidasCajero)) { continue; }
              // code...
           
      ?>
 <li class="nav-item ">
  <a href=" <?=$tmp['filename']?>" class="nav-link <?=$tmp['active']?>">
        <?=colorizarIconoSidebar($value['nombre'],$value['icono'])?>
              <p><?=$value['nombre']?> </p>
            </a>
          </li>

  <?php  }  
            else{ //si no tiene longitud nombre de archivo hacemos una li
              $subItems=getSubItemsSidebar($idItemSidebar);
              // Deduplicar subitems por nombre_archivo+nombre y ordenarlos
              if (is_array($subItems)){
                $seenSub = [];
                $normSub = [];
                foreach($subItems as $si){
                  if (!permitidoParaRol($si['nombre_archivo'] ?? '', $esRolCajero, $paginasPermitidasCajero)) { continue; }
                  $k = strtolower(($si['nombre_archivo'] ?? '').'|'.($si['nombre'] ?? ''));
                  if (isset($seenSub[$k])) { continue; }
                  // Filtrar por activo si existe
                  if (isset($si['activo']) && (string)$si['activo'] !== '1') { continue; }
                  $seenSub[$k] = true;
                  $normSub[] = $si;
                }
                usort($normSub, function($a,$b){ 
                  $oa = isset($a['orden']) && is_numeric($a['orden']) ? intval($a['orden']) : 9999;
                  $ob = isset($b['orden']) && is_numeric($b['orden']) ? intval($b['orden']) : 9999;
                  if ($oa === $ob) { return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? ''); }
                  return $oa <=> $ob; 
                });
                $subItems = $normSub;
              }
              // Si no hay subitems en DB, omitimos el grupo (no inyectar fallbacks)
              if (empty($subItems)) { continue; }
           
      $active="";   $menu="";

              for ($i=0; $i < count($subItems); $i++) { 
                $subNorm = normalizarArchivo($subItems[$i]['nombre_archivo']);
                if ($archivoActualNorm==$subNorm) {
                  $active=" active menu-open";$menu="  menu-open";
                  break;
                } 
              }
          
              ?>

  <li class="nav-item <?=$active.$menu?>">
            <a href="#" class="nav-link <?= $active ?>">
           <?=colorizarIconoSidebar($value['nombre'],$value['icono'])?>
              <p>
                <?=$value['nombre']?>
              </p>
            </a>
              <ul class="nav nav-treeview">
              <?php

 foreach ($subItems as $key2 => $subItem) {
 $active2="";
  if ($archivoActualNorm==normalizarArchivo($subItem['nombre_archivo'])) {
    $active2=" active";
  } 
 ?>
    <li class="nav-item">
                <a href="<?=$subItem['nombre_archivo']?>.php" class="nav-link <?=$active2?>">
                  <?php 
                  $iconoSub = $subItem['icono'] ?? '<i class="far fa-circle nav-icon"></i>';
                  echo colorizarIconoSidebar($subItem['nombre'], $iconoSub);
                  ?>
                  <p><?=$subItem['nombre']?></p>
                </a>
              </li>

 <?php
 }

?>
             
          
         
           
            </ul>
          </li>

<?php
            }

    }

 ?>

   




        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>


 <?php            
if ($GLOBALS['navbarActivada']==0) { //
  echo "string";
  echo '<script>
    $("#main-sidebar").css("display", "none");
  
</script>';
   ?>

   <?php
 } ?>