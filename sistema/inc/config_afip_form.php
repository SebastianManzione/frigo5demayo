<?php
/**
 * Campos de configuración AFIP/ARCA.
 * Se usa en config.php (solapa) y en config_arca.php (menú ARCA).
 */
?>
<h4 class="mb-3"><i class="fas fa-file-invoice"></i> Configuración AFIP/ARCA</h4>

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i>
    <strong>Facturación Electrónica ARCA (AFIP)</strong><br>
    Configure sus credenciales de AFIP para emitir facturas electrónicas automáticamente.
    Los certificados se gestionan desde <a href="afip/" target="_blank">Panel AFIP</a>.
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>CUIT del Emisor *</label>
            <input type="text" class="form-control" name="afip_cuit"
                   value="<?=htmlspecialchars($config['afip_cuit'] ?? '')?>"
                   placeholder="20333982987" maxlength="11">
            <small class="text-muted">Solo números, sin guiones</small>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Razón Social</label>
            <input type="text" class="form-control" name="afip_razon_social"
                   value="<?=htmlspecialchars($config['afip_razon_social'] ?? '')?>"
                   placeholder="Premium Sommelier Meats SRL">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label>Punto de Venta *</label>
            <input type="number" class="form-control" name="afip_pto_vta"
                   value="<?=htmlspecialchars($config['afip_pto_vta'] ?? '')?>"
                   placeholder="1" min="1" max="9999">
            <small class="text-muted">Asignado por AFIP</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label>Condición IVA</label>
            <select class="form-control" name="afip_condicion_iva">
                <option value="Responsable Inscripto" <?=($config['afip_condicion_iva'] ?? '') == 'Responsable Inscripto' ? 'selected' : ''?>>Responsable Inscripto</option>
                <option value="Responsable Monotributo" <?=($config['afip_condicion_iva'] ?? '') == 'Responsable Monotributo' ? 'selected' : ''?>>Responsable Monotributo</option>
                <option value="Exento" <?=($config['afip_condicion_iva'] ?? '') == 'Exento' ? 'selected' : ''?>>Exento</option>
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label>
                <input type="checkbox" name="afip_production" value="1"
                       <?=!empty($config['afip_production']) ? 'checked' : ''?>>
                Modo Producción
            </label>
            <br>
            <small class="text-muted">
                <span class="badge badge-<?=!empty($config['afip_production']) ? 'success' : 'warning'?>">
                    <?=!empty($config['afip_production']) ? 'PRODUCCIÓN' : 'TESTING'?>
                </span>
            </small>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>Inicio de Actividades</label>
            <input type="date" class="form-control" name="afip_inicio_actividades"
                   value="<?=htmlspecialchars($config['afip_inicio_actividades'] ?? '')?>">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Ingresos Brutos</label>
            <input type="text" class="form-control" name="afip_ingresos_brutos"
                   value="<?=htmlspecialchars($config['afip_ingresos_brutos'] ?? '')?>"
                   placeholder="Nro de Ingresos Brutos">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <label>
                <input type="checkbox" name="facturar_cobros_efectivo" value="1"
                       <?=!empty($config['facturar_cobros_efectivo']) ? 'checked' : ''?>>
                <strong>Generar Facturas para Cobros en Efectivo</strong>
            </label>
            <br>
            <small class="text-muted">
                Si está habilitado, se emitirán facturas también para cobros pagados en efectivo.
                <br><i class="fa fa-info-circle"></i> Por defecto se facturan pagos no-efectivo (tarjeta, transferencia, QR, etc).
                Imputar una venta a cuenta corriente no genera factura: solo se factura cuando el cliente paga esa deuda y el medio no es efectivo.
            </small>
        </div>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-12">
        <h5><i class="fas fa-key"></i> Certificados</h5>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            Los certificados (.crt y .key) deben generarse y colocarse en:
            <ul class="mb-0">
                <li><strong>Testing:</strong> <code>sistema/afip/keys/</code></li>
                <li><strong>Producción:</strong> <code>sistema/afip/keys_prod/</code></li>
            </ul>
            <a href="afip/openssl_panel.php" target="_blank" class="btn btn-sm btn-info mt-2">
                <i class="fas fa-tools"></i> Panel de Certificados
            </a>
            <a href="afip/" target="_blank" class="btn btn-sm btn-primary mt-2">
                <i class="fas fa-external-link-alt"></i> Panel AFIP Completo
            </a>
            <a href="afip/consultar_facturas_afip.php" target="_blank" class="btn btn-sm btn-secondary mt-2">
                <i class="fas fa-search-dollar"></i> Consultar facturas AFIP
            </a>
        </div>
    </div>
</div>

<div class="alert alert-secondary">
    <strong>Credenciales de Prueba AFIP (Testing/Homologación):</strong>
    <ul class="mb-0">
        <li>CUIT: <code>20333982987</code></li>
        <li>Punto de Venta: <code>10</code></li>
        <li>Certificados incluidos en <code>sistema/afip/keys/</code></li>
    </ul>
</div>
