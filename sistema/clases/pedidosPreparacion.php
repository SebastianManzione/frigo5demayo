<?php
/**
 * pedidosPreparacion.php — Lógica compartida de pedidos de preparación (cocina / Balmanz API).
 */

const PEDIDOS_PREP_RESERVA_TIMEOUT = 900;

function pedidosPrepAsegurarEsquema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_preparacion (
        idPedidoPrep INT NOT NULL AUTO_INCREMENT,
        codPedido VARCHAR(20) NOT NULL,
        nombreCliente VARCHAR(200) NOT NULL DEFAULT 'Cliente',
        tipoPrecio ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista',
        idCliente INT NULL,
        observaciones TEXT NULL,
        estado ENUM('pendiente','en_preparacion','preparado','vendido','cancelado','listo_para_entregar','entregado') NOT NULL DEFAULT 'pendiente',
        idUsuario INT NULL,
        idUsuarioPrep INT NULL,
        idVenta INT NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fechaProgramada DATE NULL,
        fechaInicioPrep TIMESTAMP NULL,
        fechaPreparado TIMESTAMP NULL,
        entregado_at DATETIME NULL,
        entregado_por_id INT NULL,
        entregado_por_nombre VARCHAR(120) NULL,
        minutos_cobro_entrega INT NULL,
        PRIMARY KEY (idPedidoPrep),
        UNIQUE KEY uq_codPedido (codPedido),
        KEY idx_idCliente (idCliente),
        KEY idx_estado (estado),
        KEY idx_fechaAlta (fechaAlta),
        KEY idx_fechaProgramada (fechaProgramada)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_preparacion_detalle (
        idDetalle INT NOT NULL AUTO_INCREMENT,
        idPedidoPrep INT NOT NULL,
        idProducto INT NULL,
        nombre VARCHAR(200) NOT NULL DEFAULT '',
        cantidad DECIMAL(12,3) NOT NULL DEFAULT 1.000,
        precio DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        estadoItem ENUM('pendiente','confirmado','sin_stock') NOT NULL DEFAULT 'pendiente',
        PRIMARY KEY (idDetalle),
        KEY idx_idPedidoPrep (idPedidoPrep)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_preparacion' AND COLUMN_NAME = ?");

    $stmtCol->execute(['tipoPrecio']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN tipoPrecio ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista' AFTER nombreCliente");
    }

    $stmtCol->execute(['idCliente']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN idCliente INT NULL AFTER tipoPrecio");
    }

    $stmtCol->execute(['reservado_por_cajero_id']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_por_cajero_id INT NULL DEFAULT NULL AFTER idVenta");
    }

    $stmtCol->execute(['reservado_por_cajero_nombre']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_por_cajero_nombre VARCHAR(120) NULL DEFAULT NULL AFTER reservado_por_cajero_id");
    }

    $stmtCol->execute(['reservado_at']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_at DATETIME NULL DEFAULT NULL AFTER reservado_por_cajero_nombre");
    }

    $stmtCol->execute(['fechaProgramada']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN fechaProgramada DATE NULL AFTER fechaAlta");
        try {
            $pdo->exec("UPDATE pedidos_preparacion SET fechaProgramada = DATE(fechaAlta) WHERE fechaProgramada IS NULL");
        } catch (Throwable $ignored) {
        }
        try {
            $pdo->exec("ALTER TABLE pedidos_preparacion ADD KEY idx_fechaProgramada (fechaProgramada)");
        } catch (Throwable $ignored) {
        }
    }

    $stmtCol->execute(['fechaInicioPrep']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN fechaInicioPrep TIMESTAMP NULL AFTER fechaProgramada");
    }

    $stmtColDet = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_preparacion_detalle' AND COLUMN_NAME = ?");
    $stmtColDet->execute(['idUnidad']);
    if ((int)$stmtColDet->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion_detalle ADD COLUMN idUnidad INT NULL DEFAULT NULL AFTER nombre");
    }

    $stmtColDet->execute(['estadoItem']);
    if ((int)$stmtColDet->fetchColumn() === 0) {
        try {
            $pdo->exec("ALTER TABLE pedidos_preparacion_detalle
                ADD COLUMN estadoItem ENUM('pendiente','confirmado','sin_stock') NOT NULL DEFAULT 'pendiente' AFTER subtotal");
        } catch (Throwable $ignored) {
        }
    }

    // Estados de entrega local (mostrador / tablet)
    try {
        $pdo->exec("ALTER TABLE pedidos_preparacion
                    MODIFY COLUMN estado
                    ENUM('pendiente','en_preparacion','preparado','vendido','cancelado','listo_para_entregar','entregado')
                    NOT NULL DEFAULT 'pendiente'");
    } catch (Throwable $ignored) {
    }

    foreach ([
        'entregado_at' => "ALTER TABLE pedidos_preparacion ADD COLUMN entregado_at DATETIME NULL DEFAULT NULL AFTER fechaPreparado",
        'entregado_por_id' => "ALTER TABLE pedidos_preparacion ADD COLUMN entregado_por_id INT NULL DEFAULT NULL AFTER entregado_at",
        'entregado_por_nombre' => "ALTER TABLE pedidos_preparacion ADD COLUMN entregado_por_nombre VARCHAR(120) NULL DEFAULT NULL AFTER entregado_por_id",
        'minutos_cobro_entrega' => "ALTER TABLE pedidos_preparacion ADD COLUMN minutos_cobro_entrega INT NULL DEFAULT NULL AFTER entregado_por_nombre",
    ] as $colName => $sqlAdd) {
        $stmtCol->execute([$colName]);
        if ((int)$stmtCol->fetchColumn() === 0) {
            try {
                $pdo->exec($sqlAdd);
            } catch (Throwable $ignored) {
            }
        }
    }

    pedidosPrepAsegurarEntregaConfig($pdo);
    pedidosPrepAsegurarColumnasEntregaVenta($pdo);
}

/**
 * Config: entrega_local_modo = prep | todas_caja (default prep).
 */
function pedidosPrepAsegurarEntregaConfig(PDO $pdo): void
{
    try {
        $cols = [
            'entrega_local_modo' => "ALTER TABLE config ADD COLUMN entrega_local_modo VARCHAR(20) NOT NULL DEFAULT 'prep'",
            'entrega_tablet_token' => "ALTER TABLE config ADD COLUMN entrega_tablet_token VARCHAR(64) NULL DEFAULT NULL",
        ];
        foreach ($cols as $col => $sql) {
            $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'config' AND COLUMN_NAME = ?");
            $stmtCol->execute([$col]);
            if ((int)$stmtCol->fetchColumn() === 0) {
                $pdo->exec($sql);
            }
        }
        $pdo->exec("UPDATE config SET entrega_local_modo = 'prep' WHERE idConfig = 1 AND (entrega_local_modo IS NULL OR TRIM(entrega_local_modo) = '')");
        // Token permanente para tablet (se genera una sola vez)
        $tok = trim((string)$pdo->query("SELECT COALESCE(entrega_tablet_token,'') FROM config WHERE idConfig = 1 LIMIT 1")->fetchColumn());
        if ($tok === '') {
            $nuevo = bin2hex(random_bytes(16));
            $pdo->prepare("UPDATE config SET entrega_tablet_token = ? WHERE idConfig = 1")->execute([$nuevo]);
        }
    } catch (Throwable $ignored) {
    }
}

/**
 * Devuelve el token permanente de la tablet de entregas (lo crea si falta).
 */
function entregaLocalTabletToken(?PDO $pdo = null): string
{
    try {
        if (!($pdo instanceof PDO)) {
            require_once __DIR__ . '/conexion.php';
            global $pdo;
        }
        if (!($pdo instanceof PDO)) {
            return '';
        }
        pedidosPrepAsegurarEntregaConfig($pdo);
        return trim((string)$pdo->query("SELECT COALESCE(entrega_tablet_token,'') FROM config WHERE idConfig = 1 LIMIT 1")->fetchColumn());
    } catch (Throwable $e) {
        return '';
    }
}

function entregaLocalValidarTokenTablet(?string $token, ?PDO $pdo = null): bool
{
    $token = trim((string)$token);
    if ($token === '' || strlen($token) < 16) {
        return false;
    }
    $esperado = entregaLocalTabletToken($pdo);
    return $esperado !== '' && hash_equals($esperado, $token);
}

function entregaLocalModo(?PDO $pdo = null): string
{
    try {
        if ($pdo === null) {
            require_once __DIR__ . '/conexion.php';
            /** @var PDO $pdo */
            global $pdo;
        }
        if (!$pdo instanceof PDO) {
            return 'prep';
        }
        pedidosPrepAsegurarEntregaConfig($pdo);
        $modo = strtolower(trim((string)$pdo->query("SELECT COALESCE(entrega_local_modo,'prep') FROM config WHERE idConfig = 1 LIMIT 1")->fetchColumn()));
        return ($modo === 'todas_caja') ? 'todas_caja' : 'prep';
    } catch (Throwable $e) {
        return 'prep';
    }
}

function entregaLocalIncluyeTodasVentas(?PDO $pdo = null): bool
{
    return entregaLocalModo($pdo) === 'todas_caja';
}

function pedidosPrepAsegurarColumnasEntregaVenta(PDO $pdo): void
{
    try {
        $tiene = (bool)$pdo->query("SHOW TABLES LIKE 'balmanz_ventas'")->fetch();
        if (!$tiene) {
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $cols = [
        'estado_entrega_local' => "ALTER TABLE balmanz_ventas ADD COLUMN estado_entrega_local VARCHAR(30) NOT NULL DEFAULT 'ninguno'",
        'entregado_at' => "ALTER TABLE balmanz_ventas ADD COLUMN entregado_at DATETIME NULL DEFAULT NULL",
        'entregado_por_id' => "ALTER TABLE balmanz_ventas ADD COLUMN entregado_por_id INT NULL DEFAULT NULL",
        'entregado_por_nombre' => "ALTER TABLE balmanz_ventas ADD COLUMN entregado_por_nombre VARCHAR(120) NULL DEFAULT NULL",
        'id_cajero_cobro' => "ALTER TABLE balmanz_ventas ADD COLUMN id_cajero_cobro INT NULL DEFAULT NULL",
    ];
    foreach ($cols as $col => $sql) {
        try {
            $existe = (bool)$pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE " . $pdo->quote($col))->fetch();
            if (!$existe) {
                $pdo->exec($sql);
            }
        } catch (Throwable $ignored) {
        }
    }
}

/** Estados de prep que ya fueron cobrados (incluye legado vendido). */
function pedidosPrepEstadosCobradosSql(): string
{
    return "'vendido','listo_para_entregar','entregado'";
}

function pedidosPrepEsEstadoCobrado(string $estado): bool
{
    return in_array(strtolower(trim($estado)), ['vendido', 'listo_para_entregar', 'entregado'], true);
}

/**
 * Normaliza fecha programada (YYYY-MM-DD). Vacía o inválida → hoy.
 */
function pedidosPrepNormalizarFechaProgramada(?string $fecha): string
{
    $fecha = trim((string)$fecha);
    if ($fecha === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return date('Y-m-d');
    }
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dt || $dt->format('Y-m-d') !== $fecha) {
        return date('Y-m-d');
    }
    return $fecha;
}

/**
 * Agrega flags de visualización para cocina/cajero.
 */
function pedidosPrepEnriquecerFechas(array &$pedidos): void
{
    $hoy = date('Y-m-d');
    foreach ($pedidos as &$p) {
        $fp = substr((string)($p['fechaProgramada'] ?? ''), 0, 10);
        if ($fp === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fp)) {
            $fp = substr((string)($p['fechaAlta'] ?? $hoy), 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fp)) {
                $fp = $hoy;
            }
        }
        $p['fechaProgramada'] = $fp;
        $p['es_programado'] = ($fp !== $hoy) ? 1 : 0;
        $p['para_hoy'] = ($fp === $hoy) ? 1 : 0;
    }
    unset($p);
}

function pedidosPrepAsegurarEstadoCancelado(PDO $pdo): void
{
    try {
        $pdo->exec("ALTER TABLE pedidos_preparacion
                    MODIFY COLUMN estado
                    ENUM('pendiente','en_preparacion','preparado','vendido','cancelado','listo_para_entregar','entregado')
                    NOT NULL DEFAULT 'pendiente'");
    } catch (Throwable $ignored) {
    }
}

function pedidosPrepLimpiarReservas(PDO $pdo, string $tabla, string $condicionExtra = '1=1'): void
{
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    if ($tablaSafe === '') {
        return;
    }
    $pdo->exec("UPDATE $tablaSafe
        SET reservado_por_cajero_id = NULL,
            reservado_por_cajero_nombre = NULL,
            reservado_at = NULL
        WHERE reservado_at IS NOT NULL
          AND TIMESTAMPDIFF(SECOND, reservado_at, NOW()) > " . PEDIDOS_PREP_RESERVA_TIMEOUT . "
          AND ($condicionExtra)");
}

function pedidosPrepAdjuntarDetalle(PDO $pdo, array &$pedidos): void
{
    $stmtDet = $pdo->prepare("
        SELECT d.idDetalle, d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
               COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
               COALESCE(d.idUnidad, p.idUnidad, 1) AS idUnidad,
               UPPER(TRIM(COALESCE(u.simbolo, ''))) AS unidad_simbolo,
               COALESCE(u.nombre, '') AS unidad_nombre
        FROM pedidos_preparacion_detalle d
        LEFT JOIN productos p ON p.idProducto = d.idProducto
        LEFT JOIN unidades u ON u.idUnidad = COALESCE(d.idUnidad, p.idUnidad, 1)
        WHERE d.idPedidoPrep = ?
        ORDER BY idDetalle ASC
    ");
    foreach ($pedidos as &$p) {
        $stmtDet->execute([$p['idPedidoPrep']]);
        $p['detalle'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($p);
}

function pedidosPrepTieneColumnaVentaPrep(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $cache = (bool)$pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'")->fetch();
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function pedidosPrepSincronizarVendidosDesdeVentas(PDO $pdo): void
{
    if (!pedidosPrepTieneColumnaVentaPrep($pdo)) {
        return;
    }
    try {
        // Cobrado → listo para entregar (no pisa entregado ni legado vendido ya cerrado en historial)
        $pdo->exec("UPDATE pedidos_preparacion p
            INNER JOIN balmanz_ventas v ON v.id_pedido_prep = p.idPedidoPrep
            SET p.estado = 'listo_para_entregar',
                p.idVenta = COALESCE(NULLIF(p.idVenta, 0), v.id),
                p.reservado_por_cajero_id = NULL,
                p.reservado_por_cajero_nombre = NULL,
                p.reservado_at = NULL
            WHERE p.estado IN ('preparado', 'en_preparacion', 'pendiente')
              AND LOWER(TRIM(COALESCE(v.estado_cobro, ''))) = 'pagado'");
    } catch (Throwable $e) {
    }
}

function pedidosPrepObtenerVentaVinculada(PDO $pdo, int $idPedidoPrep): ?array
{
    if ($idPedidoPrep <= 0 || !pedidosPrepTieneColumnaVentaPrep($pdo)) {
        return null;
    }
    $stmt = $pdo->prepare("
        SELECT venta_id, estado_cobro, total_pagado, saldo_pendiente
        FROM balmanz_ventas
        WHERE id_pedido_prep = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$idPedidoPrep]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function pedidosPrepVentaBloqueaCocina(?array $venta): bool
{
    if (!$venta) {
        return false;
    }
    $estado = strtolower(trim((string)($venta['estado_cobro'] ?? '')));
    return $estado !== '' && $estado !== 'cancelado';
}

function pedidosPrepAdjuntarVentaVinculada(PDO $pdo, array &$pedidos): void
{
    if (empty($pedidos) || !pedidosPrepTieneColumnaVentaPrep($pdo)) {
        return;
    }

    $ids = array_values(array_unique(array_filter(array_map(static function ($p) {
        return (int)($p['idPedidoPrep'] ?? 0);
    }, $pedidos))));
    if (empty($ids)) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT v.id_pedido_prep, v.venta_id, v.estado_cobro, v.total_pagado, v.saldo_pendiente
        FROM balmanz_ventas v
        INNER JOIN (
            SELECT id_pedido_prep, MAX(id) AS max_id
            FROM balmanz_ventas
            WHERE id_pedido_prep IN ($placeholders)
            GROUP BY id_pedido_prep
        ) ult ON ult.max_id = v.id
    ");
    $stmt->execute($ids);
    $map = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $map[(int)($row['id_pedido_prep'] ?? 0)] = $row;
    }

    foreach ($pedidos as &$p) {
        $idPedido = (int)($p['idPedidoPrep'] ?? 0);
        $venta = $map[$idPedido] ?? null;
        $p['venta_id'] = $venta ? (string)($venta['venta_id'] ?? '') : '';
        $p['estado_cobro_venta'] = $venta ? (string)($venta['estado_cobro'] ?? '') : '';
        $p['bloqueado_cocina'] = pedidosPrepVentaBloqueaCocina($venta) ? 1 : 0;
    }
    unset($p);
}

function pedidosPrepObtenerActivos(PDO $pdo): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);
    pedidosPrepSincronizarVendidosDesdeVentas($pdo);
    pedidosPrepSincronizarCanceladosDesdeVentas($pdo);
    pedidosPrepLimpiarReservas($pdo, 'pedidos_preparacion', "estado NOT IN ('vendido','cancelado','listo_para_entregar','entregado')");

    $stmt = $pdo->query("
        SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
              p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta,
              COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) AS fechaProgramada,
              p.fechaInicioPrep, p.fechaPreparado,
              p.reservado_por_cajero_id, p.reservado_por_cajero_nombre, p.reservado_at
        FROM pedidos_preparacion p
        WHERE p.estado NOT IN ('vendido', 'cancelado', 'listo_para_entregar', 'entregado')
        ORDER BY COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) ASC, p.fechaAlta ASC
    ");
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    pedidosPrepAdjuntarDetalle($pdo, $pedidos);
    pedidosPrepAdjuntarVentaVinculada($pdo, $pedidos);
    pedidosPrepEnriquecerFechas($pedidos);

    return $pedidos;
}

/**
 * Si la venta vinculada quedó cancelada en caja y el pedido sigue activo en cocina, cancelarlo.
 */
function pedidosPrepSincronizarCanceladosDesdeVentas(PDO $pdo): void
{
    if (!pedidosPrepTieneColumnaVentaPrep($pdo)) {
        return;
    }
    try {
        $stmt = $pdo->query("
            SELECT DISTINCT p.idPedidoPrep
            FROM pedidos_preparacion p
            INNER JOIN balmanz_ventas v ON v.id_pedido_prep = p.idPedidoPrep
            WHERE p.estado IN ('pendiente', 'en_preparacion', 'preparado')
              AND LOWER(TRIM(COALESCE(v.estado_cobro, ''))) = 'cancelado'
              AND NOT EXISTS (
                  SELECT 1 FROM balmanz_ventas v2
                  WHERE v2.id_pedido_prep = p.idPedidoPrep
                    AND LOWER(TRIM(COALESCE(v2.estado_cobro, ''))) NOT IN ('cancelado', '')
              )
        ");
        $ids = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        foreach ($ids as $idPedidoPrep) {
            $id = (int)$idPedidoPrep;
            if ($id > 0) {
                try {
                    pedidosPrepCancelar($pdo, $id);
                } catch (Throwable $ignored) {
                }
            }
        }
    } catch (Throwable $e) {
    }
}

function pedidosPrepObtenerCancelados(PDO $pdo, int $limite = 40): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);
    $limite = max(1, min(100, $limite));

    $stmt = $pdo->prepare("
        SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
              p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta,
              COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) AS fechaProgramada,
              p.fechaInicioPrep, p.fechaPreparado
        FROM pedidos_preparacion p
        WHERE p.estado = 'cancelado'
        ORDER BY p.fechaAlta DESC
        LIMIT $limite
    ");
    $stmt->execute();
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    pedidosPrepAdjuntarDetalle($pdo, $pedidos);
    pedidosPrepEnriquecerFechas($pedidos);

    return $pedidos;
}

function pedidosPrepCompactarItemsPanel(array &$pedidos, int $maxItems = 5): void
{
    foreach ($pedidos as &$p) {
        $detalle = is_array($p['detalle'] ?? null) ? $p['detalle'] : [];
        $p['items_count'] = count($detalle);
        $preview = [];
        foreach (array_slice($detalle, 0, $maxItems) as $d) {
            $preview[] = [
                'nombre' => (string)($d['nombre'] ?? ''),
                'cantidad' => (float)($d['cantidad'] ?? 0),
                'idUnidad' => isset($d['idUnidad']) ? (int)$d['idUnidad'] : null,
            ];
        }
        $p['items_preview'] = $preview;
        unset($p['detalle']);
    }
    unset($p);
}

function pedidosPrepMinutosDesde(?string $fecha): ?int
{
    if ($fecha === null || trim($fecha) === '') {
        return null;
    }
    // Usar zona Argentina: el ctrl AJAX a veces no carga config.php y PHP queda en Europa.
    try {
        $tz = new DateTimeZone('America/Argentina/Buenos_Aires');
        $start = new DateTime(trim($fecha), $tz);
        $now = new DateTime('now', $tz);
        return max(0, (int)floor(($now->getTimestamp() - $start->getTimestamp()) / 60));
    } catch (Throwable $e) {
        $ts = strtotime($fecha);
        if ($ts === false) {
            return null;
        }
        return max(0, (int)floor((time() - $ts) / 60));
    }
}

function pedidosPrepObtenerVendidosHoy(PDO $pdo, int $limite = 50): array
{
    $limite = max(10, min(100, $limite));
    $tieneVentaPrep = pedidosPrepTieneColumnaVentaPrep($pdo);

    if ($tieneVentaPrep) {
        $stmt = $pdo->query("
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.estado, p.total, p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado,
                   v.venta_id, v.estado_cobro, v.total_pagado, v.cobrado_at,
                   v.nombre_cajero_cobro
            FROM pedidos_preparacion p
            INNER JOIN balmanz_ventas v ON v.id_pedido_prep = p.idPedidoPrep
            INNER JOIN (
                SELECT id_pedido_prep, MAX(id) AS max_id
                FROM balmanz_ventas
                WHERE id_pedido_prep IS NOT NULL AND id_pedido_prep > 0
                GROUP BY id_pedido_prep
            ) ult ON ult.max_id = v.id
            WHERE p.estado IN ('vendido', 'listo_para_entregar', 'entregado')
              AND LOWER(TRIM(COALESCE(v.estado_cobro, ''))) = 'pagado'
              AND DATE(COALESCE(v.cobrado_at, p.fechaPreparado, p.fechaAlta)) = CURDATE()
            ORDER BY COALESCE(v.cobrado_at, p.fechaPreparado, p.fechaAlta) DESC
            LIMIT $limite
        ");
    } else {
        $stmt = $pdo->query("
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.estado, p.total, p.fechaAlta, p.fechaInicioPrep, p.fechaPreparado,
                   '' AS venta_id, '' AS estado_cobro, p.total AS total_pagado,
                   p.fechaPreparado AS cobrado_at, '' AS nombre_cajero_cobro
            FROM pedidos_preparacion p
            WHERE p.estado IN ('vendido', 'listo_para_entregar', 'entregado')
              AND DATE(COALESCE(p.fechaPreparado, p.fechaAlta)) = CURDATE()
            ORDER BY COALESCE(p.fechaPreparado, p.fechaAlta) DESC
            LIMIT $limite
        ");
    }

    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    pedidosPrepAdjuntarDetalle($pdo, $pedidos);

    foreach ($pedidos as &$p) {
        $p['venta_id'] = (string)($p['venta_id'] ?? '');
        $p['estado_cobro_venta'] = (string)($p['estado_cobro'] ?? 'pagado');
        $p['bloqueado_cocina'] = 1;
        $p['espera_min'] = pedidosPrepMinutosDesde((string)($p['cobrado_at'] ?? $p['fechaPreparado'] ?? $p['fechaAlta'] ?? ''));
    }
    unset($p);

    return $pedidos;
}

/**
 * Historial de pedidos de preparación (vendidos / cancelados / preparados) con filtros.
 *
 * @return array{pedidos: array, resumen: array, filtros: array}
 */
function pedidosPrepObtenerHistorial(
    PDO $pdo,
    string $desde,
    string $hasta,
    string $estado = 'todos',
    string $busqueda = '',
    int $limite = 200
): array {
    pedidosPrepAsegurarEstadoCancelado($pdo);
    pedidosPrepSincronizarVendidosDesdeVentas($pdo);

    $desde = pedidosPrepNormalizarFechaProgramada($desde);
    $hasta = pedidosPrepNormalizarFechaProgramada($hasta);
    if ($desde > $hasta) {
        $tmp = $desde;
        $desde = $hasta;
        $hasta = $tmp;
    }

    $estado = strtolower(trim($estado));
    $estadosPermitidos = ['todos', 'vendido', 'cancelado', 'preparado', 'en_preparacion', 'pendiente', 'listo_para_entregar', 'entregado', 'cobrados'];
    if (!in_array($estado, $estadosPermitidos, true)) {
        $estado = 'todos';
    }

    $busqueda = trim($busqueda);
    $limite = max(20, min(500, $limite));
    $tieneVentaPrep = pedidosPrepTieneColumnaVentaPrep($pdo);

    $params = [':desde' => $desde, ':hasta' => $hasta];
    $where = [
        "DATE(COALESCE(p.fechaPreparado, p.fechaAlta)) BETWEEN :desde AND :hasta",
    ];

    if ($estado === 'todos') {
        $where[] = "p.estado IN ('vendido', 'cancelado', 'preparado', 'listo_para_entregar', 'entregado')";
    } elseif ($estado === 'cobrados' || $estado === 'vendido') {
        $where[] = "p.estado IN ('vendido', 'listo_para_entregar', 'entregado')";
    } else {
        $where[] = 'p.estado = :estado';
        $params[':estado'] = $estado;
    }

    if ($busqueda !== '') {
        $where[] = '(p.codPedido LIKE :q OR p.nombreCliente LIKE :q OR CAST(p.idPedidoPrep AS CHAR) LIKE :q)';
        $params[':q'] = '%' . $busqueda . '%';
    }

    $whereSql = implode(' AND ', $where);

    if ($tieneVentaPrep) {
        $sql = "
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta,
                   COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) AS fechaProgramada,
                   p.fechaInicioPrep, p.fechaPreparado,
                   v.venta_id, v.estado_cobro, v.total_pagado, v.cobrado_at,
                   v.nombre_cajero_cobro
            FROM pedidos_preparacion p
            LEFT JOIN (
                SELECT vv.id_pedido_prep, vv.venta_id, vv.estado_cobro, vv.total_pagado, vv.cobrado_at, vv.nombre_cajero_cobro
                FROM balmanz_ventas vv
                INNER JOIN (
                    SELECT id_pedido_prep, MAX(id) AS max_id
                    FROM balmanz_ventas
                    WHERE id_pedido_prep IS NOT NULL AND id_pedido_prep > 0
                    GROUP BY id_pedido_prep
                ) ult ON ult.max_id = vv.id
            ) v ON v.id_pedido_prep = p.idPedidoPrep
            WHERE $whereSql
            ORDER BY COALESCE(p.fechaPreparado, p.fechaAlta) DESC, p.idPedidoPrep DESC
            LIMIT $limite
        ";
    } else {
        $sql = "
            SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                   p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta,
                   COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) AS fechaProgramada,
                   p.fechaInicioPrep, p.fechaPreparado,
                   '' AS venta_id, '' AS estado_cobro, NULL AS total_pagado,
                   NULL AS cobrado_at, '' AS nombre_cajero_cobro
            FROM pedidos_preparacion p
            WHERE $whereSql
            ORDER BY COALESCE(p.fechaPreparado, p.fechaAlta) DESC, p.idPedidoPrep DESC
            LIMIT $limite
        ";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    pedidosPrepAdjuntarDetalle($pdo, $pedidos);
    pedidosPrepEnriquecerFechas($pedidos);

    $resumen = [
        'total' => count($pedidos),
        'vendidos' => 0,
        'cancelados' => 0,
        'preparados' => 0,
        'otros' => 0,
        'monto_vendidos' => 0.0,
        'monto_total' => 0.0,
    ];

    foreach ($pedidos as &$p) {
        $est = (string)($p['estado'] ?? '');
        $total = (float)($p['total'] ?? 0);
        $resumen['monto_total'] += $total;
        if (pedidosPrepEsEstadoCobrado($est)) {
            $resumen['vendidos']++;
            $resumen['monto_vendidos'] += $total;
        } elseif ($est === 'cancelado') {
            $resumen['cancelados']++;
        } elseif ($est === 'preparado') {
            $resumen['preparados']++;
        } else {
            $resumen['otros']++;
        }

        $inicio = (string)($p['fechaInicioPrep'] ?? '');
        $fin = (string)($p['fechaPreparado'] ?? '');
        $p['duracion_min'] = null;
        if ($inicio !== '' && $fin !== '') {
            $tsIni = strtotime($inicio);
            $tsFin = strtotime($fin);
            if ($tsIni !== false && $tsFin !== false && $tsFin >= $tsIni) {
                $p['duracion_min'] = (int)floor(($tsFin - $tsIni) / 60);
            }
        }
    }
    unset($p);

    return [
        'pedidos' => $pedidos,
        'resumen' => $resumen,
        'filtros' => [
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'busqueda' => $busqueda,
            'limite' => $limite,
        ],
    ];
}

function pedidosPrepObtenerPanelCocina(PDO $pdo, int $limiteRecientes = 50): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);

    $activos = pedidosPrepObtenerActivos($pdo);
    $cancelados = pedidosPrepObtenerCancelados($pdo, min(20, $limiteRecientes));
    $vendidosHoy = pedidosPrepObtenerVendidosHoy($pdo, $limiteRecientes);

    $cola = [];
    $preparando = [];
    $listos = [];
    $enCaja = [];

    $hoy = date('Y-m-d');
    foreach ($activos as $p) {
        $fp = (string)($p['fechaProgramada'] ?? $hoy);
        $estado = (string)($p['estado'] ?? '');
        if ($fp > $hoy) {
            $p['espera_min'] = 0;
        } elseif ($estado === 'en_preparacion') {
            $p['espera_min'] = pedidosPrepMinutosDesde((string)($p['fechaInicioPrep'] ?? $p['fechaAlta'] ?? ''));
        } else {
            $p['espera_min'] = pedidosPrepMinutosDesde((string)($p['fechaAlta'] ?? ''));
        }
        if ($estado === 'pendiente') {
            $cola[] = $p;
        } elseif ($estado === 'en_preparacion') {
            $preparando[] = $p;
        } elseif ($estado === 'preparado') {
            $estadoCobro = strtolower(trim((string)($p['estado_cobro_venta'] ?? '')));
            if (in_array($estadoCobro, ['pendiente', 'parcial'], true)) {
                $enCaja[] = $p;
            } else {
                $listos[] = $p;
            }
        }
    }

    $sumTotal = static function (array $lista): float {
        $total = 0.0;
        foreach ($lista as $p) {
            $total += (float)($p['total'] ?? 0);
        }
        return $total;
    };

    pedidosPrepCompactarItemsPanel($cola);
    pedidosPrepCompactarItemsPanel($preparando);
    pedidosPrepCompactarItemsPanel($listos);
    pedidosPrepCompactarItemsPanel($enCaja);
    pedidosPrepCompactarItemsPanel($vendidosHoy);
    pedidosPrepCompactarItemsPanel($cancelados);

    return [
        'actualizado' => date('c'),
        'resumen' => [
            'cola' => count($cola),
            'preparando' => count($preparando),
            'listos' => count($listos),
            'en_caja' => count($enCaja),
            'vendidos_hoy' => count($vendidosHoy),
            'cancelados' => count($cancelados),
            'activos' => count($activos),
            'monto_listos' => $sumTotal($listos),
            'monto_en_caja' => $sumTotal($enCaja),
            'monto_vendidos_hoy' => $sumTotal($vendidosHoy),
        ],
        'cola' => $cola,
        'preparando' => $preparando,
        'listos' => $listos,
        'en_caja' => $enCaja,
        'vendidos_hoy' => $vendidosHoy,
        'cancelados' => $cancelados,
    ];
}

function pedidosPrepLiberarVentasVinculadas(PDO $pdo, int $idPedidoPrep): void
{
    try {
        $colsV = $pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'")->fetchAll();
        if (empty($colsV)) {
            return;
        }
        $stmtV = $pdo->prepare("UPDATE balmanz_ventas
            SET estado_cobro = 'cancelado',
                reservado_por_cajero_id = NULL,
                reservado_por_cajero_nombre = NULL,
                reservado_at = NULL
            WHERE id_pedido_prep = ?
              AND estado_cobro IN ('pendiente', 'parcial')");
        $stmtV->execute([$idPedidoPrep]);
    } catch (Throwable $e) {
    }
}

function pedidosPrepCancelar(PDO $pdo, int $idPedidoPrep): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);
    if ($idPedidoPrep <= 0) {
        throw new InvalidArgumentException('ID de pedido inválido');
    }

    $chk = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chk->execute([$idPedidoPrep]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Pedido no encontrado');
    }
    if ($row['estado'] === 'vendido') {
        throw new RuntimeException('El pedido ya fue vendido y no puede cancelarse');
    }
    if ($row['estado'] === 'cancelado') {
        return ['idPedidoPrep' => $idPedidoPrep, 'estado' => 'cancelado'];
    }

    $ventaVinculada = pedidosPrepObtenerVentaVinculada($pdo, $idPedidoPrep);
    if ($ventaVinculada) {
        $estadoCobroVenta = strtolower(trim((string)($ventaVinculada['estado_cobro'] ?? '')));
        if ($estadoCobroVenta === 'pagado') {
            pedidosPrepSincronizarVendidosDesdeVentas($pdo);
            throw new RuntimeException('El pedido ya fue cobrado en caja y no puede cancelarse');
        }
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE pedidos_preparacion
            SET estado = 'cancelado',
                fechaInicioPrep = NULL,
                fechaPreparado = NULL,
                reservado_por_cajero_id = NULL,
                reservado_por_cajero_nombre = NULL,
                reservado_at = NULL
            WHERE idPedidoPrep = ?");
        $stmt->execute([$idPedidoPrep]);
        pedidosPrepLiberarVentasVinculadas($pdo, $idPedidoPrep);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['idPedidoPrep' => $idPedidoPrep, 'estado' => 'cancelado'];
}

function pedidosPrepEliminar(PDO $pdo, int $idPedidoPrep): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);
    if ($idPedidoPrep <= 0) {
        throw new InvalidArgumentException('ID de pedido inválido');
    }

    $chk = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chk->execute([$idPedidoPrep]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Pedido no encontrado');
    }
    if ($row['estado'] === 'vendido') {
        throw new RuntimeException('El pedido ya fue vendido y no puede eliminarse');
    }

    $pdo->beginTransaction();
    try {
        if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
            $stV = $pdo->prepare("SELECT venta_id, estado_cobro FROM balmanz_ventas WHERE id_pedido_prep = ?");
            $stV->execute([$idPedidoPrep]);
            $ventas = $stV->fetchAll(PDO::FETCH_ASSOC);
            foreach ($ventas as $v) {
                if ($v['estado_cobro'] !== 'pagado') {
                    $vid = $v['venta_id'];
                    $pdo->prepare("DELETE FROM balmanz_venta_pagos WHERE venta_id = ?")->execute([$vid]);
                    $pdo->prepare("DELETE FROM balmanz_ventas_detalles WHERE venta_id = ?")->execute([$vid]);
                    try {
                        $pdo->prepare("DELETE FROM balmanz_venta_cambios WHERE venta_id = ?")->execute([$vid]);
                    } catch (Throwable $e) {}
                    $pdo->prepare("DELETE FROM balmanz_ventas WHERE venta_id = ?")->execute([$vid]);
                }
            }
        }

        $pdo->prepare("DELETE FROM pedidos_preparacion_detalle WHERE idPedidoPrep = ?")->execute([$idPedidoPrep]);
        $pdo->prepare("DELETE FROM pedidos_preparacion WHERE idPedidoPrep = ?")->execute([$idPedidoPrep]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['idPedidoPrep' => $idPedidoPrep, 'eliminado' => true];
}

function pedidosPrepPurgarCancelados(PDO $pdo): array
{
    pedidosPrepAsegurarEstadoCancelado($pdo);

    $pdo->beginTransaction();
    try {
        $stP = $pdo->query("SELECT idPedidoPrep FROM pedidos_preparacion WHERE estado = 'cancelado'");
        $pedidosCancelados = $stP->fetchAll(PDO::FETCH_COLUMN);

        $borradosPedidos = 0;
        if (!empty($pedidosCancelados)) {
            $inQueryP = implode(',', array_fill(0, count($pedidosCancelados), '?'));
            $pdo->prepare("DELETE FROM pedidos_preparacion_detalle WHERE idPedidoPrep IN ($inQueryP)")->execute($pedidosCancelados);
            $delP = $pdo->prepare("DELETE FROM pedidos_preparacion WHERE estado = 'cancelado'");
            $delP->execute();
            $borradosPedidos = $delP->rowCount();
        }

        $stV = $pdo->query("SELECT venta_id FROM balmanz_ventas WHERE estado_cobro = 'cancelado'");
        $ventasCanceladas = $stV->fetchAll(PDO::FETCH_COLUMN);

        $borradosVentas = 0;
        if (!empty($ventasCanceladas)) {
            $inQueryV = implode(',', array_fill(0, count($ventasCanceladas), '?'));
            $pdo->prepare("DELETE FROM balmanz_venta_pagos WHERE venta_id IN ($inQueryV)")->execute($ventasCanceladas);
            $pdo->prepare("DELETE FROM balmanz_ventas_detalles WHERE venta_id IN ($inQueryV)")->execute($ventasCanceladas);
            try {
                $pdo->prepare("DELETE FROM balmanz_venta_cambios WHERE venta_id IN ($inQueryV)")->execute($ventasCanceladas);
            } catch (Throwable $e) {}
            $delV = $pdo->prepare("DELETE FROM balmanz_ventas WHERE estado_cobro = 'cancelado'");
            $delV->execute();
            $borradosVentas = $delV->rowCount();
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'borrados_pedidos' => $borradosPedidos,
        'borrados_ventas' => $borradosVentas,
        'total_borrados' => ($borradosPedidos + $borradosVentas),
        'message' => "Se eliminaron $borradosPedidos pedidos y $borradosVentas ventas canceladas correctamente."
    ];
}

function pedidosPrepReactivar(PDO $pdo, int $idPedidoPrep): array
{
    throw new RuntimeException('Remontar pedidos cancelados está deshabilitado');
}

function pedidosPrepNormalizarIdUnidadItem(array $item, ?int $default = null): int
{
    $id = (int)($item['idUnidad'] ?? 0);
    if ($id <= 0 && $default !== null && $default > 0) {
        $id = $default;
    }
    if ($id <= 0) {
        $txt = strtoupper(trim((string)($item['unidad'] ?? $item['unidad_simbolo'] ?? '')));
        if (in_array($txt, ['KG', 'KGS', 'KILO', 'KILOS'], true)) {
            $id = 2;
        } else {
            $id = 1;
        }
    }
    return $id === 2 ? 2 : 1;
}

function pedidosPrepInsertarDetalleDesdeCarrito(PDO $pdo, int $idPedidoPrep, array $carritoFinal): void
{
    $stmtDet = $pdo->prepare("
        INSERT INTO pedidos_preparacion_detalle
            (idPedidoPrep, idProducto, nombre, idUnidad, cantidad, precio, subtotal)
        VALUES
            (:idpp, :idp, :nom, :idu, :cant, :precio, :sub)
    ");
    foreach ($carritoFinal as $item) {
        $stmtDet->execute([
            ':idpp' => $idPedidoPrep,
            ':idp' => ($item['idProducto'] ?? null) ? (int)$item['idProducto'] : null,
            ':nom' => htmlspecialchars(substr((string)($item['nombre'] ?? ''), 0, 200), ENT_QUOTES, 'UTF-8'),
            ':idu' => pedidosPrepNormalizarIdUnidadItem($item),
            ':cant' => abs((float)($item['cantidad'] ?? 1)),
            ':precio' => abs((float)($item['precio'] ?? 0)),
            ':sub' => abs((float)($item['subtotal'] ?? 0)),
        ]);
    }
}

function pedidosPrepActualizarPedido(
    PDO $pdo,
    int $idPedidoPrep,
    string $nombreCliente,
    int $idCliente,
    string $tipoPrecio,
    ?string $observaciones,
    array $carritoFinal,
    float $totalPedido,
    ?string $fechaProgramada = null
): array {
    if ($idPedidoPrep <= 0) {
        throw new InvalidArgumentException('ID de pedido inválido');
    }
    if (empty($carritoFinal)) {
        throw new InvalidArgumentException('El pedido debe tener al menos un producto');
    }

    $chk = $pdo->prepare("SELECT estado, codPedido FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chk->execute([$idPedidoPrep]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Pedido no encontrado');
    }

    $estado = (string)($row['estado'] ?? '');
    if (in_array($estado, ['vendido', 'cancelado'], true)) {
        throw new RuntimeException('El pedido no puede editarse en su estado actual');
    }

    $ventaVinculada = pedidosPrepObtenerVentaVinculada($pdo, $idPedidoPrep);
    if (pedidosPrepVentaBloqueaCocina($ventaVinculada)) {
        throw new RuntimeException('El pedido está en caja y no puede editarse');
    }

    $tipoPrecio = ($tipoPrecio === 'mayorista') ? 'mayorista' : 'minorista';
    $fechaProg = pedidosPrepNormalizarFechaProgramada($fechaProgramada);
    $nuevoEstado = $estado;
    $fechaPrepSql = '';
    if ($estado === 'preparado') {
        $nuevoEstado = 'en_preparacion';
        $fechaPrepSql = ', fechaPreparado = NULL';
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE pedidos_preparacion
            SET nombreCliente = :cli,
                tipoPrecio = :tipo,
                idCliente = :idc,
                observaciones = :obs,
                total = :total,
                estado = :estado,
                fechaProgramada = :fprog
                $fechaPrepSql
            WHERE idPedidoPrep = :idpp");
        $stmt->execute([
            ':cli' => htmlspecialchars($nombreCliente !== '' ? $nombreCliente : 'Cliente', ENT_QUOTES, 'UTF-8'),
            ':tipo' => $tipoPrecio,
            ':idc' => $idCliente > 0 ? $idCliente : null,
            ':obs' => $observaciones,
            ':total' => round($totalPedido, 2),
            ':estado' => $nuevoEstado,
            ':fprog' => $fechaProg,
            ':idpp' => $idPedidoPrep,
        ]);

        $pdo->prepare("DELETE FROM pedidos_preparacion_detalle WHERE idPedidoPrep = ?")->execute([$idPedidoPrep]);
        pedidosPrepInsertarDetalleDesdeCarrito($pdo, $idPedidoPrep, $carritoFinal);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'idPedidoPrep' => $idPedidoPrep,
        'codPedido' => (string)($row['codPedido'] ?? ''),
        'estado' => $nuevoEstado,
        'fechaProgramada' => $fechaProg,
    ];
}

function pedidosPrepRecotizarDetallePorCantidad(PDO $pdo, int $idPedidoPrep): void
{
    if ($idPedidoPrep <= 0) {
        return;
    }

    $chk = $pdo->prepare("SELECT tipoPrecio, idCliente FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chk->execute([$idPedidoPrep]);
    $pedido = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        return;
    }

    $tipoPrecio = strtolower(trim((string)($pedido['tipoPrecio'] ?? 'minorista')));
    $tipoPrecio = ($tipoPrecio === 'mayorista') ? 'mayorista' : 'minorista';
    $idCliente = (int)($pedido['idCliente'] ?? 0);

    $stmtDet = $pdo->prepare("
        SELECT idDetalle, idProducto, cantidad, precio, COALESCE(estadoItem, 'pendiente') AS estadoItem
        FROM pedidos_preparacion_detalle
        WHERE idPedidoPrep = ?
    ");
    $stmtDet->execute([$idPedidoPrep]);
    $rows = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return;
    }

    $upd = $pdo->prepare("
        UPDATE pedidos_preparacion_detalle
        SET precio = ?, subtotal = ?
        WHERE idDetalle = ? AND idPedidoPrep = ?
    ");

    $cantidadesPorProducto = [];
    foreach ($rows as $row) {
        $idP = (int)($row['idProducto'] ?? 0);
        $cant = round((float)($row['cantidad'] ?? 0), 3);
        $stIt = strtolower(trim((string)($row['estadoItem'] ?? 'pendiente')));
        if ($idP > 0 && $stIt !== 'sin_stock' && $cant > 0) {
            $cantidadesPorProducto[$idP] = ($cantidadesPorProducto[$idP] ?? 0.0) + $cant;
        }
    }

    foreach ($rows as $row) {
        $idDetalle = (int)($row['idDetalle'] ?? 0);
        $idProducto = (int)($row['idProducto'] ?? 0);
        $cantidad = round((float)($row['cantidad'] ?? 0), 3);
        $estadoItem = strtolower(trim((string)($row['estadoItem'] ?? 'pendiente')));
        if ($idDetalle <= 0 || $estadoItem === 'sin_stock' || $cantidad <= 0) {
            continue;
        }

        $precio = (float)($row['precio'] ?? 0);
        if ($idProducto > 0) {
            $cantTotalProd = (float)($cantidadesPorProducto[$idProducto] ?? $cantidad);
            $precioResuelto = pedidosPrepResolverPrecioUnitario($pdo, $idProducto, $cantTotalProd, $tipoPrecio, $idCliente);
            if ($precioResuelto > 0) {
                $precio = $precioResuelto;
            }
        }
        $precio = round(max(0, $precio), 2);
        $subtotal = round($precio * $cantidad, 2);
        $upd->execute([$precio, $subtotal, $idDetalle, $idPedidoPrep]);
    }

    $updTotal = $pdo->prepare("
        UPDATE pedidos_preparacion
        SET total = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM pedidos_preparacion_detalle
            WHERE idPedidoPrep = ?
              AND COALESCE(estadoItem, 'pendiente') <> 'sin_stock'
        )
        WHERE idPedidoPrep = ?
    ");
    $updTotal->execute([$idPedidoPrep, $idPedidoPrep]);
}

function pedidosPrepCambiarEstado(PDO $pdo, int $idPedidoPrep, string $nuevoEstado): array
{
    $estadosValidos = ['pendiente', 'en_preparacion', 'preparado'];
    if ($idPedidoPrep <= 0 || !in_array($nuevoEstado, $estadosValidos, true)) {
        throw new InvalidArgumentException('Datos inválidos');
    }

    $chk = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ?");
    $chk->execute([$idPedidoPrep]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row || in_array($row['estado'], ['vendido', 'cancelado'], true)) {
        throw new RuntimeException('Pedido no disponible para cambio de estado');
    }

    $estadoActual = (string)($row['estado'] ?? '');
    $ventaVinculada = pedidosPrepObtenerVentaVinculada($pdo, $idPedidoPrep);
    if (pedidosPrepVentaBloqueaCocina($ventaVinculada) && $estadoActual === 'preparado' && $nuevoEstado !== 'preparado') {
        $estadoCobroVenta = strtolower(trim((string)($ventaVinculada['estado_cobro'] ?? '')));
        if ($estadoCobroVenta === 'pagado') {
            pedidosPrepSincronizarVendidosDesdeVentas($pdo);
            throw new RuntimeException('El pedido ya fue cobrado en caja y no puede volver a preparación');
        }
        throw new RuntimeException('El pedido está en caja y no puede volver a preparación');
    }

    // Al marcar preparado: exigir ítems confirmados o sin stock, luego recotizar
    if ($nuevoEstado === 'preparado') {
        $pendientes = pedidosPrepItemsPendientesCocina($pdo, $idPedidoPrep);
        if (!empty($pendientes)) {
            $nombres = array_map(static function ($n) {
                return (string)$n;
            }, $pendientes);
            throw new RuntimeException(
                'Faltan artículos por pesar o marcar sin stock: ' . implode(', ', array_slice($nombres, 0, 5))
                . (count($nombres) > 5 ? '…' : '')
            );
        }
        $confirmados = pedidosPrepContarItemsConfirmados($pdo, $idPedidoPrep);
        if ($confirmados <= 0) {
            throw new RuntimeException('El pedido no tiene artículos disponibles (todos sin stock)');
        }
        pedidosPrepRecotizarDetallePorCantidad($pdo, $idPedidoPrep);
    }

    $setExtra = '';
    if ($nuevoEstado === 'en_preparacion') {
        $setExtra = ', fechaInicioPrep = COALESCE(fechaInicioPrep, NOW()), fechaPreparado = NULL';
    } elseif ($nuevoEstado === 'preparado') {
        $setExtra = ', fechaPreparado = NOW()';
    } elseif ($nuevoEstado === 'pendiente') {
        $setExtra = ', fechaInicioPrep = NULL, fechaPreparado = NULL';
    }

    $stmt = $pdo->prepare("
        UPDATE pedidos_preparacion
        SET estado = ? $setExtra
        WHERE idPedidoPrep = ?
    ");
    $stmt->execute([$nuevoEstado, $idPedidoPrep]);

    return ['idPedidoPrep' => $idPedidoPrep, 'estado' => $nuevoEstado];
}

function pedidosPrepNormalizarEstadoItem(?string $estado): string
{
    $estado = strtolower(trim((string)$estado));
    if ($estado === 'confirmado' || $estado === 'sin_stock') {
        return $estado;
    }
    return 'pendiente';
}

/** Nombres de ítems aún no pesados ni marcados sin stock. */
function pedidosPrepItemsPendientesCocina(PDO $pdo, int $idPedidoPrep): array
{
    $stmt = $pdo->prepare("
        SELECT nombre
        FROM pedidos_preparacion_detalle
        WHERE idPedidoPrep = ?
          AND COALESCE(estadoItem, 'pendiente') = 'pendiente'
        ORDER BY idDetalle ASC
    ");
    $stmt->execute([$idPedidoPrep]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

function pedidosPrepContarItemsConfirmados(PDO $pdo, int $idPedidoPrep): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM pedidos_preparacion_detalle
        WHERE idPedidoPrep = ?
          AND COALESCE(estadoItem, 'pendiente') = 'confirmado'
          AND cantidad > 0
    ");
    $stmt->execute([$idPedidoPrep]);
    return (int)$stmt->fetchColumn();
}

function pedidosPrepRecalcularTotalPedido(PDO $pdo, int $idPedidoPrep): float
{
    $updTotal = $pdo->prepare("
        UPDATE pedidos_preparacion
        SET total = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM pedidos_preparacion_detalle
            WHERE idPedidoPrep = ?
              AND COALESCE(estadoItem, 'pendiente') <> 'sin_stock'
        )
        WHERE idPedidoPrep = ?
    ");
    $updTotal->execute([$idPedidoPrep, $idPedidoPrep]);
    $selTotal = $pdo->prepare("SELECT total FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $selTotal->execute([$idPedidoPrep]);
    return (float)($selTotal->fetchColumn() ?: 0);
}

/**
 * Marca un ítem como sin stock (no se cobra / no va al ticket de cajero).
 */
function pedidosPrepMarcarSinStock(PDO $pdo, int $idPedidoPrep, int $idDetalle): array
{
    if ($idPedidoPrep <= 0 || $idDetalle <= 0) {
        throw new InvalidArgumentException('Datos inválidos');
    }

    $chkPedido = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chkPedido->execute([$idPedidoPrep]);
    $pedidoRow = $chkPedido->fetch(PDO::FETCH_ASSOC);
    if (!$pedidoRow) {
        throw new RuntimeException('Pedido no encontrado');
    }
    if (in_array((string)($pedidoRow['estado'] ?? ''), ['vendido', 'cancelado', 'listo_para_entregar', 'entregado'], true)) {
        throw new RuntimeException('No se puede editar el pedido en su estado actual');
    }

    $ventaVinculada = pedidosPrepObtenerVentaVinculada($pdo, $idPedidoPrep);
    if (pedidosPrepVentaBloqueaCocina($ventaVinculada)) {
        throw new RuntimeException('El pedido está en caja y no puede editarse');
    }

    $stmtItem = $pdo->prepare("SELECT idDetalle FROM pedidos_preparacion_detalle WHERE idDetalle = ? AND idPedidoPrep = ? LIMIT 1");
    $stmtItem->execute([$idDetalle, $idPedidoPrep]);
    if (!$stmtItem->fetch(PDO::FETCH_ASSOC)) {
        throw new RuntimeException('Ítem no encontrado para ese pedido');
    }

    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare("
            UPDATE pedidos_preparacion_detalle
            SET estadoItem = 'sin_stock',
                cantidad = 0,
                subtotal = 0
            WHERE idDetalle = ? AND idPedidoPrep = ?
        ");
        $upd->execute([$idDetalle, $idPedidoPrep]);
        $totalPedido = pedidosPrepRecalcularTotalPedido($pdo, $idPedidoPrep);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'idPedidoPrep' => $idPedidoPrep,
        'idDetalle' => $idDetalle,
        'estadoItem' => 'sin_stock',
        'cantidad' => 0.0,
        'subtotal' => 0.0,
        'total' => $totalPedido,
    ];
}

function pedidosPrepPrecioTramoAplicable(array $producto, float $cantidad): ?float
{
    $cantidad = $cantidad > 0 ? $cantidad : 1.0;
    $tramos = [
        ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)],
    ];
    usort($tramos, static function (array $a, array $b): int {
        return ((float)$b['desde']) <=> ((float)$a['desde']);
    });
    foreach ($tramos as $tramo) {
        $desde = (float)$tramo['desde'];
        $precio = (float)$tramo['precio'];
        if ($desde > 0 && $precio > 0 && ($cantidad >= ($desde - 0.0005))) {
            return $precio;
        }
    }
    return null;
}

/**
 * Precio unitario para pedidos de prep: cliente fijo > tramo por cantidad > mayorista/minorista.
 */
function pedidosPrepResolverPrecioUnitario(PDO $pdo, int $idProducto, float $cantidad, string $tipoPrecio, int $idCliente = 0): float
{
    if ($idProducto <= 0) {
        return 0.0;
    }
    $cantidad = $cantidad > 0 ? $cantidad : 1.0;
    $tipoPrecio = strtolower(trim($tipoPrecio)) === 'mayorista' ? 'mayorista' : 'minorista';

    if (function_exists('asegurarColumnasPreciosProducto')) {
        asegurarColumnasPreciosProducto();
    }

    try {
        $stmt = $pdo->prepare("
            SELECT idProducto, precio, precioMayorista, COALESCE(precioOferta, 0) AS precioOferta,
                   COALESCE(unidadesMayorista1, 0) AS unidadesMayorista1,
                   COALESCE(precioMayorista1, 0) AS precioMayorista1,
                   COALESCE(unidadesMayorista2, 0) AS unidadesMayorista2,
                   COALESCE(precioMayorista2, 0) AS precioMayorista2,
                   COALESCE(unidadesMayorista3, 0) AS unidadesMayorista3,
                   COALESCE(precioMayorista3, 0) AS precioMayorista3
            FROM productos
            WHERE idProducto = ?
            LIMIT 1
        ");
        $stmt->execute([$idProducto]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $prod = null;
    }
    if (!$prod) {
        return 0.0;
    }

    $precioOferta = (float)($prod['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return $precioOferta;
    }

    $resolverBaseModo = static function (array $prod, string $tipoPrecio, float $cantidad): float {
        $precioTramo = pedidosPrepPrecioTramoAplicable($prod, $cantidad);
        if ($precioTramo !== null) {
            return (float)$precioTramo;
        }
        return (float)($prod['precio'] ?? 0);
    };

    if ($idCliente > 0) {
        try {
            $stc = $pdo->prepare("
                SELECT precio, descuentoPct
                FROM producto_precio_cliente
                WHERE idCliente = ? AND idProducto = ?
                LIMIT 1
            ");
            $stc->execute([$idCliente, $idProducto]);
            $row = $stc->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $base = (float)($row['precio'] ?? 0);
                $descuento = (float)($row['descuentoPct'] ?? 0);
                if ($base <= 0) {
                    $base = $resolverBaseModo($prod, $tipoPrecio, $cantidad);
                }
                return round(max(0, $base) * (1 - ($descuento / 100)), 2);
            }
        } catch (Throwable $e) {
            // tabla puede no existir en algunos entornos
        }
    }

    return round(max(0, $resolverBaseModo($prod, $tipoPrecio, $cantidad)), 2);
}

function pedidosPrepActualizarCantidad(PDO $pdo, int $idPedidoPrep, int $idDetalle, float $cantidad, ?int $idUnidad = null): array
{
    $cantidad = round($cantidad, 3);
    if ($idPedidoPrep <= 0 || $idDetalle <= 0 || $cantidad <= 0) {
        throw new InvalidArgumentException('Datos inválidos para actualizar cantidad');
    }

    $chkPedido = $pdo->prepare("SELECT estado, tipoPrecio, idCliente FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
    $chkPedido->execute([$idPedidoPrep]);
    $pedidoRow = $chkPedido->fetch(PDO::FETCH_ASSOC);
    if (!$pedidoRow) {
        throw new RuntimeException('Pedido no encontrado');
    }
    if (($pedidoRow['estado'] ?? '') === 'vendido') {
        throw new RuntimeException('No se puede editar un pedido vendido');
    }

    $stmtItem = $pdo->prepare("SELECT precio, idProducto FROM pedidos_preparacion_detalle WHERE idDetalle = ? AND idPedidoPrep = ? LIMIT 1");
    $stmtItem->execute([$idDetalle, $idPedidoPrep]);
    $item = $stmtItem->fetch(PDO::FETCH_ASSOC);
    if (!$item) {
        throw new RuntimeException('Ítem no encontrado para ese pedido');
    }

    $tipoPrecio = strtolower(trim((string)($pedidoRow['tipoPrecio'] ?? 'minorista')));
    $tipoPrecio = ($tipoPrecio === 'mayorista') ? 'mayorista' : 'minorista';
    $idCliente = (int)($pedidoRow['idCliente'] ?? 0);
    $idProducto = (int)($item['idProducto'] ?? 0);

    $precio = (float)($item['precio'] ?? 0);
    if ($idProducto > 0) {
        $stSum = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM pedidos_preparacion_detalle WHERE idPedidoPrep = ? AND idProducto = ? AND idDetalle <> ? AND COALESCE(estadoItem, 'pendiente') <> 'sin_stock'");
        $stSum->execute([$idPedidoPrep, $idProducto, $idDetalle]);
        $cantOtros = (float)$stSum->fetchColumn();
        $cantTotalProd = round($cantidad + $cantOtros, 3);
        $precioResuelto = pedidosPrepResolverPrecioUnitario($pdo, $idProducto, $cantTotalProd, $tipoPrecio, $idCliente);
        if ($precioResuelto > 0) {
            $precio = $precioResuelto;
        }
    }
    $precio = round(max(0, $precio), 2);
    $subtotal = round($precio * $cantidad, 2);
    $idUnidadFinal = null;
    if ($idUnidad !== null) {
        $idUnidadFinal = ((int)$idUnidad === 2) ? 2 : 1;
    }

    $pdo->beginTransaction();
    try {
        if ($idUnidadFinal !== null) {
            $updDet = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET cantidad = ?, precio = ?, subtotal = ?, idUnidad = ?, estadoItem = 'confirmado' WHERE idDetalle = ? AND idPedidoPrep = ?");
            $updDet->execute([$cantidad, $precio, $subtotal, $idUnidadFinal, $idDetalle, $idPedidoPrep]);
        } else {
            $updDet = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET cantidad = ?, precio = ?, subtotal = ?, estadoItem = 'confirmado' WHERE idDetalle = ? AND idPedidoPrep = ?");
            $updDet->execute([$cantidad, $precio, $subtotal, $idDetalle, $idPedidoPrep]);
        }

        // Si hay otras líneas del mismo producto en este pedido, actualizar su precio unitario al nuevo tramo
        if ($idProducto > 0 && $precio > 0) {
            $updOtras = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET precio = ?, subtotal = ROUND(? * cantidad, 2) WHERE idPedidoPrep = ? AND idProducto = ? AND idDetalle <> ? AND COALESCE(estadoItem, 'pendiente') <> 'sin_stock'");
            $updOtras->execute([$precio, $precio, $idPedidoPrep, $idProducto, $idDetalle]);
        }

        $totalPedido = pedidosPrepRecalcularTotalPedido($pdo, $idPedidoPrep);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'idPedidoPrep' => $idPedidoPrep,
        'idDetalle' => $idDetalle,
        'cantidad' => $cantidad,
        'precio' => $precio,
        'subtotal' => $subtotal,
        'estadoItem' => 'confirmado',
        'total' => $totalPedido,
    ];
}

function pedidosPrepObtenerPorId(PDO $pdo, int $idPedidoPrep): ?array
{
    if ($idPedidoPrep <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
              p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta,
              COALESCE(p.fechaProgramada, DATE(p.fechaAlta)) AS fechaProgramada,
              p.fechaInicioPrep, p.fechaPreparado
        FROM pedidos_preparacion p
        WHERE p.idPedidoPrep = ?
        LIMIT 1
    ");
    $stmt->execute([$idPedidoPrep]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        return null;
    }

    $stmtDet = $pdo->prepare("
        SELECT d.idDetalle, d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
               COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
               COALESCE(d.idUnidad, p.idUnidad, 1) AS idUnidad,
               UPPER(TRIM(COALESCE(u.simbolo, ''))) AS unidad_simbolo,
               COALESCE(u.nombre, '') AS unidad_nombre
        FROM pedidos_preparacion_detalle d
        LEFT JOIN productos p ON p.idProducto = d.idProducto
        LEFT JOIN unidades u ON u.idUnidad = COALESCE(d.idUnidad, p.idUnidad, 1)
        WHERE d.idPedidoPrep = ?
        ORDER BY idDetalle ASC
    ");
    $stmtDet->execute([$idPedidoPrep]);
    $pedido['detalle'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

    $lista = [$pedido];
    pedidosPrepEnriquecerFechas($lista);
    return $lista[0];
}

function pedidosPrepNormalizarCodigoScan(string $codigoRaw): string
{
    $codigo = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($codigoRaw)));
    if ($codigo === '') {
        return '';
    }

    if (preg_match('/^PED([A-Z]{4}\d{4})/', $codigo, $m)) {
        return 'P' . $m[1];
    }

    if (preg_match('/^P[A-Z]{4}\d{4}$/', $codigo)) {
        return $codigo;
    }

    return $codigo;
}

function pedidosPrepBuscarPorCodigo(PDO $pdo, string $codigoRaw): ?array
{
    $rawTrim = trim($codigoRaw);
    if ($rawTrim === '') {
        return null;
    }

    $codigo = pedidosPrepNormalizarCodigoScan($rawTrim);

    // Extraer posible ID numérico de pedido (ej: "466", "#466", "PED-466", "P466", "466G")
    $idNum = 0;
    if (preg_match('/^(?:PED|P|#)?[-\s_]?(\d+)[A-Z]?$/i', $rawTrim, $m)) {
        $idNum = (int)$m[1];
    } elseif (ctype_digit($codigo)) {
        $idNum = (int)$codigo;
    }

    // Buscamos coincidencia:
    // 1) Por codPedido exacto o normalizado
    // 2) Por idPedidoPrep si hay candidato numérico
    // Ordenamos priorizando pedidos activos (preparado -> en prep/pendiente -> listo/vendido -> entregado)
    $sql = "
        SELECT idPedidoPrep, codPedido, nombreCliente, estado, total, tipoPrecio
        FROM pedidos_preparacion
        WHERE codPedido = :cod
           OR codPedido = :raw
    ";
    $params = [
        ':cod' => $codigo,
        ':raw' => strtoupper($rawTrim),
    ];

    if ($idNum > 0) {
        $sql .= " OR idPedidoPrep = :idNum ";
        $params[':idNum'] = $idNum;
    }

    $sql .= "
        ORDER BY 
            CASE 
                WHEN estado = 'preparado' THEN 1
                WHEN estado IN ('en_preparacion', 'pendiente') THEN 2
                WHEN estado IN ('listo_para_entregar', 'vendido') THEN 3
                WHEN estado = 'entregado' THEN 4
                ELSE 5
            END ASC,
            idPedidoPrep DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        return null;
    }

    $idPedidoPrep = (int)($pedido['idPedidoPrep'] ?? 0);
    $ventaId = null;
    $estadoCobro = null;

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($cols) && $idPedidoPrep > 0) {
            $stmtV = $pdo->prepare("
                SELECT venta_id, estado_cobro
                FROM balmanz_ventas
                WHERE id_pedido_prep = ?
                  AND estado_cobro IN ('pendiente', 'parcial')
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmtV->execute([$idPedidoPrep]);
            $venta = $stmtV->fetch(PDO::FETCH_ASSOC);
            if ($venta) {
                $ventaId = (string)($venta['venta_id'] ?? '');
                $estadoCobro = (string)($venta['estado_cobro'] ?? '');
            }
        }
    } catch (Throwable $e) {
        // ignorar si la columna/tabla no existe en este entorno
    }

    return [
        'idPedidoPrep' => $idPedidoPrep,
        'codPedido' => (string)($pedido['codPedido'] ?? ''),
        'nombreCliente' => (string)($pedido['nombreCliente'] ?? ''),
        'estado' => (string)($pedido['estado'] ?? ''),
        'total' => (float)($pedido['total'] ?? 0),
        'tipoPrecio' => (string)($pedido['tipoPrecio'] ?? 'minorista'),
        'venta_id' => $ventaId,
        'estado_cobro' => $estadoCobro,
    ];
}

function pedidosPrepDetalleCotizadoDesdeFilas(array $detalleRows): array
{
    $detalle = [];
    $total = 0.0;
    foreach ($detalleRows as $d) {
        $estadoItem = pedidosPrepNormalizarEstadoItem($d['estadoItem'] ?? null);
        if ($estadoItem === 'sin_stock') {
            continue;
        }
        $cantidadDet = round((float)($d['cantidad'] ?? 0), 3);
        if ($cantidadDet <= 0) {
            continue;
        }
        $precio = round((float)($d['precio'] ?? 0), 2);
        $subtotal = round((float)($d['subtotal'] ?? 0), 2);
        if ($subtotal <= 0 && $precio > 0) {
            $subtotal = round($precio * $cantidadDet, 2);
        } elseif ($precio <= 0 && $subtotal > 0 && $cantidadDet > 0) {
            $precio = round($subtotal / $cantidadDet, 2);
        }
        $idProductoDet = (int)($d['idProducto'] ?? 0);
        $idDetalle = (int)($d['idDetalle'] ?? 0);
        $detalle[] = [
            'idDetalle' => $idDetalle > 0 ? $idDetalle : null,
            'idProducto' => $idProductoDet > 0 ? $idProductoDet : null,
            'codProd' => !empty($d['codProd']) ? (string)$d['codProd'] : null,
            'nombre' => (string)($d['nombre'] ?? 'Producto'),
            'cantidad' => $cantidadDet,
            'precio' => $precio,
            'subtotal' => $subtotal,
            'estadoItem' => $estadoItem,
        ];
        $total += $subtotal;
    }

    return ['items' => $detalle, 'total' => round($total, 2)];
}

function pedidosPrepSincronizarBalmanzVentaPdo(PDO $pdo, string $ventaId, int $idPedidoPrep, int $idCajero, string $nombreCajero): array
{
    $ventaId = trim($ventaId);
    if ($ventaId === '' || $idPedidoPrep <= 0) {
        return ['success' => false, 'error' => 'Datos inválidos para sincronizar venta'];
    }

    $stmtDet = $pdo->prepare("
        SELECT d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
               COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
               COALESCE(p.codProd, d.idProducto) AS codProd
        FROM pedidos_preparacion_detalle d
        LEFT JOIN productos p ON p.idProducto = d.idProducto
        WHERE d.idPedidoPrep = ?
          AND COALESCE(d.estadoItem, 'pendiente') <> 'sin_stock'
        ORDER BY d.idDetalle ASC
    ");
    $stmtDet->execute([$idPedidoPrep]);
    $filas = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    $cotizado = pedidosPrepDetalleCotizadoDesdeFilas($filas);
    $detalle = $cotizado['items'];
    $totalVenta = (float)($cotizado['total'] ?? 0);
    if (empty($detalle)) {
        return ['success' => false, 'error' => 'El pedido no tiene ítems válidos'];
    }

    $cantItems = count($detalle);
    $cantTotal = array_sum(array_column($detalle, 'cantidad'));
    $itemsJson = json_encode($detalle, JSON_UNESCAPED_UNICODE);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM balmanz_ventas_detalles WHERE venta_id = ?")->execute([$ventaId]);

        $stmtDd = $pdo->prepare("INSERT INTO balmanz_ventas_detalles
            (venta_id, id_vendedor, codigo_vendedor, codigo_producto, id_producto, nombre, precio, cantidad, subtotal, vendedor)
            VALUES (:vid, :idv, :codv, :codp, :idp, :nom, :precio, :cant, :sub, :vend)");
        foreach ($detalle as $item) {
            $stmtDd->execute([
                ':vid' => $ventaId,
                ':idv' => $idCajero,
                ':codv' => (string)$idCajero,
                ':codp' => !empty($item['codProd']) ? (string)$item['codProd'] : (!empty($item['idProducto']) ? (string)$item['idProducto'] : '0'),
                ':idp' => !empty($item['idProducto']) ? (int)$item['idProducto'] : null,
                ':nom' => $item['nombre'],
                ':precio' => (float)$item['precio'],
                ':cant' => (float)$item['cantidad'],
                ':sub' => (float)$item['subtotal'],
                ':vend' => $nombreCajero,
            ]);
        }

        $pdo->prepare("UPDATE balmanz_ventas
            SET items_count = :items,
                cantidad_total = :cant,
                total = :total,
                saldo_pendiente = ROUND(:total - COALESCE(total_pagado, 0), 2),
                items_json = :json
            WHERE venta_id = :vid")
            ->execute([
                ':items' => $cantItems,
                ':cant' => $cantTotal,
                ':total' => $totalVenta,
                ':json' => $itemsJson,
                ':vid' => $ventaId,
            ]);

        $pdo->prepare("UPDATE pedidos_preparacion SET total = :total WHERE idPedidoPrep = :idpp")
            ->execute([':total' => $totalVenta, ':idpp' => $idPedidoPrep]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'success' => true,
        'venta_id' => $ventaId,
        'total' => $totalVenta,
        'items_count' => $cantItems,
        'cantidad_total' => $cantTotal,
        'detalle' => $detalle,
    ];
}

function pedidosPrepSincronizarBalmanzVentaMysqli(mysqli $conn, string $ventaId, int $idPedidoPrep, int $idCajero, string $nombreCajero): array
{
    $ventaId = trim($ventaId);
    if ($ventaId === '' || $idPedidoPrep <= 0) {
        return ['success' => false, 'error' => 'Datos inválidos para sincronizar venta'];
    }

    $ventaIdSafe = $conn->real_escape_string($ventaId);
    $resDet = $conn->query("
        SELECT d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
               COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
               COALESCE(p.codProd, d.idProducto) AS codProd
        FROM pedidos_preparacion_detalle d
        LEFT JOIN productos p ON p.idProducto = d.idProducto
        WHERE d.idPedidoPrep = $idPedidoPrep
          AND COALESCE(d.estadoItem, 'pendiente') <> 'sin_stock'
        ORDER BY d.idDetalle ASC
    ");
    if (!$resDet) {
        return ['success' => false, 'error' => 'No se pudo leer el detalle del pedido'];
    }

    $filas = [];
    while ($row = $resDet->fetch_assoc()) {
        $filas[] = $row;
    }

    $cotizado = pedidosPrepDetalleCotizadoDesdeFilas($filas);
    $detalle = $cotizado['items'];
    $totalVenta = (float)($cotizado['total'] ?? 0);
    if (empty($detalle)) {
        return ['success' => false, 'error' => 'El pedido no tiene ítems válidos'];
    }

    $cantItems = count($detalle);
    $cantTotal = array_sum(array_column($detalle, 'cantidad'));
    $itemsJson = $conn->real_escape_string(json_encode($detalle, JSON_UNESCAPED_UNICODE));
    $totalSql = number_format($totalVenta, 2, '.', '');
    $cantSql = number_format($cantTotal, 3, '.', '');
    $nombreCajeroSafe = $conn->real_escape_string($nombreCajero);

    $conn->begin_transaction();
    try {
        if (!$conn->query("DELETE FROM balmanz_ventas_detalles WHERE venta_id = '$ventaIdSafe'")) {
            throw new RuntimeException('No se pudo limpiar el detalle de la venta');
        }

        foreach ($detalle as $item) {
            $idp = !empty($item['idProducto']) ? (int)$item['idProducto'] : 0;
            $codp = !empty($item['codProd']) ? (string)$item['codProd'] : ($idp > 0 ? (string)$idp : '0');
            $nom = $conn->real_escape_string((string)($item['nombre'] ?? 'Producto'));
            $precioSql = number_format((float)($item['precio'] ?? 0), 2, '.', '');
            $cantItemSql = number_format((float)($item['cantidad'] ?? 0), 3, '.', '');
            $subSql = number_format((float)($item['subtotal'] ?? 0), 2, '.', '');
            $codpSafe = $conn->real_escape_string($codp);
            $idpSql = $idp > 0 ? (string)$idp : 'NULL';
            $okIns = $conn->query("INSERT INTO balmanz_ventas_detalles
                (venta_id, id_vendedor, codigo_vendedor, codigo_producto, id_producto, nombre, precio, cantidad, subtotal, vendedor)
                VALUES ('$ventaIdSafe', $idCajero, '$idCajero', '$codpSafe', $idpSql, '$nom', $precioSql, $cantItemSql, $subSql, '$nombreCajeroSafe')");
            if (!$okIns) {
                throw new RuntimeException('No se pudo insertar detalle de venta');
            }
        }

        $okUpd = $conn->query("UPDATE balmanz_ventas
            SET items_count = $cantItems,
                cantidad_total = $cantSql,
                total = $totalSql,
                saldo_pendiente = ROUND($totalSql - COALESCE(total_pagado, 0), 2),
                items_json = '$itemsJson'
            WHERE venta_id = '$ventaIdSafe'");
        if (!$okUpd) {
            throw new RuntimeException('No se pudo actualizar la venta');
        }

        $conn->query("UPDATE pedidos_preparacion SET total = $totalSql WHERE idPedidoPrep = $idPedidoPrep");
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }

    $resVenta = $conn->query("SELECT total_pagado, estado_cobro FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    $totalPagado = 0.0;
    $estadoCobro = 'pendiente';
    if ($resVenta && $resVenta->num_rows > 0) {
        $rowVenta = $resVenta->fetch_assoc();
        $totalPagado = round((float)($rowVenta['total_pagado'] ?? 0), 2);
        $estadoCobro = (string)($rowVenta['estado_cobro'] ?? 'pendiente');
    }
    $saldoPendiente = max(0, round($totalVenta - $totalPagado, 2));

    return [
        'success' => true,
        'venta_id' => $ventaId,
        'total' => $totalVenta,
        'saldo_pendiente' => $saldoPendiente,
        'items_count' => $cantItems,
        'cantidad_total' => $cantTotal,
        'estado_cobro' => $estadoCobro,
        'detalle' => $detalle,
    ];
}
