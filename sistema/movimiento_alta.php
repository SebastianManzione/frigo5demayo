<?php  include('includes.php');




if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idTipoMovimiento'])){
$idCliente=$_POST['idCliente'];
$valor = round((float)($_POST['valor'] ?? 0), 2);
$concepto = trim((string)($_POST['concepto'] ?? ''));
$referencia = trim((string)($_POST['referencia'] ?? ''));

asegurarColumnasDetalleCtaCte();

if ($concepto === '') {
  $concepto = ((int)($_POST['idTipoMovimiento'] ?? 0) === 1) ? 'Cargo manual' : 'Pago manual';
}

if($_POST['idTipoMovimiento']==1){
 $data=['idCliente'=>$_POST['idCliente'],'debe'=>$valor, 'concepto'=>$concepto, 'origen'=>'manual', 'referencia'=>$referencia];
}
else{
    $data=['idCliente'=>$_POST['idCliente'],'haber'=>$valor, 'concepto'=>$concepto, 'origen'=>'manual', 'referencia'=>$referencia];
}

$idCliente=insertarOActualizar($data, 'ctaCte');
if($idCliente){
  alertar("Movimiento Guardado correctamente", "success");
 // redireccionarLento('ctaCte?idCliente='.$_POST['idCliente']);
//  exit();

}

}
$dato;
if(isset($_GET['idCliente'])) {
  $idCliente=$_GET['idCliente'];

}
  $dato=get('clientes',$idCliente,'idCliente');

  if (count($dato)!=1) {
   
    alertarNew('Error', 'Cliente no encontrado', 'danger');
    redireccionarLento('clientes');
    exit();
  }
 // print_r($usuario);
 $dato=$dato[0];
  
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
              <li class="breadcrumb-item active">Nuevo Moviemiento Cliente: <?=$dato['nombre']?></li>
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
                <h3 class="card-title">Nuevo Moviemiento Cliente: <?=$dato['nombre']?></h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" id="formu1">
                <div class="card-body">
                    <input type="hidden" name="idCliente" value="<?=$idCliente?>">
                <div class="form-group">
                    <label for="">Tipo Movimiento</label>
                    <select name="idTipoMovimiento" id="">
                        <option value="1">Debe</option>
                        <option value="2">Haber</option>
                    </select>
                </div>  
                <div class="form-group">
                    <label for="exampleInputEmail1">Cantidad</label>
                    <input type="number" class="form-control"  step="0.01" name="valor" >
                  </div>
                <div class="form-group">
                    <label for="concepto">Concepto</label>
                    <input type="text" class="form-control" name="concepto" maxlength="500" placeholder="Ej: Ajuste manual, cobranza, nota de credito">
                  </div>
                <div class="form-group">
                    <label for="referencia">Referencia</label>
                    <input type="text" class="form-control" name="referencia" maxlength="120" placeholder="Ej: recibo 123, remito 456">
                  </div>

               
                   
                

       


                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="ctaCte?idCliente=<?=$idCliente?>"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button  class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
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

 