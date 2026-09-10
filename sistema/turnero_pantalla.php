<?php
if (!headers_sent()) {
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  header('Expires: 0');
}
include('includes.php');

$tvIdRaw = strtolower(trim((string)($_GET['tv_id'] ?? '')));
$tvId = preg_match('/^[a-z0-9_-]{1,60}$/', $tvIdRaw) ? $tvIdRaw : '';
$tvTemaForzadoRaw = strtolower(trim((string)($_GET['tema'] ?? '')));
$tvTemaForzado = in_array($tvTemaForzadoRaw, ['oscuro', 'claro'], true) ? $tvTemaForzadoRaw : 'oscuro';

$balmanzCfg = @file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'balmanz_config.json');
$nombreNegocio = 'Frigo 5 de Mayo';
$tvTema = $tvTemaForzado;
if ($balmanzCfg !== false) {
    $parsed = json_decode($balmanzCfg, true);
    if (is_array($parsed)) {
        $nombreNegocio = trim((string)($parsed['nombre_negocio'] ?? $nombreNegocio));
        if ($tvTemaForzado === 'oscuro' && isset($parsed['tv_tema'])) {
            $tvTemaCfg = strtolower(trim((string)$parsed['tv_tema']));
            if (in_array($tvTemaCfg, ['oscuro', 'claro'], true)) {
                $tvTema = $tvTemaCfg;
            }
        }
        if ($tvId !== '' && isset($parsed['tvs'][$tvId]['config']['tv_tema'])) {
            $tvTemaTv = strtolower(trim((string)$parsed['tvs'][$tvId]['config']['tv_tema']));
            if (in_array($tvTemaTv, ['oscuro', 'claro'], true)) {
                $tvTema = $tvTemaTv;
            }
        }
    }
}
?>

<style>
.main-header, .main-footer, .content-header { display: none !important; }
.content-wrapper { margin: 0 !important; padding: 0 !important; background: transparent !important; }
.wrapper, body { overflow: hidden; }

:root {
  --tv-vh: 1vh;
  --bg: #060606;
  --panel: #111111;
  --card: #181818;
  --border: rgba(203,160,72,.35);
  --text: #f3ecd2;
  --muted: #c9bb8a;
  --accent: #d9b45f;
  --flash: #ffe08a;
}

html[data-tema="claro"] {
  --bg: #f7f3ea;
  --panel: #ffffff;
  --card: #fffdf8;
  --border: rgba(120,84,20,.25);
  --text: #2b2418;
  --muted: #6f6248;
  --accent: #a8741d;
  --flash: #ffd56a;
}

.turnero-wrap {
  min-height: calc(var(--tv-vh, 1vh) * 100);
  background:
    radial-gradient(circle at top left, rgba(217,180,95,.18), transparent 28%),
    radial-gradient(circle at bottom right, rgba(217,180,95,.10), transparent 30%),
    var(--bg);
  color: var(--text);
  font-family: "Segoe UI", Tahoma, sans-serif;
  display: flex;
  flex-direction: column;
  padding: 1.2rem 1.4rem 1rem;
  box-sizing: border-box;
}

.turnero-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.turnero-title {
  font-size: clamp(1.4rem, 2.4vw, 2.4rem);
  font-weight: 900;
  letter-spacing: .04em;
  text-transform: uppercase;
}

.turnero-sub {
  color: var(--muted);
  font-size: clamp(.85rem, 1.2vw, 1.1rem);
  margin-top: .2rem;
}

.turnero-rollo {
  text-align: right;
  font-size: clamp(.85rem, 1.1vw, 1rem);
  color: var(--muted);
}

.turnero-rollo strong {
  display: block;
  color: var(--accent);
  font-size: clamp(1rem, 1.5vw, 1.35rem);
}

.turnero-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1rem;
  min-height: 0;
}

.turnero-card {
  background: linear-gradient(180deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
  border: 2px solid var(--border);
  border-radius: 18px;
  padding: 1rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 0;
  transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
}

.turnero-card.flash {
  animation: turneroFlash .9s ease;
}

@keyframes turneroFlash {
  0% { transform: scale(1); box-shadow: 0 0 0 rgba(255,224,138,0); border-color: var(--border); }
  35% { transform: scale(1.03); box-shadow: 0 0 40px rgba(255,224,138,.45); border-color: var(--flash); }
  100% { transform: scale(1); box-shadow: 0 0 0 rgba(255,224,138,0); border-color: var(--border); }
}

.turnero-card-label {
  font-size: clamp(.95rem, 1.5vw, 1.35rem);
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--muted);
  margin-bottom: .5rem;
}

