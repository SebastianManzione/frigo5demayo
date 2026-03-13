<?php
declare(strict_types=1);
require_once __DIR__.'/afip_ws.php';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ========= CONFIG GLOBAL ========= */
$cfg = require __DIR__.'/afip_config_prod.php';

$msg = '';
$qr  = '';

/* ========= HELPERS UI ========= */
function parseIvaDetalle(string $s): array {
  // "Id:Base:Importe;Id:Base:Importe"
  $out=[]; foreach (array_filter(array_map('trim', explode(';',$s))) as $chunk){
    $p=array_map('trim', explode(':',$chunk));
    if(count($p)===3){ $out[] = ['Id'=>(int)$p[0], 'BaseImp'=>(float)$p[1], 'Importe'=>(float)$p[2]]; }
  } return $out;
}
function parseTributos(string $s): array {
  // "Id:Desc:Base:Alic:Importe;..."
  $out=[]; foreach (array_filter(array_map('trim', explode(';',$s))) as $chunk){
    $p=array_map('trim', explode(':',$chunk));
    if(count($p)>=2){
      $out[] = [
        'Id'=>(int)($p[0]??0),
        'Desc'=>($p[1]??''),
        'BaseImp'=>(float)($p[2]??0),
        'Alic'=>(float)($p[3]??0),
        'Importe'=>(float)($p[4]??0),
      ];
    }
  } return $out;
}
function parseAsoc(string $s): array {
  // "Tipo:PtoVta:Nro;..."
  $out=[]; foreach (array_filter(array_map('trim', explode(';',$s))) as $chunk){
    $p=array_map('trim', explode(':',$chunk));
    if(count($p)===3){ $out[]=['Tipo'=>(int)$p[0],'PtoVta'=>(int)$p[1],'Nro'=>(int)$p[2]]; }
  } return $out;
}

