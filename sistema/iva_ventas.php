<?php
declare(strict_types=1);

$action = (string)($_GET['action'] ?? '');
$isExport = in_array($action, ['export_csv', 'export_afip_cbte', 'export_afip_alicuotas'], true);

if ($isExport) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    require_once __DIR__ . '/clases/conexion.php';
    require_once __DIR__ . '/clases/sql.php';
    require_once __DIR__ . '/clases/config.php';
    require_once __DIR__ . '/inc/arca_tipo_factura.php';
    $config = getConfig();

    if (!isset($_SESSION['login'])) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Acceso denegado';
        exit();
    }
} else {
    include('includes.php');
    require_once __DIR__ . '/inc/arca_tipo_factura.php';

    // Verificación de permisos
    $rolUsuario = (int)($_SESSION['login']['rol'] ?? 0);
    if ($rolUsuario !== 22 && function_exists('permitidoParaRol')) {
        $esRolCajero = ($rolUsuario === 5);
        $paginasPermitidasCajero = ['cajero', 'caja_reportes', 'caja_actual', 'caja_historica', 'caja_reporte_turno', 'caja_reporte_metodo'];
        if (!permitidoParaRol('iva_ventas', $esRolCajero, $paginasPermitidasCajero)) {
            alertar('Acceso restringido a IVA Ventas', 'warning');
            redireccionarLento('index');
            exit();
        }
    }
}

// Fechas y presets
$filtroRapido = trim((string)($_GET['filtro_rapido'] ?? ''));
$hoy = date('Y-m-d');
$primerDiaMes = date('Y-m-01');
$ultimoDiaMes = date('Y-m-t');

$desde = (string)($_GET['desde'] ?? '');
$hasta = (string)($_GET['hasta'] ?? '');

if ($filtroRapido === 'hoy') {
    $desde = $hoy;
    $hasta = $hoy;
} elseif ($filtroRapido === 'ayer') {
    $ayer = date('Y-m-d', strtotime('-1 day'));
    $desde = $ayer;
    $hasta = $ayer;
} elseif ($filtroRapido === 'semana') {
    $desde = date('Y-m-d', strtotime('monday this week'));
    $hasta = $hoy;
} elseif ($filtroRapido === 'mes') {
    $desde = $primerDiaMes;
    $hasta = $hoy;
} elseif ($filtroRapido === 'mes_completo') {
    $desde = $primerDiaMes;
    $hasta = $ultimoDiaMes;
} elseif ($filtroRapido === 'mes_anterior') {
    $desde = date('Y-m-01', strtotime('first day of last month'));
    $hasta = date('Y-m-t', strtotime('last day of last month'));
} elseif ($filtroRapido === '6meses') {
    $desde = date('Y-m-d', strtotime('-6 months'));
    $hasta = $hoy;
} elseif ($filtroRapido === 'anio') {
    $desde = date('Y-01-01');
    $hasta = $hoy;
}

// Por defecto mostrar últimos 6 meses (igual que Facturas ARCA) para abarcar comprobantes existentes
if ($desde === '') {
    $desde = date('Y-m-d', strtotime('-6 months'));
}
if ($hasta === '') {
    $hasta = $hoy;
}

// Modo de visualización: 'estimacion' (Ventas reales con cálculo según productos), 'arca' (Libro fiscal ARCA), 'no_facturadas' (Solo pendientes)
$modo = (string)($_GET['modo'] ?? 'estimacion');
if (!in_array($modo, ['estimacion', 'arca', 'no_facturadas'], true)) {
    $modo = 'estimacion';
}

// Filtros adicionales
$filtroPtoVenta = isset($_GET['pto_venta']) && $_GET['pto_venta'] !== '' ? (int)$_GET['pto_venta'] : null;
$filtroTipoCbte = isset($_GET['tipo_cbte']) && $_GET['tipo_cbte'] !== '' ? (int)$_GET['tipo_cbte'] : null;
$filtroEstado = (string)($_GET['estado'] ?? 'todos');
if (!in_array($filtroEstado, ['todos', 'con_cae', 'sin_cae'], true)) {
    $filtroEstado = 'todos';
}
$filtroOrden = (string)($_GET['orden'] ?? 'fecha_desc');
if (!in_array($filtroOrden, ['fecha_asc', 'fecha_desc'], true)) {
    $filtroOrden = 'fecha_desc';
}
$filtroQ = trim((string)($_GET['q'] ?? ''));

// =========================================================================
// 1. MAPA DE PRODUCTOS CON SUS ALÍCUOTAS REALES
// =========================================================================
$prodMap = [];
try {
    $stmtPr = $pdo->query("SELECT idProducto, codProd, nombre, alicuota_iva FROM productos");
    while ($pr = $stmtPr->fetch(PDO::FETCH_ASSOC)) {
        $alic = (float)($pr['alicuota_iva'] ?? 10.5);
        if ($alic <= 0) $alic = 10.5;
        $prodMap['id_' . $pr['idProducto']] = $alic;
        if (!empty($pr['codProd'])) {
            $prodMap['cod_' . $pr['codProd']] = $alic;
        }
        $normName = mb_strtolower(trim((string)$pr['nombre']));
        if ($normName !== '') {
            $prodMap['name_' . $normName] = $alic;
        }
    }
} catch (Throwable $e) {}

// =========================================================================
// 2. CARGA DE VENTAS REALES DEL SISTEMA CON SUS FACTURAS ARCA ASOCIADAS
// =========================================================================
$sqlVentas = "SELECT 
        v.idVenta,
        v.codVenta,
        COALESCE(v.fechaAlta, bv.created_at) AS fecha,
        v.total AS ventaTotal,
        v.metodoPago,
        COALESCE(c.nombre, v.nombre, bv.nombre_cliente, 'Consumidor Final') AS clienteNombre,
        COALESCE(c.cuitCliente, c.nroDocCliente, '') AS nroDoc,
        COALESCE(ci.nombre, 'Consumidor Final') AS condIvaNombre,
        fa.idFacturaArca,
        fa.idTipoFactura,
        tf.nombre AS tipoFacturaNombre,
        fa.ptoVenta,
        fa.idComprobanteAfip,
        fa.cae,
        fa.caeFchVto,
        fa.importeNeto AS faNeto,
        fa.importeIVA AS faIva,
        fa.importeTotal AS faTotal
    FROM ventas v
    LEFT JOIN balmanz_ventas bv ON bv.venta_id COLLATE utf8mb4_unicode_ci = v.codVenta COLLATE utf8mb4_unicode_ci
    LEFT JOIN clientes c ON c.idCliente = v.idCliente
    LEFT JOIN condiciones_iva ci ON ci.idCondicionIva = c.idCondicionIvaCliente
    LEFT JOIN facturas_arca fa ON (fa.idVenta = v.idVenta OR (bv.id IS NOT NULL AND fa.idVenta = bv.id))
    LEFT JOIN tipos_factura tf ON tf.idTipoFactura = fa.idTipoFactura
    WHERE COALESCE(v.fechaAlta, bv.created_at) BETWEEN :desde AND :hasta
      AND (v.estado = 'completada' OR bv.estado_cobro = 'pagado')
";

$dataFechasV = [
    ':desde' => $desde . ' 00:00:00',
    ':hasta' => $hasta . ' 23:59:59',
];

if ($filtroOrden === 'fecha_asc') {
    $sqlVentas .= " ORDER BY fecha ASC, v.idVenta ASC";
} else {
    $sqlVentas .= " ORDER BY fecha DESC, v.idVenta DESC";
}

try {
    $ventasRaw = consultar($dataFechasV, $sqlVentas);
} catch (Throwable $e) {
    $ventasRaw = [];
}
if (!is_array($ventasRaw)) {
    $ventasRaw = [];
}

// =========================================================================
// 3. PRE-CARGA DE DETALLES DE ÍTEMS DE PRODUCTOS DE LAS VENTAS
// =========================================================================
$idsVentaPeriodo = array_filter(array_map('intval', array_column($ventasRaw, 'idVenta')));
$codsVentaPeriodo = array_filter(array_map('trim', array_column($ventasRaw, 'codVenta')));

