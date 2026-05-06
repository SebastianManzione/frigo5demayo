<?php
require __DIR__ . '/sistema/clases/conexion.php';

$idVenta = 133;

$venta = $pdo->query("SELECT idVenta,codVenta,total,metodoPago,idFacturaArca FROM ventas WHERE idVenta={$idVenta} LIMIT 1")->fetchAll(PDO::FETCH_ASSOC);
$comprobantes = $pdo->query("SELECT idComprobante,idVenta,idFacturaArca,estado,montoPagado,metodoPago,referenciaPago,fechaAlta FROM comprobantes_pago WHERE idVenta={$idVenta} ORDER BY idComprobante")->fetchAll(PDO::FETCH_ASSOC);
$facturas = $pdo->query("SELECT fa.* FROM facturas_arca fa INNER JOIN comprobantes_pago c ON c.idFacturaArca=fa.idFacturaArca WHERE c.idVenta={$idVenta} ORDER BY fa.idFacturaArca")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'venta' => $venta,
    'comprobantes' => $comprobantes,
    'facturas_arca' => $facturas,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
