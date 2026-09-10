<?php
include('includes.php');

if ((int)($_SESSION['login']['rol'] ?? 0) !== 22) {
    alertar('Acceso restringido: solo administradores', 'error');
    redireccionarLento('index');
    exit();
}

require __DIR__ . '/clases/conexion.php';

function ctacteProvAsegurarEsquema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS ctacte_proveedores (
        idMovimiento   INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        debe           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        haber          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        id_lote        INT(11) DEFAULT NULL,
        id_usuario     INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $cols = [];
    $res = $pdo->query('SHOW COLUMNS FROM ctacte_proveedores');
    while ($res && ($row = $res->fetch(PDO::FETCH_ASSOC))) {
        $cols[] = (string)($row['Field'] ?? '');
    }
    $alter = [];
    if (!in_array('origen', $cols, true)) {
        $alter[] = 'ADD COLUMN origen VARCHAR(80) DEFAULT NULL AFTER concepto';
    }
    if (!in_array('referencia', $cols, true)) {
        $alter[] = 'ADD COLUMN referencia VARCHAR(120) DEFAULT NULL AFTER origen';
    }
    if (!empty($alter)) {
        $pdo->exec('ALTER TABLE ctacte_proveedores ' . implode(', ', $alter));
    }
}

function ctacteProvParsearMonto($raw): float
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

function ctacteProvInsertarMovimiento(
    PDO $pdo,
    int $idProveedor,
    float $debe,
    float $haber,
    string $concepto,
    string $origen,
    string $referencia,
    int $idUsuario
): void {
    $cols = [];
    $res = $pdo->query('SHOW COLUMNS FROM ctacte_proveedores');
    while ($res && ($row = $res->fetch(PDO::FETCH_ASSOC))) {
        $cols[] = (string)($row['Field'] ?? '');
    }

    $insCols = ['idProveedor', 'debe', 'haber', 'fecha', 'concepto'];
    $insVals = [':p', ':d', ':h', 'NOW()', ':concepto'];
    $params = [
        ':p' => $idProveedor,
        ':d' => round($debe, 2),
        ':h' => round($haber, 2),
        ':concepto' => $concepto,
    ];
    if (in_array('origen', $cols, true)) {
        $insCols[] = 'origen';
        $insVals[] = ':origen';
        $params[':origen'] = $origen;
    }
    if (in_array('referencia', $cols, true)) {
        $insCols[] = 'referencia';
        $insVals[] = ':referencia';
        $params[':referencia'] = $referencia;
    }
    if (in_array('id_usuario', $cols, true) && $idUsuario > 0) {
        $insCols[] = 'id_usuario';
        $insVals[] = ':u';
        $params[':u'] = $idUsuario;
    }

    $sql = 'INSERT INTO ctacte_proveedores (' . implode(',', $insCols) . ') VALUES (' . implode(',', $insVals) . ')';
    $st = $pdo->prepare($sql);
    $st->execute($params);
}

ctacteProvAsegurarEsquema($pdo);

