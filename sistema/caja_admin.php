<?php
include('includes.php');

$rolActual     = (int)($_SESSION['login']['rol'] ?? 0);
$idAdmin       = (int)($_SESSION['login']['idUsuario'] ?? 0);
$nombreAdmin   = trim((string)($_SESSION['login']['nombre'] ?? 'Admin'));

if ($rolActual === 5) {
    alertar('Esta sección es solo para el rol Administrativo', 'warning');
    redireccionarLento('cajero');
    exit();
}

$msgOk  = '';
$msgErr = '';

function fmtA($v) { return '$' . number_format((float)$v, 2, ',', '.'); }

function labelTipoMovimientoCajaAdmin($tipo) {
  $tipo = trim((string)$tipo);
  if ($tipo === 'tirada_buzon') {
    return 'Tirada buzón';
  }
  if ($tipo === 'ingreso') {
    return 'Ingreso';
  }
  if ($tipo === 'egreso') {
    return 'Egreso';
  }
  return ucfirst($tipo !== '' ? $tipo : 'Movimiento');
}

// ─── Asegurar estructura de tablas ────────────────────────────────────────────
try {
  asegurarColumnasDetalleCtaCte();

    // tabla de pagos a proveedores
    $pdo->exec("CREATE TABLE IF NOT EXISTS pagos_proveedores (
        idPago         INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        monto          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        metodo_pago    VARCHAR(100) DEFAULT 'Efectivo',
        id_usuario     INT(11) DEFAULT NULL,
        nombre_usuario VARCHAR(150) DEFAULT NULL,
        id_turno_admin INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idPago),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_turno_admin (id_turno_admin),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // columna id_turno_admin si no existe
    if (!$pdo->query("SHOW COLUMNS FROM pagos_proveedores LIKE 'id_turno_admin'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE pagos_proveedores ADD COLUMN id_turno_admin INT(11) DEFAULT NULL AFTER nombre_usuario");
    }

    // columna total_pagos en balmanz_caja_turnos
    $colsTurnos = $pdo->query("SHOW COLUMNS FROM balmanz_caja_turnos")->fetchAll();
    $mapT = array_column($colsTurnos, 'Field');
    if (!in_array('tipo_turno', $mapT)) {
        $pdo->exec("ALTER TABLE balmanz_caja_turnos ADD COLUMN tipo_turno VARCHAR(20) NOT NULL DEFAULT 'cajero' AFTER estado");
    }
    if (!in_array('total_pagos_proveedores', $mapT)) {
        $pdo->exec("ALTER TABLE balmanz_caja_turnos ADD COLUMN total_pagos_proveedores DECIMAL(14,2) NOT NULL DEFAULT 0.00");
    }
    if (!in_array('total_cobros_clientes', $mapT)) {
        $pdo->exec("ALTER TABLE balmanz_caja_turnos ADD COLUMN total_cobros_clientes DECIMAL(14,2) NOT NULL DEFAULT 0.00");
    }

    // tabla cobros a clientes
    $pdo->exec("CREATE TABLE IF NOT EXISTS cobros_clientes (
        idCobro        INT(11) NOT NULL AUTO_INCREMENT,
        idCliente      INT(11) NOT NULL,
        monto          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        metodo_pago    VARCHAR(100) DEFAULT 'Efectivo',
        id_usuario     INT(11) DEFAULT NULL,
        nombre_usuario VARCHAR(150) DEFAULT NULL,
        id_turno_admin INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idCobro),
        INDEX idx_cliente (idCliente),
        INDEX idx_turno_admin (id_turno_admin),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // columnas de ctaCte en proveedores si faltan
    foreach (['ctaCte TINYINT(1) NOT NULL DEFAULT 0', 'saldoCtaCte DECIMAL(14,2) NOT NULL DEFAULT 0.00'] as $colDef) {
        $col = explode(' ', $colDef)[0];
        if (!$pdo->query("SHOW COLUMNS FROM proveedores LIKE '$col'")->fetchColumn()) {
            $pdo->exec("ALTER TABLE proveedores ADD COLUMN $colDef");
        }
    }
    // tabla ctacte_proveedores si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS ctacte_proveedores (
        idMovimiento INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor  INT(11) NOT NULL,
        debe         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        haber        DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto     VARCHAR(500) DEFAULT NULL,
        id_lote      INT(11) DEFAULT NULL,
        id_usuario   INT(11) DEFAULT NULL,
        fecha        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // columna id_turno_admin_control en balmanz_movimientos_caja si no existe
    $colsMov = $pdo->query("SHOW COLUMNS FROM balmanz_movimientos_caja")->fetchAll();
    $mapM = array_column($colsMov, 'Field');
    if (!in_array('id_turno_admin_control', $mapM)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_turno_admin_control INT DEFAULT NULL AFTER id_admin_control");
    }

} catch (Exception $e) {
    $msgErr = 'Error de estructura BD: ' . htmlspecialchars($e->getMessage());
}

