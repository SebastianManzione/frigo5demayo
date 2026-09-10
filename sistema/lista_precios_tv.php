<?php
if (!headers_sent()) {
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  header('Expires: 0');
}
include('includes.php');

$tvIdRaw = strtolower(trim((string)($_GET['tv_id'] ?? '')));
$tvId = preg_match('/^[a-z0-9_-]{1,60}$/', $tvIdRaw) ? $tvIdRaw : '';
$tvHideHeader = isset($_GET['hide_header']) && (string)$_GET['hide_header'] === '1';
$tvTemaForzadoRaw = strtolower(trim((string)($_GET['tema'] ?? '')));
$tvTemaForzado = in_array($tvTemaForzadoRaw, ['oscuro', 'claro'], true) ? $tvTemaForzadoRaw : '';

// Sin tv_id no existe carpeta propia, así que la vista pública debe poder usar la multimedia global.
$tvMediaFuente = ($tvId !== '') ? 'propia' : 'global';
$balmanzCfgRaw = @file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'balmanz_config.json');
if ($balmanzCfgRaw !== false) {
  $balmanzCfgParsed = json_decode($balmanzCfgRaw, true);
  if (is_array($balmanzCfgParsed)) {
    $tvMediaFuente = strtolower(trim((string)($balmanzCfgParsed['tv_media_fuente'] ?? $tvMediaFuente)));
    if ($tvId !== '') {
      $tvsCfgParsed = is_array($balmanzCfgParsed['tvs'] ?? null) ? $balmanzCfgParsed['tvs'] : [];
      if (isset($tvsCfgParsed[$tvId]) && is_array($tvsCfgParsed[$tvId])) {
        $entryParsed = $tvsCfgParsed[$tvId];
        $overrideParsed = (isset($entryParsed['config']) && is_array($entryParsed['config'])) ? $entryParsed['config'] : $entryParsed;
        if (isset($overrideParsed['tv_media_fuente'])) {
          $tvMediaFuente = strtolower(trim((string)$overrideParsed['tv_media_fuente']));
        }
      }
    }
  }
}
if (!in_array($tvMediaFuente, ['propia', 'global', 'ambas', 'ninguna'], true)) {
  $tvMediaFuente = ($tvId !== '') ? 'propia' : 'global';
}
if ($tvId === '' && $tvMediaFuente === 'propia') {
  $tvMediaFuente = 'global';
}

$tvModo = 'precios';
$tvTurneroSpotlightMsBoot = 6000;
if ($balmanzCfgRaw !== false) {
  $balmanzCfgParsedModo = json_decode($balmanzCfgRaw, true);
  if (is_array($balmanzCfgParsedModo)) {
    $tvModo = strtolower(trim((string)($balmanzCfgParsedModo['tv_modo'] ?? 'precios')));
    $tvTurneroSpotlightMsBoot = max(2500, min(12000, (int)($balmanzCfgParsedModo['turnero_spotlight_ms'] ?? 6000)));

    // Si la URL no trae tv_id, usar la TV principal (tv_default_id).
    $tvIdParaModo = $tvId;
    if ($tvIdParaModo === '') {
      $tvIdParaModo = strtolower(trim((string)($balmanzCfgParsedModo['tv_default_id'] ?? 'default')));
      if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvIdParaModo)) {
        $tvIdParaModo = 'default';
      }
    }

    $tvsCfgModo = is_array($balmanzCfgParsedModo['tvs'] ?? null) ? $balmanzCfgParsedModo['tvs'] : [];
    if ($tvIdParaModo !== '' && isset($tvsCfgModo[$tvIdParaModo]) && is_array($tvsCfgModo[$tvIdParaModo])) {
      $entryModo = $tvsCfgModo[$tvIdParaModo];
      $overrideModo = (isset($entryModo['config']) && is_array($entryModo['config'])) ? $entryModo['config'] : $entryModo;
      if (isset($overrideModo['tv_modo'])) {
        $tvModo = strtolower(trim((string)$overrideModo['tv_modo']));
      } elseif (!empty($overrideModo['tv_turnero_activo'])) {
        // Compat: configs viejas sin tv_modo pero con turnero activo.
        $tvModo = 'ambos';
      }
      if (isset($overrideModo['tv_turnero_spotlight_ms'])) {
        $tvTurneroSpotlightMsBoot = max(2500, min(12000, (int)$overrideModo['tv_turnero_spotlight_ms']));
      }
    }
  }
}
if (!in_array($tvModo, ['precios', 'ambos', 'precios_turnero', 'turnero'], true)) {
  $tvModo = 'precios';
}
if ($tvModo === 'turnero') {
  $redirectQs = $_SERVER['QUERY_STRING'] ?? '';
  header('Location: turnero_pantalla.php' . ($redirectQs !== '' ? '?' . $redirectQs : ''));
  exit;
}
// Turnero integrado en lista: spotlight al llamar (con o sin widget de últimos turnos).
$tvTurneroEnLista = in_array($tvModo, ['ambos', 'precios_turnero'], true);
$tvTurneroWidgetVisible = ($tvModo === 'ambos');
if (isset($_GET['turnero']) && (string)$_GET['turnero'] === '1') {
  $tvTurneroEnLista = true;
}

$tvSpotBaseDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tv_spotlight';
$tvSpotDirs = [];
if ($tvId !== '') {
  if ($tvMediaFuente === 'propia' || $tvMediaFuente === 'ambas') {
    $tvSpotDirs[] = [
      'dir' => $tvSpotBaseDir . DIRECTORY_SEPARATOR . $tvId,
      'url' => 'uploads/tv_spotlight/' . rawurlencode($tvId) . '/',
    ];
  }
}
if ($tvMediaFuente === 'global' || $tvMediaFuente === 'ambas') {
  $tvSpotDirs[] = [
    'dir' => $tvSpotBaseDir . DIRECTORY_SEPARATOR . 'global',
    'url' => 'uploads/tv_spotlight/global/',
  ];
}

$tvSpotAllowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'ogv', 'mov'];
$tvSpotVideo = ['mp4', 'webm', 'ogv', 'mov'];
$tvSpotMedia = [];

foreach ($tvSpotDirs as $tvSpotSource) {
  $tvSpotDir = (string)($tvSpotSource['dir'] ?? '');
  $tvSpotUrlBase = (string)($tvSpotSource['url'] ?? 'uploads/tv_spotlight/');
  if (!is_dir($tvSpotDir)) continue;

  $files = scandir($tvSpotDir);
  if (!is_array($files)) continue;

  foreach ($files as $f) {
    if ($f === '.' || $f === '..') continue;
    $abs = $tvSpotDir . DIRECTORY_SEPARATOR . $f;
    if (!is_file($abs)) continue;
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (!in_array($ext, $tvSpotAllowed, true)) continue;

    $base = pathinfo($f, PATHINFO_FILENAME);
    $base = str_replace(['_', '-'], ' ', (string)$base);

    $item = [
      'tipo_contenido' => in_array($ext, $tvSpotVideo, true) ? 'media_video' : 'media_imagen',
      'nombre' => trim((string)$base) !== '' ? trim((string)$base) : 'Promoción especial',
      'precio' => null,
      'precio_anterior' => null,
      'unidad' => '',
      'categoria' => 'Promoción',
      'foto_url' => $tvSpotUrlBase . rawurlencode($f),
      'oferta' => true,
      'destacado' => false,
      'fecha' => (int)@filemtime($abs),
    ];

    $key = md5((string)$item['foto_url']);
    if (!isset($tvSpotMedia[$key])) {
      $tvSpotMedia[$key] = $item;
    }
  }
}

if (!empty($tvSpotMedia)) {
  $tvSpotMedia = array_values($tvSpotMedia);
}

usort($tvSpotMedia, function($a, $b) {
  return ($b['fecha'] ?? 0) <=> ($a['fecha'] ?? 0);
});

$tvSpotMediaJs = array_map(function($it) {
  unset($it['fecha']);
  return $it;
}, $tvSpotMedia);
?>

<style>
:root {
  --tv-vh: 1vh;
  --bg: #060606;
  --panel: #111111;
  --card: #181818;
  --card-hover: #202020;
  --border: rgba(203,160,72,.35);
  --text: #f3ecd2;
  --muted: #c9bb8a;
  --accent: #d9b45f;
  --good: #34d399;
  --offer: #e7c46f;
  --offer-bg: rgba(203,160,72,.16);
  --offer-border: rgba(203,160,72,.42);
  --dest: #e9d8a6;
  --dest-bg: rgba(233,216,166,.14);
  --dest-border: rgba(233,216,166,.38);
}

body.tv-theme-claro {
  --bg: #f3f6fb;
  --panel: #ffffff;
  --card: #ffffff;
  --card-hover: #eef3fb;
  --border: rgba(12,52,102,.16);
  --text: #0f2747;
  --muted: #4f6789;
  --accent: #0d6efd;
  --good: #198754;
  --offer: #d9480f;
  --offer-bg: rgba(217,72,15,.08);
  --offer-border: rgba(217,72,15,.24);
  --dest: #0d6efd;
  --dest-bg: rgba(13,110,253,.08);
  --dest-border: rgba(13,110,253,.24);
}

body.tv-theme-claro .tv-wrap {
  background:
    radial-gradient(circle at 8% 14%, rgba(255,213,79,.18), transparent 34%),
    radial-gradient(circle at 90% 82%, rgba(13,110,253,.08), transparent 36%),
    radial-gradient(circle at 50% -10%, rgba(25,135,84,.08), transparent 42%),
    var(--bg);
}

body.tv-theme-claro .tv-header {
  background: linear-gradient(180deg, rgba(255,255,255,.96), rgba(247,250,255,.88));
  box-shadow: 0 8px 20px rgba(32, 67, 120, .08);
}

body.tv-theme-claro .tv-lista {
  background: rgba(255,255,255,.92);
  box-shadow: 0 12px 28px rgba(39, 74, 128, .08);
}

