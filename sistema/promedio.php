<?php include('includes.php');

// ── Cargar todos los tipos de promedio disponibles ────────────────────────
$tiposPromedio = consultar([], "SELECT idTipoPromedio, nombre FROM tipo_promedio WHERE activo=1 ORDER BY idTipoPromedio ASC");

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

    $ubicaciones = consultar([], "SELECT idUbicacion, nombre FROM stock_ubicaciones WHERE activo=1 ORDER BY nombre ASC");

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
            $idUbicacion = (int)($_POST['idUbicacion'] ?? 0);
            $notaDeposte = trim($_POST['nota_deposte'] ?? '');
            $idUsuario   = isset($_SESSION['login']['idUsuario']) ? (int)$_SESSION['login']['idUsuario'] : null;

            if ($idUbicacion <= 0) {
                alertarNew('Error', 'Seleccioná una ubicación de destino.', 'danger');
            } else {
                // 1. Guardar cabecera del deposte
                $porcTotal = array_sum(array_map('floatval', $porcentaje));
                $cabData = [
                    'idTipoPromedio'     => $idTipoPromedio,
                    'kg_media'           => $kgMedia,
                    'precio_kg_media'    => $precioKG,
                    'precio_total_media' => $precioMedia,
                    'porcentaje_total'   => $porcTotal,
                    'idUsuario'          => $idUsuario,
                    'notas'              => $notaDeposte !== '' ? $notaDeposte : 'Deposte a stock',
                    'stock_aplicado'     => 1,
                ];
                $idCab = insertarOActualizar($cabData, 'promedio_cabecera');

                // 2. Iterar productos: guardar detalle + ingreso + actualizar stock
                $totalKgIngresados = 0;
                $cantProductos = 0;
                foreach ($idPTPPost as $key => $idPTP) {
                    $p       = (float)$porcentaje[$key];
                    $kgCalc  = round($kgMedia * ($p / 100), 3);
                    $idProd  = (int)$idProductoPost[$key];
                    $pm      = (float)$precioMinorista[$key];
                    $pM      = (float)$precioMayorista[$key];
                    if ($kgCalc <= 0 || $idProd <= 0) continue;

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

                    consultar(
                        ['kg' => $kgCalc, 'id' => $idProd],
                        'UPDATE productos SET stock = stock + :kg WHERE idProducto = :id'
                    );

                    $totalKgIngresados += $kgCalc;
                    $cantProductos++;
                }

                $recargarItems();
                alertarNew(
                    'Deposte registrado #' . $idCab,
                    number_format($totalKgIngresados, 3, ',', '.') . ' kg ingresados a stock en ' . $cantProductos . ' productos.',
                    'success'
                );
            }
        }
    }
}


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6 d-flex align-items-center">
            <h1 class="m-0 mr-3">Promedios</h1>
            <?php if (!$mostrarSelector): ?>
            <span class="badge badge-dark mr-2"><?=htmlspecialchars($tipoActual['nombre'])?></span>
            <span class="badge badge-info mr-2">KG media: <?=number_format($kgMedia,2,'.',',')?> kg</span>
            <span class="badge badge-primary mr-2">$/kg: <?=number_format($precioKG,2,'.',',')?></span>
            <span class="badge badge-<?=($porcentajeAcumulado==100?'success':($porcentajeAcumulado>100?'danger':'warning'))?>"># suma: <?=number_format($porcentajeAcumulado,2,'.',',')?>%</span>
            <?php endif; ?>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="promedio.php">Promedios</a></li>
              <?php if (!$mostrarSelector): ?>
              <li class="breadcrumb-item active"><?=htmlspecialchars($tipoActual['nombre'])?></li>
              <?php else: ?>
              <li class="breadcrumb-item active">Seleccionar tipo</li>
              <?php endif; ?>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title"><?=$mostrarSelector ? 'Seleccionar tipo de promedio' : htmlspecialchars($tipoActual['nombre'])?></h3>
              <?php if (!$mostrarSelector): ?>
              <a href="promedio.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i>Volver a tipos</a>
              <?php endif; ?>
            </div>
            <!-- /.card-header -->
            <?php if ($mostrarSelector): ?>
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="text-muted">Seleccioná un tipo para trabajar o creá uno nuevo.</span>
                  <a href="promedio_tipo.php" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1"></i>Nuevo tipo</a>
                </div>
                <div class="row">
                  <?php foreach ($tiposPromedio as $tipo): ?>
                  <div class="col-sm-6 col-md-4 mb-3">
                    <div class="small-box bg-gradient-info">
                      <div class="inner">
                        <h4><?=htmlspecialchars($tipo['nombre'])?></h4>
                        <p><?=consultar(['t'=>(int)$tipo['idTipoPromedio']], 'SELECT COUNT(*) as n FROM producto_tipo_promedio WHERE idTipoPromedio=:t')[0]['n']?> productos</p>
                      </div>
                      <div class="icon"><i class="fas fa-cut"></i></div>
                      <div class="small-box-footer d-flex justify-content-between align-items-center px-2">
                        <a href="promedio.php?tipo=<?=(int)$tipo['idTipoPromedio']?>" class="text-white">
                          <i class="fas fa-arrow-circle-right mr-1"></i>Abrir
                        </a>
                        <a href="promedio_tipo.php?id=<?=(int)$tipo['idTipoPromedio']?>" class="text-white" title="Editar tipo">
                          <i class="fas fa-pencil-alt"></i> Editar
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="card-body">
                <div class="row mb-3">
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0">$<?=number_format($precioMedia,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Costo total media</p>
                      </div>
                      <div class="icon"><i class="fas fa-balance-scale"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-success">$<?=number_format($totalMinorista,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Total minorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-store"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-primary">$<?=number_format($totalMayorista,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Total mayorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-truck-loading"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-<?=($totalMinorista-$precioMedia>=0?'success':'danger')?>">$<?=number_format($totalMinorista-$precioMedia,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Ganancia minorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-chart-line"></i></div>
                    </div>
                  </div>
                </div>
                <style>
                  /* Encabezado y pie fijos para la tabla de promedios */
                  #example3 thead th { position: sticky; top: 0; z-index: 2; background: #fff; }
                  #example3 tfoot th { position: sticky; bottom: 0; z-index: 1; background: #f9f9f9; }
                  /* Alturas y espaciados uniformes */
                  #example3 td, #example3 th { padding: .45rem .6rem; vertical-align: middle; }
                  #example3 input.form-control-sm { height: 30px; padding: .2rem .4rem; line-height: 1.2; }
                  #example3 .text-right { text-align: right; }
                </style>
                <?php if (isset($porcentajeAcumulado) && $porcentajeAcumulado!=100) { $cl = ($porcentajeAcumulado>100?'danger':'warning'); ?>
                  <div class="alert alert-<?=$cl?> p-2 mb-3">
                    Acumulado de porcentajes: <strong><?=number_format($porcentajeAcumulado,2,'.',',')?>%</strong> (debe ser 100%).
                  </div>
                <?php } ?>
                <form method="post" class="mb-2">
                  <input type="hidden" name="idTipoPromedio" value="<?=$idTipoPromedio?>">
                  <div class="form-group form-inline">
                    <label class="mr-2">KG media</label>
                    <input type="number" step="0.01" name="kgMedia" value="<?=$kgMedia?>" class="form-control form-control-sm mr-3" style="max-width:120px">
                    <label class="mr-2">Precio/KG</label>
                    <input type="number" step="0.01" name="precioKG" value="<?=$precioKG?>" class="form-control form-control-sm mr-3" style="max-width:120px">
                    <button class="btn btn-sm btn-info">Calcular</button>
                  </div>
                </form>
             </div>
            <div class="card-body">
                   <form method="post" id="formPromedios">
                     <input type="hidden" name="idTipoPromedio" value="<?=$idTipoPromedio?>">
              <div class="form-group">
                <label>Nota (opcional)</label>
                <input type="text" class="form-control form-control-sm" name="nota" placeholder="Ej: Lista aplicada para semana 32">
              </div>
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead>
                <tr>
                  <th>Producto</th>
                  <th>%Media</th>
                  <th>KgCalculo</th>
                  <th>Pre. Minorista $</th>
                  <th>Tot.Minorista</th>
                  <th>Pre.Mayorista $</th>
                  <th>Tot.Mayorista</th>
                </tr>
                </thead>
                <tbody>
                 

               
                  <?php
                  foreach ($items as $key => $value) {
                    $porcentaje = (float)$value['porcentajeMedia'];
                    $kgCorte    = round($kgMedia * ($porcentaje / 100), 2);
                  ?>
                <tr
                  data-ptp-id="<?=(int)$value['idPTP']?>"
                  data-prod-nombre="<?=htmlspecialchars($value['nombre'])?>"
                  data-precio-min-actual="<?=(float)$value['precioActualProd']?>"
                  data-precio-may-actual="<?=(float)$value['precioActualMay']?>"
                  data-stock-actual="<?=(float)$value['stockActual']?>"
                  data-porcentaje="<?=(float)$value['porcentajeMedia']?>">
                  <input type="hidden" name="idPTP[]"      value="<?=(int)$value['idPTP']?>">
                  <input type="hidden" name="idProducto[]" value="<?=(int)$value['idProducto']?>">
                  <td><?=htmlspecialchars($value['nombre'])?></td>
                  <td class="p-0 align-middle"><input type="number" step="0.0001" name="porcentaje[]" class="form-control form-control-sm d-inline-block" style="max-width:100px" value="<?=$value['porcentajeMedia']?>"></td>
                  <td class="text-right align-middle"><?=number_format($kgCorte,2,'.',',')?> KG</td>
                  <td class="p-0 align-middle"><input type="number" step="1" name="precioMinorista[]" value="<?=$value['precioMinorista']?>" class="form-control form-control-sm d-inline-block prec-min-input" style="max-width:110px"></td>
                  <td class="text-right align-middle">$<?=number_format($kgCorte*(float)$value['precioMinorista'],2,'.',',')?></td>
                  <td class="p-0 align-middle"><input type="number" step="1" name="precioMayorista[]" value="<?=$value['precioMayorista']?>" class="form-control form-control-sm d-inline-block prec-may-input" style="max-width:110px"></td>
                  <td class="text-right align-middle">$<?=number_format($kgCorte*(float)$value['precioMayorista'],2,'.',',')?></td>
                </tr>
                  <?php } ?>
        
           
               </tbody>
             <tfoot>
                  <tr>
                    <th></th>
                    <th>Acum <?=number_format($porcentajeAcumulado,2,'.',',')?>% / 100%</th>
                    <th> Acum <?=number_format($kgAcumulados,2,'.',',')?> KG / <?=number_format($kgMedia,2,'.',',')?> KG</th>
                    <th>Total minorista </th>
                    <th>$<?=number_format($totalMinorista,2,'.',',')?></th>

                    <th>Total mayorista</th>
                    
                    <th> $<?=number_format($totalMayorista,2,'.',',')?> </th>
                   
             
               
                  </tr>
                   <tr>
                  <th>Total Media <?=number_format($kgMedia,2,'.',',')?> KG * Precio $<?=number_format($precioKG,2,'.',',')?> /KG </th>    
                    <th></th>
                    <th>$<?=number_format($precioMedia,2,'.',',')?></th>
                    <th>Gan minorista </th>
                    <th>$<?=number_format($totalMinorista-$precioMedia,2,'.',',')?></th>

                    <th>Gan mayorista</th>
                    
                    <th> $<?=number_format($totalMayorista-$precioMedia,2,'.',',')?> </th>
                   
           
               
                  </tr>
                  </tfoot>
              </table>
                <div class="d-flex justify-content-between">
                  <div>
                    <a href="promedio_historial.php" class="btn btn-sm btn-outline-secondary">Ver historial</a>
                  </div>
                  <div>
                    <button name="accion" value="guardar_precios" class="btn btn-sm btn-secondary mr-2" title="Guarda precios de trabajo sin aplicar a productos">
                      <i class="fas fa-save"></i> Guardar
                    </button>
                    <button name="accion" value="guardar_snapshot" class="btn btn-sm btn-primary mr-2">Guardar snapshot</button>
                    <button type="button" id="btnDepostar" class="btn btn-sm btn-warning mr-2">
                      <i class="fas fa-warehouse"></i> Depostar a stock
                    </button>
                    <button type="button" id="btnVerImpacto" class="btn btn-sm btn-success">
                      <i class="fas fa-play"></i> Aplicar precios
                    </button>
                  </div>
                </div>
                   </form>
            </div>
            <?php endif; /* fin del else (no selector) */ ?>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
