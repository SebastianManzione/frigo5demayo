<?php
include('includes.php');

if ((int)($_SESSION['login']['rol'] ?? 0) !== 22) {
    alertar('Acceso restringido: solo administradores', 'error');
    redireccionarLento('index');
    exit();
}

require __DIR__ . '/clases/conexion.php';
if (function_exists('asegurarColumnasCtaCteDetalle')) {
    asegurarColumnasCtaCteDetalle();
}
$colActivo = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'activo'");
if ($colActivo && $colActivo->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER fechaAlta");
}

function ctacteSiParsearMonto($raw): float
{
    $s = trim((string)$raw);
    if ($s === '') {
        return 0.0;
    }
    $s = str_replace(['$', ' '], '', $s);
    if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
        if (strrpos($s, ',') > strrpos($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    } else {
        $s = str_replace(',', '.', $s);
    }
    return round((float)$s, 2);
}

function ctacteSiInsertarMovimiento(PDO $pdo, int $idCliente, float $debe, float $haber, string $concepto, string $origen, string $referencia): void
{
    $st = $pdo->prepare(
        'INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
         VALUES (:c, :d, :h, NOW(), :concepto, :origen, :referencia)'
    );
    $st->execute([
        ':c' => $idCliente,
        ':d' => round($debe, 2),
        ':h' => round($haber, 2),
        ':concepto' => $concepto,
        ':origen' => $origen,
        ':referencia' => $referencia,
    ]);
}

$msgOk = '';
$msgErr = '';
$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'aplicar') {
    $modo = (string)($_POST['modo'] ?? 'cierre');
    if (!in_array($modo, ['cierre', 'reemplazar'], true)) {
        $modo = 'cierre';
    }
    $confirmado = strtoupper(trim((string)($_POST['texto_confirmacion'] ?? ''))) === 'CONFIRMAR';
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['incluir'] ?? []))));
    $ids = array_values(array_filter($ids, static fn($id) => $id > 1));
    $saldosPost = (array)($_POST['saldo_inicial'] ?? []);
    $fechaCorte = trim((string)($_POST['fecha_corte'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCorte)) {
        $fechaCorte = date('Y-m-d');
    }
    $fechaTxt = date('d/m/Y', strtotime($fechaCorte));
    $idUsuario = (int)($_SESSION['login']['idUsuario'] ?? 0);
    $nombreUsuario = (string)($_SESSION['login']['nombre'] ?? 'admin');

    if (!$confirmado) {
        $msgErr = 'Para aplicar tenés que escribir CONFIRMAR.';
    } elseif (empty($ids)) {
        $msgErr = 'No hay clientes seleccionados.';
    } else {
        try {
            $pdo->beginTransaction();
            $in = implode(',', $ids);
            $clientes = $pdo->query(
                "SELECT c.idCliente, c.nombre, COALESCE(c.ctaCte,0) AS ctaCte, COALESCE(c.saldoCtaCte,0) AS saldoCtaCte
                 FROM clientes c
                 WHERE c.idCliente IN ($in)
                 ORDER BY c.nombre"
            )->fetchAll(PDO::FETCH_ASSOC);

            $movsPorCliente = [];
            $stMov = $pdo->query(
                "SELECT * FROM ctacte WHERE idCliente IN ($in) ORDER BY idCliente, fecha"
            );
            foreach ($stMov->fetchAll(PDO::FETCH_ASSOC) as $mov) {
                $idc = (int)$mov['idCliente'];
                $movsPorCliente[$idc][] = $mov;
            }

            $backup = [
                'fecha' => date('c'),
                'usuario' => $nombreUsuario,
                'idUsuario' => $idUsuario,
                'modo' => $modo,
                'fecha_corte' => $fechaCorte,
                'clientes' => [],
            ];
            $refLote = 'SI-' . date('Ymd-His');
            $aplicados = 0;
            $omitidos = 0;

            foreach ($clientes as $cli) {
                $idc = (int)$cli['idCliente'];
                $saldoCampo = round((float)$cli['saldoCtaCte'], 2);
                $movs = $movsPorCliente[$idc] ?? [];
                $saldoLibro = 0.0;
                foreach ($movs as $mov) {
                    $saldoLibro += (float)($mov['debe'] ?? 0) - (float)($mov['haber'] ?? 0);
                }
                $saldoLibro = round($saldoLibro, 2);
                $saldoInicial = ctacteSiParsearMonto($saldosPost[(string)$idc] ?? $saldosPost[$idc] ?? $saldoCampo);

                $backup['clientes'][] = [
                    'idCliente' => $idc,
                    'nombre' => $cli['nombre'],
                    'saldoCtaCte_antes' => $saldoCampo,
                    'saldo_libro_antes' => $saldoLibro,
                    'saldo_inicial' => $saldoInicial,
                    'movimientos' => $movs,
                ];

                if ($modo === 'reemplazar' && !empty($movs)) {
                    $pdo->prepare('DELETE FROM ctacte WHERE idCliente = :c')->execute([':c' => $idc]);
                    $saldoLibro = 0.0;
                } elseif (abs($saldoLibro) >= 0.01) {
                    if ($saldoLibro > 0) {
                        ctacteSiInsertarMovimiento(
                            $pdo,
                            $idc,
                            0,
                            $saldoLibro,
                            'Cierre de cuenta corriente al ' . $fechaTxt,
                            'cierre_ctacte',
                            $refLote
                        );
                    } else {
                        ctacteSiInsertarMovimiento(
                            $pdo,
                            $idc,
                            abs($saldoLibro),
                            0,
                            'Cierre de cuenta corriente al ' . $fechaTxt,
                            'cierre_ctacte',
                            $refLote
                        );
                    }
                }

                if (abs($saldoInicial) >= 0.01) {
                    if ($saldoInicial > 0) {
                        ctacteSiInsertarMovimiento(
                            $pdo,
                            $idc,
                            $saldoInicial,
                            0,
                            'Saldo inicial al ' . $fechaTxt,
                            'saldo_inicial',
                            $refLote
                        );
                    } else {
                        ctacteSiInsertarMovimiento(
                            $pdo,
                            $idc,
                            0,
                            abs($saldoInicial),
                            'Saldo inicial a favor al ' . $fechaTxt,
                            'saldo_inicial',
                            $refLote
                        );
                    }
                }

                $pdo->prepare(
                    'UPDATE clientes SET ctaCte = 1, saldoCtaCte = :s WHERE idCliente = :c LIMIT 1'
                )->execute([':s' => $saldoInicial, ':c' => $idc]);
                $aplicados++;
            }

            $dirBackup = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
            if (!is_dir($dirBackup)) {
                mkdir($dirBackup, 0777, true);
            }
            $archivoBackup = $dirBackup . DIRECTORY_SEPARATOR . 'ctacte_saldo_inicial_' . date('Ymd_His') . '.json';
            file_put_contents(
                $archivoBackup,
                json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );

            $pdo->commit();
            $resultado = [
                'aplicados' => $aplicados,
                'omitidos' => $omitidos,
                'modo' => $modo,
                'backup' => $archivoBackup,
            ];
            $msgOk = 'Listo: ' . $aplicados . ' cuentas actualizadas. Backup en ' . basename($archivoBackup) . '.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msgErr = 'No se pudo aplicar: ' . $e->getMessage();
        }
    }
}

