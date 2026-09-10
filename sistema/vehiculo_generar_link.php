<?php include('includes.php');
require_once __DIR__ . '/inc/choferes_reparto.php';

asegurarAsignacionChoferVehiculoSchema();

$idVehiculo = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : 0;

$vehiculoSeleccionado = $idVehiculo > 0 ? obtenerVehiculoConChoferAsignado($idVehiculo) : null;
$choferesDisponibles = obtenerChoferesRepartoAdmin(true);
$idChoferPreseleccionado = intval($vehiculoSeleccionado['idUsuarioChoferAsignado'] ?? 0);

$linkGenerado = null;
$qrUrl = null;
$esLinkExistente = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar'])) {
    $idVehiculo = intval($_POST['idVehiculo']);
    $idUsuarioChofer = intval($_POST['idUsuarioChofer']);

    if ($idUsuarioChofer < 1 && $idVehiculo > 0) {
        $idUsuarioChofer = intval($vehiculoSeleccionado['idUsuarioChoferAsignado'] ?? 0);
    }

    if ($idUsuarioChofer < 1) {
        alertarNew('Error', 'Debe seleccionar un usuario de reparto', 'error');
    } else {
        // Generar token sin vencimiento (fechaExpiracion = NULL)
        try {
            $token = bin2hex(random_bytes(16));
        } catch (Exception $e) {
            $token = bin2hex(openssl_random_pseudo_bytes(16));
        }

        // Guardar en DB permanentemente (sin fechaExpiracion = nunca expira)
        $data = [
            'idUsuarioChofer' => $idUsuarioChofer,
            'idVehiculo' => $idVehiculo,
            'token' => $token,
            'fechaExpiracion' => null,
            'activo' => 1
        ];
        $idToken = insertarOActualizar($data, 'chofer_token');
        if ($idToken) {
            $base = rtrim($config['urlWeb'], '/');
            $linkGenerado = $base . '/sistema/conductor_ventas_mobile.php?token=' . urlencode($token) . '&idVehiculo=' . $idVehiculo;
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($linkGenerado);
            $esLinkExistente = false;
        } else {
            alertarNew('Error', 'No se pudo generar el token', 'error');
        }
    }
}

// Si no se acaba de generar uno por POST y se seleccionó un vehículo, mostrar el link permanente ya existente si lo tiene
if (!$linkGenerado && $idVehiculo > 0) {
    $tokenExistente = consultar(
        ['idVehiculo' => $idVehiculo],
        'SELECT token, idUsuarioChofer FROM chofer_token 
         WHERE idVehiculo = :idVehiculo AND activo = 1 
         ORDER BY fechaCreacion DESC, idToken DESC 
         LIMIT 1'
    );
    if (!empty($tokenExistente)) {
        $tokAct = $tokenExistente[0]['token'];
        $base = rtrim($config['urlWeb'], '/');
        $linkGenerado = $base . '/sistema/conductor_ventas_mobile.php?token=' . urlencode($tokAct) . '&idVehiculo=' . $idVehiculo;
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($linkGenerado);
        $esLinkExistente = true;
        if ($idChoferPreseleccionado <= 0 && !empty($tokenExistente[0]['idUsuarioChofer'])) {
            $idChoferPreseleccionado = intval($tokenExistente[0]['idUsuarioChofer']);
        }
    }
}