.turnero-card-num {
  font-size: clamp(4rem, 12vw, 11rem);
  font-weight: 900;
  line-height: .95;
  color: var(--accent);
  font-variant-numeric: tabular-nums;
}

.turnero-card-num.empty {
  color: rgba(201,187,138,.35);
  font-size: clamp(2.5rem, 6vw, 5rem);
}

.turnero-footer {
  margin-top: .8rem;
  padding-top: .7rem;
  border-top: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  color: var(--muted);
  font-size: .95rem;
}

.turnero-last-call {
  font-size: clamp(1rem, 1.8vw, 1.5rem);
  color: var(--text);
}

.turnero-last-call strong {
  color: var(--accent);
}

.turnero-status-dot {
  width: .55rem;
  height: .55rem;
  border-radius: 50%;
  background: #34d399;
  display: inline-block;
  margin-right: .35rem;
}

@media (max-width: 900px) {
  .turnero-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 560px) {
  .turnero-grid { grid-template-columns: 1fr; }
  .turnero-head { flex-direction: column; align-items: flex-start; }
  .turnero-rollo { text-align: left; }
}
</style>

<div class="turnero-wrap" id="turneroWrap">
  <div class="turnero-head">
    <div>
      <div class="turnero-title" id="turneroTitulo"><?= htmlspecialchars($nombreNegocio) ?></div>
      <div class="turnero-sub">Atención en mostrador — Balanzas</div>
    </div>
    <div class="turnero-rollo">
      <span id="turneroRolloNombre">Rollo actual</span>
      <strong id="turneroRolloRango">1 — 99</strong>
    </div>
  </div>

  <div class="turnero-grid" id="turneroGrid">
    <div class="turnero-card" data-vent="1"><div class="turnero-card-label">Balanza 1</div><div class="turnero-card-num empty">—</div></div>
    <div class="turnero-card" data-vent="2"><div class="turnero-card-label">Balanza 2</div><div class="turnero-card-num empty">—</div></div>
    <div class="turnero-card" data-vent="3"><div class="turnero-card-label">Balanza 3</div><div class="turnero-card-num empty">—</div></div>
    <div class="turnero-card" data-vent="4"><div class="turnero-card-label">Balanza 4</div><div class="turnero-card-num empty">—</div></div>
  </div>

  <div class="turnero-footer">
    <div class="turnero-last-call" id="turneroUltimo">Esperando llamados...</div>
    <div><span class="turnero-status-dot"></span><span id="turneroSync">Conectando...</span></div>
  </div>
</div>

