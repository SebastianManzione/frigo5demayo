<?php
require __DIR__ . '/sistema/clases/conexion.php';
$idVenta = 117;
$out = [];

$queries = [
  'ventas' => "SELECT * FROM ventas WHERE idVenta=:id OR codVenta=:cod",
  'venta_detalle' => "SELECT * FROM venta_detalle WHERE idVenta=:id",
  'comprobantes_pago' => "SELECT * FROM comprobantes_pago WHERE idVenta=:id",
  'balmanz_ventas' => "SELECT * FROM balmanz_ventas WHERE venta_id=:cod OR id=:id",
  'balmanz_ventas_detalles' => "SELECT * FROM balmanz_ventas_detalles WHERE venta_id=:cod",
  'balmanz_venta_pagos' => "SELECT * FROM balmanz_venta_pagos WHERE venta_id=:cod",
];

foreach ($queries as $k => $sql) {
  try {
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $idVenta, ':cod' => (string)$idVenta]);
    $out[$k] = ['ok' => true, 'rows' => $st->fetchAll(PDO::FETCH_ASSOC)];
  } catch (Throwable $e) {
    $out[$k] = ['ok' => false, 'error' => $e->getMessage()];
  }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
