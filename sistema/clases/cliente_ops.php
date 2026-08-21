<?php
/**
 * Operaciones de baja de clientes (desactivar / borrar definitivo).
 */

/**
 * @return string[] motivos; vacío = se puede borrar
 */
function motivosBloqueoEliminarCliente(int $idCliente): array {
    require __DIR__ . '/conexion.php';
    $motivos = [];
    $id = (int)$idCliente;
    if ($id <= 0) {
        return ['Cliente inválido'];
    }
    if ($id === 1) {
        return ['El cliente #1 no se puede eliminar (reservado del sistema)'];
    }

    $cli = $pdo->prepare('SELECT saldoCtaCte FROM clientes WHERE idCliente = ? LIMIT 1');
    $cli->execute([$id]);
    $row = $cli->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['Cliente no encontrado'];
    }
    if (abs((float)($row['saldoCtaCte'] ?? 0)) > 0.009) {
        $motivos[] = 'Tiene saldo de cuenta corriente distinto de cero';
    }

    $checks = [
        ['ctacte', 'idCliente', 'movimientos de cuenta corriente'],
        ['cobros_clientes', 'idCliente', 'cobros registrados'],
        ['ventas', 'idCliente', 'ventas'],
        ['pedidos_preparacion', 'idCliente', 'pedidos de preparación'],
    ];

    $checksOpcionales = [
        ['balmanz_ventas', 'id_cliente', 'ventas de balanza/caja'],
        ['ventas_chofer', 'id_cliente', 'ventas de chofer'],
    ];

    foreach ($checks as [$tabla, $col, $label]) {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM {$tabla} WHERE {$col} = ?");
            $st->execute([$id]);
            $n = (int)$st->fetchColumn();
            if ($n > 0) {
                $motivos[] = "Tiene {$n} {$label}";
            }
        } catch (Throwable $e) {
            // tabla ausente
        }
    }

    foreach ($checksOpcionales as [$tabla, $col, $label]) {
        try {
            $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($tabla));
            if (!$st || $st->rowCount() === 0) {
                continue;
            }
            $st2 = $pdo->prepare("SELECT COUNT(*) FROM {$tabla} WHERE {$col} = ?");
            $st2->execute([$id]);
            $n = (int)$st2->fetchColumn();
            if ($n > 0) {
                $motivos[] = "Tiene {$n} {$label}";
            }
        } catch (Throwable $e) {
            // ignorar
        }
    }

    return $motivos;
}

function eliminarClienteDefinitivo(int $idCliente): void {
    require __DIR__ . '/conexion.php';
    $id = (int)$idCliente;
    $motivos = motivosBloqueoEliminarCliente($id);
    if (!empty($motivos)) {
        throw new Exception('No se puede eliminar: ' . implode('; ', $motivos) . '. Usá desactivar, o fusioná el historial antes.');
    }

    $pdo->beginTransaction();
    try {
        foreach ([
            ['producto_precio_cliente', 'idCliente'],
            ['vehiculo_cliente', 'idCliente'],
        ] as [$tabla, $col]) {
            try {
                $st = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($tabla));
                if ($st && $st->rowCount() > 0) {
                    $del = $pdo->prepare("DELETE FROM {$tabla} WHERE {$col} = ?");
                    $del->execute([$id]);
                }
            } catch (Throwable $e) {
                // seguir
            }
        }

        $delCli = $pdo->prepare('DELETE FROM clientes WHERE idCliente = ? LIMIT 1');
        $delCli->execute([$id]);
        if ($delCli->rowCount() < 1) {
            throw new Exception('No se eliminó el registro del cliente');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
