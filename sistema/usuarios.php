<?php  include('includes.php');
require_once __DIR__ . '/inc/choferes_reparto.php';

asegurarAsignacionChoferVehiculoSchema();




if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuario0']) ){
  
  habilitarUsuarioMayorista($_POST['idUsuario0']);

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuario1']) ){
    revocarUsuarioMayorista($_POST['idUsuario1']);
}

$rolesSistema = getRolesSistema();
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuarioRol']) && isset($_POST['rolUsuario'])) {
  $idUsuarioRol = (int)$_POST['idUsuarioRol'];
  $rolUsuario = (int)$_POST['rolUsuario'];

  if (isset($rolesSistema[$rolUsuario])) {
    setRolUsuario($idUsuarioRol, $rolUsuario);
  }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuarioEstado']) && isset($_POST['activoUsuario'])) {
  setEstadoUsuario((int)$_POST['idUsuarioEstado'], (int)$_POST['activoUsuario']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuarioChofer']) && array_key_exists('idVehiculoChofer', $_POST)) {
  $idUsuarioChofer = (int)$_POST['idUsuarioChofer'];
  $idVehiculoChofer = (int)$_POST['idVehiculoChofer'];
  $chofer = consultar(['idUsuario' => $idUsuarioChofer], 'SELECT idUsuario, rol FROM usuario WHERE idUsuario = :idUsuario LIMIT 1');

  if (!empty($chofer) && (int)$chofer[0]['rol'] === 6) {
    require __DIR__ . '/clases/conexion.php';
    try {
      $pdo->beginTransaction();

      $stmt = $pdo->prepare('UPDATE vehiculos SET idUsuarioChoferAsignado = NULL WHERE idUsuarioChoferAsignado = :idUsuario');
      $stmt->execute(['idUsuario' => $idUsuarioChofer]);

      if ($idVehiculoChofer > 0) {
        $stmt = $pdo->prepare('UPDATE vehiculos SET idUsuarioChoferAsignado = NULL WHERE idVehiculo = :idVehiculo');
        $stmt->execute(['idVehiculo' => $idVehiculoChofer]);

        $stmt = $pdo->prepare('UPDATE vehiculos SET idUsuarioChoferAsignado = :idUsuario WHERE idVehiculo = :idVehiculo');
        $stmt->execute(['idUsuario' => $idUsuarioChofer, 'idVehiculo' => $idVehiculoChofer]);
      }

      $pdo->commit();
      alertarNew('Asignación actualizada', $idVehiculoChofer > 0 ? 'Chofer asignado al vehículo correctamente' : 'Chofer desasignado correctamente', 'success');
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      alertarNew('Error', 'No se pudo guardar la asignación del chofer: ' . $e->getMessage(), 'error');
    }
  } else {
    alertarNew('Error', 'Solo se pueden asignar usuarios con rol reparto', 'error');
  }
}

$vehiculosReparto = obtenerVehiculosConChoferAsignado();
$vehiculosPorChofer = [];
foreach ($vehiculosReparto as $vehiculoTmp) {
  $idChoferAsignado = (int)($vehiculoTmp['idUsuarioChoferAsignado'] ?? 0);
  if ($idChoferAsignado > 0) {
    $vehiculosPorChofer[$idChoferAsignado] = $vehiculoTmp;
  }
}

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Usuarios</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Usuarios</h3>
              <div class="float-right">
    


