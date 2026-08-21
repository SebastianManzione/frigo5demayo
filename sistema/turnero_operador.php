<?php include('includes.php'); ?>

<style>
:root {
  --bg: #0f1720;
  --panel: #18232f;
  --line: rgba(255,255,255,.08);
  --text: #ecf2f8;
  --muted: #9cb1c4;
  --accent: #d9b45f;
  --good: #22c55e;
  --danger: #ef4444;
}

.turnero-op-wrap {
  font-family: "Segoe UI", Tahoma, sans-serif;
  color: var(--text);
}

.turnero-op-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.turnero-op-head h1 {
  font-size: 1.6rem;
  font-weight: 800;
  margin: 0;
}

.turnero-op-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 1rem;
}

.turnero-op-panel {
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 1rem;
}

.turnero-op-panel h2 {
  font-size: 1rem;
  text-transform: uppercase;
  letter-spacing: .06em;
  color: var(--muted);
  margin: 0 0 .8rem;
}

.turnero-vent-tabs {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: .5rem;
  margin-bottom: 1rem;
}

.turnero-vent-tab {
  border: 1px solid var(--line);
  background: rgba(255,255,255,.03);
  color: var(--text);
  border-radius: 10px;
  padding: .65rem .4rem;
  font-weight: 700;
  cursor: pointer;
}

.turnero-vent-tab.active {
  border-color: rgba(217,180,95,.55);
  background: rgba(217,180,95,.12);
  color: #ffe7a8;
}

.turnero-num-display {
  font-size: 3.5rem;
  font-weight: 900;
  text-align: center;
  padding: .5rem;
  border-radius: 12px;
  background: rgba(255,255,255,.04);
  border: 1px solid var(--line);
  margin-bottom: .8rem;
  min-height: 5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--accent);
}

.turnero-keypad {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: .45rem;
  margin-bottom: .8rem;
}

.turnero-key {
  border: 1px solid var(--line);
  background: rgba(255,255,255,.04);
  color: var(--text);
  border-radius: 10px;
  padding: .85rem 0;
  font-size: 1.35rem;
  font-weight: 800;
  cursor: pointer;
}

.turnero-key:hover { background: rgba(255,255,255,.08); }

.turnero-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .5rem;
}

.turnero-btn {
  border: none;
  border-radius: 10px;
  padding: .85rem 1rem;
  font-weight: 800;
  cursor: pointer;
}

