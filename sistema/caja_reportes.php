<?php include('includes.php');

function fmtMoneySimple($value)
{
  return '$' . number_format((float)$value, 2, ',', '.');
}

function buildQuery(array $base, array $extra = [])
{
  return http_build_query(array_merge($base, $extra));
}

function fmtDateLabel($value)
{
  if (!$value) {
    return '-';
  }

  $ts = strtotime((string)$value);
  if ($ts === false) {
    return (string)$value;
  }

  return date('d/m/Y', $ts);
}

try {
  $pdoCaja = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  $pdoCaja = null;
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? (string)$_GET['desde'] : date('Y-m-d');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? (string)$_GET['hasta'] : date('Y-m-d');
$fechaDiarioSolicitada = $hasta;
$fechaDiario = $hasta;
$fechaDiarioFueAutoasignada = false;
$estado = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
if (!in_array($estado, ['cerrado', 'abierto', 'todos'], true)) {
  $estado = 'todos';
}
$codigoMetodoFiltro = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));
$idCajeroFiltro = (int)($_GET['id_cajero'] ?? 0);
$idTurnoDetalle = (int)($_GET['id_turno'] ?? 0);

$desdeSql = $desde . ' 00:00:00';
$hastaSql = $hasta . ' 23:59:59';
$fechaDiarioDesdeSql = $fechaDiario . ' 00:00:00';
$fechaDiarioHastaSql = $fechaDiario . ' 23:59:59';

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);

$errores = [];
$cajerosFiltro = [];
$metodosPagoFiltro = [];
$turnos = [];
$turnoDetalle = null;
$detallePagosMetodo = [];
$detalleVentas = [];
$detalleMovimientos = [];
$reporteDiarioResumen = [];
$reporteDiarioPorMetodo = [];
$reporteDiarioTotales = [
  'operaciones' => 0,
  'monto' => 0.0,
];
$ultimaFechaDiarioDisponible = '';
$mensajeDiario = '';
$fechaDiarioSugeridaUrl = '';
$resumenMetodoSeleccionado = null;
$movimientosDiarios = [];
$movimientosDiariosTotales = [
  'cantidad' => 0,
  'ingresos_confirmados' => 0.0,
  'egresos_confirmados' => 0.0,
  'tiradas_confirmadas' => 0.0,
  'pendientes' => 0.0,
  'pendientes_cantidad' => 0,
];

$totales = [
  'turnos' => 0,
  'ventas' => 0,
  'cobrado' => 0.0,
  'efectivo' => 0.0,
  'no_efectivo' => 0.0,
  'cuenta_corriente' => 0.0,
  'diferencia' => 0.0,
];

$filtrosBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'fecha_diario' => $fechaDiario,
  'estado' => $estado,
  'id_cajero' => $idCajeroFiltro,
  'codigo_metodo' => $codigoMetodoFiltro,
];

