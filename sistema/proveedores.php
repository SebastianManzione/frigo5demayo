<?php include('includes.php');

// Estadísticas
$totalProveedores = consultar([], 'SELECT COUNT(*) as total FROM proveedores')[0]['total'] ?? 0;
$totalActivos     = consultar([], 'SELECT COUNT(*) as total FROM proveedores WHERE activo = 1')[0]['total'] ?? 0;

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-truck"></i> Gestión de Proveedores</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Proveedores</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <section class="content">
      <div class="container-fluid">

        <!-- Estadísticas -->
        <div class="row mb-3">
          <div class="col-lg-4 col-6">
            <div class="small-box bg-olive">
              <div class="inner">
                <h3><?= $totalProveedores ?></h3>
                <p>Total Proveedores</p>
              </div>
              <div class="icon"><i class="fas fa-truck"></i></div>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?= $totalActivos ?></h3>
                <p>Activos</p>
              </div>
              <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-secondary">
              <div class="inner">
                <h3 style="color:white;"><?= $totalProveedores - $totalActivos ?></h3>
                <p style="color:white;">Inactivos</p>
              </div>
              <div class="icon"><i class="fas fa-ban"></i></div>
            </div>
          </div>
        </div>

        <!-- Tabla -->
        <div class="row">
          <div class="col-12">
            <div class="card card-olive card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list"></i> Listado de Proveedores</h3>
                <div class="card-tools">
                  <a class="btn btn-success btn-sm" href="proveedor_alta">
                    <i class="fas fa-plus"></i> Nuevo Proveedor
                  </a>
                </div>
              </div>
              <div class="card-body">
                <table id="tablaProveedores" class="table table-sm table-bordered table-hover table-striped">
                  <thead class="thead-dark">
                    <tr>
                      <th><i class="fas fa-hashtag"></i> ID</th>
                      <th><i class="fas fa-building"></i> Nombre / Razón Social</th>
                      <th><i class="fas fa-user"></i> Contacto</th>
                      <th><i class="fas fa-phone"></i> Teléfono</th>
                      <th><i class="fas fa-envelope"></i> Email</th>
                      <th><i class="fas fa-id-card"></i> CUIT</th>
                      <th><i class="fas fa-tag"></i> Estado</th>
                      <th><i class="fas fa-balance-scale"></i> Saldo Cta Cte</th>
                      <th><i class="fas fa-cogs"></i> Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $datos = get('proveedores');
                    foreach ($datos as $value):
                      $id = $value['idProveedor'];
                      $badge = ($value['activo'] == 1)
                        ? '<span class="badge badge-success">Activo</span>'
                        : '<span class="badge badge-secondary">Inactivo</span>';
                      $saldoProv = (float)($value['saldoCtaCte'] ?? 0);
                      if ($value['ctaCte'] != 1) {
                        $saldoProvHtml  = '<span class="text-muted">—</span>';
                        $saldoProvOrder = 0;
                      } elseif ($saldoProv > 0) {
                        $saldoProvHtml  = '<span class="text-danger font-weight-bold">$' . number_format($saldoProv, 2, ',', '.') . '</span>';
                        $saldoProvOrder = $saldoProv;
                      } elseif ($saldoProv < 0) {
                        $saldoProvHtml  = '<span class="text-success font-weight-bold">$' . number_format(abs($saldoProv), 2, ',', '.') . '</span>';
                        $saldoProvOrder = $saldoProv;
                      } else {
                        $saldoProvHtml  = '<span class="text-muted">$0</span>';
                        $saldoProvOrder = 0;
                      }
                    ?>
                    <tr>
                      <td data-order="<?= $id ?>"><small class="text-muted">#<?= $id ?></small></td>
                      <td><strong><?= htmlspecialchars($value['nombre']) ?></strong></td>
                      <td><?= htmlspecialchars($value['contacto'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['telefono'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['email'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['cuit'] ?? '-') ?></td>
                      <td><?= $badge ?></td>
                      <td data-order="<?= $saldoProvOrder ?>"><?= $saldoProvHtml ?></td>
                      <td>
                        <a class="btn btn-info btn-sm" href="proveedor?idProveedor=<?= $id ?>" title="Ver / Editar">
                          <i class="fas fa-eye"></i>
                        </a>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /.container-fluid -->
    </section>
  </div>

<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function () {
  $('#tablaProveedores').DataTable({
    stateSave: true,
    pageLength: 25,
    order: [[0, 'asc']],
    language: { url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json' },
    columnDefs: [{ orderable: false, targets: 8 }],
    dom: 'Bfrtip',
    buttons: [
      {
        extend: 'excel',
        text: '<i class="fas fa-file-excel"></i> Excel',
        className: 'btn btn-success btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      },
      {
        extend: 'pdf',
        text: '<i class="fas fa-file-pdf"></i> PDF',
        className: 'btn btn-danger btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      },
      {
        extend: 'print',
        text: '<i class="fas fa-print"></i> Imprimir',
        className: 'btn btn-info btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      }
    ]
  });
});
</script>
