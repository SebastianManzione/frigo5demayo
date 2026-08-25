<?php
include('includes.php');

if ((int)($_SESSION['login']['rol'] ?? 0) !== 22) {
    alertar('Acceso restringido: solo administradores', 'error');
    redireccionarLento('index');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'afip_cuit' => $_POST['afip_cuit'] ?? null,
        'afip_production' => isset($_POST['afip_production']) ? 1 : 0,
        'afip_pto_vta' => $_POST['afip_pto_vta'] ?? null,
        'afip_razon_social' => $_POST['afip_razon_social'] ?? null,
        'afip_inicio_actividades' => $_POST['afip_inicio_actividades'] ?? null,
        'afip_condicion_iva' => $_POST['afip_condicion_iva'] ?? 'Responsable Inscripto',
        'afip_ingresos_brutos' => $_POST['afip_ingresos_brutos'] ?? null,
        'facturar_cobros_efectivo' => isset($_POST['facturar_cobros_efectivo']) ? 1 : 0,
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
