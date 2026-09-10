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

    $totalKgBalanza = 0.0;
    $totalKgPago = 0.0;
    $totalKgStock = 0.0;

    $itemsFormateados = array_map(static function ($item) use (&$totalKgBalanza, &$totalKgPago, &$totalKgStock) {
        $cantBalanza = round((float)($item['cantidadBalanza'] ?? $item['cantidad'] ?? 0), 3);
        $cantPago = round((float)($item['cantidadPago'] ?? $item['cantidadCorreccion'] ?? $item['cantidad'] ?? 0), 3);
        $cantStock = round((float)($item['cantidadStock'] ?? $cantPago), 3);
        $precio = round((float)($item['precioCostoResuelto'] ?? $item['precioCosto'] ?? 0), 2);
        $subtotal = round((float)($item['subtotalCosto'] ?? ($cantPago * $precio)), 2);

        $totalKgBalanza += $cantBalanza;
        $totalKgPago += $cantPago;
        $totalKgStock += $cantStock;

        return [
            'idItem' => (int)($item['idItem'] ?? 0),
            'idProducto' => (int)($item['idProducto'] ?? 0),
            'codigoProducto' => (string)($item['codigoProducto'] ?? ''),
            'nombreProducto' => (string)($item['nombreProducto'] ?? ''),
            'cantidad' => $cantPago,             // Cantidad liquidada al proveedor (Remito / Corregida)
            'cantidadPago' => $cantPago,         // Cantidad pago explícita
            'cantidadBalanza' => $cantBalanza,   // Cantidad física balanza
            'cantidadStock' => $cantStock,       // Cantidad ingresada a stock
            'esPagoMerma' => !empty($item['esPagoMerma']),
            'es_manual' => !empty($item['es_manual']) || (strtolower(trim((string)($item['origen_peso'] ?? ''))) === 'manual') ? 1 : 0,
            'origen_peso' => !empty($item['origen_peso']) ? (string)$item['origen_peso'] : (!empty($item['es_manual']) ? 'manual' : 'balanza'),
            'precioCosto' => $precio,
            'subtotalCosto' => $subtotal,
            'fecha' => (string)($item['timestamp'] ?? ''),
            'usuario' => (string)($item['usuario'] ?? ''),
            'ubicacion' => (string)($item['ubicacion'] ?? ''),
        ];
    }, $items);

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
            'pc_id' => (string)($lote['pc_id'] ?? ''),
            'observacion' => (string)($lote['observacion'] ?? ''),
            'fechaAlta' => (string)($lote['fechaAlta'] ?? ''),
            'fechaCierre' => (string)($lote['fechaCierre'] ?? ''),
            'fechaProcesado' => (string)($lote['fechaProcesado'] ?? ''),
            'ubicacion' => $ubicacion ? (string)($ubicacion['nombre'] ?? '') : (string)($lote['nombreUbicacion'] ?? ''),
        ],
        'totales' => [
            'cantidadTotal' => round((float)$totalKgPago, 3),
            'cantidadPagoTotal' => round((float)$totalKgPago, 3),
            'cantidadBalanzaTotal' => round((float)$totalKgBalanza, 3),
            'cantidadStockTotal' => round((float)$totalKgStock, 3),
            'totalCosto' => round((float)($totales['totalCosto'] ?? 0), 2),
            'cantidadItems' => (int)($totales['cantidadItems'] ?? count($items)),
        ],
        'items' => $itemsFormateados,
        'ingresos' => $itemsFormateados,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo cargar el detalle del lote: ' . $e->getMessage()]);
}
