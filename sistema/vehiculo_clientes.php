<?php include('includes.php');

$idVehiculo = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : (isset($_POST['idVehiculo']) ? intval($_POST['idVehiculo']) : 0);

if ($idVehiculo < 1 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selVehiculo'])) {
    $idVehiculo = intval($_POST['idVehiculo']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar']) && $idVehiculo > 0) {
    // reset asignaciones
    consultarNodata("DELETE FROM vehiculo_cliente WHERE idVehiculo = " . $idVehiculo);
    if (!empty($_POST['clientes']) && is_array($_POST['clientes'])) {
        foreach ($_POST['clientes'] as $idCliente) {
            $idCliente = intval($idCliente);
            if ($idCliente > 0) {
                insertarOActualizar(['idVehiculo'=>$idVehiculo,'idCliente'=>$idCliente], 'vehiculo_cliente');
            }
        }
    }
    alertarNew('OK','Asignaciones guardadas','success');
    redireccionarLento('vehiculo_clientes.php?idVehiculo='.$idVehiculo);
    exit;
}

$vehiculo = get('vehiculos', $idVehiculo, 'idVehiculo');
$vehiculo = $vehiculo ? $vehiculo[0] : ['patente'=>'','descripcion'=>''];

$clientes = get('clientes');
$asignadosRows = consultar(['idVehiculo'=>$idVehiculo], 'SELECT idCliente FROM vehiculo_cliente WHERE idVehiculo = :idVehiculo');
$asignados = [];
foreach ($asignadosRows as $row) { $asignados[(int)$row['idCliente']] = true; }
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-user-friends"></i> Clientes del Vehículo</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
            <li class="breadcrumb-item active">Clientes</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">
      <?php if ($idVehiculo < 1) { ?>
        <div class="row">
          <div class="col-12 col-md-8">
            <div class="card card-primary card-outline">
              <div class="card-header"><h3 class="card-title">Seleccionar Vehículo</h3></div>
              <div class="card-body">
                <form method="post">
                  <div class="form-group">
                    <label>Vehículo</label>
                    <select class="form-control" name="idVehiculo" required>
                      <option value="">-- Seleccione --</option>
                      <?php $vehiculos = get('vehiculos'); foreach ($vehiculos as $v) { ?>
                        <option value="<?=$v['idVehiculo']?>"><?=htmlspecialchars($v['patente'])?> - <?=htmlspecialchars($v['descripcion'])?></option>
                      <?php } ?>
                    </select>
                  </div>
                  <button class="btn btn-primary" name="selVehiculo" value="1"><i class="fas fa-check"></i> Continuar</button>
                  <a class="btn btn-secondary" href="vehiculos"><i class="fas fa-arrow-left"></i> Volver</a>
                </form>
              </div>
            </div>
          </div>
        </div>
      <?php } else { ?>
      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Vehículo: <?=htmlspecialchars($vehiculo['patente'])?> - <?=htmlspecialchars($vehiculo['descripcion'])?></h3></div>
            <div class="card-body">
              <form method="post">
                <input type="hidden" name="idVehiculo" value="<?=$idVehiculo?>">
                <div class="mb-3">
                  <input class="form-control" id="buscador" placeholder="Buscar cliente por nombre, dirección o teléfono..." />
                </div>
                <div class="table-responsive" style="max-height:60vh; overflow:auto;">
                  <table class="table table-sm table-hover" id="tablaClientes">
                    <thead class="thead-light">
                      <tr>
                        <th style="width:40px"></th>
                        <th>Nombre</th>
                        <th>Dirección</th>
                        <th>Teléfono</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($clientes as $c) { $checked = isset($asignados[(int)$c['idCliente']]); ?>
                        <tr>
                          <td><input type="checkbox" name="clientes[]" value="<?=$c['idCliente']?>" <?=$checked?'checked':''?>></td>
                          <td><?=htmlspecialchars($c['nombre'])?></td>
                          <td><?=htmlspecialchars($c['direccion'])?></td>
                          <td><?=htmlspecialchars($c['telefono'])?></td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <div class="mt-3">
                  <a class="btn btn-secondary" href="vehiculos"><i class="fas fa-arrow-left"></i> Volver</a>
                  <button class="btn btn-primary" name="guardar" value="1"><i class="fas fa-save"></i> Guardar</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <?php } // fin else idVehiculo ?>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
var buscador = document.getElementById('buscador');
if (buscador){
  var filas = document.querySelectorAll('#tablaClientes tbody tr');
  buscador.addEventListener('input', function(){
    var q = this.value.toLowerCase();
    filas.forEach(function(tr){
      var t = tr.innerText.toLowerCase();
      tr.style.display = t.indexOf(q) !== -1 ? '' : 'none';
    });
  });
}
</script>
