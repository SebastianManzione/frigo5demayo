(function (window) {
    'use strict';

    function escapeHtml(texto) {
        return String(texto || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizarTeclaCombo(e) {
        var key = String((e && e.key) || '');
        var code = String((e && e.code) || '');
        if (key === '+' || code === 'NumpadAdd') return '+';
        if (key === '*' || key.toLowerCase() === 'multiply' || code === 'NumpadMultiply') return '*';
        return '';
    }

    function createComboTracker(timeoutMs, comboSecuencia) {
        var timeout = Number(timeoutMs) > 0 ? Number(timeoutMs) : 1800;
        var combo = Array.isArray(comboSecuencia) && comboSecuencia.length ? comboSecuencia.slice() : ['+', '+', '*'];
        var buffer = [];
        var lastTs = 0;

        return {
            register: function (e) {
                var tecla = normalizarTeclaCombo(e);
                if (!tecla) {
                    if ((e && e.key) !== 'Shift') {
                        buffer = [];
                    }
                    return false;
                }

                var ahora = Date.now();
                if ((ahora - lastTs) > timeout) {
                    buffer = [];
                }
                lastTs = ahora;

                buffer.push(tecla);
                if (buffer.length > combo.length) {
                    buffer = buffer.slice(-combo.length);
                }

                if (buffer.length === combo.length && buffer.every(function (k, i) { return k === combo[i]; })) {
                    buffer = [];
                    return true;
                }
                return false;
            },
            reset: function () {
                buffer = [];
                lastTs = 0;
            }
        };
    }

    function createManualAuthManager(opts) {
        opts = opts || {};
        var defaultAllowed = Boolean(opts.defaultAllowed);
        var oneShot = opts.oneShot !== false;
        var durationMs = Number(opts.durationMs) > 0 ? Number(opts.durationMs) : 60 * 1000;
        var enabledUses = Number(opts.initialUses || 0);
        var expiresAt = 0;

        function refreshExpiration() {
            if (!defaultAllowed && expiresAt > 0 && Date.now() > expiresAt) {
                enabledUses = 0;
                expiresAt = 0;
            }
        }

        return {
            isEnabled: function () {
                if (defaultAllowed) return true;
                refreshExpiration();
                return enabledUses > 0;
            },
            grant: function (grantOpts) {
                grantOpts = grantOpts || {};
                var uses = Number(grantOpts.uses || 1);
                enabledUses = uses > 0 ? uses : 1;
                expiresAt = Date.now() + durationMs;
                return {
                    enabledUses: enabledUses,
                    expiresAt: expiresAt,
                };
            },
            consumeOne: function () {
                if (defaultAllowed) return true;
                refreshExpiration();
                if (enabledUses <= 0) return false;
                if (oneShot) {
                    enabledUses = 0;
                    expiresAt = 0;
                } else {
                    enabledUses = Math.max(0, enabledUses - 1);
                    if (enabledUses === 0) {
                        expiresAt = 0;
                    }
                }
                return true;
            },
            reset: function () {
                enabledUses = 0;
                expiresAt = 0;
            },
            state: function () {
                refreshExpiration();
                return {
                    defaultAllowed: defaultAllowed,
                    oneShot: oneShot,
                    enabledUses: enabledUses,
                    expiresAt: expiresAt,
                };
            }
        };
    }

    function injectClaveTouchStyles() {
        if (document.getElementById('balmanz-clave-touch-style')) return;
        var style = document.createElement('style');
        style.id = 'balmanz-clave-touch-style';
        style.textContent = ''
            + '.balmanz-clave-touch-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.78);z-index:99999;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px)}'
            + '.balmanz-clave-touch-overlay.show{display:flex}'
            + '.balmanz-clave-touch-modal{background:#141a22;border:1px solid #2a3441;border-radius:16px;width:min(360px,100%);padding:20px;box-shadow:0 12px 40px rgba(0,0,0,.45);color:#eef2f7;font-family:Segoe UI,system-ui,sans-serif}'
            + '.balmanz-clave-touch-title{margin:0 0 6px;font-size:20px;font-weight:800}'
            + '.balmanz-clave-touch-sub{margin:0 0 14px;font-size:13px;color:#8b9cb3}'
            + '.balmanz-clave-touch-display{font-size:34px;font-weight:900;text-align:center;padding:14px 12px;background:#0a0e14;border:1px solid #2a3441;border-radius:12px;letter-spacing:.22em;min-height:58px;line-height:1.2;font-variant-numeric:tabular-nums}'
            + '.balmanz-clave-touch-error{display:none;margin:10px 0 0;font-size:13px;font-weight:700;color:#f87171;text-align:center}'
            + '.balmanz-clave-touch-error.show{display:block}'
            + '.balmanz-clave-touch-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}'
            + '.balmanz-clave-touch-key{min-height:54px;border:1px solid #2a3441;background:#1a222d;color:#eef2f7;border-radius:10px;font-size:24px;font-weight:800;cursor:pointer;touch-action:manipulation}'
            + '.balmanz-clave-touch-key.alt{background:#243142}'
            + '.balmanz-clave-touch-key.danger{background:#3a1e1e;color:#ffb4b4}'
            + '.balmanz-clave-touch-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}'
            + '.balmanz-clave-touch-btn{border:none;border-radius:10px;min-height:48px;font-size:14px;font-weight:800;cursor:pointer;touch-action:manipulation}'
            + '.balmanz-clave-touch-btn.cancel{background:#1a222d;color:#c9d1d9;border:1px solid #2a3441}'
            + '.balmanz-clave-touch-btn.ok{background:#3b82f6;color:#fff}';
        document.head.appendChild(style);
    }

    function ensureClaveTouchModal() {
        injectClaveTouchStyles();
        if (document.getElementById('balmanz-clave-touch-overlay')) return;

        var overlay = document.createElement('div');
        overlay.id = 'balmanz-clave-touch-overlay';
        overlay.className = 'balmanz-clave-touch-overlay';
        overlay.innerHTML = ''
            + '<div class="balmanz-clave-touch-modal" role="dialog" aria-modal="true">'
            + '  <h2 class="balmanz-clave-touch-title" id="balmanzClaveTouchTitle">Clave supervisor</h2>'
            + '  <p class="balmanz-clave-touch-sub" id="balmanzClaveTouchSub">Ingresá la clave numérica</p>'
            + '  <div class="balmanz-clave-touch-display" id="balmanzClaveTouchDisplay">••••</div>'
            + '  <div class="balmanz-clave-touch-error" id="balmanzClaveTouchError">Clave incorrecta</div>'
            + '  <div class="balmanz-clave-touch-grid" id="balmanzClaveTouchGrid">'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="7">7</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="8">8</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="9">9</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="4">4</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="5">5</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="6">6</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="1">1</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="2">2</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="3">3</button>'
            + '    <button type="button" class="balmanz-clave-touch-key alt" data-k="clear">C</button>'
            + '    <button type="button" class="balmanz-clave-touch-key" data-k="0">0</button>'
            + '    <button type="button" class="balmanz-clave-touch-key danger" data-k="back">⌫</button>'
            + '  </div>'
            + '  <div class="balmanz-clave-touch-actions">'
            + '    <button type="button" class="balmanz-clave-touch-btn cancel" id="balmanzClaveTouchCancel">Cancelar</button>'
            + '    <button type="button" class="balmanz-clave-touch-btn ok" id="balmanzClaveTouchOk">Validar</button>'
            + '  </div>'
            + '</div>';
        document.body.appendChild(overlay);
    }

    function maskClaveDisplay(valor) {
        var len = String(valor || '').length;
        if (!len) return '—';
        return Array(len + 1).join('•');
    }

    function solicitarClaveSupervisorTouch(opts) {
        opts = opts || {};
        ensureClaveTouchModal();

        var titulo = String(opts.titulo || 'Validación de supervisor');
        var subtitulo = String(opts.subtitulo || 'Ingresá la clave numérica con el teclado en pantalla');
        var claveEsperada = String(opts.claveEsperada || '1234');
        var validarClave = opts.validarClave !== false;
        var retornarValor = opts.retornarValor === true;
        var swalError = typeof opts.onError === 'function' ? opts.onError : function () {};

        return new Promise(function (resolve) {
            var overlay = document.getElementById('balmanz-clave-touch-overlay');
            var titleEl = document.getElementById('balmanzClaveTouchTitle');
            var subEl = document.getElementById('balmanzClaveTouchSub');
            var displayEl = document.getElementById('balmanzClaveTouchDisplay');
            var errorEl = document.getElementById('balmanzClaveTouchError');
            var btnCancel = document.getElementById('balmanzClaveTouchCancel');
            var btnOk = document.getElementById('balmanzClaveTouchOk');
            var grid = document.getElementById('balmanzClaveTouchGrid');
            var valor = '';
            var cerrado = false;

            function actualizarDisplay() {
                if (displayEl) displayEl.textContent = maskClaveDisplay(valor);
            }

            function cerrar(resultado) {
                if (cerrado) return;
                cerrado = true;
                overlay.classList.remove('show');
                overlay.removeEventListener('click', onOverlayClick);
                if (grid) grid.removeEventListener('click', onGridClick);
                if (btnCancel) btnCancel.removeEventListener('click', onCancel);
                if (btnOk) btnOk.removeEventListener('click', onOk);
                resolve(resultado);
            }

            function mostrarError(msg) {
                if (!errorEl) return;
                if (msg) {
                    errorEl.textContent = msg;
                    errorEl.classList.add('show');
                } else {
                    errorEl.textContent = '';
                    errorEl.classList.remove('show');
                }
            }

            function onTecla(key) {
                if (key === 'back') {
                    valor = valor.slice(0, -1);
                } else if (key === 'clear') {
                    valor = '';
                } else if (/^\d$/.test(key)) {
                    if (valor.length < 12) valor += key;
                }
                mostrarError('');
                actualizarDisplay();
            }

            function onGridClick(ev) {
                var btn = ev.target.closest('[data-k]');
                if (!btn) return;
                onTecla(String(btn.getAttribute('data-k') || ''));
            }

            function onCancel() {
                cerrar(retornarValor ? '' : false);
            }

            function onOk() {
                if (!valor) {
                    mostrarError('Ingresá la clave');
                    return;
                }
                if (validarClave && String(valor) !== claveEsperada) {
                    mostrarError('Clave incorrecta');
                    swalError('Clave incorrecta');
                    valor = '';
                    actualizarDisplay();
                    return;
                }
                if (typeof opts.onConfirm === 'function') {
                    opts.onConfirm(valor);
                }
                cerrar(retornarValor ? valor : true);
            }

            function onOverlayClick(ev) {
                if (ev.target === overlay) onCancel();
            }

            if (titleEl) titleEl.textContent = titulo;
            if (subEl) subEl.textContent = subtitulo;
            valor = '';
            mostrarError('');
            actualizarDisplay();
            overlay.classList.add('show');
            overlay.addEventListener('click', onOverlayClick);
            if (grid) grid.addEventListener('click', onGridClick);
            if (btnCancel) btnCancel.addEventListener('click', onCancel);
            if (btnOk) btnOk.addEventListener('click', onOk);
        });
    }

    async function solicitarClaveSupervisorPrompt(opts) {
        opts = opts || {};
        var titulo = String(opts.titulo || 'Validación de supervisor');
        var placeholder = String(opts.placeholder || 'Clave');
        var claveEsperada = String(opts.claveEsperada || '1234');
        var swalError = typeof opts.onError === 'function' ? opts.onError : function () {};
        var SwalRef = opts.Swal || window.Swal;
        var preferTouch = opts.preferTouch === true || opts.touch === true;

        if (!SwalRef || preferTouch) {
            return solicitarClaveSupervisorTouch({
                titulo: titulo,
                subtitulo: placeholder || 'Ingresá la clave numérica con el teclado en pantalla',
                claveEsperada: claveEsperada,
                onError: swalError,
                validarClave: true
            });
        }

        var resultado = await SwalRef.fire({
            title: titulo,
            html: '<form id="swalClaveFormShared" autocomplete="off" style="margin:0;padding:0;">'
                + '<input type="text" autocomplete="username" tabindex="-1" '
                + 'style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;opacity:0;" aria-hidden="true">'
                + '<input type="password" autocomplete="new-password" tabindex="-1" '
                + 'style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;opacity:0;" aria-hidden="true">'
                + '<input id="swalClaveSupervisorShared" type="password" class="swal2-input" placeholder="' + escapeHtml(placeholder) + '" '
                + 'autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" '
                + 'name="balmanz-onetime-secret" inputmode="numeric" readonly '
                + 'data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" '
                + 'style="margin-bottom:8px;">'
                + '<div id="swalClavePadShared" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;max-width:260px;margin:0 auto;">'
                + '  <button type="button" data-k="1" class="swal-clave-btn">1</button>'
                + '  <button type="button" data-k="2" class="swal-clave-btn">2</button>'
                + '  <button type="button" data-k="3" class="swal-clave-btn">3</button>'
                + '  <button type="button" data-k="4" class="swal-clave-btn">4</button>'
                + '  <button type="button" data-k="5" class="swal-clave-btn">5</button>'
                + '  <button type="button" data-k="6" class="swal-clave-btn">6</button>'
                + '  <button type="button" data-k="7" class="swal-clave-btn">7</button>'
                + '  <button type="button" data-k="8" class="swal-clave-btn">8</button>'
                + '  <button type="button" data-k="9" class="swal-clave-btn">9</button>'
                + '  <button type="button" data-k="back" class="swal-clave-btn">⌫</button>'
                + '  <button type="button" data-k="0" class="swal-clave-btn">0</button>'
                + '  <button type="button" data-k="clear" class="swal-clave-btn">C</button>'
                + '</div>'
                + '</form>',
            showCancelButton: true,
            confirmButtonText: 'Validar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
            allowEnterKey: true,
            focusConfirm: false,
            didOpen: function () {
                var input = document.getElementById('swalClaveSupervisorShared');
                if (input) {
                    input.value = '';
                    input.setAttribute('autocomplete', 'new-password');
                    input.setAttribute('name', 'balmanz-onetime-secret-' + String(Date.now()));
                    input.removeAttribute('readonly');
                    input.focus();
                    setTimeout(function () {
                        try {
                            input.value = '';
                            input.focus();
                        } catch (_) {}
                    }, 50);
                    input.addEventListener('keydown', function (ev) {
                        if (ev.key === 'Enter') {
                            ev.preventDefault();
                            SwalRef.clickConfirm();
                        }
                    });
                }
                var buttons = document.querySelectorAll('#swalClavePadShared .swal-clave-btn');
                buttons.forEach(function (btn) {
                    btn.style.border = '1px solid rgba(201,162,39,.35)';
                    btn.style.background = 'linear-gradient(180deg,#2a2a2a 0%,#191919 100%)';
                    btn.style.color = '#f6edd1';
                    btn.style.borderRadius = '8px';
                    btn.style.minHeight = '40px';
                    btn.style.fontWeight = '800';
                    btn.addEventListener('click', function () {
                        if (!input) return;
                        var key = String(btn.getAttribute('data-k') || '');
                        if (key === 'back') {
                            input.value = String(input.value || '').slice(0, -1);
                            input.focus();
                            return;
                        }
                        if (key === 'clear') {
                            input.value = '';
                            input.focus();
                            return;
                        }
                        if (/^\d$/.test(key)) {
                            input.value = String(input.value || '') + key;
                            input.focus();
                        }
                    });
                });
            },
            preConfirm: function () {
                var input = document.getElementById('swalClaveSupervisorShared');
                var value = input ? String(input.value || '').trim() : '';
                if (!value) {
                    SwalRef.showValidationMessage('Ingresá la clave');
                    return false;
                }
                return value;
            }
        });

        if (!resultado.isConfirmed) return false;
        if (String(resultado.value || '') !== claveEsperada) {
            swalError('Clave incorrecta');
            return false;
        }
        return true;
    }

    window.BalmanzPesoManualShared = {
        normalizarTeclaCombo: normalizarTeclaCombo,
        createComboTracker: createComboTracker,
        createManualAuthManager: createManualAuthManager,
        solicitarClaveSupervisorTouch: solicitarClaveSupervisorTouch,
        solicitarClaveSupervisorPrompt: solicitarClaveSupervisorPrompt,
        maskClaveDisplay: maskClaveDisplay,
    };
})(window);
