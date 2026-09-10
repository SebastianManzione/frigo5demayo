<?php
include('includes.php');

// ── Filtros recibidos por GET ──────────────────────────────────────────────
$filtroIdProducto = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
$filtroIdUsuario  = isset($_GET['idUsuario'])  ? (int)$_GET['idUsuario']  : 0;
$filtroOrigen     = isset($_GET['origen'])     ? trim($_GET['origen'])     : '';
$filtroFechaDesde = isset($_GET['fechaDesde']) ? trim($_GET['fechaDesde']) : '';
$filtroFechaHasta = isset($_GET['fechaHasta']) ? trim($_GET['fechaHasta']) : '';
$filtroPeriodo    = isset($_GET['periodo'])    ? trim($_GET['periodo'])    : 'todos';

// Atajo rápido de periodos
$hoy = date('Y-m-d');
if ($filtroPeriodo === 'hoy') {
    $filtroFechaDesde = $hoy;
    $filtroFechaHasta = $hoy;
} elseif ($filtroPeriodo === 'ayer') {
    $ayer = date('Y-m-d', strtotime('-1 day'));
    $filtroFechaDesde = $ayer;
    $filtroFechaHasta = $ayer;
} elseif ($filtroPeriodo === '7dias') {
    $filtroFechaDesde = date('Y-m-d', strtotime('-7 days'));
    $filtroFechaHasta = $hoy;
} elseif ($filtroPeriodo === '30dias') {
    $filtroFechaDesde = date('Y-m-d', strtotime('-30 days'));
    $filtroFechaHasta = $hoy;
}

// ── Catálogos para los selectores de filtro ────────────────────────────────
$productos = consultar([], "SELECT idProducto, nombre, codProd, cb FROM productos WHERE activo=1 ORDER BY nombre ASC");
$productos = is_array($productos) ? $productos : [];

$usuarios = consultar([], "SELECT idUsuario, nombre, email FROM usuario WHERE activo=1 ORDER BY nombre ASC");
$usuarios = is_array($usuarios) ? $usuarios : [];

$origenes = consultar([], "SELECT DISTINCT origen FROM productos_precios_historial WHERE origen IS NOT NULL AND origen <> '' ORDER BY origen ASC");
$origenes = is_array($origenes) ? $origenes : [];

// ── Construir consulta filtrada ────────────────────────────────────────────
$whereParts = [];
$params = [];

if ($filtroIdProducto > 0) {
    $whereParts[] = "h.idProducto = :idProducto";
    $params['idProducto'] = $filtroIdProducto;
}
if ($filtroIdUsuario > 0) {
    $whereParts[] = "h.idUsuario = :idUsuario";
    $params['idUsuario'] = $filtroIdUsuario;
}
if ($filtroOrigen !== '') {
    $whereParts[] = "h.origen = :origen";
    $params['origen'] = $filtroOrigen;
}
if ($filtroFechaDesde !== '') {
    $whereParts[] = "DATE(h.created_at) >= :fechaDesde";
    $params['fechaDesde'] = $filtroFechaDesde;
}
if ($filtroFechaHasta !== '') {
    $whereParts[] = "DATE(h.created_at) <= :fechaHasta";
    $params['fechaHasta'] = $filtroFechaHasta;
}

