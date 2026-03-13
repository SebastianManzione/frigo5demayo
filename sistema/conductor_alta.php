<?php include('includes.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre'])) {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $celular = trim($_POST['celular']);
    $rolConductor = 5; // rol para conductor
    $clave = bin2hex(random_bytes(4));

    if ($nombre === '' || $celular === '') {
        alertarNew('Error','Nombre y celular son obligatorios','error');
    } else {
        $data = [
            'nombre' => $nombre,
            'email' => $email,
            'clave' => password_hash($clave, PASSWORD_BCRYPT),
            'rol' => $rolConductor,
            'codigoRecuperacion' => '',
            'activo' => 1,
            'idCondicionIva' => 0,
            'mayorista' => 0,
            'txtCondicionIva1' => '',
            'txtCondicionIva2' => '',
            'nombre_contacto' => $nombre,
            'celular' => $celular,
            'idTipoNegocio' => 0
        ];
        $idUsuario = insertarOActualizar($data, 'usuario');
        if ($idUsuario) {
            alertarNew('Chofer creado','Se creó el chofer. Clave temporal: '.$clave,'success');
            redireccionarLento('vehiculos');
            exit;
        } else {
            alertarNew('Error','No se pudo crear el chofer','error');
        }
    }
}
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
  <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-user"></i> Alta de Chofer</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
            <li class="breadcrumb-item active">Alta Chofer</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12 col-md-8">
          <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Datos del Chofer</h3></div>
            <form method="post">
              <div class="card-body">
                <div class="form-group">
                  <label>Nombre</label>
                  <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="form-group">
                  <label>Celular</label>
                  <input type="text" name="celular" class="form-control" required>
                </div>
                <div class="form-group">
                  <label>Email (opcional)</label>
                  <input type="email" name="email" class="form-control">
                </div>
                <div class="alert alert-info mb-0"><i class="fas fa-info-circle"></i> Se generará una clave temporal automática. Podés cambiarla luego si querés permitir login tradicional.</div>
              </div>
              <div class="card-footer">
                <a class="btn btn-secondary" href="vehiculos"><i class="fas fa-arrow-left"></i> Volver</a>
                <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