/* ========= ACCIONES ========= */
if (!empty($_POST['action'])) {
  try {
    if ($_POST['action']==='ta') {
      $ta = (new AfipWsaa($cfg))->getTA();
      $msg .= "✅ TA OK\nVencimiento: ".$ta->credentials->expirationTime."\nToken: ".substr($ta->credentials->token,0,22)."...\n";
    }

    if ($_POST['action']==='emitir') {
      $tipo = (int)$_POST['CbteTipo']; // 1=A, 6=B
      $comp = [
        'PtoVta'     => (int)$_POST['PtoVta'],
        'CbteTipo'   => $tipo,
        'Concepto'   => (int)$_POST['Concepto'], // 1 Prod / 2 Serv / 3 Ambos
        'DocTipo'    => (int)$_POST['DocTipo'],  // 80 CUIT / 96 DNI (B) etc.
        'DocNro'     => (int)$_POST['DocNro'],
        'ImpNeto'    => (float)$_POST['ImpNeto'],
        'ImpIVA'     => (float)$_POST['ImpIVA'],
        'ImpTotConc' => (float)($_POST['ImpTotConc'] ?? 0),
        'ImpOpEx'    => (float)($_POST['ImpOpEx'] ?? 0),
        'ImpTotal'   => (float)$_POST['ImpTotal'],
        'MonId'      => (string)($_POST['MonId'] ?? 'PES'),
        'MonCotiz'   => (float)($_POST['MonCotiz'] ?? 1.0),
      ];

      // Fechas servicio si Concepto 2/3
      foreach (['FchServDesde','FchServHasta','FchVtoPago'] as $k) {
        if (!empty($_POST[$k])) $comp[$k] = (int)$_POST[$k];
      }

      // IVA discriminado
      if (!empty($_POST['IvaDetalle'])) {
        $comp['Iva'] = parseIvaDetalle((string)$_POST['IvaDetalle']);
        // Si no cargaste ImpIVA/ImpTotal, lo calculamos con Iva[]
        if ((float)$_POST['ImpIVA'] == 0) {
          $sumIva = 0.0; foreach ($comp['Iva'] as $i) $sumIva += (float)$i['Importe'];
          $comp['ImpIVA'] = round($sumIva,2);
        }
        if ((float)$_POST['ImpTotal'] == 0) {
          $comp['ImpTotal'] = round($comp['ImpNeto'] + $comp['ImpIVA'] + $comp['ImpTotConc'] + $comp['ImpOpEx'] + (float)($_POST['ImpTrib'] ?? 0), 2);
        }
      } else if ($comp['ImpNeto'] > 0) {
        // Si ImpNeto > 0 pero NO hay IVA detallado, validar
        throw new RuntimeException("⚠️ Si ImpNeto > 0, el campo 'Iva detallado' es OBLIGATORIO.\n\nEjemplo para IVA 21% sobre \$100:\n5:100:21\n\nDonde:\n• 5 = Id de IVA 21%\n• 100 = Base imponible\n• 21 = Importe del IVA (100 × 21%)");
      }

      // Tributos
      if (!empty($_POST['Tributos'])) {
        $comp['Tributos'] = parseTributos((string)$_POST['Tributos']);
        $impTrib = 0.0; foreach ($comp['Tributos'] as $t) $impTrib += (float)$t['Importe'];
        $comp['ImpTrib'] = round($impTrib,2);
        // Recalcular total si quedó 0
        if ((float)$_POST['ImpTotal'] == 0) {
          $comp['ImpTotal'] = round($comp['ImpNeto'] + $comp['ImpIVA'] + $comp['ImpTrib'] + $comp['ImpTotConc'] + $comp['ImpOpEx'], 2);
        }
      }

      // Condición IVA Receptor (opcional)
      if ($_POST['CondIVARec'] !== '') {
        $comp['CondicionIVAReceptorId'] = (int)$_POST['CondIVARec'];
      }

      $res = facturar_afip($cfg, $comp);

      // DEBUG: Ver estructura completa de la respuesta
      if ($res->Resultado === 'R') {
        $msg .= "\n🔍 DEBUG - Respuesta completa:\n";
        $msg .= "<pre>" . print_r($res, true) . "</pre>\n";
        $msg .= "\n📋 DEBUG - Datos enviados:\n";
        $msg .= "<pre>CbteTipo: {$comp['CbteTipo']}\n";
        $msg .= "DocTipo: {$comp['DocTipo']}\n";
        $msg .= "CondicionIVAReceptorId: " . ($comp['CondicionIVAReceptorId'] ?? 'NO ENVIADO') . "\n\n";
        
        // Mostrar cálculos de totales
        $msg .= "💰 MONTOS:\n";
        $msg .= "ImpTotConc: " . ($comp['ImpTotConc'] ?? 0) . "\n";
        $msg .= "ImpNeto:    " . ($comp['ImpNeto'] ?? 0) . "\n";
        $msg .= "ImpOpEx:    " . ($comp['ImpOpEx'] ?? 0) . "\n";
        $msg .= "ImpTrib:    " . ($comp['ImpTrib'] ?? 0) . "\n";
        $msg .= "ImpIVA:     " . ($comp['ImpIVA'] ?? 0) . "\n";
        $msg .= "ImpTotal:   " . ($comp['ImpTotal'] ?? 0) . "\n";
        
        $calculado = ($comp['ImpTotConc'] ?? 0) + ($comp['ImpNeto'] ?? 0) + ($comp['ImpOpEx'] ?? 0) + ($comp['ImpTrib'] ?? 0) + ($comp['ImpIVA'] ?? 0);
        $msg .= "SUMA:       " . round($calculado, 2) . " " . ($calculado == $comp['ImpTotal'] ? '✅' : '❌ NO COINCIDE') . "\n\n";
        
        // Mostrar array IVA si existe
        if (!empty($comp['Iva'])) {
          $msg .= "📊 IVA DETALLE:\n";
          foreach ($comp['Iva'] as $iva) {
            $msg .= "  Id:{$iva['Id']} Base:{$iva['BaseImp']} Importe:{$iva['Importe']}\n";
          }
        } else if ($comp['ImpNeto'] > 0) {
          $msg .= "⚠️ ImpNeto > 0 pero NO se envió array Iva[]\n";
        }
        $msg .= "</pre>\n";
      }

      $msg .= "Resultado: ".($res->Resultado ?? '—')."\n";
      $msg .= "CAE: ".($res->CAE ?? '—')."  Vto: ".($res->CAEFchVto ?? '—')."\n";
      $msg .= "Nro: ".($res->CbteDesde ?? '—')."\n";
      
      // Mostrar ERRORES si fue rechazado
      if (isset($res->Errores) && !empty($res->Errores->Err)) {
        $msg .= "\n⚠️ ERRORES:\n";
        foreach ($res->Errores->Err as $e) {
          $msg .= "  ❌ Error {$e->Code}: {$e->Msg}\n";
        }
      }
      
      // Mostrar observaciones
      if (isset($res->Observaciones) && !empty($res->Observaciones->Obs)) {
        $msg .= "\n📋 OBSERVACIONES:\n";
        foreach ($res->Observaciones->Obs as $o) {
          $msg .= "  ⚠️ Obs {$o->Code}: {$o->Msg}\n";
        }
      }

      // QR
      $fechaCmp = date('Y-m-d'); // si querés, podés derivarla desde CbteFch
      $qrData = [
        'ver'=>1,'fecha'=>$fechaCmp,'cuit'=>$cfg['cuit'],
        'ptoVta'=>(int)$_POST['PtoVta'],'tipoCmp'=>$tipo,'nroCmp'=>(int)($res->CbteDesde ?? 0),
        'importe'=>(float)$comp['ImpTotal'],'moneda'=>$comp['MonId'],'ctz'=>$comp['MonCotiz'],
        'tipoDocRec'=>$comp['DocTipo'],'nroDocRec'=>$comp['DocNro'],
        'tipoCodAut'=>'E','codAut'=>(string)($res->CAE ?? ''),
      ];
      $qr = '<img alt="AFIP QR" src="'.afip_qr_img_src(afip_qr_url($qrData),180).'" width="180" height="180" style="image-rendering:pixelated;border:1px solid #ccc">';
    }

    if ($_POST['action']==='nota_credito') {
      // Tipos: 3=NC A, 8=NC B
      $tipo = (int)$_POST['NC_CbteTipo'];
      $comp = [
        'PtoVta'     => (int)$_POST['NC_PtoVta'],
        'CbteTipo'   => $tipo,
        'Concepto'   => (int)$_POST['NC_Concepto'],
        'DocTipo'    => (int)$_POST['NC_DocTipo'],
        'DocNro'     => (int)$_POST['NC_DocNro'],
        'ImpNeto'    => (float)$_POST['NC_ImpNeto'],
        'ImpIVA'     => (float)$_POST['NC_ImpIVA'],
        'ImpTotConc' => (float)($_POST['NC_ImpTotConc'] ?? 0),
        'ImpOpEx'    => (float)($_POST['NC_ImpOpEx'] ?? 0),
        'ImpTotal'   => (float)$_POST['NC_ImpTotal'],
        'MonId'      => (string)($_POST['NC_MonId'] ?? 'PES'),
        'MonCotiz'   => (float)($_POST['NC_MonCotiz'] ?? 1.0),
      ];

      if (!empty($_POST['NC_IvaDetalle'])) {
        $comp['Iva'] = parseIvaDetalle((string)$_POST['NC_IvaDetalle']);
        if ((float)$_POST['NC_ImpIVA']==0) {
          $sum=0.0; foreach ($comp['Iva'] as $i) $sum += (float)$i['Importe'];
          $comp['ImpIVA']=round($sum,2);
        }
        if ((float)$_POST['NC_ImpTotal']==0) {
          $comp['ImpTotal']=round($comp['ImpNeto'] + $comp['ImpIVA'] + $comp['ImpTotConc'] + $comp['ImpOpEx'] + (float)($_POST['NC_ImpTrib'] ?? 0),2);
        }
      } else if ($comp['ImpNeto'] > 0) {
        // Si ImpNeto > 0 pero NO hay IVA detallado, validar
        throw new RuntimeException("⚠️ Si ImpNeto > 0, el campo 'Iva detallado' es OBLIGATORIO.\n\nEjemplo para IVA 21% sobre \$100:\n5:100:21");
      }

      if (!empty($_POST['NC_Tributos'])) {
        $comp['Tributos'] = parseTributos((string)$_POST['NC_Tributos']);
        $impTrib=0.0; foreach($comp['Tributos'] as $t) $impTrib+=(float)$t['Importe'];
        $comp['ImpTrib']=round($impTrib,2);
        if ((float)$_POST['NC_ImpTotal']==0) {
          $comp['ImpTotal']=round($comp['ImpNeto'] + $comp['ImpIVA'] + $comp['ImpTrib'] + $comp['ImpTotConc'] + $comp['ImpOpEx'],2);
        }
      }

      // Comprobante asociado (OBLIGATORIO en NC)
      $asoc = parseAsoc((string)$_POST['NC_Asociado']);
      if (!$asoc) throw new RuntimeException("Debés indicar el comprobante asociado (Tipo:PtoVta:Nro).");
      $comp['CbteAsoc'] = $asoc;

      // Condición IVA Receptor si querés forzar
      if ($_POST['NC_CondIVARec'] !== '') $comp['CondicionIVAReceptorId'] = (int)$_POST['NC_CondIVARec'];

      $res = facturar_afip($cfg, $comp);

      // DEBUG: Ver estructura completa de la respuesta si fue rechazada
      if ($res->Resultado === 'R') {
        $msg .= "\n🔍 DEBUG - Respuesta NC completa:\n";
        $msg .= "<pre>" . print_r($res, true) . "</pre>\n";
        $msg .= "\n📋 DEBUG - Datos NC enviados:\n";
        $msg .= "<pre>CbteTipo: {$comp['CbteTipo']}\n";
        $msg .= "DocTipo: {$comp['DocTipo']}\n";
        $msg .= "CondicionIVAReceptorId: " . ($comp['CondicionIVAReceptorId'] ?? 'NO ENVIADO') . "\n\n";
        
        // Mostrar cálculos de totales
        $msg .= "💰 MONTOS:\n";
        $msg .= "ImpTotConc: " . ($comp['ImpTotConc'] ?? 0) . "\n";
        $msg .= "ImpNeto:    " . ($comp['ImpNeto'] ?? 0) . "\n";
        $msg .= "ImpOpEx:    " . ($comp['ImpOpEx'] ?? 0) . "\n";
        $msg .= "ImpTrib:    " . ($comp['ImpTrib'] ?? 0) . "\n";
        $msg .= "ImpIVA:     " . ($comp['ImpIVA'] ?? 0) . "\n";
        $msg .= "ImpTotal:   " . ($comp['ImpTotal'] ?? 0) . "\n";
        
        $calculado = ($comp['ImpTotConc'] ?? 0) + ($comp['ImpNeto'] ?? 0) + ($comp['ImpOpEx'] ?? 0) + ($comp['ImpTrib'] ?? 0) + ($comp['ImpIVA'] ?? 0);
        $msg .= "SUMA:       " . round($calculado, 2) . " " . ($calculado == $comp['ImpTotal'] ? '✅' : '❌ NO COINCIDE') . "\n\n";
        
        // Mostrar array IVA si existe
        if (!empty($comp['Iva'])) {
          $msg .= "📊 IVA DETALLE:\n";
          foreach ($comp['Iva'] as $iva) {
            $msg .= "  Id:{$iva['Id']} Base:{$iva['BaseImp']} Importe:{$iva['Importe']}\n";
          }
        }
        
        // Mostrar comprobante asociado
        if (!empty($comp['CbteAsoc'])) {
          $msg .= "\n🔗 COMPROBANTE ASOCIADO:\n";
          foreach ($comp['CbteAsoc'] as $asoc) {
            $msg .= "  Tipo:{$asoc['Tipo']} PtoVta:{$asoc['PtoVta']} Nro:{$asoc['Nro']}\n";
          }
        }
        $msg .= "</pre>\n";
      }

      $msg .= "NC Resultado: ".($res->Resultado ?? '—')."\n";
      $msg .= "NC CAE: ".($res->CAE ?? '—')."  Vto: ".($res->CAEFchVto ?? '—')."\n";
      $msg .= "NC Nro: ".($res->CbteDesde ?? '—')."\n";
      
      // Mostrar ERRORES si fue rechazado
      if (isset($res->Errores) && !empty($res->Errores->Err)) {
        $msg .= "\n⚠️ ERRORES:\n";
        foreach ($res->Errores->Err as $e) {
          $msg .= "  ❌ Error {$e->Code}: {$e->Msg}\n";
        }
      }
      
      // Mostrar observaciones
      if (isset($res->Observaciones) && !empty($res->Observaciones->Obs)) {
        $msg .= "\n📋 OBSERVACIONES:\n";
        foreach ($res->Observaciones->Obs as $o) {
          $msg .= "  ⚠️ Obs {$o->Code}: {$o->Msg}\n";
        }
      }

      // QR (si querés mostrarlo para NC también)
      $qrData = [
        'ver'=>1,'fecha'=>date('Y-m-d'),'cuit'=>$cfg['cuit'],
        'ptoVta'=>(int)$_POST['NC_PtoVta'],'tipoCmp'=>$tipo,'nroCmp'=>(int)($res->CbteDesde ?? 0),
        'importe'=>(float)$comp['ImpTotal'],'moneda'=>$comp['MonId'],'ctz'=>$comp['MonCotiz'],
        'tipoDocRec'=>$comp['DocTipo'],'nroDocRec'=>$comp['DocNro'],
        'tipoCodAut'=>'E','codAut'=>(string)($res->CAE ?? ''),
      ];
      $qr = '<img alt="AFIP QR" src="'.afip_qr_img_src(afip_qr_url($qrData),180).'" width="180" height="180" style="image-rendering:pixelated;border:1px solid #ccc">';
    }

    if ($_POST['action']==='consultar') {
      $det = afip_consultar($cfg,(int)$_POST['Q_PtoVta'],(int)$_POST['Q_CbteTipo'],(int)$_POST['Q_CbteNro']);
      $msg .= $det ? json_encode($det, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) : "No se encontró el comprobante.";
    }

  } catch (Throwable $e) {
    $msg .= "❌ Error: ".$e->getMessage();
  }
}

