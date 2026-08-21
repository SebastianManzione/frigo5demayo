<?php include('includes.php');

if (isset($_GET['idVehiculo'])) {
    $idVehiculo = $_GET['idVehiculo'];
} else {
    alertarNew('Error', 'Debe seleccionar un vehículo', 'danger');
    redireccionarLento('vehiculos');
    exit();
}

$vehiculo = get('vehiculos', $idVehiculo, 'idVehiculo');

if (count($vehiculo) != 1) {
    alertarNew('Error', 'Vehículo no encontrado', 'danger');
    redireccionarLento('vehiculos');
    exit();
}

$vehiculo = $vehiculo[0];

// Obtener filtros
$fechaDesde = $_GET['fechaDesde'] ?? date('Y-m-01'); // Primer día del mes
$fechaHasta = $_GET['fechaHasta'] ?? date('Y-m-d'); // Hoy
$periodoFiltro = strtolower(trim((string)($_GET['periodo'] ?? '')));
if (!in_array($periodoFiltro, ['', 'personalizado', 'hoy', 'ayer', 'ultimos_7', 'mes_actual', 'mes_anterior'], true)) {
    $periodoFiltro = '';
}
if ($periodoFiltro !== '' && $periodoFiltro !== 'personalizado') {
    $hoyBase = new DateTimeImmutable('today');
    switch ($periodoFiltro) {
        case 'hoy':
            $fechaDesde = $hoyBase->format('Y-m-d');
            $fechaHasta = $hoyBase->format('Y-m-d');
            break;
        case 'ayer':
            $ayer = $hoyBase->modify('-1 day');
            $fechaDesde = $ayer->format('Y-m-d');
            $fechaHasta = $ayer->format('Y-m-d');
            break;
        case 'ultimos_7':
            $fechaDesde = $hoyBase->modify('-6 days')->format('Y-m-d');
            $fechaHasta = $hoyBase->format('Y-m-d');
            break;
        case 'mes_anterior':
            $inicioMesAnterior = $hoyBase->modify('first day of last month');
            $finMesAnterior = $hoyBase->modify('last day of last month');
            $fechaDesde = $inicioMesAnterior->format('Y-m-d');
            $fechaHasta = $finMesAnterior->format('Y-m-d');
            break;
        case 'mes_actual':
        default:
            $fechaDesde = $hoyBase->modify('first day of this month')->format('Y-m-d');
            $fechaHasta = $hoyBase->format('Y-m-d');
            break;
    }
} elseif ($periodoFiltro === '') {
    $periodoFiltro = 'personalizado';
}
$tipoFiltro = strtolower(trim((string)($_GET['tipo'] ?? 'todos')));
if (!in_array($tipoFiltro, ['todos', 'venta', 'carga', 'devolucion'], true)) {
    $tipoFiltro = 'todos';
}
$estadoEntregaFiltro = strtolower(trim((string)($_GET['estado_entrega'] ?? 'todos')));
if (!in_array($estadoEntregaFiltro, ['todos', 'pendiente', 'entregado', 'devuelto'], true)) {
    $estadoEntregaFiltro = 'todos';
}
$busquedaFiltro = trim((string)($_GET['q'] ?? ''));
$formaCobroFiltro = strtolower(trim((string)($_GET['forma_cobro'] ?? 'todos')));
if (!in_array($formaCobroFiltro, ['todos', 'efectivo', 'cuenta_corriente'], true)) {
    $formaCobroFiltro = 'todos';
}
$estadoCajaFiltro = strtolower(trim((string)($_GET['estado_caja'] ?? 'todos')));
if (!in_array($estadoCajaFiltro, ['todos', 'pendiente_cobro', 'pendiente_rendir', 'rendido', 'sin_caja'], true)) {
    $estadoCajaFiltro = 'todos';
}

