/**
 * ==============================================================================
 *  BALMANZ TABLET - LÓGICA DE PESAJE E INGRESO DE STOCK
 *  Frigorífico 5 de Mayo
 * ==============================================================================
 */

'use strict';

(function () {
  // ── ESTADO GLOBAL ──
  const APP_CONFIG = window.BALMANZ_TABLET_CONFIG || {};

  // Resolver URL del servidor dinámicamente según el origen y la ruta actual del navegador
  const currentPath = window.location.pathname;
  const idxTablet = currentPath.toLowerCase().indexOf('/balmanz_tablet');
  const basePath = idxTablet !== -1 ? currentPath.substring(0, idxTablet) : '';
  const defaultApiUrl = window.location.origin + basePath + '/api_servidor.php';
  const defaultPesoUrl = 'peso_remoto.php';

  let servidorUrl = defaultApiUrl;
  let pesoRemotoUrl = defaultPesoUrl;
  let idBalanza = APP_CONFIG.id_balanza_default || '99';
  let sonidoHabilitado = APP_CONFIG.sonido_habilitado !== false;
  let pollingIntervalMs = 150;

  // Cargar preferencias guardadas en la tablet (limpiando 127.0.0.1, localhost o IPs viejas que cuelgan la tablet)
  try {
    const savedCfg = localStorage.getItem('balmanz_tablet_user_config');
    if (savedCfg) {
      const parsed = JSON.parse(savedCfg);
      if (parsed.servidor_url && !parsed.servidor_url.includes('127.0.0.1') && !parsed.servidor_url.includes('localhost') && !parsed.servidor_url.includes('192.168.192.49')) {
        servidorUrl = parsed.servidor_url;
      }
      if (parsed.id_balanza) idBalanza = String(parsed.id_balanza);
      if (typeof parsed.sonido_habilitado === 'boolean') sonidoHabilitado = parsed.sonido_habilitado;
    }
  } catch (_) {}

  // Helper universal de fetch con timeout estricto para que la Tablet NUNCA se quede pensando
  async function fetchWithTimeout(url, options = {}, timeoutMs = 3500) {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), timeoutMs);
    try {
      const resp = await fetch(url, { ...options, signal: ctrl.signal });
      clearTimeout(timer);
      return resp;
    } catch (err) {
      clearTimeout(timer);
      throw err;
    }
  }

  let pesoBrutoKg = 0.0;
  let pesoNetoKg = 0.0;
  let taraLocalKg = 0.0;
  let esEstable = false;
  let esOnline = false;
  let ultimoPesoConfirmadoKg = null;
  let esperandoCero = false;
  let modoPesoManual = false;
  const APP_VERSION = String(APP_CONFIG.build_version || '');
  let hayNuevaVersionServidor = false;
  let ultimoMomentoActividad = Date.now();

  let productos = [];
  let proveedores = [];
  let ubicaciones = [];
  let productoActivo = null;
  let loteActual = null; // { idLote, numero, items: [], proveedor: '', remito: '' }

  let pollingTimer = null;
  let numpadInputTarget = null;
  let numpadBuffer = '';

  // ── SINTETIZADOR DE AUDIO (WEB AUDIO API) ──
  let audioCtx = null;
  function getAudioContext() {
    if (!audioCtx) {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (AudioContextClass) {
        audioCtx = new AudioContextClass();
      }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume();
    }
    return audioCtx;
  }

  function playTone(freq, type, durationMs) {
    if (!sonidoHabilitado) return;
    try {
      const ctx = getAudioContext();
      if (!ctx) return;
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = type || 'sine';
      osc.frequency.setValueAtTime(freq, ctx.currentTime);
      gain.gain.setValueAtTime(0.15, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + (durationMs / 1000));
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + (durationMs / 1000));
    } catch (_) {}
  }

  function beepConfirm() {
    playTone(1050, 'sine', 120);
    setTimeout(() => playTone(1400, 'sine', 160), 100);
  }

  function beepError() {
    playTone(320, 'sawtooth', 250);
  }

  function beepTap() {
    playTone(800, 'triangle', 40);
  }

  // ── TOAST NOTIFICATIONS ──
  function showToast(msg, type = 'info') {
    const toast = document.getElementById('toastMsg');
    if (!toast) return;
    toast.textContent = msg;
    toast.className = `toast-msg show ${type}`;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
      toast.className = 'toast-msg';
    }, 2800);
  }

  // ── POLLING DE BALANZA REMOTA Y AUTO-DESCUBRIMIENTO ULTRA RÁPIDO ──
  let lastDiscoveryCheck = 0;
  let isPollingActive = false;
  let lastSuccessfulWeightTime = 0;
  let clientWeightHistory = [];

  function evaluateClientStability(kg, hwEstable) {
    if (hwEstable) {
      clientWeightHistory = [kg];
      return true;
    }
    clientWeightHistory.push(kg);
    if (clientWeightHistory.length > 4) {
      clientWeightHistory.shift();
    }
    if (kg <= 0.030) return true;
    if (clientWeightHistory.length < 3) return false;

    const min = Math.min(...clientWeightHistory);
    const max = Math.max(...clientWeightHistory);
    const spread = max - min;
    const tol = kg > 30 ? 0.120 : (kg > 10 ? 0.080 : 0.050);
    return spread <= tol;
  }

  async function pollRemoteScale() {
    if (isPollingActive) return;
    isPollingActive = true;

    try {
      const url = `peso_remoto.php?id_balanza=${encodeURIComponent(idBalanza)}&max_age_ms=7500&_t=${Date.now()}`;
      const resp = await fetchWithTimeout(url, { cache: 'no-store' }, 1800);
      if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
      const json = await resp.json();

      if (json && json.success && json.data) {
        const d = json.data;
        if (d.online) {
          lastSuccessfulWeightTime = Date.now();
          esOnline = true;
          pesoBrutoKg = Number(d.peso_neto_kg || d.peso_kg || 0);
          const rawStable = Boolean(d.estable);
          esEstable = rawStable || evaluateClientStability(pesoBrutoKg, rawStable);
          if (!modoPesoManual) {
            pesoNetoKg = Math.max(0, round3(pesoBrutoKg - taraLocalKg));
            renderScaleUI();
          }
        } else {
          handlePollTimeoutCheck();
        }
      } else {
        handlePollTimeoutCheck();
      }
    } catch (err) {
      handlePollTimeoutCheck();
    } finally {
      isPollingActive = false;
    }
  }

  function handlePollTimeoutCheck() {
    const elapsed = Date.now() - lastSuccessfulWeightTime;
    if (elapsed > 7500) {
      // Pasaron más de 7.5 segundos continuos sin ningún dato: declarar desconectado
      esOnline = false;
      esEstable = false;
      if (!modoPesoManual) {
        renderScaleUI();
      }
      if (Date.now() - lastDiscoveryCheck > 12000) {
        lastDiscoveryCheck = Date.now();
        autoDescubrirBalanzaActiva();
      }
    } else if (elapsed > 2000 && esOnline) {
      // Breve lapso de oscilación o retardo WiFi (2s a 7.5s): mantener Online pero marcar En Movimiento
      esEstable = false;
      if (!modoPesoManual) {
        renderScaleUI();
      }
    }
  }

  function setOfflineState() {
    handlePollTimeoutCheck();
  }

  async function autoDescubrirBalanzaActiva() {
    try {
      const url = `${servidorUrl}?action=listar_balanzas_remotas&_t=${Date.now()}`;
      const resp = await fetch(url);
      const json = await resp.json();
      if (json && json.success && Array.isArray(json.data.balanzas)) {
        const activa = json.data.balanzas.find(b => b.online && b.id_balanza && String(b.id_balanza) !== String(idBalanza));
        if (activa) {
          const nuevoId = String(activa.id_balanza);
          console.log(`[BALMANZ TABLET] Auto-conectando a balanza activa detectada #${nuevoId}`);
          idBalanza = nuevoId;
          showToast(`Balanza #${nuevoId} detectada y conectada`, 'success');
          renderScaleUI();
          pollRemoteScale();
        }
      }
    } catch (_) {}
  }


  function round3(val) {
    return Math.round((Number(val) || 0) * 1000) / 1000;
  }

  function formatKg(val) {
    return (Number(val) || 0).toFixed(3);
  }

  function renderScaleUI() {
    const elPill = document.getElementById('scaleStatusPill');
    const elPillText = document.getElementById('scaleStatusText');
    const elLcd = document.getElementById('weightLcdDisplay');
    const elWeightNum = document.getElementById('weightDisplayNumber');
    const elBadge = document.getElementById('weightStatusBadge');
    const elBtnConfirm = document.getElementById('btnConfirmWeight');

    // Header Status Pill
    if (elPill && elPillText) {
      if (modoPesoManual) {
        elPill.className = 'scale-status-pill online';
        elPillText.textContent = `MODO PESO MANUAL`;
      } else if (esOnline) {
        elPill.className = 'scale-status-pill online';
        elPillText.textContent = `Balanza #${idBalanza} ONLINE`;
      } else {
        elPill.className = 'scale-status-pill offline';
        elPillText.textContent = `Balanza #${idBalanza} OFFLINE`;
      }
    }

    // LCD Display
    if (elWeightNum) {
      elWeightNum.textContent = formatKg(pesoNetoKg);
    }

    if (elLcd && elBadge) {
      if (modoPesoManual) {
        elLcd.className = 'weight-lcd-display manual-mode';
        elBadge.className = 'weight-badge badge-manual';
        elBadge.textContent = 'PESO MANUAL';
      } else if (!esOnline) {
        elLcd.className = 'weight-lcd-display offline';
        elBadge.className = 'weight-badge badge-offline';
        elBadge.textContent = 'SIN CONEXIÓN';
      } else if (pesoNetoKg <= 0.030) {
        elLcd.className = 'weight-lcd-display';
        elBadge.className = 'weight-badge badge-stable';
        elBadge.textContent = 'CERO';
        esperandoCero = false; // <- Retorno a cero completado: listo para la siguiente pieza
      } else if (esperandoCero) {
        elLcd.className = 'weight-lcd-display motion';
        elBadge.className = 'weight-badge badge-wait-zero';
        elBadge.textContent = 'RETIRAR PIEZA (ESPERANDO CERO)';
      } else if (esEstable) {
        elLcd.className = 'weight-lcd-display';
        elBadge.className = 'weight-badge badge-stable';
        elBadge.textContent = 'ESTABLE';
      } else {
        elLcd.className = 'weight-lcd-display motion';
        elBadge.className = 'weight-badge badge-motion';
        elBadge.textContent = 'EN MOVIMIENTO';
      }
    }

    // Botón Confirmar Pesada
    if (elBtnConfirm) {
      if (esperandoCero && pesoNetoKg > 0.030 && !modoPesoManual) {
        elBtnConfirm.disabled = true;
        elBtnConfirm.innerHTML = '<i class="fas fa-hand-paper"></i> RETIRAR PIEZA (ESPERANDO CERO)';
      } else {
        elBtnConfirm.innerHTML = '<i class="fas fa-check"></i> CONFIRMAR PESADA';
        const puedeConfirmar = productoActivo && pesoNetoKg > 0.030 && (modoPesoManual || !esperandoCero);
        elBtnConfirm.disabled = !puedeConfirmar;
      }
    }
  }

  // ── GESTIÓN DE PRODUCTOS ──
  async function cargarProductos() {
    try {
      const url = `${servidorUrl}?action=productos&_t=${Date.now()}`;
      const resp = await fetchWithTimeout(url, {}, 3500);
      const json = await resp.json();
      if (json && json.success && Array.isArray(json.data)) {
        productos = json.data;
      } else if (Array.isArray(json)) {
        productos = json;
      }
      renderAtajos();
    } catch (err) {
      console.warn('Error al cargar productos desde el servidor:', err);
    }
  }

  async function cargarProveedores() {
    try {
      const url = `${servidorUrl}?action=proveedores&_t=${Date.now()}`;
      const resp = await fetchWithTimeout(url, {}, 3500);
      const json = await resp.json();
      if (json && json.success && Array.isArray(json.data)) {
        proveedores = json.data;
      }
    } catch (_) {}
  }

  async function cargarUbicaciones() {
    try {
      const url = `${servidorUrl}?action=ubicaciones_stock&_t=${Date.now()}`;
      const resp = await fetchWithTimeout(url, {}, 3500);
      const json = await resp.json();
      if (json && json.success && Array.isArray(json.data)) {
        ubicaciones = json.data;
      }
    } catch (_) {}
  }

  // Atajos táctiles de cortes principales
  const ATAJOS_DEFECTO = [
    { codigo: '101', nombre: 'MEDIA RES' },
    { codigo: '102', nombre: 'CTO DELANTERO' },
    { codigo: '103', nombre: 'CTO TRASERO' },
    { codigo: '104', nombre: 'ASADO' },
    { codigo: '105', nombre: 'VACIO' },
    { codigo: '106', nombre: 'MATAMBRE' },
    { codigo: '107', nombre: 'PECHUGA POLLO' },
    { codigo: '108', nombre: 'PATA Y MUSLO' },
    { codigo: '109', nombre: 'CERDO' },
    { codigo: '110', nombre: 'CHORIZO' },
    { codigo: '111', nombre: 'ACHURAS' },
    { codigo: '112', nombre: 'LENGUA' }
  ];

  let atajosConfigurados = [];
  let atajosModalDraft = [];

  async function cargarAtajosConfigurados() {
    try {
      // 1. Intentar desde el servidor
      const url = `${servidorUrl}?action=obtener_atajos_tablet&_t=${Date.now()}`;
      const resp = await fetchWithTimeout(url, {}, 2500);
      const json = await resp.json();
      if (json && json.success && Array.isArray(json.data) && json.data.length > 0) {
        atajosConfigurados = json.data;
        guardarAtajosLocal();
        renderAtajos();
        return;
      }
    } catch (_) {}

    // 2. Intentar desde localStorage
    try {
      const local = localStorage.getItem('balmanz_tablet_atajos');
      if (local) {
        const parsed = JSON.parse(local);
        if (Array.isArray(parsed) && parsed.length > 0) {
          atajosConfigurados = parsed;
          renderAtajos();
          return;
        }
      }
    } catch (_) {}

    // 3. Fallback por defecto
    atajosConfigurados = [...ATAJOS_DEFECTO];
    renderAtajos();
  }

  function guardarAtajosLocal() {
    try {
      localStorage.setItem('balmanz_tablet_atajos', JSON.stringify(atajosConfigurados));
    } catch (_) {}
  }
  function escapeRegExp(str) {
    return String(str || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function resolverProductoAtajo(at) {
    if (!at || !Array.isArray(productos) || productos.length === 0) return null;

    const targetId = at.idProducto != null && String(at.idProducto).trim() !== '' ? String(at.idProducto).trim() : '';
    const targetCod = at.codigo != null && String(at.codigo).trim() !== '' ? String(at.codigo).trim() : '';
    const targetNom = (at.nombre || '').trim().toUpperCase();

    // 1. Prioridad 1: Coincidencia EXACTA por idProducto
    if (targetId) {
      const porId = productos.find(p => String(p.idProducto).trim() === targetId);
      if (porId) return porId;
    }

    // 2. Prioridad 2: Coincidencia EXACTA por código / codProd (o numérico sin ceros iniciales)
    if (targetCod) {
      const codNorm = targetCod.replace(/^0+/, '');
      const porCod = productos.find(p => {
        const pCod = String(p.codigo || '').trim();
        const pCodProd = String(p.codProd || '').trim();
        const pId = String(p.idProducto || '').trim();
        if (pCod === targetCod || pCodProd === targetCod) return true;
        if (codNorm && (pCod.replace(/^0+/, '') === codNorm || pCodProd.replace(/^0+/, '') === codNorm)) return true;
        if (pId === targetCod) return true;
        return false;
      });
      if (porCod) return porCod;
    }

    // 3. Prioridad 3: Coincidencia EXACTA por nombre completo
    if (targetNom) {
      const porNomExacto = productos.find(p => (p.nombre || '').trim().toUpperCase() === targetNom);
      if (porNomExacto) return porNomExacto;
    }

    // 4. Prioridad 4: Coincidencia por palabra completa (usando límite de palabra para no confundir 'CAPON' con 'ESCAPONE')
    if (targetNom) {
      try {
        const rxWord = new RegExp(`(^|\\s)${escapeRegExp(targetNom)}(\\s|$)`, 'i');
        const porPalabra = productos.find(p => rxWord.test((p.nombre || '').trim()));
        if (porPalabra) return porPalabra;
      } catch (_) {}

      // 5. Prioridad 5: Coincidencia por prefijo (nombre del producto empieza con el término del atajo)
      const porPrefijo = productos.find(p => (p.nombre || '').trim().toUpperCase().startsWith(targetNom));
      if (porPrefijo) return porPrefijo;
    }

    return null;
  }

  function filtrarYOrdenarProductos(lista, term) {
    if (!Array.isArray(lista)) return [];
    const q = (term || '').trim().toLowerCase();
    if (!q) return [...lista];

    const qNorm = q.replace(/^0+/, '');
    const rxWordStart = new RegExp(`(^|\\s)${escapeRegExp(q)}`, 'i');

    const matches = [];
    lista.forEach(p => {
      const nom = (p.nombre || '').trim().toLowerCase();
      const cod = String(p.codigo || p.idProducto || '').trim().toLowerCase();
      const codNorm = cod.replace(/^0+/, '');

      let score = 999;

      // 1. Código exacto
      if (cod === q || (qNorm && codNorm === qNorm)) {
        score = 1;
      }
      // 2. Nombre exacto
      else if (nom === q) {
        score = 2;
      }
      // 3. Nombre empieza con el término
      else if (nom.startsWith(q)) {
        score = 3;
      }
      // 4. Alguna palabra del nombre empieza con el término
      else if (rxWordStart.test(nom)) {
        score = 4;
      }
      // 5. Código contiene el término
      else if (cod.includes(q)) {
        score = 5;
      }
      // 6. Nombre contiene el término en cualquier posición (ej: 'ESCAPONE' al buscar 'capon')
      else if (nom.includes(q)) {
        score = 6;
      }

      if (score < 999) {
        matches.push({ producto: p, score });
      }
    });

    matches.sort((a, b) => {
      if (a.score !== b.score) return a.score - b.score;
      return (a.producto.nombre || '').localeCompare(b.producto.nombre || '');
    });

    return matches.map(m => m.producto);
  }

  function renderAtajos() {
    const grid = document.getElementById('shortcutsGrid');
    if (!grid) return;
    grid.innerHTML = '';

    const lista = atajosConfigurados.length > 0 ? atajosConfigurados : ATAJOS_DEFECTO;

    lista.forEach(at => {
      const p = resolverProductoAtajo(at);
      const itemFinal = p ? {
        idProducto: p.idProducto,
        codigo: p.codigo || p.idProducto,
        nombre: p.nombre,
        producto: p
      } : {
        idProducto: at.idProducto || at.codigo,
        codigo: at.codigo,
        nombre: at.nombre,
        producto: { idProducto: at.idProducto || at.codigo, codigo: at.codigo, nombre: at.nombre }
      };

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.dataset.id = String(itemFinal.idProducto);
      btn.dataset.code = String(itemFinal.codigo);
      const isSel = productoActivo && (String(productoActivo.codigo) === String(itemFinal.codigo) || String(productoActivo.idProducto) === String(itemFinal.idProducto));
      btn.className = `shortcut-btn ${isSel ? 'active' : ''}`;
      btn.innerHTML = `
        <span class="shortcut-code">#${itemFinal.codigo}</span>
        <span class="shortcut-name">${itemFinal.nombre}</span>
      `;

      const selectHandler = (e) => {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        beepTap();
        seleccionarProducto(itemFinal.producto);
      };

      btn.addEventListener('pointerdown', selectHandler);
      btn.addEventListener('click', selectHandler);
      grid.appendChild(btn);
    });
  }

  // ── MODAL CONFIGURADOR DE ATAJOS ──
  function setupConfigAtajosModal() {
    const modal = document.getElementById('configAtajosModal');
    const searchInput = document.getElementById('configAtajosSearchInput');
    const countSpan = document.getElementById('configAtajosCount');
    const chipsContainer = document.getElementById('configAtajosSeleccionadosContainer');
    const catalogList = document.getElementById('configAtajosCatalogoList');
    const btnSave = document.getElementById('btnSaveAtajosConfig');
    const btnReset = document.getElementById('btnResetDefaultAtajos');

    function abrirModalConfig() {
      beepTap();
      atajosModalDraft = atajosConfigurados.map(a => {
        const p = resolverProductoAtajo(a);
        if (p) {
          return {
            idProducto: p.idProducto,
            codigo: p.codigo || p.idProducto,
            nombre: p.nombre
          };
        }
        return {
          idProducto: a.idProducto || a.codigo,
          codigo: a.codigo,
          nombre: a.nombre
        };
      });
      if (searchInput) searchInput.value = '';
      renderDraftState();
      openModal('configAtajosModal');
    }

    function renderDraftState() {
      if (countSpan) countSpan.textContent = atajosModalDraft.length;

      // Render Chips seleccionados
      if (chipsContainer) {
        chipsContainer.innerHTML = '';
        if (atajosModalDraft.length === 0) {
          chipsContainer.innerHTML = '<span style="font-size:0.8rem; color:#64748b; font-style:italic;">No hay atajos seleccionados. Toca productos abajo para agregar.</span>';
        } else {
          atajosModalDraft.forEach((item, idx) => {
            const chip = document.createElement('div');
            chip.style.cssText = 'background:#1e293b; border:1px solid #f59e0b; border-radius:999px; padding:4px 10px; font-size:0.8rem; font-weight:700; color:#fbbf24; display:inline-flex; align-items:center; gap:6px;';
            chip.innerHTML = `
              <span>#${item.codigo} ${item.nombre}</span>
              <button type="button" style="background:none; border:none; color:#ef4444; font-size:1.1rem; line-height:1; cursor:pointer; padding:0 2px;">&times;</button>
            `;
            chip.querySelector('button').addEventListener('click', (e) => {
              e.stopPropagation();
              beepTap();
              atajosModalDraft.splice(idx, 1);
              renderDraftState();
            });
            chipsContainer.appendChild(chip);
          });
        }
      }

      // Render Catálogo con filtro
      if (catalogList) {
        catalogList.innerHTML = '';
        const filter = searchInput ? searchInput.value.trim() : '';
        const productosFiltrados = filtrarYOrdenarProductos(productos, filter);

        productosFiltrados.forEach(p => {
          const cod = String(p.codigo || p.codProd || p.idProducto);
          const yaSeleccionado = atajosModalDraft.some(a => 
            (a.idProducto && p.idProducto && String(a.idProducto) === String(p.idProducto)) ||
            (String(a.codigo) === cod)
          );

          const card = document.createElement('div');
          card.style.cssText = `background:${yaSeleccionado ? '#163326' : '#1e293b'}; border:1.5px solid ${yaSeleccionado ? '#10b981' : 'rgba(255,255,255,0.08)'}; border-radius:var(--radius-sm); padding:8px 10px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; transition:all 0.1s; min-height:44px;`;
          card.innerHTML = `
            <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:4px;">
              <span style="font-size:0.75rem; color:#94a3b8; font-weight:800;">#${cod}</span>
              <span style="font-size:0.85rem; font-weight:700; color:${yaSeleccionado ? '#34d399' : '#fff'}; display:block; overflow:hidden; text-overflow:ellipsis;">${p.nombre}</span>
            </div>
            <div style="font-size:1.1rem; color:${yaSeleccionado ? '#10b981' : '#64748b'};">
              <i class="fas ${yaSeleccionado ? 'fa-check-circle' : 'fa-plus-circle'}"></i>
            </div>
          `;

          card.addEventListener('click', () => {
            beepTap();
            const idxExistente = atajosModalDraft.findIndex(a => 
              (a.idProducto && p.idProducto && String(a.idProducto) === String(p.idProducto)) ||
              (String(a.codigo) === cod)
            );
            if (idxExistente >= 0) {
              atajosModalDraft.splice(idxExistente, 1);
            } else {
              atajosModalDraft.push({
                idProducto: p.idProducto,
                codigo: cod,
                nombre: p.nombre
              });
            }
            renderDraftState();
          });

          catalogList.appendChild(card);
        });
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', renderDraftState);
    }

    if (btnReset) {
      btnReset.addEventListener('click', () => {
        beepTap();
        atajosModalDraft = [...ATAJOS_DEFECTO];
        renderDraftState();
      });
    }

    if (btnSave) {
      btnSave.addEventListener('click', async () => {
        atajosConfigurados = [...atajosModalDraft];
        guardarAtajosLocal();
        renderAtajos();

        // Guardar en el servidor
        try {
          const url = `${servidorUrl}?action=guardar_atajos_tablet`;
          await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ atajos: atajosConfigurados })
          });
        } catch (_) {}

        beepConfirm();
        showToast('Accesos directos actualizados correctamente', 'success');
        closeModal('configAtajosModal');
      });
    }

    const btnTrigger = document.getElementById('btnConfigAtajos');
    if (btnTrigger) {
      btnTrigger.addEventListener('click', abrirModalConfig);
    }

    const btnTriggerConfig = document.getElementById('btnOpenAtajosFromConfig');
    if (btnTriggerConfig) {
      btnTriggerConfig.addEventListener('click', () => {
        closeModal('configModal');
        abrirModalConfig();
      });
    }
  }

  function seleccionarProducto(p) {
    productoActivo = p;
    const elCard = document.getElementById('activeProductCard');
    const elName = document.getElementById('activeProductName');
    const elCode = document.getElementById('activeProductCode');
    const elSearch = document.getElementById('productSearchInput');

    if (elName) elName.textContent = p.nombre || 'Producto seleccionado';
    if (elCode) elCode.textContent = `CÓDIGO: #${p.codigo || p.idProducto}`;
    if (elCard) elCard.style.display = 'flex';
    if (elSearch) elSearch.value = p.nombre;

    // Actualizar clase activa en los botones existentes sin destruir el DOM
    document.querySelectorAll('#shortcutsGrid .shortcut-btn').forEach(btn => {
      const isSel = (p && ((btn.dataset.id && String(btn.dataset.id) === String(p.idProducto)) || (btn.dataset.code && String(btn.dataset.code) === String(p.codigo || p.idProducto))));
      btn.classList.toggle('active', Boolean(isSel));
    });

    renderScaleUI();
  }

  // ── BUSCADOR DE PRODUCTOS ──
  function setupSearch() {
    const input = document.getElementById('productSearchInput');
    const resultsModal = document.getElementById('searchResultsModal');
    const resultsList = document.getElementById('searchResultsList');

    if (!input) return;

    input.addEventListener('input', (e) => {
      const term = e.target.value.trim();
      if (!term) return;

      const matches = filtrarYOrdenarProductos(productos, term).slice(0, 15);

      if (matches.length > 0 && resultsModal && resultsList) {
        resultsList.innerHTML = '';
        matches.forEach(p => {
          const row = document.createElement('div');
          row.className = 'shortcut-btn';
          row.style.minHeight = '48px';
          row.style.flexDirection = 'row';
          row.style.justifyContent = 'space-between';
          row.style.padding = '12px 16px';
          row.innerHTML = `
            <span style="font-weight: 800; color: #fbbf24;">${p.nombre}</span>
            <span style="font-size: 0.85rem; color: #94a3b8;">#${p.codigo || p.idProducto}</span>
          `;
          row.addEventListener('click', () => {
            beepTap();
            seleccionarProducto(p);
            closeModal('searchResultsModal');
          });
          resultsList.appendChild(row);
        });
        openModal('searchResultsModal');
      }
    });

    input.addEventListener('focus', () => {
      // Abre el numpad/modal de búsqueda en tablet
      if (productos.length > 0 && input.value.trim().length > 0) {
        openModal('searchResultsModal');
      }
    });
  }

  // ── GESTIÓN DEL LOTE DE INGRESO ──
  function getPersistentTabletId() {
    let tid = localStorage.getItem('balmanz_tablet_device_id');
    if (!tid) {
      tid = `TABLET-${idBalanza}`;
      localStorage.setItem('balmanz_tablet_device_id', tid);
    }
    return tid;
  }

  async function inicializarLote() {
    let itemsLocales = [];
    try {
      const saved = localStorage.getItem('balmanz_tablet_active_batch');
      if (saved) {
        loteActual = JSON.parse(saved);
        if (loteActual && Array.isArray(loteActual.items)) {
          itemsLocales = loteActual.items;
        }
      }
    } catch (_) {}

    // Si tenemos un lote guardado localmente, verificar con el servidor si sigue abierto
    if (loteActual && loteActual.idLote && Number(loteActual.idLote) < 10000000000) {
      try {
        const url = `${servidorUrl}?action=ingreso_lote_detalle&idLote=${loteActual.idLote}`;
        const resp = await fetchWithTimeout(url, {}, 3500);
        const json = await resp.json();
        if (json && json.success && json.data && json.data.lote) {
          const st = String(json.data.lote.estado || '').toLowerCase();
          if (st !== 'abierto') {
            // El lote ya fue cerrado o procesado en el servidor
            if (itemsLocales.length === 0) {
              loteActual = null;
              localStorage.removeItem('balmanz_tablet_active_batch');
            }
          } else if (Array.isArray(json.data.items)) {
            // Sincronizar ítems desde el servidor si están completos
            if (json.data.items.length >= itemsLocales.length) {
              loteActual.items = json.data.items;
            }
            guardarLoteLocal();
          }
        }
      } catch (_) {}
    }

    if (!loteActual || !loteActual.idLote) {
      await abrirNuevoLoteServidor();
      if (loteActual && itemsLocales.length > 0) {
        loteActual.items = itemsLocales;
        guardarLoteLocal();
      }
    }
    renderBatchUI();
  }

  async function abrirNuevoLoteServidor(forzarNuevo = false) {
    const pcId = getPersistentTabletId();
    try {
      const url = `${servidorUrl}?action=ingreso_lote_abrir`;
      const resp = await fetchWithTimeout(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          pc_id: pcId,
          fuente_sistema: 'tablet',
          idUsuario: 1,
          forzar_nuevo: forzarNuevo ? 1 : 0
        })
      }, 5000);
      const json = await resp.json();
      if (json && json.success && json.data) {
        const d = json.data;
        const loteObj = (d && d.lote) ? d.lote : d;
        const idLoteReal = Number(loteObj.idLote || loteObj.id_lote || d.idLote || d.id_lote || 0);
        if (idLoteReal > 0) {
          loteActual = {
            idLote: idLoteReal,
            numero: loteObj.numero || idLoteReal,
            items: (Array.isArray(d.items) && d.items.length > 0) ? d.items : ((loteActual && Array.isArray(loteActual.items) && !forzarNuevo) ? loteActual.items : []),
            proveedor: '',
            remito: ''
          };
          guardarLoteLocal();
          renderBatchUI();
          return;
        }
      }
      throw new Error((json && (json.error || json.mensaje)) || 'Respuesta inválida del servidor');
    } catch (err) {
      console.error('Error al abrir lote en servidor:', err);
      showToast('Aviso: Verificando lote con el servidor...', 'warning');
      if (!loteActual) {
        loteActual = {
          idLote: 0,
          numero: 'Pendiente',
          items: [],
          proveedor: '',
          remito: ''
        };
      }
    }
    renderBatchUI();
  }

  function guardarLoteLocal() {
    try {
      if (loteActual) {
        localStorage.setItem('balmanz_tablet_active_batch', JSON.stringify(loteActual));
      } else {
        localStorage.removeItem('balmanz_tablet_active_batch');
      }
    } catch (_) {}
  }

  async function confirmarPesadaActual() {
    if (!productoActivo || pesoNetoKg <= 0.030) {
      beepError();
      showToast('Selecciona un producto y verifica que haya peso en la balanza', 'error');
      return;
    }

    if (esperandoCero && !modoPesoManual) {
      beepError();
      showToast('Debe retirar la pieza de la balanza a cero antes de volver a pesar', 'error');
      return;
    }

    // Asegurar que hay lote abierto en el servidor antes de registrar pesada
    if (!loteActual || !loteActual.idLote || Number(loteActual.idLote) >= 10000000000) {
      await abrirNuevoLoteServidor(true);
      if (!loteActual || !loteActual.idLote) {
        beepError();
        showToast('Error: No hay un lote abierto en el servidor. Verifique conexión', 'error');
        return;
      }
    }

    const eraManual = Boolean(modoPesoManual);
    const itemNuevo = {
      idItem: Date.now(),
      idProducto: productoActivo.idProducto,
      codigoProducto: productoActivo.codigo || productoActivo.idProducto,
      nombreProducto: productoActivo.nombre,
      peso_kg: pesoNetoKg,
      cantidad: pesoNetoKg,
      precioCosto: productoActivo.precioCosto || 0,
      es_manual: eraManual ? 1 : 0,
      origen_peso: eraManual ? 'manual' : 'balanza',
      timestamp: new Date().toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    };

    // Agregar al lote en servidor y verificar confirmación
    try {
      const url = `${servidorUrl}?action=ingreso_lote_agregar_item`;
      let resp = await fetchWithTimeout(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          idLote: loteActual.idLote,
          idProducto: itemNuevo.idProducto,
          nombreProducto: itemNuevo.nombreProducto,
          codigoProducto: itemNuevo.codigoProducto,
          cantidad: itemNuevo.cantidad,
          peso_kg: itemNuevo.peso_kg,
          precioCosto: itemNuevo.precioCosto,
          es_manual: itemNuevo.es_manual,
          origen_peso: itemNuevo.origen_peso
        })
      }, 5000);
      let json = await resp.json();

      // Si el lote en el servidor ya estaba cerrado o no encontrado, abrir uno nuevo y reintentar
      if (!json || !json.success) {
        const msgErr = (json && (json.error || json.mensaje)) || '';
        if (msgErr.includes('no está abierto') || msgErr.includes('no encontrado') || msgErr.includes('LOTE_NO_ABIERTO')) {
          console.warn('Lote cerrado en servidor, abriendo nuevo lote automáticamente...');
          await abrirNuevoLoteServidor(true);
          if (loteActual && loteActual.idLote) {
            resp = await fetchWithTimeout(url, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                idLote: loteActual.idLote,
                idProducto: itemNuevo.idProducto,
                nombreProducto: itemNuevo.nombreProducto,
                codigoProducto: itemNuevo.codigoProducto,
                cantidad: itemNuevo.cantidad,
                peso_kg: itemNuevo.peso_kg,
                precioCosto: itemNuevo.precioCosto,
                es_manual: itemNuevo.es_manual,
                origen_peso: itemNuevo.origen_peso
              })
            }, 5000);
            json = await resp.json();
          }
        }
      }

      if (json && json.success && json.data && json.data.idItem) {
        itemNuevo.idItem = json.data.idItem;
      }
    } catch (err) {
      console.warn('Aviso: guardando pesada localmente tras timeout del servidor:', err);
    }

    if (!Array.isArray(loteActual.items)) {
      loteActual.items = [];
    }
    loteActual.items.push(itemNuevo);
    ultimoPesoConfirmadoKg = pesoNetoKg;
    modoPesoManual = false;
    esperandoCero = !eraManual;
    guardarLoteLocal();
    renderBatchUI();
    renderScaleUI();

    beepConfirm();
    showToast(`Pesada agregada: ${itemNuevo.nombreProducto} (${formatKg(itemNuevo.peso_kg)} kg)`, 'success');
  }

  async function quitarItemLote(idItem) {
    if (!confirm('¿Eliminar esta pesada del lote?')) return;
    try {
      const url = `${servidorUrl}?action=ingreso_lote_quitar_item`;
      await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idItem: idItem, idLote: loteActual.idLote })
      });
    } catch (_) {}

    loteActual.items = loteActual.items.filter(it => it.idItem !== idItem);
    guardarLoteLocal();
    renderBatchUI();
    beepTap();
    showToast('Pesada eliminada', 'info');
  }

  function renderBatchUI() {
    const elBatchNum = document.getElementById('batchNumberBadge');
    const elList = document.getElementById('batchItemsList');
    const elTotalQty = document.getElementById('batchTotalQty');
    const elTotalKg = document.getElementById('batchTotalKg');
    const elBtnClose = document.getElementById('btnCloseBatch');

    if (!loteActual) return;

    if (elBatchNum) {
      elBatchNum.innerHTML = `<span style="display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,0.15);color:#34d399;padding:4px 10px;border-radius:20px;border:1px solid rgba(16,185,129,0.3);font-size:0.85rem;font-weight:800;"><i class="fas fa-circle" style="font-size:8px;color:#10b981;"></i> EN PESAJE</span>`;
    }

    if (elList) {
      if (!Array.isArray(loteActual.items) || loteActual.items.length === 0) {
        elList.innerHTML = `
          <div style="padding: 24px; text-align: center; color: #64748b; font-size: 0.9rem; font-weight: 700;">
            <i class="fas fa-balance-scale" style="font-size: 2rem; margin-bottom: 8px; opacity: 0.5;"></i><br>
            Sin pesadas en el lote activo.<br>Coloca una pieza y presiona CONFIRMAR PESADA.
          </div>
        `;
      } else {
        elList.innerHTML = '';
        loteActual.items.forEach((it, idx) => {
          const row = document.createElement('div');
          row.className = 'batch-item-row';
          const esMan = it.es_manual == 1 || it.origen_peso === 'manual';
          const badgeHtml = esMan
            ? `<span style="font-size: 0.68rem; background: rgba(245, 158, 11, 0.18); color: #f59e0b; padding: 2px 6px; border-radius: 4px; font-weight: 800; margin-right: 6px; border: 1px solid rgba(245, 158, 11, 0.35); vertical-align: middle;">MANUAL</span>`
            : `<span style="font-size: 0.68rem; background: rgba(16, 185, 129, 0.18); color: #10b981; padding: 2px 6px; border-radius: 4px; font-weight: 800; margin-right: 6px; border: 1px solid rgba(16, 185, 129, 0.35); vertical-align: middle;">BALANZA</span>`;
          row.innerHTML = `
            <span class="batch-item-idx">#${idx + 1}</span>
            <span class="batch-item-name" title="${it.nombreProducto}">${badgeHtml}${it.nombreProducto}</span>
            <span class="batch-item-weight">${formatKg(it.peso_kg)} kg</span>
            <button class="btn-delete-item" title="Eliminar pesada">
              <i class="fas fa-trash-alt"></i>
            </button>
          `;
          row.querySelector('.btn-delete-item').addEventListener('click', (e) => {
            e.stopPropagation();
            quitarItemLote(it.idItem);
          });
          elList.appendChild(row);
        });
        setTimeout(() => {
          try { elList.scrollTop = elList.scrollHeight; } catch(_) {}
        }, 30);
      }
    }

    // Totales
    const totalQty = Array.isArray(loteActual.items) ? loteActual.items.length : 0;
    let totalKg = 0;
    if (Array.isArray(loteActual.items)) {
      loteActual.items.forEach(it => { totalKg += Number(it.peso_kg || 0); });
    }
    totalKg = round3(totalKg);

    if (elTotalQty) elTotalQty.textContent = `${totalQty} piezas`;
    if (elTotalKg) elTotalKg.textContent = `${formatKg(totalKg)} KG`;
    if (elBtnClose) elBtnClose.disabled = totalQty === 0;
  }

  // ── FINALIZAR / CERRAR LOTE (ENVIAR A CAJA) ──
  async function cerrarLoteActivo() {
    if (!loteActual || !Array.isArray(loteActual.items) || loteActual.items.length === 0) {
      showToast('No hay pesadas en el lote para cerrar', 'error');
      return;
    }
    beepTap();

    let totalKg = 0;
    loteActual.items.forEach(it => { totalKg += Number(it.peso_kg || 0); });
    totalKg = round3(totalKg);
    const totalPiezas = loteActual.items.length;

    const idLoteActualMemoria = (loteActual && loteActual.idLote) ? loteActual.idLote : 0;
    const msg = `¿Cerrar LOTE y enviar a Caja?\n\n` +
                `• Total Piezas: ${totalPiezas}\n` +
                `• Total Kilos : ${formatKg(totalKg)} KG\n\n` +
                `El lote quedará cerrado y disponible inmediatamente en el Cajero para su ingreso.`;

    if (!confirm(msg)) return;

    const btnClose = document.getElementById('btnCloseBatch');
    if (btnClose) btnClose.disabled = true;

    try {
      const url = `${servidorUrl}?action=ingreso_lote_cerrar`;
      const resp = await fetchWithTimeout(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          idLote: loteActual.idLote,
          items: loteActual.items
        })
      }, 7000);
      const json = await resp.json();

      if (json && json.success) {
        beepConfirm();
        const idLoteFinal = (json.data && json.data.idLote) ? json.data.idLote : (idLoteActualMemoria || '---');
        showToast(`¡Lote #${idLoteFinal} cerrado! Ya disponible en Caja.`, 'success');
        localStorage.removeItem('balmanz_tablet_active_batch');
        loteActual = null;

        // Mostrar pantalla/modal grande con número de lote cerrado
        mostrarModalLoteCerrado(idLoteFinal, totalPiezas, totalKg);

        if (!hayNuevaVersionServidor) {
          abrirNuevoLoteServidor(true);
        }
      } else {
        beepError();
        showToast(json.error || json.mensaje || 'Error al cerrar lote', 'error');
      }
    } catch (err) {
      beepError();
      showToast('Error de conexión al cerrar lote', 'error');
    } finally {
      if (btnClose) btnClose.disabled = false;
    }
  }

  function mostrarModalLoteCerrado(idLote, totalPiezas, totalKg) {
    const elNum = document.getElementById('loteCerradoNumeroDisplay');
    const elPiezas = document.getElementById('loteCerradoPiezasDisplay');
    const elKg = document.getElementById('loteCerradoKilosDisplay');

    if (elNum) elNum.textContent = '#' + idLote;
    if (elPiezas) elPiezas.textContent = String(totalPiezas);
    if (elKg) elKg.textContent = formatKg(totalKg) + ' KG';

    openModal('loteCerradoModal');
  }

  // ── MODALES Y TECLADO NUMÉRICO TÁCTIL ──
  function openModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.add('active');
  }

  function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('active');
  }

  function triggerNumpad(val) {
    const display = document.getElementById('manualWeightDisplay');
    if (!display) return;

    if (val === 'C') {
      numpadBuffer = '';
    } else if (val === 'BACK') {
      numpadBuffer = numpadBuffer.slice(0, -1);
    } else if (val === '.' || val === ',') {
      if (!numpadBuffer.includes('.')) {
        numpadBuffer += numpadBuffer === '' ? '0.' : '.';
      }
    } else if (val === 'ENTER') {
      const parsed = parseFloat(numpadBuffer);
      if (parsed > 0.005) {
        pesoNetoKg = round3(parsed);
        modoPesoManual = true;
        esEstable = true;
        esOnline = true;
        esperandoCero = false;
        renderScaleUI();
        closeModal('manualWeightModal');
        beepConfirm();
        showToast(`Peso manual asignado: ${formatKg(pesoNetoKg)} kg (Listo para confirmar)`, 'success');
      } else {
        beepError();
        showToast('Ingresa un peso válido mayor a 0 kg', 'error');
      }
      return;
    } else if (val && /^[0-9]$/.test(val)) {
      if (numpadBuffer.length < 7) {
        numpadBuffer += val;
      }
    }

    display.textContent = numpadBuffer === '' ? '0.000' : numpadBuffer;
  }

  function setupNumpads() {
    document.querySelectorAll('.btn-numpad').forEach(btn => {
      btn.addEventListener('click', (e) => {
        beepTap();
        const val = btn.getAttribute('data-val');
        triggerNumpad(val);
      });
    });

    // Soporte para teclado físico o virtual
    document.addEventListener('keydown', (e) => {
      const modal = document.getElementById('manualWeightModal');
      if (!modal || !modal.classList.contains('active')) return;

      if (e.key >= '0' && e.key <= '9') {
        beepTap();
        triggerNumpad(e.key);
      } else if (e.key === '.' || e.key === ',') {
        beepTap();
        triggerNumpad('.');
      } else if (e.key === 'Backspace') {
        beepTap();
        triggerNumpad('BACK');
      } else if (e.key === 'Escape') {
        closeModal('manualWeightModal');
      } else if (e.key === 'c' || e.key === 'C') {
        beepTap();
        triggerNumpad('C');
      } else if (e.key === 'Enter') {
        beepTap();
        triggerNumpad('ENTER');
      }
    });
  }

  // ── CONFIGURACIÓN MODAL ──
  function setupConfigModal() {
    const inputUrl = document.getElementById('cfgServidorUrl');
    const inputBalanza = document.getElementById('cfgIdBalanza');
    const inputSonido = document.getElementById('cfgSonido');
    const btnSave = document.getElementById('btnSaveConfig');

    if (inputUrl) inputUrl.value = servidorUrl;
    if (inputBalanza) inputBalanza.value = idBalanza;
    if (inputSonido) inputSonido.checked = sonidoHabilitado;

    if (btnSave) {
      btnSave.addEventListener('click', () => {
        if (inputUrl) servidorUrl = inputUrl.value.trim();
        if (inputBalanza) idBalanza = inputBalanza.value.trim();
        if (inputSonido) sonidoHabilitado = inputSonido.checked;

        try {
          localStorage.setItem('balmanz_tablet_user_config', JSON.stringify({
            servidor_url: servidorUrl,
            id_balanza: idBalanza,
            sonido_habilitado: sonidoHabilitado
          }));
        } catch (_) {}

        beepTap();
        showToast('Configuración guardada', 'success');
        closeModal('configModal');
        pollRemoteScale();
      });
    }
  }

  // ── INICIALIZACIÓN ──
  document.addEventListener('DOMContentLoaded', () => {
    cargarProductos();
    cargarAtajosConfigurados();
    inicializarLote();
    setupSearch();
    setupNumpads();
    setupConfigModal();
    setupConfigAtajosModal();

    // Botón TARA / CERO
    const btnTara = document.getElementById('btnTara');
    if (btnTara) {
      btnTara.addEventListener('click', () => {
        beepTap();
        if (modoPesoManual) {
          modoPesoManual = false;
          showToast('Peso manual cancelado · Conectado a Balanza', 'info');
          renderScaleUI();
          return;
        }
        if (taraLocalKg > 0 && (pesoBrutoKg <= 0.030 || Math.abs(taraLocalKg - pesoBrutoKg) < 0.020)) {
          taraLocalKg = 0.0;
          showToast('Tara restablecida a 0.000 kg (Cero)', 'info');
        } else {
          taraLocalKg = Math.max(0, pesoBrutoKg);
          if (taraLocalKg > 0.030) {
            showToast(`Tara fijada en ${formatKg(taraLocalKg)} kg`, 'info');
          } else {
            showToast('Balanza en Cero (0.000 kg)', 'info');
          }
        }
        renderScaleUI();
      });
    }

    // Botón PESO MANUAL
    const btnPesoManual = document.getElementById('btnPesoManual');
    if (btnPesoManual) {
      btnPesoManual.addEventListener('click', () => {
        beepTap();
        numpadBuffer = '';
        const disp = document.getElementById('manualWeightDisplay');
        if (disp) disp.textContent = '0.000';
        openModal('manualWeightModal');
      });
    }

    // Botón CONFIRMAR PESADA
    const btnConfirm = document.getElementById('btnConfirmWeight');
    if (btnConfirm) {
      btnConfirm.addEventListener('click', confirmarPesadaActual);
    }

    // Botón CERRAR LOTE (Envía directamente al Cajero)
    const btnClose = document.getElementById('btnCloseBatch');
    if (btnClose) {
      btnClose.addEventListener('click', cerrarLoteActivo);
    }

    // Botón NUEVO LOTE
    const btnNewBatch = document.getElementById('btnNewBatch');
    if (btnNewBatch) {
      btnNewBatch.addEventListener('click', async () => {
        if (loteActual && Array.isArray(loteActual.items) && loteActual.items.length > 0) {
          if (!confirm(`El lote actual tiene ${loteActual.items.length} pesadas.\n\n¿Deseas descartar estas pesadas e iniciar un LOTE NUEVO en blanco?`)) return;
        }
        localStorage.removeItem('balmanz_tablet_active_batch');
        loteActual = null;
        await abrirNuevoLoteServidor(true);
        beepTap();
        showToast('Lote nuevo en blanco iniciado', 'info');
      });
    }

    // Botón ACEPTAR / SIGUIENTE LOTE en modal de lote cerrado
    const btnAceptarLoteCerrado = document.getElementById('btnAceptarLoteCerrado');
    if (btnAceptarLoteCerrado) {
      btnAceptarLoteCerrado.addEventListener('click', () => {
        beepTap();
        closeModal('loteCerradoModal');
        if (hayNuevaVersionServidor) {
          showToast('Aplicando actualización del sistema...', 'info');
          setTimeout(() => {
            window.location.replace(window.location.pathname + '?_v=' + Date.now());
          }, 400);
        }
      });
    }

    // Botón CONFIGURACIÓN (Header)
    const btnConfig = document.getElementById('btnOpenConfig');
    if (btnConfig) {
      btnConfig.addEventListener('click', () => {
        setupConfigModal();
        openModal('configModal');
      });
    }

    // Cerrar modales al hacer clic en fondo o botón cerrar
    document.querySelectorAll('.btn-close-modal').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const modal = btn.closest('.modal-overlay');
        if (modal) modal.classList.remove('active');
      });
    });

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.classList.remove('active');
      });
    });

    // Iniciar polling de peso en tiempo real
    pollRemoteScale();
    pollingTimer = setInterval(pollRemoteScale, pollingIntervalMs);

    // Registrar actividad de usuario para control de inactividad
    const registrarActividad = () => { ultimoMomentoActividad = Date.now(); };
    window.addEventListener('pointerdown', registrarActividad, { passive: true });
    window.addEventListener('keydown', registrarActividad, { passive: true });

    // Chequear periódicamente si hay nueva versión desplegada en el servidor
    async function verificarVersionApp() {
      try {
        const resp = await fetchWithTimeout(`version.php?_t=${Date.now()}`, { cache: 'no-store' }, 2200);
        if (!resp.ok) return;
        const json = await resp.json();
        if (json && json.success && json.version && APP_VERSION && json.version !== APP_VERSION) {
          hayNuevaVersionServidor = true;
          console.log(`[BALMANZ TABLET] Nueva versión disponible (${json.version} vs ${APP_VERSION})`);
          
          // Si no hay pesadas en el lote activo, recargar silenciosamente de inmediato
          if (!loteActual || !Array.isArray(loteActual.items) || loteActual.items.length === 0) {
            showToast('Actualizando sistema a la última versión...', 'info');
            setTimeout(() => {
              window.location.replace(window.location.pathname + '?_v=' + Date.now());
            }, 600);
          }
        }
      } catch (_) {}
    }

    // Auto-chequeo cada 15 segundos
    setInterval(verificarVersionApp, 15000);
    setTimeout(verificarVersionApp, 2500);

    // Auto-recarga por inactividad prolongada (> 12 minutos sin pesadas)
    setInterval(() => {
      const loteVacio = !loteActual || !Array.isArray(loteActual.items) || loteActual.items.length === 0;
      if (loteVacio && (Date.now() - ultimoMomentoActividad > 12 * 60 * 1000)) {
        console.log('[BALMANZ TABLET] Recarga preventiva por inactividad');
        window.location.replace(window.location.pathname + '?_v=' + Date.now());
      }
    }, 60000);
  });
})();
