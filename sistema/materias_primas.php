<?php  include('includes.php');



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
              <li class="breadcrumb-item active">Home</li>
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
              <h3 class="card-title">Materias Primas</h3>
                          <div class="float-right">
    


<a class="btn btn-sm btn-success" type="submit" name="clonar" href="materias_primas_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example2" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>idMateria Prima</th>
                  <th>Nombre</th>
                  <th>Peso especifico</th>
               
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $materiasPrimas=getMateriasPrimas();
                  foreach ($materiasPrimas as $key => $value) {
                    
                   ?>
                <tr>
                  <td><?=$value['idMateriaPrima'];?></td>
                  <td><?=$value['nombre'];?>  </td>
                  <td><?=$value['pesoEspecifico'];?>  </td>
              
                 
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
