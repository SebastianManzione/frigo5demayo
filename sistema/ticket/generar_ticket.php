
<?php
$medidaTicket = 260;

?>
<!DOCTYPE html>
<html>

<head>

    <style>
        * {
            font-size: 14px;
            font-family: 'DejaVu Sans', serif;
        }

        h1 {
            font-size: 22px;
        }
  h3 {
            font-size: 11px;
        }

        .ticket {
            margin: 0px;
        }

        td,
        th,
        tr,
        table {
            border-top: 1px solid black;
            border-collapse: collapse;
            margin: 0 auto;
        }

        td.precio {
            text-align: right;
            font-size: 14px;
        }

        td.cantidad {
            font-size: 14px;
        }

        td.producto {
            text-align: center;
        }

        th {
            text-align: center;
        }


        .centrado {
            text-align: center;
            align-content: center;
        }

        .ticket {
            width: <?php echo $medidaTicket ?>px;
            max-width: <?php echo $medidaTicket ?>px;
        }

        img {
            max-width: inherit;
            width: inherit;
        }

        * {
            margin: 0;
            padding: 0;
        }

        .ticket {
            margin: 0;
            padding: 0;
        }

        body {
            width: 80mm;
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<?php  $venta=getVenta($idVenta)[0];
$idTicket='Ticket#'.$idVenta;

$ventaAfip=getVentaAfip($idVenta);
$detalleVenta=getVentaDetalle($idVenta);
 if (count($ventaAfip)>0) {

$idTicket='CAE#'.$ventaAfip[0]['cae'];
 }

 ?>
<body>
    <div class="ticket">
        <h1 class="centrado"><?=$config['nombre_empresa'];?></h1>
        <div class="float-left"><?=$idTicket?></div>
        <div class="float-left"><?=$config['direccion']?></div>
 <div class="float-left">TEL: <?=$config['telefono']?></div>
 <div class="float-left">CUIT: <?=$config['cuit']?></div>

<div class="float-right"><?=date("d/m/Y H:i", strtotime($venta['fechaAlta']));?></div><br>
        <table class="table-sm">
            <thead>
                <tr class="centrado">
                    <th >CANT</th>
                    <th >PRODUCTO</th>
                    <th >TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total = 0;
                foreach ($detalleVenta as $producto) {
                    $cantVal = (float)($producto["cantidad"] ?? 0);
                    $cantTxt = (round($cantVal) == $cantVal && $cantVal <= 20) ? (int)$cantVal : number_format($cantVal, 3, ',', '.');
                    $precioVal = (float)($producto["precio"] ?? 0);
                    $subtotalVal = (float)($producto["totalLinea"] ?? ($cantVal * $precioVal));
                    $total += $subtotalVal;
                ?>
                    <tr>
                        <td ><?= $cantTxt ?></td>
                        <td ><?= htmlspecialchars(substr($producto["nombre"], 0, 18)) ?></td>
                        <td >$<?= number_format($subtotalVal, 2, ',', '.') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
          <tfoot>
          

            <tr>
                <td colspan="3" class="centrado">Total $<?=number_format($total, 2, ',', '.')?></td>
            </tr>

          <tr>
                <td colspan="3" class="centrado"><?=$config['pieTicket'];?>
            <br><?=$config['pieTicket2'];?></td>
            </tr>



            <tr>
                <?php if (count($ventaAfip)>0) {
              ?>
    <td class="centrado"colspan="3">
                <?php 

              $nombreImagen = $_GLOBALS['urlWEB'].'sistema/1234567.png';
            $imagenBase64 = "data:image/png;base64," . base64_encode(file_get_contents($nombreImagen));
?>
                <img src="<?=$imagenBase64?>" style="width: 130px;"/>
          

              <?php
                } ?>
              </td>
        </tr>
          </tfoot>
          
        </table>
   
    </div>
</body>

</html>