.turnero-btn-primary { background: var(--good); color: #052e16; }
.turnero-btn-warn { background: var(--accent); color: #2b2418; }
.turnero-btn-muted { background: rgba(255,255,255,.08); color: var(--text); }
.turnero-btn-danger { background: rgba(239,68,68,.15); color: #fecaca; border: 1px solid rgba(239,68,68,.35); }

.turnero-config-row {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: .6rem;
  margin-bottom: .6rem;
}

.turnero-config-row label {
  display: block;
  font-size: .78rem;
  color: var(--muted);
  margin-bottom: .2rem;
}

.turnero-config-row input {
  width: 100%;
  border-radius: 8px;
  border: 1px solid var(--line);
  background: rgba(255,255,255,.04);
  color: var(--text);
  padding: .45rem .55rem;
}

.turnero-vent-list {
  display: grid;
  gap: .45rem;
}

.turnero-vent-item {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: .5rem;
  align-items: center;
  padding: .45rem .55rem;
  border-radius: 10px;
  background: rgba(255,255,255,.03);
  border: 1px solid var(--line);
}

.turnero-vent-item .num {
  font-size: 1.4rem;
  font-weight: 900;
  color: var(--accent);
  min-width: 2.5rem;
  text-align: center;
}

.turnero-alert {
  margin-top: .8rem;
  padding: .55rem .75rem;
  border-radius: 8px;
  display: none;
}

.turnero-alert.show { display: block; }
.turnero-alert.ok { background: rgba(34,197,94,.15); color: #bbf7d0; }
.turnero-alert.err { background: rgba(239,68,68,.15); color: #fecaca; }

@media (max-width: 992px) {
  .turnero-op-grid { grid-template-columns: 1fr; }
}
</style>

<div class="content-wrapper turnero-op-wrap">
  <section class="content p-3">
    <div class="turnero-op-head">
      <div>
        <h1><i class="fas fa-bell"></i> Turnero — Admin / Supervisión</h1>
        <div class="text-muted">Los carniceros llaman desde Balmanz. Acá podés configurar el rollo o llamar manualmente si hace falta.</div>
      </div>
      <div>
        <a href="turnero_pantalla" target="_blank" class="btn btn-outline-warning btn-sm">
          <i class="fas fa-tv"></i> Abrir pantalla TV
        </a>
      </div>
    </div>

    <div class="turnero-op-grid">
      <div class="turnero-op-panel">
        <h2>Operador</h2>

        <div class="turnero-vent-tabs" id="ventTabs"></div>

        <div class="turnero-num-display" id="numDisplay">—</div>

        <div class="turnero-keypad" id="keypad">
          <button type="button" class="turnero-key" data-key="1">1</button>
          <button type="button" class="turnero-key" data-key="2">2</button>
          <button type="button" class="turnero-key" data-key="3">3</button>
          <button type="button" class="turnero-key" data-key="4">4</button>
          <button type="button" class="turnero-key" data-key="5">5</button>
          <button type="button" class="turnero-key" data-key="6">6</button>
          <button type="button" class="turnero-key" data-key="7">7</button>
          <button type="button" class="turnero-key" data-key="8">8</button>
          <button type="button" class="turnero-key" data-key="9">9</button>
          <button type="button" class="turnero-key" data-key="clear">C</button>
          <button type="button" class="turnero-key" data-key="0">0</button>
          <button type="button" class="turnero-key" data-key="back">←</button>
        </div>

        <div class="turnero-actions">
          <button type="button" class="turnero-btn turnero-btn-primary" id="btnSiguiente" style="grid-column:1 / -1;">
            <i class="fas fa-bullhorn"></i> Llamar siguiente (automático)
          </button>
          <button type="button" class="turnero-btn turnero-btn-warn" id="btnLlamar">
            <i class="fas fa-keyboard"></i> Llamar número ingresado
          </button>
          <button type="button" class="turnero-btn turnero-btn-warn" id="btnRepetir">
            <i class="fas fa-redo"></i> Repetir
          </button>
          <button type="button" class="turnero-btn turnero-btn-muted" id="btnLimpiarVent">
            Limpiar ventanilla
          </button>
          <button type="button" class="turnero-btn turnero-btn-muted" id="btnLimpiarNum">
            Borrar número
          </button>
        </div>

        <div class="turnero-alert" id="turneroAlert"></div>
      </div>

      <div class="turnero-op-panel">
        <h2>Estado en pantalla</h2>
        <div class="turnero-vent-list" id="ventList">
          <div class="text-muted">Cargando...</div>
        </div>

        <hr style="border-color: var(--line); margin: 1rem 0;">

        <h2>Configuración del rollo</h2>
        <div class="turnero-config-row">
          <div>
            <label>Nombre del rollo</label>
            <input type="text" id="cfgNombreRollo" value="Rollo 1">
          </div>
          <div>
            <label>Desde</label>
            <input type="number" id="cfgDesde" min="1" max="999" value="1">
          </div>
          <div>
            <label>Hasta</label>
            <input type="number" id="cfgHasta" min="1" max="999" value="99">
          </div>
        </div>
        <div class="turnero-actions">
          <button type="button" class="turnero-btn turnero-btn-muted" id="btnGuardarRollo">
            <i class="fas fa-save"></i> Guardar rollo
          </button>
          <button type="button" class="turnero-btn turnero-btn-danger" id="btnNuevoRollo">
            <i class="fas fa-sync"></i> Nuevo rollo / Limpiar pantallas
          </button>
        </div>
        <div class="text-muted small mt-2">
          Cuando se termina un rollo físico (1–99 o 1–100), cambiá el rango y tocá <strong>Nuevo rollo</strong> para limpiar las pantallas.
        </div>
      </div>
    </div>
  </section>
</div>

<script>
(function() {
  const API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';

  let ventanillaActiva = 1;
  let numeroIngresado = '';
  let estadoActual = null;

  function apiUrl(action) {
    return `${API}?action=${encodeURIComponent(action)}`;
  }

  async function apiGet(action) {
    const res = await fetch(apiUrl(action), { cache: 'no-store' });
    return res.json();
  }

  async function apiPost(action, payload) {
    const res = await fetch(apiUrl(action), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload || {}),
    });
    return res.json();
  }

  function showAlert(msg, ok) {
    const el = document.getElementById('turneroAlert');
    el.textContent = msg;
    el.className = 'turnero-alert show ' + (ok ? 'ok' : 'err');
    setTimeout(() => el.classList.remove('show'), 3500);
  }

  function renderTabs() {
    const tabs = document.getElementById('ventTabs');
    const ventanillas = (estadoActual && estadoActual.ventanillas) ? estadoActual.ventanillas : [];
    tabs.innerHTML = ventanillas.map((v) => {
      const active = v.ventanilla === ventanillaActiva ? ' active' : '';
      return `<button type="button" class="turnero-vent-tab${active}" data-vent="${v.ventanilla}">${v.nombre || ('V' + v.ventanilla)}</button>`;
    }).join('');

    tabs.querySelectorAll('.turnero-vent-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        ventanillaActiva = parseInt(btn.dataset.vent || '1', 10) || 1;
        renderTabs();
      });
    });
  }

  function renderVentList() {
    const list = document.getElementById('ventList');
    const ventanillas = (estadoActual && estadoActual.ventanillas) ? estadoActual.ventanillas : [];
    if (!ventanillas.length) {
      list.innerHTML = '<div class="text-muted">Sin ventanillas</div>';
      return;
    }

    list.innerHTML = ventanillas.map((v) => {
      const num = (v.turno_actual === null || v.turno_actual === undefined) ? '—' : v.turno_actual;
      return `<div class="turnero-vent-item">
        <div class="num">${num}</div>
        <div><strong>${v.nombre || ('Ventanilla ' + v.ventanilla)}</strong></div>
        <div class="text-muted small">${v.llamado_at ? v.llamado_at : 'Sin llamados'}</div>
      </div>`;
    }).join('');
  }

  function renderConfig() {
    const cfg = (estadoActual && estadoActual.config) ? estadoActual.config : {};
    document.getElementById('cfgNombreRollo').value = cfg.nombre_rollo || 'Rollo 1';
    document.getElementById('cfgDesde').value = cfg.numero_desde || 1;
    document.getElementById('cfgHasta').value = cfg.numero_hasta || 99;
  }

  function updateNumDisplay() {
    document.getElementById('numDisplay').textContent = numeroIngresado || '—';
  }

  async function cargarEstado() {
    const json = await apiGet('turnero_estado');
    if (!json.success) throw new Error(json.error || 'No se pudo cargar estado');
    estadoActual = json.data;
    renderTabs();
    renderVentList();
    renderConfig();
  }

  document.getElementById('keypad').addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-key]');
    if (!btn) return;
    const key = btn.dataset.key;
    if (key === 'clear') {
      numeroIngresado = '';
    } else if (key === 'back') {
      numeroIngresado = numeroIngresado.slice(0, -1);
    } else {
      if (numeroIngresado.length >= 3) return;
      numeroIngresado += key;
    }
    updateNumDisplay();
  });

  document.getElementById('btnLimpiarNum').addEventListener('click', () => {
    numeroIngresado = '';
    updateNumDisplay();
  });

  document.getElementById('btnLlamar').addEventListener('click', async () => {
    const numero = parseInt(numeroIngresado || '0', 10);
    if (!numero) {
      showAlert('Ingresá un número de turno', false);
      return;
    }
    try {
      const json = await apiPost('turnero_llamar', { ventanilla: ventanillaActiva, numero });
      if (!json.success) throw new Error(json.error || 'Error al llamar');
      estadoActual = json.data;
      renderVentList();
      showAlert(`Llamado ${numero} en balanza ${ventanillaActiva}`, true);
      numeroIngresado = '';
      updateNumDisplay();
    } catch (e) {
      showAlert(e.message || 'Error al llamar', false);
    }
  });

  document.getElementById('btnSiguiente').addEventListener('click', async () => {
    try {
      const json = await apiPost('turnero_siguiente', { ventanilla: ventanillaActiva, balanza: ventanillaActiva });
      if (!json.success) throw new Error(json.error || 'Error al llamar siguiente');
      estadoActual = json.data;
      renderVentList();
      renderConfig();
      const num = json.data && json.data.numero_llamado != null ? json.data.numero_llamado : '?';
      showAlert(`Siguiente: ${num} → Balanza ${ventanillaActiva}`, true);
    } catch (e) {
      showAlert(e.message || 'Error al llamar siguiente', false);
    }
  });

  document.getElementById('btnRepetir').addEventListener('click', async () => {
    try {
      const json = await apiPost('turnero_repetir', { ventanilla: ventanillaActiva });
      if (!json.success) throw new Error(json.error || 'Error al repetir');
      estadoActual = json.data;
      renderVentList();
      showAlert('Llamado repetido en pantalla', true);
    } catch (e) {
      showAlert(e.message || 'Error al repetir', false);
    }
  });

  document.getElementById('btnLimpiarVent').addEventListener('click', async () => {
    try {
      const json = await apiPost('turnero_limpiar', { ventanilla: ventanillaActiva });
      if (!json.success) throw new Error(json.error || 'Error al limpiar');
      estadoActual = json.data;
      renderVentList();
      showAlert('Ventanilla limpiada', true);
    } catch (e) {
      showAlert(e.message || 'Error al limpiar', false);
    }
  });

  document.getElementById('btnGuardarRollo').addEventListener('click', async () => {
    const payload = {
      nombre_rollo: document.getElementById('cfgNombreRollo').value.trim(),
      numero_desde: parseInt(document.getElementById('cfgDesde').value || '1', 10),
      numero_hasta: parseInt(document.getElementById('cfgHasta').value || '99', 10),
    };
    try {
      const json = await apiPost('turnero_guardar_config', payload);
      if (!json.success) throw new Error(json.error || 'Error al guardar');
      await cargarEstado();
      showAlert('Configuración del rollo guardada', true);
    } catch (e) {
      showAlert(e.message || 'Error al guardar', false);
    }
  });

  document.getElementById('btnNuevoRollo').addEventListener('click', async () => {
    if (!confirm('¿Iniciar nuevo rollo? Se limpiarán los números en pantalla.')) return;
    const payload = {
      nombre_rollo: document.getElementById('cfgNombreRollo').value.trim(),
      numero_desde: parseInt(document.getElementById('cfgDesde').value || '1', 10),
      numero_hasta: parseInt(document.getElementById('cfgHasta').value || '99', 10),
    };
    try {
      const json = await apiPost('turnero_nuevo_rollo', payload);
      if (!json.success) throw new Error(json.error || 'Error al reiniciar');
      estadoActual = json.data;
      renderTabs();
      renderVentList();
      renderConfig();
      showAlert('Nuevo rollo iniciado — pantallas limpias', true);
    } catch (e) {
      showAlert(e.message || 'Error al reiniciar', false);
    }
  });

  updateNumDisplay();
  cargarEstado().catch((e) => showAlert(e.message || 'Error cargando turnero', false));
  setInterval(() => cargarEstado().catch(() => {}), 4000);
})();
</script>

<?php include('inc/footer.php'); ?>
