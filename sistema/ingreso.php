<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST'){

$nombre=$_POST['nombre'];
 $dominio=$_POST['dominio'];
  $idMateriaPrima=$_POST['idMateriaPrima'];
   $pIngreso=$_POST['pIngreso'];
    $pEgreso=$_POST['pEgreso'];
    $litrosProducto=$_POST['litrosProducto'];
$resu1=guardaPesada($nombre, $dominio, $idMateriaPrima, $pIngreso, $pEgreso, $litrosProducto);

$resu=updateStockMateriaPrimaLiquida($idMateriaPrima, $litrosProducto);
if($resu1){
  alertar("Pesada guardada correctamente", "success");
  redireccionarLento('Pesadas');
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
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Ingreso de camion</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre">
                  </div>
                  <div class="form-group">
                    <label >Dominio</label>
                    <input type="text" class="form-control"  placeholder="AA1234AC" name="dominio">
                  </div>
                   
                <div class="form-group">
                  <label >Materia Prima</label>
                  <select class="custom-select form-control-border" id="exampleSelectBorder" name="idMateriaPrima">
                    <?php $materiasPrimas=getMateriasPrimas();
                          foreach ($materiasPrimas as $key => $value) {
                           ?>
                             <option value="<?=$value['idMateriaPrima']?>"><?=$value['nombre'];?></option>
                           <?php
                          }
                     ?>
                   
                   
                  </select>
                </div>
              <div class="form-group">
                    <label >Peso de ingreso KG</label>
                    <input type="number" class="form-control"  placeholder="ej: 40000" name="pIngreso" id="pIngreso" onkeyup="calcula()">
                  </div>
                  <div class="form-group">
                    <label >Peso de egreso KG</label>
                    <input type="number" class="form-control"  placeholder="ej: 20000" name="pEgreso" id="pEgreso" onkeyup="calcula()">
                  </div>
                     <div class="form-group">
                    <label >Diferencia KG</label>
                    <input type="number" class="form-control"  id="diferencia" name="diferencia" readonly>
                  </div>
                     <div class="form-group">
                    <label >Litros producto</label>
                    <input type="number" class="form-control"  id="litrosProducto" name="litrosProducto" readonly>
                  </div>
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <button type="submit" class="btn btn-primary">Guardar</button>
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
<script type="text/javascript">

function calcula(){
calculaDiff();
}

function calculaDiff(){
      var pIngreso = $('#pIngreso').val();
    var pEgreso = $('#pEgreso').val();
    var diferencia= pIngreso - pEgreso;
    var litrosProducto= (diferencia*1)/0.91
         $('#diferencia').val(diferencia.toFixed(2));
         $('#litrosProducto').val(litrosProducto.toFixed(2));
}

</script>