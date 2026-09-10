<?php include('includes.php');

// ── Cargar todos los tipos de promedio disponibles con su producto origen ─
$tiposPromedio = consultar([], "SELECT tp.*, p.nombre AS nombreOrigen FROM tipo_promedio tp LEFT JOIN productos p ON p.idProducto=tp.idProductoOrigen WHERE tp.activo=1 ORDER BY tp.idTipoPromedio ASC");

// Cargar catálogo completo de productos activos para selección y búsqueda
$todosLosProductos = consultar([], "SELECT idProducto, nombre, stock, precio, precioMayorista FROM productos WHERE activo=1 ORDER BY nombre ASC");
$todosLosProductos = is_array($todosLosProductos) ? $todosLosProductos : [];

// Cargar ubicaciones de stock
$ubicaciones = consultar([], "SELECT idUbicacion, nombre FROM stock_ubicaciones WHERE activo=1 ORDER BY nombre ASC");
$ubicaciones = is_array($ubicaciones) ? $ubicaciones : [];

// Determinar tipo actual (GET tiene prioridad > POST > ninguno)
$idTipoPromedio = 0;
if (isset($_GET['tipo']) && (int)$_GET['tipo'] > 0)       $idTipoPromedio = (int)$_GET['tipo'];
elseif (isset($_POST['idTipoPromedio']) && (int)$_POST['idTipoPromedio'] > 0) $idTipoPromedio = (int)$_POST['idTipoPromedio'];

$tipoActual = null;
foreach ($tiposPromedio as $t) {
    if ((int)$t['idTipoPromedio'] === $idTipoPromedio) { $tipoActual = $t; break; }
}
$mostrarSelector = ($tipoActual === null);

// Variables con valores seguros para cuando se muestra el selector
$kgMedia = 94; $precioKG = 4550; $precioMedia = 0;
$items = []; $productosById = [];
$totalMinorista = 0; $totalMayorista = 0; $kgAcumulados = 0; $porcentajeAcumulado = 0;

