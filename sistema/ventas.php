<?php
include('includes.php');
require __DIR__ . "/clases/conexion.php";

// ── Filtros con valores por defecto ──────────────────────────
$filtro_periodo  = isset($_GET['periodo'])         ? trim($_GET['periodo'])        : '';
$desde           = isset($_GET['desde'])           && $_GET['desde'] !== ''        ? $_GET['desde']          : date('Y-m-01');
$hasta           = isset($_GET['hasta'])           && $_GET['hasta'] !== ''        ? $_GET['hasta']          : date('Y-m-d');
$filtro_ticket   = isset($_GET['filtro_ticket'])   ? trim($_GET['filtro_ticket'])  : '';
$filtro_cliente  = isset($_GET['filtro_cliente'])  ? trim($_GET['filtro_cliente']) : '';
$filtro_origen   = isset($_GET['filtro_origen'])   ? trim($_GET['filtro_origen'])  : '';
$filtro_estado   = isset($_GET['filtro_estado'])   && $_GET['filtro_estado'] !== '' ? (int)$_GET['filtro_estado'] : '';
$filtro_metodo   = isset($_GET['filtro_metodo'])   ? trim($_GET['filtro_metodo'])  : '';

// Atajos rápidos de periodos
$hoy = date('Y-m-d');
if ($filtro_periodo === 'hoy') {
    $desde = $hoy;
    $hasta = $hoy;
} elseif ($filtro_periodo === 'ayer') {
    $ayer = date('Y-m-d', strtotime('-1 day'));
    $desde = $ayer;
    $hasta = $ayer;
} elseif ($filtro_periodo === '7dias') {
    $desde = date('Y-m-d', strtotime('-7 days'));
    $hasta = $hoy;
} elseif ($filtro_periodo === 'mes') {
    $desde = date('Y-m-01');
    $hasta = $hoy;
} elseif ($filtro_periodo === 'mes_anterior') {
    $desde = date('Y-m-01', strtotime('first day of last month'));
    $hasta = date('Y-m-t', strtotime('last day of last month'));
}

// ── Construcción de la consulta SQL ────────────────────────────
$where  = ['DATE(v.fechaAlta) BETWEEN :desde AND :hasta'];
$params = [':desde' => $desde, ':hasta' => $hasta];

if ($filtro_cliente !== '') {
    $where[]            = 'v.nombre LIKE :cliente';
    $params[':cliente'] = '%' . $filtro_cliente . '%';
}
if ($filtro_origen === 'web' || $filtro_origen === 'reparto') {
    $where[]            = 'v.origen = :origen';
    $params[':origen']  = $filtro_origen;
} elseif ($filtro_origen === 'caja' || $filtro_origen === 'vendedor') {
    $where[]            = "v.origen = 'vendedor'";
}
if ($filtro_estado !== '') {
    $where[]            = 'v.idEstadoVenta = :estado';
    $params[':estado']  = $filtro_estado;
}
if ($filtro_metodo !== '') {
    $where[]            = 'v.metodoPago LIKE :metodo';
    $params[':metodo']  = '%' . $filtro_metodo . '%';
}
if ($filtro_ticket !== '') {
    $ticketNum = (int)$filtro_ticket;
    if ($ticketNum > 0) {
        $where[] = '(v.idVenta = :tkNum OR v.codVenta LIKE :tkStr OR EXISTS (SELECT 1 FROM balmanz_ventas bv_sub WHERE bv_sub.id = :tkNum AND bv_sub.venta_id = v.codVenta))';
        $params[':tkNum'] = $ticketNum;
        $params[':tkStr'] = '%' . $filtro_ticket . '%';
    } else {
        $where[] = 'v.codVenta LIKE :tkStr';
        $params[':tkStr'] = '%' . $filtro_ticket . '%';
    }
}

