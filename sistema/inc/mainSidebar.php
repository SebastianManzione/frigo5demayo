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
    'ARCA' => 'text-warning',
    'AFIP' => 'text-warning',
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
  if (stripos($icono, '<i') === false) {
    $icono = '<i class="nav-icon fas fa-circle '.($clase !== '' ? $clase : '').'"></i>';
  }
  return $icono;
}

// Elige un icono descriptivo para subitems según nombre y archivo
function iconoSmartSubItem($nombre, $archivo) {
  $s = strtolower($nombre . ' ' . $archivo);
  if (strpos($s, 'estadis') !== false && strpos($s, 'client') !== false)    return '<i class="fas fa-chart-bar nav-icon text-info"></i>';
  if (strpos($s, 'estadis') !== false && strpos($s, 'proveedor') !== false) return '<i class="fas fa-chart-line nav-icon text-warning"></i>';
  if (strpos($s, 'estadis') !== false)                                       return '<i class="fas fa-chart-pie nav-icon text-info"></i>';
  if (strpos($s, 'precio') !== false)                                        return '<i class="fas fa-tags nav-icon text-success"></i>';
  if (strpos($s, 'cta_cte') !== false || strpos($s, 'ctacte') !== false ||
      strpos($s, 'cuenta cte') !== false || strpos($s, 'cuenta corriente') !== false)
                                                                              return '<i class="fas fa-file-invoice-dollar nav-icon text-cyan"></i>';
  if (strpos($s, 'historial') !== false || strpos($s, 'historico') !== false ||
      strpos($s, 'histórico') !== false)                                     return '<i class="fas fa-history nav-icon text-secondary"></i>';
  if (strpos($s, 'ingreso') !== false && strpos($s, 'stock') !== false)      return '<i class="fas fa-truck-loading nav-icon text-warning"></i>';
  if (strpos($s, 'entra') !== false && strpos($s, 'salida') !== false)       return '<i class="fas fa-exchange-alt nav-icon text-secondary"></i>';
  if (strpos($s, 'stock') !== false)                                         return '<i class="fas fa-warehouse nav-icon text-warning"></i>';
  if (strpos($s, 'arca') !== false || strpos($s, 'afip') !== false)          return '<i class="fas fa-file-invoice-dollar nav-icon text-warning"></i>';
  if (strpos($s, 'venta') !== false)                                         return '<i class="fas fa-shopping-cart nav-icon text-danger"></i>';
  if (strpos($s, 'carrito') !== false)                                       return '<i class="fas fa-shopping-basket nav-icon text-danger"></i>';
  if (strpos($s, 'caja') !== false)                                          return '<i class="fas fa-cash-register nav-icon text-success"></i>';
  if (strpos($s, 'pedido') !== false)                                        return '<i class="fas fa-clipboard-list nav-icon text-info"></i>';
  if (strpos($s, 'reparto') !== false || strpos($s, 'entrega') !== false)    return '<i class="fas fa-motorcycle nav-icon text-teal"></i>';
  if (strpos($s, 'chofer') !== false)                                        return '<i class="fas fa-id-card nav-icon text-cyan"></i>';
  if (strpos($s, 'veh') !== false)                                           return '<i class="fas fa-truck nav-icon text-teal"></i>';
  if (strpos($s, 'producto') !== false)                                      return '<i class="fas fa-box nav-icon text-success"></i>';
  if (strpos($s, 'categor') !== false)                                       return '<i class="fas fa-layer-group nav-icon text-orange"></i>';
  if (strpos($s, 'usuario') !== false)                                       return '<i class="fas fa-user-cog nav-icon text-purple"></i>';
  if (strpos($s, 'config') !== false)                                        return '<i class="fas fa-sliders-h nav-icon text-muted"></i>';
  if (strpos($s, 'método') !== false || strpos($s, 'metodo') !== false)      return '<i class="fas fa-credit-card nav-icon text-indigo"></i>';
  if (strpos($s, 'pago') !== false)                                          return '<i class="fas fa-money-bill-wave nav-icon text-success"></i>';
  if (strpos($s, 'reporte') !== false || strpos($s, 'report') !== false)     return '<i class="fas fa-chart-pie nav-icon text-secondary"></i>';
  if (strpos($s, 'impres') !== false || strpos($s, 'ticket') !== false)      return '<i class="fas fa-print nav-icon text-secondary"></i>';
  if (strpos($s, 'tv') !== false || strpos($s, 'pantalla') !== false)        return '<i class="fas fa-tv nav-icon text-secondary"></i>';
  if (strpos($s, 'panel') !== false)                                         return '<i class="fas fa-tachometer-alt nav-icon text-primary"></i>';
  if (strpos($s, 'balan') !== false)                                         return '<i class="fas fa-balance-scale nav-icon text-secondary"></i>';
  if (strpos($s, 'pieza') !== false)                                         return '<i class="fas fa-cut nav-icon text-warning"></i>';
  if (strpos($s, 'alta') !== false || strpos($s, 'nuevo') !== false ||
      strpos($s, 'agregar') !== false)                                        return '<i class="fas fa-plus-circle nav-icon text-success"></i>';
  if (strpos($s, 'client') !== false)                                        return '<i class="fas fa-user nav-icon text-info"></i>';
  if (strpos($s, 'proveedor') !== false)                                     return '<i class="fas fa-handshake nav-icon text-warning"></i>';
  return '<i class="fas fa-dot-circle nav-icon text-secondary"></i>';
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
$sidebarTieneProductosPrecios = false;

$rolUsuarioSidebar = (int)($_SESSION['login']['rol'] ?? 0);
$esRolCajero = ($rolUsuarioSidebar === 5);
$esRolOperativo = ($rolUsuarioSidebar === 10);

// Construir páginas permitidas desde módulos (Cajero y Operativo)
$paginasPermitidasCajero = [];
$paginasPermitidasOperativo = [];
if ($esRolCajero || $esRolOperativo) {
    $_catRol  = getCatalogoModulos();
    $_modRol  = array_unique(array_merge(
        getModulosUsuario($_SESSION['login']['idUsuario']),
        getModulosDefault($rolUsuarioSidebar)
    ));
    $_paginasRol = [];
    foreach ($_modRol as $_m) {
        if (isset($_catRol[$_m])) {
            $_paginasRol = array_merge($_paginasRol, $_catRol[$_m]['paginas']);
        }
    }
    // Páginas auxiliares de TV/config que los cajeros suelen necesitar
    if ($esRolCajero) {
        $_paginasRol = array_merge($_paginasRol, ['config', 'lista_precios_tv', 'tvs_admin']);
    }
    if ($esRolCajero) {
        $paginasPermitidasCajero = array_values(array_unique($_paginasRol));
    } else {
        $paginasPermitidasOperativo = array_values(array_unique($_paginasRol));
    }
}

function permitidoParaRol($archivo, $esRolCajero, $paginasPermitidasCajero){
  global $esRolOperativo, $paginasPermitidasOperativo;
  if ($esRolOperativo) {
      if (empty($paginasPermitidasOperativo)) { return true; }
      $norm = normalizarArchivo((string)$archivo);
      return in_array($norm, $paginasPermitidasOperativo, true);
  }
  if (!$esRolCajero) { return true; }
  $norm = normalizarArchivo((string)$archivo);
  return in_array($norm, $paginasPermitidasCajero, true);
}

function sidebarEsItemArca($nombreArchivo){
  $norm = normalizarArchivo((string)$nombreArchivo);
  return in_array($norm, ['facturas_arca', 'iva_ventas', 'factura_arca', 'config_arca'], true);
}

function sidebarArchivoActivo($nombreArchivo){
  global $archivoActualNorm;
  $norm = normalizarArchivo((string)$nombreArchivo);
  if ($archivoActualNorm === $norm) { return true; }
  if ($archivoActualNorm === 'factura_arca' && $norm === 'facturas_arca') { return true; }
  return false;
}

function prioridadSidebar($nombre){
  $nombre = strtolower((string)$nombre);
  $map = [
    'inicio' => 10,
    'dashboard' => 10,
    'clientes' => 20,
    'proveedores' => 22,
    'ventas' => 30,
    'arca' => 32,
    'afip' => 32,
    'caja' => 35,
    'productos' => 40,
    'stock' => 45,
    'listas' => 50,
    'reparto' => 60,
    'veh' => 62,
    'config' => 90,
    'usuario' => 92,
  ];
  foreach($map as $k => $v){
    if (strpos($nombre, $k) !== false) { return $v; }
  }
  return 70;
}
?>





  <!-- Main Sidebar Container -->
  <?php $sidebarCajeroClass = ($archivoActualNorm === 'cajero') ? ' sidebar-no-expand' : ''; ?>
  <aside class="main-sidebar sidebar-dark-primary elevation-4<?=$sidebarCajeroClass?>" id="main-sidebar" style="<?=$GLOBALS['navbarActivada']?>">
    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
        <div class="info pl-2">
          <a href="#" class="d-block"><?=$_SESSION['login']['nombre'];?></a>
        </div>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline mb-2">
        <div class="input-group" data-widget="sidebar-search" style="width:100%;">
          <input class="form-control form-control-sidebar" type="search" placeholder="Buscar en menú..." aria-label="Buscar" id="sidebarMenuSearch">
          <div class="input-group-append">
            <button class="btn btn-sidebar" type="button">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div>
      </div>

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
    $archivoNorm = normalizarArchivo((string)($it['nombre_archivo'] ?? ''));
    if ($archivoNorm === 'vender' || $archivoNorm === 'ingreso_stock_mercaderia') { continue; }
    // Filtrar por activo si existe
    if (isset($it['activo']) && (string)$it['activo'] !== '1') { continue; }
    $seen[$id] = true;
    $norm[] = $it;
  }
  // Ordenar por campo orden de la base de datos
  usort($norm, function($a,$b){ 
    $oa = isset($a['orden']) && is_numeric($a['orden']) ? intval($a['orden']) : 9999;
    $ob = isset($b['orden']) && is_numeric($b['orden']) ? intval($b['orden']) : 9999;
    return $oa <=> $ob;
  });
  $itemsSidebar = $norm;
}

