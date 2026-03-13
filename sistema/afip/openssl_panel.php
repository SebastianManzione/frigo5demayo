<?php
declare(strict_types=1);
require_once __DIR__.'/openssl_tools.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function line($t){ return rtrim((string)$t)."\n"; }

$msg = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  try {
    $action = $_POST['action'] ?? '';

    if ($action === 'gen_key') {
      $bits   = max(2048, (int)($_POST['bits'] ?? 2048));
      $path   = trim($_POST['key_path'] ?? 'keys/MiClavePrivada.key');
      $pass   = (string)($_POST['key_pass'] ?? '');
      openssl_generate_key($path, $bits, $pass);
      $msg .= line("✅ KEY generada");
      $msg .= line("Ruta: {$path}");
      $msg .= line("Bits: {$bits}");
      $msg .= line($pass!=='' ? "Protegida con pass." : "Sin pass.");
    }

    if ($action === 'gen_csr') {
      $keyPath = trim($_POST['csr_key_path'] ?? 'keys/MiClavePrivada.key');
      $csrPath = trim($_POST['csr_out'] ?? 'keys/solicitud.csr');
      $pass    = (string)($_POST['csr_key_pass'] ?? '');

      $dn = [
        'C'  => $_POST['dn_C']  ?: 'AR',
        'ST' => $_POST['dn_ST'] ?: 'Buenos Aires',
        'L'  => $_POST['dn_L']  ?: 'CABA',
        'O'  => $_POST['dn_O']  ?: 'MiEmpresa',
        'CN' => $_POST['dn_CN'] ?: 'CUIT_20333982987',
        'emailAddress' => $_POST['dn_email'] ?: 'facturacion@miempresa.com',
      ];
      openssl_generate_csr($keyPath, $csrPath, $dn, $pass);
      $msg .= line("✅ CSR generado");
      $msg .= line("Ruta: {$csrPath}");
      $msg .= line("CN: {$dn['CN']}");
    }

    if ($action === 'verify_pair') {
      $cert = trim($_POST['v_cert'] ?? 'keys/certificado.crt');
      $key  = trim($_POST['v_key']  ?? 'keys/MiClavePrivada.key');
      $pass = (string)($_POST['v_key_pass'] ?? '');
      $ok   = openssl_verify_pair($cert, $key, $pass);
      $msg .= line($ok ? "✅ CERT y KEY corresponden al mismo par." : "❌ CERT y KEY NO corresponden al mismo par.");
      $msg .= line("CERT: {$cert}");
      $msg .= line("KEY : {$key}");
    }

    if ($action === 'cert_info') {
      $cert = trim($_POST['i_cert'] ?? 'keys/certificado.crt');
      $info = openssl_cert_info($cert);
      $msg .= line("🔎 INFO CERT");
      $msg .= json_encode($info, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
    }

    if ($action === 'export_p12') {
      $cert = trim($_POST['p12_cert'] ?? 'keys/certificado.crt');
      $key  = trim($_POST['p12_key']  ?? 'keys/MiClavePrivada.key');
      $p12  = trim($_POST['p12_out']  ?? 'keys/certificado.p12');
      $p12Pass = (string)($_POST['p12_pass'] ?? '');
      $keyPass = (string)($_POST['p12_key_pass'] ?? '');
      $chain   = (string)($_POST['p12_chain'] ?? '');
      $chainPem= $chain !== '' ? file_get_contents($chain) : null;

      openssl_export_pkcs12($cert, $key, $p12, $p12Pass, $keyPass, $chainPem);
      $msg .= line("✅ PKCS#12 exportado");
      $msg .= line("Archivo: {$p12}");
      $msg .= line($p12Pass!=='' ? "Con password." : "Sin password (no recomendado).");
      if ($chain !== '') { $msg .= line("Cadena intermedia: {$chain}"); }
    }

    if ($action === 'sanity_wsaa') {
      // 1) Verificación de par
      $cert = trim($_POST['s_cert'] ?? 'keys/certificado.crt');
      $key  = trim($_POST['s_key']  ?? 'keys/MiClavePrivada.key');
      $kpass= (string)($_POST['s_key_pass'] ?? '');
      $ok   = openssl_verify_pair($cert, $key, $kpass);
      $msg .= line($ok ? "✅ Par CERT/KEY OK" : "❌ Par CERT/KEY NO OK");
      $msg .= line("CERT: {$cert}");
      $msg .= line("KEY : {$key}");

      // 2) Si existe afip_ws.php, intentamos un TA real
      if ($ok && file_exists(__DIR__.'/afip_ws.php')) {
        require_once __DIR__.'/afip_ws.php';
        $cfg = [
          'production' => ($_POST['s_env'] ?? 'homo') === 'prod',
          'service'    => trim($_POST['s_service'] ?? 'wsfe'),
          'cuit'       => (int)($_POST['s_cuit'] ?? 0),
          'cert'       => $cert,
          'key'        => $key,
          'key_pass'   => $kpass,
          'cache_dir'  => trim($_POST['s_cache'] ?? (__DIR__.'/afip_cache_shared')),
        ];
        try {
          $wsaa = new AfipWsaa($cfg);
          $ta   = $wsaa->getTA();
          $msg .= line("✅ WSAA OK: TA obtenido");
          $msg .= line("Vence: ".$ta->credentials->expirationTime);
          $msg .= line("Cache: ".$cfg['cache_dir']);
        } catch (Throwable $e) {
          $msg .= line("❌ WSAA fallo: ".$e->getMessage());
        }
      } else {
        $msg .= line("ℹ️ Saltando prueba WSAA: no se encontró afip_ws.php o el par CERT/KEY no es válido.");
      }
    }

  } catch (Throwable $e) {
    $msg .= "❌ Error: ".$e->getMessage()."\n";
  }
}

