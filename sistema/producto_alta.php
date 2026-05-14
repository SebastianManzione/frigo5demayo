<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    if ($nombre === '') {
        alertar('El nombre es obligatorio', 'warning');
    } else {
        $resu1 = altaProducto(1, $nombre, ' ', ' ', 0, 0, 0);
        if ($resu1) {
            alertar('Producto creado correctamente con el nro: ' . $resu1, 'success');
            redireccionarLento('producto?idProducto=' . $resu1);
            exit();
        }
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
            <h1 class="m-0"><i class="fas fa-plus"></i> Nuevo producto</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="productos">Productos</a></li>
              <li class="breadcrumb-item active">Nuevo</li>
            </ol>
          </div>
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
        <div class="row">
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Alta de producto</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post">
                <div class="card-body">
                  <div class="form-group">
                    <label for="nombre">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nombre" name="nombre" placeholder="Nombre del producto" autofocus required value="<?= htmlspecialchars((string)($_POST['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-secondary" href="productos_precios"><i class="fas fa-arrow-left"></i> Volver</a>
                  <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Crear producto</button>
                </div>
              </form>
            </div>
         
     
          <!-- ./col -->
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
