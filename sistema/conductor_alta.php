<?php include('includes.php');
require_once __DIR__ . '/inc/choferes_reparto.php';

asegurarAsignacionChoferVehiculoSchema();
$vehiculos = obtenerVehiculosConChoferAsignado();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre'])) {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $celular = trim($_POST['celular']);
  $idVehiculo = intval($_POST['idVehiculo'] ?? 0);
    $rolConductor = 6; // rol para reparto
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
        require __DIR__ . '/clases/conexion.php';
        try {
          $pdo->beginTransaction();
          $idUsuario = insertarOActualizar($data, 'usuario');
          if (!$idUsuario) {
            throw new Exception('No se pudo crear el chofer');
          }

          if ($idVehiculo > 0) {
            $stmt = $pdo->prepare('UPDATE vehiculos SET idUsuarioChoferAsignado = NULL WHERE idUsuarioChoferAsignado = :idUsuario OR idVehiculo = :idVehiculo');
            $stmt->execute(['idUsuario' => $idUsuario, 'idVehiculo' => $idVehiculo]);

            $stmt = $pdo->prepare('UPDATE vehiculos SET idUsuarioChoferAsignado = :idUsuario WHERE idVehiculo = :idVehiculo');
            $stmt->execute(['idUsuario' => $idUsuario, 'idVehiculo' => $idVehiculo]);
          }

          $pdo->commit();
          alertarNew('Chofer creado','Se creó el chofer. Clave temporal: '.$clave,'success');
          redireccionarLento('choferes');
          exit;
        } catch (Throwable $e) {
          if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
          }
          alertarNew('Error','No se pudo crear el chofer: ' . $e->getMessage(),'error');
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
                <div class="form-group">
                  <label>Vehículo asignado</label>
                  <select name="idVehiculo" class="form-control">
                    <option value="0">Sin asignar</option>
                    <?php foreach ($vehiculos as $vehiculo) {
                      $ocupado = intval($vehiculo['idUsuarioChoferAsignado'] ?? 0) > 0;
                    ?>
                      <option value="<?=$vehiculo['idVehiculo']?>" <?=$ocupado ? 'disabled' : ''?>><?=htmlspecialchars($vehiculo['patente'])?><?=!empty($vehiculo['descripcion']) ? ' · ' . htmlspecialchars($vehiculo['descripcion']) : ''?><?=$ocupado ? ' (ya asignado)' : ''?></option>
                    <?php } ?>
                  </select>
                </div>
                <div class="alert alert-info mb-0"><i class="fas fa-info-circle"></i> Se generará una clave temporal automática. Podés cambiarla luego si querés permitir login tradicional.</div>
              </div>
              <div class="card-footer">
                <a class="btn btn-secondary" href="choferes"><i class="fas fa-arrow-left"></i> Volver</a>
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
