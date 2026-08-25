<?php
include('includes.php');
require_once __DIR__ . '/inc/arca_tipo_factura.php';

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

function cajaAdminSlugMetodo($nombre) {
  $s = strtolower(trim((string)$nombre));
  $s = strtr($s, [
    'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
    'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n',
  ]);
  $s = preg_replace('/[^a-z0-9]+/', '_', $s);
  $s = trim((string)$s, '_');
  return $s !== '' ? $s : ('metodo_' . substr(md5((string)$nombre), 0, 6));
}

function cajaAdminAsegurarMetodosPago(PDO $pdo) {
  $pdo->exec("CREATE TABLE IF NOT EXISTS caja_admin_metodos_pago (
      id_metodo INT(11) NOT NULL AUTO_INCREMENT,
      codigo VARCHAR(40) NOT NULL,
      nombre VARCHAR(100) NOT NULL,
      activo TINYINT(1) NOT NULL DEFAULT 1,
      orden INT(11) NOT NULL DEFAULT 0,
      fecha_alta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id_metodo),
      UNIQUE KEY uk_codigo (codigo),
      INDEX idx_activo_orden (activo, orden)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

  $count = (int)$pdo->query("SELECT COUNT(*) FROM caja_admin_metodos_pago")->fetchColumn();
  if ($count === 0) {
    $seed = [
      ['efectivo', 'Efectivo', 1],
      ['transferencia', 'Transferencia', 2],
      ['cheque', 'Cheque', 3],
      ['qr', 'QR', 4],
      ['otro', 'Otro', 5],
    ];
    $st = $pdo->prepare("INSERT INTO caja_admin_metodos_pago (codigo, nombre, activo, orden) VALUES (:c,:n,1,:o)");
    foreach ($seed as $row) {
      $st->execute([':c' => $row[0], ':n' => $row[1], ':o' => $row[2]]);
    }
  }
}