$detallesPorVenta = [];
if (!empty($idsVentaPeriodo)) {
    $inV = implode(',', $idsVentaPeriodo);
    try {
        $sqlVd = "SELECT idVenta, idProducto, codProd, nombre, precio, cantidad, totalLinea FROM venta_detalle WHERE idVenta IN ($inV)";
        $stmtVd = $pdo->query($sqlVd);
        while ($vd = $stmtVd->fetch(PDO::FETCH_ASSOC)) {
            $idV = (int)$vd['idVenta'];
            if (!isset($detallesPorVenta[$idV])) $detallesPorVenta[$idV] = [];
            $detallesPorVenta[$idV][] = $vd;
        }
    } catch (Throwable $e) {}
}

$detallesPorCodVenta = [];
if (!empty($codsVentaPeriodo)) {
    $quoted = implode(',', array_map(static fn($c) => $pdo->quote($c), $codsVentaPeriodo));
    try {
        $sqlBvd = "SELECT venta_id, id_producto, codigo_producto, nombre, precio, cantidad, subtotal FROM balmanz_ventas_detalles WHERE estado_item = 'activo' AND venta_id IN ($quoted)";
        $stmtBvd = $pdo->query($sqlBvd);
        while ($bvd = $stmtBvd->fetch(PDO::FETCH_ASSOC)) {
            $vId = trim((string)$bvd['venta_id']);
            if (!isset($detallesPorCodVenta[$vId])) $detallesPorCodVenta[$vId] = [];
            $detallesPorCodVenta[$vId][] = $bvd;
        }
    } catch (Throwable $e) {}
}

// =========================================================================
// 4. CARGA DE FACTURAS ARCA EXCLUSIVAS (MODO LIBRO FISCAL ARCA)
// =========================================================================
$sqlArca = "SELECT fa.*,
        tf.nombre AS tipoFacturaNombre,
        v.codVenta,
        v.total AS ventaTotal,
        v.nombre AS ventaNombre,
        c.idCliente,
        c.nombre AS clienteNombre,
        c.razonSocialCliente,
        c.cuitCliente,
        c.nroDocCliente,
        c.idCondicionIvaCliente,
        ci.nombre AS condicionIvaNombre,
        cp.monto AS comprobanteMonto
    FROM facturas_arca fa
    LEFT JOIN tipos_factura tf ON tf.idTipoFactura = fa.idTipoFactura
    LEFT JOIN ventas v ON v.idVenta = fa.idVenta
    LEFT JOIN clientes c ON c.idCliente = v.idCliente
    LEFT JOIN condiciones_iva ci ON ci.idCondicionIva = c.idCondicionIvaCliente
    LEFT JOIN comprobantes_pago cp ON cp.idComprobante = fa.idComprobante
    WHERE COALESCE(NULLIF(TRIM(fa.fecha), ''), NULLIF(TRIM(fa.fechaEmision), ''), fa.fechaEmision) BETWEEN :desde AND :hasta
";

$dataFechasArca = [
    ':desde' => $desde . ' 00:00:00',
    ':hasta' => $hasta . ' 23:59:59',
];

if ($filtroPtoVenta !== null && $filtroPtoVenta > 0) {
    $sqlArca .= " AND (fa.ptoVenta = :ptoVta OR fa.PtoVta = :ptoVta)";
    $dataFechasArca[':ptoVta'] = $filtroPtoVenta;
}
if ($filtroTipoCbte !== null && $filtroTipoCbte > 0) {
    $sqlArca .= " AND (fa.idTipoFactura = :tipoCbte OR fa.CbteTipo = :tipoCbte)";
    $dataFechasArca[':tipoCbte'] = $filtroTipoCbte;
}
if ($filtroEstado === 'con_cae') {
    $sqlArca .= " AND COALESCE(fa.cae, '') != ''";
} elseif ($filtroEstado === 'sin_cae') {
    $sqlArca .= " AND COALESCE(fa.cae, '') = ''";
}

if ($filtroOrden === 'fecha_desc') {
    $sqlArca .= " ORDER BY COALESCE(NULLIF(TRIM(fa.fecha), ''), NULLIF(TRIM(fa.fechaEmision), ''), fa.fechaEmision) DESC, fa.idFacturaArca DESC";
} else {
    $sqlArca .= " ORDER BY COALESCE(NULLIF(TRIM(fa.fecha), ''), NULLIF(TRIM(fa.fechaEmision), ''), fa.fechaEmision) ASC, COALESCE(fa.idComprobanteAfip, fa.idFacturaArca) ASC, fa.idFacturaArca ASC";
}

try {
    $facturasArcaRaw = consultar($dataFechasArca, $sqlArca);
} catch (Throwable $e) {
    $facturasArcaRaw = [];
}
if (!is_array($facturasArcaRaw)) {
    $facturasArcaRaw = [];
}

// =========================================================================
// 5. CÁLCULO DE ESTIMACIÓN Y DESGLOSE ÍTEM POR ÍTEM SEGÚN PRODUCTOS REALES
// =========================================================================

$metricas = [
    'total_ventas_reales'   => 0.0,
    'cant_ventas_reales'    => 0,
    'total_facturado_arca'  => 0.0,
    'cant_facturado_arca'   => 0,
    'total_no_facturado'    => 0.0,
    'cant_no_facturado'     => 0,
    // Totales de bases netas e IVA calculadas producto por producto
    'neto_total'            => 0.0,
    'neto_105'              => 0.0,
    'neto_21'               => 0.0,
    'iva_total'             => 0.0,
    'iva_105'               => 0.0,
    'iva_21'                => 0.0,
    // Facturado vs Pendiente
    'iva_facturado'         => 0.0,
    'iva_no_facturado'      => 0.0,
];

$rowsEstimacion = [];