$sql = "SELECT v.*,
               COALESCE(u.nombre, '-') AS nombre_vendedor,
               COALESCE(u.txtCondicionIva2, 'Consumidor Final') AS condicion_iva,
               COALESCE(ev.nombre_estado, '') AS nombre_estado_venta
        FROM ventas v
        LEFT JOIN usuario u ON u.idUsuario = v.idUsuario
        LEFT JOIN estados_venta ev ON ev.idEstadoVenta = v.idEstadoVenta
        WHERE " . implode(' AND ', $where) . "
        ORDER BY v.idVenta DESC";

$stmt   = $pdo->prepare($sql);
$stmt->execute($params);
$ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metadatos de Balmanz (incluyendo numero_venta para el N° de Ticket y vendedores)
$codigosVenta        = array_values(array_filter(array_map(fn($v) => trim((string)($v['codVenta'] ?? '')), $ventas)));
$balmanzMetaPorCodigo = getBalmanzVentasMetaByCodigos($codigosVenta);
$vendedoresMapa       = obtenerMapaVendedoresBalmanz($pdo);

if ($filtro_origen === 'pedido' || $filtro_origen === 'caja' || $filtro_origen === 'vendedor') {
    $soloPedido = ($filtro_origen === 'pedido');
    $ventas = array_values(array_filter($ventas, static function ($row) use ($balmanzMetaPorCodigo, $soloPedido) {
        $cod = trim((string)($row['codVenta'] ?? ''));
        $meta = $balmanzMetaPorCodigo[$cod] ?? ventaBalmanzMetaVacia($cod);
        $esPedido = ventaEsPedidoPrep($meta, $cod);
        return $soloPedido ? $esPedido : !$esPedido;
    }));
}

// ── Métodos de pago disponibles ────────────────────────────────
$stmtMetodos = $pdo->query("SELECT DISTINCT metodoPago FROM ventas WHERE metodoPago IS NOT NULL AND metodoPago != '' ORDER BY metodoPago");
$metodosDisponibles = $stmtMetodos->fetchAll(PDO::FETCH_COLUMN);

// ── Totales y KPIs ─────────────────────────────────────────────
$totalVentas    = 0.0;
$cantidadVentas = count($ventas);
$clientesUnicos = [];
$totalEfectivo  = 0.0;
$totalCtaCte    = 0.0;
$totalDigital   = 0.0;

foreach ($ventas as $v) {
    $monto = (float)($v['total'] ?? 0);
    $totalVentas += $monto;
    if (!empty($v['nombre'])) {
        $clientesUnicos[$v['nombre']] = true;
    }
    $mp = strtolower((string)($v['metodoPago'] ?? ''));
    if (strpos($mp, 'efectivo') !== false) {
        $totalEfectivo += $monto;
    } elseif (strpos($mp, 'corriente') !== false || strpos($mp, 'cta') !== false) {
        $totalCtaCte += $monto;
    } else {
        $totalDigital += $monto;
    }
}
$ticketPromedio = $cantidadVentas > 0 ? ($totalVentas / $cantidadVentas) : 0.0;
$cantClientesUnicos = count($clientesUnicos);
?>

