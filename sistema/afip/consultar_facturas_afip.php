<?php
declare(strict_types=1);
require_once __DIR__.'/afip_ws.php';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

$cfg = require __DIR__.'/afip_config_prod.php';
$ta = (new AfipWsaa($cfg + ['service'=>'wsfe']))->getTA();
$afip = new AfipWsfe($cfg, $ta);

$ptoVta = isset($_GET['pto_vta']) ? (int)$_GET['pto_vta'] : null;
$tipoComprobante = isset($_GET['tipo']) ? (int)$_GET['tipo'] : 1;
$desde = isset($_GET['desde']) ? (int)$_GET['desde'] : 1;
$hasta = isset($_GET['hasta']) ? (int)$_GET['hasta'] : null;

// Soportar consultas por lotes vía AJAX para evitar bloqueos en rangos grandes
if (isset($_GET['batch'])) {
  header('Content-Type: application/json');
  // Intentamos deshabilitar el timeout si es posible
  if (function_exists('set_time_limit')) { @set_time_limit(0); }
  @ignore_user_abort(true);

  $pto = isset($_GET['pto_vta']) ? (int)$_GET['pto_vta'] : 0;
  $tipo = isset($_GET['tipo']) ? (int)$_GET['tipo'] : 0;
  $inicio = isset($_GET['inicio']) ? (int)$_GET['inicio'] : 0;
  $fin = isset($_GET['fin']) ? (int)$_GET['fin'] : 0;
  if ($fin < $inicio) { $fin = $inicio; }

  $resp = [
    'pto_vta' => $pto,
    'tipo' => $tipo,
    'inicio' => $inicio,
    'fin' => $fin,
    'facturas' => [],
    'consultados' => 0,
    'aprobados' => 0,
    'rechazados' => 0,
    'error' => null,
  ];

  try {
    for ($n = $inicio; $n <= $fin; $n++) {
      $resp['consultados']++;
      try {
        $r = $afip->consultar($pto, $tipo, $n);
        if ($r && isset($r->CodAutorizacion)) {
          $resp['aprobados']++;
          $resp['facturas'][] = [
            'numero' => $n,
            'fecha' => $r->FchProceso ?? $r->CbteFch ?? '',
            'cae' => $r->CodAutorizacion ?? '',
            'vencimiento_cae' => $r->FchVto ?? '',
            'importe' => $r->ImpTotal ?? 0,
          ];
        } else {
          $resp['rechazados']++;
        }
      } catch (Exception $e) {
        $resp['rechazados']++;
      }
    }
  } catch (Exception $e) {
    $resp['error'] = $e->getMessage();
  }

  echo json_encode($resp, JSON_UNESCAPED_UNICODE);
  return;
}

if (!$ptoVta) {
    $puntosVenta = $afip->getPuntosVenta();
    if (is_array($puntosVenta) && count($puntosVenta) > 0) {
        $first = $puntosVenta[0];
        // Puede ser objeto stdClass con ->Nro o array con ['Numero']
        if (is_object($first)) {
            $ptoVta = $first->Nro ?? 1;
        } else {
            $ptoVta = $first['Numero'] ?? $first['Nro'] ?? 1;
        }
    } else {
        $ptoVta = 1; // Punto de venta por defecto
    }
}

if (!$hasta) {
    try {
        $hasta = $afip->getUltimo($ptoVta, $tipoComprobante);
        if ($hasta == 0) $hasta = 1;
    } catch (Exception $e) {
        $hasta = 1;
    }
}

if ($desde > $hasta) { $desde = 1; $hasta = 1; }

