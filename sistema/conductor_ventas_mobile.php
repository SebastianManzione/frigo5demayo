<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$GLOBALS['path'] = dirname(__DIR__);
require($GLOBALS['path'] . '/sistema/clases/conexion.php');
require($GLOBALS['path'] . '/sistema/clases/sql.php');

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
  if (!existeColumnaPdo($pdo, 'ventas_chofer', 'ctacte_registrada_at')) {
    $alter[] = "ADD COLUMN ctacte_registrada_at DATETIME NULL DEFAULT NULL AFTER rendido_at";
  }
  if (!empty($alter)) {
    $pdo->exec("ALTER TABLE ventas_chofer " . implode(', ', $alter));
  }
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
    $vehiculo = consultar($params, $sql);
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
    $vehiculos = consultar([], "
      SELECT
        v.idVehiculo,
        v.patente,
        v.descripcion,
        COALESCE(v.idUsuarioChoferAsignado, 0) AS idUsuarioChoferAsignado,
        COALESCE(u.nombre, 'Sin reparto asignado') AS nombreChofer,
        SUM(
          CASE
            WHEN COALESCE(vc.origen, 'manual') = 'cajero_balmanz'
             AND COALESCE(vc.estado_entrega, 'pendiente') <> 'entregado'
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
  $rows = consultar(['token' => $token], 'SELECT * FROM chofer_token WHERE token = :token AND activo = 1');
  if (empty($rows)) {
    return [false, null];
  }
  $row = $rows[0];
  if ($idVehiculo > 0 && intval($row['idVehiculo']) !== $idVehiculo) {
    return [false, null];
  }
  if (!empty($row['fechaExpiracion']) && strtotime($row['fechaExpiracion']) < time()) {
    return [false, null];
  }
  return [true, $row];
}

asegurarColumnasSeguimientoRepartoPdo($pdo);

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

$choferData = consultar(['idUsuario' => $idConductor], 'SELECT nombre FROM usuario WHERE idUsuario = :idUsuario');
$nombreChofer = !empty($choferData) ? $choferData[0]['nombre'] : trim((string)($acceso['nombreChofer'] ?? 'Chofer'));

$vehiculoData = consultar(['idVehiculo' => $idVehiculo], 'SELECT patente, descripcion FROM vehiculos WHERE idVehiculo = :idVehiculo');
$nombreVehiculo = !empty($vehiculoData) ? trim((string)$vehiculoData[0]['patente']) : 'Vehículo';
$descripcionVehiculo = !empty($vehiculoData) ? trim((string)($vehiculoData[0]['descripcion'] ?? '')) : '';

$mensaje = '';
$mensajeTipo = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_reparto'])) {
  $accionReparto = trim((string)($_POST['accion_reparto'] ?? ''));
  $idVentaConductor = intval($_POST['idVentaConductor'] ?? 0);

  try {
    if ($idVentaConductor <= 0) {
      throw new Exception('Entrega inválida');
    }

    $paramsVenta = [
      'idVentaConductor' => $idVentaConductor,
      'idVehiculo' => $idVehiculo,
    ];
    $sqlVenta = 'SELECT * FROM ventas_chofer WHERE idVentaConductor = :idVentaConductor AND idVehiculo = :idVehiculo';
    if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
      $sqlVenta .= ' AND idUsuarioChofer = :idUsuarioChofer';
      $paramsVenta['idUsuarioChofer'] = $idConductor;
    }
    $sqlVenta .= ' LIMIT 1';
    $ventaRows = consultar($paramsVenta, $sqlVenta);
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
        $cerrarEntrega = ($formaCobroVenta !== 'efectivo' || $montoCobrarVenta <= 0 || $yaCobrado);
        $flashEntrega = 'Entrega marcada como entregada';

        $stmtEntrega = $pdo->prepare('UPDATE ventas_chofer
          SET entregado_at = NOW(),
              estado_entrega = :estadoEntrega
          WHERE idVentaConductor = :idVentaConductor
          LIMIT 1');
        $stmtEntrega->execute([
          'estadoEntrega' => $cerrarEntrega ? 'entregado' : 'pendiente',
          'idVentaConductor' => $idVentaConductor,
        ]);
        $pdo->commit();
        guardarFlashReparto('success', $flashEntrega);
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
      $cerrarEntrega = $yaEntregado;
      $stmtCobro = $pdo->prepare('UPDATE ventas_chofer
        SET cobrado_at = NOW(),
            monto_cobrado = :montoCobrado,
            estado_entrega = :estadoEntrega
        WHERE idVentaConductor = :idVentaConductor
        LIMIT 1');
      $stmtCobro->execute([
        'montoCobrado' => $montoCobrarVenta,
        'estadoEntrega' => $cerrarEntrega ? 'entregado' : 'pendiente',
        'idVentaConductor' => $idVentaConductor,
      ]);
      guardarFlashReparto('success', 'Cobro registrado para rendición');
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
$statsHoy = consultar(['idVehiculo' => $idVehiculo, 'fecha' => $hoy . '%'], 'SELECT COUNT(*) AS cantVentas, COALESCE(SUM(total),0) AS totalVentas FROM ventas_chofer WHERE idVehiculo = :idVehiculo AND fecha LIKE :fecha');
$cantVentas = intval($statsHoy[0]['cantVentas'] ?? 0);
$totalVentas = floatval($statsHoy[0]['totalVentas'] ?? 0);

$paramsRepartosPendientes = ['idVehiculo' => $idVehiculo];
$sqlRepartosPendientes = "SELECT vc.*
  FROM ventas_chofer vc
  WHERE vc.idVehiculo = :idVehiculo
    AND COALESCE(vc.origen, 'manual') = 'cajero_balmanz'
    AND COALESCE(vc.estado_entrega, 'pendiente') <> 'devuelto'
    AND (
      CASE
        WHEN COALESCE(vc.forma_cobro, 'efectivo') = 'efectivo' AND COALESCE(vc.monto_cobrar, 0) > 0
          THEN vc.entregado_at IS NULL OR vc.cobrado_at IS NULL
        ELSE vc.entregado_at IS NULL
      END
    )";
if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
  $sqlRepartosPendientes .= "\n    AND vc.idUsuarioChofer = :idUsuarioChofer";
  $paramsRepartosPendientes['idUsuarioChofer'] = $idConductor;
}
$sqlRepartosPendientes .= "\n  ORDER BY vc.fecha DESC, vc.idVentaConductor DESC";
$repartosPendientes = consultar($paramsRepartosPendientes, $sqlRepartosPendientes);

$totalCobrarPendiente = 0;
$pendientesEntrega = 0;
$pendientesCobro = 0;
foreach ($repartosPendientes as &$reparto) {
  $reparto['detalle'] = consultar(
    ['idVentaConductor' => $reparto['idVentaConductor']],
    'SELECT codigo_producto, nombre_producto, cantidad, precio, subtotal FROM detalle_venta_chofer WHERE idVentaConductor = :idVentaConductor ORDER BY idDetalleVentaConductor ASC'
  );
  $reparto['monto_cobrar'] = floatval($reparto['monto_cobrar'] ?? 0);
  $reparto['monto_cobrado'] = floatval($reparto['monto_cobrado'] ?? 0);
  $reparto['total'] = floatval($reparto['total'] ?? 0);
  $reparto['ya_entregado'] = !empty($reparto['entregado_at']);
  $reparto['ya_cobrado'] = !empty($reparto['cobrado_at']);

  if (!$reparto['ya_entregado']) {
    $pendientesEntrega++;
  }
  if (!$reparto['ya_cobrado'] && trim((string)($reparto['forma_cobro'] ?? 'efectivo')) === 'efectivo' && $reparto['monto_cobrar'] > 0) {
    $pendientesCobro++;
    $totalCobrarPendiente += $reparto['monto_cobrar'];
  }
}
unset($reparto);

$paramsCobrosHoy = ['idVehiculo' => $idVehiculo, 'hoy' => $hoy . '%'];
$sqlCobrosHoy = 'SELECT COUNT(*) AS cobradosHoy, COALESCE(SUM(monto_cobrado), 0) AS totalRendirHoy FROM ventas_chofer WHERE idVehiculo = :idVehiculo AND cobrado_at IS NOT NULL AND rendido_at IS NULL AND cobrado_at LIKE :hoy';
if ($modoAccesoReparto !== 'preview_admin' || $idConductor > 0) {
  $sqlCobrosHoy .= ' AND idUsuarioChofer = :idUsuarioChofer';
  $paramsCobrosHoy['idUsuarioChofer'] = $idConductor;
}
$cobrosHoy = consultar($paramsCobrosHoy, $sqlCobrosHoy);
$cobradosHoy = intval($cobrosHoy[0]['cobradosHoy'] ?? 0);
$totalRendirHoy = floatval($cobrosHoy[0]['totalRendirHoy'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reparto móvil</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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

    .delivery-address,
    .delivery-note {
      font-size: 14px;
      line-height: 1.45;
      margin-bottom: 10px;
    }

    .delivery-address {
      display: flex;
      align-items: flex-start;
      gap: 8px;
      color: #475569;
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
        <?php if ($modoAccesoReparto === 'token' && !empty($tk['fechaExpiracion'])) { ?>
          <span><i class="fas fa-clock"></i> Válido hasta <?=date('d/m/Y H:i', strtotime($tk['fechaExpiracion']))?></span>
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
          <div class="metric-value">$<?=number_format($totalVentas, 0, '.', ',')?></div>
        </div>
        <div class="metric pending">
          <div class="metric-label">Ventas hoy</div>
          <div class="metric-value"><?=$cantVentas?></div>
        </div>
        <div class="metric cash">
          <div class="metric-label">Para rendir hoy</div>
          <div class="metric-value">$<?=number_format($totalRendirHoy, 0, '.', ',')?></div>
        </div>
      </section>

      <section class="summary-grid">
        <div class="summary orange">
          <div class="summary-label">Pendientes de entrega</div>
          <div class="summary-value"><?=$pendientesEntrega?></div>
          <div class="summary-hint">Entregas que faltan cerrar en domicilio.</div>
        </div>
        <div class="summary blue">
          <div class="summary-label">Pendientes de cobro</div>
          <div class="summary-value">$<?=number_format($totalCobrarPendiente, 0, '.', ',')?></div>
          <div class="summary-hint"><?=$pendientesCobro?> entrega<?=($pendientesCobro === 1 ? '' : 's')?> en efectivo sin cobrar.</div>
        </div>
        <div class="summary">
          <div class="summary-label">Caja del chofer</div>
          <div class="summary-value">$<?=number_format($totalRendirHoy, 0, '.', ',')?></div>
          <div class="summary-hint"><?=$cobradosHoy?> cobro<?=($cobradosHoy === 1 ? '' : 's')?> registrado<?=($cobradosHoy === 1 ? '' : 's')?> hoy para rendición.</div>
        </div>
      </section>

      <section class="section">
        <div class="section-head">
          <div class="section-title"><i class="fas fa-route"></i> Repartos activos</div>
          <div class="section-subtitle">Entregá y cobrá desde el celular</div>
        </div>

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
            ?>
              <article class="delivery">
                <div class="delivery-top">
                  <div>
                    <h2 class="delivery-title"><?=htmlspecialchars($clienteNombre)?></h2>
                    <div class="delivery-subtitle">
                      <?=htmlspecialchars($ventaLabel)?> · <?=date('d/m H:i', strtotime($reparto['fecha']))?>
                      <?php if ($telefonoCliente !== '') { ?> · Tel: <?=htmlspecialchars($telefonoCliente)?><?php } ?>
                    </div>
                  </div>
                  <span class="pill <?=$esCuentaCorriente ? 'account' : 'cash'?>"><i class="fas <?=$esCuentaCorriente ? 'fa-file-invoice-dollar' : 'fa-hand-holding-usd'?>"></i> <?=$esCuentaCorriente ? 'Cuenta corriente' : 'Cobrar en efectivo'?></span>
                </div>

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

                <div class="delivery-address"><i class="fas fa-map-marker-alt" style="color:var(--red);"></i> <span><?=htmlspecialchars($direccionEntrega !== '' ? $direccionEntrega : 'Sin dirección cargada')?></span></div>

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

                <div class="action-row">
                  <?php if ($direccionEntrega !== '') { ?>
                    <button type="button" class="nav-btn" onclick="abrirGoogleMapsDirect('<?=htmlspecialchars($direccionEntrega, ENT_QUOTES)?>');"><i class="fas fa-directions"></i> Ir a la entrega</button>
                  <?php } ?>

                  <?php if (!$yaEntregado) { ?>
                    <form method="post" class="action-form">
                      <input type="hidden" name="accion_reparto" value="marcar_entregado">
                      <input type="hidden" name="idVentaConductor" value="<?=intval($reparto['idVentaConductor'])?>">
                      <button type="submit" class="btn btn-deliver"><i class="fas fa-check-circle"></i> Entregado</button>
                    </form>
                  <?php } ?>

                  <?php if ($cobroPendiente) { ?>
                    <form method="post" class="action-form">
                      <input type="hidden" name="accion_reparto" value="marcar_cobrado">
                      <input type="hidden" name="idVentaConductor" value="<?=intval($reparto['idVentaConductor'])?>">
                      <button type="submit" class="btn btn-charge"><i class="fas fa-hand-holding-usd"></i> Cobrar $<?=number_format(floatval($reparto['monto_cobrar']), 0, '.', ',')?></button>
                    </form>
                  <?php } ?>
                </div>
              </article>
            <?php } ?>
          </div>
        <?php } ?>
      </section>

    </main>

    <footer class="footer"><i class="fas fa-lock"></i> Link seguro para chofer</footer>
  </div>

  <script>
    function abrirGoogleMapsDirect(direccion) {
      if (!direccion) {
        return;
      }
      var url = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(direccion + ', Argentina');
      window.open(url, '_blank');
    }
  </script>
</body>
</html>
