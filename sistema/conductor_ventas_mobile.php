<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$GLOBALS['path'] = dirname(__DIR__);
require_once $GLOBALS['path'] . '/config_db_runtime.php';

function obtenerConexionRepartoPdo() {
  return frigoDbRuntimePdo();
}

function consultarReparto(array $params, $sql) {
  $stmt = obtenerConexionRepartoPdo()->prepare($sql);
  $stmt->execute($params);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
$idVehiculo = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : 0;

function existeColumnaPdo($pdo, $tabla, $columna) {
  $stmt = $pdo->prepare("SHOW COLUMNS FROM {$tabla} LIKE :columna");
  $stmt->execute(['columna' => $columna]);
  return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
}

function existeTablaPdo($pdo, $tabla) {
  $stmt = $pdo->prepare('SHOW TABLES LIKE :tabla');
  $stmt->execute(['tabla' => $tabla]);
  return (bool)$stmt->fetch(PDO::FETCH_NUM);
}

function asegurarColumnasSeguimientoRepartoPdo($pdo) {
  $alter = [];
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'entregado_at')) {
    $alter[] = "ADD COLUMN entregado_at DATETIME NULL DEFAULT NULL AFTER origen";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'cobrado_at')) {
    $alter[] = "ADD COLUMN cobrado_at DATETIME NULL DEFAULT NULL AFTER entregado_at";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'monto_cobrado')) {
    $alter[] = "ADD COLUMN monto_cobrado DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER cobrado_at";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'rendido_at')) {
    $alter[] = "ADD COLUMN rendido_at DATETIME NULL DEFAULT NULL AFTER monto_cobrado";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'devuelto_at')) {
    $alter[] = "ADD COLUMN devuelto_at DATETIME NULL DEFAULT NULL AFTER rendido_at";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'motivo_no_entrega')) {
    $alter[] = "ADD COLUMN motivo_no_entrega TEXT NULL DEFAULT NULL AFTER devuelto_at";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'ctacte_registrada_at')) {
    $after = existeColumnaPdo($pdo, 'ventas_chofer', 'motivo_no_entrega') ? 'motivo_no_entrega' : 'rendido_at';
    $alter[] = "ADD COLUMN ctacte_registrada_at DATETIME NULL DEFAULT NULL AFTER {$after}";
  }
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'stock_restaurado_at')) {
    $afterStock = existeColumnaPdo($pdo, 'ventas_chofer', 'id_rendicion')
      ? 'id_rendicion'
      : (existeColumnaPdo($pdo, 'ventas_chofer', 'ctacte_registrada_at') ? 'ctacte_registrada_at' : 'rendido_at');
    $alter[] = "ADD COLUMN stock_restaurado_at DATETIME NULL DEFAULT NULL AFTER {$afterStock}";
  }
  if (!empty($alter)) {
    $pdo->exec("ALTER TABLE ventas_chofer " . implode(', ', $alter));
  }
}

function asegurarColumnasDetalleCtaCtePdo($pdo) {
  if (!existeTablaPdo($pdo, 'ctacte')) {
    return;
  }
  $alter = [];
  if (!existeColumnaPdo($pdo, 'ctacte', 'concepto')) {
    $alter[] = 'ADD COLUMN concepto VARCHAR(500) DEFAULT NULL AFTER haber';
  }
  if (!existeColumnaPdo($pdo, 'ctacte', 'origen')) {
    $alter[] = 'ADD COLUMN origen VARCHAR(80) DEFAULT NULL AFTER concepto';
  }
  if (!existeColumnaPdo($pdo, 'ctacte', 'referencia')) {
    $alter[] = 'ADD COLUMN referencia VARCHAR(120) DEFAULT NULL AFTER origen';
  }
  if (!empty($alter)) {
    $pdo->exec('ALTER TABLE ctacte ' . implode(', ', $alter));
  }
}

