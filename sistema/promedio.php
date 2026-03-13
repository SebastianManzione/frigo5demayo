<?php  include('includes.php');

// Valores por defecto de la media
$kgMedia=94;
$precioKG=4550;

// Persistencia simple en sesión para la media
if(isset($_POST['kgMedia'])){
    $_SESSION['kgMedia']=$_POST['kgMedia'];
    $_SESSION['precioKG']=$_POST['precioKG'];
}
if(isset($_SESSION['kgMedia'])){
  $kgMedia=(float)$_SESSION['kgMedia'];
  $precioKG=(float)$_SESSION['precioKG'];
}
$precioMedia= $kgMedia * $precioKG;
$porcentajeAcumulado=0;

// Cargar cortes y calcular totales para mostrar alertas y totales
$cortes=get('cortes');
$totalMinorista=0;
$totalMayorista=0;
$kgAcumulados=0;
$porcentajeAcumulado=0;
foreach ($cortes as $v) {
  if($v['idCorte']>0 && $v['idCorte']<=145){
    $porc = (float)$v['porcentajeMedia'];
    $kgCorte = round($kgMedia * ($porc/100), 2);
    $kgAcumulados += $kgCorte;
    $totalMinorista += ((float)$v['precioMinorista']) * $kgCorte;
    $totalMayorista += ((float)$v['precioMayorista']) * $kgCorte;
    $porcentajeAcumulado += $porc;
  }
}

