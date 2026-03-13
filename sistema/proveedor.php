<?php include('includes.php');

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idProveedor'])) {
    try {
        $idProveedor = intval($_POST['idProveedor']);
        $activo = isset($_POST['activo']) ? 1 : 0;

        $data = [
            'nombre'       => trim($_POST['nombre']),
            'contacto'     => trim($_POST['contacto'] ?? ''),
            'telefono'     => trim($_POST['telefono'] ?? ''),
            'email'        => trim($_POST['email'] ?? ''),
            'direccion'    => trim($_POST['direccion'] ?? ''),
            'cuit'         => trim($_POST['cuit'] ?? ''),
            'condicionIva' => trim($_POST['condicionIva'] ?? ''),
            'notas'        => trim($_POST['notas'] ?? ''),
            'activo'       => $activo,
        ];

        $resul = insertarOActualizar($data, 'proveedores', 'idProveedor', $idProveedor);
        if ($resul) {
            alertarNew("Actualización Correcta", "Proveedor actualizado correctamente", "success");
            redireccionarLento('proveedor?idProveedor=' . $idProveedor);
            exit();
        } else {
            alertarNew("Error", "No se pudo actualizar el proveedor", "error");
        }
    } catch (Exception $e) {
        alertarNew("Error", "Error al actualizar: " . $e->getMessage(), "error");
    }
}

// Cargar datos
if (!isset($_GET['idProveedor'])) {
    alertarNew('Error', 'Debe especificar un proveedor', 'danger');
    redireccionarLento('proveedores');
    exit();
}

$idProveedor = intval($_GET['idProveedor']);
try {
    $dato = get('proveedores', $idProveedor, 'idProveedor');
    if (!$dato || !is_array($dato) || count($dato) != 1) {
        alertarNew('Error', 'Proveedor no encontrado', 'danger');
        redireccionarLento('proveedores');
        exit();
    }
    $prov = $dato[0];
} catch (Exception $e) {
    alertarNew('Error', 'Error al cargar proveedor: ' . $e->getMessage(), 'danger');
    redireccionarLento('proveedores');
    exit();
}
?>

<style>
  .prov-header {
    background: linear-gradient(135deg, #3d9970 0%, #1e6042 100%);
    color: white;
    padding: 20px;
    border-radius: 4px 4px 0 0;
  }
  .prov-header h3 { margin: 0; font-size: 24px; }
  .prov-header .prov-info { margin-top: 5px; opacity: .9; font-size: 14px; }
  .form-group label { font-weight: 600; color: #555; }
</style>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-truck"></i> Detalle de Proveedor</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="proveedores">Proveedores</a></li>
              <li class="breadcrumb-item active">Detalle</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-12">
            <div class="box">
              <div class="prov-header">
                <h3><i class="fas fa-truck"></i> <?= htmlspecialchars($prov['nombre']) ?></h3>
                <div class="prov-info">
                  <?php if (!empty($prov['telefono'])): ?>
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($prov['telefono']) ?> &nbsp;|&nbsp;
                  <?php endif; ?>
                  <?php if (!empty($prov['email'])): ?>
                    <i class="fas fa-envelope"></i> <?= htmlspecialchars($prov['email']) ?> &nbsp;|&nbsp;
                  <?php endif; ?>
                  <?php if (!empty($prov['cuit'])): ?>
                    <i class="fas fa-id-card"></i> CUIT: <?= htmlspecialchars($prov['cuit']) ?>
                  <?php endif; ?>
                  &nbsp;&nbsp;
                  <?php if ($prov['activo']): ?>
                    <span class="badge" style="background:#00c0ef;"><i class="fas fa-check"></i> Activo</span>
                  <?php else: ?>
                    <span class="badge badge-secondary"><i class="fas fa-ban"></i> Inactivo</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Formulario edición -->
          <div class="col-md-8">
            <div class="box box-success">
              <div class="box-header with-border">
                <h3 class="box-title"><i class="fas fa-edit"></i> Información del Proveedor</h3>
              </div>
              <form method="post" id="formu1">
                <input type="hidden" name="idProveedor" value="<?= $idProveedor ?>">
                <div class="box-body">

                  <div class="form-group">
                    <label><i class="fas fa-building"></i> Nombre / Razón Social</label>
                    <input type="text" class="form-control" name="nombre"
                           value="<?= htmlspecialchars($prov['nombre']) ?>" required>
                  </div>

                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-user"></i> Contacto</label>
                      <input type="text" class="form-control" name="contacto"
                             value="<?= htmlspecialchars($prov['contacto'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-phone"></i> Teléfono</label>
                      <input type="text" class="form-control" name="telefono"
                             value="<?= htmlspecialchars($prov['telefono'] ?? '') ?>">
                    </div>
                  </div>

                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-envelope"></i> Email</label>
                      <input type="email" class="form-control" name="email"
                             value="<?= htmlspecialchars($prov['email'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-6">
                      <label><i class="fas fa-id-card"></i> CUIT</label>
                      <input type="text" class="form-control" name="cuit"
                             value="<?= htmlspecialchars($prov['cuit'] ?? '') ?>">
                    </div>
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Dirección</label>
                    <input type="text" class="form-control" name="direccion"
                           value="<?= htmlspecialchars($prov['direccion'] ?? '') ?>">
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-file-invoice"></i> Condición IVA</label>
                    <select name="condicionIva" class="form-control">
                      <option value="">— Seleccionar —</option>
                      <?php
                      $opcionesIva = ['Responsable Inscripto', 'Monotributo', 'Exento', 'Consumidor Final'];
                      foreach ($opcionesIva as $op):
                        $sel = ($prov['condicionIva'] ?? '') === $op ? 'selected' : '';
                      ?>
                        <option value="<?= $op ?>" <?= $sel ?>><?= $op ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Notas</label>
                    <textarea class="form-control" name="notas" rows="3"><?= htmlspecialchars($prov['notas'] ?? '') ?></textarea>
                  </div>

                  <div class="form-group">
                    <div class="checkbox">
                      <label>
                        <input type="checkbox" name="activo" value="1" <?= $prov['activo'] ? 'checked' : '' ?>>
                        <strong>Proveedor Activo</strong>
                      </label>
                    </div>
                  </div>

                </div>
                <div class="box-footer">
                  <a href="proveedores" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                  </a>
                  <button type="submit" class="btn btn-success pull-right">
                    <i class="fas fa-save"></i> Guardar Cambios
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Panel lateral info -->
          <div class="col-md-4">
            <div class="box box-olive">
              <div class="box-header with-border">
                <h3 class="box-title"><i class="fas fa-info-circle"></i> Información</h3>
              </div>
              <div class="box-body">
                <a href="proveedores" class="btn btn-default btn-block">
                  <i class="fas fa-truck"></i> Todos los Proveedores
                </a>
                <a href="proveedor_alta" class="btn btn-success btn-block" style="margin-top:8px;">
                  <i class="fas fa-plus"></i> Nuevo Proveedor
                </a>
                <hr>
                <p><strong><i class="fas fa-calendar"></i> Fecha de Alta:</strong><br>
                  <?= !empty($prov['fechaAlta']) ? date('d/m/Y', strtotime($prov['fechaAlta'])) : 'No registrada' ?>
                </p>
                <?php if (!empty($prov['condicionIva'])): ?>
                <p><strong><i class="fas fa-file-invoice"></i> Condición IVA:</strong><br>
                  <?= htmlspecialchars($prov['condicionIva']) ?>
                </p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /.container-fluid -->
    </section>
  </div>

<?php include('inc/footer.php'); ?>
