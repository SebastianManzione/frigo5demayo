<?php include('includes.php'); ?>

<?php
require_once $_GLOBALS['path'] . '/sistema/clases/stockUbicaciones.php';
asegurarEstructuraStockUbicaciones();

$lotes = [];
$errorCarga = '';
try {
  $lotes = getLotesHistorialIngreso(200);
  if (!is_array($lotes)) {
    $lotes = [];
  }
} catch (Throwable $e) {
  $lotes = [];
  $errorCarga = 'No se pudo cargar el historial de lotes procesados.';
}

$totalLotes = count($lotes);
$totalConCorreccion = 0;
$totalKgBalanza = 0.0;
$totalKgStock = 0.0;
foreach ($lotes as $lote) {
  $kgBal = (float)($lote['cantidadBalanza'] ?? 0);
  $kgStock = (float)($lote['cantidadStock'] ?? $kgBal);
  $itemsCorr = (int)($lote['itemsConCorreccion'] ?? 0);
  $totalKgBalanza += $kgBal;
  $totalKgStock += $kgStock;
  if ($itemsCorr > 0 || abs($kgStock - $kgBal) >= 0.001) {
    $totalConCorreccion++;
  }
}
$mermaTotal = $totalKgBalanza - $totalKgStock;
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-clipboard-check text-success"></i> Lotes procesados</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Lotes procesados</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if ($errorCarga !== ''): ?>
      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($errorCarga, ENT_QUOTES, 'UTF-8') ?>
      </div>
      <?php endif; ?>

      <div class="alert alert-light border">
        Acá ves los lotes ya ingresados al stock por el cajero, con el <strong>kg de balanza</strong> y la <strong>corrección</strong> (agua / merma) que realmente entró al stock.
        <a href="cajero" class="ml-2">Ir al cajero</a>
        ·
        <a href="ingreso_stock_historial">Historial de ingresos (por producto)</a>
      </div>

      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3 style="color:#fff;"><?= (int)$totalLotes ?></h3>
              <p style="color:#fff;">Lotes procesados</p>
            </div>
            <div class="icon"><i class="fas fa-boxes"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3 style="color:#fff;"><?= (int)$totalConCorreccion ?></h3>
              <p style="color:#fff;">Con corrección de kg</p>
            </div>
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3><?= number_format($totalKgStock, 2) ?></h3>
              <p>Kg al stock</p>
            </div>
            <div class="icon"><i class="fas fa-weight"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-secondary">
            <div class="inner">
              <h3><?= number_format($mermaTotal, 2) ?></h3>
              <p>Diferencia balanza − stock</p>
            </div>
            <div class="icon"><i class="fas fa-tint"></i></div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-success">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Últimos lotes procesados</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
              <i class="fas fa-print"></i> Imprimir
            </button>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table id="tablaLotesProc" class="table table-sm table-bordered table-hover table-striped mb-0">
              <thead class="bg-dark">
                <tr>
                  <th style="width:70px;">Lote</th>
                  <th style="width:130px;">Procesado</th>
                  <th>Proveedor</th>
                  <th>Depósito</th>
                  <th style="width:90px;">Fuente</th>
                  <th style="width:70px;" class="text-right">Ítems</th>
                  <th style="width:100px;" class="text-right">Balanza</th>
                  <th style="width:100px;" class="text-right">Kg stock</th>
                  <th style="width:100px;" class="text-right">Dif.</th>
                  <th style="width:110px;">Estado kg</th>
                  <th style="width:90px;"></th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($lotes)): ?>
                  <tr>
                    <td colspan="11" class="text-center text-muted py-4">Todavía no hay lotes procesados.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($lotes as $lote): ?>
                    <?php
                      $idLote = (int)($lote['idLote'] ?? 0);
                      $fecha = (string)($lote['fechaProcesado'] ?? $lote['fechaCierre'] ?? '');
                      $fechaFmt = $fecha !== '' ? date('d/m/Y H:i', strtotime($fecha)) : '—';
                      $proveedor = trim((string)($lote['nombreProveedor'] ?? ''));
                      if ($proveedor === '') {
                        $proveedor = !empty($lote['idProveedor']) ? ('Prov #' . (int)$lote['idProveedor']) : '—';
                      }
                      $deposito = trim((string)($lote['nombreUbicacion'] ?? ''));
                      if ($deposito === '') {
                        $deposito = !empty($lote['idUbicacion']) ? ('Dep #' . (int)$lote['idUbicacion']) : '—';
                      }
                      $fuente = (string)($lote['fuente_sistema'] ?? 'manual');
                      $cantItems = (int)($lote['cantItems'] ?? 0);
                      $kgBal = (float)($lote['cantidadBalanza'] ?? 0);
                      $kgStock = (float)($lote['cantidadStock'] ?? $kgBal);
                      $dif = $kgBal - $kgStock;
                      $itemsCorr = (int)($lote['itemsConCorreccion'] ?? 0);
                      $hayCorr = $itemsCorr > 0 || abs($dif) >= 0.001;
                    ?>
                    <tr class="<?= $hayCorr ? 'table-warning' : '' ?>">
                      <td class="text-center"><span class="badge badge-secondary">#<?= $idLote ?></span></td>
                      <td><?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($proveedor, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($deposito, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-center"><span class="badge badge-light border"><?= htmlspecialchars($fuente, ENT_QUOTES, 'UTF-8') ?></span></td>
                      <td class="text-right"><?= $cantItems ?></td>
                      <td class="text-right"><?= number_format($kgBal, 3, ',', '.') ?></td>
                      <td class="text-right"><strong><?= number_format($kgStock, 3, ',', '.') ?></strong></td>
                      <td class="text-right <?= abs($dif) >= 0.001 ? 'text-warning font-weight-bold' : 'text-muted' ?>">
                        <?= abs($dif) >= 0.001 ? number_format($dif, 3, ',', '.') : '—' ?>
                      </td>
                      <td class="text-center">
                        <?php if ($hayCorr): ?>
                          <span class="badge badge-warning">Corregido</span>
                        <?php else: ?>
                          <span class="badge badge-success">Sin ajuste</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-primary" onclick="verDetalleLoteProc(<?= $idLote ?>)">
                          Detalle
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<script>
const LOTES_API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';

function fmtCant(n) {
  const v = parseFloat(n || 0) || 0;
  return v.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}
function esc(t) {
  return String(t || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function verDetalleLoteProc(idLote) {
  if (!idLote) return;
  try {
    let url = LOTES_API + '?action=ingreso_lote_detalle&idLote=' + encodeURIComponent(idLote);
    const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    const json = await res.json();
    if (!json || !json.success || !json.data) {
      Swal.fire({ icon: 'error', title: 'No se pudo cargar el detalle' });
      return;
    }
    const lote = json.data.lote || {};
    const items = Array.isArray(json.data.items) ? json.data.items : [];
    const idProv = parseInt(lote.idProveedor || 0, 10) || 0;
    let itemsFinal = items;
    if (idProv > 0) {
      const res2 = await fetch(url + '&idProveedor=' + idProv, { credentials: 'same-origin', cache: 'no-store' });
      const json2 = await res2.json();
      if (json2 && json2.success && json2.data && Array.isArray(json2.data.items)) {
        itemsFinal = json2.data.items;
      }
    }

    const rows = itemsFinal.map(function (i) {
      const orig = parseFloat(i.cantidad || 0) || 0;
      const stock = (i.cantidadCorreccion != null && i.cantidadCorreccion !== '')
        ? parseFloat(i.cantidadCorreccion)
        : ((i.cantidadStock != null) ? parseFloat(i.cantidadStock) : orig);
      const dif = orig - stock;
      const hay = Math.abs(dif) >= 0.001;
      return `<tr class="${hay ? 'table-warning' : ''}">
        <td>${esc(i.codigoProducto || '-')}</td>
        <td>${esc(i.nombreProducto || 'Producto')}</td>
        <td class="text-right">${fmtCant(orig)}</td>
        <td class="text-right"><strong>${fmtCant(stock)}</strong></td>
        <td class="text-right">${hay ? fmtCant(dif) : '—'}</td>
      </tr>`;
    }).join('') || '<tr><td colspan="5" class="text-muted text-center">Sin ítems</td></tr>';

    Swal.fire({
      title: 'Lote #' + idLote,
      width: 820,
      html: `
        <div style="text-align:left;font-size:13px;margin-bottom:8px;color:#64748b;">
          ${lote.fechaProcesado ? ('Procesado: <strong>' + esc(lote.fechaProcesado) + '</strong><br>') : ''}
          ${lote.observacion ? ('Obs: ' + esc(lote.observacion)) : ''}
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead>
              <tr>
                <th>Código</th>
                <th>Artículo</th>
                <th class="text-right">Balanza</th>
                <th class="text-right">Kg stock</th>
                <th class="text-right">Dif.</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      `,
      confirmButtonText: 'Cerrar'
    });
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error al cargar detalle', text: String(e && e.message ? e.message : e) });
  }
}

$(function () {
  if ($('#tablaLotesProc tbody tr').length && !$('#tablaLotesProc tbody td[colspan]').length) {
    $('#tablaLotesProc').DataTable({
      order: [[0, 'desc']],
      pageLength: 25,
      language: { url: 'plugins/datatables-i18n/es-AR.json' }
    });
  }
});
</script>