?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>AFIP WSFE – A / B / Nota de Crédito</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;max-width:980px;margin:auto;padding:18px}
h1{margin:0 0 12px}
fieldset{border:1px solid #ddd;border-radius:12px;padding:14px;margin:14px 0}
legend{color:#444;padding:0 6px}
label{display:block;margin:6px 0 2px;font-size:12px;color:#555}
input,select,textarea{width:100%;padding:8px;border:1px solid #ccc;border-radius:8px;font-size:14px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.btn{display:inline-block;background:#111;color:#fff;border:0;border-radius:10px;padding:10px 14px;cursor:pointer;margin-top:8px}
pre{background:#0b0b0b;color:#d9ffd9;padding:12px;border-radius:12px;white-space:pre-wrap}
.note{font-size:12px;color:#666}
.badge{display:inline-block;background:#eef;border-radius:999px;padding:2px 8px;font-size:12px;margin-left:8px}
</style>
</head>
<body>
<h1>AFIP WSFE – Emisión A / B y Notas de Crédito <span class="badge"><?= $cfg['production']?'PROD':'HOMO' ?></span></h1>

<form method="post">
  <fieldset>
    <legend>1) Token &amp; Sign (TA)</legend>
    <button class="btn" name="action" value="ta">Obtener / Ver TA</button>
    <div class="note">Usa el certificado y clave configurados en el archivo. El TA se cachea en <code><?= h($cfg['cache_dir']) ?></code>.</div>
  </fieldset>

  <fieldset>
    <legend>2) Factura A / B</legend>
    <div class="grid3">
      <div><label>PtoVta</label><input name="PtoVta" value="<?= h($cfg['pto_vta_default'] ?? '10') ?>"></div>
      <div><label>Tipo (1=A, 6=B, 11=C)</label>
        <select name="CbteTipo">
          <option value="1">1 - Factura A (solo RI) ✅ CAE</option>
          <option value="6" selected>6 - Factura B (RI, CF) ✅ CAE</option>
          <option value="11">11 - Factura C (Mono, Exento, CF) ⚠️ RECE</option>
          <option value="3">3 - Nota Crédito A ✅ CAE</option>
          <option value="8">8 - Nota Crédito B ✅ CAE</option>
          <option value="13">13 - Nota Crédito C ⚠️ RECE</option>
        </select>
      </div>
      <div><label>Concepto (1=Prod,2=Serv,3=Ambos)</label><input name="Concepto" value="1"></div>
    </div>
    <div class="grid3">
      <div><label>DocTipo (80=CUIT, 96=DNI)</label><input name="DocTipo" value="80"></div>
      <div><label>DocNro</label><input name="DocNro" value="20111111112"></div>
      <div><label>Condición IVA Receptor</label>
        <select name="CondIVARec">
          <option value="">Auto (recomendado)</option>
          <option value="1">1 - Responsable Inscripto</option>
          <option value="4">4 - Exento ⚠️ (requiere PV RECE)</option>
          <option value="5">5 - Consumidor Final</option>
          <option value="6">6 - Monotributista ⚠️ (requiere PV RECE)</option>
        </select>
        <small style="display:block;color:#666;font-size:11px;">
          💡 <strong>PV CAE (10):</strong> A→RI(1) | B→RI/CF(1/5)<br>
          💡 <strong>PV RECE:</strong> B→Exento(4) | C→Mono/Exento/CF(6/4/5)
        </small>
      </div>
    </div>
    <div class="grid3">
      <div><label>ImpNeto</label><input name="ImpNeto" value="100.00"></div>
      <div><label>ImpIVA (si dejás 0 y cargás IVA detallado, se calcula)</label><input name="ImpIVA" value="0"></div>
      <div><label>ImpTotal (si dejás 0 se calcula)</label><input name="ImpTotal" value="0"></div>
    </div>
    <div class="grid3">
      <div><label>ImpTotConc</label><input name="ImpTotConc" value="0"></div>
      <div><label>ImpOpEx</label><input name="ImpOpEx" value="0"></div>
      <div><label>Moneda</label><input name="MonId" value="PES"></div>
    </div>
    <div class="grid3">
      <div><label>Cotización</label><input name="MonCotiz" value="1"></div>
      <div>
        <label>Iva detallado (Id:Base:Importe;...)</label>
        <input name="IvaDetalle" placeholder="5:100:21" value="5:100:21">
        <small style="display:block;color:#666;font-size:11px;">
          💡 Ejemplo: <code>5:100:21</code> = IVA 21% sobre $100 = $21<br>
          Ids: 3=0%, 4=10.5%, 5=21%, 6=27%, 8=5%, 9=2.5%<br>
          ⚠️ <strong>OBLIGATORIO si ImpNeto > 0</strong>
        </small>
      </div>
      <div><label>Tributos (Id:Desc:Base:Alic:Importe;...)</label><input name="Tributos" placeholder="7:Perc IIBB:100:3.2:3.2"></div>
    </div>
    <div class="grid3">
      <div><label>FchServDesde (YYYYMMDD)</label><input name="FchServDesde" value=""></div>
      <div><label>FchServHasta (YYYYMMDD)</label><input name="FchServHasta" value=""></div>
      <div><label>FchVtoPago (YYYYMMDD)</label><input name="FchVtoPago" value=""></div>
    </div>
    <button class="btn" name="action" value="emitir">Emitir Factura</button>
  </fieldset>

  <fieldset>
    <legend>3) Nota de Crédito A / B</legend>
    <div class="grid3">
      <div><label>PtoVta</label><input name="NC_PtoVta" value="<?= h($cfg['pto_vta_default'] ?? '10') ?>"></div>
      <div><label>Tipo</label>
        <select name="NC_CbteTipo">
          <option value="3">3 - Nota de Crédito A ✅ CAE</option>
          <option value="8" selected>8 - Nota de Crédito B ✅ CAE</option>
          <option value="13">13 - Nota de Crédito C ⚠️ RECE</option>
        </select>
      </div>
      <div><label>Concepto</label><input name="NC_Concepto" value="1"></div>
    </div>
    <div class="grid3">
      <div><label>DocTipo (80=CUIT, 96=DNI)</label><input name="NC_DocTipo" value="96"></div>
      <div><label>DocNro</label><input name="NC_DocNro" value=""></div>
      <div><label>Condición IVA Receptor</label>
        <select name="NC_CondIVARec">
          <option value="">Auto (recomendado)</option>
          <option value="1">1 - Responsable Inscripto</option>
          <option value="4">4 - Exento ⚠️ (requiere PV RECE)</option>
          <option value="5" selected>5 - Consumidor Final</option>
          <option value="6">6 - Monotributista ⚠️ (requiere PV RECE)</option>
        </select>
      </div>
    </div>
    <div class="grid3">
      <div><label>ImpNeto</label><input name="NC_ImpNeto" value="100.00"></div>
      <div><label>ImpIVA (si dejás 0 y cargás IVA detallado, se calcula)</label><input name="NC_ImpIVA" value="0"></div>
      <div><label>ImpTotal (si dejás 0 se calcula)</label><input name="NC_ImpTotal" value="0"></div>
    </div>
    <div class="grid3">
      <div><label>ImpTotConc</label><input name="NC_ImpTotConc" value="0"></div>
      <div><label>ImpOpEx</label><input name="NC_ImpOpEx" value="0"></div>
      <div><label>Moneda</label><input name="NC_MonId" value="PES"></div>
    </div>
    <div class="grid3">
      <div><label>Cotización</label><input name="NC_MonCotiz" value="1"></div>
      <div>
        <label>Iva detallado (Id:Base:Importe;...)</label>
        <input name="NC_IvaDetalle" value="5:100:21">
        <small style="display:block;color:#666;font-size:11px;">
          💡 Ejemplo: <code>5:100:21</code> = IVA 21% sobre $100 = $21<br>
          ⚠️ <strong>OBLIGATORIO si ImpNeto > 0</strong>
        </small>
      </div>
      <div><label>Tributos (Id:Desc:Base:Alic:Importe;...)</label><input name="NC_Tributos" placeholder="7:Perc IIBB:100:3.2:3.2"></div>
    </div>
    <div class="grid2">
      <div>
        <label>Comprobante asociado (OBLIGATORIO) Tipo:PtoVta:Nro</label>
        <input name="NC_Asociado" placeholder="6:10:1520" value="6:10:1520">
        <small style="display:block;color:#666;font-size:11px;">
          💡 Para tu última factura: <code>6:10:1520</code><br>
          (6=Factura B, 10=Punto Venta, 1520=Número)
        </small>
      </div>
    </div>
    <button class="btn" name="action" value="nota_credito">Emitir Nota de Crédito</button>
  </fieldset>

  <fieldset>
    <legend>4) Consultar comprobante</legend>
    <div class="grid3">
      <div><label>PtoVta</label><input name="Q_PtoVta" value="1"></div>
      <div><label>Tipo</label><input name="Q_CbteTipo" value="6"></div>
      <div><label>Número</label><input name="Q_CbteNro" value=""></div>
    </div>
    <button class="btn" name="action" value="consultar">Consultar</button>
  </fieldset>
</form>

<?php if($msg): ?>
  <h3>Salida</h3>
  <pre><?= h($msg) ?></pre>
  <?= $qr ?>
<?php endif; ?>

<h3>Ayuda rápida</h3>
<ul class="note">
  <li><b>Factura A (1)</b> / <b>B (6)</b>: usar <b>IVA detallado</b> (ej. <code>5:100:21</code> para 21%). Si dejás ImpIVA/ImpTotal en 0, el panel los calcula con Iva/Tributos.</li>
  <li><b>Nota de Crédito A (3)</b> / <b>B (8)</b>: SIEMPRE indicá el “Comprobante asociado” (Tipo:PtoVta:Nro) del original.</li>
  <li><b>Servicios</b> (Concepto 2/3): completar <i>FchServDesde/Hasta/VtoPago</i>.</li>
  <li><b>Condición IVA Receptor</b>: se auto–setea (A/RI=1; C/CF=5). Podés forzar el ID.</li>
  <li><b>QR</b>: se arma con la URL oficial de AFIP y se muestra con Google Chart.</li>
</ul>

<script>
// Selector dinámico de Condición IVA Receptor según tipo de comprobante
(function() {
  const selectTipo = document.querySelector('select[name="CbteTipo"]');
  const selectCondIVA = document.querySelector('select[name="CondIVARec"], input[name="CondIVARec"]');
  
  if (!selectTipo || !selectCondIVA) return;
  
  let condicionesIVA = [];
  
  // Cargar condiciones desde API
  fetch('api_condiciones_iva.php')
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        condicionesIVA = data.condiciones;
        console.log('Condiciones IVA cargadas:', condicionesIVA.length);
      }
    })
    .catch(e => console.error('Error cargando condiciones IVA:', e));
  
  // Al cambiar tipo de comprobante, filtrar opciones
  selectTipo.addEventListener('change', function() {
    const tipoSeleccionado = parseInt(this.value);
    if (!tipoSeleccionado || condicionesIVA.length === 0) return;
    
    // Filtrar condiciones aplicables a este tipo
    const aplicables = condicionesIVA.filter(c => 
      c.cbtes_aplicables.length === 0 || c.cbtes_aplicables.includes(tipoSeleccionado)
    );
    
    // Si el select es un input text, convertirlo a select
    if (selectCondIVA.tagName === 'INPUT') {
      const newSelect = document.createElement('select');
      newSelect.name = 'CondIVARec';
      newSelect.className = selectCondIVA.className;
      
      const optDefault = document.createElement('option');
      optDefault.value = '';
      optDefault.textContent = 'Auto (recomendado)';
      newSelect.appendChild(optDefault);
      
      aplicables.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = `${c.id} - ${c.descripcion}`;
        newSelect.appendChild(opt);
      });
      
      selectCondIVA.parentNode.replaceChild(newSelect, selectCondIVA);
      console.log(`Tipo ${tipoSeleccionado}: ${aplicables.length} condiciones IVA aplicables`);
    }
  });
})();
</script>

</body>
</html>
