<?php
$pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8','root','');
$pdo->exec("SET NAMES utf8");

$fixes = [
    530 => 'MARCELO IBAÑEZ',
    144 => 'B.ÑECA',
    504 => 'RICARDO OMAR CARREÑO',
    322 => 'CABAÑAS BATTI S.A',
    446 => 'MONTIEL Y CAÑUELAS',
    456 => 'MANUELA PÉDRAZA 3423',
    462 => 'FUEGOS NORTEÑOS S.R.L',
];

$stmt = $pdo->prepare("UPDATE clientes SET nombre=:nombre WHERE idCliente=:id");
foreach ($fixes as $id => $nombre) {
    $stmt->execute([':nombre' => $nombre, ':id' => $id]);
    echo "OK: $id | $nombre\n";
}

// Verificar
echo "\nVerificación:\n";
$rows = $pdo->query('SELECT idCliente, nombre FROM clientes WHERE idCliente IN (144,322,446,456,462,504,530) ORDER BY idCliente')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo $r['idCliente'] . ' | ' . $r['nombre'] . "\n";
}
