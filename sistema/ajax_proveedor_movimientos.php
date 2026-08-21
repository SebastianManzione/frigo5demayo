<?php
$mantenimiento = true;
ob_start();
include('includes.php');
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit;
}

$idProveedor = isset($_GET['idProveedor']) ? (int)$_GET['idProveedor'] : 0;
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 15;
$limite = max(1, min(50, $limite));

if ($idProveedor <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'idProveedor invalido']);
    exit;
}

try {
    $stmtProv = $pdo->prepare("SELECT idProveedor, nombre, COALESCE(ctaCte, 0) AS ctaCte, COALESCE(saldoCtaCte, 0) AS saldoCtaCte FROM proveedores WHERE idProveedor = :id LIMIT 1");
    $stmtProv->execute([':id' => $idProveedor]);
    $proveedor = $stmtProv->fetch(PDO::FETCH_ASSOC);

    if (!$proveedor) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Proveedor no encontrado']);
        exit;
    }

    $stmtMov = $pdo->prepare("SELECT idMovimiento, debe, haber, concepto, id_lote, fecha FROM ctacte_proveedores WHERE idProveedor = :id ORDER BY fecha DESC, idMovimiento DESC LIMIT $limite");
    $stmtMov->execute([':id' => $idProveedor]);
    $movimientos = $stmtMov->fetchAll(PDO::FETCH_ASSOC);

    foreach ($movimientos as &$mov) {
        $debe = (float)($mov['debe'] ?? 0);
        $haber = (float)($mov['haber'] ?? 0);
        $concepto = trim((string)($mov['concepto'] ?? ''));
        $idLote = (int)($mov['id_lote'] ?? 0);

        if ($debe > 0 && $haber <= 0) {
            $tipo = $idLote > 0 || stripos($concepto, 'lote #') !== false ? 'Ingreso mercaderia' : 'Cargo proveedor';
        } elseif ($haber > 0 && $debe <= 0) {
            $tipo = 'Pago proveedor';
        } elseif ($debe > 0 && $haber > 0) {
            $tipo = 'Ingreso y pago';
        } else {
            $tipo = 'Ajuste';
        }

        if ($concepto === '' && $idLote > 0) {
            $concepto = 'Ingreso de mercaderia';
        } elseif ($concepto === '') {
            $concepto = 'Movimiento manual';
        }

        $mov['concepto'] = $concepto;
        $mov['tipo_label'] = $tipo;
        $mov['puede_ver_detalle'] = $idLote > 0;
        $mov['detalle_tipo'] = $idLote > 0 ? 'lote' : '';
        $mov['detalle_id'] = $idLote;
    }
    unset($mov);

    echo json_encode([
        'ok' => true,
        'proveedor' => [
            'idProveedor' => (int)$proveedor['idProveedor'],
            'nombre' => (string)($proveedor['nombre'] ?? ''),
            'ctaCte' => (int)($proveedor['ctaCte'] ?? 0),
            'saldoCtaCte' => round((float)($proveedor['saldoCtaCte'] ?? 0), 2),
        ],
        'movimientos' => $movimientos,
        'cta_url' => 'ctaCte_proveedor?idProveedor=' . (int)$proveedor['idProveedor'],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo cargar los movimientos: ' . $e->getMessage()]);
}
