<?php
/**
 * Consultar puntos de venta autorizados en AFIP
 */
require_once __DIR__ . '/afip_ws.php';

// Cargar configuración
$cfg = require __DIR__ . '/afip_config_prod.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Puntos de Venta - AFIP</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    h1 { color: #333; border-bottom: 3px solid #0066cc; padding-bottom: 10px; }
    h2 { color: #0066cc; margin-top: 30px; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th { background: #0066cc; color: white; padding: 12px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f9f9f9; }
    .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    .status.activo { background: #d4edda; color: #155724; }
    .status.bloqueado { background: #f8d7da; color: #721c24; }
    .info { background: #e7f3ff; padding: 15px; border-left: 4px solid #0066cc; margin: 20px 0; }
    .error { background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin: 20px 0; color: #721c24; }
    .loading { text-align: center; padding: 40px; color: #666; }
  </style>
</head>
<body>
<div class='container'>
  <h1>🏢 Puntos de Venta Autorizados - AFIP</h1>
";

try {
  
  echo "<div class='info'>
    <strong>CUIT:</strong> " . $cfg['cuit'] . "<br>
    <strong>Ambiente:</strong> " . ($cfg['production'] ? '🟢 PRODUCCIÓN' : '🟡 HOMOLOGACIÓN') . "<br>
    <strong>Certificado:</strong> " . basename($cfg['cert']) . "
  </div>";
  
  echo "<div class='loading'>⏳ Consultando AFIP...</div>";
  flush();
  
  // Obtener TA y crear cliente WSFE
  $ta = (new AfipWsaa($cfg + ['service'=>'wsfe']))->getTA();
  $fe = new AfipWsfe($cfg, $ta);
  
  // Consultar puntos de venta
  $puntosVenta = $fe->getPuntosVenta();
  
  // Debug: mostrar log si existe
  $logFile = __DIR__.'/afip_last_ptosventa.log';
  $debugInfo = '';
  if (file_exists($logFile)) {
    $debugInfo = file_get_contents($logFile);
  }
  
  // Debug: ver qué devolvió getPuntosVenta
  error_log("DEBUG getPuntosVenta: " . print_r($puntosVenta, true));
  
  // Detectar si existen PV de tipo RECE/CAE (Web Services)
  $pvRece = array_filter($puntosVenta ?: [], function($pv){
    $emi = strtoupper((string)($pv->EmisionTipo ?? $pv->Emision ?? ''));
    return ($emi === 'RECE' || $emi === 'CAE' || strpos($emi, 'CAE') !== false);
  });
  
  echo "<script>document.querySelector('.loading').remove();</script>";
  
  // Debug visual
  echo "<div style='background:#fff3cd;border:1px solid #ffc107;padding:10px;margin:10px 0;border-radius:4px;'>";
  echo "<strong>🔍 Debug:</strong> Puntos de venta encontrados: " . count($puntosVenta) . "<br>";
  if (!empty($puntosVenta)) {
    echo "Primer PV: Nro=" . ($puntosVenta[0]->Nro ?? '?') . ", Emisión=" . ($puntosVenta[0]->EmisionTipo ?? 'N/A') . "<br>";
  }
  echo "PV tipo RECE/CAE: " . count($pvRece);
  echo "</div>";
  
  if (empty($puntosVenta)) {
    echo "<div class='error'>❌ No se encontraron puntos de venta autorizados para este CUIT.</div>";
    
    // Mostrar debug info
    if ($debugInfo) {
      echo "<details style='margin-top:20px;'><summary style='cursor:pointer;color:#0066cc;'>🔍 Ver respuesta completa de AFIP (debug)</summary><pre style='background:#f5f5f5;padding:10px;overflow:auto;max-height:400px;'>".htmlspecialchars($debugInfo)."</pre></details>";
    }
  } else {
    if (empty($pvRece)) {
      echo "<div class='error'>
        ❌ No tenés puntos de venta del tipo <strong>RECE / CAE (Web Services)</strong>.<br>
        Creá uno desde AFIP → Comprobantes en línea → Administración de Puntos de Venta → <em>Factura electrónica - Web Services</em> (Emisión: CAE).
      </div>";
    }
    echo "<h2>📍 Puntos de Venta (" . count($puntosVenta) . ")</h2>";
    echo "<table>
      <thead>
        <tr>
          <th>Número</th>
          <th>Emisión</th>
          <th>Estado</th>
          <th>Bloqueado</th>
          <th>Fecha Baja</th>
        </tr>
      </thead>
      <tbody>";
    
    foreach ($puntosVenta as $pv) {
      $nro = str_pad($pv->Nro ?? '?', 4, '0', STR_PAD_LEFT);
      $bloqueado = (strtoupper((string)($pv->Bloqueado ?? 'N')) === 'S');
      $emision = $pv->EmisionTipo ?? ($pv->Emision ?? '-');
      $fechaBajaRaw = trim((string)($pv->FchBaja ?? ''));
      // Normalizar FchBaja: NULL/"NULL"/0/00000000 => sin baja
      $sinBaja = ($fechaBajaRaw === '' || strtoupper($fechaBajaRaw) === 'NULL' || $fechaBajaRaw === '0' || $fechaBajaRaw === '00000000');
      $fechaBajaVis = $sinBaja ? '-' : $fechaBajaRaw;

      $activo = (!$bloqueado && $sinBaja);
      $statusClass = $activo ? 'activo' : 'bloqueado';
      $statusText = $activo ? '✅ ACTIVO' : '❌ INACTIVO';
      
      echo "<tr>
        <td><strong>$nro</strong></td>
        <td>" . htmlspecialchars((string)$emision) . "</td>
        <td><span class='status $statusClass'>$statusText</span></td>
        <td>" . ($bloqueado ? '🔒 Sí' : '🔓 No') . "</td>
        <td>" . $fechaBajaVis . "</td>
      </tr>";
    }
    
    echo "</tbody></table>";
    
    // Mostrar punto de venta recomendado
    $activos = array_filter($puntosVenta, function($pv) {
      return ($pv->Bloqueado ?? 'N') !== 'S' && empty($pv->FchBaja);
    });
    
    if (!empty($activos)) {
      $primero = reset($activos);
      $nroRecomendado = str_pad($primero->Nro ?? '1', 4, '0', STR_PAD_LEFT);
      echo "<div class='info'>
        💡 <strong>Punto de venta recomendado:</strong> $nroRecomendado<br>
        Este es tu primer punto de venta activo. Úsalo en el formulario de facturación.
      </div>";
    }
  }
  
  // Consultar tipos de comprobante
  echo "<h2>📄 Tipos de Comprobante Disponibles</h2>";
  $tiposComprobante = $fe->getTiposComprobante();
  
  if (!empty($tiposComprobante)) {
    echo "<table>
      <thead>
        <tr>
          <th>Código</th>
          <th>Descripción</th>
          <th>Fecha Desde</th>
          <th>Fecha Hasta</th>
        </tr>
      </thead>
      <tbody>";
    
    $principales = [1, 6, 11, 3, 8, 13]; // A, B, C y NC
    foreach ($tiposComprobante as $tipo) {
      $id = $tipo->Id ?? 0;
      $destacado = in_array($id, $principales);
      $estilo = $destacado ? "style='background: #fffbf0; font-weight: bold;'" : '';
      
      echo "<tr $estilo>
        <td>" . $id . "</td>
        <td>" . ($tipo->Desc ?? '-') . ($destacado ? ' ⭐' : '') . "</td>
        <td>" . ($tipo->FchDesde ?? '-') . "</td>
        <td>" . ($tipo->FchHasta ?? '-') . "</td>
      </tr>";
    }
    
    echo "</tbody></table>";
    
    echo "<div class='info'>
      ⭐ = Tipos más comunes<br>
      <strong>1</strong> = Factura A | <strong>6</strong> = Factura B | <strong>11</strong> = Factura C<br>
      <strong>3</strong> = Nota de Crédito A | <strong>8</strong> = Nota de Crédito B | <strong>13</strong> = Nota de Crédito C
    </div>";
  }

  // Condición IVA Receptor permitidas
  echo "<h2>🧾 Condición IVA Receptor (permitidas)</h2>";
  try {
    $conds = $fe->getCondicionesIvaReceptor();
    if (!empty($conds)) {
      echo "<table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Descripción</th>
            <th>Cbtes aplicables</th>
          </tr>
        </thead>
        <tbody>";
      foreach ($conds as $c) {
        $id = $c->Id ?? '';
        $desc = $c->Desc ?? '';
        $cbtes = isset($c->Cbtes) ? (is_array($c->Cbtes) ? $c->Cbtes : [$c->Cbtes]) : [];
        $cbteStr = '';
        if (!empty($cbtes)) {
          $arr = [];
          foreach ($cbtes as $cx) {
            if (isset($cx->Cbte)) {
              $cbteItems = is_array($cx->Cbte) ? $cx->Cbte : [$cx->Cbte];
              foreach ($cbteItems as $ci) { $arr[] = (string)$ci; }
            }
          }
          $cbteStr = implode(', ', $arr);
        }
        echo "<tr>
          <td>".htmlspecialchars((string)$id)."</td>
          <td>".htmlspecialchars((string)$desc)."</td>
          <td>".htmlspecialchars($cbteStr)."</td>
        </tr>";
      }
      echo "</tbody></table>";
      echo "<div class='info'>
        Ejemplos típicos: Id 5 = Consumidor Final, Id 1 = Responsable Inscripto.
        Si recibís el error 10243, elegí una combinación válida para el tipo de comprobante que estás emitiendo.
      </div>";
    }
  } catch (Throwable $e2) {
    echo "<div class='error'>No se pudieron obtener las condiciones de IVA del receptor: ".htmlspecialchars($e2->getMessage())."</div>";
  }
  
} catch (Throwable $e) {
  echo "<script>document.querySelector('.loading')?.remove();</script>";
  echo "<div class='error'>
    <strong>❌ Error al consultar AFIP:</strong><br>
    " . htmlspecialchars($e->getMessage()) . "
  </div>";
  
  echo "<div class='info'>
    <strong>Posibles causas:</strong>
    <ul>
      <li>El certificado no está autorizado para este servicio</li>
      <li>El certificado está vencido</li>
      <li>Problemas de conectividad con AFIP</li>
      <li>El CUIT no está habilitado para facturación electrónica</li>
    </ul>
  </div>";
}

echo "</div>
</body>
</html>";
