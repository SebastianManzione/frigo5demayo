<?php include('includes.php');

if(isset($_GET['idCliente']) && is_numeric($_GET['idCliente'])){
    $idCliente = $_GET['idCliente'];
    $cliente = get('clientes', $idCliente, 'idCliente');
    
    if(count($cliente) == 1){     
        $cliente = $cliente[0];
        $datos = get('ctacte', $idCliente, 'idCliente');
        
        if($datos == 'false' || $cliente['ctaCte'] == 0){
            alertarNew('Error', 'El cliente no tiene cuenta corriente habilitada', 'danger');
            redireccionarLento('clientes');
            exit();
        }
    } else {
        alertarNew('Error', 'Cliente no encontrado', 'danger');
        redireccionarLento('clientes');
        exit();
    }
} else {
    alertarNew('Error', 'Debe especificar un cliente', 'danger');
    redireccionarLento('clientes');
    exit();
}

function ctacteTablaExiste($tabla) {
  static $cache = [];
  $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', (string)$tabla);
  if ($tablaSafe === '') {
    return false;
  }
  if (isset($cache[$tablaSafe])) {
    return $cache[$tablaSafe];
  }

  $rows = consultarNodata("SHOW TABLES LIKE '" . $tablaSafe . "'");
  $cache[$tablaSafe] = is_array($rows) && count($rows) > 0;
  return $cache[$tablaSafe];
}

function ctacteColumnaExiste($tabla, $columna) {
  static $cache = [];
  $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', (string)$tabla);
  $columnaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', (string)$columna);
  $clave = $tablaSafe . '.' . $columnaSafe;
  if ($tablaSafe === '' || $columnaSafe === '') {
    return false;
  }
  if (isset($cache[$clave])) {
    return $cache[$clave];
  }

  $rows = consultarNodata("SHOW COLUMNS FROM " . $tablaSafe . " LIKE '" . $columnaSafe . "'");
  $cache[$clave] = is_array($rows) && count($rows) > 0;
  return $cache[$clave];
}

function ctacteClaveMonto($monto) {
  return number_format(round((float)$monto, 2), 2, '.', '');
}

function ctacteRegistrarFuente(array &$indice, $tipo, $monto, $fecha, array $fuente) {
  $tipoSafe = $tipo === 'haber' ? 'haber' : 'debe';
  $montoClave = ctacteClaveMonto($monto);
  $ts = strtotime((string)$fecha);
  if ($montoClave === '0.00' || $ts === false) {
    return;
  }

  if (!isset($indice[$tipoSafe])) {
    $indice[$tipoSafe] = [];
  }
  if (!isset($indice[$tipoSafe][$montoClave])) {
    $indice[$tipoSafe][$montoClave] = [];
  }

  $fuente['timestamp_match'] = $ts;
  $fuente['usado'] = false;
  $indice[$tipoSafe][$montoClave][] = $fuente;
}

function ctacteTomarFuente(array &$indice, $tipo, $monto, $fecha) {
  $tipoSafe = $tipo === 'haber' ? 'haber' : 'debe';
  $montoClave = ctacteClaveMonto($monto);
  $tsMovimiento = strtotime((string)$fecha);
  if ($tsMovimiento === false || empty($indice[$tipoSafe][$montoClave])) {
    return null;
  }

  $mejorIndice = null;
  $mejorDelta = null;
  $fechaDia = date('Y-m-d', $tsMovimiento);

  foreach ($indice[$tipoSafe][$montoClave] as $idx => $fuente) {
    if (!empty($fuente['usado'])) {
      continue;
    }

    $tsFuente = (int)($fuente['timestamp_match'] ?? 0);
    if ($tsFuente <= 0 || date('Y-m-d', $tsFuente) !== $fechaDia) {
      continue;
    }

    $delta = abs($tsFuente - $tsMovimiento);
    if ($delta > 43200) {
      continue;
    }

    if ($mejorDelta === null || $delta < $mejorDelta) {
      $mejorDelta = $delta;
      $mejorIndice = $idx;
    }
  }

  if ($mejorIndice === null) {
    return null;
  }

  $indice[$tipoSafe][$montoClave][$mejorIndice]['usado'] = true;
  return $indice[$tipoSafe][$montoClave][$mejorIndice];
}

function ctacteEtiquetaTipo($debe, $haber, $origen) {
  $origen = strtolower(trim((string)$origen));

  if ($debe > 0 && $haber <= 0) {
    if ($origen === 'reparto') {
      return 'Reparto';
    }
    if ($origen === 'venta_cajero') {
      return 'Venta';
    }
    if ($origen === 'manual') {
      return 'Manual';
    }
    return 'Cargo';
  }

  if ($haber > 0 && $debe <= 0) {
    if ($origen === 'cobro_admin' || $origen === 'cobro_cajero') {
      return 'Cobro';
    }
    if ($origen === 'manual') {
      return 'Manual';
    }
    return 'Pago';
  }

  return 'Ajuste';
}

