<?php
require __DIR__ . '/../clases/conexion.php';
require __DIR__ . '/../clases/pedidosPreparacion.php';
pedidosPrepAsegurarEsquema($pdo);
$c = $pdo->query("SHOW COLUMNS FROM pedidos_preparacion LIKE 'fechaProgramada'")->fetch(PDO::FETCH_ASSOC);
echo $c ? ('OK: ' . $c['Field'] . ' ' . $c['Type']) : 'MISSING';
echo PHP_EOL;
