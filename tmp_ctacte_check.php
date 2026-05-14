<?php
include 'sistema/includes.php';
$datos = get('ctacte', 17, 'idCliente');
if($datos == 'false') { echo 'Sin movimientos'; exit; }
$totalDebe = 0; $totalHaber = 0; $saldoParcial = 0;
echo str_pad('ID',6) . str_pad('Fecha',22) . str_pad('Debe',12) . str_pad('Haber',12) . str_pad('SaldoParcial',14) . "\n";
echo str_repeat('-',66) . "\n";
foreach($datos as $m) {
    $d = (float)$m['debe']; $h = (float)$m['haber'];
    $totalDebe += $d; $totalHaber += $h;
    $saldoParcial += $h - $d;
    echo str_pad($m['idMovimiento'],6) . str_pad($m['fecha'],22) . str_pad(number_format($d,2),12) . str_pad(number_format($h,2),12) . str_pad(number_format($saldoParcial,2),14) . "\n";
}
echo str_repeat('-',66) . "\n";
echo "Total Debe: " . number_format($totalDebe,2) . "  Total Haber: " . number_format($totalHaber,2) . "  Saldo Final: " . number_format($totalHaber-$totalDebe,2) . "\n";
?>