foreach ($ventasRaw as $vr) {
    $idVenta = (int)$vr['idVenta'];
    $codVenta = trim((string)$vr['codVenta']);
    $montoTotalVenta = round((float)($vr['ventaTotal'] ?? 0), 2);
    $metricas['total_ventas_reales'] += $montoTotalVenta;
    $metricas['cant_ventas_reales']++;

    $tieneFactura = !empty($vr['idFacturaArca']);
    $idTipo = (int)($vr['idTipoFactura'] ?? 0);
    $esNC = in_array($idTipo, [3, 8, 13], true);
    $signo = $esNC ? -1.0 : 1.0;

    if ($tieneFactura) {
        $metricas['cant_facturado_arca']++;
        $metricas['total_facturado_arca'] += $montoTotalVenta;
    } else {
        $metricas['cant_no_facturado']++;
        $metricas['total_no_facturado'] += $montoTotalVenta;
    }

    // 1. Obtener ítems reales de la venta
    $itemsVenta = [];
    if (isset($detallesPorVenta[$idVenta]) && count($detallesPorVenta[$idVenta]) > 0) {
        foreach ($detallesPorVenta[$idVenta] as $d) {
            $itemsVenta[] = [
                'idProd' => (int)$d['idProducto'],
                'codProd' => (string)$d['codProd'],
                'nombre' => (string)$d['nombre'],
                'precio' => (float)$d['precio'],
                'cantidad' => (float)$d['cantidad'],
                'monto' => (float)$d['totalLinea'],
            ];
        }
    } elseif (isset($detallesPorCodVenta[$codVenta]) && count($detallesPorCodVenta[$codVenta]) > 0) {
        foreach ($detallesPorCodVenta[$codVenta] as $d) {
            $itemsVenta[] = [
                'idProd' => (int)$d['id_producto'],
                'codProd' => (string)$d['codigo_producto'],
                'nombre' => (string)$d['nombre'],
                'precio' => (float)$d['precio'],
                'cantidad' => (float)$d['cantidad'],
                'monto' => (float)$d['subtotal'],
            ];
        }
    }

    // 2. Calcular alícuotas producto por producto
    $neto105Fila = 0.0;
    $iva105Fila = 0.0;
    $neto21Fila = 0.0;
    $iva21Fila = 0.0;
    $alicsUsadas = [];

    if (count($itemsVenta) > 0) {
        foreach ($itemsVenta as $it) {
            $montoIt = $it['monto'];
            if ($montoIt <= 0) continue;

            // Determinar la alícuota del producto en la base de datos
            $alicIt = 10.5; // Predeterminado oficial carne
            if (isset($prodMap['id_' . $it['idProd']])) {
                $alicIt = $prodMap['id_' . $it['idProd']];
            } elseif (isset($prodMap['cod_' . $it['codProd']])) {
                $alicIt = $prodMap['cod_' . $it['codProd']];
            } else {
                $nom = mb_strtolower(trim($it['nombre']));
                if (isset($prodMap['name_' . $nom])) {
                    $alicIt = $prodMap['name_' . $nom];
                }
            }

            $alicsUsadas[(string)$alicIt] = true;
            $factor = 1 + ($alicIt / 100);
            $netoIt = round($montoIt / $factor, 2);
            $ivaIt = round($montoIt - $netoIt, 2);

            if (abs($alicIt - 10.5) < 0.1) {
                $neto105Fila += $netoIt;
                $iva105Fila += $ivaIt;
            } else {
                $neto21Fila += $netoIt;
                $iva21Fila += $ivaIt;
            }
        }
    } else {
        // Si no hay detalle línea por línea, aplicar alícuota de carne (10.5%)
        $alicIt = 10.5;
        $alicsUsadas['10.5'] = true;
        $neto105Fila = round($montoTotalVenta / 1.105, 2);
        $iva105Fila = round($montoTotalVenta - $neto105Fila, 2);
    }

    $netoTotalFila = ($neto105Fila + $neto21Fila) * $signo;
    $ivaTotalFila = ($iva105Fila + $iva21Fila) * $signo;

    // Actualizar métricas acumuladas
    $metricas['neto_total'] += $netoTotalFila;
    $metricas['neto_105'] += ($neto105Fila * $signo);
    $metricas['neto_21'] += ($neto21Fila * $signo);
    $metricas['iva_total'] += $ivaTotalFila;
    $metricas['iva_105'] += ($iva105Fila * $signo);
    $metricas['iva_21'] += ($iva21Fila * $signo);

    if ($tieneFactura) {
        $metricas['iva_facturado'] += $ivaTotalFila;
    } else {
        $metricas['iva_no_facturado'] += $ivaTotalFila;
    }

    // Texto de alícuotas presentes en la venta
    $keysAlic = array_keys($alicsUsadas);
    if (count($keysAlic) === 1) {
        $alicuotaLabel = $keysAlic[0] . '%';
    } elseif (count($keysAlic) > 1) {
        $alicuotaLabel = 'Mixta (' . implode('%, ', $keysAlic) . '%)';
    } else {
        $alicuotaLabel = '10.5%';
    }

    $ptoVtaNum = (int)($vr['ptoVenta'] ?? 1);
    $cbteNum = (int)($vr['idComprobanteAfip'] ?? 0);
    $cbteFormato = $cbteNum > 0 ? sprintf('%05d-%08d', $ptoVtaNum, $cbteNum) : '';

    $letra = match ($idTipo) {
        1, 2, 3 => 'A',
        6, 7, 8 => 'B',
        11, 12, 13 => 'C',
        default => '',
    };

    $filaEst = [
        'idVenta' => $idVenta,
        'codVenta' => $codVenta,
        'fecha' => (string)($vr['fecha'] ?? ''),
        'clienteNombre' => (string)($vr['clienteNombre'] ?? 'Consumidor Final'),
        'nroDoc' => (string)($vr['nroDoc'] ?? ''),
        'condIvaNombre' => (string)($vr['condIvaNombre'] ?? 'Consumidor Final'),
        'metodoPago' => (string)($vr['metodoPago'] ?? 'Efectivo'),
        'tieneFactura' => $tieneFactura,
        'idFacturaArca' => (int)($vr['idFacturaArca'] ?? 0),
        'idTipoFactura' => $idTipo,
        'tipoFacturaNombre' => (string)($vr['tipoFacturaNombre'] ?? ''),
        'letra' => $letra,
        'cbteFormato' => $cbteFormato,
        'cae' => trim((string)($vr['cae'] ?? '')),
        'caeFchVto' => trim((string)($vr['caeFchVto'] ?? '')),
        'total' => $montoTotalVenta * $signo,
        'netoTotal' => $netoTotalFila,
        'neto105' => $neto105Fila * $signo,
        'neto21' => $neto21Fila * $signo,
        'ivaTotal' => $ivaTotalFila,
        'iva105' => $iva105Fila * $signo,
        'iva21' => $iva21Fila * $signo,
        'alicuotaLabel' => $alicuotaLabel,
        'cantItems' => count($itemsVenta),
        'items' => $itemsVenta,
    ];

    if ($filtroQ !== '') {
        $blob = strtolower(implode(' ', [
            $filaEst['codVenta'],
            $filaEst['cbteFormato'],
            $filaEst['cae'],
            $filaEst['clienteNombre'],
            $filaEst['nroDoc'],
            $filaEst['metodoPago'],
        ]));
        if (!str_contains($blob, strtolower($filtroQ))) {
            continue;
        }
    }

    if ($modo === 'no_facturadas' && $tieneFactura) {
        continue;
    }

    $rowsEstimacion[] = $filaEst;
}

$porcentajeFacturado = $metricas['total_ventas_reales'] > 0 
    ? round(($metricas['total_facturado_arca'] / $metricas['total_ventas_reales']) * 100, 1) 
    : 0.0;
$porcentajeNoFacturado = $metricas['total_ventas_reales'] > 0 
    ? round(($metricas['total_no_facturado'] / $metricas['total_ventas_reales']) * 100, 1) 
    : 0.0;

// =========================================================================
// 6. PROCESAMIENTO MODO LIBRO FISCAL ARCA OFICIAL
// =========================================================================
$rowsArca = [];
$totalesArca = [
    'cantidad_facturas' => 0,
    'cantidad_nc' => 0,
    'cantidad_nd' => 0,
    'neto_gravado' => 0.0,
    'iva_21' => 0.0,
    'iva_105' => 0.0,
    'exento' => 0.0,
    'total_facturado' => 0.0,
];

