<?php
/**
 * ctrl_cancelar_pendiente.php
 * Cancela, elimina o purga ventas pendientes y pedidos de preparación.
 * Accesible para usuarios autenticados en el sistema.
 */
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar autenticación
if (empty($_SESSION['login']['idUsuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../clases/conexion.php';
require_once __DIR__ . '/../clases/pedidosPreparacion.php';

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');

try {

    switch ($action) {

        // ------------------------------------------------------------------
        case 'cancelar_venta':
            $ventaId = trim($_POST['venta_id'] ?? '');
            $borrarDefinitivo = !empty($_POST['borrar']);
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
            if (!in_array($row['estado_cobro'], ['pendiente', 'parcial', 'cancelado'], true)) {
                throw new RuntimeException('La venta no está en estado pendiente o parcial');
            }

            $idPedidoPrepVinculado = $tieneIdPedido ? (int)($row['id_pedido_prep'] ?? 0) : 0;

            $pdo->beginTransaction();

            if ($idPedidoPrepVinculado > 0) {
                try {
                    pedidosPrepAsegurarEsquema($pdo);
                    if ($borrarDefinitivo) {
                        pedidosPrepEliminar($pdo, $idPedidoPrepVinculado);
                    } else {
                        pedidosPrepCancelar($pdo, $idPedidoPrepVinculado);
                    }
                } catch (Throwable $ignored) {}
            }

            if ($borrarDefinitivo) {
                $pdo->prepare("DELETE FROM balmanz_venta_pagos WHERE venta_id = ?")->execute([$ventaId]);
                $pdo->prepare("DELETE FROM balmanz_ventas_detalles WHERE venta_id = ?")->execute([$ventaId]);
                try {
                    $pdo->prepare("DELETE FROM balmanz_venta_cambios WHERE venta_id = ?")->execute([$ventaId]);
                } catch (Throwable $e) {}
                $pdo->prepare("DELETE FROM balmanz_ventas WHERE venta_id = ?")->execute([$ventaId]);
            } else {
                $stmt = $pdo->prepare("UPDATE balmanz_ventas
                            SET estado_cobro = 'cancelado',
                                reservado_por_cajero_id = NULL,
                                reservado_por_cajero_nombre = NULL,
                                reservado_at = NULL
                            WHERE venta_id = ?");
                $stmt->execute([$ventaId]);
            }

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'venta_id' => $ventaId,
                'borrado' => $borrarDefinitivo,
                'idPedidoPrep' => $idPedidoPrepVinculado > 0 ? $idPedidoPrepVinculado : null,
            ]);
            break;

        // ------------------------------------------------------------------
        case 'cancelar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            $borrarDefinitivo = !empty($_POST['borrar']);
            try {
                pedidosPrepAsegurarEsquema($pdo);
                if ($borrarDefinitivo) {
                    $data = pedidosPrepEliminar($pdo, $idPedidoPrep);
                } else {
                    $data = pedidosPrepCancelar($pdo, $idPedidoPrep);
                }
                echo json_encode(['success' => true] + $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            } catch (RuntimeException $e) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        // ------------------------------------------------------------------
        case 'borrar_pedido':
        case 'eliminar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $data = pedidosPrepEliminar($pdo, $idPedidoPrep);
                echo json_encode(['success' => true] + $data);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            } catch (RuntimeException $e) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        // ------------------------------------------------------------------
        case 'borrar_cancelados':
        case 'purgar_cancelados':
            try {
                $data = pedidosPrepPurgarCancelados($pdo);
                echo json_encode(['success' => true] + $data);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error al purgar cancelados: ' . $e->getMessage()]);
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
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
}
