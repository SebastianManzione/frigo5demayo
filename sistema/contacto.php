<?php include('includes.php'); 

// Procesar acción de marcar como leído/no leído
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['idContacto'])) {
    $idContacto = intval($_POST['idContacto']);
    if ($_POST['action'] === 'marcar_leido') {
        marcarContactoComoLeido($idContacto);
        alertar("Mensaje marcado como leído", "success");
    } elseif ($_POST['action'] === 'marcar_no_leido') {
        marcarContactoComoNoLeido($idContacto);
        alertar("Mensaje marcado como no leído", "success");
    }
    redireccionarLento2('contacto');
    exit;
}

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=getIcono('contacto')?> Mensajes de Contacto</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
              <li class="breadcrumb-item active">Contacto</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-envelope-open-text"></i> Mensajes Recibidos</h3>
                <div class="card-tools">
                  <span class="badge badge-info"><?=count(getContactos())?> mensajes</span>
                </div>
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="tablaContactos" class="table table-bordered table-hover table-striped">
                  <thead>
                    <tr>
                      <th style="width:5%;">#</th>
                      <th style="width:8%;">Estado</th>
                      <th style="width:18%;">Nombre</th>
                      <th style="width:18%;">Email</th>
                      <th style="width:11%;">Teléfono</th>
                      <th style="width:28%;">Mensaje</th>
                      <th style="width:7%;">Fecha</th>
                      <th style="width:5%;">Acción</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $contactos = getContactos();
                    foreach ($contactos as $key => $value) {
                      $idContacto = $value['idContacto'] ?? ($key + 1);
                      $nombre = htmlspecialchars($value['nombre'] ?? '');
                      $email = htmlspecialchars($value['email'] ?? '');
                      $telefono = htmlspecialchars($value['telefono'] ?? 'N/A');
                      $mensaje = htmlspecialchars($value['mensaje'] ?? '');
                      $fecha = isset($value['fecha']) ? date('d/m/Y', strtotime($value['fecha'])) : 'N/A';
                      $leido = isset($value['leido']) && $value['leido'] == 1;
                      
                      // Truncar mensaje largo para vista de tabla
                      $mensajeCorto = strlen($mensaje) > 70 ? substr($mensaje, 0, 70) . '...' : $mensaje;
                      
                      // Estilo de fila según estado
                      $rowClass = $leido ? '' : 'font-weight-bold';
                    ?>
                    <tr class="<?=$rowClass?>">
                      <td class="text-center"><strong><?=$idContacto?></strong></td>
                      <td class="text-center">
                        <?php if ($leido): ?>
                          <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i> Leído
                          </span>
                        <?php else: ?>
                          <span class="badge badge-warning">
                            <i class="fas fa-envelope"></i> Nuevo
                          </span>
                        <?php endif; ?>
                      </td>
                      <td><?=$nombre?></td>
                      <td>
                        <a href="mailto:<?=$email?>" class="text-primary">
                          <i class="fas fa-envelope"></i> <?=$email?>
                        </a>
                      </td>
                      <td>
                        <?php if ($telefono !== 'N/A'): ?>
                          <a href="tel:<?=$telefono?>" class="text-success">
                            <i class="fas fa-phone"></i> <?=$telefono?>
                          </a>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span data-toggle="tooltip" title="<?=$mensaje?>">
                          <?=$mensajeCorto?>
                        </span>
                      </td>
                      <td class="text-center">
                        <small class="text-muted"><?=$fecha?></small>
                      </td>
                      <td class="text-center">
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="idContacto" value="<?=$idContacto?>">
                          <?php if ($leido): ?>
                            <input type="hidden" name="action" value="marcar_no_leido">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Marcar como no leído">
                              <i class="fas fa-eye-slash"></i>
                            </button>
                          <?php else: ?>
                            <input type="hidden" name="action" value="marcar_leido">
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Marcar como leído">
                              <i class="fas fa-eye"></i>
                            </button>
                          <?php endif; ?>
                        </form>
                      </td>
                    </tr>
                    <?php } ?>
                  </tbody>
                  <tfoot>
                    <tr>
                      <th>#</th>
                      <th>Estado</th>
                      <th>Nombre</th>
                      <th>Email</th>
                      <th>Teléfono</th>
                      <th>Mensaje</th>
                      <th>Fecha</th>
                      <th>Acción</th>
                    </tr>
                  </tfoot>
                </table>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col -->
        </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

  <script>
    $(function () {
      // Inicializar DataTable con búsqueda, ordenamiento y exportación
      $("#tablaContactos").DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "pageLength": 25,
        "order": [[0, "desc"]], // Ordenar por ID descendente (más recientes primero)
        "language": {
          "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        "buttons": [
          {
            extend: 'copy',
            text: '<i class="fas fa-copy"></i> Copiar',
            className: 'btn btn-sm btn-secondary'
          },
          {
            extend: 'csv',
            text: '<i class="fas fa-file-csv"></i> CSV',
            className: 'btn btn-sm btn-info'
          },
          {
            extend: 'excel',
            text: '<i class="fas fa-file-excel"></i> Excel',
            className: 'btn btn-sm btn-success'
          },
          {
            extend: 'print',
            text: '<i class="fas fa-print"></i> Imprimir',
            className: 'btn btn-sm btn-primary'
          }
        ]
      }).buttons().container().appendTo('#tablaContactos_wrapper .col-md-6:eq(0)');

      // Habilitar tooltips
      $('[data-toggle="tooltip"]').tooltip();
    });
  </script>

 <?php include('inc/footer.php'); ?>
