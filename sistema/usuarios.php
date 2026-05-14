<?php  include('includes.php');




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
                    $badgeRolClass = $rolActualUsuario === 22 ? 'badge badge-danger' : 'badge badge-info';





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

                    $formRol = <<<HTML
            <form method="post" class="form-inline">
              <input type="hidden" name="idUsuarioRol" value="$idUsuario">
              <select name="rolUsuario" class="form-control form-control-sm mr-2">
                $rolesHtml
              </select>
              <button class="btn btn-sm btn-warning" type="submit">Guardar rol</button>
            </form>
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
                  <td><?=$mayorista?></td>
                  <td><?=$formRol?></td>
                  <td><a class="btn btn-sm btn-info" href="usuario?idUsuario=<?=$idUsuario;?>" ><i class="far fa-eye"></i> Ver</a></td>
               
                 
              
                 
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
            <div class="card-body">
              <p class="text-muted mb-3">Configuración rápida de color e ícono para panel central y caja.</p>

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
                      <option value="fas fa-user-circle">👤 Usuario</option>
                      <option value="fas fa-user-tie">🧑‍💼 Vendedor</option>
                      <option value="fas fa-id-badge">🪪 Credencial</option>
                      <option value="fas fa-store">🏪 Tienda</option>
                      <option value="fas fa-cash-register">💵 Caja</option>
                      <option value="fas fa-clipboard-list">📋 Lista</option>
                      <option value="fas fa-shopping-basket">🛒 Canasta</option>
                      <option value="fas fa-shopping-cart">🛍️ Carrito</option>
                      <option value="fas fa-box-open">📦 Mercadería</option>
                      <option value="fas fa-dolly">🧱 Carga</option>
                      <option value="fas fa-truck">🚚 Reparto</option>
                      <option value="fas fa-truck-loading">🚛 Distribución</option>
                      <option value="fas fa-motorcycle">🏍️ Moto</option>
                      <option value="fas fa-warehouse">🏬 Depósito</option>
                      <option value="fas fa-star">⭐ Estrella</option>
                      <option value="fas fa-crown">👑 Top</option>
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
              </div>

              <div class="mb-3">
                <button type="button" class="btn btn-warning btn-sm" id="balGuardarVendorBtn"><i class="fas fa-save"></i> Guardar vendedor</button>
                <button type="button" class="btn btn-secondary btn-sm" id="balNuevoVendorBtn"><i class="fas fa-plus"></i> Nuevo</button>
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

    function resetBalVendedorForm() {
      $('#balVendorId').val('');
      $('#balVendorCodigo').val('');
      $('#balVendorNombre').val('');
      $('#balVendorColor').val('#667EEA');
      $('#balVendorIcon').val('fas fa-user-circle');
      $('#balVendorTipo').val('ambos');
      $('#balVendorActivo').prop('checked', true);
    }

    function renderBalVendedores(vendedores) {
      const filas = (vendedores || []).map(v => `
        <tr>
          <td>${v.id_vendedor}</td>
          <td>${v.codigo || ''}</td>
          <td>${v.nombre || ''}</td>
          <td><span style="display:inline-block;width:14px;height:14px;border-radius:999px;border:1px solid #ddd;vertical-align:middle;margin-right:6px;background:${v.color_hex || '#667EEA'}"></span>${v.color_hex || '#667EEA'}</td>
          <td><i class="${v.icono || 'fas fa-user-circle'}"></i> ${v.icono || 'fas fa-user-circle'}</td>
          <td>${v.tipo === 'mayorista' ? '<b>Mayorista</b>' : v.tipo === 'minorista' ? '<b>Minorista</b>' : 'Ambos'}</td>
          <td>${parseInt(v.activo, 10) ? 'Sí' : 'No'}</td>
          <td><button type="button" class="btn btn-info btn-xs bal-edit-vendedor" data-json="${encodeURIComponent(JSON.stringify(v))}"><i class="fas fa-edit"></i> Editar</button></td>
        </tr>
      `).join('');

      $('#balVendedoresBody').html(filas);

      $('.bal-edit-vendedor').on('click', function () {
        const raw = decodeURIComponent($(this).data('json'));
        const v = JSON.parse(raw);
        $('#balVendorId').val(v.id_vendedor || '');
        $('#balVendorCodigo').val(v.codigo || '');
        $('#balVendorNombre').val(v.nombre || '');
        $('#balVendorColor').val(v.color_hex || '#667EEA');
        $('#balVendorIcon').val(v.icono || 'fas fa-user-circle');
        $('#balVendorTipo').val(v.tipo || 'ambos');
        $('#balVendorActivo').prop('checked', !!parseInt(v.activo, 10));
      });
    }

    async function cargarBalVendedores() {
      try {
        const r = await fetch(`${BALMANZ_API}?action=vendedores&include_inactive=1`, { cache: 'no-store' });
        const d = await r.json();
        if (d.success) {
          renderBalVendedores(d.data || []);
        }
      } catch (e) {
        console.error('Error cargando vendedores Balmanz', e);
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