if (!$mostrarSelector) {
    // ── Persistencia kgMedia/precioKG por tipo ────────────────────────────
    $sk = 'prom_' . $idTipoPromedio;
    if (isset($_POST['kgMedia'])) {
        $_SESSION[$sk.'_kg']     = $_POST['kgMedia'];
        $_SESSION[$sk.'_precio'] = $_POST['precioKG'];
    }
    if (isset($_SESSION[$sk.'_kg'])) {
        $kgMedia  = (float)$_SESSION[$sk.'_kg'];
        $precioKG = (float)$_SESSION[$sk.'_precio'];
    }
    $precioMedia = $kgMedia * $precioKG;

    // ── Cargar ítems del tipo: producto + porcentaje + precios de trabajo ──
    $items = consultar(['tipo' => $idTipoPromedio],
        "SELECT ptp.idPTP, ptp.idProducto, ptp.porcentajeMedia, ptp.precioMinorista, ptp.precioMayorista,
                p.nombre, p.precio AS precioActualProd, p.precioMayorista AS precioActualMay, p.stock AS stockActual
         FROM producto_tipo_promedio ptp
         JOIN productos p ON p.idProducto = ptp.idProducto
         WHERE ptp.idTipoPromedio = :tipo
         ORDER BY p.nombre ASC");

    // ── Calcular totales ──────────────────────────────────────────────────
    foreach ($items as $v) {
        $porc    = (float)$v['porcentajeMedia'];
        $kgCorte = round($kgMedia * ($porc / 100), 2);
        $kgAcumulados        += $kgCorte;
        $totalMinorista      += ((float)$v['precioMinorista']) * $kgCorte;
        $totalMayorista      += ((float)$v['precioMayorista']) * $kgCorte;
        $porcentajeAcumulado += $porc;
    }

    // ── Manejo de acciones del formulario ─────────────────────────────────
    if (isset($_POST['idPTP'])) {
        $accion          = isset($_POST['accion']) ? $_POST['accion'] : '';
        $idPTPPost       = $_POST['idPTP'];
        $idProductoPost  = $_POST['idProducto'];
        $precioMinorista = $_POST['precioMinorista'];
        $precioMayorista = $_POST['precioMayorista'];
        $porcentaje      = $_POST['porcentaje'];

        // Helper para recargar ítems
        $recargarItems = function() use ($idTipoPromedio, &$items) {
            $items = consultar(['tipo' => $idTipoPromedio],
                "SELECT ptp.idPTP, ptp.idProducto, ptp.porcentajeMedia, ptp.precioMinorista, ptp.precioMayorista,
                        p.nombre, p.precio AS precioActualProd, p.precioMayorista AS precioActualMay, p.stock AS stockActual
                 FROM producto_tipo_promedio ptp
                 JOIN productos p ON p.idProducto = ptp.idProducto
                 WHERE ptp.idTipoPromedio = :tipo
                 ORDER BY p.nombre ASC");
        };

        // ── Guardar precios de trabajo en pivot (sin tocar productos) ──────
        if ($accion === 'guardar_precios') {
            foreach ($idPTPPost as $key => $idPTP) {
                consultar(
                    ['pm'  => $precioMinorista[$key],
                     'pM'  => $precioMayorista[$key],
                     'prc' => $porcentaje[$key],
                     'id'  => (int)$idPTP],
                    'UPDATE producto_tipo_promedio SET precioMinorista=:pm, precioMayorista=:pM, porcentajeMedia=:prc WHERE idPTP=:id'
                );
            }
            $recargarItems();
            alertarNew('Guardado', 'Los precios de trabajo se guardaron.', 'success');

        // ── Guardar snapshot ───────────────────────────────────────────────
        } elseif ($accion === 'guardar_snapshot') {
            $cabData = [
                'idTipoPromedio'     => $idTipoPromedio,
                'kg_media'           => $kgMedia,
                'precio_kg_media'    => $precioKG,
                'precio_total_media' => $precioMedia,
                'porcentaje_total'   => array_sum(array_map('floatval', $porcentaje)),
                'idUsuario'          => isset($_SESSION['login']['idUsuario']) ? (int)$_SESSION['login']['idUsuario'] : null,
                'notas'              => isset($_POST['nota']) ? $_POST['nota'] : null
            ];
            $idCab = insertarOActualizar($cabData, 'promedio_cabecera');
            foreach ($idPTPPost as $key => $idPTP) {
                $p      = (float)$porcentaje[$key];
                $kgCalc = round($kgMedia * ($p / 100), 2);
                $pm     = (float)$precioMinorista[$key];
                $pM     = (float)$precioMayorista[$key];
                $detData = [
                    'idPromedioCabecera' => $idCab,
                    'idCorte'            => (int)$idProductoPost[$key], // reutilizamos idCorte para idProducto
                    'porcentaje'         => $p,
                    'kg_calculado'       => $kgCalc,
                    'precio_minorista'   => $pm,
                    'total_minorista'    => round($kgCalc * $pm, 2),
                    'precio_mayorista'   => $pM,
                    'total_mayorista'    => round($kgCalc * $pM, 2)
                ];
                insertarOActualizar($detData, 'promedio_detalle');
                // actualizar también pivot
                consultar(
                    ['pm' => $pm, 'pM' => $pM, 'prc' => $p, 'id' => (int)$idPTP],
                    'UPDATE producto_tipo_promedio SET precioMinorista=:pm, precioMayorista=:pM, porcentajeMedia=:prc WHERE idPTP=:id'
                );
            }
            alertarNew('Snapshot guardado', 'Se guardó una versión del promedio', 'success');

        // ── Aplicar precios (confirmado desde modal) ───────────────────────
        } elseif ($accion === 'confirmar_aplicar') {
            $productosActualizados = 0;
            foreach ($idPTPPost as $key => $idPTP) {
                $idProd = (int)$idProductoPost[$key];
                $pm     = (float)$precioMinorista[$key];
                $pM     = (float)$precioMayorista[$key];
                $prc    = (float)$porcentaje[$key];
                // Actualizar pivot
                consultar(
                    ['pm' => $pm, 'pM' => $pM, 'prc' => $prc, 'id' => (int)$idPTP],
                    'UPDATE producto_tipo_promedio SET precioMinorista=:pm, precioMayorista=:pM, porcentajeMedia=:prc WHERE idPTP=:id'
                );
                // Aplicar a producto
                if (function_exists('registrarCambioPrecio')) {
                    $nomTipo = $tipoActual ? $tipoActual['nombre'] : 'Promedio';
                    registrarCambioPrecio($idProd, [
                        'precio'          => $pm,
                        'precioMayorista' => $pM
                    ], 'Desposte / Promedios', 'Aplicado desde plantilla: ' . $nomTipo);
                }
                consultar(
                    ['precio' => $pm, 'precioMayorista' => $pM, 'idProducto' => $idProd],
                    'UPDATE productos SET precio=:precio, precioMayorista=:precioMayorista WHERE idProducto=:idProducto'
                );
                $productosActualizados++;
            }
            $recargarItems();
            $msg = "Precios aplicados correctamente. $productosActualizados producto" . ($productosActualizados > 1 ? 's' : '') . " actualizados.";
            alertarNew('Precios aplicados', $msg, 'success');

        // ── Depostar a stock ───────────────────────────────────────────────
        } elseif ($accion === 'depostar_stock') {
            $idUbicacion         = (int)($_POST['idUbicacion'] ?? 0);
            $idProductoOrigen    = (int)($_POST['idProductoOrigen'] ?? 0);
            $kgOrigenDescontar   = (float)($_POST['kgOrigenDescontar'] ?? $kgMedia);
            $notaDeposte         = trim($_POST['nota_deposte'] ?? '');
            $idUsuario           = isset($_SESSION['login']['idUsuario']) ? (int)$_SESSION['login']['idUsuario'] : null;
            $cortesSeleccionados = isset($_POST['corte_check']) ? array_map('intval', (array)$_POST['corte_check']) : [];
            $kgCustomPost        = isset($_POST['kg_corte_deposte']) ? $_POST['kg_corte_deposte'] : [];

            if ($idUbicacion <= 0) {
                alertarNew('Error', 'Seleccioná una ubicación de destino.', 'danger');
            } else {
                // 1. Descontar del producto de origen si se seleccionó
                $nombreProdOrigen = '';
                if ($idProductoOrigen > 0 && $kgOrigenDescontar > 0) {
                    $pOrig = consultar(['id' => $idProductoOrigen], "SELECT idProducto, nombre, stock FROM productos WHERE idProducto=:id");
                    if ($pOrig) {
                        $nombreProdOrigen = $pOrig[0]['nombre'];
                        
                        // Descontar stock global del producto
                        consultar(
                            ['kg' => $kgOrigenDescontar, 'id' => $idProductoOrigen],
                            'UPDATE productos SET stock = COALESCE(stock, 0) - :kg WHERE idProducto = :id'
                        );

                        // Descontar stock de la ubicación
                        consultar([
                            'idUbicacion' => $idUbicacion,
                            'idProducto'  => $idProductoOrigen,
                            'cantidad'    => $kgOrigenDescontar
                        ], "INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
                            VALUES (:idUbicacion, :idProducto, -:cantidad)
                            ON DUPLICATE KEY UPDATE cantidad = cantidad - VALUES(cantidad)");

                        // Registrar salida en stock_salidas_mercaderia
                        consultar([
                            'idProducto'    => $idProductoOrigen,
                            'idUbicacion'   => $idUbicacion,
                            'cantidad'      => $kgOrigenDescontar,
                            'costoUnitario' => round($precioKG, 2),
                            'costoTotal'    => round($kgOrigenDescontar * $precioKG, 2),
                            'detalle'       => 'Desposte a cortes' . ($notaDeposte !== '' ? ' - ' . $notaDeposte : ''),
                            'idUsuario'     => $idUsuario
                        ], 'INSERT INTO stock_salidas_mercaderia
                            (idProducto, idUbicacion, cantidad, costoUnitario, costoTotal, detalle, idUsuario)
                            VALUES (:idProducto, :idUbicacion, :cantidad, :costoUnitario, :costoTotal, :detalle, :idUsuario)');
                    }
                }

                // 2. Guardar cabecera del deposte
                $porcTotal = array_sum(array_map('floatval', $porcentaje));
                $cabData = [
                    'idTipoPromedio'       => $idTipoPromedio,
                    'idProductoOrigen'     => $idProductoOrigen > 0 ? $idProductoOrigen : null,
                    'kg_media'             => $kgMedia,
                    'kg_origen_descontado' => $idProductoOrigen > 0 ? $kgOrigenDescontar : null,
                    'precio_kg_media'      => $precioKG,
                    'precio_total_media'   => $precioMedia,
                    'porcentaje_total'     => $porcTotal,
                    'idUsuario'            => $idUsuario,
                    'notas'                => $notaDeposte !== '' ? $notaDeposte : 'Deposte a stock',
                    'stock_aplicado'       => 1,
                ];
                $idCab = insertarOActualizar($cabData, 'promedio_cabecera');

                // 3. Iterar productos: guardar detalle + ingreso + actualizar stock
                $totalKgIngresados = 0;
                $cantProductos = 0;
                foreach ($idPTPPost as $key => $idPTP) {
                    $idProd = (int)$idProductoPost[$key];
                    if ($idProd <= 0) continue;

                    // Si hay filtro de cortes seleccionados y este no está, saltear
                    if (!empty($cortesSeleccionados) && !in_array($idProd, $cortesSeleccionados, true)) {
                        continue;
                    }

                    $p = (float)$porcentaje[$key];
                    // Usar kg customizados del modal si existen, o cálculo estándar
                    $kgCalc = (isset($kgCustomPost[$idProd]) && (float)$kgCustomPost[$idProd] > 0)
                        ? (float)$kgCustomPost[$idProd]
                        : round($kgMedia * ($p / 100), 3);

                    if ($kgCalc <= 0) continue;

                    $pm = (float)$precioMinorista[$key];
                    $pM = (float)$precioMayorista[$key];

                    insertarOActualizar([
                        'idPromedioCabecera' => $idCab,
                        'idCorte'            => $idProd,
                        'porcentaje'         => $p,
                        'kg_calculado'       => $kgCalc,
                        'precio_minorista'   => $pm,
                        'total_minorista'    => round($kgCalc * $pm, 2),
                        'precio_mayorista'   => $pM,
                        'total_mayorista'    => round($kgCalc * $pM, 2),
                    ], 'promedio_detalle');

                    consultar([
                        'idProducto'         => $idProd,
                        'idUbicacion'        => $idUbicacion,
                        'tipoStock'          => 'normal',
                        'cantidad'           => $kgCalc,
                        'detalle'            => 'Deposte #' . $idCab . ($notaDeposte !== '' ? ' - ' . $notaDeposte : ''),
                        'idUsuario'          => $idUsuario,
                        'precioCosto'        => round($precioKG, 2),
                        'fuente_sistema'     => 'manual',
                        'idPromedioCabecera' => $idCab,
                    ], 'INSERT INTO stock_ingresos_mercaderia
                        (idProducto, idUbicacion, tipoStock, cantidad, detalle, idUsuario, precioCosto, fuente_sistema, idPromedioCabecera)
                        VALUES (:idProducto, :idUbicacion, :tipoStock, :cantidad, :detalle, :idUsuario, :precioCosto, :fuente_sistema, :idPromedioCabecera)');

                    // Sumar stock global en productos
                    consultar(
                        ['kg' => $kgCalc, 'id' => $idProd],
                        'UPDATE productos SET stock = COALESCE(stock, 0) + :kg WHERE idProducto = :id'
                    );

                    // Sumar stock en la ubicación de destino
                    consultar([
                        'idUbicacion' => $idUbicacion,
                        'idProducto'  => $idProd,
                        'cantidad'    => $kgCalc
                    ], "INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
                        VALUES (:idUbicacion, :idProducto, :cantidad)
                        ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)");

                    $totalKgIngresados += $kgCalc;
                    $cantProductos++;
                }

                $recargarItems();
                $msgIngreso = number_format($totalKgIngresados, 3, ',', '.') . ' kg ingresados a stock en ' . $cantProductos . ' productos.';
                if ($nombreProdOrigen !== '') {
                    $msgIngreso = number_format($kgOrigenDescontar, 3, ',', '.') . ' kg descontados de "' . $nombreProdOrigen . '" y ' . $msgIngreso;
                }
                alertarNew(
                    'Deposte registrado #' . $idCab,
                    $msgIngreso,
                    'success'
                );
            }
        }
    }
}
?>
<link rel="stylesheet" href="plugins/select2/css/select2.min.css">
<link rel="stylesheet" href="plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
<style>
  .select2-container--bootstrap4 .select2-selection--single {
    height: 32px !important;
    font-size: .875rem !important;
    padding: .2rem .5rem !important;
    border-color: #cbd5e1 !important;
    border-radius: 4px !important;
  }
  .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
    line-height: 28px !important;
    font-weight: 600 !important;
    color: #1e293b !important;
  }
  .kpi-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    border-radius: 8px;
  }
  .kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
  }
  #example3 {
    table-layout: fixed;
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
  }
  #example3 thead th {
    position: sticky;
    top: 0;
    z-index: 3;
    background: #1e293b;
    color: #f8fafc;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: .45rem .5rem;
    border-bottom: 2px solid #0f172a;
  }
  #example3 tfoot tr.fila-totales th {
    position: sticky;
    bottom: 0;
    z-index: 2;
    background: #f1f5f9;
    font-size: 0.875rem;
    border-top: 2px solid #cbd5e1;
  }
  #example3 td, #example3 th {
    padding: .35rem .45rem;
    vertical-align: middle;
  }
  #example3 tbody tr.fila-corte {
    transition: background-color 0.15s ease;
  }
  #example3 tbody tr.fila-corte:hover {
    background-color: #eff6ff !important;
  }
  .table-input {
    height: 32px !important;
    padding: .2rem .45rem !important;
    font-size: .875rem !important;
    border-color: #cbd5e1 !important;
    border-radius: 4px !important;
    font-variant-numeric: tabular-nums;
  }
  .table-input:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
  }
