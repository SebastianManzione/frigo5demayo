<?php include('includes.php');

function asegurarColumnaActivoClientePdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'activo'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER fechaAlta");
  }

  $verificada = true;
}

asegurarColumnaActivoClientePdo();

function asegurarColumnaTipoCtaCteClientePdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'tipoCtaCte'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN tipoCtaCte VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER ctaCte");
  }

  $verificada = true;
}

asegurarColumnaTipoCtaCteClientePdo();

require_once __DIR__ . '/clases/cliente_ops.php';

// Desactivar / reactivar desde el listado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'toggle_activo') {
    $idCliente = intval($_POST['idCliente'] ?? 0);
    $activo = isset($_POST['activo']) ? (intval($_POST['activo']) ? 1 : 0) : 0;
    if ($idCliente > 0) {
        $resul = insertarOActualizar(['activo' => $activo], 'clientes', 'idCliente', $idCliente);
        if ($resul) {
            alertarNew(
                $activo ? 'Cliente reactivado' : 'Cliente desactivado',
                $activo
                    ? 'El cliente volvió a estar disponible para ventas y búsquedas.'
                    : 'El cliente ya no aparecerá en caja ni en búsquedas. El historial se conserva.',
                'success'
            );
        } else {
            alertarNew('Error', 'No se pudo cambiar el estado del cliente', 'error');
        }
    }
    redireccionarLento('clientes');
    exit();
}

// Eliminación definitiva desde el listado (duplicados sin historial)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_definitivo') {
    $idCliente = intval($_POST['idCliente'] ?? 0);
    try {
        eliminarClienteDefinitivo($idCliente);
        alertarNew('Cliente eliminado', "El cliente #{$idCliente} se eliminó definitivamente.", 'success');
    } catch (Exception $e) {
        alertarNew('No se pudo eliminar', $e->getMessage(), 'error');
    }
    redireccionarLento('clientes');
    exit();
}

// Obtener estadísticas de clientes
$totalClientes = consultar([], 'SELECT COUNT(*) as total FROM clientes')[0]['total'] ?? 0;
$clientesActivos = consultar([], 'SELECT COUNT(*) as total FROM clientes WHERE COALESCE(activo, 1) = 1')[0]['total'] ?? 0;
$clientesCtaCte = consultar([], 'SELECT COUNT(*) as total FROM clientes WHERE ctaCte = 1 AND COALESCE(activo, 1) = 1')[0]['total'] ?? 0;

// IDs con historial / saldo (no se pueden borrar definitivamente)
$idsConHistorial = [];
try {
    require __DIR__ . '/clases/conexion.php';
    $sqlBloqueo = "
      SELECT idCliente FROM clientes WHERE ABS(COALESCE(saldoCtaCte,0)) > 0.009 OR idCliente = 1
      UNION SELECT idCliente FROM ctacte
      UNION SELECT idCliente FROM cobros_clientes
      UNION SELECT idCliente FROM ventas
      UNION SELECT idCliente FROM pedidos_preparacion
    ";
    try {
        $stTbl = $pdo->query("SHOW TABLES LIKE 'balmanz_ventas'");
        if ($stTbl && $stTbl->rowCount() > 0) {
            $sqlBloqueo .= " UNION SELECT id_cliente AS idCliente FROM balmanz_ventas WHERE id_cliente IS NOT NULL";
        }
    } catch (Throwable $e) {}
    try {
        $stTbl = $pdo->query("SHOW TABLES LIKE 'ventas_chofer'");
        if ($stTbl && $stTbl->rowCount() > 0) {
            $sqlBloqueo .= " UNION SELECT id_cliente AS idCliente FROM ventas_chofer WHERE id_cliente IS NOT NULL";
        }
    } catch (Throwable $e) {}
    foreach ($pdo->query($sqlBloqueo)->fetchAll(PDO::FETCH_COLUMN) as $idBloq) {
        $idsConHistorial[(int)$idBloq] = true;
    }
} catch (Throwable $e) {
    $idsConHistorial = [];
}

