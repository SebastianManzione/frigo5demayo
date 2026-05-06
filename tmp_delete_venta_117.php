<?php
require __DIR__ . '/sistema/clases/conexion.php';

$id = 117;

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT id, venta_id, id_pedido_prep, estado_cobro, total FROM balmanz_ventas WHERE id = :id LIMIT 1");
    $st->execute([':id' => $id]);
    $venta = $st->fetch(PDO::FETCH_ASSOC);

    if (!$venta) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'error' => 'No existe balmanz_ventas.id=117'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
        exit(1);
    }

    $ventaId = (string)$venta['venta_id'];

    $res = [
        'venta_encontrada' => $venta,
        'borrados' => [
            'balmanz_venta_pagos' => 0,
            'balmanz_ventas_detalles' => 0,
            'balmanz_ventas' => 0
        ]
    ];

    $d1 = $pdo->prepare("DELETE FROM balmanz_venta_pagos WHERE venta_id = :vid");
    $d1->execute([':vid' => $ventaId]);
    $res['borrados']['balmanz_venta_pagos'] = $d1->rowCount();

    $d2 = $pdo->prepare("DELETE FROM balmanz_ventas_detalles WHERE venta_id = :vid");
    $d2->execute([':vid' => $ventaId]);
    $res['borrados']['balmanz_ventas_detalles'] = $d2->rowCount();

    $d3 = $pdo->prepare("DELETE FROM balmanz_ventas WHERE id = :id");
    $d3->execute([':id' => $id]);
    $res['borrados']['balmanz_ventas'] = $d3->rowCount();

    $pdo->commit();

    $v = $pdo->prepare("SELECT COUNT(*) c FROM balmanz_ventas WHERE id = :id");
    $v->execute([':id' => $id]);
    $res['verificacion']['balmanz_ventas_id_117'] = (int)$v->fetchColumn();

    $v = $pdo->prepare("SELECT COUNT(*) c FROM balmanz_ventas_detalles WHERE venta_id = :vid");
    $v->execute([':vid' => $ventaId]);
    $res['verificacion']['balmanz_ventas_detalles_venta_id'] = (int)$v->fetchColumn();

    $v = $pdo->prepare("SELECT COUNT(*) c FROM balmanz_venta_pagos WHERE venta_id = :vid");
    $v->execute([':vid' => $ventaId]);
    $res['verificacion']['balmanz_venta_pagos_venta_id'] = (int)$v->fetchColumn();

    echo json_encode(['ok' => true] + $res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit(1);
}
