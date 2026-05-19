<?php
$mantenimiento = true;
ob_start();
include('includes.php');
ob_end_clean();
require __DIR__ . '/clases/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit;
}

function normalizarOrigenVentaProducto($origen, $esReparto = false) {
    if ($esReparto) {
        return 'Reparto';
    }

    $origen = strtolower(trim((string)$origen));
    if ($origen === 'cajero_balmanz') {
        return 'Cajero';
    }
    if ($origen === 'reparto') {
        return 'Reparto';
    }
    if ($origen === 'web') {
        return 'Web';
    }
    if ($origen === 'vendedor') {
        return 'Vendedor';
    }
    if ($origen === 'manual') {
        return 'Manual';
    }
    return $origen !== '' ? ucfirst($origen) : 'Mostrador';
}

$idProducto = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
if ($idProducto <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'idProducto inválido']);
    exit;
}

$producto = getProducto($idProducto);
if (!$producto) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado']);
    exit;
}

try {
    $joinBalmanz = '';
    $joinReparto = '';
    $selectBalmanz = "COALESCE(NULLIF(u.nombre, ''), '') AS vendedor, '' AS cajero, COALESCE(NULLIF(v.origen, ''), 'manual') AS origen_base, '' AS reparto_chofer, '' AS reparto_vehiculo";

    if (existeTablaSistemaVentas($pdo, 'balmanz_ventas')) {
        $colNombreCajero = existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'nombre_cajero_cobro');
        $selectBalmanz = "COALESCE(NULLIF(bv.vendedor_cierre, ''), COALESCE(u.nombre, '')) AS vendedor, "
            . ($colNombreCajero
                ? "COALESCE(NULLIF(bv.nombre_cajero_cobro, ''), '') AS cajero, "
                : "'' AS cajero, ")
            . "COALESCE(NULLIF(v.origen, ''), 'vendedor') AS origen_base, '' AS reparto_chofer, '' AS reparto_vehiculo";
        $joinBalmanz = "\n            LEFT JOIN balmanz_ventas bv ON bv.venta_id COLLATE utf8mb4_unicode_ci = v.codVenta COLLATE utf8mb4_unicode_ci";

        if (existeTablaSistemaVentas($pdo, 'ventas_chofer')) {
            $joinReparto = "\n            LEFT JOIN (\n                SELECT MAX(idVentaConductor) AS idVentaConductor, venta_id_balmanz\n                FROM ventas_chofer\n                WHERE venta_id_balmanz IS NOT NULL AND TRIM(venta_id_balmanz) <> ''\n                GROUP BY venta_id_balmanz\n            ) vcl ON vcl.venta_id_balmanz COLLATE utf8mb4_unicode_ci = bv.venta_id COLLATE utf8mb4_unicode_ci\n            LEFT JOIN ventas_chofer vc ON vc.idVentaConductor = vcl.idVentaConductor\n            LEFT JOIN usuario ur ON ur.idUsuario = vc.idUsuarioChofer\n            LEFT JOIN vehiculos vh ON vh.idVehiculo = vc.idVehiculo";
            $selectBalmanz = "COALESCE(NULLIF(bv.vendedor_cierre, ''), COALESCE(u.nombre, '')) AS vendedor, "
                . ($colNombreCajero
                    ? "COALESCE(NULLIF(bv.nombre_cajero_cobro, ''), '') AS cajero, "
                    : "'' AS cajero, ")
                . "COALESCE(NULLIF(v.origen, ''), 'vendedor') AS origen_base, COALESCE(NULLIF(ur.nombre, ''), '') AS reparto_chofer, COALESCE(NULLIF(vh.patente, ''), NULLIF(vh.descripcion, ''), '') AS reparto_vehiculo";
        }
    }

    $sql = "SELECT
                v.idVenta,
                COALESCE(NULLIF(v.codVenta, ''), CONCAT('V-', v.idVenta)) AS codVenta,
                DATE_FORMAT(v.fechaAlta, '%d/%m/%Y %H:%i') AS fecha,
                COALESCE(vd.cantidad, 0) AS cantidad,
                COALESCE(vd.precio, 0) AS precio,
                COALESCE(vd.totalLinea, COALESCE(vd.precio, 0) * COALESCE(vd.cantidad, 0)) AS totalLinea,
                $selectBalmanz
            FROM venta_detalle vd
            INNER JOIN ventas v ON v.idVenta = vd.idVenta
            LEFT JOIN usuario u ON u.idUsuario = v.idUsuario
            $joinBalmanz
            $joinReparto
            WHERE vd.idProducto = :idProducto
            ORDER BY v.fechaAlta DESC, v.idVenta DESC, vd.idVentaDetalle DESC
            LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':idProducto' => $idProducto]);
    $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $cantidadTotal = 0.0;
    $totalFacturado = 0.0;
    foreach ($ventas as $venta) {
        $cantidadTotal += (float)($venta['cantidad'] ?? 0);
        $totalFacturado += (float)($venta['totalLinea'] ?? 0);
    }

    foreach ($ventas as &$venta) {
        $repartoChofer = trim((string)($venta['reparto_chofer'] ?? ''));
        $repartoVehiculo = trim((string)($venta['reparto_vehiculo'] ?? ''));
        $esReparto = $repartoChofer !== '' || $repartoVehiculo !== '' || strtolower(trim((string)($venta['origen_base'] ?? ''))) === 'reparto';

        $venta['vendedor'] = trim((string)($venta['vendedor'] ?? ''));

        $venta['cajero'] = trim((string)($venta['cajero'] ?? ''));
        $venta['origen_label'] = normalizarOrigenVentaProducto($venta['origen_base'] ?? '', $esReparto);
        $venta['reparto'] = $repartoChofer !== ''
            ? $repartoChofer . ($repartoVehiculo !== '' ? ' · ' . $repartoVehiculo : '')
            : ($repartoVehiculo !== '' ? $repartoVehiculo : '');

        unset($venta['origen_base'], $venta['reparto_chofer'], $venta['reparto_vehiculo']);
    }
    unset($venta);

    echo json_encode([
        'ok' => true,
        'producto' => [
            'idProducto' => (int)$producto['idProducto'],
            'nombre' => (string)($producto['nombre'] ?? ''),
            'codProd' => (string)($producto['codProd'] ?? ''),
        ],
        'resumen' => [
            'cantidadTotal' => round($cantidadTotal, 2),
            'totalFacturado' => round($totalFacturado, 2),
        ],
        'ventas' => $ventas,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar el historial: ' . $e->getMessage()]);
}