?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>OpenSSL – Generador AFIP</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;max-width:980px;margin:auto;padding:18px;color:#222}
fieldset{border:1px solid #ddd;border-radius:12px;padding:14px;margin:14px 0}
legend{color:#444;padding:0 6px}
label{display:block;margin:6px 0 2px;font-size:12px;color:#555}
input{width:100%;padding:8px;border:1px solid #ccc;border-radius:8px;font-size:14px}
.btn{display:inline-block;background:#111;color:#fff;border:0;border-radius:10px;padding:10px 14px;cursor:pointer;margin-top:8px}
pre{background:#0b0b0b;color:#d9ffd9;padding:12px;border-radius:12px;white-space:pre-wrap}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.note{font-size:12px;color:#666}
</style>
</head>
<body>
<h1>OpenSSL – Generador para AFIP</h1>

<form method="post">
  <fieldset>
    <legend>1) Generar KEY (RSA)</legend>
    <div class="grid2">
      <div><label>Ruta salida KEY</label><input name="key_path" value="keys/MiClavePrivada.key"></div>
      <div><label>Bits</label><input name="bits" value="2048"></div>
    </div>
    <div class="grid2">
      <div><label>Pass de la KEY (opcional)</label><input name="key_pass" value=""></div>
      <div></div>
    </div>
    <button class="btn" name="action" value="gen_key">Generar KEY</button>
  </fieldset>

  <fieldset>
    <legend>2) Generar CSR</legend>
    <div class="grid2">
      <div><label>KEY existente</label><input name="csr_key_path" value="keys/MiClavePrivada.key"></div>
      <div><label>Pass de la KEY (si tuviera)</label><input name="csr_key_pass" value=""></div>
    </div>
    <div class="grid2">
      <div><label>Salida CSR</label><input name="csr_out" value="keys/solicitud.csr"></div>
      <div><label>CN (Common Name)</label><input name="dn_CN" value="CUIT_20333982987"></div>
    </div>
    <div class="grid2">
      <div><label>O (Organization)</label><input name="dn_O" value="MiEmpresa"></div>
      <div><label>Email</label><input name="dn_email" value="facturacion@miempresa.com"></div>
    </div>
    <div class="grid2">
      <div><label>C (Country)</label><input name="dn_C" value="AR"></div>
      <div><label>ST (State/Prov.)</label><input name="dn_ST" value="Buenos Aires"></div>
    </div>
    <div class="grid2">
      <div><label>L (Locality)</label><input name="dn_L" value="CABA"></div>
      <div></div>
    </div>
    <button class="btn" name="action" value="gen_csr">Generar CSR</button>
    <p class="note">Subí el CSR a <b>AFIP &gt; Administración de Certificados Digitales</b> para emitir el <code>.crt</code>. Luego vinculá la “Aplicación” al servicio <b>WSFE</b> en <b>Administrador de Relaciones</b>.</p>
  </fieldset>

  <fieldset>
    <legend>3) Verificar par CERT/KEY</legend>
    <div class="grid2">
      <div><label>CERT (.crt/.pem)</label><input name="v_cert" value="keys/certificado.crt"></div>
      <div><label>KEY (.key)</label><input name="v_key" value="keys/MiClavePrivada.key"></div>
    </div>
    <div class="grid2">
      <div><label>Pass de la KEY (si tuviera)</label><input name="v_key_pass" value=""></div>
      <div></div>
    </div>
    <button class="btn" name="action" value="verify_pair">Verificar par</button>
  </fieldset>

  <fieldset>
    <legend>4) Info del certificado</legend>
    <div class="grid2">
      <div><label>CERT (.crt/.pem)</label><input name="i_cert" value="keys/certificado.crt"></div>
      <div></div>
    </div>
    <button class="btn" name="action" value="cert_info">Ver info</button>
  </fieldset>

  <fieldset>
    <legend>5) Exportar PKCS#12 (.p12)</legend>
    <div class="grid2">
      <div><label>CERT (.crt)</label><input name="p12_cert" value="keys/certificado.crt"></div>
      <div><label>KEY (.key)</label><input name="p12_key" value="keys/MiClavePrivada.key"></div>
    </div>
    <div class="grid2">
      <div><label>Salida .p12</label><input name="p12_out" value="keys/certificado.p12"></div>
      <div><label>Pass del .p12 (recomendado)</label><input name="p12_pass" value=""></div>
    </div>
    <div class="grid2">
      <div><label>Pass de la KEY (si tuviera)</label><input name="p12_key_pass" value=""></div>
      <div><label>Cadena intermedia (opcional .pem)</label><input name="p12_chain" value=""></div>
    </div>
    <button class="btn" name="action" value="export_p12">Exportar .p12</button>
    <p class="note">Usa la firma oficial de PHP (sin argument unpacking). Podés incluir certificados intermedios en “Cadena intermedia”.</p>
  </fieldset>

  <fieldset>
    <legend>6) Sanity Check WSAA (opcional)</legend>
    <p class="note">Verifica el par y, si existe <code>afip_ws.php</code> en esta carpeta, intenta obtener un TA con tus datos.</p>
    <div class="grid2">
      <div><label>CERT (.crt)</label><input name="s_cert" value="keys/certificado.crt"></div>
      <div><label>KEY (.key)</label><input name="s_key" value="keys/MiClavePrivada.key"></div>
    </div>
    <div class="grid2">
      <div><label>Pass de la KEY (si tuviera)</label><input name="s_key_pass" value=""></div>
      <div><label>Cache dir (TA)</label><input name="s_cache" value="<?= h(__DIR__.'/afip_cache_shared') ?>"></div>
    </div>
    <div class="grid2">
      <div><label>CUIT</label><input name="s_cuit" value="20333982987"></div>
      <div><label>Servicio</label><input name="s_service" value="wsfe"></div>
    </div>
    <div class="grid2">
      <div><label>Entorno</label>
        <select name="s_env">
          <option value="homo">Homologación</option>
          <option value="prod">Producción</option>
        </select>
      </div>
      <div></div>
    </div>
    <button class="btn" name="action" value="sanity_wsaa">Probar par + WSAA</button>
  </fieldset>
</form>

<?php if($msg): ?>
  <h3>Salida</h3>
  <pre><?= h($msg) ?></pre>
<?php endif; ?>

<h3>Guía rápida</h3>
<ul class="note">
  <li>Generá <b>KEY</b> y <b>CSR</b> (CN recomendado: <code>CUIT_&lt;tu_cuit&gt;</code>).</li>
  <li>Emití el <code>.crt</code> en AFIP y verificá el par.</li>
  <li>Exportá <code>.p12</code> si lo necesitás para otros entornos.</li>
  <li>Usá “Sanity Check WSAA” para confirmar que el combo CERT/KEY/Relación con WSFE funciona (si tenés <code>afip_ws.php</code>).</li>
</ul>
</body>
</html>