$whereSql = !empty($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : "";

$historial = consultar($params, "SELECT h.*, p.cb AS codigoBarraActual, p.stock AS stockActual
    FROM productos_precios_historial h
    LEFT JOIN productos p ON p.idProducto = h.idProducto
    $whereSql
    ORDER BY h.created_at DESC, h.idHistorial DESC
    LIMIT 1000");
$historial = is_array($historial) ? $historial : [];

// ── Estadísticas y KPIs de la cabecera ─────────────────────────────────────
$totalRegistros = count($historial);
$cambiosHoy = 0;
$productosAfectadosUnicos = [];
$usuariosActivos = [];
$ultimoCambioTimestamp = 0;

$ahoraTimestamp = time();
foreach ($historial as $r) {
    $ts = strtotime($r['created_at']);
    if ($ts > $ultimoCambioTimestamp) {
        $ultimoCambioTimestamp = $ts;
    }
    if (date('Y-m-d', $ts) === $hoy) {
        $cambiosHoy++;
    }
    $productosAfectadosUnicos[$r['idProducto']] = true;
    if (!empty($r['usuario_nombre'])) {
        $usuariosActivos[$r['usuario_nombre']] = ($usuariosActivos[$r['usuario_nombre']] ?? 0) + 1;
    }
}
$cantProductosUnicos = count($productosAfectadosUnicos);

// Formatear tiempo relativo
function tiempoRelativoPrecios($timestamp) {
    if ($timestamp <= 0) return 'Sin registros';
    $diff = time() - $timestamp;
    if ($diff < 60) return 'Hace unos segundos';
    if ($diff < 3600) return 'Hace ' . floor($diff / 60) . ' min';
    if ($diff < 86400) return 'Hace ' . floor($diff / 3600) . ' h';
    if ($diff < 172800) return 'Ayer a las ' . date('H:i', $timestamp);
    return date('d/m/Y H:i', $timestamp);
}
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0 text-dark font-weight-bold">
            <i class="fas fa-history mr-2 text-primary"></i>Historial de Modificaciones de Precios
          </h1>
          <small class="text-muted">Registro de auditoría: quién cambió el precio, cuándo, desde qué módulo y valores anteriores vs nuevos.</small>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="productos">Productos</a></li>
            <li class="breadcrumb-item active">Historial de Precios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">

      <!-- Tarjetas KPI / Métricas Rápidas -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-info shadow-sm">
            <div class="inner">
              <h3><?= $cambiosHoy ?></h3>
              <p>Cambios Registrados Hoy</p>
            </div>
            <div class="icon">
              <i class="fas fa-calendar-day"></i>
            </div>
            <a href="historial_precios.php?periodo=hoy" class="small-box-footer">Ver cambios de hoy <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-success shadow-sm">
            <div class="inner">
              <h3><?= $totalRegistros ?></h3>
              <p>Total Registros en Vista</p>
            </div>
            <div class="icon">
              <i class="fas fa-list-ol"></i>
            </div>
            <a href="historial_precios.php" class="small-box-footer">Ver todo el historial <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-warning shadow-sm">
            <div class="inner">
              <h3><?= $cantProductosUnicos ?></h3>
              <p>Productos con Variaciones</p>
            </div>
            <div class="icon">
              <i class="fas fa-tags"></i>
            </div>
            <a href="productos" class="small-box-footer">Ir a Productos <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-gradient-secondary shadow-sm">
            <div class="inner">
              <h3 style="font-size: 1.5rem;"><?= tiempoRelativoPrecios($ultimoCambioTimestamp) ?></h3>
              <p>Última Actividad</p>
            </div>
            <div class="icon">
              <i class="fas fa-clock"></i>
            </div>
            <span class="small-box-footer text-white-50">Auditoría en tiempo real</span>
          </div>
        </div>
      </div>

      <!-- Card de Filtros Avanzados -->
      <div class="card card-outline card-primary shadow-sm mb-4">
        <div class="card-header bg-white py-2">
          <h3 class="card-title font-weight-bold text-primary">
            <i class="fas fa-filter mr-1"></i>Filtros de Búsqueda y Auditoría
          </h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
          </div>
        </div>
        <div class="card-body py-3">
          <form method="get" id="formFiltros" class="row">
            <!-- Producto -->
            <div class="col-md-4 col-sm-6 mb-2">
              <label class="small font-weight-bold mb-1">Producto / Corte:</label>
              <select name="idProducto" id="selectFiltroProducto" class="form-control form-control-sm select2" style="width: 100%;">
                <option value="">-- Todos los productos --</option>
                <?php foreach ($productos as $p): ?>
                <option value="<?= (int)$p['idProducto'] ?>" <?= $filtroIdProducto === (int)$p['idProducto'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($p['nombre']) ?> <?= !empty($p['codProd']) ? '(' . $p['codProd'] . ')' : '' ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Usuario -->
            <div class="col-md-2 col-sm-6 mb-2">
              <label class="small font-weight-bold mb-1">Usuario:</label>
              <select name="idUsuario" class="form-control form-control-sm">
                <option value="">-- Todos --</option>
                <?php foreach ($usuarios as $u): ?>
                <option value="<?= (int)$u['idUsuario'] ?>" <?= $filtroIdUsuario === (int)$u['idUsuario'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($u['nombre'] ?? $u['email']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Origen -->
            <div class="col-md-3 col-sm-6 mb-2">
              <label class="small font-weight-bold mb-1">Origen / Módulo:</label>
              <select name="origen" class="form-control form-control-sm">
                <option value="">-- Todos los orígenes --</option>
                <?php foreach ($origenes as $o): ?>
                <option value="<?= htmlspecialchars($o['origen']) ?>" <?= $filtroOrigen === $o['origen'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($o['origen']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Periodo Rápido -->
            <div class="col-md-3 col-sm-6 mb-2">
              <label class="small font-weight-bold mb-1">Periodo:</label>
              <select name="periodo" id="selectPeriodo" class="form-control form-control-sm">
                <option value="todos" <?= $filtroPeriodo === 'todos' ? 'selected' : '' ?>>Personalizado / Todo</option>
                <option value="hoy" <?= $filtroPeriodo === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                <option value="ayer" <?= $filtroPeriodo === 'ayer' ? 'selected' : '' ?>>Ayer</option>
                <option value="7dias" <?= $filtroPeriodo === '7dias' ? 'selected' : '' ?>>Últimos 7 días</option>
                <option value="30dias" <?= $filtroPeriodo === '30dias' ? 'selected' : '' ?>>Últimos 30 días</option>
              </select>
            </div>

            <!-- Rango Fechas Personalizadas -->
            <div class="col-md-3 col-sm-6 mb-2" id="divFechaDesde">
              <label class="small font-weight-bold mb-1">Fecha Desde:</label>
              <input type="date" name="fechaDesde" value="<?= htmlspecialchars($filtroFechaDesde) ?>" class="form-control form-control-sm">
            </div>

            <div class="col-md-3 col-sm-6 mb-2" id="divFechaHasta">
              <label class="small font-weight-bold mb-1">Fecha Hasta:</label>
              <input type="date" name="fechaHasta" value="<?= htmlspecialchars($filtroFechaHasta) ?>" class="form-control form-control-sm">
            </div>

            <!-- Botones de Acción -->
            <div class="col-md-6 col-sm-12 d-flex align-items-end mb-2">
              <button type="submit" class="btn btn-primary btn-sm font-weight-bold mr-2 shadow-sm">
                <i class="fas fa-search mr-1"></i>Filtrar Historial
              </button>
              <a href="historial_precios.php" class="btn btn-outline-secondary btn-sm mr-2">
                <i class="fas fa-undo mr-1"></i>Limpiar Filtros
              </a>
              <a href="productos_precios.php" class="btn btn-info btn-sm shadow-sm ml-auto">
                <i class="fas fa-edit mr-1"></i>Modificar Precios
              </a>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Auditoría -->
      <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
          <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-table mr-2 text-primary"></i>Registros de Cambios de Precio (<?= $totalRegistros ?>)
          </h3>
          <div>
            <a href="promedio.php" class="btn btn-outline-primary btn-sm mr-1">
              <i class="fas fa-balance-scale mr-1"></i>Promedios / Desposte
            </a>
            <a href="productos" class="btn btn-outline-secondary btn-sm">
              <i class="fas fa-boxes mr-1"></i>Catálogo
            </a>
          </div>
        </div>

        <div class="card-body p-2">
          <div class="table-responsive">
            <table class="table table-sm table-striped table-hover table-bordered mb-0" id="tablaAuditoriaPrecios">
              <thead class="thead-dark">
                <tr>
                  <th style="width: 140px;">Fecha y Hora</th>
                  <th style="min-width: 220px;">Producto / Corte</th>
                  <th class="text-right" style="min-width: 150px;">Precio Minorista</th>
                  <th class="text-right" style="min-width: 150px;">Precio Mayorista</th>
                  <th class="text-right" style="min-width: 130px;">Precio Costo</th>
                  <th>Origen / Módulo</th>
                  <th>Usuario</th>
                  <th>IP / Obs.</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($historial as $item): ?>
                <?php
                  $pMinAnt = (float)$item['precio_anterior'];
                  $pMinNue = (float)$item['precio_nuevo'];
                  $difMin  = $pMinNue - $pMinAnt;

                  $pMayAnt = (float)$item['precio_mayorista_anterior'];
                  $pMayNue = (float)$item['precio_mayorista_nuevo'];
                  $difMay  = $pMayNue - $pMayAnt;

                  $pCosAnt = (float)$item['precio_costo_anterior'];
                  $pCosNue = (float)$item['precio_costo_nuevo'];
                  $difCos  = $pCosNue - $pCosAnt;

                  $fechaTs = strtotime($item['created_at']);
                  $esHoy = (date('Y-m-d', $fechaTs) === $hoy);
                ?>
                <tr>
                  <!-- Fecha y Hora -->
                  <td class="align-middle">
                    <div class="font-weight-bold text-nowrap <?= $esHoy ? 'text-primary' : '' ?>">
                      <i class="far fa-clock mr-1 text-muted"></i><?= date('d/m/Y H:i:s', $fechaTs) ?>
                    </div>
                    <span class="badge <?= $esHoy ? 'badge-primary' : 'badge-light border' ?> small">
                      <?= tiempoRelativoPrecios($fechaTs) ?>
                    </span>
                  </td>

                  <!-- Producto -->
                  <td class="align-middle">
                    <a href="producto?idProducto=<?= (int)$item['idProducto'] ?>&volver=historial_precios" class="font-weight-bold text-dark" title="Ver ficha del producto">
                      <?= htmlspecialchars($item['nombre']) ?>
                    </a>
                    <div class="small text-muted">
                      <?php if (!empty($item['codProd'])): ?>
                        <span class="badge badge-light border mr-1">Cód: <?= htmlspecialchars($item['codProd']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($item['codigo']) && $item['codigo'] !== (string)$item['codProd']): ?>
                        <span class="badge badge-light border">CB: <?= htmlspecialchars($item['codigo']) ?></span>
                      <?php endif; ?>
                    </div>
                  </td>

                  <!-- Precio Minorista -->
                  <td class="text-right align-middle">
                    <?php if (abs($difMin) >= 0.01): ?>
                      <div class="text-muted small" style="text-decoration: line-through;">
                        $ <?= number_format($pMinAnt, 2, ',', '.') ?>
                      </div>
                      <div class="font-weight-bold <?= $difMin > 0 ? 'text-danger' : 'text-success' ?>">
                        $ <?= number_format($pMinNue, 2, ',', '.') ?>
                      </div>
                      <span class="badge <?= $difMin > 0 ? 'badge-danger' : 'badge-success' ?> small">
                        <?= $difMin > 0 ? '▲ +' : '▼ ' ?>$ <?= number_format(abs($difMin), 2, ',', '.') ?>
                        <?php if ($pMinAnt > 0): ?>
                          (<?= number_format(($difMin / $pMinAnt) * 100, 1, ',', '.') ?>%)
                        <?php endif; ?>
                      </span>
                    <?php else: ?>
                      <span class="text-muted">$ <?= number_format($pMinNue, 2, ',', '.') ?></span>
                    <?php endif; ?>
                  </td>

                  <!-- Precio Mayorista -->
                  <td class="text-right align-middle">
                    <?php if (abs($difMay) >= 0.01): ?>
                      <div class="text-muted small" style="text-decoration: line-through;">
                        $ <?= number_format($pMayAnt, 2, ',', '.') ?>
                      </div>
                      <div class="font-weight-bold <?= $difMay > 0 ? 'text-danger' : 'text-success' ?>">
                        $ <?= number_format($pMayNue, 2, ',', '.') ?>
                      </div>
                      <span class="badge <?= $difMay > 0 ? 'badge-danger' : 'badge-success' ?> small">
                        <?= $difMay > 0 ? '▲ +' : '▼ ' ?>$ <?= number_format(abs($difMay), 2, ',', '.') ?>
                        <?php if ($pMayAnt > 0): ?>
                          (<?= number_format(($difMay / $pMayAnt) * 100, 1, ',', '.') ?>%)
                        <?php endif; ?>
                      </span>
                    <?php else: ?>
                      <span class="text-muted">$ <?= number_format($pMayNue, 2, ',', '.') ?></span>
                    <?php endif; ?>
                  </td>

                  <!-- Precio Costo -->
                  <td class="text-right align-middle">
                    <?php if (abs($difCos) >= 0.01): ?>
                      <div class="text-muted small" style="text-decoration: line-through;">
                        $ <?= number_format($pCosAnt, 2, ',', '.') ?>
                      </div>
                      <div class="font-weight-bold <?= $difCos > 0 ? 'text-danger' : 'text-success' ?>">
                        $ <?= number_format($pCosNue, 2, ',', '.') ?>
                      </div>
                      <span class="badge <?= $difCos > 0 ? 'badge-danger' : 'badge-success' ?> small">
                        <?= $difCos > 0 ? '▲ +' : '▼ ' ?>$ <?= number_format(abs($difCos), 2, ',', '.') ?>
                      </span>
                    <?php else: ?>
                      <span class="text-muted">$ <?= number_format($pCosNue, 2, ',', '.') ?></span>
                    <?php endif; ?>
                  </td>

                  <!-- Origen / Módulo -->
                  <td class="align-middle">
                    <?php
                      $badgeClass = 'badge-secondary';
                      $orig = strtolower($item['origen']);
                      if (strpos($orig, 'desposte') !== false || strpos($orig, 'promedio') !== false) {
                          $badgeClass = 'badge-warning text-dark font-weight-bold';
                      } elseif (strpos($orig, 'masiva') !== false) {
                          $badgeClass = 'badge-info';
                      } elseif (strpos($orig, 'ficha') !== false || strpos($orig, 'formulario') !== false) {
                          $badgeClass = 'badge-primary';
                      } elseif (strpos($orig, 'rápida') !== false || strpos($orig, 'tabla') !== false) {
                          $badgeClass = 'badge-success';
                      } elseif (strpos($orig, 'trigger') !== false || strpos($orig, 'sql') !== false) {
                          $badgeClass = 'badge-danger';
                      }
                    ?>
                    <span class="badge <?= $badgeClass ?> p-1">
                      <?= htmlspecialchars($item['origen']) ?>
                    </span>
                    <?php if (!empty($item['motivo'])): ?>
                      <div class="small text-muted mt-1" title="<?= htmlspecialchars($item['motivo']) ?>">
                        <i class="fas fa-info-circle mr-1"></i><?= htmlspecialchars($item['motivo']) ?>
                      </div>
                    <?php endif; ?>
                  </td>

                  <!-- Usuario -->
                  <td class="align-middle">
                    <span class="badge badge-light border font-weight-bold px-2 py-1">
                      <i class="fas fa-user-circle mr-1 text-primary"></i><?= htmlspecialchars($item['usuario_nombre'] ?? 'Admin') ?>
                    </span>
                  </td>

                  <!-- IP / Datos técnicos -->
                  <td class="align-middle small text-muted">
                    <div><i class="fas fa-network-wired mr-1"></i><?= htmlspecialchars($item['ip'] ?? '127.0.0.1') ?></div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($historial)): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="fas fa-search fa-3x mb-3 d-block text-muted"></i>
                    <h5>No se encontraron modificaciones de precios con los filtros aplicados.</h5>
                    <p class="small">A partir de ahora, cada vez que cualquier usuario o proceso cambie un precio, quedará registrado automáticamente aquí.</p>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
          <span class="small text-muted">
            <i class="fas fa-shield-alt mr-1 text-success"></i>Auditoría activa con blindaje doble (Backend PHP + Trigger SQL).
          </span>
          <a href="historial_precios.php" class="btn btn-xs btn-outline-primary">
            <i class="fas fa-sync-alt mr-1"></i>Actualizar Vista
          </a>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
<script src="plugins/select2/js/select2.full.min.js"></script>

<script>
$(document).ready(function() {
    // Inicializar Select2 en filtro de productos
    if ($.fn.select2) {
        $('#selectFiltroProducto').select2({
            theme: 'bootstrap4',
            placeholder: '-- Seleccionar o buscar producto --',
            allowClear: true
        });
    }

    // Inicializar DataTables con exportación y orden cronológico
    if ($.fn.DataTable) {
        $('#tablaAuditoriaPrecios').DataTable({
            stateSave: true,
            pageLength: 50,
            order: [[0, 'desc']], // Más recientes primero
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
            }
        });
    }

    // Al cambiar periodo rápido, ajustar fechas
    $('#selectPeriodo').on('change', function() {
        var val = $(this).val();
        if (val !== 'todos') {
            $('#formFiltros').submit();
        }
    });
});
</script>
