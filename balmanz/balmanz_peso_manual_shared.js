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

    async function solicitarClaveSupervisorPrompt(opts) {
        opts = opts || {};
        var titulo = String(opts.titulo || 'Validación de supervisor');
        var placeholder = String(opts.placeholder || 'Clave');
        var claveEsperada = String(opts.claveEsperada || '1234');
        var swalError = typeof opts.onError === 'function' ? opts.onError : function () {};
        var SwalRef = opts.Swal || window.Swal;

        if (!SwalRef) {
            var clave = window.prompt('Contraseña de administrador:');
            if (clave === null) return false;
            if (String(clave) !== claveEsperada) {
                swalError('Clave incorrecta');
                return false;
            }
            return true;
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
        solicitarClaveSupervisorPrompt: solicitarClaveSupervisorPrompt,
    };
})(window);
