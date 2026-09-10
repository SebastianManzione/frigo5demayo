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

if (isset($_SESSION['caja_admin_flash_ok'])) {
    $msgOk = (string)$_SESSION['caja_admin_flash_ok'];
    unset($_SESSION['caja_admin_flash_ok']);
}
if (isset($_SESSION['caja_admin_flash_err'])) {
    $msgErr = (string)$_SESSION['caja_admin_flash_err'];
    unset($_SESSION['caja_admin_flash_err']);
}
$ticketAutoPrint = null;
if (isset($_SESSION['caja_admin_ticket_mov'])) {
    $ticketAutoPrint = $_SESSION['caja_admin_ticket_mov'];
    unset($_SESSION['caja_admin_ticket_mov']);
}

// Token anti-duplicación para prevenir reenvíos por F5 o doble click
if (empty($_SESSION['caja_admin_form_token'])) {
    $_SESSION['caja_admin_form_token'] = bin2hex(random_bytes(16));
}
$formToken = $_SESSION['caja_admin_form_token'];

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
    if (!in_array('subtransferencias_json', $mapCobros, true)) {
        $pdo->exec("ALTER TABLE cobros_clientes ADD COLUMN subtransferencias_json TEXT NULL DEFAULT NULL");
    }

    // tabla de sub-transferencias desglosadas por cobro
    $pdo->exec("CREATE TABLE IF NOT EXISTS cobros_clientes_subtransferencias (
        idSubtransferencia INT(11) NOT NULL AUTO_INCREMENT,
        idCobro            INT(11) NOT NULL,
        monto              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nro_comprobante    VARCHAR(150) DEFAULT NULL,
        banco_origen       VARCHAR(150) DEFAULT NULL,
        observacion        VARCHAR(500) DEFAULT NULL,
        fecha              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSubtransferencia),
        INDEX idx_cobro (idCobro)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // Asegurar columna subtransferencias_json y tabla pagos_proveedores_subtransferencias
    $colsPagCheck = $pdo->query("SHOW COLUMNS FROM pagos_proveedores LIKE 'subtransferencias_json'")->fetchColumn();
    if (!$colsPagCheck) {
        $pdo->exec("ALTER TABLE pagos_proveedores ADD COLUMN subtransferencias_json TEXT NULL DEFAULT NULL");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS pagos_proveedores_subtransferencias (
        idSubtransferencia INT(11) NOT NULL AUTO_INCREMENT,
        idPago             INT(11) NOT NULL,
        monto              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nro_comprobante    VARCHAR(150) DEFAULT NULL,
        banco_origen       VARCHAR(150) DEFAULT NULL,
        observacion        VARCHAR(500) DEFAULT NULL,
        fecha              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSubtransferencia),
        INDEX idx_pago (idPago)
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
    $postToken = trim((string)($_POST['form_token'] ?? ''));

    // Validar token anti-duplicación si viene presente
    if ($postToken !== '') {
        if (!isset($_SESSION['caja_admin_processed_tokens'])) {
            $_SESSION['caja_admin_processed_tokens'] = [];
        }
        if (in_array($postToken, $_SESSION['caja_admin_processed_tokens'], true)) {
            $_SESSION['caja_admin_flash_err'] = 'Esta operación ya fue procesada anteriormente.';
            $tabRedirect = trim((string)($_POST['caja_tab'] ?? ($_GET['tab'] ?? '')));
            $params = [];
            if ($tabRedirect !== '') {
                $params['tab'] = $tabRedirect;
            }
            $redirectUrl = 'caja_admin.php' . (!empty($params) ? '?' . http_build_query($params) : '');
            header("Location: $redirectUrl");
            exit();
        }
        $_SESSION['caja_admin_processed_tokens'][] = $postToken;
        if (count($_SESSION['caja_admin_processed_tokens']) > 100) {
            array_shift($_SESSION['caja_admin_processed_tokens']);
        }
        $_SESSION['caja_admin_form_token'] = bin2hex(random_bytes(16));
    }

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
            // Total tiradas aprobadas en el turno (efectivo vs total) - SOLO CONFIRMADAS
            $stTirEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS total FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_admin_control=:t AND m.estado='confirmado' AND m.tipo='tirada_buzon' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
            $stTirEf->execute([':t' => $idTurno]);
            $totalTiradasEfectivo = round((float)($stTirEf->fetch()['total'] ?? 0), 2);

            $stTir = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_admin_control=:t AND estado='confirmado' AND tipo='tirada_buzon'");
            $stTir->execute([':t' => $idTurno]);
            $totalTiradas = round((float)($stTir->fetch()['total'] ?? 0), 2);

            // Total pagos a proveedores (efectivo vs total)
            $stPagEf = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_proveedores WHERE id_turno_admin=:t AND (LOWER(TRIM(COALESCE(metodo_pago,''))) IN ('efectivo','cash','') OR metodo_pago IS NULL)");
            $stPagEf->execute([':t' => $idTurno]);
            $totalPagosEfectivo = round((float)($stPagEf->fetch()['total'] ?? 0), 2);

            $stPag = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM pagos_proveedores WHERE id_turno_admin=:t");
            $stPag->execute([':t' => $idTurno]);
            $totalPagos = round((float)($stPag->fetch()['total'] ?? 0), 2);

            // Total cobros a clientes (efectivo vs total) - SOLO ACTIVOS
            $stCobEf = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM cobros_clientes WHERE id_turno_admin=:t AND COALESCE(estado,'activo')='activo' AND (LOWER(TRIM(COALESCE(metodo_pago,''))) IN ('efectivo','cash','') OR metodo_pago IS NULL)");
            $stCobEf->execute([':t' => $idTurno]);
            $totalCobrosEfectivo = round((float)($stCobEf->fetch()['total'] ?? 0), 2);

            $stCob = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM cobros_clientes WHERE id_turno_admin=:t AND COALESCE(estado,'activo')='activo'");
            $stCob->execute([':t' => $idTurno]);
            $totalCobros = round((float)($stCob->fetch()['total'] ?? 0), 2);

            // Manual ingresos (efectivo vs total) - SOLO CONFIRMADOS DE CAJA ADMIN
            $stIngEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS total FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_caja=:t AND m.estado='confirmado' AND m.tipo='ingreso' AND COALESCE(m.referencia,'') NOT LIKE 'CTACTE-%' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
            $stIngEf->execute([':t' => $idTurno]);
            $totalIngresosEfectivo = round((float)($stIngEf->fetch()['total'] ?? 0), 2);

            $stIng = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='ingreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
            $stIng->execute([':t' => $idTurno]);
            $totalIngresos = round((float)($stIng->fetch()['total'] ?? 0), 2);

            // Manual egresos (efectivo vs total) - SOLO CONFIRMADOS DE CAJA ADMIN
            $stEgrEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS total FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_caja=:t AND m.estado='confirmado' AND m.tipo='egreso' AND COALESCE(m.referencia,'') NOT LIKE 'CTACTE-%' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
            $stEgrEf->execute([':t' => $idTurno]);
            $totalEgresosEfectivo = round((float)($stEgrEf->fetch()['total'] ?? 0), 2);

            $stEgr = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM balmanz_movimientos_caja WHERE id_turno_caja=:t AND estado='confirmado' AND tipo='egreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
            $stEgr->execute([':t' => $idTurno]);
            $totalEgresos = round((float)($stEgr->fetch()['total'] ?? 0), 2);

            // Efectivo físico esperado en el cajón de la administración
            $efectivoSistema = round($totalTiradasEfectivo + $totalCobrosEfectivo + $totalIngresosEfectivo - $totalPagosEfectivo - $totalEgresosEfectivo, 2);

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
        if ($st->rowCount() > 0) {
            $msgOk = labelTipoMovimientoCajaAdmin($tipoMov) . ' aprobado.';
            $stInfoMov = $pdo->prepare("SELECT m.*, u.nombre as nombre_cajero FROM balmanz_movimientos_caja m LEFT JOIN usuarios u ON u.idUsuario = m.id_cajero WHERE m.id_movimiento = :id LIMIT 1");
            $stInfoMov->execute([':id' => $idMov]);
            $infoMov = $stInfoMov->fetch(PDO::FETCH_ASSOC);
            if ($infoMov) {
                $_SESSION['caja_admin_ticket_mov'] = [
                    'tipo_ticket' => ($tipoMov === 'tirada_buzon' ? 'tirada_buzon' : 'movimiento_manual'),
                    'id_movimiento' => $idMov,
                    'tipo' => $tipoMov,
                    'numero_sobre' => (int)($infoMov['numero_sobre'] ?? 0),
                    'monto' => (float)($infoMov['monto'] ?? 0),
                    'cajero' => (string)($infoMov['nombre_cajero'] ?? 'Cajero'),
                    'turno_cajero' => (int)($infoMov['id_turno_caja'] ?? 0),
                    'metodo_nombre' => 'Efectivo',
                    'concepto' => (string)($infoMov['descripcion'] ?: ($tipoMov === 'tirada_buzon' ? 'Tirada a buzón confirmada' : 'Movimiento aprobado')),
                    'observacion' => $obs,
                    'fecha' => date('d/m/Y H:i'),
                    'usuario' => $_SESSION['login']['nombre'] ?? $nombreAdmin,
                    'turno' => $idTA
                ];
            }
        } else {
            $msgOk = 'No se pudo aprobar (ya controlado).';
        }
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

        // Procesar sub-transferencias desglosadas en pago
        $subMontosPag = $_POST['pag_sub_monto'] ?? [];
        $subCompsPag  = $_POST['pag_sub_comprobante'] ?? [];
        $subBancsPag  = $_POST['pag_sub_banco'] ?? [];

        $listSubPag = [];
        if (is_array($subMontosPag)) {
          foreach ($subMontosPag as $idxSub => $valSubMonto) {
            $mSub = round((float)str_replace(',', '.', $valSubMonto), 2);
            if ($mSub > 0) {
              $listSubPag[] = [
                'monto' => $mSub,
                'nro_comprobante' => trim((string)($subCompsPag[$idxSub] ?? '')),
                'banco_origen' => trim((string)($subBancsPag[$idxSub] ?? ''))
              ];
            }
          }
        }

        if (!empty($listSubPag)) {
          $sumSubPag = array_sum(array_column($listSubPag, 'monto'));
          if ($monto <= 0 || abs($monto - $sumSubPag) > 0.01) {
            $monto = round($sumSubPag, 2);
          }
        }

        // Obtener turno abierto (puede pagarse sin turno si no hay uno abierto, pero el turno lo agrupa)
        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : null;

        if ($idProv <= 0) {
            $msgErr = 'Seleccioná un proveedor.';
        } elseif ($monto <= 0) {
            $msgErr = 'El monto del pago debe ser mayor a cero.';
        } elseif (!$idTurnoActual) {
            $msgErr = 'Abrí la caja antes de registrar pagos.';
        } else {
            if ($concepto === '') {
              $concepto = !empty($listSubPag)
                ? ('Pago desglosado (' . count($listSubPag) . ' sub-transferencias)')
                : 'Pago a proveedor';
            }
            try {
                $pdo->prepare("INSERT INTO pagos_proveedores (idProveedor, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin) VALUES (:p,:m,:c,:met,:u,:n,:t)")
                    ->execute([':p' => $idProv, ':m' => $monto, ':c' => $concepto, ':met' => $metodo, ':u' => $idAdmin, ':n' => $nombreAdmin, ':t' => $idTurnoActual]);

                $idPago = (int)$pdo->lastInsertId();

                if (!empty($listSubPag)) {
                  $jsonSubPag = json_encode($listSubPag, JSON_UNESCAPED_UNICODE);
                  $pdo->prepare("UPDATE pagos_proveedores SET subtransferencias_json = :json WHERE idPago = :id")
                      ->execute([':json' => $jsonSubPag, ':id' => $idPago]);

                  $stInsSubP = $pdo->prepare("INSERT INTO pagos_proveedores_subtransferencias (idPago, monto, nro_comprobante, banco_origen) VALUES (:idPago, :m, :comp, :banc)");
                  foreach ($listSubPag as $subItem) {
                    $stInsSubP->execute([
                      ':idPago' => $idPago,
                      ':m' => $subItem['monto'],
                      ':comp' => $subItem['nro_comprobante'],
                      ':banc' => $subItem['banco_origen']
                    ]);
                  }
                }

                $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES (:p,0,:h,:c,:u)")
                    ->execute([':p' => $idProv, ':h' => $monto, ':c' => $concepto . ' [' . $metodo . ']', ':u' => $idAdmin]);

                $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :m, 2) WHERE idProveedor = :p")
                    ->execute([':m' => $monto, ':p' => $idProv]);

                $msgOk = 'Pago a proveedor registrado.';

                $stSaldoProv = $pdo->prepare("SELECT nombre, saldoCtaCte FROM proveedores WHERE idProveedor = :p LIMIT 1");
                $stSaldoProv->execute([':p' => $idProv]);
                $rowProv = $stSaldoProv->fetch(PDO::FETCH_ASSOC);
                $nombreProv = (string)($rowProv['nombre'] ?? 'Proveedor');
                $saldoNuevoProv = (float)($rowProv['saldoCtaCte'] ?? 0);
                $saldoAntProv = $saldoNuevoProv - $monto;

                $_SESSION['caja_admin_ticket_mov'] = [
                    'tipo_ticket' => 'pago_proveedor',
                    'id_pago' => $idPago,
                    'nombre_proveedor' => $nombreProv,
                    'monto' => $monto,
                    'saldo_anterior' => $saldoAntProv,
                    'saldo_nuevo' => $saldoNuevoProv,
                    'metodo_nombre' => $metodo,
                    'concepto' => $concepto,
                    'fecha' => date('d/m/Y H:i'),
                    'usuario' => $_SESSION['login']['nombre'] ?? $nombreAdmin,
                    'turno' => $idTurnoActual,
                    'subtransferencias' => $listSubPag
                ];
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

        // Procesar sub-transferencias si se enviaron desglosadas
        $subMontos = $_POST['sub_monto'] ?? [];
        $subComps  = $_POST['sub_comprobante'] ?? [];
        $subBancs  = $_POST['sub_banco'] ?? [];

        $listSub = [];
        if (is_array($subMontos)) {
          foreach ($subMontos as $idxSub => $valSubMonto) {
            $mSub = round((float)str_replace(',', '.', $valSubMonto), 2);
            if ($mSub > 0) {
              $listSub[] = [
                'monto' => $mSub,
                'nro_comprobante' => trim((string)($subComps[$idxSub] ?? '')),
                'banco_origen' => trim((string)($subBancs[$idxSub] ?? ''))
              ];
            }
          }
        }

        if (!empty($listSub)) {
          $sumSub = array_sum(array_column($listSub, 'monto'));
          if ($monto <= 0 || abs($monto - $sumSub) > 0.01) {
            $monto = round($sumSub, 2);
          }
        }

        $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stTA->execute([':id' => $idAdmin]);
        $taRow = $stTA->fetch();
        $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : null;

        if ($idCli <= 0) {
            $msgErr = 'Seleccioná un cliente.';
        } elseif ($monto <= 0) {
            $msgErr = 'El monto del cobro debe ser mayor a cero.';
        } elseif (!$idTurnoActual) {
            $msgErr = 'Abrí la caja antes de registrar cobros.';
        } else {
            if ($concepto === '') {
              $concepto = !empty($listSub)
                ? ('Cobro desglosado (' . count($listSub) . ' sub-transferencias)')
                : 'Cobro a cliente';
            }
            try {
                $pdo->prepare("INSERT INTO cobros_clientes (idCliente, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin, estado) VALUES (:c,:m,:conc,:met,:u,:n,:t,'activo')")
                    ->execute([':c' => $idCli, ':m' => $monto, ':conc' => $concepto, ':met' => $metodo, ':u' => $idAdmin, ':n' => $nombreAdmin, ':t' => $idTurnoActual]);

              $idCobro = (int)$pdo->lastInsertId();

              if (!empty($listSub)) {
                $jsonSub = json_encode($listSub, JSON_UNESCAPED_UNICODE);
                $pdo->prepare("UPDATE cobros_clientes SET subtransferencias_json = :json WHERE idCobro = :id")
                    ->execute([':json' => $jsonSub, ':id' => $idCobro]);

                $stInsSub = $pdo->prepare("INSERT INTO cobros_clientes_subtransferencias (idCobro, monto, nro_comprobante, banco_origen) VALUES (:idCobro, :m, :comp, :banc)");
                foreach ($listSub as $subItem) {
                  $stInsSub->execute([
                    ':idCobro' => $idCobro,
                    ':m' => $subItem['monto'],
                    ':comp' => $subItem['nro_comprobante'],
                    ':banc' => $subItem['banco_origen']
                  ]);
                }
              }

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

                $stSaldoCli = $pdo->prepare("SELECT nombre, saldoCtaCte FROM clientes WHERE idCliente = :c LIMIT 1");
                $stSaldoCli->execute([':c' => $idCli]);
                $rowCli = $stSaldoCli->fetch(PDO::FETCH_ASSOC);
                $nombreCli = (string)($rowCli['nombre'] ?? 'Cliente');
                $saldoNuevoCli = (float)($rowCli['saldoCtaCte'] ?? 0);
                $saldoAntCli = $saldoNuevoCli + $monto;

                $_SESSION['caja_admin_ticket_mov'] = [
                    'tipo_ticket' => 'cobro_cliente',
                    'id_cobro' => $idCobro,
                    'nombre_cliente' => $nombreCli,
                    'monto' => $monto,
                    'saldo_anterior' => $saldoAntCli,
                    'saldo_nuevo' => $saldoNuevoCli,
                    'metodo_nombre' => $metodo,
                    'concepto' => $concepto,
                    'fecha' => date('d/m/Y H:i'),
                    'usuario' => $_SESSION['login']['nombre'] ?? $nombreAdmin,
                    'turno' => $idTurnoActual,
                    'subtransferencias' => $listSub
                ];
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
            $idMovInsertado = (int)$pdo->lastInsertId();

            $msgOk = 'Movimiento registrado.';
            $_SESSION['caja_admin_ticket_mov'] = [
              'id_movimiento' => $idMovInsertado,
              'tipo' => $tipoMov,
              'monto' => $montoMov,
              'metodo' => $metodo,
              'concepto' => $concepto,
              'fecha' => date('d/m/Y H:i'),
              'usuario' => $_SESSION['login']['nombre'] ?? 'Administrador',
              'turno' => $idTurnoActual,
            ];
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

    // ── Reabrir turno/caja cerrada ──
    if ($accion === 'reabrir_turno' || $accion === 'reabrir_caja') {
        $idTurnoReabrir = (int)($_POST['id_turno'] ?? 0);
        if ($idTurnoReabrir <= 0) {
            $msgErr = 'Seleccioná un ID de turno válido.';
        } else {
            $stOpen = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon' LIMIT 1");
            $stOpen->execute([':id' => $idAdmin]);
            $turnoAbiertoYa = $stOpen->fetch();

            if ($turnoAbiertoYa && (int)$turnoAbiertoYa['id_turno_caja'] !== $idTurnoReabrir) {
                $msgErr = 'Primero debés cerrar la caja abierta actual (#' . (int)$turnoAbiertoYa['id_turno_caja'] . ') para reabrir la caja #' . $idTurnoReabrir . '.';
            } else {
                $stReab = $pdo->prepare("UPDATE balmanz_caja_turnos SET estado='abierto', closed_at=NULL WHERE id_turno_caja=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon'");
                $stReab->execute([':id' => $idTurnoReabrir]);
                if ($stReab->rowCount() > 0) {
                    $msgOk = 'La caja #' . $idTurnoReabrir . ' ha sido reabierta exitosamente. Ahora podés modificar o corregir sus movimientos.';
                } else {
                    $msgErr = 'No se pudo reabrir la caja #' . $idTurnoReabrir . ' (quizás ya estaba abierta).';
                }
            }
        }
    }

    // ── Editar cobro a cliente ──
    if ($accion === 'editar_cobro') {
        $idCobro = (int)($_POST['id_registro'] ?? 0);
        $nuevoMonto = round((float)str_replace(',', '.', $_POST['monto'] ?? '0'), 2);
        $nuevoMetodo = cajaAdminNormalizarMetodo($pdo, trim((string)($_POST['metodo_pago'] ?? 'Efectivo')));
        $nuevoConcepto = trim((string)($_POST['concepto'] ?? ''));

        // Procesar sub-transferencias desglosadas al editar
        $subMontosEdit = $_POST['edit_sub_monto'] ?? [];
        $subCompsEdit  = $_POST['edit_sub_comprobante'] ?? [];
        $subBancsEdit  = $_POST['edit_sub_banco'] ?? [];

        $listSubEdit = [];
        if (is_array($subMontosEdit)) {
          foreach ($subMontosEdit as $idxSub => $valSubMonto) {
            $mSub = round((float)str_replace(',', '.', $valSubMonto), 2);
            if ($mSub > 0) {
              $listSubEdit[] = [
                'monto' => $mSub,
                'nro_comprobante' => trim((string)($subCompsEdit[$idxSub] ?? '')),
                'banco_origen' => trim((string)($subBancsEdit[$idxSub] ?? ''))
              ];
            }
          }
        }

        if (!empty($listSubEdit)) {
          $sumSubEdit = array_sum(array_column($listSubEdit, 'monto'));
          $nuevoMonto = round($sumSubEdit, 2);
        }

        if ($idCobro <= 0 || $nuevoMonto <= 0) {
            $msgErr = 'Datos de cobro inválidos.';
        } else {
            $stCob = $pdo->prepare("SELECT * FROM cobros_clientes WHERE idCobro = :id LIMIT 1");
            $stCob->execute([':id' => $idCobro]);
            $cobroOrig = $stCob->fetch(PDO::FETCH_ASSOC);

            if (!$cobroOrig) {
                $msgErr = 'Cobro no encontrado.';
            } else {
                $montoViejo = round((float)($cobroOrig['monto'] ?? 0), 2);
                $idCli = (int)($cobroOrig['idCliente'] ?? 0);
                $difMonto = round($montoViejo - $nuevoMonto, 2);

                $jsonSubEdit = !empty($listSubEdit) ? json_encode($listSubEdit, JSON_UNESCAPED_UNICODE) : null;

                $pdo->beginTransaction();
                try {
                    $stUpdCob = $pdo->prepare("UPDATE cobros_clientes SET monto = :m, metodo_pago = :met, concepto = :conc, subtransferencias_json = :json WHERE idCobro = :id");
                    $stUpdCob->execute([':m' => $nuevoMonto, ':met' => $nuevoMetodo, ':conc' => $nuevoConcepto, ':json' => $jsonSubEdit, ':id' => $idCobro]);

                    // Actualizar filas en tabla de subtransferencias
                    $pdo->prepare("DELETE FROM cobros_clientes_subtransferencias WHERE idCobro = :id")->execute([':id' => $idCobro]);
                    if (!empty($listSubEdit)) {
                      $stInsSub = $pdo->prepare("INSERT INTO cobros_clientes_subtransferencias (idCobro, monto, nro_comprobante, banco_origen) VALUES (:idCobro, :m, :comp, :banc)");
                      foreach ($listSubEdit as $subItem) {
                        $stInsSub->execute([
                          ':idCobro' => $idCobro,
                          ':m' => $subItem['monto'],
                          ':comp' => $subItem['nro_comprobante'],
                          ':banc' => $subItem['banco_origen']
                        ]);
                      }
                    }

                    $refCob = 'COB-' . $idCobro;
                    $conceptoCta = ($nuevoConcepto !== '' ? $nuevoConcepto : 'Cobro a cliente') . ' [' . $nuevoMetodo . ']';
                    $stCta = $pdo->prepare("UPDATE ctacte SET haber = :m, concepto = :conc WHERE idCliente = :c AND referencia = :ref AND origen = 'cobro_admin'");
                    $stCta->execute([':m' => $nuevoMonto, ':conc' => $conceptoCta, ':c' => $idCli, ':ref' => $refCob]);

                    if ($difMonto != 0 && $idCli > 0) {
                        $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :dif, 2) WHERE idCliente = :c")
                            ->execute([':dif' => $difMonto, ':c' => $idCli]);
                    }

                    $pdo->commit();
                    $msgOk = 'Cobro #' . $idCobro . ' modificado correctamente' . (!empty($listSubEdit) ? (' con ' . count($listSubEdit) . ' sub-transferencia(s).') : '.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msgErr = 'Error al editar cobro: ' . htmlspecialchars($e->getMessage());
                }
            }
        }
    }

    // ── Editar pago a proveedor ──
    if ($accion === 'editar_pago') {
        $idPago = (int)($_POST['id_registro'] ?? 0);
        $nuevoMonto = round((float)str_replace(',', '.', $_POST['monto'] ?? '0'), 2);
        $nuevoMetodo = cajaAdminNormalizarMetodo($pdo, trim((string)($_POST['metodo_pago'] ?? 'Efectivo')));
        $nuevoConcepto = trim((string)($_POST['concepto'] ?? ''));

        // Procesar sub-transferencias desglosadas al editar pago
        $subMontosEdit = $_POST['edit_sub_monto'] ?? [];
        $subCompsEdit  = $_POST['edit_sub_comprobante'] ?? [];
        $subBancsEdit  = $_POST['edit_sub_banco'] ?? [];

        $listSubEdit = [];
        if (is_array($subMontosEdit)) {
          foreach ($subMontosEdit as $idxSub => $valSubMonto) {
            $mSub = round((float)str_replace(',', '.', $valSubMonto), 2);
            if ($mSub > 0) {
              $listSubEdit[] = [
                'monto' => $mSub,
                'nro_comprobante' => trim((string)($subCompsEdit[$idxSub] ?? '')),
                'banco_origen' => trim((string)($subBancsEdit[$idxSub] ?? ''))
              ];
            }
          }
        }

        if (!empty($listSubEdit)) {
          $sumSubEdit = array_sum(array_column($listSubEdit, 'monto'));
          $nuevoMonto = round($sumSubEdit, 2);
        }

        if ($idPago <= 0 || $nuevoMonto <= 0) {
            $msgErr = 'Datos de pago inválidos.';
        } else {
            $stPag = $pdo->prepare("SELECT * FROM pagos_proveedores WHERE idPago = :id LIMIT 1");
            $stPag->execute([':id' => $idPago]);
            $pagOrig = $stPag->fetch(PDO::FETCH_ASSOC);

            if (!$pagOrig) {
                $msgErr = 'Pago no encontrado.';
            } else {
                $montoViejo = round((float)($pagOrig['monto'] ?? 0), 2);
                $idProv = (int)($pagOrig['idProveedor'] ?? 0);
                $difMonto = round($nuevoMonto - $montoViejo, 2);
                $jsonSubEdit = !empty($listSubEdit) ? json_encode($listSubEdit, JSON_UNESCAPED_UNICODE) : null;

                $pdo->beginTransaction();
                try {
                    $stUpdPag = $pdo->prepare("UPDATE pagos_proveedores SET monto = :m, metodo_pago = :met, concepto = :conc, subtransferencias_json = :json WHERE idPago = :id");
                    $stUpdPag->execute([':m' => $nuevoMonto, ':met' => $nuevoMetodo, ':conc' => $nuevoConcepto, ':json' => $jsonSubEdit, ':id' => $idPago]);

                    // Actualizar filas en tabla de subtransferencias de pago
                    $pdo->prepare("DELETE FROM pagos_proveedores_subtransferencias WHERE idPago = :id")->execute([':id' => $idPago]);
                    if (!empty($listSubEdit)) {
                      $stInsSubP = $pdo->prepare("INSERT INTO pagos_proveedores_subtransferencias (idPago, monto, nro_comprobante, banco_origen) VALUES (:idPago, :m, :comp, :banc)");
                      foreach ($listSubEdit as $subItem) {
                        $stInsSubP->execute([
                          ':idPago' => $idPago,
                          ':m' => $subItem['monto'],
                          ':comp' => $subItem['nro_comprobante'],
                          ':banc' => $subItem['banco_origen']
                        ]);
                      }
                    }

                    if ($difMonto != 0 && $idProv > 0) {
                        $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :dif, 2) WHERE idProveedor = :p")
                            ->execute([':dif' => $difMonto, ':p' => $idProv]);
                    }

                    $pdo->commit();
                    $msgOk = 'Pago a proveedor #' . $idPago . ' modificado correctamente' . (!empty($listSubEdit) ? (' con ' . count($listSubEdit) . ' sub-transferencia(s).') : '.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msgErr = 'Error al editar pago: ' . htmlspecialchars($e->getMessage());
                }
            }
        }
    }

    // ── Editar movimiento manual / tirada de buzón ──
    if ($accion === 'editar_movimiento') {
        $idMov = (int)($_POST['id_registro'] ?? 0);
        $nuevoMonto = round((float)str_replace(',', '.', $_POST['monto'] ?? '0'), 2);
        $nuevoMetodoStr = trim((string)($_POST['metodo_pago'] ?? 'Efectivo'));
        $nuevoConcepto = trim((string)($_POST['concepto'] ?? ''));
        $nuevoEstado = trim((string)($_POST['estado_mov'] ?? 'confirmado'));

        if ($idMov <= 0 || $nuevoMonto <= 0) {
            $msgErr = 'Datos de movimiento inválidos.';
        } else {
            try {
                $idMetodoPago = null;
                $stMetodo = $pdo->prepare("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE activo=1 AND (LOWER(nombre)=LOWER(:m) OR LOWER(codigo)=LOWER(:m)) LIMIT 1");
                $stMetodo->execute([':m' => $nuevoMetodoStr]);
                $rowMetodo = $stMetodo->fetch();
                if ($rowMetodo) {
                    $idMetodoPago = (int)$rowMetodo['id_metodo_pago'];
                }

                $stUpdMov = $pdo->prepare("UPDATE balmanz_movimientos_caja 
                    SET monto = :m, id_metodo_pago = :idmet, descripcion = :des, estado = :est 
                    WHERE id_movimiento = :id");
                $stUpdMov->execute([
                    ':m' => $nuevoMonto,
                    ':idmet' => $idMetodoPago,
                    ':des' => $nuevoConcepto !== '' ? $nuevoConcepto : 'Movimiento modificado',
                    ':est' => in_array($nuevoEstado, ['confirmado','pendiente','rechazado'], true) ? $nuevoEstado : 'confirmado',
                    ':id' => $idMov
                ]);
                $msgOk = 'Movimiento #' . $idMov . ' modificado correctamente.';
            } catch (Exception $e) {
                $msgErr = 'Error al editar movimiento: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    // ── Eliminar pago a proveedor ──
    if ($accion === 'eliminar_pago' || $accion === 'eliminar_pago_proveedor') {
        $idPagoDel = (int)($_POST['id_pago'] ?? 0);
        if ($idPagoDel <= 0) {
            $msgErr = 'ID de pago inválido.';
        } else {
            $stPagCheck = $pdo->prepare("SELECT * FROM pagos_proveedores WHERE idPago = :id LIMIT 1");
            $stPagCheck->execute([':id' => $idPagoDel]);
            $pagoDelRow = $stPagCheck->fetch(PDO::FETCH_ASSOC);

            if (!$pagoDelRow) {
                $msgErr = 'El pago a proveedor no fue encontrado o ya fue eliminado.';
            } else {
                $montoDel = round((float)($pagoDelRow['monto'] ?? 0), 2);
                $idProvDel = (int)($pagoDelRow['idProveedor'] ?? 0);
                $conceptoDel = (string)($pagoDelRow['concepto'] ?? 'Pago a proveedor');
                $metodoDel = (string)($pagoDelRow['metodo_pago'] ?? 'Efectivo');

                $pdo->beginTransaction();
                try {
                    // 1. Borrar registro de pagos_proveedores
                    $pdo->prepare("DELETE FROM pagos_proveedores WHERE idPago = :id")->execute([':id' => $idPagoDel]);

                    // 2. Insertar movimiento contra-asiento en ctacte_proveedores
                    $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES (:p, :m, 0, :c, :u)")
                        ->execute([
                            ':p' => $idProvDel,
                            ':m' => $montoDel,
                            ':c' => 'Anulación/Eliminación Pago #' . $idPagoDel . ': ' . $conceptoDel . ' [' . $metodoDel . ']',
                            ':u' => $idAdmin
                        ]);

                    // 3. Revertir saldo del proveedor (restar lo que se había sumado como pago)
                    if ($idProvDel > 0 && $montoDel > 0) {
                        $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :m, 2) WHERE idProveedor = :p")
                            ->execute([':m' => $montoDel, ':p' => $idProvDel]);
                    }

                    $pdo->commit();
                    $msgOk = 'Pago a proveedor #' . $idPagoDel . ' por ' . fmtA($montoDel) . ' eliminado correctamente.';
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msgErr = 'Error al eliminar pago a proveedor: ' . htmlspecialchars($e->getMessage());
                }
            }
        }
    }

    // Al finalizar el procesamiento del POST, guardar mensajes en sesión y redirigir (PRG)
    // Esto evita que apretar F5 vuelva a ejecutar o duplicar la operación.
    if ($msgOk !== '') {
        $_SESSION['caja_admin_flash_ok'] = $msgOk;
    }
    if ($msgErr !== '') {
        $_SESSION['caja_admin_flash_err'] = $msgErr;
    }

    $tabRedirect = trim((string)($_POST['caja_tab'] ?? ($_GET['tab'] ?? '')));
    $params = [];
    if ($tabRedirect !== '') {
        $params['tab'] = $tabRedirect;
    }
    $redirectUrl = 'caja_admin.php' . (!empty($params) ? '?' . http_build_query($params) : '');
    header("Location: $redirectUrl");
    exit();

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

        // Tiradas de buzón (total vs efectivo vs otros) - SOLO CONFIRMADAS
        $r = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM balmanz_movimientos_caja WHERE id_turno_admin_control=:id AND estado='confirmado' AND tipo='tirada_buzon'");
        $r->execute([':id' => $idTA]);
        $rx = $r->fetch();

        $rEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS t FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_admin_control=:id AND m.estado='confirmado' AND m.tipo='tirada_buzon' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
        $rEf->execute([':id' => $idTA]);
        $tTirEf = (float)($rEf->fetch()['t'] ?? 0);

        $totTiradas = [
          'cantidad' => (int)$rx['c'],
          'total' => (float)$rx['t'],
          'efectivo' => $tTirEf,
          'otros' => round((float)$rx['t'] - $tTirEf, 2)
        ];

        // Pagos a proveedores (total vs efectivo vs otros)
        $r2 = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM pagos_proveedores WHERE id_turno_admin=:id");
        $r2->execute([':id' => $idTA]);
        $rx2 = $r2->fetch();

        $r2Ef = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS t FROM pagos_proveedores WHERE id_turno_admin=:id AND (LOWER(TRIM(COALESCE(metodo_pago,''))) IN ('efectivo','cash','') OR metodo_pago IS NULL)");
        $r2Ef->execute([':id' => $idTA]);
        $tPagEf = (float)($r2Ef->fetch()['t'] ?? 0);

        $totPagos = [
          'cantidad' => (int)$rx2['c'],
          'total' => (float)$rx2['t'],
          'efectivo' => $tPagEf,
          'otros' => round((float)$rx2['t'] - $tPagEf, 2)
        ];

        // Cobros a clientes (total vs efectivo vs otros) - SOLO ACTIVOS
        $r3 = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM cobros_clientes WHERE id_turno_admin=:id AND COALESCE(estado,'activo')='activo'");
        $r3->execute([':id' => $idTA]);
        $rx3 = $r3->fetch();

        $r3Ef = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS t FROM cobros_clientes WHERE id_turno_admin=:id AND COALESCE(estado,'activo')='activo' AND (LOWER(TRIM(COALESCE(metodo_pago,''))) IN ('efectivo','cash','') OR metodo_pago IS NULL)");
        $r3Ef->execute([':id' => $idTA]);
        $tCobEf = (float)($r3Ef->fetch()['t'] ?? 0);

        $totCobros = [
          'cantidad' => (int)$rx3['c'],
          'total' => (float)$rx3['t'],
          'efectivo' => $tCobEf,
          'otros' => round((float)$rx3['t'] - $tCobEf, 2)
        ];

        // Ingresos manuales (total vs efectivo vs otros) - SOLO CONFIRMADOS DE CAJA ADMIN
        $rIng = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM balmanz_movimientos_caja WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='ingreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
        $rIng->execute([':id' => $idTA]);
        $rxIng = $rIng->fetch();

        $rIngEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS t FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_caja=:id AND m.estado='confirmado' AND m.tipo='ingreso' AND COALESCE(m.referencia,'') NOT LIKE 'CTACTE-%' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
        $rIngEf->execute([':id' => $idTA]);
        $tIngEf = (float)($rIngEf->fetch()['t'] ?? 0);

        $totMovIngresos = [
          'cantidad' => (int)$rxIng['c'],
          'total' => (float)$rxIng['t'],
          'efectivo' => $tIngEf,
          'otros' => round((float)$rxIng['t'] - $tIngEf, 2)
        ];

        // Egresos manuales (total vs efectivo vs otros) - SOLO CONFIRMADOS DE CAJA ADMIN
        $rEgr = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(monto),0) AS t FROM balmanz_movimientos_caja WHERE id_turno_caja=:id AND estado='confirmado' AND tipo='egreso' AND COALESCE(referencia,'') NOT LIKE 'CTACTE-%'");
        $rEgr->execute([':id' => $idTA]);
        $rxEgr = $rEgr->fetch();

        $rEgrEf = $pdo->prepare("SELECT COALESCE(SUM(m.monto),0) AS t FROM balmanz_movimientos_caja m LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago WHERE m.id_turno_caja=:id AND m.estado='confirmado' AND m.tipo='egreso' AND COALESCE(m.referencia,'') NOT LIKE 'CTACTE-%' AND (m.id_metodo_pago IS NULL OR LOWER(TRIM(COALESCE(mp.codigo, mp.nombre, ''))) IN ('efectivo','cash',''))");
        $rEgrEf->execute([':id' => $idTA]);
        $tEgrEf = (float)($rEgrEf->fetch()['t'] ?? 0);

        $totMovEgresos = [
          'cantidad' => (int)$rxEgr['c'],
          'total' => (float)$rxEgr['t'],
          'efectivo' => $tEgrEf,
          'otros' => round((float)$rxEgr['t'] - $tEgrEf, 2)
        ];

        $efectivoEnCaja   = round($totTiradas['efectivo'] + $totCobros['efectivo'] + $totMovIngresos['efectivo'] - $totPagos['efectivo'] - $totMovEgresos['efectivo'], 2);
        $otrosMetodosNeto = round($totCobros['otros'] + $totMovIngresos['otros'] - $totPagos['otros'] - $totMovEgresos['otros'], 2);
        $saldoNeto        = round($efectivoEnCaja + $otrosMetodosNeto, 2);

        $stMovTurno = $pdo->prepare("SELECT id_movimiento, tipo, monto, referencia, descripcion, created_at, estado,
                    anulado_at, anulado_por_nombre, motivo_anulacion
                    FROM balmanz_movimientos_caja
                    WHERE id_turno_caja=:id AND tipo IN ('ingreso','egreso')
                      AND estado IN ('confirmado','anulado')
                    ORDER BY created_at DESC, id_movimiento DESC");
        $stMovTurno->execute([':id' => $idTA]);
        $movimientosTurno = $stMovTurno->fetchAll();

        $stPagT = $pdo->prepare("SELECT pp.idPago, pp.monto, pp.concepto, pp.metodo_pago, pp.nombre_usuario, pp.fecha, pp.subtransferencias_json, p.nombre AS nombre_proveedor
                                  FROM pagos_proveedores pp LEFT JOIN proveedores p ON p.idProveedor = pp.idProveedor
                                  WHERE pp.id_turno_admin=:id ORDER BY pp.fecha DESC");
        $stPagT->execute([':id' => $idTA]);
        $pagosDelTurno = $stPagT->fetchAll(PDO::FETCH_ASSOC);

        $stSubPag = $pdo->prepare("SELECT monto, nro_comprobante, banco_origen FROM pagos_proveedores_subtransferencias WHERE idPago = :id");
        foreach ($pagosDelTurno as &$pgItem) {
          $jsonSub = (string)($pgItem['subtransferencias_json'] ?? '');
          if (empty($jsonSub) || $jsonSub === '[]') {
            $stSubPag->execute([':id' => (int)$pgItem['idPago']]);
            $rowsSubP = $stSubPag->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rowsSubP)) {
              $pgItem['subtransferencias_json'] = json_encode($rowsSubP, JSON_UNESCAPED_UNICODE);
            }
          }
        }
        unset($pgItem);

        $stCobT = $pdo->prepare("SELECT cc.idCobro, cc.monto, cc.concepto, cc.metodo_pago, cc.nombre_usuario, cc.fecha,
                                         COALESCE(cc.estado,'activo') AS estado, cc.anulado_at, cc.anulado_por_nombre, cc.motivo_anulacion, cc.subtransferencias_json,
                                         c.nombre AS nombre_cliente
                                  FROM cobros_clientes cc LEFT JOIN clientes c ON c.idCliente = cc.idCliente
                                  WHERE cc.id_turno_admin=:id ORDER BY cc.fecha DESC");
        $stCobT->execute([':id' => $idTA]);
        $cobrosDelTurno = $stCobT->fetchAll(PDO::FETCH_ASSOC);

        $stSubCob = $pdo->prepare("SELECT monto, nro_comprobante, banco_origen FROM cobros_clientes_subtransferencias WHERE idCobro = :id");
        foreach ($cobrosDelTurno as &$cbItem) {
          $jsonSub = (string)($cbItem['subtransferencias_json'] ?? '');
          if (empty($jsonSub) || $jsonSub === '[]') {
            $stSubCob->execute([':id' => (int)$cbItem['idCobro']]);
            $rowsSubC = $stSubCob->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rowsSubC)) {
              $cbItem['subtransferencias_json'] = json_encode($rowsSubC, JSON_UNESCAPED_UNICODE);
            }
          }
        }
        unset($cbItem);

        // ── Compilar todos los movimientos del turno cronológicamente ──
        $todosMovimientosTurno = [];

        // 1. Tiradas de buzón aprobadas
        $stTirDelTurno = $pdo->prepare("SELECT m.id_movimiento, m.monto, m.referencia, m.descripcion, m.created_at, m.controlado_at,
                                               COALESCE(t.nombre_cajero, CONCAT('Cajero #', m.id_cajero)) AS cajero_nombre,
                                               m.numero_sobre, COALESCE(mp.nombre, 'Efectivo') AS metodo_nombre, COALESCE(mp.codigo, 'efectivo') AS metodo_codigo
                                        FROM balmanz_movimientos_caja m
                                        LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                                        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                        WHERE m.id_turno_admin_control = :id AND m.estado = 'confirmado' AND m.tipo = 'tirada_buzon'");
        $stTirDelTurno->execute([':id' => $idTA]);
        $tiradasDelTurno = $stTirDelTurno->fetchAll();

        foreach ($tiradasDelTurno as $tr) {
          $fechaMov = !empty($tr['controlado_at']) ? $tr['controlado_at'] : $tr['created_at'];
          $metodoNorm = (string)($tr['metodo_nombre'] ?? 'Efectivo');
          $metodoCod  = strtolower(trim((string)($tr['metodo_codigo'] ?? 'efectivo')));
          $esEfectivo = in_array($metodoCod, ['efectivo', 'cash', ''], true);
          $sobreStr   = (int)($tr['numero_sobre'] ?? 0) > 0 ? ('Sobre #' . (int)$tr['numero_sobre']) : '';
          $detStr     = 'Tirada Buzón · ' . (string)($tr['cajero_nombre'] ?? 'Cajero') . ($sobreStr !== '' ? ' (' . $sobreStr . ')' : '');

          $todosMovimientosTurno[] = [
            'id' => 'tirada_' . $tr['id_movimiento'],
            'fecha' => $fechaMov,
            'tipo_codigo' => 'tirada_buzon',
            'tipo_label' => 'Tirada Buzón',
            'tipo_badge' => 'badge-success',
            'involucrado' => (string)($tr['cajero_nombre'] ?? 'Cajero'),
            'detalle' => $detStr,
            'metodo' => $metodoNorm,
            'es_efectivo' => $esEfectivo,
            'es_ingreso' => true,
            'monto' => (float)$tr['monto'],
            'estado' => 'confirmado',
          ];
        }

        // 2. Cobros a Clientes
        foreach ($cobrosDelTurno as $cb) {
          $metodoNorm = (string)($cb['metodo_pago'] ?? 'Efectivo');
          $metodoCod  = strtolower(trim($metodoNorm));
          $esEfectivo = in_array($metodoCod, ['efectivo', 'cash', ''], true);
          $estCobro   = (string)($cb['estado'] ?? 'activo');
          $esAnulado  = ($estCobro === 'anulado');

          $todosMovimientosTurno[] = [
            'id' => 'cobro_' . $cb['idCobro'],
            'fecha' => $cb['fecha'],
            'tipo_codigo' => 'cobro_cliente',
            'tipo_label' => 'Cobro Cliente',
            'tipo_badge' => 'badge-indigo',
            'involucrado' => (string)($cb['nombre_cliente'] ?? 'Cliente'),
            'detalle' => (string)($cb['concepto'] ?? 'Cobro a cliente'),
            'metodo' => $metodoNorm,
            'es_efectivo' => $esEfectivo,
            'es_ingreso' => true,
            'monto' => (float)$cb['monto'],
            'estado' => $estCobro,
            'es_anulado' => $esAnulado,
            'motivo_anulacion' => (string)($cb['motivo_anulacion'] ?? ''),
            'subtransferencias_json' => (string)($cb['subtransferencias_json'] ?? ''),
          ];
        }

        // 3. Pagos a Proveedores
        foreach ($pagosDelTurno as $pg) {
          $metodoNorm = (string)($pg['metodo_pago'] ?? 'Efectivo');
          $metodoCod  = strtolower(trim($metodoNorm));
          $esEfectivo = in_array($metodoCod, ['efectivo', 'cash', ''], true);

          $todosMovimientosTurno[] = [
            'id' => 'pago_' . $pg['idPago'],
            'fecha' => $pg['fecha'],
            'tipo_codigo' => 'pago_proveedor',
            'tipo_label' => 'Pago Proveedor',
            'tipo_badge' => 'badge-danger',
            'involucrado' => (string)($pg['nombre_proveedor'] ?? 'Proveedor'),
            'detalle' => (string)($pg['concepto'] ?? 'Pago a proveedor'),
            'metodo' => $metodoNorm,
            'es_efectivo' => $esEfectivo,
            'es_ingreso' => false,
            'monto' => (float)$pg['monto'],
            'estado' => 'confirmado',
            'subtransferencias_json' => (string)($pg['subtransferencias_json'] ?? ''),
          ];
        }

        // 4. Movimientos Manuales (ingresos/egresos)
        foreach ($movimientosTurno as $mv) {
          $refMov = (string)($mv['referencia'] ?? '');
          $esCargoCta = (strpos($refMov, 'CTACTE-') === 0);
          $tipoMovStr = (string)($mv['tipo'] ?? 'ingreso');
          $esIngreso  = ($tipoMovStr === 'ingreso');
          $estMov     = (string)($mv['estado'] ?? 'confirmado');
          $esAnulado  = ($estMov === 'anulado');

          $metodoNorm = 'Efectivo';
          if (preg_match('/\[(.*?)\]/', (string)($mv['descripcion'] ?? ''), $mMet)) {
            $metodoNorm = trim($mMet[1]);
          }
          $metodoCod  = strtolower(trim($metodoNorm));
          $esEfectivo = in_array($metodoCod, ['efectivo', 'cash', ''], true);

          $todosMovimientosTurno[] = [
            'id' => 'mov_' . $mv['id_movimiento'],
            'fecha' => $mv['created_at'],
            'tipo_codigo' => $esCargoCta ? 'cargo_ctacte' : ($esIngreso ? 'ingreso_manual' : 'egreso_manual'),
            'tipo_label' => $esCargoCta ? 'Cargo cta cte' : ($esIngreso ? 'Ingreso Manual' : 'Egreso Manual'),
            'tipo_badge' => $esCargoCta ? 'badge-warning' : ($esIngreso ? 'badge-info' : 'badge-warning'),
            'involucrado' => 'Administración',
            'detalle' => (string)($mv['descripcion'] ?? $mv['referencia'] ?? 'Movimiento manual'),
            'metodo' => $metodoNorm,
            'es_efectivo' => $esEfectivo,
            'es_ingreso' => $esIngreso,
            'monto' => (float)$mv['monto'],
            'estado' => $estMov,
            'es_anulado' => $esAnulado,
            'motivo_anulacion' => (string)($mv['motivo_anulacion'] ?? ''),
          ];
        }

        // Ordenar cronológicamente por fecha descendente
        usort($todosMovimientosTurno, static function ($a, $b) {
          return strcmp((string)$b['fecha'], (string)$a['fecha']);
        });

        // ── Compilar resumen agrupado por Método de Pago ──
        $resumenMetodosPorTurno = [];
        foreach ($todosMovimientosTurno as $mvT) {
          if (!empty($mvT['es_anulado'])) continue;
          if (($mvT['tipo_codigo'] ?? '') === 'cargo_ctacte') continue;

          $mNom = !empty($mvT['metodo']) ? trim((string)$mvT['metodo']) : 'Efectivo';
          if (!isset($resumenMetodosPorTurno[$mNom])) {
            $resumenMetodosPorTurno[$mNom] = [
              'nombre' => $mNom,
              'es_efectivo' => !empty($mvT['es_efectivo']),
              'ingresos' => 0.0,
              'egresos' => 0.0,
              'neto' => 0.0,
            ];
          }
          if ($mvT['es_ingreso']) {
            $resumenMetodosPorTurno[$mNom]['ingresos'] += (float)$mvT['monto'];
          } else {
            $resumenMetodosPorTurno[$mNom]['egresos'] += (float)$mvT['monto'];
          }
        }
        foreach ($resumenMetodosPorTurno as $kM => &$vM) {
          $vM['neto'] = round($vM['ingresos'] - $vM['egresos'], 2);
        }
        unset($vM);

        uksort($resumenMetodosPorTurno, static function ($a, $b) {
          if (strtolower($a) === 'efectivo') return -1;
          if (strtolower($b) === 'efectivo') return 1;
          return strcasecmp($a, $b);
        });
    } else {
      $resumenMetodosPorTurno = [];
    }

        $stPend = $pdo->query("SELECT m.id_movimiento, m.id_turno_caja, m.tipo, m.numero_sobre, m.monto, m.referencia, m.descripcion, m.created_at,
              COALESCE(t.nombre_cajero,'Cajero') AS nombre_cajero,
              COALESCE(mp.nombre, 'Sin método') AS metodo_nombre
                            FROM balmanz_movimientos_caja m
                            LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
            LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
            WHERE m.estado='pendiente' AND m.tipo = 'tirada_buzon'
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
$tabsCajaAdminValidas = ['buzon', 'todos', 'pagos', 'cobros', 'movimientos', 'cierre', 'metodos'];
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
  'reabrir_turno' => 'buzon',
  'editar_cobro' => 'todos',
  'editar_pago' => 'todos',
  'editar_movimiento' => 'todos',
  'eliminar_pago' => 'pagos',
  'eliminar_pago_proveedor' => 'pagos',
];
$accionParaTab = trim((string)($_POST['accion'] ?? ''));
$tabPost = trim((string)($_POST['caja_tab'] ?? ($_GET['tab'] ?? '')));
if ($tabPost !== '' && in_array($tabPost, $tabsCajaAdminValidas, true)) {
  $tabActiva = $tabPost;
} elseif ($accionParaTab !== '' && isset($mapAccionTab[$accionParaTab])) {
  $tabActiva = $mapAccionTab[$accionParaTab];
}

?>

<!-- Plugins Select2 para buscador ágil en combos de clientes y proveedores -->
<link rel="stylesheet" href="plugins/select2/css/select2.min.css">
<link rel="stylesheet" href="plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">

<style>
  /* ── Estilos Responsivos y Ajuste Visual Caja Admin ── */
  .caja-admin-container {
    max-width: 100%;
    overflow-x: hidden;
  }

  /* KPI Boxes en la cabecera */
  .kpi-row {
    margin-left: -6px;
    margin-right: -6px;
  }
  .kpi-col {
    padding-left: 6px;
    padding-right: 6px;
  }
  .kpi-box {
    min-height: 76px;
    margin-bottom: 12px;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.06);
    overflow: hidden;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }
  .kpi-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
  }
  .kpi-box .info-box-icon {
    width: 54px;
    font-size: 1.35rem;
    border-radius: 8px 0 0 8px;
  }
  .kpi-box .info-box-content {
    padding: 6px 8px;
    overflow: hidden;
    line-height: 1.25;
  }
  .kpi-box .info-box-text {
    font-size: 0.73rem;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .kpi-box .info-box-number {
    font-size: 1.12rem;
    font-weight: 800;
    margin: 2px 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .kpi-box .progress-description {
    font-size: 0.73rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    opacity: 0.9;
  }

  /* Barra de Pestañas Moderna y Scrolleable Horizontalmente */
  .caja-nav-wrapper {
    background: #f8f9fa;
    border-bottom: 2px solid #e9ecef;
    padding: 6px 8px 0;
    border-radius: 6px 6px 0 0;
    overflow: hidden;
  }
  .caja-tabs-nav {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    gap: 4px;
    margin-bottom: -2px;
    padding-bottom: 2px;
    scrollbar-width: thin;
    scrollbar-color: #ced4da transparent;
  }
  .caja-tabs-nav::-webkit-scrollbar {
    height: 4px;
  }
  .caja-tabs-nav::-webkit-scrollbar-thumb {
    background: #ced4da;
    border-radius: 4px;
  }
  .caja-tabs-nav .nav-item {
    flex: 0 0 auto;
  }
  .caja-tabs-nav .nav-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    font-size: 0.86rem;
    font-weight: 600;
    padding: 9px 14px;
    border-radius: 6px 6px 0 0;
    border: 1px solid transparent;
    color: #495057;
    background: #e9ecef;
    transition: all 0.15s ease-in-out;
  }
  .caja-tabs-nav .nav-link:hover {
    background: #dee2e6;
    color: #111;
  }
  .caja-tabs-nav .nav-link.active {
    background: #fff;
    color: #007bff;
    border-color: #dee2e6 #dee2e6 #fff;
    border-top: 3px solid #007bff;
    box-shadow: 0 -2px 5px rgba(0,0,0,0.04);
  }

  /* Tablas Responsivas Estilizadas */
  .table-caja {
    font-size: 0.85rem;
    margin-bottom: 0;
  }
  .table-caja th, .table-caja td {
    vertical-align: middle !important;
    padding: 6px 8px;
  }
  .table-caja th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.4px;
  }
  .table-caja .cell-desc {
    max-width: 280px;
    min-width: 130px;
    word-break: break-word;
  }
  .table-caja .cell-involucrado {
    max-width: 170px;
    min-width: 100px;
    word-break: break-word;
  }
  .table-caja .cell-nowrap {
    white-space: nowrap;
  }

  /* Desglose Sub-transferencias */
  .subtransf-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
  }
  .subtransf-col-monto {
    flex: 0 0 32%;
  }
  .subtransf-col-comp {
    flex: 1 1 35%;
    min-width: 0;
  }
  .subtransf-col-banc {
    flex: 1 1 33%;
    min-width: 0;
  }
  .subtransf-col-btn {
    flex: 0 0 auto;
  }

  /* Botones compactos */
  .btn-icon-sm {
    padding: 2px 7px;
    font-size: 0.78rem;
    line-height: 1.4;
    border-radius: 4px;
  }

  /* Select2 Ajuste */
  .select2-container--bootstrap4 .select2-selection--single {
    height: calc(2.25rem + 2px) !important;
  }
  .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
    line-height: 2.25rem !important;
  }
</style>

<div class="content-wrapper">
  <div class="content-header py-2">
    <div class="container-fluid">
      <div class="row align-items-center mb-1">
        <div class="col-sm-6">
          <h1 class="m-0 text-dark font-weight-bold" style="font-size: 1.5rem;">
            <i class="fas fa-briefcase text-primary"></i> Caja Administrativo
          </h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right mb-0">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Caja Administrativo</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid caja-admin-container">

      <?php if ($msgOk): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($msgOk) ?>
        </div>
      <?php endif; ?>
      <?php if ($msgErr): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-exclamation-circle mr-1"></i> <?= $msgErr ?>
        </div>
      <?php endif; ?>

      <!-- ── ESTADO DE CAJA ── -->
      <?php if ($turno): ?>
        <?php $idTA = (int)$turno['id_turno_caja']; ?>

        <!-- Totales del turno: 6 KPI Cards distribuidas fluidamente -->
        <div class="row kpi-row mb-2">
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-primary kpi-box">
              <span class="info-box-icon"><i class="fas fa-lock-open"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Caja Abierta</span>
                <span class="info-box-number">#<?= $idTA ?></span>
                <span class="progress-description"><?= date('d/m H:i', strtotime($turno['opened_at'])) ?></span>
              </div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-success kpi-box">
              <span class="info-box-icon"><i class="fas fa-envelope-open-text"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Tiradas Aprob.</span>
                <span class="info-box-number"><?= fmtA($totTiradas['total']) ?></span>
                <span class="progress-description"><?= $totTiradas['cantidad'] ?> sobres</span>
              </div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-danger kpi-box">
              <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Pagos Prov.</span>
                <span class="info-box-number"><?= fmtA($totPagos['total']) ?></span>
                <span class="progress-description"><?= $totPagos['cantidad'] ?> pagos</span>
              </div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-indigo kpi-box">
              <span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Cobros Cli.</span>
                <span class="info-box-number"><?= fmtA($totCobros['total']) ?></span>
                <span class="progress-description"><?= $totCobros['cantidad'] ?> cobros</span>
              </div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-info kpi-box">
              <span class="info-box-icon"><i class="fas fa-plus-circle"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Ingresos Man.</span>
                <span class="info-box-number"><?= fmtA($totMovIngresos['total']) ?></span>
                <span class="progress-description"><?= $totMovIngresos['cantidad'] ?> movs</span>
              </div>
            </div>
          </div>
          <div class="col-6 col-md-4 col-xl-2 kpi-col">
            <div class="info-box bg-warning kpi-box">
              <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Egresos Man.</span>
                <span class="info-box-number"><?= fmtA($totMovEgresos['total']) ?></span>
                <span class="progress-description"><?= $totMovEgresos['cantidad'] ?> movs</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ── RESUMEN POR MÉTODO DE PAGO ── -->
        <div class="card card-outline card-secondary mb-3 shadow-sm">
          <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <h6 class="card-title m-0 font-weight-bold text-dark" style="font-size: 0.92rem;">
              <i class="fas fa-wallet text-primary mr-1"></i> Resumen del Turno por Método de Pago
            </h6>
            <span class="badge badge-light border font-weight-normal">Turno #<?= $idTA ?></span>
          </div>
          <div class="card-body p-2">
            <?php if (empty($resumenMetodosPorTurno)): ?>
              <div class="alert alert-light border mb-0 py-2 small text-muted text-center">
                <i class="fas fa-info-circle"></i> Sin movimientos registrados en este turno aún.
              </div>
            <?php else: ?>
              <div class="row kpi-row">
                <?php foreach ($resumenMetodosPorTurno as $mNom => $mVal): ?>
                  <?php
                    $esEf = !empty($mVal['es_efectivo']);
                    $cardBg = $esEf ? 'bg-success' : 'bg-info';
                    $cardIcon = $esEf ? 'fa-money-bill-wave' : 'fa-university';
                    $lblTitulo = $esEf ? 'Efectivo Físico (Cajón)' : htmlspecialchars($mNom);
                  ?>
                  <div class="col-12 col-sm-6 col-lg-3 kpi-col">
                    <div class="info-box <?= $cardBg ?> kpi-box mb-2">
                      <span class="info-box-icon"><i class="fas <?= $cardIcon ?>"></i></span>
                      <div class="info-box-content">
                        <span class="info-box-text"><?= $lblTitulo ?></span>
                        <span class="info-box-number"><?= fmtA($mVal['neto']) ?></span>
                        <span class="progress-description">
                          +<?= fmtA($mVal['ingresos']) ?>
                          <?php if ($mVal['egresos'] > 0): ?>
                            | -<?= fmtA($mVal['egresos']) ?>
                          <?php endif; ?>
                        </span>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- ── CONTENEDOR PRINCIPAL DE PESTAÑAS ── -->
        <div class="card card-outline card-primary shadow-sm">
          <div class="caja-nav-wrapper">
            <ul class="nav caja-tabs-nav" id="tabsCajaAdmin" role="tablist">
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'buzon' ? ' active' : '' ?>" id="tab-buzon-tab" data-toggle="pill" href="#tab-buzon" role="tab">
                  <i class="fas fa-tasks text-danger"></i> Pendientes
                  <?php if (count($movPendientes) > 0): ?>
                    <span class="badge badge-danger ml-1"><?= count($movPendientes) ?></span>
                  <?php endif; ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'todos' ? ' active' : '' ?>" id="tab-todos-tab" data-toggle="pill" href="#tab-todos" role="tab">
                  <i class="fas fa-list-ol text-warning"></i> Movimiento x Movimiento
                  <?php if (!empty($todosMovimientosTurno)): ?>
                    <span class="badge badge-warning ml-1"><?= count($todosMovimientosTurno) ?></span>
                  <?php endif; ?>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'pagos' ? ' active' : '' ?>" id="tab-pagos-tab" data-toggle="pill" href="#tab-pagos" role="tab">
                  <i class="fas fa-money-bill-wave text-success"></i> Pagos Proveedores
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link<?= $tabActiva === 'cobros' ? ' active' : '' ?>" id="tab-cobros-tab" data-toggle="pill" href="#tab-cobros" role="tab">
                  <i class="fas fa-hand-holding-usd text-indigo"></i> Cobros Clientes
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
                  <i class="fas fa-credit-card text-primary"></i> Métodos de Pago
                </a>
              </li>
            </ul>
          </div>

          <div class="card-body p-3">
            <div class="tab-content" id="tabsCajaAdminContent">

              <!-- ── TAB PENDIENTES ── -->
              <div class="tab-pane fade<?= $tabActiva === 'buzon' ? ' show active' : '' ?>" id="tab-buzon" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h6 class="font-weight-bold text-dark m-0">
                    <i class="fas fa-tasks text-danger mr-1"></i> Movimientos Pendientes de Aprobación
                  </h6>
                  <span class="badge badge-secondary"><?= count($movPendientes) ?> pendientes</span>
                </div>
                <?php if (empty($movPendientes)): ?>
                  <div class="text-center text-muted py-5">
                    <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                    <h5>¡Todo al día!</h5>
                    <p class="mb-0">No hay sobres ni movimientos pendientes de aprobación en este momento.</p>
                  </div>
                <?php else: ?>
                  <div class="table-responsive shadow-sm border rounded">
                    <table class="table table-hover table-striped table-caja">
                      <thead class="thead-dark">
                        <tr>
                          <th class="cell-nowrap">Fecha / Hora</th>
                          <th>Tipo</th>
                          <th>Cajero</th>
                          <th class="cell-nowrap">Turno</th>
                          <th>Ref. / Método</th>
                          <th class="text-right cell-nowrap">Monto</th>
                          <th>Descripción</th>
                          <th style="min-width: 240px;">Control / Acción</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($movPendientes as $m): ?>
                          <?php
                            $tipoPend = trim((string)($m['tipo'] ?? ''));
                            $badgeTipo = $tipoPend === 'ingreso' ? 'badge-success' : ($tipoPend === 'egreso' ? 'badge-danger' : 'badge-info');
                            $referenciaPend = $tipoPend === 'tirada_buzon'
                              ? ((int)($m['numero_sobre'] ?? 0) > 0 ? ('Sobre #' . (int)$m['numero_sobre']) : '—')
                              : trim((string)($m['referencia'] ?? ''));
                            if ($referenciaPend === '') {
                              $referenciaPend = trim((string)($m['metodo_nombre'] ?? '—'));
                            }
                          ?>
                          <tr>
                            <td class="cell-nowrap font-weight-bold small"><?= date('d/m H:i', strtotime($m['created_at'])) ?></td>
                            <td><span class="badge <?= $badgeTipo ?>"><?= htmlspecialchars(labelTipoMovimientoCajaAdmin($tipoPend)) ?></span></td>
                            <td class="cell-involucrado"><?= htmlspecialchars((string)($m['nombre_cajero'] ?? '-')) ?></td>
                            <td class="cell-nowrap">#<?= (int)$m['id_turno_caja'] ?></td>
                            <td><span class="badge badge-light border"><?= htmlspecialchars($referenciaPend) ?></span></td>
                            <td class="text-right font-weight-bold text-success cell-nowrap"><?= fmtA($m['monto']) ?></td>
                            <td class="cell-desc small text-muted"><?= htmlspecialchars((string)($m['descripcion'] ?? $m['referencia'] ?? '—')) ?></td>
                            <td>
                              <div class="d-flex flex-column" style="gap: 4px;">
                                <form method="post" class="d-flex m-0" style="gap:4px;">
                                  <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                                  <input type="hidden" name="caja_tab" value="buzon">
                                  <input type="hidden" name="accion" value="aprobar_mov">
                                  <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                                  <input type="hidden" name="tipo_movimiento" value="<?= htmlspecialchars($tipoPend) ?>">
                                  <input type="text" name="obs_control" class="form-control form-control-sm" placeholder="Obs. (opcional)" style="flex:1;">
                                  <button type="submit" class="btn btn-success btn-sm cell-nowrap" title="Aprobar"><i class="fas fa-check"></i> Aprobar</button>
                                </form>
                                <form method="post" class="d-flex m-0" style="gap:4px;">
                                  <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                                  <input type="hidden" name="caja_tab" value="buzon">
                                  <input type="hidden" name="accion" value="rechazar_mov">
                                  <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                                  <input type="hidden" name="tipo_movimiento" value="<?= htmlspecialchars($tipoPend) ?>">
                                  <input type="text" name="obs_control" class="form-control form-control-sm" placeholder="Motivo rechazo..." style="flex:1;" required>
                                  <button type="submit" class="btn btn-outline-danger btn-sm cell-nowrap" title="Rechazar"><i class="fas fa-times"></i> Rechazar</button>
                                </form>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>

              <!-- ── TAB TODOS LOS MOVIMIENTOS (MOVIMIENTO POR MOVIMIENTO) ── -->
              <div class="tab-pane fade<?= $tabActiva === 'todos' ? ' show active' : '' ?>" id="tab-todos" role="tabpanel">
                <div class="card card-outline card-warning border mb-0">
                  <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
                    <h6 class="card-title m-0 font-weight-bold text-dark">
                      <i class="fas fa-list-ol text-warning mr-1"></i> Detalle Completo Movimiento x Movimiento (Turno #<?= $idTA ?>)
                    </h6>
                    <div class="card-tools m-0" style="width: 280px; max-width: 100%;">
                      <div class="input-group input-group-sm">
                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
                        <input type="text" id="busqueda-movimientos-todos" class="form-control" placeholder="Filtrar cliente, monto, método..." onkeyup="filtrarTablaMovimientosTodos(this.value)">
                      </div>
                    </div>
                  </div>
                  <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-striped table-caja mb-0" id="tabla-movimientos-todos">
                      <thead class="thead-dark">
                        <tr>
                          <th class="cell-nowrap">Hora / Fecha</th>
                          <th>Tipo</th>
                          <th>Involucrado / Origen</th>
                          <th>Detalle / Concepto</th>
                          <th>Método Pago</th>
                          <th>Clasificación</th>
                          <th class="text-right cell-nowrap">Monto</th>
                          <th class="text-center cell-nowrap">Acción</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php if (empty($todosMovimientosTurno)): ?>
                          <tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle"></i> No hay movimientos registrados en este turno aún.</td></tr>
                        <?php else: foreach ($todosMovimientosTurno as $mvT): ?>
                          <?php
                            $esAnul = !empty($mvT['es_anulado']);
                            $montoFmt = ($mvT['es_ingreso'] ? '+' : '-') . fmtA($mvT['monto']);
                            $montoClass = $esAnul ? 'text-decoration-line-through text-muted' : ($mvT['es_ingreso'] ? 'text-success font-weight-bold' : 'text-danger font-weight-bold');
                            $searchStr = strtolower($mvT['tipo_label'] . ' ' . $mvT['involucrado'] . ' ' . $mvT['detalle'] . ' ' . $mvT['metodo'] . ' ' . $mvT['monto']);
                          ?>
                          <tr class="<?= $esAnul ? 'table-secondary text-muted' : '' ?>" data-search="<?= htmlspecialchars($searchStr) ?>">
                            <td class="cell-nowrap small font-weight-bold"><?= date('d/m H:i', strtotime($mvT['fecha'])) ?></td>
                            <td><span class="badge <?= htmlspecialchars($mvT['tipo_badge']) ?>"><?= htmlspecialchars($mvT['tipo_label']) ?></span></td>
                            <td class="cell-involucrado"><strong><?= htmlspecialchars($mvT['involucrado']) ?></strong></td>
                            <td class="cell-desc small">
                              <?= htmlspecialchars($mvT['detalle']) ?>
                              <?php
                                $subArrMov = !empty($mvT['subtransferencias_json']) ? json_decode($mvT['subtransferencias_json'], true) : [];
                              ?>
                              <?php if (!empty($subArrMov)): ?>
                                <br>
                                <button type="button" class="btn btn-xs btn-info mt-1"
                                  onclick="verModalSubtransferencias('<?= base64_encode(json_encode($subArrMov, JSON_UNESCAPED_UNICODE)) ?>', '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>)">
                                  <i class="fas fa-layer-group"></i> Ver <?= count($subArrMov) ?> sub-transf.
                                </button>
                              <?php endif; ?>
                              <?php if ($esAnul && !empty($mvT['motivo_anulacion'])): ?>
                                <br><span class="text-danger small font-weight-bold"><i class="fas fa-ban"></i> Anulado: <?= htmlspecialchars($mvT['motivo_anulacion']) ?></span>
                              <?php endif; ?>
                            </td>
                            <td><span class="badge badge-light border"><?= htmlspecialchars($mvT['metodo']) ?></span></td>
                            <td>
                              <?php if ($mvT['es_efectivo']): ?>
                                <span class="badge badge-success" title="Afecta el billete físico en cajón"><i class="fas fa-money-bill-wave"></i> Efectivo Físico</span>
                              <?php else: ?>
                                <span class="badge badge-info" title="Afecta cuenta bancaria o digital"><i class="fas fa-university"></i> Transf. / Digital</span>
                              <?php endif; ?>
                            </td>
                            <td class="text-right cell-nowrap <?= $montoClass ?>"><?= $montoFmt ?></td>
                            <td class="text-center cell-nowrap">
                              <?php if ($mvT['tipo_codigo'] === 'pago_proveedor'): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                  onclick="imprimirTicketPagoProveedorAdmin(<?= (int)str_replace('pago_', '', $mvT['id']) ?>, '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>, '<?= htmlspecialchars((string)$mvT['metodo'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$mvT['detalle'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($mvT['fecha'])) ?>', '<?= base64_encode((string)($mvT['subtransferencias_json'] ?? '')) ?>', <?= (int)$idTA ?>)" title="Imprimir Ticket">
                                  <i class="fas fa-print"></i>
                                </button>
                              <?php elseif ($mvT['tipo_codigo'] === 'cobro_cliente'): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                  onclick="imprimirTicketPagoCtaCteAdmin(<?= (int)str_replace('cobro_', '', $mvT['id']) ?>, '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>, '<?= htmlspecialchars((string)$mvT['metodo'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$mvT['detalle'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($mvT['fecha'])) ?>', '<?= base64_encode((string)($mvT['subtransferencias_json'] ?? '')) ?>', <?= (int)$idTA ?>)" title="Imprimir Recibo">
                                  <i class="fas fa-print"></i>
                                </button>
                              <?php elseif ($mvT['tipo_codigo'] === 'tirada_buzon'): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                  onclick="imprimirTicketTiradaBuzonAdmin(<?= (int)str_replace('mov_', '', $mvT['id']) ?>, 0, <?= (float)$mvT['monto'] ?>, '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', 0, '<?= htmlspecialchars((string)$mvT['detalle'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($mvT['fecha'])) ?>', '<?= htmlspecialchars((string)$nombreAdmin, ENT_QUOTES) ?>', <?= (int)$idTA ?>)" title="Imprimir Comprobante Tirada">
                                  <i class="fas fa-print"></i>
                                </button>
                              <?php elseif (in_array($mvT['tipo_codigo'], ['ingreso_manual', 'egreso_manual', 'ingreso', 'egreso', 'cargo_ctacte'], true)): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                  onclick="imprimirTicketMovimientoAdmin(<?= (int)str_replace('mov_', '', $mvT['id']) ?>, '<?= htmlspecialchars((string)($mvT['tipo_codigo'] === 'ingreso_manual' || $mvT['es_ingreso'] ? 'ingreso' : 'egreso'), ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>, '<?= htmlspecialchars((string)$mvT['detalle'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($mvT['fecha'])) ?>', '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', <?= (int)$idTA ?>)" title="Imprimir Ticket">
                                  <i class="fas fa-print"></i>
                                </button>
                              <?php endif; ?>
                              <?php if (!$esAnul): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary"
                                  onclick="abrirModalEdicionGlobal('<?= htmlspecialchars((string)$mvT['tipo_codigo'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$mvT['id'], ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>, '<?= htmlspecialchars((string)$mvT['metodo'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$mvT['detalle'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($mvT['estado'] ?? 'confirmado'), ENT_QUOTES) ?>', '<?= base64_encode((string)($mvT['subtransferencias_json'] ?? '')) ?>')">
                                  <i class="fas fa-pencil-alt"></i> Editar
                                </button>
                                <?php if ($mvT['tipo_codigo'] === 'pago_proveedor'): ?>
                                  <button type="button" class="btn btn-xs btn-outline-danger ml-1"
                                    onclick="eliminarPagoProveedor(<?= (int)str_replace('pago_', '', $mvT['id']) ?>, '<?= htmlspecialchars((string)$mvT['involucrado'], ENT_QUOTES) ?>', <?= (float)$mvT['monto'] ?>)"
                                    title="Eliminar este pago y revertir cuenta corriente">
                                    <i class="fas fa-trash"></i>
                                  </button>
                                <?php endif; ?>
                              <?php else: ?>
                                <small class="text-muted"><i class="fas fa-ban"></i> Anulado</small>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- ── TAB PAGOS A PROVEEDORES ── -->
              <div class="tab-pane fade<?= $tabActiva === 'pagos' ? ' show active' : '' ?>" id="tab-pagos" role="tabpanel">
                <div class="row">
                  <!-- Formulario Pago -->
                  <div class="col-lg-5 mb-3">
                    <div class="card card-outline card-danger shadow-sm h-100">
                      <div class="card-header py-2">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-plus-circle text-danger mr-1"></i> Nuevo Pago a Proveedor</h6>
                      </div>
                      <div class="card-body p-3">
                        <form method="POST" id="formPago">
                          <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                          <input type="hidden" name="caja_tab" value="pagos">
                          <input type="hidden" name="accion" value="registrar_pago">

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-truck text-muted"></i> Proveedor <span class="text-danger">*</span></label>
                            <select name="idProveedor" id="idProveedor" class="form-control select2" required style="width:100%;">
                              <option value="">— Seleccioná Proveedor —</option>
                              <?php foreach ($proveedores as $pv): ?>
                                <option value="<?= (int)$pv['idProveedor'] ?>" data-saldo="<?= htmlspecialchars((string)$pv['saldo']) ?>">
                                  <?= htmlspecialchars($pv['nombre']) ?>
                                  <?php if ((float)$pv['saldo'] != 0): ?> — <?= fmtA($pv['saldo']) ?><?php endif; ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div id="rowSaldo" style="display:none;" class="mb-2">
                            <div class="alert alert-info py-1 px-2 mb-0 small" id="infoSaldo"></div>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-dollar-sign text-muted"></i> Monto del Pago <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                              <div class="input-group-prepend"><span class="input-group-text font-weight-bold">$</span></div>
                              <input type="number" name="monto" id="montoInput" class="form-control font-weight-bold text-success" step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-credit-card text-muted"></i> Método de Pago</label>
                            <select name="metodo_pago" id="metodoPagoInput" class="form-control form-control-sm">
                              <?php foreach ($metodosPagoAdmin as $mp): ?>
                                <option value="<?= htmlspecialchars((string)$mp['nombre']) ?>"><?= htmlspecialchars((string)$mp['nombre']) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-comment text-muted"></i> Concepto / Comprobante</label>
                            <input type="text" name="concepto" class="form-control form-control-sm" maxlength="500" placeholder="Ej: Factura #1234, Pago semanal...">
                          </div>

                          <!-- Sub-transferencias desglosadas -->
                          <div id="cardDesgloseSubtransfPago" class="card card-outline card-info my-2 border" style="display:none;">
                            <div class="card-header py-1 px-2 d-flex justify-content-between align-items-center bg-light">
                              <span class="small font-weight-bold text-info"><i class="fas fa-layer-group"></i> Desglose Sub-transferencias</span>
                              <button type="button" class="btn btn-xs btn-outline-info" onclick="agregarFilaSubtransferenciaPago()"><i class="fas fa-plus"></i> Añadir fila</button>
                            </div>
                            <div class="card-body p-2">
                              <div class="d-flex text-muted small font-weight-bold px-1 mb-1" style="gap:6px;">
                                <span style="flex: 0 0 32%;">Monto ($) *</span>
                                <span style="flex: 1 1 35%;">N° Comprobante</span>
                                <span style="flex: 1 1 33%;">Banco / Obs</span>
                                <span style="flex: 0 0 24px;"></span>
                              </div>
                              <div id="contenedorSubtransferenciasPago"></div>
                              <small class="text-muted d-block mt-1">El monto total del pago se auto-calculará sumando las filas.</small>
                            </div>
                          </div>

                          <button type="submit" class="btn btn-danger btn-block btn-sm font-weight-bold mt-3">
                            <i class="fas fa-save mr-1"></i> Registrar Pago a Proveedor
                          </button>
                        </form>

                        <!-- Proveedores con saldo a pagar -->
                        <?php $conSaldo = array_filter($proveedores, fn($p) => (float)$p['saldo'] < 0); ?>
                        <?php if (!empty($conSaldo)): ?>
                          <hr class="my-3">
                          <h6 class="small font-weight-bold text-muted mb-2"><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Saldos a Pagar Pendientes</h6>
                          <div class="table-responsive" style="max-height: 180px; overflow-y: auto;">
                            <table class="table table-sm table-caja mb-0">
                              <tbody>
                                <?php foreach ($conSaldo as $pv): ?>
                                  <tr>
                                    <td class="small"><?= htmlspecialchars($pv['nombre']) ?></td>
                                    <td class="text-danger font-weight-bold text-right small cell-nowrap"><?= fmtA($pv['saldo']) ?></td>
                                    <td class="text-right cell-nowrap">
                                      <button type="button" class="btn btn-xs btn-outline-success" onclick="precargarPago(<?= (int)$pv['idProveedor'] ?>,<?= abs((float)$pv['saldo']) ?>)">
                                        Pagar
                                      </button>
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

                  <!-- Historial de Pagos del Turno -->
                  <div class="col-lg-7 mb-3">
                    <div class="card card-outline card-secondary shadow-sm h-100">
                      <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-history text-secondary mr-1"></i> Pagos Registrados en este Turno</h6>
                        <span class="badge badge-light border"><?= count($pagosDelTurno) ?> pagos</span>
                      </div>
                      <div class="card-body p-0 table-responsive">
                        <?php if (empty($pagosDelTurno)): ?>
                          <div class="text-muted text-center py-5"><i class="fas fa-info-circle fa-2x mb-2 text-secondary"></i><br>Sin pagos registrados en este turno aún.</div>
                        <?php else: ?>
                          <table class="table table-hover table-striped table-caja mb-0">
                            <thead class="thead-light">
                              <tr>
                                <th>Proveedor</th>
                                <th class="text-right cell-nowrap">Monto</th>
                                <th>Método</th>
                                <th>Concepto / Desglose</th>
                                <th class="cell-nowrap">Hora</th>
                                <th class="text-center cell-nowrap">Acciones</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php $totPagTurno = 0; ?>
                              <?php foreach ($pagosDelTurno as $pg): $totPagTurno += (float)$pg['monto']; ?>
                                <tr>
                                  <td class="cell-involucrado"><strong><?= htmlspecialchars($pg['nombre_proveedor'] ?? '—') ?></strong></td>
                                  <td class="text-right text-danger font-weight-bold cell-nowrap"><?= fmtA($pg['monto']) ?></td>
                                  <td><span class="badge badge-secondary"><?= htmlspecialchars($pg['metodo_pago'] ?? '') ?></span></td>
                                  <td class="cell-desc small">
                                    <?= htmlspecialchars($pg['concepto'] ?? '') ?>
                                    <?php
                                      $subArrPg = !empty($pg['subtransferencias_json']) ? json_decode($pg['subtransferencias_json'], true) : [];
                                      $metodoNormPg = strtolower(trim((string)($pg['metodo_pago'] ?? '')));
                                      $esEfectivoPg = in_array($metodoNormPg, ['efectivo', 'cash', ''], true);
                                    ?>
                                    <?php if (!empty($subArrPg)): ?>
                                      <br>
                                      <button type="button" class="btn btn-xs btn-info font-weight-bold mt-1"
                                        onclick="verModalSubtransferencias('<?= base64_encode(json_encode($subArrPg, JSON_UNESCAPED_UNICODE)) ?>', '<?= htmlspecialchars((string)($pg['nombre_proveedor'] ?? 'Proveedor'), ENT_QUOTES) ?>', <?= (float)$pg['monto'] ?>)">
                                        <i class="fas fa-layer-group"></i> Ver <?= count($subArrPg) ?> sub-transf.
                                      </button>
                                    <?php elseif (!$esEfectivoPg): ?>
                                      <br>
                                      <button type="button" class="btn btn-xs btn-outline-info mt-1"
                                        onclick="abrirModalEdicionGlobal('pago_proveedor', 'pago_<?= (int)$pg['idPago'] ?>', <?= (float)$pg['monto'] ?>, '<?= htmlspecialchars((string)$pg['metodo_pago'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$pg['concepto'], ENT_QUOTES) ?>', 'confirmado', '')" title="Desglosar en transferencias">
                                        <i class="fas fa-plus-circle"></i> Desglosar transferencias
                                      </button>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-muted small cell-nowrap"><?= date('H:i', strtotime($pg['fecha'])) ?></td>
                                  <td class="text-center cell-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                      onclick="imprimirTicketPagoProveedorAdmin(<?= (int)$pg['idPago'] ?>, '<?= htmlspecialchars((string)($pg['nombre_proveedor'] ?? 'Proveedor'), ENT_QUOTES) ?>', <?= (float)$pg['monto'] ?>, '<?= htmlspecialchars((string)($pg['metodo_pago'] ?? 'Efectivo'), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$pg['concepto'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($pg['fecha'])) ?>', '<?= base64_encode((string)($pg['subtransferencias_json'] ?? '')) ?>', <?= (int)$idTurnoActual ?>)" title="Imprimir Ticket">
                                      <i class="fas fa-print"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-primary font-weight-bold mr-1"
                                      onclick="abrirModalEdicionGlobal('pago_proveedor', 'pago_<?= (int)$pg['idPago'] ?>', <?= (float)$pg['monto'] ?>, '<?= htmlspecialchars((string)$pg['metodo_pago'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$pg['concepto'], ENT_QUOTES) ?>', 'confirmado', '<?= base64_encode((string)($pg['subtransferencias_json'] ?? '')) ?>')" title="Editar">
                                      <i class="fas fa-pencil-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger"
                                      onclick="eliminarPagoProveedor(<?= (int)$pg['idPago'] ?>, '<?= htmlspecialchars((string)($pg['nombre_proveedor'] ?? 'Proveedor'), ENT_QUOTES) ?>', <?= (float)$pg['monto'] ?>)" title="Eliminar pago">
                                      <i class="fas fa-trash"></i>
                                    </button>
                                  </td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                            <tfoot class="font-weight-bold thead-light">
                              <tr>
                                <td>Total Pagado</td>
                                <td class="text-right text-danger cell-nowrap"><?= fmtA($totPagTurno) ?></td>
                                <td colspan="4"></td>
                              </tr>
                            </tfoot>
                          </table>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ── TAB COBROS A CLIENTES ── -->
              <div class="tab-pane fade<?= $tabActiva === 'cobros' ? ' show active' : '' ?>" id="tab-cobros" role="tabpanel">
                <div class="row">
                  <!-- Formulario Cobro -->
                  <div class="col-lg-5 mb-3">
                    <div class="card card-outline card-indigo shadow-sm h-100">
                      <div class="card-header py-2">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-plus-circle text-indigo mr-1"></i> Nuevo Cobro a Cliente</h6>
                      </div>
                      <div class="card-body p-3">
                        <form method="POST" id="formCobro">
                          <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                          <input type="hidden" name="caja_tab" value="cobros">
                          <input type="hidden" name="accion" value="registrar_cobro">

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-user text-muted"></i> Cliente <span class="text-danger">*</span></label>
                            <select name="idCliente" id="idCliente" class="form-control select2-cli" required style="width:100%;">
                              <option value="">— Seleccioná Cliente —</option>
                              <?php foreach ($clientes as $cl): ?>
                                <option value="<?= (int)$cl['idCliente'] ?>" data-saldo="<?= htmlspecialchars((string)$cl['saldo']) ?>">
                                  <?= htmlspecialchars($cl['nombre']) ?>
                                  <?php if ((float)$cl['saldo'] != 0): ?> — <?= fmtA($cl['saldo']) ?><?php endif; ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div id="rowSaldoCli" style="display:none;" class="mb-2">
                            <div class="alert alert-info py-1 px-2 mb-0 small" id="infoSaldoCli"></div>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-dollar-sign text-muted"></i> Monto del Cobro <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                              <div class="input-group-prepend"><span class="input-group-text font-weight-bold">$</span></div>
                              <input type="number" name="monto_cobro" id="montoCobroInput" class="form-control font-weight-bold text-indigo" step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-credit-card text-muted"></i> Método de Cobro</label>
                            <select name="metodo_cobro" id="metodoCobroInput" class="form-control form-control-sm">
                              <?php foreach ($metodosPagoAdmin as $mc): ?>
                                <option value="<?= htmlspecialchars((string)$mc['nombre']) ?>"><?= htmlspecialchars((string)$mc['nombre']) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-comment text-muted"></i> Concepto / Comprobante</label>
                            <input type="text" name="concepto_cobro" class="form-control form-control-sm" maxlength="500" placeholder="Ej: Pago factura #456, Entrega cuenta corriente...">
                          </div>

                          <!-- Sub-transferencias desglosadas -->
                          <div id="cardDesgloseSubtransfCobro" class="card card-outline card-info my-2 border" style="display:none;">
                            <div class="card-header py-1 px-2 d-flex justify-content-between align-items-center bg-light">
                              <span class="small font-weight-bold text-info"><i class="fas fa-layer-group"></i> Desglose Sub-transferencias</span>
                              <button type="button" class="btn btn-xs btn-outline-info" onclick="agregarFilaSubtransferencia()"><i class="fas fa-plus"></i> Añadir fila</button>
                            </div>
                            <div class="card-body p-2">
                              <div class="d-flex text-muted small font-weight-bold px-1 mb-1" style="gap:6px;">
                                <span style="flex: 0 0 32%;">Monto ($) *</span>
                                <span style="flex: 1 1 35%;">N° Comprobante</span>
                                <span style="flex: 1 1 33%;">Banco / Obs</span>
                                <span style="flex: 0 0 24px;"></span>
                              </div>
                              <div id="contenedorSubtransferencias"></div>
                              <small class="text-muted d-block mt-1">El monto total del cobro se auto-calculará sumando las filas.</small>
                            </div>
                          </div>

                          <button type="submit" class="btn btn-indigo btn-block btn-sm font-weight-bold mt-3">
                            <i class="fas fa-save mr-1"></i> Registrar Cobro a Cliente
                          </button>
                        </form>

                        <!-- Clientes con deuda pendiente -->
                        <?php $conDeuda = array_filter($clientes, fn($cl) => (float)$cl['saldo'] > 0); ?>
                        <?php if (!empty($conDeuda)): ?>
                          <hr class="my-3">
                          <h6 class="small font-weight-bold text-muted mb-2"><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Clientes con Saldo Deudor</h6>
                          <div class="table-responsive" style="max-height: 180px; overflow-y: auto;">
                            <table class="table table-sm table-caja mb-0">
                              <tbody>
                                <?php foreach ($conDeuda as $cl): ?>
                                  <tr>
                                    <td class="small"><?= htmlspecialchars($cl['nombre']) ?></td>
                                    <td class="text-warning font-weight-bold text-right small cell-nowrap"><?= fmtA($cl['saldo']) ?></td>
                                    <td class="text-right cell-nowrap">
                                      <button type="button" class="btn btn-xs btn-outline-indigo" onclick="precargarCobro(<?= (int)$cl['idCliente'] ?>,<?= (float)$cl['saldo'] ?>)">
                                        Cobrar
                                      </button>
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

                  <!-- Historial de Cobros del Turno -->
                  <div class="col-lg-7 mb-3">
                    <div class="card card-outline card-secondary shadow-sm h-100">
                      <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-history text-secondary mr-1"></i> Cobros Registrados en este Turno</h6>
                        <span class="badge badge-light border"><?= count($cobrosDelTurno) ?> cobros</span>
                      </div>
                      <div class="card-body p-0 table-responsive">
                        <?php if (empty($cobrosDelTurno)): ?>
                          <div class="text-muted text-center py-5"><i class="fas fa-info-circle fa-2x mb-2 text-secondary"></i><br>Sin cobros registrados en este turno aún.</div>
                        <?php else: ?>
                          <table class="table table-hover table-striped table-caja mb-0">
                            <thead class="thead-light">
                              <tr>
                                <th>Cliente</th>
                                <th class="text-right cell-nowrap">Monto</th>
                                <th>Método</th>
                                <th>Concepto / Desglose</th>
                                <th>Estado</th>
                                <th class="cell-nowrap">Hora</th>
                                <th class="text-center cell-nowrap">Acciones</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php $totCobTurno = 0; ?>
                              <?php foreach ($cobrosDelTurno as $cb):
                                $estCob = (string)($cb['estado'] ?? 'activo');
                                $esAnulado = ($estCob === 'anulado');
                                if (!$esAnulado) { $totCobTurno += (float)$cb['monto']; }
                              ?>
                                <tr class="<?= $esAnulado ? 'table-secondary text-muted' : '' ?>">
                                  <td class="cell-involucrado"><strong><?= htmlspecialchars($cb['nombre_cliente'] ?? '—') ?></strong></td>
                                  <td class="text-right text-indigo font-weight-bold cell-nowrap <?= $esAnulado ? 'text-decoration-line-through' : '' ?>"><?= fmtA($cb['monto']) ?></td>
                                  <td><span class="badge badge-secondary"><?= htmlspecialchars($cb['metodo_pago'] ?? '') ?></span></td>
                                  <td class="cell-desc small">
                                    <?= htmlspecialchars($cb['concepto'] ?? '') ?>
                                    <?php
                                      $subArrCb = !empty($cb['subtransferencias_json']) ? json_decode($cb['subtransferencias_json'], true) : [];
                                      $metodoNormCb = strtolower(trim((string)($cb['metodo_pago'] ?? '')));
                                      $esEfectivoCb = in_array($metodoNormCb, ['efectivo', 'cash', ''], true);
                                    ?>
                                    <?php if (!empty($subArrCb)): ?>
                                      <br>
                                      <button type="button" class="btn btn-xs btn-info font-weight-bold mt-1"
                                        onclick="verModalSubtransferencias('<?= base64_encode(json_encode($subArrCb, JSON_UNESCAPED_UNICODE)) ?>', '<?= htmlspecialchars((string)($cb['nombre_cliente'] ?? 'Cliente'), ENT_QUOTES) ?>', <?= (float)$cb['monto'] ?>)">
                                        <i class="fas fa-layer-group"></i> Ver <?= count($subArrCb) ?> sub-transf.
                                      </button>
                                    <?php elseif (!$esAnulado && !$esEfectivoCb): ?>
                                      <br>
                                      <button type="button" class="btn btn-xs btn-outline-info mt-1"
                                        onclick="abrirModalEdicionGlobal('cobro_cliente', 'cobro_<?= (int)$cb['idCobro'] ?>', <?= (float)$cb['monto'] ?>, '<?= htmlspecialchars((string)$cb['metodo_pago'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$cb['concepto'], ENT_QUOTES) ?>', 'activo', '')" title="Desglosar cobro">
                                        <i class="fas fa-plus-circle"></i> Desglosar transferencias
                                      </button>
                                    <?php endif; ?>
                                    <?php if ($esAnulado && !empty($cb['motivo_anulacion'])): ?>
                                      <br><span class="text-danger font-weight-bold"><i class="fas fa-ban"></i> Motivo: <?= htmlspecialchars((string)$cb['motivo_anulacion']) ?></span>
                                    <?php endif; ?>
                                  </td>
                                  <td>
                                    <?php if ($esAnulado): ?>
                                      <span class="badge badge-danger">Anulado</span>
                                    <?php else: ?>
                                      <span class="badge badge-success">Activo</span>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-muted small cell-nowrap"><?= date('H:i', strtotime($cb['fecha'])) ?></td>
                                  <td class="text-center cell-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                      onclick="imprimirTicketPagoCtaCteAdmin(<?= (int)$cb['idCobro'] ?>, '<?= htmlspecialchars((string)($cb['nombre_cliente'] ?? 'Cliente'), ENT_QUOTES) ?>', <?= (float)$cb['monto'] ?>, '<?= htmlspecialchars((string)($cb['metodo_pago'] ?? 'Efectivo'), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$cb['concepto'], ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($cb['fecha'])) ?>', '<?= base64_encode((string)($cb['subtransferencias_json'] ?? '')) ?>', <?= (int)$idTurnoActual ?>)" title="Imprimir Recibo">
                                      <i class="fas fa-print"></i>
                                    </button>
                                    <?php if (!$esAnulado): ?>
                                      <button type="button" class="btn btn-xs btn-primary font-weight-bold mr-1"
                                        onclick="abrirModalEdicionGlobal('cobro_cliente', 'cobro_<?= (int)$cb['idCobro'] ?>', <?= (float)$cb['monto'] ?>, '<?= htmlspecialchars((string)$cb['metodo_pago'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$cb['concepto'], ENT_QUOTES) ?>', 'activo', '<?= base64_encode((string)($cb['subtransferencias_json'] ?? '')) ?>')" title="Editar">
                                        <i class="fas fa-pencil-alt"></i>
                                      </button>
                                      <button type="button" class="btn btn-xs btn-outline-danger"
                                        onclick="anularCobroCliente(<?= (int)$cb['idCobro'] ?>, '<?= htmlspecialchars((string)($cb['nombre_cliente'] ?? ''), ENT_QUOTES) ?>', <?= (float)$cb['monto'] ?>)" title="Anular">
                                        <i class="fas fa-ban"></i>
                                      </button>
                                    <?php else: ?>
                                      <small class="text-muted"><?= htmlspecialchars((string)($cb['anulado_por_nombre'] ?? 'Anulado')) ?></small>
                                    <?php endif; ?>
                                  </td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                            <tfoot class="font-weight-bold thead-light">
                              <tr>
                                <td>Total Cobrado Activo</td>
                                <td class="text-right text-indigo cell-nowrap"><?= fmtA($totCobTurno) ?></td>
                                <td colspan="5"></td>
                              </tr>
                            </tfoot>
                          </table>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ── TAB INGRESOS / EGRESOS MANUALES ── -->
              <div class="tab-pane fade<?= $tabActiva === 'movimientos' ? ' show active' : '' ?>" id="tab-movimientos" role="tabpanel">
                <div class="row">
                  <div class="col-lg-5 mb-3">
                    <div class="card card-outline card-info shadow-sm h-100">
                      <div class="card-header py-2">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-exchange-alt text-info mr-1"></i> Registrar Movimiento Manual</h6>
                      </div>
                      <div class="card-body p-3">
                        <form method="POST" id="formMovimientoAdmin">
                          <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                          <input type="hidden" name="caja_tab" value="movimientos">
                          <input type="hidden" name="accion" value="registrar_movimiento">

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-random text-muted"></i> Tipo de Movimiento <span class="text-danger">*</span></label>
                            <select name="tipo_mov" class="form-control form-control-sm" required>
                              <option value="ingreso">Ingreso (+)</option>
                              <option value="egreso">Egreso / Gasto (-)</option>
                            </select>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-dollar-sign text-muted"></i> Monto <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                              <div class="input-group-prepend"><span class="input-group-text font-weight-bold">$</span></div>
                              <input type="number" name="monto_mov" class="form-control font-weight-bold text-info" step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                          </div>

                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-credit-card text-muted"></i> Método de Pago</label>
                            <select name="metodo_mov" class="form-control form-control-sm">
                              <?php foreach ($metodosPagoAdmin as $mm): ?>
                                <option value="<?= htmlspecialchars((string)$mm['nombre']) ?>"><?= htmlspecialchars((string)$mm['nombre']) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div class="form-group mb-3">
                            <label class="small font-weight-bold mb-1"><i class="fas fa-comment text-muted"></i> Concepto / Motivo</label>
                            <input type="text" name="concepto_mov" class="form-control form-control-sm" maxlength="500" placeholder="Ej: Flete, artículos de limpieza, ajuste...">
                          </div>

                          <button type="submit" class="btn btn-info btn-block btn-sm font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Registrar Movimiento
                          </button>
                        </form>
                      </div>
                    </div>
                  </div>

                  <div class="col-lg-7 mb-3">
                    <div class="card card-outline card-secondary shadow-sm h-100">
                      <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-history text-secondary mr-1"></i> Movimientos Manuales del Turno</h6>
                        <span class="badge badge-light border"><?= count($movimientosTurno) ?> registros</span>
                      </div>
                      <div class="card-body p-0 table-responsive">
                        <?php if (empty($movimientosTurno)): ?>
                          <div class="text-muted text-center py-5"><i class="fas fa-info-circle fa-2x mb-2 text-secondary"></i><br>Sin movimientos manuales aún.</div>
                        <?php else: ?>
                          <table class="table table-hover table-striped table-caja mb-0">
                            <thead class="thead-light">
                              <tr>
                                <th>Tipo</th>
                                <th class="text-right cell-nowrap">Monto</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th class="cell-nowrap">Hora</th>
                                <th class="text-center cell-nowrap">Acción</th>
                              </tr>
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
                                  <td class="text-right font-weight-bold cell-nowrap <?= $esAnuladoMov ? 'text-decoration-line-through' : ($esAjusteCta ? 'text-warning' : (($mv['tipo'] ?? '') === 'ingreso' ? 'text-success' : 'text-danger')) ?>">
                                    <?= (($mv['tipo'] ?? '') === 'ingreso' ? '+' : '-') . fmtA($mv['monto'] ?? 0) ?>
                                  </td>
                                  <td class="cell-desc small">
                                    <?= htmlspecialchars((string)($mv['descripcion'] ?? $mv['referencia'] ?? '—')) ?>
                                    <?php if ($esAnuladoMov && !empty($mv['motivo_anulacion'])): ?>
                                      <br><span class="text-danger font-weight-bold"><i class="fas fa-ban"></i> Motivo: <?= htmlspecialchars((string)$mv['motivo_anulacion']) ?></span>
                                    <?php endif; ?>
                                  </td>
                                  <td>
                                    <?php if ($esAnuladoMov): ?>
                                      <span class="badge badge-danger">Anulado</span>
                                    <?php else: ?>
                                      <span class="badge badge-success">Activo</span>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-muted small cell-nowrap"><?= date('H:i', strtotime($mv['created_at'])) ?></td>
                                  <td class="text-center cell-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-secondary mr-1"
                                      onclick="imprimirTicketMovimientoAdmin(<?= (int)$mv['id_movimiento'] ?>, '<?= htmlspecialchars((string)($mv['tipo'] ?? ''), ENT_QUOTES) ?>', <?= (float)($mv['monto'] ?? 0) ?>, '<?= htmlspecialchars((string)($mv['descripcion'] ?? $mv['referencia'] ?? ''), ENT_QUOTES) ?>', '<?= date('d/m/Y H:i', strtotime($mv['created_at'])) ?>', '<?= htmlspecialchars((string)($adminActual['nombre'] ?? $nombreAdmin), ENT_QUOTES) ?>', <?= (int)$idTurnoActual ?>)" title="Imprimir Ticket">
                                      <i class="fas fa-print"></i> Ticket
                                    </button>
                                    <?php if ($puedeAnularMov): ?>
                                      <button type="button" class="btn btn-xs btn-outline-danger"
                                        onclick="anularMovimientoCaja(<?= (int)$mv['id_movimiento'] ?>, '<?= htmlspecialchars((string)($mv['tipo'] ?? ''), ENT_QUOTES) ?>', <?= (float)($mv['monto'] ?? 0) ?>, <?= $esAjusteCta ? 'true' : 'false' ?>)" title="Anular movimiento">
                                        <i class="fas fa-ban"></i> Anular
                                      </button>
                                    <?php elseif ($esAnuladoMov): ?>
                                      <small class="text-muted"><?= htmlspecialchars((string)($mv['anulado_por_nombre'] ?? '')) ?></small>
                                    <?php endif; ?>
                                  </td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ── TAB MÉTODOS DE PAGO ── -->
              <div class="tab-pane fade<?= $tabActiva === 'metodos' ? ' show active' : '' ?>" id="tab-metodos" role="tabpanel">
                <div class="row">
                  <div class="col-lg-4 mb-3">
                    <div class="card card-outline card-primary shadow-sm h-100">
                      <div class="card-header py-2">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-plus-circle text-primary mr-1"></i> Agregar Nuevo Método</h6>
                      </div>
                      <div class="card-body p-3">
                        <form method="POST">
                          <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                          <input type="hidden" name="caja_tab" value="metodos">
                          <input type="hidden" name="accion" value="metodo_alta">
                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nombre del Método <span class="text-danger">*</span></label>
                            <input type="text" name="nombre_metodo" class="form-control form-control-sm" maxlength="100" required placeholder="Ej: Mercado Pago, Cheque...">
                          </div>
                          <div class="form-group mb-3">
                            <label class="small font-weight-bold mb-1">Orden de visualización</label>
                            <input type="number" name="orden_metodo" class="form-control form-control-sm" min="0" value="0" placeholder="0 = al final">
                          </div>
                          <button type="submit" class="btn btn-primary btn-block btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Guardar Método
                          </button>
                        </form>
                        <div class="alert alert-light border small text-muted mt-3 mb-0">
                          <i class="fas fa-info-circle text-info"></i> Esta lista es exclusiva de Caja Administrativa. Desactivar un método preserva el historial existente.
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-lg-8 mb-3">
                    <div class="card card-outline card-secondary shadow-sm h-100">
                      <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-list text-secondary mr-1"></i> Métodos de Pago Configurados</h6>
                        <span class="badge badge-light border"><?= count($metodosPagoAdminTodos) ?> métodos</span>
                      </div>
                      <div class="card-body p-0 table-responsive">
                        <?php if (empty($metodosPagoAdminTodos)): ?>
                          <div class="text-muted text-center py-5">Sin métodos cargados.</div>
                        <?php else: ?>
                          <table class="table table-hover table-striped table-caja mb-0">
                            <thead class="thead-light">
                              <tr>
                                <th style="width: 75px;">Orden</th>
                                <th>Nombre</th>
                                <th class="cell-nowrap">Código</th>
                                <th class="cell-nowrap">Estado</th>
                                <th class="text-right cell-nowrap" style="width: 170px;">Acciones</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($metodosPagoAdminTodos as $mm): ?>
                                <?php $activoMm = (int)($mm['activo'] ?? 0) === 1; ?>
                                <tr class="<?= $activoMm ? '' : 'table-secondary text-muted' ?>">
                                  <td>
                                    <form method="POST" id="form-met-<?= (int)$mm['id_metodo'] ?>" class="m-0">
                                      <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                                      <input type="hidden" name="caja_tab" value="metodos">
                                      <input type="hidden" name="accion" value="metodo_editar">
                                      <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                                      <input type="number" name="orden_metodo" class="form-control form-control-sm text-center" style="width: 65px;" value="<?= (int)$mm['orden'] ?>" min="0">
                                  </td>
                                  <td>
                                      <input type="text" name="nombre_metodo" class="form-control form-control-sm" maxlength="100" value="<?= htmlspecialchars((string)$mm['nombre']) ?>" required>
                                  </td>
                                  <td class="cell-nowrap">
                                    <span class="badge badge-light border"><?= htmlspecialchars((string)$mm['codigo']) ?></span>
                                  </td>
                                  <td class="cell-nowrap">
                                    <?php if ($activoMm): ?>
                                      <span class="badge badge-success"><i class="fas fa-check"></i> Activo</span>
                                    <?php else: ?>
                                      <span class="badge badge-secondary"><i class="fas fa-ban"></i> Inactivo</span>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-right cell-nowrap">
                                      <button type="submit" class="btn btn-xs btn-outline-primary mr-1" title="Guardar cambios"><i class="fas fa-save"></i> Guardar</button>
                                    </form>
                                    <form method="POST" class="d-inline m-0">
                                      <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                                      <input type="hidden" name="caja_tab" value="metodos">
                                      <input type="hidden" name="accion" value="metodo_toggle">
                                      <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                                      <input type="hidden" name="activo" value="<?= $activoMm ? 0 : 1 ?>">
                                      <button type="submit" class="btn btn-xs <?= $activoMm ? 'btn-outline-secondary' : 'btn-outline-success' ?>" title="<?= $activoMm ? 'Desactivar método' : 'Activar método' ?>">
                                        <?= $activoMm ? 'Desactivar' : 'Activar' ?>
                                      </button>
                                    </form>
                                  </td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ── TAB CERRAR CAJA ── -->
              <div class="tab-pane fade<?= $tabActiva === 'cierre' ? ' show active' : '' ?>" id="tab-cierre" role="tabpanel">
                <div class="row justify-content-center">
                  <div class="col-12 col-md-10 col-lg-8 col-xl-7">
                    <div class="card card-outline card-danger shadow-sm">
                      <div class="card-header py-2 bg-light">
                        <h5 class="card-title m-0 font-weight-bold text-danger">
                          <i class="fas fa-lock mr-1"></i> Cierre de Caja Administrativa #<?= $idTA ?>
                        </h5>
                      </div>
                      <div class="card-body p-3">
                        <h6 class="text-muted font-weight-bold mb-2 small"><i class="fas fa-list-alt text-primary mr-1"></i> Balance por Método de Pago en este Turno</h6>
                        <div class="table-responsive mb-3 border rounded">
                          <table class="table table-sm table-bordered table-caja mb-0">
                            <thead class="thead-light text-center">
                              <tr>
                                <th class="text-left">Método de Pago</th>
                                <th>Ingresos</th>
                                <th>Egresos</th>
                                <th>Neto</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach ($resumenMetodosPorTurno as $mNom => $mVal): ?>
                                <?php $esEf = !empty($mVal['es_efectivo']); ?>
                                <tr class="<?= $esEf ? 'table-success font-weight-bold' : '' ?>">
                                  <td>
                                    <?php if ($esEf): ?>
                                      <i class="fas fa-money-bill-wave text-success mr-1"></i> <?= htmlspecialchars($mNom) ?> (Físico en Cajón)
                                    <?php else: ?>
                                      <i class="fas fa-university text-info mr-1"></i> <?= htmlspecialchars($mNom) ?>
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-right text-success">+<?= fmtA($mVal['ingresos']) ?></td>
                                  <td class="text-right text-danger"><?= $mVal['egresos'] > 0 ? ('-' . fmtA($mVal['egresos'])) : '$0,00' ?></td>
                                  <td class="text-right font-weight-bold"><?= fmtA($mVal['neto']) ?></td>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>

                        <form method="POST" id="formCerrarTurnoAdmin">
                          <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                          <input type="hidden" name="accion" value="cerrar_turno">
                          <input type="hidden" name="id_turno" value="<?= $idTA ?>">

                          <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark mb-1">
                              <i class="fas fa-money-bill-wave text-success mr-1"></i> Efectivo contado en billetes físicos <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                              <div class="input-group-prepend"><span class="input-group-text font-weight-bold">$</span></div>
                              <input type="number" step="0.01" min="0" name="efectivo_contado" class="form-control form-control-lg font-weight-bold text-success" value="<?= number_format($efectivoEnCaja, 2, '.', '') ?>" required>
                            </div>
                            <small class="text-muted d-block mt-1">
                              Físico esperado por sistema en el cajón: <strong class="text-success"><?= fmtA($efectivoEnCaja) ?></strong> (Tiradas + Cobros + Ingresos − Pagos − Egresos)
                            </small>
                          </div>

                          <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark mb-1">Observación de Cierre (Opcional)</label>
                            <input type="text" name="obs_cierre" class="form-control" placeholder="Ej: Sin diferencias, billetes verificados...">
                          </div>

                          <button type="submit" class="btn btn-danger btn-block font-weight-bold py-2" onclick="return confirm('¿Confirmás el cierre definitivo de esta caja administrativa?')">
                            <i class="fas fa-lock mr-1"></i> Confirmar Cierre de Caja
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
        <!-- ── ESTADO: SIN TURNO ABIERTO ── -->
        <div class="row justify-content-center mb-4">
          <div class="col-12 col-md-8 col-lg-6">
            <div class="card card-outline card-dark shadow-sm">
              <div class="card-header py-2 bg-light">
                <h5 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-lock-open text-primary mr-1"></i> Apertura de Caja Administrativa</h5>
              </div>
              <div class="card-body p-4 text-center">
                <div class="alert alert-info py-2 px-3 small text-left mb-3">
                  <i class="fas fa-info-circle mr-1"></i> No hay caja abierta actualmente. Abrí una para aprobar sobres pendientes y registrar pagos, cobros y movimientos.
                </div>
                <form method="POST">
                  <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                  <input type="hidden" name="accion" value="abrir_turno">
                  <div class="form-group text-left mb-3">
                    <label class="small font-weight-bold">Observación de Apertura (Opcional)</label>
                    <input type="text" name="obs_apertura" class="form-control" placeholder="Ej: Turno mañana, revisión semanal...">
                  </div>
                  <button type="submit" class="btn btn-dark btn-block font-weight-bold py-2">
                    <i class="fas fa-lock-open mr-1"></i> Abrir Caja Administrativa
                  </button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <?php if (!empty($movPendientes)): ?>
          <div class="alert alert-warning shadow-sm"><i class="fas fa-exclamation-triangle mr-1"></i> Hay <strong><?= count($movPendientes) ?></strong> movimiento(s) pendiente(s) de aprobación. Abrí la caja para controlarlos.</div>
        <?php endif; ?>

        <!-- Configuración de Métodos de Pago accesible con caja cerrada -->
        <div class="card card-outline card-secondary shadow-sm mb-3">
          <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <h6 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-credit-card text-primary mr-1"></i> Métodos de Pago (Caja Admin)</h6>
            <span class="badge badge-light border">Configuración permanente</span>
          </div>
          <div class="card-body p-3">
            <div class="row">
              <div class="col-md-4 mb-2">
                <form method="POST">
                  <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                  <input type="hidden" name="caja_tab" value="metodos">
                  <input type="hidden" name="accion" value="metodo_alta">
                  <div class="form-group mb-2">
                    <label class="small font-weight-bold">Nuevo Método</label>
                    <input type="text" name="nombre_metodo" class="form-control form-control-sm" maxlength="100" required placeholder="Ej: Mercado Pago">
                  </div>
                  <div class="form-group mb-2">
                    <label class="small font-weight-bold">Orden</label>
                    <input type="number" name="orden_metodo" class="form-control form-control-sm" min="0" value="0">
                  </div>
                  <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-plus mr-1"></i> Agregar Método</button>
                </form>
              </div>
              <div class="col-md-8">
                <div class="table-responsive border rounded" style="max-height: 250px; overflow-y: auto;">
                  <table class="table table-sm table-hover table-caja mb-0">
                    <thead class="thead-light"><tr><th>Orden</th><th>Nombre</th><th>Código</th><th>Estado</th><th>Acción</th></tr></thead>
                    <tbody>
                      <?php foreach ($metodosPagoAdminTodos as $mm): ?>
                        <?php $activoMm = (int)($mm['activo'] ?? 0) === 1; ?>
                        <tr class="<?= $activoMm ? '' : 'table-secondary text-muted' ?>">
                          <td><?= (int)$mm['orden'] ?></td>
                          <td><?= htmlspecialchars((string)$mm['nombre']) ?></td>
                          <td><span class="badge badge-light border"><?= htmlspecialchars((string)$mm['codigo']) ?></span></td>
                          <td><?= $activoMm ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-secondary">Inactivo</span>' ?></td>
                          <td>
                            <form method="POST" class="d-inline">
                              <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                              <input type="hidden" name="caja_tab" value="metodos">
                              <input type="hidden" name="accion" value="metodo_toggle">
                              <input type="hidden" name="id_metodo" value="<?= (int)$mm['id_metodo'] ?>">
                              <input type="hidden" name="activo" value="<?= $activoMm ? 0 : 1 ?>">
                              <button class="btn btn-xs <?= $activoMm ? 'btn-outline-secondary' : 'btn-outline-success' ?>" type="submit">
                                <?= $activoMm ? 'Desactivar' : 'Activar' ?>
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Enlaces y Modales Auxiliares -->
      <div class="d-flex justify-content-end align-items-center flex-wrap my-3" style="gap:8px;">
        <button type="button" class="btn btn-sm btn-outline-warning shadow-sm font-weight-bold" data-toggle="modal" data-target="#modalReabrirCaja">
          <i class="fas fa-unlock mr-1"></i> Reabrir Caja Cerrada
        </button>
        <a href="buzon_admin_historico" class="btn btn-sm btn-outline-secondary shadow-sm font-weight-bold">
          <i class="fas fa-history mr-1"></i> Historial de Cajas Cerradas
        </a>
      </div>

    </div><!-- /.container-fluid -->
  </section><!-- /.content -->
</div><!-- /.content-wrapper -->

<!-- Modal: Editar Movimiento Global -->
<div class="modal fade" id="modalEditarMovimientoGlobal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <form method="POST" id="formEditarMovimientoGlobal">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <input type="hidden" name="accion" id="edit-accion" value="">
        <input type="hidden" name="id_registro" id="edit-id-registro" value="0">
        <div class="modal-header bg-warning py-2">
          <h5 class="modal-title font-weight-bold text-dark" style="font-size: 1.1rem;">
            <i class="fas fa-pencil-alt mr-1"></i> Modificar Registro
          </h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body p-3">
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="small font-weight-bold mb-1">Tipo de Operación</label>
              <input type="text" id="edit-tipo-label" class="form-control form-control-sm" readonly style="background:#e9ecef;">
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="small font-weight-bold mb-1">Monto ($) <span class="text-danger">*</span></label>
              <input type="number" step="0.01" min="0.01" name="monto" id="edit-monto" class="form-control form-control-sm font-weight-bold text-success" required>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="small font-weight-bold mb-1">Método de Pago <span class="text-danger">*</span></label>
              <select name="metodo_pago" id="edit-metodo-pago" class="form-control form-control-sm" required>
                <?php foreach ($metodosPagoAdmin as $mm): ?>
                  <option value="<?= htmlspecialchars((string)$mm['nombre']) ?>"><?= htmlspecialchars((string)$mm['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 form-group mb-2" id="group-edit-estado" style="display:none;">
              <label class="small font-weight-bold mb-1">Estado</label>
              <select name="estado_mov" id="edit-estado-mov" class="form-control form-control-sm">
                <option value="confirmado">Confirmado</option>
                <option value="pendiente">Pendiente</option>
                <option value="rechazado">Rechazado</option>
              </select>
            </div>
          </div>
          <div class="form-group mb-2">
            <label class="small font-weight-bold mb-1">Concepto / Detalle</label>
            <input type="text" name="concepto" id="edit-concepto" class="form-control form-control-sm" maxlength="500">
          </div>

          <!-- Desglose de Sub-transferencias en Edición -->
          <div id="group-edit-subtransferencias" style="display:none;" class="card card-outline card-info my-2 border">
            <div class="card-header py-1 px-2 d-flex justify-content-between align-items-center bg-light">
              <span class="small font-weight-bold text-info"><i class="fas fa-layer-group"></i> Desglose Sub-transferencias</span>
              <button type="button" class="btn btn-xs btn-outline-info" onclick="agregarFilaSubtransferenciaEdit()"><i class="fas fa-plus"></i> Añadir fila</button>
            </div>
            <div class="card-body p-2">
              <div class="d-flex text-muted small font-weight-bold px-1 mb-1" style="gap:6px;">
                <span style="flex: 0 0 32%;">Monto ($) *</span>
                <span style="flex: 1 1 35%;">N° Comprobante</span>
                <span style="flex: 1 1 33%;">Banco / Obs</span>
                <span style="flex: 0 0 24px;"></span>
              </div>
              <div id="contenedorSubtransferenciasEdit"></div>
              <small class="text-muted d-block mt-1">Podés modificar, quitar o agregar sub-transferencias.</small>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold"><i class="fas fa-save mr-1"></i> Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Reabrir Caja Cerrada -->
<div class="modal fade" id="modalReabrirCaja" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <input type="hidden" name="accion" value="reabrir_turno">
        <div class="modal-header bg-dark text-white py-2">
          <h5 class="modal-title font-weight-bold" style="font-size: 1.1rem;"><i class="fas fa-unlock mr-1 text-warning"></i> Reabrir Caja Cerrada</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body p-3">
          <p class="text-muted small mb-2">Seleccioná una caja cerrada para volver a abrirla y modificar sus movimientos:</p>
          <div class="form-group mb-0">
            <label class="small font-weight-bold">Seleccionar Caja Cerrada</label>
            <?php
              $stCajasList = $pdo->query("SELECT id_turno_caja, opened_at, closed_at, efectivo_sistema, efectivo_contado 
                FROM balmanz_caja_turnos 
                WHERE estado='cerrado' AND COALESCE(tipo_turno,'cajero')='admin_buzon' 
                ORDER BY closed_at DESC LIMIT 30");
              $cajasList = $stCajasList ? $stCajasList->fetchAll(PDO::FETCH_ASSOC) : [];
            ?>
            <select name="id_turno" class="form-control form-control-sm" required>
              <?php if (empty($cajasList)): ?>
                <option value="">No hay cajas cerradas para reabrir</option>
              <?php else: foreach ($cajasList as $cl): ?>
                <option value="<?= (int)$cl['id_turno_caja'] ?>">
                  Caja #<?= (int)$cl['id_turno_caja'] ?> &mdash; Cierre: <?= date('d/m H:i', strtotime($cl['closed_at'])) ?> (<?= fmtA($cl['efectivo_sistema']) ?>)
                </option>
              <?php endforeach; endif; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning btn-sm font-weight-bold" <?= empty($cajasList) ? 'disabled' : '' ?>><i class="fas fa-unlock mr-1"></i> Reabrir Caja</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Ver Sub-transferencias -->
<div class="modal fade" id="modalVerSubtransferencias" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header bg-info text-white py-2">
        <h5 class="modal-title font-weight-bold" style="font-size: 1.05rem;"><i class="fas fa-layer-group mr-1"></i> Detalle de Sub-transferencias</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-3">
        <div id="infoSubTransfHead" class="mb-3 p-2 bg-light border rounded font-weight-bold text-dark small"></div>
        <div class="table-responsive border rounded">
          <table class="table table-sm table-striped table-caja text-center mb-0">
            <thead class="thead-light">
              <tr>
                <th style="width: 45px;">#</th>
                <th class="text-right cell-nowrap">Monto ($)</th>
                <th>N° Comprobante / Referencia</th>
                <th>Banco / Observación</th>
              </tr>
            </thead>
            <tbody id="bodyModalSubtransferencias"></tbody>
            <tfoot class="font-weight-bold thead-light">
              <tr>
                <td>Total</td>
                <td class="text-right text-success font-weight-bold cell-nowrap" id="footTotalSubtransf">$0,00</td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Scripts Select2 -->
<script src="plugins/select2/js/select2.full.min.js"></script>

<script>
// ── Manejadores de Filas Dinámicas de Sub-transferencias ──
function agregarFilaSubtransferencia(montoVal, compVal, bancoVal) {
  var container = document.getElementById('contenedorSubtransferencias');
  if (!container) return;

  var row = document.createElement('div');
  row.className = 'subtransf-row fila-subtransferencia';
  row.innerHTML = `
    <div class="subtransf-col-monto">
      <input type="number" step="0.01" min="0.01" name="sub_monto[]" class="form-control form-control-sm sub-monto-input font-weight-bold text-indigo" placeholder="0.00" value="${montoVal || ''}" oninput="recalcularTotalSubtransferencias()" required>
    </div>
    <div class="subtransf-col-comp">
      <input type="text" name="sub_comprobante[]" class="form-control form-control-sm" placeholder="N° Comp / Ref" value="${escapeHtml(compVal || '')}">
    </div>
    <div class="subtransf-col-banc">
      <input type="text" name="sub_banco[]" class="form-control form-control-sm" placeholder="Banco / Obs" value="${escapeHtml(bancoVal || '')}">
    </div>
    <div class="subtransf-col-btn">
      <button type="button" class="btn btn-xs btn-outline-danger btn-icon-sm" onclick="eliminarFilaSubtransferencia(this)" title="Quitar fila"><i class="fas fa-times"></i></button>
    </div>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferencias();
}

function eliminarFilaSubtransferencia(btn) {
  var row = btn.closest('.fila-subtransferencia');
  if (row) {
    row.remove();
    recalcularTotalSubtransferencias();
  }
}

function recalcularTotalSubtransferencias() {
  var inputs = document.querySelectorAll('.sub-monto-input');
  var total = 0;
  var count = 0;
  inputs.forEach(function(input) {
    var val = parseFloat(input.value) || 0;
    if (val > 0) {
      total += val;
      count++;
    }
  });
  var montoMainInput = document.getElementById('montoCobroInput');
  if (count > 0 && montoMainInput) {
    montoMainInput.value = total.toFixed(2);
  }
}

function agregarFilaSubtransferenciaPago(montoVal, compVal, bancoVal) {
  var container = document.getElementById('contenedorSubtransferenciasPago');
  if (!container) return;

  var row = document.createElement('div');
  row.className = 'subtransf-row fila-subtransferencia-pago';
  row.innerHTML = `
    <div class="subtransf-col-monto">
      <input type="number" step="0.01" min="0.01" name="pag_sub_monto[]" class="form-control form-control-sm pag-sub-monto-input font-weight-bold text-danger" placeholder="0.00" value="${montoVal || ''}" oninput="recalcularTotalSubtransferenciasPago()" required>
    </div>
    <div class="subtransf-col-comp">
      <input type="text" name="pag_sub_comprobante[]" class="form-control form-control-sm" placeholder="N° Comp / Ref" value="${escapeHtml(compVal || '')}">
    </div>
    <div class="subtransf-col-banc">
      <input type="text" name="pag_sub_banco[]" class="form-control form-control-sm" placeholder="Banco / Obs" value="${escapeHtml(bancoVal || '')}">
    </div>
    <div class="subtransf-col-btn">
      <button type="button" class="btn btn-xs btn-outline-danger btn-icon-sm" onclick="this.closest('.fila-subtransferencia-pago').remove(); recalcularTotalSubtransferenciasPago();" title="Quitar fila"><i class="fas fa-times"></i></button>
    </div>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferenciasPago();
}

function recalcularTotalSubtransferenciasPago() {
  var inputs = document.querySelectorAll('.pag-sub-monto-input');
  var total = 0;
  var count = 0;
  inputs.forEach(function(input) {
    var val = parseFloat(input.value) || 0;
    if (val > 0) {
      total += val;
      count++;
    }
  });
  var montoMainInput = document.getElementById('montoInput');
  if (count > 0 && montoMainInput) {
    montoMainInput.value = total.toFixed(2);
  }
}

function agregarFilaSubtransferenciaEdit(montoVal, compVal, bancoVal) {
  var container = document.getElementById('contenedorSubtransferenciasEdit');
  if (!container) return;

  var row = document.createElement('div');
  row.className = 'subtransf-row fila-subtransferencia-edit';
  row.innerHTML = `
    <div class="subtransf-col-monto">
      <input type="number" step="0.01" min="0.01" name="edit_sub_monto[]" class="form-control form-control-sm edit-sub-monto-input font-weight-bold" placeholder="0.00" value="${montoVal || ''}" oninput="recalcularTotalSubtransferenciasEdit()" required>
    </div>
    <div class="subtransf-col-comp">
      <input type="text" name="edit_sub_comprobante[]" class="form-control form-control-sm" placeholder="N° Comp / Ref" value="${escapeHtml(compVal || '')}">
    </div>
    <div class="subtransf-col-banc">
      <input type="text" name="edit_sub_banco[]" class="form-control form-control-sm" placeholder="Banco / Obs" value="${escapeHtml(bancoVal || '')}">
    </div>
    <div class="subtransf-col-btn">
      <button type="button" class="btn btn-xs btn-outline-danger btn-icon-sm" onclick="this.closest('.fila-subtransferencia-edit').remove(); recalcularTotalSubtransferenciasEdit();" title="Quitar fila"><i class="fas fa-times"></i></button>
    </div>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferenciasEdit();
}

function recalcularTotalSubtransferenciasEdit() {
  var inputs = document.querySelectorAll('.edit-sub-monto-input');
  var total = 0;
  var count = 0;
  inputs.forEach(function(input) {
    var val = parseFloat(input.value) || 0;
    if (val > 0) {
      total += val;
      count++;
    }
  });
  var editMontoInput = document.getElementById('edit-monto');
  if (count > 0 && editMontoInput) {
    editMontoInput.value = total.toFixed(2);
  }
}

// ── Filtro en tiempo real para Movimiento por Movimiento ──
function filtrarTablaMovimientosTodos(texto) {
  var q = (texto || '').toLowerCase().trim();
  var table = document.getElementById('tabla-movimientos-todos');
  if (!table) return;
  var rows = table.querySelectorAll('tbody tr');
  rows.forEach(function(r) {
    if (r.querySelector('td[colspan]')) return;
    var search = r.getAttribute('data-search') || r.innerText.toLowerCase();
    if (!q || search.indexOf(q) !== -1) {
      r.style.display = '';
    } else {
      r.style.display = 'none';
    }
  });
}

// ── Formateo & Helpers ──
function fmtN(n) {
  return '$' + (parseFloat(n) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(str) {
  return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ── Ver Modal Subtransferencias ──
function verModalSubtransferencias(items, nombreCliente, montoTotal) {
  var body = document.getElementById('bodyModalSubtransferencias');
  var head = document.getElementById('infoSubTransfHead');
  var foot = document.getElementById('footTotalSubtransf');
  if (!body) return;

  var itemsArr = [];
  try {
    if (items) {
      var jsonStr = items;
      try {
        jsonStr = atob(items);
      } catch(eBase) {}
      var parsed = (typeof jsonStr === 'string') ? JSON.parse(jsonStr) : jsonStr;
      if (typeof parsed === 'string') {
        parsed = JSON.parse(parsed);
      }
      if (Array.isArray(parsed)) {
        itemsArr = parsed;
      }
    }
  } catch(e) {
    console.error('Error parseando subtransferencias:', e);
  }

  head.innerHTML = '<i class="fas fa-user text-primary mr-1"></i> Involucrado: <strong>' + escapeHtml(nombreCliente) + '</strong> &mdash; Monto Total: <span class="text-success font-weight-bold">' + fmtN(montoTotal) + '</span> (' + itemsArr.length + ' sub-transferencias)';
  body.innerHTML = '';
  var sum = 0;

  if (itemsArr.length === 0) {
    body.innerHTML = '<tr><td colspan="4" class="text-muted py-3">Sin desglose disponible.</td></tr>';
  } else {
    itemsArr.forEach(function(item, idx) {
      var m = parseFloat(item.monto) || 0;
      sum += m;
      var tr = document.createElement('tr');
      tr.innerHTML = '<td>' + (idx + 1) + '</td>' +
                     '<td class="text-right font-weight-bold text-success cell-nowrap">' + fmtN(m) + '</td>' +
                     '<td>' + (item.nro_comprobante ? escapeHtml(item.nro_comprobante) : '—') + '</td>' +
                     '<td>' + (item.banco_origen ? escapeHtml(item.banco_origen) : '—') + '</td>';
      body.appendChild(tr);
    });
  }

  foot.innerHTML = fmtN(sum > 0 ? sum : montoTotal);
  $('#modalVerSubtransferencias').modal('show');
}

// ── Abrir Modal Edición Global ──
function abrirModalEdicionGlobal(tipoCodigo, rawId, monto, metodo, concepto, estado, subJson) {
  let realId = rawId;
  let accion = 'editar_movimiento';
  let label = 'Movimiento Manual';

  if (rawId.indexOf('cobro_') === 0 || tipoCodigo === 'cobro_cliente') {
    realId = rawId.replace('cobro_', '');
    accion = 'editar_cobro';
    label = 'Cobro a Cliente';
  } else if (rawId.indexOf('pago_') === 0 || tipoCodigo === 'pago_proveedor') {
    realId = rawId.replace('pago_', '');
    accion = 'editar_pago';
    label = 'Pago a Proveedor';
  } else if (rawId.indexOf('tirada_') === 0 || tipoCodigo === 'tirada_buzon') {
    realId = rawId.replace('tirada_', '');
    accion = 'editar_movimiento';
    label = 'Tirada de Buzón';
  } else if (rawId.indexOf('mov_') === 0) {
    realId = rawId.replace('mov_', '');
    accion = 'editar_movimiento';
    label = 'Movimiento Manual';
  }

  $('#edit-accion').val(accion);
  $('#edit-id-registro').val(realId);
  $('#edit-tipo-label').val(label);
  $('#edit-monto').val(monto);
  $('#edit-concepto').val(concepto);

  let found = false;
  $('#edit-metodo-pago option').each(function() {
    if ($(this).val().toLowerCase() === (metodo || '').toLowerCase()) {
      $(this).prop('selected', true);
      found = true;
    }
  });
  if (!found && metodo) {
    $('#edit-metodo-pago').append('<option value="' + escapeHtml(metodo) + '" selected>' + escapeHtml(metodo) + '</option>');
  }

  if (tipoCodigo === 'tirada_buzon' || tipoCodigo === 'ingreso_manual' || tipoCodigo === 'egreso_manual') {
    $('#group-edit-estado').show();
    $('#edit-estado-mov').val(estado || 'confirmado');
  } else {
    $('#group-edit-estado').hide();
  }

  var isCobroOrPago = (rawId.indexOf('cobro_') === 0 || tipoCodigo === 'cobro_cliente' || rawId.indexOf('pago_') === 0 || tipoCodigo === 'pago_proveedor');
  if (isCobroOrPago) {
    var containerEdit = document.getElementById('contenedorSubtransferenciasEdit');
    if (containerEdit) {
      containerEdit.innerHTML = '';
      var itemsEdit = [];
      try {
        if (subJson) {
          var jsonStr = subJson;
          try {
            jsonStr = atob(subJson);
          } catch(eB) {}
          var parsed = (typeof jsonStr === 'string') ? JSON.parse(jsonStr) : jsonStr;
          if (typeof parsed === 'string') {
            parsed = JSON.parse(parsed);
          }
          if (Array.isArray(parsed)) {
            itemsEdit = parsed;
          }
        }
      } catch(e) {
        console.error('Error parseando subJson edit:', e);
      }

      var metNorm = (metodo || '').toLowerCase().trim();
      var esEf = (metNorm === 'efectivo' || metNorm === 'cash' || metNorm === '');

      if (itemsEdit.length > 0) {
        itemsEdit.forEach(function(item) {
          agregarFilaSubtransferenciaEdit(item.monto, item.nro_comprobante, item.banco_origen);
        });
        $('#group-edit-subtransferencias').show();
      } else if (!esEf) {
        agregarFilaSubtransferenciaEdit(monto, '', '');
        $('#group-edit-subtransferencias').show();
      } else {
        $('#group-edit-subtransferencias').hide();
      }
    }
  } else {
    $('#group-edit-subtransferencias').hide();
  }

  $('#modalEditarMovimientoGlobal').modal('show');
}

// ── Eliminar Pago a Proveedor ──
function eliminarPagoProveedor(idPago, nombreProv, monto) {
  var msgConfirm = '¿Estás seguro de ELIMINAR el pago a ' + nombreProv + ' por ' + fmtN(monto) + '?\n\n' +
                   'Se borrará el registro de la caja y se actualizará la cuenta corriente del proveedor.';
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
  addField('form_token', '<?= htmlspecialchars($formToken) ?>');
  addField('accion', 'eliminar_pago');
  addField('caja_tab', 'pagos');
  addField('id_pago', String(idPago));
  document.body.appendChild(form);
  form.submit();
}

// ── Anulaciones ──
function anularCobroCliente(idCobro, nombreCliente, monto) {
  var motivo = prompt('Motivo de anulación del cobro a ' + nombreCliente + ' por ' + fmtN(monto) + ':');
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
  addField('form_token', '<?= htmlspecialchars($formToken) ?>');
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
  var motivo = prompt('Motivo de anulación del ' + label + ' por ' + fmtN(monto) + ':');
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
  addField('form_token', '<?= htmlspecialchars($formToken) ?>');
  addField('accion', 'anular_movimiento');
  addField('caja_tab', 'movimientos');
  addField('id_movimiento', String(idMov));
  addField('motivo_anulacion', motivo);
  document.body.appendChild(form);
  form.submit();
}

function escapeHtmlTicket(s) {
  return String(s || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function ejecutarImpresionTicketAdmin(html, titulo) {
  if (!html) return;

  var impresoPorIframe = false;
  try {
    var iframe = document.getElementById('iframe-print-caja-admin');
    if (!iframe) {
      iframe = document.createElement('iframe');
      iframe.id = 'iframe-print-caja-admin';
      iframe.setAttribute('aria-hidden', 'true');
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      iframe.style.visibility = 'hidden';
      document.body.appendChild(iframe);
    }
    var doc = iframe.contentWindow ? (iframe.contentWindow.document || iframe.contentDocument) : null;
    if (doc) {
      doc.open();
      doc.write(html);
      doc.close();
      impresoPorIframe = true;
      setTimeout(function () {
        try {
          iframe.contentWindow.focus();
          iframe.contentWindow.print();
        } catch (errIframe) {
          console.warn('Error al imprimir por iframe:', errIframe);
        }
      }, 250);
    }
  } catch (err) {
    impresoPorIframe = false;
    console.warn('No se pudo usar iframe para imprimir:', err);
  }

  // Si falló el iframe, intentar window.open
  if (!impresoPorIframe) {
    var w = null;
    try {
      w = window.open('', '_blank', 'width=420,height=560');
    } catch (_) {
      w = null;
    }

    if (w && !w.closed) {
      w.document.open();
      w.document.write(html);
      w.document.close();
      setTimeout(function () {
        try { w.focus(); w.print(); } catch (e) {}
      }, 150);
    } else {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'info',
          title: 'Ticket listo para imprimir',
          html: '<p class="mb-3">El navegador bloqueó la apertura automática. Hacé clic para imprimir el comprobante:</p>' +
                '<button type="button" class="btn btn-primary" id="btnClickImprimirTicket"><i class="fas fa-print mr-1"></i> Imprimir ahora</button>',
          showConfirmButton: false,
          showCloseButton: true,
          didOpen: function () {
            var btn = document.getElementById('btnClickImprimirTicket');
            if (btn) {
              btn.addEventListener('click', function () {
                var w2 = window.open('', '_blank', 'width=420,height=560');
                if (w2) {
                  w2.document.open();
                  w2.document.write(html);
                  w2.document.close();
                  setTimeout(function () { try { w2.focus(); w2.print(); } catch (_) {} }, 120);
                  Swal.close();
                } else {
                  alert('Por favor habilitá las ventanas emergentes en tu navegador.');
                }
              });
            }
          }
        });
      } else {
        alert('Habilitá las ventanas emergentes para imprimir el ticket.');
      }
    }
  }
}

function imprimirTicketMovimientoAdmin(idOrData, tipo, monto, concepto, fecha, usuario, turno) {
  var d = {};
  if (typeof idOrData === 'object' && idOrData !== null) {
    d = idOrData;
  } else {
    d = {
      id_movimiento: idOrData,
      tipo: tipo,
      monto: monto,
      concepto: concepto,
      fecha: fecha,
      usuario: usuario,
      turno: turno
    };
  }

  var idMov = d.id_movimiento || d.id || 0;
  var tipoStr = String(d.tipo || '').toLowerCase();
  var esIngreso = (tipoStr === 'ingreso' || tipoStr === 'ingreso_manual');
  var tituloTipo = esIngreso ? 'INGRESO DE CAJA' : 'EGRESO DE CAJA';
  var signo = esIngreso ? '+' : '-';
  var montoNum = parseFloat(d.monto || 0);
  var metodo = escapeHtmlTicket(String(d.metodo || d.metodo_nombre || 'Efectivo'));
  var conceptoStr = escapeHtmlTicket(String(d.concepto || d.descripcion || d.detalle || (esIngreso ? 'Ingreso manual' : 'Egreso manual')));
  var usuarioStr = escapeHtmlTicket(String(d.usuario || d.nombre_cajero || '<?= htmlspecialchars((string)$nombreAdmin, ENT_QUOTES) ?>'));
  var fechaStr = escapeHtmlTicket(String(d.fecha || new Date().toLocaleString('es-AR')));
  var turnoNum = parseInt(d.turno || d.id_turno || d.id_turno_caja || 0, 10);

  var html = '<!doctype html>'
    + '<html lang="es">'
    + '<head>'
    + '  <meta charset="utf-8" />'
    + '  <title>' + tituloTipo + '</title>'
    + '  <style>'
    + '    @page { size: 80mm auto; margin: 1mm; }'
    + '    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }'
    + '    * { color:#000!important; }'
    + '    .wrap { width:76mm;padding:2mm; }'
    + '    .center { text-align:center; }'
    + '    .title { font-size:17px;font-weight:900;text-transform:uppercase;letter-spacing:.5px; }'
    + '    .sep { border-top:1px dashed #000;margin:6px 0; }'
    + '    .sep-solid { border-top:2px solid #000;margin:6px 0; }'
    + '    .row { display:flex;justify-content:space-between;gap:4px;margin-bottom:3px; }'
    + '    .muted { font-size:12px;font-weight:700; }'
    + '    .big { font-size:20px;font-weight:900; }'
    + '    .badge { display:inline-block;padding:2px 8px;border:1.5px solid #000;border-radius:4px;font-weight:800;font-size:14px; }'
    + '    .firma { margin-top:28px;border-top:1px solid #000;text-align:center;font-size:11px;padding-top:4px; }'
    + '  </style>'
    + '</head>'
    + '<body>'
    + '<div class="wrap">'
    + '  <div class="center title">FRIGORÍFICO 5 DE MAYO</div>'
    + '  <div class="center muted" style="margin-top:2px;">Comprobante de Caja Administrativa</div>'
    + '  <div class="sep-solid"></div>'
    + '  <div class="center" style="margin:4px 0;">'
    + '    <span class="badge">' + tituloTipo + '</span>'
    + '  </div>'
    + '  <div class="sep"></div>'
    + (idMov > 0 ? '  <div class="row"><span>Movimiento:</span><span><strong>#' + idMov + '</strong></span></div>' : '')
    + (turnoNum > 0 ? '  <div class="row"><span>Turno Caja:</span><span>#' + turnoNum + '</span></div>' : '')
    + '  <div class="row"><span>Fecha:</span><span>' + fechaStr + '</span></div>'
    + '  <div class="row"><span>Operador:</span><span>' + usuarioStr + '</span></div>'
    + '  <div class="sep"></div>'
    + '  <div class="row" style="align-items:center;">'
    + '    <span>Importe:</span>'
    + '    <span class="big">' + signo + '$' + montoNum.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span>'
    + '  </div>'
    + '  <div class="row"><span>Método:</span><span><strong>' + metodo + '</strong></span></div>'
    + '  <div class="sep"></div>'
    + '  <div style="margin-bottom:4px;"><span><strong>Motivo / Concepto:</strong></span></div>'
    + '  <div style="font-size:13px;padding:3px 0;word-break:break-word;">' + conceptoStr + '</div>'
    + '  <div class="sep-solid"></div>'
    + '  <div class="firma">'
    + '    Firma y Aclaración'
    + '  </div>'
    + '  <div class="center muted" style="font-size:10px;margin-top:10px;">'
    + '    Documento no válido como factura'
    + '  </div>'
    + '</div>'
    + '</body>'
    + '</html>';

  ejecutarImpresionTicketAdmin(html, tituloTipo);
}

function imprimirTicketPagoCtaCteAdmin(idOrData, cliente, monto, metodo, concepto, fecha, subsJsonOrArr, turno) {
  var d = {};
  if (typeof idOrData === 'object' && idOrData !== null) {
    d = idOrData;
  } else {
    var parsedSubs = [];
    if (subsJsonOrArr) {
      try {
        parsedSubs = Array.isArray(subsJsonOrArr) ? subsJsonOrArr : JSON.parse(atob(subsJsonOrArr));
      } catch (_) {
        try { parsedSubs = JSON.parse(subsJsonOrArr); } catch (__) {}
      }
    }
    d = {
      id_cobro: idOrData,
      nombre_cliente: cliente,
      monto: monto,
      metodo_nombre: metodo,
      concepto: concepto,
      fecha: fecha,
      subtransferencias: parsedSubs,
      turno: turno
    };
  }

  var clienteStr = escapeHtmlTicket(String(d.nombre_cliente || 'Cliente'));
  var metodoStr = escapeHtmlTicket(String(d.metodo_nombre || d.metodo || 'Efectivo'));
  var montoNum = parseFloat(d.monto || 0);
  var saldoAnt = parseFloat(d.saldo_anterior || 0);
  var saldoNuevo = parseFloat(d.saldo_nuevo || 0);
  var idCobro = d.id_cobro || d.id || 0;
  var conceptoStr = escapeHtmlTicket(String(d.concepto || 'Cobro de cuenta corriente'));
  var usuarioStr = escapeHtmlTicket(String(d.usuario || '<?= htmlspecialchars((string)$nombreAdmin, ENT_QUOTES) ?>'));
  var fechaStr = escapeHtmlTicket(String(d.fecha || new Date().toLocaleString('es-AR')));
  var turnoNum = parseInt(d.turno || 0, 10);

  var subs = [];
  try {
    subs = Array.isArray(d.subtransferencias) ? d.subtransferencias : (d.subtransferencias_json ? JSON.parse(d.subtransferencias_json) : []);
  } catch (_) {}

  var subsHtml = '';
  if (Array.isArray(subs) && subs.length > 1) {
    subsHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE EN SUB-TRANSFERENCIAS:</div>' +
      subs.map(function(s, idx) {
        var refTxt = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Transf.';
        return '<div class="row" style="font-size:11px;"><span>#' + (idx+1) + ' ' + escapeHtmlTicket(refTxt) + '</span><span>$' + parseFloat(s.monto || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>';
      }).join('');
  }

  var html = '<!doctype html>'
    + '<html lang="es">'
    + '<head>'
    + '  <meta charset="utf-8" />'
    + '  <title>Recibo cta. cte.</title>'
    + '  <style>'
    + '    @page { size: 80mm auto; margin: 1mm; }'
    + '    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }'
    + '    * { color:#000!important; }'
    + '    .wrap { width:76mm;padding:2mm; }'
    + '    .center { text-align:center; }'
    + '    .title { font-size:17px;font-weight:900;text-transform:uppercase;letter-spacing:.5px; }'
    + '    .sep { border-top:1px dashed #000;margin:6px 0; }'
    + '    .sep-solid { border-top:2px solid #000;margin:6px 0; }'
    + '    .row { display:flex;justify-content:space-between;gap:4px;margin-bottom:3px; }'
    + '    .muted { font-size:12px;font-weight:700; }'
    + '    .big { font-size:20px;font-weight:900; }'
    + '    .badge { display:inline-block;padding:2px 8px;border:1.5px solid #000;border-radius:4px;font-weight:800;font-size:14px; }'
    + '  </style>'
    + '</head>'
    + '<body>'
    + '<div class="wrap">'
    + '  <div class="center title">FRIGORÍFICO 5 DE MAYO</div>'
    + '  <div class="center muted" style="margin-top:2px;">Comprobante de Caja Administrativa</div>'
    + '  <div class="sep-solid"></div>'
    + '  <div class="center" style="margin:4px 0;"><span class="badge">RECIBO CUENTA CORRIENTE</span></div>'
    + '  <div class="sep"></div>'
    + (idCobro > 0 ? '  <div class="row"><span>Recibo:</span><span><strong>#' + idCobro + '</strong></span></div>' : '')
    + (turnoNum > 0 ? '  <div class="row"><span>Turno Caja:</span><span>#' + turnoNum + '</span></div>' : '')
    + '  <div class="row"><span>Fecha:</span><span>' + fechaStr + '</span></div>'
    + '  <div class="row"><span>Operador:</span><span>' + usuarioStr + '</span></div>'
    + '  <div class="sep"></div>'
    + '  <div class="row"><span>Cliente:</span><span><strong>' + clienteStr + '</strong></span></div>'
    + (d.saldo_anterior != null ? '  <div class="row"><span>Saldo anterior:</span><span>$' + saldoAnt.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>' : '')
    + '  <div class="row" style="align-items:center;"><span>Pago recibido:</span><span class="big">$' + montoNum.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>'
    + '  <div class="row"><span>Método:</span><span><strong>' + metodoStr + '</strong></span></div>'
    + (conceptoStr ? '  <div class="row" style="font-size:12px;"><span>Concepto:</span><span>' + conceptoStr + '</span></div>' : '')
    + subsHtml
    + (d.saldo_nuevo != null ? '  <div class="sep"></div><div class="row"><span><strong>Saldo nuevo:</strong></span><span class="big">$' + saldoNuevo.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>' : '')
    + '  <div class="sep-solid"></div>'
    + '  <div class="center muted" style="margin-top:6px;">¡Gracias por su pago!</div>'
    + '  <div class="center muted" style="font-size:10px;margin-top:8px;">Documento no válido como factura</div>'
    + '</div>'
    + '</body>'
    + '</html>';

  ejecutarImpresionTicketAdmin(html, 'Recibo Cuenta Corriente');
}

function imprimirTicketPagoProveedorAdmin(idOrData, proveedor, monto, metodo, concepto, fecha, subsJsonOrArr, turno) {
  var d = {};
  if (typeof idOrData === 'object' && idOrData !== null) {
    d = idOrData;
  } else {
    var parsedSubs = [];
    if (subsJsonOrArr) {
      try {
        parsedSubs = Array.isArray(subsJsonOrArr) ? subsJsonOrArr : JSON.parse(atob(subsJsonOrArr));
      } catch (_) {
        try { parsedSubs = JSON.parse(subsJsonOrArr); } catch (__) {}
      }
    }
    d = {
      id_pago: idOrData,
      nombre_proveedor: proveedor,
      monto: monto,
      metodo_nombre: metodo,
      concepto: concepto,
      fecha: fecha,
      subtransferencias: parsedSubs,
      turno: turno
    };
  }

  var provStr = escapeHtmlTicket(String(d.nombre_proveedor || 'Proveedor'));
  var metodoStr = escapeHtmlTicket(String(d.metodo_nombre || d.metodo || 'Efectivo'));
  var montoNum = parseFloat(d.monto || 0);
  var saldoAnt = parseFloat(d.saldo_anterior || 0);
  var saldoNuevo = parseFloat(d.saldo_nuevo || 0);
  var idPago = d.id_pago || d.id || 0;
  var conceptoStr = escapeHtmlTicket(String(d.concepto || 'Pago a proveedor'));
  var usuarioStr = escapeHtmlTicket(String(d.usuario || '<?= htmlspecialchars((string)$nombreAdmin, ENT_QUOTES) ?>'));
  var fechaStr = escapeHtmlTicket(String(d.fecha || new Date().toLocaleString('es-AR')));
  var turnoNum = parseInt(d.turno || 0, 10);

  var subs = [];
  try {
    subs = Array.isArray(d.subtransferencias) ? d.subtransferencias : (d.subtransferencias_json ? JSON.parse(d.subtransferencias_json) : []);
  } catch (_) {}

  var subsHtml = '';
  if (Array.isArray(subs) && subs.length > 1) {
    subsHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE EN SUB-TRANSFERENCIAS:</div>' +
      subs.map(function(s, idx) {
        var refTxt = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Transf.';
        return '<div class="row" style="font-size:11px;"><span>#' + (idx+1) + ' ' + escapeHtmlTicket(refTxt) + '</span><span>$' + parseFloat(s.monto || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>';
      }).join('');
  }

  var html = '<!doctype html>'
    + '<html lang="es">'
    + '<head>'
    + '  <meta charset="utf-8" />'
    + '  <title>Pago a Proveedor</title>'
    + '  <style>'
    + '    @page { size: 80mm auto; margin: 1mm; }'
    + '    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }'
    + '    * { color:#000!important; }'
    + '    .wrap { width:76mm;padding:2mm; }'
    + '    .center { text-align:center; }'
    + '    .title { font-size:17px;font-weight:900;text-transform:uppercase;letter-spacing:.5px; }'
    + '    .sep { border-top:1px dashed #000;margin:6px 0; }'
    + '    .sep-solid { border-top:2px solid #000;margin:6px 0; }'
    + '    .row { display:flex;justify-content:space-between;gap:4px;margin-bottom:3px; }'
    + '    .muted { font-size:12px;font-weight:700; }'
    + '    .big { font-size:20px;font-weight:900; }'
    + '    .badge { display:inline-block;padding:2px 8px;border:1.5px solid #000;border-radius:4px;font-weight:800;font-size:14px; }'
    + '    .firma { margin-top:28px;border-top:1px solid #000;text-align:center;font-size:11px;padding-top:4px; }'
  + '  </style>'
    + '</head>'
    + '<body>'
    + '<div class="wrap">'
    + '  <div class="center title">FRIGORÍFICO 5 DE MAYO</div>'
    + '  <div class="center muted" style="margin-top:2px;">Comprobante de Caja Administrativa</div>'
    + '  <div class="sep-solid"></div>'
    + '  <div class="center" style="margin:4px 0;"><span class="badge">PAGO A PROVEEDOR</span></div>'
    + '  <div class="sep"></div>'
    + (idPago > 0 ? '  <div class="row"><span>Comprobante:</span><span><strong>#' + idPago + '</strong></span></div>' : '')
    + (turnoNum > 0 ? '  <div class="row"><span>Turno Caja:</span><span>#' + turnoNum + '</span></div>' : '')
    + '  <div class="row"><span>Fecha:</span><span>' + fechaStr + '</span></div>'
    + '  <div class="row"><span>Operador:</span><span>' + usuarioStr + '</span></div>'
    + '  <div class="sep"></div>'
    + '  <div class="row"><span>Proveedor:</span><span><strong>' + provStr + '</strong></span></div>'
    + (d.saldo_anterior != null ? '  <div class="row"><span>Saldo anterior:</span><span>$' + saldoAnt.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>' : '')
    + '  <div class="row" style="align-items:center;"><span>Pago realizado:</span><span class="big">$' + montoNum.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>'
    + '  <div class="row"><span>Método:</span><span><strong>' + metodoStr + '</strong></span></div>'
    + (conceptoStr ? '  <div class="row" style="font-size:12px;"><span>Concepto:</span><span>' + conceptoStr + '</span></div>' : '')
    + subsHtml
    + (d.saldo_nuevo != null ? '  <div class="sep"></div><div class="row"><span><strong>Saldo nuevo:</strong></span><span class="big">$' + saldoNuevo.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>' : '')
    + '  <div class="sep-solid"></div>'
    + '  <div class="firma">Firma del Proveedor / Receptor</div>'
    + '  <div class="center muted" style="font-size:10px;margin-top:8px;">Documento no válido como factura</div>'
    + '</div>'
    + '</body>'
    + '</html>';

  ejecutarImpresionTicketAdmin(html, 'Orden de Pago');
}

function imprimirTicketTiradaBuzonAdmin(idOrData, sobre, monto, cajero, turnoCajero, obs, fecha, usuario, turnoAdmin) {
  var d = {};
  if (typeof idOrData === 'object' && idOrData !== null) {
    d = idOrData;
  } else {
    d = {
      id_movimiento: idOrData,
      numero_sobre: sobre,
      monto: monto,
      cajero: cajero,
      turno_cajero: turnoCajero,
      observacion: obs,
      fecha: fecha,
      usuario: usuario,
      turno: turnoAdmin
    };
  }

  var idMov = d.id_movimiento || d.id || 0;
  var sobreNum = parseInt(d.numero_sobre || 0, 10);
  var montoNum = parseFloat(d.monto || 0);
  var cajeroStr = escapeHtmlTicket(String(d.cajero || 'Cajero'));
  var turnoCajeroNum = parseInt(d.turno_cajero || 0, 10);
  var turnoAdminNum = parseInt(d.turno || 0, 10);
  var obsStr = escapeHtmlTicket(String(d.observacion || d.concepto || 'Tirada a buzón confirmada'));
  var usuarioStr = escapeHtmlTicket(String(d.usuario || '<?= htmlspecialchars((string)$nombreAdmin, ENT_QUOTES) ?>'));
  var fechaStr = escapeHtmlTicket(String(d.fecha || new Date().toLocaleString('es-AR')));

  var html = '<!doctype html>'
    + '<html lang="es">'
    + '<head>'
    + '  <meta charset="utf-8" />'
    + '  <title>Tirada a Buzón</title>'
    + '  <style>'
    + '    @page { size: 80mm auto; margin: 1mm; }'
    + '    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }'
    + '    * { color:#000!important; }'
    + '    .wrap { width:76mm;padding:2mm; }'
    + '    .center { text-align:center; }'
    + '    .title { font-size:17px;font-weight:900;text-transform:uppercase;letter-spacing:.5px; }'
    + '    .sep { border-top:1px dashed #000;margin:6px 0; }'
    + '    .sep-solid { border-top:2px solid #000;margin:6px 0; }'
    + '    .row { display:flex;justify-content:space-between;gap:4px;margin-bottom:3px; }'
    + '    .muted { font-size:12px;font-weight:700; }'
    + '    .big { font-size:20px;font-weight:900; }'
    + '    .badge { display:inline-block;padding:2px 8px;border:1.5px solid #000;border-radius:4px;font-weight:800;font-size:14px; }'
    + '    .firma { margin-top:28px;border-top:1px solid #000;text-align:center;font-size:11px;padding-top:4px; }'
    + '  </style>'
    + '</head>'
    + '<body>'
    + '<div class="wrap">'
    + '  <div class="center title">FRIGORÍFICO 5 DE MAYO</div>'
    + '  <div class="center muted" style="margin-top:2px;">Comprobante de Buzón Administrativo</div>'
    + '  <div class="sep-solid"></div>'
    + '  <div class="center" style="margin:4px 0;"><span class="badge">TIRADA DE BUZÓN (CONFIRMADA)</span></div>'
    + '  <div class="sep"></div>'
    + (sobreNum > 0 ? '  <div class="row"><span>Sobre:</span><span><strong>#' + sobreNum + '</strong></span></div>' : (idMov > 0 ? '  <div class="row"><span>Movimiento:</span><span><strong>#' + idMov + '</strong></span></div>' : ''))
    + '  <div class="row"><span>Fecha control:</span><span>' + fechaStr + '</span></div>'
    + '  <div class="row"><span>Admin receptor:</span><span>' + usuarioStr + '</span></div>'
    + (turnoAdminNum > 0 ? '  <div class="row"><span>Turno Admin:</span><span>#' + turnoAdminNum + '</span></div>' : '')
    + '  <div class="sep"></div>'
    + '  <div class="row"><span>Cajero origen:</span><span><strong>' + cajeroStr + '</strong></span></div>'
    + (turnoCajeroNum > 0 ? '  <div class="row"><span>Turno Cajero:</span><span>#' + turnoCajeroNum + '</span></div>' : '')
    + '  <div class="sep"></div>'
    + '  <div class="row" style="align-items:center;"><span>Efectivo recibido:</span><span class="big">$' + montoNum.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span></div>'
    + (obsStr ? '  <div class="row" style="font-size:12px;"><span>Observación:</span><span>' + obsStr + '</span></div>' : '')
    + '  <div class="sep-solid"></div>'
    + '  <div class="firma">Firma de Recepción (Administración)</div>'
    + '  <div class="center muted" style="font-size:10px;margin-top:8px;">Documento interno de control</div>'
    + '</div>'
    + '</body>'
    + '</html>';

  ejecutarImpresionTicketAdmin(html, 'Tirada de Buzón');
}

function imprimirTicketAutoCajaAdmin(d) {
  if (!d) return;
  var tipo = d.tipo_ticket || 'movimiento_manual';
  if (tipo === 'pago_proveedor') {
    imprimirTicketPagoProveedorAdmin(d);
  } else if (tipo === 'cobro_cliente') {
    imprimirTicketPagoCtaCteAdmin(d);
  } else if (tipo === 'tirada_buzon') {
    imprimirTicketTiradaBuzonAdmin(d);
  } else {
    imprimirTicketMovimientoAdmin(d);
  }
}

// ── Precargas rápidas ──
function precargarPago(idProv, monto) {
  var sel = $('#idProveedor');
  if (sel.length) {
    sel.val(idProv).trigger('change');
  }
  document.getElementById('montoInput').value = parseFloat(monto).toFixed(2);
  document.querySelector('[href="#tab-pagos"]').click();
  document.getElementById('formPago').scrollIntoView({ behavior: 'smooth' });
}

function precargarCobro(idCli, monto) {
  var sel = $('#idCliente');
  if (sel.length) {
    sel.val(idCli).trigger('change');
  }
  document.getElementById('montoCobroInput').value = parseFloat(monto).toFixed(2);
  document.querySelector('[href="#tab-cobros"]').click();
  document.getElementById('formCobro').scrollIntoView({ behavior: 'smooth' });
}

// ── Inicialización General al Cargar DOM ──
document.addEventListener('DOMContentLoaded', function () {
  // Inicializar Select2
  if (window.jQuery && typeof window.jQuery.fn.select2 === 'function') {
    $('.select2, .select2-cli').select2({
      theme: 'bootstrap4',
      width: '100%',
      placeholder: '— Seleccioná una opción —',
      allowClear: true
    });
  }

  // Saldos dinámicos en combos
  var selProv = $('#idProveedor');
  var selCli  = $('#idCliente');

  if (selProv.length) {
    function actualizarSaldoProv() {
      var opt = selProv.find(':selected');
      var rowSaldo = document.getElementById('rowSaldo');
      var infoSaldo = document.getElementById('infoSaldo');
      if (!opt.length || !opt.val()) { if (rowSaldo) rowSaldo.style.display = 'none'; return; }
      var saldo = parseFloat(opt.attr('data-saldo') || '0');
      if (rowSaldo) rowSaldo.style.display = '';
      if (saldo < 0) {
        infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i> <strong>Le debemos:</strong> ' + fmtN(Math.abs(saldo));
      } else if (saldo > 0) {
        infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-danger mr-1"></i> <strong>Nos debe:</strong> ' + fmtN(saldo);
      } else {
        infoSaldo.innerHTML = '<i class="fas fa-circle text-secondary mr-1"></i> Saldo en cero';
      }
    }
    selProv.on('change', actualizarSaldoProv);
    actualizarSaldoProv();
  }

  if (selCli.length) {
    function actualizarSaldoCli() {
      var opt = selCli.find(':selected');
      var rowSaldo = document.getElementById('rowSaldoCli');
      var infoSaldo = document.getElementById('infoSaldoCli');
      if (!opt.length || !opt.val()) { if (rowSaldo) rowSaldo.style.display = 'none'; return; }
      var saldo = parseFloat(opt.attr('data-saldo') || '0');
      if (rowSaldo) rowSaldo.style.display = '';
      if (saldo > 0) {
        infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-warning mr-1"></i> <strong>Deuda pendiente:</strong> ' + fmtN(saldo);
      } else if (saldo < 0) {
        infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i> <strong>Saldo a favor del cliente:</strong> ' + fmtN(Math.abs(saldo));
      } else {
        infoSaldo.innerHTML = '<i class="fas fa-circle text-secondary mr-1"></i> Saldo en cero';
      }
    }
    selCli.on('change', actualizarSaldoCli);
    actualizarSaldoCli();
  }

  // Toggle de tarjetas de desglose según método seleccionado
  var selMetCob = document.getElementById('metodoCobroInput');
  var cardDesgCob = document.getElementById('cardDesgloseSubtransfCobro');
  if (selMetCob && cardDesgCob) {
    function toggleDesgloseCobro() {
      var val = (selMetCob.value || '').toLowerCase().trim();
      var esEf = (val === 'efectivo' || val === 'cash' || val === '');
      cardDesgCob.style.display = esEf ? 'none' : 'block';
    }
    selMetCob.addEventListener('change', toggleDesgloseCobro);
    toggleDesgloseCobro();
  }

  var selMetPag = document.getElementById('metodoPagoInput');
  var cardDesgPag = document.getElementById('cardDesgloseSubtransfPago');
  if (selMetPag && cardDesgPag) {
    function toggleDesglosePago() {
      var val = (selMetPag.value || '').toLowerCase().trim();
      var esEf = (val === 'efectivo' || val === 'cash' || val === '');
      cardDesgPag.style.display = esEf ? 'none' : 'block';
    }
    selMetPag.addEventListener('change', toggleDesglosePago);
    toggleDesglosePago();
  }

  // Prevenir envíos dobles en formularios
  document.querySelectorAll('form').forEach(function(f) {
    f.addEventListener('submit', function(e) {
      if (f.dataset.submitting === '1') {
        e.preventDefault();
        return false;
      }
      f.dataset.submitting = '1';
      var btn = f.querySelector('button[type="submit"], input[type="submit"]');
      if (btn) {
        setTimeout(function() {
          btn.disabled = true;
          if (btn.tagName === 'BUTTON') {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Procesando...';
          }
        }, 10);
      }
    });
  });

  // Si hay mensaje flash, scrollear suavemente a las pestañas
  <?php if (!empty($msgOk) || !empty($msgErr)): ?>
    setTimeout(function() {
      var tabsEl = document.getElementById('tabsCajaAdmin');
      if (tabsEl) {
        tabsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }, 150);
  <?php endif; ?>

  // Auto-imprimir ticket al registrar cualquier operación administrativa
  <?php if (!empty($ticketAutoPrint)): ?>
    setTimeout(function() {
      imprimirTicketAutoCajaAdmin(<?= json_encode($ticketAutoPrint, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);
    }, 350);
  <?php endif; ?>
});
</script>

<?php include('inc/footer.php'); ?>

