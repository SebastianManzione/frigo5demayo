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

if (isset($_POST['action']) && $_POST['action'] === 'sincronizar_saldo_cliente') {
    $nuevoSaldo = round((float)($_POST['nuevoSaldo'] ?? 0), 2);
    $pdo = frigoDbRuntimePdo();
    $pdo->prepare("UPDATE clientes SET saldoCtaCte = :s WHERE idCliente = :c")
        ->execute([':s' => $nuevoSaldo, ':c' => $idCliente]);
    alertarNew('Saldo sincronizado', 'El saldo del cliente fue actualizado a $' . number_format($nuevoSaldo, 2), 'success');
    redireccionarLento('ctaCte?idCliente=' . $idCliente);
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
    if ($origen === 'anulacion_cobro_admin') {
      return 'Anulación cobro';
    }
    if ($origen === 'anulacion_cargo_admin') {
      return 'Anulación cargo';
    }
    if ($origen === 'reparto') {
      return 'Reparto';
    }
    if ($origen === 'venta_cajero') {
      return 'Venta';
    }
    if ($origen === 'nota_credito_cajero') {
      return 'Nota de crédito';
    }
    if ($origen === 'manual') {
      return 'Cargo manual';
    }
    if ($origen === 'cierre_ctacte') {
      return 'Cierre de saldo';
    }
    if ($origen === 'saldo_inicial') {
      return 'Saldo inicial';
    }
    return 'Cargo';
  }

  if ($haber > 0 && $debe <= 0) {
    if ($origen === 'cobro_admin' || $origen === 'cobro_cajero' || $origen === 'cobro_chofer') {
      return 'Cobro';
    }
    if ($origen === 'reparto_retorno_caja' || $origen === 'reparto_cancelacion') {
      return 'Cobro';
    }
    if ($origen === 'nota_credito_cajero' || $origen === 'reparto_devolucion') {
      return 'Nota de crédito';
    }
    if ($origen === 'manual') {
      return 'Pago / haber manual';
    }
    if ($origen === 'cierre_ctacte') {
      return 'Cierre de saldo';
    }
    if ($origen === 'saldo_inicial') {
      return 'Saldo inicial';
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
  $filtroCtaActiva = ctacteColumnaExiste('ventas_chofer', 'ctacte_registrada_at')
    ? 'AND ctacte_registrada_at IS NOT NULL'
    : "AND COALESCE(estado_entrega, 'pendiente') NOT IN ('cancelado', 'en_caja', 'devuelto')";
  $ventasReparto = consultar(['idCliente' => $idCliente], "SELECT idVentaConductor, numero_venta_balmanz, venta_id_balmanz, nota, $campoMontoReparto AS monto_ctacte, $campoFechaReparto AS fecha_ctacte
    FROM ventas_chofer
    WHERE id_cliente = :idCliente
      AND COALESCE(forma_cobro, '') = 'cuenta_corriente'
      AND COALESCE($campoMontoReparto, 0) > 0
      $filtroCtaActiva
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
  $tieneEstadoCobro = ctacteColumnaExiste('cobros_clientes', 'estado');
  $sqlCobrosAdmin = $tieneEstadoCobro
    ? "SELECT idCobro, monto, concepto, metodo_pago, fecha, COALESCE(estado,'activo') AS estado, motivo_anulacion
         FROM cobros_clientes
         WHERE idCliente = :idCliente
         ORDER BY fecha DESC
         LIMIT 500"
    : "SELECT idCobro, monto, concepto, metodo_pago, fecha, 'activo' AS estado, NULL AS motivo_anulacion
         FROM cobros_clientes
         WHERE idCliente = :idCliente
         ORDER BY fecha DESC
         LIMIT 500";
  $cobrosAdmin = consultar(['idCliente' => $idCliente], $sqlCobrosAdmin);

  foreach ($cobrosAdmin as $cobroAdmin) {
    $subCobro = 'Metodo: ' . trim((string)($cobroAdmin['metodo_pago'] ?? 'Efectivo'));
    if ((string)($cobroAdmin['estado'] ?? 'activo') === 'anulado') {
      $subCobro .= ' | ANULADO';
      $motivoAnula = trim((string)($cobroAdmin['motivo_anulacion'] ?? ''));
      if ($motivoAnula !== '') {
        $subCobro .= ': ' . $motivoAnula;
      }
    }
    ctacteRegistrarFuente($fuentesMovimiento, 'haber', (float)($cobroAdmin['monto'] ?? 0), (string)($cobroAdmin['fecha'] ?? ''), [
      'origen' => 'cobro_admin',
      'concepto' => trim((string)($cobroAdmin['concepto'] ?? '')) !== '' ? (string)$cobroAdmin['concepto'] : 'Cobro administrativo',
      'referencia' => 'COB-' . (int)($cobroAdmin['idCobro'] ?? 0),
      'subdetalle' => $subCobro,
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
  $esManual = (strtolower($origenMovimiento) === 'manual');
  if ($esManual) {
    $tipoBadge = 'badge-warning';
  } elseif ($debe > 0 && $haber <= 0) {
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
  $mov['esManual'] = $esManual;
  $mov['detalleMovimiento'] = $detalleMovimiento;
  $mov['detalleMovimientoSecundario'] = implode(' | ', $detalleSecundario);
  $movimientosProcesados[] = $mov;
}

$saldoActual = $totalHaber - $totalDebe;
$saldoDesdeMovimientos = round($totalDebe - $totalHaber, 2); // misma convención que clientes.saldoCtaCte (deuda > 0)
$saldoCampoCliente = round((float)($cliente['saldoCtaCte'] ?? 0), 2);
$saldoDesfasado = abs($saldoCampoCliente - $saldoDesdeMovimientos) > 0.009;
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
                    <h4>
                      <i class="fas fa-user"></i> <?=htmlspecialchars($cliente['nombre'])?>
                      <?php
                        $tipoCtaActual = ($cliente['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal';
                        if ($tipoCtaActual === 'reparto'):
                      ?>
                        <span class="badge badge-warning text-dark font-weight-normal" style="font-size:12px;vertical-align:middle;" title="Cuenta corriente de reparto (genera avisos y recordatorios diarios de deuda)">
                          <i class="fas fa-truck"></i> De Reparto
                        </span>
                      <?php else: ?>
                        <span class="badge badge-info font-weight-normal" style="font-size:12px;vertical-align:middle;" title="Cuenta corriente normal (sin avisos diarios de deuda)">
                          <i class="fas fa-user"></i> Normal
                        </span>
                      <?php endif; ?>
                    </h4>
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
              <p class="mb-0 mt-2">
                <small>
                  Calculado desde movimientos de cuenta corriente (no es el listado de caja / buzón).
                  Los cargos y pagos manuales solo aparecen acá.
                </small>
              </p>
            </div>
            <?php if ($saldoDesfasado) { ?>
            <div class="alert alert-warning">
              <h5><i class="icon fas fa-exclamation-triangle"></i> Desfase de saldo detectado</h5>
              <p class="mb-1">
                El campo <code>saldoCtaCte</code> del cliente
                (<strong>$<?=number_format($saldoCampoCliente, 2, '.', ',')?></strong>)
                no coincide con el saldo de los movimientos
                (<strong>$<?=number_format($saldoDesdeMovimientos, 2, '.', ',')?></strong>).
              </p>
              <p class="mb-2">
                Suele pasar si hubo un movimiento manual antiguo que no actualizó el campo del cliente.
                Usá el historial de abajo como referencia y sincronizá el saldo si corresponde.
              </p>
              <form method="POST" class="mt-2">
                <input type="hidden" name="action" value="sincronizar_saldo_cliente">
                <input type="hidden" name="nuevoSaldo" value="<?=number_format($saldoDesdeMovimientos, 2, '.', '')?>">
                <button type="submit" class="btn btn-dark btn-sm">
                  <i class="fas fa-sync-alt"></i> Sincronizar saldo del cliente a $<?=number_format($saldoDesdeMovimientos, 2, '.', ',')?>
                </button>
              </form>
            </div>
            <?php } ?>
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
                  <th><i class="fas fa-search"></i> Operación</th>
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
                    if (!empty($value['esManual'])) {
                      $rowClass = 'table-warning';
                    } elseif ($debe > 0) {
                      $rowClass = 'table-danger';
                    } elseif ($haber > 0) {
                      $rowClass = 'table-success';
                    }
                  ?>
                <tr class="<?=$rowClass?>">
                  <td><strong>#<?=$value['idMovimiento']?></strong></td>
                  <td data-order="<?=htmlspecialchars((string)$value['fecha'])?>"><?=date("d/m/Y H:i", strtotime($value["fecha"]))?></td>
                  <td>
                    <span class="badge <?=$value['tipoBadge']?>"><?=htmlspecialchars((string)$value['tipoMovimiento'])?></span>
                    <?php if (!empty($value['esManual'])) { ?>
                      <div><small class="text-dark font-weight-bold">Movimiento operador · se registra en caja admin (turno abierto)</small></div>
                    <?php } ?>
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
                  <td>
                    <button type="button"
                            class="btn btn-xs btn-outline-primary btn-ver-detalle-op"
                            data-id-movimiento="<?= (int)$value['idMovimiento'] ?>"
                            onclick="abrirDetalleOperacionCtaCte(<?= (int)$value['idMovimiento'] ?>); return false;"
                            title="Ver desglose de pagos y artículos">
                      <i class="fas fa-search"></i> Ver detalle
                    </button>
                    <?php if (!empty($value['referencia'])): ?>
                      <div><small class="text-muted"><?= htmlspecialchars((string)$value['referencia']) ?></small></div>
                    <?php endif; ?>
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
                    <th colspan="5" class="text-right">TOTALES:</th>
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

<!-- Modal Detalle de Operación / Desglose de Métodos de Pago -->
<div class="modal fade" id="modal-detalle-operacion" tabindex="-1" role="dialog" aria-labelledby="mdo-titulo" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="mdo-titulo"><i class="fas fa-file-invoice-dollar mr-1"></i> Detalle de Operación <span id="mdo-nro-operacion"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <!-- Spinner de carga -->
        <div id="mdo-loading" class="text-center py-4">
          <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
          <p class="mt-2 text-muted">Cargando desglose de la operación...</p>
        </div>

        <!-- Alerta de error si falla -->
        <div id="mdo-error" class="alert alert-danger d-none">
          <i class="fas fa-exclamation-triangle mr-1"></i> <span id="mdo-error-msg"></span>
        </div>

        <!-- Contenido principal -->
        <div id="mdo-contenido" class="d-none">
          <!-- Resumen superior -->
          <div class="card card-outline card-secondary mb-3">
            <div class="card-body py-2 px-3">
              <div class="row">
                <div class="col-md-4 mb-2 mb-md-0">
                  <div class="text-muted small">Cliente:</div>
                  <strong id="mdo-cliente-nombre" class="text-dark"></strong>
                  <div id="mdo-cliente-tel" class="text-muted small"></div>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                  <div class="text-muted small">Tipo & Operador:</div>
                  <span id="mdo-tipo-badge" class="badge badge-info"></span>
                  <span id="mdo-estado-badge" class="badge badge-secondary ml-1"></span>
                  <div id="mdo-operador" class="text-muted small"></div>
                  <div id="mdo-fecha" class="text-muted small"></div>
                </div>
                <div class="col-md-4 text-md-right">
                  <div class="text-muted small">Total Operación:</div>
                  <h4 id="mdo-monto-total" class="font-weight-bold mb-0 text-primary">$0,00</h4>
                  <div id="mdo-impacto-ctacte" class="small"></div>
                </div>
              </div>
              <div id="mdo-alerta-anulado" class="alert alert-warning py-1 px-2 mt-2 mb-0 d-none">
                <i class="fas fa-exclamation-circle mr-1"></i> <strong>Operación Anulada:</strong> <span id="mdo-motivo-anulado"></span>
              </div>
            </div>
          </div>

          <!-- Card de Reparto (si aplica) -->
          <div id="mdo-card-reparto" class="card card-outline card-warning mb-3 d-none">
            <div class="card-header py-2 bg-light">
              <h6 class="card-title mb-0 font-weight-bold text-dark"><i class="fas fa-truck mr-1"></i> Datos de Entrega y Reparto</h6>
            </div>
            <div class="card-body py-2 px-3 small">
              <div class="row">
                <div class="col-md-4">
                  <strong>Chofer:</strong> <span id="mdo-reparto-chofer">—</span><br>
                  <strong>Vehículo:</strong> <span id="mdo-reparto-vehiculo">—</span>
                </div>
                <div class="col-md-4">
                  <strong>Dirección:</strong> <span id="mdo-reparto-direccion">—</span><br>
                  <strong>Estado Entrega:</strong> <span id="mdo-reparto-estado" class="badge badge-secondary">—</span>
                </div>
                <div class="col-md-4">
                  <strong>Forma de Cobro:</strong> <span id="mdo-reparto-cobro">—</span><br>
                  <strong>Nota:</strong> <span id="mdo-reparto-nota">—</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Desglose de Métodos de Pago -->
          <div class="card card-outline card-success mb-3">
            <div class="card-header py-2 bg-light">
              <h6 class="card-title mb-0 font-weight-bold text-success"><i class="fas fa-money-check-alt mr-1"></i> Desglose de Métodos de Pago</h6>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th style="width: 25%;">Método de Pago</th>
                      <th class="text-right" style="width: 20%;">Monto</th>
                      <th style="width: 25%;">Comprobante / Referencia</th>
                      <th style="width: 30%;">Detalle / Observación</th>
                    </tr>
                  </thead>
                  <tbody id="mdo-tbody-pagos">
                    <tr><td colspan="4" class="text-center text-muted py-2">Sin métodos de pago registrados</td></tr>
                  </tbody>
                  <tfoot class="thead-light">
                    <tr>
                      <th class="text-right">Total Métodos de Pago:</th>
                      <th class="text-right font-weight-bold text-success" id="mdo-total-pagos">$0,00</th>
                      <th colspan="2"></th>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          </div>

          <!-- Card Subtransferencias (si aplica) -->
          <div id="mdo-card-subtransf" class="card card-outline card-info mb-3 d-none">
            <div class="card-header py-2 bg-light">
              <h6 class="card-title mb-0 font-weight-bold text-info"><i class="fas fa-receipt mr-1"></i> Detalle de Sub-Transferencias Bancarias</h6>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th class="text-right" style="width: 20%;">Monto</th>
                      <th style="width: 25%;">Nro. Comprobante</th>
                      <th style="width: 25%;">Banco Origen</th>
                      <th style="width: 30%;">Observación</th>
                    </tr>
                  </thead>
                  <tbody id="mdo-tbody-subtransf">
                    <tr><td colspan="4" class="text-center text-muted py-2">Sin subtransferencias</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Card Artículos / Productos (si aplica para venta) -->
          <div id="mdo-card-items" class="card card-outline card-primary mb-3 d-none">
            <div class="card-header py-2 bg-light">
              <h6 class="card-title mb-0 font-weight-bold text-primary"><i class="fas fa-boxes mr-1"></i> Artículos / Productos de la Operación</h6>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th style="width: 40%;">Producto</th>
                      <th style="width: 15%;">Código</th>
                      <th class="text-right" style="width: 15%;">Cantidad</th>
                      <th class="text-right" style="width: 15%;">Precio Unitario</th>
                      <th class="text-right" style="width: 15%;">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody id="mdo-tbody-items">
                    <tr><td colspan="5" class="text-center text-muted py-2">Sin artículos registrados</td></tr>
                  </tbody>
                  <tfoot class="thead-light">
                    <tr>
                      <th colspan="2" class="text-right">Totales:</th>
                      <th class="text-right font-weight-bold text-primary" id="mdo-items-cant-total">0</th>
                      <th></th>
                      <th class="text-right font-weight-bold text-success" id="mdo-items-monto-total">$0,00</th>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
      <div class="modal-footer d-flex justify-content-between">
        <div>
          <a id="mdo-btn-ir-venta" href="#" class="btn btn-outline-info d-none" target="_blank">
            <i class="fas fa-external-link-alt mr-1"></i> Ver venta en pantalla
          </a>
        </div>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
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
            url: 'plugins/datatables-i18n/es-AR.json'
        },
        columnDefs: [
            { orderable: false, targets: [4] }, // Operación botón
            { className: "text-right", targets: [5, 6, 7, 8] } // Alinear a la derecha columnas numericas
        ],
        footerCallback: function(row, data, start, end, display) {
            // Actualizar totales en el footer si es necesario
        }
    });

    function mdoEsc(valor) {
      return String(valor == null ? '' : valor)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function mdoFmtMoney(valor) {
      var numero = Number(valor || 0);
      return '$' + numero.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function mdoFmtCantidad(valor, unidad) {
      var numero = Number(valor || 0);
      var u = unidad ? (' ' + unidad) : '';
      return numero.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + u;
    }

    function mdoFmtFecha(valor) {
      if (!valor) return '—';
      var fecha = new Date(String(valor).replace(' ', 'T'));
      if (isNaN(fecha.getTime())) return mdoEsc(valor);
      return fecha.toLocaleString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    }

    window.abrirDetalleOperacionCtaCte = function(idMovimiento) {
      var movId = Number(idMovimiento || 0);
      if (!movId) return false;
      
      $('#modal-detalle-operacion').modal('show');
      $('#mdo-nro-operacion').text('#' + movId);
      $('#mdo-loading').removeClass('d-none');
      $('#mdo-error').addClass('d-none');
      $('#mdo-contenido').addClass('d-none');
      $('#mdo-btn-ir-venta').addClass('d-none');

      $.get('ajax_ctacte_operacion_detalle.php', { idMovimiento: movId }, function(res) {
        $('#mdo-loading').addClass('d-none');
        if (!res || !res.ok) {
          $('#mdo-error').removeClass('d-none');
          $('#mdo-error-msg').text((res && res.msg) ? res.msg : 'No se pudo cargar el detalle de la operación');
          return;
        }

        var op = res.operacion || {};
        var pagos = Array.isArray(res.pagos) ? res.pagos : [];
        var subs = Array.isArray(res.subtransferencias) ? res.subtransferencias : [];
        var items = Array.isArray(res.items) ? res.items : [];
        var totales = res.totales || {};
        var rep = res.reparto || null;

        // Resumen header
        $('#mdo-cliente-nombre').text(op.clienteNombre || ('Cliente #' + op.idCliente));
        $('#mdo-cliente-tel').text(op.clienteTelefono ? ('Tel: ' + op.clienteTelefono) : '');
        $('#mdo-fecha').text('Fecha: ' + mdoFmtFecha(op.fecha));
        $('#mdo-operador').text(op.usuario ? ('Operador: ' + op.usuario) : (op.origen ? ('Origen: ' + op.origen) : ''));
        
        // Tipo badge
        var tipoBadgeClass = 'badge-secondary';
        if (op.tipoCategoria === 'venta') tipoBadgeClass = 'badge-primary';
        else if (op.tipoCategoria === 'reparto') tipoBadgeClass = 'badge-warning';
        else if (op.tipoCategoria === 'cobro') tipoBadgeClass = 'badge-success';
        else if (op.tipoCategoria === 'devolucion') tipoBadgeClass = 'badge-info';
        $('#mdo-tipo-badge').removeClass().addClass('badge ' + tipoBadgeClass).text(op.tipoLabel || 'Movimiento');

        // Estado badge
        var est = String(op.estado || 'activo').toLowerCase();
        var estBadgeClass = (est === 'anulado' || est === 'cancelado') ? 'badge-danger' : 'badge-secondary';
        $('#mdo-estado-badge').removeClass().addClass('badge ' + estBadgeClass).text(est.toUpperCase());

        if (est === 'anulado' && op.motivoAnulacion) {
          $('#mdo-alerta-anulado').removeClass('d-none');
          $('#mdo-motivo-anulado').text(op.motivoAnulacion);
        } else {
          $('#mdo-alerta-anulado').addClass('d-none');
        }

        // Monto Total e Impacto
        $('#mdo-monto-total').text(mdoFmtMoney(op.montoTotalOperacion));
        var imp = Number(op.impacto || 0);
        var impTxt = (imp > 0 ? ('+' + mdoFmtMoney(imp) + ' a favor') : (imp < 0 ? ('-' + mdoFmtMoney(Math.abs(imp)) + ' cargo') : '$0,00'));
        var impColor = imp > 0 ? 'text-success font-weight-bold' : (imp < 0 ? 'text-danger font-weight-bold' : 'text-muted');
        $('#mdo-impacto-ctacte').html('Impacto en cta cte: <span class="' + impColor + '">' + impTxt + '</span>');

        // Reparto card
        if (rep) {
          $('#mdo-card-reparto').removeClass('d-none');
          $('#mdo-reparto-chofer').text(rep.chofer || '—');
          $('#mdo-reparto-vehiculo').text(rep.vehiculo || '—');
          $('#mdo-reparto-direccion').text(rep.direccionEntrega || '—');
          $('#mdo-reparto-estado').text((rep.estadoEntrega || '—').toUpperCase());
          $('#mdo-reparto-cobro').text(rep.formaCobro || '—');
          $('#mdo-reparto-nota').text(rep.nota || '—');
        } else {
          $('#mdo-card-reparto').addClass('d-none');
        }

        // Tabla Pagos
        if (pagos.length) {
          var htmlPagos = '';
          pagos.forEach(function(p) {
            var colorBadge = p.color || '#6c757d';
            var metodoBadge = '<span class="badge" style="background-color:' + mdoEsc(colorBadge) + ';color:#fff;font-size:12px;">' + mdoEsc(p.metodo) + '</span>';
            htmlPagos += '<tr>'
              + '<td>' + metodoBadge + '</td>'
              + '<td class="text-right font-weight-bold">' + mdoFmtMoney(p.monto) + '</td>'
              + '<td>' + (p.referencia ? ('<code>' + mdoEsc(p.referencia) + '</code>') : '<span class="text-muted">—</span>') + '</td>'
              + '<td>' + (p.detalle ? mdoEsc(p.detalle) : '<span class="text-muted">—</span>') + '</td>'
              + '</tr>';
          });
          $('#mdo-tbody-pagos').html(htmlPagos);
        } else {
          $('#mdo-tbody-pagos').html('<tr><td colspan="4" class="text-center text-muted py-2">Sin métodos de pago registrados</td></tr>');
        }
        $('#mdo-total-pagos').text(mdoFmtMoney(totales.totalPagos || 0));

        // Tabla Subtransferencias
        if (subs.length) {
          $('#mdo-card-subtransf').removeClass('d-none');
          var htmlSubs = '';
          subs.forEach(function(s) {
            htmlSubs += '<tr>'
              + '<td class="text-right font-weight-bold text-info">' + mdoFmtMoney(s.monto) + '</td>'
              + '<td><code>' + mdoEsc(s.nroComprobante) + '</code></td>'
              + '<td><strong>' + mdoEsc(s.banco) + '</strong></td>'
              + '<td>' + (s.observacion ? mdoEsc(s.observacion) : '<span class="text-muted">—</span>') + '</td>'
              + '</tr>';
          });
          $('#mdo-tbody-subtransf').html(htmlSubs);
        } else {
          $('#mdo-card-subtransf').addClass('d-none');
        }

        // Tabla Items / Productos
        if (items.length) {
          $('#mdo-card-items').removeClass('d-none');
          var htmlItems = '';
          items.forEach(function(it) {
            htmlItems += '<tr>'
              + '<td><strong>' + mdoEsc(it.producto) + '</strong></td>'
              + '<td>' + (it.codigo && it.codigo !== '—' ? ('<code>' + mdoEsc(it.codigo) + '</code>') : '<span class="text-muted">—</span>') + '</td>'
              + '<td class="text-right font-weight-bold text-primary">' + mdoFmtCantidad(it.cantidad, it.unidad) + '</td>'
              + '<td class="text-right">' + mdoFmtMoney(it.precio) + '</td>'
              + '<td class="text-right font-weight-bold text-success">' + mdoFmtMoney(it.subtotal) + '</td>'
              + '</tr>';
          });
          $('#mdo-tbody-items').html(htmlItems);
          $('#mdo-items-cant-total').text(mdoFmtCantidad(totales.cantidadTotalProd || 0));
          $('#mdo-items-monto-total').text(mdoFmtMoney(totales.totalProdMonto || 0));
        } else {
          $('#mdo-card-items').addClass('d-none');
        }

        // Botón Ver venta en pantalla
        if (op.numeroVenta) {
          $('#mdo-btn-ir-venta').attr('href', 'venta?idVenta=' + Number(op.numeroVenta)).removeClass('d-none');
        } else {
          $('#mdo-btn-ir-venta').addClass('d-none');
        }

        $('#mdo-contenido').removeClass('d-none');
      }, 'json').fail(function(xhr) {
        $('#mdo-loading').addClass('d-none');
        $('#mdo-error').removeClass('d-none');
        var msg = 'Error de conexión al cargar detalle';
        if (xhr && xhr.responseJSON && xhr.responseJSON.msg) msg = xhr.responseJSON.msg;
        $('#mdo-error-msg').text(msg);
      });

      return false;
    };
});
</script>