// Grupos con mismo nombre (duplicados)
$gruposDuplicados = [];
try {
    $gruposDuplicados = consultar([], "
      SELECT LOWER(TRIM(nombre)) AS nombreNorm, COUNT(*) AS cant,
             GROUP_CONCAT(idCliente ORDER BY idCliente SEPARATOR ',') AS ids
      FROM clientes
      GROUP BY LOWER(TRIM(nombre))
      HAVING cant > 1
      ORDER BY cant DESC, nombreNorm ASC
      LIMIT 50
    ") ?: [];
} catch (Throwable $e) {
    $gruposDuplicados = [];
}

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-users"></i> Gestión de Clientes</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Clientes</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Estadísticas -->
        <div class="row mb-3">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$totalClientes?></h3>
                <p>Total Clientes</p>
              </div>
              <div class="icon">
                <i class="fas fa-users"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
              <div class="inner">
                <h3><?=$clientesActivos?></h3>
                <p>Activos</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=$clientesCtaCte?></h3>
                <p>Con Cuenta Corriente</p>
              </div>
              <div class="icon">
                <i class="fas fa-file-invoice-dollar"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-secondary">
              <div class="inner">
                <h3 style="color: white;"><?=($totalClientes - $clientesActivos)?></h3>
                <p style="color: white;">Desactivados</p>
              </div>
              <div class="icon">
                <i class="fas fa-ban"></i>
              </div>
            </div>
          </div>
        </div>
        
        <?php if (!empty($gruposDuplicados)): ?>
        <div class="row mb-3">
          <div class="col-12">
            <div class="card card-warning card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-copy"></i> Posibles duplicados (mismo nombre)</h3>
              </div>
              <div class="card-body p-2">
                <ul class="mb-0" style="max-height: 180px; overflow:auto;">
                  <?php foreach ($gruposDuplicados as $g):
                    $ids = array_filter(array_map('intval', explode(',', (string)$g['ids'])));
                  ?>
                    <li>
                      <strong><?= (int)$g['cant'] ?>×</strong>
                      <?= htmlspecialchars($g['nombreNorm']) ?> —
                      <?php foreach ($ids as $i => $idDup): ?>
                        <?php if ($i > 0): ?> · <?php endif; ?>
                        <a href="cliente?idCliente=<?= $idDup ?>">#<?= $idDup ?></a>
                        <?php if (empty($idsConHistorial[$idDup])): ?>
                          <span class="badge badge-danger" title="Se puede borrar">borrable</span>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
                <small class="text-muted">Abrí el duplicado sobrante y usá <strong>Eliminar definitivamente</strong> (solo si no tiene historial). Si tiene movimientos, desactivalo.</small>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de clientes -->
        <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado de Clientes</h3>
              <div class="card-tools">
                <a class="btn btn-success btn-sm" href="cliente_alta">
                  <i class="fas fa-user-plus"></i> Nuevo Cliente
                </a>
                <?php if ((int)($_SESSION['login']['rol'] ?? 0) === 22) { ?>
                <a class="btn btn-warning btn-sm" href="ctacte_saldo_inicial">
                  <i class="fas fa-balance-scale"></i> Saldo inicial cta. cte.
                </a>
                <?php } ?>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="tablaClientes" class="table table-sm table-bordered table-hover table-striped">
                <thead class="thead-dark">
                <tr>
                  <th><i class="fas fa-hashtag"></i> ID</th>
                  <th><i class="fas fa-user"></i> Nombre</th>
                  <th><i class="fas fa-phone"></i> Teléfono</th>
                  <th><i class="fas fa-map-marker-alt"></i> Dirección</th>
                  <th><i class="fas fa-calendar"></i> Fecha Alta</th>
                  <th><i class="fas fa-tag"></i> Estado</th>
                  <th><i class="fas fa-balance-scale"></i> Saldo Cta Cte</th>
                  <th><i class="fas fa-cogs"></i> Acciones</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $datos = get('clientes');
                  foreach ($datos as $key => $value) {
                    $idCliente = $value['idCliente'];
                    $estaActivo = !isset($value['activo']) || (int)$value['activo'] === 1;
                    
                    // Badge de cuenta corriente + disponibilidad
                    $badgeEstado = '';
                    if (!$estaActivo) {
                      $badgeEstado = '<span class="badge badge-secondary">Desactivado</span> ';
                    }
                    if ($value['ctaCte'] == 1) {
                      $saldo = (float)($value['saldoCtaCte'] ?? 0);
                      $tipoCta = ($value['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal';
                      $badgeTipo = ($tipoCta === 'reparto')
                        ? '<span class="badge badge-warning text-dark ml-1" title="Cuenta corriente de reparto (con avisos diarios de deuda)"><i class="fas fa-truck"></i> Reparto</span>'
                        : '<span class="badge badge-info ml-1" title="Cuenta corriente normal (sin avisos diarios)"><i class="fas fa-user"></i> Normal</span>';

                      if ($saldo > 0) {
                        $badgeEstado .= '<span class="badge badge-danger">Debe $' . number_format($saldo, 0, '.', ',') . '</span>' . $badgeTipo;
                      } elseif ($saldo < 0) {
                        $badgeEstado .= '<span class="badge badge-success">A favor $' . number_format(abs($saldo), 0, '.', ',') . '</span>' . $badgeTipo;
                      } else {
                        $badgeEstado .= '<span class="badge badge-success">Cta Cte</span>' . $badgeTipo;
                      }
                    } else {
                      $badgeEstado .= '<span class="badge badge-secondary">Contado</span>';
                    }
                    if ($estaActivo) {
                      $badgeEstado = '<span class="badge badge-primary">Activo</span> ' . $badgeEstado;
                    }
                  ?>
                <tr<?= !$estaActivo ? ' class="table-secondary text-muted"' : '' ?>>
                  <td data-order="<?= $idCliente ?>"><small class="text-muted">#<?= $idCliente ?></small></td>
                  <td><strong><?=htmlspecialchars($value['nombre'])?></strong></td>
                  <td><?=htmlspecialchars($value['telefono'] ?? '-')?></td>
                  <td><?=htmlspecialchars($value['direccion'] ?? '-')?></td>
                  <td><?=date('d/m/Y', strtotime($value['fechaAlta']))?></td>
                  <td><?=$badgeEstado?></td>
                  <?php
                    $saldoVal = (float)($value['saldoCtaCte'] ?? 0);
                    if ($value['ctaCte'] != 1) {
                      $saldoHtml = '<span class="text-muted">—</span>';
                      $saldoOrder = 0;
                    } elseif ($saldoVal > 0) {
                      $saldoHtml = '<span class="text-danger font-weight-bold">$' . number_format($saldoVal, 2, ',', '.') . '</span>';
                      $saldoOrder = $saldoVal;
                    } elseif ($saldoVal < 0) {
                      $saldoHtml = '<span class="text-success font-weight-bold">$' . number_format(abs($saldoVal), 2, ',', '.') . '</span>';
                      $saldoOrder = $saldoVal;
                    } else {
                      $saldoHtml = '<span class="text-muted">$0</span>';
                      $saldoOrder = 0;
                    }
                  ?>
                  <td data-order="<?= $saldoOrder ?>"><?= $saldoHtml ?></td>
                  <td>
                    <div class="btn-group btn-group-sm" role="group">
                      <a class="btn btn-info" href="cliente?idCliente=<?=$idCliente?>" title="Ver detalles">
                        <i class="fas fa-eye"></i>
                      </a>
                      <?php if ($value['ctaCte'] == 1) { ?>
                        <a class="btn btn-success" href="ctaCte?idCliente=<?=$idCliente?>" title="Cuenta corriente">
                          <i class="fas fa-file-invoice-dollar"></i>
                        </a>
                      <?php } ?>
                      <?php if ($estaActivo) {
                        $nombreConfirmOff = json_encode('¿Desactivar el cliente ' . $value['nombre'] . "?\n\nNo aparecerá en caja. El historial se conserva.", JSON_UNESCAPED_UNICODE);
                      ?>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm(<?= $nombreConfirmOff ?>);">
                          <input type="hidden" name="accion" value="toggle_activo">
                          <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                          <input type="hidden" name="activo" value="0">
                          <button type="submit" class="btn btn-warning" title="Desactivar">
                            <i class="fas fa-ban"></i>
                          </button>
                        </form>
                      <?php } else {
                        $nombreConfirmOn = json_encode('¿Reactivar el cliente ' . $value['nombre'] . '?', JSON_UNESCAPED_UNICODE);
                      ?>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm(<?= $nombreConfirmOn ?>);">
                          <input type="hidden" name="accion" value="toggle_activo">
                          <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                          <input type="hidden" name="activo" value="1">
                          <button type="submit" class="btn btn-secondary" title="Reactivar">
                            <i class="fas fa-undo"></i>
                          </button>
                        </form>
                      <?php }
                        $puedeBorrar = empty($idsConHistorial[(int)$idCliente]);
                        if ($puedeBorrar) {
                          $nombreConfirmDel = json_encode('¿ELIMINAR DEFINITIVAMENTE a ' . $value['nombre'] . "?\n\nSolo para duplicados sin historial. No se puede deshacer.", JSON_UNESCAPED_UNICODE);
                      ?>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm(<?= $nombreConfirmDel ?>);">
                          <input type="hidden" name="accion" value="eliminar_definitivo">
                          <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                          <button type="submit" class="btn btn-danger" title="Eliminar definitivamente">
                            <i class="fas fa-trash"></i>
                          </button>
                        </form>
                      <?php } ?>
                    </div>
                  </td>
                </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  
 include('inc/footer.php');
?>
<script>
$(document).ready(function() {
    $('#tablaClientes').DataTable({
        stateSave: true,
        pageLength: 100,
        lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, 'Todos']],
        order: [[0, 'asc']],
        language: {
            url: 'plugins/datatables-i18n/es-AR.json'
        },
        columnDefs: [
            { orderable: false, targets: 7 } // Deshabilitar ordenamiento en columna de acciones
        ],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>Brtip',
        buttons: [
            {
                extend: 'excel',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6] // Exportar todas excepto acciones
                }
            },
            {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6]
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Imprimir',
                className: 'btn btn-info btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6]
                }
            }
        ]
    });
});
</script>