$csvValores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'csv') {
    if (!empty($_FILES['csv']['tmp_name']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
        $fh = fopen($_FILES['csv']['tmp_name'], 'r');
        if ($fh) {
            $header = fgetcsv($fh, 0, ';');
            if ($header === false || count($header) < 2) {
                rewind($fh);
                $header = fgetcsv($fh, 0, ',');
            }
            $map = [];
            if (is_array($header)) {
                foreach ($header as $i => $col) {
                    $map[strtolower(trim((string)$col))] = $i;
                }
            }
            $idxId = $map['idcliente'] ?? $map['id'] ?? 0;
            $idxSaldo = $map['saldo_inicial'] ?? $map['saldo'] ?? $map['saldoinicial'] ?? 1;
            while (($row = fgetcsv($fh, 0, strpos(implode('', $header ?: []), ';') !== false ? ';' : ',')) !== false) {
                if (!isset($row[$idxId], $row[$idxSaldo])) {
                    continue;
                }
                $idc = (int)$row[$idxId];
                if ($idc > 1) {
                    $csvValores[$idc] = ctacteSiParsearMonto($row[$idxSaldo]);
                }
            }
            fclose($fh);
            $msgOk = 'CSV leído: ' . count($csvValores) . ' saldos. Revisá la grilla y aplicá.';
        }
    } else {
        $msgErr = 'No se pudo leer el CSV.';
    }
}

$clientes = $pdo->query(
    "SELECT c.idCliente, c.nombre, COALESCE(c.ctaCte,0) AS flag_ctacte, COALESCE(c.saldoCtaCte,0) AS saldo_campo,
            COALESCE(c.activo,1) AS activo, COALESCE(m.cant,0) AS cant_mov, COALESCE(m.saldo_libro,0) AS saldo_libro
     FROM clientes c
     LEFT JOIN (
        SELECT idCliente, COUNT(*) AS cant,
               ROUND(SUM(COALESCE(debe,0) - COALESCE(haber,0)), 2) AS saldo_libro
        FROM ctacte
        GROUP BY idCliente
     ) m ON m.idCliente = c.idCliente
     WHERE c.idCliente > 1
     ORDER BY c.nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$totalDeuda = 0.0;
$preseleccionados = 0;
foreach ($clientes as $c) {
    $totalDeuda += (float)$c['saldo_campo'];
    $idc = (int)$c['idCliente'];
    $tieneCta = ((int)$c['flag_ctacte'] === 1)
        || abs((float)$c['saldo_campo']) > 0.009
        || (int)$c['cant_mov'] > 0
        || array_key_exists($idc, $csvValores);
    if ($tieneCta) {
        $preseleccionados++;
    }
}
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-8">
          <h1 class="m-0"><i class="fas fa-balance-scale"></i> Saldo inicial de cuentas corrientes</h1>
        </div>
        <div class="col-sm-4">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
            <li class="breadcrumb-item active">Saldo inicial</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <?php if ($msgOk !== '') { ?>
        <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
      <?php } ?>
      <?php if ($msgErr !== '') { ?>
        <div class="alert alert-danger"><?= htmlspecialchars($msgErr) ?></div>
      <?php } ?>

      <div class="alert alert-info">
        <p class="mb-1">Esto deja cada cuenta en <strong>cero</strong> y carga un <strong>saldo inicial</strong>.</p>
        <p class="mb-1"><strong>Signos:</strong> nos deben = <span class="text-danger font-weight-bold">rojo sin signo</span>. A favor / le debemos = <span class="text-success font-weight-bold">verde con menos</span>.</p>
        <p class="mb-1"><strong>Cerrar e iniciar</strong> (recomendado): conserva el historial, anota un cierre y un saldo inicial.</p>
        <p class="mb-1"><strong>Reemplazar historial</strong>: borra los movimientos de los clientes elegidos (queda backup JSON) y deja solo el saldo inicial.</p>
        <p class="mb-0">Se listan <strong>todos</strong> los clientes (excepto el ID 1). Los de contado vienen destildados: tildalos si también les cargás saldo inicial.</p>
      </div>

      <div class="row">
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Clientes listados</span>
              <span class="info-box-number"><?= count($clientes) ?></span>
              <span class="info-box-text">Preseleccionados: <?= (int)$preseleccionados ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-dollar-sign"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Deuda actual (campo)</span>
              <span class="info-box-number"><?= fmtSaldoCtaCteHtml($totalDeuda) ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-secondary mb-3">
        <div class="card-header"><strong>Cargar saldos desde CSV</strong></div>
        <div class="card-body">
          <form method="post" enctype="multipart/form-data" class="form-inline">
            <input type="hidden" name="accion" value="csv">
            <input type="file" name="csv" accept=".csv,text/csv" class="form-control mr-2" required>
            <button class="btn btn-outline-primary" type="submit">Leer CSV</button>
          </form>
          <small class="text-muted">Columnas: <code>idCliente;saldo_inicial</code> (también vale coma). Positivo = nos deben. Negativo = a favor.</small>
        </div>
      </div>

      <form method="post" id="formSaldoInicial" onsubmit="return confirmarAplicar();">
        <input type="hidden" name="accion" value="aplicar">
        <div class="card card-primary card-outline">
          <div class="card-header">
            <div class="row align-items-end">
              <div class="col-md-3">
                <label>Modo</label>
                <select name="modo" class="form-control">
                  <option value="cierre">Cerrar e iniciar (conserva historial)</option>
                  <option value="reemplazar">Reemplazar historial (borra movimientos)</option>
                </select>
              </div>
              <div class="col-md-2">
                <label>Fecha de corte</label>
                <input type="date" name="fecha_corte" class="form-control" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
              </div>
              <div class="col-md-3">
                <label>Escribí CONFIRMAR</label>
                <input type="text" name="texto_confirmacion" class="form-control" autocomplete="off" placeholder="CONFIRMAR">
              </div>
              <div class="col-md-4">
                <button type="button" class="btn btn-default mt-4" onclick="copiarSaldosActuales()">Usar saldo actual</button>
                <button type="button" class="btn btn-default mt-4" onclick="ponerCeros()">Poner iniciales en 0</button>
              </div>
            </div>
          </div>
          <div class="card-body">
            <table id="tablaSaldoInicialCli" class="table table-sm table-striped table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:36px"><input type="checkbox" id="chkTodos"<?= ($preseleccionados > 0 && $preseleccionados === count($clientes)) ? ' checked' : '' ?>></th>
                  <th>ID</th>
                  <th>Cliente</th>
                  <th class="text-right">Movs</th>
                  <th class="text-right">Saldo campo</th>
                  <th class="text-right">Saldo libro</th>
                  <th class="text-right" style="min-width:140px">Saldo inicial</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($clientes as $c) {
                    $idc = (int)$c['idCliente'];
                    $saldoCampo = round((float)$c['saldo_campo'], 2);
                    $saldoLibro = round((float)$c['saldo_libro'], 2);
                    $desfasado = abs($saldoCampo - $saldoLibro) > 0.009;
                    $inicial = array_key_exists($idc, $csvValores) ? $csvValores[$idc] : $saldoCampo;
                    $marcar = ((int)$c['flag_ctacte'] === 1)
                        || abs($saldoCampo) > 0.009
                        || (int)$c['cant_mov'] > 0
                        || array_key_exists($idc, $csvValores);
                ?>
                <tr>
                  <td class="text-center"><input type="checkbox" class="chk-cli" name="incluir[]" value="<?= $idc ?>"<?= $marcar ? ' checked' : '' ?>></td>
                  <td data-order="<?= $idc ?>"><?= $idc ?></td>
                  <td>
                    <?= htmlspecialchars((string)$c['nombre']) ?>
                    <?php if ((int)$c['activo'] !== 1) { ?><span class="badge badge-dark">desactivado</span><?php } ?>
                    <?php if ((int)$c['flag_ctacte'] !== 1) { ?><span class="badge badge-secondary">contado</span><?php } ?>
                    <?php if ($desfasado) { ?><span class="badge badge-warning" title="Campo y movimientos no coinciden">desfasado</span><?php } ?>
                    <?php if ($saldoCampo > 0.009) { ?><span class="badge badge-danger">nos deben</span><?php } ?>
                    <?php if ($saldoCampo < -0.009) { ?><span class="badge badge-success">a favor</span><?php } ?>
                  </td>
                  <td class="text-right" data-order="<?= (int)$c['cant_mov'] ?>"><?= (int)$c['cant_mov'] ?></td>
                  <td class="text-right" data-order="<?= htmlspecialchars(number_format($saldoCampo, 2, '.', '')) ?>"><?= fmtSaldoCtaCteHtml($saldoCampo) ?></td>
                  <td class="text-right" data-order="<?= htmlspecialchars(number_format($saldoLibro, 2, '.', '')) ?>"><?= fmtSaldoCtaCteHtml($saldoLibro) ?></td>
                  <td data-order="<?= htmlspecialchars(number_format($inicial, 2, '.', '')) ?>">
                    <input type="text" class="form-control form-control-sm text-right inp-saldo" name="saldo_inicial[<?= $idc ?>]" value="<?= htmlspecialchars(number_format($inicial, 2, '.', '')) ?>" data-actual="<?= htmlspecialchars(number_format($saldoCampo, 2, '.', '')) ?>">
                  </td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-danger">
              <i class="fas fa-save"></i> Aplicar cierre y saldos iniciales
            </button>
            <a href="clientes" class="btn btn-outline-secondary">Volver a clientes</a>
          </div>
        </div>
      </form>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
function tablaSaldoInicialCliDt() {
  return (typeof $.fn.DataTable === 'function' && $.fn.DataTable.isDataTable('#tablaSaldoInicialCli'))
    ? $('#tablaSaldoInicialCli').DataTable()
    : null;
}
function inputsSaldoInicialCli(selector) {
  var table = tablaSaldoInicialCliDt();
  if (table) {
    return table.$(selector);
  }
  return $(selector);
}
function mostrarTodasLasFilasCli() {
  var table = tablaSaldoInicialCliDt();
  if (table) {
    table.search('').page.len(-1).draw();
  }
}
function toggleTodos(on) {
  inputsSaldoInicialCli('.chk-cli').each(function () { this.checked = on; });
}
function copiarSaldosActuales() {
  inputsSaldoInicialCli('.inp-saldo').each(function () {
    this.value = this.getAttribute('data-actual') || '0.00';
  });
}
function ponerCeros() {
  inputsSaldoInicialCli('.inp-saldo').each(function () { this.value = '0.00'; });
}
function confirmarAplicar() {
  mostrarTodasLasFilasCli();
  var n = inputsSaldoInicialCli('.chk-cli:checked').length;
  if (n < 1) { alert('Seleccioná al menos un cliente.'); return false; }
  var txt = (document.querySelector('[name="texto_confirmacion"]').value || '').trim().toUpperCase();
  if (txt !== 'CONFIRMAR') { alert('Escribí CONFIRMAR para aplicar.'); return false; }
  var modo = document.querySelector('[name="modo"]').value;
  var msg = 'Vas a actualizar ' + n + ' cuentas.';
  if (modo === 'reemplazar') {
    msg += '\nATENCIÓN: se borran los movimientos viejos (queda backup).';
  }
  return confirm(msg);
}
$(document).ready(function () {
  var $tabla = $('#tablaSaldoInicialCli');
  if (!$tabla.length || typeof $.fn.DataTable !== 'function') {
    return;
  }
  $tabla.DataTable({
    stateSave: false,
    pageLength: -1,
    lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'Todos']],
    order: [[2, 'asc']],
    language: { url: 'plugins/datatables-i18n/es-AR.json' },
    columnDefs: [
      { orderable: false, targets: 0 },
      { className: 'text-right', targets: [3, 4, 5, 6] }
    ]
  });
  $('#chkTodos').on('click', function (e) {
    e.stopPropagation();
    toggleTodos(this.checked);
  });
});
</script>
