<?php
/**
 * EXTRACTOR DE DATOS DESDE SQL SERVER
 * Extrae clientes, proveedores (y más) del backup restaurado y genera:
 *   - Archivos CSV por tabla
 *   - SQL INSERT listo para importar a MySQL
 *
 * PRE-REQUISITO: instalar extensión PDO_SQLSRV o usar ODBC
 *   1. Restaurar el .bak en SQL Server Express (localhost\SQLEXPRESS)
 *   2. Ajustar $config abajo con nombre de la base restaurada
 *   3. Abrir: http://localhost/sistemaxpollo/balmanz/extraer_sql_server.php
 */

// =====================================================================
// CONFIGURAR ACÁ
// =====================================================================
$config = [
  'servidor'    => $_GET['servidor'] ?? 'localhost\\SQLEXPRESS',
  'base'        => $_GET['base'] ?? 'nombre_de_tu_base',
  'usuario'     => $_GET['usuario'] ?? 'sa',
  'password'    => $_GET['password'] ?? '',
  'windows_auth'=> isset($_GET['windows_auth']) ? (filter_var($_GET['windows_auth'], FILTER_VALIDATE_BOOL) ? true : false) : true,
  'output_dir'  => __DIR__ . '/sql_export',
];

// Tablas a buscar (se analizan por nombre, no hay que saber el nombre exacto)
$tablasBuscadas = [
    'clientes'    => ['cliente', 'client', 'customer'],
    'proveedores' => ['proveedor', 'provider', 'supplier', 'vendor', 'proveedo'],
  'cuentas_corrientes' => ['ctacte', 'cuenta', 'corriente', 'saldo', 'deuda', 'movimiento'],
    'articulos'   => ['articulo', 'producto', 'product', 'item', 'stock'],
    'contactos'   => ['contacto', 'contact'],
];
// =====================================================================

@mkdir($config['output_dir'], 0777, true);

header('Content-Type: text/html; charset=utf-8');