function cajaAdminMetodosActivos(PDO $pdo) {
  return $pdo->query("SELECT id_metodo, codigo, nombre, orden
                      FROM caja_admin_metodos_pago
                      WHERE activo=1
                      ORDER BY orden ASC, nombre ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function cajaAdminMetodosTodos(PDO $pdo) {
  return $pdo->query("SELECT id_metodo, codigo, nombre, activo, orden, fecha_alta
                      FROM caja_admin_metodos_pago
                      ORDER BY orden ASC, nombre ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function cajaAdminNormalizarMetodo(PDO $pdo, $metodo, $default = 'Efectivo') {
  $metodo = trim((string)$metodo);
  $activos = cajaAdminMetodosActivos($pdo);
  $nombres = [];
  foreach ($activos as $m) {
    $nombres[] = (string)$m['nombre'];
  }
  if ($metodo !== '' && in_array($metodo, $nombres, true)) {
    return $metodo;
  }
  if (!empty($nombres)) {
    // Preferir Efectivo si existe; si no, el primero
    foreach ($nombres as $n) {
      if (strcasecmp($n, $default) === 0) {
        return $n;
      }
    }
    return $nombres[0];
  }
  return $default;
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

    // columnas de anulacion en cobros_clientes
    $colsCobros = $pdo->query("SHOW COLUMNS FROM cobros_clientes")->fetchAll(PDO::FETCH_ASSOC);
    $mapCobros = array_column($colsCobros, 'Field');
    if (!in_array('estado', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'activo' AFTER fecha");
    }
    if (!in_array('anulado_at', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_at DATETIME NULL DEFAULT NULL AFTER estado");
    }
    if (!in_array('anulado_por', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_por INT(11) NULL DEFAULT NULL AFTER anulado_at");
    }
    if (!in_array('anulado_por_nombre', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_por_nombre VARCHAR(150) NULL DEFAULT NULL AFTER anulado_por");
    }
    if (!in_array('motivo_anulacion', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN motivo_anulacion VARCHAR(500) NULL DEFAULT NULL AFTER anulado_por_nombre");
    }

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
    $colsMov = $pdo->query("SHOW COLUMNS FROM balmanz_movimientos_caja")->fetchAll(PDO::FETCH_ASSOC);
    $mapM = array_column($colsMov, 'Field');
    if (!in_array('id_turno_admin_control', $mapM, true)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_turno_admin_control INT DEFAULT NULL AFTER id_admin_control");
    }
    // estado anulado + rastro (ingresos/egresos de caja admin)
    $estadoMovCol = null;
    foreach ($colsMov as $cm) {
        if (($cm['Field'] ?? '') === 'estado') {
            $estadoMovCol = (string)($cm['Type'] ?? '');
            break;
        }
    }
    if ($estadoMovCol !== null && stripos($estadoMovCol, 'anulado') === false) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja
            MODIFY COLUMN estado ENUM('pendiente','confirmado','rechazado','anulado') NOT NULL DEFAULT 'pendiente'");
    }
    if (!in_array('anulado_at', $mapM, true)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_at DATETIME NULL DEFAULT NULL");
    }
    if (!in_array('anulado_por', $mapM, true)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_por INT(11) NULL DEFAULT NULL");
    }
    if (!in_array('anulado_por_nombre', $mapM, true)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_por_nombre VARCHAR(150) NULL DEFAULT NULL");
    }
    if (!in_array('motivo_anulacion', $mapM, true)) {
        $pdo->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN motivo_anulacion VARCHAR(500) NULL DEFAULT NULL");
    }

    cajaAdminAsegurarMetodosPago($pdo);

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
            $stCob = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM cobros_clientes WHERE id_turno_admin=:t AND COALESCE(estado,'activo')='activo'");
            $stCob->execute([':t' => $idTurno]);
            $totalCobros = round((float)($stCob->fetch()['total'] ?? 0), 2);

            // Totales de movimientos manuales del admin en el turno
            // Excluye CTACTE-CARGO-* (ajustes de deuda visibles en caja pero sin mover efectivo)
            $stIng = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='ingreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
            $stIng->execute([':t' => $idTurno]);
            $totalIngresos = round((float)($stIng->fetch()['total'] ?? 0), 2);

            $stEgr = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='egreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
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
        $metodo   = cajaAdminNormalizarMetodo($pdo, trim((string)($_POST['metodo_pago'] ?? 'Efectivo')));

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
        $metodo   = cajaAdminNormalizarMetodo($pdo, trim((string)($_POST['metodo_cobro'] ?? 'Efectivo')));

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
                $pdo->prepare("INSERT INTO cobros_clientes (idCliente, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin, estado) VALUES (:c,:m,:conc,:met,:u,:n,:t,'activo')")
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

                try {
                    $codigoMetCobro = cajaAdminSlugMetodo($metodo);
                    $facturarEfectivoCfg = !empty($config['facturar_cobros_efectivo']);
                    arca_insertar_pendiente_cobro_ctacte_pdo(
                        $pdo,
                        $idCli,
                        $monto,
                        $codigoMetCobro,
                        $metodo,
                        $referenciaCta,
                        $facturarEfectivoCfg
                    );
                } catch (Throwable $eArca) {
                    // El cobro ya quedó registrado; ARCA no debe revertirlo.
                }

                $msgOk = 'Cobro registrado.';
            } catch (Exception $e) {
                $msgErr = 'Error al registrar cobro: ' . htmlspecialchars($e->getMessage());
            }
        }
    }


    // ── Anular cobro a cliente (solo caja abierta) ──
    if ($accion === 'anular_cobro') {
        $idCobro = (int)($_POST['idCobro'] ?? 0);
        $motivo  = trim((string)($_POST['motivo_anulacion'] ?? ''));

        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : 0;

        if ($idCobro <= 0) {
            $msgErr = 'Cobro inválido.';
        } elseif ($motivo === '') {
            $msgErr = 'Indicá el motivo de anulación.';
        } elseif ($idTurnoActual <= 0) {
            $msgErr = 'Abrí la caja antes de anular cobros.';
        } else {
            try {
                $pdo->beginTransaction();
                $stCob = $pdo->prepare("SELECT * FROM cobros_clientes WHERE idCobro=:id LIMIT 1 FOR UPDATE");
                $stCob->execute([':id' => $idCobro]);
                $cobro = $stCob->fetch(PDO::FETCH_ASSOC);
                if (!$cobro) {
                    throw new Exception('Cobro no encontrado.');
                }
                if ((string)($cobro['estado'] ?? 'activo') !== 'activo') {
                    throw new Exception('El cobro ya está anulado.');
                }
                if ((int)($cobro['id_turno_admin'] ?? 0) !== $idTurnoActual) {
                    throw new Exception('Solo se puede anular un cobro del turno abierto actual.');
                }

                $montoAnula = round((float)($cobro['monto'] ?? 0), 2);
                $idCliAnula = (int)($cobro['idCliente'] ?? 0);
                if ($montoAnula <= 0 || $idCliAnula <= 0) {
                    throw new Exception('Datos del cobro inválidos.');
                }

                $pdo->prepare("UPDATE cobros_clientes SET
                        estado='anulado',
                        anulado_at=NOW(),
                        anulado_por=:por,
                        anulado_por_nombre=:nombre,
                        motivo_anulacion=:motivo
                    WHERE idCobro=:id AND COALESCE(estado,'activo')='activo'")
                    ->execute([
                        ':por' => $idAdmin,
                        ':nombre' => $nombreAdmin ?: ("Admin #$idAdmin"),
                        ':motivo' => $motivo,
                        ':id' => $idCobro,
                    ]);

                $conceptoAnula = 'Anulación cobro #' . $idCobro . ': ' . $motivo;
                $referenciaAnula = 'COB-' . $idCobro . '-ANULA';
                $pdo->prepare("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
                    VALUES (:c, :d, 0, NOW(), :concepto, :origen, :referencia)")
                    ->execute([
                        ':c' => $idCliAnula,
                        ':d' => $montoAnula,
                        ':concepto' => $conceptoAnula,
                        ':origen' => 'anulacion_cobro_admin',
                        ':referencia' => $referenciaAnula,
                    ]);

                $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :m, 2) WHERE idCliente = :c")
                    ->execute([':m' => $montoAnula, ':c' => $idCliAnula]);

                $pdo->commit();
                $msgOk = 'Cobro anulado. Queda el rastro y se revirtió la cuenta corriente.';
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $msgErr = 'Error al anular cobro: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

      // ── Registrar movimiento manual (ingreso/egreso) ──
      if ($accion === 'registrar_movimiento') {
        $tipoMov   = trim((string)($_POST['tipo_mov'] ?? ''));
        $montoMov  = round((float)str_replace(',', '.', $_POST['monto_mov'] ?? '0'), 2);
        $concepto  = trim((string)($_POST['concepto_mov'] ?? ''));
        $metodo    = cajaAdminNormalizarMetodo($pdo, trim((string)($_POST['metodo_mov'] ?? 'Efectivo')));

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

    // ── Anular ingreso/egreso manual del turno abierto ──
    if ($accion === 'anular_movimiento') {
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $motivo = trim((string)($_POST['motivo_anulacion'] ?? ''));

        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : 0;

        if ($idMov <= 0) {
            $msgErr = 'Movimiento inválido.';
        } elseif ($motivo === '') {
            $msgErr = 'Indicá el motivo de anulación.';
        } elseif ($idTurnoActual <= 0) {
            $msgErr = 'Abrí la caja antes de anular movimientos.';
        } else {
            try {
                $pdo->beginTransaction();
                $stMov = $pdo->prepare("SELECT * FROM balmanz_movimientos_caja WHERE id_movimiento=:id LIMIT 1 FOR UPDATE");
                $stMov->execute([':id' => $idMov]);
                $mov = $stMov->fetch(PDO::FETCH_ASSOC);
                if (!$mov) {
                    throw new Exception('Movimiento no encontrado.');
                }
                $tipoMov = (string)($mov['tipo'] ?? '');
                if (!in_array($tipoMov, ['ingreso', 'egreso'], true)) {
                    throw new Exception('Solo se pueden anular ingresos o egresos manuales.');
                }
                if ((string)($mov['estado'] ?? '') === 'anulado') {
                    throw new Exception('El movimiento ya está anulado.');
                }
                if ((string)($mov['estado'] ?? '') !== 'confirmado') {
                    throw new Exception('Solo se pueden anular movimientos confirmados.');
                }
                if ((int)($mov['id_turno_caja'] ?? 0) !== $idTurnoActual) {
                    throw new Exception('Solo se puede anular un movimiento del turno abierto actual.');
                }

                $refMov = (string)($mov['referencia'] ?? '');
                $esCargoCta = (bool)preg_match('/^CTACTE-CARGO-(\d+)$/', $refMov, $mRef);
                $idCtacteCargo = $esCargoCta ? (int)$mRef[1] : 0;
                $montoMov = round((float)($mov['monto'] ?? 0), 2);

                // Si es cargo de cta cte: revertir en cuenta del cliente
                if ($esCargoCta) {
                    if ($idCtacteCargo <= 0 || $montoMov <= 0) {
                        throw new Exception('Referencia de cargo cta cte inválida.');
                    }
                    $stCta = $pdo->prepare("SELECT idMovimiento, idCliente, debe, haber, concepto FROM ctacte WHERE idMovimiento=:id LIMIT 1 FOR UPDATE");
                    $stCta->execute([':id' => $idCtacteCargo]);
                    $cta = $stCta->fetch(PDO::FETCH_ASSOC);
                    if (!$cta) {
                        throw new Exception('No se encontró el movimiento de cuenta corriente vinculado.');
                    }
                    $idCliCargo = (int)($cta['idCliente'] ?? 0);
                    $debeOrig = round((float)($cta['debe'] ?? 0), 2);
                    $haberOrig = round((float)($cta['haber'] ?? 0), 2);
                    if ($idCliCargo <= 0 || $debeOrig <= 0 || $haberOrig > 0) {
                        throw new Exception('El movimiento de cta cte vinculado no es un cargo (debe) válido.');
                    }
                    // Ya anulado previamente?
                    $stPrev = $pdo->prepare("SELECT idMovimiento FROM ctacte WHERE idCliente=:c AND referencia=:r LIMIT 1");
                    $stPrev->execute([':c' => $idCliCargo, ':r' => 'CTACTE-CARGO-' . $idCtacteCargo . '-ANULA']);
                    if ($stPrev->fetch()) {
                        throw new Exception('Este cargo de cta cte ya fue anulado en la cuenta.');
                    }

                    $conceptoAnula = 'Anulación cargo cta cte #' . $idCtacteCargo . ': ' . $motivo;
                    $pdo->prepare("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
                        VALUES (:c, 0, :h, NOW(), :concepto, 'anulacion_cargo_admin', :ref)")
                        ->execute([
                            ':c' => $idCliCargo,
                            ':h' => $debeOrig,
                            ':concepto' => $conceptoAnula,
                            ':ref' => 'CTACTE-CARGO-' . $idCtacteCargo . '-ANULA',
                        ]);
                    $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :m, 2) WHERE idCliente = :c")
                        ->execute([':m' => $debeOrig, ':c' => $idCliCargo]);
                }

                $pdo->prepare("UPDATE balmanz_movimientos_caja SET
                        estado='anulado',
                        anulado_at=NOW(),
                        anulado_por=:por,
                        anulado_por_nombre=:nombre,
                        motivo_anulacion=:motivo,
                        observacion_control=CONCAT(COALESCE(observacion_control,''), CASE WHEN COALESCE(observacion_control,'')='' THEN '' ELSE ' | ' END, 'ANULADO: ', :motivo2)
                    WHERE id_movimiento=:id AND estado='confirmado'")
                    ->execute([
                        ':por' => $idAdmin,
                        ':nombre' => $nombreAdmin ?: ("Admin #$idAdmin"),
                        ':motivo' => $motivo,
                        ':motivo2' => $motivo,
                        ':id' => $idMov,
                    ]);

                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }
                $msgOk = $esCargoCta
                    ? 'Cargo de cuenta corriente anulado. Se revirtió el saldo del cliente y queda el rastro.'
                    : 'Movimiento anulado. Queda el rastro y no suma en el cierre.';
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $msgErr = 'Error al anular movimiento: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    // ── Métodos de pago (lista propia de caja admin) ──
    if ($accion === 'metodo_alta') {
        $nombre = trim((string)($_POST['nombre_metodo'] ?? ''));
        $orden = (int)($_POST['orden_metodo'] ?? 0);
        if ($nombre === '') {
            $msgErr = 'Indicá el nombre del método.';
        } else {
            try {
                cajaAdminAsegurarMetodosPago($pdo);
                $codigo = cajaAdminSlugMetodo($nombre);
                $base = $codigo;
                $i = 2;
                while (true) {
                    $stEx = $pdo->prepare("SELECT id_metodo FROM caja_admin_metodos_pago WHERE codigo=:c LIMIT 1");
                    $stEx->execute([':c' => $codigo]);
                    if (!$stEx->fetch()) break;
                    $codigo = $base . '_' . $i;
                    $i++;
                    if ($i > 50) throw new Exception('No se pudo generar un código único');
                }
                if ($orden <= 0) {
                    $orden = (int)$pdo->query("SELECT COALESCE(MAX(orden),0)+1 FROM caja_admin_metodos_pago")->fetchColumn();
                }
                $pdo->prepare("INSERT INTO caja_admin_metodos_pago (codigo, nombre, activo, orden) VALUES (:c,:n,1,:o)")
                    ->execute([':c' => $codigo, ':n' => $nombre, ':o' => $orden]);
                $msgOk = 'Método agregado.';
            } catch (Exception $e) {
                $msgErr = 'Error al agregar método: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    if ($accion === 'metodo_editar') {
        $idMetodo = (int)($_POST['id_metodo'] ?? 0);
        $nombre = trim((string)($_POST['nombre_metodo'] ?? ''));
        $orden = (int)($_POST['orden_metodo'] ?? 0);
        if ($idMetodo <= 0 || $nombre === '') {
            $msgErr = 'Datos inválidos para editar el método.';
        } else {
            try {
                $pdo->prepare("UPDATE caja_admin_metodos_pago SET nombre=:n, orden=:o WHERE id_metodo=:id")
                    ->execute([':n' => $nombre, ':o' => max(0, $orden), ':id' => $idMetodo]);
                $msgOk = 'Método actualizado.';
            } catch (Exception $e) {
                $msgErr = 'Error al editar método: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    if ($accion === 'metodo_toggle') {
        $idMetodo = (int)($_POST['id_metodo'] ?? 0);
        $activo = ((int)($_POST['activo'] ?? 0) > 0) ? 1 : 0;
        if ($idMetodo <= 0) {
            $msgErr = 'Método inválido.';
        } else {
            try {
                $pdo->prepare("UPDATE caja_admin_metodos_pago SET activo=:a WHERE id_metodo=:id")
                    ->execute([':a' => $activo, ':id' => $idMetodo]);
                $msgOk = $activo ? 'Método activado.' : 'Método desactivado.';
            } catch (Exception $e) {
                $msgErr = 'Error al cambiar estado: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

} // fin POST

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
$metodosPagoAdmin = [];
$metodosPagoAdminTodos = [];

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

        $r3 = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM cobros_clientes WHERE id_turno_admin=:id AND COALESCE(estado,'activo')='activo'");
        $r3->execute([':id' => $idTA]);
        $rx3 = $r3->fetch();
        $totCobros = ['cantidad' => (int)$rx3['c'], 'total' => (float)$rx3['t']];

        $rIng = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t
                   FROM balmanz_movimientos_caja
                   WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='ingreso'
                     AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
        $rIng->execute([':id' => $idTA]);
        $rxIng = $rIng->fetch();
        $totMovIngresos = ['cantidad' => (int)$rxIng['c'], 'total' => (float)$rxIng['t']];

        $rEgr = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t
                   FROM balmanz_movimientos_caja
                   WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='egreso'
                     AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
        $rEgr->execute([':id' => $idTA]);
        $rxEgr = $rEgr->fetch();
        $totMovEgresos = ['cantidad' => (int)$rxEgr['c'], 'total' => (float)$rxEgr['t']];

        $stMovTurno = $pdo->prepare("SELECT id_movimiento, tipo, monto, referencia, descripcion, created_at, estado,
                    anulado_at, anulado_por_nombre, motivo_anulacion
                    FROM balmanz_movimientos_caja
                    WHERE id_turno_caja=:id AND tipo IN ('ingreso','egreso')
                      AND estado IN ('confirmado','anulado')
                    ORDER BY created_at DESC, id_movimiento DESC");
        $stMovTurno->execute([':id' => $idTA]);
        $movimientosTurno = $stMovTurno->fetchAll();

        $stPagT = $pdo->prepare("SELECT pp.idPago, pp.monto, pp.concepto, pp.metodo_pago, pp.nombre_usuario, pp.fecha, p.nombre AS nombre_proveedor
                                  FROM pagos_proveedores pp LEFT JOIN proveedores p ON p.idProveedor = pp.idProveedor
                                  WHERE pp.id_turno_admin=:id ORDER BY pp.fecha DESC");
        $stPagT->execute([':id' => $idTA]);
        $pagosDelTurno = $stPagT->fetchAll();

        $stCobT = $pdo->prepare("SELECT cc.idCobro, cc.monto, cc.concepto, cc.metodo_pago, cc.nombre_usuario, cc.fecha,
                                         COALESCE(cc.estado,'activo') AS estado, cc.anulado_at, cc.anulado_por_nombre, cc.motivo_anulacion,
                                         c.nombre AS nombre_cliente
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

    $stCli = $pdo->query("SELECT idCliente, nombre, COALESCE(saldoCtaCte,0) AS saldo FROM clientes WHERE ctaCte=1 AND COALESCE(activo,1)=1 AND idCliente > 1 ORDER BY nombre ASC");
    $clientes = $stCli ? $stCli->fetchAll() : [];

    cajaAdminAsegurarMetodosPago($pdo);
    $metodosPagoAdmin = cajaAdminMetodosActivos($pdo);
    $metodosPagoAdminTodos = cajaAdminMetodosTodos($pdo);

} catch (Exception $e) {
    $msgErr = $msgErr ?: htmlspecialchars($e->getMessage());
}

$saldoNeto = $totTiradas['total'] + $totCobros['total'] + $totMovIngresos['total'] - $totPagos['total'] - $totMovEgresos['total'];

if (empty($metodosPagoAdmin)) {
  $metodosPagoAdmin = [['id_metodo'=>0,'codigo'=>'efectivo','nombre'=>'Efectivo','orden'=>1]];
}
$metodosPagoAdminNombres = array_map(static function ($m) { return (string)($m['nombre'] ?? ''); }, $metodosPagoAdmin);

// Mantener la pestaña activa tras un POST (si no, vuelve siempre a Pendientes)
$tabsCajaAdminValidas = ['buzon', 'pagos', 'cobros', 'movimientos', 'cierre', 'metodos'];
$tabActiva = 'buzon';
$mapAccionTab = [
  'aprobar_mov' => 'buzon',
  'rechazar_mov' => 'buzon',
  'registrar_pago' => 'pagos',
  'registrar_cobro' => 'cobros',
  'anular_cobro' => 'cobros',
  'registrar_movimiento' => 'movimientos',
  'anular_movimiento' => 'movimientos',
  'cerrar_turno' => 'cierre',
  'metodo_alta' => 'metodos',
  'metodo_editar' => 'metodos',
  'metodo_toggle' => 'metodos',
];
$accionParaTab = trim((string)($_POST['accion'] ?? ''));
$tabPost = trim((string)($_POST['caja_tab'] ?? ($_GET['tab'] ?? '')));
if ($tabPost !== '' && in_array($tabPost, $tabsCajaAdminValidas, true)) {
  $tabActiva = $tabPost;
} elseif ($accionParaTab !== '' && isset($mapAccionTab[$accionParaTab])) {
  $tabActiva = $mapAccionTab[$accionParaTab];
}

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
                <a class="nav-link<?= $tabActiva === 'buzon' ? ' active' : '' ?>" id="tab-buzon-tab" data-toggle="pill" href="#tab-buzon" role="tab">
                  <i class="fas fa-tasks text-danger"></i> Pendientes
                  <?php if (count($movPendientes) > 0): ?>
                    <span class="badge badge-danger"><?= count($movPendientes) ?></span>
                  <?php endif; ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'pagos' ? ' active' : '' ?>" id="tab-pagos-tab" data-toggle="pill" href="#tab-pagos" role="tab">
                  <i class="fas fa-money-bill-wave text-success"></i> Pagos a Proveedores
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'cobros' ? ' active' : '' ?>" id="tab-cobros-tab" data-toggle="pill" href="#tab-cobros" role="tab">
                  <i class="fas fa-hand-holding-usd text-indigo"></i> Cobros a Clientes
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'movimientos' ? ' active' : '' ?>" id="tab-movimientos-tab" data-toggle="pill" href="#tab-movimientos" role="tab">
                  <i class="fas fa-exchange-alt text-info"></i> Ingresos / Egresos
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'cierre' ? ' active' : '' ?>" id="tab-cierre-tab" data-toggle="pill" href="#tab-cierre" role="tab">
                  <i class="fas fa-lock text-secondary"></i> Cerrar Caja
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'metodos' ? ' active' : '' ?>" id="tab-metodos-tab" data-toggle="pill" href="#tab-metodos" role="tab">
                  <i class="fas fa-credit-card text-primary"></i> Métodos de pago
                </a>
              </li>
            </ul>
          </div>
          <div class="card-body">
            <div class="tab-content" id="tabsCajaAdminContent">

              <!-- ── TAB PENDIENTES ── -->
              <div class="tab-pane fade<?= $tabActiva === 'buzon' ? ' show active' : '' ?>" id="tab-buzon" role="tabpanel">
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
              <div class="tab-pane fade<?= $tabActiva === 'pagos' ? ' show active' : '' ?>" id="tab-pagos" role="tabpanel">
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
                          <?php foreach ($metodosPagoAdmin as $mp): ?>
                            <option value="<?= htmlspecialchars((string)$mp['nombre']) ?>"><?= htmlspecialchars((string)$mp['nombre']) ?></option>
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
              <div class="tab-pane fade<?= $tabActiva === 'cobros' ? ' show active' : '' ?>" id="tab-cobros" role="tabpanel">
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
                          <?php foreach ($metodosPagoAdmin as $mc): ?>
                            <option value="<?= htmlspecialchars((string)$mc['nombre']) ?>"><?= htmlspecialchars((string)$mc['nombre']) ?></option>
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
                            <tr><th>Cliente</th><th class="text-right">Monto</th><th>Método</th><th>Concepto</th><th>Estado</th><th>Hora</th><th></th></tr>
                          </thead>
                          <tbody>
                            <?php $totCobTurno = 0; ?>
                            <?php foreach ($cobrosDelTurno as $cb):
                              $estCob = (string)($cb['estado'] ?? 'activo');
                              $esAnulado = ($estCob === 'anulado');
                              if (!$esAnulado) { $totCobTurno += (float)$cb['monto']; }
                            ?>
                              <tr class="<?= $esAnulado ? 'table-secondary text-muted' : '' ?>">
                                <td><?= htmlspecialchars($cb['nombre_cliente'] ?? '—') ?></td>
                                <td class="text-right text-indigo font-weight-bold <?= $esAnulado ? 'text-decoration-line-through' : '' ?>"><?= fmtA($cb['monto']) ?></td>
                                <td><span class="badge badge-secondary"><?= htmlspecialchars($cb['metodo_pago'] ?? '') ?></span></td>
                                <td class="text-muted small">
                                  <?= htmlspecialchars($cb['concepto'] ?? '') ?>
                                  <?php if ($esAnulado && !empty($cb['motivo_anulacion'])): ?>
                                    <br><span class="text-danger">Motivo: <?= htmlspecialchars((string)$cb['motivo_anulacion']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if ($esAnulado): ?>
                                    <span class="badge badge-danger">Anulado</span>
                                  <?php else: ?>
                                    <span class="badge badge-success">Activo</span>
                                  <?php endif; ?>
                                </td>
                                <td class="text-muted small text-nowrap"><?= date('H:i', strtotime($cb['fecha'])) ?></td>
                                <td class="text-nowrap">
                                  <?php if (!$esAnulado): ?>
                                    <button type="button" class="btn btn-xs btn-outline-danger"
                                      onclick="anularCobroCliente(<?= (int)$cb['idCobro'] ?>, '<?= htmlspecialchars((string)($cb['nombre_cliente'] ?? ''), ENT_QUOTES) ?>', <?= (float)$cb['monto'] ?>)">
                                      Anular
                                    </button>
                                  <?php else: ?>
                                    <small class="text-muted"><?= htmlspecialchars((string)($cb['anulado_por_nombre'] ?? '')) ?></small>
                                  <?php endif; ?>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                          <tfoot class="font-weight-bold">
                            <tr>
                              <td>Total activos</td>
                              <td class="text-right text-indigo"><?= fmtA($totCobTurno) ?></td>
                              <td colspan="5"></td>
                            </tr>
                          </tfoot>
                        </table>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- ── TAB MOVIMIENTOS ── -->
              <div class="tab-pane fade<?= $tabActiva === 'movimientos' ? ' show active' : '' ?>" id="tab-movimientos" role="tabpanel">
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
                          <?php foreach ($metodosPagoAdmin as $mm): ?>
                            <option value="<?= htmlspecialchars((string)$mm['nombre']) ?>"><?= htmlspecialchars((string)$mm['nombre']) ?></option>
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
                            <tr><th>Tipo</th><th class="text-right">Monto</th><th>Descripción</th><th>Estado</th><th>Hora</th><th></th></tr>
                          </thead>
                          <tbody>
                            <?php foreach ($movimientosTurno as $mv): ?>
                              <?php
                                $refMov = (string)($mv['referencia'] ?? '');
                                $esAjusteCta = (strpos($refMov, 'CTACTE-') === 0);
                                $estMov = (string)($mv['estado'] ?? 'confirmado');
                                $esAnuladoMov = ($estMov === 'anulado');
                                $puedeAnularMov = !$esAnuladoMov && $estMov === 'confirmado';
                              ?>
                              <tr class="<?= $esAnuladoMov ? 'table-secondary text-muted' : ($esAjusteCta ? 'table-warning' : '') ?>">
                                <td>
                                  <?php if ($esAjusteCta): ?>
                                    <span class="badge badge-warning">Cargo cta cte</span>
                                  <?php elseif (($mv['tipo'] ?? '') === 'ingreso'): ?>
                                    <span class="badge badge-success">Ingreso</span>
                                  <?php else: ?>
                                    <span class="badge badge-danger">Egreso</span>
                                  <?php endif; ?>
                                </td>
                                <td class="text-right font-weight-bold <?= $esAnuladoMov ? 'text-decoration-line-through' : ($esAjusteCta ? 'text-warning' : (($mv['tipo'] ?? '') === 'ingreso' ? 'text-success' : 'text-danger')) ?>">
                                  <?= (($mv['tipo'] ?? '') === 'ingreso' ? '+' : '-') . fmtA($mv['monto'] ?? 0) ?>
                                </td>
                                <td class="text-muted small">
                                  <?= htmlspecialchars((string)($mv['descripcion'] ?? $mv['referencia'] ?? '—')) ?>
                                  <?php if ($esAnuladoMov && !empty($mv['motivo_anulacion'])): ?>
                                    <br><span class="text-danger">Motivo: <?= htmlspecialchars((string)$mv['motivo_anulacion']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if ($esAnuladoMov): ?>
                                    <span class="badge badge-danger">Anulado</span>
                                  <?php else: ?>
                                    <span class="badge badge-success">Activo</span>
                                  <?php endif; ?>
                                </td>
                                <td class="text-muted small text-nowrap"><?= date('H:i', strtotime($mv['created_at'])) ?></td>
                                <td class="text-nowrap">
                                  <?php if ($puedeAnularMov): ?>
                                    <button type="button" class="btn btn-xs btn-outline-danger"
                                      onclick="anularMovimientoCaja(<?= (int)$mv['id_movimiento'] ?>, '<?= htmlspecialchars((string)($mv['tipo'] ?? ''), ENT_QUOTES) ?>', <?= (float)($mv['monto'] ?? 0) ?>, <?= $esAjusteCta ? 'true' : 'false' ?>)">
                                      Anular
                                    </button>
                                  <?php elseif ($esAnuladoMov): ?>
                                    <small class="text-muted"><?= htmlspecialchars((string)($mv['anulado_por_nombre'] ?? '')) ?></small>
                                  <?php endif; ?>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- ── TAB METODOS ── -->
              <div class="tab-pane fade<?= $tabActiva === 'metodos' ? ' show active' : '' ?>" id="tab-metodos" role="tabpanel">
                <div class="row">
                  <div class="col-lg-5">
                    <h6 class="text-muted mb-2"><i class="fas fa-plus"></i> Agregar método</h6>
                    <form method="POST" class="mb-3">
                      <input type="hidden" name="accion" value="metodo_alta">
                      <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" name="nombre_metodo" class="form-control" maxlength="100" required placeholder="Ej: Mercado Pago">
                      </div>
                      <div class="form-group">
                        <label>Orden</label>
                        <input type="number" name="orden_metodo" class="form-control" min="0" value="0" placeholder="0 = al final">
                      </div>
                      <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> Agregar</button>
                    </form>
                    <div class="alert alert-light border small">
                      Lista independiente de Caja Admin (no afecta los métodos de cajero).
                      Para dejar de usarlo, desactivalo: el historial conserva el nombre.
                    </div>
                  </div>
                  <div class="col-lg-7">
                    <h6 class="text-muted mb-2"><i class="fas fa-list"></i> Métodos configurados</h6>
                    <?php if (empty($metodosPagoAdminTodos)): ?>
                      <div class="text-muted text-center py-3">Sin métodos cargados.</div>
                    <?php else: ?>
                      <div class="table-responsive">
                        <table class="table table-sm table-hover">
                          <thead class="thead-light">
                            <tr><th>Orden</th><th>Nombre</th><th>Código</th><th>Estado</th><th></th></tr>
                          </thead>
                          <tbody>
                            <?php foreach ($metodosPagoAdminTodos as $mm): ?>
                              <?php $activoMm = (int)($mm['activo'] ?? 0) === 1; ?>
                              <tr class="<?= $activoMm ? '' : 'table-secondary text-muted' ?>">
                                <td colspan="5" class="p-2">
                                  <form method="POST" class="form-inline flex-wrap align-items-end">
                                    <input type="hidden" name="accion" value="metodo_editar">
                                    <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                                    <div class="form-group mr-2 mb-1">
                                      <label class="mr-1 small">Orden</label>
                                      <input type="number" name="orden_metodo" class="form-control form-control-sm" style="width:80px" value="<?= (int)$mm['orden'] ?>">
                                    </div>
                                    <div class="form-group mr-2 mb-1">
                                      <label class="mr-1 small">Nombre</label>
                                      <input type="text" name="nombre_metodo" class="form-control form-control-sm" maxlength="100" value="<?= htmlspecialchars((string)$mm['nombre']) ?>" required>
                                    </div>
                                    <span class="badge badge-light mr-2 mb-1"><?= htmlspecialchars((string)$mm['codigo']) ?></span>
                                    <?php if ($activoMm): ?>
                                      <span class="badge badge-success mr-2 mb-1">Activo</span>
                                    <?php else: ?>
                                      <span class="badge badge-secondary mr-2 mb-1">Inactivo</span>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-xs btn-outline-primary mr-1 mb-1">Guardar</button>
                                  </form>
                                  <form method="POST" class="d-inline">
                                    <input type="hidden" name="accion" value="metodo_toggle">
                                    <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                                    <input type="hidden" name="activo" value="<?= $activoMm ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-xs <?= $activoMm ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                                      <?= $activoMm ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                  </form>
                                </td>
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
              <div class="tab-pane fade<?= $tabActiva === 'cierre' ? ' show active' : '' ?>" id="tab-cierre" role="tabpanel">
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
        infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success"></i> <strong>Le debemos:</strong> -' + fmtN(Math.abs(saldo));
      } else if (saldo > 0) {
        infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-danger"></i> <strong>Nos deben:</strong> ' + fmtN(saldo);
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

function anularCobroCliente(idCobro, nombreCliente, monto) {
  var motivo = prompt('Motivo de anulación del cobro a ' + nombreCliente + ' por $' + Number(monto).toFixed(2) + ':');
  if (motivo === null) return;
  motivo = String(motivo).trim();
  if (!motivo) {
    alert('Debés indicar un motivo para anular el cobro.');
    return;
  }
  if (!confirm('¿Anular este cobro? Quedará el rastro y se revertirá la cuenta corriente. No sumará en la caja.')) {
    return;
  }
  var form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';
  function addField(name, value) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  }
  addField('accion', 'anular_cobro');
  addField('caja_tab', 'cobros');
  addField('idCobro', String(idCobro));
  addField('motivo_anulacion', motivo);
  document.body.appendChild(form);
  form.submit();
}

function anularMovimientoCaja(idMov, tipo, monto, esCargoCta) {
  esCargoCta = !!esCargoCta;
  var label = esCargoCta ? 'cargo de cuenta corriente' : ((tipo === 'ingreso') ? 'ingreso' : 'egreso');
  var motivo = prompt('Motivo de anulación del ' + label + ' por $' + Number(monto).toFixed(2) + ':');
  if (motivo === null) return;
  motivo = String(motivo).trim();
  if (!motivo) {
    alert('Debés indicar un motivo para anular el movimiento.');
    return;
  }
  var msgConfirm = esCargoCta
    ? '¿Anular este cargo de cuenta corriente? Quedará el rastro y se revertirá el saldo del cliente.'
    : ('¿Anular este ' + label + '? Quedará el rastro y no sumará en el cierre de caja.');
  if (!confirm(msgConfirm)) {
    return;
  }
  var form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';
  function addField(name, value) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  }
  addField('accion', 'anular_movimiento');
  addField('caja_tab', 'movimientos');
  addField('id_movimiento', String(idMov));
  addField('motivo_anulacion', motivo);
  document.body.appendChild(form);
  form.submit();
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


      <div class="card card-outline card-secondary mt-3">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-credit-card"></i> Métodos de pago (Caja Admin)</h3>
          <div class="card-tools"><span class="badge badge-light">Independientes de cajero</span></div>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <form method="POST">
                <input type="hidden" name="accion" value="metodo_alta">
                <div class="form-group">
                  <label>Nuevo método</label>
                  <input type="text" name="nombre_metodo" class="form-control" maxlength="100" required placeholder="Ej: Mercado Pago">
                </div>
                <div class="form-group">
                  <label>Orden</label>
                  <input type="number" name="orden_metodo" class="form-control" min="0" value="0">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Agregar</button>
              </form>
            </div>
            <div class="col-md-8">
              <div class="table-responsive">
                <table class="table table-sm mb-0">
                  <thead><tr><th>Orden</th><th>Nombre</th><th>Estado</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($metodosPagoAdminTodos as $mm): ?>
                      <?php $activoMm = (int)($mm['activo'] ?? 0) === 1; ?>
                      <tr class="<?= $activoMm ? '' : 'text-muted' ?>">
                        <td><?= (int)$mm['orden'] ?></td>
                        <td><?= htmlspecialchars((string)$mm['nombre']) ?></td>
                        <td><?= $activoMm ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-secondary">Inactivo</span>' ?></td>
                        <td>
                          <form method="POST" class="d-inline">
                            <input type="hidden" name="accion" value="metodo_toggle">
                            <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                            <input type="hidden" name="activo" value="<?= $activoMm ? 0 : 1 ?>">
                            <button class="btn btn-xs btn-outline-secondary" type="submit"><?= $activoMm ? 'Desactivar' : 'Activar' ?></button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <small class="text-muted">Con la caja abierta también podés editar nombres/orden en la pestaña Métodos de pago.</small>
            </div>
          </div>
        </div>
      </div>

<?php include('inc/footer.php'); ?>
