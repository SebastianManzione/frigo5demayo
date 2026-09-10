<?php
declare(strict_types=1);

$dataFechas = [
  'desde' => $desde . ' 00:00:00',
  'hasta' => $hasta . ' 23:59:59',
];
$whereFecha = 'COALESCE(NULLIF(TRIM(fa.fecha), \'\'), NULLIF(TRIM(fa.fechaEmision), \'\'), fa.fechaEmision) BETWEEN :desde AND :hasta';
$whereFechaSimple = 'COALESCE(NULLIF(TRIM(fecha), \'\'), NULLIF(TRIM(fechaEmision), \'\'), fechaEmision) BETWEEN :desde AND :hasta';
if (!empty($incluirPendientesSiempre)) {
  $whereFecha .= " OR COALESCE(fa.cae, '') = ''";
  $whereFechaSimple .= " OR COALESCE(cae, '') = ''";
}

$sqlListado = "SELECT fa.*,
    v.codVenta,
    v.fechaAlta AS ventaFechaAlta,
    v.origen AS ventaOrigen,
    v.nombre AS ventaNombre,
    v.metodoPago AS ventaMetodoPago,
    v.total AS ventaTotal,
    v.idCliente AS ventaIdCliente,
    c.nombre AS clienteNombre,
    c.razonSocialCliente,
    c.cuitCliente,
    c.nroDocCliente,
    cp.monto AS comprobanteMonto,
    cp.fechaSubida,
    cp.referenciaPago,
    cp.datosMercadoPago,
    cp.observaciones AS comprobanteObs,
    bv.venta_id AS balmanzVentaId,
    bv.vendedor_cierre,
    bv.nombre_cajero_cobro,
    bv.modo_venta,
    bv.created_at AS balmanzCreatedAt,
    bv.cobrado_at,
    bv.nombre_cliente AS balmanzNombreCliente,
    tf.nombre AS tipoFacturaNombre
  FROM facturas_arca fa
  LEFT JOIN ventas v ON v.idVenta = fa.idVenta
  LEFT JOIN balmanz_ventas bv ON bv.venta_id COLLATE utf8mb4_unicode_ci = v.codVenta COLLATE utf8mb4_unicode_ci
  LEFT JOIN clientes c ON c.idCliente = COALESCE(NULLIF(v.idCliente, 0), NULLIF(bv.id_cliente, 0))
  LEFT JOIN comprobantes_pago cp ON cp.idComprobante = fa.idComprobante
  LEFT JOIN tipos_factura tf ON tf.idTipoFactura = fa.idTipoFactura
  WHERE ($whereFecha)
  ORDER BY COALESCE(NULLIF(TRIM(fa.fecha), ''), NULLIF(TRIM(fa.fechaEmision), ''), fa.fechaEmision) DESC, fa.idFacturaArca DESC";

try {
  $facturas = consultar($dataFechas, $sqlListado);
} catch (Throwable $e) {
  $facturas = consultar(
    $dataFechas,
    "SELECT * FROM facturas_arca WHERE ($whereFechaSimple) ORDER BY idFacturaArca DESC"
  );
}
if (!is_array($facturas)) {
  $facturas = [];
}

$facturasFiltradas = [];
foreach ($facturas as $fa) {
  $tipoId = (int)($fa['idTipoFactura'] ?? 0);
  $esPend = arca_es_pendiente_cae($fa);
  $esNC = in_array($tipoId, [3, 8, 13], true);
  $origen = arca_resolver_origen_listado($fa);

  if ($filtroEstado === 'pendiente' && !$esPend) {
    continue;
  }
  if ($filtroEstado === 'facturada' && ($esPend || $esNC)) {
    continue;
  }
  if ($filtroEstado === 'nc' && !$esNC) {
    continue;
  }
  if ($filtroOrigen !== '' && $origen['key'] !== $filtroOrigen) {
    continue;
  }
  if ($filtroQ !== '') {
    $blob = strtolower(implode(' ', [
      (string)($fa['idFacturaArca'] ?? ''),
      (string)($fa['codVenta'] ?? ''),
      (string)($fa['cae'] ?? ''),
      (string)($fa['idComprobanteAfip'] ?? ''),
      arca_nombre_cliente_listado($fa),
      arca_parsear_metodo_pago_listado($fa),
      arca_doc_cliente_listado($fa),
    ]));
    if (!str_contains($blob, strtolower($filtroQ))) {
      continue;
    }
  }

  $fa['_origen'] = $origen;
  $fa['_esPendiente'] = $esPend;
  $fa['_esNC'] = $esNC;
  $fa['_esND'] = in_array($tipoId, [2, 7, 12], true);
  $facturasFiltradas[] = $fa;
}
$facturas = $facturasFiltradas;