function obtenerEstadoCajaChofer(array $venta): array {
    $formaCobro = trim((string)($venta['formaCobro'] ?? ''));
    $montoCobrar = (float)($venta['montoCobrar'] ?? 0);
    $cobradoAt = trim((string)($venta['cobradoAt'] ?? ''));
    $rendidoAt = trim((string)($venta['rendidoAt'] ?? ''));

    if ($formaCobro === 'cuenta_corriente' || $montoCobrar <= 0) {
        return ['codigo' => 'sin_caja', 'label' => 'Sin caja', 'badge' => 'badge-secondary'];
    }
    if ($rendidoAt !== '') {
        return ['codigo' => 'rendido', 'label' => 'Rendido en caja', 'badge' => 'badge-success'];
    }
    if ($cobradoAt !== '') {
        return ['codigo' => 'pendiente_rendir', 'label' => 'Cobrado sin rendir', 'badge' => 'badge-warning'];
    }

    return ['codigo' => 'pendiente_cobro', 'label' => 'Pendiente de cobro', 'badge' => 'badge-danger'];
}

function organizarMovimientosVehiculoVista(array $movimientos): array {
    $ventas = [];
    $otros = [];
    $resumen = [
        'venta' => 0,
        'carga' => 0,
        'devolucion' => 0,
    ];
    $resumenCaja = [
        'pendiente_cobro' => 0,
        'pendiente_rendir' => 0,
        'rendido' => 0,
        'sin_caja' => 0,
    ];

    foreach ($movimientos as $movimiento) {
        $tipo = strtolower(trim((string)($movimiento['tipo'] ?? '')));
        $idVentaConductor = (int)($movimiento['idVentaConductor'] ?? 0);

        if ($tipo === 'venta' && $idVentaConductor > 0) {
            if (!isset($ventas[$idVentaConductor])) {
                $ventas[$idVentaConductor] = [
                    'idVentaConductor' => $idVentaConductor,
                    'fecha' => $movimiento['fecha'] ?? '',
                    'cliente' => $movimiento['cliente'] ?? 'Cliente directo',
                    'nombreUsuario' => $movimiento['nombreUsuario'] ?? '',
                    'nota' => $movimiento['nota'] ?? '',
                    'totalVenta' => (float)($movimiento['totalVenta'] ?? 0),
                    'formaCobro' => $movimiento['formaCobro'] ?? '',
                    'montoCobrar' => (float)($movimiento['montoCobrar'] ?? 0),
                    'montoCobrado' => (float)($movimiento['montoCobrado'] ?? 0),
                    'estadoEntrega' => $movimiento['estadoEntrega'] ?? '',
                    'entregadoAt' => $movimiento['entregadoAt'] ?? '',
                    'cobradoAt' => $movimiento['cobradoAt'] ?? '',
                    'rendidoAt' => $movimiento['rendidoAt'] ?? '',
                    'numeroVentaBalmanz' => (int)($movimiento['numeroVentaBalmanz'] ?? 0),
                    'ventaIdBalmanz' => $movimiento['ventaIdBalmanz'] ?? '',
                    'origen' => $movimiento['origen'] ?? '',
                    'detalle' => [],
                    'cantidadLineas' => 0,
                    'cantidadTotal' => 0.0,
                    'subtotalDetalle' => 0.0,
                ];
            }

            $subtotalDetalle = (float)($movimiento['subtotal'] ?? ((float)($movimiento['cantidad'] ?? 0) * (float)($movimiento['precio'] ?? 0)));
            $ventas[$idVentaConductor]['detalle'][] = $movimiento;
            $ventas[$idVentaConductor]['cantidadLineas']++;
            $ventas[$idVentaConductor]['cantidadTotal'] += (float)($movimiento['cantidad'] ?? 0);
            $ventas[$idVentaConductor]['subtotalDetalle'] += $subtotalDetalle;
            continue;
        }

        $otros[] = $movimiento;
        if (isset($resumen[$tipo])) {
            $resumen[$tipo]++;
        }
    }

    $resumen['venta'] = count($ventas);

    foreach ($ventas as &$venta) {
        $venta['estadoCaja'] = obtenerEstadoCajaChofer($venta);
        $codigoEstadoCaja = $venta['estadoCaja']['codigo'] ?? 'sin_caja';
        if (isset($resumenCaja[$codigoEstadoCaja])) {
            $resumenCaja[$codigoEstadoCaja]++;
        }
    }
    unset($venta);

    return [
        'ventas' => array_values($ventas),
        'otros' => $otros,
        'resumen' => $resumen,
        'resumenCaja' => $resumenCaja,
    ];
}

