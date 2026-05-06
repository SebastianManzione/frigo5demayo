<?php
$mysqli = new mysqli('localhost', 'root', '', 'frigo5demayo');
if ($mysqli->connect_error) {
    fwrite(STDERR, 'Conexion fallida: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$idCliente = 17; // maxi

echo "CLIENTE\n";
$resCli = $mysqli->query("SELECT idCliente, nombre, ctaCte, saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1");
if ($resCli && $resCli->num_rows > 0) {
    echo json_encode($resCli->fetch_assoc(), JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo "\nMETODOS (cuenta corriente)\n";
$resMet = $mysqli->query("SELECT id_metodo_pago, codigo, nombre, activo FROM balmanz_metodos_pago WHERE LOWER(codigo) IN ('cuenta_corriente','cta_cte','cuentacorriente') OR LOWER(nombre) LIKE '%cuenta corriente%'");
while ($r = $resMet->fetch_assoc()) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo "\nCOLUMNAS balmanz_venta_pagos\n";
$resCols = $mysqli->query("SHOW COLUMNS FROM balmanz_venta_pagos");
while ($r = $resCols->fetch_assoc()) {
    echo $r['Field'] . PHP_EOL;
}

echo "\nULTIMAS VENTAS CLIENTE\n";
$resV = $mysqli->query("SELECT id, venta_id, total, total_pagado, saldo_pendiente, estado_cobro, modo_venta, created_at FROM balmanz_ventas WHERE id_cliente = $idCliente ORDER BY id DESC LIMIT 10");
$ventas = [];
while ($r = $resV->fetch_assoc()) {
    $ventas[] = $r;
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo "\nPAGOS DE ESAS VENTAS\n";
if (!empty($ventas)) {
    $ids = array_map(function($v){ return "'" . $v['venta_id'] . "'"; }, $ventas);
    $idsSql = implode(',', $ids);
    $sqlPag = "SELECT vp.venta_id, vp.id_metodo_pago, mp.codigo, mp.nombre, vp.monto, vp.estado, vp.created_at\n"
        . "FROM balmanz_venta_pagos vp\n"
        . "LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago\n"
        . "WHERE vp.venta_id IN ($idsSql)\n"
        . "ORDER BY vp.created_at DESC LIMIT 50";
    $resPag = $mysqli->query($sqlPag);
    while ($r = $resPag->fetch_assoc()) {
        echo json_encode($r, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}
