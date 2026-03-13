<?php  include('includes.php');

// Obtener lista de snapshots
$historial = consultarNodata("SELECT idPromedioCabecera, fecha, kg_media, precio_kg_media, precio_total_media, porcentaje_total, idUsuario, aplicado_a_cortes FROM promedio_cabecera ORDER BY fecha DESC");
?>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Historial de Promedios</h1>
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
                <h3 class="card-title">Snapshots guardados</h3>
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
                      <th>KG media</th>
                      <th>Precio/KG</th>
                      <th>Precio total media</th>
                      <th>% total</th>
                      <th>Usuario</th>
                      <th>Aplicado</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($historial as $row): ?>
                    <tr>
                      <td><?= (int)$row['idPromedioCabecera'] ?></td>
                      <td><?= htmlspecialchars($row['fecha']) ?></td>
                      <td><?= number_format((float)$row['kg_media'], 2, '.', ',') ?> KG</td>
                      <td>$<?= number_format((float)$row['precio_kg_media'], 2, '.', ',') ?></td>
                      <td>$<?= number_format((float)$row['precio_total_media'], 2, '.', ',') ?></td>
                      <td><?= number_format((float)$row['porcentaje_total'], 2, '.', ',') ?>%</td>
                      <td><?= htmlspecialchars((string)$row['idUsuario']) ?></td>
                      <td>
                        <?php if ((int)$row['aplicado_a_cortes'] === 1): ?>
                          <span class="badge badge-success">Sí</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">No</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-nowrap">
                        <a href="promedio_historial_ver.php?id=<?= (int)$row['idPromedioCabecera'] ?>" class="btn btn-xs btn-info"><i class="fas fa-search"></i></a>
                        <a href="promedio_exportar.php?id=<?= (int)$row['idPromedioCabecera'] ?>" class="btn btn-xs btn-secondary"><i class="fas fa-file-csv"></i></a>
                        <a href="promedio_aplicar.php?id=<?= (int)$row['idPromedioCabecera'] ?>" class="btn btn-xs btn-warning" onclick="return confirm('¿Aplicar estos valores a cortes?');"><i class="fas fa-check"></i></a>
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
