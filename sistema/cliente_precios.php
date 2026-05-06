<?php
include('includes.php');

if (!isset($_GET['idCliente'])) {
    alertarNew('Error', 'Debe indicar un cliente', 'error');
    redireccionarLento('clientes');
    exit();
}

$idCliente = (int)$_GET['idCliente'];
$cliRows = consultar([':id' => $idCliente], "SELECT * FROM clientes WHERE idCliente = :id LIMIT 1");
if (empty($cliRows)) {
    alertarNew('Error', 'Cliente no encontrado', 'error');
    redireccionarLento('clientes');
    exit();
}
$cliente = $cliRows[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_masivo') {
    $precios = $_POST['precios'] ?? [];
    foreach ($precios as $idProducto => $datos) {
        $precio = trim($datos['precio'] ?? '');
        $descuento = (float)($datos['descuento'] ?? 0);
        $notas = trim($datos['notas'] ?? '');

        if ($precio === '' && $descuento == 0 && $notas === '') {
            consultar(
                [':idCliente' => $idCliente, ':idProducto' => (int)$idProducto],
                "DELETE FROM producto_precio_cliente WHERE idCliente = :idCliente AND idProducto = :idProducto"
            );
            continue;
        }

        setPrecioCliente((int)$idProducto, $idCliente, $precio === '' ? null : $precio, $descuento, $notas);
    }

    alertarNew('Guardado', 'Precios específicos del cliente actualizados', 'success');
    redireccionarLento('cliente_precios?idCliente=' . $idCliente);
    exit();
}

$productos = consultar(
    [':idCliente' => $idCliente],
    "SELECT p.idProducto, p.nombre, p.precio AS precioMinorista, p.precioMayorista,
            ppc.idPrecioCliente, ppc.precio AS precioCliente, ppc.descuentoPct, ppc.notas
     FROM productos p
     LEFT JOIN producto_precio_cliente ppc
       ON ppc.idProducto = p.idProducto AND ppc.idCliente = :idCliente
     WHERE p.activo = 1
     ORDER BY p.nombre"
);

$total = count($productos);
$custom = count(array_filter($productos, function ($p) {
    return $p['idPrecioCliente'] !== null;
}));
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-user-tag"></i> Precios por Cliente</h1>
          <small class="text-muted">Cliente: <strong><?= htmlspecialchars($cliente['nombre']) ?></strong> (ID <?= $idCliente ?>)</small>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
            <li class="breadcrumb-item"><a href="cliente?idCliente=<?= $idCliente ?>">Detalle</a></li>
            <li class="breadcrumb-item active">Precios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row mb-3">
        <div class="col-sm-4">
          <div class="small-box bg-primary"><div class="inner"><h3><?= $total ?></h3><p>Productos activos</p></div><div class="icon"><i class="fas fa-box"></i></div></div>
        </div>
        <div class="col-sm-4">
          <div class="small-box bg-success"><div class="inner"><h3><?= $custom ?></h3><p>Con precio específico</p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div>
        </div>
        <div class="col-sm-4">
          <div class="small-box bg-secondary"><div class="inner"><h3><?= $total - $custom ?></h3><p>Usan lista o mayorista</p></div><div class="icon"><i class="fas fa-layer-group"></i></div></div>
        </div>
      </div>

      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Precios específicos por producto</h3>
          <div class="card-tools">
            <input type="text" id="buscarProducto" class="form-control form-control-sm" placeholder="Buscar producto..." style="width:220px; display:inline-block;">
          </div>
        </div>
        <form method="post">
          <input type="hidden" name="accion" value="guardar_masivo">
          <div class="card-body table-responsive p-0">
            <table class="table table-hover table-sm mb-0" id="tablaPreciosCliente">
              <thead class="thead-light">
                <tr>
                  <th>Producto</th>
                  <th class="text-center">Minorista</th>
                  <th class="text-center">Mayorista base</th>
                  <th class="text-center">Precio cliente</th>
                  <th class="text-center">Desc. %</th>
                  <th>Notas</th>
                  <th class="text-center">Final</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($productos as $p):
                    $base = ($p['precioCliente'] !== null) ? (float)$p['precioCliente'] : (float)$p['precioMayorista'];
                    $desc = (float)($p['descuentoPct'] ?? 0);
                    $final = $base * (1 - $desc/100);
                ?>
                <tr data-name="<?= strtolower(htmlspecialchars($p['nombre'])) ?>">
                  <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                  <td class="text-center text-muted">$<?= number_format((float)$p['precioMinorista'], 2) ?></td>
                  <td class="text-center">$<?= number_format((float)$p['precioMayorista'], 2) ?></td>
                  <td class="text-center">
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm text-center inp-precio"
                      name="precios[<?= $p['idProducto'] ?>][precio]"
                      value="<?= $p['precioCliente'] !== null ? number_format((float)$p['precioCliente'], 2, '.', '') : '' ?>"
                      data-mayorista="<?= (float)$p['precioMayorista'] ?>"
                      data-id="<?= $p['idProducto'] ?>"
                      style="max-width:120px; margin:0 auto;">
                  </td>
                  <td class="text-center">
                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-center inp-desc"
                      name="precios[<?= $p['idProducto'] ?>][descuento]"
                      value="<?= $desc > 0 ? number_format($desc, 2, '.', '') : '' ?>"
                      data-id="<?= $p['idProducto'] ?>"
                      style="max-width:85px; margin:0 auto;">
                  </td>
                  <td>
                    <input type="text" class="form-control form-control-sm"
                      name="precios[<?= $p['idProducto'] ?>][notas]"
                      value="<?= htmlspecialchars((string)($p['notas'] ?? '')) ?>"
                      placeholder="Opcional">
                  </td>
                  <td class="text-center"><span class="badge badge-light border" id="final-<?= $p['idProducto'] ?>">$<?= number_format($final, 2) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer text-right">
            <a href="cliente?idCliente=<?= $idCliente ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar precios del cliente</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
<script>
$('#buscarProducto').on('input', function () {
  const q = ($(this).val() || '').toLowerCase();
  $('#tablaPreciosCliente tbody tr').each(function () {
    const ok = ($(this).data('name') || '').includes(q);
    $(this).toggle(ok);
  });
});

function recalcularFila($tr) {
  const p = parseFloat($tr.find('.inp-precio').val());
  const pm = parseFloat($tr.find('.inp-precio').data('mayorista')) || 0;
  const d = parseFloat($tr.find('.inp-desc').val()) || 0;
  const base = isNaN(p) ? pm : p;
  const fin = base * (1 - d/100);
  const id = $tr.find('.inp-precio').data('id');
  $('#final-' + id).text('$' + fin.toFixed(2));
}

$(document).on('input', '.inp-precio, .inp-desc', function () {
  recalcularFila($(this).closest('tr'));
});
</script>