$msgOk = '';
$msgErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'aplicar') {
    $modo = (string)($_POST['modo'] ?? 'cierre');
    if (!in_array($modo, ['cierre', 'reemplazar'], true)) {
        $modo = 'cierre';
    }
    $confirmado = strtoupper(trim((string)($_POST['texto_confirmacion'] ?? ''))) === 'CONFIRMAR';
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['incluir'] ?? []))));
    $ids = array_values(array_filter($ids, static fn($id) => $id > 0));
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
        $msgErr = 'No hay proveedores seleccionados.';
    } else {
        try {
            $pdo->beginTransaction();
            $in = implode(',', $ids);
            $proveedores = $pdo->query(
                "SELECT idProveedor, nombre, COALESCE(ctaCte,0) AS ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte
                 FROM proveedores
                 WHERE idProveedor IN ($in)
                 ORDER BY nombre"
            )->fetchAll(PDO::FETCH_ASSOC);

            $movsPorProv = [];
            $stMov = $pdo->query(
                "SELECT * FROM ctacte_proveedores WHERE idProveedor IN ($in) ORDER BY idProveedor, fecha"
            );
            foreach ($stMov->fetchAll(PDO::FETCH_ASSOC) as $mov) {
                $idp = (int)$mov['idProveedor'];
                $movsPorProv[$idp][] = $mov;
            }

            $backup = [
                'fecha' => date('c'),
                'usuario' => $nombreUsuario,
                'idUsuario' => $idUsuario,
                'modo' => $modo,
                'fecha_corte' => $fechaCorte,
                'proveedores' => [],
            ];
            $refLote = 'SIP-' . date('Ymd-His');
            $aplicados = 0;

            foreach ($proveedores as $prov) {
                $idp = (int)$prov['idProveedor'];
                $saldoCampo = round((float)$prov['saldoCtaCte'], 2);
                $movs = $movsPorProv[$idp] ?? [];
                // Misma convención que proveedores.saldoCtaCte: haber - debe (negativo = le debemos)
                $saldoLibro = 0.0;
                foreach ($movs as $mov) {
                    $saldoLibro += (float)($mov['haber'] ?? 0) - (float)($mov['debe'] ?? 0);
                }
                $saldoLibro = round($saldoLibro, 2);
                $saldoInicial = ctacteProvParsearMonto($saldosPost[(string)$idp] ?? $saldosPost[$idp] ?? $saldoCampo);

                $backup['proveedores'][] = [
                    'idProveedor' => $idp,
                    'nombre' => $prov['nombre'],
                    'saldoCtaCte_antes' => $saldoCampo,
                    'saldo_libro_antes' => $saldoLibro,
                    'saldo_inicial' => $saldoInicial,
                    'movimientos' => $movs,
                ];

                if ($modo === 'reemplazar' && !empty($movs)) {
                    $pdo->prepare('DELETE FROM ctacte_proveedores WHERE idProveedor = :p')->execute([':p' => $idp]);
                    $saldoLibro = 0.0;
                } elseif (abs($saldoLibro) >= 0.01) {
                    if ($saldoLibro < 0) {
                        ctacteProvInsertarMovimiento(
                            $pdo,
                            $idp,
                            0,
                            abs($saldoLibro),
                            'Cierre de cuenta corriente al ' . $fechaTxt,
                            'cierre_ctacte',
                            $refLote,
                            $idUsuario
                        );
                    } else {
                        ctacteProvInsertarMovimiento(
                            $pdo,
                            $idp,
                            $saldoLibro,
                            0,
                            'Cierre de cuenta corriente al ' . $fechaTxt,
                            'cierre_ctacte',
                            $refLote,
                            $idUsuario
                        );
                    }
                }

                if (abs($saldoInicial) >= 0.01) {
                    if ($saldoInicial < 0) {
                        ctacteProvInsertarMovimiento(
                            $pdo,
                            $idp,
                            abs($saldoInicial),
                            0,
                            'Saldo inicial al ' . $fechaTxt . ' (le debemos)',
                            'saldo_inicial',
                            $refLote,
                            $idUsuario
                        );
                    } else {
                        ctacteProvInsertarMovimiento(
                            $pdo,
                            $idp,
                            0,
                            $saldoInicial,
                            'Saldo inicial a favor al ' . $fechaTxt,
                            'saldo_inicial',
                            $refLote,
                            $idUsuario
                        );
                    }
                }

                $pdo->prepare(
                    'UPDATE proveedores SET ctaCte = 1, saldoCtaCte = :s WHERE idProveedor = :p LIMIT 1'
                )->execute([':s' => $saldoInicial, ':p' => $idp]);
                $aplicados++;
            }

            $dirBackup = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
            if (!is_dir($dirBackup)) {
                mkdir($dirBackup, 0777, true);
            }
            $archivoBackup = $dirBackup . DIRECTORY_SEPARATOR . 'ctacte_prov_saldo_inicial_' . date('Ymd_His') . '.json';
            file_put_contents(
                $archivoBackup,
                json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );

            $pdo->commit();
            $msgOk = 'Listo: ' . $aplicados . ' cuentas de proveedores actualizadas. Backup en ' . basename($archivoBackup) . '.';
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
            $idxId = $map['idproveedor'] ?? $map['id'] ?? 0;
            $idxSaldo = $map['saldo_inicial'] ?? $map['saldo'] ?? $map['saldoinicial'] ?? 1;
            $sep = (is_array($header) && strpos(implode('', $header), ';') !== false) ? ';' : ',';
            while (($row = fgetcsv($fh, 0, $sep)) !== false) {
                if (!isset($row[$idxId], $row[$idxSaldo])) {
                    continue;
                }
                $idp = (int)$row[$idxId];
                if ($idp > 0) {
                    $csvValores[$idp] = ctacteProvParsearMonto($row[$idxSaldo]);
                }
            }
            fclose($fh);
            $msgOk = 'CSV leído: ' . count($csvValores) . ' saldos. Revisá la grilla y aplicá.';
        }
    } else {
        $msgErr = 'No se pudo leer el CSV.';
    }
}