<a class="btn btn-sm btn-success" type="submit" name="clonar" href="usuario_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <div class="alert alert-info">
                El reparto se administra desde esta misma pantalla. Para crear un usuario de reparto, usá <strong>Nuevo</strong> y elegí el rol <strong>Reparto</strong>; la asignación a vehículo se hace desde la columna <strong>Permisos</strong>.
              </div>
              <table id="example3" class="table table-bordered table-hover">
                <thead>
                <tr>
               
                  <th>Nombre</th>
             
                  <th>Email</th>
                  <th>Fecha Alta</th>
                  <th>Celular</th>
                  <th>Cond. Iva</th>
                  <th>Cuit</th>
                  <th>R.Social</th>
                  <th>Rol</th>
                  <th>Estado</th>
                  <th>Accion</th>
                  <th>Permisos</th>
                  <th>Accion</th>
                  <?php 



 ?>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $nroCol=1;
                  $nroFila=3;
                  $usuarios=getUsuarios();
                  foreach ($usuarios as $key => $value) {
                   
                    $fecha=convierteFecha($value['fecha'],'d-m-Y H:i');
                    $idUsuario=$value['idUsuario'];
                    $condicionIva=getcondicionIva($value['idCondicionIva']);
                    $rolActualUsuario = (int)($value['rol'] ?? 0);
                    $nombreRol = getNombreRol($rolActualUsuario);
                    $badgeRolClass = $rolActualUsuario === 22 ? 'badge badge-danger' : ($rolActualUsuario === 6 ? 'badge badge-success' : 'badge badge-info');
                    $vehiculoChoferActual = $vehiculosPorChofer[$idUsuario] ?? null;
                    $usuarioActivo = (int)($value['activo'] ?? 0) === 1;





                     if ($value['mayorista']==1) {
                     $mayorista=<<<HTML

            <form method="post">
            <button class="btn btn-sm btn-danger" name="idUsuario1" value="$idUsuario">Quitar permisos mayoristas</button>
            </form>
    HTML;
               }else{
               $mayorista=<<<HTML

            <form method="post">
            <button class="btn btn-sm btn-success"  name="idUsuario0" value="$idUsuario">Hacer usuario mayorista</button>
            </form>
    HTML;  }

                    $rolesHtml = '';
                    foreach ($rolesSistema as $rolId => $rolNombre) {
                      $selected = $rolActualUsuario === (int)$rolId ? 'selected' : '';
                      $rolesHtml .= "<option value=\"$rolId\" $selected>$rolNombre</option>";
                    }

                    $vehiculoAsignadoHtml = '<span class="text-muted">No aplica</span>';
                    $permisosExtraHtml = '';
                    if ($rolActualUsuario === 6) {
                      if ($vehiculoChoferActual) {
                        $vehiculoAsignadoHtml = '<span class="font-weight-bold">' . htmlspecialchars($vehiculoChoferActual['patente']) . '</span>';
                        if (!empty($vehiculoChoferActual['descripcion'])) {
                          $vehiculoAsignadoHtml .= '<br><small class="text-muted">' . htmlspecialchars($vehiculoChoferActual['descripcion']) . '</small>';
                        }
                      } else {
                        $vehiculoAsignadoHtml = '<span class="text-muted">Sin asignar</span>';
                      }

                      $optionsVehiculo = '<option value="0">Sin asignar</option>';
                      foreach ($vehiculosReparto as $vehiculoOpcion) {
                        $idVehiculoOpcion = (int)$vehiculoOpcion['idVehiculo'];
                        $ocupadoPorOtro = (int)($vehiculoOpcion['idUsuarioChoferAsignado'] ?? 0) > 0 && (int)$vehiculoOpcion['idUsuarioChoferAsignado'] !== $idUsuario;
                        $selectedVehiculo = $vehiculoChoferActual && (int)$vehiculoChoferActual['idVehiculo'] === $idVehiculoOpcion ? 'selected' : '';
                        $disabledVehiculo = $ocupadoPorOtro ? 'disabled' : '';
                        $labelVehiculo = htmlspecialchars($vehiculoOpcion['patente']);
                        if (!empty($vehiculoOpcion['descripcion'])) {
                          $labelVehiculo .= ' · ' . htmlspecialchars($vehiculoOpcion['descripcion']);
                        }
                        if ($ocupadoPorOtro) {
                          $labelVehiculo .= ' (ocupado)';
                        }
                        $optionsVehiculo .= "<option value=\"$idVehiculoOpcion\" $selectedVehiculo $disabledVehiculo>$labelVehiculo</option>";
                      }

                      $permisosExtraHtml = <<<HTML
              <div class="mt-2 pt-2 border-top">
                <div class="small text-muted mb-1">Vehículo de reparto</div>
                <form method="post">
                  <input type="hidden" name="idUsuarioChofer" value="$idUsuario">
                  <div class="d-flex flex-column" style="gap:6px;min-width:220px;">
                    <select name="idVehiculoChofer" class="form-control form-control-sm">
                      $optionsVehiculo
                    </select>
                    <div>
                      <button class="btn btn-sm btn-primary" type="submit">Guardar reparto</button>
                    </div>
                  </div>
                </form>
              </div>
    HTML;
                    }

                    $formRol = <<<HTML
            <div style="min-width:240px;">
              <form method="post" class="form-inline">
                <input type="hidden" name="idUsuarioRol" value="$idUsuario">
                <select name="rolUsuario" class="form-control form-control-sm mr-2">
                  $rolesHtml
                </select>
                <button class="btn btn-sm btn-warning" type="submit">Guardar rol</button>
              </form>
              $permisosExtraHtml
            </div>
    HTML;
                   ?>
                
                <tr>
           
                  <td><?=$value['nombre'];?>  </td> 
                  <td><?=$value['email'];?>  </td> 
                  <td data-order="<?=$idUsuario?>"><?=$fecha;?>  </td> 
                         <td><?=$value['celular'];?>  </td> 
                  <td><?=!empty($condicionIva) ? $condicionIva[0]['nombre'] : 'N/A';?>  </td> 
           
                  <td><?=$value['txtCondicionIva1'];?>  </td> 
                  <td><?=$value['txtCondicionIva2'];?>  </td> 
                  <td><span class="<?=$badgeRolClass?>"><?=$nombreRol?></span></td>
                  <td>
                    <span class="badge badge-<?=$usuarioActivo ? 'success' : 'secondary'?>"><?=$usuarioActivo ? 'Activo' : 'Inactivo'?></span>
                  </td>
                  <td><?=$mayorista?></td>
                  <td><?=$formRol?></td>
                  <td>
                    <form method="post" style="display:inline-block;margin-right:4px;">
                      <input type="hidden" name="idUsuarioEstado" value="<?=$idUsuario?>">
                      <input type="hidden" name="activoUsuario" value="<?=$usuarioActivo ? 0 : 1?>">
                      <button class="btn btn-sm btn-<?=$usuarioActivo ? 'secondary' : 'success'?>" type="submit">
                        <?=$usuarioActivo ? 'Desactivar' : 'Activar'?>
                      </button>
                    </form>
                    <a class="btn btn-sm btn-info" href="usuario?idUsuario=<?=$idUsuario;?>" ><i class="fas fa-edit"></i> Editar</a>
                  </td>
               
                 
              
                 
                </tr>
                   <?php
                  }



                   ?>
           
               </tbody>
               <tfoot>
                </tfoot>
              </table>
                    <a href="index" class="btn-sm btn-success"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card card-warning card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-users-cog"></i> Vendedores Balmanz</h3>
            </div>
            <div class="card-body" id="balVendedoresCard">
              <p class="text-muted mb-3">Carniceros/vendedores de Balmanz y de la tablet de entregas. Con <strong>Dónde aparece</strong> elegís si van a carnicería, a la tablet, o a ambos.</p>

              <div class="row align-items-end">
                <input id="balVendorId" type="hidden">
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="balVendorCodigo">Código</label>
                    <input id="balVendorCodigo" type="number" min="1" step="1" class="form-control" placeholder="1">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="balVendorNombre">Nombre</label>
                    <input id="balVendorNombre" type="text" class="form-control" placeholder="Nombre vendedor">
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="balVendorColor">Color</label>
                    <input id="balVendorColor" type="color" class="form-control" value="#667EEA" style="padding:4px;height:38px;">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="balVendorIcon">Ícono</label>
                    <select id="balVendorIcon" class="form-control">
                      <option value="fas fa-user-circle">Usuario</option>
                      <option value="fas fa-user-tie">Vendedor</option>
                      <option value="fas fa-id-badge">Credencial</option>
                      <option value="fas fa-store">Tienda</option>
                      <option value="fas fa-cash-register">Caja</option>
                      <option value="fas fa-clipboard-list">Lista</option>
                      <option value="fas fa-shopping-basket">Canasta</option>
                      <option value="fas fa-shopping-cart">Carrito</option>
                      <option value="fas fa-box-open">Mercadería</option>
                      <option value="fas fa-dolly">Carga</option>
                      <option value="fas fa-truck">Reparto</option>
                      <option value="fas fa-truck-loading">Distribución</option>
                      <option value="fas fa-motorcycle">Moto</option>
                      <option value="fas fa-warehouse">Depósito</option>
                      <option value="fas fa-star">Estrella</option>
                      <option value="fas fa-crown">Top</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label class="d-block">Estado</label>
                    <div class="custom-control custom-switch mt-2">
                      <input type="checkbox" class="custom-control-input" id="balVendorActivo" checked>
                      <label class="custom-control-label" for="balVendorActivo">Activo</label>
                    </div>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="balVendorTipo">Tipo de venta</label>
                    <select id="balVendorTipo" class="form-control">
                      <option value="ambos">Ambos</option>
                      <option value="minorista">Solo minorista</option>
                      <option value="mayorista">Solo mayorista</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="balVendorDestino">Dónde aparece</label>
                    <select id="balVendorDestino" class="form-control">
                      <option value="ambos">Carnicería + tablet</option>
                      <option value="carniceria">Solo carnicería</option>
                      <option value="entrega">Solo tablet entregas</option>
                    </select>
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <button type="button" class="btn btn-warning btn-sm" id="balGuardarVendorBtn"><i class="fas fa-save"></i> Guardar vendedor</button>
                <button type="button" class="btn btn-secondary btn-sm" id="balNuevoVendorBtn"><i class="fas fa-plus"></i> Nuevo</button>
                <span class="text-muted ml-2" id="balVendorEditHint" style="display:none;">Editando…</span>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Código</th>
                      <th>Nombre</th>
                      <th>Color</th>
                      <th>Ícono</th>
                      <th>Tipo</th>
                      <th>Dónde</th>
                      <th>Activo</th>
                      <th>Acción</th>
                    </tr>
                  </thead>
                  <tbody id="balVendedoresBody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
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



    $('#example3').DataTable( {
       stateSave: true,  "pageLength": 50,
    order: [[2, 'desc']]
      
    } );

    const BALMANZ_API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
    let balVendedoresCache = {};

    function labelDestino(d) {
      if (d === 'carniceria') return 'Solo carnicería';
      if (d === 'entrega') return 'Solo tablet';
      return 'Carnicería + tablet';
    }

    function resetBalVendedorForm() {
      $('#balVendorId').val('');
      $('#balVendorCodigo').val('');
      $('#balVendorNombre').val('');
      $('#balVendorColor').val('#667EEA');
      $('#balVendorIcon').val('fas fa-user-circle');
      $('#balVendorTipo').val('ambos');
      $('#balVendorDestino').val('ambos');
      $('#balVendorActivo').prop('checked', true);
      $('#balVendorEditHint').hide();
    }

    function cargarFormVendedor(v) {
      if (!v) return;
      const icono = String(v.icono || 'fas fa-user-circle');
      $('#balVendorId').val(v.id_vendedor || '');
      $('#balVendorCodigo').val(v.codigo || '');
      $('#balVendorNombre').val(v.nombre || '');
      $('#balVendorColor').val(v.color_hex || '#667EEA');
      if ($('#balVendorIcon option[value="' + icono.replace(/"/g, '\\"') + '"]').length) {
        $('#balVendorIcon').val(icono);
      } else if (icono.indexOf('fa-') === 0) {
        $('#balVendorIcon').val('fas ' + icono);
      } else {
        $('#balVendorIcon').val('fas fa-user-circle');
      }
      $('#balVendorTipo').val(v.tipo || 'ambos');
      $('#balVendorDestino').val(v.destino || 'ambos');
      $('#balVendorActivo').prop('checked', !!parseInt(v.activo, 10));
      $('#balVendorEditHint').text('Editando #' + (v.codigo || v.id_vendedor)).show();
      const card = document.getElementById('balVendedoresCard');
      if (card && card.scrollIntoView) {
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      $('#balVendorNombre').focus();
    }

    function renderBalVendedores(vendedores) {
      balVendedoresCache = {};
      const filas = (vendedores || []).map(v => {
        const id = parseInt(v.id_vendedor, 10) || 0;
        balVendedoresCache[id] = v;
        const dest = v.destino || 'ambos';
        return `
        <tr>
          <td>${id}</td>
          <td>${v.codigo || ''}</td>
          <td>${$('<div/>').text(v.nombre || '').html()}</td>
          <td><span style="display:inline-block;width:14px;height:14px;border-radius:999px;border:1px solid #ddd;vertical-align:middle;margin-right:6px;background:${v.color_hex || '#667EEA'}"></span>${v.color_hex || '#667EEA'}</td>
          <td><i class="${v.icono || 'fas fa-user-circle'}"></i> ${v.icono || 'fas fa-user-circle'}</td>
          <td>${v.tipo === 'mayorista' ? '<b>Mayorista</b>' : v.tipo === 'minorista' ? '<b>Minorista</b>' : 'Ambos'}</td>
          <td>${labelDestino(dest)}</td>
          <td>${parseInt(v.activo, 10) ? 'Sí' : 'No'}</td>
          <td><button type="button" class="btn btn-info btn-xs bal-edit-vendedor" data-id="${id}"><i class="fas fa-edit"></i> Editar</button></td>
        </tr>`;
      }).join('');

      $('#balVendedoresBody').html(filas);
    }

    $(document).on('click', '.bal-edit-vendedor', function () {
      const id = parseInt($(this).attr('data-id') || '0', 10) || 0;
      const v = balVendedoresCache[id];
      if (!v) {
        Swal.fire('Error', 'No se encontró el vendedor para editar. Recargá la lista.', 'error');
        return;
      }
      cargarFormVendedor(v);
    });

    async function cargarBalVendedores() {
      try {
        const r = await fetch(`${BALMANZ_API}?action=vendedores&include_inactive=1&contexto=admin`, { cache: 'no-store' });
        const d = await r.json();
        if (d.success) {
          renderBalVendedores(d.data || []);
        } else {
          Swal.fire('Error', d.error || 'No se pudieron cargar vendedores', 'error');
        }
      } catch (e) {
        console.error('Error cargando vendedores Balmanz', e);
        Swal.fire('Error', 'No se pudo conectar con la API de vendedores', 'error');
      }
    }

    async function guardarBalVendedor() {
      const payload = {
        id_vendedor: $('#balVendorId').val(),
        codigo: $('#balVendorCodigo').val(),
        nombre: $('#balVendorNombre').val(),
        color_hex: $('#balVendorColor').val(),
        icono: $('#balVendorIcon').val(),
        tipo: $('#balVendorTipo').val(),
        destino: $('#balVendorDestino').val(),
        activo: $('#balVendorActivo').is(':checked')
      };

      if (!String(payload.codigo || '').trim() || !String(payload.nombre || '').trim()) {
        Swal.fire('Atención', 'Código y nombre son obligatorios', 'warning');
        return;
      }

      try {
        const r = await fetch(`${BALMANZ_API}?action=guardar_vendedor`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const d = await r.json();
        if (d.success) {
          Swal.fire({ icon: 'success', title: 'Vendedor guardado', timer: 1200, showConfirmButton: false });
          resetBalVendedorForm();
          renderBalVendedores(d.data || []);
        } else {
          Swal.fire('Error', d.error || 'No se pudo guardar vendedor', 'error');
        }
      } catch (e) {
        Swal.fire('Error', 'No se pudo conectar con API Balmanz', 'error');
      }
    }

    $('#balGuardarVendorBtn').on('click', guardarBalVendedor);
    $('#balNuevoVendorBtn').on('click', resetBalVendedorForm);
    cargarBalVendedores();
} );
</script>