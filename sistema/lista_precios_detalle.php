<?php
include('includes.php');

// ── Validar lista ──────────────────────────────────────────────────────────
if (!isset($_GET['idLista'])) {
    alertarNew('Error', 'Debe indicar una lista de precios', 'error');
    redireccionarLento('listas_precios');
    exit();
}
$idLista = intval($_GET['idLista']);
$lista   = getListaPrecio($idLista);
if (!$lista) {
    alertarNew('Error', 'Lista no encontrada', 'error');
    redireccionarLento('listas_precios');
    exit();
}

// ── POST: guardar precio de un producto ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_precio') {
        $idProducto  = intval($_POST['idProducto']);
        $precio      = trim($_POST['precio'] ?? '');
        $descuentoPct = (float)($_POST['descuentoPct'] ?? 0);

        setPrecioProductoEnLista($idLista, $idProducto, $precio === '' ? null : $precio, $descuentoPct);
        echo json_encode(['ok' => true]);
        exit();
    }

    if ($accion === 'eliminar_precio') {
        $idProducto = intval($_POST['idProducto']);
        eliminarPrecioProductoEnLista($idLista, $idProducto);
        echo json_encode(['ok' => true]);
        exit();
    }

    if ($accion === 'guardar_masivo') {
        // Guarda todos los precios enviados en bulk por el formulario
        $precios = $_POST['precios'] ?? [];
        foreach ($precios as $idProd => $datos) {
            $precio      = trim($datos['precio'] ?? '');
            $descuentoPct = (float)($datos['descuento'] ?? 0);
            setPrecioProductoEnLista($idLista, (int)$idProd, $precio === '' ? null : $precio, $descuentoPct);
        }
        alertarNew('Guardado', 'Precios actualizados correctamente', 'success');
        redireccionarLento('lista_precios_detalle?idLista=' . $idLista);
        exit();
    }
}

// ── Cargar productos con precios de la lista ───────────────────────────────
$productos = getDetalleLista($idLista);
$total    = count($productos);
$conPrecio = count(array_filter($productos, fn($p) => $p['precioEspecial'] !== null));
?>

