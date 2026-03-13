<?php
try {
  $pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  $c = $pdo->query("SELECT COUNT(*) AS c FROM balmanz_venta_pagos WHERE estado='aplicado'")->fetch()['c'];
  echo "pagos_aplicados=$c\n";

  $rows = $pdo->query("SELECT id_turno_caja, COUNT(DISTINCT venta_id) AS ventas, SUM(monto) AS total FROM balmanz_venta_pagos WHERE estado='aplicado' GROUP BY id_turno_caja ORDER BY id_turno_caja DESC LIMIT 5")->fetchAll();
  foreach ($rows as $r) {
    echo "turno={$r['id_turno_caja']} ventas={$r['ventas']} total={$r['total']}\n";
  }
} catch (Exception $e) {
  echo "ERR: " . $e->getMessage() . "\n";
}