// ─── POST: acciones ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $msgErr === '') {
    $accion = trim((string)($_POST['accion'] ?? ''));

    // ── Abrir turno ──
    if ($accion === 'abrir_turno') {
        $stChk = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' LIMIT 1");
        $stChk->execute([':id' => $idAdmin]);
        if ($stChk->fetch()) {
            $msgErr = 'Ya tenés un turno abierto.';
        } else {
            $obs = trim((string)($_POST['obs_apertura'] ?? ''));
            $pdo->prepare("INSERT INTO balmanz_caja_turnos (estado, tipo_turno, id_cajero, nombre_cajero, codigo_vendedor, fondo_inicial, observaciones_apertura)
                           VALUES ('abierto','admin_buzon',:id,:nombre,'ADMIN',:fondo,:obs)")
                ->execute([':id' => $idAdmin, ':nombre' => $nombreAdmin ?: "Admin #$idAdmin", ':fondo' => 0, ':obs' => $obs]);
            $msgOk = 'Caja abierta.';
        }
    }

    // ── Cerrar turno ──
    if ($accion === 'cerrar_turno') {
        $idTurno = (int)($_POST['id_turno'] ?? 0);
        $stChk = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja=:t AND estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' LIMIT 1");
        $stChk->execute([':t' => $idTurno, ':id' => $idAdmin]);
        if (!$stChk->fetch()) {
            $msgErr = 'Turno no encontrado o ya cerrado.';
        } else {
            // Total tiradas aprobadas en el turno
            $stTir = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_admin_control=:t AND estado='confirmado' AND tipo='tirada_buzon'");
            $stTir->execute([':t' => $idTurno]);
            $totalTiradas = round((float)($stTir->fetch()['total'] ?? 0), 2);

            // Total pagos a proveedores en el turno
            $stPag = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_proveedores WHERE id_turno_admin=:t");
            $stPag->execute([':t' => $idTurno]);
            $totalPagos = round((float)($stPag->fetch()['total'] ?? 0), 2);

            // Total cobros a clientes en el turno
            $stCob = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM cobros_clientes WHERE id_turno_admin=:t");
            $stCob->execute([':t' => $idTurno]);
            $totalCobros = round((float)($stCob->fetch()['total'] ?? 0), 2);

            // Totales de movimientos manuales del admin en el turno
            $stIng = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='ingreso'");
            $stIng->execute([':t' => $idTurno]);
            $totalIngresos = round((float)($stIng->fetch()['total'] ?? 0), 2);

            $stEgr = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='egreso'");
            $stEgr->execute([':t' => $idTurno]);
            $totalEgresos = round((float)($stEgr->fetch()['total'] ?? 0), 2);

            $efectivoSistema = round($totalTiradas + $totalCobros + $totalIngresos - $totalPagos - $totalEgresos, 2);

            $efectivoContado = isset($_POST['efectivo_contado']) && $_POST['efectivo_contado'] !== ''
              ? round((float)$_POST['efectivo_contado'], 2) : $efectivoSistema;
            $diferencia = round($efectivoContado - $efectivoSistema, 2);
            $obsCierre  = trim((string)($_POST['obs_cierre'] ?? ''));

            $pdo->prepare("UPDATE balmanz_caja_turnos SET
                estado='cerrado', closed_at=NOW(),
                efectivo_sistema=:efSis, efectivo_contado=:efCont,
                diferencia_efectivo=:dif, observaciones_cierre=:obs,
                total_pagos_proveedores=:tPag, total_cobros_clientes=:tCob
                WHERE id_turno_caja=:t AND estado='abierto'")
                ->execute([
                  ':efSis' => $efectivoSistema, ':efCont' => $efectivoContado,
                    ':dif' => $diferencia, ':obs' => $obsCierre,
                    ':tPag' => $totalPagos, ':tCob' => $totalCobros, ':t' => $idTurno,
                ]);
            $msgOk = 'Caja cerrada.';
        }
    }

    // ── Aprobar tirada ──
    if ($accion === 'aprobar_mov') {
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $obs   = trim((string)($_POST['obs_control'] ?? ''));
      $tipoMov = trim((string)($_POST['tipo_movimiento'] ?? ''));
        $stTA  = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $ta = $stTA->fetch();
        if (!$ta) {
        $msgErr = 'Abrí la caja antes de aprobar movimientos pendientes.';
        } elseif ($idMov <= 0) {
            $msgErr = 'Movimiento inválido.';
      } elseif (!in_array($tipoMov, ['tirada_buzon', 'ingreso', 'egreso'], true)) {
        $msgErr = 'Tipo de movimiento inválido.';
        } else {
            $idTA = (int)$ta['id_turno_caja'];
        $st = $pdo->prepare("UPDATE balmanz_movimientos_caja SET estado='confirmado', id_admin_control=:idA, id_turno_admin_control=:idTA, observacion_control=:obs, controlado_at=NOW() WHERE id_movimiento=:idM AND estado='pendiente' AND tipo=:tipo");
        $st->execute([':idA' => $idAdmin, ':idTA' => $idTA, ':obs' => $obs, ':idM' => $idMov, ':tipo' => $tipoMov]);
        $msgOk = $st->rowCount() > 0 ? (labelTipoMovimientoCajaAdmin($tipoMov) . ' aprobado.') : 'No se pudo aprobar (ya controlado).';
        }
    }

    // ── Rechazar tirada ──
    if ($accion === 'rechazar_mov') {
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $obs   = trim((string)($_POST['obs_control'] ?? ''));
      $tipoMov = trim((string)($_POST['tipo_movimiento'] ?? ''));
        if ($idMov <= 0 || $obs === '') {
            $msgErr = 'Para rechazar, completá la observación.';
      } elseif (!in_array($tipoMov, ['tirada_buzon', 'ingreso', 'egreso'], true)) {
        $msgErr = 'Tipo de movimiento inválido.';
        } else {
        $st = $pdo->prepare("UPDATE balmanz_movimientos_caja SET estado='rechazado', id_admin_control=:idA, id_turno_admin_control=NULL, observacion_control=:obs, controlado_at=NOW() WHERE id_movimiento=:idM AND estado='pendiente' AND tipo=:tipo");
        $st->execute([':idA' => $idAdmin, ':obs' => $obs, ':idM' => $idMov, ':tipo' => $tipoMov]);
        $msgOk = $st->rowCount() > 0 ? (labelTipoMovimientoCajaAdmin($tipoMov) . ' rechazado.') : 'No se pudo rechazar.';
        }
    }

    // ── Registrar pago a proveedor ──
    if ($accion === 'registrar_pago') {
        $idProv  = (int)($_POST['idProveedor'] ?? 0);
        $monto   = round((float)str_replace(',', '.', $_POST['monto'] ?? '0'), 2);
        $concepto = trim((string)($_POST['concepto'] ?? ''));
        $metodo   = trim((string)($_POST['metodo_pago'] ?? 'Efectivo'));
        $metodo   = in_array($metodo, ['Efectivo','Transferencia','Cheque','Otro'], true) ? $metodo : 'Efectivo';

        // Obtener turno abierto (puede pagarse sin turno si no hay uno abierto, pero el turno lo agrupa)
        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : null;

        if ($idProv <= 0) {
            $msgErr = 'Seleccioná un proveedor.';
        } elseif ($monto <= 0) {
            $msgErr = 'El monto debe ser mayor a cero.';
        } elseif (!$idTurnoActual) {
            $msgErr = 'Abrí la caja antes de registrar pagos.';
        } else {
            if ($concepto === '') { $concepto = 'Pago a proveedor'; }
            try {
                $pdo->prepare("INSERT INTO pagos_proveedores (idProveedor, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin) VALUES (:p,:m,:c,:met,:u,:n,:t)")
                    ->execute([':p' => $idProv, ':m' => $monto, ':c' => $concepto, ':met' => $metodo, ':u' => $idAdmin, ':n' => $nombreAdmin, ':t' => $idTurnoActual]);

                $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES (:p,0,:h,:c,:u)")
                    ->execute([':p' => $idProv, ':h' => $monto, ':c' => $concepto . ' [' . $metodo . ']', ':u' => $idAdmin]);

                $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :m, 2) WHERE idProveedor = :p")
                    ->execute([':m' => $monto, ':p' => $idProv]);

                $msgOk = 'Pago registrado.';
            } catch (Exception $e) {
                $msgErr = 'Error al registrar pago: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    // ── Registrar cobro a cliente ──
    if ($accion === 'registrar_cobro') {
        $idCli   = (int)($_POST['idCliente'] ?? 0);
        $monto   = round((float)str_replace(',', '.', $_POST['monto_cobro'] ?? '0'), 2);
        $concepto = trim((string)($_POST['concepto_cobro'] ?? ''));
        $metodo   = trim((string)($_POST['metodo_cobro'] ?? 'Efectivo'));
        $metodo   = in_array($metodo, ['Efectivo','Transferencia','Cheque','QR','Otro'], true) ? $metodo : 'Efectivo';

        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : null;

        if ($idCli <= 0) {
            $msgErr = 'Seleccioná un cliente.';
        } elseif ($monto <= 0) {
            $msgErr = 'El monto debe ser mayor a cero.';
        } elseif (!$idTurnoActual) {
            $msgErr = 'Abrí la caja antes de registrar cobros.';
        } else {
            if ($concepto === '') { $concepto = 'Cobro a cliente'; }
            try {
                $pdo->prepare("INSERT INTO cobros_clientes (idCliente, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin) VALUES (:c,:m,:conc,:met,:u,:n,:t)")
                    ->execute([':c' => $idCli, ':m' => $monto, ':conc' => $concepto, ':met' => $metodo, ':u' => $idAdmin, ':n' => $nombreAdmin, ':t' => $idTurnoActual]);

              $idCobro = (int)$pdo->lastInsertId();
              $conceptoCta = $concepto . ' [' . $metodo . ']';
              $referenciaCta = 'COB-' . $idCobro;

                // Registrar en ctaCte: haber = cobro (el cliente paga su deuda)
              $pdo->prepare("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia) VALUES (:c, 0, :h, NOW(), :concepto, :origen, :referencia)")
                ->execute([':c' => $idCli, ':h' => $monto, ':concepto' => $conceptoCta, ':origen' => 'cobro_admin', ':referencia' => $referenciaCta]);

                // Actualizar saldo del cliente (reducir deuda)
                $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :m, 2) WHERE idCliente = :c")
                    ->execute([':m' => $monto, ':c' => $idCli]);

                $msgOk = 'Cobro registrado.';
            } catch (Exception $e) {
                $msgErr = 'Error al registrar cobro: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

      // ── Registrar movimiento manual (ingreso/egreso) ──
      if ($accion === 'registrar_movimiento') {
        $tipoMov   = trim((string)($_POST['tipo_mov'] ?? ''));
        $montoMov  = round((float)str_replace(',', '.', $_POST['monto_mov'] ?? '0'), 2);
        $concepto  = trim((string)($_POST['concepto_mov'] ?? ''));
        $metodo    = trim((string)($_POST['metodo_mov'] ?? 'Efectivo'));
        $metodo    = in_array($metodo, ['Efectivo','Transferencia','Cheque','QR','Otro'], true) ? $metodo : 'Efectivo';

        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : 0;

        if (!in_array($tipoMov, ['ingreso', 'egreso'], true)) {
          $msgErr = 'Tipo de movimiento inválido.';
        } elseif ($montoMov <= 0) {
          $msgErr = 'El monto del movimiento debe ser mayor a cero.';
        } elseif ($idTurnoActual <= 0) {
          $msgErr = 'Abrí la caja antes de registrar movimientos.';
        } else {
          if ($concepto === '') {
            $concepto = $tipoMov === 'ingreso' ? 'Ingreso manual administrativo' : 'Egreso manual administrativo';
          }

          try {
            $idMetodoPago = null;
            $stMetodo = $pdo->prepare("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE activo=1 AND (LOWER(nombre)=LOWER(:m) OR LOWER(codigo)=LOWER(:m)) LIMIT 1");
            $stMetodo->execute([':m' => $metodo]);
            $rowMetodo = $stMetodo->fetch();
            if ($rowMetodo) {
              $idMetodoPago = (int)$rowMetodo['id_metodo_pago'];
            }

            $ref = 'Caja admin - ' . $metodo;
            $desc = $concepto . ' [' . $metodo . ']';

            $pdo->prepare("INSERT INTO balmanz_movimientos_caja
                (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, estado, id_admin_control, id_turno_admin_control, observacion_control, controlado_at)
                VALUES
                (:t,:c,:tipo,:met,:m,:ref,:des,'confirmado',:admin,:ta,'Registrado por caja administrativa',NOW())")
              ->execute([
                ':t' => $idTurnoActual,
                ':c' => $idAdmin,
                ':tipo' => $tipoMov,
                ':met' => $idMetodoPago,
                ':m' => $montoMov,
                ':ref' => $ref,
                ':des' => $desc,
                ':admin' => $idAdmin,
                ':ta' => $idTurnoActual,
              ]);

            $msgOk = 'Movimiento registrado.';
          } catch (Exception $e) {
            $msgErr = 'Error al registrar movimiento: ' . htmlspecialchars($e->getMessage());
          }
        }
      }
}

// ─── Cargar datos ─────────────────────────────────────────────────────────────
$turno = null;
$totTiradas    = ['cantidad' => 0, 'total' => 0.0];
$totPagos      = ['cantidad' => 0, 'total' => 0.0];
$totCobros     = ['cantidad' => 0, 'total' => 0.0];
$totMovIngresos = ['cantidad' => 0, 'total' => 0.0];
$totMovEgresos  = ['cantidad' => 0, 'total' => 0.0];
$movPendientes  = [];
$pagosDelTurno  = [];
$cobrosDelTurno = [];
$movimientosTurno = [];
$proveedores    = [];
$clientes       = [];

try {
    $stT = $pdo->prepare("SELECT * FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
    $stT->execute([':id' => $idAdmin]);
    $turno = $stT->fetch() ?: null;

    if ($turno) {
        $idTA = (int)$turno['id_turno_caja'];

        $r = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM balmanz_movimientos_caja WHERE id_turno_admin_control=:id AND estado='confirmado' AND tipo='tirada_buzon'");
        $r->execute([':id' => $idTA]);
        $rx = $r->fetch();
        $totTiradas = ['cantidad' => (int)$rx['c'], 'total' => (float)$rx['t']];

        $r2 = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM pagos_proveedores WHERE id_turno_admin=:id");
        $r2->execute([':id' => $idTA]);
        $rx2 = $r2->fetch();
        $totPagos = ['cantidad' => (int)$rx2['c'], 'total' => (float)$rx2['t']];

        $r3 = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM cobros_clientes WHERE id_turno_admin=:id");
        $r3->execute([':id' => $idTA]);
        $rx3 = $r3->fetch();
        $totCobros = ['cantidad' => (int)$rx3['c'], 'total' => (float)$rx3['t']];

        $rIng = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t
                   FROM balmanz_movimientos_caja
                   WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='ingreso'");
        $rIng->execute([':id' => $idTA]);
        $rxIng = $rIng->fetch();
        $totMovIngresos = ['cantidad' => (int)$rxIng['c'], 'total' => (float)$rxIng['t']];

        $rEgr = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t
                   FROM balmanz_movimientos_caja
                   WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='egreso'");
        $rEgr->execute([':id' => $idTA]);
        $rxEgr = $rEgr->fetch();
        $totMovEgresos = ['cantidad' => (int)$rxEgr['c'], 'total' => (float)$rxEgr['t']];

        $stMovTurno = $pdo->prepare("SELECT id_movimiento, tipo, monto, referencia, descripcion, created_at
                    FROM balmanz_movimientos_caja
                    WHERE id_turno_caja=:id AND estado='confirmado' AND tipo IN ('ingreso','egreso')
                    ORDER BY created_at DESC, id_movimiento DESC");
        $stMovTurno->execute([':id' => $idTA]);
        $movimientosTurno = $stMovTurno->fetchAll();

        $stPagT = $pdo->prepare("SELECT pp.idPago, pp.monto, pp.concepto, pp.metodo_pago, pp.nombre_usuario, pp.fecha, p.nombre AS nombre_proveedor
                                  FROM pagos_proveedores pp LEFT JOIN proveedores p ON p.idProveedor = pp.idProveedor
                                  WHERE pp.id_turno_admin=:id ORDER BY pp.fecha DESC");
        $stPagT->execute([':id' => $idTA]);
        $pagosDelTurno = $stPagT->fetchAll();

        $stCobT = $pdo->prepare("SELECT cc.idCobro, cc.monto, cc.concepto, cc.metodo_pago, cc.nombre_usuario, cc.fecha, c.nombre AS nombre_cliente
                                  FROM cobros_clientes cc LEFT JOIN clientes c ON c.idCliente = cc.idCliente
                                  WHERE cc.id_turno_admin=:id ORDER BY cc.fecha DESC");
        $stCobT->execute([':id' => $idTA]);
        $cobrosDelTurno = $stCobT->fetchAll();
    }

        $stPend = $pdo->query("SELECT m.id_movimiento, m.id_turno_caja, m.tipo, m.numero_sobre, m.monto, m.referencia, m.descripcion, m.created_at,
              COALESCE(t.nombre_cajero,'Cajero') AS nombre_cajero,
              COALESCE(mp.nombre, 'Sin método') AS metodo_nombre
                            FROM balmanz_movimientos_caja m
                            LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
            LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
            WHERE m.estado='pendiente' AND m.tipo IN ('tirada_buzon','ingreso','egreso')
                            ORDER BY m.created_at DESC LIMIT 250");
    $movPendientes = $stPend ? $stPend->fetchAll() : [];

    $stProv = $pdo->query("SELECT idProveedor, nombre, COALESCE(saldoCtaCte,0) AS saldo FROM proveedores WHERE activo=1 ORDER BY nombre ASC");
    $proveedores = $stProv ? $stProv->fetchAll() : [];

    $stCli = $pdo->query("SELECT idCliente, nombre, COALESCE(saldoCtaCte,0) AS saldo FROM clientes WHERE ctaCte=1 AND idCliente > 1 ORDER BY nombre ASC");
    $clientes = $stCli ? $stCli->fetchAll() : [];

} catch (Exception $e) {
    $msgErr = $msgErr ?: htmlspecialchars($e->getMessage());
}

$saldoNeto = $totTiradas['total'] + $totCobros['total'] + $totMovIngresos['total'] - $totPagos['total'] - $totMovEgresos['total'];
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-briefcase"></i> Caja Administrativo</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Caja Administrativo</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if ($msgOk): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msgOk) ?>
        </div>
      <?php endif; ?>
      <?php if ($msgErr): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-exclamation-circle"></i> <?= $msgErr ?>
        </div>
      <?php endif; ?>

      <!-- ── ESTADO DE CAJA ── -->
      <?php if ($turno): ?>
        <?php $idTA = (int)$turno['id_turno_caja']; ?>

        <!-- Totales del turno -->
        <div class="row mb-3">
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-primary">
              <span class="info-box-icon"><i class="fas fa-lock-open"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Caja abierta</span>
                <span class="info-box-number">#<?= $idTA ?></span>
                <span class="progress-description"><?= date('d/m H:i', strtotime($turno['opened_at'])) ?></span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-success">
              <span class="info-box-icon"><i class="fas fa-envelope-open-text"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Tiradas aprobadas</span>
                <span class="info-box-number"><?= fmtA($totTiradas['total']) ?></span>
                <span class="progress-description"><?= $totTiradas['cantidad'] ?> sobres</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-danger">
              <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Pagos proveedores</span>
                <span class="info-box-number"><?= fmtA($totPagos['total']) ?></span>
                <span class="progress-description"><?= $totPagos['cantidad'] ?> pagos</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-indigo">
              <span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Cobros clientes</span>
                <span class="info-box-number"><?= fmtA($totCobros['total']) ?></span>
                <span class="progress-description"><?= $totCobros['cantidad'] ?> cobros</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-info">
              <span class="info-box-icon"><i class="fas fa-plus-circle"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Ingresos manuales</span>
                <span class="info-box-number"><?= fmtA($totMovIngresos['total']) ?></span>
                <span class="progress-description"><?= $totMovIngresos['cantidad'] ?> movimientos</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box bg-warning">
              <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Egresos manuales</span>
                <span class="info-box-number"><?= fmtA($totMovEgresos['total']) ?></span>
                <span class="progress-description"><?= $totMovEgresos['cantidad'] ?> movimientos</span>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="info-box <?= $saldoNeto >= 0 ? 'bg-teal' : 'bg-warning' ?>">
              <span class="info-box-icon"><i class="fas fa-balance-scale"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Saldo neto</span>
                <span class="info-box-number"><?= fmtA($saldoNeto) ?></span>
                <span class="progress-description">Tiradas + Cobros + Ingresos − Pagos − Egresos</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabs -->
        <div class="card card-outline card-primary">
          <div class="card-header p-0 pt-1">
            <ul class="nav nav-tabs" id="tabsCajaAdmin" role="tablist">
              <li class="nav-item">
                <a class="nav-link active" id="tab-buzon-tab" data-toggle="pill" href="#tab-buzon" role="tab">
                  <i class="fas fa-tasks text-danger"></i> Pendientes
                  <?php if (count($movPendientes) > 0): ?>
                    <span class="badge badge-danger"><?= count($movPendientes) ?></span>
                  <?php endif; ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tab-pagos-tab" data-toggle="pill" href="#tab-pagos" role="tab">
                  <i class="fas fa-money-bill-wave text-success"></i> Pagos a Proveedores
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tab-cobros-tab" data-toggle="pill" href="#tab-cobros" role="tab">
                  <i class="fas fa-hand-holding-usd text-indigo"></i> Cobros a Clientes
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tab-movimientos-tab" data-toggle="pill" href="#tab-movimientos" role="tab">
                  <i class="fas fa-exchange-alt text-info"></i> Ingresos / Egresos
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tab-cierre-tab" data-toggle="pill" href="#tab-cierre" role="tab">
                  <i class="fas fa-lock text-secondary"></i> Cerrar Caja
                </a>
              </li>
            </ul>
          </div>
          <div class="card-body">
            <div class="tab-content" id="tabsCajaAdminContent">

              <!-- ── TAB PENDIENTES ── -->
              <div class="tab-pane fade show active" id="tab-buzon" role="tabpanel">
                <?php if (empty($movPendientes)): ?>
                  <div class="text-center text-muted py-4"><i class="fas fa-check-circle fa-2x text-success"></i><br>Sin movimientos pendientes.</div>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-sm table-hover">
                      <thead class="thead-light">
                        <tr><th>Fecha</th><th>Tipo</th><th>Cajero</th><th>Turno</th><th>Ref.</th><th class="text-right">Monto</th><th>Descripción</th><th>Control</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($movPendientes as $m): ?>
                          <?php
                            $tipoPend = trim((string)($m['tipo'] ?? ''));
                            $badgeTipo = $tipoPend === 'ingreso' ? 'badge-success' : ($tipoPend === 'egreso' ? 'badge-danger' : 'badge-info');
                            $referenciaPend = $tipoPend === 'tirada_buzon'
                              ? ((int)($m['numero_sobre'] ?? 0) > 0 ? '#' . (int)$m['numero_sobre'] : '—')
                              : trim((string)($m['referencia'] ?? ''));
                            if ($referenciaPend === '') {
                              $referenciaPend = trim((string)($m['metodo_nombre'] ?? '—'));
                            }
                          ?>
                          <tr>
                            <td class="text-nowrap"><?= date('d/m H:i', strtotime($m['created_at'])) ?></td>
                            <td><span class="badge <?= $badgeTipo ?>"><?= htmlspecialchars(labelTipoMovimientoCajaAdmin($tipoPend)) ?></span></td>
                            <td><?= htmlspecialchars((string)($m['nombre_cajero'] ?? '-')) ?></td>
                            <td>#<?= (int)$m['id_turno_caja'] ?></td>
                            <td><?= htmlspecialchars($referenciaPend) ?></td>
                            <td class="text-right font-weight-bold"><?= fmtA($m['monto']) ?></td>
                            <td class="text-muted small"><?= htmlspecialchars((string)($m['descripcion'] ?? $m['referencia'] ?? '—')) ?></td>
                            <td style="min-width:220px;">
                              <form method="post" class="mb-1 d-flex" style="gap:4px;">
                                <input type="hidden" name="accion" value="aprobar_mov">
                                <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                                <input type="hidden" name="tipo_movimiento" value="<?= htmlspecialchars($tipoPend) ?>">
                                <input type="text" name="obs_control" class="form-control form-control-sm" placeholder="Obs. (opcional)" style="flex:1;">
                                <button type="submit" class="btn btn-success btn-sm text-nowrap"><i class="fas fa-check"></i> OK</button>
                              </form>
                              <form method="post" class="d-flex" style="gap:4px;">
                                <input type="hidden" name="accion" value="rechazar_mov">
                                <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                                <input type="hidden" name="tipo_movimiento" value="<?= htmlspecialchars($tipoPend) ?>">
                                <input type="text" name="obs_control" class="form-control form-control-sm" placeholder="Motivo (obligatorio)" style="flex:1;">
                                <button type="submit" class="btn btn-danger btn-sm text-nowrap"><i class="fas fa-times"></i> X</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>

              <!-- ── TAB PAGOS ── -->
              <div class="tab-pane fade" id="tab-pagos" role="tabpanel">
                <div class="row">
                  <!-- Formulario -->
                  <div class="col-lg-5">
                    <form method="POST" id="formPago">
                      <input type="hidden" name="accion" value="registrar_pago">
                      <div class="form-group">
                        <label><i class="fas fa-truck"></i> Proveedor <span class="text-danger">*</span></label>
                        <select name="idProveedor" id="idProveedor" class="form-control select2" required style="width:100%;">
                          <option value="">— Seleccioná —</option>
                          <?php foreach ($proveedores as $pv): ?>
                            <option value="<?= (int)$pv['idProveedor'] ?>" data-saldo="<?= htmlspecialchars((string)$pv['saldo']) ?>">
                              <?= htmlspecialchars($pv['nombre']) ?>
                              <?php if ((float)$pv['saldo'] != 0): ?> — <?= fmtA($pv['saldo']) ?><?php endif; ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div id="rowSaldo" style="display:none;" class="mb-2">
                        <div class="callout callout-info p-2 mb-0" id="infoSaldo"></div>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Monto <span class="text-danger">*</span></label>
                        <div class="input-group">
                          <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                          <input type="number" name="monto" id="montoInput" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Método</label>
                        <select name="metodo_pago" class="form-control">
                          <?php foreach (['Efectivo','Transferencia','Cheque','Otro'] as $mp): ?>
                            <option><?= $mp ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-comment"></i> Concepto / Comprobante</label>
                        <input type="text" name="concepto" class="form-control" maxlength="500" placeholder="Ej: Factura #1234">
                      </div>
                      <button type="submit" class="btn btn-success btn-block"><i class="fas fa-save"></i> Registrar Pago</button>
                    </form>

                    <!-- Pendientes de pago -->
                    <?php $conSaldo = array_filter($proveedores, fn($p) => (float)$p['saldo'] < 0); ?>
                    <?php if ($conSaldo): ?>
                      <div class="card card-warning card-outline mt-3">
                        <div class="card-header py-2"><h3 class="card-title small"><i class="fas fa-exclamation-triangle"></i> Saldos pendientes</h3></div>
                        <div class="card-body p-0">
                          <table class="table table-sm mb-0">
                            <tbody>
                              <?php foreach ($conSaldo as $pv): ?>
                                <tr>
                                  <td><?= htmlspecialchars($pv['nombre']) ?></td>
                                  <td class="text-danger font-weight-bold text-right"><?= fmtA($pv['saldo']) ?></td>
                                  <td><button type="button" class="btn btn-xs btn-outline-success" onclick="precargarPago(<?= (int)$pv['idProveedor'] ?>,<?= abs((float)$pv['saldo']) ?>)">Pagar</button></td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- Pagos del turno -->
                  <div class="col-lg-7">
                    <h6 class="text-muted mb-2"><i class="fas fa-history"></i> Pagos de este turno</h6>
                    <?php if (empty($pagosDelTurno)): ?>
                      <div class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> Sin pagos aún.</div>
                    <?php else: ?>
                      <div class="table-responsive">
                        <table class="table table-sm table-hover">
                          <thead class="thead-light">
                            <tr><th>Proveedor</th><th class="text-right">Monto</th><th>Método</th><th>Concepto</th><th>Hora</th></tr>
                          </thead>
                          <tbody>
                            <?php $totPagTurno = 0; ?>
                            <?php foreach ($pagosDelTurno as $pg): $totPagTurno += (float)$pg['monto']; ?>
                              <tr>
                                <td><?= htmlspecialchars($pg['nombre_proveedor'] ?? '—') ?></td>
                                <td class="text-right text-success font-weight-bold"><?= fmtA($pg['monto']) ?></td>
                                <td><span class="badge badge-secondary"><?= htmlspecialchars($pg['metodo_pago'] ?? '') ?></span></td>
                                <td class="text-muted small"><?= htmlspecialchars($pg['concepto'] ?? '') ?></td>
                                <td class="text-muted small text-nowrap"><?= date('H:i', strtotime($pg['fecha'])) ?></td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                          <tfoot class="font-weight-bold">
                            <tr>
                              <td>Total</td>
                              <td class="text-right text-success"><?= fmtA($totPagTurno) ?></td>
                              <td colspan="3"></td>
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- ── TAB COBROS ── -->
              <div class="tab-pane fade" id="tab-cobros" role="tabpanel">
                <div class="row">
                  <!-- Formulario cobro -->
                  <div class="col-lg-5">
                    <form method="POST" id="formCobro">
                      <input type="hidden" name="accion" value="registrar_cobro">
                      <div class="form-group">
                        <label><i class="fas fa-user"></i> Cliente <span class="text-danger">*</span></label>
                        <select name="idCliente" id="idCliente" class="form-control select2-cli" required style="width:100%;">
                          <option value="">— Seleccioná —</option>
                          <?php foreach ($clientes as $cl): ?>
                            <option value="<?= (int)$cl['idCliente'] ?>" data-saldo="<?= htmlspecialchars((string)$cl['saldo']) ?>">
                              <?= htmlspecialchars($cl['nombre']) ?>
                              <?php if ((float)$cl['saldo'] != 0): ?> — <?= fmtA($cl['saldo']) ?><?php endif; ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div id="rowSaldoCli" style="display:none;" class="mb-2">
                        <div class="callout callout-info p-2 mb-0" id="infoSaldoCli"></div>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Monto <span class="text-danger">*</span></label>
                        <div class="input-group">
                          <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                          <input type="number" name="monto_cobro" id="montoCobroInput" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Método</label>
                        <select name="metodo_cobro" class="form-control">
                          <?php foreach (['Efectivo','Transferencia','Cheque','QR','Otro'] as $mc): ?>
                            <option><?= $mc ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-comment"></i> Concepto / Comprobante</label>
                        <input type="text" name="concepto_cobro" class="form-control" maxlength="500" placeholder="Ej: Pago factura #456">
                      </div>
                      <button type="submit" class="btn btn-indigo btn-block"><i class="fas fa-save"></i> Registrar Cobro</button>
                    </form>

                    <!-- Clientes con deuda pendiente -->
                    <?php $conDeuda = array_filter($clientes, fn($cl) => (float)$cl['saldo'] > 0); ?>
                    <?php if ($conDeuda): ?>
                      <div class="card card-indigo card-outline mt-3">
                        <div class="card-header py-2"><h3 class="card-title small"><i class="fas fa-exclamation-triangle"></i> Con deuda pendiente</h3></div>
                        <div class="card-body p-0">
                          <table class="table table-sm mb-0">
                            <tbody>
                              <?php foreach ($conDeuda as $cl): ?>
                                <tr>
                                  <td><?= htmlspecialchars($cl['nombre']) ?></td>
                                  <td class="text-warning font-weight-bold text-right"><?= fmtA($cl['saldo']) ?></td>
                                  <td><button type="button" class="btn btn-xs btn-outline-indigo" onclick="precargarCobro(<?= (int)$cl['idCliente'] ?>,<?= (float)$cl['saldo'] ?>)">Cobrar</button></td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- Cobros del turno -->
                  <div class="col-lg-7">
                    <h6 class="text-muted mb-2"><i class="fas fa-history"></i> Cobros de este turno</h6>
                    <?php if (empty($cobrosDelTurno)): ?>
                      <div class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> Sin cobros aún.</div>
                    <?php else: ?>
                      <div class="table-responsive">
                        <table class="table table-sm table-hover">
                          <thead class="thead-light">
                            <tr><th>Cliente</th><th class="text-right">Monto</th><th>Método</th><th>Concepto</th><th>Hora</th></tr>
                          </thead>
                          <tbody>
                            <?php $totCobTurno = 0; ?>
                            <?php foreach ($cobrosDelTurno as $cb): $totCobTurno += (float)$cb['monto']; ?>
                              <tr>
                                <td><?= htmlspecialchars($cb['nombre_cliente'] ?? '—') ?></td>
                                <td class="text-right text-indigo font-weight-bold"><?= fmtA($cb['monto']) ?></td>
                                <td><span class="badge badge-secondary"><?= htmlspecialchars($cb['metodo_pago'] ?? '') ?></span></td>
                                <td class="text-muted small"><?= htmlspecialchars($cb['concepto'] ?? '') ?></td>
                                <td class="text-muted small text-nowrap"><?= date('H:i', strtotime($cb['fecha'])) ?></td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                          <tfoot class="font-weight-bold">
                            <tr>
                              <td>Total</td>
                              <td class="text-right text-indigo"><?= fmtA($totCobTurno) ?></td>
                              <td colspan="3"></td>
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- ── TAB MOVIMIENTOS ── -->
              <div class="tab-pane fade" id="tab-movimientos" role="tabpanel">
                <div class="row">
                  <div class="col-lg-5">
                    <form method="POST" id="formMovimientoAdmin">
                      <input type="hidden" name="accion" value="registrar_movimiento">
                      <div class="form-group">
                        <label><i class="fas fa-random"></i> Tipo de movimiento <span class="text-danger">*</span></label>
                        <select name="tipo_mov" class="form-control" required>
                          <option value="ingreso">Ingreso</option>
                          <option value="egreso">Egreso / Gasto</option>
                        </select>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Monto <span class="text-danger">*</span></label>
                        <div class="input-group">
                          <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                          <input type="number" name="monto_mov" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Método</label>
                        <select name="metodo_mov" class="form-control">
                          <?php foreach (['Efectivo','Transferencia','Cheque','QR','Otro'] as $mm): ?>
                            <option><?= $mm ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label><i class="fas fa-comment"></i> Concepto / Referencia</label>
                        <input type="text" name="concepto_mov" class="form-control" maxlength="500" placeholder="Ej: gasto de flete, ajuste de caja...">
                      </div>
                      <button type="submit" class="btn btn-info btn-block"><i class="fas fa-save"></i> Registrar Movimiento</button>
                    </form>
                  </div>
                  <div class="col-lg-7">
                    <h6 class="text-muted mb-2"><i class="fas fa-history"></i> Movimientos manuales de este turno</h6>
                    <?php if (empty($movimientosTurno)): ?>
                      <div class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> Sin movimientos manuales aún.</div>
                    <?php else: ?>
                      <div class="table-responsive">
                        <table class="table table-sm table-hover">
                          <thead class="thead-light">
                            <tr><th>Tipo</th><th class="text-right">Monto</th><th>Descripción</th><th>Hora</th></tr>
                          </thead>
                          <tbody>
                            <?php foreach ($movimientosTurno as $mv): ?>
                              <tr>
                                <td>
                                  <?php if (($mv['tipo'] ?? '') === 'ingreso'): ?>
                                    <span class="badge badge-success">Ingreso</span>
                                  <?php else: ?>
                                    <span class="badge badge-danger">Egreso</span>
                                  <?php endif; ?>
                                </td>
                                <td class="text-right font-weight-bold <?= ($mv['tipo'] ?? '') === 'ingreso' ? 'text-success' : 'text-danger' ?>">
                                  <?= (($mv['tipo'] ?? '') === 'ingreso' ? '+' : '-') . fmtA($mv['monto'] ?? 0) ?>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars((string)($mv['descripcion'] ?? $mv['referencia'] ?? '—')) ?></td>
                                <td class="text-muted small text-nowrap"><?= date('H:i', strtotime($mv['created_at'])) ?></td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- ── TAB CIERRE ── -->
              <div class="tab-pane fade" id="tab-cierre" role="tabpanel">
                <div class="row justify-content-center">
                  <div class="col-lg-7">
                    <div class="card card-outline card-danger">
                      <div class="card-header"><h3 class="card-title"><i class="fas fa-lock"></i> Cerrar Caja #<?= $idTA ?></h3></div>
                      <div class="card-body">
                        <div class="row mb-3 text-center">
                          <div class="col-3">
                            <div class="description-block border-right">
                              <span class="description-header"><?= fmtA($totTiradas['total']) ?></span>
                              <span class="description-text text-muted">Tiradas aprobadas</span>
                            </div>
                          </div>
                          <div class="col-3">
                            <div class="description-block border-right">
                              <span class="description-header text-danger"><?= fmtA($totPagos['total']) ?></span>
                              <span class="description-text text-muted">Pagos proveedores</span>
                            </div>
                          </div>
                          <div class="col-3">
                            <div class="description-block border-right">
                              <span class="description-header text-indigo"><?= fmtA($totCobros['total']) ?></span>
                              <span class="description-text text-muted">Cobros clientes</span>
                            </div>
                          </div>
                          <div class="col-3">
                            <div class="description-block border-right">
                              <span class="description-header text-info"><?= fmtA($totMovIngresos['total']) ?></span>
                              <span class="description-text text-muted">Ingresos</span>
                            </div>
                          </div>
                          <div class="col-3">
                            <div class="description-block border-right">
                              <span class="description-header text-warning"><?= fmtA($totMovEgresos['total']) ?></span>
                              <span class="description-text text-muted">Egresos</span>
                            </div>
                          </div>
                          <div class="col-3">
                            <div class="description-block">
                              <span class="description-header <?= $saldoNeto >= 0 ? 'text-success' : 'text-warning' ?>"><?= fmtA($saldoNeto) ?></span>
                              <span class="description-text text-muted">Saldo neto</span>
                            </div>
                          </div>
                        </div>
                        <form method="POST">
                          <input type="hidden" name="accion" value="cerrar_turno">
                          <input type="hidden" name="id_turno" value="<?= $idTA ?>">
                          <div class="form-group">
                            <label>Efectivo contado</label>
                            <div class="input-group">
                              <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                              <input type="number" step="0.01" min="0" name="efectivo_contado" class="form-control" value="<?= number_format($saldoNeto, 2, '.', '') ?>">
                            </div>
                            <small class="text-muted">Sistema registra: <?= fmtA($saldoNeto) ?> (tiradas + cobros + ingresos - pagos - egresos)</small>
                          </div>
                          <div class="form-group">
                            <label>Observación de cierre</label>
                            <input type="text" name="obs_cierre" class="form-control" placeholder="Ej: sin diferencias, faltaron $X...">
                          </div>
                          <button type="submit" class="btn btn-danger btn-block" onclick="return confirm('¿Cerrar la caja?')">
                            <i class="fas fa-lock"></i> Cerrar Caja
                          </button>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

            </div><!-- /.tab-content -->
          </div><!-- /.card-body -->
        </div><!-- /.card -->

      <?php else: ?>
        <!-- Sin turno abierto -->
        <div class="row justify-content-center">
          <div class="col-lg-6">
            <div class="card card-outline card-dark">
              <div class="card-header"><h3 class="card-title"><i class="fas fa-lock-open"></i> Abrir Caja</h3></div>
              <div class="card-body">
                <div class="alert alert-info"><i class="fas fa-info-circle"></i> No hay caja abierta. Abrí una para poder aprobar movimientos pendientes y registrar pagos, cobros y movimientos manuales.</div>
                <form method="POST">
                  <input type="hidden" name="accion" value="abrir_turno">
                  <div class="form-group">
                    <label>Observación (opcional)</label>
                    <input type="text" name="obs_apertura" class="form-control" placeholder="Ej: turno mañana, revisión semanal...">
                  </div>
                  <button type="submit" class="btn btn-dark btn-block"><i class="fas fa-lock-open"></i> Abrir Caja</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <?php if (!empty($movPendientes)): ?>
          <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Hay <strong><?= count($movPendientes) ?></strong> movimiento(s) pendiente(s) de aprobación. Abrí la caja para controlarlos.</div>
        <?php endif; ?>
      <?php endif; ?>

      <div class="text-right mt-2">
        <a href="buzon_admin_historico" class="btn btn-sm btn-outline-secondary"><i class="fas fa-history"></i> Historial de cajas cerradas</a>
      </div>

    </div><!-- /.container-fluid -->
  </section>
</div><!-- /.content-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function () {
  var selProv = document.getElementById('idProveedor');
  var selCli  = document.getElementById('idCliente');

  function fmtN(n) {
    return '$' + n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  if (selProv) {
    function actualizarSaldo() {
      var opt = selProv.options[selProv.selectedIndex];
      var rowSaldo = document.getElementById('rowSaldo');
      var infoSaldo = document.getElementById('infoSaldo');
      if (!opt || !opt.value) { rowSaldo.style.display = 'none'; return; }
      var saldo = parseFloat(opt.getAttribute('data-saldo') || '0');
      rowSaldo.style.display = '';
      if (saldo < 0) {
        infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-danger"></i> <strong>Saldo deudor:</strong> ' + fmtN(Math.abs(saldo)) + ' (les debemos a ellos)';
      } else if (saldo > 0) {
        infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success"></i> <strong>Saldo a favor:</strong> ' + fmtN(saldo);
      } else {
        infoSaldo.innerHTML = '<i class="fas fa-circle text-secondary"></i> Saldo en cero';
      }
    }
    selProv.addEventListener('change', actualizarSaldo);
    actualizarSaldo();
  }

  if (selCli) {
    function actualizarSaldoCli() {
      var opt = selCli.options[selCli.selectedIndex];
      var rowSaldo = document.getElementById('rowSaldoCli');
      var infoSaldo = document.getElementById('infoSaldoCli');
      if (!opt || !opt.value) { rowSaldo.style.display = 'none'; return; }
      var saldo = parseFloat(opt.getAttribute('data-saldo') || '0');
      rowSaldo.style.display = '';
      if (saldo > 0) {
        infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-warning"></i> <strong>Deuda pendiente:</strong> ' + fmtN(saldo) + ' (nos deben)';
      } else if (saldo < 0) {
        infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success"></i> <strong>Saldo a favor del cliente:</strong> ' + fmtN(Math.abs(saldo));
      } else {
        infoSaldo.innerHTML = '<i class="fas fa-circle text-secondary"></i> Saldo en cero';
      }
    }
    selCli.addEventListener('change', actualizarSaldoCli);
    actualizarSaldoCli();
  }
});

function precargarPago(idProv, monto) {
  var sel = document.getElementById('idProveedor');
  sel.value = idProv;
  sel.dispatchEvent(new Event('change'));
  document.getElementById('montoInput').value = monto.toFixed(2);
  document.querySelector('[href="#tab-pagos"]').click();
  document.getElementById('formPago').scrollIntoView({ behavior: 'smooth' });
}

function precargarCobro(idCli, monto) {
  var sel = document.getElementById('idCliente');
  sel.value = idCli;
  sel.dispatchEvent(new Event('change'));
  document.getElementById('montoCobroInput').value = monto.toFixed(2);
  document.querySelector('[href="#tab-cobros"]').click();
  document.getElementById('formCobro').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php include('inc/footer.php'); ?>
