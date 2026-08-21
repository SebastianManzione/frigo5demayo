<?php include('includes.php');

function normalizarTvIdAdmin($tvId) {
    $tvId = strtolower(trim((string)$tvId));
    if ($tvId === '') {
        return '';
    }
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvId)) {
        return '';
    }
    return $tvId;
}

$tvIdContext = normalizarTvIdAdmin($_GET['tv_id'] ?? '');
if ($tvIdContext === '') {
    $tvIdContext = normalizarTvIdAdmin($_POST['tv_media_tv_id'] ?? '');
}
if ($tvIdContext === '') {
    $tvIdContext = 'default';
}

$tvMediaBaseDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tv_spotlight';
$tvMediaAllowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'ogv', 'mov'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_dir($tvMediaBaseDir)) {
        @mkdir($tvMediaBaseDir, 0755, true);
    }

    if (isset($_POST['eliminar_tv_media'])) {
        $tvIdMedia = normalizarTvIdAdmin($_POST['tv_media_tv_id'] ?? '');
      $mediaSource = strtolower(trim((string)($_POST['tv_media_source'] ?? 'tv')));
        $archivoEliminar = basename((string)($_POST['eliminar_tv_media'] ?? ''));
        $extEliminar = strtolower(pathinfo($archivoEliminar, PATHINFO_EXTENSION));

        if ($tvIdMedia === '') {
            alertar('TV inválida para eliminar multimedia', 'warning');
        } elseif ($archivoEliminar === '' || !in_array($extEliminar, $tvMediaAllowedExt, true)) {
            alertar('Archivo multimedia inválido', 'warning');
        } else {
        $rutaEliminar = ($mediaSource === 'global')
          ? ($tvMediaBaseDir . DIRECTORY_SEPARATOR . 'global' . DIRECTORY_SEPARATOR . $archivoEliminar)
          : ($tvMediaBaseDir . DIRECTORY_SEPARATOR . $tvIdMedia . DIRECTORY_SEPARATOR . $archivoEliminar);
            if (is_file($rutaEliminar) && @unlink($rutaEliminar)) {
                alertar('Multimedia eliminada correctamente', 'success');
            } else {
                alertar('No se pudo eliminar la multimedia', 'warning');
            }
        }
    }

    if (isset($_FILES['tv_spotlight_media']) && is_array($_FILES['tv_spotlight_media']['name'] ?? null)) {
        $tvIdMedia = normalizarTvIdAdmin($_POST['tv_media_tv_id'] ?? '');
      $mediaSource = strtolower(trim((string)($_POST['tv_media_source'] ?? 'tv')));
        if ($tvIdMedia === '') {
            alertar('TV inválida para subir multimedia', 'warning');
        } else {
        $dirTv = ($mediaSource === 'global')
          ? ($tvMediaBaseDir . DIRECTORY_SEPARATOR . 'global')
          : ($tvMediaBaseDir . DIRECTORY_SEPARATOR . $tvIdMedia);
            if (!is_dir($dirTv)) {
                @mkdir($dirTv, 0755, true);
            }

            $nombres = $_FILES['tv_spotlight_media']['name'];
            $tmpNames = $_FILES['tv_spotlight_media']['tmp_name'] ?? [];
            $errores = $_FILES['tv_spotlight_media']['error'] ?? [];
            $sizes = $_FILES['tv_spotlight_media']['size'] ?? [];

            $subidosOk = 0;
            $erroresSubida = 0;

            foreach ($nombres as $idx => $nombreOriginal) {
                $error = (int)($errores[$idx] ?? UPLOAD_ERR_NO_FILE);
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $tmpName = (string)($tmpNames[$idx] ?? '');
                $size = (int)($sizes[$idx] ?? 0);
                $nombreOriginal = (string)$nombreOriginal;
                $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

                if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmpName)) {
                    $erroresSubida++;
                    continue;
                }

                if (!in_array($ext, $tvMediaAllowedExt, true) || $size > 60 * 1024 * 1024) {
                    $erroresSubida++;
                    continue;
                }

                $base = pathinfo($nombreOriginal, PATHINFO_FILENAME);
                $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$base);
                $base = trim((string)$base, '_');
                if ($base === '') {
                    $base = 'media_tv';
                }

                $nombreFinal = $base . '_' . date('Ymd_His') . '_' . $idx . '.' . $ext;
                $rutaFinal = $dirTv . DIRECTORY_SEPARATOR . $nombreFinal;

                if (@move_uploaded_file($tmpName, $rutaFinal)) {
                    $subidosOk++;
                } else {
                    $erroresSubida++;
                }
            }

            if ($subidosOk > 0) {
                alertar('Multimedia TV subida: ' . $subidosOk . ' archivo(s).', 'success');
            }
            if ($erroresSubida > 0) {
                alertar('Algunas multimedia no se pudieron subir (' . $erroresSubida . ').', 'warning');
            }
        }
    }
}

$tvMediaItems = [];
$tvMediaSources = [
  [
    'source' => 'tv',
    'label' => 'Propia de esta TV',
    'dir' => $tvMediaBaseDir . DIRECTORY_SEPARATOR . $tvIdContext,
    'url_base' => 'uploads/tv_spotlight/' . rawurlencode($tvIdContext) . '/',
  ],
  [
    'source' => 'global',
    'label' => 'Global (todas las TVs)',
    'dir' => $tvMediaBaseDir . DIRECTORY_SEPARATOR . 'global',
    'url_base' => 'uploads/tv_spotlight/global/',
  ],
];

foreach ($tvMediaSources as $mediaDef) {
  $mediaDir = (string)($mediaDef['dir'] ?? '');
  if (!is_dir($mediaDir)) {
    continue;
  }

  $files = scandir($mediaDir);
  if (!is_array($files)) {
    continue;
  }

  foreach ($files as $f) {
    if ($f === '.' || $f === '..') {
      continue;
    }
    $abs = $mediaDir . DIRECTORY_SEPARATOR . $f;
    if (!is_file($abs)) {
      continue;
    }
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (!in_array($ext, $tvMediaAllowedExt, true)) {
      continue;
    }
    $tvMediaItems[] = [
      'nombre' => $f,
      'ext' => $ext,
      'size' => (int)@filesize($abs),
      'url' => (string)$mediaDef['url_base'] . rawurlencode($f),
      'is_video' => in_array($ext, ['mp4', 'webm', 'ogv', 'mov'], true),
      'source' => (string)$mediaDef['source'],
      'source_label' => (string)$mediaDef['label'],
    ];
  }
}

usort($tvMediaItems, function($a, $b) {
  $cmpSource = strcmp((string)$a['source'], (string)$b['source']);
  if ($cmpSource !== 0) {
    return $cmpSource;
  }
  return strcmp((string)$a['nombre'], (string)$b['nombre']);
});

$tvMediaCountOwn = 0;
$tvMediaItemsOwn = [];
$tvMediaCountGlobal = 0;
$tvMediaItemsGlobal = [];
foreach ($tvMediaItems as $mediaItem) {
  if ($mediaItem['source'] === 'global') {
    $tvMediaCountGlobal++;
    $tvMediaItemsGlobal[] = $mediaItem;
  } else {
    $tvMediaCountOwn++;
    $tvMediaItemsOwn[] = $mediaItem;
  }
}
?>