// Obtener movimientos
$movimientosTodos = getMovimientosVehiculo($idVehiculo, $fechaDesde . ' 00:00:00', $fechaHasta . ' 23:59:59');

$movimientosTodosOrganizados = organizarMovimientosVehiculoVista($movimientosTodos);
$resumenTipos = $movimientosTodosOrganizados['resumen'];
$resumenCaja = $movimientosTodosOrganizados['resumenCaja'];

$movimientos = $movimientosTodos;
if ($tipoFiltro !== 'todos') {
    $movimientos = array_values(array_filter($movimientosTodos, function ($movimiento) use ($tipoFiltro) {
        return strtolower((string)($movimiento['tipo'] ?? '')) === $tipoFiltro;
    }));
}

$movimientosOrganizados = organizarMovimientosVehiculoVista($movimientos);
$ventasAgrupadas = array_values(array_filter($movimientosOrganizados['ventas'], function ($venta) use ($formaCobroFiltro, $estadoCajaFiltro, $estadoEntregaFiltro, $busquedaFiltro) {
    $formaCobroVenta = strtolower(trim((string)($venta['formaCobro'] ?? '')));
    $estadoCajaVenta = strtolower(trim((string)($venta['estadoCaja']['codigo'] ?? 'sin_caja')));
    $estadoEntregaVenta = strtolower(trim((string)($venta['estadoEntrega'] ?? 'pendiente')));
    if ($estadoEntregaVenta === '') {
        $estadoEntregaVenta = 'pendiente';
    }
    if ($formaCobroFiltro !== 'todos' && $formaCobroVenta !== $formaCobroFiltro) {
        return false;
    }
    if ($estadoCajaFiltro !== 'todos' && $estadoCajaVenta !== $estadoCajaFiltro) {
        return false;
    }
    if ($estadoEntregaFiltro !== 'todos' && $estadoEntregaVenta !== $estadoEntregaFiltro) {
        return false;
    }
    if ($busquedaFiltro !== '') {
        $numeroVenta = (int)($venta['numeroVentaBalmanz'] ?? 0);
        $ventaIdBalmanz = trim((string)($venta['ventaIdBalmanz'] ?? ''));
        $ventaLabel = $numeroVenta > 0 ? 'balmanz #' . $numeroVenta : ($ventaIdBalmanz !== '' ? 'venta ' . $ventaIdBalmanz : 'pedido #' . (int)($venta['idVentaConductor'] ?? 0));
        $textoVenta = mb_strtolower(implode(' ', [
            (string)($venta['cliente'] ?? ''),
            (string)($venta['nombreUsuario'] ?? ''),
            (string)($venta['nota'] ?? ''),
            (string)($venta['origen'] ?? ''),
            $ventaLabel,
        ]), 'UTF-8');
        if (mb_strpos($textoVenta, mb_strtolower($busquedaFiltro, 'UTF-8')) === false) {
            return false;
        }
    }
    return true;
}));
$otrosMovimientos = array_values(array_filter($movimientosOrganizados['otros'], function ($movimiento) use ($busquedaFiltro) {
    if ($busquedaFiltro === '') {
        return true;
    }
    $textoMovimiento = mb_strtolower(implode(' ', [
        (string)($movimiento['nombreProducto'] ?? ''),
        (string)($movimiento['nombreUsuario'] ?? ''),
        (string)($movimiento['nota'] ?? ''),
        (string)($movimiento['tipo'] ?? ''),
    ]), 'UTF-8');
    return mb_strpos($textoMovimiento, mb_strtolower($busquedaFiltro, 'UTF-8')) !== false;
}));
$operacionesVisibles = count($ventasAgrupadas) + count($otrosMovimientos);
$operacionesEnRango = count($movimientosTodosOrganizados['ventas']) + count($movimientosTodosOrganizados['otros']);
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-history"></i> Pedidos y Movimientos
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
                        <li class="breadcrumb-item active">Pedidos y Movimientos</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

            <!-- Filtros -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="get">
                                <input type="hidden" name="idVehiculo" value="<?= $idVehiculo ?>">
                                <div class="row">
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Período</label>
                                        <select name="periodo" class="form-control">
                                            <option value="personalizado" <?= $periodoFiltro === 'personalizado' ? 'selected' : '' ?>>Personalizado</option>
                                            <option value="hoy" <?= $periodoFiltro === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                                            <option value="ayer" <?= $periodoFiltro === 'ayer' ? 'selected' : '' ?>>Ayer</option>
                                            <option value="ultimos_7" <?= $periodoFiltro === 'ultimos_7' ? 'selected' : '' ?>>Últimos 7 días</option>
                                            <option value="mes_actual" <?= $periodoFiltro === 'mes_actual' ? 'selected' : '' ?>>Mes actual</option>
                                            <option value="mes_anterior" <?= $periodoFiltro === 'mes_anterior' ? 'selected' : '' ?>>Mes anterior</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Desde</label>
                                        <input type="date" name="fechaDesde" class="form-control" value="<?= $fechaDesde ?>">
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Hasta</label>
                                        <input type="date" name="fechaHasta" class="form-control" value="<?= $fechaHasta ?>">
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Tipo</label>
                                        <select name="tipo" class="form-control">
                                            <option value="todos" <?= $tipoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                                            <option value="venta" <?= $tipoFiltro === 'venta' ? 'selected' : '' ?>>Pedidos / Ventas</option>
                                            <option value="carga" <?= $tipoFiltro === 'carga' ? 'selected' : '' ?>>Cargas</option>
                                            <option value="devolucion" <?= $tipoFiltro === 'devolucion' ? 'selected' : '' ?>>Devoluciones</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Cobro</label>
                                        <select name="forma_cobro" class="form-control">
                                            <option value="todos" <?= $formaCobroFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                                            <option value="efectivo" <?= $formaCobroFiltro === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                                            <option value="cuenta_corriente" <?= $formaCobroFiltro === 'cuenta_corriente' ? 'selected' : '' ?>>Cuenta corriente</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Caja chofer</label>
                                        <select name="estado_caja" class="form-control">
                                            <option value="todos" <?= $estadoCajaFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                                            <option value="pendiente_cobro" <?= $estadoCajaFiltro === 'pendiente_cobro' ? 'selected' : '' ?>>Pendiente de cobro</option>
                                            <option value="pendiente_rendir" <?= $estadoCajaFiltro === 'pendiente_rendir' ? 'selected' : '' ?>>Cobrado sin rendir</option>
                                            <option value="rendido" <?= $estadoCajaFiltro === 'rendido' ? 'selected' : '' ?>>Rendido en caja</option>
                                            <option value="sin_caja" <?= $estadoCajaFiltro === 'sin_caja' ? 'selected' : '' ?>>Sin caja</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-sm-6 col-12 mb-3">
                                        <label>Entrega</label>
                                        <select name="estado_entrega" class="form-control">
                                            <option value="todos" <?= $estadoEntregaFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                                            <option value="pendiente" <?= $estadoEntregaFiltro === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="entregado" <?= $estadoEntregaFiltro === 'entregado' ? 'selected' : '' ?>>Entregado</option>
                                            <option value="devuelto" <?= $estadoEntregaFiltro === 'devuelto' ? 'selected' : '' ?>>Devuelto</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 col-sm-12 col-12 mb-3">
                                        <label>Buscar</label>
                                        <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($busquedaFiltro) ?>" placeholder="Cliente, venta, nota...">
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap">
                                    <button type="submit" class="btn btn-primary mr-2 mb-2">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                    <a href="vehiculo_movimientos?idVehiculo=<?= $idVehiculo ?>" class="btn btn-outline-secondary mb-2">
                                        <i class="fas fa-eraser"></i> Limpiar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla de Movimientos -->
            <div class="row">
                <div class="col-md-4 col-12">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?= $resumenTipos['venta'] ?></h3>
                            <p>Pedidos / ventas</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-12">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?= $resumenTipos['carga'] ?></h3>
                            <p>Cargas</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-12">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?= $resumenTipos['devolucion'] ?></h3>
                            <p>Devoluciones</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-undo"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-danger"><i class="fas fa-hand-holding-usd"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Pendiente cobro</span>
                            <span class="info-box-number"><?= $resumenCaja['pendiente_cobro'] ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-warning"><i class="fas fa-cash-register"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Cobrado sin rendir</span>
                            <span class="info-box-number"><?= $resumenCaja['pendiente_rendir'] ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Rendido en caja</span>
                            <span class="info-box-number"><?= $resumenCaja['rendido'] ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-file-invoice-dollar"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sin caja</span>
                            <span class="info-box-number"><?= $resumenCaja['sin_caja'] ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-truck"></i> Pedidos y movimientos de <?= $vehiculo['patente'] ?>
                            </h3>
                            <div class="card-tools">
                                <span class="badge badge-info mr-1">
                                    <?= $operacionesVisibles ?> visibles
                                </span>
                                <span class="badge badge-secondary">
                                    <?= $operacionesEnRango ?> en rango
                                </span>
                            </div>
                        </div>

                        <div class="card-body">
                            <?php if (empty($ventasAgrupadas) && empty($otrosMovimientos)) { ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-info-circle"></i>
                                    No hay movimientos en el rango de fechas seleccionado.
                                </div>
                            <?php } else { ?>
                                <?php if (!empty($ventasAgrupadas)) { ?>
                                    <div class="mb-4">
                                        <h5 class="mb-3"><i class="fas fa-receipt"></i> Ventas agrupadas</h5>
                                        <?php foreach ($ventasAgrupadas as $venta) {
                                            $fechaVenta = !empty($venta['fecha']) ? date('d/m/Y H:i', strtotime($venta['fecha'])) : '-';
                                            $clienteVenta = trim((string)($venta['cliente'] ?? '')) ?: 'Cliente directo';
                                            $notaVenta = trim((string)($venta['nota'] ?? ''));
                                            $formaCobro = trim((string)($venta['formaCobro'] ?? ''));
                                            $estadoEntrega = trim((string)($venta['estadoEntrega'] ?? ''));
                                            $numeroVenta = (int)($venta['numeroVentaBalmanz'] ?? 0);
                                            $ventaIdBalmanz = trim((string)($venta['ventaIdBalmanz'] ?? ''));
                                            $ventaLabel = $numeroVenta > 0 ? 'Balmanz #' . $numeroVenta : ($ventaIdBalmanz !== '' ? 'Venta ' . $ventaIdBalmanz : 'Pedido #' . (int)$venta['idVentaConductor']);
                                            $totalVenta = (float)($venta['totalVenta'] ?? 0);
                                            if ($totalVenta <= 0) {
                                                $totalVenta = (float)($venta['subtotalDetalle'] ?? 0);
                                            }
                                            $montoCobrar = (float)($venta['montoCobrar'] ?? 0);
                                            $montoCobrado = (float)($venta['montoCobrado'] ?? 0);
                                            $estadoCaja = $venta['estadoCaja'] ?? ['codigo' => 'sin_caja', 'label' => 'Sin caja', 'badge' => 'badge-secondary'];
                                            $detalleId = 'venta-detalle-' . (int)$venta['idVentaConductor'];
                                        ?>
                                            <div class="card card-info card-outline shadow-sm mb-3">
                                                <div class="card-header">
                                                    <h3 class="card-title">
                                                        <i class="fas fa-shopping-cart"></i> <?= htmlspecialchars($ventaLabel) ?>
                                                    </h3>
                                                    <div class="card-tools">
                                                        <span class="badge <?= htmlspecialchars((string)$estadoCaja['badge']) ?> mr-2"><?= htmlspecialchars((string)$estadoCaja['label']) ?></span>
                                                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                                            <i class="fas fa-minus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row mb-3">
                                                        <div class="col-md-4 col-12 mb-2">
                                                            <div><strong>Cliente:</strong> <?= htmlspecialchars($clienteVenta) ?></div>
                                                            <div><strong>Fecha:</strong> <?= $fechaVenta ?></div>
                                                            <div><strong>Chofer:</strong> <?= htmlspecialchars(trim((string)($venta['nombreUsuario'] ?? '')) ?: 'Sin asignar') ?></div>
                                                        </div>
                                                        <div class="col-md-4 col-12 mb-2">
                                                            <div><strong>Origen:</strong> <?= htmlspecialchars(trim((string)($venta['origen'] ?? '')) ?: 'reparto') ?></div>
                                                            <div><strong>Estado:</strong> <?= htmlspecialchars($estadoEntrega !== '' ? ucfirst($estadoEntrega) : 'Pendiente') ?></div>
                                                            <div><strong>Cobro:</strong> <?= htmlspecialchars($formaCobro === 'cuenta_corriente' ? 'Cuenta corriente' : ($formaCobro !== '' ? ucfirst($formaCobro) : 'Sin definir')) ?></div>
                                                        </div>
                                                        <div class="col-md-4 col-12 mb-2">
                                                            <div><strong>Total venta:</strong> $<?= number_format($totalVenta, 2, '.', ',') ?></div>
                                                            <div><strong>A cobrar:</strong> $<?= number_format($montoCobrar, 2, '.', ',') ?></div>
                                                            <div><strong>Cobrado:</strong> $<?= number_format($montoCobrado, 2, '.', ',') ?></div>
                                                            <div><strong>Items:</strong> <?= (int)($venta['cantidadLineas'] ?? 0) ?> · <strong>Cantidad total:</strong> <?= number_format((float)($venta['cantidadTotal'] ?? 0), 3) ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-3">
                                                        <div class="col-md-4 col-12"><strong>Entregado:</strong> <?= !empty($venta['entregadoAt']) ? date('d/m/Y H:i', strtotime((string)$venta['entregadoAt'])) : 'No' ?></div>
                                                        <div class="col-md-4 col-12"><strong>Cobrado:</strong> <?= !empty($venta['cobradoAt']) ? date('d/m/Y H:i', strtotime((string)$venta['cobradoAt'])) : 'No' ?></div>
                                                        <div class="col-md-4 col-12"><strong>Rendido:</strong> <?= !empty($venta['rendidoAt']) ? date('d/m/Y H:i', strtotime((string)$venta['rendidoAt'])) : 'No' ?></div>
                                                    </div>
                                                    <?php if ($notaVenta !== '') { ?>
                                                        <div class="alert alert-light border mb-3">
                                                            <strong>Nota:</strong> <?= htmlspecialchars($notaVenta) ?>
                                                        </div>
                                                    <?php } ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-hover mb-0">
                                                            <thead class="thead-light">
                                                                <tr>
                                                                    <th>Código</th>
                                                                    <th>Producto</th>
                                                                    <th class="text-right">Cantidad</th>
                                                                    <th class="text-right">Precio</th>
                                                                    <th class="text-right">Subtotal</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($venta['detalle'] as $detalle) {
                                                                    $subtotalDetalle = (float)($detalle['subtotal'] ?? ((float)($detalle['cantidad'] ?? 0) * (float)($detalle['precio'] ?? 0)));
                                                                ?>
                                                                    <tr id="<?= $detalleId ?>">
                                                                        <td><?= htmlspecialchars(trim((string)($detalle['codigoProducto'] ?? ''))) ?: '-' ?></td>
                                                                        <td><?= htmlspecialchars((string)($detalle['nombreProducto'] ?? 'Producto')) ?></td>
                                                                        <td class="text-right"><?= number_format((float)($detalle['cantidad'] ?? 0), 3) ?></td>
                                                                        <td class="text-right">$<?= number_format((float)($detalle['precio'] ?? 0), 2, '.', ',') ?></td>
                                                                        <td class="text-right"><strong>$<?= number_format($subtotalDetalle, 2, '.', ',') ?></strong></td>
                                                                    </tr>
                                                                <?php } ?>
                                                            </tbody>
                                                            <tfoot>
                                                                <tr>
                                                                    <th colspan="4" class="text-right">Total detalle</th>
                                                                    <th class="text-right">$<?= number_format((float)($venta['subtotalDetalle'] ?? 0), 2, '.', ',') ?></th>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>

                                <?php if (!empty($otrosMovimientos)) { ?>
                                    <div class="table-responsive">
                                        <h5 class="mb-3"><i class="fas fa-exchange-alt"></i> Cargas y devoluciones</h5>
                                        <table id="tablaMovimientos" class="table table-sm table-striped table-hover">
                                            <thead class="thead-dark">
                                                <tr>
                                                    <th>Fecha</th>
                                                    <th>Tipo</th>
                                                    <th>Producto</th>
                                                    <th>Cantidad</th>
                                                    <th>Precio</th>
                                                    <th>Total</th>
                                                    <th>Usuario</th>
                                                    <th>Nota</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                foreach ($otrosMovimientos as $mov) {
                                                    $fecha = date('d/m/Y H:i', strtotime($mov['fecha']));
                                                    $total = ((float)($mov['cantidad'] ?? 0)) * ((float)($mov['precio'] ?? 0));
                                                    $rowClass = '';
                                                    $tipoBadge = 'badge-secondary';
                                                    $tipoIcono = 'fa-circle';
                                                    switch ($mov['tipo']) {
                                                        case 'carga':
                                                            $tipoBadge = 'badge-success';
                                                            $tipoIcono = 'fa-arrow-down';
                                                            $rowClass = 'table-success';
                                                            break;
                                                        case 'devolucion':
                                                            $tipoBadge = 'badge-warning';
                                                            $tipoIcono = 'fa-undo';
                                                            $rowClass = 'table-warning';
                                                            break;
                                                    }
                                                ?>
                                                    <tr class="<?= $rowClass ?>">
                                                        <td><?= $fecha ?></td>
                                                        <td>
                                                            <span class="badge <?= $tipoBadge ?>">
                                                                <i class="fas <?= $tipoIcono ?>"></i>
                                                                <?= ucfirst((string)$mov['tipo']) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= htmlspecialchars((string)($mov['nombreProducto'] ?? 'Producto')) ?></td>
                                                        <td><?= number_format((float)($mov['cantidad'] ?? 0), 3) ?> kg</td>
                                                        <td>$<?= number_format((float)($mov['precio'] ?? 0), 2, '.', ',') ?></td>
                                                        <td>$<?= number_format($total, 2, '.', ',') ?></td>
                                                        <td>
                                                            <small><?= htmlspecialchars((string)($mov['nombreUsuario'] ?? 'N/A')) ?></small>
                                                        </td>
                                                        <td>
                                                            <small><?= htmlspecialchars((string)($mov['nota'] ?? '-')) ?></small>
                                                        </td>
                                                    </tr>
                                                <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>

                        <div class="card-footer">
                            <a href="vehiculo_stock?idVehiculo=<?= $idVehiculo ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                            <button onclick="window.print()" class="btn btn-info">
                                <i class="fas fa-print"></i> Imprimir
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
    $(document).ready(function() {
        $('#tablaMovimientos').DataTable({
            "language": {
                "url": "plugins/datatables-i18n/es-AR.json"
            },
            "pageLength": 50,
            "order": [[0, 'desc']] // Ordenar por fecha descendente
        });
    });
</script>
