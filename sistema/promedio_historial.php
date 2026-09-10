<?php  include('includes.php');

// Obtener lista de snapshots con tipo y producto origen
$historial = consultarNodata("SELECT pc.*, tp.nombre as tipoNombre, p.nombre as origenNombre 
  FROM promedio_cabecera pc 
  LEFT JOIN tipo_promedio tp ON tp.idTipoPromedio = pc.idTipoPromedio 
  LEFT JOIN productos p ON p.idProducto = pc.idProductoOrigen 
  ORDER BY pc.fecha DESC");
?>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Historial de Promedios y Despostes</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Historial Promedios</li>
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
                <h3 class="card-title">Snapshots y despostes registrados</h3>
                <div>
                  <a href="promedio.php" class="btn btn-sm btn-primary"><i class="fas fa-sliders-h mr-1"></i>Ir a Promedios</a>
                </div>
              </div>
              <div class="card-body">
                <table class="table table-sm table-bordered table-hover" id="tablaHistorial">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Fecha</th>
                      <th>Tipo</th>
                      <th>Origen / Materia Prima</th>
                      <th>KG Origen / Media</th>
                      <th>Precio/KG</th>
                      <th>% total</th>
                      <th>Stock Aplicado</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($historial as $row): ?>
                    <tr>
                      <td><?= (int)$row['idPromedioCabecera'] ?></td>
                      <td><?= htmlspecialchars($row['fecha']) ?></td>
                      <td><span class="badge badge-info"><?= htmlspecialchars($row['tipoNombre'] ?? 'General') ?></span></td>
                      <td>
                        <?php if (!empty($row['origenNombre'])): ?>
                          <strong><?= htmlspecialchars($row['origenNombre']) ?></strong>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?= number_format((float)($row['kg_origen_descontado'] ?? $row['kg_media']), 3, ',', '.') ?> kg
                      </td>
                      <td>$<?= number_format((float)$row['precio_kg_media'], 2, ',', '.') ?></td>
                      <td><?= number_format((float)$row['porcentaje_total'], 2, ',', '.') ?>%</td>
                      <td>
                        <?php if ((int)($row['stock_aplicado'] ?? 0) === 1): ?>
                          <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Ingresado</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Snapshot</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-nowrap">
                        <a href="promedio_historial_ver.php?id=<?= (int)$row['idPromedioCabecera'] ?>" class="btn btn-xs btn-info" title="Ver detalle"><i class="fas fa-search"></i></a>
                        <a href="promedio_exportar.php?id=<?= (int)$row['idPromedioCabecera'] ?>" class="btn btn-xs btn-secondary" title="Exportar"><i class="fas fa-file-csv"></i></a>
                      </td>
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
<?php  include('inc/footer.php'); ?>

<script>
$(function(){
  $('#tablaHistorial').DataTable({
    stateSave: true,
    pageLength: 25,
    order: [[1,'desc']]
  });
});
</script>