function registrarMovimientoCtaCtePdo($pdo, $idCliente, $debe, $haber, $concepto = '', $origen = '', $referencia = '') {
  $idCliente = (int)$idCliente;
  if ($idCliente <= 0 || !existeTablaPdo($pdo, 'ctacte')) {
    return false;
  }
  asegurarColumnasDetalleCtaCtePdo($pdo);
  $stmt = $pdo->prepare('INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
    VALUES (:idCliente, :debe, :haber, NOW(), :concepto, :origen, :referencia)');
  return $stmt->execute([
    'idCliente' => $idCliente,
    'debe' => round((float)$debe, 2),
    'haber' => round((float)$haber, 2),
    'concepto' => trim((string)$concepto) !== '' ? trim((string)$concepto) : null,
    'origen' => trim((string)$origen) !== '' ? trim((string)$origen) : null,
    'referencia' => trim((string)$referencia) !== '' ? trim((string)$referencia) : null,
  ]);
}

function sqlMontoPendienteReparto($alias = 'vc') {
  return "CASE
      WHEN COALESCE($alias.forma_cobro, 'efectivo') = 'cuenta_corriente'
           AND COALESCE($alias.origen, 'manual') <> 'cobro_ctacte_chofer'
      THEN COALESCE($alias.monto_cobrado, 0)
      WHEN COALESCE($alias.monto_cobrado, 0) > 0 THEN $alias.monto_cobrado
      ELSE COALESCE($alias.monto_cobrar, 0)
    END";
}

function sqlCondicionPendienteRendicionMobile($alias = 'vc') {
  return "COALESCE($alias.estado_entrega, 'pendiente') NOT IN ('devuelto', 'en_caja', 'cancelado')
    AND $alias.rendido_at IS NULL
    AND (
      (
        COALESCE($alias.forma_cobro, 'efectivo') = 'efectivo'
        AND (
          ($alias.cobrado_at IS NOT NULL AND COALESCE($alias.monto_cobrado, 0) > 0)
          OR ($alias.entregado_at IS NOT NULL AND COALESCE($alias.monto_cobrar, 0) > 0)
        )
      )
      OR (
        COALESCE($alias.forma_cobro, 'efectivo') = 'cuenta_corriente'
        AND $alias.cobrado_at IS NOT NULL
        AND COALESCE($alias.monto_cobrado, 0) > 0
      )
    )";
}

function sqlCondicionRepartoActivoMobile($alias = 'vc') {
  return "COALESCE($alias.estado_entrega, 'pendiente') NOT IN ('devuelto', 'en_caja', 'cancelado')
    AND (
      CASE
        WHEN COALESCE($alias.forma_cobro, 'efectivo') = 'efectivo' AND COALESCE($alias.monto_cobrar, 0) > 0
          THEN $alias.entregado_at IS NULL OR $alias.cobrado_at IS NULL
        ELSE $alias.entregado_at IS NULL
      END
    )";
}

function guardarFlashReparto($tipo, $mensaje) {
  $_SESSION['reparto_flash'] = [
    'tipo' => trim((string)$tipo),
    'mensaje' => trim((string)$mensaje),
  ];
}

function consumirFlashReparto() {
  if (!isset($_SESSION['reparto_flash']) || !is_array($_SESSION['reparto_flash'])) {
    return [null, ''];
  }
  $flash = $_SESSION['reparto_flash'];
  unset($_SESSION['reparto_flash']);
  return [trim((string)($flash['tipo'] ?? 'success')), trim((string)($flash['mensaje'] ?? ''))];
}

function redirigirPantallaReparto($idVehiculo, $token = '') {
  $params = ['idVehiculo' => max(0, (int)$idVehiculo)];
  if (trim((string)$token) !== '') {
    $params['token'] = trim((string)$token);
  }
  header('Location: conductor_ventas_mobile.php?' . http_build_query($params));
  exit;
}

function validarAccesoSesionReparto($idVehiculo) {
  $login = $_SESSION['login'] ?? null;
  if (!is_array($login)) {
    return [false, ['mensaje' => 'Ingresá con un usuario de reparto para ver esta pantalla.']];
  }

  $idUsuario = intval($login['idUsuario'] ?? 0);
  $rol = intval($login['rol'] ?? 0);
  $nombreSesion = trim((string)($login['nombre'] ?? ''));
  if ($idUsuario <= 0) {
    return [false, ['mensaje' => 'La sesión actual no tiene un usuario válido.']];
  }

  if ($rol === 6) {
    $params = ['idUsuario' => $idUsuario];
    $sql = "SELECT v.idVehiculo, v.patente, v.descripcion
      FROM vehiculos v
      WHERE v.idUsuarioChoferAsignado = :idUsuario";
    if ($idVehiculo > 0) {
      $sql .= " AND v.idVehiculo = :idVehiculo";
      $params['idVehiculo'] = $idVehiculo;
    }
    $sql .= " ORDER BY v.idVehiculo ASC LIMIT 1";
    $vehiculo = consultarReparto($params, $sql);
    if (empty($vehiculo)) {
      return [false, ['mensaje' => 'Tu usuario de reparto no tiene un vehículo asignado.']];
    }
    return [true, [
      'modo' => 'sesion_reparto',
      'idVehiculo' => intval($vehiculo[0]['idVehiculo']),
      'idUsuarioChofer' => $idUsuario,
      'nombreChofer' => $nombreSesion !== '' ? $nombreSesion : 'Reparto',
    ]];
  }

  if ($rol === 22 || $rol === 10) {
    $condicionRepartosActivos = sqlCondicionRepartoActivoMobile('vc');
    $vehiculos = consultarReparto([], "
      SELECT
        v.idVehiculo,
        v.patente,
        v.descripcion,
        COALESCE(v.idUsuarioChoferAsignado, 0) AS idUsuarioChoferAsignado,
        COALESCE(u.nombre, 'Sin reparto asignado') AS nombreChofer,
        SUM(
          CASE
            WHEN COALESCE(vc.origen, 'manual') = 'cajero_balmanz'
             AND $condicionRepartosActivos
            THEN 1 ELSE 0
          END
        ) AS repartosPendientes
      FROM vehiculos v
      LEFT JOIN usuario u ON u.idUsuario = v.idUsuarioChoferAsignado
      LEFT JOIN ventas_chofer vc ON vc.idVehiculo = v.idVehiculo
      GROUP BY v.idVehiculo, v.patente, v.descripcion, v.idUsuarioChoferAsignado, u.nombre
      ORDER BY repartosPendientes DESC, v.idUsuarioChoferAsignado DESC, v.idVehiculo ASC
    ");
    if (empty($vehiculos)) {
      return [false, ['mensaje' => 'No hay vehículos cargados para mostrar en reparto.']];
    }

    $vehiculoSeleccionado = null;
    if ($idVehiculo > 0) {
      foreach ($vehiculos as $vehiculoItem) {
        if (intval($vehiculoItem['idVehiculo']) === $idVehiculo) {
          $vehiculoSeleccionado = $vehiculoItem;
          break;
        }
      }
      if (!$vehiculoSeleccionado) {
        return [false, ['mensaje' => 'El vehículo indicado no existe.']];
      }
    } else {
      $vehiculoSeleccionado = $vehiculos[0];
    }

    return [true, [
      'modo' => 'preview_admin',
      'idVehiculo' => intval($vehiculoSeleccionado['idVehiculo']),
      'idUsuarioChofer' => intval($vehiculoSeleccionado['idUsuarioChoferAsignado'] ?? 0),
      'nombreChofer' => trim((string)($vehiculoSeleccionado['nombreChofer'] ?? 'Reparto')),
      'vehiculosDisponibles' => $vehiculos,
    ]];
  }

  return [false, ['mensaje' => 'Tu usuario no tiene permisos para ver la pantalla de reparto.']];
}

function validarToken($token, $idVehiculo) {
  $rows = consultarReparto(['token' => $token], 'SELECT * FROM chofer_token WHERE token = :token AND activo = 1');
  if (empty($rows)) {
    return [false, null];
  }
  $row = $rows[0];
  if ($idVehiculo > 0 && intval($row['idVehiculo']) !== $idVehiculo) {
    return [false, null];
  }
  // Los links de reparto no expiran: se ignora fechaExpiracion (legacy).
  return [true, $row];
}

function resolverTokenActivoVehiculo($idVehiculo) {
  if ($idVehiculo <= 0) {
    return '';
  }

  $rows = consultarReparto(
    ['idVehiculo' => $idVehiculo],
    'SELECT token FROM chofer_token
      WHERE idVehiculo = :idVehiculo
        AND activo = 1
      ORDER BY fechaCreacion DESC, idToken DESC
      LIMIT 1'
  );

  return !empty($rows[0]['token']) ? trim((string)$rows[0]['token']) : '';
}

$pdo = obtenerConexionRepartoPdo();
asegurarColumnasSeguimientoRepartoPdo($pdo);

if ($token === '' && $idVehiculo > 0) {
  $token = resolverTokenActivoVehiculo($idVehiculo);
}

list($okToken, $tk) = validarToken($token, $idVehiculo);
$acceso = null;
if ($okToken) {
  $acceso = [
    'modo' => 'token',
    'idVehiculo' => intval($tk['idVehiculo']),
    'idUsuarioChofer' => intval($tk['idUsuarioChofer'] ?? $tk['idUsuarioConductor']),
  ];
} else {
  list($okSesion, $accesoSesion) = validarAccesoSesionReparto($idVehiculo);
  if ($okSesion) {
    $acceso = $accesoSesion;
  }
}

if (!$acceso) {
  $mensajeAcceso = trim((string)($accesoSesion['mensaje'] ?? 'Ingresá con un usuario válido para acceder a reparto.'));
  echo '<div style="max-width:640px;margin:20px auto;padding:20px;border:1px solid #ccc;border-radius:8px;background:#fff;">';
  echo '<h2>Acceso no disponible</h2><p>' . htmlspecialchars($mensajeAcceso) . '</p>';
  echo '</div>';
  exit;
}

$idVehiculo = intval($acceso['idVehiculo']);
$idConductor = intval($acceso['idUsuarioChofer']);
$modoAccesoReparto = (string)($acceso['modo'] ?? 'token');
$vehiculosDisponibles = is_array($acceso['vehiculosDisponibles'] ?? null) ? $acceso['vehiculosDisponibles'] : [];

$choferData = consultarReparto(['idUsuario' => $idConductor], 'SELECT nombre FROM usuario WHERE idUsuario = :idUsuario');
$nombreChofer = !empty($choferData) ? $choferData[0]['nombre'] : trim((string)($acceso['nombreChofer'] ?? 'Chofer'));

$vehiculoData = consultarReparto(['idVehiculo' => $idVehiculo], 'SELECT patente, descripcion FROM vehiculos WHERE idVehiculo = :idVehiculo');
$nombreVehiculo = !empty($vehiculoData) ? trim((string)$vehiculoData[0]['patente']) : 'Vehículo';
$descripcionVehiculo = !empty($vehiculoData) ? trim((string)($vehiculoData[0]['descripcion'] ?? '')) : '';

$mensaje = '';
$mensajeTipo = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_reparto'])) {
  $accionReparto = trim((string)($_POST['accion_reparto'] ?? ''));
  $idVentaConductor = intval($_POST['idVentaConductor'] ?? 0);
  $idVehiculoEntrega = intval($_POST['idVehiculoEntrega'] ?? 0);

  try {
    if ($idVentaConductor <= 0) {
      throw new Exception('Entrega inválida');
    }
    if ($idVehiculoEntrega <= 0) {
      $idVehiculoEntrega = $idVehiculo;
    }

    $paramsVenta = [
      'idVentaConductor' => $idVentaConductor,
      'idVehiculo' => $idVehiculoEntrega,
    ];
    $sqlVenta = 'SELECT * FROM ventas_chofer WHERE idVentaConductor = :idVentaConductor AND idVehiculo = :idVehiculo';
    if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
      $sqlVenta .= ' AND idUsuarioChofer = :idUsuarioChofer';
      $paramsVenta['idUsuarioChofer'] = $idConductor;
    }
    $sqlVenta .= ' LIMIT 1';
    $ventaRows = consultarReparto($paramsVenta, $sqlVenta);
    if (empty($ventaRows)) {
      throw new Exception('No se encontró la entrega para este chofer');
    }

    $venta = $ventaRows[0];
    $formaCobroVenta = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
    $montoCobrarVenta = round((float)($venta['monto_cobrar'] ?? 0), 2);
    $yaEntregado = !empty($venta['entregado_at']);
    $yaCobrado = !empty($venta['cobrado_at']);

    if ($accionReparto === 'marcar_entregado') {
      $pdo->beginTransaction();
      try {
        $stmtVentaLock = $pdo->prepare('SELECT * FROM ventas_chofer WHERE idVentaConductor = :idVentaConductor LIMIT 1 FOR UPDATE');
        $stmtVentaLock->execute(['idVentaConductor' => $idVentaConductor]);
        $ventaLock = $stmtVentaLock->fetch(PDO::FETCH_ASSOC);
        if (!$ventaLock) {
          throw new Exception('No se encontró la entrega para actualizar');
        }
        if (!empty($ventaLock['entregado_at'])) {
          throw new Exception('La entrega ya estaba marcada como entregada');
        }

        $formaCobroVenta = trim((string)($ventaLock['forma_cobro'] ?? 'efectivo'));
        $montoCobrarVenta = round((float)($ventaLock['monto_cobrar'] ?? 0), 2);
        $yaCobrado = !empty($ventaLock['cobrado_at']);
        $autoCobrarEntrega = (!$yaCobrado && $formaCobroVenta === 'efectivo' && $montoCobrarVenta > 0);
        $flashEntrega = 'Entrega marcada como entregada';

        $sqlEntrega = 'UPDATE ventas_chofer
          SET entregado_at = NOW(),
              estado_entrega = :estadoEntrega';
        $paramsEntrega = [
          'estadoEntrega' => 'entregado',
          'idVentaConductor' => $idVentaConductor,
        ];
        if ($autoCobrarEntrega) {
          $sqlEntrega .= ',
              cobrado_at = NOW(),
              monto_cobrado = :montoCobrado';
          $paramsEntrega['montoCobrado'] = $montoCobrarVenta;
          $flashEntrega = 'Entrega marcada. Cobro en efectivo $'
            . number_format($montoCobrarVenta, 2, '.', ',')
            . ' registrado para rendición';
        }
        $sqlEntrega .= '
          WHERE idVentaConductor = :idVentaConductor
          LIMIT 1';
        $stmtEntrega = $pdo->prepare($sqlEntrega);
        $stmtEntrega->execute($paramsEntrega);

        $montoCobroCtaExtra = round((float)str_replace(',', '.', (string)($_POST['monto_cta_cte'] ?? '0')), 2);
        $flashSaldo = '';
        if ($formaCobroVenta === 'cuenta_corriente' && $montoCobroCtaExtra > 0) {
          $idClienteCobro = intval($ventaLock['id_cliente'] ?? 0);
          if ($idClienteCobro <= 0) {
            throw new Exception('Esta entrega no tiene cliente asociado para cobrar saldo');
          }
          $stmtCli = $pdo->prepare('SELECT idCliente, nombre, ctaCte, COALESCE(saldoCtaCte, 0) AS saldoCtaCte
            FROM clientes WHERE idCliente = :idCliente LIMIT 1 FOR UPDATE');
          $stmtCli->execute(['idCliente' => $idClienteCobro]);
          $clienteLock = $stmtCli->fetch(PDO::FETCH_ASSOC);
          if (!$clienteLock) {
            throw new Exception('Cliente no encontrado');
          }
          if (intval($clienteLock['ctaCte'] ?? 0) !== 1) {
            throw new Exception('El cliente no tiene cuenta corriente activa');
          }

          $saldoAnterior = round((float)($clienteLock['saldoCtaCte'] ?? 0), 2);
          $saldoNuevo = round($saldoAnterior - $montoCobroCtaExtra, 2);
          $stmtUpdSaldo = $pdo->prepare('UPDATE clientes SET saldoCtaCte = :saldo WHERE idCliente = :idCliente');
          $stmtUpdSaldo->execute([
            'saldo' => $saldoNuevo,
            'idCliente' => $idClienteCobro,
          ]);

          $nombreClienteCobro = trim((string)($clienteLock['nombre'] ?? $ventaLock['cliente'] ?? 'Cliente'));
          $conceptoCta = 'Cobro cta.cte. chofer · ' . $nombreChofer . ' · ' . $nombreClienteCobro;
          $referenciaCta = 'CHF-' . $idVentaConductor;
          if (!registrarMovimientoCtaCtePdo($pdo, $idClienteCobro, 0, $montoCobroCtaExtra, $conceptoCta, 'cobro_chofer', $referenciaCta)) {
            throw new Exception('No se pudo registrar el movimiento de cuenta corriente');
          }

          $nroVentaPadre = intval($ventaLock['numero_venta_balmanz'] ?? 0);
          $notaExtra = ' | Cobró saldo cta.cte. $' . number_format($montoCobroCtaExtra, 2, '.', ',')
            . ($nroVentaPadre > 0 ? (' (Venta N° ' . $nroVentaPadre . ')') : '');
          $stmtUpdCobroMisma = $pdo->prepare('UPDATE ventas_chofer
            SET monto_cobrado = ROUND(COALESCE(monto_cobrado, 0) + :monto, 2),
                cobrado_at = COALESCE(cobrado_at, NOW()),
                nota = CONCAT(COALESCE(nota, \'\'), :notaExtra)
            WHERE idVentaConductor = :idVentaConductor
            LIMIT 1');
          $stmtUpdCobroMisma->execute([
            'monto' => $montoCobroCtaExtra,
            'notaExtra' => $notaExtra,
            'idVentaConductor' => $idVentaConductor,
          ]);

          $saldoTxt = $saldoNuevo > 0
            ? ('debe $' . number_format($saldoNuevo, 2, '.', ','))
            : ($saldoNuevo < 0
              ? ('a favor $' . number_format(abs($saldoNuevo), 2, '.', ','))
              : 'saldo $0');
          $flashSaldo = ' También cobraste saldo cta.cte. $'
            . number_format($montoCobroCtaExtra, 2, '.', ',')
            . '. Cliente ' . $saldoTxt . '.';
        }

        $pdo->commit();
        guardarFlashReparto('success', $flashEntrega . $flashSaldo);
      } catch (Exception $e) {
        if ($pdo->inTransaction()) {
          $pdo->rollBack();
        }
        throw $e;
      }
      redirigirPantallaReparto($idVehiculo, $token);
    }

    if ($accionReparto === 'marcar_cobrado') {
      if ($formaCobroVenta === 'cuenta_corriente' || $montoCobrarVenta <= 0) {
        throw new Exception('Esta entrega no requiere cobro en efectivo');
      }
      if ($yaCobrado) {
        throw new Exception('La entrega ya estaba marcada como cobrada');
      }
      $stmtCobro = $pdo->prepare('UPDATE ventas_chofer
        SET entregado_at = CASE WHEN entregado_at IS NULL THEN NOW() ELSE entregado_at END,
            cobrado_at = NOW(),
            monto_cobrado = :montoCobrado,
            estado_entrega = :estadoEntrega
        WHERE idVentaConductor = :idVentaConductor
        LIMIT 1');
      $stmtCobro->execute([
        'montoCobrado' => $montoCobrarVenta,
        'estadoEntrega' => 'entregado',
        'idVentaConductor' => $idVentaConductor,
      ]);
      guardarFlashReparto('success', 'Cobro registrado para rendición');
      redirigirPantallaReparto($idVehiculo, $token);
    }

    if ($accionReparto === 'cobrar_cuenta_corriente') {
      $montoCobroCta = round((float)str_replace(',', '.', (string)($_POST['monto_cta_cte'] ?? '0')), 2);
      if ($montoCobroCta <= 0) {
        throw new Exception('Ingresá un monto válido para cobrar');
      }
      $idClienteCobro = intval($venta['id_cliente'] ?? 0);
      if ($idClienteCobro <= 0) {
        throw new Exception('Esta entrega no tiene cliente asociado');
      }
      if (trim((string)($venta['estado_entrega'] ?? '')) === 'devuelto') {
        throw new Exception('No se puede cobrar cta. cte. de una entrega marcada como no entregada');
      }

      $pdo->beginTransaction();
      try {
        $stmtCli = $pdo->prepare('SELECT idCliente, nombre, ctaCte, COALESCE(saldoCtaCte, 0) AS saldoCtaCte
          FROM clientes WHERE idCliente = :idCliente LIMIT 1 FOR UPDATE');
        $stmtCli->execute(['idCliente' => $idClienteCobro]);
        $clienteLock = $stmtCli->fetch(PDO::FETCH_ASSOC);
        if (!$clienteLock) {
          throw new Exception('Cliente no encontrado');
        }
        if (intval($clienteLock['ctaCte'] ?? 0) !== 1) {
          throw new Exception('El cliente no tiene cuenta corriente activa');
        }

        $saldoAnterior = round((float)($clienteLock['saldoCtaCte'] ?? 0), 2);
        $saldoNuevo = round($saldoAnterior - $montoCobroCta, 2);
        $stmtUpdSaldo = $pdo->prepare('UPDATE clientes SET saldoCtaCte = :saldo WHERE idCliente = :idCliente');
        $stmtUpdSaldo->execute([
          'saldo' => $saldoNuevo,
          'idCliente' => $idClienteCobro,
        ]);

        $nombreClienteCobro = trim((string)($clienteLock['nombre'] ?? $venta['cliente'] ?? 'Cliente'));
        $conceptoCta = 'Cobro cta.cte. chofer · ' . $nombreChofer . ' · ' . $nombreClienteCobro;
        $referenciaCta = 'CHF-' . $idVentaConductor;
        if (!registrarMovimientoCtaCtePdo($pdo, $idClienteCobro, 0, $montoCobroCta, $conceptoCta, 'cobro_chofer', $referenciaCta)) {
          throw new Exception('No se pudo registrar el movimiento de cuenta corriente');
        }

        $nroVentaPadre = intval($venta['numero_venta_balmanz'] ?? 0);
        $notaExtra = ' | Cobró saldo cta.cte. $' . number_format($montoCobroCta, 2, '.', ',')
          . ($nroVentaPadre > 0 ? (' (Venta N° ' . $nroVentaPadre . ')') : '');
        $stmtUpdCobroMisma = $pdo->prepare('UPDATE ventas_chofer
          SET monto_cobrado = ROUND(COALESCE(monto_cobrado, 0) + :monto, 2),
              cobrado_at = COALESCE(cobrado_at, NOW()),
              nota = CONCAT(COALESCE(nota, \'\'), :notaExtra)
          WHERE idVentaConductor = :idVentaConductor
          LIMIT 1');
        $stmtUpdCobroMisma->execute([
          'monto' => $montoCobroCta,
          'notaExtra' => $notaExtra,
          'idVentaConductor' => $idVentaConductor,
        ]);

        $pdo->commit();

        $saldoTxt = $saldoNuevo > 0
          ? ('debe $' . number_format($saldoNuevo, 2, '.', ','))
          : ($saldoNuevo < 0
            ? ('a favor $' . number_format(abs($saldoNuevo), 2, '.', ','))
            : 'saldo $0');
        guardarFlashReparto(
          'success',
          'Cobro de saldo cta.cte. $' . number_format($montoCobroCta, 2, '.', ',')
            . ' registrado en la misma entrega. Cliente ' . $saldoTxt . '.'
        );
      } catch (Exception $e) {
        if ($pdo->inTransaction()) {
          $pdo->rollBack();
        }
        throw $e;
      }
      redirigirPantallaReparto($idVehiculo, $token);
    }

    if ($accionReparto === 'marcar_no_entregado') {
      $motivoNoEntrega = trim((string)($_POST['motivo_no_entrega'] ?? ''));
      if ($motivoNoEntrega === '') {
        throw new Exception('Ingresá el motivo de la no entrega');
      }
      if ($yaCobrado) {
        throw new Exception('Esa entrega ya fue cobrada; no se puede marcar como no entregada');
      }
      if (trim((string)($venta['estado_entrega'] ?? '')) === 'devuelto') {
        throw new Exception('Esa entrega ya estaba marcada como no entregada');
      }

      $stmtDev = $pdo->prepare('UPDATE ventas_chofer
        SET estado_entrega = :estado,
            devuelto_at = NOW(),
            motivo_no_entrega = :motivo
        WHERE idVentaConductor = :idVentaConductor
          AND cobrado_at IS NULL
          AND COALESCE(estado_entrega, \'pendiente\') <> \'devuelto\'
        LIMIT 1');
      $stmtDev->execute([
        'estado' => 'devuelto',
        'motivo' => $motivoNoEntrega,
        'idVentaConductor' => $idVentaConductor,
      ]);
      if ($stmtDev->rowCount() <= 0) {
        throw new Exception('No se pudo marcar la no entrega');
      }
      guardarFlashReparto(
        'success',
        'Marcado como no entregado. Quedará en la rendición con el cajero para devolver stock y cuenta corriente.'
      );
      redirigirPantallaReparto($idVehiculo, $token);
    }

    throw new Exception('Acción inválida');
  } catch (Exception $e) {
    guardarFlashReparto('error', $e->getMessage());
    redirigirPantallaReparto($idVehiculo, $token);
  }
}

list($mensajeTipoFlash, $mensajeFlash) = consumirFlashReparto();
if ($mensajeFlash !== '') {
  $mensaje = $mensajeFlash;
  $mensajeTipo = $mensajeTipoFlash === 'error' ? 'error' : 'success';
}

$hoy = date('Y-m-d');
$statsHoy = consultarReparto(['idVehiculo' => $idVehiculo, 'fecha' => $hoy . '%'], 'SELECT COUNT(*) AS cantVentas, COALESCE(SUM(total),0) AS totalVentas FROM ventas_chofer WHERE idVehiculo = :idVehiculo AND fecha LIKE :fecha');
$cantVentas = intval($statsHoy[0]['cantVentas'] ?? 0);
$totalVentas = floatval($statsHoy[0]['totalVentas'] ?? 0);

$paramsRepartosPendientes = ['idVehiculo' => $idVehiculo];
$condicionPendienteReparto = sqlCondicionRepartoActivoMobile('vc');
$sqlRepartosPendientes = "SELECT vc.*, COALESCE(vLista.patente, '') AS patente_vehiculo_lista,
    COALESCE(vLista.descripcion, '') AS descripcion_vehiculo_lista,
    CASE WHEN vc.idVehiculo = :idVehiculo THEN 0 ELSE 1 END AS vehiculo_desfasado,
    COALESCE(cli.ctaCte, 0) AS cliente_cta_cte,
    COALESCE(cli.saldoCtaCte, 0) AS cliente_saldo_cta_cte
  FROM ventas_chofer vc
  LEFT JOIN vehiculos vLista ON vLista.idVehiculo = vc.idVehiculo
  LEFT JOIN clientes cli ON cli.idCliente = vc.id_cliente
  WHERE COALESCE(vc.origen, 'manual') = 'cajero_balmanz'
    AND $condicionPendienteReparto";
if ($idConductor > 0) {
  $sqlRepartosPendientes .= "\n    AND vc.idUsuarioChofer = :idUsuarioChofer
    AND (
      vc.idVehiculo = :idVehiculo
      OR COALESCE(vLista.idUsuarioChoferAsignado, 0) <> vc.idUsuarioChofer
    )";
  $paramsRepartosPendientes['idUsuarioChofer'] = $idConductor;
} else {
  $sqlRepartosPendientes .= "\n    AND vc.idVehiculo = :idVehiculo";
  if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
    $sqlRepartosPendientes .= "\n    AND vc.idUsuarioChofer = :idUsuarioChofer";
    $paramsRepartosPendientes['idUsuarioChofer'] = $idConductor;
  }
}
$sqlRepartosPendientes .= "\n  ORDER BY vehiculo_desfasado ASC, vc.fecha DESC, vc.idVentaConductor DESC";
$repartosPendientes = consultarReparto($paramsRepartosPendientes, $sqlRepartosPendientes);

$totalCobrarPendiente = 0;
$pendientesEntrega = 0;
$pendientesCobro = 0;
foreach ($repartosPendientes as &$reparto) {
  $reparto['detalle'] = consultarReparto(
    ['idVentaConductor' => $reparto['idVentaConductor']],
    'SELECT codigo_producto, nombre_producto, cantidad, precio, subtotal FROM detalle_venta_chofer WHERE idVentaConductor = :idVentaConductor ORDER BY idDetalleVentaConductor ASC'
  );
  $reparto['monto_cobrar'] = floatval($reparto['monto_cobrar'] ?? 0);
  $reparto['monto_cobrado'] = floatval($reparto['monto_cobrado'] ?? 0);
  $reparto['total'] = floatval($reparto['total'] ?? 0);
  $reparto['ya_entregado'] = !empty($reparto['entregado_at']);
  $reparto['ya_cobrado'] = !empty($reparto['cobrado_at']);
  $reparto['cliente_cta_cte'] = intval($reparto['cliente_cta_cte'] ?? 0) === 1 ? 1 : 0;
  $reparto['cliente_saldo_cta_cte'] = round((float)($reparto['cliente_saldo_cta_cte'] ?? 0), 2);
  $reparto['puede_cobrar_cta_cte'] = intval($reparto['id_cliente'] ?? 0) > 0 && $reparto['cliente_cta_cte'] === 1;

  if (!$reparto['ya_entregado']) {
    $pendientesEntrega++;
  }
  if (!$reparto['ya_cobrado'] && trim((string)($reparto['forma_cobro'] ?? 'efectivo')) === 'efectivo' && $reparto['monto_cobrar'] > 0) {
    $pendientesCobro++;
    $totalCobrarPendiente += $reparto['monto_cobrar'];
  }
}
unset($reparto);

$paramsCobrosHoy = ['idVehiculo' => $idVehiculo];
$condicionPendienteRendicion = sqlCondicionPendienteRendicionMobile('vc');
$montoPendienteRendicion = sqlMontoPendienteReparto('vc');
$sqlCobrosHoy = 'SELECT COUNT(*) AS cobradosHoy, COALESCE(SUM(' . $montoPendienteRendicion . '), 0) AS totalRendirHoy
  FROM ventas_chofer vc
  LEFT JOIN vehiculos vCobro ON vCobro.idVehiculo = vc.idVehiculo
  WHERE ' . $condicionPendienteRendicion;
if ($idConductor > 0) {
  $sqlCobrosHoy .= ' AND vc.idUsuarioChofer = :idUsuarioChofer
    AND (
      vc.idVehiculo = :idVehiculo
      OR COALESCE(vCobro.idUsuarioChoferAsignado, 0) <> vc.idUsuarioChofer
    )';
  $paramsCobrosHoy['idUsuarioChofer'] = $idConductor;
} else {
  $sqlCobrosHoy .= ' AND vc.idVehiculo = :idVehiculo';
  if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
    $sqlCobrosHoy .= ' AND vc.idUsuarioChofer = :idUsuarioChofer';
    $paramsCobrosHoy['idUsuarioChofer'] = $idConductor;
  }
}
$cobrosHoy = consultarReparto($paramsCobrosHoy, $sqlCobrosHoy);
$cobradosHoy = intval($cobrosHoy[0]['cobradosHoy'] ?? 0);
$totalRendirHoy = floatval($cobrosHoy[0]['totalRendirHoy'] ?? 0);

$paramsCobrosVehiculoActual = ['idVehiculo' => $idVehiculo];
$sqlCobrosVehiculoActual = 'SELECT COUNT(*) AS cobradosVehiculo, COALESCE(SUM(' . $montoPendienteRendicion . '), 0) AS totalVehiculo
  FROM ventas_chofer vc
  WHERE ' . $condicionPendienteRendicion . '
    AND vc.idVehiculo = :idVehiculo';
if ($idConductor > 0) {
  $sqlCobrosVehiculoActual .= ' AND vc.idUsuarioChofer = :idUsuarioChofer';
  $paramsCobrosVehiculoActual['idUsuarioChofer'] = $idConductor;
}
$cobrosVehiculoActual = consultarReparto($paramsCobrosVehiculoActual, $sqlCobrosVehiculoActual);
$totalRendirVehiculoActual = floatval($cobrosVehiculoActual[0]['totalVehiculo'] ?? 0);
$totalRendirDesfasado = max(0, round($totalRendirHoy - $totalRendirVehiculoActual, 2));

$itemsRepartoAjax = [];
$partesFirma = [];
foreach ($repartosPendientes as $repartoAjax) {
  $idAjax = (int)($repartoAjax['idVentaConductor'] ?? 0);
  $partesFirma[] = $idAjax
    . ':' . trim((string)($repartoAjax['entregado_at'] ?? ''))
    . ':' . trim((string)($repartoAjax['cobrado_at'] ?? ''))
    . ':' . trim((string)($repartoAjax['estado_entrega'] ?? ''))
    . ':' . round((float)($repartoAjax['cliente_saldo_cta_cte'] ?? 0), 2)
    . ':' . round((float)($repartoAjax['monto_cobrar'] ?? 0), 2);
  $itemsRepartoAjax[] = [
    'idVentaConductor' => $idAjax,
    'idVehiculo' => (int)($repartoAjax['idVehiculo'] ?? 0),
    'cliente' => (string)($repartoAjax['cliente'] ?? 'Cliente'),
    'telefono_cliente' => (string)($repartoAjax['telefono_cliente'] ?? ''),
    'direccion_entrega' => (string)($repartoAjax['direccion_entrega'] ?? ''),
    'nota' => (string)($repartoAjax['nota'] ?? ''),
    'fecha' => (string)($repartoAjax['fecha'] ?? ''),
    'forma_cobro' => (string)($repartoAjax['forma_cobro'] ?? 'efectivo'),
    'total' => round((float)($repartoAjax['total'] ?? 0), 2),
    'monto_cobrar' => round((float)($repartoAjax['monto_cobrar'] ?? 0), 2),
    'numero_venta_balmanz' => (int)($repartoAjax['numero_venta_balmanz'] ?? 0),
    'venta_id_balmanz' => (string)($repartoAjax['venta_id_balmanz'] ?? ''),
    'ya_entregado' => !empty($repartoAjax['ya_entregado']),
    'ya_cobrado' => !empty($repartoAjax['ya_cobrado']),
    'puede_cobrar_cta_cte' => !empty($repartoAjax['puede_cobrar_cta_cte']),
    'cliente_saldo_cta_cte' => round((float)($repartoAjax['cliente_saldo_cta_cte'] ?? 0), 2),
    'vehiculo_desfasado' => (int)($repartoAjax['vehiculo_desfasado'] ?? 0) === 1,
    'patente_vehiculo_lista' => (string)($repartoAjax['patente_vehiculo_lista'] ?? ''),
    'descripcion_vehiculo_lista' => (string)($repartoAjax['descripcion_vehiculo_lista'] ?? ''),
    'detalle' => array_map(static function ($det) {
      return [
        'codigo_producto' => (string)($det['codigo_producto'] ?? ''),
        'nombre_producto' => (string)($det['nombre_producto'] ?? 'Producto'),
        'cantidad' => round((float)($det['cantidad'] ?? 0), 3),
        'subtotal' => round((float)($det['subtotal'] ?? 0), 2),
      ];
    }, is_array($repartoAjax['detalle'] ?? null) ? $repartoAjax['detalle'] : []),
  ];
}
sort($partesFirma);
$firmaRepartos = md5(implode('|', $partesFirma) . '|' . count($partesFirma)
  . '|' . round($totalVentas, 2) . '|' . $cantVentas . '|' . round($totalRendirHoy, 2)
  . '|' . $pendientesEntrega . '|' . round($totalCobrarPendiente, 2) . '|' . $cobradosHoy);

$payloadRepartosAjax = [
  'success' => true,
  'firma' => $firmaRepartos,
  'server_time' => date('Y-m-d H:i:s'),
  'items' => $itemsRepartoAjax,
  'resumen' => [
    'total_ventas' => round($totalVentas, 2),
    'cant_ventas' => $cantVentas,
    'total_rendir' => round($totalRendirHoy, 2),
    'total_rendir_desfasado' => round($totalRendirDesfasado, 2),
    'pendientes_entrega' => $pendientesEntrega,
    'pendientes_cobro' => $pendientesCobro,
    'total_cobrar_pendiente' => round($totalCobrarPendiente, 2),
    'cobrados_hoy' => $cobradosHoy,
  ],
];

if (isset($_GET['ajax']) && (string)$_GET['ajax'] === 'repartos') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  echo json_encode($payloadRepartosAjax, JSON_UNESCAPED_UNICODE);
  exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reparto móvil</title>
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <style>
    :root {
      --bg: #eef2f6;
      --surface: #ffffff;
      --surface-soft: #f8fafc;
      --text: #1f2937;
      --muted: #6b7280;
      --border: #dbe3ec;
      --primary: #23384a;
      --primary-2: #31526b;
      --green: #198754;
      --green-2: #146c43;
      --blue: #0d6efd;
      --blue-2: #0a58ca;
      --orange: #fd7e14;
      --red: #dc3545;
      --shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
      --radius: 16px;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      background: var(--bg);
      color: var(--text);
      font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
    }

    .page {
      max-width: 880px;
      margin: 0 auto;
      padding-bottom: 24px;
    }

    .hero {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-2) 100%);
      color: #fff;
      padding: 20px 16px 18px;
      border-radius: 0 0 24px 24px;
      box-shadow: var(--shadow);
      margin-bottom: 16px;
    }

    .hero-title {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 26px;
      font-weight: 800;
      margin: 0 0 8px;
    }

    .hero-title i {
      color: #97d8a8;
    }

    .hero-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 10px 16px;
      font-size: 13px;
      color: rgba(255,255,255,0.86);
    }

    .vehicle-switcher {
      margin-top: 12px;
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vehicle-switcher select,
    .vehicle-switcher button,
    .client-go,
    .field-input,
    .stock-input,
    .btn,
    .nav-btn {
      border-radius: 10px;
      border: 1px solid var(--border);
      font: inherit;
    }

    .vehicle-switcher select {
      flex: 1 1 220px;
      min-height: 42px;
      padding: 0 12px;
    }

    .vehicle-switcher button {
      min-height: 42px;
      padding: 0 14px;
      background: #97d8a8;
      color: #173042;
      font-weight: 800;
      cursor: pointer;
    }

    .content {
      padding: 0 12px;
    }

    .flash {
      margin-bottom: 12px;
      padding: 14px 16px;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 700;
      box-shadow: var(--shadow);
    }

    .flash.success {
      background: #d1e7dd;
      color: #0f5132;
      border: 1px solid #badbcc;
    }

    .flash.error {
      background: #f8d7da;
      color: #842029;
      border: 1px solid #f5c2c7;
    }

    .stats-grid,
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 12px;
    }

    .metric,
    .summary,
    .delivery,
    .client-list,
    .stock-list,
    .selected-client,
    .empty {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
    }

    .metric,
    .summary {
      padding: 14px;
    }

    .metric-label,
    .summary-label,
    .section-label,
    .meta-label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
      font-weight: 800;
      margin-bottom: 6px;
    }

    .metric-value,
    .summary-value {
      font-size: 24px;
      font-weight: 800;
      line-height: 1.1;
    }

    .metric.sales .metric-value { color: var(--green); }
    .metric.pending .metric-value { color: var(--orange); }
    .metric.cash .metric-value { color: var(--blue); }
    .metric.stock .metric-value { color: var(--primary); }

    .summary {
      border-left: 5px solid var(--green);
    }

    .summary.orange { border-left-color: var(--orange); }
    .summary.blue { border-left-color: var(--blue); }

    .summary-hint {
      font-size: 12px;
      color: var(--muted);
      margin-top: 4px;
      line-height: 1.4;
    }

    .section {
      margin-bottom: 14px;
    }

    .section-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 8px;
      padding: 0 4px;
    }

    .section-title {
      font-size: 14px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--primary);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .section-subtitle {
      font-size: 12px;
      color: var(--muted);
      font-weight: 700;
    }

    .delivery-list,
    .client-list,
    .stock-list {
      padding: 12px;
    }

    .delivery {
      padding: 14px;
      margin-bottom: 12px;
      border-top: 4px solid var(--green);
    }

    .delivery:last-child,
    .client-item:last-child,
    .stock-item:last-child {
      margin-bottom: 0;
    }

    .delivery-top {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      align-items: flex-start;
      margin-bottom: 10px;
    }

    .delivery-title {
      font-size: 18px;
      font-weight: 800;
      margin: 0 0 4px;
    }

    .delivery-subtitle {
      font-size: 13px;
      color: var(--muted);
      line-height: 1.4;
    }

    .pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 999px;
      padding: 7px 11px;
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      white-space: nowrap;
    }

    .pill.cash {
      background: #d1e7dd;
      color: #0f5132;
    }

    .pill.account {
      background: #cfe2ff;
      color: #084298;
    }

    .status-row {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
    }

    .status-ok {
      background: #d1e7dd;
      color: #0f5132;
    }

    .status-wait {
      background: #fff3cd;
      color: #664d03;
    }

    .delivery-metrics {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 10px;
    }

    .delivery-metric {
      background: var(--surface-soft);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px;
    }

    .delivery-metric .meta-label {
      margin-bottom: 4px;
    }

    .delivery-metric strong {
      font-size: 21px;
    }

    .delivery-note {
      font-size: 14px;
      line-height: 1.45;
      margin-bottom: 10px;
    }

    .delivery-note {
      background: #fff3cd;
      border: 1px solid #ffecb5;
      border-radius: 12px;
      padding: 10px 12px;
      color: #664d03;
    }

    .detail-list {
      margin: 12px 0;
      border-top: 1px solid var(--border);
      padding-top: 10px;
    }

    .detail-item {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      padding: 8px 0;
      border-bottom: 1px solid #edf2f7;
    }

    .detail-item:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .detail-code {
      font-size: 12px;
      color: var(--muted);
      margin-top: 2px;
    }

    .action-row,
    .selected-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 12px;
    }

    .action-form {
      flex: 1 1 180px;
      margin: 0;
    }

    .delivery-address {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin-top: 10px;
      padding: 10px 12px;
      border-radius: 12px;
      background: #fff7f7;
      border: 1px solid #fecaca;
      color: var(--text);
      font-weight: 700;
      font-size: 14px;
      line-height: 1.35;
    }

    .delivery-address .addr-ico {
      color: var(--red);
      margin-top: 2px;
      flex: 0 0 auto;
    }

    .delivery-address.tap {
      cursor: pointer;
      width: 100%;
      text-align: left;
      font-family: inherit;
    }

    .delivery-address.tap:active {
      transform: scale(0.99);
    }

    .delivery-address .addr-go {
      margin-left: auto;
      color: var(--blue);
      font-size: 12px;
      font-weight: 800;
      white-space: nowrap;
      padding-top: 2px;
    }

    .delivery-actions {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px dashed #dbe3ee;
      display: grid;
      gap: 8px;
    }

    .delivery-actions .btn-primary-action {
      width: 100%;
      min-height: 52px;
      font-size: 16px;
      border-radius: 14px;
    }

    .delivery-actions-sec {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .delivery-actions-sec.one {
      grid-template-columns: 1fr;
    }

    .btn-nav {
      background: #fff;
      border: 1.5px solid #93c5fd;
      color: #1d4ed8;
      border-radius: 12px;
      min-height: 46px;
      font-weight: 800;
    }

    .btn-fail-soft {
      background: #fff;
      border: 1.5px solid #fecaca;
      color: #b91c1c;
      border-radius: 12px;
      min-height: 46px;
      font-weight: 800;
      width: 100%;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      font-family: inherit;
      font-size: 14px;
    }

    .btn-fail-soft.open {
      background: #fef2f2;
    }

    .fail-panel {
      display: none;
      background: #fff5f5;
      border: 1px solid #fecaca;
      border-radius: 12px;
      padding: 12px;
      margin-top: 2px;
    }

    .fail-panel.open {
      display: block;
    }

    .fail-panel .fail-label {
      font-size: 12px;
      font-weight: 800;
      color: #991b1b;
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .fail-panel input[type="text"] {
      width: 100%;
      min-height: 44px;
      border: 1px solid #fecaca;
      border-radius: 12px;
      padding: 0 12px;
      font-size: 15px;
      margin-bottom: 8px;
      font-family: inherit;
    }

    .btn,
    .nav-btn,
    .client-go {
      width: 100%;
      min-height: 44px;
      font-weight: 800;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      text-decoration: none;
      background: #fff;
      color: var(--text);
      border-radius: 12px;
      border: 1.5px solid var(--border);
      font-family: inherit;
      font-size: 14px;
    }

    .btn-deliver {
      background: var(--green);
      border-color: var(--green-2);
      color: #fff;
    }

    .btn-charge {
      background: var(--blue);
      border-color: var(--blue-2);
      color: #fff;
    }

    .btn-cta {
      background: #6f42c1;
      border-color: #5a32a3;
      color: #fff;
    }

    .btn-fail {
      background: #dc2626;
      border-color: #b91c1c;
      color: #fff;
    }

    .cta-box,
    .cash-box {
      border-radius: 12px;
      padding: 12px;
      margin-top: 10px;
    }

    .cta-box {
      background: #f3e8ff;
      border: 1px solid #e9d5ff;
    }

    .cash-box {
      background: #eff6ff;
      border: 1px solid #bfdbfe;
    }

    .cta-box .meta-label,
    .cash-box .meta-label {
      margin-bottom: 6px;
    }

    .cash-box .cash-hint,
    .cta-box .cash-hint {
      font-size: 13px;
      color: var(--muted);
      margin: -4px 0 10px;
      font-weight: 600;
    }

    .cta-saldo {
      font-size: 15px;
      font-weight: 800;
      margin-bottom: 10px;
    }

    .cta-saldo.debe {
      color: #b42318;
    }

    .cta-saldo.favor {
      color: #027a48;
    }

    .cta-row {
      display: flex;
      gap: 8px;
      align-items: stretch;
      flex-wrap: wrap;
    }

    .cta-row input[type="number"] {
      flex: 1 1 120px;
      min-height: 44px;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0 12px;
      font-size: 16px;
      font-weight: 700;
    }

    .cta-row .btn {
      flex: 1 1 160px;
      width: auto;
    }

    .fail-box {
      display: none;
    }

    .tel-link {
      color: var(--blue);
      text-decoration: none;
      font-weight: 800;
    }

    .live-status {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      color: var(--muted);
      font-weight: 600;
    }

    .live-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #94a3b8;
      flex: 0 0 auto;
    }

    .live-status.on .live-dot {
      background: #16a34a;
      box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.18);
      animation: livePulse 1.6s ease-in-out infinite;
    }

    .live-status.error .live-dot {
      background: #dc2626;
      box-shadow: none;
      animation: none;
    }

    @keyframes livePulse {
      0%, 100% { transform: scale(1); opacity: 1; }
      50% { transform: scale(1.15); opacity: 0.7; }
    }

    .reparto-toast {
      position: fixed;
      left: 50%;
      bottom: 22px;
      transform: translateX(-50%) translateY(120%);
      background: #0f172a;
      color: #fff;
      padding: 12px 16px;
      border-radius: 14px;
      font-size: 14px;
      font-weight: 700;
      z-index: 50;
      box-shadow: 0 12px 30px rgba(15, 23, 42, 0.28);
      opacity: 0;
      transition: transform .25s ease, opacity .25s ease;
      max-width: calc(100% - 28px);
      text-align: center;
    }

    .reparto-toast.show {
      transform: translateX(-50%) translateY(0);
      opacity: 1;
    }

    .rmodal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.55);
      z-index: 80;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .rmodal-backdrop.open {
      display: flex;
    }

    .rmodal {
      width: 100%;
      max-width: 420px;
      max-height: calc(100vh - 40px);
      overflow: auto;
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 18px 50px rgba(15, 23, 42, 0.35);
      animation: rmodalIn .18s ease-out;
    }

    @keyframes rmodalIn {
      from { transform: translateY(10px) scale(0.98); opacity: 0; }
      to { transform: translateY(0) scale(1); opacity: 1; }
    }

    .rmodal-head {
      padding: 16px 16px 10px;
      border-bottom: 1px solid var(--border);
    }

    .rmodal-head h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 800;
    }

    .rmodal-head .sub {
      margin-top: 4px;
      font-size: 13px;
      color: var(--muted);
      font-weight: 600;
    }

    .rmodal-body {
      padding: 14px 16px 8px;
    }

    .rmodal-amount {
      font-size: 28px;
      font-weight: 900;
      line-height: 1.1;
      margin: 8px 0 10px;
    }

    .rmodal-amount.cash { color: #1d4ed8; }
    .rmodal-amount.cc { color: #6f42c1; }

    .rmodal-msg {
      font-size: 14px;
      line-height: 1.45;
      color: var(--text);
      font-weight: 600;
    }

    .rmodal-msg strong { font-weight: 800; }

    .rmodal-hint {
      margin-top: 10px;
      font-size: 13px;
      color: var(--muted);
      font-weight: 600;
    }

    .rmodal-saldo {
      display: none;
      margin-top: 14px;
      padding: 12px;
      border-radius: 12px;
      background: #f3e8ff;
      border: 1px solid #e9d5ff;
    }

    .rmodal-saldo.show {
      display: block;
    }

    .rmodal-saldo .saldo-title {
      font-size: 13px;
      font-weight: 800;
      color: #5a32a3;
      margin-bottom: 6px;
    }

    .rmodal-saldo .saldo-deuda {
      font-size: 16px;
      font-weight: 900;
      color: #b42318;
      margin-bottom: 8px;
    }

    .rmodal-saldo .saldo-toggle {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      width: 100%;
      min-height: 54px;
      margin: 0 0 10px;
      padding: 12px 14px;
      border-radius: 14px;
      border: 2px solid #c4b5fd;
      background: #fff;
      color: #5b21b6;
      font-size: 15px;
      font-weight: 800;
      line-height: 1.25;
      text-align: center;
      cursor: pointer;
      -webkit-tap-highlight-color: transparent;
      user-select: none;
      touch-action: manipulation;
    }

    .rmodal-saldo .saldo-toggle i {
      font-size: 18px;
      flex: 0 0 auto;
    }

    .rmodal-saldo .saldo-toggle.on {
      border-color: #7c3aed;
      background: #7c3aed;
      color: #fff;
      box-shadow: 0 6px 16px rgba(124, 58, 237, 0.28);
    }

    .rmodal-saldo .saldo-toggle:disabled,
    .rmodal-saldo .saldo-toggle.locked {
      opacity: 0.95;
      cursor: default;
      pointer-events: none;
    }

    .rmodal-saldo .saldo-toggle.hidden {
      display: none;
    }

    .rmodal-saldo .saldo-monto-wrap {
      display: none;
    }

    .rmodal-saldo .saldo-monto-wrap.show {
      display: block;
    }

    .rmodal-saldo input[type="number"] {
      width: 100%;
      min-height: 46px;
      border: 1px solid #c4b5fd;
      border-radius: 12px;
      padding: 0 12px;
      font-size: 16px;
      font-weight: 800;
    }

    .rmodal-actions {
      display: grid;
      gap: 8px;
      padding: 12px 16px 16px;
    }

    .rmodal-actions .btn {
      width: 100%;
    }

    .btn-modal-cancel {
      background: #fff;
      border-color: var(--border);
      color: var(--text);
    }

    .empty {
      padding: 26px 18px;
      text-align: center;
      color: var(--muted);
      border: 2px dashed #cfd8e3;
    }

    .empty i {
      font-size: 34px;
      margin-bottom: 10px;
      display: block;
      color: #94a3b8;
    }

    .client-item,
    .stock-item {
      background: var(--surface-soft);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px;
      margin-bottom: 8px;
    }

    .client-item {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .client-main {
      flex: 1;
      min-width: 0;
      cursor: pointer;
    }

    .client-name {
      font-size: 15px;
      font-weight: 800;
      margin-bottom: 3px;
    }

    .client-address {
      font-size: 13px;
      color: var(--muted);
    }

    .selected-client {
      padding: 14px;
      margin-bottom: 12px;
      background: #e8f5e9;
      border-color: #badbcc;
    }

    .selected-title {
      font-size: 12px;
      color: #2b6f45;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 8px;
    }

    .selected-name {
      font-size: 16px;
      font-weight: 800;
      margin-bottom: 4px;
    }

    .selected-address {
      font-size: 14px;
      color: #2b6f45;
      margin-bottom: 10px;
    }

    .stock-item-head {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      align-items: center;
      margin-bottom: 12px;
    }

    .stock-name {
      font-size: 16px;
      font-weight: 800;
    }

    .stock-subtotal {
      font-size: 20px;
      color: var(--green);
      font-weight: 800;
      white-space: nowrap;
    }

    .stock-form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 12px;
    }

    .stock-field {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .stock-field.full {
      grid-column: 1 / -1;
    }

    .stock-input {
      min-height: 42px;
      padding: 0 12px;
      width: 100%;
      background: #fff;
    }

    .sell-btn {
      background: var(--green);
      border-color: var(--green-2);
      color: #fff;
    }

    .footer {
      text-align: center;
      color: var(--muted);
      font-size: 12px;
      padding: 18px 12px 6px;
    }

    @media (min-width: 740px) {
      .content {
        padding: 0 16px;
      }

      .stats-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
      }

      .summary-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 520px) {
      .delivery-top,
      .section-head,
      .client-item {
        flex-direction: column;
        align-items: stretch;
      }

      .delivery-metrics,
      .stock-form-grid,
      .stats-grid,
      .summary-grid {
        grid-template-columns: 1fr;
      }

      .action-row,
      .selected-actions {
        flex-direction: column;
      }

      .action-form {
        flex-basis: auto;
      }
    }
  </style>
</head>
<body>
  <div class="page">
    <header class="hero">
      <h1 class="hero-title"><i class="fas fa-truck"></i> <?=htmlspecialchars($nombreVehiculo !== '' ? $nombreVehiculo : 'Vehículo')?></h1>
      <div class="hero-meta">
        <span><i class="fas fa-user"></i> Chofer: <strong><?=htmlspecialchars($nombreChofer)?></strong></span>
        <?php if ($descripcionVehiculo !== '') { ?>
          <span><i class="fas fa-info-circle"></i> <?=htmlspecialchars($descripcionVehiculo)?></span>
        <?php } ?>
        <?php if ($modoAccesoReparto === 'token') { ?>
          <span><i class="fas fa-infinity"></i> Link sin vencimiento</span>
        <?php } elseif ($modoAccesoReparto === 'preview_admin') { ?>
          <span><i class="fas fa-eye"></i> Vista previa de reparto como administrador</span>
        <?php } ?>
      </div>

      <?php if ($modoAccesoReparto === 'preview_admin' && !empty($vehiculosDisponibles)) { ?>
        <form method="get" class="vehicle-switcher">
          <select name="idVehiculo" onchange="this.form.submit()">
            <?php foreach ($vehiculosDisponibles as $vehiculoItem) {
              $vehiculoIdItem = intval($vehiculoItem['idVehiculo']);
              $textoVehiculo = trim((string)($vehiculoItem['patente'] ?? 'Vehículo ' . $vehiculoIdItem));
              $textoChofer = trim((string)($vehiculoItem['nombreChofer'] ?? 'Sin reparto asignado'));
              $repartosItem = intval($vehiculoItem['repartosPendientes'] ?? 0);
            ?>
              <option value="<?=$vehiculoIdItem?>" <?=$vehiculoIdItem === $idVehiculo ? 'selected' : ''?>><?=htmlspecialchars($textoVehiculo . ' · ' . $textoChofer . ' · pendientes ' . $repartosItem)?></option>
            <?php } ?>
          </select>
          <button type="submit">Ver vehículo</button>
        </form>
      <?php } ?>
    </header>

    <main class="content">
      <?php if ($mensaje !== '') { ?>
        <div class="flash <?=$mensajeTipo === 'error' ? 'error' : 'success'?>"><?=htmlspecialchars($mensaje)?></div>
      <?php } ?>

      <section class="stats-grid">
        <div class="metric sales">
          <div class="metric-label">Vendido hoy</div>
          <div class="metric-value" id="metric-vendido-hoy">$<?=number_format($totalVentas, 0, '.', ',')?></div>
        </div>
        <div class="metric pending">
          <div class="metric-label">Ventas hoy</div>
          <div class="metric-value" id="metric-cant-ventas"><?=$cantVentas?></div>
        </div>
        <div class="metric cash">
          <div class="metric-label">Para rendir</div>
          <div class="metric-value" id="metric-para-rendir">$<?=number_format($totalRendirHoy, 0, '.', ',')?></div>
          <div class="summary-hint" id="metric-para-rendir-hint"<?=$totalRendirDesfasado > 0.009 ? '' : ' style="display:none;"'?>>
            Incluye $<span id="metric-para-rendir-desfasado"><?=number_format($totalRendirDesfasado, 0, '.', ',')?></span> cargados en otro vehículo.
          </div>
        </div>
      </section>

      <section class="summary-grid">
        <div class="summary orange">
          <div class="summary-label">Pendientes de entrega</div>
          <div class="summary-value" id="summary-pend-entrega"><?=$pendientesEntrega?></div>
          <div class="summary-hint">Entregas que faltan cerrar en domicilio.</div>
        </div>
        <div class="summary blue">
          <div class="summary-label">Pendientes de cobro</div>
          <div class="summary-value" id="summary-pend-cobro">$<?=number_format($totalCobrarPendiente, 0, '.', ',')?></div>
          <div class="summary-hint" id="summary-pend-cobro-hint"><?=$pendientesCobro?> entrega<?=($pendientesCobro === 1 ? '' : 's')?> en efectivo sin cobrar.</div>
        </div>
        <div class="summary">
          <div class="summary-label">Caja del chofer</div>
          <div class="summary-value" id="summary-caja">$<?=number_format($totalRendirHoy, 0, '.', ',')?></div>
          <div class="summary-hint" id="summary-caja-hint"><?=$cobradosHoy?> movimiento<?=($cobradosHoy === 1 ? '' : 's')?> pendiente<?=($cobradosHoy === 1 ? '' : 's')?> de rendición.<?php if ($totalRendirDesfasado > 0.009) { ?> Del total, $<?=number_format($totalRendirDesfasado, 0, '.', ',')?> sigue imputado a otro vehículo.<?php } ?></div>
        </div>
      </section>

      <section class="section">
        <div class="section-head">
          <div>
            <div class="section-title"><i class="fas fa-route"></i> Repartos activos</div>
            <div class="section-subtitle">Entregá y cobrá desde el celular</div>
          </div>
          <div class="live-status on" id="repartos-live-status" title="Se actualiza solo cuando llegan pedidos nuevos">
            <span class="live-dot"></span>
            <span id="repartos-live-text">En vivo</span>
          </div>
        </div>

        <div id="repartos-activos-root">
        <?php if (empty($repartosPendientes)) { ?>
          <div class="empty">
            <i class="fas fa-route"></i>
            No hay repartos activos para este vehículo.
          </div>
        <?php } else { ?>
          <div class="delivery-list">
            <?php foreach ($repartosPendientes as $reparto) {
              $direccionEntrega = trim((string)($reparto['direccion_entrega'] ?? ''));
              $telefonoCliente = trim((string)($reparto['telefono_cliente'] ?? ''));
              $formaCobro = trim((string)($reparto['forma_cobro'] ?? 'efectivo'));
              $esCuentaCorriente = $formaCobro === 'cuenta_corriente';
              $clienteNombre = trim((string)($reparto['cliente'] ?? 'Cliente'));
              $notaEntrega = trim((string)($reparto['nota'] ?? ''));
              $numeroVenta = intval($reparto['numero_venta_balmanz'] ?? 0);
              $ventaLabel = $numeroVenta > 0 ? 'Venta N° ' . $numeroVenta : 'Venta ' . trim((string)($reparto['venta_id_balmanz'] ?? ''));
              $yaEntregado = !empty($reparto['ya_entregado']);
              $yaCobrado = !empty($reparto['ya_cobrado']);
              $cobroPendiente = !$esCuentaCorriente && floatval($reparto['monto_cobrar']) > 0 && !$yaCobrado;
              $puedeCobrarCtaCte = !empty($reparto['puede_cobrar_cta_cte']);
              $saldoCtaCteCliente = floatval($reparto['cliente_saldo_cta_cte'] ?? 0);
              $montoDefaultCta = $saldoCtaCteCliente > 0 ? $saldoCtaCteCliente : 0;
              $puedeMarcarNoEntrega = !$yaEntregado && !$yaCobrado;
              $vehiculoDesfasado = intval($reparto['vehiculo_desfasado'] ?? 0) === 1;
              $patenteVehiculoLista = trim((string)($reparto['patente_vehiculo_lista'] ?? ''));
              $descripcionVehiculoLista = trim((string)($reparto['descripcion_vehiculo_lista'] ?? ''));
              $vehiculoListaTexto = trim($patenteVehiculoLista . ($descripcionVehiculoLista !== '' ? ' · ' . $descripcionVehiculoLista : ''));
            ?>
              <article class="delivery">
                <div class="delivery-top">
                  <div>
                    <h2 class="delivery-title"><?=htmlspecialchars($clienteNombre)?></h2>
                    <div class="delivery-subtitle">
                      <?=htmlspecialchars($ventaLabel)?> · <?=date('d/m H:i', strtotime($reparto['fecha']))?>
                      <?php if ($telefonoCliente !== '') { ?>
                        · <a class="tel-link" href="tel:<?=htmlspecialchars(preg_replace('/\s+/', '', $telefonoCliente), ENT_QUOTES)?>"><i class="fas fa-phone"></i> <?=htmlspecialchars($telefonoCliente)?></a>
                      <?php } ?>
                    </div>
                  </div>
                  <span class="pill <?=$esCuentaCorriente ? 'account' : 'cash'?>"><i class="fas <?=$esCuentaCorriente ? 'fa-file-invoice-dollar' : 'fa-hand-holding-usd'?>"></i> <?=$esCuentaCorriente ? 'Cuenta corriente' : 'Cobrar en efectivo'?></span>
                </div>

                <?php if ($vehiculoDesfasado) { ?>
                  <div class="delivery-note"><strong>Vehículo cargado:</strong> <?=htmlspecialchars($vehiculoListaTexto !== '' ? $vehiculoListaTexto : ('Vehículo #' . intval($reparto['idVehiculo'] ?? 0)))?></div>
                <?php } ?>

                <div class="status-row">
                  <span class="pill <?=$yaEntregado ? 'status-ok' : 'status-wait'?>"><i class="fas <?=$yaEntregado ? 'fa-check-circle' : 'fa-truck-loading'?>"></i> <?=$yaEntregado ? 'Entregado' : 'Pendiente de entrega'?></span>
                  <?php if ($esCuentaCorriente || floatval($reparto['monto_cobrar']) <= 0) { ?>
                    <span class="pill status-ok"><i class="fas fa-file-invoice"></i> Sin cobro en mano</span>
                  <?php } else { ?>
                    <span class="pill <?=$yaCobrado ? 'status-ok' : 'status-wait'?>"><i class="fas <?=$yaCobrado ? 'fa-coins' : 'fa-money-bill-wave'?>"></i> <?=$yaCobrado ? 'Cobrado' : 'Pendiente de cobro'?></span>
                  <?php } ?>
                </div>

                <div class="delivery-metrics">
                  <div class="delivery-metric">
                    <div class="meta-label">Total venta</div>
                    <strong>$<?=number_format(floatval($reparto['total']), 0, '.', ',')?></strong>
                  </div>
                  <div class="delivery-metric">
                    <div class="meta-label"><?=$esCuentaCorriente ? 'Cobro chofer' : 'Cobrar en entrega'?></div>
                    <strong>$<?=number_format($esCuentaCorriente ? 0 : floatval($reparto['monto_cobrar']), 0, '.', ',')?></strong>
                  </div>
                </div>

                <?php if ($direccionEntrega !== '') { ?>
                  <button type="button" class="delivery-address tap" onclick="abrirGoogleMapsDirect('<?=htmlspecialchars($direccionEntrega, ENT_QUOTES)?>');">
                    <i class="fas fa-map-marker-alt addr-ico"></i>
                    <span><?=htmlspecialchars($direccionEntrega)?></span>
                    <span class="addr-go"><i class="fas fa-directions"></i> Ir</span>
                  </button>
                <?php } else { ?>
                  <div class="delivery-address"><i class="fas fa-map-marker-alt addr-ico"></i> <span>Sin dirección cargada</span></div>
                <?php } ?>

                <?php if (!empty($reparto['detalle'])) { ?>
                  <div class="detail-list">
                    <div class="meta-label">Productos a entregar</div>
                    <?php foreach ($reparto['detalle'] as $detalle) {
                      $codigo = trim((string)($detalle['codigo_producto'] ?? ''));
                      $nombreProducto = trim((string)($detalle['nombre_producto'] ?? 'Producto'));
                      $cantidad = floatval($detalle['cantidad'] ?? 0);
                      $subtotal = floatval($detalle['subtotal'] ?? 0);
                    ?>
                      <div class="detail-item">
                        <div>
                          <strong><?=htmlspecialchars($nombreProducto)?></strong>
                          <?php if ($codigo !== '') { ?><div class="detail-code">Código <?=htmlspecialchars($codigo)?></div><?php } ?>
                        </div>
                        <div style="text-align:right;white-space:nowrap;">
                          <div><?=rtrim(rtrim(number_format($cantidad, 3, '.', ''), '0'), '.')?></div>
                          <div class="detail-code">$<?=number_format($subtotal, 0, '.', ',')?></div>
                        </div>
                      </div>
                    <?php } ?>
                  </div>
                <?php } ?>

                <?php if ($notaEntrega !== '') { ?>
                  <div class="delivery-note"><strong>Nota:</strong> <?=htmlspecialchars($notaEntrega)?></div>
                <?php } ?>

                <div class="delivery-actions">
                  <?php if (!$yaEntregado) { ?>
                    <button type="button"
                      class="btn btn-deliver btn-primary-action"
                      onclick='abrirModalCierreVenta(<?=json_encode([
                        'id' => intval($reparto['idVentaConductor']),
                        'idVehiculo' => intval($reparto['idVehiculo'] ?? 0),
                        'cliente' => $clienteNombre,
                        'venta' => $ventaLabel,
                        'forma' => $formaCobro,
                        'monto' => round($esCuentaCorriente ? 0 : floatval($reparto['monto_cobrar']), 2),
                        'total' => round(floatval($reparto['total'] ?? 0), 2),
                        'puedeCobrarCta' => !empty($puedeCobrarCtaCte),
                        'saldoCta' => round($saldoCtaCteCliente, 2),
                      ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)?>)'>
                      <i class="fas fa-check-circle"></i>
                      <?=$esCuentaCorriente ? 'Cerrar entrega' : ($cobroPendiente ? 'Cobrar y cerrar' : 'Cerrar entrega')?>
                    </button>
                    <div class="delivery-actions-sec <?=$direccionEntrega === '' ? 'one' : ''?>">
                      <?php if ($direccionEntrega !== '') { ?>
                        <button type="button" class="btn-nav" onclick="abrirGoogleMapsDirect('<?=htmlspecialchars($direccionEntrega, ENT_QUOTES)?>');">
                          <i class="fas fa-directions"></i> Cómo llegar
                        </button>
                      <?php } ?>
                      <?php if ($puedeMarcarNoEntrega) { ?>
                        <button type="button" class="btn-fail-soft" data-fail-toggle="fail-<?=intval($reparto['idVentaConductor'])?>" onclick="toggleFailPanel(this)">
                          <i class="fas fa-times-circle"></i> No entregué
                        </button>
                      <?php } ?>
                    </div>
                    <?php if ($puedeMarcarNoEntrega) { ?>
                      <div class="fail-panel" id="fail-<?=intval($reparto['idVentaConductor'])?>">
                        <div class="fail-label">Motivo de no entrega</div>
                        <form method="post" onsubmit="return confirmarNoEntrega(this);">
                          <input type="hidden" name="accion_reparto" value="marcar_no_entregado">
                          <input type="hidden" name="idVentaConductor" value="<?=intval($reparto['idVentaConductor'])?>">
                          <input type="hidden" name="idVehiculoEntrega" value="<?=intval($reparto['idVehiculo'] ?? 0)?>">
                          <input type="text" name="motivo_no_entrega" maxlength="255" placeholder="Ej. no estaba, cerrado, rechazo" required>
                          <button type="submit" class="btn btn-fail"><i class="fas fa-exclamation-triangle"></i> Confirmar no entrega</button>
                        </form>
                      </div>
                    <?php } ?>
                  <?php } elseif ($cobroPendiente) { ?>
                    <button type="button"
                      class="btn btn-charge btn-primary-action"
                      onclick='abrirModalCierreVenta(<?=json_encode([
                        'id' => intval($reparto['idVentaConductor']),
                        'idVehiculo' => intval($reparto['idVehiculo'] ?? 0),
                        'cliente' => $clienteNombre,
                        'venta' => $ventaLabel,
                        'forma' => 'efectivo',
                        'monto' => round(floatval($reparto['monto_cobrar']), 2),
                        'total' => round(floatval($reparto['total'] ?? 0), 2),
                        'soloCobro' => true,
                      ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)?>)'>
                      <i class="fas fa-hand-holding-usd"></i> Cobrar efectivo $<?=number_format(floatval($reparto['monto_cobrar']), 0, '.', ',')?>
                    </button>
                  <?php } ?>
                </div>

                <?php if ($yaEntregado && $puedeCobrarCtaCte && $saldoCtaCteCliente > 0) { ?>
                  <div class="delivery-actions" style="border-top:none;padding-top:0;margin-top:8px;">
                    <button type="button"
                      class="btn btn-cta btn-primary-action"
                      onclick='abrirModalCierreVenta(<?=json_encode([
                        'id' => intval($reparto['idVentaConductor']),
                        'idVehiculo' => intval($reparto['idVehiculo'] ?? 0),
                        'cliente' => $clienteNombre,
                        'venta' => $ventaLabel,
                        'forma' => 'cuenta_corriente',
                        'monto' => 0,
                        'soloSaldo' => true,
                        'puedeCobrarCta' => true,
                        'saldoCta' => round($saldoCtaCteCliente, 2),
                      ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)?>)'>
                      <i class="fas fa-file-invoice-dollar"></i> Cobrar saldo cta. cte. $<?=number_format($saldoCtaCteCliente, 0, '.', ',')?>
                    </button>
                  </div>
                <?php } ?>
              </article>
            <?php } ?>
          </div>
        <?php } ?>
        </div>
      </section>

    </main>

    <footer class="footer"><i class="fas fa-lock"></i> Link seguro para chofer</footer>
  </div>
  <div id="reparto-toast" class="reparto-toast" aria-live="polite"></div>

  <div id="rmodal-backdrop" class="rmodal-backdrop" onclick="if (event.target === this) cerrarModalCierreVenta();">
    <div class="rmodal" role="dialog" aria-modal="true" aria-labelledby="rmodal-title">
      <div class="rmodal-head">
        <h3 id="rmodal-title">Cerrar entrega</h3>
        <div class="sub" id="rmodal-sub"></div>
      </div>
      <div class="rmodal-body">
        <div class="rmodal-amount" id="rmodal-amount"></div>
        <div class="rmodal-msg" id="rmodal-msg"></div>
        <div class="rmodal-hint" id="rmodal-hint"></div>
        <div class="rmodal-saldo" id="rmodal-saldo">
          <div class="saldo-title">Saldo de cuenta corriente</div>
          <div class="saldo-deuda" id="rmodal-saldo-deuda">Debe $0</div>
          <button type="button" class="saldo-toggle" id="rmodal-saldo-toggle" aria-pressed="false">
            <i class="fas fa-plus-circle"></i>
            <span id="rmodal-saldo-toggle-txt">También cobro saldo del cliente</span>
          </button>
          <div class="saldo-monto-wrap" id="rmodal-saldo-monto-wrap">
            <input type="number" id="rmodal-saldo-input" min="0.01" step="0.01" inputmode="decimal" placeholder="Monto a cobrar">
          </div>
        </div>
      </div>
      <div class="rmodal-actions">
        <form method="post" id="rmodal-form" onsubmit="return prepararSubmitCierre(this);">
          <input type="hidden" name="accion_reparto" id="rmodal-accion" value="marcar_entregado">
          <input type="hidden" name="idVentaConductor" id="rmodal-id" value="">
          <input type="hidden" name="idVehiculoEntrega" id="rmodal-vehiculo" value="">
          <input type="hidden" name="monto_cta_cte" id="rmodal-monto-cta" value="">
          <button type="submit" class="btn" id="rmodal-confirm"><i class="fas fa-check"></i> Confirmar</button>
        </form>
        <button type="button" class="btn btn-modal-cancel" onclick="cerrarModalCierreVenta();">Cancelar</button>
      </div>
    </div>
  </div>

  <script>
    var REPARTO_POLL = {
      url: <?= json_encode(
        (isset($_SERVER['REQUEST_URI']) ? strtok((string)$_SERVER['REQUEST_URI'], '?') : 'conductor_ventas_mobile.php')
        . '?' . http_build_query(array_filter([
          'token' => $token !== '' ? $token : null,
          'idVehiculo' => $idVehiculo > 0 ? $idVehiculo : null,
          'ajax' => 'repartos',
        ]))
      , JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
      firma: <?= json_encode($firmaRepartos) ?>,
      ids: <?= json_encode(array_map(static function ($it) {
        return (int)($it['idVentaConductor'] ?? 0);
      }, $itemsRepartoAjax)) ?>,
      intervaloMs: 10000,
      intervaloOcultoMs: 30000,
      timer: null,
      enCurso: false
    };

    function toggleFailPanel(btn) {
      var id = btn && btn.getAttribute('data-fail-toggle');
      if (!id) return;
      var panel = document.getElementById(id);
      if (!panel) return;
      var open = !panel.classList.contains('open');
      panel.classList.toggle('open', open);
      btn.classList.toggle('open', open);
      if (open) {
        var input = panel.querySelector('input[name="motivo_no_entrega"]');
        if (input) {
          setTimeout(function () { input.focus(); }, 50);
        }
      }
    }

    function abrirGoogleMapsDirect(direccion) {
      if (!direccion) {
        return;
      }
      var url = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(direccion + ', Argentina');
      window.open(url, '_blank');
    }

    function fmtMoneyDec(num) {
      var n = parseFloat(num || 0) || 0;
      return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function isSaldoToggleOn() {
      var btn = document.getElementById('rmodal-saldo-toggle');
      return !!(btn && btn.classList.contains('on'));
    }

    function setSaldoToggle(on, opts) {
      opts = opts || {};
      var btn = document.getElementById('rmodal-saldo-toggle');
      var txt = document.getElementById('rmodal-saldo-toggle-txt');
      var icon = btn ? btn.querySelector('i') : null;
      var input = document.getElementById('rmodal-saldo-input');
      if (!btn) return;
      btn.classList.toggle('on', !!on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (opts.locked) {
        btn.classList.add('locked');
        btn.disabled = true;
      } else {
        btn.classList.remove('locked');
        btn.disabled = false;
      }
      if (opts.hidden) {
        btn.classList.add('hidden');
      } else {
        btn.classList.remove('hidden');
      }
      if (txt) {
        txt.textContent = on
          ? (opts.onText || 'Sí, también cobro saldo')
          : (opts.offText || 'También cobro saldo del cliente');
      }
      if (icon) {
        icon.className = on ? 'fas fa-check-circle' : 'fas fa-plus-circle';
      }
      if (on && input && !(parseFloat(String(input.value || '0').replace(',', '.')) > 0)) {
        var maxSaldo = parseFloat(input.dataset.saldoMax || '0') || 0;
        if (maxSaldo > 0) input.value = maxSaldo.toFixed(2);
      }
      if (!on && input && !opts.keepMonto) {
        input.value = '';
      }
      syncSaldoModalUi();
      if (on && !opts.skipFocus) {
        if (input) setTimeout(function () { input.focus(); }, 40);
      }
    }

    function cerrarModalCierreVenta() {
      var backdrop = document.getElementById('rmodal-backdrop');
      if (backdrop) backdrop.classList.remove('open');
      document.body.style.overflow = '';
      var wrap = document.getElementById('rmodal-saldo-monto-wrap');
      var saldoBox = document.getElementById('rmodal-saldo');
      setSaldoToggle(false, { skipFocus: true });
      if (wrap) wrap.classList.remove('show');
      if (saldoBox) saldoBox.classList.remove('show');
      document.getElementById('rmodal-monto-cta').value = '';
    }

    function syncSaldoModalUi() {
      var wrap = document.getElementById('rmodal-saldo-monto-wrap');
      var confirmBtn = document.getElementById('rmodal-confirm');
      var input = document.getElementById('rmodal-saldo-input');
      var accion = String((document.getElementById('rmodal-accion') || {}).value || '');
      var soloSaldo = accion === 'cobrar_cuenta_corriente';
      var on = soloSaldo || isSaldoToggleOn();
      if (wrap) wrap.classList.toggle('show', on);
      if (on && input) {
        var monto = parseFloat(String(input.value || '0').replace(',', '.')) || 0;
        if (confirmBtn) {
          if (soloSaldo) {
            confirmBtn.innerHTML = monto > 0
              ? ('<i class="fas fa-file-invoice-dollar"></i> Confirmar cobro $' + fmtMoneyDec(monto))
              : '<i class="fas fa-file-invoice-dollar"></i> Confirmar cobro de saldo';
          } else {
            confirmBtn.innerHTML = monto > 0
              ? ('<i class="fas fa-check-circle"></i> Entregar y cobrar $' + fmtMoneyDec(monto))
              : '<i class="fas fa-check-circle"></i> Entregar y cobrar saldo';
          }
        }
      } else if (confirmBtn && confirmBtn.dataset.baseLabel) {
        confirmBtn.innerHTML = confirmBtn.dataset.baseLabel;
      }
    }

    function prepararSubmitCierre(form) {
      var accion = String((document.getElementById('rmodal-accion') || {}).value || '');
      var input = document.getElementById('rmodal-saldo-input');
      var hidden = document.getElementById('rmodal-monto-cta');
      var saldoBox = document.getElementById('rmodal-saldo');
      var quiereSaldo = !!(saldoBox && saldoBox.classList.contains('show') && isSaldoToggleOn());
      var monto = parseFloat(String(input && input.value ? input.value : '0').replace(',', '.')) || 0;

      if (accion === 'cobrar_cuenta_corriente') {
        if (!(monto > 0)) {
          alert('Ingresá el monto del saldo a cobrar');
          return false;
        }
        if (!confirm('¿Confirmás cobrar $' + monto.toFixed(2) + ' del saldo de cuenta corriente?\nEl efectivo queda en tu caja para rendir.')) {
          return false;
        }
        hidden.value = String(monto);
        return true;
      }

      if (quiereSaldo) {
        if (!(monto > 0)) {
          alert('Ingresá el monto del saldo a cobrar, o tocá de nuevo para cancelar');
          return false;
        }
        if (!confirm('¿Confirmás cobrar $' + monto.toFixed(2) + ' del saldo de cuenta corriente?\n\nEso es EFECTIVO aparte de la venta (la venta ya está en cta. cte.).')) {
          return false;
        }
        hidden.value = String(monto);
      } else {
        hidden.value = '';
      }
      return true;
    }

    function abrirModalCierreVenta(data) {
      data = data || {};
      var forma = String(data.forma || 'efectivo');
      var esCc = forma === 'cuenta_corriente';
      var monto = parseFloat(data.monto || 0) || 0;
      var soloCobro = !!data.soloCobro;
      var soloSaldo = !!data.soloSaldo;
      var puedeCobrarCta = !!data.puedeCobrarCta;
      var saldoCta = parseFloat(data.saldoCta || 0) || 0;
      var cliente = String(data.cliente || 'Cliente');
      var venta = String(data.venta || '');
      var id = parseInt(data.id || 0, 10) || 0;
      var idVeh = parseInt(data.idVehiculo || 0, 10) || 0;
      if (id <= 0) return;

      var title = document.getElementById('rmodal-title');
      var sub = document.getElementById('rmodal-sub');
      var amount = document.getElementById('rmodal-amount');
      var msg = document.getElementById('rmodal-msg');
      var hint = document.getElementById('rmodal-hint');
      var accion = document.getElementById('rmodal-accion');
      var confirmBtn = document.getElementById('rmodal-confirm');
      var backdrop = document.getElementById('rmodal-backdrop');
      var saldoBox = document.getElementById('rmodal-saldo');
      var saldoDeuda = document.getElementById('rmodal-saldo-deuda');
      var input = document.getElementById('rmodal-saldo-input');
      var wrap = document.getElementById('rmodal-saldo-monto-wrap');

      document.getElementById('rmodal-id').value = String(id);
      document.getElementById('rmodal-vehiculo').value = String(idVeh);
      document.getElementById('rmodal-monto-cta').value = '';
      sub.textContent = cliente + (venta ? (' · ' + venta) : '');
      setSaldoToggle(false, { skipFocus: true });
      if (wrap) wrap.classList.remove('show');
      if (saldoBox) saldoBox.classList.remove('show');

      if (soloSaldo) {
        title.textContent = 'Cobrar saldo · Cuenta corriente';
        amount.className = 'rmodal-amount cc';
        amount.textContent = 'Saldo del cliente';
        msg.innerHTML = 'Cobrá un pago a cuenta del cliente. <strong>No es el cobro de esta venta</strong> (esa ya está en cta. cte.).';
        hint.textContent = 'El efectivo queda en tu caja para rendir.';
        accion.value = 'cobrar_cuenta_corriente';
        confirmBtn.className = 'btn btn-cta';
        confirmBtn.dataset.baseLabel = '<i class="fas fa-file-invoice-dollar"></i> Confirmar cobro de saldo';
        confirmBtn.innerHTML = confirmBtn.dataset.baseLabel;
        if (saldoBox && saldoCta > 0) {
          saldoBox.classList.add('show');
          saldoDeuda.textContent = 'Debe $' + fmtMoneyDec(saldoCta);
          if (input) input.value = saldoCta.toFixed(2);
          setSaldoToggle(true, {
            locked: true,
            hidden: true,
            skipFocus: true,
            onText: 'Cobro de saldo'
          });
        }
      } else if (esCc) {
        title.textContent = 'Cerrar entrega · Cuenta corriente';
        amount.className = 'rmodal-amount cc';
        amount.textContent = 'Sin cobro en mano';
        msg.innerHTML = 'Esta venta ya está cargada en <strong>cuenta corriente</strong>. Entregá la mercadería y <strong>no cobrés efectivo por esta venta</strong>.';
        hint.textContent = '';
        accion.value = 'marcar_entregado';
        confirmBtn.className = 'btn btn-cta';
        confirmBtn.dataset.baseLabel = '<i class="fas fa-check-circle"></i> Confirmar entrega';
        confirmBtn.innerHTML = confirmBtn.dataset.baseLabel;
        if (saldoBox && puedeCobrarCta && saldoCta > 0) {
          saldoBox.classList.add('show');
          saldoDeuda.textContent = 'Debe $' + fmtMoneyDec(saldoCta);
          if (input) {
            input.value = '';
            input.placeholder = 'Monto a cobrar (debe $' + fmtMoneyDec(saldoCta) + ')';
            input.dataset.saldoMax = saldoCta.toFixed(2);
          }
          setSaldoToggle(false, { skipFocus: true });
        }
      } else if (monto > 0) {
        title.textContent = soloCobro ? 'Cobro en efectivo' : 'Cerrar entrega · Efectivo';
        amount.className = 'rmodal-amount cash';
        amount.textContent = '$' + fmtMoneyDec(monto);
        msg.innerHTML = soloCobro
          ? 'Pedile <strong>$' + escHtml(fmtMoneyDec(monto)) + '</strong> al cliente y confirmá el cobro.'
          : 'Tenés que cobrar <strong>$' + escHtml(fmtMoneyDec(monto)) + '</strong> al cliente al entregar.';
        hint.textContent = 'El efectivo queda en tu caja para rendir con el cajero.';
        accion.value = soloCobro ? 'marcar_cobrado' : 'marcar_entregado';
        confirmBtn.className = 'btn btn-charge';
        confirmBtn.dataset.baseLabel = soloCobro
          ? '<i class="fas fa-hand-holding-usd"></i> Confirmar cobro'
          : '<i class="fas fa-hand-holding-usd"></i> Cobré y entregué';
        confirmBtn.innerHTML = confirmBtn.dataset.baseLabel;
      } else {
        title.textContent = 'Cerrar entrega';
        amount.className = 'rmodal-amount';
        amount.textContent = 'Sin cobro pendiente';
        msg.innerHTML = 'Confirmá que entregaste el pedido. Esta venta no tiene monto para cobrar en mano.';
        hint.textContent = '';
        accion.value = 'marcar_entregado';
        confirmBtn.className = 'btn btn-deliver';
        confirmBtn.dataset.baseLabel = '<i class="fas fa-check-circle"></i> Confirmar entrega';
        confirmBtn.innerHTML = confirmBtn.dataset.baseLabel;
      }

      backdrop.classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    document.getElementById('rmodal-saldo-toggle').addEventListener('click', function () {
      if (this.disabled || this.classList.contains('locked')) return;
      setSaldoToggle(!isSaldoToggleOn());
    });
    document.getElementById('rmodal-saldo-input').addEventListener('input', syncSaldoModalUi);

    function confirmarNoEntrega(form) {
      var input = form.querySelector('[name="motivo_no_entrega"]');
      var motivo = String(input && input.value ? input.value : '').trim();
      if (!motivo) {
        alert('Ingresá el motivo de la no entrega');
        return false;
      }
      return confirm('¿Confirmás que no pudiste entregar?\nMotivo: ' + motivo + '\n\nQuedará pendiente en la rendición con el cajero para devolver stock y cuenta corriente.');
    }

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') cerrarModalCierreVenta();
    });

    function escHtml(str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function escAttr(str) {
      return escHtml(str).replace(/\n/g, ' ');
    }

    function fmtMoney(num) {
      var n = Math.round(parseFloat(num || 0) || 0);
      return n.toLocaleString('es-AR');
    }

    function fmtCant(num) {
      var n = parseFloat(num || 0) || 0;
      var s = n.toFixed(3);
      return s.replace(/\.?0+$/, '');
    }

    function fmtFechaCorta(val) {
      var s = String(val || '').trim();
      if (!s) return '';
      var d = new Date(s.replace(' ', 'T'));
      if (isNaN(d.getTime())) return escHtml(s);
      var dd = String(d.getDate()).padStart(2, '0');
      var mm = String(d.getMonth() + 1).padStart(2, '0');
      var hh = String(d.getHours()).padStart(2, '0');
      var mi = String(d.getMinutes()).padStart(2, '0');
      return dd + '/' + mm + ' ' + hh + ':' + mi;
    }

    function setLiveStatus(ok, texto) {
      var box = document.getElementById('repartos-live-status');
      var txt = document.getElementById('repartos-live-text');
      if (!box || !txt) return;
      box.classList.toggle('on', !!ok);
      box.classList.toggle('error', !ok);
      txt.textContent = texto || (ok ? 'En vivo' : 'Sin conexión');
    }

    function mostrarToastReparto(msg) {
      var el = document.getElementById('reparto-toast');
      if (!el) return;
      el.textContent = msg;
      el.classList.add('show');
      clearTimeout(mostrarToastReparto._t);
      mostrarToastReparto._t = setTimeout(function () {
        el.classList.remove('show');
      }, 3200);
    }

    function usuarioEditandoReparto() {
      var el = document.activeElement;
      if (!el || !el.closest) return false;
      if (!el.closest('#repartos-activos-root')) return false;
      var tag = String(el.tagName || '').toUpperCase();
      return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || tag === 'BUTTON';
    }

    function renderDetalle(detalle) {
      if (!Array.isArray(detalle) || !detalle.length) return '';
      var html = '<div class="detail-list"><div class="meta-label">Productos a entregar</div>';
      detalle.forEach(function (det) {
        var codigo = String(det.codigo_producto || '').trim();
        html += '<div class="detail-item"><div><strong>' + escHtml(det.nombre_producto || 'Producto') + '</strong>'
          + (codigo ? '<div class="detail-code">Código ' + escHtml(codigo) + '</div>' : '')
          + '</div><div style="text-align:right;white-space:nowrap;"><div>' + escHtml(fmtCant(det.cantidad))
          + '</div><div class="detail-code">$' + escHtml(fmtMoney(det.subtotal)) + '</div></div></div>';
      });
      html += '</div>';
      return html;
    }

    function renderDeliveryCard(item) {
      var id = parseInt(item.idVentaConductor || 0, 10) || 0;
      var idVeh = parseInt(item.idVehiculo || 0, 10) || 0;
      var forma = String(item.forma_cobro || 'efectivo');
      var esCc = forma === 'cuenta_corriente';
      var yaEnt = !!item.ya_entregado;
      var yaCob = !!item.ya_cobrado;
      var montoCobrar = parseFloat(item.monto_cobrar || 0) || 0;
      var cobroPendiente = !esCc && montoCobrar > 0 && !yaCob;
      var puedeCta = !!item.puede_cobrar_cta_cte;
      var puedeNoEntrega = !yaEnt && !yaCob;
      var saldo = parseFloat(item.cliente_saldo_cta_cte || 0) || 0;
      var nro = parseInt(item.numero_venta_balmanz || 0, 10) || 0;
      var ventaLabel = nro > 0 ? ('Venta N° ' + nro) : ('Venta ' + String(item.venta_id_balmanz || '').trim());
      var tel = String(item.telefono_cliente || '').trim();
      var dir = String(item.direccion_entrega || '').trim();
      var nota = String(item.nota || '').trim();
      var desfasado = !!item.vehiculo_desfasado;
      var vehTxt = [item.patente_vehiculo_lista, item.descripcion_vehiculo_lista].filter(Boolean).join(' · ');

      var html = '<article class="delivery" data-id="' + id + '">';
      html += '<div class="delivery-top"><div><h2 class="delivery-title">' + escHtml(item.cliente || 'Cliente') + '</h2>';
      html += '<div class="delivery-subtitle">' + escHtml(ventaLabel) + ' · ' + fmtFechaCorta(item.fecha);
      if (tel) {
        html += ' · <a class="tel-link" href="tel:' + escAttr(tel.replace(/\s+/g, '')) + '"><i class="fas fa-phone"></i> ' + escHtml(tel) + '</a>';
      }
      html += '</div></div>';
      html += '<span class="pill ' + (esCc ? 'account' : 'cash') + '"><i class="fas ' + (esCc ? 'fa-file-invoice-dollar' : 'fa-hand-holding-usd') + '"></i> '
        + (esCc ? 'Cuenta corriente' : 'Cobrar en efectivo') + '</span></div>';

      if (desfasado) {
        html += '<div class="delivery-note"><strong>Vehículo cargado:</strong> ' + escHtml(vehTxt || ('Vehículo #' + idVeh)) + '</div>';
      }

      html += '<div class="status-row">';
      html += '<span class="pill ' + (yaEnt ? 'status-ok' : 'status-wait') + '"><i class="fas ' + (yaEnt ? 'fa-check-circle' : 'fa-truck-loading') + '"></i> '
        + (yaEnt ? 'Entregado' : 'Pendiente de entrega') + '</span>';
      if (esCc || montoCobrar <= 0) {
        html += '<span class="pill status-ok"><i class="fas fa-file-invoice"></i> Sin cobro en mano</span>';
      } else {
        html += '<span class="pill ' + (yaCob ? 'status-ok' : 'status-wait') + '"><i class="fas ' + (yaCob ? 'fa-coins' : 'fa-money-bill-wave') + '"></i> '
          + (yaCob ? 'Cobrado' : 'Pendiente de cobro') + '</span>';
      }
      html += '</div>';

      html += '<div class="delivery-metrics"><div class="delivery-metric"><div class="meta-label">Total venta</div><strong>$'
        + escHtml(fmtMoney(item.total)) + '</strong></div><div class="delivery-metric"><div class="meta-label">'
        + (esCc ? 'Cobro chofer' : 'Cobrar en entrega') + '</div><strong>$'
        + escHtml(fmtMoney(esCc ? 0 : montoCobrar)) + '</strong></div></div>';

      if (dir) {
        html += '<button type="button" class="delivery-address tap" onclick="abrirGoogleMapsDirect(' + JSON.stringify(dir) + ');">'
          + '<i class="fas fa-map-marker-alt addr-ico"></i><span>' + escHtml(dir) + '</span>'
          + '<span class="addr-go"><i class="fas fa-directions"></i> Ir</span></button>';
      } else {
        html += '<div class="delivery-address"><i class="fas fa-map-marker-alt addr-ico"></i> <span>Sin dirección cargada</span></div>';
      }

      html += renderDetalle(item.detalle);

      if (nota) {
        html += '<div class="delivery-note"><strong>Nota:</strong> ' + escHtml(nota) + '</div>';
      }

      html += '<div class="delivery-actions">';
      if (!yaEnt) {
        var payloadCierre = {
          id: id,
          idVehiculo: idVeh,
          cliente: item.cliente || 'Cliente',
          venta: ventaLabel,
          forma: forma,
          monto: esCc ? 0 : montoCobrar,
          total: parseFloat(item.total || 0) || 0,
          puedeCobrarCta: puedeCta,
          saldoCta: Math.round(saldo * 100) / 100
        };
        var labelCierre = esCc ? 'Cerrar entrega' : (cobroPendiente ? 'Cobrar y cerrar' : 'Cerrar entrega');
        html += '<button type="button" class="btn btn-deliver btn-primary-action" data-cierre="'
          + escAttr(JSON.stringify(payloadCierre))
          + '" onclick="abrirModalCierreVenta(JSON.parse(this.getAttribute(\'data-cierre\')))">'
          + '<i class="fas fa-check-circle"></i> ' + escHtml(labelCierre) + '</button>';
        html += '<div class="delivery-actions-sec' + (dir ? '' : ' one') + '">';
        if (dir) {
          html += '<button type="button" class="btn-nav" onclick="abrirGoogleMapsDirect(' + JSON.stringify(dir) + ');">'
            + '<i class="fas fa-directions"></i> Cómo llegar</button>';
        }
        if (puedeNoEntrega) {
          html += '<button type="button" class="btn-fail-soft" data-fail-toggle="fail-' + id + '" onclick="toggleFailPanel(this)">'
            + '<i class="fas fa-times-circle"></i> No entregué</button>';
        }
        html += '</div>';
        if (puedeNoEntrega) {
          html += '<div class="fail-panel" id="fail-' + id + '"><div class="fail-label">Motivo de no entrega</div>'
            + '<form method="post" onsubmit="return confirmarNoEntrega(this);">'
            + '<input type="hidden" name="accion_reparto" value="marcar_no_entregado">'
            + '<input type="hidden" name="idVentaConductor" value="' + id + '">'
            + '<input type="hidden" name="idVehiculoEntrega" value="' + idVeh + '">'
            + '<input type="text" name="motivo_no_entrega" maxlength="255" placeholder="Ej. no estaba, cerrado, rechazo" required>'
            + '<button type="submit" class="btn btn-fail"><i class="fas fa-exclamation-triangle"></i> Confirmar no entrega</button></form></div>';
        }
      } else if (cobroPendiente) {
        var payloadCobro = {
          id: id,
          idVehiculo: idVeh,
          cliente: item.cliente || 'Cliente',
          venta: ventaLabel,
          forma: 'efectivo',
          monto: montoCobrar,
          total: parseFloat(item.total || 0) || 0,
          soloCobro: true
        };
        html += '<button type="button" class="btn btn-charge btn-primary-action" data-cierre="'
          + escAttr(JSON.stringify(payloadCobro))
          + '" onclick="abrirModalCierreVenta(JSON.parse(this.getAttribute(\'data-cierre\')))">'
          + '<i class="fas fa-hand-holding-usd"></i> Cobrar efectivo $' + escHtml(fmtMoney(montoCobrar)) + '</button>';
      }
      html += '</div>';

      if (yaEnt && puedeCta && saldo > 0) {
        var payloadSaldo = {
          id: id,
          idVehiculo: idVeh,
          cliente: item.cliente || 'Cliente',
          venta: ventaLabel,
          forma: 'cuenta_corriente',
          monto: 0,
          soloSaldo: true,
          puedeCobrarCta: true,
          saldoCta: Math.round(saldo * 100) / 100
        };
        html += '<div class="delivery-actions" style="border-top:none;padding-top:0;margin-top:8px;">'
          + '<button type="button" class="btn btn-cta btn-primary-action" data-cierre="'
          + escAttr(JSON.stringify(payloadSaldo))
          + '" onclick="abrirModalCierreVenta(JSON.parse(this.getAttribute(\'data-cierre\')))">'
          + '<i class="fas fa-file-invoice-dollar"></i> Cobrar saldo cta. cte. $' + escHtml(fmtMoney(saldo))
          + '</button></div>';
      }

      html += '</article>';
      return html;
    }

    function actualizarResumen(resumen) {
      if (!resumen) return;
      var setTxt = function (id, txt) {
        var el = document.getElementById(id);
        if (el) el.textContent = txt;
      };
      setTxt('metric-vendido-hoy', '$' + fmtMoney(resumen.total_ventas));
      setTxt('metric-cant-ventas', String(resumen.cant_ventas || 0));
      setTxt('metric-para-rendir', '$' + fmtMoney(resumen.total_rendir));
      setTxt('summary-pend-entrega', String(resumen.pendientes_entrega || 0));
      setTxt('summary-pend-cobro', '$' + fmtMoney(resumen.total_cobrar_pendiente));
      var nCob = parseInt(resumen.pendientes_cobro || 0, 10) || 0;
      setTxt('summary-pend-cobro-hint', nCob + ' entrega' + (nCob === 1 ? '' : 's') + ' en efectivo sin cobrar.');
      setTxt('summary-caja', '$' + fmtMoney(resumen.total_rendir));
      var nMov = parseInt(resumen.cobrados_hoy || 0, 10) || 0;
      var desfasado = parseFloat(resumen.total_rendir_desfasado || 0) || 0;
      var hintCaja = nMov + ' movimiento' + (nMov === 1 ? '' : 's') + ' pendiente' + (nMov === 1 ? '' : 's') + ' de rendición.';
      if (desfasado > 0.009) {
        hintCaja += ' Del total, $' + fmtMoney(desfasado) + ' sigue imputado a otro vehículo.';
      }
      setTxt('summary-caja-hint', hintCaja);

      var hintRendir = document.getElementById('metric-para-rendir-hint');
      var spanDesf = document.getElementById('metric-para-rendir-desfasado');
      if (hintRendir) {
        if (desfasado > 0.009) {
          if (spanDesf) spanDesf.textContent = fmtMoney(desfasado);
          hintRendir.style.display = '';
        } else {
          hintRendir.style.display = 'none';
        }
      }
    }

    function aplicarPayloadRepartos(data, avisarNuevos) {
      var root = document.getElementById('repartos-activos-root');
      if (!root || !data || !data.success) return;
      var items = Array.isArray(data.items) ? data.items : [];
      var nuevosIds = items.map(function (it) { return parseInt(it.idVentaConductor || 0, 10) || 0; }).filter(Boolean);
      var prevIds = REPARTO_POLL.ids || [];
      var agregados = 0;
      if (avisarNuevos) {
        nuevosIds.forEach(function (id) {
          if (prevIds.indexOf(id) === -1) agregados++;
        });
      }

      if (!items.length) {
        root.innerHTML = '<div class="empty"><i class="fas fa-route"></i> No hay repartos activos para este vehículo.</div>';
      } else {
        root.innerHTML = '<div class="delivery-list">' + items.map(renderDeliveryCard).join('') + '</div>';
      }
      actualizarResumen(data.resumen || {});
      REPARTO_POLL.firma = data.firma || REPARTO_POLL.firma;
      REPARTO_POLL.ids = nuevosIds;

      if (agregados > 0) {
        mostrarToastReparto(agregados === 1 ? 'Llegó 1 pedido nuevo' : ('Llegaron ' + agregados + ' pedidos nuevos'));
        try {
          if (navigator.vibrate) navigator.vibrate(80);
        } catch (e) {}
      }
    }

    async function pollRepartos() {
      if (REPARTO_POLL.enCurso) return;
      if (usuarioEditandoReparto()) {
        setLiveStatus(true, 'En vivo · editando');
        return;
      }
      REPARTO_POLL.enCurso = true;
      try {
        var res = await fetch(REPARTO_POLL.url, {
          method: 'GET',
          credentials: 'same-origin',
          cache: 'no-store',
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        var data = await res.json();
        if (!data || !data.success) throw new Error((data && data.error) || 'Respuesta inválida');
        setLiveStatus(true, 'En vivo');
        if (String(data.firma || '') !== String(REPARTO_POLL.firma || '')) {
          aplicarPayloadRepartos(data, true);
        }
      } catch (e) {
        setLiveStatus(false, 'Sin conexión');
      } finally {
        REPARTO_POLL.enCurso = false;
      }
    }

    function programarPollRepartos() {
      if (REPARTO_POLL.timer) clearInterval(REPARTO_POLL.timer);
      var ms = document.hidden ? REPARTO_POLL.intervaloOcultoMs : REPARTO_POLL.intervaloMs;
      REPARTO_POLL.timer = setInterval(pollRepartos, ms);
    }

    document.addEventListener('visibilitychange', function () {
      programarPollRepartos();
      if (!document.hidden) pollRepartos();
    });

    programarPollRepartos();
    setTimeout(pollRepartos, 2500);
  </script>
</body>
</html>