</style>

<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header pb-1">
    <div class="container-fluid">
      <div class="row mb-2 align-items-center">
        <div class="col-sm-6 d-flex align-items-center flex-wrap">
          <h1 class="m-0 mr-3 font-weight-bold text-dark"><i class="fas fa-balance-scale text-primary mr-2"></i>Promedios</h1>
          <?php if (!$mostrarSelector): ?>
            <span class="badge badge-dark mr-2 p-2 shadow-sm font-weight-bold"><?=htmlspecialchars($tipoActual['nombre'])?></span>
            <?php if (!empty($tipoActual['nombreOrigen'])): ?>
              <span class="badge badge-secondary mr-2 p-2 shadow-sm" title="Materia prima asociada por defecto"><i class="fas fa-cut mr-1"></i><?=htmlspecialchars($tipoActual['nombreOrigen'])?></span>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="col-sm-6">
          <div class="float-sm-right d-flex align-items-center">
            <?php if (!$mostrarSelector): ?>
              <!-- Selector rápido entre tipos -->
              <div class="mr-2 d-none d-md-block">
                <select id="quickSelectTipo" class="form-control form-control-sm select2">
                  <?php foreach ($tiposPromedio as $t): ?>
                    <option value="<?=(int)$t['idTipoPromedio']?>" <?=((int)$t['idTipoPromedio']===$idTipoPromedio?'selected':'')?>>
                      <?=htmlspecialchars($t['nombre'])?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <a href="promedio_tipo.php?id=<?=(int)$idTipoPromedio?>" class="btn btn-sm btn-outline-primary mr-1" title="Editar configuración de este tipo">
                <i class="fas fa-pencil-alt mr-1"></i>Editar tipo
              </a>
            <?php endif; ?>
            <a href="promedio_historial.php" class="btn btn-sm btn-outline-secondary mr-1">
              <i class="fas fa-history mr-1"></i>Historial
            </a>
            <?php if (!$mostrarSelector): ?>
              <a href="promedio.php" class="btn btn-sm btn-outline-secondary" title="Ver catálogo de tipos">
                <i class="fas fa-th mr-1"></i>Todos los tipos
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">

      <?php if ($mostrarSelector): ?>
        <!-- Vista de Selector de Tipo de Promedio -->
        <div class="card card-primary card-outline shadow-sm">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold"><i class="fas fa-list mr-2 text-primary"></i>Tipos de Promedio y Despiece</h3>
            <a href="promedio_tipo.php" class="btn btn-success btn-sm shadow-sm font-weight-bold">
              <i class="fas fa-plus mr-1"></i>Nuevo tipo de promedio
            </a>
          </div>
          <div class="card-body">
            <p class="text-muted mb-4">Seleccioná un tipo para calcular rendimientos, precios de trabajo y despiece a stock:</p>
            <div class="row">
              <?php foreach ($tiposPromedio as $tipo): ?>
                <div class="col-sm-6 col-lg-4 mb-3">
                  <div class="card card-outline card-info shadow-sm h-100 kpi-card">
                    <div class="card-body d-flex flex-column justify-content-between">
                      <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                          <h4 class="font-weight-bold text-dark mb-0"><?=htmlspecialchars($tipo['nombre'])?></h4>
                          <span class="badge badge-info p-1"><i class="fas fa-cut mr-1"></i>Activo</span>
                        </div>
                        <?php if (!empty($tipo['nombreOrigen'])): ?>
                          <div class="small text-muted mb-2">
                            <i class="fas fa-box-open text-warning mr-1"></i>Materia prima: <strong><?=htmlspecialchars($tipo['nombreOrigen'])?></strong>
                          </div>
                        <?php endif; ?>
                        <div class="small text-secondary">
                          <i class="fas fa-boxes mr-1"></i><?=consultar(['t'=>(int)$tipo['idTipoPromedio']], 'SELECT COUNT(*) as n FROM producto_tipo_promedio WHERE idTipoPromedio=:t')[0]['n']?> cortes asociados
                        </div>
                      </div>
                      <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <a href="promedio.php?tipo=<?=(int)$tipo['idTipoPromedio']?>" class="btn btn-sm btn-primary font-weight-bold shadow-sm">
                          <i class="fas fa-calculator mr-1"></i>Abrir y calcular
                        </a>
                        <a href="promedio_tipo.php?id=<?=(int)$tipo['idTipoPromedio']?>" class="btn btn-sm btn-outline-secondary" title="Editar cortes y porcentajes">
                          <i class="fas fa-pencil-alt mr-1"></i>Editar
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      <?php else: ?>
        <!-- Vista Principal de Cálculo de Promedios -->
        
        <!-- Panel de Parámetros de Trabajo -->
        <div class="card shadow-sm border-top border-primary mb-3">
          <div class="card-body py-2">
            <div class="row align-items-center">
              <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-weight-hanging text-primary mr-1"></i>Peso de la Media / Lote (Kg):</label>
                <div class="input-group input-group-sm">
                  <input type="number" step="0.01" min="0.01" id="inputKgMedia" name="kgMedia" value="<?=$kgMedia?>" class="form-control font-weight-bold text-right text-primary" style="font-size:1.05rem">
                  <div class="input-group-append"><span class="input-group-text font-weight-bold bg-light">kg</span></div>
                </div>
              </div>

              <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-tag text-info mr-1"></i>Precio de Compra $/Kg:</label>
                <div class="input-group input-group-sm">
                  <div class="input-group-prepend"><span class="input-group-text font-weight-bold bg-light">$</span></div>
                  <input type="number" step="0.01" min="0" id="inputPrecioKG" name="precioKG" value="<?=$precioKG?>" class="form-control font-weight-bold text-right text-dark" style="font-size:1.05rem">
                </div>
              </div>

              <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-coins text-warning mr-1"></i>Costo Total Materia Prima:</label>
                <div class="p-1 px-2 bg-light rounded border text-right font-weight-bold" style="font-size:1.1rem" id="boxCostoTotalDisplay">
                  $ <?=number_format($precioMedia, 2, ',', '.')?>
                </div>
              </div>

              <div class="col-lg-3 col-md-6 text-lg-right">
                <label class="small font-weight-bold text-dark mb-1 d-block">Herramientas Rápidas:</label>
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-success btn-sm" id="btnAjustar100Live" title="Ajusta los porcentajes proporcionalmente para que sumen exactamente 100%">
                    <i class="fas fa-check-double mr-1"></i>Ajustar a 100%
                  </button>
                  <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown">
                    <span class="sr-only">Toggle Dropdown</span>
                  </button>
                  <div class="dropdown-menu dropdown-menu-right shadow-sm">
                    <h6 class="dropdown-header font-weight-bold">Ajustes Rápidos de Precios</h6>
                    <a class="dropdown-item btn-ajuste-masivo" href="#" data-tipo="min" data-porc="5"><i class="fas fa-arrow-up text-success mr-2"></i>+5% en Minorista</a>
                    <a class="dropdown-item btn-ajuste-masivo" href="#" data-tipo="min" data-porc="10"><i class="fas fa-arrow-up text-success mr-2"></i>+10% en Minorista</a>
                    <a class="dropdown-item btn-ajuste-masivo" href="#" data-tipo="may" data-porc="5"><i class="fas fa-arrow-up text-primary mr-2"></i>+5% en Mayorista</a>
                    <a class="dropdown-item btn-ajuste-masivo" href="#" data-tipo="may" data-porc="10"><i class="fas fa-arrow-up text-primary mr-2"></i>+10% en Mayorista</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item btn-redondear" href="#" data-step="50"><i class="fas fa-circle-notch text-info mr-2"></i>Redondear a $50</a>
                    <a class="dropdown-item btn-redondear" href="#" data-step="100"><i class="fas fa-circle-notch text-info mr-2"></i>Redondear a $100</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 4 Tarjetas KPI Reactivas -->
        <div class="row mb-3">
          <!-- Costo Materia Prima -->
          <div class="col-sm-6 col-lg-3 mb-2 mb-lg-0">
            <div class="card shadow-sm bg-white border-left border-dark kpi-card h-100">
              <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <span class="text-uppercase text-muted font-weight-bold small">Costo Materia Prima</span>
                    <h4 class="font-weight-bold text-dark mb-0" id="kpiCostoMedia">$ <?=number_format($precioMedia, 2, ',', '.')?></h4>
                  </div>
                  <div class="text-secondary opacity-50"><i class="fas fa-balance-scale fa-2x"></i></div>
                </div>
                <div class="small text-muted mt-1">
                  <span id="kpiKgMediaTexto"><?=number_format($kgMedia, 2, ',', '.')?> kg</span> @ $<span id="kpiPrecioKgTexto"><?=number_format($precioKG, 2, ',', '.')?></span>/kg
                </div>
              </div>
            </div>
          </div>

          <!-- Venta Minorista -->
          <div class="col-sm-6 col-lg-3 mb-2 mb-lg-0">
            <div class="card shadow-sm bg-white border-left border-success kpi-card h-100">
              <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <span class="text-uppercase text-success font-weight-bold small">Venta Minorista</span>
                    <h4 class="font-weight-bold text-success mb-0" id="kpiTotalMinorista">$ <?=number_format($totalMinorista, 2, ',', '.')?></h4>
                  </div>
                  <div class="text-success opacity-50"><i class="fas fa-store fa-2x"></i></div>
                </div>
                <div class="small d-flex justify-content-between mt-1">
                  <span class="text-muted">Ganancia: <strong id="kpiGananciaMin" class="text-<?=($totalMinorista-$precioMedia>=0?'success':'danger')?>">$ <?=number_format($totalMinorista-$precioMedia, 2, ',', '.')?></strong></span>
                  <span class="badge badge-success font-weight-bold" id="kpiMargenMin">0.00%</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Venta Mayorista -->
          <div class="col-sm-6 col-lg-3 mb-2 mb-lg-0">
            <div class="card shadow-sm bg-white border-left border-primary kpi-card h-100">
              <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <span class="text-uppercase text-primary font-weight-bold small">Venta Mayorista</span>
                    <h4 class="font-weight-bold text-primary mb-0" id="kpiTotalMayorista">$ <?=number_format($totalMayorista, 2, ',', '.')?></h4>
                  </div>
                  <div class="text-primary opacity-50"><i class="fas fa-truck-loading fa-2x"></i></div>
                </div>
                <div class="small d-flex justify-content-between mt-1">
                  <span class="text-muted">Ganancia: <strong id="kpiGananciaMay" class="text-<?=($totalMayorista-$precioMedia>=0?'primary':'danger')?>">$ <?=number_format($totalMayorista-$precioMedia, 2, ',', '.')?></strong></span>
                  <span class="badge badge-primary font-weight-bold" id="kpiMargenMay">0.00%</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Rendimiento / Balance -->
          <div class="col-sm-6 col-lg-3 mb-2 mb-lg-0">
            <div class="card shadow-sm bg-white border-left border-warning kpi-card h-100">
              <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <span class="text-uppercase text-muted font-weight-bold small">Rendimiento Total</span>
                    <h4 class="font-weight-bold text-dark mb-0" id="kpiPorcentajeTotal"><?=number_format($porcentajeAcumulado, 2, ',', '.')?>%</h4>
                  </div>
                  <div class="text-warning opacity-50"><i class="fas fa-pie-chart fa-2x"></i></div>
                </div>
                <div class="small mt-1 d-flex justify-content-between align-items-center">
                  <span id="kpiKgTotalTexto" class="text-muted"><?=number_format($kgAcumulados, 2, ',', '.')?> kg</span>
                  <span id="kpiBadgeBalance" class="badge badge-<?=($porcentajeAcumulado==100?'success':($porcentajeAcumulado>100?'danger':'warning'))?>">
                    <?=($porcentajeAcumulado==100?'100% Equilibrado':($porcentajeAcumulado>100?'+'.number_format($porcentajeAcumulado-100,2,',','.').'% Exceso':'-'.number_format(100-$porcentajeAcumulado,2,',','.').'% Faltante'))?>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla Principal de Cortes y Precios -->
        <div class="card card-outline card-primary shadow-sm mb-3">
          <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold text-dark mb-0">
              <i class="fas fa-cut text-primary mr-2"></i>Cortes del Despiece y Precios de Trabajo
            </h5>
            <div class="card-tools">
              <input type="text" id="busquedaTabla" class="form-control form-control-sm d-inline-block" placeholder="Filtrar corte..." style="width:180px">
            </div>
          </div>

          <div class="card-body p-0">
            <form method="post" id="formPromedios">
              <input type="hidden" name="idTipoPromedio" value="<?=$idTipoPromedio?>">
              <input type="hidden" name="kgMedia" id="formKgMedia" value="<?=$kgMedia?>">
              <input type="hidden" name="precioKG" id="formPrecioKG" value="<?=$precioKG?>">

              <div class="p-2 bg-light border-bottom d-flex align-items-center">
                <i class="fas fa-sticky-note text-muted mr-2"></i>
                <input type="text" class="form-control form-control-sm" name="nota" placeholder="Nota opcional del snapshot (Ej: Lista de precios aplicada a partir del lunes)">
              </div>

              <div class="table-responsive" style="max-height: 560px; overflow-y: auto;">
                <table id="example3" class="table table-sm table-bordered table-hover table-striped mb-0">
                  <thead class="thead-dark">
                    <tr>
                      <th style="width:25%">Producto / Corte</th>
                      <th style="width:10%" class="text-center">% Media</th>
                      <th style="width:11%" class="text-center">Kg Resultantes</th>
                      <th style="width:13%" class="text-center">Precio Min ($)</th>
                      <th style="width:14%" class="text-center">Total Min ($)</th>
                      <th style="width:13%" class="text-center">Precio May ($)</th>
                      <th style="width:14%" class="text-center">Total May ($)</th>
                      <th style="width:9%" class="text-center">Margen</th>
                    </tr>
                  </thead>
                  <tbody id="tbodyCortes">
                    <?php
                    foreach ($items as $key => $value) {
                      $porcentaje = (float)$value['porcentajeMedia'];
                      $kgCorte    = round($kgMedia * ($porcentaje / 100), 3);
                      $pm         = (float)$value['precioMinorista'];
                      $pM         = (float)$value['precioMayorista'];
                      $totMin     = round($kgCorte * $pm, 2);
                      $totMay     = round($kgCorte * $pM, 2);
                      $margenMin  = ($precioKG > 0) ? (($pm - $precioKG) / $precioKG) * 100 : 0;
                    ?>
                    <tr class="fila-corte"
                      data-ptp-id="<?=(int)$value['idPTP']?>"
                      data-prod-nombre="<?=htmlspecialchars($value['nombre'])?>"
                      data-precio-min-actual="<?=(float)$value['precioActualProd']?>"
                      data-precio-may-actual="<?=(float)$value['precioActualMay']?>"
                      data-stock-actual="<?=(float)$value['stockActual']?>">
                      <input type="hidden" name="idPTP[]"      value="<?=(int)$value['idPTP']?>">
                      <input type="hidden" name="idProducto[]" value="<?=(int)$value['idProducto']?>">
                      
                      <!-- Nombre del Producto / Corte -->
                      <td class="font-weight-bold">
                        <span class="nombre-corte"><?=htmlspecialchars($value['nombre'])?></span>
                        <span class="badge badge-light border ml-1 font-weight-normal small text-muted" title="Stock actual">
                          <i class="fas fa-boxes mr-1"></i><?=number_format((float)$value['stockActual'], 2, ',', '.')?> kg
                        </span>
                      </td>

                      <!-- % Media (Editable) -->
                      <td class="p-1 align-middle text-center">
                        <div class="input-group input-group-sm">
                          <input type="number" step="0.0001" min="0" max="100" name="porcentaje[]"
                            class="form-control table-input font-weight-bold text-right text-success input-porc-corte"
                            value="<?=(float)$value['porcentajeMedia']?>">
                          <div class="input-group-append"><span class="input-group-text px-1 small bg-light">%</span></div>
                        </div>
                      </td>

                      <!-- Kg Resultantes -->
                      <td class="text-right align-middle font-weight-bold text-primary celda-kg-corte">
                        <?=number_format($kgCorte, 3, ',', '.')?> kg
                      </td>

                      <!-- Precio Minorista (Editable) -->
                      <td class="p-1 align-middle text-center">
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1 small bg-light">$</span></div>
                          <input type="number" step="1" min="0" name="precioMinorista[]"
                            value="<?=(float)$value['precioMinorista']?>"
                            class="form-control table-input font-weight-bold text-right prec-min-input input-pmin-corte">
                        </div>
                      </td>

                      <!-- Total Minorista -->
                      <td class="text-right align-middle font-weight-bold text-success celda-tot-min">
                        $ <?=number_format($totMin, 2, ',', '.')?>
                      </td>

                      <!-- Precio Mayorista (Editable) -->
                      <td class="p-1 align-middle text-center">
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1 small bg-light">$</span></div>
                          <input type="number" step="1" min="0" name="precioMayorista[]"
                            value="<?=(float)$value['precioMayorista']?>"
                            class="form-control table-input font-weight-bold text-right prec-may-input input-pmay-corte">
                        </div>
                      </td>

                      <!-- Total Mayorista -->
                      <td class="text-right align-middle font-weight-bold text-primary celda-tot-may">
                        $ <?=number_format($totMay, 2, ',', '.')?>
                      </td>

                      <!-- Margen Unitario -->
                      <td class="text-center align-middle celda-margen">
                        <span class="badge badge-<?=($margenMin>=0?'success':'danger')?> font-weight-bold">
                          <?=($margenMin>=0?'+':'').number_format($margenMin,1,',','.').'%'?>
                        </span>
                      </td>
                    </tr>
                    <?php } ?>
                  </tbody>
                  <tfoot>
                    <tr class="fila-totales bg-light font-weight-bold">
                      <th class="text-right">TOTALES:</th>
                      <th class="text-center text-success" id="footTotalPorc"><?=number_format($porcentajeAcumulado, 4, ',', '.')?>%</th>
                      <th class="text-right text-primary" id="footTotalKg"><?=number_format($kgAcumulados, 3, ',', '.')?> kg</th>
                      <th class="text-right small text-muted">Total Minorista:</th>
                      <th class="text-right text-success" id="footTotalMin">$ <?=number_format($totalMinorista, 2, ',', '.')?></th>
                      <th class="text-right small text-muted">Total Mayorista:</th>
                      <th class="text-right text-primary" id="footTotalMay">$ <?=number_format($totalMayorista, 2, ',', '.')?></th>
                      <th></th>
                    </tr>
                  </tfoot>
                </table>
              </div>

              <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap py-2">
                <div class="mb-2 mb-md-0">
                  <a href="promedio_historial.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-history mr-1"></i>Ver historial de snapshots
                  </a>
                </div>
                <div>
                  <button type="submit" name="accion" value="guardar_precios" class="btn btn-sm btn-secondary mr-1 shadow-sm font-weight-bold" title="Guarda los precios de trabajo en la plantilla sin aplicar a la lista de ventas">
                    <i class="fas fa-save mr-1"></i>Guardar precios
                  </button>
                  <button type="submit" name="accion" value="guardar_snapshot" class="btn btn-sm btn-primary mr-1 shadow-sm font-weight-bold" title="Guarda una versión histórica del promedio">
                    <i class="fas fa-camera mr-1"></i>Guardar snapshot
                  </button>
                  <button type="button" id="btnDepostar" class="btn btn-sm btn-warning mr-1 shadow-sm font-weight-bold" title="Descontar materia prima e ingresar cortes a inventario">
                    <i class="fas fa-warehouse mr-1"></i>Depostar a stock
                  </button>
                  <button type="button" id="btnVerImpacto" class="btn btn-sm btn-success shadow-sm font-weight-bold" title="Actualizar precios oficiales de venta de estos productos">
                    <i class="fas fa-play mr-1"></i>Aplicar precios oficiales
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

      <?php endif; /* Fin else no selector */ ?>

    </div>
  </section>
