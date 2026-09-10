<?php
include('includes.php');

if ((int)($_SESSION['login']['rol'] ?? 0) !== 22) {
    alertar('Acceso restringido: solo administradores', 'error');
    redireccionarLento('index');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodosSeleccionados = $_POST['arca_metodos_facturar'] ?? [];
    if (!is_array($metodosSeleccionados)) {
        $metodosSeleccionados = [];
    }
    $metodosClean = array_values(array_filter(array_map('trim', $metodosSeleccionados)));

    $data = [
        'afip_cuit' => $_POST['afip_cuit'] ?? null,
        'afip_production' => isset($_POST['afip_production']) ? 1 : 0,
        'afip_pto_vta' => $_POST['afip_pto_vta'] ?? null,
        'afip_razon_social' => $_POST['afip_razon_social'] ?? null,
        'afip_inicio_actividades' => $_POST['afip_inicio_actividades'] ?? null,
        'afip_condicion_iva' => $_POST['afip_condicion_iva'] ?? 'Responsable Inscripto',
        'afip_ingresos_brutos' => $_POST['afip_ingresos_brutos'] ?? null,
        'facturar_cobros_efectivo' => in_array('efectivo', array_map('strtolower', $metodosClean), true) ? 1 : (isset($_POST['facturar_cobros_efectivo']) ? 1 : 0),
        'arca_metodos_facturar_json' => json_encode($metodosClean, JSON_UNESCAPED_UNICODE)
    ];
    insertarOActualizar($data, 'config', 'idConfig', 1);
    alertar('Configuración ARCA guardada', 'success');
    redireccionarLento('config_arca');
    exit();
}

$config = getConfig();
if (!is_array($config) || $config === []) {
    $config = [];
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-invoice-dollar"></i> Configuración ARCA</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="facturas_arca">ARCA</a></li>
                        <li class="breadcrumb-item active">Configuración</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Pestañas de navegación ARCA -->
            <div class="row mb-3 no-print">
                <div class="col-12">
                    <ul class="nav nav-pills">
                        <li class="nav-item">
                            <a class="nav-link" href="facturas_arca">
                                <i class="fas fa-file-invoice mr-1"></i> Facturas ARCA
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="iva_ventas">
                                <i class="fas fa-book mr-1"></i> IVA Ventas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" href="config_arca">
                                <i class="fas fa-sliders-h mr-1"></i> Configuración ARCA
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <form method="post">
                <div class="card card-primary card-outline">
                    <div class="card-body">
                        <?php include __DIR__ . '/inc/config_afip_form.php'; ?>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Guardar configuración ARCA
                        </button>
                        <a href="facturas_arca" class="btn btn-outline-secondary">
                            <i class="fas fa-file-invoice"></i> Ver facturas
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
<?php include('inc/footer.php'); ?>
