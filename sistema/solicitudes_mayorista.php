<?php  include('includes.php');


print_r($_POST);


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuario0']) ){
  


  habilitarUsuarioMayorista($_POST['idUsuario0']);

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idUsuario1']) ){
  


  revocarUsuarioMayorista($_POST['idUsuario1']);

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
              <li class="breadcrumb-item active">Solicitudes mayorista</li>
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
              <h3 class="card-title">Solicitudes</h3>
              <div class="float-right">
    

<a class="btn btn-sm btn-success" type="submit" name="clonar" href="producto_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>Email Usuario</th>
                  <th>IdSolicitud</th>
               <th>Razon Social</th>
               <th>Nombre Fantasia</th>
                <th>Nombre Contacto</th>
                <th>Cuit</th>
                <th>Tipo de negocio</th>
                <th>Direccion entrega</th>
                <th>Sucursales</th>
                <th>Localidad</th>
                <th>Provincia</th>
                <th>Cp</th>
                <th>Telefono</th>
                <th>Email</th>
                <th>Transporte</th>
                <th>Referencias comerciales</th>
                <th>Facebook</th>
                <th>Web</th>
                <th>Horarios de atencion</th>
                <th>Telefonos de atencion</th>
                <th>Mail atencion publico</th>
                <th>Forma de Pago</th>
                <th>Descuento</th>
                <th>Facturacion</th>
                
                </tr>
                </thead>
                <tbody>
                  <?php 
             $solicitudes=getUsuariosMayoristaSolicitudes();
                               
                  foreach ($solicitudes as $key => $solicitud) {
              $idUsuario=$solicitud['idUsuario'];
               $usuario= getUsuario($idUsuario);
               if ($usuario[0]['mayorista']==1) {
    $mayorista=<<<HTML

            <form method="post">
            <button class="btn-danger" name="idUsuario1" value="$idUsuario">Quitar permisos mayoristas</button>
            </form>
    HTML;
               }else{
               $mayorista=<<<HTML

            <form method="post">
            <button class="btn-success"  name="idUsuario0" value="$idUsuario">Hacer usuario mayorista</button>
            </form>
    HTML;  
               }
                   ?>
                <tr>
                <td><?=$usuario[0]['email']?></td>
                <td><?=$mayorista?></td>
              <td><?=$solicitud['razon_social']?></td>
              <td><?=$solicitud['nombre_fantasia']?></td>
                 <td><?=$solicitud['nombre_contacto']?></td>
            <td><?=$solicitud['cuit']?></td>
            <td><?=$solicitud['tipo_de_negocio']?></td>
            <td><?=$solicitud['direccion_entrega']?></td>
               <td><?=$solicitud['sucursales']?></td>
               <td><?=$solicitud['idLocalidad']?></td>
              <td><?=$solicitud['idProvincia']?></td>
             <td><?=$solicitud['cp']?></td>
               <td><?=$solicitud['tel']?></td>
              <td><?=$solicitud['email']?></td>
                <td><?=$solicitud['transporte']?></td>
                <td><?=$solicitud['referencias_comerciales']?></td>
            <td><?=$solicitud['facebook']?></td>
                <td><?=$solicitud['web']?></td>
                 <td><?=$solicitud['horarios_de_atencion']?></td>
                 <td><?=$solicitud['telefonos_de_atencion']?></td>
                 <td><?=$solicitud['mail_atencion_publico']?></td>
                 <td><?=$solicitud['forma_pago']?></td>
                 <td><?=$solicitud['descuento']?></td>
                  <td><?=$solicitud['facturacion']?></td>
               
               
 
                </tr>
                 
                   <?php
                  } ?>
           
               </tbody>
               <tfoot>
                </tfoot>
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
 <?php  include('inc/footer.php');
?>
<script type="text/javascript" src="js/js.js">

</script>
<script>
  $(function () {
    $("#example1").DataTable();
   
  });
</script>
<script type="text/javascript">
  function subir(){
$('form#myForm').submit();

  }
</script>