<style>
  /* ===== TV Admin · Rediseño ===== */
  .tva-wrap { padding-bottom: 28px; }

  /* Barra selector TV */
  .tva-bar {
    display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end;
    padding: 16px 20px; border-radius: 14px; border: 1px solid #dbe5f0;
    background: #fff; box-shadow: 0 2px 12px rgba(15,23,42,.06); margin-bottom: 20px;
  }
  .tva-bar-tv  { flex: 0 0 200px; }
  .tva-bar-meta { flex: 1 1 260px; }
  .tva-bar-actions { flex: 0 0 auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .tva-label { font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: #64748b; margin-bottom: 4px; display: block; }
  .tva-status-row { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; align-items: center; }
  .tva-chip { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 999px; font-size: .72rem; font-weight: 700; background: #f1f5f9; color: #475569; }
  .tva-chip.on      { background: #dcfce7; color: #166534; }
  .tva-chip.default { background: #fef3c7; color: #92400e; }
  .tva-chip.off     { background: #fee2e2; color: #991b1b; }

  /* Tabs */
  .tva-tabs { border-bottom: 2px solid #e2e8f0; }
  .tva-tabs .nav-link { font-weight: 700; color: #475569; border: none; border-bottom: 3px solid transparent; margin-bottom: -2px; border-radius: 0; padding: 11px 18px; }
  .tva-tabs .nav-link.active { color: #1d4ed8; border-bottom-color: #1d4ed8; background: transparent; }
  .tva-tabs .nav-link:hover:not(.active) { color: #0f172a; background: #f8fafc; }
  .tva-tab-pane { background: #fff; border: 1px solid #e2e8f0; border-top: none; border-radius: 0 0 14px 14px; padding: 22px; }

  /* Grupos config */
  .tva-group { border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; background: #f8fbff; margin-bottom: 14px; }
  .tva-group:last-of-type { margin-bottom: 0; }
  .tva-group-title { font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: #475569; margin-bottom: 12px; }

  /* Productos */
  .tva-prod-toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
  .tva-prod-count  { font-weight: 700; color: #1d4ed8; font-size: .88rem; }
  .tva-prod-source { font-size: .8rem; color: #64748b; }
  .tva-products-wrap { max-height: 480px; overflow: auto; border: 1px solid #e5e7eb; border-radius: 8px; }

  /* Multimedia */
  .tva-media-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
  .tva-media-panel { border: 1px solid #dbe5f0; border-radius: 14px; background: #fff; padding: 16px; }
  .tva-media-panel-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
  .tva-media-panel-title { font-weight: 800; color: #0f172a; font-size: 1rem; }
  .tva-media-panel-sub   { color: #64748b; font-size: .82rem; margin-top: 2px; }
  .tva-media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(155px, 1fr)); gap: 10px; }
  .tva-media-item { border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px; background: #f8fafc; }
  .tva-media-preview { width: 100%; height: 110px; object-fit: cover; border-radius: 8px; background: #f3f4f6; display: block; }
  .tva-media-name { font-size: .82rem; font-weight: 600; margin-top: 6px; word-break: break-all; }
  .tva-media-size { color: #6b7280; font-size: .78rem; }
  .tva-media-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: .7rem; font-weight: 700; margin-top: 4px; }
  .tva-media-badge-tv     { background: #dcfce7; color: #166534; }
  .tva-media-badge-global { background: #e0f2fe; color: #075985; }
  .tva-empty { border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 22px 16px; text-align: center; color: #94a3b8; background: #f8fafc; }
  .tva-empty i { font-size: 1.5rem; opacity: .45; display: block; margin-bottom: 6px; }

  @media (max-width: 767px) {
    .tva-bar-tv, .tva-bar-meta { flex: 0 0 100%; }
    .tva-media-cols { grid-template-columns: 1fr; }
  }
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-tv"></i> Gestión Multi-TV</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Multi-TV</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid tva-wrap">

      <!-- Alerta global -->
      <div id="tvAdminAlert" class="alert d-none mb-3"></div>

      <!-- ─── BARRA SELECTOR TV ─────────────────────────────────── -->
      <div class="tva-bar">
        <div class="tva-bar-tv">
          <label class="tva-label" for="tvSelect">Pantalla activa</label>
          <select id="tvSelect" class="form-control form-control-sm"></select>
          <div class="tva-status-row">
            <span class="tva-chip on" id="tvChipActiva"><i class="fas fa-circle" style="font-size:.55rem;"></i> Activa</span>
            <span class="tva-chip"     id="tvChipDefault"><i class="fas fa-tv"    style="font-size:.55rem;"></i> Secundaria</span>
          </div>
        </div>

        <div class="tva-bar-meta">
          <label class="tva-label">Datos de la TV</label>
          <input id="tvEditId" type="hidden">
          <div class="input-group input-group-sm mb-2">
            <input id="tvEditNombre" class="form-control" placeholder="Nombre de la TV">
          </div>
          <div style="display:flex;gap:14px;">
            <div class="form-check form-check-inline mb-0">
              <input class="form-check-input" type="checkbox" id="tvEditActivo">
              <label class="form-check-label small font-weight-bold" for="tvEditActivo">Activa</label>
            </div>
            <div class="form-check form-check-inline mb-0">
              <input class="form-check-input" type="checkbox" id="tvEditDefault">
              <label class="form-check-label small font-weight-bold" for="tvEditDefault">Default</label>
            </div>
          </div>
        </div>

        <div class="tva-bar-actions">
          <button type="button" class="btn btn-success btn-sm" id="btnGuardarTvMeta">
            <i class="fas fa-save"></i> Guardar TV
          </button>
          <a id="tvOpenLink" href="lista_precios_tv?tv_id=<?php echo rawurlencode($tvIdContext); ?>" class="btn btn-outline-secondary btn-sm" target="_blank">
            <i class="fas fa-external-link-alt"></i> Abrir pantalla
          </a>
          <button type="button" class="btn btn-outline-primary btn-sm" id="btnAbrirModalNuevaTv">
            <i class="fas fa-plus"></i> Nueva TV
          </button>
        </div>
      </div>

      <div class="alert alert-warning border-warning mb-3" id="tvModoBanner" style="border-width:2px;">
        <div class="d-flex flex-wrap align-items-end" style="gap:12px;">
          <div style="min-width:280px;flex:1;">
            <strong><i class="fas fa-desktop mr-1"></i> Modo de esta TV</strong>
            <select id="cfgTvModo" class="form-control form-control-sm mt-1" style="max-width:420px;font-weight:700;">
              <option value="precios">Solo lista de precios</option>
              <option value="ambos">Lista de precios + Turnero (con resumen)</option>
              <option value="precios_turnero">Lista de precios + Turnero (sin resumen)</option>
              <option value="turnero">Solo turnero (pantalla completa)</option>
            </select>
            <small class="d-block text-muted mt-1">
              En <strong>Lista + Turnero</strong> se muestran los precios y, al llamar un turno, aparece un destacado grande con sonido.
              Con <strong>resumen</strong> queda el cuadro chico de últimos 3 turnos; <strong>sin resumen</strong> solo el destacado al llamar.
            </small>
          </div>
          <div>
            <span class="badge badge-secondary p-2" id="tvModoBadge">Modo: Precios</span>
          </div>
        </div>
      </div>

      <!-- ─── TABS ──────────────────────────────────────────────── -->
      <ul class="nav nav-tabs tva-tabs" id="tvAdminTabs" role="tablist">
        <li class="nav-item">
          <button class="nav-link active" id="tab-config-btn" data-toggle="tab" data-target="#tabConfig" type="button" role="tab">
            <i class="fas fa-sliders-h"></i> Configuración
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" id="tab-productos-btn" data-toggle="tab" data-target="#tabProductos" type="button" role="tab">
            <i class="fas fa-boxes"></i> Productos
            <span class="badge badge-primary ml-1" id="tabBadgeProductos">0</span>
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" id="tab-multimedia-btn" data-toggle="tab" data-target="#tabMultimedia" type="button" role="tab">
            <i class="fas fa-photo-video"></i> Multimedia
            <span class="badge badge-secondary ml-1"><?php echo (int)$tvMediaCountOwn; ?></span>
          </button>
        </li>
      </ul>

      <div class="tab-content">

        <!-- ── Tab: Configuración ─────────────────────────────── -->
        <div class="tab-pane fade show active tva-tab-pane" id="tabConfig" role="tabpanel">

          <div class="tva-group">
            <div class="tva-group-title"><i class="fas fa-palette mr-1"></i> Visual general</div>
            <div class="row">
              <div class="col-md-3 form-group">
                <label>Tema</label>
                <select id="cfgTvTema" class="form-control form-control-sm">
                  <option value="oscuro">Oscuro</option>
                  <option value="claro">Claro</option>
                </select>
              </div>
              <div class="col-md-3 form-group">
                <label>Refresh lista (seg)</label>
                <input id="cfgTvRefreshSec" type="number" min="5" class="form-control form-control-sm" value="60">
              </div>
              <div class="col-md-3 form-group">
                <label>Velocidad scroll</label>
                <select id="cfgTvScrollSpeed" class="form-control form-control-sm">
                  <option value="lento">Lento</option>
                  <option value="medio">Medio</option>
                  <option value="rapido">Rápido</option>
                </select>
              </div>
            </div>
          </div>

          <div class="tva-group">
            <div class="tva-group-title"><i class="fas fa-star mr-1"></i> Spotlight y publicidad</div>
            <div class="row">
              <div class="col-md-4 form-group">
                <label>Intervalo spotlight (seg)</label>
                <input id="cfgTvSpotIntervalSec" type="number" min="10" class="form-control form-control-sm" value="45">
              </div>
              <div class="col-md-4 form-group">
                <label>Duración spotlight (seg)</label>
                <input id="cfgTvSpotDurationSec" type="number" min="3" class="form-control form-control-sm" value="9">
              </div>
              <div class="col-md-4 form-group">
                <label>Publicidad cada N productos</label>
                <input id="cfgTvSpotMediaEvery" type="number" min="1" class="form-control form-control-sm" value="2">
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 form-group mb-0">
                <label>Fuente multimedia (spotlight)</label>
                <select id="cfgTvMediaFuente" class="form-control form-control-sm">
                  <option value="ninguna">Ninguna (sin multimedia)</option>
                  <option value="propia">Propia de esta TV</option>
                  <option value="global">Global (compartida con todas las TVs)</option>
                  <option value="ambas">Ambas (propia + global)</option>
                </select>
                <small class="text-muted">La multimedia global es independiente. Los productos destacados se configuran por TV (no existen destacados globales).</small>
              </div>
            </div>
          </div>

          <div class="tva-group">
            <div class="tva-group-title"><i class="fas fa-ticket-alt mr-1"></i> Información y marquesina</div>
            <div class="row">
              <div class="col-md-3">
                <div class="form-check mt-1 mb-2">
                  <input class="form-check-input" type="checkbox" id="cfgTvClimaActivo">
                  <label class="form-check-label" for="cfgTvClimaActivo">Mostrar clima</label>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-check mt-1 mb-2">
                  <input class="form-check-input" type="checkbox" id="cfgTvNoticiasActivo">
                  <label class="form-check-label" for="cfgTvNoticiasActivo">Mostrar noticias</label>
                </div>
              </div>
              <div class="col-md-3 form-group">
                <label>Fuente noticias</label>
                <select id="cfgTvNoticiasFuente" class="form-control form-control-sm">
                  <option value="auto">Auto</option>
                  <option value="hacker_news">Hacker News</option>
                  <option value="google_rss">Google RSS</option>
                </select>
              </div>
              <div class="col-md-3 form-group">
                <label>Cantidad noticias</label>
                <input id="cfgTvNoticiasCantidad" type="number" min="1" max="10" class="form-control form-control-sm" value="4">
              </div>
            </div>
            <div class="row">
              <div class="col-md-3 form-group mb-0">
                <label>Refresh noticias (min)</label>
                <input id="cfgTvNoticiasRefreshMin" type="number" min="2" class="form-control form-control-sm" value="15">
              </div>
              <div class="col-md-9 form-group mb-0">
                <label>Mensajes marquesina <span class="text-muted small">(uno por línea)</span></label>
                <textarea id="cfgTvMensajes" rows="3" class="form-control form-control-sm"></textarea>
              </div>
            </div>
          </div>

          <button type="button" class="btn btn-success" id="btnGuardarConfigTv">
            <i class="fas fa-save"></i> Guardar configuración
          </button>
        </div>

        <!-- ── Tab: Productos ─────────────────────────────────── -->
        <div class="tab-pane fade tva-tab-pane" id="tabProductos" role="tabpanel">
          <div class="tva-prod-toolbar">
            <input id="tvProdBuscar" class="form-control form-control-sm" style="width:220px;" placeholder="Buscar producto...">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnMarcarTodos">Marcar todos</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnDesmarcarTodos">Desmarcar todos</button>
            <button type="button" class="btn btn-outline-warning btn-sm" id="btnDestacarVisibles">Destacar visibles</button>
            <button type="button" class="btn btn-outline-warning btn-sm" id="btnQuitarDestacadoVisibles">Quitar destacados visibles</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnGuardarProductosTv">
              <i class="fas fa-save"></i> Guardar
            </button>
            <span class="tva-prod-count" id="tvProdCountLabel">0 seleccionados</span>
            <span class="tva-prod-source" id="tvDestCountLabel">0 destacados</span>
            <span class="tva-prod-source" id="tvPrecioModoCountLabel">0 tramos especiales</span>
            <span class="tva-prod-source" id="tvProdSourceLabel"></span>
          </div>
          <div class="tva-products-wrap">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th style="width:50px;">TV</th>
                  <th style="width:70px;">Dest.</th>
                  <th style="width:80px;">Código</th>
                  <th>Producto</th>
                  <th style="width:170px;">Tramo TV</th>
                  <th style="width:220px;">Etiqueta spotlight</th>
                  <th style="width:110px;">Precio</th>
                </tr>
              </thead>
              <tbody id="tvProductsBody">
                <tr><td colspan="7" class="text-muted p-3">Cargando productos...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- ── Tab: Multimedia ───────────────────────────────── -->
        <div class="tab-pane fade tva-tab-pane" id="tabMultimedia" role="tabpanel">
          <div class="tva-media-cols">

            <!-- Panel propia de la TV -->
            <div class="tva-media-panel">
              <div class="tva-media-panel-head">
                <div>
                  <div class="tva-media-panel-title"><i class="fas fa-tv mr-1"></i> Multimedia propia de esta TV</div>
                  <div class="tva-media-panel-sub">uploads/tv_spotlight/{tv_id} — privada por pantalla</div>
                </div>
                <span class="tva-chip"><?php echo (int)$tvMediaCountOwn; ?> archivo(s)</span>
              </div>

              <form method="post" enctype="multipart/form-data" class="mb-3">
                <input type="hidden" name="tv_media_tv_id" id="tvMediaTvIdUpload" value="<?php echo htmlspecialchars($tvIdContext, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="tv_media_source" value="tv">
                <div class="custom-file mb-2">
                  <input type="file" class="custom-file-input" name="tv_spotlight_media[]" id="fileUploadTv" accept="image/*,video/*" multiple>
                  <label class="custom-file-label" for="fileUploadTv">Elegir archivos...</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm btn-block">
                  <i class="fas fa-upload"></i> Subir a esta TV
                </button>
              </form>

              <?php if (empty($tvMediaItemsOwn)): ?>
                <div class="tva-empty">
                  <i class="fas fa-photo-video"></i>
                  Sin multimedia propia para esta TV
                </div>
              <?php else: ?>
                <div class="tva-media-grid">
                  <?php foreach ($tvMediaItemsOwn as $item): ?>
                    <div class="tva-media-item">
                      <?php if (!empty($item['is_video'])): ?>
                        <video class="tva-media-preview" src="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>" muted controls></video>
                      <?php else: ?>
                        <img class="tva-media-preview" src="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>" alt="preview">
                      <?php endif; ?>
                      <span class="tva-media-badge tva-media-badge-tv">Propia TV</span>
                      <div class="tva-media-name"><?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="tva-media-size"><?php echo number_format(((int)$item['size']) / 1024, 1); ?> KB</div>
                      <form method="post" class="mt-2">
                        <input type="hidden" name="tv_media_tv_id" value="<?php echo htmlspecialchars($tvIdContext, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="tv_media_source" value="tv">
                        <input type="hidden" name="eliminar_tv_media" value="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger btn-block" onclick="return confirm('¿Eliminar este archivo?')">
                          <i class="fas fa-trash"></i> Eliminar
                        </button>
                      </form>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <!-- Panel multimedia global -->
            <div class="tva-media-panel">
              <div class="tva-media-panel-head">
                <div>
                  <div class="tva-media-panel-title"><i class="fas fa-globe mr-1"></i> Multimedia global</div>
                  <div class="tva-media-panel-sub">uploads/tv_spotlight/global — compartida con todas las TVs</div>
                </div>
                <span class="tva-chip"><?php echo (int)$tvMediaCountGlobal; ?> archivo(s)</span>
              </div>

              <form method="post" enctype="multipart/form-data" class="mb-3">
                <input type="hidden" name="tv_media_tv_id" value="<?php echo htmlspecialchars($tvIdContext, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="tv_media_source" value="global">
                <div class="custom-file mb-2">
                  <input type="file" class="custom-file-input" name="tv_spotlight_media[]" id="fileUploadGlobal" accept="image/*,video/*" multiple>
                  <label class="custom-file-label" for="fileUploadGlobal">Elegir archivos...</label>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm btn-block">
                  <i class="fas fa-upload"></i> Subir a global
                </button>
              </form>

              <?php if (empty($tvMediaItemsGlobal)): ?>
                <div class="tva-empty">
                  <i class="fas fa-photo-video"></i>
                  Sin multimedia global
                </div>
              <?php else: ?>
                <div class="tva-media-grid">
                  <?php foreach ($tvMediaItemsGlobal as $item): ?>
                    <div class="tva-media-item">
                      <?php if (!empty($item['is_video'])): ?>
                        <video class="tva-media-preview" src="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>" muted controls></video>
                      <?php else: ?>
                        <img class="tva-media-preview" src="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>" alt="preview">
                      <?php endif; ?>
                      <span class="tva-media-badge" style="background:#e0e7ff;color:#3730a3;">Global</span>
                      <div class="tva-media-name"><?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="tva-media-size"><?php echo number_format(((int)$item['size']) / 1024, 1); ?> KB</div>
                      <form method="post" class="mt-2">
                        <input type="hidden" name="tv_media_tv_id" value="<?php echo htmlspecialchars($tvIdContext, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="tv_media_source" value="global">
                        <input type="hidden" name="eliminar_tv_media" value="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger btn-block" onclick="return confirm('¿Eliminar este archivo global?')">
                          <i class="fas fa-trash"></i> Eliminar
                        </button>
                      </form>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

          </div><!-- /.tva-media-cols -->
        </div>

      </div><!-- /.tab-content -->
    </div>
  </section>
</div>

<!-- ─── MODAL: NUEVA TV ───────────────────────────────────────── -->
<div class="modal fade" id="modalNuevaTv" tabindex="-1" role="dialog" aria-labelledby="modalNuevaTvLabel">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalNuevaTvLabel"><i class="fas fa-plus"></i> Nueva TV</h5>
        <button type="button" class="close" id="btnCerrarModalNuevaTvX" aria-label="Cerrar"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>ID de la TV <small class="text-muted">(letras, números, guión bajo)</small></label>
          <input id="tvNuevoId" class="form-control form-control-sm" placeholder="ej: salon_1">
        </div>
        <div class="form-group mb-0">
          <label>Nombre</label>
          <input id="tvNuevoNombre" class="form-control form-control-sm" placeholder="ej: Salón principal">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" id="btnCerrarModalNuevaTv">Cancelar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btnCrearTv">
          <i class="fas fa-plus"></i> Crear TV
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const BALMANZ_API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
const INITIAL_TV_ID = <?= json_encode($tvIdContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const TV_MODOS_VALIDOS = ['precios', 'ambos', 'precios_turnero', 'turnero'];

function normalizarTvModo(modo) {
  const m = String(modo || 'precios').toLowerCase();
  return TV_MODOS_VALIDOS.includes(m) ? m : 'precios';
}

function tvModoConTurneroEnLista(modo) {
  return ['ambos', 'precios_turnero'].includes(normalizarTvModo(modo));
}

function tvModoConTurneroActivo(modo) {
  return ['ambos', 'precios_turnero', 'turnero'].includes(normalizarTvModo(modo));
}

let tvItems = [];
let productos = [];
let productoIdsSeleccionados = new Set();
let productoIdsDestacados = new Set();
let productoPrecioModos = {};
let productoDestacadoLabels = {};
let tvActualId = INITIAL_TV_ID || 'default';
let productosSource = 'pendiente';
let modalNuevaTvBackdrop = null;

function escAttr(v) {
  return String(v ?? '')
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function showAlert(tipo, msg) {
  const el = document.getElementById('tvAdminAlert');
  if (!el) return;
  el.className = `alert alert-${tipo}`;
  el.textContent = msg;
  el.classList.remove('d-none');
  setTimeout(() => el.classList.add('d-none'), 4500);
}

function buildApiUrl(action, extra = {}) {
  const qs = new URLSearchParams();
  qs.set('action', action);
  Object.keys(extra || {}).forEach((k) => {
    if (extra[k] !== null && extra[k] !== undefined && String(extra[k]) !== '') {
      qs.set(k, String(extra[k]));
    }
  });
  return `${BALMANZ_API}?${qs.toString()}`;
}

async function apiGet(action, params = {}) {
  const r = await fetch(buildApiUrl(action, params), { cache: 'no-store' });
  return r.json();
}

async function apiPost(action, payload) {
  const r = await fetch(buildApiUrl(action), {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload || {})
  });
  return r.json();
}

function actualizarHiddenMedia(tvId) {
  document.querySelectorAll('input[name="tv_media_tv_id"]').forEach((inp) => { inp.value = tvId; });
}

let tvConfigActual = {};

function actualizarSelectorBar() {
  const tv = tvItems.find(v => v.id_tv === tvActualId);
  if (!tv) return;

  const chipActiva = document.getElementById('tvChipActiva');
  if (chipActiva) {
    chipActiva.className = `tva-chip ${tv.activo ? 'on' : 'off'}`;
    chipActiva.innerHTML = `<i class="fas fa-circle" style="font-size:.55rem;"></i> ${tv.activo ? 'Activa' : 'Inactiva'}`;
  }

  const chipDefault = document.getElementById('tvChipDefault');
  if (chipDefault) {
    chipDefault.className = `tva-chip ${tv.es_default ? 'default' : ''}`;
    chipDefault.innerHTML = tv.es_default
      ? '<i class="fas fa-star" style="font-size:.55rem;"></i> TV Default'
      : '<i class="fas fa-tv"   style="font-size:.55rem;"></i> Secundaria';
  }

  const openLink = document.getElementById('tvOpenLink');
  if (openLink) {
    const modo = String((tvConfigActual && tvConfigActual.tv_modo) || 'precios').toLowerCase();
    const pagina = (modo === 'turnero') ? 'turnero_pantalla' : 'lista_precios_tv';
    openLink.href = `${pagina}?tv_id=${encodeURIComponent(tvActualId)}`;
    openLink.innerHTML = (modo === 'turnero')
      ? '<i class="fas fa-external-link-alt"></i> Abrir turnero'
      : '<i class="fas fa-external-link-alt"></i> Abrir pantalla';
  }

  const modoBadge = document.getElementById('tvModoBadge');
  const modoBanner = document.getElementById('tvModoBanner');
  const modoSel = document.getElementById('cfgTvModo');
  const modoActual = (modoSel && TV_MODOS_VALIDOS.includes(modoSel.value))
    ? modoSel.value
    : normalizarTvModo((tvConfigActual && tvConfigActual.tv_modo) || 'precios');
  if (modoBadge) {
    if (modoActual === 'ambos') {
      modoBadge.className = 'badge badge-success p-2';
      modoBadge.textContent = 'Modo: PRECIOS + TURNERO (con resumen)';
    } else if (modoActual === 'precios_turnero') {
      modoBadge.className = 'badge badge-success p-2';
      modoBadge.textContent = 'Modo: PRECIOS + TURNERO (sin resumen)';
    } else if (modoActual === 'turnero') {
      modoBadge.className = 'badge badge-warning p-2';
      modoBadge.textContent = 'Modo: SOLO TURNERO';
    } else {
      modoBadge.className = 'badge badge-secondary p-2';
      modoBadge.textContent = 'Modo: Solo precios';
    }
  }
  if (modoBanner) {
    modoBanner.className = tvModoConTurneroActivo(modoActual)
      ? 'alert alert-success border-success mb-3'
      : 'alert alert-warning border-warning mb-3';
    modoBanner.style.borderWidth = '2px';
  }
}

function actualizarResumenProductos() {
  const totalSel = productoIdsSeleccionados.size;
  const totalDest = productoIdsDestacados.size;
  const totalTramosCustom = Object.values(productoPrecioModos || {}).filter((v) => String(v || 'minorista') !== 'minorista').length;
  const totalProds = Array.isArray(productos) ? productos.length : 0;
  const textoOrigen = productosSource === 'tv_productos'
    ? 'Asignación propia de esta TV'
    : (productosSource === 'en_tv_global' ? 'Fallback global (sin asignación propia)' : '');

  const countLabel = document.getElementById('tvProdCountLabel');
  if (countLabel) countLabel.textContent = `${totalSel} / ${totalProds} seleccionados`;

  const srcLabel = document.getElementById('tvProdSourceLabel');
  if (srcLabel) srcLabel.textContent = textoOrigen;

  const destLabel = document.getElementById('tvDestCountLabel');
  if (destLabel) destLabel.textContent = `${totalDest} destacados`;

  const modoLabel = document.getElementById('tvPrecioModoCountLabel');
  if (modoLabel) modoLabel.textContent = `${totalTramosCustom} tramos especiales`;

  const tabBadge = document.getElementById('tabBadgeProductos');
  if (tabBadge) tabBadge.textContent = String(totalSel);
}

function renderTvSelect() {
  const select = document.getElementById('tvSelect');
  if (!select) return;

  select.innerHTML = tvItems.map((tv) => {
    const markDefault = tv.es_default ? ' (default)' : '';
    const markInactive = tv.activo ? '' : ' [inactiva]';
    return `<option value="${tv.id_tv}">${tv.nombre} · ${tv.id_tv}${markDefault}${markInactive}</option>`;
  }).join('');

  const exists = tvItems.some(tv => tv.id_tv === tvActualId);
  if (!exists && tvItems.length) {
    const tvDef = tvItems.find(tv => tv.es_default) || tvItems[0];
    tvActualId = tvDef.id_tv;
  }

  select.value = tvActualId;
  actualizarHiddenMedia(tvActualId);
  actualizarSelectorBar();
}

function cargarMetaTvSeleccionada() {
  const tv = tvItems.find(v => v.id_tv === tvActualId);
  if (!tv) return;
  document.getElementById('tvEditId').value = tv.id_tv;
  document.getElementById('tvEditNombre').value = tv.nombre || tv.id_tv;
  document.getElementById('tvEditActivo').checked = !!tv.activo;
  document.getElementById('tvEditDefault').checked = !!tv.es_default;
}

async function cargarTvs() {
  const d = await apiGet('tvs_listar');
  if (!d.success || !d.data) throw new Error(d.error || 'No se pudo cargar TVs');
  tvItems = Array.isArray(d.data.items) ? d.data.items : [];
  if (!tvItems.length) throw new Error('No hay TVs disponibles');
  renderTvSelect();
  cargarMetaTvSeleccionada();
}

function aplicarConfigForm(cfg) {
  tvConfigActual = cfg || {};
  document.getElementById('cfgTvModo').value = normalizarTvModo(cfg.tv_modo || 'precios');
  document.getElementById('cfgTvTema').value = (cfg.tv_tema === 'claro') ? 'claro' : 'oscuro';
  document.getElementById('cfgTvRefreshSec').value = Math.max(5, Math.round((parseInt(cfg.tv_refresh_ms || 15000, 10) || 15000) / 1000));
  document.getElementById('cfgTvScrollSpeed').value = ['lento', 'medio', 'rapido'].includes(String(cfg.tv_scroll_speed || '').toLowerCase()) ? String(cfg.tv_scroll_speed).toLowerCase() : 'medio';
  document.getElementById('cfgTvSpotIntervalSec').value = Math.max(10, Math.round((parseInt(cfg.tv_spotlight_interval_ms || 45000, 10) || 45000) / 1000));
  document.getElementById('cfgTvSpotDurationSec').value = Math.max(3, Math.round((parseInt(cfg.tv_spotlight_duration_ms || 9000, 10) || 9000) / 1000));
  document.getElementById('cfgTvSpotMediaEvery').value = Math.max(1, parseInt(cfg.tv_spotlight_media_every || 2, 10) || 2);
  const mediaFuente = String(cfg.tv_media_fuente || 'propia').toLowerCase();
  document.getElementById('cfgTvMediaFuente').value = ['ninguna', 'propia', 'global', 'ambas'].includes(mediaFuente) ? mediaFuente : 'propia';
  document.getElementById('cfgTvClimaActivo').checked = !!cfg.tv_clima_activo;
  document.getElementById('cfgTvNoticiasActivo').checked = !!cfg.tv_noticias_activo;
  document.getElementById('cfgTvNoticiasFuente').value = ['auto', 'hacker_news', 'google_rss'].includes(String(cfg.tv_noticias_fuente || '').toLowerCase()) ? String(cfg.tv_noticias_fuente).toLowerCase() : 'auto';
  document.getElementById('cfgTvNoticiasCantidad').value = Math.max(1, Math.min(10, parseInt(cfg.tv_noticias_cantidad || 4, 10) || 4));
  document.getElementById('cfgTvNoticiasRefreshMin').value = Math.max(2, Math.round((parseInt(cfg.tv_noticias_refresh_ms || 900000, 10) || 900000) / 60000));
  const mensajes = Array.isArray(cfg.tv_marquesina_mensajes) ? cfg.tv_marquesina_mensajes : [];
  document.getElementById('cfgTvMensajes').value = mensajes.join('\n');
  actualizarSelectorBar();
}

async function cargarConfigTv() {
  const d = await apiGet('tv_configuracion', { tv_id: tvActualId });
  if (!d.success || !d.data || !d.data.config) throw new Error(d.error || 'No se pudo cargar config TV');
  aplicarConfigForm(d.data.config);
}

async function cargarProductos() {
  const d = await apiGet('productos');
  if (!d.success || !Array.isArray(d.data)) throw new Error(d.error || 'No se pudieron cargar productos');
  productos = d.data;
  actualizarResumenProductos();
}

async function cargarDestacadosTv() {
  const d = await apiGet('tv_destacados', { tv_id: tvActualId });
  if (!d.success || !d.data) throw new Error(d.error || 'No se pudo cargar destacados TV');
  const ids = Array.isArray(d.data.destacado_ids) ? d.data.destacado_ids : [];
  productoIdsDestacados = new Set(ids.map(v => parseInt(v, 10)).filter(v => Number.isFinite(v) && v > 0));
  productoDestacadoLabels = (d.data.destacado_labels && typeof d.data.destacado_labels === 'object') ? d.data.destacado_labels : {};
  actualizarResumenProductos();
}

async function cargarSeleccionProductosTv() {
  const d = await apiGet('tv_productos', { tv_id: tvActualId });
  if (!d.success || !d.data) throw new Error(d.error || 'No se pudo cargar selección de productos TV');
  const ids = Array.isArray(d.data.producto_ids) ? d.data.producto_ids : [];
  productoPrecioModos = (d.data.precio_modos && typeof d.data.precio_modos === 'object') ? d.data.precio_modos : {};
  productosSource = String(d.data.filtro || 'pendiente');
  productoIdsSeleccionados = new Set(ids.map(v => parseInt(v, 10)).filter(v => Number.isFinite(v) && v > 0));
  actualizarResumenProductos();
}

function optionsPrecioModoTv(selected) {
  const actual = ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'].includes(String(selected || '').toLowerCase())
    ? String(selected).toLowerCase()
    : 'minorista';
  const options = [
    ['minorista', 'Minorista'],
    ['mayorista', 'Mayorista base'],
    ['mayorista1', 'Tramo 1'],
    ['mayorista2', 'Tramo 2'],
    ['mayorista3', 'Tramo 3']
  ];
  return options.map(([value, label]) => `<option value="${value}" ${actual === value ? 'selected' : ''}>${label}</option>`).join('');
}

function renderProductos() {
  const body = document.getElementById('tvProductsBody');
  if (!body) return;

  const q = String(document.getElementById('tvProdBuscar').value || '').trim().toLowerCase();
  const rows = productos.filter((p) => {
    const txt = `${p.codigo || ''} ${p.nombre || ''}`.toLowerCase();
    return q === '' || txt.includes(q);
  });

  if (!rows.length) {
    body.innerHTML = '<tr><td colspan="7" class="text-muted p-3">Sin resultados</td></tr>';
    return;
  }

  body.innerHTML = rows.map((p) => {
    const id = parseInt(p.idProducto || 0, 10);
    const checked = productoIdsSeleccionados.has(id) ? 'checked' : '';
    const checkedDest = productoIdsDestacados.has(id) ? 'checked' : '';
    const precioModo = productoPrecioModos[String(id)] || 'minorista';
    const destLabel = String(productoDestacadoLabels[String(id)] || '').slice(0, 40);
    const codigo = String(p.codigo || '').padStart(3, '0');
    const nombre = String(p.nombre || 'Producto');
    const precio = Number(p.precio || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return `<tr>
      <td><input type="checkbox" class="js-tv-prod" data-id="${id}" ${checked}></td>
      <td><input type="checkbox" class="js-tv-dest" data-id="${id}" ${checkedDest}></td>
      <td>${codigo}</td>
      <td>${nombre}</td>
      <td><select class="form-control form-control-sm js-tv-price-mode" data-id="${id}">${optionsPrecioModoTv(precioModo)}</select></td>
      <td><input type="text" class="form-control form-control-sm js-tv-dest-label" data-id="${id}" maxlength="40" placeholder="PRODUCTO DESTACADO" value="${escAttr(destLabel)}" ${checkedDest ? '' : 'disabled'}></td>
      <td>$ ${precio}</td>
    </tr>`;
  }).join('');

  actualizarResumenProductos();
}

function leerIdsSeleccionados() {
  const set = new Set();
  document.querySelectorAll('.js-tv-prod').forEach((el) => {
    const id = parseInt(el.getAttribute('data-id') || '0', 10);
    if (id > 0 && el.checked) set.add(id);
  });
  return Array.from(set);
}

async function guardarMetaTv() {
  const tvId = document.getElementById('tvEditId').value.trim().toLowerCase();
  const nombre = document.getElementById('tvEditNombre').value.trim();
  const activo = document.getElementById('tvEditActivo').checked ? 1 : 0;
  const esDefault = document.getElementById('tvEditDefault').checked ? 1 : 0;
  const d = await apiPost('tv_guardar', { tv_id: tvId, nombre, activo, es_default: esDefault });
  if (!d.success) throw new Error(d.error || 'No se pudo guardar TV');
  showAlert('success', 'TV guardada correctamente');
  await cargarTvs();
}

async function crearTv() {
  const tvId = document.getElementById('tvNuevoId').value.trim().toLowerCase();
  const nombre = document.getElementById('tvNuevoNombre').value.trim() || tvId;
  if (!/^[a-z0-9_-]{1,60}$/.test(tvId)) {
    showAlert('warning', 'ID TV inválido. Use letras, números, guion o guion bajo.');
    return;
  }
  const d = await apiPost('tv_guardar', { tv_id: tvId, nombre, activo: 1, es_default: 0 });
  if (!d.success) throw new Error(d.error || 'No se pudo crear TV');
  document.getElementById('tvNuevoId').value = '';
  document.getElementById('tvNuevoNombre').value = '';
  cerrarModalNuevaTv();
  showAlert('success', 'TV creada correctamente');
  window.location.href = `tvs_admin?tv_id=${encodeURIComponent(tvId)}`;
}

function abrirModalNuevaTv() {
  const modal = document.getElementById('modalNuevaTv');
  if (!modal) return;

  if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
    window.jQuery(modal).modal('show');
  } else {
    modal.style.display = 'block';
    modal.classList.add('show');
    modal.setAttribute('aria-modal', 'true');
    modal.removeAttribute('aria-hidden');
    document.body.classList.add('modal-open');

    if (!modalNuevaTvBackdrop) {
      modalNuevaTvBackdrop = document.createElement('div');
      modalNuevaTvBackdrop.className = 'modal-backdrop fade show';
      document.body.appendChild(modalNuevaTvBackdrop);
    }
  }

  const inputId = document.getElementById('tvNuevoId');
  if (inputId) inputId.focus();
}

function cerrarModalNuevaTv() {
  const modal = document.getElementById('modalNuevaTv');
  if (!modal) return;

  if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
    window.jQuery(modal).modal('hide');
  } else {
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    modal.removeAttribute('aria-modal');
    document.body.classList.remove('modal-open');

    if (modalNuevaTvBackdrop && modalNuevaTvBackdrop.parentNode) {
      modalNuevaTvBackdrop.parentNode.removeChild(modalNuevaTvBackdrop);
    }
    modalNuevaTvBackdrop = null;
  }
}

async function guardarConfigTv() {
  const tvModo = normalizarTvModo(document.getElementById('cfgTvModo').value);
  const payload = {
    tv_modo: tvModo,
    tv_turnero_activo: tvModoConTurneroActivo(tvModo) ? 1 : 0,
    tv_tema: document.getElementById('cfgTvTema').value === 'claro' ? 'claro' : 'oscuro',
    tv_refresh_ms: Math.max(5000, (parseInt(document.getElementById('cfgTvRefreshSec').value || '15', 10) || 15) * 1000),
    tv_scroll_speed: ['lento', 'medio', 'rapido'].includes(document.getElementById('cfgTvScrollSpeed').value) ? document.getElementById('cfgTvScrollSpeed').value : 'medio',
    tv_spotlight_interval_ms: Math.max(10000, (parseInt(document.getElementById('cfgTvSpotIntervalSec').value || '45', 10) || 45) * 1000),
    tv_spotlight_duration_ms: Math.max(3000, (parseInt(document.getElementById('cfgTvSpotDurationSec').value || '9', 10) || 9) * 1000),
    tv_spotlight_media_every: Math.max(1, parseInt(document.getElementById('cfgTvSpotMediaEvery').value || '2', 10) || 2),
    tv_media_fuente: (['ninguna', 'propia', 'global', 'ambas'].includes(document.getElementById('cfgTvMediaFuente').value) ? document.getElementById('cfgTvMediaFuente').value : 'propia'),
    tv_clima_activo: document.getElementById('cfgTvClimaActivo').checked ? 1 : 0,
    tv_noticias_activo: document.getElementById('cfgTvNoticiasActivo').checked ? 1 : 0,
    tv_noticias_fuente: ['auto', 'hacker_news', 'google_rss'].includes(document.getElementById('cfgTvNoticiasFuente').value) ? document.getElementById('cfgTvNoticiasFuente').value : 'auto',
    tv_noticias_cantidad: Math.max(1, Math.min(10, parseInt(document.getElementById('cfgTvNoticiasCantidad').value || '4', 10) || 4)),
    tv_noticias_refresh_ms: Math.max(120000, (parseInt(document.getElementById('cfgTvNoticiasRefreshMin').value || '15', 10) || 15) * 60000),
    tv_marquesina_mensajes: (document.getElementById('cfgTvMensajes').value || '').split(/\r?\n/).map(v => v.trim()).filter(v => v.length > 0)
  };
  if (payload.tv_spotlight_duration_ms >= payload.tv_spotlight_interval_ms) {
    payload.tv_spotlight_duration_ms = Math.max(3000, payload.tv_spotlight_interval_ms - 1500);
  }
  const d = await apiPost('tv_guardar_configuracion', { tv_id: tvActualId, config: payload });
  if (!d.success) throw new Error(d.error || 'No se pudo guardar configuración TV');
  showAlert('success', 'Configuración de TV guardada');
}

async function guardarProductosTv() {
  const ids = Array.from(productoIdsSeleccionados)
    .map((v) => parseInt(v, 10))
    .filter((v) => Number.isFinite(v) && v > 0);
  const modosSanitizados = {};
  Object.keys(productoPrecioModos || {}).forEach((key) => {
    const id = parseInt(key, 10);
    if (!Number.isFinite(id) || id <= 0) return;
    const modo = String(productoPrecioModos[key] || 'minorista').toLowerCase();
    modosSanitizados[String(id)] = ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'].includes(modo) ? modo : 'minorista';
  });
  const d = await apiPost('tv_guardar_productos', { tv_id: tvActualId, producto_ids: ids, precio_modos: modosSanitizados });
  if (!d.success) throw new Error(d.error || 'No se pudieron guardar productos TV');

  const idsDest = Array.from(productoIdsDestacados)
    .map((v) => parseInt(v, 10))
    .filter((v) => Number.isFinite(v) && v > 0);
  // Tomar el valor actual del DOM para no depender del evento change (blur).
  document.querySelectorAll('.js-tv-dest-label').forEach((el) => {
    const id = parseInt(el.getAttribute('data-id') || '0', 10);
    if (!Number.isFinite(id) || id <= 0) return;
    const txt = String(el.value || '').trim().slice(0, 40);
    if (txt === '') {
      delete productoDestacadoLabels[String(id)];
    } else {
      productoDestacadoLabels[String(id)] = txt;
    }
  });
  const labelsSanitizadas = {};
  idsDest.forEach((id) => {
    const k = String(id);
    const label = String(productoDestacadoLabels[k] || '').trim().slice(0, 40);
    if (label !== '') {
      labelsSanitizadas[k] = label;
    }
  });
  const dDest = await apiPost('tv_guardar_destacados', { tv_id: tvActualId, destacado_ids: idsDest, destacado_labels: labelsSanitizadas });
  if (!dDest.success) throw new Error(dDest.error || 'No se pudieron guardar productos destacados');

  showAlert('success', `Productos guardados para ${tvActualId}: ${ids.length}`);
  productosSource = 'tv_productos';
  productoIdsSeleccionados = new Set(ids);
  productoPrecioModos = (d.data && d.data.precio_modos && typeof d.data.precio_modos === 'object') ? d.data.precio_modos : modosSanitizados;
  productoIdsDestacados = new Set(idsDest);
  productoDestacadoLabels = (dDest.data && dDest.data.destacado_labels && typeof dDest.data.destacado_labels === 'object') ? dDest.data.destacado_labels : labelsSanitizadas;
  actualizarResumenProductos();
}

function activarTab(targetId) {
  document.querySelectorAll('.tva-tabs .nav-link').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-pane').forEach(p => { p.classList.remove('show', 'active'); });
  const btn = document.querySelector(`.tva-tabs [data-target="${targetId}"]`);
  const pane = document.querySelector(targetId);
  if (btn) btn.classList.add('active');
  if (pane) { pane.classList.add('show', 'active'); }
}

function bindEvents() {
  // Tab switching propio (no depende del plugin jQuery de Bootstrap)
  document.querySelectorAll('.tva-tabs [data-target]').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      activarTab(this.getAttribute('data-target'));
    });
  });

  document.getElementById('tvSelect').addEventListener('change', (e) => {
    const nextTvId = String(e.target.value || '').trim();
    if (!nextTvId) return;
    window.location.href = `tvs_admin?tv_id=${encodeURIComponent(nextTvId)}`;
  });

  const btnAbrirModal = document.getElementById('btnAbrirModalNuevaTv');
  if (btnAbrirModal) {
    btnAbrirModal.addEventListener('click', abrirModalNuevaTv);
  }

  const btnCerrarModal = document.getElementById('btnCerrarModalNuevaTv');
  if (btnCerrarModal) {
    btnCerrarModal.addEventListener('click', cerrarModalNuevaTv);
  }

  const btnCerrarModalX = document.getElementById('btnCerrarModalNuevaTvX');
  if (btnCerrarModalX) {
    btnCerrarModalX.addEventListener('click', cerrarModalNuevaTv);
  }

  const modalNuevaTv = document.getElementById('modalNuevaTv');
  if (modalNuevaTv) {
    modalNuevaTv.addEventListener('click', (e) => {
      if (e.target === modalNuevaTv) {
        cerrarModalNuevaTv();
      }
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const modal = document.getElementById('modalNuevaTv');
      if (modal && modal.classList.contains('show')) {
        cerrarModalNuevaTv();
      }
    }
  });

  document.getElementById('btnCrearTv').addEventListener('click', async () => {
    try { await crearTv(); } catch (e) { showAlert('danger', e.message || 'Error creando TV'); }
  });

  ['tvNuevoId', 'tvNuevoNombre'].forEach((idCampo) => {
    const campo = document.getElementById(idCampo);
    if (!campo) return;
    campo.addEventListener('keydown', async (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      try { await crearTv(); } catch (err) { showAlert('danger', err.message || 'Error creando TV'); }
    });
  });

  document.getElementById('btnGuardarTvMeta').addEventListener('click', async () => {
    try { await guardarMetaTv(); } catch (e) { showAlert('danger', e.message || 'Error guardando TV'); }
  });

  document.getElementById('btnGuardarConfigTv').addEventListener('click', async () => {
    try { await guardarConfigTv(); } catch (e) { showAlert('danger', e.message || 'Error guardando configuración'); }
  });

  const cfgTvModoEl = document.getElementById('cfgTvModo');
  if (cfgTvModoEl) {
    cfgTvModoEl.addEventListener('change', async () => {
      const nuevoModo = normalizarTvModo(cfgTvModoEl.value);
      tvConfigActual = Object.assign({}, tvConfigActual || {}, {
        tv_modo: nuevoModo,
        tv_turnero_activo: tvModoConTurneroActivo(nuevoModo) ? 1 : 0,
      });
      actualizarSelectorBar();
      try {
        const d = await apiPost('tv_guardar_configuracion', {
          tv_id: tvActualId,
          config: {
            tv_modo: nuevoModo,
            tv_turnero_activo: tvModoConTurneroActivo(nuevoModo) ? 1 : 0,
          },
        });
        if (!d.success) throw new Error(d.error || 'No se pudo guardar el modo');
        if (d.data && d.data.config) {
          tvConfigActual = d.data.config;
        }
        actualizarSelectorBar();
        let msg = 'TV en modo solo lista de precios.';
        if (nuevoModo === 'ambos') msg = 'TV en modo PRECIOS + TURNERO con resumen de últimos turnos.';
        if (nuevoModo === 'precios_turnero') msg = 'TV en modo PRECIOS + TURNERO sin resumen (solo destacado al llamar).';
        if (nuevoModo === 'turnero') msg = 'TV en modo solo turnero (pantalla completa).';
        showAlert('success', msg);
      } catch (e) {
        showAlert('danger', e.message || 'Error guardando modo TV');
      }
    });
  }

  document.getElementById('btnGuardarProductosTv').addEventListener('click', async () => {
    try { await guardarProductosTv(); } catch (e) { showAlert('danger', e.message || 'Error guardando productos'); }
  });

  document.getElementById('tvProdBuscar').addEventListener('input', renderProductos);

  document.getElementById('tvProductsBody').addEventListener('change', (e) => {
    if (!e.target.classList.contains('js-tv-prod') && !e.target.classList.contains('js-tv-dest') && !e.target.classList.contains('js-tv-price-mode') && !e.target.classList.contains('js-tv-dest-label')) return;
    const id = parseInt(e.target.getAttribute('data-id') || '0', 10);
    if (id <= 0) return;
    if (e.target.classList.contains('js-tv-price-mode')) {
      const modo = String(e.target.value || 'minorista').toLowerCase();
      productoPrecioModos[String(id)] = ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'].includes(modo) ? modo : 'minorista';
    }
    if (e.target.classList.contains('js-tv-prod')) {
      if (e.target.checked) productoIdsSeleccionados.add(id);
      else productoIdsSeleccionados.delete(id);
    }
    if (e.target.classList.contains('js-tv-dest')) {
      if (e.target.checked) productoIdsDestacados.add(id);
      else {
        productoIdsDestacados.delete(id);
        delete productoDestacadoLabels[String(id)];
      }
      const labelInput = document.querySelector(`.js-tv-dest-label[data-id="${id}"]`);
      if (labelInput) {
        labelInput.disabled = !e.target.checked;
      }
    }
    if (e.target.classList.contains('js-tv-dest-label')) {
      const texto = String(e.target.value || '').trim().slice(0, 40);
      if (texto === '') {
        delete productoDestacadoLabels[String(id)];
      } else {
        productoDestacadoLabels[String(id)] = texto;
      }
    }
    actualizarResumenProductos();
  });

  document.getElementById('btnMarcarTodos').addEventListener('click', () => {
    document.querySelectorAll('.js-tv-prod').forEach((el) => {
      el.checked = true;
      const id = parseInt(el.getAttribute('data-id') || '0', 10);
      if (id > 0) productoIdsSeleccionados.add(id);
    });
    actualizarResumenProductos();
  });

  document.getElementById('btnDesmarcarTodos').addEventListener('click', () => {
    document.querySelectorAll('.js-tv-prod').forEach((el) => {
      el.checked = false;
      const id = parseInt(el.getAttribute('data-id') || '0', 10);
      if (id > 0) productoIdsSeleccionados.delete(id);
    });
    actualizarResumenProductos();
  });

  document.getElementById('btnDestacarVisibles').addEventListener('click', () => {
    document.querySelectorAll('.js-tv-dest').forEach((el) => {
      el.checked = true;
      const id = parseInt(el.getAttribute('data-id') || '0', 10);
      if (id > 0) productoIdsDestacados.add(id);
    });
    document.querySelectorAll('.js-tv-dest-label').forEach((el) => {
      el.disabled = false;
    });
    actualizarResumenProductos();
  });

  document.getElementById('btnQuitarDestacadoVisibles').addEventListener('click', () => {
    document.querySelectorAll('.js-tv-dest').forEach((el) => {
      el.checked = false;
      const id = parseInt(el.getAttribute('data-id') || '0', 10);
      if (id > 0) {
        productoIdsDestacados.delete(id);
        delete productoDestacadoLabels[String(id)];
      }
    });
    document.querySelectorAll('.js-tv-dest-label').forEach((el) => {
      el.disabled = true;
      el.value = '';
    });
    actualizarResumenProductos();
  });

  // Custom file label update
  document.querySelectorAll('.custom-file-input').forEach((input) => {
    input.addEventListener('change', function () {
      const label = this.nextElementSibling;
      if (!label) return;
      const files = this.files;
      label.textContent = files && files.length > 1 ? `${files.length} archivos seleccionados` : (files && files[0] ? files[0].name : 'Elegir archivos...');
    });
  });
}

async function init() {
  try {
    bindEvents();
    await cargarTvs();
    await Promise.all([cargarConfigTv(), cargarProductos(), cargarSeleccionProductosTv(), cargarDestacadosTv()]);
    renderProductos();
  } catch (e) {
    showAlert('danger', e.message || 'Error inicializando módulo TV');
  }
}

init();
</script>

<?php include('inc/footer.php'); ?>
