<?php
$mantenimiento = true;
ob_start();
include('includes.php');
ob_end_clean();
require_once __DIR__ . '/clases/stockUbicaciones.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit;
}

$idProveedor = isset($_GET['idProveedor']) ? (int)$_GET['idProveedor'] : 0;
$idLote = isset($_GET['idLote']) ? (int)$_GET['idLote'] : 0;

if ($idProveedor <= 0 || $idLote <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Parametros invalidos']);
    exit;
}

try {
    asegurarEstructuraStockUbicaciones();

    $stmtProv = $pdo->prepare("SELECT idProveedor, nombre FROM proveedores WHERE idProveedor = :id LIMIT 1");
    $stmtProv->execute([':id' => $idProveedor]);
    $proveedor = $stmtProv->fetch(PDO::FETCH_ASSOC);
    if (!$proveedor) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Proveedor no encontrado']);
        exit;
    }

    $detalle = getLoteConItems($idLote, $idProveedor);
    if (!$detalle || empty($detalle['lote'])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Lote no encontrado']);
        exit;
    }

    $lote = $detalle['lote'];
    $items = is_array($detalle['items'] ?? null) ? $detalle['items'] : [];
    $totales = is_array($detalle['totales'] ?? null) ? $detalle['totales'] : ['cantidadTotal' => 0, 'totalCosto' => 0, 'cantidadItems' => 0];
    $idUbicacion = (int)($lote['idUbicacion'] ?? 0);
    $ubicacion = $idUbicacion > 0 ? getUbicacionStock($idUbicacion) : null;

    $stmtIngresos = $pdo->prepare("SELECT sim.idIngresoStock, sim.cantidad, sim.precioCosto, sim.fechaAlta,
                                           COALESCE(sim.detalle, '') AS detalle,
                                           COALESCE(p.nombre, CONCAT('Producto #', sim.idProducto)) AS producto,
                                           COALESCE(p.codProd, '') AS codigo,
                                           COALESCE(u.nombre, '') AS usuario,
                                           COALESCE(su.nombre, '') AS ubicacion
                                    FROM stock_ingresos_mercaderia sim
                                    LEFT JOIN productos p ON p.idProducto = sim.idProducto
                                    LEFT JOIN usuario u ON u.idUsuario = sim.idUsuario
                                    LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
                                    WHERE sim.idProveedor = :idProveedor
                                      AND sim.detalle = :detalleLote
                                    ORDER BY sim.idIngresoStock ASC");
    $stmtIngresos->execute([
        ':idProveedor' => $idProveedor,
        ':detalleLote' => 'Lote #' . $idLote,
    ]);
    $ingresos = $stmtIngresos->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'proveedor' => [
            'idProveedor' => (int)$proveedor['idProveedor'],
            'nombre' => (string)($proveedor['nombre'] ?? ''),
        ],
        'lote' => [
            'idLote' => (int)$lote['idLote'],
            'estado' => (string)($lote['estado'] ?? ''),
            'fuente_sistema' => (string)($lote['fuente_sistema'] ?? ''),
            'observacion' => (string)($lote['observacion'] ?? ''),
            'fechaAlta' => (string)($lote['fechaAlta'] ?? ''),
            'fechaCierre' => (string)($lote['fechaCierre'] ?? ''),
            'fechaProcesado' => (string)($lote['fechaProcesado'] ?? ''),
            'ubicacion' => $ubicacion ? (string)($ubicacion['nombre'] ?? '') : '',
        ],
        'totales' => [
            'cantidadTotal' => round((float)($totales['cantidadTotal'] ?? 0), 3),
            'totalCosto' => round((float)($totales['totalCosto'] ?? 0), 2),
            'cantidadItems' => (int)($totales['cantidadItems'] ?? count($items)),
        ],
        'items' => array_map(static function ($item) {
            return [
                'idItem' => (int)($item['idItem'] ?? 0),
                'idProducto' => (int)($item['idProducto'] ?? 0),
                'codigoProducto' => (string)($item['codigoProducto'] ?? ''),
                'nombreProducto' => (string)($item['nombreProducto'] ?? ''),
                'cantidad' => round((float)($item['cantidad'] ?? 0), 3),
                'precioCosto' => round((float)($item['precioCostoResuelto'] ?? 0), 2),
                'subtotalCosto' => round((float)($item['subtotalCosto'] ?? 0), 2),
            ];
        }, $items),
        'ingresos' => array_map(static function ($ingreso) {
            return [
                'idIngresoStock' => (int)($ingreso['idIngresoStock'] ?? 0),
                'producto' => (string)($ingreso['producto'] ?? ''),
                'codigo' => (string)($ingreso['codigo'] ?? ''),
                'cantidad' => round((float)($ingreso['cantidad'] ?? 0), 3),
                'precioCosto' => round((float)($ingreso['precioCosto'] ?? 0), 2),
                'fechaAlta' => (string)($ingreso['fechaAlta'] ?? ''),
                'usuario' => (string)($ingreso['usuario'] ?? ''),
                'ubicacion' => (string)($ingreso['ubicacion'] ?? ''),
                'detalle' => (string)($ingreso['detalle'] ?? ''),
            ];
        }, $ingresos),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo cargar el detalle del lote: ' . $e->getMessage()]);
}