$ncPorRef = [];
$idsFa = array_values(array_filter(array_map(static fn($r) => (int)($r['idFacturaArca'] ?? 0), $facturas)));
if (!empty($idsFa)) {
  $in = implode(',', $idsFa);
  try {
    $ncs = consultarNodata("SELECT idFacturaReferencia, idFacturaArca FROM facturas_arca WHERE idFacturaReferencia IN ($in) AND idTipoFactura IN (3, 8, 13) AND cae != ''");
    foreach ($ncs as $nc) {
      $ncPorRef[(int)$nc['idFacturaReferencia']] = (int)$nc['idFacturaArca'];
    }
  } catch (Throwable $e) {
    // columna puede no existir
  }
}

$qsBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'origen' => $filtroOrigen,
  'q' => $filtroQ,
];
if (!empty($incluirPendientesSiempre)) {
  $qsBase['incluir_pendientes'] = '1';
}
$linkEstado = static function (string $estado) use ($qsBase): string {
  $qs = $qsBase;
  $qs['estado'] = $estado;
  return 'facturas_arca?' . http_build_query(array_filter($qs, static fn($v) => $v !== '' && $v !== null));
};

$nPendientes = 0;
$sumPendientes = 0.0;
$nFacturadas = 0;
$sumFacturadas = 0.0;
$nNC = 0;
$sumNC = 0.0;
$totalVentas = 0.0;

foreach ($facturas as &$faRef) {
  $totalFila = arca_monto_desde_factura($faRef);
  if ($totalFila <= 0) {
    $totalFila = round((float)($faRef['comprobanteMonto'] ?? 0), 2);
  }
  $faRef['_total'] = $totalFila;
  $totalVentas += $totalFila;
  if (!empty($faRef['_esNC'])) {
    $nNC++;
    $sumNC += $totalFila;
  } elseif (!empty($faRef['_esPendiente'])) {
    $nPendientes++;
    $sumPendientes += $totalFila;
  } else {
    $nFacturadas++;
    $sumFacturadas += $totalFila;
  }
}
unset($faRef);

