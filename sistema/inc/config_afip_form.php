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

<?php
// Obtener lista dinámica combinada de métodos de pago (POS Cajero + Caja Administrativa)
$metodosPagoArcaList = [];
$codigosVistosForm = [];
$addMetodoForm = function(string $codigo, string $nombre) use (&$metodosPagoArcaList, &$codigosVistosForm) {
    $c = strtolower(trim($codigo));
    if ($c !== '' && !isset($codigosVistosForm[$c])) {
        $codigosVistosForm[$c] = true;
        $metodosPagoArcaList[] = ['codigo' => $c, 'nombre' => $nombre];
    }
};

try {
    $pdoDbForm = frigoDbRuntimePdo();
    // 1. Métodos de balmanz_metodos_pago (Cajero / POS)
    $stMetForm1 = $pdoDbForm->query("SELECT codigo, nombre FROM balmanz_metodos_pago WHERE activo = 1 ORDER BY orden_visual ASC, nombre ASC");
    foreach ($stMetForm1->fetchAll(PDO::FETCH_ASSOC) as $r1) {
        $addMetodoForm((string)$r1['codigo'], (string)$r1['nombre']);
    }
    // 2. Métodos de caja_admin_metodos_pago (Caja Administrativa)
    $stMetForm2 = $pdoDbForm->query("SELECT codigo, nombre FROM caja_admin_metodos_pago WHERE activo = 1 ORDER BY orden ASC, nombre ASC");
    foreach ($stMetForm2->fetchAll(PDO::FETCH_ASSOC) as $r2) {
        $addMetodoForm((string)$r2['codigo'], (string)$r2['nombre']);
    }
} catch (Throwable $eMetForm) {}

if (empty($metodosPagoArcaList)) {
    $defaultsForm = [
        'efectivo' => 'Efectivo',
        'debito' => 'Tarjeta Débito',
        'credito' => 'Tarjeta Crédito',
        'transferencia' => 'Transferencia',
        'cheque' => 'Cheque',
        'qr' => 'QR',
        'mercadopago' => 'MercadoPago',
        'cuenta_dni' => 'Cuenta DNI',
        'dni_central' => 'DNI Central',
        'transferencia_mercadopago' => 'Transferencia MercadoPago',
        'transferencia_macro' => 'Transferencia Macro',
        'transferencia_provincia' => 'Transferencia Provincia',
        'transferencia_quiroga' => 'Transferencia Quiroga',
        'otro' => 'Otro'
    ];
    foreach ($defaultsForm as $k => $v) {
        $addMetodoForm($k, $v);
    }
}

$rawMetodosConfigForm = $config['arca_metodos_facturar_json'] ?? null;
$metodosPermitidosForm = null;
if (!empty($rawMetodosConfigForm)) {
    $decodedForm = json_decode($rawMetodosConfigForm, true);
    if (is_array($decodedForm)) {
        $metodosPermitidosForm = array_map('strtolower', array_map('trim', $decodedForm));
    }
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-tasks"></i> Selección de Métodos de Pago a Facturar
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Elegí cuáles métodos de pago generarán comprobante / factura electrónica automática en ARCA:
                    <br><small class="text-info"><i class="fas fa-info-circle"></i> <strong>Aclaración:</strong> La venta a <em>Cuenta Corriente</em> no genera factura al vender (se marca como deuda). Se facturará en el cobro posterior cuando el cliente abone con un medio habilitado a continuación.</small>
                </p>
                <div class="row">
                    <?php foreach ($metodosPagoArcaList as $mArca):
                        $codM = strtolower(trim($mArca['codigo']));
                        $nomM = htmlspecialchars($mArca['nombre']);
                        $esCtaCte = in_array($codM, ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true);
                        
                        if ($metodosPermitidosForm !== null) {
                            $isChecked = in_array($codM, $metodosPermitidosForm, true);
                        } else {
                            if ($esCtaCte) {
                                $isChecked = false;
                            } elseif (in_array($codM, ['efectivo', 'cash', 'efvo'], true)) {
                                $isChecked = !empty($config['facturar_cobros_efectivo']);
                            } else {
                                $isChecked = true;
                            }
                        }
                    ?>
                    <div class="col-md-4 col-sm-6 mb-3">
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="chk_arca_<?=$codM?>" 
                                   name="arca_metodos_facturar[]" value="<?=$codM?>"
                                   <?=$isChecked ? 'checked' : ''?> <?=$esCtaCte ? 'disabled' : ''?>>
                            <label class="custom-control-label" for="chk_arca_<?=$codM?>">
                                <strong><?=$nomM?></strong>
                                <?php if ($esCtaCte) { ?>
                                    <span class="badge badge-secondary ml-1">Deuda (Excluido)</span>
                                <?php } ?>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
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