function conectarSQLServer(array $cfg): PDO
{
    if ($cfg['windows_auth']) {
        $dsn = "sqlsrv:Server={$cfg['servidor']};Database={$cfg['base']};TrustServerCertificate=1";
        return new PDO($dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } else {
        $dsn = "sqlsrv:Server={$cfg['servidor']};Database={$cfg['base']};TrustServerCertificate=1";
        return new PDO($dsn, $cfg['usuario'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
}

function conectarODBC(array $cfg): PDO
{
    if ($cfg['windows_auth']) {
        $dsn = "odbc:Driver={SQL Server};Server={$cfg['servidor']};Database={$cfg['base']};Trusted_Connection=yes;";
    } else {
        $dsn = "odbc:Driver={SQL Server};Server={$cfg['servidor']};Database={$cfg['base']};UID={$cfg['usuario']};PWD={$cfg['password']};";
    }
    return new PDO($dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

function intentarConectar(array $cfg): array
{
    $drivers = PDO::getAvailableDrivers();
    $errores = [];

    if (in_array('sqlsrv', $drivers)) {
        try {
            $pdo = conectarSQLServer($cfg);
            return ['pdo' => $pdo, 'driver' => 'sqlsrv', 'error' => null];
        } catch (Exception $e) {
            $errores[] = "sqlsrv: " . $e->getMessage();
        }
    }

    if (in_array('odbc', $drivers)) {
        try {
            $pdo = conectarODBC($cfg);
            return ['pdo' => $pdo, 'driver' => 'odbc', 'error' => null];
        } catch (Exception $e) {
            $errores[] = "odbc: " . $e->getMessage();
        }
    }

    return ['pdo' => null, 'driver' => null, 'error' => implode(' | ', $errores) ?: 'No hay driver sqlsrv ni odbc disponible'];
}

function listarTablas(PDO $pdo): array
{
    $result = $pdo->query("SELECT TABLE_SCHEMA, TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_SCHEMA, TABLE_NAME");
    return $result->fetchAll(PDO::FETCH_ASSOC);
}

function tablaMatchea(string $nombre, array $palabras): bool
{
    $n = strtolower($nombre);
    foreach ($palabras as $p) {
        if (str_contains($n, strtolower($p))) return true;
    }
    return false;
}

function contarFilas(PDO $pdo, string $schema, string $tabla): int
{
    try {
        $r = $pdo->query("SELECT COUNT(*) FROM [$schema].[$tabla]");
        return (int)$r->fetchColumn();
    } catch (Exception $e) {
        return -1;
    }
}

function exportarTabla(PDO $pdo, string $schema, string $tabla, string $outputDir, int $limite = 0): array
{
    $sql  = "SELECT * FROM [$schema].[$tabla]" . ($limite > 0 ? " TOP $limite" : "");
    // SQL Server usa SELECT TOP n * ... no SELECT * ... LIMIT n
    if ($limite > 0) {
        $sql = "SELECT TOP $limite * FROM [$schema].[$tabla]";
    }

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        return ['rows' => 0, 'csv' => null, 'sql' => null];
    }

    $cols    = array_keys($rows[0]);
    $safeName = preg_replace('/[^a-zA-Z0-9_]/', '_', $tabla);

    // ----- CSV -----
    $csvFile = $outputDir . '/' . $safeName . '.csv';
    $fh = fopen($csvFile, 'w');
    // BOM para Excel con acentos
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, $cols, ';');
    foreach ($rows as $row) {
        fputcsv($fh, array_values($row), ';');
    }
    fclose($fh);

    // ----- SQL INSERT para MySQL -----
    $sqlFile = $outputDir . '/' . $safeName . '.sql';
    $fh = fopen($sqlFile, 'w');
    fwrite($fh, "-- Exportado desde SQL Server: $schema.$tabla\n");
    fwrite($fh, "-- Filas: " . count($rows) . "\n\n");
    fwrite($fh, "CREATE TABLE IF NOT EXISTS `$safeName` (\n");
    // columnas genéricas TEXT para compatibilidad
    $colDefs = array_map(fn($c) => "  `" . preg_replace('/[^a-zA-Z0-9_]/', '_', $c) . "` TEXT", $cols);
    fwrite($fh, implode(",\n", $colDefs) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n");

    $colsEscaped = implode(', ', array_map(fn($c) => '`' . preg_replace('/[^a-zA-Z0-9_]/', '_', $c) . '`', $cols));
    foreach ($rows as $row) {
        $vals = array_map(function($v) {
            if ($v === null) return 'NULL';
            return "'" . addslashes((string)$v) . "'";
        }, array_values($row));
        fwrite($fh, "INSERT INTO `$safeName` ($colsEscaped) VALUES (" . implode(', ', $vals) . ");\n");
    }
    fclose($fh);

    return ['rows' => count($rows), 'csv' => basename($csvFile), 'sql' => basename($sqlFile)];
}

// =====================================================================
// EJECUCIÓN
// =====================================================================
$exportar = isset($_GET['exportar']);
$tablaManual = $_GET['tabla'] ?? '';
$schemaManual = $_GET['schema'] ?? 'dbo';

$conn = intentarConectar($config);
$pdo  = $conn['pdo'];
$conectado = $pdo !== null;
$tablas = $conectado ? listarTablas($pdo) : [];

// Clasificar tablas
$tablasClasificadas = [];
foreach ($tablas as $t) {
    $cat = 'otras';
    foreach ($tablasBuscadas as $nombre => $palabras) {
        if (tablaMatchea($t['TABLE_NAME'], $palabras)) {
            $cat = $nombre;
            break;
        }
    }
    $tablasClasificadas[$cat][] = $t;
}

// Exportar pedido
$exportResult = [];
if ($exportar && $pdo && $tablaManual !== '') {
    $exportResult = exportarTabla($pdo, $schemaManual, $tablaManual, $config['output_dir']);
}

$exportMasivo = isset($_GET['exportar_todo']);
$exportMasivoResults = [];
if ($exportMasivo && $pdo) {
    foreach ($tablasBuscadas as $cat => $palabras) {
        if (!empty($tablasClasificadas[$cat])) {
            foreach ($tablasClasificadas[$cat] as $t) {
                $r = exportarTabla($pdo, $t['TABLE_SCHEMA'], $t['TABLE_NAME'], $config['output_dir']);
                $exportMasivoResults[] = ['tabla' => $t['TABLE_NAME'], 'schema' => $t['TABLE_SCHEMA'], 'cat' => $cat] + $r;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Extractor SQL Server → MySQL</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#1a1a2e;color:#e0e0e0;padding:20px}
.wrap{max-width:1000px;margin:0 auto}
h1{color:#a29bfe;margin-bottom:4px}
h2{color:#74b9ff;margin:20px 0 8px;font-size:1.05em;border-bottom:1px solid #333;padding-bottom:5px}
.sub{color:#888;font-size:.9em;margin-bottom:20px}
.card{background:#16213e;border-radius:10px;padding:18px;margin-bottom:14px}
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.82em;font-weight:600;margin:2px}
.ok{background:#00b894;color:#000}.fail{background:#d63031;color:#fff}
.warn{background:#fdcb6e;color:#000}.info{background:#0984e3;color:#fff}
.cat-clientes{background:#6c5ce7;color:#fff}
.cat-proveedores{background:#00cec9;color:#000}
.cat-articulos{background:#fdcb6e;color:#000}
.cat-otras{background:#636e72;color:#fff}
pre,code{background:#0f0f23;border-radius:5px;padding:3px 7px;font-size:.82em;border:1px solid #333}
pre{padding:12px;overflow-x:auto;white-space:pre-wrap;word-break:break-all;display:block}
table{width:100%;border-collapse:collapse;font-size:.88em}
th{background:#0f0f23;color:#74b9ff;padding:7px 10px;text-align:left}
td{padding:6px 10px;border-bottom:1px solid #1e2a4a}
tr:hover td{background:#1a2a40}
a.btn{display:inline-block;background:#6c5ce7;color:#fff;padding:7px 16px;border-radius:6px;text-decoration:none;font-size:.88em;font-weight:600;margin:2px}
a.btn:hover{background:#a29bfe;color:#000}
a.btn.green{background:#00b894;color:#000}
a.btn.orange{background:#e17055;color:#fff}
.col2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
input[type=text]{background:#0f0f23;border:1px solid #444;color:#fff;border-radius:5px;padding:7px 11px;font-size:.9em}
</style>
</head>
<body>
<div class="wrap">
  <h1>🗄️ Extractor SQL Server → MySQL</h1>
  <p class="sub">Buscá y exportá clientes, proveedores y más desde el backup restaurado</p>

  <!-- ESTADO CONEXIÓN -->
  <div class="card">
    <h2>🔌 Conexión a SQL Server</h2>
    <?php if ($conectado): ?>
      <span class="badge ok">✔ Conectado vía <?= htmlspecialchars($conn['driver']) ?></span>
      <span class="badge info">Base: <?= htmlspecialchars($config['base']) ?></span>
      <span class="badge info"><?= count($tablas) ?> tablas encontradas</span>
    <?php else: ?>
      <span class="badge fail">✘ No se pudo conectar</span>
      <pre style="margin-top:10px"><?= htmlspecialchars($conn['error'] ?? 'error desconocido') ?></pre>
      <div style="margin-top:14px;font-size:.88em;color:#ccc">
        <strong>Drivers PDO disponibles:</strong> <?= implode(', ', PDO::getAvailableDrivers()) ?: 'ninguno' ?><br><br>
        <strong>Si no aparece <code>sqlsrv</code> u <code>odbc</code>:</strong>
        <ol style="margin-top:8px;line-height:2;padding-left:20px">
          <li>Descargá <a href="https://learn.microsoft.com/es-es/sql/connect/php/download-drivers-php-sql-server" style="color:#74b9ff" target="_blank">Microsoft Drivers for PHP for SQL Server</a></li>
          <li>Copiá <code>php_pdo_sqlsrv_83_ts_x64.dll</code> a <code>C:\xampp\php\ext\</code></li>
          <li>Agregá <code>extension=php_pdo_sqlsrv_83_ts_x64.dll</code> en <code>php.ini</code></li>
          <li>Reiniciá Apache desde XAMPP Control Panel</li>
          <li>Alternativa sin driver: usá SSMS para exportar directamente a CSV (clic derecho tabla → Script → Export)</li>
        </ol>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($conectado): ?>

  <!-- EXPORTAR TODO DE CATEGORÍAS IMPORTANTES -->
  <div class="card">
    <h2>⚡ Exportar de un click</h2>
    <a class="btn green" href="?exportar_todo=1">
      ▼ Exportar TODAS las tablas de interés (clientes, proveedores, artículos)
    </a>
    <p style="font-size:.82em;color:#888;margin-top:8px">
      Genera archivos CSV y SQL INSERT en <code><?= htmlspecialchars($config['output_dir']) ?></code>
    </p>
    <?php if (!empty($exportMasivoResults)): ?>
      <table style="margin-top:12px">
        <thead><tr><th>Categoría</th><th>Tabla</th><th>Filas</th><th>CSV</th><th>SQL</th></tr></thead>
        <tbody>
        <?php foreach ($exportMasivoResults as $r): ?>
          <tr>
            <td><span class="badge cat-<?= $r['cat'] ?>"><?= $r['cat'] ?></span></td>
            <td><code><?= htmlspecialchars($r['schema']) ?>.<?= htmlspecialchars($r['tabla']) ?></code></td>
            <td><?= $r['rows'] > 0 ? $r['rows'] : '<span style="color:#e17055">vacía</span>' ?></td>
            <td><?= $r['csv'] ? '<span class="badge ok">✔ ' . htmlspecialchars($r['csv']) . '</span>' : '-' ?></td>
            <td><?= $r['sql'] ? '<span class="badge ok">✔ ' . htmlspecialchars($r['sql']) . '</span>' : '-' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- RESULTADO EXPORTACIÓN INDIVIDUAL -->
  <?php if ($exportar && $tablaManual !== ''): ?>
  <div class="card">
    <h2>📦 Resultado exportación: <?= htmlspecialchars($schemaManual) ?>.<?= htmlspecialchars($tablaManual) ?></h2>
    <?php if ($exportResult['rows'] > 0): ?>
      <span class="badge ok">✔ <?= $exportResult['rows'] ?> filas exportadas</span>
      <span class="badge info">CSV: <?= htmlspecialchars($exportResult['csv']) ?></span>
      <span class="badge info">SQL: <?= htmlspecialchars($exportResult['sql']) ?></span>
      <p style="font-size:.85em;color:#888;margin-top:8px">
        Archivos en: <code><?= htmlspecialchars($config['output_dir']) ?></code>
      </p>
    <?php else: ?>
      <span class="badge warn">⚠ La tabla está vacía o hubo un error</span>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- TABLAS POR CATEGORÍA -->
  <?php foreach ($tablasClasificadas as $cat => $lista): if (empty($lista) || $cat === 'otras') continue; ?>
  <div class="card">
    <h2>
      <span class="badge cat-<?= $cat ?>"><?= strtoupper($cat) ?></span>
      <?= count($lista) ?> tabla(s) encontrada(s)
    </h2>
    <table>
      <thead><tr><th>Schema</th><th>Tabla</th><th>Filas (aprox)</th><th>Acción</th></tr></thead>
      <tbody>
      <?php foreach ($lista as $t): ?>
        <?php $n = contarFilas($pdo, $t['TABLE_SCHEMA'], $t['TABLE_NAME']); ?>
        <tr>
          <td><?= htmlspecialchars($t['TABLE_SCHEMA']) ?></td>
          <td><strong><?= htmlspecialchars($t['TABLE_NAME']) ?></strong></td>
          <td><?= $n >= 0 ? $n : '<span style="color:#e17055">error</span>' ?></td>
          <td>
            <a class="btn" href="?exportar=1&schema=<?= urlencode($t['TABLE_SCHEMA']) ?>&tabla=<?= urlencode($t['TABLE_NAME']) ?>">
              ▼ Exportar
            </a>
            <a class="btn" style="background:#2d3436" href="?ver=1&schema=<?= urlencode($t['TABLE_SCHEMA']) ?>&tabla=<?= urlencode($t['TABLE_NAME']) ?>">
              👁 Vista previa
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endforeach; ?>

  <!-- VISTA PREVIA -->
  <?php if (isset($_GET['ver']) && isset($_GET['tabla']) && $pdo): ?>
  <?php
    $vSchema = $_GET['schema'] ?? 'dbo';
    $vTabla  = $_GET['tabla'] ?? '';
    try {
        $stmt    = $pdo->query("SELECT TOP 30 * FROM [" . str_replace(']', '', $vSchema) . "].[" . str_replace(']', '', $vTabla) . "]");
        $preview = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $preview = [];
        $previewErr = $e->getMessage();
    }
  ?>
  <div class="card">
    <h2>👁 Vista previa: <?= htmlspecialchars($vSchema) ?>.<?= htmlspecialchars($vTabla) ?> (primeras 30 filas)</h2>
    <?php if (!empty($preview)): ?>
    <div style="overflow-x:auto">
    <table>
      <thead><tr><?php foreach (array_keys($preview[0]) as $col): ?><th><?= htmlspecialchars($col) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($preview as $row): ?>
        <tr><?php foreach ($row as $v): ?><td><?= htmlspecialchars((string)($v ?? '')) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div style="margin-top:10px">
      <a class="btn green" href="?exportar=1&schema=<?= urlencode($vSchema) ?>&tabla=<?= urlencode($vTabla) ?>">
        ▼ Exportar tabla completa
      </a>
    </div>
    <?php else: ?>
      <span class="badge warn">Sin datos<?= isset($previewErr) ? ': ' . htmlspecialchars($previewErr) : '' ?></span>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- TODAS LAS TABLAS -->
  <div class="card">
    <h2>📋 Todas las tablas de la base (<?= count($tablas) ?>)</h2>
    <div style="max-height:400px;overflow-y:auto">
    <table>
      <thead><tr><th>Schema</th><th>Tabla</th><th>Categoría detectada</th><th>Acción</th></tr></thead>
      <tbody>
      <?php foreach ($tablas as $t):
        $cat = 'otras';
        foreach ($tablasBuscadas as $nombre => $palabras) {
            if (tablaMatchea($t['TABLE_NAME'], $palabras)) { $cat = $nombre; break; }
        }
      ?>
        <tr>
          <td><?= htmlspecialchars($t['TABLE_SCHEMA']) ?></td>
          <td><?= htmlspecialchars($t['TABLE_NAME']) ?></td>
          <td><span class="badge cat-<?= $cat ?>"><?= $cat ?></span></td>
          <td>
            <a class="btn" style="padding:4px 10px;font-size:.8em" href="?ver=1&schema=<?= urlencode($t['TABLE_SCHEMA']) ?>&tabla=<?= urlencode($t['TABLE_NAME']) ?>">👁 Ver</a>
            <a class="btn" style="padding:4px 10px;font-size:.8em;background:#2d3436" href="?exportar=1&schema=<?= urlencode($t['TABLE_SCHEMA']) ?>&tabla=<?= urlencode($t['TABLE_NAME']) ?>">▼</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <?php endif; // $conectado ?>

</div>
</body>
</html>