<style>
  .precio-row td { vertical-align: middle; }
  .precio-input { max-width: 120px; }
  .desc-input   { max-width: 80px; }
  .precio-calculado { font-size: 12px; color: #6c757d; }
  .has-precio td.nombre-col { font-weight: 600; }
  .table-filter { max-width: 300px; }
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">
            <i class="fas fa-dollar-sign"></i>
            Precios: <strong><?= htmlspecialchars($lista['nombre']) ?></strong>
          </h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="listas_precios">Listas de Precios</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($lista['nombre']) ?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- Stats -->
      <div class="row mb-3">
        <div class="col-sm-4">
          <div class="small-box bg-primary">
            <div class="inner"><h3><?= $total ?></h3><p>Productos activos</p></div>
            <div class="icon"><i class="fas fa-box"></i></div>
          </div>
        </div>
        <div class="col-sm-4">
          <div class="small-box bg-success">
            <div class="inner"><h3><?= $conPrecio ?></h3><p>Con precio específico</p></div>
            <div class="icon"><i class="fas fa-tag"></i></div>
          </div>
        </div>
        <div class="col-sm-4">
          <div class="small-box bg-secondary">
            <div class="inner">
              <h3><?= $total - $conPrecio ?></h3>
              <p>
                <?php if ((float)$lista['porcentajeBase'] != 0): ?>
                  Usan % base (<?= number_format($lista['porcentajeBase'], 1) ?>%)
                <?php else: ?>
                  Usan precio mayorista
                <?php endif; ?>
              </p>
            </div>
            <div class="icon"><i class="fas fa-percent"></i></div>
          </div>
        </div>
      </div>

      <?php if ((float)$lista['porcentajeBase'] != 0): ?>
      <div class="callout callout-info">
        <i class="fas fa-info-circle"></i>
        Esta lista aplica automáticamente un <strong><?= number_format($lista['porcentajeBase'], 1) ?>%</strong>
        sobre el precio mayorista de cada producto que no tenga precio fijo asignado.
      </div>
      <?php endif; ?>

      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Precios por Producto</h3>
          <div class="card-tools d-flex align-items-center">
            <input type="text" id="buscarProducto" class="form-control form-control-sm table-filter mr-2"
                   placeholder="Buscar producto...">
            <button onclick="guardarTodo()" class="btn btn-sm btn-success">
              <i class="fas fa-save"></i> Guardar Todo
            </button>
            <a href="listas_precios" class="btn btn-sm btn-secondary ml-1">
              <i class="fas fa-arrow-left"></i> Volver
            </a>
          </div>
        </div>
        <div class="card-body p-0">
          <form id="formMasivo" method="post">
            <input type="hidden" name="accion" value="guardar_masivo">
            <table class="table table-hover table-sm mb-0" id="tablaPrecio">
              <thead class="thead-light">
                <tr>
                  <th>Producto</th>
                  <th class="text-center">Precio Minorista</th>
                  <th class="text-center">Precio Mayorista</th>
                  <th class="text-center">Precio en Lista</th>
                  <th class="text-center">Descuento %</th>
                  <th class="text-center">Precio Final</th>
                  <th class="text-center">Acción</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($productos as $p):
                $pMay   = (float)($p['precioMayorista'] ?? 0);
                $pLista = $p['precioEspecial'] !== null ? (float)$p['precioEspecial'] : null;
                $desc   = (float)($p['descuentoPct'] ?? 0);
              ?>
              <tr class="precio-row <?= $pLista !== null ? 'has-precio' : '' ?>"
                  data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>">
                <td class="nombre-col">
                  <?= htmlspecialchars($p['nombre']) ?>
                  <?php if ($pLista !== null): ?>
                    <i class="fas fa-check-circle text-success ml-1" title="Precio personalizado activo"></i>
                  <?php endif; ?>
                </td>
                <td class="text-center text-muted">
                  $<?= number_format((float)($p['precioMinorista'] ?? 0), 2) ?>
                </td>
                <td class="text-center">
                  $<?= number_format($pMay, 2) ?>
                </td>
                <td class="text-center">
                  <input type="number" step="0.01" min="0"
                         name="precios[<?= $p['idProducto'] ?>][precio]"
                         class="form-control form-control-sm precio-input precio-lista-inp text-center"
                         placeholder="—"
                         value="<?= $pLista !== null ? number_format($pLista, 2, '.', '') : '' ?>"
                         data-mayorista="<?= $pMay ?>"
                         data-idproducto="<?= $p['idProducto'] ?>">
                </td>
                <td class="text-center">
                  <input type="number" step="0.01" min="0" max="100"
                         name="precios[<?= $p['idProducto'] ?>][descuento]"
                         class="form-control form-control-sm desc-input desc-inp text-center"
                         value="<?= $desc > 0 ? number_format($desc, 2, '.', '') : '' ?>"
                         placeholder="0">
                </td>
                <td class="text-center">
                  <span class="precio-calculado badge badge-light border"
                        id="final-<?= $p['idProducto'] ?>">
                    <?php
                      $base  = $pLista ?? $pMay;
                      $final = $base * (1 - $desc / 100);
                      echo '$' . number_format($final, 2);
                    ?>
                  </span>
                </td>
                <td class="text-center">
                  <?php if ($pLista !== null): ?>
                  <button type="button" class="btn btn-xs btn-outline-danger btn-borrar"
                          data-idproducto="<?= $p['idProducto'] ?>"
                          data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                          title="Quitar precio fijo (vuelve a usar mayorista)">
                    <i class="fas fa-times"></i>
                  </button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </form>
        </div>
        <div class="card-footer text-right">
          <button onclick="guardarTodo()" class="btn btn-success">
            <i class="fas fa-save"></i> Guardar Todos los Precios
          </button>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
const idLista = <?= $idLista ?>;

// Filtro rápido por nombre
document.getElementById('buscarProducto').addEventListener('input', function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#tablaPrecio tbody tr').forEach(tr => {
    tr.style.display = tr.dataset.nombre.includes(q) ? '' : 'none';
  });
});

// Recalcular precio final en tiempo real
document.querySelectorAll('.precio-lista-inp, .desc-inp').forEach(inp => {
  inp.addEventListener('input', function () {
    const row    = this.closest('tr');
    const pInp   = row.querySelector('.precio-lista-inp');
    const dInp   = row.querySelector('.desc-inp');
    const idProd = pInp.dataset.idproducto;
    const pMay   = parseFloat(pInp.dataset.mayorista) || 0;
    const pLista = parseFloat(pInp.value) || pMay;
    const desc   = parseFloat(dInp.value) || 0;
    const final  = pLista * (1 - desc / 100);
    const El     = document.getElementById('final-' + idProd);
    if (El) El.textContent = '$' + final.toFixed(2);
  });
});

// Guardar todo con el formulario clásico
function guardarTodo() {
  document.getElementById('formMasivo').submit();
}

// Borrar precio específico de un producto
document.querySelectorAll('.btn-borrar').forEach(btn => {
  btn.addEventListener('click', function () {
    const idProducto = this.dataset.idproducto;
    const nombre     = this.dataset.nombre;
    if (!confirm('¿Quitar el precio fijo de "' + nombre + '"? El producto volverá a usar el precio mayorista.')) return;

    fetch('lista_precios_detalle?idLista=' + idLista, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'accion=eliminar_precio&idProducto=' + idProducto
    })
    .then(r => r.json())
    .then(data => {
      if (data.ok) location.reload();
    });
  });
});
</script>
