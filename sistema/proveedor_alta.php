<?php include('includes.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre'])) {
    $data = [
        'nombre'       => trim($_POST['nombre']),
        'contacto'     => trim($_POST['contacto'] ?? ''),
        'telefono'     => trim($_POST['telefono'] ?? ''),
        'email'        => trim($_POST['email'] ?? ''),
        'direccion'    => trim($_POST['direccion'] ?? ''),
        'cuit'         => trim($_POST['cuit'] ?? ''),
        'condicionIva' => trim($_POST['condicionIva'] ?? ''),
        'notas'        => trim($_POST['notas'] ?? ''),
        'activo'       => 1,
    ];

    $idProveedor = insertarOActualizar($data, 'proveedores');
    if ($idProveedor) {
        alertar("Proveedor guardado correctamente", "success");
        redireccionarLento('proveedor?idProveedor=' . $idProveedor);
        exit();
    }
}
?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-plus"></i> Nuevo Proveedor</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="proveedores">Proveedores</a></li>
              <li class="breadcrumb-item active">Nuevo</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-md-8">
            <div class="card card-olive">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-truck"></i> Datos del Proveedor</h3>
              </div>
              <form method="post" id="formu1">
                <div class="card-body">

                  <div class="form-group">
                    <label><i class="fas fa-building"></i> Nombre / Razón Social <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nombre" placeholder="Ej: Frigorifico el Sur S.A." required>
                  </div>

                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-user"></i> Contacto</label>
                      <input type="text" class="form-control" name="contacto" placeholder="Nombre del contacto">
                    </div>
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-phone"></i> Teléfono</label>
                      <input type="text" class="form-control" name="telefono" placeholder="Ej: 011 4444-5555">
                    </div>
                  </div>

                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-envelope"></i> Email</label>
                      <input type="email" class="form-control" name="email" placeholder="proveedor@ejemplo.com">
                    </div>
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-id-card"></i> CUIT</label>
                      <input type="text" class="form-control" name="cuit" placeholder="27-12345678-9">
                    </div>
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Dirección</label>
                    <input type="text" class="form-control" name="direccion" placeholder="Calle, número, localidad">
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-file-invoice"></i> Condición IVA</label>
                    <select name="condicionIva" class="form-control">
                      <option value="">— Seleccionar —</option>
                      <option value="Responsable Inscripto">Responsable Inscripto</option>
                      <option value="Monotributo">Monotributo</option>
                      <option value="Exento">Exento</option>
                      <option value="Consumidor Final">Consumidor Final</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Notas</label>
                    <textarea class="form-control" name="notas" rows="3" placeholder="Observaciones, condiciones comerciales, etc."></textarea>
                  </div>

                </div>
                <div class="card-footer">
                  <a class="btn btn-secondary" href="proveedores"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a>
                  <button type="submit" class="btn btn-olive float-right"><i class="fas fa-save"></i> Guardar Proveedor</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

<?php include('inc/footer.php'); ?>
