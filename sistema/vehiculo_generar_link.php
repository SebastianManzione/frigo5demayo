<?php include('includes.php');
require_once __DIR__ . '/inc/choferes_reparto.php';

asegurarAsignacionChoferVehiculoSchema();

$idVehiculo = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : 0;

$vehiculoSeleccionado = $idVehiculo > 0 ? obtenerVehiculoConChoferAsignado($idVehiculo) : null;
$choferesDisponibles = obtenerChoferesRepartoAdmin(true);
$idChoferPreseleccionado = intval($vehiculoSeleccionado['idUsuarioChoferAsignado'] ?? 0);

$linkGenerado = null; $qrUrl = null; $tokenRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar'])) {
    $idVehiculo = intval($_POST['idVehiculo']);
    $idUsuarioChofer = intval($_POST['idUsuarioChofer']);
    $horas = max(1, intval($_POST['horas']));

  if ($idUsuarioChofer < 1 && $idVehiculo > 0) {
    $idUsuarioChofer = intval($vehiculoSeleccionado['idUsuarioChoferAsignado'] ?? 0);
  }

  if ($idUsuarioChofer < 1) {
    alertarNew('Error','Debe seleccionar un usuario de reparto','error');
    } else {
        // Generar token
        try { $token = bin2hex(random_bytes(16)); } catch (Exception $e) { $token = bin2hex(openssl_random_pseudo_bytes(16)); }
        $expira = date('Y-m-d H:i:s', time() + ($horas * 3600));

        // Guardar en DB
        $data = [
            'idUsuarioChofer' => $idUsuarioChofer,
            'idVehiculo' => $idVehiculo,
            'token' => $token,
            'fechaExpiracion' => $expira,
            'activo' => 1
        ];
        $idToken = insertarOActualizar($data, 'chofer_token');
        if ($idToken) {
            $base = rtrim($config['urlWeb'], '/');
            $linkGenerado = $base . '/sistema/conductor_ventas_mobile.php?token=' . urlencode($token) . '&idVehiculo=' . $idVehiculo;
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($linkGenerado);
        } else{
            alertarNew('Error','No se pudo generar el token','error');
        }
    }
}

?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
  <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-link"></i> Generar Link Reparto</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
            <li class="breadcrumb-item active">Generar Link</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Parámetros</h3></div>
            <div class="card-body">
              <form method="post">
                <?php if ($idVehiculo > 0) { ?>
                  <input type="hidden" name="idVehiculo" value="<?=$idVehiculo?>">
                <?php } else { ?>
                  <div class="form-group">
                    <label>Vehículo</label>
                    <select class="form-control" name="idVehiculo" required>
                      <option value="">-- Seleccione vehículo --</option>
                      <?php $vehiculos = get('vehiculos'); foreach ($vehiculos as $v) { ?>
                        <option value="<?=$v['idVehiculo']?>"><?=htmlspecialchars($v['patente'])?> - <?=htmlspecialchars($v['descripcion'])?></option>
                      <?php } ?>
                    </select>
                  </div>
                <?php } ?>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Chofer de reparto</label>
                    <select class="form-control" name="idUsuarioChofer" required>
                      <option value="">-- Seleccione --</option>
                      <?php foreach ($choferesDisponibles as $c) { ?>
                        <option value="<?=$c['idUsuario']?>" <?=intval($c['idUsuario']) === $idChoferPreseleccionado ? 'selected' : ''?>><?=htmlspecialchars($c['nombre'])?> (<?=htmlspecialchars($c['celular'] ?: 'sin celular')?>)</option>
                      <?php } ?>
                    </select>
                    <?php if ($idVehiculo > 0 && $idChoferPreseleccionado <= 0) { ?>
                      <small class="form-text text-warning">Este vehículo todavía no tiene chofer asignado. Podés asignarlo desde <a href="usuarios?idVehiculo=<?=$idVehiculo?>">Usuarios</a>.</small>
                    <?php } ?>
                  </div>
                  <div class="form-group col-md-3">
                    <label>Vigencia (horas)</label>
                    <input type="number" min="1" max="168" class="form-control" name="horas" value="24">
                  </div>
                </div>
                <button class="btn btn-primary" type="submit" name="generar" value="1"><i class="fas fa-magic"></i> Generar</button>
                <a class="btn btn-secondary" href="vehiculos"><i class="fas fa-arrow-left"></i> Volver</a>
              </form>
            </div>
          </div>
        </div>
      </div>

      <?php if ($linkGenerado) { ?>
      <div class="row">
        <div class="col-12 col-md-6">
          <div class="card card-success card-outline">
            <div class="card-header"><h3 class="card-title">Link generado</h3></div>
            <div class="card-body">
              <div class="input-group mb-3">
                <input type="text" class="form-control" id="linkConductor" value="<?=$linkGenerado?>" readonly>
                <div class="input-group-append">
                  <button class="btn btn-success" type="button" onclick="copiarLink()"><i class="fas fa-copy"></i> Copiar</button>
                </div>
              </div>
              <p class="text-muted">Compartí este link por WhatsApp con el chofer para abrir la vista móvil de reparto.</p>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6">
          <div class="card card-success card-outline">
            <div class="card-header"><h3 class="card-title">QR</h3></div>
            <div class="card-body text-center">
              <img src="<?=$qrUrl?>" alt="QR acceso chofer" class="img-fluid" style="max-width:220px">
              <p class="mt-2 text-muted">El chofer puede escanear el QR para abrir el link.</p>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>

    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
function copiarLink(){
  const i = document.getElementById('linkConductor');
  i.select(); i.setSelectionRange(0, 99999);
  document.execCommand('copy');
}
</script>
