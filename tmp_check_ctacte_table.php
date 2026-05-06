<?php
$m = new mysqli('localhost','root','','frigo5demayo');
if ($m->connect_error) { echo 'ERR: '.$m->connect_error.PHP_EOL; exit(1); }
$t = $m->query("SHOW TABLES LIKE 'ctacte'");
$exists = ($t && $t->num_rows > 0);
echo 'TABLA_CTACTE=' . ($exists ? 'SI' : 'NO') . PHP_EOL;
if (!$exists) { exit(0); }

echo "COLUMNAS".PHP_EOL;
$r = $m->query('SHOW COLUMNS FROM ctacte');
while ($c = $r->fetch_assoc()) {
  echo $c['Field'].PHP_EOL;
}

echo "ULTIMOS_MOV_CLIENTE_17".PHP_EOL;
$q = $m->query("SELECT * FROM ctacte WHERE idCliente = 17 ORDER BY idMovimiento DESC LIMIT 10");
if (!$q) {
  echo 'ERR_QUERY: '.$m->error.PHP_EOL;
  exit(0);
}
while ($row = $q->fetch_assoc()) {
  echo json_encode($row, JSON_UNESCAPED_UNICODE).PHP_EOL;
}
?>