foreach ($facturasArcaRaw as $fa) {
    $idTipo = (int)($fa['idTipoFactura'] ?? $fa['CbteTipo'] ?? 0);
    $esNC = in_array($idTipo, [3, 8, 13], true);
    $esND = in_array($idTipo, [2, 7, 12], true);
    $signo = $esNC ? -1.0 : 1.0;

    $total = arca_monto_desde_factura($fa);
    if ($total <= 0) {
        $total = round((float)($fa['comprobanteMonto'] ?? 0), 2);
    }
    
    $neto = 0.0;
    $iva21 = 0.0;
    $iva105 = 0.0;
    $exento = 0.0;

    if ($idTipo === 11 || $idTipo === 12 || $idTipo === 13) {
        $neto = $total;
    } else {
        $netoGuardado = round((float)($fa['importeNeto'] ?? $fa['ImpNeto'] ?? 0), 2);
        $ivaGuardado = round((float)($fa['importeIVA'] ?? $fa['ImpIva'] ?? 0), 2);
        if ($netoGuardado > 0) {
            $neto = $netoGuardado;
            $iva21 = $ivaGuardado > 0 ? $ivaGuardado : round($total - $neto, 2);
        } else {
            $neto = round($total / 1.21, 2);
            $iva21 = round($total - $neto, 2);
        }
    }

    $clienteNombre = 'Consumidor Final';
    foreach (['rSocial', 'razonSocialCliente', 'clienteNombre', 'ventaNombre'] as $col) {
        $val = trim((string)($fa[$col] ?? ''));
        if ($val !== '') {
            $clienteNombre = $val;
            break;
        }
    }

    $nroDoc = preg_replace('/\D/', '', (string)($fa['DocNro'] ?? $fa['nroDoc'] ?? ''));
    if ($nroDoc === '' || $nroDoc === '0') {
        $nroDoc = preg_replace('/\D/', '', (string)($fa['cuitCliente'] ?? $fa['nroDocCliente'] ?? ''));
    }
    $tipoDoc = (int)($fa['DocTipo'] ?? $fa['tipoDoc'] ?? 99);
    $tipoDocNombre = match ($tipoDoc) {
        80 => 'CUIT',
        86 => 'CUIL',
        96 => 'DNI',
        default => ($nroDoc !== '' && $nroDoc !== '0') ? 'DNI' : 'S/D',
    };

    $condIvaNombre = trim((string)($fa['condicionIvaNombre'] ?? ''));
    if ($condIvaNombre === '') {
        if ($idTipo === 1 || $idTipo === 2 || $idTipo === 3 || $tipoDoc === 80) {
            $condIvaNombre = 'Resp. Inscripto';
        } else {
            $condIvaNombre = 'Consumidor Final';
        }
    }

    $ptoVtaNum = (int)($fa['ptoVenta'] ?? $fa['PtoVta'] ?? 1);
    $cbteNum = (int)($fa['idComprobanteAfip'] ?? $fa['idComprobante'] ?? 0);
    $cbteFormato = sprintf('%05d-%08d', $ptoVtaNum, $cbteNum);

    $tipoNombre = trim((string)($fa['tipoFacturaNombre'] ?? ''));
    if ($tipoNombre === '') {
        $tipoNombre = arca_nombre_tipo_factura($idTipo);
    }
    $letra = match ($idTipo) {
        1, 2, 3 => 'A',
        6, 7, 8 => 'B',
        11, 12, 13 => 'C',
        default => 'X',
    };

    $item = [
        'idFacturaArca' => (int)$fa['idFacturaArca'],
        'fecha' => (string)($fa['fechaEmision'] ?? $fa['fecha'] ?? ''),
        'idTipoFactura' => $idTipo,
        'tipoNombre' => $tipoNombre,
        'letra' => $letra,
        'esNC' => $esNC,
        'esND' => $esND,
        'ptoVenta' => $ptoVtaNum,
        'cbteNum' => $cbteNum,
        'cbteFormato' => $cbteFormato,
        'cae' => trim((string)($fa['cae'] ?? '')),
        'caeFchVto' => trim((string)($fa['caeFchVto'] ?? $fa['vtoCae'] ?? '')),
        'clienteNombre' => $clienteNombre,
        'tipoDoc' => $tipoDoc,
        'tipoDocNombre' => $tipoDocNombre,
        'nroDoc' => $nroDoc,
        'condIvaNombre' => $condIvaNombre,
        'neto' => $neto * $signo,
        'iva21' => $iva21 * $signo,
        'iva105' => $iva105 * $signo,
        'exento' => $exento * $signo,
        'total' => $total * $signo,
        'codVenta' => (string)($fa['codVenta'] ?? ''),
    ];

    if ($filtroQ !== '') {
        $blob = strtolower(implode(' ', [
            $item['cbteFormato'],
            $item['cae'],
            $item['clienteNombre'],
            $item['nroDoc'],
            $item['tipoNombre'],
            $item['codVenta'],
        ]));
        if (!str_contains($blob, strtolower($filtroQ))) {
            continue;
        }
    }

    if ($esNC) {
        $totalesArca['cantidad_nc']++;
    } elseif ($esND) {
        $totalesArca['cantidad_nd']++;
    } else {
        $totalesArca['cantidad_facturas']++;
    }
    $totalesArca['neto_gravado'] += $item['neto'];
    $totalesArca['iva_21'] += $item['iva21'];
    $totalesArca['iva_105'] += $item['iva105'];
    $totalesArca['exento'] += $item['exento'];
    $totalesArca['total_facturado'] += $item['total'];

    $rowsArca[] = $item;
}

// =========================================================================
// 7. EXPORTACIONES (CSV / AFIP)
// =========================================================================
if ($action === 'export_csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Libro_IVA_' . ($modo === 'arca' ? 'Fiscal_ARCA' : 'Ventas_Estimacion_Productos') . '_' . $desde . '_al_' . $hasta . '.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    $razonSocialEmp = $config['afip_razon_social'] ?? '5 De Mayo';
    $cuitEmp = $config['afip_cuit'] ?? '';

    if ($modo === 'arca') {
        fputcsv($output, ['LIBRO IVA VENTAS - ' . $razonSocialEmp, 'CUIT: ' . $cuitEmp], ';');
        fputcsv($output, ['Período:', date('d/m/Y', strtotime($desde)), 'al', date('d/m/Y', strtotime($hasta)), 'Generado:', date('d/m/Y H:i:s')], ';');
        fputcsv($output, [], ';');
        fputcsv($output, [
            'Fecha', 'Tipo Comprobante', 'Letra', 'Pto. Venta', 'Nro. Comprobante', 'CAE', 'Vto. CAE',
            'Razón Social / Cliente', 'Tipo Doc.', 'Nro. Documento', 'Condición IVA', 'Neto Gravado',
            'IVA 21%', 'IVA 10.5%', 'Exento / No Gravado', 'Total Facturado'
        ], ';');

        foreach ($rowsArca as $r) {
            fputcsv($output, [
                $r['fecha'] ? date('d/m/Y', strtotime($r['fecha'])) : '',
                $r['tipoNombre'],
                $r['letra'],
                sprintf('%05d', $r['ptoVenta']),
                sprintf('%08d', $r['cbteNum']),
                $r['cae'],
                $r['caeFchVto'] ? date('d/m/Y', strtotime($r['caeFchVto'])) : '',
                $r['clienteNombre'],
                $r['tipoDocNombre'],
                $r['nroDoc'],
                $r['condIvaNombre'],
                number_format($r['neto'], 2, ',', '.'),
                number_format($r['iva21'], 2, ',', '.'),
                number_format($r['iva105'], 2, ',', '.'),
                number_format($r['exento'], 2, ',', '.'),
                number_format($r['total'], 2, ',', '.')
            ], ';');
        }
        fputcsv($output, [], ';');
        fputcsv($output, [
            'TOTALES', '', '', '', '', '', '', '', '', '', '',
            number_format($totalesArca['neto_gravado'], 2, ',', '.'),
            number_format($totalesArca['iva_21'], 2, ',', '.'),
            number_format($totalesArca['iva_105'], 2, ',', '.'),
            number_format($totalesArca['exento'], 2, ',', '.'),
            number_format($totalesArca['total_facturado'], 2, ',', '.')
        ], ';');
    } else {
        fputcsv($output, ['PLANILLA DE VENTAS REALES Y DESGLOSE DE IVA POR PRODUCTO - ' . $razonSocialEmp, 'CUIT: ' . $cuitEmp], ';');
        fputcsv($output, ['Período:', date('d/m/Y', strtotime($desde)), 'al', date('d/m/Y', strtotime($hasta)), 'Cálculo:', 'Según alícuotas reales de cada producto'], ';');
        fputcsv($output, ['Ventas Reales Totales:', number_format($metricas['total_ventas_reales'], 2, ',', '.'), 'Facturado ARCA:', number_format($metricas['total_facturado_arca'], 2, ',', '.'), 'No Facturado:', number_format($metricas['total_no_facturado'], 2, ',', '.')], ';');
        fputcsv($output, [], ';');
        fputcsv($output, [
            'Fecha', 'Venta ID', 'Estado Fiscal', 'Comprobante ARCA', 'CAE', 'Cliente / Razón Social',
            'Documento', 'Condición IVA', 'Método Pago', 'Alícuotas', 'Neto 10.5%', 'IVA 10.5%', 'Neto 21%', 'IVA 21%', 'Total IVA Débito', 'Total Venta'
        ], ';');

        foreach ($rowsEstimacion as $r) {
            fputcsv($output, [
                $r['fecha'] ? date('d/m/Y H:i', strtotime($r['fecha'])) : '',
                $r['codVenta'] ?: ('#' . $r['idVenta']),
                $r['tieneFactura'] ? 'Facturada ARCA' : 'Sin Facturar (Estimada)',
                $r['cbteFormato'] ?: '-',
                $r['cae'] ?: 'Sin CAE',
                $r['clienteNombre'],
                $r['nroDoc'] ?: 'S/D',
                $r['condIvaNombre'],
                $r['metodoPago'],
                $r['alicuotaLabel'],
                number_format($r['neto105'], 2, ',', '.'),
                number_format($r['iva105'], 2, ',', '.'),
                number_format($r['neto21'], 2, ',', '.'),
                number_format($r['iva21'], 2, ',', '.'),
                number_format($r['ivaTotal'], 2, ',', '.'),
                number_format($r['total'], 2, ',', '.')
            ], ';');
        }
    }
    fclose($output);
    exit();
}

