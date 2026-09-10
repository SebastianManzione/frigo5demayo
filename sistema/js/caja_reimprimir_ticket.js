(function () {
  var API = String(window.CAJA_TICKET_API || '../api_servidor.php');
  var pendingPrintHtml = '';
  var pendingPrintTitle = 'Ticket';

  function esc(txt) {
    return String(txt || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function fmt(n) {
    return (parseFloat(n || 0) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function fmtCant(n) {
    return (parseFloat(n || 0) || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  }

  function asegurarModal() {
    var el = document.getElementById('caja-ticket-modal');
    if (el) return el;
    el = document.createElement('div');
    el.id = 'caja-ticket-modal';
    el.innerHTML = ''
      + '<style>'
      + '#caja-ticket-modal{position:fixed;inset:0;z-index:20000;display:none;align-items:center;justify-content:center;background:rgba(15,23,42,.55);padding:16px;}'
      + '#caja-ticket-modal.abierto{display:flex;}'
      + '#caja-ticket-modal .ctm-box{width:min(920px,96vw);max-height:90vh;overflow:auto;background:#0f172a;color:#e2e8f0;border:1px solid #334155;border-radius:12px;box-shadow:0 18px 50px rgba(0,0,0,.35);}'
      + '#caja-ticket-modal .ctm-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid #334155;}'
      + '#caja-ticket-modal .ctm-head h5{margin:0;font-size:18px;font-weight:800;color:#f8fafc;}'
      + '#caja-ticket-modal .ctm-body{padding:16px;text-align:left;}'
      + '#caja-ticket-modal .ctm-foot{display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid #334155;background:#111827;}'
      + '#caja-ticket-modal .ctm-btn{border-radius:8px;padding:8px 14px;font-weight:700;font-size:13px;cursor:pointer;border:1px solid transparent;}'
      + '#caja-ticket-modal .ctm-btn-print{background:#2563eb;border-color:#1d4ed8;color:#fff;}'
      + '#caja-ticket-modal .ctm-btn-close{background:#1f2937;border-color:#334155;color:#e2e8f0;}'
      + '</style>'
      + '<div class="ctm-box" role="dialog" aria-modal="true" aria-labelledby="caja-ticket-modal-title">'
      + '  <div class="ctm-head"><h5 id="caja-ticket-modal-title">Ticket</h5><button type="button" class="ctm-btn ctm-btn-close" data-ctm-close>&times;</button></div>'
      + '  <div class="ctm-body" id="caja-ticket-modal-body"></div>'
      + '  <div class="ctm-foot">'
      + '    <button type="button" class="ctm-btn ctm-btn-close" data-ctm-close>Cerrar</button>'
      + '    <button type="button" class="ctm-btn ctm-btn-print" id="caja-ticket-modal-print"><i class="fas fa-print"></i> Imprimir 80mm</button>'
      + '  </div>'
      + '</div>';
    document.body.appendChild(el);
    el.addEventListener('click', function (ev) {
      if (ev.target === el || ev.target.closest('[data-ctm-close]')) {
        cerrarModal();
      }
    });
    var printBtn = document.getElementById('caja-ticket-modal-print');
    printBtn.addEventListener('click', function () {
      abrirImpresion(pendingPrintHtml, pendingPrintTitle);
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && el.classList.contains('abierto')) {
        cerrarModal();
      }
    });
    return el;
  }

  function mostrarModal(titulo, bodyHtml, printHtml, printTitle) {
    var el = asegurarModal();
    document.getElementById('caja-ticket-modal-title').textContent = titulo || 'Ticket';
    document.getElementById('caja-ticket-modal-body').innerHTML = bodyHtml || '';
    pendingPrintHtml = printHtml || '';
    pendingPrintTitle = printTitle || titulo || 'Ticket';
    var printBtn = document.getElementById('caja-ticket-modal-print');
    printBtn.style.display = pendingPrintHtml ? '' : 'none';
    el.classList.add('abierto');
  }

  function cerrarModal() {
    var el = document.getElementById('caja-ticket-modal');
    if (el) el.classList.remove('abierto');
  }

  function abrirImpresion(html, titulo) {
    if (!html) return false;
    var w = window.open('', '_blank', 'width=420,height=720');
    if (!w) {
      alert('Habilitá popups para imprimir el ticket.');
      return false;
    }
    w.document.open();
    w.document.write(html);
    w.document.close();
    w.document.title = titulo || 'Ticket';
    setTimeout(function () {
      try {
        w.focus();
        w.print();
      } catch (e) {}
    }, 160);
    return true;
  }

  function css80() {
    return '@page{size:80mm auto;margin:1mm;}html,body{margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.28;color:#000;font-weight:600;-webkit-print-color-adjust:exact;print-color-adjust:exact;}*{color:#000!important;}.wrap{width:76.5mm;padding:0.9mm;}.center{text-align:center;}.title{font-size:18px;font-weight:800;}.sep{border-top:1px solid #000;margin:5px 0;}.row{display:flex;justify-content:space-between;gap:6px;}.row>span:first-child{max-width:48mm;word-break:break-word;}.row>span:last-child{text-align:right;white-space:nowrap;}.item-name{margin:3px 0 2px;font-weight:800;font-size:15px;word-break:break-word;}.item-meta{font-size:13px;font-weight:700;}';
  }

  function itemsTicket(ticket) {
    var src = Array.isArray(ticket && ticket.activos_netos) ? ticket.activos_netos : (ticket && ticket.activos ? ticket.activos : []);
    return (Array.isArray(src) ? src : []).map(function (it) {
      var cantidad = parseFloat(it.cantidad || 0) || 0;
      var precio = parseFloat(it.precio || it.precio_unitario || 0) || 0;
      return {
        codigo: String(it.codigo_producto || it.codigo || it.codProd || '-'),
        nombre: String(it.nombre || it.producto || 'Producto'),
        cantidad: cantidad,
        precio: precio,
        subtotal: parseFloat(it.subtotal || it.totalLinea || (cantidad * precio) || 0) || 0
      };
    });
  }

  function etiquetaPago(p) {
    var nombre = String((p && (p.nombre_metodo || p.metodo || p.codigo_metodo)) || '').trim();
    return nombre !== '' && nombre !== '-' ? nombre : 'Pago';
  }

  function esPagoCta(p) {
    if (!p) return false;
    if (p.es_cta_cte === true || p.es_cta_cte === 1 || p.es_cta_cte === '1') return true;
    var blob = String(p.codigo_metodo || p.codigo || p.metodo || p.nombre_metodo || p.nombre || p.tipo || p.forma_pago || p.forma_cobro || '').toLowerCase();
    return blob.indexOf('cuenta_corriente') !== -1
      || blob.indexOf('cta_cte') !== -1
      || blob.indexOf('cuentacorriente') !== -1
      || blob.indexOf('cuenta corriente') !== -1
      || blob.indexOf('cta. cte') !== -1
      || blob.indexOf('cta cte') !== -1
      || blob === 'ctacte';
  }

  function pagosSinCta(pagos) {
    return (Array.isArray(pagos) ? pagos : []).filter(function (p) { return !esPagoCta(p); });
  }

  function saldoPendienteDuplicaCta(ticket, cta) {
    if (!cta || !cta.mostrarCta) return false;
    var pend = parseFloat((ticket && ticket.saldo_pendiente) || 0) || 0;
    if (pend <= 0.001) return false;
    var cargo = parseFloat(cta.montoCargo || 0) || 0;
    var total = parseFloat((ticket && ticket.total) || 0) || 0;
    return (cargo > 0.001 && Math.abs(pend - cargo) < 0.02)
      || (total > 0.001 && Math.abs(pend - total) < 0.02);
  }

  function tieneValorNumerico(v) {
    return v !== null && v !== undefined && v !== '';
  }

  function round2(n) {
    return Math.round((parseFloat(n) || 0) * 100) / 100;
  }

  function pickSaldo(obj, key) {
    if (!obj || !tieneValorNumerico(obj[key])) return null;
    return parseFloat(obj[key]) || 0;
  }

  function datosCtaCteCliente(ticket) {
    var t = ticket || {};
    var tr = t.ticket_reparto || {};
    var idCliente = parseInt(t.id_cliente || 0, 10) || 0;
    var nombre = String(t.nombre_cliente || '').trim();
    var estado = t.cliente_estado_cuenta || null;
    var tieneCliente = idCliente > 0 || nombre !== '';
    var montoCargo = parseFloat(t.monto_cuenta_corriente || 0) || 0;
    var montoBaja = parseFloat(
      t.monto_cta_cte_nc != null && t.monto_cta_cte_nc !== ''
        ? t.monto_cta_cte_nc
        : (t.monto_cta_cte_revertido || 0)
    ) || 0;
    var anterior = pickSaldo(t, 'saldo_cta_cte_anterior');
    if (anterior === null) anterior = pickSaldo(tr, 'saldo_cta_cte_anterior');
    var nuevo = pickSaldo(t, 'saldo_cta_cte_nuevo');
    if (nuevo === null) nuevo = pickSaldo(tr, 'saldo_cta_cte_nuevo');
    if (nuevo === null && estado && tieneValorNumerico(estado.saldoCtaCte)) {
      nuevo = parseFloat(estado.saldoCtaCte) || 0;
    }
    var ctaActiva = !!(estado && parseInt(estado.ctaCte || 0, 10) === 1)
      || parseInt(t.cta_cte_cliente || 0, 10) === 1
      || parseInt(tr.cta_cte_cliente || 0, 10) === 1;
    var hayMovimiento = montoCargo > 0.001 || montoBaja > 0.001;
    var mostrarCta = tieneCliente && (ctaActiva || hayMovimiento);
    if (mostrarCta) {
      if (nuevo === null && anterior !== null) {
        nuevo = round2(anterior + montoCargo - montoBaja);
      } else if (anterior === null && nuevo !== null) {
        anterior = round2(nuevo - montoCargo + montoBaja);
      } else if (anterior === null && nuevo === null) {
        anterior = 0;
        nuevo = round2(montoCargo - montoBaja);
      }
    }
    return {
      tieneCliente: tieneCliente,
      idCliente: idCliente,
      nombre: nombre || (idCliente > 0 ? ('Cliente #' + idCliente) : ''),
      estado: estado,
      montoCargo: montoCargo,
      montoBaja: montoBaja,
      anterior: anterior,
      nuevo: nuevo,
      mostrarCta: mostrarCta
    };
  }

  function htmlBloqueCtaPantalla(datos) {
    if (!datos || !datos.mostrarCta) return '';
    var estadoTxt = datos.estado && datos.estado.estadoTexto
      ? esc(String(datos.estado.estadoTexto))
      : 'Cuenta corriente';
    var anterior = datos.anterior === null || datos.anterior === undefined ? 0 : datos.anterior;
    var nuevo = datos.nuevo === null || datos.nuevo === undefined ? anterior : datos.nuevo;
    return '<div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;">'
      + '<div><strong>' + estadoTxt + '</strong></div>'
      + '<div>Saldo anterior: <strong>$' + fmt(anterior) + '</strong></div>'
      + (datos.montoCargo > 0.001 ? '<div>Cargo cta. cte.: <strong>$' + fmt(datos.montoCargo) + '</strong></div>' : '')
      + (datos.montoBaja > 0.001 ? '<div>Baja cta. cte.: <strong>$' + fmt(datos.montoBaja) + '</strong></div>' : '')
      + '<div>Saldo nuevo: <strong>$' + fmt(nuevo) + '</strong></div>'
      + '</div>';
  }

  function htmlBloqueCta80mm(datos) {
    if (!datos || !datos.mostrarCta) return '';
    var anterior = datos.anterior === null || datos.anterior === undefined ? 0 : datos.anterior;
    var nuevo = datos.nuevo === null || datos.nuevo === undefined ? anterior : datos.nuevo;
    return '<div class="sep"></div>'
      + '<div class="center" style="font-weight:800;">--- CTA CTE ---</div>'
      + '<div class="row"><span>Saldo anterior:</span><span>$' + fmt(anterior) + '</span></div>'
      + (datos.montoCargo > 0.001 ? '<div class="row"><span>Cargo cta. cte.:</span><span>$' + fmt(datos.montoCargo) + '</span></div>' : '')
      + (datos.montoBaja > 0.001 ? '<div class="row"><span>Baja cta. cte.:</span><span>$' + fmt(datos.montoBaja) + '</span></div>' : '')
      + '<div class="row"><span><strong>Saldo nuevo:</strong></span><span>$' + fmt(nuevo) + '</span></div>';
  }

  function htmlPagosPantalla(pagos, titulo) {
    var list = Array.isArray(pagos) ? pagos : [];
    if (!list.length) return '';
    return '<div>'
      + (titulo ? '<div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">' + esc(titulo) + '</div>' : '')
      + list.map(function (p) {
        var ref = String(p.referencia || '').trim();
        return '<div style="font-size:12px;color:#cbd5e1;">' + esc(etiquetaPago(p)) + ': <strong>$' + fmt(p.monto) + '</strong>'
          + (ref ? ' · Ref: ' + esc(ref) : '') + '</div>';
      }).join('')
      + '</div>';
  }

  function armarVenta(ticket) {
    var items = itemsTicket(ticket);
    var hayNc = Array.isArray(ticket.notas_credito) && ticket.notas_credito.length > 0;
    var pagosOrig = Array.isArray(ticket.pagos) ? ticket.pagos : [];
    var pagosNetos = Array.isArray(ticket.pagos_netos) ? ticket.pagos_netos : pagosOrig;
    var pagos = hayNc ? pagosNetos : pagosOrig;
    var esMayorista = String(ticket.modo_venta || '').toLowerCase() === 'mayorista';
    var ctaDatos = datosCtaCteCliente(ticket);
    var pagosOrigListar = ctaDatos.mostrarCta ? pagosSinCta(pagosOrig) : pagosOrig;
    var pagosNetosListar = ctaDatos.mostrarCta ? pagosSinCta(pagosNetos) : pagosNetos;
    var pagosListar = hayNc ? pagosNetosListar : pagosOrigListar;
    var nombreCliente = ctaDatos.tieneCliente
      ? ctaDatos.nombre
      : (esMayorista ? 'Cliente mayorista' : 'Mostrador');
    var totalOriginal = parseFloat(ticket.total_original != null ? ticket.total_original : ticket.total || 0) || 0;
    var totalNc = parseFloat(ticket.total_notas_credito || 0) || 0;
    var totalNeto = ticket.total_neto != null ? (parseFloat(ticket.total_neto) || 0) : Math.max(0, Math.round((totalOriginal - totalNc) * 100) / 100);
    var totalPagos = pagosListar.reduce(function (acc, p) { return acc + (parseFloat(p.monto || 0) || 0); }, 0);
    var ocultarSaldoPend = saldoPendienteDuplicaCta(ticket, ctaDatos);
    var tituloVenta = ticket.numero_venta ? ('N° ' + ticket.numero_venta) : (ticket.venta_id || '');
    var fechaObj = ticket.created_at ? new Date(String(ticket.created_at).replace(' ', 'T')) : new Date();
    var fecha = isNaN(fechaObj.getTime()) ? String(ticket.created_at || '') : fechaObj.toLocaleString('es-AR');

    var rowsHtml = items.length
      ? items.map(function (it) {
          return '<tr>'
            + '<td style="padding:6px;border-bottom:1px solid #1f2937;color:#93c5fd;">' + esc(it.codigo) + '</td>'
            + '<td style="padding:6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">' + esc(it.nombre) + '</td>'
            + '<td style="padding:6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">' + fmtCant(it.cantidad) + '</td>'
            + '<td style="padding:6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">$' + fmt(it.precio) + '</td>'
            + '<td style="padding:6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;font-weight:700;">$' + fmt(it.subtotal) + '</td>'
            + '</tr>';
        }).join('')
      : '<tr><td colspan="5" style="padding:8px;color:#94a3b8;">Sin ítems</td></tr>';

    var pagosPantalla = hayNc
      ? (htmlPagosPantalla(pagosOrigListar, 'Pagos originales') + htmlPagosPantalla(ticket.devoluciones || [], 'Devoluciones') + htmlPagosPantalla(pagosNetosListar, 'Pagos netos'))
      : (pagosOrigListar.length ? htmlPagosPantalla(pagosOrigListar, 'Pagos') : '');

    var resumen = hayNc
      ? 'Total original: <strong>$' + fmt(totalOriginal) + '</strong> · Notas de crédito: <strong>$' + fmt(totalNc) + '</strong> · Total neto: <strong>$' + fmt(totalNeto) + '</strong>'
      : 'Total venta: <strong>$' + fmt(ticket.total || 0) + '</strong>'
        + (totalPagos > 0.001 ? ' · Pagado: <strong>$' + fmt(totalPagos) + '</strong>' : '')
        + ((parseFloat(ticket.vuelto || 0) || 0) > 0 ? ' · Vuelto: <strong>$' + fmt(ticket.vuelto || 0) + '</strong>' : '')
        + ((parseFloat(ticket.saldo_pendiente || 0) || 0) > 0 && !ocultarSaldoPend ? ' · Saldo pendiente: <strong>$' + fmt(ticket.saldo_pendiente || 0) + '</strong>' : '');

    var preview = ''
      + '<div style="display:flex;flex-direction:column;gap:8px;">'
      + '  <div style="font-size:12px;color:#94a3b8;">Copia del ticket ' + (esMayorista ? 'mayorista' : 'minorista') + '</div>'
      + '  <div style="font-size:12px;color:#e2e8f0;">'
      + '    <strong>Venta ' + esc(tituloVenta) + '</strong> · ' + esc(fecha) + '<br>'
      + '    Vendedor: <strong>' + esc(ticket.vendedor_cierre || '') + '</strong><br>'
      + '    Cliente: <strong>' + esc(nombreCliente) + '</strong><br>'
      + '    Estado de cobro: <strong>' + esc(ticket.estado_cobro || 'pagado') + '</strong>'
      + '  </div>'
      + '  <div style="max-height:320px;overflow:auto;border:1px solid #334155;border-radius:8px;">'
      + '    <table style="width:100%;border-collapse:collapse;font-size:12px;">'
      + '      <thead><tr style="background:#1f2937;color:#cbd5e1;">'
      + '        <th style="text-align:left;padding:7px 6px;">Cod</th>'
      + '        <th style="text-align:left;padding:7px 6px;">Artículo</th>'
      + '        <th style="text-align:right;padding:7px 6px;">Cant</th>'
      + '        <th style="text-align:right;padding:7px 6px;">Precio</th>'
      + '        <th style="text-align:right;padding:7px 6px;">Subtotal</th>'
      + '      </tr></thead>'
      + '      <tbody>' + rowsHtml + '</tbody>'
      + '    </table>'
      + '  </div>'
      + '  <div style="font-size:12px;color:#cbd5e1;">' + resumen + '</div>'
      + '  <div>' + pagosPantalla + '</div>'
      + htmlBloqueCtaPantalla(ctaDatos)
      + '</div>';

    var lineas80 = items.map(function (it) {
      return '<div class="row item-top"><span>' + esc(it.codigo) + '</span><span>' + fmtCant(it.cantidad) + '</span></div>'
        + '<div class="item-name">' + esc(it.nombre) + '</div>'
        + '<div class="row item-meta"><span>$' + fmt(it.precio) + '</span><span>$' + fmt(it.subtotal) + '</span></div>'
        + '<div class="sep"></div>';
    }).join('');

    var pagosHtml = pagosListar.map(function (p) {
      var ref = String(p.referencia || '').trim();
      return '<div class="row"><span>' + esc(etiquetaPago(p)) + '</span><span>$' + fmt(p.monto) + '</span></div>'
        + (ref ? '<div class="item-meta">Ref: ' + esc(ref) + '</div>' : '');
    }).join('');

    var notasHtml = hayNc
      ? ticket.notas_credito.map(function (nc) {
          return '<div class="row"><span>NC #' + (parseInt(nc.id_nota_credito || 0, 10) || '-') + '</span><span>-$' + fmt(nc.total || 0) + '</span></div>';
        }).join('')
      : '';

    var printHtml = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Ticket venta ' + esc(tituloVenta) + '</title><style>' + css80() + '</style></head><body><div class="wrap">'
      + '<div class="center title">COPIA TICKET ' + (esMayorista ? 'MAYORISTA' : 'MINORISTA') + '</div>'
      + '<div class="center">Venta ' + esc(tituloVenta) + '</div>'
      + '<div class="center">' + esc(fecha) + '</div>'
      + '<div class="sep"></div>'
      + '<div><strong>Vendedor:</strong> ' + esc(ticket.vendedor_cierre || '') + '</div>'
      + '<div><strong>Cliente:</strong> ' + esc(nombreCliente) + '</div>'
      + '<div class="sep"></div>'
      + (lineas80 || '<div>Sin ítems</div><div class="sep"></div>')
      + (hayNc
        ? '<div class="row"><span>Total orig.</span><span>$' + fmt(totalOriginal) + '</span></div>' + notasHtml + '<div class="row"><strong>Total neto</strong><strong>$' + fmt(totalNeto) + '</strong></div>'
        : '<div class="row"><strong>Total</strong><strong>$' + fmt(ticket.total || 0) + '</strong></div>')
      + (pagosHtml ? '<div class="sep"></div>' + pagosHtml : '')
      + ((parseFloat(ticket.vuelto || 0) || 0) > 0 ? '<div class="row"><strong>Vuelto</strong><strong>$' + fmt(ticket.vuelto || 0) + '</strong></div>' : '')
      + ((parseFloat(ticket.saldo_pendiente || 0) || 0) > 0 && !hayNc && !ocultarSaldoPend ? '<div class="row"><strong>Saldo pend.</strong><strong>$' + fmt(ticket.saldo_pendiente || 0) + '</strong></div>' : '')
      + htmlBloqueCta80mm(ctaDatos)
      + '<div class="sep"></div><div class="center">Reimpresión desde caja actual</div>'
      + '</div></body></html>';

    return {
      titulo: 'Ticket venta ' + tituloVenta,
      preview: preview,
      printHtml: printHtml
    };
  }

  function armarMovimiento(d) {
    var hayCta = d.saldo_anterior != null && d.saldo_anterior !== '' && d.saldo_nuevo != null && d.saldo_nuevo !== '';
    var bloqueCtaPantalla = hayCta
      ? '<div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;">'
        + '<div><strong>Cuenta corriente</strong></div>'
        + '<div>Saldo anterior: <strong>$' + fmt(d.saldo_anterior) + '</strong></div>'
        + '<div>Pago recibido: <strong>$' + fmt(d.monto || 0) + '</strong></div>'
        + '<div>Saldo nuevo: <strong>$' + fmt(d.saldo_nuevo) + '</strong></div>'
        + '</div>'
      : '';
    var preview = ''
      + '<div style="display:flex;flex-direction:column;gap:8px;font-size:13px;color:#e2e8f0;">'
      + '  <div style="font-size:12px;color:#94a3b8;">Copia del movimiento de caja</div>'
      + '  <div><strong>' + esc(d.origen || d.tipo || 'Movimiento') + '</strong></div>'
      + '  <div>' + esc(d.fecha || '') + '</div>'
      + '  <div>Tipo: <strong>' + esc(d.tipo || '-') + '</strong></div>'
      + '  <div>Método: <strong>' + esc(d.metodo || '-') + '</strong></div>'
      + (d.referencia ? '<div>Ref.: <strong>' + esc(d.referencia) + '</strong></div>' : '')
      + (d.descripcion ? '<div>' + esc(d.descripcion) + '</div>' : '')
      + '  <div style="font-size:18px;font-weight:800;color:#facc15;">Importe $' + fmt(d.monto || 0) + '</div>'
      + bloqueCtaPantalla
      + '</div>';

    var printHtml = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Copia ticket</title><style>' + css80() + '</style></head><body><div class="wrap">'
      + '<div class="center title">COPIA TICKET</div>'
      + '<div class="center">' + esc(d.origen || d.tipo || 'Movimiento') + '</div>'
      + '<div class="center">' + esc(d.fecha || '') + '</div>'
      + '<div class="sep"></div>'
      + '<div class="row"><span>Tipo</span><span>' + esc(d.tipo || '-') + '</span></div>'
      + '<div class="row"><span>Método</span><span>' + esc(d.metodo || '-') + '</span></div>'
      + (d.referencia ? '<div class="row"><span>Ref.</span><span>' + esc(d.referencia) + '</span></div>' : '')
      + (d.descripcion ? '<div>' + esc(d.descripcion) + '</div>' : '')
      + '<div class="sep"></div>'
      + '<div class="row"><strong>Importe</strong><strong>$' + fmt(d.monto || 0) + '</strong></div>'
      + (hayCta
        ? '<div class="sep"></div><div class="center" style="font-weight:800;">--- CTA CTE ---</div>'
          + '<div class="row"><span>Saldo anterior:</span><span>$' + fmt(d.saldo_anterior) + '</span></div>'
          + '<div class="row"><span>Pago recibido:</span><span>$' + fmt(d.monto || 0) + '</span></div>'
          + '<div class="row"><span><strong>Saldo nuevo:</strong></span><span>$' + fmt(d.saldo_nuevo) + '</span></div>'
        : '')
      + '<div class="sep"></div><div class="center">Reimpresión desde caja actual</div>'
      + '</div></body></html>';

    return {
      titulo: d.origen || 'Copia ticket',
      preview: preview,
      printHtml: printHtml
    };
  }

  async function apiGet(action, params) {
    var qs = Object.keys(params || {}).map(function (k) {
      return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    }).join('&');
    var url = API + '?action=' + encodeURIComponent(action) + (qs ? '&' + qs : '');
    var r = await fetch(url);
    var raw = await r.text();
    try {
      return JSON.parse(raw);
    } catch (_) {
      var ini = raw.indexOf('{');
      var fin = raw.lastIndexOf('}');
      if (ini !== -1 && fin > ini) {
        try { return JSON.parse(raw.slice(ini, fin + 1)); } catch (__e) {}
      }
      return { success: false, error: 'Respuesta inválida del servidor' };
    }
  }

  async function apiVentaDetalle(ventaId) {
    return apiGet('venta_detalle', { venta_id: ventaId });
  }

  async function enriquecerCobroCtaCte(d) {
    var idCliente = parseInt(d.idCliente || 0, 10) || 0;
    var idMov = parseInt(d.idMovimiento || 0, 10) || 0;
    if (idCliente <= 0 || idMov <= 0) return d;
    var res = await apiGet('ctacte_cliente_movimientos', { id_cliente: idCliente, limit: 500 });
    if (!res || !res.success || !res.data) return d;
    var movs = Array.isArray(res.data.movimientos) ? res.data.movimientos : [];
    var ref = 'MCJ-' + idMov;
    var encontrado = null;
    for (var i = 0; i < movs.length; i++) {
      if (String(movs[i].referencia || '') === ref) {
        encontrado = movs[i];
        break;
      }
    }
    if (!encontrado) return d;
    var haber = parseFloat(encontrado.haber || 0) || 0;
    var debe = parseFloat(encontrado.debe || 0) || 0;
    var parcial = parseFloat(encontrado.saldo_parcial || 0) || 0;
    d.saldo_nuevo = parcial;
    d.saldo_anterior = round2(parcial - debe + haber);
    return d;
  }

  async function verVenta(ventaId, btn) {
    var original = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = 'Cargando...';
    }
    try {
      var res = await apiVentaDetalle(ventaId);
      if (!res || !res.success || !res.data) {
        alert(res && res.error ? res.error : 'No se encontró el ticket de esa venta.');
        return;
      }
      var armado = armarVenta(res.data);
      mostrarModal(armado.titulo, armado.preview, armado.printHtml, armado.titulo);
    } catch (e) {
      alert('No se pudo cargar el ticket.');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = original;
      }
    }
  }

  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn-reimprimir-ticket');
    if (!btn) return;
    ev.preventDefault();
    var tipo = String(btn.getAttribute('data-ticket-tipo') || '');
    if (tipo === 'venta') {
      var ventaId = String(btn.getAttribute('data-venta-id') || '').trim();
      if (!ventaId) {
        alert('Esa fila no tiene código de venta.');
        return;
      }
      verVenta(ventaId, btn);
      return;
    }
    var datosMov = {
      tipo: btn.getAttribute('data-tipo') || '',
      origen: btn.getAttribute('data-origen') || '',
      metodo: btn.getAttribute('data-metodo') || '',
      referencia: btn.getAttribute('data-referencia') || '',
      descripcion: btn.getAttribute('data-descripcion') || '',
      fecha: btn.getAttribute('data-fecha') || '',
      monto: btn.getAttribute('data-monto') || '0',
      idCliente: btn.getAttribute('data-id-cliente') || '0',
      idMovimiento: btn.getAttribute('data-id-movimiento') || '0',
      refRaw: btn.getAttribute('data-ref-raw') || ''
    };
    if (datosMov.refRaw === 'cobro_cta_cte') {
      var original = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = 'Cargando...';
      enriquecerCobroCtaCte(datosMov).then(function (datos) {
        var armado = armarMovimiento(datos);
        mostrarModal(armado.titulo, armado.preview, armado.printHtml, armado.titulo);
      }).catch(function () {
        var armado = armarMovimiento(datosMov);
        mostrarModal(armado.titulo, armado.preview, armado.printHtml, armado.titulo);
      }).finally(function () {
        btn.disabled = false;
        btn.innerHTML = original;
      });
      return;
    }
    var armado = armarMovimiento(datosMov);
    mostrarModal(armado.titulo, armado.preview, armado.printHtml, armado.titulo);
  });
})();