<script>
(function() {
  const API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
  const TV_ID = <?= json_encode($tvId, JSON_UNESCAPED_UNICODE) ?>;
  const TEMA = <?= json_encode($tvTema, JSON_UNESCAPED_UNICODE) ?>;

  document.documentElement.setAttribute('data-tema', TEMA === 'claro' ? 'claro' : 'oscuro');

  function setVhUnit() {
    document.documentElement.style.setProperty('--tv-vh', (window.innerHeight * 0.01) + 'px');
  }
  setVhUnit();
  window.addEventListener('resize', setVhUnit);

  let refreshMs = 2500;
  let sonidoActivo = true;
  let ultimoEventoGlobal = 0;
  let ultimoEventoPorVent = {};
  let audioCtx = null;
  let pollIntervalId = null;
  let _isPollingEstado = false;

  function apiUrl(action) {
    const qs = new URLSearchParams({ action });
    return `${API}?${qs.toString()}`;
  }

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

  function playCallSound() {
    if (!sonidoActivo) return;
    try {
      const ctx = getAudioContext();
      if (!ctx) return;

      const now = ctx.currentTime;
      const notes = [880, 1108.73, 1318.51];
      notes.forEach((freq, idx) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        const t0 = now + idx * 0.16;

        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, t0);
        osc2.type = 'triangle';
        osc2.frequency.setValueAtTime(freq, t0);

        gain.gain.setValueAtTime(0.0001, t0);
        gain.gain.exponentialRampToValueAtTime(0.85, t0 + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.38);

        gain2.gain.setValueAtTime(0.0001, t0);
        gain2.gain.exponentialRampToValueAtTime(0.45, t0 + 0.02);
        gain2.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.38);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);

        osc.onended = () => {
          try { osc.disconnect(); gain.disconnect(); } catch (e) {}
        };
        osc2.onended = () => {
          try { osc2.disconnect(); gain2.disconnect(); } catch (e) {}
        };

        osc.start(t0);
        osc.stop(t0 + 0.4);
        osc2.start(t0);
        osc2.stop(t0 + 0.4);
      });
    } catch (e) {}
  }

  function renderEstado(data) {
    if (!data) return;

    const cfg = data.config || {};
    const settings = data.settings || {};
    const ventanillas = Array.isArray(data.ventanillas) ? data.ventanillas : [];

    const nextRefresh = Math.max(1000, parseInt(settings.turnero_refresh_ms || 2500, 10) || 2500);
    if (nextRefresh !== refreshMs) {
      refreshMs = nextRefresh;
      if (pollIntervalId) {
        clearInterval(pollIntervalId);
        pollIntervalId = setInterval(() => {
          if (document.visibilityState === 'visible') cargarEstado();
        }, refreshMs);
      }
    }

    sonidoActivo = !!settings.turnero_sonido_activo;

    if (settings.nombre_negocio) {
      const tituloEl = document.getElementById('turneroTitulo');
      if (tituloEl) tituloEl.textContent = settings.nombre_negocio;
    }

    const rolloEl = document.getElementById('turneroRolloNombre');
    if (rolloEl) rolloEl.textContent = cfg.nombre_rollo || 'Rollo actual';
    const rangoEl = document.getElementById('turneroRolloRango');
    if (rangoEl) rangoEl.textContent = `${cfg.numero_desde || 1} — ${cfg.numero_hasta || 99}`;

    const eventoGlobal = parseInt(cfg.evento_global_id || 0, 10) || 0;
    let ultimoTexto = 'Esperando llamados...';
    let huboNuevo = false;

    ventanillas.forEach((v) => {
      const vent = parseInt(v.ventanilla || 0, 10);
      const card = document.querySelector(`.turnero-card[data-vent="${vent}"]`);
      if (!card) return;

      const label = card.querySelector('.turnero-card-label');
      const numEl = card.querySelector('.turnero-card-num');
      if (label) label.textContent = v.nombre || ('Balanza ' + vent);

      const turno = v.turno_actual;
      if (turno === null || turno === undefined || turno === '') {
        numEl.textContent = '—';
        numEl.classList.add('empty');
      } else {
        numEl.textContent = String(turno);
        numEl.classList.remove('empty');
      }

      const eventoVent = parseInt(v.evento_id || 0, 10) || 0;
      const prevVent = ultimoEventoPorVent[vent] || 0;
      if (eventoVent > prevVent && eventoVent > 0) {
        card.classList.remove('flash');
        void card.offsetWidth;
        card.classList.add('flash');
        huboNuevo = true;
        ultimoTexto = `Último llamado: <strong>${turno}</strong> → ${v.nombre || ('Balanza ' + vent)}`;
      }
      ultimoEventoPorVent[vent] = eventoVent;
    });

    if (eventoGlobal > ultimoEventoGlobal && huboNuevo) {
      playCallSound();
    }
    ultimoEventoGlobal = eventoGlobal;

    const ultEl = document.getElementById('turneroUltimo');
    if (ultEl) ultEl.innerHTML = ultimoTexto;
    const syncEl = document.getElementById('turneroSync');
    if (syncEl) syncEl.textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  }

  async function cargarEstado() {
    if (_isPollingEstado) return;
    _isPollingEstado = true;
    try {
      const res = await fetch(apiUrl('turnero_estado'), { cache: 'no-store' });
      const json = await res.json();
      if (!json.success) throw new Error(json.error || 'Error de API');
      renderEstado(json.data);
    } catch (e) {
      const syncEl = document.getElementById('turneroSync');
      if (syncEl) syncEl.textContent = 'Sin conexión — reintentando...';
    } finally {
      _isPollingEstado = false;
    }
  }

  cargarEstado();
  pollIntervalId = setInterval(() => {
    if (document.visibilityState === 'visible') cargarEstado();
  }, refreshMs);

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') cargarEstado();
  });
})();
</script>

<?php include('inc/footer.php'); ?>