if ($action === 'export_afip_cbte') {
    header('Content-Type: text/plain; charset=ISO-8859-1');
    header('Content-Disposition: attachment; filename="LIBRO_IVA_DIGITAL_VENTAS_CBTE_' . $desde . '_' . $hasta . '.txt"');
    foreach ($rowsArca as $r) {
        if ($r['cae'] === '') continue;
        $fch = date('Ymd', strtotime($r['fecha']));
        $tipoCbte = sprintf('%03d', $r['idTipoFactura']);
        $pv = sprintf('%05d', $r['ptoVenta']);
        $numDesde = sprintf('%020d', $r['cbteNum']);
        $numHasta = sprintf('%020d', $r['cbteNum']);
        $tipoDocCli = sprintf('%02d', $r['tipoDoc']);
        $docCli = str_pad($r['nroDoc'], 20, '0', STR_PAD_LEFT);
        $nomCli = str_pad(substr($r['clienteNombre'], 0, 30), 30, ' ', STR_PAD_RIGHT);
        $impTot = sprintf('%015d', (int)round(abs($r['total']) * 100));
        $impNoGrav = sprintf('%015d', 0);
        $impExento = sprintf('%015d', (int)round(abs($r['exento']) * 100));
        $impPercNac = sprintf('%015d', 0);
        $impPercIIBB = sprintf('%015d', 0);
        $impPercMun = sprintf('%015d', 0);
        $impImpInt = sprintf('%015d', 0);
        $moneda = 'PES';
        $tipoCambio = '0001000000';
        $cantAlic = in_array($r['idTipoFactura'], [11, 12, 13], true) ? '0' : '1';
        $codOperacion = '0';
        $otrosTrib = sprintf('%015d', 0);
        $fchVto = $r['caeFchVto'] ? date('Ymd', strtotime($r['caeFchVto'])) : $fch;

        echo $fch . $tipoCbte . $pv . $numDesde . $numHasta . $tipoDocCli . $docCli . $nomCli
           . $impTot . $impNoGrav . $impExento . $impPercNac . $impPercIIBB . $impPercMun . $impImpInt
           . $moneda . $tipoCambio . $cantAlic . $codOperacion . $otrosTrib . $fchVto . "\r\n";
    }
    exit();
}

if ($action === 'export_afip_alicuotas') {
    header('Content-Type: text/plain; charset=ISO-8859-1');
    header('Content-Disposition: attachment; filename="LIBRO_IVA_DIGITAL_VENTAS_ALICUOTAS_' . $desde . '_' . $hasta . '.txt"');
    foreach ($rowsArca as $r) {
        if ($r['cae'] === '') continue;
        if (in_array($r['idTipoFactura'], [11, 12, 13], true)) continue;
        $tipoCbte = sprintf('%03d', $r['idTipoFactura']);
        $pv = sprintf('%05d', $r['ptoVenta']);
        $num = sprintf('%020d', $r['cbteNum']);
        $impNeto = sprintf('%015d', (int)round(abs($r['neto']) * 100));
        $codAlic = '0005';
        $impLiq = sprintf('%015d', (int)round(abs($r['iva21']) * 100));

        echo $tipoCbte . $pv . $num . $impNeto . $codAlic . $impLiq . "\r\n";
    }
    exit();
}

