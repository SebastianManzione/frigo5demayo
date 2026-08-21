<?php
/**
 * entregaLocal.php — Cola de entrega de mostrador (tablet) + historial.
 * Depende de helpers en pedidosPreparacion.php
 */

require_once __DIR__ . '/pedidosPreparacion.php';

/**
 * Formatea minutos como "12 min" o "1h 05m".
 */
function entregaLocalFormatearMinutos(?int $minutos): string
{
    if ($minutos === null || $minutos < 0) {
        return '-';
    }
    if ($minutos < 60) {
        return $minutos . ' min';
    }
    $h = intdiv($minutos, 60);
    $m = $minutos % 60;
    return $h . 'h ' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . 'm';
}

/**
 * Diferencia en minutos entre dos DATETIME de negocio (Argentina),
 * sin depender del timezone de PHP (php.ini a veces está en Europa).
 */
function entregaLocalDiffMinutos(?string $desde, ?string $hasta = null): ?int
{
    $desde = trim((string)$desde);
    if ($desde === '') {
        return null;
    }
    try {
        $tz = new DateTimeZone('America/Argentina/Buenos_Aires');
        $d = new DateTime($desde, $tz);
        $hasta = trim((string)$hasta);
        $h = ($hasta !== '') ? new DateTime($hasta, $tz) : new DateTime('now', $tz);
        return max(0, (int)floor(($h->getTimestamp() - $d->getTimestamp()) / 60));
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Cola de pedidos/ventas listos para entregar (tablet).
 */
function entregaLocalObtenerListos(PDO $pdo, int $limite = 80): array
{
    pedidosPrepAsegurarEsquema($pdo);
    pedidosPrepSincronizarVendidosDesdeVentas($pdo);
    $limite = max(10, min(200, $limite));
    $modo = entregaLocalModo($pdo);
    $items = [];

    $tieneVentaPrep = pedidosPrepTieneColumnaVentaPrep($pdo);
    if ($tieneVentaPrep) {
        $sql = "
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.estado, p.total, p.fechaAlta, p.fechaPreparado,
                   p.entregado_at, p.entregado_por_nombre, p.minutos_cobro_entrega,
                   v.venta_id, v.estado_cobro, v.total_pagado, v.cobrado_at,
                   v.nombre_cajero_cobro, v.id AS numero_venta,
                   'prep' AS origen_entrega
            FROM pedidos_preparacion p
            LEFT JOIN (
                SELECT vv.id_pedido_prep, vv.venta_id, vv.estado_cobro, vv.total_pagado, vv.cobrado_at,
                       vv.nombre_cajero_cobro, vv.id
                FROM balmanz_ventas vv
                INNER JOIN (
                    SELECT id_pedido_prep, MAX(id) AS max_id
                    FROM balmanz_ventas
                    WHERE id_pedido_prep IS NOT NULL AND id_pedido_prep > 0
                    GROUP BY id_pedido_prep
                ) ult ON ult.max_id = vv.id
            ) v ON v.id_pedido_prep = p.idPedidoPrep
            WHERE p.estado = 'listo_para_entregar'
            ORDER BY COALESCE(v.cobrado_at, p.fechaPreparado, p.fechaAlta) ASC
            LIMIT $limite
        ";
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        pedidosPrepAdjuntarDetalle($pdo, $rows);
        foreach ($rows as $p) {
            $cobradoAt = (string)($p['cobrado_at'] ?? $p['fechaPreparado'] ?? $p['fechaAlta'] ?? '');
            $p['espera_min'] = pedidosPrepMinutosDesde($cobradoAt);
            $p['espera_txt'] = entregaLocalFormatearMinutos($p['espera_min']);
            $p['cobrado_por'] = trim((string)($p['nombre_cajero_cobro'] ?? '')) ?: '-';
            $items[] = $p;
        }
    } else {
        $rows = $pdo->query("
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.estado, p.total, p.fechaAlta, p.fechaPreparado,
                   p.entregado_at, p.entregado_por_nombre, p.minutos_cobro_entrega,
                   '' AS venta_id, 'pagado' AS estado_cobro, p.total AS total_pagado,
                   p.fechaPreparado AS cobrado_at, '' AS nombre_cajero_cobro,
                   NULL AS numero_venta, 'prep' AS origen_entrega
            FROM pedidos_preparacion p
            WHERE p.estado = 'listo_para_entregar'
            ORDER BY COALESCE(p.fechaPreparado, p.fechaAlta) ASC
            LIMIT $limite
        ")->fetchAll(PDO::FETCH_ASSOC);
        pedidosPrepAdjuntarDetalle($pdo, $rows);
        foreach ($rows as $p) {
            $cobradoAt = (string)($p['cobrado_at'] ?? $p['fechaPreparado'] ?? $p['fechaAlta'] ?? '');
            $p['espera_min'] = pedidosPrepMinutosDesde($cobradoAt);
            $p['espera_txt'] = entregaLocalFormatearMinutos($p['espera_min']);
            $p['cobrado_por'] = '-';
            $items[] = $p;
        }
    }

    if ($modo === 'todas_caja') {
        try {
            $sqlB = "
                SELECT NULL AS idPedidoPrep, COALESCE(v.venta_id, CONCAT('#', v.id)) AS codPedido,
                       COALESCE(NULLIF(TRIM(v.nombre_cliente), ''), 'Cliente') AS nombreCliente,
                       '' AS observaciones, COALESCE(v.modo_venta, 'minorista') AS tipoPrecio,
                       'listo_para_entregar' AS estado,
                       COALESCE(v.total, 0) AS total, v.created_at AS fechaAlta,
                       v.cobrado_at AS fechaPreparado,
                       v.entregado_at, v.entregado_por_nombre, NULL AS minutos_cobro_entrega,
                       v.venta_id, v.estado_cobro, v.total_pagado, v.cobrado_at,
                       v.nombre_cajero_cobro, v.id AS numero_venta,
                       'venta' AS origen_entrega
                FROM balmanz_ventas v
                WHERE LOWER(TRIM(COALESCE(v.estado_cobro, ''))) = 'pagado'
                  AND LOWER(TRIM(COALESCE(v.estado_entrega_local, 'ninguno'))) = 'listo_para_entregar'
                  AND (v.id_pedido_prep IS NULL OR v.id_pedido_prep = 0)
                ORDER BY COALESCE(v.cobrado_at, v.created_at) ASC
                LIMIT $limite
            ";
            $rowsB = $pdo->query($sqlB)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rowsB as $v) {
                $v['detalle'] = [];
                $cobradoAt = (string)($v['cobrado_at'] ?? $v['fechaAlta'] ?? '');
                $v['espera_min'] = pedidosPrepMinutosDesde($cobradoAt);
                $v['espera_txt'] = entregaLocalFormatearMinutos($v['espera_min']);
                $v['cobrado_por'] = trim((string)($v['nombre_cajero_cobro'] ?? '')) ?: '-';
                $items[] = $v;
            }
        } catch (Throwable $e) {
        }
    }

    usort($items, static function ($a, $b) {
        $ta = strtotime((string)($a['cobrado_at'] ?? $a['fechaAlta'] ?? '')) ?: 0;
        $tb = strtotime((string)($b['cobrado_at'] ?? $b['fechaAlta'] ?? '')) ?: 0;
        return $ta <=> $tb;
    });

    return [
        'modo' => $modo,
        'items' => array_slice($items, 0, $limite),
        'cantidad' => count($items),
        'actualizado' => date('c'),
    ];
}

/**
 * Marca un pedido (prep) o venta (modo B) como entregado.
 */
function entregaLocalMarcarEntregado(
    PDO $pdo,
    int $idPedidoPrep,
    string $ventaId,
    int $idUsuario,
    string $nombreUsuario
): array {
    pedidosPrepAsegurarEsquema($pdo);
    $idUsuario = max(0, $idUsuario);
    $nombreUsuario = trim($nombreUsuario);
    if ($nombreUsuario === '') {
        $nombreUsuario = 'Operador';
    }

    if ($idPedidoPrep > 0) {
        $stmt = $pdo->prepare("SELECT idPedidoPrep, estado FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
        $stmt->execute([$idPedidoPrep]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido) {
            return ['exito' => false, 'mensaje' => 'Pedido no encontrado'];
        }
        $estado = (string)($pedido['estado'] ?? '');
        if ($estado === 'entregado') {
            return ['exito' => true, 'mensaje' => 'Ya estaba entregado', 'estado' => 'entregado'];
        }
        if ($estado !== 'listo_para_entregar' && $estado !== 'vendido') {
            return ['exito' => false, 'mensaje' => 'El pedido no está listo para entregar'];
        }

        $cobradoAt = null;
        if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
            $stV = $pdo->prepare("
                SELECT cobrado_at FROM balmanz_ventas
                WHERE id_pedido_prep = ?
                ORDER BY id DESC LIMIT 1
            ");
            $stV->execute([$idPedidoPrep]);
            $cobradoAt = $stV->fetchColumn() ?: null;
        }

        $minutos = null;
        if ($cobradoAt) {
            // Calcular con NOW() de MySQL para alinear con entregado_at = NOW()
            try {
                $stM = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, :c, NOW())');
                $stM->execute([':c' => (string)$cobradoAt]);
                $raw = $stM->fetchColumn();
                if ($raw !== false && $raw !== null) {
                    $minutos = max(0, (int)$raw);
                }
            } catch (Throwable $e) {
                $minutos = entregaLocalDiffMinutos((string)$cobradoAt);
            }
        }

        $upd = $pdo->prepare("
            UPDATE pedidos_preparacion
            SET estado = 'entregado',
                entregado_at = NOW(),
                entregado_por_id = :uid,
                entregado_por_nombre = :unom,
                minutos_cobro_entrega = :mins
            WHERE idPedidoPrep = :id
              AND estado IN ('listo_para_entregar', 'vendido')
        ");
        $upd->execute([
            ':uid' => $idUsuario > 0 ? $idUsuario : null,
            ':unom' => $nombreUsuario,
            ':mins' => $minutos,
            ':id' => $idPedidoPrep,
        ]);

        try {
            if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
                $pdo->prepare("
                    UPDATE balmanz_ventas
                    SET estado_entrega_local = 'entregado',
                        entregado_at = NOW(),
                        entregado_por_id = ?,
                        entregado_por_nombre = ?
                    WHERE id_pedido_prep = ?
                ")->execute([$idUsuario > 0 ? $idUsuario : null, $nombreUsuario, $idPedidoPrep]);
            }
        } catch (Throwable $e) {
        }

        return [
            'exito' => true,
            'mensaje' => 'Entregado',
            'estado' => 'entregado',
            'idPedidoPrep' => $idPedidoPrep,
            'entregado_por_nombre' => $nombreUsuario,
            'minutos_cobro_entrega' => $minutos,
            'minutos_txt' => entregaLocalFormatearMinutos($minutos),
        ];
    }

    $ventaId = trim($ventaId);
    if ($ventaId === '') {
        return ['exito' => false, 'mensaje' => 'idPedidoPrep o venta_id requerido'];
    }
    if (!entregaLocalIncluyeTodasVentas($pdo)) {
        return ['exito' => false, 'mensaje' => 'Modo entrega solo preparación: esta venta no tiene pedido'];
    }

    $st = $pdo->prepare("
        SELECT id, venta_id, estado_cobro, estado_entrega_local, cobrado_at, id_pedido_prep
        FROM balmanz_ventas WHERE venta_id = ? LIMIT 1
    ");
    $st->execute([$ventaId]);
    $venta = $st->fetch(PDO::FETCH_ASSOC);
    if (!$venta) {
        return ['exito' => false, 'mensaje' => 'Venta no encontrada'];
    }
    if ((int)($venta['id_pedido_prep'] ?? 0) > 0) {
        return entregaLocalMarcarEntregado($pdo, (int)$venta['id_pedido_prep'], '', $idUsuario, $nombreUsuario);
    }
    if (strtolower(trim((string)$venta['estado_cobro'])) !== 'pagado') {
        return ['exito' => false, 'mensaje' => 'La venta no está pagada'];
    }
    $estEnt = strtolower(trim((string)($venta['estado_entrega_local'] ?? 'ninguno')));
    if ($estEnt === 'entregado') {
        return ['exito' => true, 'mensaje' => 'Ya estaba entregado', 'estado' => 'entregado'];
    }
    if ($estEnt !== 'listo_para_entregar') {
        return ['exito' => false, 'mensaje' => 'La venta no está en cola de entrega'];
    }

    $minutos = null;
    $cobradoAt = (string)($venta['cobrado_at'] ?? '');
    if ($cobradoAt !== '') {
        try {
            $stM = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, :c, NOW())');
            $stM->execute([':c' => $cobradoAt]);
            $raw = $stM->fetchColumn();
            if ($raw !== false && $raw !== null) {
                $minutos = max(0, (int)$raw);
            }
        } catch (Throwable $e) {
            $minutos = entregaLocalDiffMinutos($cobradoAt);
        }
    }

    $pdo->prepare("
        UPDATE balmanz_ventas
        SET estado_entrega_local = 'entregado',
            entregado_at = NOW(),
            entregado_por_id = ?,
            entregado_por_nombre = ?
        WHERE venta_id = ?
    ")->execute([$idUsuario > 0 ? $idUsuario : null, $nombreUsuario, $ventaId]);

    return [
        'exito' => true,
        'mensaje' => 'Entregado',
        'estado' => 'entregado',
        'venta_id' => $ventaId,
        'entregado_por_nombre' => $nombreUsuario,
        'minutos_cobro_entrega' => $minutos,
        'minutos_txt' => entregaLocalFormatearMinutos($minutos),
    ];
}

/**
 * Historial de entregas (prep + opcional modo B).
 */
function entregaLocalObtenerHistorial(
    PDO $pdo,
    string $desde,
    string $hasta,
    string $estado = 'todos',
    string $busqueda = '',
    int $limite = 200
): array {
    pedidosPrepAsegurarEsquema($pdo);
    $desde = pedidosPrepNormalizarFechaProgramada($desde);
    $hasta = pedidosPrepNormalizarFechaProgramada($hasta);
    if ($desde > $hasta) {
        $tmp = $desde;
        $desde = $hasta;
        $hasta = $tmp;
    }
    $estado = strtolower(trim($estado));
    if (!in_array($estado, ['todos', 'listo_para_entregar', 'entregado'], true)) {
        $estado = 'todos';
    }
    $busqueda = trim($busqueda);
    $limite = max(20, min(500, $limite));
    $modo = entregaLocalModo($pdo);
    $items = [];

    $params = [':desde' => $desde, ':hasta' => $hasta];
    $where = ["DATE(COALESCE(v.cobrado_at, p.fechaPreparado, p.fechaAlta)) BETWEEN :desde AND :hasta"];
    if ($estado === 'todos') {
        $where[] = "p.estado IN ('listo_para_entregar', 'entregado')";
    } else {
        $where[] = 'p.estado = :estado';
        $params[':estado'] = $estado;
    }
    if ($busqueda !== '') {
        $where[] = '(p.codPedido LIKE :q OR p.nombreCliente LIKE :q OR CAST(p.idPedidoPrep AS CHAR) LIKE :q)';
        $params[':q'] = '%' . $busqueda . '%';
    }
    $whereSql = implode(' AND ', $where);

    if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
        $sql = "
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.estado, p.total,
                   p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado, p.entregado_at, p.entregado_por_id,
                   p.entregado_por_nombre, p.minutos_cobro_entrega,
                   v.venta_id, v.cobrado_at, v.nombre_cajero_cobro, v.total_pagado,
                   v.id AS numero_venta, 'prep' AS origen_entrega
            FROM pedidos_preparacion p
            LEFT JOIN (
                SELECT vv.id_pedido_prep, vv.venta_id, vv.cobrado_at, vv.nombre_cajero_cobro,
                       vv.total_pagado, vv.id
                FROM balmanz_ventas vv
                INNER JOIN (
                    SELECT id_pedido_prep, MAX(id) AS max_id
                    FROM balmanz_ventas
                    WHERE id_pedido_prep IS NOT NULL AND id_pedido_prep > 0
                    GROUP BY id_pedido_prep
                ) ult ON ult.max_id = vv.id
            ) v ON v.id_pedido_prep = p.idPedidoPrep
            WHERE $whereSql
            ORDER BY COALESCE(p.entregado_at, v.cobrado_at, p.fechaPreparado) DESC
            LIMIT $limite
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $whereLegacy = ["DATE(COALESCE(p.fechaPreparado, p.fechaAlta)) BETWEEN :desde AND :hasta"];
        if ($estado === 'todos') {
            $whereLegacy[] = "p.estado IN ('listo_para_entregar', 'entregado')";
        } else {
            $whereLegacy[] = 'p.estado = :estado';
        }
        if ($busqueda !== '') {
            $whereLegacy[] = '(p.codPedido LIKE :q OR p.nombreCliente LIKE :q)';
        }
        $sql = "
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.estado, p.total,
                   p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado, p.entregado_at, p.entregado_por_id,
                   p.entregado_por_nombre, p.minutos_cobro_entrega,
                   '' AS venta_id, p.fechaPreparado AS cobrado_at, '' AS nombre_cajero_cobro,
                   p.total AS total_pagado, NULL AS numero_venta, 'prep' AS origen_entrega
            FROM pedidos_preparacion p
            WHERE " . implode(' AND ', $whereLegacy) . "
            ORDER BY COALESCE(p.entregado_at, p.fechaPreparado) DESC
            LIMIT $limite
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($modo === 'todas_caja') {
        try {
            $paramsB = [':desde' => $desde, ':hasta' => $hasta];
            $whereB = [
                "DATE(COALESCE(v.cobrado_at, v.created_at)) BETWEEN :desde AND :hasta",
                "(v.id_pedido_prep IS NULL OR v.id_pedido_prep = 0)",
                "LOWER(TRIM(COALESCE(v.estado_cobro,''))) = 'pagado'",
            ];
            if ($estado === 'todos') {
                $whereB[] = "LOWER(TRIM(COALESCE(v.estado_entrega_local,'ninguno'))) IN ('listo_para_entregar','entregado')";
            } else {
                $whereB[] = "LOWER(TRIM(COALESCE(v.estado_entrega_local,'ninguno'))) = :estado";
                $paramsB[':estado'] = $estado;
            }
            if ($busqueda !== '') {
                $whereB[] = '(v.venta_id LIKE :q OR v.nombre_cliente LIKE :q OR CAST(v.id AS CHAR) LIKE :q)';
                $paramsB[':q'] = '%' . $busqueda . '%';
            }
            $sqlB = "
                SELECT NULL AS idPedidoPrep, COALESCE(v.venta_id, CONCAT('#', v.id)) AS codPedido,
                       COALESCE(NULLIF(TRIM(v.nombre_cliente), ''), 'Cliente') AS nombreCliente,
                       CASE WHEN LOWER(TRIM(COALESCE(v.estado_entrega_local,''))) = 'entregado'
                            THEN 'entregado' ELSE 'listo_para_entregar' END AS estado,
                       COALESCE(v.total, 0) AS total, v.created_at AS fechaAlta,
                       NULL AS fechaInicioPrep, v.cobrado_at AS fechaPreparado, v.entregado_at, v.entregado_por_id,
                       v.entregado_por_nombre,
                       CASE WHEN v.entregado_at IS NOT NULL AND v.cobrado_at IS NOT NULL
                            THEN TIMESTAMPDIFF(MINUTE, v.cobrado_at, v.entregado_at) ELSE NULL END AS minutos_cobro_entrega,
                       v.venta_id, v.cobrado_at, v.nombre_cajero_cobro, v.total_pagado,
                       v.id AS numero_venta, 'venta' AS origen_entrega
                FROM balmanz_ventas v
                WHERE " . implode(' AND ', $whereB) . "
                ORDER BY COALESCE(v.entregado_at, v.cobrado_at) DESC
                LIMIT $limite
            ";
            $stB = $pdo->prepare($sqlB);
            $stB->execute($paramsB);
            $items = array_merge($items, $stB->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable $e) {
        }
    }

    $resumen = [
        'total' => 0,
        'listos' => 0,
        'entregados' => 0,
        'monto_listos' => 0.0,
        'monto_entregados' => 0.0,
        'suma_minutos' => 0,
        'con_tiempo' => 0,
        'promedio_min' => null,
        'promedio_txt' => '-',
        'suma_minutos_cocina' => 0,
        'con_tiempo_cocina' => 0,
        'promedio_cocina_min' => null,
        'promedio_cocina_txt' => '-',
    ];

    foreach ($items as &$it) {
        $est = (string)($it['estado'] ?? '');
        $total = (float)($it['total'] ?? $it['total_pagado'] ?? 0);
        // Siempre recalcular desde cobrado_at → entregado_at (el valor guardado
        // pudo estar mal por timezone PHP ≠ MySQL).
        $mins = null;
        if (!empty($it['cobrado_at']) && !empty($it['entregado_at'])) {
            $mins = entregaLocalDiffMinutos((string)$it['cobrado_at'], (string)$it['entregado_at']);
        } elseif (isset($it['minutos_cobro_entrega']) && $it['minutos_cobro_entrega'] !== null && $it['minutos_cobro_entrega'] !== '') {
            $mins = max(0, (int)$it['minutos_cobro_entrega']);
        }
        // Corregir en BD si el guardado discrepa (solo entregados con ambos timestamps)
        if ($mins !== null && !empty($it['idPedidoPrep']) && !empty($it['entregado_at']) && !empty($it['cobrado_at'])) {
            $saved = isset($it['minutos_cobro_entrega']) && $it['minutos_cobro_entrega'] !== null && $it['minutos_cobro_entrega'] !== ''
                ? (int)$it['minutos_cobro_entrega']
                : null;
            if ($saved === null || $saved !== $mins) {
                try {
                    $pdo->prepare('UPDATE pedidos_preparacion SET minutos_cobro_entrega = :m WHERE idPedidoPrep = :id')
                        ->execute([':m' => $mins, ':id' => (int)$it['idPedidoPrep']]);
                } catch (Throwable $e) {
                }
            }
        }
        $it['minutos_cobro_entrega'] = $mins;
        $it['tiempo_txt'] = entregaLocalFormatearMinutos($mins);

        // Tiempo en cocina: inicio prep → preparado (fallback alta → preparado)
        $inicioCocina = trim((string)($it['fechaInicioPrep'] ?? ''));
        if ($inicioCocina === '') {
            $inicioCocina = trim((string)($it['fechaAlta'] ?? ''));
        }
        $finCocina = trim((string)($it['fechaPreparado'] ?? ''));
        $minsCocina = null;
        if ($inicioCocina !== '' && $finCocina !== '') {
            $minsCocina = entregaLocalDiffMinutos($inicioCocina, $finCocina);
        }
        $it['minutos_cocina'] = $minsCocina;
        $it['cocina_txt'] = entregaLocalFormatearMinutos($minsCocina);
        $it['inicio_cocina_at'] = $inicioCocina !== '' ? $inicioCocina : null;
        $it['fin_cocina_at'] = $finCocina !== '' ? $finCocina : null;

        $it['cobrado_por'] = trim((string)($it['nombre_cajero_cobro'] ?? '')) ?: '-';
        $it['entregado_por'] = trim((string)($it['entregado_por_nombre'] ?? '')) ?: ($est === 'entregado' ? '-' : '—');

        $resumen['total']++;
        if ($est === 'entregado') {
            $resumen['entregados']++;
            $resumen['monto_entregados'] += $total;
            if ($mins !== null) {
                $resumen['suma_minutos'] += $mins;
                $resumen['con_tiempo']++;
            }
        } else {
            $resumen['listos']++;
            $resumen['monto_listos'] += $total;
        }
        if ($minsCocina !== null) {
            $resumen['suma_minutos_cocina'] += $minsCocina;
            $resumen['con_tiempo_cocina']++;
        }
    }
    unset($it);

    if ($resumen['con_tiempo'] > 0) {
        $resumen['promedio_min'] = (int)round($resumen['suma_minutos'] / $resumen['con_tiempo']);
        $resumen['promedio_txt'] = entregaLocalFormatearMinutos($resumen['promedio_min']);
    }
    if ($resumen['con_tiempo_cocina'] > 0) {
        $resumen['promedio_cocina_min'] = (int)round($resumen['suma_minutos_cocina'] / $resumen['con_tiempo_cocina']);
        $resumen['promedio_cocina_txt'] = entregaLocalFormatearMinutos($resumen['promedio_cocina_min']);
    }

    usort($items, static function ($a, $b) {
        $ta = strtotime((string)($a['entregado_at'] ?? $a['cobrado_at'] ?? '')) ?: 0;
        $tb = strtotime((string)($b['entregado_at'] ?? $b['cobrado_at'] ?? '')) ?: 0;
        return $tb <=> $ta;
    });

    return [
        'items' => array_slice($items, 0, $limite),
        'resumen' => $resumen,
        'modo' => $modo,
        'filtros' => [
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'busqueda' => $busqueda,
            'limite' => $limite,
        ],
    ];
}

/**
 * Detalle completo de una operación de entrega (prep o venta suelta).
 */
function entregaLocalObtenerDetalleOperacion(PDO $pdo, int $idPedidoPrep = 0, string $ventaId = ''): array
{
    pedidosPrepAsegurarEsquema($pdo);
    $idPedidoPrep = max(0, $idPedidoPrep);
    $ventaId = trim($ventaId);

    if ($idPedidoPrep <= 0 && $ventaId !== '' && pedidosPrepTieneColumnaVentaPrep($pdo)) {
        $st = $pdo->prepare("SELECT id_pedido_prep FROM balmanz_ventas WHERE venta_id = ? LIMIT 1");
        $st->execute([$ventaId]);
        $idPedidoPrep = (int)($st->fetchColumn() ?: 0);
    }

    $row = null;
    $detalle = [];

    if ($idPedidoPrep > 0) {
        if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
            $sql = "
                SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones, p.estado, p.total,
                       p.tipoPrecio, p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado,
                       p.entregado_at, p.entregado_por_id, p.entregado_por_nombre, p.minutos_cobro_entrega,
                       v.venta_id, v.cobrado_at, v.nombre_cajero_cobro, v.total_pagado, v.id AS numero_venta,
                       v.estado_cobro, 'prep' AS origen_entrega
                FROM pedidos_preparacion p
                LEFT JOIN (
                    SELECT vv.id_pedido_prep, vv.venta_id, vv.cobrado_at, vv.nombre_cajero_cobro,
                           vv.total_pagado, vv.id, vv.estado_cobro
                    FROM balmanz_ventas vv
                    INNER JOIN (
                        SELECT id_pedido_prep, MAX(id) AS max_id
                        FROM balmanz_ventas
                        WHERE id_pedido_prep IS NOT NULL AND id_pedido_prep > 0
                        GROUP BY id_pedido_prep
                    ) ult ON ult.max_id = vv.id
                ) v ON v.id_pedido_prep = p.idPedidoPrep
                WHERE p.idPedidoPrep = ?
                LIMIT 1
            ";
            $st = $pdo->prepare($sql);
            $st->execute([$idPedidoPrep]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        } else {
            $st = $pdo->prepare("
                SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones, p.estado, p.total,
                       p.tipoPrecio, p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado,
                       p.entregado_at, p.entregado_por_id, p.entregado_por_nombre, p.minutos_cobro_entrega,
                       '' AS venta_id, p.fechaPreparado AS cobrado_at, '' AS nombre_cajero_cobro,
                       p.total AS total_pagado, NULL AS numero_venta, '' AS estado_cobro,
                       'prep' AS origen_entrega
                FROM pedidos_preparacion p
                WHERE p.idPedidoPrep = ?
                LIMIT 1
            ");
            $st->execute([$idPedidoPrep]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        if ($row) {
            $tmp = [$row];
            pedidosPrepAdjuntarDetalle($pdo, $tmp);
            $detalle = $tmp[0]['detalle'] ?? [];
            $row = $tmp[0];
        }
    }

    if (!$row && $ventaId !== '') {
        $st = $pdo->prepare("
            SELECT NULL AS idPedidoPrep, COALESCE(v.venta_id, CONCAT('#', v.id)) AS codPedido,
                   COALESCE(NULLIF(TRIM(v.nombre_cliente), ''), 'Cliente') AS nombreCliente,
                   '' AS observaciones,
                   CASE WHEN LOWER(TRIM(COALESCE(v.estado_entrega_local,''))) = 'entregado'
                        THEN 'entregado' ELSE 'listo_para_entregar' END AS estado,
                   COALESCE(v.total, 0) AS total, COALESCE(v.modo_venta, 'minorista') AS tipoPrecio,
                   v.created_at AS fechaAlta, NULL AS fechaInicioPrep, v.cobrado_at AS fechaPreparado,
                   v.entregado_at, v.entregado_por_id, v.entregado_por_nombre, NULL AS minutos_cobro_entrega,
                   v.venta_id, v.cobrado_at, v.nombre_cajero_cobro, v.total_pagado, v.id AS numero_venta,
                   v.estado_cobro, 'venta' AS origen_entrega
            FROM balmanz_ventas v
            WHERE v.venta_id = ?
            LIMIT 1
        ");
        $st->execute([$ventaId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row) {
            try {
                $stD = $pdo->prepare("
                    SELECT id AS idDetalle, NULL AS idProducto, nombre, cantidad, precio, subtotal,
                           NULL AS idUnidad, '' AS unidad_simbolo, '' AS unidad_nombre
                    FROM balmanz_ventas_detalles
                    WHERE venta_id = ?
                    ORDER BY id ASC
                ");
                $stD->execute([$ventaId]);
                $detalle = $stD->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e) {
                $detalle = [];
            }
        }
    }

    if (!$row) {
        return ['exito' => false, 'mensaje' => 'Operación no encontrada'];
    }

    $inicioCocina = trim((string)($row['fechaInicioPrep'] ?? ''));
    $inicioCocinaReal = $inicioCocina;
    if ($inicioCocina === '') {
        $inicioCocina = trim((string)($row['fechaAlta'] ?? ''));
    }
    $finCocina = trim((string)($row['fechaPreparado'] ?? ''));
    $minsCocina = ($inicioCocina !== '' && $finCocina !== '')
        ? entregaLocalDiffMinutos($inicioCocina, $finCocina)
        : null;
    $minsEntrega = (!empty($row['cobrado_at']) && !empty($row['entregado_at']))
        ? entregaLocalDiffMinutos((string)$row['cobrado_at'], (string)$row['entregado_at'])
        : null;

    $timeline = [];
    $push = static function (string $clave, string $label, ?string $at, ?string $extra = null) use (&$timeline): void {
        $timeline[] = [
            'clave' => $clave,
            'label' => $label,
            'at' => $at ?: null,
            'extra' => $extra,
            'ok' => $at !== null && trim($at) !== '',
        ];
    };
    $push('alta', 'Pedido creado', (string)($row['fechaAlta'] ?? ''));
    $push('inicio_cocina', 'Inicio cocina', $inicioCocinaReal !== '' ? $inicioCocinaReal : null,
        $inicioCocinaReal === '' && !empty($row['fechaAlta']) ? 'Sin marca de inicio (usa alta del pedido)' : null);
    $push('preparado', 'Preparado (listo cocina)', $finCocina !== '' ? $finCocina : null);
    $push('cobro', 'Cobrado en caja', (string)($row['cobrado_at'] ?? ''),
        trim((string)($row['nombre_cajero_cobro'] ?? '')) !== '' ? ('Por ' . trim((string)$row['nombre_cajero_cobro'])) : null);
    $push('entrega', 'Entregado al cliente', (string)($row['entregado_at'] ?? ''),
        trim((string)($row['entregado_por_nombre'] ?? '')) !== '' ? ('Por ' . trim((string)$row['entregado_por_nombre'])) : null);

    return [
        'exito' => true,
        'item' => [
            'idPedidoPrep' => (int)($row['idPedidoPrep'] ?? 0),
            'codPedido' => (string)($row['codPedido'] ?? ''),
            'nombreCliente' => (string)($row['nombreCliente'] ?? ''),
            'observaciones' => (string)($row['observaciones'] ?? ''),
            'estado' => (string)($row['estado'] ?? ''),
            'tipoPrecio' => (string)($row['tipoPrecio'] ?? ''),
            'total' => (float)($row['total'] ?? 0),
            'total_pagado' => (float)($row['total_pagado'] ?? $row['total'] ?? 0),
            'venta_id' => (string)($row['venta_id'] ?? ''),
            'numero_venta' => $row['numero_venta'] ?? null,
            'estado_cobro' => (string)($row['estado_cobro'] ?? ''),
            'origen_entrega' => (string)($row['origen_entrega'] ?? 'prep'),
            'fechaAlta' => (string)($row['fechaAlta'] ?? ''),
            'fechaInicioPrep' => (string)($row['fechaInicioPrep'] ?? ''),
            'fechaPreparado' => (string)($row['fechaPreparado'] ?? ''),
            'cobrado_at' => (string)($row['cobrado_at'] ?? ''),
            'entregado_at' => (string)($row['entregado_at'] ?? ''),
            'cobrado_por' => trim((string)($row['nombre_cajero_cobro'] ?? '')) ?: '-',
            'entregado_por' => trim((string)($row['entregado_por_nombre'] ?? '')) ?: '—',
            'minutos_cocina' => $minsCocina,
            'cocina_txt' => entregaLocalFormatearMinutos($minsCocina),
            'minutos_cobro_entrega' => $minsEntrega,
            'tiempo_txt' => entregaLocalFormatearMinutos($minsEntrega),
            'detalle' => $detalle,
            'timeline' => $timeline,
        ],
    ];
}