<style>
  .ticket-number-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: 0.82rem;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.2px;
  }
  .table-ventas {
    font-size: 0.84rem;
    width: 100% !important;
  }
  .table-ventas thead th {
    vertical-align: middle;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    padding: 6px 6px;
    white-space: nowrap;
  }
  .table-ventas tbody td {
    vertical-align: middle;
    padding: 5px 6px;
    line-height: 1.25;
  }
  .table-ventas tfoot td {
    padding: 6px 8px;
  }
  .btn-quick-period {
    font-size: 0.78rem;
    font-weight: 600;
    padding: 3px 8px;
  }
  .venta-cancelada {
    opacity: 0.65;
    background-color: #fff5f5 !important;
  }
  .text-truncate-client {
    max-width: 175px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
  }
  .text-truncate-user {
    max-width: 120px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: inline-block;
    vertical-align: middle;
  }
  .btn-action-compact {
    padding: 3px 7px;
    font-size: 0.8rem;
  }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2 align-items-center">
        <div class="col-sm-6">
          <h1 class="m-0 text-dark font-weight-bold">
            <i class="fas fa-shopping-cart text-primary mr-2"></i>Gestión de Ventas y Tickets
          </h1>
          <small class="text-muted">Consulta rápida de tickets emitidos, pedidos, cobros y comprobantes.</small>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Ventas</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- Tarjetas KPI / Métricas Rápidas -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-success shadow-sm">
            <div class="inner">
              <h3>$ <?= number_format($totalVentas, 2, ',', '.') ?></h3>
              <p>Total Facturado en Periodo</p>
            </div>
            <div class="icon">
              <i class="fas fa-dollar-sign"></i>
            </div>
            <span class="small-box-footer text-white-50">Efectivo: $ <?= number_format($totalEfectivo, 0, ',', '.') ?> | Cta Cte: $ <?= number_format($totalCtaCte, 0, ',', '.') ?></span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-primary shadow-sm">
            <div class="inner">
              <h3><?= $cantidadVentas ?></h3>
              <p>Tickets / Ventas Totales</p>
            </div>
            <div class="icon">
              <i class="fas fa-receipt"></i>
            </div>
            <span class="small-box-footer text-white-50"><?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-info shadow-sm">
            <div class="inner">
              <h3>$ <?= number_format($ticketPromedio, 2, ',', '.') ?></h3>
              <p>Ticket Promedio</p>
            </div>
            <div class="icon">
              <i class="fas fa-chart-line"></i>
            </div>
            <span class="small-box-footer text-white-50">Promedio por operación</span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-warning shadow-sm">
            <div class="inner">
              <h3><?= $cantClientesUnicos ?></h3>
              <p>Clientes Atendidos</p>
            </div>
            <div class="icon">
              <i class="fas fa-users"></i>
            </div>
            <span class="small-box-footer text-dark-50">Operaciones con cliente identificado</span>
          </div>
        </div>
      </div>

      <!-- Card de Filtros Avanzados -->
      <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
          <h3 class="card-title font-weight-bold text-primary mb-0">
            <i class="fas fa-filter mr-1"></i>Filtros y Búsqueda de Tickets
          </h3>
          <div class="d-flex align-items-center">
            <!-- Atajos rápidos de periodos -->
            <div class="btn-group mr-2 d-none d-md-inline-flex">
              <a href="ventas?periodo=hoy" class="btn btn-outline-secondary btn-xs btn-quick-period <?= $filtro_periodo === 'hoy' ? 'active font-weight-bold' : '' ?>">Hoy</a>
              <a href="ventas?periodo=ayer" class="btn btn-outline-secondary btn-xs btn-quick-period <?= $filtro_periodo === 'ayer' ? 'active font-weight-bold' : '' ?>">Ayer</a>
              <a href="ventas?periodo=7dias" class="btn btn-outline-secondary btn-xs btn-quick-period <?= $filtro_periodo === '7dias' ? 'active font-weight-bold' : '' ?>">7 días</a>
              <a href="ventas?periodo=mes" class="btn btn-outline-secondary btn-xs btn-quick-period <?= ($filtro_periodo === 'mes' || empty($filtro_periodo)) ? 'active font-weight-bold' : '' ?>">Este Mes</a>
            </div>
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
        </div>

        <div class="card-body py-3">
          <form method="GET" id="formFiltros">
            <div class="row align-items-end">
              <!-- N° Ticket o Código -->
              <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold text-dark mb-1">
                  <i class="fas fa-receipt text-primary mr-1"></i>N° Ticket / Venta / Código:
                </label>
                <div class="input-group input-group-sm">
                  <input type="text" name="filtro_ticket" class="form-control" placeholder="Ej: 173, PED-..., 155" value="<?= htmlspecialchars($filtro_ticket) ?>">
                  <div class="input-group-append">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                  </div>
                </div>
              </div>

              <!-- Desde -->
              <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="far fa-calendar-alt text-muted mr-1"></i>Fecha Desde:</label>
                <input type="date" name="desde" class="form-control form-control-sm" value="<?= htmlspecialchars($desde) ?>">
              </div>

              <!-- Hasta -->
              <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="far fa-calendar-alt text-muted mr-1"></i>Fecha Hasta:</label>
                <input type="date" name="hasta" class="form-control form-control-sm" value="<?= htmlspecialchars($hasta) ?>">
              </div>

              <!-- Cliente -->
              <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="fas fa-user text-muted mr-1"></i>Cliente / Razón Social:</label>
                <input type="text" name="filtro_cliente" class="form-control form-control-sm" placeholder="Buscar por nombre de cliente..." value="<?= htmlspecialchars($filtro_cliente) ?>">
              </div>

              <!-- Origen -->
              <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="fas fa-tag text-muted mr-1"></i>Canal / Origen:</label>
                <select name="filtro_origen" class="form-control form-control-sm">
                  <option value="">Todos los canales</option>
                  <option value="caja" <?= ($filtro_origen === 'caja' || $filtro_origen === 'vendedor') ? 'selected' : '' ?>>Caja / Mostrador</option>
                  <option value="pedido" <?= $filtro_origen === 'pedido' ? 'selected' : '' ?>>Pedido Preparación</option>
                  <option value="reparto" <?= $filtro_origen === 'reparto' ? 'selected' : '' ?>>Reparto</option>
                  <option value="web" <?= $filtro_origen === 'web' ? 'selected' : '' ?>>Tienda Web</option>
                </select>
              </div>

              <!-- Método de Pago -->
              <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="fas fa-credit-card text-muted mr-1"></i>Método de Pago:</label>
                <select name="filtro_metodo" class="form-control form-control-sm">
                  <option value="">Todos los métodos</option>
                  <?php foreach ($metodosDisponibles as $m): ?>
                    <option value="<?= htmlspecialchars($m) ?>" <?= $filtro_metodo === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Estado -->
              <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold mb-1"><i class="fas fa-info-circle text-muted mr-1"></i>Estado:</label>
                <select name="filtro_estado" class="form-control form-control-sm">
                  <option value="">Todos los estados</option>
                  <option value="2" <?= $filtro_estado === 2 ? 'selected' : '' ?>>Entregado / Cobrado</option>
                  <option value="1" <?= $filtro_estado === 1 ? 'selected' : '' ?>>En camino</option>
                  <option value="0" <?= $filtro_estado === 0 ? 'selected' : '' ?>>Recibido</option>
                  <option value="3" <?= $filtro_estado === 3 ? 'selected' : '' ?>>Cargado</option>
                  <option value="4" <?= $filtro_estado === 4 ? 'selected' : '' ?>>Cancelado</option>
                </select>
              </div>

              <!-- Botones de Acción -->
              <div class="col-lg-7 col-md-12 mb-2 d-flex justify-content-end align-items-center">
                <button type="submit" class="btn btn-primary btn-sm font-weight-bold mr-2 shadow-sm">
                  <i class="fas fa-search mr-1"></i>Buscar Ventas
                </button>
                <a href="ventas" class="btn btn-outline-secondary btn-sm mr-2">
                  <i class="fas fa-times mr-1"></i>Limpiar Filtros
                </a>
                <a href="venta_alta" class="btn btn-success btn-sm shadow-sm">
                  <i class="fas fa-plus mr-1"></i>Nueva Venta
                </a>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Ventas -->
      <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
          <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-list-alt mr-2 text-primary"></i>Listado de Ventas (<?= $cantidadVentas ?>)
            <small class="text-muted ml-2 font-weight-normal"><?= date('d/m/Y', strtotime($desde)) ?> – <?= date('d/m/Y', strtotime($hasta)) ?></small>
          </h3>
          <div class="card-tools">
            <span class="badge badge-light border mr-2 font-weight-bold text-success" style="font-size: 0.9rem;">
              Total: $ <?= number_format($totalVentas, 2, ',', '.') ?>
            </span>
          </div>
        </div>

        <div class="card-body p-2">
          <div class="table-responsive">
            <table id="tablaVentasPrincipal" class="table table-sm table-striped table-hover table-bordered table-ventas mb-0">
              <thead class="thead-dark">
                <tr>
                  <th style="min-width: 105px;">Ticket / N°</th>
                  <th style="min-width: 85px;">Fecha</th>
                  <th style="min-width: 130px;">Cliente</th>
                  <th style="min-width: 75px;">Canal</th>
                  <th style="min-width: 110px;">Vendedor/Caja</th>
                  <th style="min-width: 85px;">Método</th>
                  <th class="text-center" style="min-width: 75px;">Estado</th>
                  <th class="text-right" style="min-width: 95px;">Total ($)</th>
                  <th class="text-center" style="min-width: 90px; width: 95px;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ventas as $value):
                    $idVenta            = (int)$value['idVenta'];
                    $total              = (float)($value['total'] ?? 0);
                    $codVenta           = trim((string)($value['codVenta'] ?? ''));
                    $metaBalmanz        = $balmanzMetaPorCodigo[$codVenta] ?? ventaBalmanzMetaVacia($codVenta);
                    $origenVis          = ventaOrigenVisual((string)($value['origen'] ?? ''), $metaBalmanz, $codVenta);
                    
                    // Obtener Nro de Ticket prioritario de Balmanz o idVenta
                    $numeroTicketBalmanz = (int)($metaBalmanz['numero_venta'] ?? 0);
                    $esCancelada = ((int)$value['idEstadoVenta'] === 4);
                    
                    // Resolución inteligente de Vendedor y Cajero
                    $atencion = resolverVendedorCajeroDisplay($value, $metaBalmanz, $vendedoresMapa);
                    $nombreVendedor = $atencion['vendedor'];
                    $nombreCajero   = $atencion['cajero'];

                    // Estado badge
                    $estadoNombre = $value['nombre_estado_venta'] ?: 'Recibido';
                    $badgeEstado = 'badge-primary';
                    switch ((int)$value['idEstadoVenta']) {
                        case 2: $badgeEstado = 'badge-success'; break;
                        case 1: $badgeEstado = 'badge-warning text-dark'; break;
                        case 3: $badgeEstado = 'badge-secondary'; break;
                        case 4: $badgeEstado = 'badge-danger'; break;
                        default: $badgeEstado = 'badge-primary'; break;
                    }

                    // Método de pago badge
                    $mpRaw = trim((string)($value['metodoPago'] ?? ''));
                    $badgeMp = 'badge-light border';
                    if (stripos($mpRaw, 'efectivo') !== false) {
                        $badgeMp = 'badge-success';
                    } elseif (stripos($mpRaw, 'corriente') !== false || stripos($mpRaw, 'cta') !== false) {
                        $badgeMp = 'badge-warning text-dark font-weight-bold';
                    } elseif (stripos($mpRaw, 'dni') !== false || stripos($mpRaw, 'transferencia') !== false) {
                        $badgeMp = 'badge-info';
                    } elseif (stripos($mpRaw, 'tarjeta') !== false) {
                        $badgeMp = 'badge-primary';
                    }
                ?>
                <tr class="<?= $esCancelada ? 'venta-cancelada' : '' ?>">
                  <!-- N° Ticket y Venta -->
                  <td class="align-middle">
                    <?php if ($numeroTicketBalmanz > 0): ?>
                      <div class="mb-1">
                        <span class="badge badge-primary font-weight-bold ticket-number-badge shadow-sm" title="Ticket Balmanz / Caja #<?= $numeroTicketBalmanz ?>">
                          <i class="fas fa-receipt mr-1"></i>Ticket #<?= $numeroTicketBalmanz ?>
                        </span>
                      </div>
                    <?php else: ?>
                      <div class="mb-1">
                        <span class="badge badge-secondary font-weight-bold ticket-number-badge" title="ID Sistema #<?= $idVenta ?>">
                          <i class="fas fa-file-invoice mr-1"></i>Venta #<?= $idVenta ?>
                        </span>
                      </div>
                    <?php endif; ?>

                    <!-- Subtítulo con código y ID de venta -->
                    <div class="small text-muted font-weight-normal text-nowrap">
                      <span class="badge badge-light border mr-1" title="ID Sistema">#<?= $idVenta ?></span>
                      <?php if ($codVenta !== ''): ?>
                        <span class="text-monospace text-truncate d-inline-block" style="max-width: 95px; font-size: 0.78rem; vertical-align: middle;" title="Código: <?= htmlspecialchars($codVenta) ?>">
                          <?= htmlspecialchars($codVenta) ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>

                  <!-- Fecha y Hora -->
                  <td class="align-middle" data-order="<?= strtotime($value['fechaAlta']) ?>">
                    <div class="font-weight-bold text-nowrap">
                      <i class="far fa-calendar-alt text-muted mr-1"></i><?= date('d/m/Y', strtotime($value['fechaAlta'])) ?>
                    </div>
                    <small class="text-muted text-nowrap">
                      <i class="far fa-clock mr-1"></i><?= date('H:i', strtotime($value['fechaAlta'])) ?> hs
                    </small>
                  </td>

                  <!-- Cliente & IVA -->
                  <td class="align-middle">
                    <div class="font-weight-bold text-dark text-truncate-client" title="<?= htmlspecialchars($value['nombre'] ?: 'Consumidor Final') ?>">
                      <?= htmlspecialchars($value['nombre'] ?: 'Consumidor Final') ?>
                    </div>
                    <small class="text-muted text-truncate-client" title="<?= htmlspecialchars($value['condicion_iva'] ?: 'Consumidor Final') ?>">
                      <?= htmlspecialchars($value['condicion_iva'] ?: 'Consumidor Final') ?>
                    </small>
                  </td>

                  <!-- Canal / Origen -->
                  <td class="align-middle">
                    <span class="badge <?= htmlspecialchars($origenVis['badge']) ?> px-2 py-1" style="font-size: 0.78rem;">
                      <i class="fas <?= htmlspecialchars($origenVis['icon']) ?> mr-1"></i><?= htmlspecialchars($origenVis['label']) ?>
                    </span>
                    <?php if ($origenVis['key'] === 'pedido' && !empty($origenVis['ref']) && $origenVis['ref'] !== $codVenta): ?>
                      <div class="small text-muted mt-1 text-truncate" style="max-width: 95px;" title="Pedido: <?= htmlspecialchars($origenVis['ref']) ?>">
                        <i class="fas fa-clipboard-check mr-1"></i><?= htmlspecialchars($origenVis['ref']) ?>
                      </div>
                    <?php endif; ?>
                  </td>

                  <!-- Vendedor / Cajero -->
                  <td class="align-middle">
                    <div class="text-nowrap font-weight-bold text-dark">
                      <i class="fas fa-user-circle text-primary mr-1"></i><span class="text-truncate-user" title="<?= htmlspecialchars($nombreVendedor ?: ($nombreCajero ?: 'Mostrador')) ?>"><?= htmlspecialchars($nombreVendedor ?: ($nombreCajero ?: 'Mostrador')) ?></span>
                    </div>
                    <?php if ($nombreCajero !== '' && strtolower($nombreCajero) !== strtolower($nombreVendedor)): ?>
                      <small class="text-muted d-block text-nowrap">
                        <i class="fas fa-cash-register mr-1"></i><span class="text-truncate-user" title="Caja: <?= htmlspecialchars($nombreCajero) ?>">Caja: <?= htmlspecialchars($nombreCajero) ?></span>
                      </small>
                    <?php endif; ?>
                  </td>

                  <!-- Método de Pago -->
                  <td class="align-middle">
                    <span class="badge <?= $badgeMp ?> px-2 py-1" style="font-size: 0.78rem;">
                      <?= htmlspecialchars($value['metodoPago'] ?: 'Pendiente') ?>
                    </span>
                  </td>

                  <!-- Estado -->
                  <td class="text-center align-middle">
                    <span class="badge <?= $badgeEstado ?> px-2 py-1" style="font-size: 0.78rem;">
                      <?= htmlspecialchars($estadoNombre) ?>
                    </span>
                  </td>

                  <!-- Total -->
                  <td class="text-right align-middle">
                    <span class="font-weight-bold text-dark" style="font-size: 0.95rem;">
                      $ <?= number_format($total, 2, ',', '.') ?>
                    </span>
                  </td>

                  <!-- Acciones -->
                  <td class="text-center align-middle text-nowrap">
                    <div class="btn-group btn-group-sm shadow-sm">
                      <a class="btn btn-info btn-action-compact" href="venta_ticket.php?idVenta=<?= $idVenta ?>" title="Ver / Imprimir Ticket" target="_blank" data-toggle="tooltip">
                        <i class="fas fa-receipt"></i>
                      </a>
                      <a class="btn btn-primary btn-action-compact" href="venta?idVenta=<?= $idVenta ?>" title="Ver Detalle Completo" data-toggle="tooltip">
                        <i class="fas fa-eye"></i>
                      </a>
                      <a class="btn btn-success btn-action-compact" href="ventaExportaExcel?idVenta=<?= $idVenta ?>" title="Exportar a Excel" data-toggle="tooltip">
                        <i class="far fa-file-excel"></i>
                      </a>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($ventas)): ?>
                <tr>
                  <td colspan="9" class="text-center py-5 text-muted">
                    <i class="fas fa-shopping-cart fa-3x mb-3 d-block text-muted"></i>
                    <h5>No se encontraron ventas con los filtros aplicados.</h5>
                    <p class="small">Modificá el rango de fechas o los filtros para ver otros resultados.</p>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr class="table-light font-weight-bold">
                  <td colspan="7" class="text-right align-middle py-2">
                    TOTAL GENERAL (<?= $cantidadVentas ?> ventas):
                  </td>
                  <td class="text-right align-middle py-2 text-success" style="font-size: 1.15rem;">
                    $ <?= number_format($totalVentas, 2, ',', '.') ?>
                  </td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
          <span class="small text-muted">
            <i class="fas fa-info-circle mr-1 text-primary"></i>Mostrando <?= $cantidadVentas ?> operaciones entre <?= date('d/m/Y', strtotime($desde)) ?> y <?= date('d/m/Y', strtotime($hasta)) ?>.
          </span>
          <div>
            <a href="ventas?periodo=mes" class="btn btn-xs btn-outline-primary mr-1">
              <i class="fas fa-calendar-alt mr-1"></i>Mes Actual
            </a>
            <a href="ventas?periodo=hoy" class="btn btn-xs btn-outline-success">
              <i class="fas fa-bolt mr-1"></i>Ventas de Hoy
            </a>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function() {
    if ($.fn.DataTable) {
        $('#tablaVentasPrincipal').DataTable({
            autoWidth: false,
            responsive: false,
            stateSave: false,
            pageLength: 50,
            order: [[1, 'desc']], // Más recientes primero
            columnDefs: [
                { orderable: false, targets: [8] } // Acciones no ordenables
            ],
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
            }
        });
    }

    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
    }
});
</script>