if ($pdoCaja) {
  try {
    $metodosPagoFiltro = $pdoCaja->query("SELECT codigo, nombre
                                          FROM balmanz_metodos_pago
                                          WHERE activo = 1
                                          ORDER BY orden_visual ASC, nombre ASC")->fetchAll();

    if ($rolActual !== 5) {
      // Obtener nombre más reciente de cada cajero
      $cajerosFiltro = $pdoCaja->query("SELECT t.id_cajero, t.nombre_cajero
                                        FROM balmanz_caja_turnos t
                                        INNER JOIN (
                                          SELECT id_cajero, MAX(id_turno_caja) AS max_turno
                                          FROM balmanz_caja_turnos
                                          WHERE COALESCE(tipo_turno,'cajero')='cajero'
                                          GROUP BY id_cajero
                                        ) latest ON t.id_cajero = latest.id_cajero AND t.id_turno_caja = latest.max_turno
                                        ORDER BY t.nombre_cajero ASC")->fetchAll();
    }

    $condiciones = [];
    $params = [':desde' => $desdeSql, ':hasta' => $hastaSql];
    $condicionActividadRango = "(
      EXISTS (
        SELECT 1
        FROM balmanz_venta_pagos vp_rango
        WHERE vp_rango.id_turno_caja = t.id_turno_caja
          AND vp_rango.estado = 'aplicado'
          AND vp_rango.created_at BETWEEN :desde AND :hasta
      )
      OR EXISTS (
        SELECT 1
        FROM balmanz_movimientos_caja mov_rango
        WHERE mov_rango.id_turno_caja = t.id_turno_caja
          AND mov_rango.created_at BETWEEN :desde AND :hasta
      )
    )";

    // Solo turnos de cajero (excluir admin_buzon)
    $condiciones[] = "COALESCE(t.tipo_turno,'cajero') = 'cajero'";

    if ($estado === 'cerrado') {
      $condiciones[] = "t.estado='cerrado'";
      $condiciones[] = "(COALESCE(t.closed_at, t.opened_at) BETWEEN :desde AND :hasta OR $condicionActividadRango)";
    } elseif ($estado === 'abierto') {
      $condiciones[] = "t.estado='abierto'";
      $condiciones[] = "(t.opened_at BETWEEN :desde AND :hasta OR $condicionActividadRango)";
    } else {
      $condiciones[] = "(t.opened_at BETWEEN :desde AND :hasta OR COALESCE(t.closed_at, t.opened_at) BETWEEN :desde AND :hasta OR $condicionActividadRango)";
    }

    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $condiciones[] = "t.id_cajero = :idSesion";
      $params[':idSesion'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $condiciones[] = "t.id_cajero = :idCajero";
      $params[':idCajero'] = $idCajeroFiltro;
    }

    $whereTurnos = implode(' AND ', $condiciones);

    $sqlTurnos = "SELECT
                    t.id_turno_caja,
                    t.id_cajero,
                    t.nombre_cajero,
                    t.estado,
                    t.opened_at,
                    t.closed_at,
                    t.fondo_inicial,
                    t.efectivo_sistema,
                    t.efectivo_contado,
                    t.diferencia_efectivo,
                    COALESCE(p.ventas, 0) AS ventas,
                    COALESCE(p.cobrado, 0) AS cobrado,
                    COALESCE(p.efectivo, 0) AS efectivo,
                    COALESCE(p.no_efectivo, 0) AS no_efectivo,
                    COALESCE(p.cuenta_corriente, 0) AS cuenta_corriente
                  FROM balmanz_caja_turnos t
                  LEFT JOIN (
                    SELECT
                      vp.id_turno_caja,
                      COUNT(DISTINCT vp.venta_id) AS ventas,
                      COALESCE(SUM(vp.monto), 0) AS cobrado,
                      COALESCE(SUM(CASE WHEN mp.codigo='efectivo' THEN vp.monto ELSE 0 END), 0) AS efectivo,
                      COALESCE(SUM(CASE WHEN mp.codigo <> 'efectivo' THEN vp.monto ELSE 0 END), 0) AS no_efectivo,
                      COALESCE(SUM(CASE WHEN mp.codigo='cuenta_corriente' THEN vp.monto ELSE 0 END), 0) AS cuenta_corriente
                    FROM balmanz_venta_pagos vp
                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                    WHERE vp.estado='aplicado'
                      AND vp.created_at BETWEEN :desde AND :hasta
                    GROUP BY vp.id_turno_caja
                  ) p ON p.id_turno_caja = t.id_turno_caja
                  WHERE $whereTurnos
                  ORDER BY t.id_turno_caja DESC
                  LIMIT 300";

    $stmtTurnos = $pdoCaja->prepare($sqlTurnos);
    $stmtTurnos->execute($params);
    $turnos = $stmtTurnos->fetchAll();

    foreach ($turnos as $t) {
      $totales['turnos'] += 1;
      $totales['ventas'] += (int)($t['ventas'] ?? 0);
      $totales['cobrado'] += (float)($t['cobrado'] ?? 0);
      $totales['efectivo'] += (float)($t['efectivo'] ?? 0);
      $totales['no_efectivo'] += (float)($t['no_efectivo'] ?? 0);
      $totales['cuenta_corriente'] += (float)($t['cuenta_corriente'] ?? 0);
      $totales['diferencia'] += (float)($t['diferencia_efectivo'] ?? 0);
    }

    $sqlUltimaFechaDiario = "SELECT DATE(MAX(vp.created_at)) AS ultima_fecha
                             FROM balmanz_venta_pagos vp
                             INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = vp.id_turno_caja
                             WHERE vp.estado = 'aplicado'
                               AND COALESCE(t.tipo_turno,'cajero') = 'cajero'";
    $paramsUltimaFechaDiario = [];
    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $sqlUltimaFechaDiario .= " AND t.id_cajero = :idSesionUltimaFecha";
      $paramsUltimaFechaDiario[':idSesionUltimaFecha'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $sqlUltimaFechaDiario .= " AND t.id_cajero = :idCajeroUltimaFecha";
      $paramsUltimaFechaDiario[':idCajeroUltimaFecha'] = $idCajeroFiltro;
    }
    $stmtUltimaFechaDiario = $pdoCaja->prepare($sqlUltimaFechaDiario);
    $stmtUltimaFechaDiario->execute($paramsUltimaFechaDiario);
    $ultimaFechaDiarioDisponible = (string)($stmtUltimaFechaDiario->fetchColumn() ?? '');

    $filtrosBase['fecha_diario'] = $fechaDiario;
    if ($ultimaFechaDiarioDisponible !== '') {
      $fechaDiarioSugeridaUrl = 'caja_reportes?' . buildQuery($filtrosBase, ['hasta' => $ultimaFechaDiarioDisponible, 'fecha_diario' => $ultimaFechaDiarioDisponible]);
    }

    $sqlDiario = "SELECT
                    vp.created_at AS fecha_hora,
                    vp.venta_id AS operacion_id,
                    COALESCE(vp.monto, 0) AS monto,
                    COALESCE(vp.referencia, '') AS referencia,
                    COALESCE(vp.detalle_otro, '') AS detalle_extra,
                    COALESCE(mp.nombre, 'Sin metodo') AS metodo,
                    COALESCE(mp.codigo, 'sin_metodo') AS codigo,
                    COALESCE(v.nombre_cliente, '') AS cliente_nombre,
                    COALESCE(v.vendedor_cierre, '') AS vendedor_nombre,
                    t.id_turno_caja,
                    t.id_cajero,
                    t.nombre_cajero
                  FROM balmanz_venta_pagos vp
                  INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = vp.id_turno_caja
                  LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                  LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                  WHERE vp.estado = 'aplicado'
                    AND COALESCE(t.tipo_turno,'cajero') = 'cajero'
                    AND vp.created_at BETWEEN :fechaDiarioDesde AND :fechaDiarioHasta";
    $paramsDiario = [
      ':fechaDiarioDesde' => $fechaDiarioDesdeSql,
      ':fechaDiarioHasta' => $fechaDiarioHastaSql,
    ];
    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $sqlDiario .= " AND t.id_cajero = :idSesionDiario";
      $paramsDiario[':idSesionDiario'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $sqlDiario .= " AND t.id_cajero = :idCajeroDiario";
      $paramsDiario[':idCajeroDiario'] = $idCajeroFiltro;
    }
    if ($codigoMetodoFiltro !== '') {
      $sqlDiario .= " AND COALESCE(mp.codigo, 'sin_metodo') = :codigoMetodoDiario";
      $paramsDiario[':codigoMetodoDiario'] = $codigoMetodoFiltro;
    }
    $sqlDiario .= " ORDER BY COALESCE(mp.orden_visual, 999), COALESCE(mp.nombre, 'Sin metodo') ASC, vp.created_at DESC, vp.venta_id DESC
                    LIMIT 1500";

    $stmtDiario = $pdoCaja->prepare($sqlDiario);
    $stmtDiario->execute($paramsDiario);
    $operacionesDiarias = $stmtDiario->fetchAll();

    foreach ($operacionesDiarias as $op) {
      $codigoMetodo = (string)($op['codigo'] ?? 'sin_metodo');
      $nombreMetodo = (string)($op['metodo'] ?? 'Sin metodo');
      $grupoMetodo = $codigoMetodo . '|' . $nombreMetodo;
      $montoOperacion = (float)($op['monto'] ?? 0);

      if (!isset($reporteDiarioResumen[$grupoMetodo])) {
        $reporteDiarioResumen[$grupoMetodo] = [
          'codigo' => $codigoMetodo,
          'metodo' => $nombreMetodo,
          'operaciones' => 0,
          'total' => 0.0,
        ];
      }

      if (!isset($reporteDiarioPorMetodo[$grupoMetodo])) {
        $reporteDiarioPorMetodo[$grupoMetodo] = [
          'codigo' => $codigoMetodo,
          'metodo' => $nombreMetodo,
          'operaciones' => [],
          'total' => 0.0,
        ];
      }

      $reporteDiarioResumen[$grupoMetodo]['operaciones'] += 1;
      $reporteDiarioResumen[$grupoMetodo]['total'] += $montoOperacion;
      $reporteDiarioPorMetodo[$grupoMetodo]['total'] += $montoOperacion;
      $reporteDiarioPorMetodo[$grupoMetodo]['operaciones'][] = $op;

      $reporteDiarioTotales['operaciones'] += 1;
      $reporteDiarioTotales['monto'] += $montoOperacion;
    }

    uasort($reporteDiarioResumen, static function ($a, $b) {
      $totalA = (float)($a['total'] ?? 0);
      $totalB = (float)($b['total'] ?? 0);
      if ($totalA === $totalB) {
        return strcasecmp((string)($a['metodo'] ?? ''), (string)($b['metodo'] ?? ''));
      }
      return $totalA < $totalB ? 1 : -1;
    });

    uasort($reporteDiarioPorMetodo, static function ($a, $b) {
      $totalA = (float)($a['total'] ?? 0);
      $totalB = (float)($b['total'] ?? 0);
      if ($totalA === $totalB) {
        return strcasecmp((string)($a['metodo'] ?? ''), (string)($b['metodo'] ?? ''));
      }
      return $totalA < $totalB ? 1 : -1;
    });

    foreach ($reporteDiarioResumen as $resumenTmp) {
      if ($codigoMetodoFiltro !== '' && (string)($resumenTmp['codigo'] ?? '') !== $codigoMetodoFiltro) {
        continue;
      }
      $resumenMetodoSeleccionado = $resumenTmp;
      break;
    }

    $sqlMovDiarios = "SELECT m.id_movimiento,
                             m.id_turno_caja,
                             m.tipo,
                             m.estado,
                             m.monto,
                             m.numero_sobre,
                             m.referencia,
                             m.descripcion,
                             m.created_at,
                             COALESCE(t.nombre_cajero, CONCAT('Cajero #', t.id_cajero)) AS nombre_cajero,
                             COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre
                      FROM balmanz_movimientos_caja m
                      INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                      LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                      WHERE COALESCE(t.tipo_turno,'cajero') = 'cajero'
                        AND m.created_at BETWEEN :movDesde AND :movHasta";
    $paramsMovDiarios = [
      ':movDesde' => $fechaDiarioDesdeSql,
      ':movHasta' => $fechaDiarioHastaSql,
    ];
    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $sqlMovDiarios .= " AND t.id_cajero = :idSesionMov";
      $paramsMovDiarios[':idSesionMov'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $sqlMovDiarios .= " AND t.id_cajero = :idCajeroMov";
      $paramsMovDiarios[':idCajeroMov'] = $idCajeroFiltro;
    }
    $sqlMovDiarios .= " ORDER BY m.created_at DESC, m.id_movimiento DESC LIMIT 400";
    $stmtMovDiarios = $pdoCaja->prepare($sqlMovDiarios);
    $stmtMovDiarios->execute($paramsMovDiarios);
    $movimientosDiarios = $stmtMovDiarios->fetchAll();

    foreach ($movimientosDiarios as $movTmp) {
      $movimientosDiariosTotales['cantidad'] += 1;
      $montoMovTmp = (float)($movTmp['monto'] ?? 0);
      $tipoMovTmp = (string)($movTmp['tipo'] ?? '');
      $estadoMovTmp = (string)($movTmp['estado'] ?? '');
      if ($estadoMovTmp === 'pendiente') {
        $movimientosDiariosTotales['pendientes'] += $montoMovTmp;
        $movimientosDiariosTotales['pendientes_cantidad'] += 1;
      }
      if ($estadoMovTmp !== 'confirmado') {
        continue;
      }
      if ($tipoMovTmp === 'ingreso') {
        $movimientosDiariosTotales['ingresos_confirmados'] += $montoMovTmp;
      } elseif ($tipoMovTmp === 'egreso') {
        $movimientosDiariosTotales['egresos_confirmados'] += $montoMovTmp;
      } elseif ($tipoMovTmp === 'tirada_buzon') {
        $movimientosDiariosTotales['tiradas_confirmadas'] += $montoMovTmp;
      }
    }

    if (empty($reporteDiarioResumen)) {
      if ($ultimaFechaDiarioDisponible === '') {
        $mensajeDiario = 'Todavia no hay cobros aplicados para armar un cierre diario con estos filtros.';
      } elseif ($fechaDiario !== $ultimaFechaDiarioDisponible) {
        $mensajeDiario = 'La fecha elegida no tiene movimientos aplicados. La ultima fecha con actividad es ' . fmtDateLabel($ultimaFechaDiarioDisponible) . '.';
      } else {
        $mensajeDiario = 'No se encontraron movimientos para la fecha seleccionada.';
      }
    }

    if ($idTurnoDetalle <= 0 && !empty($turnos)) {
      $idTurnoDetalle = (int)$turnos[0]['id_turno_caja'];
    }

    if ($idTurnoDetalle > 0) {
      $sqlDetalle = "SELECT t.*,
                           COALESCE(p.ventas, 0) AS ventas,
                           COALESCE(p.cobrado, 0) AS cobrado
                    FROM balmanz_caja_turnos t
                    LEFT JOIN (
                      SELECT id_turno_caja, COUNT(DISTINCT venta_id) AS ventas, COALESCE(SUM(monto),0) AS cobrado
                      FROM balmanz_venta_pagos
                      WHERE estado='aplicado'
                        AND created_at BETWEEN :desdeDetalle AND :hastaDetalle
                      GROUP BY id_turno_caja
                    ) p ON p.id_turno_caja = t.id_turno_caja
                    WHERE t.id_turno_caja = :idTurno";
      $paramsDetalle = [
        ':idTurno' => $idTurnoDetalle,
        ':desdeDetalle' => $desdeSql,
        ':hastaDetalle' => $hastaSql,
      ];
      if ($rolActual === 5 && $idUsuarioActual > 0) {
        $sqlDetalle .= " AND t.id_cajero = :idSesion";
        $paramsDetalle[':idSesion'] = $idUsuarioActual;
      }
      $sqlDetalle .= " LIMIT 1";

      $stmtDetalle = $pdoCaja->prepare($sqlDetalle);
      $stmtDetalle->execute($paramsDetalle);
      $turnoDetalle = $stmtDetalle->fetch();

      if ($turnoDetalle) {
        $stmtPagos = $pdoCaja->prepare("SELECT COALESCE(mp.nombre, 'Sin metodo') AS metodo,
                                               COALESCE(mp.codigo, 'sin_metodo') AS codigo,
                                               COALESCE(SUM(vp.monto), 0) AS total
                                        FROM balmanz_venta_pagos vp
                                        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                                        WHERE vp.id_turno_caja = :idTurno AND vp.estado='aplicado'
                                          AND vp.created_at BETWEEN :desdeDetalle AND :hastaDetalle
                                        GROUP BY mp.id_metodo_pago, mp.nombre, mp.codigo
                                        ORDER BY total DESC");
        $stmtPagos->execute([':idTurno' => $idTurnoDetalle, ':desdeDetalle' => $desdeSql, ':hastaDetalle' => $hastaSql]);
        $detallePagosMetodo = $stmtPagos->fetchAll();

         $stmtVentas = $pdoCaja->prepare("SELECT
                        vp.venta_id,
                        COALESCE(SUM(vp.monto), 0) AS total,
                        COALESCE(SUM(CASE WHEN mp.codigo = 'cuenta_corriente' THEN vp.monto ELSE 0 END), 0) AS monto_cta_corriente,
                        MAX(COALESCE(v.nombre_cliente, '')) AS cliente_nombre,
                        MAX(COALESCE(v.vendedor_cierre, '')) AS vendedor_nombre,
                        MAX(v.id_cliente) AS id_cliente,
                        MAX(COALESCE(c.saldoCtaCte, 0)) AS saldo_cta_cte_cliente,
                        MAX(COALESCE(c.ctaCte, 0)) AS cliente_tiene_cta_cte,
                        GROUP_CONCAT(DISTINCT COALESCE(mp.codigo, 'sin_metodo') ORDER BY mp.codigo SEPARATOR ', ') AS metodos_codigos,
                        GROUP_CONCAT(DISTINCT COALESCE(mp.nombre, 'Sin metodo') ORDER BY mp.nombre SEPARATOR ', ') AS metodos_nombres,
                        MAX(vp.created_at) AS ultimo_pago_at
                      FROM balmanz_venta_pagos vp
                      LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                      LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                      LEFT JOIN clientes c ON c.idCliente = v.id_cliente
                      WHERE vp.id_turno_caja = :idTurno AND vp.estado='aplicado'
                        AND vp.created_at BETWEEN :desdeDetalle AND :hastaDetalle
                      GROUP BY vp.venta_id
                      ORDER BY ultimo_pago_at DESC
                      LIMIT 250");
        $stmtVentas->execute([':idTurno' => $idTurnoDetalle, ':desdeDetalle' => $desdeSql, ':hastaDetalle' => $hastaSql]);
        $detalleVentas = $stmtVentas->fetchAll();

        $stmtMov = $pdoCaja->prepare("SELECT id_movimiento, tipo, estado, monto, numero_sobre, referencia, descripcion, created_at
                                      FROM balmanz_movimientos_caja
                                      WHERE id_turno_caja = :idTurno
                                      ORDER BY created_at DESC, id_movimiento DESC");
        $stmtMov->execute([':idTurno' => $idTurnoDetalle]);
        $detalleMovimientos = $stmtMov->fetchAll();
      }
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} else {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Reportes de Caja</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Reportes</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <style>
        .caja-diaria-hero {
          border-radius: 12px;
          background: linear-gradient(135deg, #f7fbff 0%, #eef7f1 100%);
          border: 1px solid #d6e9dd;
          padding: 1rem 1.25rem;
          margin-bottom: 1rem;
        }
        .caja-diaria-kpi {
          border: 1px solid #e6eaef;
          border-radius: 12px;
          padding: .85rem 1rem;
          background: #fff;
          height: 100%;
          box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
        .caja-diaria-kpi small {
          display: block;
          color: #6c757d;
          text-transform: uppercase;
          letter-spacing: .04em;
          font-size: .72rem;
        }
        .caja-diaria-kpi strong {
          display: block;
          font-size: 1.35rem;
          line-height: 1.2;
          color: #1f2d3d;
          margin-top: .2rem;
        }
        .caja-diaria-metodo-nav {
          display: flex;
          flex-wrap: wrap;
          gap: .5rem;
          margin-bottom: 1rem;
        }
        .caja-diaria-metodo-nav a {
          border-radius: 999px;
        }
        .caja-diaria-empty {
          border: 1px dashed #c7d4df;
          border-radius: 12px;
          padding: 1rem;
          background: #fbfcfd;
        }
        .reporte-filtro-form .reporte-filtro-item {
          display: flex;
          flex-direction: column;
          height: 100%;
          margin-bottom: 1rem;
        }
        .reporte-filtro-form .reporte-filtro-item label {
          margin-bottom: .35rem;
        }
        .reporte-filtro-form .reporte-filtro-help {
          display: block;
          min-height: 1rem;
          margin-top: .35rem;
          line-height: 1.1;
        }
        .reporte-filtro-form .reporte-filtro-actions {
          display: flex;
          align-items: flex-start;
          gap: .35rem;
          padding-top: 1.95rem;
          margin-bottom: 1rem;
        }
      </style>

      <?php if (!empty($errores)): ?>
        <div class="alert alert-danger mb-3">
          <?php foreach ($errores as $err): ?>
            <div><?= htmlspecialchars((string)$err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="card card-outline card-primary">
        <div class="card-body">
          <div class="alert alert-light border mb-3">
            <strong>Como leer este filtro:</strong>
            <span class="ml-2">Desde y Hasta filtran la lista de turnos.</span>
            <span class="ml-2">La fecha Hasta tambien se usa para el cierre diario por metodo.</span>
          </div>
          <form method="get" class="row reporte-filtro-form">
            <div class="col-xl col-lg-4 col-md-6">
              <div class="reporte-filtro-item">
                <label>Desde turnos</label>
                <input type="date" class="form-control" name="desde" value="<?= htmlspecialchars($desde) ?>">
                <small class="text-muted reporte-filtro-help">Inicio del rango de turnos</small>
              </div>
            </div>
            <div class="col-xl col-lg-4 col-md-6">
              <div class="reporte-filtro-item">
                <label>Hasta turnos</label>
                <input type="date" class="form-control" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
                <small class="text-muted reporte-filtro-help">Fin del rango y fecha del cierre diario</small>
              </div>
            </div>
            <div class="col-xl col-lg-4 col-md-6">
              <div class="reporte-filtro-item">
                <label>Metodo del cierre</label>
                <select class="form-control" name="codigo_metodo">
                  <option value="">Todos</option>
                  <?php foreach ($metodosPagoFiltro as $metodoFiltro): ?>
                    <?php $codigoMetodoOption = strtolower((string)($metodoFiltro['codigo'] ?? '')); ?>
                    <option value="<?= htmlspecialchars($codigoMetodoOption) ?>" <?= $codigoMetodoFiltro === $codigoMetodoOption ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string)($metodoFiltro['nombre'] ?? $codigoMetodoOption)) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted reporte-filtro-help">Filtra el cierre diario por metodo</small>
              </div>
            </div>
            <div class="col-xl col-lg-4 col-md-6">
              <div class="reporte-filtro-item">
                <label>Estado turnos</label>
                <select class="form-control" name="estado">
                  <option value="cerrado" <?= $estado === 'cerrado' ? 'selected' : '' ?>>Cerrados</option>
                  <option value="abierto" <?= $estado === 'abierto' ? 'selected' : '' ?>>Abiertos</option>
                  <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                </select>
                <small class="text-muted reporte-filtro-help">Aplica solo a la lista de turnos</small>
              </div>
            </div>
            <?php if ($rolActual !== 5): ?>
            <div class="col-xl col-lg-4 col-md-6">
              <div class="reporte-filtro-item">
                <label>Cajero</label>
                <select class="form-control" name="id_cajero">
                  <option value="0">Todos</option>
                  <?php foreach ($cajerosFiltro as $cj): ?>
                    <option value="<?= (int)$cj['id_cajero'] ?>" <?= $idCajeroFiltro === (int)$cj['id_cajero'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string)($cj['nombre_cajero'] ?? ('Cajero #' . (int)$cj['id_cajero']))) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted reporte-filtro-help">Limita turnos y cierre diario al cajero</small>
              </div>
            </div>
            <?php endif; ?>
            <div class="col-xl-auto col-lg-4 col-md-6">
              <div class="reporte-filtro-actions">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Filtrar</button>
                <a class="btn btn-secondary" href="caja_reportes">Limpiar</a>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="row">
        <div class="col-md-2 col-6"><div class="small-box bg-info"><div class="inner"><h3><?= (int)$totales['turnos'] ?></h3><p>Turnos</p></div><div class="icon"><i class="fas fa-calendar"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-success"><div class="inner"><h3><?= (int)$totales['ventas'] ?></h3><p>Ventas</p></div><div class="icon"><i class="fas fa-shopping-cart"></i></div></div></div>
        <div class="col-md-3 col-6"><div class="small-box bg-primary"><div class="inner"><h3><?= fmtMoneySimple($totales['cobrado']) ?></h3><p>Total cobrado</p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-dark"><div class="inner"><h3><?= fmtMoneySimple($totales['efectivo']) ?></h3><p>Efectivo</p></div><div class="icon"><i class="fas fa-money-bill-wave"></i></div></div></div>
        <div class="col-md-1 col-6"><div class="small-box bg-indigo"><div class="inner"><h3><?= fmtMoneySimple($totales['no_efectivo']) ?></h3><p>No efectivo</p></div><div class="icon"><i class="fas fa-credit-card"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-teal"><div class="inner"><h3><?= fmtMoneySimple($totales['cuenta_corriente']) ?></h3><p>Cta cte</p></div><div class="icon"><i class="fas fa-file-invoice-dollar"></i></div></div></div>
        <div class="col-md-2 col-12"><?php $classDif = $totales['diferencia'] == 0 ? 'bg-secondary' : ($totales['diferencia'] > 0 ? 'bg-warning' : 'bg-danger'); ?><div class="small-box <?= $classDif ?>"><div class="inner"><h3><?= fmtMoneySimple($totales['diferencia']) ?></h3><p>Diferencia acumulada</p></div><div class="icon"><i class="fas fa-balance-scale"></i></div></div></div>
      </div>

      <div class="card card-outline card-success">
        <div class="card-header">
          <h3 class="card-title">Cierre diario por metodo</h3>
        </div>
        <div class="card-body">
          <div class="caja-diaria-hero">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
              <div class="pr-3 mb-2 mb-md-0">
                <h4 class="mb-1">Resumen del dia <?= htmlspecialchars(fmtDateLabel($fechaDiario)) ?></h4>
                <div class="text-muted">
                  Cada fila representa un cobro aplicado y esta agrupado por metodo de pago.
                  <?php if ($idCajeroFiltro > 0): ?>
                    Filtrado para el cajero seleccionado.
                  <?php else: ?>
                    Incluye todos los cajeros visibles para tu usuario.
                  <?php endif; ?>
                </div>
              </div>
              <div>
                <span class="badge badge-light border">Fecha operativa: <?= htmlspecialchars($fechaDiario) ?></span>
                <?php if ($ultimaFechaDiarioDisponible !== ''): ?>
                  <span class="badge badge-success">Ultima con movimientos: <?= htmlspecialchars(fmtDateLabel($ultimaFechaDiarioDisponible)) ?></span>
                <?php endif; ?>
                <?php if ($fechaDiarioFueAutoasignada && $ultimaFechaDiarioDisponible !== ''): ?>
                  <span class="badge badge-primary">Auto</span>
                <?php endif; ?>
                <?php if ($fechaDiarioSugeridaUrl !== '' && $fechaDiario !== $ultimaFechaDiarioDisponible): ?>
                  <a class="btn btn-sm btn-outline-success ml-2" href="<?= htmlspecialchars($fechaDiarioSugeridaUrl) ?>">Ir al ultimo cierre con datos</a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-outline-dark ml-1" onclick="window.print()">Imprimir</button>
              </div>
            </div>
            <?php if ($mensajeDiario !== ''): ?>
              <div class="alert <?= empty($reporteDiarioResumen) ? 'alert-warning' : 'alert-info' ?> mb-0 mt-3">
                <?= htmlspecialchars($mensajeDiario) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="row mb-3">
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Operaciones</small><strong><?= (int)$reporteDiarioTotales['operaciones'] ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Total cobrado</small><strong><?= fmtMoneySimple($reporteDiarioTotales['monto']) ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Metodos activos</small><strong><?= count($reporteDiarioResumen) ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Promedio por operacion</small><strong><?= fmtMoneySimple($reporteDiarioTotales['operaciones'] > 0 ? ($reporteDiarioTotales['monto'] / $reporteDiarioTotales['operaciones']) : 0) ?></strong></div></div>
          </div>

          <div class="row">
            <div class="col-lg-7">
              <h5 class="mb-2">Resumen por metodo</h5>
              <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered table-hover">
                  <thead>
                    <tr>
                      <th>Metodo</th>
                      <th>Operaciones</th>
                      <th>Total</th>
                      <th>Detalle</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($reporteDiarioResumen)): ?>
                      <tr><td colspan="4" class="text-center text-muted py-4">No hay metodos con cobros aplicados en esta fecha.</td></tr>
                    <?php else: foreach ($reporteDiarioResumen as $resumenMetodo): ?>
                      <?php $urlMetodoDetalle = 'caja_reporte_metodo?' . buildQuery($filtrosBase, ['codigo_metodo' => (string)$resumenMetodo['codigo']]); ?>
                      <tr>
                        <td>
                          <strong><?= htmlspecialchars((string)$resumenMetodo['metodo']) ?></strong>
                          <div><small class="text-muted"><?= htmlspecialchars((string)$resumenMetodo['codigo']) ?></small></div>
                        </td>
                        <td><?= (int)($resumenMetodo['operaciones'] ?? 0) ?></td>
                        <td><strong><?= fmtMoneySimple($resumenMetodo['total'] ?? 0) ?></strong></td>
                        <td><a class="btn btn-xs btn-outline-primary" href="<?= htmlspecialchars($urlMetodoDetalle) ?>">Ver detalle</a></td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                  <?php if (!empty($reporteDiarioResumen)): ?>
                    <tfoot>
                      <tr class="table-success">
                        <th>Total</th>
                        <th><?= (int)$reporteDiarioTotales['operaciones'] ?></th>
                        <th><?= fmtMoneySimple($reporteDiarioTotales['monto']) ?></th>
                        <th></th>
                      </tr>
                    </tfoot>
                  <?php endif; ?>
                </table>
              </div>
            </div>

            <div class="col-lg-5">
              <div class="card bg-light h-100 mb-3">
                <div class="card-body">
                  <h5 class="mb-3">Acciones del resumen</h5>
                  <?php if (empty($reporteDiarioResumen)): ?>
                    <div class="caja-diaria-empty mb-0">
                      <h6 class="mb-1">Sin resumen disponible</h6>
                      <div class="text-muted">Probá cambiar la fecha, el cajero o sacar el filtro de método.</div>
                    </div>
                  <?php elseif ($resumenMetodoSeleccionado): ?>
                    <?php $urlMetodoSeleccionado = 'caja_reporte_metodo?' . buildQuery($filtrosBase, ['codigo_metodo' => (string)$resumenMetodoSeleccionado['codigo']]); ?>
                    <div class="mb-2 text-muted">Metodo seleccionado</div>
                    <h4 class="mb-1"><?= htmlspecialchars((string)$resumenMetodoSeleccionado['metodo']) ?></h4>
                    <div class="text-muted mb-3"><?= htmlspecialchars((string)$resumenMetodoSeleccionado['codigo']) ?></div>
                    <div class="row text-center mb-3">
                      <div class="col-6"><div class="border rounded py-2 bg-white"><small class="text-muted d-block">Operaciones</small><strong><?= (int)($resumenMetodoSeleccionado['operaciones'] ?? 0) ?></strong></div></div>
                      <div class="col-6"><div class="border rounded py-2 bg-white"><small class="text-muted d-block">Total</small><strong><?= fmtMoneySimple($resumenMetodoSeleccionado['total'] ?? 0) ?></strong></div></div>
                    </div>
                    <a class="btn btn-primary btn-block" href="<?= htmlspecialchars($urlMetodoSeleccionado) ?>">Abrir detalle del metodo</a>
                  <?php else: ?>
                    <div class="text-muted mb-3">Elegí un método en el filtro o abrilo desde la tabla para ver el detalle completo en una pantalla separada.</div>
                    <div class="d-flex flex-wrap" style="gap:.5rem;">
                      <?php foreach ($reporteDiarioResumen as $resumenMetodo): ?>
                        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars('caja_reporte_metodo?' . buildQuery($filtrosBase, ['codigo_metodo' => (string)$resumenMetodo['codigo']])) ?>">
                          <?= htmlspecialchars((string)$resumenMetodo['metodo']) ?>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-warning">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title">Movimientos manuales del dia</h3>
          <small class="text-muted">Separados de los cobros de ventas</small>
        </div>
        <div class="card-body">
          <div class="row mb-3">
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Ingresos confirmados</small><strong class="text-success"><?= fmtMoneySimple($movimientosDiariosTotales['ingresos_confirmados']) ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Egresos confirmados</small><strong class="text-danger"><?= fmtMoneySimple($movimientosDiariosTotales['egresos_confirmados']) ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Tiradas confirmadas</small><strong class="text-info"><?= fmtMoneySimple($movimientosDiariosTotales['tiradas_confirmadas']) ?></strong></div></div>
            <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Pendientes</small><strong><?= $movimientosDiariosTotales['pendientes_cantidad'] ?> / <?= fmtMoneySimple($movimientosDiariosTotales['pendientes']) ?></strong></div></div>
          </div>

          <?php if (empty($movimientosDiarios)): ?>
            <div class="caja-diaria-empty">
              <h6 class="mb-1">Sin movimientos manuales en esta fecha</h6>
              <div class="text-muted">No se registraron ingresos, egresos o tiradas para los filtros seleccionados.</div>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover table-bordered mb-0">
                <thead>
                  <tr>
                    <th>Hora</th>
                    <th>Turno</th>
                    <th>Cajero</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                    <th>Monto</th>
                    <th>Metodo</th>
                    <th>Referencia</th>
                    <th>Descripcion</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($movimientosDiarios as $movDia): ?>
                    <?php
                      $tipoMovDia = (string)($movDia['tipo'] ?? '');
                      $estadoMovDia = (string)($movDia['estado'] ?? '');
                      $badgeTipoMovDia = $tipoMovDia === 'ingreso' ? 'badge-success' : ($tipoMovDia === 'egreso' ? 'badge-danger' : 'badge-info');
                      $badgeEstadoMovDia = $estadoMovDia === 'confirmado' ? 'badge-success' : ($estadoMovDia === 'pendiente' ? 'badge-warning' : 'badge-secondary');
                    ?>
                    <tr>
                      <td><?= htmlspecialchars((string)date('H:i:s', strtotime((string)$movDia['created_at']))) ?></td>
                      <td>#<?= (int)($movDia['id_turno_caja'] ?? 0) ?></td>
                      <td><?= htmlspecialchars((string)($movDia['nombre_cajero'] ?? '-')) ?></td>
                      <td><span class="badge <?= $badgeTipoMovDia ?>"><?= htmlspecialchars(str_replace('_', ' ', $tipoMovDia)) ?></span></td>
                      <td><span class="badge <?= $badgeEstadoMovDia ?>"><?= htmlspecialchars($estadoMovDia) ?></span></td>
                      <td><strong><?= fmtMoneySimple($movDia['monto'] ?? 0) ?></strong></td>
                      <td><?= htmlspecialchars((string)($movDia['metodo_nombre'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)(($movDia['numero_sobre'] ?? 0) ? ('#' . (int)$movDia['numero_sobre']) : ($movDia['referencia'] ?? '-'))) ?></td>
                      <td><?= htmlspecialchars((string)($movDia['descripcion'] ?? '-')) ?></td>
                      <td><a class="btn btn-xs btn-outline-dark" href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$movDia['id_turno_caja']])) ?>">Turno</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card card-outline card-info">
        <div class="card-header"><h3 class="card-title">Turnos</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover text-nowrap mb-0">
            <thead>
              <tr>
                <th>Detalle</th>
                <th>Turno</th>
                <th>Cajero</th>
                <th>Estado</th>
                <th>Apertura</th>
                <th>Cierre</th>
                <th>Ventas</th>
                <th>Cobrado</th>
                <th>Efectivo</th>
                <th>No efectivo</th>
                <th>Cta cte</th>
                <th>Diferencia</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($turnos)): ?>
                <tr><td colspan="12" class="text-center text-muted py-3">Sin resultados para el filtro seleccionado.</td></tr>
              <?php else: foreach ($turnos as $t): ?>
                <?php $dif = (float)($t['diferencia_efectivo'] ?? 0); ?>
                <?php $isSelected = (int)$t['id_turno_caja'] === (int)$idTurnoDetalle; ?>
                <tr class="<?= $isSelected ? 'table-primary' : '' ?>">
                  <td><a class="btn btn-xs btn-outline-primary" href="caja_reporte_turno?<?= htmlspecialchars(buildQuery($filtrosBase, ['id_turno' => (int)$t['id_turno_caja']])) ?>">Ver detalle</a></td>
                  <td>#<?= (int)$t['id_turno_caja'] ?></td>
                  <td><?= htmlspecialchars((string)($t['nombre_cajero'] ?? ('Cajero #' . (int)$t['id_cajero']))) ?></td>
                  <td>
                    <?php if ((string)$t['estado'] === 'cerrado'): ?>
                      <span class="badge badge-secondary">cerrado</span>
                    <?php else: ?>
                      <span class="badge badge-success">abierto</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars((string)($t['opened_at'] ?? '-')) ?></td>
                  <td><?= htmlspecialchars((string)($t['closed_at'] ?? '-')) ?></td>
                  <td><?= (int)($t['ventas'] ?? 0) ?></td>
                  <td><strong><?= fmtMoneySimple($t['cobrado'] ?? 0) ?></strong></td>
                  <td><?= fmtMoneySimple($t['efectivo'] ?? 0) ?></td>
                  <td><?= fmtMoneySimple($t['no_efectivo'] ?? 0) ?></td>
                  <td><?= fmtMoneySimple($t['cuenta_corriente'] ?? 0) ?></td>
                  <td><span class="badge <?= $dif == 0 ? 'badge-secondary' : ($dif > 0 ? 'badge-warning' : 'badge-danger') ?>"><?= fmtMoneySimple($dif) ?></span></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php');