$tipoDesc = [1=>'Factura A',6=>'Factura B',11=>'Factura C',3=>'Nota Crédito A',8=>'Nota Crédito B'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Consultar Facturas AFIP</title>
<style>
body{font-family:Arial,sans-serif;margin:20px;background:#f5f5f5}
.container{max-width:1200px;margin:0 auto;background:#fff;padding:20px;border-radius:5px}
h1{color:#333;margin-bottom:20px}
.form-group{margin:10px 0}
label{display:inline-block;width:120px;font-weight:bold}
input,select{padding:5px;width:200px}
button{background:#007bff;color:#fff;border:none;padding:8px 20px;border-radius:3px;cursor:pointer;margin-top:10px}
button:hover{background:#0056b3}
.info{background:#e7f3ff;padding:10px;margin:15px 0;border-left:4px solid #007bff}
.warning{background:#fff3cd;padding:10px;margin:15px 0;border-left:4px solid:#ffc107}
.stats{display:flex;gap:10px;margin:20px 0}
.stat{flex:1;background:#007bff;color:#fff;padding:15px;border-radius:5px;text-align:center}
.stat:nth-child(2){background:#28a745}
.stat:nth-child(3){background:#ffc107}
.stat-value{font-size:28px;font-weight:bold}
.stat-label{font-size:12px}
table{width:100%;border-collapse:collapse;margin-top:20px}
th{background:#333;color:#fff;padding:10px;text-align:left}
td{padding:10px;border-bottom:1px solid #ddd}
tr:hover{background:#f8f9fa}
.btn-import{background:#28a745;color:#fff;border:none;padding:5px 10px;border-radius:3px;cursor:pointer}
.btn-import:hover{background:#218838}
.btn-import:disabled{background:#6c757d;cursor:not-allowed}
</style>
</head>
<body>
<div class="container">
<h1>📋 Consultar Facturas AFIP</h1>

<!-- Panel de resultado/copiar -->
<div id="import-panel" class="info" style="display:none; margin-top:10px;">
  <div style="display:flex; align-items:center; gap:10px; justify-content:space-between;">
    <strong>Resultado de importación</strong>
    <div class="debug-actions" style="display:flex; gap:8px;">
      <button type="button" class="btn-import" onclick="copyImportDebug()">Copiar JSON</button>
      <a id="debugLink" href="#" target="_blank" class="btn-import" style="text-decoration:none; display:inline-block; padding:6px 10px;">Abrir debug</a>
    </div>
  </div>
  <pre id="import-debug" style="white-space:pre-wrap; background:#f8f9fa; padding:10px; border:1px solid #ddd; border-radius:4px; max-height:300px; overflow:auto; margin-top:10px;"></pre>
  <div id="import-hint" style="font-size:12px; color:#555; margin-top:6px;"></div>
  
  <style>
    .debug-actions .btn-import { background:#6c757d; }
    .debug-actions .btn-import:hover { background:#5a6268; }
  </style>
</div>

<form method="GET">
<div class="form-group">
  <label>Punto Venta:</label>
  <input type="number" name="pto_vta" value="<?=h((string)$ptoVta)?>" min="1" required>
</div>
<div class="form-group">
  <label>Tipo:</label>
  <select name="tipo">
    <option value="1" <?=$tipoComprobante==1?'selected':''?>>Factura A</option>
    <option value="6" <?=$tipoComprobante==6?'selected':''?>>Factura B</option>
    <option value="11" <?=$tipoComprobante==11?'selected':''?>>Factura C</option>
    <option value="3" <?=$tipoComprobante==3?'selected':''?>>Nota Crédito A</option>
    <option value="8" <?=$tipoComprobante==8?'selected':''?>>Nota Crédito B</option>
  </select>
</div>
<div class="form-group">
  <label>Desde Nº:</label>
  <input type="number" name="desde" value="<?=h((string)$desde)?>" min="1" required>
</div>
<div class="form-group">
  <label>Hasta Nº:</label>
  <input type="number" name="hasta" value="<?=h((string)$hasta)?>" min="1">
</div>
<button type="submit">🔍 Consultar</button>
</form>

<div class="info">
<strong>Consultando:</strong> <?=h($tipoDesc[$tipoComprobante]??'')?>
| <strong>PtoVta:</strong> <?=h((string)$ptoVta)?>
| <strong>Rango:</strong> <?=h((string)$desde)?> - <?=h((string)$hasta)?>
</div>

<?php
$facturas = [];
$consultados = 0;
$aprobados = 0;
$rechazados = 0;

// Carga inicial limitada para no bloquear, el resto se puede cargar por lotes con un botón
$maxInicial = 100;
$rangoTotal = $hasta - $desde + 1;
$hastaInicial = $hasta;
if ($rangoTotal > $maxInicial) {
  echo "<div class='warning'>⚠️ Mostrando los primeros $maxInicial de $rangoTotal comprobantes. Usa \"Cargar todos\" para traer el resto sin bloquear.</div>";
  $hastaInicial = $desde + $maxInicial - 1;
}

for ($nroComp = $desde; $nroComp <= $hastaInicial; $nroComp++) {
    $consultados++;
    try {
        $resultado = $afip->consultar($ptoVta, $tipoComprobante, $nroComp);
        if ($resultado && isset($resultado->CodAutorizacion)) {
            $aprobados++;
            $facturas[] = [
                'numero' => $nroComp,
                'fecha' => $resultado->FchProceso ?? $resultado->CbteFch ?? '',
                'cae' => $resultado->CodAutorizacion ?? '',
                'vencimiento_cae' => $resultado->FchVto ?? '',
                'importe' => $resultado->ImpTotal ?? 0,
            ];
        } else {
            $rechazados++;
        }
    } catch (Exception $e) {
        $rechazados++;
    }
}
?>

<div class="stats">
  <div class="stat">
    <div class="stat-value"><?=$consultados?></div>
    <div class="stat-label">Consultados</div>
  </div>
  <div class="stat">
    <div class="stat-value"><?=$aprobados?></div>
    <div class="stat-label">✅ Aprobados</div>
  </div>
  <div class="stat">
    <div class="stat-value"><?=$rechazados?></div>
    <div class="stat-label">❌ No encontrados</div>
  </div>
</div>

<?php if (count($facturas) > 0): ?>
<table>
<thead>
  <tr>
    <th>Número</th>
    <th>Fecha</th>
    <th>CAE</th>
    <th>Vto CAE</th>
    <th>Importe</th>
    <th>Acción</th>
  </tr>
</thead>
<tbody>
<?php foreach ($facturas as $f): ?>
  <tr>
    <td><strong><?=str_pad((string)$ptoVta,5,'0',STR_PAD_LEFT)?>-<?=str_pad((string)$f['numero'],8,'0',STR_PAD_LEFT)?></strong></td>
    <td><?=h($f['fecha'])?></td>
    <td><?=h($f['cae'])?></td>
    <td><?=h($f['vencimiento_cae'])?></td>
    <td>$ <?=number_format($f['importe'],2,',','.')?></td>
    <td>
      <button class="btn-import" onclick="importar(<?=$f['numero']?>,<?=$tipoComprobante?>,<?=$ptoVta?>)">
        📥 Importar
      </button>
    </td>
  </tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<p style="text-align:center;padding:40px;color:#666">No se encontraron comprobantes</p>
<?php endif; ?>

<?php if ($rangoTotal > $maxInicial): ?>
<div id="progreso" style="margin-top:15px; display:none;">
  <div style="background:#e9ecef;border:1px solid #ccc;border-radius:4px;overflow:hidden;height:22px;">
    <div id="bar" style="background:#007bff;height:100%;width:0%;color:#fff;font-size:12px;display:flex;align-items:center;justify-content:center;transition:width .2s;"></div>
  </div>
  <div id="progreso-text" style="margin-top:6px;font-size:12px;color:#555"></div>
</div>
<button type="button" id="btn-cargar-todos" class="btn-import" style="margin-top:10px;background:#17a2b8">🔄 Cargar todos (restantes)</button>
<?php endif; ?>

<p style="margin-top:20px"><a href="index.php">← Volver al Panel AFIP</a></p>

</div>

<script>
// Carga progresiva por lotes
(() => {
  const btn = document.getElementById('btn-cargar-todos');
  if (!btn) return;
  const TOTAL_HASTA = <?= (int)$hasta ?>;
  const INICIAL_HASTA = <?= (int)$hastaInicial ?>;
  const DESDE_INICIAL = <?= (int)$desde ?>;
  const PTV = <?= (int)$ptoVta ?>;
  const TIPO = <?= (int)$tipoComprobante ?>;

  btn.addEventListener('click', () => {
    btn.disabled = true;
    btn.textContent = '⏳ Cargando…';
    const progreso = document.getElementById('progreso');
    const bar = document.getElementById('bar');
    const progText = document.getElementById('progreso-text');
    if (progreso) progreso.style.display = 'block';
    let inicio = INICIAL_HASTA + 1;
    const finTotal = TOTAL_HASTA;
    const batchSize = 100;
    let agregados = 0;

    const next = () => {
      if (inicio > finTotal) {
        btn.textContent = '✅ Todo cargado';
        return;
      }
      const fin = Math.min(inicio + batchSize - 1, finTotal);
      fetch(`consultar_facturas_afip.php?batch=1&pto_vta=${encodeURIComponent(PTV)}&tipo=${encodeURIComponent(TIPO)}&inicio=${inicio}&fin=${fin}`)
        .then(r => r.json())
        .then(json => {
          const tbody = document.querySelector('table tbody');
          if (Array.isArray(json.facturas)) {
            json.facturas.forEach(f => {
              const tr = document.createElement('tr');
              tr.innerHTML = `<td><strong>${String(PTV).padStart(5,'0')}-${String(f.numero).padStart(8,'0')}</strong></td>`+
                `<td>${f.fecha ? escapeHtml(f.fecha) : ''}</td>`+
                `<td>${escapeHtml(f.cae||'')}</td>`+
                `<td>${escapeHtml(f.vencimiento_cae||'')}</td>`+
                `<td>$ ${Number(f.importe||0).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2})}</td>`+
                `<td><button class='btn-import' onclick='importar(${f.numero},${TIPO},${PTV})'>📥 Importar</button></td>`;
              tbody.appendChild(tr);
            });
          }
          agregados += (fin - inicio + 1);
          const totalRestante = (finTotal - INICIAL_HASTA);
          const avance = Math.round(((fin - DESDE_INICIAL + 1) / (finTotal - DESDE_INICIAL + 1)) * 100);
          if (bar) { bar.style.width = Math.min(avance,100) + '%'; bar.textContent = Math.min(avance,100) + '%'; }
          if (progText) { progText.textContent = `Lote ${inicio}-${fin} cargado. (${agregados} / ${totalRestante} restantes)`; }
          inicio = fin + 1;
          setTimeout(next, 150);
        })
        .catch(err => { console.error('Batch error', err); setTimeout(next, 1000); });
    };
    next();
  });
})();

function escapeHtml(s){return (s||'').toString().replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c]));}

async function importar(nroComp, tipo, ptoVta) {
  if (!confirm('¿Importar factura ' + ptoVta + '-' + nroComp + '?')) return;
  
  const btn = event.target;
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '⏳ Importando...';
  
  try {
    // Enviamos parámetros redundantes: query + JSON body (fallback si el body no se parsea)
    // Fallback: probar primero con GET (query string) si POST falla en entorno local
    const url = 'importar_factura_afip.php?nroComp=' + encodeURIComponent(nroComp) + '&tipo=' + encodeURIComponent(tipo) + '&ptoVta=' + encodeURIComponent(ptoVta);
    let res;
    try {
      // Intento 1: POST con JSON + query
      res = await fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({nroComp, tipo, ptoVta})
      });
      if (!res.ok) throw new Error('POST falló con status ' + res.status);
    } catch(postErr) {
      // Intento 2: GET directo (sin body) para entornos donde el body no llega
      console.warn('POST falló, usando GET fallback:', postErr.message);
      res = await fetch(url, { method: 'GET' });
    }
    
  const data = await res.json();
  console.log('Import API response:', data);
  mostrarResultado(data, {nroComp, tipo, ptoVta});
    
    if (data.success) {
      btn.innerHTML = '✅ Importada';
      btn.style.background = '#6c757d';
  alert('✅ Factura importada\nID: ' + data.idFacturaArca + '\nCAE: ' + data.cae);
    } else {
      btn.disabled = false;
      btn.innerHTML = orig;
      let extra = '';
      if (data.debug) {
        try { extra = '\n\nDebug:\n' + JSON.stringify(data.debug, null, 2); } catch(e) {}
      } else if (data.received) {
        try { extra = '\n\nRecibido:\n' + JSON.stringify(data.received, null, 2); } catch(e) {}
      }
      alert('❌ Error: ' + (data.error || 'Desconocido'));
    }
  } catch (err) {
    btn.disabled = false;
    btn.innerHTML = orig;
    alert('❌ Error: ' + err.message);
  }
}

function mostrarResultado(data, params){
  const panel = document.getElementById('import-panel');
  const pre = document.getElementById('import-debug');
  const hint = document.getElementById('import-hint');
  const link = document.getElementById('debugLink');
  if(!panel) return;
  panel.style.display='block';
  // Construir objeto enriquecido
  const enriched = {
    timestamp: new Date().toISOString(),
    parametros_enviados: params,
    respuesta: data
  };
  pre.textContent = JSON.stringify(enriched, null, 2);
  hint.textContent = 'Podés copiar el JSON con el botón. Si necesitás ver modo debug abre el enlace.';
  link.href = 'importar_factura_afip.php?debug=1&ptoVta=' + encodeURIComponent(params.ptoVta) + '&tipo=' + encodeURIComponent(params.tipo) + '&nroComp=' + encodeURIComponent(params.nroComp);
}

function copyImportDebug(){
  const pre = document.getElementById('import-debug');
  if(!pre) return;
  const range = document.createRange();
  range.selectNodeContents(pre);
  const sel = window.getSelection();
  sel.removeAllRanges();
  sel.addRange(range);
  try { document.execCommand('copy'); } catch(e) {}
  sel.removeAllRanges();
  alert('JSON copiado al portapapeles');
}
</script>
</body>
</html>