// Manejo de acciones del formulario
if(isset($_POST['idCorte'])){
    $accion = isset($_POST['accion']) ? $_POST['accion'] : 'aplicar_cortes';
    $idCorte=$_POST['idCorte'];
    $precioMinorista=$_POST['precioMinorista'];
    $precioMayorista=$_POST['precioMayorista'];
    $porcentaje=$_POST['porcentaje'];

    if ($accion === 'guardar_snapshot') {
        // Insertar cabecera del snapshot
        $cabData = [
          'kg_media' => $kgMedia,
          'precio_kg_media' => $precioKG,
          'precio_total_media' => $precioMedia,
          'porcentaje_total' => array_sum(array_map('floatval',$porcentaje)),
          'idUsuario' => isset($_SESSION['login']['idUsuario']) ? (int)$_SESSION['login']['idUsuario'] : null,
          'notas' => isset($_POST['nota']) ? $_POST['nota'] : null
        ];
        $idCab = insertarOActualizar($cabData,'promedio_cabecera');

        // Insertar detalle
        foreach ($idCorte as $key => $value) {
          $p = (float)$porcentaje[$key];
          $kgCalc = round($kgMedia * ($p/100), 2);
          $pm = (float)$precioMinorista[$key];
          $pM = (float)$precioMayorista[$key];
          $detData = [
            'idPromedioCabecera' => $idCab,
            'idCorte' => (int)$value,
            'porcentaje' => $p,
            'kg_calculado' => $kgCalc,
            'precio_minorista' => $pm,
            'total_minorista' => round($kgCalc * $pm, 2),
            'precio_mayorista' => $pM,
            'total_mayorista' => round($kgCalc * $pM, 2)
          ];
          insertarOActualizar($detData,'promedio_detalle');
        }
        alertarNew('Snapshot guardado', 'Se guardó una versión del promedio', 'success');
    } else {
        // Aplicar directo a cortes (comportamiento anterior)
        foreach ($idCorte as $key => $value) {
            $data=['precioMinorista'=>$precioMinorista[$key],'precioMayorista'=>$precioMayorista[$key], 'porcentajeMedia'=>$porcentaje[$key],'idCorte'=>$value];
            $consulta="UPDATE cortes SET precioMinorista=:precioMinorista, precioMayorista=:precioMayorista, porcentajeMedia=:porcentajeMedia WHERE idCorte=:idCorte";
            $resul=consultar($data,$consulta);
        }
        alertarNew('Actualizado Correctamente', "Precios Actualizados correctamente", 'success');
    }
}


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6 d-flex align-items-center">
            <h1 class="m-0 mr-3">Promedios</h1>
            <span class="badge badge-info mr-2">KG media: <?=number_format($kgMedia,2,'.',',')?> kg</span>
            <span class="badge badge-primary mr-2">$/kg: <?=number_format($precioKG,2,'.',',')?></span>
            <span class="badge badge-<?=($porcentajeAcumulado==100?'success':($porcentajeAcumulado>100?'danger':'warning'))?>">% suma: <?=number_format($porcentajeAcumulado,2,'.',',')?>%</span>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Promedios</li>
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
              <h3 class="card-title">Promedios</h3>
            </div>
            <!-- /.card-header -->
              <div class="card-body">
                <div class="row mb-3">
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0">$<?=number_format($precioMedia,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Costo total media</p>
                      </div>
                      <div class="icon"><i class="fas fa-balance-scale"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-success">$<?=number_format($totalMinorista,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Total minorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-store"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-primary">$<?=number_format($totalMayorista,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Total mayorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-truck-loading"></i></div>
                    </div>
                  </div>
                  <div class="col-sm-6 col-md-3">
                    <div class="small-box bg-light">
                      <div class="inner">
                        <h4 class="mb-0 text-<?=($totalMinorista-$precioMedia>=0?'success':'danger')?>">$<?=number_format($totalMinorista-$precioMedia,2,'.',',')?></h4>
                        <p class="mb-0 text-muted">Ganancia minorista</p>
                      </div>
                      <div class="icon"><i class="fas fa-chart-line"></i></div>
                    </div>
                  </div>
                </div>
                <style>
                  /* Encabezado y pie fijos para la tabla de promedios */
                  #example3 thead th { position: sticky; top: 0; z-index: 2; background: #fff; }
                  #example3 tfoot th { position: sticky; bottom: 0; z-index: 1; background: #f9f9f9; }
                  /* Alturas y espaciados uniformes */
                  #example3 td, #example3 th { padding: .45rem .6rem; vertical-align: middle; }
                  #example3 input.form-control-sm { height: 30px; padding: .2rem .4rem; line-height: 1.2; }
                  #example3 .text-right { text-align: right; }
                </style>
                <?php if (isset($porcentajeAcumulado) && $porcentajeAcumulado!=100) { $cl = ($porcentajeAcumulado>100?'danger':'warning'); ?>
                  <div class="alert alert-<?=$cl?> p-2 mb-3">
                    Acumulado de porcentajes: <strong><?=number_format($porcentajeAcumulado,2,'.',',')?>%</strong> (debe ser 100%).
                  </div>
                <?php } ?>
                <form method="post" class="mb-2">


             
         <div class="form-group form-inline">
           <label class="mr-2">KG media</label>
           <input type="number" step=0.01 name="kgMedia" value="<?=$kgMedia?>" class="form-control form-control-sm mr-3" style="max-width:120px">
           <label class="mr-2">Precio/KG</label>
           <input type="number" step=0.01 name="precioKG" value="<?=$precioKG?>" class="form-control form-control-sm mr-3" style="max-width:120px">
           <button class="btn btn-sm btn-info">Calcular</button>
         </div> 
          
                </form>
             </div>
            <div class="card-body">
                   <form method="post">
              <div class="form-group">
                <label>Nota (opcional)</label>
                <input type="text" class="form-control form-control-sm" name="nota" placeholder="Ej: Lista aplicada para semana 32">
              </div>
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead>
                <tr>
                  <th>Nombre </th>
                    <th>%Media</th>
                  <th>KgCalculo</th>
                  <th>Pre. Minorista $</th>
                    <th>Tot.Minorista</th>
                  <th>Pre.Mayorista $</th>
                <th>Tot.Mayorista</th>
          
                
                </tr>
                </thead>
                <tbody>
                 

               
                  <?php 
                  $totalVentas=0;
                  foreach ($cortes as $key => $value) {
                        
                    
                    if($value['idCorte']>0 && $value['idCorte']<=145){
                 
                   
                    $kg='';
                   
           if (!empty($value['kg'])){
          $kg=$value['kg'].' KG';}
                       $porcentaje=($value['porcentajeMedia'] )  ; 
            $kgCorte=round($kgMedia*($porcentaje/100),2); 
                   
                    $kgAcumulados+= $kgCorte;
                       $totalMinorista+=$value['precioMinorista']* $kgCorte;
                          $totalMayorista+=$value['precioMayorista']* $kgCorte;
                       
                         $porcentajeAcumulado+=$porcentaje;
                    //$porcentajeAcumulado+=$porcentajeAcumulado;    
            


                   ?>
                <tr >
                          <input type="hidden" name="idCorte[]" value="<?=$value['idCorte']?>">
         <td  data-order="<?=$value['idCorte']?>"><?=$value['nombre']?></td>
         <td class="p-0 align-middle"><input type="number" step="0.01" name="porcentaje[]" class="form-control form-control-sm d-inline-block" style="max-width:90px" value="<?=$value['porcentajeMedia']?>"></td>
         <td class="text-right align-middle"><?=number_format($kgCorte,2,'.',',')?> KG</td>
        <td class="p-0 align-middle"><input type="number" step=0.01 name="precioMinorista[]" value="<?=$value['precioMinorista']?>" class="form-control form-control-sm d-inline-block" style="max-width:110px"></td>
         <td class="text-right align-middle">$<?=number_format($kgCorte*$value['precioMinorista'],2,'.',',')?></td>
          <td class="p-0 align-middle"><input type="number" step=0.01 name="precioMayorista[]" value="<?=$value['precioMayorista']?>" class="form-control form-control-sm d-inline-block" style="max-width:110px"></td>
           <td class="text-right align-middle">$<?=number_format($kgCorte*$value['precioMayorista'],2,'.',',')?></td>

                 
                </tr>
                   <?php
                  }  }?>
        
           
               </tbody>
             <tfoot>
                  <tr>
                    <th></th>
                    <th>Acum <?=number_format($porcentajeAcumulado,2,'.',',')?>% / 100%</th>
                    <th> Acum <?=number_format($kgAcumulados,2,'.',',')?> KG / <?=number_format($kgMedia,2,'.',',')?> KG</th>
                    <th>Total minorista </th>
                    <th>$<?=number_format($totalMinorista,2,'.',',')?></th>

                    <th>Total mayorista</th>
                    
                    <th> $<?=number_format($totalMayorista,2,'.',',')?> </th>
                   
             
               
                  </tr>
                   <tr>
                  <th>Total Media <?=number_format($kgMedia,2,'.',',')?> KG * Precio $<?=number_format($precioKG,2,'.',',')?> /KG </th>    
                    <th></th>
                    <th>$<?=number_format($precioMedia,2,'.',',')?></th>
                    <th>Gan minorista </th>
                    <th>$<?=number_format($totalMinorista-$precioMedia,2,'.',',')?></th>

                    <th>Gan mayorista</th>
                    
                    <th> $<?=number_format($totalMayorista-$precioMedia,2,'.',',')?> </th>
                   
           
               
                  </tr>
                  </tfoot>
              </table>
                <div class="d-flex justify-content-between">
                  <div>
                    <a href="promedio_historial.php" class="btn btn-sm btn-outline-secondary">Ver historial</a>
                  </div>
                  <div>
                    <button name="accion" value="guardar_snapshot" class="btn btn-primary mr-2">Guardar snapshot</button>
                    <button name="accion" value="aplicar_cortes" class="btn btn-success">Aplicar a cortes</button>
                  </div>
                </div>
                   </form>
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

<script>
$(document).ready(function() {



    $('#example3').DataTable( {
       stateSave: true,  "pageLength": 50,
       order: [[1, 'desc']]
    
      
    } );
} );
</script>