</div>

<!-- Modal de deposte a stock -->
<div class="modal fade" id="modalDeposte" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content shadow-lg">
      <div class="modal-header bg-warning">
        <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-warehouse mr-2"></i>Depostar a Stock (Despiece / Rendimiento)</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        
        <!-- Tarjeta de Producto de Origen y Ubicación -->
        <div class="card card-outline card-warning bg-light mb-3">
          <div class="card-body py-2">
            <div class="row align-items-center">
              <div class="col-md-5 mb-2 mb-md-0">
                <label class="font-weight-bold mb-1 d-block text-dark"><i class="fas fa-cut text-warning mr-1"></i>Producto de Origen a Descontar (Materia Prima):</label>
                <select id="selectProdOrigenDeposte" class="form-control form-control-sm select2">
                  <option value="0" data-stock="0">-- No descontar origen (Solo ingresar cortes) --</option>
                  <?php 
                  $idOrigDefault = isset($tipoActual['idProductoOrigen']) ? (int)$tipoActual['idProductoOrigen'] : 0;
                  foreach ($todosLosProductos as $tp): 
                  ?>
                  <option value="<?=(int)$tp['idProducto']?>" 
                    data-stock="<?=(float)$tp['stock']?>"
                    <?=($idOrigDefault === (int)$tp['idProducto'] ? 'selected' : '')?>
                  >
                    <?=htmlspecialchars($tp['nombre'])?> (Stock: <?=number_format((float)$tp['stock'], 2, ',', '.')?> kg)
                  </option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted d-block mt-1" id="previewStockOrigen">
                  Stock actual origen: <strong id="stockOrigActual">0.00</strong> kg &rarr; Resultante: <strong id="stockOrigNuevo">0.00</strong> kg
                </small>
              </div>

              <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold mb-1 d-block text-dark"><i class="fas fa-weight-hanging mr-1"></i>Kg a Descontar de Origen:</label>
                <div class="input-group input-group-sm">
                  <input type="number" id="inputKgOrigenDescontar" class="form-control font-weight-bold text-right" step="0.001" min="0" value="<?=$kgMedia?>">
                  <div class="input-group-append"><span class="input-group-text font-weight-bold bg-white">kg</span></div>
                </div>
                <small class="text-muted d-block mt-1">Peso de la media / pieza</small>
              </div>

              <div class="col-md-4 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold mb-1 d-block text-dark"><i class="fas fa-map-marker-alt mr-1"></i>Ubicación de Destino <span class="text-danger">*</span></label>
                <select id="selectUbicacionDeposte" class="form-control form-control-sm select2">
                  <option value="">-- Seleccioná ubicación --</option>
                  <?php foreach ($ubicaciones as $ub): ?>
                  <option value="<?=(int)$ub['idUbicacion']?>"><?=htmlspecialchars($ub['nombre'])?></option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted d-block mt-1">Lugar donde ingresan los cortes</small>
              </div>
            </div>

            <div class="row mt-2 pt-2 border-top">
              <div class="col-md-12">
                <label class="font-weight-bold mb-1 small text-dark"><i class="fas fa-sticky-note mr-1"></i>Nota del desposte / Tropa / Lote:</label>
                <input type="text" id="inputNotaDeposte" class="form-control form-control-sm" placeholder="Ej: Media Res Tropa #1042 - Compra proveedor X - 94 kg">
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de Cortes a Ingresar -->
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="font-weight-bold mb-0 text-dark"><i class="fas fa-boxes mr-1"></i>Cortes Resultantes a Ingresar a Stock:</label>
          <div class="small">
            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnToggleTodosCortes">
              <i class="fas fa-check-square mr-1"></i>Seleccionar/Deseleccionar todos
            </button>
          </div>
        </div>

        <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
          <table class="table table-sm table-bordered table-striped table-hover mb-0" id="tablaDeposte">
            <thead class="thead-dark sticky-top">
              <tr>
                <th style="width:40px" class="text-center"><input type="checkbox" id="checkTodosDeposte" checked></th>
                <th>Producto / Corte</th>
                <th class="text-right" style="width:80px">%</th>
                <th class="text-right" style="width:140px">KG a Ingresar</th>
                <th class="text-right" style="width:110px">Stock Actual</th>
                <th class="text-right" style="width:120px">Stock Nuevo</th>
              </tr>
            </thead>
            <tbody id="deposteBody"></tbody>
            <tfoot class="sticky-bottom bg-warning font-weight-bold">
              <tr>
                <td></td>
                <td>TOTALES RESULTANTES</td>
                <td class="text-right" id="depTotalPorc">0.00%</td>
                <td class="text-right font-weight-bold text-dark" id="depTotalKg">+0.000 kg</td>
                <td colspan="2" class="text-right small align-middle" id="depComparativa"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer bg-light d-flex justify-content-between">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Cancelar</button>
        <button type="button" id="btnConfirmarDeposte" class="btn btn-warning font-weight-bold shadow-sm">
          <i class="fas fa-warehouse mr-1"></i>Confirmar y Registrar Desposte
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal de impacto de precios -->
<div class="modal fade" id="modalImpacto" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content shadow-lg">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-tags mr-2"></i>Confirmar Actualización de Precios Oficiales</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="mb-2 text-muted">Los siguientes productos actualizarán sus precios oficiales en el catálogo de ventas:</p>
        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
          <table class="table table-sm table-bordered table-striped table-hover mb-0" id="tablaImpacto">
            <thead class="thead-dark sticky-top">
              <tr>
                <th>Producto</th>
                <th class="text-right">Precio Min. Actual</th>
                <th class="text-right">Precio Min. Nuevo</th>
                <th class="text-right">Diferencia Min.</th>
                <th class="text-right">Precio May. Actual</th>
                <th class="text-right">Precio May. Nuevo</th>
                <th class="text-right">Diferencia May.</th>
              </tr>
            </thead>
            <tbody id="impactoBody"></tbody>
          </table>
        </div>
        <div id="sinAsociaciones" class="alert alert-warning d-none mt-2">
          Ningún corte tiene producto asociado.
        </div>
      </div>
      <div class="modal-footer bg-light d-flex justify-content-between">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Cancelar</button>
        <button type="button" id="btnConfirmarAplicar" class="btn btn-success font-weight-bold shadow-sm">
          <i class="fas fa-check mr-1"></i>Confirmar y Aplicar Precios
        </button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>