// Preparar URL para compartir por WhatsApp
$textoWsp = $linkGenerado ? urlencode("Hola! Acá tenés tu link permanente para la vista de reparto de Frigorífico 5 de Mayo:\n" . $linkGenerado) : '';
$urlWsp = $linkGenerado ? "https://api.whatsapp.com/send?text={$textoWsp}" : '';
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-link text-primary mr-2"></i> Link de Reparto Permanente</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
            <li class="breadcrumb-item active">Link Reparto</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">

      <div class="alert alert-info shadow-sm" style="border-left: 5px solid #17a2b8;">
        <i class="fas fa-infinity mr-1"></i> <strong>Sin vencimiento:</strong> Los links generados para los vehículos y choferes de reparto <strong>nunca expiran</strong>. El chofer puede guardarlo como acceso directo o favorito en el navegador de su teléfono y acceder siempre.
      </div>

      <div class="row">
        <div class="col-12 col-lg-5">
          <div class="card card-primary card-outline shadow-sm">
            <div class="card-header">
              <h3 class="card-title font-weight-bold"><i class="fas fa-cog mr-1"></i> Asignación de Reparto</h3>
            </div>
            <div class="card-body">
              <form method="post">
                <?php if ($idVehiculo > 0) { ?>
                  <input type="hidden" name="idVehiculo" value="<?=$idVehiculo?>">
                  <div class="form-group">
                    <label>Vehículo seleccionado</label>
                    <input type="text" class="form-control font-weight-bold" value="<?=htmlspecialchars($vehiculoSeleccionado['patente'] ?? 'Vehículo #' . $idVehiculo)?> - <?=htmlspecialchars($vehiculoSeleccionado['descripcion'] ?? '')?>" readonly>
                  </div>
                <?php } else { ?>
                  <div class="form-group">
                    <label>Vehículo</label>
                    <select class="form-control" name="idVehiculo" required onchange="if(this.value) window.location.href='vehiculo_generar_link?idVehiculo=' + this.value;">
                      <option value="">-- Seleccione vehículo --</option>
                      <?php $vehiculos = get('vehiculos'); foreach ($vehiculos as $v) { ?>
                        <option value="<?=$v['idVehiculo']?>"><?=htmlspecialchars($v['patente'])?> - <?=htmlspecialchars($v['descripcion'])?></option>
                      <?php } ?>
                    </select>
                  </div>
                <?php } ?>
                <div class="form-group">
                  <label>Chofer asignado al reparto</label>
                  <select class="form-control" name="idUsuarioChofer" required>
                    <option value="">-- Seleccione chofer --</option>
                    <?php foreach ($choferesDisponibles as $c) { ?>
                      <option value="<?=$c['idUsuario']?>" <?=intval($c['idUsuario']) === $idChoferPreseleccionado ? 'selected' : ''?>><?=htmlspecialchars($c['nombre'])?> (<?=htmlspecialchars($c['celular'] ?: 'sin celular')?>)</option>
                    <?php } ?>
                  </select>
                  <?php if ($idVehiculo > 0 && $idChoferPreseleccionado <= 0) { ?>
                    <small class="form-text text-warning mt-1"><i class="fas fa-exclamation-triangle"></i> Este vehículo todavía no tiene chofer predeterminado. Podés asignarlo desde <a href="usuarios?idVehiculo=<?=$idVehiculo?>">Usuarios</a>.</small>
                  <?php } ?>
                </div>

                <div class="p-2 mb-3 bg-light rounded border">
                  <span class="badge badge-success font-weight-bold px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Vigencia: PERMANENTE</span>
                  <div class="small text-muted mt-1">El link no caducará ni requerirá renovación periódica.</div>
                </div>

                <button class="btn btn-primary" type="submit" name="generar" value="1">
                  <i class="fas fa-sync-alt mr-1"></i> <?=$linkGenerado ? 'Generar Nuevo Link (Reemplazar)' : 'Generar Link'?>
                </button>
                <a class="btn btn-secondary" href="vehiculos"><i class="fas fa-arrow-left mr-1"></i> Volver a Vehículos</a>
              </form>
            </div>
          </div>
        </div>

        <?php if ($linkGenerado) { ?>
        <div class="col-12 col-lg-7">
          <div class="card card-success card-outline shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title font-weight-bold">
                <i class="fas fa-check-circle text-success mr-1"></i>
                <?=$esLinkExistente ? 'Link Permanente Actual' : 'Nuevo Link Permanente Generado'?>
              </h3>
              <span class="badge badge-success"><i class="fas fa-infinity mr-1"></i> Sin Expiración</span>
            </div>
            <div class="card-body">
              <label>Enlace permanente de acceso móvil:</label>
              <div class="input-group mb-3">
                <input type="text" class="form-control font-weight-bold bg-white" id="linkConductor" value="<?=$linkGenerado?>" readonly>
                <div class="input-group-append">
                  <button class="btn btn-success" type="button" onclick="copiarLink()"><i class="fas fa-copy mr-1"></i> Copiar</button>
                </div>
              </div>

              <div class="mb-4">
                <a href="<?=$urlWsp?>" target="_blank" class="btn btn-success mr-2 mb-2">
                  <i class="fab fa-whatsapp mr-1"></i> Enviar por WhatsApp
                </a>
                <a href="<?=$linkGenerado?>" target="_blank" class="btn btn-outline-primary mr-2 mb-2">
                  <i class="fas fa-external-link-alt mr-1"></i> Abrir pantalla móvil
                </a>
              </div>

              <div class="text-center p-3 bg-light rounded border">
                <h6 class="font-weight-bold mb-2"><i class="fas fa-qrcode mr-1"></i> Código QR de Acceso</h6>
                <img src="<?=$qrUrl?>" alt="QR acceso chofer" class="img-thumbnail" style="max-width:200px">
                <p class="text-muted small mt-2 mb-0">El chofer puede escanear este QR desde la cámara de su teléfono para abrir el link directamente.</p>
              </div>
            </div>
          </div>
        </div>
        <?php } ?>
      </div>

    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
function copiarLink(){
  const i = document.getElementById('linkConductor');
  if (!i) return;
  i.select();
  i.setSelectionRange(0, 99999);
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(i.value).then(function() {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'success', title: 'Link copiado', timer: 1200, showConfirmButton: false });
      } else {
        alert('Link copiado al portapapeles');
      }
    });
  } else {
    document.execCommand('copy');
    alert('Link copiado al portapapeles');
  }
}
</script>