$tieneGrupoArca = false;
foreach ($itemsSidebar as $itArca) {
  $nombreArca = strtolower((string)($itArca['nombre'] ?? ''));
  $archivoArca = trim((string)($itArca['nombre_archivo'] ?? ''));
  if ($archivoArca === '' && (preg_match('/\barca\b/u', $nombreArca) || strpos($nombreArca, 'afip') !== false)) {
    $tieneGrupoArca = true;
    break;
  }
}
if (!$tieneGrupoArca && permitidoParaRol('facturas_arca', $esRolCajero, $paginasPermitidasCajero)) {
  $itemsSidebar[] = [
    'idItemSidebar' => 'arca-virtual',
    'nombre' => 'ARCA',
    'nombre_archivo' => '',
    'icono' => '<i class="nav-icon fas fa-file-invoice-dollar"></i>',
    'orden' => 4,
    'activo' => 1,
  ];
}

      $sidebarCajaSplitRenderizado = false;
      foreach ($itemsSidebar as $key => $value) {
        $idItemSidebar=$value['idItemSidebar'];

          $archivo=$value['nombre_archivo'];
          if (normalizarArchivo((string)$archivo) === 'productos_precios') {
            $sidebarTieneProductosPrecios = true;
          }
            $tmp= archivoActual($archivo,$archivo_actual); //pasamos el filename y $archivo_actual y devuelve archivoActual()['filename'], archivoActual['active']
            if (strlen($archivo)>0) { //si  tiene nombre de archivos desplegamos una li
              if (!permitidoParaRol($archivo, $esRolCajero, $paginasPermitidasCajero)) { continue; }
              $archivoNormItem = normalizarArchivo((string)$archivo);
              if (sidebarEsItemArca($archivoNormItem)) { continue; }
              if (in_array($archivoNormItem, ['caja_reportes', 'caja_actual', 'caja_historica'], true)) {
                if (!empty($sidebarCajaSplitRenderizado)) { continue; }
                $sidebarCajaSplitRenderizado = true;
                $itemsCajaSplit = [
                  ['archivo' => 'caja_actual', 'nombre' => 'Caja actual', 'icono' => '<i class="nav-icon fas fa-cash-register"></i>'],
                  ['archivo' => 'caja_historica', 'nombre' => 'Caja histórica', 'icono' => '<i class="nav-icon fas fa-history"></i>'],
                ];
                foreach ($itemsCajaSplit as $itemCaja) {
                  if (!permitidoParaRol($itemCaja['archivo'], $esRolCajero, $paginasPermitidasCajero)) { continue; }
                  $activeCaja = $archivoActualNorm === $itemCaja['archivo'] ? 'active' : '';
                  ?>
 <li class="nav-item " data-menu-label="<?=htmlspecialchars($itemCaja['nombre'], ENT_QUOTES, 'UTF-8')?>">
  <a href="<?=$itemCaja['archivo']?>" class="nav-link <?=$activeCaja?>">
        <?=colorizarIconoSidebar($itemCaja['nombre'],$itemCaja['icono'])?>
              <p><?=$itemCaja['nombre']?> </p>
            </a>
          </li>
                  <?php
                }
                continue;
              }
              // code...
           
      ?>
 <li class="nav-item " data-menu-label="<?=htmlspecialchars((string)$value['nombre'], ENT_QUOTES, 'UTF-8')?>">
  <a href="<?=trim((string)$tmp['filename'])?>" class="nav-link <?=$tmp['active']?>">
        <?=colorizarIconoSidebar($value['nombre'],$value['icono'])?>
              <p><?=$value['nombre']?> </p>
            </a>
          </li>

  <?php  }  
            else{ //si no tiene longitud nombre de archivo hacemos una li
              $subItems = ($idItemSidebar === 'arca-virtual') ? [] : getSubItemsSidebar($idItemSidebar);
              // Deduplicar subitems por nombre_archivo+nombre y ordenarlos
              if (is_array($subItems)){
                $seenSub = [];
                $normSub = [];
                foreach($subItems as $si){
                  $subArchivoNorm = normalizarArchivo((string)($si['nombre_archivo'] ?? ''));
                  if ($subArchivoNorm === 'vender' || $subArchivoNorm === 'ingreso_stock_mercaderia') { continue; }
                  if (!permitidoParaRol($si['nombre_archivo'] ?? '', $esRolCajero, $paginasPermitidasCajero)) { continue; }
                  $k = strtolower(($si['nombre_archivo'] ?? '').'|'.($si['nombre'] ?? ''));
                  if (isset($seenSub[$k])) { continue; }
                  // Filtrar por activo si existe
                  if (isset($si['activo']) && (string)$si['activo'] !== '1') { continue; }
                  $seenSub[$k] = true;
                  $normSub[] = $si;
                }
                usort($normSub, function($a,$b){ 
                  $pa = prioridadSidebar($a['nombre'] ?? '');
                  $pb = prioridadSidebar($b['nombre'] ?? '');
                  if ($pa !== $pb) { return $pa <=> $pb; }
                  $oa = isset($a['orden']) && is_numeric($a['orden']) ? intval($a['orden']) : 9999;
                  $ob = isset($b['orden']) && is_numeric($b['orden']) ? intval($b['orden']) : 9999;
                  if ($oa === $ob) { return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? ''); }
                  return $oa <=> $ob; 
                });
                $subItems = $normSub;
              }
              $nombreGrupoSidebar = (string)($value['nombre'] ?? '');
              $esGrupoClientes   = (stripos($nombreGrupoSidebar, 'cliente') !== false);
              $esGrupoProveedores = (stripos($nombreGrupoSidebar, 'proveedor') !== false);
              $esGrupoProductos  = (stripos($nombreGrupoSidebar, 'producto') !== false);
              $esGrupoStock      = (stripos($nombreGrupoSidebar, 'stock') !== false);
              $esGrupoPreparacion = (stripos($nombreGrupoSidebar, 'preparaci') !== false);
              $esGrupoArca       = (preg_match('/\barca\b/u', strtolower($nombreGrupoSidebar)) || stripos($nombreGrupoSidebar, 'afip') !== false);
              if (is_array($subItems)) {
                $archivosSubItems = array_map(fn($si) => normalizarArchivo((string)($si['nombre_archivo'] ?? '')), $subItems);
              } else {
                $archivosSubItems = [];
                $subItems = [];
              }
              if (in_array('productos_precios', $archivosSubItems, true)) {
                $sidebarTieneProductosPrecios = true;
              }
              if (!$esGrupoArca) {
                $subItems = array_values(array_filter($subItems, function ($si) {
                  return !sidebarEsItemArca($si['nombre_archivo'] ?? '');
                }));
                $archivosSubItems = array_map(fn($si) => normalizarArchivo((string)($si['nombre_archivo'] ?? '')), $subItems);
              }
              if ($esGrupoArca) {
                $itemsArcaGrupo = [
                  ['archivo' => 'facturas_arca', 'nombre' => 'Facturas ARCA', 'icono' => '<i class="fas fa-file-invoice nav-icon text-warning"></i>', 'orden' => 1],
                  ['archivo' => 'iva_ventas', 'nombre' => 'IVA Ventas', 'icono' => '<i class="fas fa-book nav-icon text-success"></i>', 'orden' => 2],
                  ['archivo' => 'config_arca', 'nombre' => 'Configuración', 'icono' => '<i class="fas fa-sliders-h nav-icon text-muted"></i>', 'orden' => 3],
                ];
                foreach ($itemsArcaGrupo as $itemArca) {
                  if (in_array($itemArca['archivo'], $archivosSubItems, true)) { continue; }
                  if (!permitidoParaRol($itemArca['archivo'], $esRolCajero, $paginasPermitidasCajero)) { continue; }
                  $subItems[] = [
                    'nombre_archivo' => $itemArca['archivo'],
                    'nombre' => $itemArca['nombre'],
                    'icono' => $itemArca['icono'],
                    'orden' => $itemArca['orden'],
                    'activo' => 1,
                  ];
                  $archivosSubItems[] = $itemArca['archivo'];
                }
                usort($subItems, function ($a, $b) {
                  $oa = isset($a['orden']) && is_numeric($a['orden']) ? intval($a['orden']) : 9999;
                  $ob = isset($b['orden']) && is_numeric($b['orden']) ? intval($b['orden']) : 9999;
                  if ($oa === $ob) { return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? ''); }
                  return $oa <=> $ob;
                });
              }
              $tieneCajaReportesSplit = in_array('caja_reportes', $archivosSubItems, true)
                || in_array('caja_actual', $archivosSubItems, true)
                || in_array('caja_historica', $archivosSubItems, true);
              if ($tieneCajaReportesSplit) {
                foreach ($subItems as &$siCaja) {
                  if (normalizarArchivo((string)($siCaja['nombre_archivo'] ?? '')) === 'caja_reportes') {
                    $siCaja['nombre_archivo'] = 'caja_actual';
                    $siCaja['nombre'] = 'Caja actual';
                  }
                }
                unset($siCaja);
                $archivosSubItems = array_map(fn($si) => normalizarArchivo((string)($si['nombre_archivo'] ?? '')), $subItems);
                if (!in_array('caja_actual', $archivosSubItems, true) && permitidoParaRol('caja_actual', $esRolCajero, $paginasPermitidasCajero)) {
                  $subItems[] = [
                    'nombre_archivo' => 'caja_actual',
                    'nombre' => 'Caja actual',
                    'icono' => '<i class="nav-icon fas fa-cash-register"></i>',
                    'orden' => 10,
                    'activo' => 1,
                  ];
                  $archivosSubItems[] = 'caja_actual';
                }
                if (!in_array('caja_historica', $archivosSubItems, true) && permitidoParaRol('caja_historica', $esRolCajero, $paginasPermitidasCajero)) {
                  $subItems[] = [
                    'nombre_archivo' => 'caja_historica',
                    'nombre' => 'Caja histórica',
                    'icono' => '<i class="nav-icon fas fa-history"></i>',
                    'orden' => 11,
                    'activo' => 1,
                  ];
                  $archivosSubItems[] = 'caja_historica';
                }
              }
              // Forzar ítems de entrega bajo Preparación (tablet + historial)
              if ($esGrupoPreparacion) {
                if (!in_array('pedidos_entrega', $archivosSubItems, true) && permitidoParaRol('pedidos_entrega', $esRolCajero, $paginasPermitidasCajero)) {
                  $subItems[] = [
                    'nombre_archivo' => 'pedidos_entrega',
                    'nombre' => 'Entregas',
                    'icono' => '<i class="nav-icon fas fa-hand-holding"></i>',
                    'orden' => 5,
                    'activo' => 1,
                  ];
                  $archivosSubItems[] = 'pedidos_entrega';
                }
                if (!in_array('pedidos_entrega_historial', $archivosSubItems, true) && permitidoParaRol('pedidos_entrega_historial', $esRolCajero, $paginasPermitidasCajero)) {
                  $subItems[] = [
                    'nombre_archivo' => 'pedidos_entrega_historial',
                    'nombre' => 'Historial entregas',
                    'icono' => '<i class="nav-icon fas fa-history"></i>',
                    'orden' => 6,
                    'activo' => 1,
                  ];
                  $archivosSubItems[] = 'pedidos_entrega_historial';
                }
              }
              if ($esGrupoClientes && !in_array('estadisticas_clientes', $archivosSubItems, true) && permitidoParaRol('estadisticas_clientes', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'estadisticas_clientes',
                  'nombre' => 'Estadísticas de Clientes',
                  'icono' => '<i class="fas fa-chart-bar nav-icon text-info"></i>',
                  'orden' => 998,
                  'activo' => 1,
                ];
              }
              if ($esGrupoClientes && (int)$rolUsuarioSidebar === 22 && !in_array('ctacte_saldo_inicial', $archivosSubItems, true)) {
                $subItems[] = [
                  'nombre_archivo' => 'ctacte_saldo_inicial',
                  'nombre' => 'Saldo inicial cta. cte.',
                  'icono' => '<i class="fas fa-balance-scale nav-icon text-warning"></i>',
                  'orden' => 997,
                  'activo' => 1,
                ];
              }
              if ($esGrupoProveedores && !in_array('estadisticas_proveedores', $archivosSubItems, true) && permitidoParaRol('estadisticas_proveedores', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'estadisticas_proveedores',
                  'nombre' => 'Estadísticas de Proveedores',
                  'icono' => '<i class="fas fa-chart-line nav-icon text-warning"></i>',
                  'orden' => 998,
                  'activo' => 1,
                ];
              }
              if ($esGrupoProveedores && (int)$rolUsuarioSidebar === 22 && !in_array('ctacte_proveedor_saldo_inicial', $archivosSubItems, true)) {
                $subItems[] = [
                  'nombre_archivo' => 'ctacte_proveedor_saldo_inicial',
                  'nombre' => 'Saldo inicial cta. cte.',
                  'icono' => '<i class="fas fa-balance-scale nav-icon text-warning"></i>',
                  'orden' => 997,
                  'activo' => 1,
                ];
              }
              if ($esGrupoStock && !in_array('ingreso_stock_historial', $archivosSubItems, true) && permitidoParaRol('ingreso_stock_historial', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'ingreso_stock_historial',
                  'nombre' => 'Historial de Ingresos',
                  'icono' => '<i class="fas fa-truck-loading nav-icon"></i>',
                  'orden' => 46,
                  'activo' => 1,
                ];
              }
              if ($esGrupoStock && !in_array('ingreso_lotes_historial', $archivosSubItems, true) && permitidoParaRol('ingreso_lotes_historial', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'ingreso_lotes_historial',
                  'nombre' => 'Lotes procesados',
                  'icono' => '<i class="fas fa-clipboard-check nav-icon text-success"></i>',
                  'orden' => 46,
                  'activo' => 1,
                ];
              }
              if ((in_array('rendicion_chofer', $archivosSubItems, true) || in_array('cajero', $archivosSubItems, true))
                && !in_array('ingreso_lotes_historial', $archivosSubItems, true)
                && permitidoParaRol('ingreso_lotes_historial', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'ingreso_lotes_historial',
                  'nombre' => 'Lotes procesados',
                  'icono' => '<i class="fas fa-clipboard-check nav-icon text-success"></i>',
                  'orden' => 54,
                  'activo' => 1,
                ];
              }
              if ($esGrupoStock && !in_array('stock_movimientos_reporte', $archivosSubItems, true) && permitidoParaRol('stock_movimientos_reporte', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'stock_movimientos_reporte',
                  'nombre' => 'Entradas y Salidas',
                  'icono' => '<i class="fas fa-balance-scale nav-icon"></i>',
                  'orden' => 47,
                  'activo' => 1,
                ];
              }
              if ((in_array('rendicion_chofer', $archivosSubItems, true) || in_array('cajero', $archivosSubItems, true))
                && !in_array('historial_rendiciones_chofer', $archivosSubItems, true)
                && permitidoParaRol('historial_rendiciones_chofer', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'historial_rendiciones_chofer',
                  'nombre' => 'Historial de reparto',
                  'icono' => '<i class="fas fa-route nav-icon text-teal"></i>',
                  'orden' => 55,
                  'activo' => 1,
                ];
              }
              if ($esGrupoProductos && !in_array('productos_precios', $archivosSubItems, true) && permitidoParaRol('productos_precios', $esRolCajero, $paginasPermitidasCajero)) {
                $subItems[] = [
                  'nombre_archivo' => 'productos_precios',
                  'nombre' => 'Productos - Precios',
                  'icono' => '<i class="fas fa-tags nav-icon"></i>',
                  'orden' => 41,
                  'activo' => 1,
                ];
                $sidebarTieneProductosPrecios = true;
              }
              // Si no hay subitems en DB, omitimos el grupo (no inyectar fallbacks)
              if (empty($subItems)) { continue; }
           
      $active="";
      $menu="";

              for ($i=0; $i < count($subItems); $i++) { 
                if (sidebarArchivoActivo($subItems[$i]['nombre_archivo'])) {
                  $active="active";
                  $menu="menu-open";
                  break;
                } 
              }
          
              ?>

  <li class="nav-item <?=trim($menu)?>" data-menu-label="<?=htmlspecialchars((string)$value['nombre'], ENT_QUOTES, 'UTF-8')?>">
            <a href="#" class="nav-link <?=trim($active)?>">
           <?=colorizarIconoSidebar($value['nombre'],$value['icono'])?>
              <p>
                <?=$value['nombre']?>
                <i class="right fas fa-angle-left"></i>
              </p>
            </a>
              <ul class="nav nav-treeview">
              <?php

 foreach ($subItems as $key2 => $subItem) {
 $active2="";
  if (sidebarArchivoActivo($subItem['nombre_archivo'])) {
    $active2=" active";
  } 
  $nombreSubItem = $subItem['nombre'] ?? '';
  $archivoSubItem = normalizarArchivo((string)($subItem['nombre_archivo'] ?? ''));
  if ($archivoSubItem === 'estadisticas_clientes') {
    $nombreSubItem = 'Estadísticas de Clientes';
  }
  if ($archivoSubItem === 'estadisticas_proveedores') {
    $nombreSubItem = 'Estadísticas de Proveedores';
  }
  if ($archivoSubItem === 'caja_actual') {
    $nombreSubItem = 'Caja actual';
  }
  if ($archivoSubItem === 'caja_historica') {
    $nombreSubItem = 'Caja histórica';
  }
  if ($archivoSubItem === 'facturas_arca') {
    $nombreSubItem = 'Facturas ARCA';
  }
  if ($archivoSubItem === 'config_arca') {
    $nombreSubItem = 'Configuración';
  }
 ?>
    <li class="nav-item" data-menu-label="<?=htmlspecialchars((string)$nombreSubItem, ENT_QUOTES, 'UTF-8')?>">
                <a href="<?=normalizarArchivo((string)$subItem['nombre_archivo'])?>" class="nav-link <?=$active2?>">
                  <?php 
                  $iconoSub = trim($subItem['icono'] ?? '');
                  // Si está vacío o es el círculo genérico, usar icono inteligente por nombre/archivo
                  if (empty($iconoSub) || $iconoSub === '<i class="far fa-circle nav-icon"></i>') {
                    echo iconoSmartSubItem($nombreSubItem, $subItem['nombre_archivo'] ?? '');
                  } else {
                    echo colorizarIconoSidebar($nombreSubItem, $iconoSub);
                  }
                  ?>
                  <p><?=$nombreSubItem?></p>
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

<?php if (!$sidebarTieneProductosPrecios && permitidoParaRol('productos_precios', $esRolCajero, $paginasPermitidasCajero)): ?>
  <li class="nav-item" data-menu-label="Productos - Precios">
    <a href="productos_precios" class="nav-link <?=$archivoActualNorm==='productos_precios' ? 'active' : ''?>">
      <i class="nav-icon fas fa-tags text-success"></i>
      <p>Productos - Precios</p>
    </a>
  </li>
<?php endif; ?>


   

   




        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>


<?php if ((string)$GLOBALS['navbarActivada'] === '0' || $GLOBALS['navbarActivada'] === 0): ?>
<script>
  $("#main-sidebar").css("display", "none");
</script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var input = document.getElementById('sidebarMenuSearch');
  if (!input) return;

  var topItems = Array.prototype.slice.call(document.querySelectorAll('#main-sidebar .nav-sidebar > .nav-item'));

  function textNorm(t){
    return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
  }

  function aplicarFiltro(){
    var term = textNorm(input.value);
    topItems.forEach(function(item){
      var ownLabel = textNorm(item.getAttribute('data-menu-label') || item.textContent || '');
      var subItems = Array.prototype.slice.call(item.querySelectorAll(':scope > ul.nav-treeview > li.nav-item'));
      var matchedSub = 0;

      if (subItems.length){
        subItems.forEach(function(sub){
          var subLabel = textNorm(sub.getAttribute('data-menu-label') || sub.textContent || '');
          var hit = !term || subLabel.indexOf(term) !== -1 || ownLabel.indexOf(term) !== -1;
          sub.style.display = hit ? '' : 'none';
          if (hit) matchedSub++;
        });
      }

      var hitOwn = !term || ownLabel.indexOf(term) !== -1;
      var visible = hitOwn || matchedSub > 0;
      item.style.display = visible ? '' : 'none';

      if (subItems.length){
        if (term && matchedSub > 0) item.classList.add('menu-open');
        if (!term) item.classList.remove('menu-open');
      }
    });
  }

  input.addEventListener('input', aplicarFiltro);
});
</script>