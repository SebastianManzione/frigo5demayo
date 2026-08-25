<?php
/**
 * ctrl_cancelar_pendiente.php
 * Cancela ventas pendientes o pedidos preparados.
 * Solo accesible para usuarios con rol != 5 (admin).
 */
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar autenticación y rol admin
if (empty($_SESSION['login']['idUsuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}
$rolUsuario = (int)($_SESSION['login']['rol'] ?? 5);
if ($rolUsuario === 5) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Solo un administrador puede cancelar ventas o pedidos pendientes.']);
    exit;
}

require_once __DIR__ . '/../clases/conexion.php';
require_once __DIR__ . '/../clases/pedidosPreparacion.php';

$action = trim($_POST['action'] ?? '');

try {

    switch ($action) {

        // ------------------------------------------------------------------
        case 'cancelar_venta':
            $ventaId = trim($_POST['venta_id'] ?? '');
            if ($ventaId === '') throw new InvalidArgumentException('venta_id requerido');

            $tieneIdPedido = false;
            try {
                $tieneIdPedido = (bool)$pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'")->fetch();
            } catch (Throwable $e) {
                $tieneIdPedido = false;
            }

            $sqlChk = $tieneIdPedido
                ? "SELECT estado_cobro, id_pedido_prep FROM balmanz_ventas WHERE venta_id = ? LIMIT 1"
                : "SELECT estado_cobro FROM balmanz_ventas WHERE venta_id = ? LIMIT 1";
            $chk = $pdo->prepare($sqlChk);
            $chk->execute([$ventaId]);
            $row = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('Venta no encontrada');
            if (!in_array($row['estado_cobro'], ['pendiente', 'parcial'], true)) {
                throw new RuntimeException('La venta no está en estado pendiente o parcial');
            }

            $idPedidoPrepVinculado = $tieneIdPedido ? (int)($row['id_pedido_prep'] ?? 0) : 0;

            $stmt = $pdo->prepare("UPDATE balmanz_ventas
                        SET estado_cobro = 'cancelado',
                            reservado_por_cajero_id = NULL,
                            reservado_por_cajero_nombre = NULL,
                            reservado_at = NULL
                        WHERE venta_id = ?");
            $stmt->execute([$ventaId]);

            // Si la venta venía de un pedido de cocina, cancelar también el pedido
            if ($idPedidoPrepVinculado > 0) {
                try {
                    pedidosPrepAsegurarEsquema($pdo);
                    pedidosPrepCancelar($pdo, $idPedidoPrepVinculado);
                } catch (Throwable $ignored) {
                    // La venta ya quedó cancelada; el sync periódico también limpia huérfanos
                }
            }

            echo json_encode([
                'success' => true,
                'venta_id' => $ventaId,
                'idPedidoPrep' => $idPedidoPrepVinculado > 0 ? $idPedidoPrepVinculado : null,
            ]);
            break;

        // ------------------------------------------------------------------
        case 'cancelar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $data = pedidosPrepCancelar($pdo, $idPedidoPrep);
                echo json_encode(['success' => true] + $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            } catch (RuntimeException $e) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'reactivar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $data = pedidosPrepReactivar($pdo, $idPedidoPrep);
                echo json_encode(['success' => true] + $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            } catch (RuntimeException $e) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no reconocida']);
    }

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
}