// Calcular totales y saldo
$totalDebe = 0;
$totalHaber = 0;
$saldoActual = 0;

usort($datos, static function ($a, $b) {
  $fechaA = strtotime((string)($a['fecha'] ?? '')) ?: 0;
  $fechaB = strtotime((string)($b['fecha'] ?? '')) ?: 0;

  if ($fechaA === $fechaB) {
    return ((int)($a['idMovimiento'] ?? 0)) <=> ((int)($b['idMovimiento'] ?? 0));
  }

  return $fechaA <=> $fechaB;
});

$movimientosProcesados = [];
$saldoParcial = 0;
$fuentesMovimiento = ['debe' => [], 'haber' => []];

if (ctacteTablaExiste('ventas_chofer')) {
  $campoFechaReparto = ctacteColumnaExiste('ventas_chofer', 'ctacte_registrada_at') ? 'COALESCE(ctacte_registrada_at, fecha)' : 'fecha';
  $campoMontoReparto = ctacteColumnaExiste('ventas_chofer', 'monto_cobrar') ? 'COALESCE(monto_cobrar, total)' : 'total';
  $ventasReparto = consultar(['idCliente' => $idCliente], "SELECT idVentaConductor, numero_venta_balmanz, venta_id_balmanz, nota, $campoMontoReparto AS monto_ctacte, $campoFechaReparto AS fecha_ctacte
    FROM ventas_chofer
    WHERE id_cliente = :idCliente
      AND COALESCE(forma_cobro, '') = 'cuenta_corriente'
      AND COALESCE($campoMontoReparto, 0) > 0
    ORDER BY $campoFechaReparto DESC
    LIMIT 500");

  foreach ($ventasReparto as $ventaReparto) {
    $numeroVenta = (int)($ventaReparto['numero_venta_balmanz'] ?? 0);
    $notaReparto = trim((string)($ventaReparto['nota'] ?? ''));
    $subdetalle = 'Reparto #' . (int)($ventaReparto['idVentaConductor'] ?? 0);
    if ($notaReparto !== '') {
      $subdetalle .= ' | ' . $notaReparto;
    }

    ctacteRegistrarFuente($fuentesMovimiento, 'debe', (float)($ventaReparto['monto_ctacte'] ?? 0), (string)($ventaReparto['fecha_ctacte'] ?? ''), [
      'origen' => 'reparto',
      'concepto' => 'Reparto venta #' . $numeroVenta . ' a cuenta corriente',
      'referencia' => trim((string)($ventaReparto['venta_id_balmanz'] ?? '')),
      'subdetalle' => $subdetalle,
    ]);
  }
}

if (ctacteTablaExiste('balmanz_venta_pagos') && ctacteTablaExiste('balmanz_ventas') && ctacteTablaExiste('balmanz_metodos_pago')) {
  $ventasCajaCta = consultar(['idCliente' => $idCliente], "SELECT vp.monto, vp.created_at AS fecha_ctacte, COALESCE(vp.referencia, '') AS referencia_pago, COALESCE(vp.detalle_otro, '') AS detalle_otro,
      bv.id AS numero_venta, bv.venta_id
    FROM balmanz_venta_pagos vp
    INNER JOIN balmanz_ventas bv ON bv.venta_id = vp.venta_id
    INNER JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
    WHERE bv.id_cliente = :idCliente
      AND vp.estado = 'aplicado'
      AND LOWER(COALESCE(mp.codigo, '')) IN ('cuenta_corriente', 'cta_cte', 'cuentacorriente')
    ORDER BY vp.created_at DESC
    LIMIT 500");

  foreach ($ventasCajaCta as $ventaCajaCta) {
    $subdetalle = 'Venta caja #' . (int)($ventaCajaCta['numero_venta'] ?? 0);
    $detalleOtro = trim((string)($ventaCajaCta['detalle_otro'] ?? ''));
    if ($detalleOtro !== '') {
      $subdetalle .= ' | ' . $detalleOtro;
    }

    ctacteRegistrarFuente($fuentesMovimiento, 'debe', (float)($ventaCajaCta['monto'] ?? 0), (string)($ventaCajaCta['fecha_ctacte'] ?? ''), [
      'origen' => 'venta_cajero',
      'concepto' => 'Venta caja #' . (int)($ventaCajaCta['numero_venta'] ?? 0) . ' a cuenta corriente',
      'referencia' => trim((string)($ventaCajaCta['venta_id'] ?? $ventaCajaCta['referencia_pago'] ?? '')),
      'subdetalle' => $subdetalle,
    ]);
  }
}

if (ctacteTablaExiste('cobros_clientes')) {
  $cobrosAdmin = consultar(['idCliente' => $idCliente], "SELECT idCobro, monto, concepto, metodo_pago, fecha
    FROM cobros_clientes
    WHERE idCliente = :idCliente
    ORDER BY fecha DESC
    LIMIT 500");

  foreach ($cobrosAdmin as $cobroAdmin) {
    ctacteRegistrarFuente($fuentesMovimiento, 'haber', (float)($cobroAdmin['monto'] ?? 0), (string)($cobroAdmin['fecha'] ?? ''), [
      'origen' => 'cobro_admin',
      'concepto' => trim((string)($cobroAdmin['concepto'] ?? '')) !== '' ? (string)$cobroAdmin['concepto'] : 'Cobro administrativo',
      'referencia' => 'COB-' . (int)($cobroAdmin['idCobro'] ?? 0),
      'subdetalle' => 'Metodo: ' . trim((string)($cobroAdmin['metodo_pago'] ?? 'Efectivo')),
    ]);
  }
}

if (ctacteTablaExiste('balmanz_movimientos_caja') && ctacteTablaExiste('balmanz_metodos_pago')) {
  $patronCliente = '%cliente #' . (int)$idCliente . '%';
  $cobrosCaja = consultar(['patronCliente' => $patronCliente], "SELECT m.id_movimiento, m.monto, m.descripcion, m.referencia, m.created_at AS fecha_ctacte,
      COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre
    FROM balmanz_movimientos_caja m
    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
    WHERE m.referencia = 'cobro_cta_cte'
      AND m.descripcion LIKE :patronCliente
    ORDER BY m.created_at DESC
    LIMIT 500");

  foreach ($cobrosCaja as $cobroCaja) {
    $descripcionCaja = trim((string)($cobroCaja['descripcion'] ?? ''));
    ctacteRegistrarFuente($fuentesMovimiento, 'haber', (float)($cobroCaja['monto'] ?? 0), (string)($cobroCaja['fecha_ctacte'] ?? ''), [
      'origen' => 'cobro_cajero',
      'concepto' => $descripcionCaja !== '' ? $descripcionCaja : 'Cobro de cuenta corriente por caja',
      'referencia' => 'MCJ-' . (int)($cobroCaja['id_movimiento'] ?? 0),
      'subdetalle' => 'Metodo: ' . trim((string)($cobroCaja['metodo_nombre'] ?? 'Sin metodo')),
    ]);
  }
}

foreach ($datos as $mov) {
  $debe = isset($mov['debe']) ? (float)$mov['debe'] : 0;
  $haber = isset($mov['haber']) ? (float)$mov['haber'] : 0;
  $totalDebe += $debe;
  $totalHaber += $haber;

  $impacto = $haber - $debe;
  $saldoParcial += $impacto;

  $tipoFuente = $debe > 0 && $haber <= 0 ? 'debe' : 'haber';
  $montoFuente = $debe > 0 && $haber <= 0 ? $debe : $haber;
  $fuenteCoincidente = ctacteTomarFuente($fuentesMovimiento, $tipoFuente, $montoFuente, (string)($mov['fecha'] ?? ''));

  $origenMovimiento = trim((string)($mov['origen'] ?? ''));
  if ($origenMovimiento === '' && is_array($fuenteCoincidente)) {
    $origenMovimiento = trim((string)($fuenteCoincidente['origen'] ?? ''));
  }

  $tipoMovimiento = ctacteEtiquetaTipo($debe, $haber, $origenMovimiento);
  if ($debe > 0 && $haber <= 0) {
    $tipoBadge = 'badge-danger';
  } elseif ($haber > 0 && $debe <= 0) {
    $tipoBadge = 'badge-success';
  } else {
    $tipoBadge = 'badge-secondary';
  }

  $detalleMovimiento = trim((string)($mov['concepto'] ?? ''));
  if ($detalleMovimiento === '' && is_array($fuenteCoincidente)) {
    $detalleMovimiento = trim((string)($fuenteCoincidente['concepto'] ?? ''));
  }
  if ($detalleMovimiento === '') {
    if ($debe > 0 && $haber <= 0) {
      $detalleMovimiento = 'Cargo generado en cuenta corriente';
    } elseif ($haber > 0 && $debe <= 0) {
      $detalleMovimiento = 'Pago o acreditacion aplicada';
    } else {
      $detalleMovimiento = 'Movimiento de ajuste';
    }
  }

  $referenciaMovimiento = trim((string)($mov['referencia'] ?? ''));
  if ($referenciaMovimiento === '' && is_array($fuenteCoincidente)) {
    $referenciaMovimiento = trim((string)($fuenteCoincidente['referencia'] ?? ''));
  }

  $detalleSecundario = [];
  if (is_array($fuenteCoincidente) && trim((string)($fuenteCoincidente['subdetalle'] ?? '')) !== '') {
    $detalleSecundario[] = trim((string)($fuenteCoincidente['subdetalle'] ?? ''));
  }
  if ($referenciaMovimiento !== '') {
    $detalleSecundario[] = 'Ref: ' . $referenciaMovimiento;
  }
  if ($origenMovimiento !== '') {
    $detalleSecundario[] = 'Origen: ' . ucwords(str_replace('_', ' ', $origenMovimiento));
  }

  $mov['debe'] = $debe;
  $mov['haber'] = $haber;
  $mov['impacto'] = $impacto;
  $mov['saldoParcial'] = $saldoParcial;
  $mov['tipoMovimiento'] = $tipoMovimiento;
  $mov['tipoBadge'] = $tipoBadge;
  $mov['detalleMovimiento'] = $detalleMovimiento;
  $mov['detalleMovimientoSecundario'] = implode(' | ', $detalleSecundario);
  $movimientosProcesados[] = $mov;
}

$saldoActual = $totalHaber - $totalDebe;
$cantMovimientos = count($datos);

$movimientosTabla = array_reverse($movimientosProcesados);

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-file-invoice-dollar"></i> Cuenta Corriente</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
              <li class="breadcrumb-item active"><?=htmlspecialchars($cliente['nombre'])?></li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Info del Cliente -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="card card-primary card-outline">
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4">
                    <h4><i class="fas fa-user"></i> <?=htmlspecialchars($cliente['nombre'])?></h4>
                    <p class="text-muted mb-1">
                      <i class="fas fa-phone"></i> <?=htmlspecialchars($cliente['telefono'] ?? 'Sin teléfono')?>
                    </p>
                    <p class="text-muted">
                      <i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($cliente['direccion'] ?? 'Sin dirección')?>
                    </p>
                  </div>
                  <div class="col-md-8">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="info-box bg-info">
                          <span class="info-box-icon"><i class="fas fa-list"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Movimientos</span>
                            <span class="info-box-number"><?=$cantMovimientos?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="info-box bg-danger">
                          <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Debe</span>
                            <span class="info-box-number">$<?=number_format($totalDebe, 2, '.', ',')?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="info-box bg-success">
                          <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Haber</span>
                            <span class="info-box-number">$<?=number_format($totalHaber, 2, '.', ',')?></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Saldo Actual -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="alert <?=($saldoActual >= 0) ? 'alert-success' : 'alert-danger'?> alert-dismissible">
              <h5>
                <i class="icon fas <?=($saldoActual >= 0) ? 'fa-check' : 'fa-exclamation-triangle'?>"></i>
                Saldo Actual
              </h5>
              <h3>
                <?php if ($saldoActual > 0) { ?>
                  A favor del cliente: <strong>$<?=number_format($saldoActual, 2, '.', ',')?></strong>
                <?php } elseif ($saldoActual < 0) { ?>
                  Debe: <strong>$<?=number_format(abs($saldoActual), 2, '.', ',')?></strong>
                <?php } else { ?>
                  Saldado: <strong>$0.00</strong>
                <?php } ?>
              </h3>
            </div>
          </div>
        </div>
        
        <!-- Tabla de Movimientos -->
        <div class="row">
        <div class="col-12">
          <div class="card card-success card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list-alt"></i> Historial de Movimientos</h3>
              <div class="card-tools">
                <a class="btn btn-success btn-sm" href="movimiento_alta?idCliente=<?=$cliente['idCliente']?>">
                  <i class="fas fa-plus"></i> Nuevo Movimiento
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead class="thead-dark">
                <tr>
                  <th><i class="fas fa-hashtag"></i> Nro</th>
                  <th><i class="fas fa-calendar"></i> Fecha</th>
                  <th><i class="fas fa-tag"></i> Tipo</th>
                  <th><i class="fas fa-align-left"></i> Detalle</th>
                  <th><i class="fas fa-arrow-down text-danger"></i> Debe</th>
                  <th><i class="fas fa-arrow-up text-success"></i> Haber</th>
                  <th><i class="fas fa-exchange-alt"></i> Impacto</th>
                  <th><i class="fas fa-balance-scale"></i> Saldo Parcial</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  foreach ($movimientosTabla as $key => $value) {
                    $debe = (float)$value['debe'];
                    $haber = (float)$value['haber'];
                    $impacto = (float)($value['impacto'] ?? 0);
                    $saldoMovimiento = (float)($value['saldoParcial'] ?? 0);
                    
                    // Color de la fila según el tipo de movimiento
                    $rowClass = '';
                    if ($debe > 0) {
                      $rowClass = 'table-danger';
                    } elseif ($haber > 0) {
                      $rowClass = 'table-success';
                    }
                  ?>
                <tr class="<?=$rowClass?>">
                  <td><strong>#<?=$value['idMovimiento']?></strong></td>
                  <td data-order="<?=htmlspecialchars((string)$value['fecha'])?>"><?=date("d/m/Y H:i", strtotime($value["fecha"]))?></td>
                  <td>
                    <span class="badge <?=$value['tipoBadge']?>"><?=$value['tipoMovimiento']?></span>
                  </td>
                  <td>
                    <div><strong><?=htmlspecialchars((string)$value['detalleMovimiento'])?></strong></div>
                    <small class="text-muted">
                      <?php if (!empty($value['detalleMovimientoSecundario'])) { ?>
                        <?=htmlspecialchars((string)$value['detalleMovimientoSecundario'])?>
                      <?php } else { ?>
                        Movimiento #<?=$value['idMovimiento']?> del <?=date("d/m/Y", strtotime($value["fecha"]))?>
                      <?php } ?>
                    </small>
                  </td>
                  <td class="text-right">
                    <?php if ($debe > 0) { ?>
                      <span class="badge badge-danger">$<?=number_format($debe, 2, '.', ',')?></span>
                    <?php } else { ?>
                      <span class="text-muted">-</span>
                    <?php } ?>
                  </td>
                  <td class="text-right">
                    <?php if ($haber > 0) { ?>
                      <span class="badge badge-success">$<?=number_format($haber, 2, '.', ',')?></span>
                    <?php } else { ?>
                      <span class="text-muted">-</span>
                    <?php } ?>
                  </td>
                  <td class="text-right">
                    <strong class="<?=($impacto >= 0) ? 'text-success' : 'text-danger'?>">
                      <?=($impacto >= 0) ? '+' : '-'?>$<?=number_format(abs($impacto), 2, '.', ',')?>
                    </strong>
                  </td>
                  <td class="text-right">
                    <strong class="<?=($saldoMovimiento >= 0) ? 'text-success' : 'text-danger'?>">
                      $<?=number_format($saldoMovimiento, 2, '.', ',')?>
                    </strong>
                  </td>
                </tr>
                  <?php } ?>
                </tbody>
                <tfoot class="thead-dark">
                  <tr>
                    <th colspan="4" class="text-right">TOTALES:</th>
                    <th class="text-right">
                      <span class="badge badge-danger">$<?=number_format($totalDebe, 2, '.', ',')?></span>
                    </th>
                    <th class="text-right">
                      <span class="badge badge-success">$<?=number_format($totalHaber, 2, '.', ',')?></span>
                    </th>
                    <th class="text-right">
                      <strong class="<?=($saldoActual >= 0) ? 'text-success' : 'text-danger'?>">
                        <?=($saldoActual >= 0) ? '+' : '-'?>$<?=number_format(abs($saldoActual), 2, '.', ',')?>
                      </strong>
                    </th>
                    <th class="text-right">
                      <strong class="<?=($saldoActual >= 0) ? 'text-success' : 'text-danger'?>">
                        $<?=number_format($saldoActual, 2, '.', ',')?>
                      </strong>
                    </th>
                  </tr>
                </tfoot>
              </table>
            </div>
            <!-- /.card-body -->
            <div class="card-footer">
              <a href="clientes" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver a Clientes
              </a>
              <a href="cliente?idCliente=<?=$cliente['idCliente']?>" class="btn btn-info">
                <i class="fas fa-eye"></i> Ver Cliente
              </a>
            </div>
          </div>
          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  
 include('inc/footer.php');
?>
<script>
$(document).ready(function() {
    $('#example3').DataTable({
        stateSave: true,
        pageLength: 50,
      order: [[1, 'desc'], [0, 'desc']], // Mantener los movimientos mas recientes primero
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
        },
        columnDefs: [
        { className: "text-right", targets: [4, 5, 6, 7] } // Alinear a la derecha columnas numericas
        ],
        footerCallback: function(row, data, start, end, display) {
            // Actualizar totales en el footer si es necesario
        }
    });
});
</script>