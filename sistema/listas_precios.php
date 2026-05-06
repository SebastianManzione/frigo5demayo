<?php
include('includes.php');

// ── POST: crear lista ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'crear') {
        $nombre        = trim($_POST['nombre'] ?? '');
        $descripcion   = trim($_POST['descripcion'] ?? '');
        $porcentaje    = (float)($_POST['porcentajeBase'] ?? 0);

        if ($nombre === '') {
            alertarNew('Error', 'El nombre de la lista es obligatorio', 'error');
        } else {
            $id = crearListaPrecio($nombre, $descripcion, $porcentaje);
            alertarNew('Creada', 'Lista de precios creada correctamente', 'success');
            redireccionarLento('listas_precios');
            exit();
        }
    }

    if ($_POST['accion'] === 'actualizar') {
        $idLista     = intval($_POST['idLista']);
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $porcentaje  = (float)($_POST['porcentajeBase'] ?? 0);
        $activo      = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '') {
            alertarNew('Error', 'El nombre no puede estar vacío', 'error');
        } else {
            actualizarListaPrecio($idLista, $nombre, $descripcion, $porcentaje, $activo);
            alertarNew('Guardado', 'Lista actualizada correctamente', 'success');
            redireccionarLento('listas_precios');
            exit();
        }
    }
}

// ── Cargar datos ───────────────────────────────────────────────────────────
$listas = getListasPrecios();

// Enriquecer: cant. productos con precio explícito en casa lista
foreach ($listas as &$l) {
    $r = consultar(
        [':idLista' => $l['idLista']],
        "SELECT COUNT(*) AS cnt FROM lista_precios_detalle WHERE idLista = :idLista"
    );
    $l['cantProductos'] = (int)($r[0]['cnt'] ?? 0);

    // Clientes asignados
    $r2 = consultar(
        [':idLista' => $l['idLista']],
        "SELECT COUNT(*) AS cnt FROM clientes WHERE idListaPrecio = :idLista"
    );
    $l['cantClientes'] = (int)($r2[0]['cnt'] ?? 0);
}
unset($l);

// Lista a editar
$editando = null;
if (isset($_GET['editar'])) {
    $editando = getListaPrecio((int)$_GET['editar']);
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-tags"></i> Listas de Precios</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Listas de Precios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <div class="row">
        <!-- ── TABLA DE LISTAS ─────────────────────────────────────────── -->
        <div class="col-md-8">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listas registradas</h3>
              <div class="card-tools">
                <a href="listas_precios" class="btn btn-sm btn-default">
                  <i class="fas fa-sync"></i> Actualizar
                </a>
              </div>
            </div>
            <div class="card-body p-0">
              <table class="table table-hover table-striped mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th class="text-center">% Base</th>
                    <th class="text-center">Productos</th>
                    <th class="text-center">Clientes</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (empty($listas)): ?>
                  <tr><td colspan="7" class="text-center text-muted py-3">No hay listas creadas</td></tr>
                <?php else: foreach ($listas as $lista): ?>
                  <tr>
                    <td><?= $lista['idLista'] ?></td>
                    <td>
                      <strong><?= htmlspecialchars($lista['nombre']) ?></strong>
                      <?php if (!empty($lista['descripcion'])): ?>
                        <br><small class="text-muted"><?= htmlspecialchars($lista['descripcion']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <?php if ((float)$lista['porcentajeBase'] != 0): ?>
                        <span class="badge badge-info"><?= number_format($lista['porcentajeBase'], 1) ?>%</span>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <span class="badge badge-secondary"><?= $lista['cantProductos'] ?></span>
                    </td>
                    <td class="text-center">
                      <span class="badge badge-primary"><?= $lista['cantClientes'] ?></span>
                    </td>
                    <td class="text-center">
                      <?php if ($lista['activo']): ?>
                        <span class="badge badge-success">Activa</span>
                      <?php else: ?>
                        <span class="badge badge-secondary">Inactiva</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <a href="lista_precios_detalle?idLista=<?= $lista['idLista'] ?>"
                         class="btn btn-xs btn-primary" title="Ver precios por producto">
                        <i class="fas fa-dollar-sign"></i> Precios
                      </a>
                      <a href="listas_precios?editar=<?= $lista['idLista'] ?>"
                         class="btn btn-xs btn-warning" title="Editar lista">
                        <i class="fas fa-edit"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- ── Nota explicativa ───────────────────────────────────────── -->
          <div class="callout callout-info">
            <h5><i class="fas fa-info-circle"></i> ¿Cómo funciona?</h5>
            <ul class="mb-0">
              <li><strong>% Base:</strong> si se define, el precio de cada producto en la lista es <code>precioMayorista × (1 + %/100)</code> sin necesidad de cargar producto por producto.</li>
              <li><strong>Precio fijo por producto:</strong> desde <em>Precios</em> podés sobrescribir el precio de cualquier producto en la lista.</li>
              <li><strong>Asignar a cliente:</strong> entrá al cliente y seleccioná su lista en el campo "Lista de Precios Mayorista".</li>
            </ul>
          </div>
        </div>

        <!-- ── FORMULARIO CREAR / EDITAR ──────────────────────────────── -->
        <div class="col-md-4">
          <div class="card card-<?= $editando ? 'warning' : 'success' ?> card-outline">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-<?= $editando ? 'edit' : 'plus' ?>"></i>
                <?= $editando ? 'Editar Lista' : 'Nueva Lista' ?>
              </h3>
            </div>
            <form method="post">
              <input type="hidden" name="accion" value="<?= $editando ? 'actualizar' : 'crear' ?>">
              <?php if ($editando): ?>
                <input type="hidden" name="idLista" value="<?= $editando['idLista'] ?>">
              <?php endif; ?>
              <div class="card-body">

                <div class="form-group">
                  <label><i class="fas fa-tag"></i> Nombre <span class="text-danger">*</span></label>
                  <input type="text" name="nombre" class="form-control"
                         placeholder="Ej: Mayorista B, Especial, Distribuidora..."
                         value="<?= htmlspecialchars($editando['nombre'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                  <label><i class="fas fa-align-left"></i> Descripción</label>
                  <textarea name="descripcion" class="form-control" rows="2"
                            placeholder="Descripción interna..."><?= htmlspecialchars($editando['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                  <label>
                    <i class="fas fa-percent"></i> Porcentaje sobre precio mayorista
                    <small class="text-muted">(opcional)</small>
                  </label>
                  <div class="input-group">
                    <input type="number" name="porcentajeBase" class="form-control"
                           step="0.01" min="-99" max="999"
                           value="<?= htmlspecialchars($editando['porcentajeBase'] ?? '0') ?>"
                           placeholder="0">
                    <div class="input-group-append">
                      <span class="input-group-text">%</span>
                    </div>
                  </div>
                  <small class="form-text text-muted">
                    Positivo = recargo, negativo = descuento. 0 = sin ajuste automático.
                  </small>
                </div>

                <?php if ($editando): ?>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="activo" name="activo" value="1"
                           <?= ($editando['activo'] ?? 1) ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="activo">Lista activa</label>
                  </div>
                </div>
                <?php endif; ?>

              </div>
              <div class="card-footer">
                <?php if ($editando): ?>
                  <a href="listas_precios" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                  </a>
                <?php endif; ?>
                <button type="submit" class="btn btn-<?= $editando ? 'warning' : 'success' ?> <?= $editando ? '' : 'btn-block' ?>">
                  <i class="fas fa-save"></i> <?= $editando ? 'Guardar cambios' : 'Crear Lista' ?>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div><!-- /.row -->
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