$hayFiltrosExtra = ($filtroEstado !== 'todos' || $filtroOrigen !== '' || $filtroQ !== '');
?>
<style>
  .arca-table td { vertical-align: middle; }
  .arca-table .arca-meta { color:#6c757d; font-size:12px; display:block; }
  .arca-table .arca-cliente { font-weight:600; }
  .arca-qr { width:44px; height:44px; object-fit:contain; border:1px solid #dee2e6; border-radius:4px; background:#fff; padding:2px; }
  .small-box h3 { font-size: 1.6rem; }
</style>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-file-invoice-dollar text-primary mr-2"></i>Facturas ARCA</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="ventas">Ventas</a></li>
              <li class="breadcrumb-item active">Facturas ARCA</li>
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
                <a class="nav-link active font-weight-bold" href="facturas_arca">
                  <i class="fas fa-file-invoice mr-1"></i> Facturas ARCA
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="iva_ventas">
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

        <div class="row">
          <div class="col-lg-3 col-6">
            <a href="<?= arca_h($linkEstado('pendiente')) ?>" class="text-decoration-none">
              <div class="small-box bg-danger mb-3">
                <div class="inner">
                  <h3><?= (int)$nPendientes ?></h3>
                  <p>Pendientes<br><small>$<?= number_format($sumPendientes, 2, ',', '.') ?></small></p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
              </div>
            </a>
          </div>
          <div class="col-lg-3 col-6">
            <a href="<?= arca_h($linkEstado('facturada')) ?>" class="text-decoration-none">
              <div class="small-box bg-success mb-3">
                <div class="inner">
                  <h3><?= (int)$nFacturadas ?></h3>
                  <p>Con CAE<br><small>$<?= number_format($sumFacturadas, 2, ',', '.') ?></small></p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
              </div>
            </a>
          </div>
          <div class="col-lg-3 col-6">
            <a href="<?= arca_h($linkEstado('nc')) ?>" class="text-decoration-none">
              <div class="small-box bg-warning mb-3">
                <div class="inner">
                  <h3><?= (int)$nNC ?></h3>
                  <p>Notas de crédito<br><small>$<?= number_format($sumNC, 2, ',', '.') ?></small></p>
                </div>
                <div class="icon"><i class="fas fa-undo"></i></div>
              </div>
            </a>
          </div>
          <div class="col-lg-3 col-6">
            <a href="<?= arca_h($linkEstado('todos')) ?>" class="text-decoration-none">
              <div class="small-box bg-info mb-3">
                <div class="inner">
                  <h3><?= count($facturas) ?></h3>
                  <p>Total del período<br><small>$<?= number_format($totalVentas, 2, ',', '.') ?></small></p>
                </div>
                <div class="icon"><i class="fas fa-list"></i></div>
              </div>
            </a>
          </div>
        </div>

        <div class="card card-outline card-primary<?= $hayFiltrosExtra ? '' : ' collapsed-card' ?>">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i>Filtros</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas <?= $hayFiltrosExtra ? 'fa-minus' : 'fa-plus' ?>"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <form method="get" id="formFiltrosArca">
              <div class="row align-items-end">
                <div class="col-md-2 col-sm-6">
                  <div class="form-group mb-2">
                    <label class="mb-1"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Desde</label>
                    <input type="date" name="desde" class="form-control form-control-sm" value="<?= arca_h($desde) ?>">
                  </div>
                </div>
                <div class="col-md-2 col-sm-6">
                  <div class="form-group mb-2">
                    <label class="mb-1"><i class="fas fa-calendar-alt mr-1 text-muted"></i>Hasta</label>
                    <input type="date" name="hasta" class="form-control form-control-sm" value="<?= arca_h($hasta) ?>">
                  </div>
                </div>
                <div class="col-md-2 col-sm-6">
                  <div class="form-group mb-2">
                    <label class="mb-1"><i class="fas fa-info-circle mr-1 text-muted"></i>Estado</label>
                    <select name="estado" class="form-control form-control-sm">
                      <option value="todos"<?= $filtroEstado === 'todos' ? ' selected' : '' ?>>Todos</option>
                      <option value="pendiente"<?= $filtroEstado === 'pendiente' ? ' selected' : '' ?>>Pendientes</option>
                      <option value="facturada"<?= $filtroEstado === 'facturada' ? ' selected' : '' ?>>Con CAE</option>
                      <option value="nc"<?= $filtroEstado === 'nc' ? ' selected' : '' ?>>Notas de crédito</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-2 col-sm-6">
                  <div class="form-group mb-2">
                    <label class="mb-1"><i class="fas fa-tag mr-1 text-muted"></i>Origen</label>
                    <select name="origen" class="form-control form-control-sm">
                      <option value="">Todos</option>
                      <option value="caja"<?= $filtroOrigen === 'caja' ? ' selected' : '' ?>>Caja</option>
                      <option value="venta_directa"<?= $filtroOrigen === 'venta_directa' ? ' selected' : '' ?>>Venta directa</option>
                      <option value="pedido"<?= $filtroOrigen === 'pedido' ? ' selected' : '' ?>>Pedido</option>
                      <option value="cobro_cta_cte"<?= $filtroOrigen === 'cobro_cta_cte' ? ' selected' : '' ?>>Cobro cta. cte.</option>
                      <option value="chofer"<?= $filtroOrigen === 'chofer' ? ' selected' : '' ?>>Reparto / chofer</option>
                      <option value="web"<?= $filtroOrigen === 'web' ? ' selected' : '' ?>>Web</option>
                      <option value="importada"<?= $filtroOrigen === 'importada' ? ' selected' : '' ?>>Importada AFIP</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-3 col-sm-6">
                  <div class="form-group mb-2">
                    <label class="mb-1"><i class="fas fa-search mr-1 text-muted"></i>Buscar</label>
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cliente, venta, CAE..." value="<?= arca_h($filtroQ) ?>">
                  </div>
                </div>
                <div class="col-md-auto mb-2">
                  <button type="submit" class="btn btn-primary btn-sm mr-1"><i class="fas fa-search mr-1"></i>Buscar</button>
                  <a href="facturas_arca" class="btn btn-secondary btn-sm"><i class="fas fa-times mr-1"></i>Limpiar</a>
                </div>
                <div class="col-12">
                  <div class="form-check mb-1">
                    <input type="checkbox" class="form-check-input" name="incluir_pendientes" id="incluirPendientes" value="1"<?= !empty($incluirPendientesSiempre) ? ' checked' : '' ?>>
                    <label class="form-check-label" for="incluirPendientes">Incluir pendientes de cualquier fecha</label>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              Listado de facturas ARCA
              <span class="badge badge-secondary ml-2"><?= count($facturas) ?> resultado<?= count($facturas) !== 1 ? 's' : '' ?></span>
              <small class="text-muted ml-2"><?= date('d/m/Y', strtotime($desde)) ?> – <?= date('d/m/Y', strtotime($hasta)) ?></small>
            </h3>
            <div class="card-tools">
              <a class="btn btn-xs btn-danger no-print" href="#" onclick="exportPrintable('.printable'); return false;">
                <i class="fas fa-file-pdf"></i> Exportar PDF
              </a>
            </div>
          </div>
          <div class="card-body table-responsive printable p-0 p-sm-3">
            <table id="example3" class="table table-sm table-hover table-striped arca-table">
              <thead class="thead-dark">
                <tr>
                  <th>Estado</th>
                  <th>Tipo</th>
                  <th>Cliente</th>
                  <th>Origen / venta</th>
                  <th>Método</th>
                  <th>Ingresó</th>
                  <th>N° AFIP / CAE</th>
                  <th class="text-right">Total</th>
                  <th class="no-print">Acción</th>
                  <th class="no-print">QR</th>
                </tr>
              </thead>
              <tbody>
<?php
foreach ($facturas as $value) {
  $idFacturaArca = (int)$value['idFacturaArca'];
  $origen = $value['_origen'];
  $esPendiente = !empty($value['_esPendiente']);
  $esNC = !empty($value['_esNC']);
  $esND = !empty($value['_esND']);
  $totalFila = (float)$value['_total'];
  $tipoNombre = trim((string)($value['tipoFacturaNombre'] ?? ''));
  if ($tipoNombre === '') {
    $tipoNombre = arca_nombre_tipo_factura((int)($value['idTipoFactura'] ?? 0));
    if ($esPendiente && (int)($value['idTipoFactura'] ?? 0) <= 0) {
      $tipoNombre = 'Pendiente';
    }
  }

  if ($esPendiente) {
    $claseTr = 'table-danger';
    $badgeEstado = '<span class="badge badge-danger"><i class="fas fa-clock mr-1"></i>Pendiente</span>';
  } elseif ($esNC) {
    $claseTr = 'table-warning';
    $badgeEstado = '<span class="badge badge-warning"><i class="fas fa-undo mr-1"></i>NC</span>';
  } elseif ($esND) {
    $claseTr = 'table-secondary';
    $badgeEstado = '<span class="badge badge-dark"><i class="fas fa-plus-circle mr-1"></i>ND</span>';
  } else {
    $claseTr = 'table-success';
    $badgeEstado = '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>Con CAE</span>';
  }

  $claseTipoFactura = 'badge badge-primary';
  $iconoTipo = '<i class="fas fa-file-invoice mr-1"></i>';
  if ($esNC) {
    $claseTipoFactura = 'badge badge-warning';
    $iconoTipo = '<i class="fas fa-undo mr-1"></i>';
  } elseif ($esND) {
    $claseTipoFactura = 'badge badge-danger';
    $iconoTipo = '<i class="fas fa-plus-circle mr-1"></i>';
  } elseif ($esPendiente) {
    $claseTipoFactura = 'badge badge-secondary';
    $iconoTipo = '<i class="fas fa-hourglass-half mr-1"></i>';
  }

  $clienteNom = arca_nombre_cliente_listado($value);
  $clienteDoc = arca_doc_cliente_listado($value);
  $metodo = arca_parsear_metodo_pago_listado($value);
  $codVenta = trim((string)($value['codVenta'] ?? ($value['balmanzVentaId'] ?? '')));
  $idVenta = (int)($value['idVenta'] ?? 0);
  $quien = trim((string)($value['nombre_cajero_cobro'] ?? ''));
  if ($quien === '') {
    $quien = trim((string)($value['vendedor_cierre'] ?? ($value['ventaNombre'] ?? '')));
  }

  $fechaIngresoRaw = (string)($value['fechaEmision'] ?? ($value['fecha'] ?? ''));
  $fechaCobroRaw = (string)($value['cobrado_at'] ?? ($value['fechaSubida'] ?? ''));
  $fechaVentaRaw = (string)($value['ventaFechaAlta'] ?? ($value['balmanzCreatedAt'] ?? ''));
  $fechaIngreso = arca_fmt_fecha($fechaIngresoRaw);
  $fechaCobro = arca_fmt_fecha($fechaCobroRaw);
  $fechaVenta = arca_fmt_fecha($fechaVentaRaw);
  $ordenFecha = strtotime($fechaIngresoRaw ?: ($fechaCobroRaw ?: $fechaVentaRaw)) ?: 0;

  $pto = (int)($value['PtoVta'] ?? ($value['ptoVenta'] ?? 0));
  $nroAfip = (int)($value['idComprobanteAfip'] ?? 0);
  $nroAfipTxt = $nroAfip > 0 ? sprintf('%04d-%08d', $pto, $nroAfip) : '';
  $cae = trim((string)($value['cae'] ?? ''));
  $vtoCae = arca_fmt_fecha((string)($value['caeFchVto'] ?? ($value['vtoCae'] ?? '')), 'd/m/Y');

  $afipUrl = '';
  $base64 = '';
  if (!empty($value['qrData'])) {
    $payload = json_decode((string)$value['qrData'], true);
    if (is_array($payload)) {
      $b64 = rtrim(strtr(base64_encode(json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
      $afipUrl = 'https://www.afip.gob.ar/fe/qr/?p=' . $b64;
      $pngBinary = qr_png_binary($afipUrl, 3);
      $base64 = base64_encode($pngBinary);
    }
  }

  $linkVer = 'factura_arca?idFactura=' . $idFacturaArca;
  $linkProcesar = 'facturas_arca.php?idFactura=' . $idFacturaArca;
  $esFactura = in_array((int)($value['idTipoFactura'] ?? 0), [1, 6, 11], true);
  $btnNC = '';
  if ($esFactura && !$esPendiente) {
    if (empty($ncPorRef[$idFacturaArca])) {
      $btnNC = '<button class="btn btn-sm btn-warning ml-1" onclick="confirmarNC(' . $idFacturaArca . ')" title="Generar Nota de Crédito"><i class="fas fa-undo"></i> NC</button>';
    } else {
      $idNC = $ncPorRef[$idFacturaArca];
      $btnNC = '<a href="factura_arca?idFactura=' . $idNC . '" class="btn btn-sm btn-secondary ml-1" title="Ver Nota de Crédito #' . $idNC . '"><i class="fas fa-check-circle"></i> NC #' . $idNC . '</a>';
    }
  }

  $lineaLink = !$esPendiente
    ? '<a class="btn btn-sm btn-info" href="' . $linkVer . '">' . getIcono('ojo') . ' Ver</a> ' . $btnNC
    : '<a class="btn btn-sm btn-primary" href="' . $linkProcesar . '">Procesar</a>';
  if ($idVenta > 0) {
    $lineaLink .= ' <a class="btn btn-sm btn-outline-secondary" href="venta?idVenta=' . $idVenta . '" title="Ver venta"><i class="fas fa-shopping-cart"></i></a>';
  }
?>
                <tr class="<?= $claseTr ?>">
                  <td><?= $badgeEstado ?><span class="arca-meta">#<?= $idFacturaArca ?></span></td>
                  <td><span class="<?= $claseTipoFactura ?>"><?= $iconoTipo ?><?= arca_h($tipoNombre) ?></span></td>
                  <td>
                    <span class="arca-cliente"><?= arca_h($clienteNom) ?></span>
                    <?php if ($clienteDoc !== ''): ?>
                      <span class="arca-meta"><?= arca_h($clienteDoc) ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="badge <?= $origen['badge'] ?>"><i class="fas <?= $origen['icon'] ?> mr-1"></i><?= arca_h($origen['label']) ?></span>
                    <?php if ($codVenta !== ''): ?>
                      <span class="arca-meta"><?= arca_h($codVenta) ?></span>
                    <?php elseif ($idVenta > 0): ?>
                      <span class="arca-meta">Venta #<?= $idVenta ?></span>
                    <?php endif; ?>
                    <?php if ($quien !== ''): ?>
                      <span class="arca-meta"><i class="fas fa-user mr-1"></i><?= arca_h($quien) ?></span>
                    <?php endif; ?>
                  </td>
                  <td><?= $metodo !== '' ? arca_h($metodo) : '<span class="text-muted">—</span>' ?></td>
                  <td data-order="<?= (int)$ordenFecha ?>">
                    <?= $fechaIngreso !== '' ? arca_h($fechaIngreso) : '<span class="text-muted">—</span>' ?>
                    <?php if ($fechaVenta !== '' && $fechaVenta !== $fechaIngreso): ?>
                      <span class="arca-meta">Venta <?= arca_h($fechaVenta) ?></span>
                    <?php endif; ?>
                    <?php if ($fechaCobro !== '' && $fechaCobro !== $fechaIngreso && $fechaCobro !== $fechaVenta): ?>
                      <span class="arca-meta">Cobro <?= arca_h($fechaCobro) ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($nroAfipTxt !== ''): ?>
                      <strong><?= arca_h($nroAfipTxt) ?></strong>
                    <?php else: ?>
                      <span class="text-muted">Sin nro. AFIP</span>
                    <?php endif; ?>
                    <?php if ($cae !== ''): ?>
                      <span class="arca-meta">CAE <?= arca_h($cae) ?><?= $vtoCae !== '' ? ' · vto ' . arca_h($vtoCae) : '' ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-right font-weight-bold">$<?= number_format($totalFila, 2, ',', '.') ?></td>
                  <td class="text-nowrap no-print"><?= $lineaLink ?></td>
                  <td class="no-print">
                    <?php if ($afipUrl !== '' && $base64 !== ''): ?>
                      <a href="<?= arca_h($afipUrl) ?>" target="_blank" rel="noopener" title="Verificar en AFIP">
                        <img class="arca-qr" src="data:image/png;base64,<?= $base64 ?>" alt="QR AFIP">
                      </a>
                    <?php endif; ?>
                  </td>
                </tr>
<?php } ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="7" class="text-right">Total <?= count($facturas) ?> comprobante<?= count($facturas) !== 1 ? 's' : '' ?>:</th>
                  <th class="text-right">$<?= number_format($totalVentas, 2, ',', '.') ?></th>
                  <th colspan="2"></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

      </div>
    </section>
  </div>
<?php include __DIR__ . '/footer.php'; ?>

<script>
function exportPrintable() {
  window.print();
}

$(document).ready(function() {
  var hayFiltros = <?= $hayFiltrosExtra ? 'true' : 'false' ?>;
  if (hayFiltros) {
    var $card = $('#formFiltrosArca').closest('.card');
    $card.removeClass('collapsed-card');
    $card.find('[data-card-widget="collapse"] i').removeClass('fa-plus').addClass('fa-minus');
    $card.find('.card-body').show();
  }

  $('#example3').DataTable({
    stateSave: false,
    pageLength: 50,
    order: [[5, 'desc']],
    columnDefs: [
      { orderable: false, targets: [8, 9] }
    ]
  });
});

function confirmarNC(idFactura){
  Swal.fire({
    title: '¿Generar Nota de Crédito?',
    text: "Se generará una NC en AFIP para anular esta factura. Esta acción no se puede deshacer.",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'Sí, generar NC',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = 'facturas_arca.php';

      var input1 = document.createElement('input');
      input1.type = 'hidden';
      input1.name = 'generar_nc';
      input1.value = '1';
      form.appendChild(input1);

      var input2 = document.createElement('input');
      input2.type = 'hidden';
      input2.name = 'idFacturaOriginal';
      input2.value = idFactura;
      form.appendChild(input2);

      document.body.appendChild(form);
      form.submit();
    }
  });
}
</script>