<script src="plugins/select2/js/select2.full.min.js"></script>

<script>
$(document).ready(function() {

    // Selector rápido de tipos
    $('#quickSelectTipo').select2({
        theme: 'bootstrap4',
        width: '230px'
    }).on('change', function() {
        var id = $(this).val();
        if (id) {
            window.location = 'promedio.php?tipo=' + id;
        }
    });

    // Inicializar Select2 en modales
    $('#selectProdOrigenDeposte').select2({
        theme: 'bootstrap4',
        width: '100%',
        dropdownParent: $('#modalDeposte'),
        language: {
            noResults: function() { return "No se encontraron productos"; }
        }
    });

    $('#selectUbicacionDeposte').select2({
        theme: 'bootstrap4',
        width: '100%',
        dropdownParent: $('#modalDeposte'),
        placeholder: '-- Seleccioná ubicación --'
    });

    // ── Función Central de Cálculo Reactivo en Tiempo Real ──────────────────
    function recalcularTodo() {
        var kgMedia = parseFloat($('#inputKgMedia').val()) || 0;
        var precioKG = parseFloat($('#inputPrecioKG').val()) || 0;
        var costoTotalMedia = kgMedia * precioKG;

        // Actualizar hidden form fields
        $('#formKgMedia').val(kgMedia);
        $('#formPrecioKG').val(precioKG);

        // Actualizar costo de compra en panel y KPIs
        $('#boxCostoTotalDisplay').text('$ ' + numFmt(costoTotalMedia));
        $('#kpiCostoMedia').text('$ ' + numFmt(costoTotalMedia));
        $('#kpiKgMediaTexto').text(numFmt(kgMedia, 2) + ' kg');
        $('#kpiPrecioKgTexto').text(numFmt(precioKG, 2));

        var sumaPorc = 0;
        var sumaKg = 0;
        var sumaTotalMin = 0;
        var sumaTotalMay = 0;

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $row = $(this);
            var porc = parseFloat($row.find('.input-porc-corte').val()) || 0;
            var pmin = parseFloat($row.find('.input-pmin-corte').val()) || 0;
            var pmay = parseFloat($row.find('.input-pmay-corte').val()) || 0;

            var kgCorte = Math.round(kgMedia * (porc / 100) * 1000) / 1000;
            var totMin = Math.round((kgCorte * pmin) * 100) / 100;
            var totMay = Math.round((kgCorte * pmay) * 100) / 100;

            sumaPorc += porc;
            sumaKg += kgCorte;
            sumaTotalMin += totMin;
            sumaTotalMay += totMay;

            // Actualizar celdas de la fila
            $row.find('.celda-kg-corte').text(numFmt(kgCorte, 3) + ' kg');
            $row.find('.celda-tot-min').text('$ ' + numFmt(totMin));
            $row.find('.celda-tot-may').text('$ ' + numFmt(totMay));

            // Margen unitario minorista
            var margenUnit = (precioKG > 0) ? ((pmin - precioKG) / precioKG) * 100 : 0;
            var badgeCls = margenUnit >= 0 ? 'badge-success' : 'badge-danger';
            var badgeSig = margenUnit >= 0 ? '+' : '';
            $row.find('.celda-margen').html('<span class="badge ' + badgeCls + ' font-weight-bold">' + badgeSig + margenUnit.toFixed(1) + '%</span>');
        });

        // Actualizar Footer de la tabla
        $('#footTotalPorc').text(sumaPorc.toFixed(4) + '%');
        $('#footTotalKg').text(numFmt(sumaKg, 3) + ' kg');
        $('#footTotalMin').text('$ ' + numFmt(sumaTotalMin));
        $('#footTotalMay').text('$ ' + numFmt(sumaTotalMay));

        // Actualizar KPIs
        $('#kpiTotalMinorista').text('$ ' + numFmt(sumaTotalMin));
        var ganMin = sumaTotalMin - costoTotalMedia;
        var $kpiGanMin = $('#kpiGanMin');
        $kpiGanMin.text('$ ' + numFmt(ganMin));
        $kpiGanMin.removeClass('text-success text-danger').addClass(ganMin >= 0 ? 'text-success' : 'text-danger');
        var margenMinPct = (costoTotalMedia > 0) ? (ganMin / costoTotalMedia) * 100 : 0;
        var $badgeMargenMin = $('#kpiMargenMin');
        $badgeMargenMin.text((margenMinPct >= 0 ? '+' : '') + margenMinPct.toFixed(2) + '% Markup');
        $badgeMargenMin.removeClass('badge-success badge-danger').addClass(margenMinPct >= 0 ? 'badge-success' : 'badge-danger');

        $('#kpiTotalMayorista').text('$ ' + numFmt(sumaTotalMay));
        var ganMay = sumaTotalMay - costoTotalMedia;
        var $kpiGanMay = $('#kpiGanMay');
        $kpiGanMay.text('$ ' + numFmt(ganMay));
        $kpiGanMay.removeClass('text-primary text-danger').addClass(ganMay >= 0 ? 'text-primary' : 'text-danger');
        var margenMayPct = (costoTotalMedia > 0) ? (ganMay / costoTotalMedia) * 100 : 0;
        var $badgeMargenMay = $('#kpiMargenMay');
        $badgeMargenMay.text((margenMayPct >= 0 ? '+' : '') + margenMayPct.toFixed(2) + '% Markup');
        $badgeMargenMay.removeClass('badge-primary badge-danger').addClass(margenMayPct >= 0 ? 'badge-primary' : 'badge-danger');

        $('#kpiPorcentajeTotal').text(sumaPorc.toFixed(2) + '%');
        $('#kpiKgTotalTexto').text(numFmt(sumaKg, 2) + ' kg');

        var $badgeBalance = $('#kpiBadgeBalance');
        $badgeBalance.removeClass('badge-success badge-danger badge-warning');
        var dif = sumaPorc - 100;
        if (Math.abs(dif) < 0.001) {
            $badgeBalance.addClass('badge-success').text('100.00% Equilibrado');
        } else if (sumaPorc > 100) {
            $badgeBalance.addClass('badge-danger').text('+' + Math.abs(dif).toFixed(2) + '% Exceso');
        } else {
            $badgeBalance.addClass('badge-warning').text('-' + Math.abs(dif).toFixed(2) + '% Faltante');
        }
    }

    // Eventos de cálculo reactivo
    $('#inputKgMedia, #inputPrecioKG').on('input change', function() {
        recalcularTodo();
    });

    $('#tbodyCortes').on('input change', '.input-porc-corte, .input-pmin-corte, .input-pmay-corte', function() {
        recalcularTodo();
    });

    // Filtro rápido de cortes
    $('#busquedaTabla').on('keyup', function() {
        var valor = $(this).val().toLowerCase().trim();
        $('#tbodyCortes tr.fila-corte').filter(function() {
            var texto = $(this).find('.nombre-corte').text().toLowerCase();
            $(this).toggle(texto.indexOf(valor) > -1);
        });
    });

    // Botón ajustar a 100% en vivo
    $('#btnAjustar100Live').on('click', function() {
        var sumaActual = 0;
        var filas = [];

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $inp = $(this).find('.input-porc-corte');
            var val = parseFloat($inp.val()) || 0;
            if (val > 0) {
                filas.push({ input: $inp, val: val });
                sumaActual += val;
            }
        });

        if (sumaActual <= 0 || filas.length === 0) {
            alert('No hay porcentajes ingresados para ajustar.');
            return;
        }

        var factor = 100 / sumaActual;
        var nuevaSuma = 0;
        var maxIndex = 0, maxVal = 0;

        filas.forEach(function(item, idx) {
            var ajustado = Math.round((item.val * factor) * 10000) / 10000;
            item.input.val(ajustado.toFixed(4));
            nuevaSuma += ajustado;
            if (ajustado > maxVal) { maxVal = ajustado; maxIndex = idx; }
        });

        var diff = 100 - nuevaSuma;
        if (Math.abs(diff) > 0.00001 && filas[maxIndex]) {
            var corr = parseFloat(filas[maxIndex].input.val()) + diff;
            filas[maxIndex].input.val(corr.toFixed(4));
        }

        recalcularTodo();
    });

    // Ajuste masivo porcentual de precios
    $('.btn-ajuste-masivo').on('click', function(e) {
        e.preventDefault();
        var tipo = $(this).data('tipo');
        var porc = parseFloat($(this).data('porc')) || 0;
        var mult = 1 + (porc / 100);

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $inp = (tipo === 'min') ? $(this).find('.input-pmin-corte') : $(this).find('.input-pmay-corte');
            var actual = parseFloat($inp.val()) || 0;
            if (actual > 0) {
                $inp.val(Math.round(actual * mult));
            }
        });

        recalcularTodo();
    });

    // Redondear precios
    $('.btn-redondear').on('click', function(e) {
        e.preventDefault();
        var step = parseInt($(this).data('step')) || 50;

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $min = $(this).find('.input-pmin-corte');
            var $may = $(this).find('.input-pmay-corte');
            var vMin = parseFloat($min.val()) || 0;
            var vMay = parseFloat($may.val()) || 0;
            if (vMin > 0) $min.val(Math.round(vMin / step) * step);
            if (vMay > 0) $may.val(Math.round(vMay / step) * step);
        });

        recalcularTodo();
    });

    // ── MODAL DE DEPOSTE ───────────────────────────────────────────────────
    function actualizarPreviewStockOrigen() {
        var $opt = $('#selectProdOrigenDeposte').find('option:selected');
        var idOrigen = parseInt($('#selectProdOrigenDeposte').val()) || 0;
        var stockActual = parseFloat($opt.data('stock')) || 0;
        var kgDescontar = parseFloat($('#inputKgOrigenDescontar').val()) || 0;

        if (idOrigen > 0) {
            var stockNuevo = stockActual - kgDescontar;
            $('#stockOrigActual').text(stockActual.toFixed(2));
            $('#stockOrigNuevo').text(stockNuevo.toFixed(2));
            if (stockNuevo < 0) {
                $('#stockOrigNuevo').removeClass('text-success').addClass('text-danger');
            } else {
                $('#stockOrigNuevo').removeClass('text-danger').addClass('text-success');
            }
            $('#previewStockOrigen').show();
        } else {
            $('#previewStockOrigen').hide();
        }
        recalcularTotalesDeposte();
    }

    $('#selectProdOrigenDeposte').on('change', function() {
        actualizarPreviewStockOrigen();
    });

    $('#inputKgOrigenDescontar').on('input change', function() {
        actualizarPreviewStockOrigen();
    });

    function recalcularTotalesDeposte() {
        var totalPorc = 0;
        var totalKg = 0;

        $('#deposteBody tr').each(function() {
            var $tr = $(this);
            var $chk = $tr.find('.check-corte-dep');
            var stockAct = parseFloat($tr.data('stock-actual')) || 0;
            var porc = parseFloat($tr.data('porcentaje')) || 0;
            var $inputKg = $tr.find('.input-kg-dep');
            var kg = parseFloat($inputKg.val()) || 0;

            if ($chk.is(':checked')) {
                $tr.removeClass('table-secondary text-muted');
                $inputKg.prop('disabled', false);
                totalPorc += porc;
                totalKg += kg;
                var stockNuevo = stockAct + kg;
                $tr.find('.stock-nuevo-cell').html('<strong class="text-success">+' + numFmt(kg) + '</strong> &rarr; ' + numFmt(stockNuevo) + ' kg');
            } else {
                $tr.addClass('table-secondary text-muted');
                $inputKg.prop('disabled', true);
                $tr.find('.stock-nuevo-cell').text(numFmt(stockAct) + ' kg');
            }
        });

        $('#depTotalPorc').text(totalPorc.toFixed(2) + '%');
        $('#depTotalKg').text('+' + totalKg.toFixed(3) + ' kg');

        var idOrigen = parseInt($('#selectProdOrigenDeposte').val()) || 0;
        var kgOrigen = parseFloat($('#inputKgOrigenDescontar').val()) || 0;
        var compHtml = '';

        if (idOrigen > 0 && kgOrigen > 0) {
            var difMerma = kgOrigen - totalKg;
            var porcMerma = (difMerma / kgOrigen) * 100;
            if (Math.abs(difMerma) < 0.01) {
                compHtml = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Balance 100% (sin merma)</span>';
            } else if (difMerma > 0) {
                compHtml = '<span class="text-dark">Origen: ' + kgOrigen.toFixed(2) + ' kg | Merma: <strong class="text-danger">' + difMerma.toFixed(3) + ' kg (' + porcMerma.toFixed(2) + '%)</strong></span>';
            } else {
                compHtml = '<span class="text-primary font-weight-bold">Exceso de cortes: +' + Math.abs(difMerma).toFixed(3) + ' kg</span>';
            }
        } else {
            compHtml = '<span class="text-muted">' + totalKg.toFixed(3) + ' kg a ingresar a stock</span>';
        }
        $('#depComparativa').html(compHtml);
    }

    // Abrir modal de deposte
    $('#btnDepostar').on('click', function() {
        var kgMediaActual = parseFloat($('#inputKgMedia').val()) || 0;
        var filas = '';

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $tr       = $(this);
            var idProd    = parseInt($tr.find('input[name="idProducto[]"]').val()) || 0;
            var nombre    = $tr.data('prod-nombre') || $tr.find('.nombre-corte').text().trim();
            var porc      = parseFloat($tr.find('.input-porc-corte').val()) || 0;
            var stockAct  = parseFloat($tr.data('stock-actual')) || 0;
            var kg        = Math.round(kgMediaActual * (porc / 100) * 1000) / 1000;
            var stockNuevo = Math.round((stockAct + kg) * 1000) / 1000;

            if (idProd > 0) {
                filas += '<tr data-id-prod="' + idProd + '" data-stock-actual="' + stockAct + '" data-porcentaje="' + porc + '">'
                    + '<td class="text-center align-middle">'
                    +   '<input type="checkbox" class="check-corte-dep" name="corte_check[]" value="' + idProd + '" checked>'
                    + '</td>'
                    + '<td class="align-middle font-weight-bold">' + nombre + '</td>'
                    + '<td class="text-right align-middle text-muted">' + porc.toFixed(4) + '%</td>'
                    + '<td class="text-right align-middle">'
                    +   '<div class="input-group input-group-sm">'
                    +     '<input type="number" step="0.001" min="0" name="kg_corte_deposte[' + idProd + ']" value="' + kg.toFixed(3) + '" class="form-control form-control-sm text-right font-weight-bold input-kg-dep text-primary">'
                    +     '<div class="input-group-append"><span class="input-group-text px-1 bg-light">kg</span></div>'
                    +   '</div>'
                    + '</td>'
                    + '<td class="text-right align-middle">' + numFmt(stockAct) + ' kg</td>'
                    + '<td class="text-right align-middle stock-nuevo-cell font-weight-bold text-success">+' + numFmt(kg) + ' &rarr; ' + numFmt(stockNuevo) + ' kg</td>'
                    + '</tr>';
            }
        });

        $('#deposteBody').html(filas);
        $('#inputKgOrigenDescontar').val(kgMediaActual);
        $('#checkTodosDeposte').prop('checked', true);
        actualizarPreviewStockOrigen();
        $('#modalDeposte').modal('show');
    });

    $('#deposteBody').on('change', '.check-corte-dep', function() {
        recalcularTotalesDeposte();
    });

    $('#deposteBody').on('input change', '.input-kg-dep', function() {
        recalcularTotalesDeposte();
    });

    $('#checkTodosDeposte').on('change', function() {
        var chk = $(this).is(':checked');
        $('.check-corte-dep').prop('checked', chk);
        recalcularTotalesDeposte();
    });

    $('#btnToggleTodosCortes').on('click', function() {
        var anyUnchecked = $('.check-corte-dep:not(:checked)').length > 0;
        $('.check-corte-dep').prop('checked', anyUnchecked);
        $('#checkTodosDeposte').prop('checked', anyUnchecked);
        recalcularTotalesDeposte();
    });

    // Confirmar desposte
    $('#btnConfirmarDeposte').on('click', function() {
        var idUbicacion = $('#selectUbicacionDeposte').val();
        if (!idUbicacion) {
            alert('Seleccioná una ubicación de destino.');
            return;
        }

        var cortesChecked = $('.check-corte-dep:checked').length;
        if (cortesChecked === 0) {
            alert('Debes incluir al menos un corte para depostar.');
            return;
        }

        $('#modalDeposte').modal('hide');

        $('#formPromedios .deposte-hidden-input').remove();
        $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'accion', value:'depostar_stock'}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'idUbicacion', value:idUbicacion}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'idProductoOrigen', value:$('#selectProdOrigenDeposte').val()}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'kgOrigenDescontar', value:$('#inputKgOrigenDescontar').val()}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'nota_deposte', value:$('#inputNotaDeposte').val()}).appendTo('#formPromedios');

        $('#deposteBody tr').each(function() {
            var $tr = $(this);
            var $chk = $tr.find('.check-corte-dep');
            var idProd = $tr.data('id-prod');
            var kg = $tr.find('.input-kg-dep').val();

            if ($chk.is(':checked')) {
                $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'corte_check[]', value:idProd}).appendTo('#formPromedios');
                $('<input>').attr({type:'hidden', class:'deposte-hidden-input', name:'kg_corte_deposte[' + idProd + ']', value:kg}).appendTo('#formPromedios');
            }
        });

        $('#formPromedios').submit();
    });

    // ── MODAL DE IMPACTO DE PRECIOS ────────────────────────────────────────
    $('#btnVerImpacto').on('click', function() {
        var filas = '';
        var hayAfectados = false;

        $('#tbodyCortes tr.fila-corte').each(function() {
            var $tr       = $(this);
            var prodNombre = $tr.data('prod-nombre') || $tr.find('.nombre-corte').text().trim();
            var minActual  = parseFloat($tr.data('precio-min-actual')) || 0;
            var mayActual  = parseFloat($tr.data('precio-may-actual')) || 0;
            var minNuevo   = parseFloat($tr.find('.prec-min-input').val()) || 0;
            var mayNuevo   = parseFloat($tr.find('.prec-may-input').val()) || 0;
            var difMin     = minNuevo - minActual;
            var difMay     = mayNuevo - mayActual;

            var clsDifMin = difMin > 0 ? 'text-success font-weight-bold' : (difMin < 0 ? 'text-danger font-weight-bold' : 'text-muted');
            var clsDifMay = difMay > 0 ? 'text-primary font-weight-bold' : (difMay < 0 ? 'text-danger font-weight-bold' : 'text-muted');
            var sigMin    = difMin >= 0 ? '+' : '';
            var sigMay    = difMay >= 0 ? '+' : '';

            filas += '<tr>'
                + '<td><strong>' + prodNombre + '</strong></td>'
                + '<td class="text-right">$' + numFmt(minActual) + '</td>'
                + '<td class="text-right font-weight-bold">$' + numFmt(minNuevo) + '</td>'
                + '<td class="text-right ' + clsDifMin + '">' + sigMin + '$ ' + numFmt(difMin) + '</td>'
                + '<td class="text-right">$' + numFmt(mayActual) + '</td>'
                + '<td class="text-right font-weight-bold">$' + numFmt(mayNuevo) + '</td>'
                + '<td class="text-right ' + clsDifMay + '">' + sigMay + '$ ' + numFmt(difMay) + '</td>'
                + '</tr>';
            hayAfectados = true;
        });

        if (!hayAfectados) {
            $('#impactoBody').html('');
            $('#tablaImpacto').addClass('d-none');
            $('#sinAsociaciones').removeClass('d-none');
        } else {
            $('#impactoBody').html(filas);
            $('#tablaImpacto').removeClass('d-none');
            $('#sinAsociaciones').addClass('d-none');
        }

        $('#modalImpacto').modal('show');
    });

    $('#btnConfirmarAplicar').on('click', function() {
        $('#modalImpacto').modal('hide');
        $('<input>').attr({type:'hidden', name:'accion', value:'confirmar_aplicar'}).appendTo('#formPromedios');
        $('#formPromedios').submit();
    });

    // Helper de formato numérico
    function numFmt(n, decimals) {
        var dec = (decimals !== undefined) ? decimals : 2;
        return parseFloat(n).toLocaleString('es-AR', {minimumFractionDigits: dec, maximumFractionDigits: dec});
    }

    // Inicializar cálculos en vivo
    recalcularTodo();
});
</script>
