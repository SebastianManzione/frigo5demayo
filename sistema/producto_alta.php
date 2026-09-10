<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $cb = trim((string)($_POST['cb'] ?? ''));
    $codProd = (int)($_POST['codProd'] ?? 0);
    $idUnidad = (int)($_POST['idUnidad'] ?? 1);
    $pesoPorUnidad = (float)($_POST['peso_por_unidad'] ?? 0.0);
    if ($nombre === '') {
        alertar('El nombre es obligatorio', 'warning');
    } else {
        $resu1 = altaProducto(1, $nombre, ' ', ' ', 0, 0, 0, null, $cb, $codProd, $idUnidad, $pesoPorUnidad);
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
                  <div class="form-group">
                    <label for="cb"><i class="fas fa-barcode"></i> / <i class="fas fa-qrcode"></i> Código de Barras / QR (opcional)</label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-barcode"></i></span></div>
                      <input type="text" class="form-control font-weight-bold" id="cb" name="cb" placeholder="Escanear o escribir código de barras o QR" value="<?= htmlspecialchars((string)($_POST['cb'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label for="codProd"><i class="fas fa-hashtag"></i> Código Balanza / PLU (opcional)</label>
                      <input type="number" class="form-control" id="codProd" name="codProd" placeholder="Ej. 33" value="<?= htmlspecialchars((string)($_POST['codProd'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6 form-group">
                      <label for="idUnidad"><i class="fas fa-balance-scale"></i> Unidad de medida</label>
                      <select name="idUnidad" id="idUnidad" class="form-control">
                        <?php 
                        $unidades = get('unidades');
                        foreach ($unidades as $u) {
                          echo '<option value="' . $u['idUnidad'] . '">' . htmlspecialchars($u['nombre']) . ' (' . htmlspecialchars($u['simbolo']) . ')</option>';
                        }
                        ?>
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="peso_por_unidad"><i class="fas fa-weight-hanging"></i> Peso aprox. por unidad (KG) (opcional)</label>
                    <div class="input-group">
                      <input type="number" step="0.001" min="0" class="form-control" id="peso_por_unidad" name="peso_por_unidad" placeholder="0.000" value="<?= htmlspecialchars((string)($_POST['peso_por_unidad'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <div class="input-group-append"><span class="input-group-text">KG / UN</span></div>
                    </div>
                    <small class="form-text text-muted">Para productos por unidad: indicá cuántos kg pesa 1 unidad (ej. 1 pollo = 2.2 kg, 1 caja = 20 kg).</small>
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
