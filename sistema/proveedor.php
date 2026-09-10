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
                <a href="ctaCte_proveedor?idProveedor=<?= $idProveedor ?>" class="btn btn-warning btn-block" style="margin-top:8px;">
                  <i class="fas fa-file-invoice-dollar"></i> Cuenta Corriente
                  <?php
                  // Mostrar saldo si la columna existe
                  try {
                      $chkSaldo = $pdo->query("SHOW COLUMNS FROM proveedores LIKE 'saldoCtaCte'")->fetchColumn();
                      if ($chkSaldo) {
                          $saldoRaw = (float)($prov['saldoCtaCte'] ?? 0);
                          if ($saldoRaw < -0.01) {
                              echo '<br><small class="text-danger">Le debemos ' . fmtSaldoProveedorPantalla($saldoRaw) . '</small>';
                          } elseif ($saldoRaw > 0.01) {
                              echo '<br><small class="text-success">Nos deben ' . fmtSaldoProveedorPantalla($saldoRaw) . '</small>';
                          }
                      }
                  } catch (Exception $e) {}
                  ?>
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

        <!-- ── PRECIOS DE COSTO POR PRODUCTO ──────────────────────────────── -->
<div class="content-wrapper" style="min-height:unset;">
  <section class="content">
    <div class="container-fluid">
      <div class="row mt-2">
        <div class="col-md-12">
          <div class="card card-olive card-outline">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-coins"></i> Precios de Costo — Productos de este Proveedor
              </h3>
              <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                  <i class="fas fa-minus"></i>
                </button>
              </div>
            </div>
            <div class="card-body">

              <?php $preciosProv = getPreciosProductoProveedor($idProveedor); ?>

              <?php if (!empty($preciosProv)): ?>
              <table class="table table-hover table-sm mb-3">
                <thead class="thead-light">
                  <tr>
                    <th>Producto</th>
                    <th class="text-center">Costo $</th>
                    <th class="text-center">Costo USD</th>
                    <th class="text-center">Precio Mayorista</th>
                    <th>Notas</th>
                    <th class="text-center">Última mod.</th>
                    <th class="text-center">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach ($preciosProv as $pp): ?>
                  <tr id="fila-costo-<?= $pp['idPrecioProveedor'] ?>">
                    <td><strong><?= htmlspecialchars($pp['nombreProducto']) ?></strong></td>
                    <td class="text-center">$<?= number_format((float)$pp['precio'], 2) ?></td>
                    <td class="text-center">
                      <?= $pp['precioUsd'] !== null ? 'USD ' . number_format((float)$pp['precioUsd'], 2) : '<span class="text-muted">—</span>' ?>
                    </td>
                    <td class="text-center text-muted">
                      $<?= number_format((float)($pp['precioMayorista'] ?? 0), 2) ?>
                    </td>
                    <td><?= htmlspecialchars($pp['notas'] ?? '') ?></td>
                    <td class="text-center text-muted" style="font-size:12px;">
                      <?= !empty($pp['fechaModificacion']) ? date('d/m/Y', strtotime($pp['fechaModificacion'])) : '—' ?>
                    </td>
                    <td class="text-center">
                      <button class="btn btn-xs btn-warning btn-editar-costo"
                              data-id="<?= $pp['idPrecioProveedor'] ?>"
                              data-idproducto="<?= $pp['idProducto'] ?>"
                              data-nombre="<?= htmlspecialchars($pp['nombreProducto']) ?>"
                              data-precio="<?= $pp['precio'] ?>"
                              data-preciousd="<?= $pp['precioUsd'] ?? '' ?>"
                              data-notas="<?= htmlspecialchars($pp['notas'] ?? '') ?>">
                        <i class="fas fa-edit"></i>
                      </button>
                      <button class="btn btn-xs btn-danger btn-borrar-costo"
                              data-id="<?= $pp['idPrecioProveedor'] ?>">
                        <i class="fas fa-trash"></i>
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
              <?php else: ?>
              <div class="alert alert-light border mb-3">
                <i class="fas fa-info-circle"></i> No hay precios de costo cargados para este proveedor. Usá el formulario de abajo para agregar.
              </div>
              <?php endif; ?>

              <!-- Formulario agregar / editar costo -->
              <div class="card card-light card-outline">
                <div class="card-header py-2">
                  <h3 class="card-title" id="tituloCostoForm">
                    <i class="fas fa-plus"></i> Agregar precio de costo
                  </h3>
                </div>
                <div class="card-body">
                  <form id="formCosto">
                    <input type="hidden" id="costo_idPrecioProveedor" value="">
                    <div class="form-row">
                      <div class="form-group col-md-4">
                        <label><i class="fas fa-box"></i> Producto <span class="text-danger">*</span></label>
                        <select id="costo_idProducto" class="form-control" required>
                          <option value="">— Seleccionar —</option>
                          <?php
                          $todosProductos = consultarNodata(
                              "SELECT idProducto, nombre FROM productos WHERE activo=1 ORDER BY nombre"
                          );
                          foreach ($todosProductos as $tp):
                          ?>
                          <option value="<?= $tp['idProducto'] ?>"><?= htmlspecialchars($tp['nombre']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group col-md-2">
                        <label><i class="fas fa-dollar-sign"></i> Costo $ <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" id="costo_precio"
                               class="form-control" placeholder="0.00" required>
                      </div>
                      <div class="form-group col-md-2">
                        <label><i class="fas fa-dollar-sign"></i> Costo USD</label>
                        <input type="number" step="0.01" min="0" id="costo_precioUsd"
                               class="form-control" placeholder="—">
                      </div>
                      <div class="form-group col-md-4">
                        <label><i class="fas fa-sticky-note"></i> Notas</label>
                        <input type="text" id="costo_notas" class="form-control"
                               placeholder="Observaciones opcionales">
                      </div>
                    </div>
                    <button type="button" id="btnGuardarCosto" class="btn btn-success">
                      <i class="fas fa-save"></i> Guardar Costo
                    </button>
                    <button type="button" id="btnCancelarCosto" class="btn btn-secondary d-none">
                      <i class="fas fa-times"></i> Cancelar edición
                    </button>
                  </form>
                </div>
              </div>

            </div><!-- card-body -->
          </div><!-- card -->
        </div>
      </div>
    </div>
  </section>
</div>

<script>
const idProveedor = <?= $idProveedor ?>;

document.getElementById('btnGuardarCosto').addEventListener('click', function () {
  const idProd = document.getElementById('costo_idProducto').value;
  const precio = document.getElementById('costo_precio').value;
  if (!idProd || !precio) { alert('Seleccioná un producto e ingresá el costo.'); return; }

  const body = new URLSearchParams({
    accion:            'guardar_costo',
    idProveedor:       idProveedor,
    idPrecioProveedor: document.getElementById('costo_idPrecioProveedor').value,
    idProducto:        idProd,
    precio:            precio,
    precioUsd:         document.getElementById('costo_precioUsd').value,
    notas:             document.getElementById('costo_notas').value
  });

  fetch('ajax_precios_proveedor.php', { method: 'POST', body })
    .then(async r => {
      const text = await r.text();
      try { return JSON.parse(text); }
      catch (e) { throw new Error(text || 'Respuesta inválida del servidor'); }
    })
    .then(data => {
      if (data.ok) { location.reload(); }
      else { alert('Error: ' + (data.msg || 'No se pudo guardar')); }
    })
    .catch(err => {
      alert('Error al guardar costo: ' + (err.message || 'sin detalle'));
    });
});

document.querySelectorAll('.btn-editar-costo').forEach(btn => {
  btn.addEventListener('click', function () {
    document.getElementById('costo_idPrecioProveedor').value = this.dataset.id;
    document.getElementById('costo_idProducto').value        = this.dataset.idproducto;
    document.getElementById('costo_precio').value            = this.dataset.precio;
    document.getElementById('costo_precioUsd').value         = this.dataset.preciousd;
    document.getElementById('costo_notas').value             = this.dataset.notas;
    document.getElementById('tituloCostoForm').innerHTML     =
      '<i class="fas fa-edit"></i> Editando: ' + this.dataset.nombre;
    document.getElementById('btnCancelarCosto').classList.remove('d-none');
    document.getElementById('formCosto').scrollIntoView({ behavior: 'smooth' });
  });
});

document.getElementById('btnCancelarCosto').addEventListener('click', function () {
  document.getElementById('formCosto').reset();
  document.getElementById('costo_idPrecioProveedor').value = '';
  document.getElementById('tituloCostoForm').innerHTML = '<i class="fas fa-plus"></i> Agregar precio de costo';
  this.classList.add('d-none');
});

document.querySelectorAll('.btn-borrar-costo').forEach(btn => {
  btn.addEventListener('click', function () {
    if (!confirm('¿Eliminar este precio de costo?')) return;
    const id = this.dataset.id;
    fetch('ajax_precios_proveedor.php', {
      method: 'POST',
      body: new URLSearchParams({ accion: 'borrar_costo', idPrecioProveedor: id })
    })
    .then(async r => {
      const text = await r.text();
      try { return JSON.parse(text); }
      catch (e) { throw new Error(text || 'Respuesta inválida del servidor'); }
    })
    .then(data => {
      if (data.ok) { const f = document.getElementById('fila-costo-' + id); if (f) f.remove(); }
      else { alert('Error: ' + (data.msg || 'No se pudo borrar')); }
    })
    .catch(err => {
      alert('Error al borrar costo: ' + (err.message || 'sin detalle'));
    });
  });
});
</script>

<?php include('inc/footer.php'); ?>