$qsBase = [
    'desde' => $desde,
    'hasta' => $hasta,
    'modo' => $modo,
    'pto_venta' => $filtroPtoVenta,
    'tipo_cbte' => $filtroTipoCbte,
    'estado' => $filtroEstado,
    'orden' => $filtroOrden,
    'q' => $filtroQ,
];
$linkFiltro = static function (array $overrides) use ($qsBase): string {
    $merged = array_merge($qsBase, $overrides);
    return 'iva_ventas?' . http_build_query(array_filter($merged, static fn($v) => $v !== '' && $v !== null));
};
?>
<style>
@media print {
  body { background: #fff !important; font-size: 11px !important; color: #000 !important; }
  .main-sidebar, .main-header, .content-header, .no-print, .card-header .card-tools, .dataTables_filter, .dataTables_info, .dataTables_paginate, .nav-pills { display: none !important; }
  .content-wrapper { margin: 0 !important; padding: 0 !important; background: #fff !important; }
  .card { border: none !important; box-shadow: none !important; }
  .card-body { padding: 0 !important; }
  .table { width: 100% !important; border-collapse: collapse !important; font-size: 10px !important; }
  .table th, .table td { padding: 4px 6px !important; border: 1px solid #ccc !important; }
  .table thead th { background: #f0f0f0 !important; color: #000 !important; }
  .print-header { display: block !important; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 8px; }
  .badge { border: 1px solid #000; color: #000 !important; background: transparent !important; }
  a { text-decoration: none !important; color: #000 !important; }
}
.print-header { display: none; }
.iva-kpi-card { border-radius: 10px; padding: 14px 18px; color: #fff; position: relative; overflow: hidden; margin-bottom: 18px; box-shadow: 0 3px 8px rgba(0,0,0,0.08); transition: transform 0.15s; }
.iva-kpi-card:hover { transform: translateY(-2px); }
.iva-kpi-card h3 { font-size: 1.65rem; font-weight: 700; margin: 0 0 3px; }
.iva-kpi-card p { margin: 0; font-size: 0.85rem; opacity: 0.92; text-transform: uppercase; letter-spacing: 0.5px; }
.iva-kpi-card .icon { position: absolute; top: 12px; right: 16px; font-size: 2.6rem; opacity: 0.2; }
.iva-table td { vertical-align: middle; }
.iva-badge-letra { font-weight: 700; font-size: 11px; padding: 2px 6px; border-radius: 4px; display: inline-block; min-width: 22px; text-align: center; }
.letra-a { background: #fee2e2; color: #991b1b; border: 1px solid #f87171; }
.letra-b { background: #dbeafe; color: #1e40af; border: 1px solid #60a5fa; }
.letra-c { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.letra-nc { background: #f3e8ff; color: #6b21a8; border: 1px solid #c084fc; }
.nav-pills .nav-link.active { background-color: #0284c7 !important; }
.cobertura-bar { height: 10px; border-radius: 5px; background: #e2e8f0; overflow: hidden; display: flex; margin-top: 8px; }
.cobertura-segment { height: 100%; transition: width 0.3s; }
.badge-alicuota { font-size: 10.5px; padding: 3px 6px; border-radius: 4px; font-weight: 600; }
.badge-alicuota-105 { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
.badge-alicuota-21 { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
.badge-alicuota-mixta { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
</style>

<div class="content-wrapper">
  <div class="content-header no-print">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-book text-success mr-2"></i>IVA Ventas y Estimación Fiscal Real</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="facturas_arca">ARCA</a></li>
            <li class="breadcrumb-item active">IVA Ventas</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- Pestañas de navegación ARCA -->
      <div class="row mb-3 no-print">
        <div class="col-12">
          <ul class="nav nav-pills">
            <li class="nav-item">
              <a class="nav-link" href="facturas_arca">
                <i class="fas fa-file-invoice mr-1"></i> Facturas ARCA
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link active font-weight-bold" href="iva_ventas">
                <i class="fas fa-book mr-1"></i> IVA Ventas
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="config_arca">
                <i class="fas fa-sliders-h mr-1"></i> Configuración ARCA
              </a>
            </li>
          </ul>
        </div>
      </div>

      <!-- Encabezado exclusivo de Impresión -->
      <div class="print-header">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
          <div>
            <h2 style="margin:0; font-size:18px; font-weight:bold;"><?= htmlspecialchars($config['afip_razon_social'] ?? '5 De Mayo') ?></h2>
            <div style="font-size:11px;">CUIT: <strong><?= htmlspecialchars($config['afip_cuit'] ?? '-') ?></strong> | Condición: <strong><?= htmlspecialchars($config['afip_condicion_iva'] ?? 'Responsable Inscripto') ?></strong></div>
            <div style="font-size:11px;">Modo: <strong><?= $modo === 'arca' ? 'Libro Fiscal ARCA Oficial' : 'Ventas Reales con Alícuotas por Producto' ?></strong></div>
          </div>
          <div style="text-align:right;">
            <h3 style="margin:0; font-size:16px; font-weight:bold;"><?= $modo === 'arca' ? 'LIBRO IVA VENTAS' : 'ESTIMACIÓN IVA SEGÚN PRODUCTOS' ?></h3>
            <div style="font-size:11px;">Período: <strong><?= date('d/m/Y', strtotime($desde)) ?></strong> al <strong><?= date('d/m/Y', strtotime($hasta)) ?></strong></div>
            <div style="font-size:10px; color:#666;">Emisión: <?= date('d/m/Y H:i') ?></div>
          </div>
        </div>
      </div>

      <!-- Panel de Control / KPIs de Estimación Fiscal según Productos Reales -->
      <div class="row no-print">
        <div class="col-lg-3 col-sm-6">
          <div class="iva-kpi-card" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
            <div class="icon"><i class="fas fa-cash-register"></i></div>
            <p>Ventas Reales Totales</p>
            <h3>$<?= number_format($metricas['total_ventas_reales'], 2, ',', '.') ?></h3>
            <div style="font-size:12px;">
              <span><i class="fas fa-shopping-bag mr-1"></i><?= $metricas['cant_ventas_reales'] ?> ventas registradas</span>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-sm-6">
          <div class="iva-kpi-card" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
            <div class="icon"><i class="fas fa-percentage"></i></div>
            <p>IVA 10.5% (Carnes/Bovino)</p>
            <h3>$<?= number_format($metricas['iva_105'], 2, ',', '.') ?></h3>
            <div style="font-size:12px;">
              <span>Neto gravado 10.5%: <strong>$<?= number_format($metricas['neto_105'], 2, ',', '.') ?></strong></span>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-sm-6">
          <div class="iva-kpi-card" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
            <div class="icon"><i class="fas fa-coins"></i></div>
            <p>IVA 21.0% (General/Otros)</p>
            <h3>$<?= number_format($metricas['iva_21'], 2, ',', '.') ?></h3>
            <div style="font-size:12px;">
              <span>Neto gravado 21%: <strong>$<?= number_format($metricas['neto_21'], 2, ',', '.') ?></strong></span>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-sm-6">
          <div class="iva-kpi-card" style="background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);">
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
            <p>Total Débito Fiscal IVA</p>
            <h3>$<?= number_format($metricas['iva_total'], 2, ',', '.') ?></h3>
            <div style="font-size:12px;">
              <span>Neto Total: <strong>$<?= number_format($metricas['neto_total'], 2, ',', '.') ?></strong></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Barra de Cobertura Fiscal -->
      <div class="card no-print mb-3 border-0 shadow-sm" style="border-radius:8px;">
        <div class="card-body py-2 px-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <small class="text-muted font-weight-bold">
              <i class="fas fa-shield-alt text-primary mr-1"></i>Cobertura de facturación fiscal sobre ventas reales:
            </small>
            <small class="font-weight-bold">
              <span class="text-success mr-2"><i class="fas fa-circle mr-1" style="font-size:8px;"></i>Facturado ARCA: <?= $porcentajeFacturado ?>% ($<?= number_format($metricas['total_facturado_arca'], 2, ',', '.') ?> | IVA $<?= number_format($metricas['iva_facturado'], 2, ',', '.') ?>)</span>
              <span class="text-warning"><i class="fas fa-circle mr-1" style="font-size:8px;"></i>Sin Facturar: <?= $porcentajeNoFacturado ?>% ($<?= number_format($metricas['total_no_facturado'], 2, ',', '.') ?> | IVA $<?= number_format($metricas['iva_no_facturado'], 2, ',', '.') ?>)</span>
            </small>
          </div>
          <div class="cobertura-bar">
            <div class="cobertura-segment" style="width: <?= min(100, $porcentajeFacturado) ?>%; background: #10b981;" title="Facturado: <?= $porcentajeFacturado ?>%"></div>
            <div class="cobertura-segment" style="width: <?= min(100, $porcentajeNoFacturado) ?>%; background: #f59e0b;" title="Sin facturar: <?= $porcentajeNoFacturado ?>%"></div>
          </div>
        </div>
      </div>

      <!-- Filtros y Opciones de Modo -->
      <div class="card card-outline card-success no-print mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
            <h3 class="card-title mr-2 mb-0"><i class="fas fa-filter mr-1"></i> Filtrado y Parámetros</h3>
            <!-- Selector de Modo de Trabajo -->
            <div class="btn-group btn-group-sm">
              <a href="<?= htmlspecialchars($linkFiltro(['modo' => 'estimacion'])) ?>" class="btn <?= $modo === 'estimacion' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' ?>">
                <i class="fas fa-chart-line mr-1"></i> Ventas Reales (Alícuotas por Producto)
              </a>
              <a href="<?= htmlspecialchars($linkFiltro(['modo' => 'no_facturadas'])) ?>" class="btn <?= $modo === 'no_facturadas' ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-secondary' ?>">
                <i class="fas fa-exclamation-triangle mr-1"></i> Solo No Facturadas
              </a>
              <a href="<?= htmlspecialchars($linkFiltro(['modo' => 'arca'])) ?>" class="btn <?= $modo === 'arca' ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">
                <i class="fas fa-file-invoice-dollar mr-1"></i> Solo Comprobantes ARCA
              </a>
            </div>
          </div>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
        </div>
        <div class="card-body pt-2 pb-3">
          <!-- Botones rápidos de rango -->
          <div class="mb-3 d-flex flex-wrap align-items-center" style="gap:6px;">
            <span class="text-muted font-weight-bold mr-1" style="font-size:12px;"><i class="fas fa-bolt text-warning mr-1"></i>Accesos rápidos:</span>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => '6meses'])) ?>" class="btn btn-xs <?= ($desde === date('Y-m-d', strtotime('-6 months')) && $hasta === $hoy) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Últimos 6 meses</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'mes'])) ?>" class="btn btn-xs <?= ($desde === $primerDiaMes && $hasta === $hoy) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Este mes</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'mes_anterior'])) ?>" class="btn btn-xs <?= ($desde === date('Y-m-01', strtotime('first day of last month'))) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Mes anterior</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'anio'])) ?>" class="btn btn-xs <?= ($desde === date('Y-01-01')) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Año actual</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'semana'])) ?>" class="btn btn-xs <?= ($desde === date('Y-m-d', strtotime('monday this week')) && $hasta === $hoy) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Esta semana</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'hoy'])) ?>" class="btn btn-xs <?= ($desde === $hoy && $hasta === $hoy) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Hoy</a>
            <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'ayer'])) ?>" class="btn btn-xs <?= ($desde === date('Y-m-d', strtotime('-1 day')) && $hasta === date('Y-m-d', strtotime('-1 day'))) ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">Ayer</a>
          </div>

          <form method="get" id="formFiltroIva">
            <input type="hidden" name="modo" value="<?= htmlspecialchars($modo) ?>">
            <div class="row align-items-end">
              <div class="col-md-3 col-sm-6">
                <div class="form-group mb-2">
                  <label class="mb-1" style="font-size:12px;"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Fecha Desde</label>
                  <input type="date" name="desde" class="form-control form-control-sm" value="<?= htmlspecialchars($desde) ?>" required>
                </div>
              </div>
              <div class="col-md-3 col-sm-6">
                <div class="form-group mb-2">
                  <label class="mb-1" style="font-size:12px;"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Fecha Hasta</label>
                  <input type="date" name="hasta" class="form-control form-control-sm" value="<?= htmlspecialchars($hasta) ?>" required>
                </div>
              </div>
              <div class="col-md-2 col-sm-6">
                <div class="form-group mb-2">
                  <label class="mb-1" style="font-size:12px;"><i class="fas fa-sort mr-1 text-muted"></i>Orden</label>
                  <select name="orden" class="form-control form-control-sm">
                    <option value="fecha_desc" <?= $filtroOrden === 'fecha_desc' ? 'selected' : '' ?>>Más recientes primero</option>
                    <option value="fecha_asc" <?= $filtroOrden === 'fecha_asc' ? 'selected' : '' ?>>Cronológico (Libro)</option>
                  </select>
                </div>
              </div>
              <div class="col-md-4 col-sm-12">
                <div class="form-group mb-2">
                  <label class="mb-1" style="font-size:12px;"><i class="fas fa-search mr-1 text-muted"></i>Buscar texto</label>
                  <input type="text" name="q" class="form-control form-control-sm" placeholder="Cliente, CUIT, venta, CAE..." value="<?= htmlspecialchars($filtroQ) ?>">
                </div>
              </div>
              <div class="col-12 mt-2 d-flex flex-wrap align-items-center justify-content-between" style="gap:8px;">
                <div>
                  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Aplicar filtros</button>
                  <a href="iva_ventas?modo=<?= htmlspecialchars($modo) ?>" class="btn btn-outline-secondary btn-sm ml-1"><i class="fas fa-times mr-1"></i>Limpiar</a>
                </div>
                <div class="d-flex flex-wrap" style="gap:6px;">
                  <a href="<?= htmlspecialchars($linkFiltro(['action' => 'export_csv'])) ?>" class="btn btn-sm btn-success" title="Descargar planilla compatible con Microsoft Excel">
                    <i class="fas fa-file-excel mr-1"></i> Exportar Excel (CSV)
                  </a>
                  <button type="button" class="btn btn-sm btn-info" onclick="window.print()" title="Imprimir reporte formal en formato apaisado">
                    <i class="fas fa-print mr-1"></i> Imprimir Reporte
                  </button>
                  <?php if ($modo === 'arca'): ?>
                    <div class="btn-group">
                      <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-file-alt mr-1"></i> AFIP Digital (RG 4597)
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="<?= htmlspecialchars($linkFiltro(['action' => 'export_afip_cbte'])) ?>">
                          <i class="fas fa-download mr-2 text-primary"></i>Comprobantes (TXT)
                        </a>
                        <a class="dropdown-item" href="<?= htmlspecialchars($linkFiltro(['action' => 'export_afip_alicuotas'])) ?>">
                          <i class="fas fa-download mr-2 text-success"></i>Alícuotas IVA (TXT)
                        </a>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- ================================================================= -->
      <!-- TABLA 1: MODO VENTAS REALES CON ALÍCUOTAS POR PRODUCTO (10.5 / 21) -->
      <!-- ================================================================= -->
      <?php if ($modo === 'estimacion' || $modo === 'no_facturadas'): ?>
        <div class="card card-outline card-primary">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">
              <strong><?= $modo === 'no_facturadas' ? 'Ventas Pendientes de Facturación Fiscal' : 'Ventas Reales y Desglose de IVA según Productos' ?></strong>
              <span class="badge badge-secondary ml-2"><?= count($rowsEstimacion) ?> venta<?= count($rowsEstimacion) !== 1 ? 's' : '' ?></span>
              <small class="text-muted ml-2"><?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></small>
            </h3>
            <div class="card-tools no-print">
              <span class="badge badge-light border text-success font-weight-bold mr-2"><i class="fas fa-check-circle mr-1"></i>Cálculo exacto por producto</span>
            </div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover table-striped table-bordered iva-table mb-0">
              <thead class="thead-dark" style="font-size:11px;">
                <tr>
                  <th class="text-center" style="width:85px;">Fecha</th>
                  <th style="width:115px;">Venta / Ref</th>
                  <th class="text-center" style="width:110px;">Estado Fiscal</th>
                  <th class="text-center" style="width:115px;">Comprobante</th>
                  <th>Cliente / Razón Social</th>
                  <th style="width:95px;">Medio Pago</th>
                  <th class="text-center" style="width:75px;">Alícuotas</th>
                  <th class="text-right" style="width:100px;">Neto 10.5%</th>
                  <th class="text-right" style="width:90px;">IVA 10.5%</th>
                  <th class="text-right" style="width:95px;">Neto 21%</th>
                  <th class="text-right" style="width:85px;">IVA 21%</th>
                  <th class="text-right" style="width:105px;">IVA Débito</th>
                  <th class="text-right" style="width:115px;">Total Venta</th>
                  <th class="text-center no-print" style="width:65px;">Acción</th>
                </tr>
              </thead>
              <tbody style="font-size:12px;">
                <?php if (empty($rowsEstimacion)): ?>
                  <tr>
                    <td colspan="14" class="text-center py-5 text-muted">
                      <i class="fas fa-search fa-2x mb-2 d-block text-secondary"></i>
                      <p class="mb-2">No se encontraron ventas en el período seleccionado (<strong><?= date('d/m/Y', strtotime($desde)) ?></strong> al <strong><?= date('d/m/Y', strtotime($hasta)) ?></strong>).</p>
                      <div class="d-inline-flex flex-wrap align-items-center justify-content-center" style="gap:8px;">
                        <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => '6meses'])) ?>" class="btn btn-sm btn-primary">
                          <i class="fas fa-history mr-1"></i> Ver ventas de los últimos 6 meses
                        </a>
                        <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => 'anio'])) ?>" class="btn btn-sm btn-outline-secondary">
                          <i class="fas fa-calendar mr-1"></i> Ver año actual completo
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $sumNeto105T = 0.0;
                    $sumIva105T = 0.0;
                    $sumNeto21T = 0.0;
                    $sumIva21T = 0.0;
                    $sumIvaTotalT = 0.0;
                    $sumTotalVentaT = 0.0;
                  ?>
                  <?php foreach ($rowsEstimacion as $item): ?>
                    <?php
                      $tieneFa = $item['tieneFactura'];
                      $sumNeto105T += $item['neto105'];
                      $sumIva105T += $item['iva105'];
                      $sumNeto21T += $item['neto21'];
                      $sumIva21T += $item['iva21'];
                      $sumIvaTotalT += $item['ivaTotal'];
                      $sumTotalVentaT += $item['total'];

                      $badgeAlicClass = 'badge-alicuota-105';
                      if (str_contains($item['alicuotaLabel'], 'Mixta')) {
                          $badgeAlicClass = 'badge-alicuota-mixta';
                      } elseif (str_contains($item['alicuotaLabel'], '21')) {
                          $badgeAlicClass = 'badge-alicuota-21';
                      }
                    ?>
                    <tr style="<?= !$tieneFa ? 'background-color:rgba(245,158,11,0.05);' : '' ?>">
                      <td class="text-center text-nowrap"><?= $item['fecha'] ? date('d/m/Y H:i', strtotime($item['fecha'])) : '-' ?></td>
                      <td class="text-nowrap font-weight-bold">
                        <?= htmlspecialchars($item['codVenta'] ?: ('#' . $item['idVenta'])) ?>
                      </td>
                      <td class="text-center text-nowrap">
                        <?php if ($tieneFa): ?>
                          <span class="badge badge-success" title="Factura emitida en ARCA">
                            <i class="fas fa-check-circle mr-1"></i>Facturada
                          </span>
                        <?php else: ?>
                          <span class="badge badge-warning text-dark font-weight-bold" title="Venta no facturada: cálculo de IVA según sus productos">
                            <i class="fas fa-calculator mr-1"></i>Sin Facturar
                          </span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center text-nowrap" style="font-family:monospace;">
                        <?php if ($tieneFa && $item['cbteFormato'] !== ''): ?>
                          <span class="iva-badge-letra letra-<?= strtolower($item['letra']) ?> mr-1"><?= $item['letra'] ?></span>
                          <?= htmlspecialchars($item['cbteFormato']) ?>
                        <?php elseif ($tieneFa): ?>
                          <span class="badge badge-secondary">Arca #<?= $item['idFacturaArca'] ?></span>
                        <?php else: ?>
                          <span class="text-muted font-italic">-</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($item['clienteNombre']) ?></strong>
                        <div class="small text-muted" style="font-size:11px;"><?= htmlspecialchars($item['condIvaNombre']) ?></div>
                      </td>
                      <td><small><?= htmlspecialchars($item['metodoPago']) ?></small></td>
                      <td class="text-center text-nowrap">
                        <span class="badge-alicuota <?= $badgeAlicClass ?>">
                          <?= htmlspecialchars($item['alicuotaLabel']) ?>
                        </span>
                      </td>
                      <td class="text-right text-nowrap">
                        $<?= number_format($item['neto105'], 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap text-success font-weight-bold">
                        $<?= number_format($item['iva105'], 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap text-muted">
                        $<?= number_format($item['neto21'], 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap text-primary font-weight-bold">
                        $<?= number_format($item['iva21'], 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap font-weight-bold" style="font-size:12.5px; color:<?= $tieneFa ? '#15803d' : '#d97706' ?>;">
                        $<?= number_format($item['ivaTotal'], 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap font-weight-bold" style="font-size:13px;">
                        $<?= number_format($item['total'], 2, ',', '.') ?>
                      </td>
                      <td class="text-center text-nowrap no-print">
                        <?php if ($tieneFa && $item['idFacturaArca'] > 0): ?>
                          <a href="factura_arca?idFactura=<?= (int)$item['idFacturaArca'] ?>" target="_blank" class="btn btn-xs btn-outline-success" title="Ver factura ARCA">
                            <i class="fas fa-file-invoice"></i>
                          </a>
                        <?php else: ?>
                          <a href="venta?idVenta=<?= (int)$item['idVenta'] ?>" target="_blank" class="btn btn-xs btn-outline-primary" title="Ver venta en sistema">
                            <i class="fas fa-eye"></i>
                          </a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <tfoot class="thead-light" style="font-size:12px; font-weight:bold; background:#f8fafc; border-top:2px solid #cbd5e1;">
                <tr>
                  <td colspan="7" class="text-right">TOTALES DEL PERÍODO (<?= count($rowsEstimacion) ?> ventas):</td>
                  <td class="text-right text-nowrap">
                    $<?= number_format($sumNeto105T ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-success font-weight-bold">
                    $<?= number_format($sumIva105T ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-muted">
                    $<?= number_format($sumNeto21T ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-primary font-weight-bold">
                    $<?= number_format($sumIva21T ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-danger font-weight-bold" style="font-size:13px;">
                    $<?= number_format($sumIvaTotalT ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-primary" style="font-size:14px;">
                    $<?= number_format($sumTotalVentaT ?? 0, 2, ',', '.') ?>
                  </td>
                  <td class="no-print"></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <!-- ================================================================= -->
      <!-- TABLA 2: MODO LIBRO FISCAL ARCA (SOLO COMPROBANTES EMITIDOS)      -->
      <!-- ================================================================= -->
      <?php if ($modo === 'arca'): ?>
        <div class="card card-outline card-success">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">
              <strong>Libro IVA Ventas (Comprobantes Fiscales ARCA)</strong>
              <span class="badge badge-secondary ml-2"><?= count($rowsArca) ?> registro<?= count($rowsArca) !== 1 ? 's' : '' ?></span>
              <small class="text-muted ml-2"><?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></small>
            </h3>
            <div class="card-tools no-print">
              <span class="text-muted mr-2 font-italic" style="font-size:12px;">Emisor: <?= htmlspecialchars($config['afip_razon_social'] ?? '5 De Mayo') ?> (CUIT <?= htmlspecialchars($config['afip_cuit'] ?? '-') ?>)</span>
            </div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover table-striped table-bordered iva-table mb-0">
              <thead class="thead-dark" style="font-size:11px;">
                <tr>
                  <th class="text-center" style="width:75px;">Fecha</th>
                  <th class="text-center" style="width:80px;">Tipo</th>
                  <th class="text-center" style="width:110px;">Comprobante</th>
                  <th style="width:105px;">CAE</th>
                  <th>Cliente / Razón Social</th>
                  <th style="width:105px;">Doc / CUIT</th>
                  <th style="width:110px;">Cond. IVA</th>
                  <th class="text-right" style="width:110px;">Neto Gravado</th>
                  <th class="text-right" style="width:95px;">IVA 21%</th>
                  <th class="text-right" style="width:80px;">Exento</th>
                  <th class="text-right" style="width:115px;">Total Facturado</th>
                  <th class="text-center no-print" style="width:50px;">Ver</th>
                </tr>
              </thead>
              <tbody style="font-size:12px;">
                <?php if (empty($rowsArca)): ?>
                  <tr>
                    <td colspan="12" class="text-center py-5 text-muted">
                      <i class="fas fa-search fa-2x mb-2 d-block text-secondary"></i>
                      <p class="mb-2">No se encontraron comprobantes fiscales en el período seleccionado (<strong><?= date('d/m/Y', strtotime($desde)) ?></strong> al <strong><?= date('d/m/Y', strtotime($hasta)) ?></strong>).</p>
                      <div class="d-inline-flex flex-wrap align-items-center justify-content-center" style="gap:8px;">
                        <a href="<?= htmlspecialchars($linkFiltro(['filtro_rapido' => '6meses'])) ?>" class="btn btn-sm btn-primary">
                          <i class="fas fa-history mr-1"></i> Ver comprobantes de los últimos 6 meses
                        </a>
                        <a href="<?= htmlspecialchars($linkFiltro(['modo' => 'estimacion'])) ?>" class="btn btn-sm btn-outline-success">
                          <i class="fas fa-chart-line mr-1"></i> Ver estimación sobre ventas reales
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($rowsArca as $item): ?>
                    <?php
                      $letraClass = match ($item['letra']) {
                        'A' => 'letra-a',
                        'B' => 'letra-b',
                        'C' => 'letra-c',
                        default => 'letra-nc',
                      };
                      $esNC = $item['esNC'];
                      $colorSigno = $esNC ? 'color:#dc2626;' : '';
                    ?>
                    <tr style="<?= $esNC ? 'background-color:rgba(239,68,68,0.04);' : '' ?>">
                      <td class="text-center text-nowrap"><?= $item['fecha'] ? date('d/m/Y', strtotime($item['fecha'])) : '-' ?></td>
                      <td class="text-center text-nowrap">
                        <span class="iva-badge-letra <?= $letraClass ?>" title="<?= htmlspecialchars($item['tipoNombre']) ?>">
                          <?= htmlspecialchars($item['letra']) ?>
                        </span>
                        <small class="d-block text-muted" style="font-size:10px;"><?= $esNC ? 'NC' : ($item['esND'] ? 'ND' : 'FAC') ?></small>
                      </td>
                      <td class="text-center text-nowrap font-weight-bold" style="font-family:monospace;">
                        <?= htmlspecialchars($item['cbteFormato']) ?>
                      </td>
                      <td class="text-nowrap" style="font-size:11px;">
                        <?php if ($item['cae'] !== ''): ?>
                          <span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i><?= htmlspecialchars($item['cae']) ?></span>
                        <?php else: ?>
                          <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>Sin CAE</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($item['clienteNombre']) ?></strong>
                        <?php if ($item['codVenta'] !== ''): ?>
                          <span class="text-muted small ml-1 no-print">(#<?= htmlspecialchars($item['codVenta']) ?>)</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-nowrap" style="font-size:11px;">
                        <?php if ($item['nroDoc'] !== '' && $item['nroDoc'] !== '0'): ?>
                          <span class="text-muted"><?= htmlspecialchars($item['tipoDocNombre']) ?></span> <?= htmlspecialchars($item['nroDoc']) ?>
                        <?php else: ?>
                          <span class="text-muted">Cons. Final</span>
                        <?php endif; ?>
                      </td>
                      <td><small><?= htmlspecialchars($item['condIvaNombre']) ?></small></td>
                      <td class="text-right text-nowrap font-weight-bold" style="<?= $colorSigno ?>">
                        <?= ($esNC ? '-' : '') ?>$<?= number_format(abs($item['neto']), 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap" style="<?= $colorSigno ?>">
                        <?= ($esNC ? '-' : '') ?>$<?= number_format(abs($item['iva21']), 2, ',', '.') ?>
                      </td>
                      <td class="text-right text-nowrap text-muted">
                        <?= $item['exento'] != 0 ? (($esNC ? '-' : '') . '$' . number_format(abs($item['exento']), 2, ',', '.')) : '$0,00' ?>
                      </td>
                      <td class="text-right text-nowrap font-weight-bold" style="font-size:13px; <?= $colorSigno ?>">
                        <?= ($esNC ? '-' : '') ?>$<?= number_format(abs($item['total']), 2, ',', '.') ?>
                      </td>
                      <td class="text-center text-nowrap no-print">
                        <a href="factura_arca?idFactura=<?= (int)$item['idFacturaArca'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="Ver comprobante y detalle fiscal">
                          <i class="fas fa-eye"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <tfoot class="thead-light" style="font-size:12px; font-weight:bold; background:#f8fafc; border-top:2px solid #cbd5e1;">
                <tr>
                  <td colspan="7" class="text-right">TOTALES DEL PERÍODO (<?= count($rowsArca) ?> comprobantes):</td>
                  <td class="text-right text-nowrap" style="font-size:13px;">
                    $<?= number_format($totalesArca['neto_gravado'], 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-success" style="font-size:13px;">
                    $<?= number_format($totalesArca['iva_21'], 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-muted">
                    $<?= number_format($totalesArca['exento'], 2, ',', '.') ?>
                  </td>
                  <td class="text-right text-nowrap text-primary" style="font-size:14px;">
                    $<?= number_format($totalesArca['total_facturado'], 2, ',', '.') ?>
                  </td>
                  <td class="no-print"></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </section>
</div>

<?php include('inc/footer.php');
