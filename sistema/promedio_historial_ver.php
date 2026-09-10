<?php include('includes.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  alertar('ID inválido','error');
  redireccionarLento('promedio_historial');
  exit;
}

$cab = consultar(['id'=>$id], "SELECT pc.*, tp.nombre as tipoNombre, p.nombre as origenNombre 
  FROM promedio_cabecera pc 
  LEFT JOIN tipo_promedio tp ON tp.idTipoPromedio = pc.idTipoPromedio 
  LEFT JOIN productos p ON p.idProducto = pc.idProductoOrigen 
  WHERE pc.idPromedioCabecera = :id");
if (!$cab) {
  alertar('Snapshot no encontrado','error');
  redireccionarLento('promedio_historial');
  exit;
}
$cab = $cab[0];

$det = consultar(['id'=>$id], "SELECT d.idCorte, COALESCE(p.nombre, c.nombre, 'Sin nombre') as corte, d.porcentaje, d.kg_calculado, d.precio_minorista, d.total_minorista, d.precio_mayorista, d.total_mayorista
  FROM promedio_detalle d 
  LEFT JOIN productos p ON p.idProducto = d.idCorte
  LEFT JOIN cortes c ON c.idCorte = d.idCorte 
  WHERE d.idPromedioCabecera = :id ORDER BY d.idPromedioDetalle ASC");
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Desposte / Snapshot #<?= (int)$cab['idPromedioCabecera'] ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="promedio_historial.php">Historial</a></li>
            <li class="breadcrumb-item active">Ver</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title">Resumen de despiece</h3>
              <div>
                <a href="promedio_aplicar.php?id=<?= (int)$cab['idPromedioCabecera'] ?>" class="btn btn-sm btn-warning mr-1" onclick="return confirm('¿Aplicar estos valores a cortes?');"><i class="fas fa-check mr-1"></i>Aplicar a cortes</a>
                <a href="promedio_exportar.php?id=<?= (int)$cab['idPromedioCabecera'] ?>" class="btn btn-sm btn-secondary mr-1"><i class="fas fa-file-csv mr-1"></i>Exportar</a>
                <a href="promedio_historial.php" class="btn btn-sm btn-light">Volver</a>
              </div>
            </div>
            <div class="card-body">
              <div class="row mb-3">
                <div class="col-sm-3"><strong>Fecha:</strong> <?= htmlspecialchars($cab['fecha']) ?></div>
                <div class="col-sm-3"><strong>Tipo:</strong> <span class="badge badge-info"><?= htmlspecialchars($cab['tipoNombre'] ?? 'General') ?></span></div>
                <div class="col-sm-3"><strong>Materia Prima / Origen:</strong> <?= !empty($cab['origenNombre']) ? '<strong>'.htmlspecialchars($cab['origenNombre']).'</strong>' : '<span class="text-muted">No especificado</span>' ?></div>
                <div class="col-sm-3"><strong>KG Origen / Media:</strong> <?= number_format((float)($cab['kg_origen_descontado'] ?? $cab['kg_media']), 3, ',', '.') ?> kg</div>
              </div>
              <div class="row mb-3">
                <div class="col-sm-3"><strong>Precio/KG:</strong> $<?= number_format((float)$cab['precio_kg_media'], 2, ',', '.') ?></div>
                <div class="col-sm-3"><strong>Total Valuado:</strong> $<?= number_format((float)$cab['precio_total_media'], 2, ',', '.') ?></div>
                <div class="col-sm-3"><strong>% total:</strong> <?= number_format((float)$cab['porcentaje_total'], 2, ',', '.') ?>%</div>
                <div class="col-sm-3"><strong>Stock Aplicado:</strong> <?= (int)($cab['stock_aplicado'] ?? 0) === 1 ? '<span class="badge badge-success">Sí</span>' : '<span class="badge badge-secondary">No</span>' ?></div>
              </div>
              <div class="row mb-3">
                <div class="col-12"><strong>Notas:</strong> <?= htmlspecialchars((string)$cab['notas']) ?></div>
              </div>

              <table class="table table-sm table-bordered table-hover" id="tablaDetalle">
                <thead>
                  <tr>
                    <th>ID Corte</th>
                    <th>Nombre</th>
                    <th>%</th>
                    <th>KG</th>
                    <th>Prec. Minorista</th>
                    <th>Total Minorista</th>
                    <th>Prec. Mayorista</th>
                    <th>Total Mayorista</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($det as $r): ?>
                  <tr>
                    <td><?= (int)$r['idCorte'] ?></td>
                    <td><?= htmlspecialchars($r['corte']) ?></td>
                    <td><?= number_format((float)$r['porcentaje'], 2, '.', ',') ?>%</td>
                    <td><?= number_format((float)$r['kg_calculado'], 2, '.', ',') ?> KG</td>
                    <td>$<?= number_format((float)$r['precio_minorista'], 2, '.', ',') ?></td>
                    <td>$<?= number_format((float)$r['total_minorista'], 2, '.', ',') ?></td>
                    <td>$<?= number_format((float)$r['precio_mayorista'], 2, '.', ',') ?></td>
                    <td>$<?= number_format((float)$r['total_mayorista'], 2, '.', ',') ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>

<script>
$(function(){
  $('#tablaDetalle').DataTable({
    stateSave:true,
    pageLength: 50,
    order: [[0,'asc']]
  });
});
</script>