$proveedores = $pdo->query(
    "SELECT p.idProveedor, p.nombre, COALESCE(p.ctaCte,0) AS flag_ctacte, COALESCE(p.saldoCtaCte,0) AS saldo_campo,
            COALESCE(m.cant,0) AS cant_mov, COALESCE(m.saldo_libro,0) AS saldo_libro
     FROM proveedores p
     LEFT JOIN (
        SELECT idProveedor, COUNT(*) AS cant,
               ROUND(SUM(COALESCE(haber,0) - COALESCE(debe,0)), 2) AS saldo_libro
        FROM ctacte_proveedores
        GROUP BY idProveedor
     ) m ON m.idProveedor = p.idProveedor
     WHERE COALESCE(p.activo,1) = 1
       AND (p.ctaCte = 1 OR ABS(COALESCE(p.saldoCtaCte,0)) > 0.009 OR COALESCE(m.cant,0) > 0)
     ORDER BY p.nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$totalSaldo = 0.0;
foreach ($proveedores as $p) {
    $totalSaldo += (float)$p['saldo_campo'];
}
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-8">
          <h1 class="m-0"><i class="fas fa-balance-scale"></i> Saldo inicial cta. cte. proveedores</h1>
        </div>
        <div class="col-sm-4">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="proveedores">Proveedores</a></li>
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
        <p class="mb-1">Deja cada cuenta en <strong>cero</strong> y carga un <strong>saldo inicial</strong>.</p>
        <p class="mb-1"><strong>Signos:</strong> deuda / le debemos = <span class="text-danger font-weight-bold">rojo con menos</span> (<code>-$X</code>). Nos deben = <span class="text-success font-weight-bold">verde</span> (<code>$X</code>).</p>
        <p class="mb-1"><strong>Cerrar e iniciar</strong> (recomendado): conserva el historial, anota un cierre y un saldo inicial.</p>
        <p class="mb-0"><strong>Reemplazar historial</strong>: borra los movimientos de los proveedores elegidos (queda backup JSON) y deja solo el saldo inicial.</p>
      </div>

      <div class="row">
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon bg-olive"><i class="fas fa-truck"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Cuentas a revisar</span>
              <span class="info-box-number"><?= count($proveedores) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-dollar-sign"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Saldo actual (campo)</span>
              <span class="info-box-number"><?= fmtSaldoProveedorHtml($totalSaldo) ?></span>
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
          <small class="text-muted">Columnas: <code>idProveedor;saldo_inicial</code> (también vale coma). Positivo = nos deben. Negativo = le debemos.</small>
        </div>
      </div>

      <form method="post" id="formSaldoInicialProv" onsubmit="return confirmarAplicarProv();">
        <input type="hidden" name="accion" value="aplicar">
        <div class="card card-olive card-outline">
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
                <button type="button" class="btn btn-default mt-4" onclick="copiarSaldosActualesProv()">Usar saldo actual</button>
                <button type="button" class="btn btn-default mt-4" onclick="ponerCerosProv()">Poner iniciales en 0</button>
              </div>
            </div>
          </div>
          <div class="card-body">
            <table id="tablaSaldoInicialProv" class="table table-sm table-striped table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:36px"><input type="checkbox" id="chkTodosProv" checked></th>
                  <th>ID</th>
                  <th>Proveedor</th>
                  <th class="text-right">Movs</th>
                  <th class="text-right">Saldo campo</th>
                  <th class="text-right">Saldo libro</th>
                  <th class="text-right" style="min-width:140px">Saldo inicial</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($proveedores as $p) {
                    $idp = (int)$p['idProveedor'];
                    $saldoCampo = round((float)$p['saldo_campo'], 2);
                    $saldoLibro = round((float)$p['saldo_libro'], 2);
                    $desfasado = abs($saldoCampo - $saldoLibro) > 0.009;
                    $inicial = array_key_exists($idp, $csvValores) ? $csvValores[$idp] : $saldoCampo;
                ?>
                <tr>
                  <td class="text-center"><input type="checkbox" class="chk-prov" name="incluir[]" value="<?= $idp ?>" checked></td>
                  <td data-order="<?= $idp ?>"><?= $idp ?></td>
                  <td>
                    <?= htmlspecialchars((string)$p['nombre']) ?>
                    <?php if ((int)$p['flag_ctacte'] !== 1) { ?><span class="badge badge-secondary">sin flag</span><?php } ?>
                    <?php if ($desfasado) { ?><span class="badge badge-warning" title="Campo y movimientos no coinciden">desfasado</span><?php } ?>
                    <?php if ($saldoCampo < -0.009) { ?><span class="badge badge-danger">le debemos</span><?php } ?>
                    <?php if ($saldoCampo > 0.009) { ?><span class="badge badge-success">nos deben</span><?php } ?>
                  </td>
                  <td class="text-right" data-order="<?= (int)$p['cant_mov'] ?>"><?= (int)$p['cant_mov'] ?></td>
                  <td class="text-right" data-order="<?= htmlspecialchars(number_format($saldoCampo, 2, '.', '')) ?>"><?= fmtSaldoProveedorHtml($saldoCampo) ?></td>
                  <td class="text-right" data-order="<?= htmlspecialchars(number_format($saldoLibro, 2, '.', '')) ?>"><?= fmtSaldoProveedorHtml($saldoLibro) ?></td>
                  <td data-order="<?= htmlspecialchars(number_format($inicial, 2, '.', '')) ?>">
                    <input type="text" class="form-control form-control-sm text-right inp-saldo-prov<?= $inicial < -0.009 ? ' text-danger font-weight-bold' : ($inicial > 0.009 ? ' text-success font-weight-bold' : '') ?>" name="saldo_inicial[<?= $idp ?>]" value="<?= htmlspecialchars(number_format($inicial, 2, '.', '')) ?>" data-actual="<?= htmlspecialchars(number_format($saldoCampo, 2, '.', '')) ?>">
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
            <a href="proveedores" class="btn btn-outline-secondary">Volver a proveedores</a>
          </div>
        </div>
      </form>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
function tablaSaldoInicialProvDt() {
  return (typeof $.fn.DataTable === 'function' && $.fn.DataTable.isDataTable('#tablaSaldoInicialProv'))
    ? $('#tablaSaldoInicialProv').DataTable()
    : null;
}
function inputsSaldoInicialProv(selector) {
  var table = tablaSaldoInicialProvDt();
  if (table) {
    return table.$(selector);
  }
  return $(selector);
}
function mostrarTodasLasFilasProv() {
  var table = tablaSaldoInicialProvDt();
  if (table) {
    table.search('').page.len(-1).draw();
  }
}
function toggleTodosProv(on) {
  inputsSaldoInicialProv('.chk-prov').each(function () { this.checked = on; });
}
function pintarSaldoInputProv(inp) {
  var n = parseFloat(String(inp.value || '0').replace(/\s/g, '').replace(',', '.'));
  inp.classList.remove('text-danger', 'text-success', 'font-weight-bold');
  if (n < -0.009) {
    inp.classList.add('text-danger', 'font-weight-bold');
  } else if (n > 0.009) {
    inp.classList.add('text-success', 'font-weight-bold');
  }
}
function copiarSaldosActualesProv() {
  inputsSaldoInicialProv('.inp-saldo-prov').each(function () {
    this.value = this.getAttribute('data-actual') || '0.00';
    pintarSaldoInputProv(this);
  });
}
function ponerCerosProv() {
  inputsSaldoInicialProv('.inp-saldo-prov').each(function () {
    this.value = '0.00';
    pintarSaldoInputProv(this);
  });
}
function confirmarAplicarProv() {
  mostrarTodasLasFilasProv();
  var n = inputsSaldoInicialProv('.chk-prov:checked').length;
  if (n < 1) { alert('Seleccioná al menos un proveedor.'); return false; }
  var txt = (document.querySelector('[name="texto_confirmacion"]').value || '').trim().toUpperCase();
  if (txt !== 'CONFIRMAR') { alert('Escribí CONFIRMAR para aplicar.'); return false; }
  var modo = document.querySelector('[name="modo"]').value;
  var msg = 'Vas a actualizar ' + n + ' cuentas de proveedores.';
  if (modo === 'reemplazar') {
    msg += '\nATENCIÓN: se borran los movimientos viejos (queda backup).';
  }
  return confirm(msg);
}
$(document).ready(function () {
  var $tabla = $('#tablaSaldoInicialProv');
  if ($tabla.length && typeof $.fn.DataTable === 'function') {
    $tabla.DataTable({
      stateSave: true,
      pageLength: 50,
      lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'Todos']],
      order: [[2, 'asc']],
      language: { url: 'plugins/datatables-i18n/es-AR.json' },
      columnDefs: [
        { orderable: false, targets: 0 },
        { className: 'text-right', targets: [3, 4, 5, 6] }
      ]
    });
  }
  $('#chkTodosProv').on('click', function (e) {
    e.stopPropagation();
    toggleTodosProv(this.checked);
  });
  $(document).on('input change', '.inp-saldo-prov', function () {
    pintarSaldoInputProv(this);
  });
  inputsSaldoInicialProv('.inp-saldo-prov').each(function () {
    pintarSaldoInputProv(this);
  });
});
</script>