body.tv-theme-claro .tv-lista thead th {
  background: linear-gradient(180deg, #e9f1ff, #dce9ff);
  color: #23406b;
}

body.tv-theme-claro .tv-lista tbody tr:nth-child(odd) {
  background: rgba(13,110,253,.03);
}

body.tv-theme-claro .tv-lista tbody tr.oferta-row {
  background: linear-gradient(90deg, rgba(217,72,15,.12), rgba(255,255,255,.88));
}

body.tv-theme-claro .tv-lista tbody tr.destacado-row:not(.oferta-row) {
  background: linear-gradient(90deg, rgba(13,110,253,.09), rgba(255,255,255,.92));
}

body.tv-theme-claro .tv-lista tbody tr.oferta-row td:first-child {
  box-shadow: inset 6px 0 0 #ff7a1a;
}

body.tv-theme-claro .tv-lista tbody tr.destacado-row:not(.oferta-row) td:first-child {
  box-shadow: inset 6px 0 0 #0d6efd;
}

body.tv-theme-claro .tv-lista tbody tr.cat-row td {
  background: linear-gradient(180deg, #dce9ff, #cfe1ff) !important;
  color: #173765;
}

body.tv-theme-claro .tv-cat-icon {
  color: #d9480f;
  text-shadow: none;
}

body.tv-theme-claro .tv-precio-meta {
  color: #56729c;
}

body.tv-theme-claro .tv-footer {
  background: rgba(255,255,255,.82);
}

body.tv-theme-claro .tv-spotlight {
  background: rgba(241, 245, 252, .82);
  backdrop-filter: blur(6px);
}

body.tv-theme-claro .tv-spotlight-card {
  background: linear-gradient(180deg, rgba(255,255,255,.98), rgba(243,247,255,.96));
  border-color: rgba(13,110,253,.14);
  box-shadow: 0 26px 70px rgba(35, 64, 107, .14);
}

body.tv-theme-claro .tv-spotlight-media {
  background: linear-gradient(145deg, rgba(13,110,253,.06), rgba(255,255,255,.94));
  border-color: rgba(13,110,253,.16);
}

body.tv-theme-claro .tv-spotlight-media-fallback {
  color: #8aa6cf;
  opacity: .8;
}

body.tv-theme-claro .tv-spotlight-tag {
  color: #fff;
  background: linear-gradient(90deg, #d9480f, #ff922b);
}

body.tv-theme-claro .tv-spotlight.is-offer {
  background: rgba(255, 244, 235, .9);
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-card {
  background: linear-gradient(135deg, rgba(255,255,255,.98), rgba(255,244,235,.98) 46%, rgba(255,232,214,.96));
  border-color: rgba(217,72,15,.22);
  box-shadow: 0 28px 74px rgba(217, 72, 15, .18);
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-media {
  background: linear-gradient(145deg, rgba(255,122,26,.12), rgba(255,255,255,.96));
  border-color: rgba(217,72,15,.22);
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-tag {
  background: linear-gradient(90deg, #d9480f, #ff7a1a, #ffb347);
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-price {
  color: #d9480f;
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-name {
  color: #7a2e12;
}

body.tv-theme-claro .tv-spotlight.is-destacado .tv-spotlight-card {
  background: linear-gradient(135deg, rgba(255,255,255,.98), rgba(241,247,255,.98) 48%, rgba(226,239,255,.95));
  border-color: rgba(13,110,253,.18);
}

body.tv-theme-claro .tv-spotlight.is-destacado .tv-spotlight-media {
  background: linear-gradient(145deg, rgba(13,110,253,.10), rgba(255,255,255,.96));
}

body.tv-theme-claro .tv-spotlight.is-destacado .tv-spotlight-tag {
  background: linear-gradient(90deg, #0d6efd, #3b82f6, #60a5fa);
}

body.tv-theme-claro .tv-spotlight-name {
  color: #173765;
}

body.tv-theme-claro .tv-spotlight-price {
  color: #0d6efd;
}

body.tv-theme-claro .tv-spotlight-old {
  color: #4f6789;
  font-weight: 800;
}

body.tv-theme-claro .tv-spotlight-meta {
  color: #35537e;
  font-weight: 900;
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-old {
  color: #8f3a1a;
  font-weight: 900;
}

body.tv-theme-claro .tv-spotlight.is-offer .tv-spotlight-meta {
  color: #6b2b12;
  font-weight: 900;
  background: rgba(255, 122, 26, .16);
  border: 1px solid rgba(217,72,15,.28);
  box-shadow: 0 8px 24px rgba(217,72,15,.12);
}

* { box-sizing: border-box; margin: 0; padding: 0; }

.main-header, .main-sidebar, .control-sidebar, .main-footer, .navbar, .content-header { display: none !important; }
.content-wrapper { margin: 0 !important; padding: 0 !important; min-height: 100vh !important; min-height: 100dvh !important; min-height: calc(var(--tv-vh) * 100) !important; height: 100vh !important; height: 100dvh !important; height: calc(var(--tv-vh) * 100) !important; overflow: hidden !important; }

body, html { background: var(--bg); height: 100vh; height: 100dvh; height: calc(var(--tv-vh) * 100); overflow: hidden; }

.tv-wrap {
  height: 100vh;
  height: 100dvh;
  height: calc(var(--tv-vh) * 100);
  min-height: 100vh;
  min-height: 100dvh;
  min-height: calc(var(--tv-vh) * 100);
  background:
    radial-gradient(circle at 8% 14%, rgba(203,160,72,.20), transparent 36%),
    radial-gradient(circle at 90% 82%, rgba(170,130,58,.10), transparent 36%),
    radial-gradient(circle at 50% -10%, rgba(233,216,166,.14), transparent 46%),
    var(--bg);
  color: var(--text);
  font-family: "Segoe UI", Tahoma, sans-serif;
  display: flex;
  flex-direction: column;
  position: relative;
}

/* HEADER */
.tv-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 16px;
  border-bottom: 1px solid var(--border);
  background: linear-gradient(180deg, rgba(25,25,25,.96), rgba(12,12,12,.92));
  box-shadow: 0 8px 22px rgba(0,0,0,.45);
  flex-shrink: 0;
}
.tv-header-left {
  display: flex;
  align-items: center;
  gap: 0;
  min-width: 0;
}
.tv-header-logo {
  height: 58px;
  width: auto;
  max-width: 260px;
  object-fit: contain;
  display: block;
}
.tv-header-title {
  font-size: 30px;
  font-weight: 900;
  letter-spacing: .02em;
  color: var(--accent);
  text-shadow: 0 0 18px rgba(255,213,79,.25);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.tv-header-right {
  text-align: right;
  color: var(--muted);
}
.tv-header-time {
  font-size: 21px;
  font-weight: 900;
  color: var(--text);
  line-height: 1;
}
.tv-header-date {
  margin-top: 2px;
  font-size: 12px;
  text-transform: capitalize;
}
.tv-header-weather {
  margin-top: 2px;
  font-size: 11px;
  color: var(--muted);
  letter-spacing: .04em;
  text-transform: uppercase;
  min-height: 14px;
}

@media (max-width: 1366px), (max-height: 820px) {
  .tv-header {
    padding: 6px 12px;
  }
  .tv-header-logo {
    height: 48px;
    max-width: 220px;
  }
  .tv-header-time {
    font-size: 18px;
  }
  .tv-header-date {
    font-size: 11px;
  }
  .tv-header-weather {
    font-size: 10px;
    min-height: 12px;
  }
}

@media (max-height: 700px) {
  .tv-header {
    padding: 5px 10px;
  }
  .tv-header-logo {
    height: 42px;
    max-width: 190px;
  }
  .tv-header-time {
    font-size: 16px;
  }
  .tv-header-date {
    margin-top: 1px;
    font-size: 10px;
  }
  .tv-header-weather {
    display: none;
  }
}

<?php if ($tvHideHeader): ?>
.tv-header { display: none !important; }
.tv-header-weather { display: none !important; }
.tv-body { padding-top: 10px !important; }
<?php endif; ?>

/* BODY */
.tv-body {
  flex: 1;
  min-height: 0;
  padding: 14px 20px 10px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 16px;
  position: relative;
}

.tv-list-container {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.tv-footer {
  flex-shrink: 0;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-top: 1px solid var(--border);
  color: var(--muted);
  font-size: 13px;
  letter-spacing: .04em;
  background: rgba(255,255,255,.03);
}
.tv-footer strong {
  color: var(--accent);
  margin-left: 6px;
}

.tv-marquee {
  flex-shrink: 0;
  height: 44px;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: linear-gradient(90deg, rgba(203,160,72,.26), rgba(120,92,34,.22));
  display: none;
  align-items: center;
  overflow: hidden;
  position: relative;
}
.tv-marquee.visible {
  display: flex;
}
.tv-marquee-icon {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 56px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #f7e5b1;
  font-size: 18px;
  background: linear-gradient(90deg, rgba(0,0,0,.36), rgba(0,0,0,.08));
  border-right: 1px solid rgba(233,216,166,.28);
  z-index: 2;
  animation: marqueePulse 1.9s ease-in-out infinite;
}
.tv-marquee-track {
  display: inline-flex;
  white-space: nowrap;
  will-change: transform;
  animation: marqueeMove var(--marq-duration, 36s) linear infinite;
  color: #fff2cc;
  font-size: 16px;
  font-weight: 800;
  letter-spacing: .04em;
  text-shadow: 0 1px 6px rgba(0,0,0,.28);
  padding-left: 72px;
}
.tv-marquee-track .m-msg {
  display: inline-flex;
  align-items: center;
  padding-right: 50vw;
}
.tv-marquee-track .m-msg.noticia {
  color: #fff4cf;
}
.tv-marquee-track .m-label {
  display: inline-flex;
  align-items: center;
  margin-right: 12px;
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(12,12,12,.42);
  border: 1px solid rgba(233,216,166,.28);
  font-size: 12px;
  font-weight: 900;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: #f8df9c;
}
@keyframes marqueeMove {
  from { transform: translateX(0); }
  to { transform: translateX(-50%); }
}

@keyframes marqueePulse {
  0%, 100% { transform: scale(1); opacity: .92; }
  50% { transform: scale(1.08); opacity: 1; }
}

body.tv-theme-claro .tv-marquee {
  background: linear-gradient(90deg, #ffe8d7, #e8f1ff);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.85);
}

body.tv-theme-claro .tv-marquee-icon {
  color: #d9480f;
  background: linear-gradient(90deg, rgba(255,255,255,.65), rgba(255,255,255,.2));
  border-right-color: rgba(23,55,101,.18);
}

body.tv-theme-claro .tv-marquee-track {
  color: #173765;
  text-shadow: none;
}

body.tv-theme-claro .tv-marquee-track .m-dot {
  color: #d9480f;
}

/* OFERTAS BANNER */
.ofertas-banner {
  display: none;
  flex-direction: column;
  gap: 8px;
}
.ofertas-banner.visible { display: flex; }
.ofertas-title {
  font-size: 13px;
  font-weight: 800;
  color: var(--offer);
  text-transform: uppercase;
  letter-spacing: .1em;
}
.ofertas-row {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

/* GRID */
.tv-grid {
  display: block;
  overflow-y: auto;
  overflow-x: hidden;
  flex: 1;
  min-height: 0;
  scrollbar-width: none;
}
.tv-grid::-webkit-scrollbar { display: none; }

/* LISTA */
.tv-lista {
  width: 100%;
  border-collapse: collapse;
  background: rgba(255,255,255,.03);
  border: 1px solid var(--border);
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 12px 30px rgba(0,0,0,.3);
}
.tv-lista thead th {
  position: sticky;
  top: 0;
  z-index: 3;
  background: linear-gradient(180deg, #2a210f, #1b1409);
  color: #f0dfad;
  font-size: 14px;
  text-transform: uppercase;
  letter-spacing: .08em;
  padding: 10px 8px;
  border-bottom: 1px solid var(--border);
  text-align: left;
}
.tv-lista tbody td {
  padding: 10px 8px;
  border-bottom: 1px solid rgba(255,255,255,.09);
  font-size: 20px;
  color: var(--text);
  vertical-align: middle;
}
.tv-lista tbody tr:nth-child(odd) { background: rgba(255,255,255,.02); }
.tv-lista tbody tr.oferta-row { background: linear-gradient(90deg, rgba(203,160,72,.20), rgba(203,160,72,.08)); }
.tv-lista tbody tr.destacado-row:not(.oferta-row) { background: linear-gradient(90deg, rgba(233,216,166,.17), rgba(233,216,166,.05)); }
.tv-lista tbody tr.oferta-row td:first-child { box-shadow: inset 6px 0 0 #cba048; }
.tv-lista tbody tr.destacado-row:not(.oferta-row) td:first-child { box-shadow: inset 6px 0 0 #e9d8a6; }
.tv-lista tbody tr.cat-row td {
  background: linear-gradient(180deg, #2a210f, #1c1508) !important;
  color: #fff2cc;
  font-size: 18px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .08em;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  padding: 10px 8px;
}
.tv-cat-icon {
  display: inline-block;
  width: 30px;
  text-align: center;
  margin-right: 8px;
  color: #e8cc88;
  text-shadow: 0 0 12px rgba(232,204,136,.22);
}
.tv-prod-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.tv-prod-thumb {
  width: 52px;
  height: 52px;
  border-radius: 8px;
  object-fit: contain;
  object-position: center;
  background: rgba(255,255,255,.16);
  border: 1px solid var(--border);
  padding: 3px;
  flex: 0 0 auto;
}
.tv-prod {
  font-weight: 900;
  font-size: 32px;
  line-height: 1.1;
  min-width: 0;
  overflow-wrap: anywhere;
  word-break: break-word;
}
.tv-cat { color: var(--muted); font-size: 14px; margin-top: 4px; }
.tv-precio {
  display: inline-block;
  max-width: 100%;
  font-size: 38px;
  font-weight: 900;
  color: var(--accent);
  white-space: nowrap;
  overflow-wrap: normal;
  word-break: keep-all;
  text-wrap: nowrap;
  line-height: 1;
}
.tv-precio-line {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  flex-wrap: nowrap;
  white-space: nowrap;
}
.tv-precio-old { font-size: 18px; color: var(--muted); text-decoration: line-through; margin-left: 10px; white-space: nowrap; text-wrap: nowrap; }
.tv-precio-meta { font-size: 12px; color: var(--muted); margin-top: 0; letter-spacing: .04em; text-transform: uppercase; line-height: 1.2; }

body.tv-theme-claro .tv-prod-thumb {
  background: rgba(255,255,255,.92);
}

/* PRODUCT CARD */
.prod-card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 12px 14px;
  transition: transform .15s ease;
  position: relative;
  overflow: hidden;
}
.prod-card.oferta {
  background: var(--offer-bg);
  border-color: var(--offer-border);
}
.prod-card.destacado:not(.oferta) {
  background: var(--dest-bg);
  border-color: var(--dest-border);
}
.prod-tag {
  position: absolute;
  top: 8px;
  right: 8px;
  font-size: 9px;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .08em;
  padding: 2px 7px;
  border-radius: 999px;
}
.prod-tag.oferta-tag { background: var(--offer); color: #fff; }
.prod-tag.dest-tag { background: var(--dest); color: #fff; }

.prod-name {
  font-size: 15px;
  font-weight: 800;
  line-height: 1.2;
  padding-right: 30px;
  color: var(--text);
}
.prod-desc {
  font-size: 11px;
  color: var(--muted);
  margin-top: 3px;
  line-height: 1.3;
}
.prod-precio-box {
  margin-top: 10px;
  display: flex;
  align-items: baseline;
  gap: 8px;
}
.prod-precio {
  font-size: 24px;
  font-weight: 900;
  color: var(--accent);
  line-height: 1;
}
.prod-card.oferta .prod-precio { color: var(--offer); }
.prod-precio-old {
  font-size: 13px;
  color: var(--muted);
  text-decoration: line-through;
}
.prod-desc-ko {
  font-size: 10px;
  color: var(--good);
  margin-top: 4px;
  font-weight: 700;
}

/* LOADING */
.tv-loading {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  gap: 14px;
  color: var(--muted);
  font-size: 18px;
}
.spinner {
  width: 48px;
  height: 48px;
  border: 4px solid var(--border);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin .7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* SPOTLIGHT */
.tv-spotlight {
  position: fixed;
  left: 0;
  right: 0;
  top: 0;
  bottom: 0;
  --spot-zoom-scale: 1.14;
  --spot-zoom-duration: 7.2s;
  z-index: 9999;
  display: none;
  align-items: center;
  justify-content: center;
  background: rgba(8, 8, 8, .96);
  backdrop-filter: blur(4px);
  overflow: hidden;
  padding: 0;
}
.tv-spotlight.show { display: flex; }

/* Turnero integrado en lista de precios (Optimizado GPU para TV Box) */
.tv-turnero-widget {
  position: fixed;
  right: 14px;
  top: 78px;
  bottom: auto;
  z-index: 10050;
  width: min(300px, 36vw);
  background: #111111;
  border: 2px solid rgba(217,180,95,.55);
  border-radius: 14px;
  box-shadow: 0 14px 36px rgba(0,0,0,.6);
  color: #f3ecd2;
  padding: 10px 12px;
  display: none;
  transform: translateZ(0);
}
.tv-turnero-widget.show { display: block; }
body.tv-theme-claro .tv-turnero-widget {
  background: #ffffff;
  color: #2b2418;
  border-color: rgba(168,116,29,.35);
}
.tv-turnero-widget-title {
  font-size: .72rem;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: #d9b45f;
  font-weight: 800;
  margin-bottom: 6px;
}
.tv-turnero-widget-list { display: grid; gap: 5px; }
.tv-turnero-widget-item {
  display: grid;
  grid-template-columns: 52px 1fr;
  gap: 8px;
  align-items: center;
  padding: 5px 6px;
  border-radius: 8px;
  background: rgba(255,255,255,.05);
}
.tv-turnero-widget-item .num {
  font-size: 1.35rem;
  font-weight: 900;
  color: #d9b45f;
  text-align: center;
  line-height: 1;
}
.tv-turnero-widget-item .meta {
  font-size: .78rem;
  font-weight: 700;
  line-height: 1.15;
}
.tv-turnero-widget-item .meta small {
  display: block;
  font-weight: 500;
  opacity: .7;
  font-size: .68rem;
}
.tv-turnero-widget-empty {
  font-size: .8rem;
  opacity: .65;
  padding: 4px 0;
}

.tv-turnero-spotlight {
  position: fixed;
  inset: 0;
  z-index: 12000;
  display: none;
  align-items: center;
  justify-content: center;
  background: #050505;
  padding: 2rem;
  transform: translateZ(0);
}
.tv-turnero-spotlight.show { display: flex; }
body.tv-android .tv-turnero-spotlight {
  background: #050505;
}
body.tv-android .tv-spotlight.show {
  background: #080808;
}
.tv-turnero-spotlight-card {
  text-align: center;
  color: #f3ecd2;
  animation: turneroSpotIn .35s ease-out;
}
@keyframes turneroSpotIn {
  from { transform: scale(.86); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}
.tv-turnero-spotlight-tag {
  font-size: clamp(1rem, 2.2vw, 1.6rem);
  letter-spacing: .14em;
  text-transform: uppercase;
  color: #d9b45f;
  font-weight: 800;
  margin-bottom: .6rem;
}
.tv-turnero-spotlight-num {
  font-size: clamp(6rem, 22vw, 16rem);
  font-weight: 900;
  line-height: .9;
  color: #ffe08a;
  text-shadow: 0 0 40px rgba(217,180,95,.35);
}
.tv-turnero-spotlight-balanza {
  margin-top: .7rem;
  font-size: clamp(1.4rem, 3.5vw, 2.8rem);
  font-weight: 800;
  letter-spacing: .04em;
}

/* Android WebView: NUNCA ocultar la lista con visibility:hidden.
   En la app Android esa propiedad a veces no se restaura y queda
   pantalla en blanco con solo "Últimos turnos". Los overlays ya cubren. */

body.tv-performance-lite .tv-spotlight {
  backdrop-filter: none;
  background: rgba(8,8,8,.985);
}

body.tv-performance-lite .tv-spotlight::before,
body.tv-performance-lite .tv-spotlight::after,
body.tv-performance-lite .tv-spotlight-card::before,
body.tv-performance-lite .tv-spotlight-media-bg {
  display: none !important;
}

body.tv-performance-lite .tv-spotlight-card {
  box-shadow: none;
}

body.tv-performance-lite .tv-spotlight.show .tv-spotlight-card {
  animation: spotIn .24s ease-out forwards;
}

body.tv-performance-lite .tv-spotlight.show .tv-spotlight-media img,
body.tv-performance-lite .tv-spotlight.show .tv-spotlight-media video,
body.tv-performance-lite .tv-spotlight.is-product .tv-spotlight-media img {
  animation: none !important;
  transform: none !important;
}

.tv-spotlight::before,
.tv-spotlight::after {
  content: "";
  position: absolute;
  width: 62vmax;
  height: 62vmax;
  border-radius: 50%;
  pointer-events: none;
  opacity: 0;
  transition: opacity .35s ease;
}
.tv-spotlight::before {
  left: -16vmax;
  top: -14vmax;
  background: radial-gradient(circle, rgba(203,160,72,.22) 0%, rgba(203,160,72,.05) 42%, transparent 72%);
}
.tv-spotlight::after {
  right: -18vmax;
  bottom: -16vmax;
  background: radial-gradient(circle, rgba(233,216,166,.14) 0%, rgba(233,216,166,.04) 44%, transparent 74%);
}
.tv-spotlight.show::before,
.tv-spotlight.show::after {
  opacity: 1;
  animation: spotAura 8s ease-in-out infinite alternate;
}
.tv-spotlight.is-offer {
  background: radial-gradient(circle at center, rgba(203,160,72,.14), rgba(8,8,8,.92));
}
.tv-spotlight.is-destacado {
  background: radial-gradient(circle at center, rgba(233,216,166,.10), rgba(8,8,8,.90));
}
.tv-spotlight-card {
  width: 100vw;
  height: 100vh;
  max-height: 100vh;
  border-radius: 0;
  border: 0;
  background: linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.04));
  box-shadow: 0 30px 90px rgba(0,0,0,.45);
  padding: clamp(10px, 1.4vh, 18px);
  display: grid;
  grid-template-columns: minmax(0, 64%) minmax(420px, 36%);
  gap: clamp(10px, 1.2vw, 18px);
  align-items: center;
  transform: translateY(20px) scale(.98);
  opacity: 0;
  position: relative;
  overflow: hidden;
}
.tv-spotlight-card::before {
  content: "";
  position: absolute;
  inset: -30% auto auto -45%;
  width: 55%;
  height: 180%;
  background: linear-gradient(100deg, transparent 0%, rgba(255,255,255,.22) 50%, transparent 100%);
  transform: translateX(-130%) rotate(8deg);
  pointer-events: none;
  opacity: 0;
}
.tv-spotlight.show .tv-spotlight-card {
  animation: spotIn .62s cubic-bezier(.2,.85,.28,1) forwards, spotFloat 4.8s ease-in-out .62s infinite alternate;
}
.tv-spotlight.show .tv-spotlight-card::before {
  opacity: .75;
  animation: spotShine 1.4s ease .18s both;
}
.tv-spotlight-media {
  width: 100%;
  aspect-ratio: auto;
  min-height: calc(100vh - clamp(90px, 11vh, 150px));
  height: calc(100vh - clamp(90px, 11vh, 150px));
  border-radius: 10px;
  overflow: hidden;
  border: 1px solid var(--border);
  background: linear-gradient(145deg, rgba(255,255,255,.12), rgba(255,255,255,.03));
  display: flex;
  align-items: center;
  justify-content: center;
}
.tv-spotlight-media-bg {
  position: absolute;
  inset: -8%;
  background: center / cover no-repeat;
  filter: blur(18px) brightness(.38) saturate(.6);
  pointer-events: none;
  z-index: 0;
}
.tv-spotlight-media img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: 100%;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  object-position: center;
  display: block;
  padding: 0;
  transform: none;
  animation: none;
}

.tv-spotlight.is-product .tv-spotlight-media img {
  transform: scale(1.04);
}
.tv-spotlight-media-fallback {
  font-size: clamp(42px, 8vw, 76px);
  color: var(--muted);
  opacity: .65;
}
.tv-spotlight-content {
  text-align: left;
  min-width: 0;
  max-width: 100%;
  overflow: visible;
}
.tv-spotlight-tag {
  display: inline-block;
  margin-bottom: 14px;
  border-radius: 999px;
  padding: 10px 22px;
  font-size: 18px;
  font-weight: 900;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: #fff;
  background: linear-gradient(90deg, #8f6f2e, #cba048, #e9d8a6);
  transform: translateY(10px);
  opacity: 0;
}
.tv-spotlight.is-offer .tv-spotlight-card {
  border-color: rgba(203,160,72,.36);
  background: linear-gradient(135deg, rgba(46,33,12,.97), rgba(30,22,10,.97) 48%, rgba(18,14,9,.98));
  box-shadow: 0 34px 96px rgba(203,160,72,.22);
}
.tv-spotlight.is-offer .tv-spotlight-media {
  background: linear-gradient(145deg, rgba(203,160,72,.20), rgba(255,255,255,.05));
  border-color: rgba(203,160,72,.30);
}
.tv-spotlight.is-offer .tv-spotlight-tag {
  background: linear-gradient(90deg, #8f6f2e, #cba048, #ead59b);
}
.tv-spotlight.is-offer .tv-spotlight-name {
  color: #fff4eb;
}
.tv-spotlight.is-offer .tv-spotlight-price {
  color: #f1dc9f;
  text-shadow: 0 0 24px rgba(241,220,159,.20);
}
.tv-spotlight.is-offer .tv-spotlight-old,
.tv-spotlight.is-offer .tv-spotlight-meta {
  color: #f2e3bb;
}
.tv-spotlight.is-offer .tv-spotlight-meta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 999px;
  background: rgba(203,160,72,.24);
  border: 1px solid rgba(233,216,166,.48);
  box-shadow: 0 8px 24px rgba(0,0,0,.18);
  letter-spacing: .04em;
}
.tv-spotlight.is-offer .tv-spotlight-meta::before {
  content: "\f02b";
  font-family: "Font Awesome 5 Free";
  font-weight: 900;
  font-size: .82em;
  opacity: .95;
}
.tv-spotlight.is-destacado .tv-spotlight-card {
  border-color: rgba(233,216,166,.32);
  background: linear-gradient(135deg, rgba(34,28,16,.97), rgba(23,19,12,.97) 50%, rgba(15,13,9,.98));
}
.tv-spotlight.is-destacado .tv-spotlight-media {
  background: linear-gradient(145deg, rgba(233,216,166,.17), rgba(255,255,255,.04));
  border-color: rgba(233,216,166,.26);
}
.tv-spotlight.is-destacado .tv-spotlight-tag {
  background: linear-gradient(90deg, #8f6f2e, #cba048, #f0dfad);
}
.tv-spotlight.is-destacado .tv-spotlight-price {
  color: #f0dfad;
}
/* Sin foto: layout de una sola columna centrada */
.tv-spotlight.is-no-media .tv-spotlight-card {
  grid-template-columns: 1fr;
  max-width: min(860px, 92vw);
  text-align: center;
  padding: 48px 52px;
}
.tv-spotlight.is-no-media .tv-spotlight-media {
  display: none;
}
.tv-spotlight.is-no-media .tv-spotlight-content {
  text-align: center;
}
.tv-spotlight.is-no-media .tv-spotlight-tag {
  display: inline-block;
}
.tv-spotlight.is-no-media .tv-spotlight-name {
  font-size: clamp(46px, 6.2vw, 100px);
}
.tv-spotlight.is-no-media .tv-spotlight-price {
  font-size: clamp(48px, 7vw, 110px);
}
.tv-spotlight-name {
  font-size: clamp(58px, 7.4vw, 126px);
  font-weight: 900;
  line-height: 1.08;
  color: var(--text);
  width: 100%;
  max-width: 100%;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  word-break: keep-all;
  overflow-wrap: normal;
  transform: translateY(14px);
  opacity: 0;
}
.tv-spotlight.is-long-name .tv-spotlight-name {
  font-size: clamp(42px, 5.6vw, 88px);
}
.tv-spotlight.is-very-long-name .tv-spotlight-name {
  font-size: clamp(34px, 4.6vw, 72px);
}
.tv-spotlight.is-text-heavy .tv-spotlight-card {
  grid-template-columns: minmax(0, 60%) minmax(440px, 40%);
  gap: clamp(10px, 1vw, 14px);
}
.tv-spotlight.is-media-only .tv-spotlight-card {
  width: 100vw;
  height: 100vh;
  grid-template-columns: 1fr;
  gap: 0;
  padding: 0;
  background: rgba(10,10,10,.96);
}
.tv-spotlight.is-media-only .tv-spotlight-content {
  display: none;
}
.tv-spotlight.is-media-only .tv-spotlight-media {
  min-height: 100vh;
  height: 100vh;
  border-radius: 0;
  background: #050505;
}
.tv-spotlight.is-media-only .tv-spotlight-media img,
.tv-spotlight.is-media-only .tv-spotlight-media video {
  max-width: 100%;
  max-height: 100%;
  border-radius: 0;
}
.tv-spotlight-price {
  margin-top: 16px;
  font-size: clamp(50px, 7.8vw, 116px);
  font-weight: 900;
  color: var(--accent);
  line-height: .96;
  max-width: 100%;
  white-space: nowrap;
  overflow: visible;
  text-overflow: initial;
  overflow-wrap: normal;
  word-break: keep-all;
  text-wrap: nowrap;
  font-variant-numeric: tabular-nums;
  transform: translateY(12px) scale(.96);
  opacity: 0;
}
.tv-spotlight.is-long-price .tv-spotlight-price {
  font-size: clamp(34px, 5.2vw, 76px);
}
.tv-spotlight.is-very-long-price .tv-spotlight-price {
  font-size: clamp(28px, 4.2vw, 58px);
}
.tv-spotlight-old {
  margin-top: 8px;
  font-size: clamp(28px, 4vw, 50px);
  color: var(--muted);
  font-weight: 800;
  text-decoration: line-through;
  white-space: nowrap;
  text-wrap: nowrap;
  transform: translateY(10px);
  opacity: 0;
}
.tv-spotlight-meta {
  margin-top: 10px;
  color: var(--muted);
  font-size: clamp(18px, 2.2vw, 30px);
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .06em;
  text-shadow: 0 1px 6px rgba(0,0,0,.2);
  overflow-wrap: anywhere;
  word-break: break-word;
  white-space: normal;
  max-width: 100%;
  transform: translateY(10px);
  opacity: 0;
}
.tv-spotlight.show .tv-spotlight-media img {
  animation: spotZoomCine var(--spot-zoom-duration) cubic-bezier(.22,.61,.36,1) forwards;
}
.tv-spotlight.show .tv-spotlight-media video {
  animation: spotZoomCine var(--spot-zoom-duration) cubic-bezier(.22,.61,.36,1) forwards;
}
.tv-spotlight.show .tv-spotlight-tag {
  animation: spotFadeUp .5s ease .2s forwards;
}
.tv-spotlight.show .tv-spotlight-name {
  animation: spotFadeUp .62s ease .28s forwards;
}
.tv-spotlight.show .tv-spotlight-price {
  animation: spotPriceIn .56s cubic-bezier(.2,.85,.22,1.2) .37s forwards;
}
.tv-spotlight.show .tv-spotlight-old {
  animation: spotFadeUp .5s ease .46s forwards;
}
.tv-spotlight.show .tv-spotlight-meta {
  animation: spotFadeUp .5s ease .52s forwards;
}
.tv-spotlight.is-hiding::before,
.tv-spotlight.is-hiding::after {
  animation: spotAuraOut .3s ease forwards;
}
.tv-spotlight.is-hiding .tv-spotlight-card {
  animation: spotOut .34s ease forwards;
}
@keyframes spotIn {
  from { transform: translateY(28px) scale(.95); opacity: 0; }
  to { transform: translateY(0) scale(1); opacity: 1; }
}
@keyframes spotZoom {
  from { transform: scale(1); }
  to { transform: scale(1.04); }
}
@keyframes spotZoomSoft {
  from { transform: scale(1); }
  to { transform: scale(1.08); }
}
@keyframes spotZoomCine {
  0% {
    transform: scale(1);
    transform-origin: 50% 50%;
  }
  100% {
    transform: scale(var(--spot-zoom-scale));
    transform-origin: 50% 50%;
  }
}
@keyframes spotFadeUp {
  from { opacity: 0; transform: translateY(12px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes spotPriceIn {
  from { opacity: 0; transform: translateY(16px) scale(.9); }
  65% { opacity: 1; transform: translateY(0) scale(1.03); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes spotFloat {
  from { transform: translateY(0) scale(1); }
  to { transform: translateY(-5px) scale(1.002); }
}
@keyframes spotShine {
  from { transform: translateX(-130%) rotate(8deg); opacity: 0; }
  35% { opacity: .65; }
  to { transform: translateX(245%) rotate(8deg); opacity: 0; }
}
@keyframes spotAura {
  from { transform: translateY(0) scale(1); }
  to { transform: translateY(-10px) scale(1.06); }
}
@keyframes spotOut {
  from { transform: translateY(0) scale(1); opacity: 1; }
  to { transform: translateY(16px) scale(.97); opacity: 0; }
}
@keyframes spotAuraOut {
  from { opacity: 1; }
  to { opacity: 0; }
}
@media (max-width: 900px) {
  .tv-spotlight-card {
    grid-template-columns: 1fr;
    text-align: center;
    width: 100vw;
    height: 100vh;
    max-height: 100vh;
    padding: 8px;
    gap: 8px;
  }
  .tv-spotlight-media {
    min-height: 72vh;
    height: 72vh;
  }
  .tv-spotlight.is-media-only .tv-spotlight-media {
    min-height: 100vh;
    height: 100vh;
  }
  .tv-spotlight-content { text-align: center; }
}

</style>

<div class="content-wrapper" style="padding:0;height:100vh;overflow:hidden;">
<div class="tv-wrap">

  <div class="tv-header">
    <div class="tv-header-left">
      <img src="img/logo.png?ts=<?=time()?>" alt="Logo" class="tv-header-logo">
    </div>
    <div class="tv-header-right">
      <div class="tv-header-time" id="tvHoraActual">--:--:--</div>
      <div class="tv-header-date" id="tvFechaActual">--</div>
      <div class="tv-header-weather" id="tvWeather"></div>
    </div>
  </div>

  <div class="tv-body" id="tvBody">
    <div id="tvListContainer" class="tv-list-container">
      <div class="tv-loading" id="tvLoading">
        <div class="spinner"></div>
        <span>Cargando precios…</span>
      </div>
    </div>

    <div class="tv-spotlight" id="tvSpotlight">
      <div class="tv-spotlight-card">
        <div class="tv-spotlight-media" id="tvSpotlightMedia">
          <div class="tv-spotlight-media-fallback"><i class="fas fa-image"></i></div>
        </div>
        <div class="tv-spotlight-content">
          <div class="tv-spotlight-tag">PROMOCIÓN ESPECIAL</div>
          <div class="tv-spotlight-name" id="tvSpotlightName">Producto</div>
          <div class="tv-spotlight-price" id="tvSpotlightPrice">$ 0</div>
          <div class="tv-spotlight-old" id="tvSpotlightOld" style="display:none;">$ 0</div>
          <div class="tv-spotlight-meta" id="tvSpotlightMeta">x UN</div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($tvTurneroWidgetVisible): ?>
  <div class="tv-turnero-widget" id="tvTurneroWidget" aria-live="polite">
    <div class="tv-turnero-widget-title">Últimos turnos</div>
    <div class="tv-turnero-widget-list" id="tvTurneroWidgetList">
      <div class="tv-turnero-widget-empty">Sin llamados aún</div>
    </div>
  </div>
  <?php endif; ?>

  <div class="tv-turnero-spotlight" id="tvTurneroSpotlight" aria-live="assertive">
    <div class="tv-turnero-spotlight-card">
      <div class="tv-turnero-spotlight-tag">Atención</div>
      <div class="tv-turnero-spotlight-num" id="tvTurneroSpotNum">—</div>
      <div class="tv-turnero-spotlight-balanza" id="tvTurneroSpotBalanza">Balanza</div>
    </div>
  </div>

  <div class="tv-marquee" id="tvMarquee">
    <div class="tv-marquee-icon" aria-hidden="true"><i class="fas fa-bullhorn"></i></div>
    <div class="tv-marquee-track" id="tvMarqueeTrack"></div>
  </div>

</div>
</div>

<script>
const API_LP = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
const TV_ID = <?= json_encode($tvId !== '' ? $tvId : null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const TV_THEME_FORCE = <?= json_encode($tvTemaForzado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const TV_EMBED_MODE = <?= $tvHideHeader ? 'true' : 'false' ?>;
const TV_SPOT_MEDIA = <?=json_encode($tvSpotMediaJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)?>;
const TV_TURNERO_EN_LISTA = <?= $tvTurneroEnLista ? 'true' : 'false' ?>;
const TV_TURNERO_WIDGET = <?= $tvTurneroWidgetVisible ? 'true' : 'false' ?>;
const TV_TURNERO_SPOTLIGHT_MS = <?= (int)$tvTurneroSpotlightMsBoot ?>;
const TV_PAGE_BUILD = <?= json_encode((string)(@filemtime(__FILE__) ?: time()), JSON_UNESCAPED_UNICODE) ?>;
const TV_PWA_MANIFEST_URL = './pwa_lista_precios_tv.webmanifest';
const TV_PWA_SW_URL = './sw_lista_precios_tv.js';
const IS_ANDROID = /android/i.test(navigator.userAgent);
const IS_ANDROID_CHROME = IS_ANDROID
  && /chrome/i.test(navigator.userAgent)
  && !/edg|opr|opera|samsungbrowser/i.test(navigator.userAgent);
const TV_PERFORMANCE_LITE = (() => {
  const reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const saveData = !!(navigator.connection && navigator.connection.saveData);
  const cores = Number(navigator.hardwareConcurrency || 0);
  const mem = Number(navigator.deviceMemory || 0);
  // En Android forzar lite: menos animaciones / menos bugs de capa.
  return IS_ANDROID || reducedMotion || saveData || (cores > 0 && cores <= 4) || (mem > 0 && mem <= 4);
})();
if (IS_ANDROID) {
  document.body.classList.add('tv-android');
}
if (TV_PERFORMANCE_LITE) {
  document.body.classList.add('tv-performance-lite');
}
const CLOCK_FMT_HORA = new Intl.DateTimeFormat('es-AR', { hour: '2-digit', minute: '2-digit' });
const CLOCK_FMT_FECHA = new Intl.DateTimeFormat('es-AR', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
let clockLastMinuteKey = '';
let scrollAnimationId = null;
let scrollLastTs = 0;
let scrollIntervalId = null;
let refreshIntervalId = null;
let currentRefreshMs = 15000;
let spotlightIntervalId = null;
let spotlightNextTimeout = null;
let spotlightHideTimeout = null;
let spotlightIndex = -1;
let spotlightPool = [];
let spotlightMixedPool = [];
let spotlightDisparadorFn = null;
let spotlightVideoActive = false;
let spotlightPausaListaMs = 6000;
let weatherIntervalId = null;
let currentScrollSpeed = 'medio';
let noticiasTitulares = [];
let noticiasActivo = false;
let noticiasCantidad = 4;
let noticiasRefreshMs = 900000;
let noticiasLastFetchAt = 0;
let noticiasFetchInFlight = false;
let lastMarquesinaConfig = null;
let weatherConfig = {
  activo: false,
  label: 'Clima',
  lat: null,
  lon: null,
  refreshMs: 600000,
};
let weatherConfigKey = '';

function initPwaSupport() {
  const head = document.head;
  if (!head) return;

  if (!head.querySelector('link[rel="manifest"]')) {
    const linkManifest = document.createElement('link');
    linkManifest.rel = 'manifest';
    linkManifest.href = TV_PWA_MANIFEST_URL;
    head.appendChild(linkManifest);
  }

  if (!head.querySelector('meta[name="theme-color"]')) {
    const metaTheme = document.createElement('meta');
    metaTheme.name = 'theme-color';
    metaTheme.content = '#060606';
    head.appendChild(metaTheme);
  }

  if (!head.querySelector('meta[name="apple-mobile-web-app-capable"]')) {
    const metaAppleCapable = document.createElement('meta');
    metaAppleCapable.name = 'apple-mobile-web-app-capable';
    metaAppleCapable.content = 'yes';
    head.appendChild(metaAppleCapable);
  }

  if (!head.querySelector('meta[name="mobile-web-app-capable"]')) {
    const metaMobileCapable = document.createElement('meta');
    metaMobileCapable.name = 'mobile-web-app-capable';
    metaMobileCapable.content = 'yes';
    head.appendChild(metaMobileCapable);
  }

  const isSecure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  if (!('serviceWorker' in navigator) || !isSecure) return;

  // En app Android el Service Worker cachea shells viejos y deja la TV rota.
  if (IS_ANDROID) {
    navigator.serviceWorker.getRegistrations()
      .then((regs) => Promise.all(regs.map((r) => r.unregister())))
      .catch(() => {});
    if (window.caches && typeof caches.keys === 'function') {
      caches.keys().then((keys) => Promise.all(keys.map((k) => caches.delete(k)))).catch(() => {});
    }
    return;
  }

  navigator.serviceWorker.register(TV_PWA_SW_URL, { scope: './' }).catch(() => {});
}

initPwaSupport();

function requestFullscreenAndroidChrome() {
  if (!IS_ANDROID_CHROME) return;
  if (document.fullscreenElement) return;

  const el = document.documentElement;
  const req = el.requestFullscreen || el.webkitRequestFullscreen;
  if (!req) return;

  try {
    const p = el.requestFullscreen
      ? el.requestFullscreen({ navigationUI: 'hide' })
      : el.webkitRequestFullscreen();
    if (p && typeof p.catch === 'function') {
      p.catch(() => {});
    }
  } catch (e) {
  }
}

function syncViewportHeightVar() {
  const vh = window.innerHeight * 0.01;
  document.documentElement.style.setProperty('--tv-vh', `${vh}px`);
}

function hideAndroidChromeBars() {
  if (!IS_ANDROID_CHROME) return;
  syncViewportHeightVar();
  window.scrollTo(0, 1);
}

function initAndroidChromeImmersive() {
  syncViewportHeightVar();
  if (!IS_ANDROID_CHROME) return;

  const triggerFullscreen = () => {
    requestFullscreenAndroidChrome();
    hideAndroidChromeBars();
  };

  document.addEventListener('touchstart', triggerFullscreen, { once: true, passive: true });
  document.addEventListener('click', triggerFullscreen, { once: true, passive: true });

  window.addEventListener('resize', hideAndroidChromeBars, { passive: true });
  window.addEventListener('orientationchange', () => {
    setTimeout(hideAndroidChromeBars, 140);
  }, { passive: true });

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      setTimeout(hideAndroidChromeBars, 80);
    }
  });

  setTimeout(hideAndroidChromeBars, 120);
}

initAndroidChromeImmersive();

function buildApiUrl(action) {
  const qs = new URLSearchParams();
  qs.set('action', action);
  if (TV_ID) {
    qs.set('tv_id', TV_ID);
  }
  return `${API_LP}?${qs.toString()}`;
}

function actualizarFechaHora() {
  const ahora = new Date();
  const minuteKey = `${ahora.getFullYear()}-${ahora.getMonth()}-${ahora.getDate()}-${ahora.getHours()}-${ahora.getMinutes()}`;
  if (minuteKey === clockLastMinuteKey) return;
  clockLastMinuteKey = minuteKey;

  const hora = CLOCK_FMT_HORA.format(ahora);
  const fecha = CLOCK_FMT_FECHA.format(ahora);
  const elHora = document.getElementById('tvHoraActual');
  const elFecha = document.getElementById('tvFechaActual');
  if (elHora) elHora.textContent = hora;
  if (elFecha) elFecha.textContent = fecha;
}
function iniciarRelojEficiente() {
  actualizarFechaHora();
  const ahora = new Date();
  const msHastaProximoMin = ((60 - ahora.getSeconds()) * 1000) - ahora.getMilliseconds();
  setTimeout(() => {
    actualizarFechaHora();
    setInterval(actualizarFechaHora, 60000);
  }, Math.max(250, msHastaProximoMin));
}
iniciarRelojEficiente();

// ───── FORMATEO ─────
const fmtPrecio = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
function precio(v) { return '$\u00a0' + fmtPrecio.format(Number(v || 0)); }
function flagActiva(v) {
  if (v === true) return true;
  if (typeof v === 'number') return v === 1;
  if (typeof v === 'string') {
    const n = v.trim().toLowerCase();
    return n === '1' || n === 'true' || n === 'si' || n === 'sí' || n === 'on';
  }
  return false;
}
function unidadTexto(prod) {
  const simbolo = String(prod?.unidad_simbolo || '').trim().toUpperCase();
  const tipo = String(prod?.unidad_tipo || '').trim().toLowerCase();
  if (simbolo === 'KG' || tipo === 'kg') return 'x kg';
  if (simbolo === 'UN' || tipo === 'unidad') return 'x UN';
  return 'x UN';
}

function rnd(min, max) {
  return Math.floor(Math.random() * (max - min + 1)) + min;
}

async function cargarClima() {
  const el = document.getElementById('tvWeather');
  if (!el) return;
  if (!weatherConfig.activo || !Number.isFinite(weatherConfig.lat) || !Number.isFinite(weatherConfig.lon)) {
    el.textContent = '';
    el.style.display = 'none';
    return;
  }
  el.style.display = '';
  try {
    const u = `https://api.open-meteo.com/v1/forecast?latitude=${weatherConfig.lat}&longitude=${weatherConfig.lon}&current=temperature_2m,relative_humidity_2m&timezone=auto`;
    const r = await fetch(u, { cache: 'no-store' });
    const d = await r.json();
    const temp = Number(d?.current?.temperature_2m);
    const hum = Number(d?.current?.relative_humidity_2m);
    if (!Number.isFinite(temp) || !Number.isFinite(hum)) {
      throw new Error('Datos de clima incompletos');
    }
    el.textContent = `${weatherConfig.label}: ${Math.round(temp)}°C · Hum ${Math.round(hum)}%`;
  } catch (e) {
    el.textContent = 'Clima no disponible';
  }
}

function aplicarConfigClima(cfg) {
  const activo = !!cfg?.tv_clima_activo;
  const label = String(cfg?.tv_clima_label || 'Clima').trim() || 'Clima';
  const lat = Number(cfg?.tv_clima_lat);
  const lon = Number(cfg?.tv_clima_lon);
  const refreshMs = Math.max(60000, parseInt(cfg?.tv_clima_refresh_ms || 600000, 10) || 600000);
  const key = `${activo}|${label}|${lat}|${lon}|${refreshMs}`;

  if (key === weatherConfigKey) return;
  weatherConfigKey = key;

  weatherConfig = { activo, label, lat, lon, refreshMs };
  if (weatherIntervalId) clearInterval(weatherIntervalId);

  if (!activo) {
    const el = document.getElementById('tvWeather');
    if (el) {
      el.textContent = '';
      el.style.display = 'none';
    }
    return;
  }

  cargarClima();
  weatherIntervalId = setInterval(cargarClima, refreshMs);
}

function categoriaIconHtml(cat) {
  const t = String(cat || '').toLowerCase();
  if (t.includes('vacuno')) return '<i class="fas fa-drumstick-bite tv-cat-icon"></i>';
  if (t.includes('porc')) return '<i class="fas fa-bacon tv-cat-icon"></i>';
  if (t.includes('pollo')) return '<i class="fas fa-egg tv-cat-icon"></i>';
  if (t.includes('embut')) return '<i class="fas fa-hotdog tv-cat-icon"></i>';
  if (t.includes('queso')) return '<i class="fas fa-cheese tv-cat-icon"></i>';
  if (t.includes('pesc')) return '<i class="fas fa-fish tv-cat-icon"></i>';
  if (t.includes('bebid')) return '<i class="fas fa-wine-bottle tv-cat-icon"></i>';
  if (t.includes('achur')) return '<i class="fas fa-fire tv-cat-icon"></i>';
  return '<i class="fas fa-tags tv-cat-icon"></i>';
}

function normalizarMensajesMarquesina(valor) {
  if (Array.isArray(valor)) {
    return valor.map(v => String(v || '').trim()).filter(v => v !== '');
  }
  if (typeof valor === 'string') {
    return valor.split(/\r\n|\r|\n/).map(v => v.trim()).filter(v => v !== '');
  }
  return [];
}

async function cargarNoticiasMarquesina() {
  if (!noticiasActivo || noticiasFetchInFlight) return;
  noticiasFetchInFlight = true;
  try {
    const r = await fetch(buildApiUrl('tv_noticias'), { cache: 'no-store' });
    const d = await r.json();
    if (d?.success && d?.data) {
      const lista = Array.isArray(d.data.titulares) ? d.data.titulares : [];
      noticiasTitulares = lista
        .map(v => String(v || '').trim())
        .filter(v => v !== '')
        .slice(0, noticiasCantidad);
      noticiasLastFetchAt = Date.now();
      if (lastMarquesinaConfig) {
        renderMarquesina(lastMarquesinaConfig);
      }
    }
  } catch (e) {
  } finally {
    noticiasFetchInFlight = false;
  }
}

function aplicarConfigNoticias(cfg) {
  const activo = !!cfg?.tv_noticias_activo;
  const cantidad = Math.max(1, Math.min(10, parseInt(cfg?.tv_noticias_cantidad || 4, 10) || 4));
  const refreshMs = Math.max(120000, parseInt(cfg?.tv_noticias_refresh_ms || 900000, 10) || 900000);

  const cambioConfig = (noticiasActivo !== activo) || (noticiasCantidad !== cantidad) || (noticiasRefreshMs !== refreshMs);
  noticiasActivo = activo;
  noticiasCantidad = cantidad;
  noticiasRefreshMs = refreshMs;

  if (!noticiasActivo) {
    noticiasTitulares = [];
    noticiasLastFetchAt = 0;
    return;
  }

  if (cambioConfig) {
    noticiasLastFetchAt = 0;
  }

  const vencido = (Date.now() - noticiasLastFetchAt) >= noticiasRefreshMs;
  if (vencido) {
    cargarNoticiasMarquesina();
  }
}

function renderMarquesina(config) {
  const box = document.getElementById('tvMarquee');
  const track = document.getElementById('tvMarqueeTrack');
  if (!box || !track) return;

  lastMarquesinaConfig = config || null;

  const mensajes = normalizarMensajesMarquesina(config?.tv_marquesina_mensajes).map(texto => ({ tipo: 'mensaje', texto }));
  const noticias = noticiasActivo ? (noticiasTitulares || []).map(texto => ({ tipo: 'noticia', texto })) : [];
  const items = [...mensajes, ...noticias];

  if (!items.length) {
    box.classList.remove('visible');
    track.innerHTML = '';
    return;
  }

  const bloque = items.map(item => {
    if (item.tipo === 'noticia') {
      return `<span class="m-msg noticia"><span class="m-label">Noticias del mundo</span>${esc(item.texto)}</span>`;
    }
    return `<span class="m-msg">${esc(item.texto)}</span>`;
  }).join('');
  track.innerHTML = `${bloque}${bloque}`;

  const dur = Math.max(26, Math.min(160, Math.round(items.map(item => item.texto).join(' ').length * 0.34)));
  track.style.setProperty('--marq-duration', `${dur}s`);
  box.classList.add('visible');
}

// ───── RENDER ─────
function renderPrecios(data) {
  const grupos = data.grupos || {};
  const cfg = data.config || {};
  const filtroFuente = String(data.filtro || '');
  const usarFiltroPorTv = filtroFuente === 'tv_productos';
  const tvActual = data.tv || null;
  const tvActualId = String(tvActual?.id_tv || '').trim().toLowerCase();
  const tvSolicitadaId = String(TV_ID || '').trim().toLowerCase();

  if (tvSolicitadaId !== '' && tvActualId !== tvSolicitadaId) {
    detenerScrollGrid();
    spotlightPool = [];
    spotlightMixedPool = [];
    if (spotlightNextTimeout) {
      clearTimeout(spotlightNextTimeout);
      spotlightNextTimeout = null;
    }
    if (spotlightHideTimeout) {
      clearTimeout(spotlightHideTimeout);
      spotlightHideTimeout = null;
    }
    ocultarSpotlight();
    const body = document.getElementById('tvListContainer');
    if (body) body.innerHTML = '<div class="tv-loading" style="color:#f97316;">TV no configurada o inactiva</div>';
    return;
  }

  window.__tvConfigActual = cfg;
  const nextRefreshMs = Math.max(5000, parseInt(cfg.tv_refresh_ms || 15000, 10) || 15000);
  if (nextRefreshMs !== currentRefreshMs || !refreshIntervalId) {
    currentRefreshMs = nextRefreshMs;
    programarAutoRefresh();
  }
  const temaEfectivo = (TV_THEME_FORCE === 'claro' || TV_THEME_FORCE === 'oscuro')
    ? TV_THEME_FORCE
    : (((cfg.tv_tema || 'oscuro') === 'claro') ? 'claro' : 'oscuro');
  if (temaEfectivo === 'claro') {
    document.body.classList.add('tv-theme-claro');
  } else {
    document.body.classList.remove('tv-theme-claro');
  }
  const tvNegocioEl = document.getElementById('tvNegocio');
  if (tvNegocioEl) {
    tvNegocioEl.textContent = String(cfg.nombre_negocio || 'Negocio');
  }
  if (tvActual && tvActual.id_tv) {
    const tvNombre = String(tvActual.nombre || tvActual.id_tv);
    document.title = `${String(cfg.nombre_negocio || 'Frigo 5 de Mayo')} · TV ${tvNombre}`;
  }
  currentScrollSpeed = ['lento', 'medio', 'rapido'].includes(String(cfg.tv_scroll_speed || '').toLowerCase()) ? String(cfg.tv_scroll_speed).toLowerCase() : 'medio';
  aplicarConfigClima(cfg);
  aplicarConfigNoticias(cfg);
  aplicarConfigZoomSpotlight(cfg);
  renderMarquesina(cfg);

  const categorias = Object.keys(grupos).sort((a, b) => String(a).localeCompare(String(b), 'es'));
  spotlightPool = [];

  let html = '';
  html += `<div class="tv-grid" id="tvGrid">
    <table class="tv-lista">
      <thead>
        <tr>
          <th>Producto</th>
          <th style="width:30%;">Precio</th>
        </tr>
      </thead>
      <tbody>
        ${categorias.map(cat => {
          const rows = (Array.isArray(grupos[cat]) ? grupos[cat] : []).filter(p => usarFiltroPorTv ? true : flagActiva(p.en_tv));
          if (!rows.length) return '';
          const filasCat = rows.map(p => {
            const esOferta = flagActiva(p.oferta);
            const esDestacado = flagActiva(p.destacado);
            const cls = esOferta ? 'oferta-row' : (esDestacado ? 'destacado-row' : '');
            if (esDestacado) {
              spotlightPool.push({
                nombre: p.nombre,
                precio: p.precio,
                precio_anterior: p.precio_anterior,
                unidad: unidadTexto(p),
                categoria: cat,
                foto_url: p.foto_url || null,
                oferta: esOferta,
                destacado: esDestacado,
              });
            }

            return `<tr class="${cls}">
              <td>
                <div class="tv-prod-wrap">
                  ${p.foto_url ? `<img class="tv-prod-thumb" src="${esc(p.foto_url)}" alt="${esc(p.nombre)}" loading="lazy" onerror="this.style.display='none'">` : ''}
                  <div class="tv-prod">${esc(p.nombre)}</div>
                </div>
              </td>
              <td>
                <div class="tv-precio-line">
                  <span class="tv-precio">${precio(p.precio)}</span>
                  <span class="tv-precio-meta">${unidadTexto(p)}</span>
                  ${p.precio_anterior ? `<span class="tv-precio-old">${precio(p.precio_anterior)}</span>` : ''}
                </div>
              </td>
            </tr>`;
          }).join('');

          const catLabel = (String(cat).trim() === '' || String(cat).toLowerCase() === 'sin categoría') ? 'Productos' : cat;
          return `<tr class="cat-row"><td colspan="2">${categoriaIconHtml(catLabel)}${esc(catLabel)}</td></tr>${filasCat}`;
        }).join('')}
      </tbody>
    </table>
  </div>`;

  const body = document.getElementById('tvListContainer');
  if (!body) return;
  detenerScrollGrid();
  body.innerHTML = html;

  // Auto-scroll del grid
  setTimeout(iniciarScrollGrid, 800);

  spotlightMixedPool = mezclarDestacadosConMultimedia(spotlightPool, TV_SPOT_MEDIA);

  const intervalMs = Math.max(10000, parseInt(cfg.tv_spotlight_interval_ms || 45000, 10) || 45000);
  const durationMs = Math.max(3000, parseInt(cfg.tv_spotlight_duration_ms || 9000, 10) || 9000);
  const pausaListaMs = Math.max(3500, parseInt(cfg.tv_spotlight_pausa_lista_ms || 6000, 10) || 6000);
  programarSpotlight(intervalMs, Math.min(durationMs, Math.max(3000, intervalMs - 1200)), pausaListaMs);
}

function mezclarDestacadosConMultimedia(productos, mediaItems) {
  const prods = Array.isArray(productos) ? productos.slice() : [];
  const media = Array.isArray(mediaItems) ? mediaItems.slice() : [];
  const cfg = window.__tvConfigActual || {};
  const cada = Math.max(1, parseInt(cfg.tv_spotlight_media_every || 2, 10) || 2);

  if (!media.length) return prods;
  if (!prods.length) return media;

  const salida = [];
  let mediaIdx = 0;

  for (let i = 0; i < prods.length; i++) {
    salida.push(prods[i]);
    if ((i + 1) % cada === 0 && media.length) {
      salida.push(media[mediaIdx % media.length]);
      mediaIdx++;
    }
  }

  if (media.length && salida.length < prods.length + media.length) {
    salida.push(media[mediaIdx % media.length]);
  }

  return salida;
}

function aplicarConfigZoomSpotlight(cfg) {
  const wrap = document.getElementById('tvSpotlight');
  if (!wrap) return;

  if (TV_PERFORMANCE_LITE) {
    wrap.style.setProperty('--spot-zoom-scale', '1');
    wrap.style.setProperty('--spot-zoom-duration', '0.01s');
    return;
  }

  const modo = ['suave', 'medio', 'intenso', 'cinematico'].includes(String(cfg?.tv_spotlight_zoom_speed || '').toLowerCase())
    ? String(cfg.tv_spotlight_zoom_speed).toLowerCase()
    : 'medio';

  let escala = '1.14';
  let duracion = '7.2s';

  if (modo === 'suave') {
    escala = '1.08';
    duracion = '9.2s';
  } else if (modo === 'intenso') {
    escala = '1.22';
    duracion = '5.8s';
  } else if (modo === 'cinematico') {
    escala = '1.18';
    duracion = '8.8s';
  }

  wrap.style.setProperty('--spot-zoom-scale', escala);
  wrap.style.setProperty('--spot-zoom-duration', duracion);
}

function programarAutoRefresh() {
  if (refreshIntervalId) {
    clearInterval(refreshIntervalId);
  }
  refreshIntervalId = setInterval(cargarPrecios, currentRefreshMs);
}

function ajustarNombreSpotlightEnLinea(nombreEl, wrap) {
  if (!nombreEl) return;

  // Clear any previously set inline styles
  nombreEl.style.whiteSpace = '';
  nombreEl.style.overflow = '';
  nombreEl.style.textOverflow = '';
  nombreEl.style.letterSpacing = '';
  nombreEl.style.fontSize = '';

  const txt = String(nombreEl.textContent || '').trim();
  if (!txt) return;

  // Use character-length thresholds (DOM measurements are unreliable
  // when the element is hidden; wrapping handles overflow via CSS)
  const esLargo = txt.length > 18;
  const esMuyLargo = txt.length > 32;

  if (wrap) {
    wrap.classList.toggle('is-long-name', esLargo && !esMuyLargo);
    wrap.classList.toggle('is-very-long-name', esMuyLargo);
  }
}

function mostrarSpotlightProducto(prod) {
  const wrap = document.getElementById('tvSpotlight');
  if (!wrap || !prod) return;

  document.body.classList.add('tv-spotlight-active');

  if (spotlightHideTimeout) {
    clearTimeout(spotlightHideTimeout);
    spotlightHideTimeout = null;
  }

  wrap.classList.remove('is-hiding', 'is-offer', 'is-destacado', 'is-long-name', 'is-very-long-name', 'is-long-price', 'is-very-long-price', 'is-text-heavy', 'is-media-only', 'is-no-media');
  if (flagActiva(prod.oferta)) {
    wrap.classList.add('is-offer');
  } else if (flagActiva(prod.destacado)) {
    wrap.classList.add('is-destacado');
  }

  const tagEl = wrap.querySelector('.tv-spotlight-tag');
  if (tagEl) {
    tagEl.textContent = (prod.tipo_contenido === 'media_video' || prod.tipo_contenido === 'media_imagen')
      ? 'PROMOCIÓN ESPECIAL'
      : (flagActiva(prod.oferta) ? 'OFERTA ESPECIAL' : (flagActiva(prod.destacado) ? 'PRODUCTO DESTACADO' : 'PRODUCTO'));
  }

  const nombreSpot = String(prod.nombre || 'Producto').trim();
  const nombreEl = document.getElementById('tvSpotlightName');
  if (nombreEl) {
    nombreEl.textContent = nombreSpot;
    ajustarNombreSpotlightEnLinea(nombreEl, wrap);
  }
  const priceEl = document.getElementById('tvSpotlightPrice');
  const oldEl = document.getElementById('tvSpotlightOld');
  const metaEl = document.getElementById('tvSpotlightMeta');
  const esMedia = (prod.tipo_contenido === 'media_video' || prod.tipo_contenido === 'media_imagen');
  wrap.classList.toggle('is-product', !esMedia);

  if (esMedia) {
    wrap.classList.add('is-media-only');
    priceEl.style.display = 'none';
    oldEl.style.display = 'none';
    metaEl.style.display = 'none';
  } else {
    metaEl.style.display = '';
    priceEl.style.display = '';
    const precioTexto = precio(prod.precio || 0);
    priceEl.textContent = precioTexto;
    if (precioTexto.length >= 10) {
      wrap.classList.add('is-long-price');
    }
    if (precioTexto.length >= 13) {
      wrap.classList.add('is-very-long-price');
    }
  }

  if (!esMedia) {
    if (prod.precio_anterior && Number(prod.precio_anterior) > Number(prod.precio || 0)) {
      oldEl.textContent = precio(prod.precio_anterior);
      oldEl.style.display = '';
    } else {
      oldEl.style.display = 'none';
    }
  }

  if (!esMedia) {
    const meta = `${prod.categoria ? String(prod.categoria).toUpperCase() + ' · ' : ''}${prod.unidad || 'x UN'}`;
    metaEl.textContent = meta;
    if (nombreSpot.length > 10 || meta.length > 18 || priceEl.textContent.length >= 10) {
      wrap.classList.add('is-text-heavy');
    }
  }

  const media = document.getElementById('tvSpotlightMedia');
  if (media) {
    const foto = String(prod.foto_url || '').trim();
    if (foto !== '') {
      if (prod.tipo_contenido === 'media_video') {
        media.innerHTML = `<video src="${esc(foto)}" autoplay muted playsinline style="max-width:calc(100% - 8px);max-height:calc(100% - 8px);width:auto;height:auto;border-radius:10px;"></video>`;
        const videoEl = media.querySelector('video');
        if (videoEl) {
          videoEl.addEventListener('ended', () => {
            if (spotlightHideTimeout) { clearTimeout(spotlightHideTimeout); spotlightHideTimeout = null; }
            if (spotlightNextTimeout) { clearTimeout(spotlightNextTimeout); spotlightNextTimeout = null; }
            ocultarSpotlight();
            spotlightNextTimeout = setTimeout(() => {
              if (spotlightDisparadorFn) spotlightDisparadorFn();
            }, spotlightPausaListaMs);
          }, { once: true });
        }
      } else {
        const safeUrl = foto.replace(/'/g, '%27');
        media.style.overflow = 'hidden';
        media.style.position = 'relative';
        if (TV_PERFORMANCE_LITE) {
          media.innerHTML = `<img src="${esc(foto)}" alt="${esc(nombreSpot || 'Producto')}" onerror="this.closest('.tv-spotlight-media').innerHTML='<div class=\'tv-spotlight-media-fallback\'><i class=\'fas fa-image\'></i></div>'">`;
        } else {
          media.innerHTML = `<div class="tv-spotlight-media-bg" style="background-image:url('${safeUrl}')"></div><img src="${esc(foto)}" alt="${esc(nombreSpot || 'Producto')}" onerror="this.closest('.tv-spotlight-media').innerHTML='<div class=\'tv-spotlight-media-fallback\'><i class=\'fas fa-image\'></i></div>'">`;
        }
      }
    } else {
      wrap.classList.add('is-no-media');
    }
  }

  wrap.classList.add('show');

  // Ajuste de fuente DESPUÉS de mostrar (ahora el DOM mide bien, antes era display:none → 0)
  requestAnimationFrame(() => {
    const el = document.getElementById('tvSpotlightName');
    if (!el || !el.textContent.trim()) return;
    const content = el.closest('.tv-spotlight-content');
    if (!content) return;

    // Solo para nombres largos: intentar mantener una sola linea sin achicar de mas.
    el.style.whiteSpace = 'nowrap';
    el.style.overflow = 'hidden';
    el.style.textOverflow = 'ellipsis';
    const maxW = content.clientWidth - 8;
    let fs = parseFloat(getComputedStyle(el).fontSize);
    const minFs = 26;
    let guard = 0;
    while (el.scrollWidth > maxW && fs > minFs && guard < 80) {
      fs -= 1.5;
      el.style.fontSize = `${Math.round(fs)}px`;
      guard++;
    }
  });
}

function ocultarSpotlight() {
  spotlightVideoActive = false;
  const wrap = document.getElementById('tvSpotlight');
  const turneroSpot = document.getElementById('tvTurneroSpotlight');
  const turneroActivo = !!(turneroSpot && turneroSpot.classList.contains('show'));

  const media = document.getElementById('tvSpotlightMedia');
  if (media) {
    const v = media.querySelector('video');
    if (v) {
      try {
        v.pause();
        v.removeAttribute('src');
        v.load();
      } catch (e) {}
    }
  }

  if (!wrap) {
    if (!turneroActivo) document.body.classList.remove('tv-spotlight-active');
    return;
  }
  if (!wrap.classList.contains('show')) {
    if (!turneroActivo) document.body.classList.remove('tv-spotlight-active');
    return;
  }

  wrap.classList.add('is-hiding');
  setTimeout(() => {
    wrap.classList.remove('show', 'is-hiding', 'is-offer', 'is-destacado', 'is-long-name', 'is-very-long-name', 'is-long-price', 'is-very-long-price', 'is-text-heavy', 'is-media-only', 'is-no-media', 'is-product');
    const turneroSigue = !!(turneroSpot && turneroSpot.classList.contains('show'));
    if (!turneroSigue) {
      document.body.classList.remove('tv-spotlight-active');
    }
  }, 320);
}

function programarSpotlight(intervalMs, durationMs, pausaListaMs) {
  const baseInterval = Math.max(10000, parseInt(intervalMs || 45000, 10) || 45000);
  const baseDuration = Math.max(3000, parseInt(durationMs || 9000, 10) || 9000);
  const basePausa = Math.max(3500, parseInt(pausaListaMs || 6000, 10) || 6000);
  spotlightPausaListaMs = basePausa;

  const disparar = () => {
    spotlightVideoActive = false;
    spotlightIndex = (spotlightIndex + 1) % spotlightMixedPool.length;

    const prodActual = spotlightMixedPool[spotlightIndex];
    mostrarSpotlightProducto(prodActual);
    if (spotlightHideTimeout) clearTimeout(spotlightHideTimeout);

    if (prodActual.tipo_contenido === 'media_video') {
      // Videos: esperamos que termine naturalmente (evento 'ended')
      // El fallback de 5 min es solo por si el video falla al cargar
      spotlightVideoActive = true;
      spotlightHideTimeout = setTimeout(() => {
        spotlightVideoActive = false;
        ocultarSpotlight();
        if (spotlightNextTimeout) clearTimeout(spotlightNextTimeout);
        spotlightNextTimeout = setTimeout(disparar, basePausa);
      }, 300000);
    } else {
      // Productos: mostrar spotlight, luego una pausa minima de lista antes del siguiente.
      spotlightHideTimeout = setTimeout(ocultarSpotlight, baseDuration);
      spotlightNextTimeout = setTimeout(disparar, Math.max(baseInterval, baseDuration + basePausa));
    }
  };

  // Actualizamos el disparador (lo usa el listener 'ended' del video)
  spotlightDisparadorFn = disparar;

  // Si hay un video reproduciéndose, NO interrumpimos —
  // el evento 'ended' llamará al nuevo disparar cuando termine.
  if (spotlightVideoActive) return;

  if (spotlightIntervalId) { clearInterval(spotlightIntervalId); spotlightIntervalId = null; }
  if (spotlightNextTimeout) { clearTimeout(spotlightNextTimeout); spotlightNextTimeout = null; }
  if (spotlightHideTimeout) { clearTimeout(spotlightHideTimeout); spotlightHideTimeout = null; }

  if (!Array.isArray(spotlightMixedPool) || spotlightMixedPool.length === 0) {
    ocultarSpotlight();
    return;
  }

  spotlightNextTimeout = setTimeout(disparar, rnd(4500, 9000));
}

const ESC_MAP = {
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;'
};
function esc(str) {
  return String(str ?? '').replace(/[&<>"']/g, (ch) => ESC_MAP[ch]);
}

function iniciarScrollGrid() {
  const grid = document.getElementById('tvGrid');
  if (!grid) return;

  detenerScrollGrid();
  grid.scrollTop = 0;

  const body = grid.querySelector('tbody');
  if (!body) return;

  const extra = grid.scrollHeight - grid.clientHeight;
  if (extra < 40) return;

  const rowsCount = body.children.length;
  const usarLoopSeamless = rowsCount <= 120;
  if (usarLoopSeamless) {
    const filasOriginales = body.innerHTML;
    body.insertAdjacentHTML('beforeend', filasOriginales);
  }

  const loopHeight = usarLoopSeamless
    ? Math.max(1, (grid.scrollHeight - grid.clientHeight) / 2)
    : Math.max(1, grid.scrollHeight - grid.clientHeight);
  const speedMap = TV_EMBED_MODE
    ? { lento: 12, medio: 20, rapido: 30 }
    : { lento: 18, medio: 30, rapido: 46 }; // px/seg
  const pxPerSecond = speedMap[currentScrollSpeed] || speedMap.medio;
  let pos = 0;
  scrollLastTs = 0;

  if (TV_EMBED_MODE) {
    const tickMs = 120;
    const delta = pxPerSecond * (tickMs / 1000);
    scrollIntervalId = setInterval(() => {
      if (!grid || !grid.isConnected) {
        detenerScrollGrid();
        return;
      }
      pos = (pos + delta);
      if (pos >= loopHeight) pos = 0;
      grid.scrollTop = pos;
    }, tickMs);
    return;
  }

  const step = (ts) => {
    if (!grid || !grid.isConnected) return;

    if (!scrollLastTs) {
      scrollLastTs = ts;
    }
    const dt = Math.min(0.05, (ts - scrollLastTs) / 1000);
    scrollLastTs = ts;

    pos = (pos + pxPerSecond * dt);
    if (pos >= loopHeight) pos = 0;
    grid.scrollTop = pos;

    scrollAnimationId = requestAnimationFrame(step);
  };

  scrollAnimationId = requestAnimationFrame(step);
}

function detenerScrollGrid() {
  if (scrollAnimationId) {
    cancelAnimationFrame(scrollAnimationId);
    scrollAnimationId = null;
  }
  if (scrollIntervalId) {
    clearInterval(scrollIntervalId);
    scrollIntervalId = null;
  }
  scrollLastTs = 0;
}

// ───── FETCH Y CICLO ─────
let _ultimaFirmaPrecios = '';
let _fetchPreciosEnCurso = false;

function _hashUpdate(hash, value) {
  const str = String(value ?? '');
  for (let i = 0; i < str.length; i++) {
    hash ^= str.charCodeAt(i);
    hash = Math.imul(hash, 16777619);
  }
  return hash >>> 0;
}

function _firmarPrecios(data) {
  try {
    const grupos = data.grupos || {};
    let hash = 2166136261;
    hash = _hashUpdate(hash, JSON.stringify(data.config || {}));
    hash = _hashUpdate(hash, data.filtro || '');

    for (const cat of Object.keys(grupos).sort()) {
      hash = _hashUpdate(hash, cat);
      for (const p of (grupos[cat] || [])) {
        hash = _hashUpdate(hash, p.nombre || '');
        hash = _hashUpdate(hash, p.precio || 0);
        hash = _hashUpdate(hash, p.precio_anterior || 0);
        hash = _hashUpdate(hash, flagActiva(p.en_tv) ? 1 : 0);
        hash = _hashUpdate(hash, flagActiva(p.oferta) ? 1 : 0);
        hash = _hashUpdate(hash, flagActiva(p.destacado) ? 1 : 0);
      }
    }

    return `h${hash.toString(36)}`;
  } catch { return ''; }
}

async function cargarPrecios() {
  if (document.visibilityState !== 'visible') return;
  if (_fetchPreciosEnCurso) return;
  _fetchPreciosEnCurso = true;
  try {
    const r = await fetch(buildApiUrl('lista_precios'), { cache: 'no-store' });
    const d = await r.json();
    if (!d.success || !d.data) {
      detenerScrollGrid();
      const body = document.getElementById('tvListContainer');
      if (body) body.innerHTML =
        '<div class="tv-loading" style="color:#f97316;">Sin datos de precios</div>';
      _ultimaFirmaPrecios = '';
      return;
    }
    const firma = _firmarPrecios(d.data);
    if (firma !== _ultimaFirmaPrecios) {
      _ultimaFirmaPrecios = firma;
      renderPrecios(d.data);
    } else {
      // Sin cambios: actualizar solo el intervalo por si cambió la config
      const cfg = d.data.config || {};
      const nextRefreshMs = Math.max(5000, parseInt(cfg.tv_refresh_ms || 15000, 10) || 15000);
      if (nextRefreshMs !== currentRefreshMs || !refreshIntervalId) {
        currentRefreshMs = nextRefreshMs;
        programarAutoRefresh();
      }
    }
  } catch (e) {
    if (!_ultimaFirmaPrecios) {
      detenerScrollGrid();
      const body = document.getElementById('tvListContainer');
      if (body) body.innerHTML =
        '<div class="tv-loading" style="color:#ef4444;">Error de conexión</div>';
    }
  } finally {
    _fetchPreciosEnCurso = false;
  }
}

// Refrescar inmediatamente cuando la pestaña/iframe vuelve a ser visible
document.addEventListener('visibilitychange', () => {
  if (document.visibilityState !== 'visible') {
    detenerScrollGrid();
    if (spotlightNextTimeout) {
      clearTimeout(spotlightNextTimeout);
      spotlightNextTimeout = null;
    }
    if (spotlightHideTimeout) {
      clearTimeout(spotlightHideTimeout);
      spotlightHideTimeout = null;
    }
    ocultarSpotlight();
    return;
  }

  if (document.visibilityState === 'visible') {
    _ultimaFirmaPrecios = '';
    cargarPrecios();
  }
});

cargarPrecios();

/* ─── Turnero integrado (lista + llamados) - Optimizado Android Kiosk ─── */
(function initTurneroEnLista() {
  if (!TV_TURNERO_EN_LISTA) return;

  const widget = document.getElementById('tvTurneroWidget');
  const widgetList = document.getElementById('tvTurneroWidgetList');
  const spot = document.getElementById('tvTurneroSpotlight');
  const spotNum = document.getElementById('tvTurneroSpotNum');
  const spotBal = document.getElementById('tvTurneroSpotBalanza');
  if (!spot || !spotNum || !spotBal) return;

  if (TV_TURNERO_WIDGET && widget) {
    widget.classList.add('show');
  }

  let refreshMs = 2000;
  let sonidoActivo = true;
  let sonidoTipo = 'triple';
  let spotlightMs = Math.max(2500, Math.min(12000, Number(TV_TURNERO_SPOTLIGHT_MS) || 6000));
  let ultimoEventoGlobal = 0;
  let ultimoLlamadoId = 0;
  let ultimoSpotlightLlamadoId = 0;
  let audioCtx = null;
  let turneroSpotTimeout = null;
  let turneroSpotUntilMs = 0;
  let pollTimer = null;
  let _isPollingTurnero = false;
  let _lastUltimosSig = '';

  function getAudioContext() {
    try {
      if (!audioCtx) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (Ctx) audioCtx = new Ctx();
      }
      if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
      }
      return (audioCtx && audioCtx.state === 'running') ? audioCtx : null;
    } catch (e) {
      return null;
    }
  }

  function initAudioUnlock() {
    const unlock = () => {
      try {
        if (!audioCtx) {
          const Ctx = window.AudioContext || window.webkitAudioContext;
          if (Ctx) audioCtx = new Ctx();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
          audioCtx.resume().catch(() => {});
        }
      } catch (e) {}
    };
    ['touchstart', 'click', 'keydown'].forEach((evt) => {
      document.addEventListener(evt, unlock, { once: true, passive: true });
    });
  }
  initAudioUnlock();

  function playTone(freq, startOffset, dur, type, vol) {
    try {
      const ctx = getAudioContext();
      if (!ctx) return;
      const now = ctx.currentTime;
      const start = now + (startOffset || 0);
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = type || 'sine';
      osc.frequency.setValueAtTime(freq, start);
      const peak = Math.max(0.05, Math.min(0.95, vol || 0.75));
      gain.gain.setValueAtTime(0.0001, start);
      gain.gain.exponentialRampToValueAtTime(peak, start + 0.015);
      gain.gain.exponentialRampToValueAtTime(0.0001, start + dur);
      osc.connect(gain);
      gain.connect(ctx.destination);

      // Limpieza garantizada de nodos nativos (previene fugas de memoria en WebView)
      osc.onended = () => {
        try {
          osc.disconnect();
          gain.disconnect();
        } catch (e) {}
      };

      osc.start(start);
      osc.stop(start + dur + 0.04);
    } catch (e) {}
  }

  function playTurneroSound() {
    if (!sonidoActivo) return;
    try {
      if (sonidoTipo === 'ding') {
        playTone(988, 0, 0.5, 'sine', 0.85);
        playTone(1318, 0.1, 0.55, 'sine', 0.75);
        playTone(988, 0, 0.45, 'triangle', 0.45);
      } else if (sonidoTipo === 'campana') {
        playTone(523, 0, 0.75, 'triangle', 0.8);
        playTone(659, 0.08, 0.75, 'triangle', 0.7);
        playTone(784, 0.16, 0.9, 'sine', 0.65);
        playTone(1046, 0.2, 0.7, 'sine', 0.4);
      } else if (sonidoTipo === 'beep') {
        playTone(880, 0, 0.28, 'square', 0.55);
        playTone(880, 0.35, 0.28, 'square', 0.55);
        playTone(880, 0, 0.28, 'sine', 0.4);
        playTone(880, 0.35, 0.28, 'sine', 0.4);
      } else {
        playTone(880, 0, 0.38, 'sine', 0.85);
        playTone(1109, 0.16, 0.38, 'sine', 0.85);
        playTone(1319, 0.32, 0.45, 'sine', 0.9);
        playTone(880, 0, 0.35, 'triangle', 0.45);
        playTone(1109, 0.16, 0.35, 'triangle', 0.45);
        playTone(1319, 0.32, 0.4, 'triangle', 0.5);
      }
    } catch (e) {}
  }

  function renderUltimos(ultimos) {
    if (!TV_TURNERO_WIDGET || !widgetList) return;
    const items = Array.isArray(ultimos) ? ultimos.slice(0, 3) : [];
    const sig = items.map(it => `${it.id || ''}:${it.numero || ''}:${it.ventanilla || ''}:${it.created_at || ''}`).join('|');
    if (sig === _lastUltimosSig) return;
    _lastUltimosSig = sig;

    if (!items.length) {
      widgetList.innerHTML = '<div class="tv-turnero-widget-empty">Sin llamados aún</div>';
      return;
    }
    widgetList.innerHTML = items.map((it) => {
      const num = it.numero != null ? it.numero : '—';
      const nombre = it.nombre || ('Balanza ' + (it.ventanilla || ''));
      const hora = it.created_at ? String(it.created_at).slice(11, 16) : '';
      return `<div class="tv-turnero-widget-item">
        <div class="num">${esc(String(num))}</div>
        <div class="meta">${esc(String(nombre))}${hora ? `<small>${esc(String(hora))}</small>` : ''}</div>
      </div>`;
    }).join('');
  }

  function forzarOcultarSpotlightProducto() {
    const wrap = document.getElementById('tvSpotlight');
    if (wrap) {
      wrap.classList.remove('show', 'is-hiding', 'is-offer', 'is-destacado', 'is-long-name', 'is-very-long-name', 'is-long-price', 'is-very-long-price', 'is-text-heavy', 'is-media-only', 'is-no-media', 'is-product');
    }
    const media = document.getElementById('tvSpotlightMedia');
    if (media) {
      const v = media.querySelector('video');
      if (v) {
        try {
          v.pause();
          v.removeAttribute('src');
          v.load();
        } catch (e) {}
      }
    }
    if (typeof spotlightHideTimeout !== 'undefined' && spotlightHideTimeout) {
      clearTimeout(spotlightHideTimeout);
      spotlightHideTimeout = null;
    }
    if (typeof spotlightNextTimeout !== 'undefined' && spotlightNextTimeout) {
      clearTimeout(spotlightNextTimeout);
      spotlightNextTimeout = null;
    }
    spotlightVideoActive = false;
  }

  function restaurarListaVisible() {
    const turneroOn = spot && spot.classList.contains('show');
    const prod = document.getElementById('tvSpotlight');
    const prodOn = prod && prod.classList.contains('show');
    if (!turneroOn && !prodOn) {
      document.body.classList.remove('tv-spotlight-active');
    }
  }

  function ocultarTurneroSpotlight(reanudarProductos) {
    if (!spot) return;
    spot.classList.remove('show');
    try { spot.style.display = 'none'; } catch (e) {}
    turneroSpotUntilMs = 0;
    if (turneroSpotTimeout) {
      clearTimeout(turneroSpotTimeout);
      turneroSpotTimeout = null;
    }
    restaurarListaVisible();

    if (reanudarProductos && typeof spotlightDisparadorFn === 'function' && Array.isArray(spotlightMixedPool) && spotlightMixedPool.length) {
      if (typeof spotlightNextTimeout !== 'undefined' && spotlightNextTimeout) {
        clearTimeout(spotlightNextTimeout);
      }
      const esperaLista = Math.max(8000, Number(spotlightPausaListaMs) || 6000);
      spotlightNextTimeout = setTimeout(() => {
        if (spot.classList.contains('show')) return;
        restaurarListaVisible();
        try { spotlightDisparadorFn(); } catch (e) {}
      }, esperaLista);
    }
  }

  function asegurarTurneroSpotlightExpirado() {
    if (!spot || !spot.classList.contains('show')) {
      restaurarListaVisible();
      return;
    }
    if (!turneroSpotUntilMs) {
      turneroSpotUntilMs = Date.now() + Math.max(2500, Math.min(12000, spotlightMs || 6000));
    }
    if (Date.now() >= turneroSpotUntilMs) {
      ocultarTurneroSpotlight(true);
    }
  }

  function mostrarTurneroSpotlight(numero, nombreBalanza) {
    forzarOcultarSpotlightProducto();

    const dur = Math.max(2500, Math.min(12000, Number(spotlightMs) || 6000));
    turneroSpotUntilMs = Date.now() + dur;

    spotNum.textContent = String(numero != null ? numero : '—');
    spotBal.textContent = nombreBalanza || 'Balanza';
    try { spot.style.display = 'flex'; } catch (e) {}
    spot.classList.add('show');
    document.body.classList.add('tv-spotlight-active');
    playTurneroSound();

    if (turneroSpotTimeout) clearTimeout(turneroSpotTimeout);
    turneroSpotTimeout = setTimeout(() => {
      ocultarTurneroSpotlight(true);
    }, dur);
  }

  async function pollTurnero() {
    if (_isPollingTurnero) return;
    _isPollingTurnero = true;
    try {
      asegurarTurneroSpotlightExpirado();
      const url = `${API_LP}?action=turnero_estado&_=${Date.now()}`;
      const res = await fetch(url, { cache: 'no-store' });
      const json = await res.json();
      if (!json.success || !json.data) return;

      const data = json.data;
      const cfg = data.config || {};
      const settings = data.settings || {};

      const nextRefreshMs = Math.max(1000, parseInt(settings.turnero_refresh_ms || 2000, 10) || 2000);
      if (nextRefreshMs !== refreshMs) {
        refreshMs = nextRefreshMs;
        if (pollTimer) {
          clearInterval(pollTimer);
          pollTimer = setInterval(() => {
            if (document.visibilityState !== 'hidden') pollTurnero();
          }, refreshMs);
        }
      }

      sonidoActivo = settings.turnero_sonido_activo !== false && settings.turnero_sonido_activo !== 0 && settings.turnero_sonido_activo !== '0';
      sonidoTipo = String(settings.turnero_sonido_tipo || 'triple').toLowerCase();
      const spotCfg = parseInt(settings.turnero_spotlight_ms || spotlightMs, 10) || spotlightMs;
      spotlightMs = Math.max(2500, Math.min(12000, spotCfg));

      const ultimos = Array.isArray(data.ultimos) ? data.ultimos : [];
      renderUltimos(ultimos);

      const eventoGlobal = parseInt(cfg.evento_global_id || 0, 10) || 0;
      const maxId = ultimos.reduce((m, it) => Math.max(m, parseInt(it.id || 0, 10) || 0), 0);

      // Primera lectura: solo sincronizar, sin animar
      if (ultimoEventoGlobal === 0 && ultimoLlamadoId === 0) {
        ultimoEventoGlobal = eventoGlobal;
        ultimoLlamadoId = maxId;
        return;
      }

      const hayNuevo = (eventoGlobal > ultimoEventoGlobal) || (maxId > ultimoLlamadoId);
      if (hayNuevo) {
        ultimoEventoGlobal = Math.max(ultimoEventoGlobal, eventoGlobal);
        ultimoLlamadoId = Math.max(ultimoLlamadoId, maxId);
        const ult = ultimos.length ? ultimos[0] : null;
        const ultId = ult ? (parseInt(ult.id || 0, 10) || 0) : 0;
        if (ult && ultId !== ultimoSpotlightLlamadoId) {
          ultimoSpotlightLlamadoId = ultId;
          mostrarTurneroSpotlight(ult.numero, ult.nombre || ('Balanza ' + ult.ventanilla));
        }
      }
    } catch (e) {
      // silencioso
    } finally {
      _isPollingTurnero = false;
      asegurarTurneroSpotlightExpirado();
    }
  }

  pollTurnero();
  pollTimer = setInterval(() => {
    if (document.visibilityState !== 'hidden') pollTurnero();
  }, 2000);
})();

// Watchdog global para evitar pantalla blanca/congelada en Android WebView Kiosk
window.addEventListener('error', () => {
  try {
    const listContainer = document.getElementById('tvListContainer');
    if (listContainer && (!listContainer.children.length || listContainer.innerHTML.includes('tv-loading'))) {
      cargarPrecios();
    }
  } catch (e) {}
});
window.addEventListener('unhandledrejection', () => {
  // Prevenir que promesas no capturadas detengan el ciclo de eventos
});
</script>

<?php include('inc/footer.php'); ?>