<!-- Modal de deposte a stock -->
<div class="modal fade" id="modalDeposte" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title"><i class="fas fa-warehouse mr-2"></i>Depostar a stock</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="row mb-3">
          <div class="col-md-6">
            <label class="font-weight-bold">Ubicación de destino <span class="text-danger">*</span></label>
            <select id="selectUbicacionDeposte" class="form-control">
              <option value="">-- Seleccioná ubicación --</option>
              <?php foreach ($ubicaciones as $ub): ?>
              <option value="<?=(int)$ub['idUbicacion']?>"><?=htmlspecialchars($ub['nombre'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="font-weight-bold">Nota del deposte</label>
            <input type="text" id="inputNotaDeposte" class="form-control" placeholder="Ej: Compra 6/5 - 94 kg">
          </div>
        </div>
        <p class="mb-2 text-muted">KG media: <strong><?=number_format($kgMedia,3,'.',',')?> kg</strong> &mdash; El stock de cada producto aumentará según el porcentaje asignado.</p>
        <table class="table table-sm table-bordered table-striped" id="tablaDeposte">
          <thead class="thead-dark">
            <tr>
              <th>Producto</th>
              <th class="text-right">%</th>
              <th class="text-right">KG a ingresar</th>
              <th class="text-right">Stock actual</th>
              <th class="text-right">Stock nuevo</th>
            </tr>
          </thead>
          <tbody id="deposteBody"></tbody>
          <tfoot>
            <tr class="table-warning font-weight-bold">
              <td>TOTAL</td>
              <td class="text-right" id="depTotalPorc"></td>
              <td class="text-right" id="depTotalKg"></td>
              <td></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        <button type="button" id="btnConfirmarDeposte" class="btn btn-warning">
          <i class="fas fa-warehouse mr-1"></i>Confirmar deposte
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal de impacto de precios -->
<div class="modal fade" id="modalImpacto" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title"><i class="fas fa-exclamation-triangle mr-2"></i>Confirmar actualización de precios</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Los siguientes productos serán actualizados. Verificá los cambios antes de confirmar:</p>
        <table class="table table-sm table-bordered table-striped" id="tablaImpacto">
          <thead class="thead-dark">
            <tr>
              <th>Producto</th>
              <th class="text-right">Precio min. actual</th>
              <th class="text-right">Precio min. nuevo</th>
              <th class="text-right">Dif. minorista</th>
              <th class="text-right">Precio may. actual</th>
              <th class="text-right">Precio may. nuevo</th>
              <th class="text-right">Dif. mayorista</th>
            </tr>
          </thead>
          <tbody id="impactoBody">
          </tbody>
        </table>
        <div id="sinAsociaciones" class="alert alert-warning d-none">
          Ningún corte tiene producto asociado. Guardá las asociaciones primero.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        <button type="button" id="btnConfirmarAplicar" class="btn btn-danger">
          <i class="fas fa-check mr-1"></i>Confirmar y aplicar precios
        </button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function() {
    var kgMediaActual = <?=!$mostrarSelector ? (float)$kgMedia : 0?>;

    $('#example3').DataTable({
        stateSave: true,
        pageLength: 50,
        order: [[0, 'asc']]
    });

    // ── Depostar a stock ───────────────────────────────────────────────────
    $('#btnDepostar').on('click', function() {
        var filas = '';
        var totalPorc = 0, totalKg = 0;

        $('#example3 tbody tr').each(function() {
            var $tr       = $(this);
            var nombre    = $tr.data('prod-nombre');
            var porc      = parseFloat($tr.find('input[name="porcentaje[]"]').val()) || 0;
            var stockAct  = parseFloat($tr.data('stock-actual')) || 0;
            var kg        = Math.round(kgMediaActual * (porc / 100) * 1000) / 1000;
            var stockNuevo = Math.round((stockAct + kg) * 1000) / 1000;

            totalPorc += porc;
            totalKg   += kg;

            filas += '<tr>'
                + '<td>' + nombre + '</td>'
                + '<td class="text-right">' + porc.toFixed(4) + '%</td>'
                + '<td class="text-right font-weight-bold text-success">+' + numFmt(kg) + ' kg</td>'
                + '<td class="text-right">' + numFmt(stockAct) + ' kg</td>'
                + '<td class="text-right font-weight-bold">' + numFmt(stockNuevo) + ' kg</td>'
                + '</tr>';
        });

        $('#deposteBody').html(filas);
        $('#depTotalPorc').text(totalPorc.toFixed(4) + '%');
        $('#depTotalKg').text('+' + numFmt(totalKg) + ' kg');
        $('#modalDeposte').modal('show');
    });

    $('#btnConfirmarDeposte').on('click', function() {
        var idUbicacion = $('#selectUbicacionDeposte').val();
        if (!idUbicacion) {
            alert('Seleccioná una ubicación de destino.');
            return;
        }
        $('#modalDeposte').modal('hide');
        $('<input>').attr({type:'hidden', name:'accion',       value:'depostar_stock'}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', name:'idUbicacion',  value:idUbicacion}).appendTo('#formPromedios');
        $('<input>').attr({type:'hidden', name:'nota_deposte', value:$('#inputNotaDeposte').val()}).appendTo('#formPromedios');
        $('#formPromedios').submit();
    });

    // Botón "Aplicar precios": construye preview y abre modal
    $('#btnVerImpacto').on('click', function() {
        var filas = '';
        var hayAfectados = false;

        $('#example3 tbody tr').each(function() {
            var $tr       = $(this);
            var prodNombre = $tr.data('prod-nombre');
            var minActual  = parseFloat($tr.data('precio-min-actual')) || 0;
            var mayActual  = parseFloat($tr.data('precio-may-actual')) || 0;
            var minNuevo   = parseFloat($tr.find('.prec-min-input').val()) || 0;
            var mayNuevo   = parseFloat($tr.find('.prec-may-input').val()) || 0;
            var difMin     = minNuevo - minActual;
            var difMay     = mayNuevo - mayActual;

            var clsDifMin = difMin > 0 ? 'text-danger' : (difMin < 0 ? 'text-success' : 'text-muted');
            var clsDifMay = difMay > 0 ? 'text-danger' : (difMay < 0 ? 'text-success' : 'text-muted');
            var sigMin    = difMin >= 0 ? '+' : '';
            var sigMay    = difMay >= 0 ? '+' : '';

            filas += '<tr>'
                + '<td><strong>' + prodNombre + '</strong></td>'
                + '<td class="text-right">$' + numFmt(minActual) + '</td>'
                + '<td class="text-right font-weight-bold">$' + numFmt(minNuevo) + '</td>'
                + '<td class="text-right ' + clsDifMin + '">' + sigMin + numFmt(difMin) + '</td>'
                + '<td class="text-right">$' + numFmt(mayActual) + '</td>'
                + '<td class="text-right font-weight-bold">$' + numFmt(mayNuevo) + '</td>'
                + '<td class="text-right ' + clsDifMay + '">' + sigMay + numFmt(difMay) + '</td>'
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

    // Confirmar y aplicar
    $('#btnConfirmarAplicar').on('click', function() {
        $('#modalImpacto').modal('hide');
        $('<input>').attr({type:'hidden', name:'accion', value:'confirmar_aplicar'}).appendTo('#formPromedios');
        $('#formPromedios').submit();
    });

    function numFmt(n) {
        return parseFloat(n).toLocaleString('es-AR', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
});
</script>
