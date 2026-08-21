<?php

function asegurarTablasTurneroMysqli(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_turnero_config (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nombre_rollo VARCHAR(100) NOT NULL DEFAULT 'Rollo 1',
        numero_desde INT NOT NULL DEFAULT 1,
        numero_hasta INT NOT NULL DEFAULT 99,
        ultimo_numero INT NOT NULL DEFAULT 0,
        evento_global_id BIGINT NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $colsCfg = [];
    $resCols = $conn->query("SHOW COLUMNS FROM balmanz_turnero_config");
    if ($resCols) {
        while ($col = $resCols->fetch_assoc()) {
            $colsCfg[strtolower((string)($col['Field'] ?? ''))] = true;
        }
    }
    if (!isset($colsCfg['ultimo_numero'])) {
        $conn->query("ALTER TABLE balmanz_turnero_config ADD COLUMN ultimo_numero INT NOT NULL DEFAULT 0 AFTER numero_hasta");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_turnero_ventanillas (
        ventanilla TINYINT NOT NULL PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL DEFAULT '',
        turno_actual INT DEFAULT NULL,
        activa TINYINT NOT NULL DEFAULT 1,
        evento_id BIGINT NOT NULL DEFAULT 0,
        llamado_at TIMESTAMP NULL DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_turnero_llamados (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        numero INT NOT NULL,
        ventanilla TINYINT NOT NULL,
        tipo ENUM('llamar','repetir') NOT NULL DEFAULT 'llamar',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_turnero_llamados_created (created_at),
        INDEX idx_turnero_llamados_ventanilla (ventanilla)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $resCfg = $conn->query("SELECT id FROM balmanz_turnero_config ORDER BY id ASC LIMIT 1");
    if (!$resCfg || $resCfg->num_rows === 0) {
        $conn->query("INSERT INTO balmanz_turnero_config (nombre_rollo, numero_desde, numero_hasta, ultimo_numero, evento_global_id)
                      VALUES ('Rollo 1', 1, 99, 0, 0)");
    }

    $cfg = loadBalmanzConfig();
    $cantidad = max(1, min(8, (int)($cfg['turnero_cantidad_ventanillas'] ?? 4)));

    for ($v = 1; $v <= $cantidad; $v++) {
        $nombreDefault = 'Balanza ' . $v;
        $nombreSql = $conn->real_escape_string($nombreDefault);
        $conn->query("INSERT IGNORE INTO balmanz_turnero_ventanillas (ventanilla, nombre, activa, evento_id)
                      VALUES ($v, '$nombreSql', 1, 0)");
        // Renombrar defaults viejos "Ventanilla N" → "Balanza N"
        $conn->query("UPDATE balmanz_turnero_ventanillas
                      SET nombre = '$nombreSql'
                      WHERE ventanilla = $v AND (nombre = '' OR nombre = 'Ventanilla $v')");
    }
}

function obtenerConfigTurneroMysqli(mysqli $conn): array {
    asegurarTablasTurneroMysqli($conn);

    $row = $conn->query("SELECT id, nombre_rollo, numero_desde, numero_hasta, ultimo_numero, evento_global_id, updated_at
                         FROM balmanz_turnero_config ORDER BY id ASC LIMIT 1")->fetch_assoc();

    if (!is_array($row)) {
        return [
            'id' => 1,
            'nombre_rollo' => 'Rollo 1',
            'numero_desde' => 1,
            'numero_hasta' => 99,
            'ultimo_numero' => 0,
            'proximo_numero' => 1,
            'evento_global_id' => 0,
            'updated_at' => null,
        ];
    }

    $desde = max(1, (int)$row['numero_desde']);
    $hasta = max($desde, (int)$row['numero_hasta']);
    $ultimo = max(0, (int)$row['ultimo_numero']);
    $proximo = ($ultimo < $desde) ? $desde : ($ultimo + 1);
    if ($proximo > $hasta) {
        $proximo = null;
    }

    return [
        'id' => (int)$row['id'],
        'nombre_rollo' => (string)$row['nombre_rollo'],
        'numero_desde' => $desde,
        'numero_hasta' => $hasta,
        'ultimo_numero' => $ultimo,
        'proximo_numero' => $proximo,
        'evento_global_id' => (int)$row['evento_global_id'],
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

function listarVentanillasTurneroMysqli(mysqli $conn): array {
    asegurarTablasTurneroMysqli($conn);

    $cfg = loadBalmanzConfig();
    $cantidad = max(1, min(8, (int)($cfg['turnero_cantidad_ventanillas'] ?? 4)));

    $items = [];
    $res = $conn->query("SELECT ventanilla, nombre, turno_actual, activa, evento_id, llamado_at
                         FROM balmanz_turnero_ventanillas
                         WHERE ventanilla <= $cantidad
                         ORDER BY ventanilla ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = [
                'ventanilla' => (int)$row['ventanilla'],
                'nombre' => (string)$row['nombre'],
                'turno_actual' => $row['turno_actual'] !== null ? (int)$row['turno_actual'] : null,
                'activa' => !empty($row['activa']),
                'evento_id' => (int)$row['evento_id'],
                'llamado_at' => $row['llamado_at'],
            ];
        }
    }

    return $items;
}

function normalizarNumeroTurnero(int $numero, array $configTurnero): int {
    $desde = max(1, (int)($configTurnero['numero_desde'] ?? 1));
    $hasta = max($desde, (int)($configTurnero['numero_hasta'] ?? 99));
    return max($desde, min($hasta, $numero));
}

function validarNumeroTurnero(int $numero, array $configTurnero): ?string {
    $desde = max(1, (int)($configTurnero['numero_desde'] ?? 1));
    $hasta = max($desde, (int)($configTurnero['numero_hasta'] ?? 99));
    if ($numero < $desde || $numero > $hasta) {
        return "El número debe estar entre $desde y $hasta";
    }
    return null;
}

function validarVentanillaTurnero(int $ventanilla): ?string {
    $cfg = loadBalmanzConfig();
    $cantidad = max(1, min(8, (int)($cfg['turnero_cantidad_ventanillas'] ?? 4)));
    if ($ventanilla < 1 || $ventanilla > $cantidad) {
        return 'Balanza / ventanilla inválida';
    }
    return null;
}

function resolverVentanillaDesdeBalanza(int $balanzaNumero): int {
    $balanzaNumero = max(1, $balanzaNumero);
    $cfg = loadBalmanzConfig();
    $cantidad = max(1, min(8, (int)($cfg['turnero_cantidad_ventanillas'] ?? 4)));
    if ($balanzaNumero > $cantidad) {
        return $cantidad;
    }
    return $balanzaNumero;
}

function obtenerEstadoTurneroMysqli(mysqli $conn): array {
    $cfgGlobal = loadBalmanzConfig();
    $configTurnero = obtenerConfigTurneroMysqli($conn);
    $ventanillas = listarVentanillasTurneroMysqli($conn);

    return [
        'config' => $configTurnero,
        'ventanillas' => $ventanillas,
        'ultimos' => obtenerUltimosLlamadosTurneroMysqli($conn, 3),
        'settings' => [
            'turnero_refresh_ms' => max(1000, (int)($cfgGlobal['turnero_refresh_ms'] ?? 2500)),
            'turnero_sonido_activo' => !empty($cfgGlobal['turnero_sonido_activo']),
            'turnero_sonido_tipo' => normalizarSonidoTurnero($cfgGlobal['turnero_sonido_tipo'] ?? 'triple'),
            'turnero_spotlight_ms' => max(2500, min(12000, (int)($cfgGlobal['turnero_spotlight_ms'] ?? 6000))),
            'turnero_cantidad_ventanillas' => max(1, min(8, (int)($cfgGlobal['turnero_cantidad_ventanillas'] ?? 4))),
            'nombre_negocio' => (string)($cfgGlobal['nombre_negocio'] ?? 'Frigo 5 de Mayo'),
            'tv_page_build' => (string)@filemtime(__DIR__ . '/sistema/lista_precios_tv.php'),
        ],
    ];
}

function normalizarSonidoTurnero($tipo): string {
    $tipo = strtolower(trim((string)$tipo));
    return in_array($tipo, ['ding', 'campana', 'beep', 'triple'], true) ? $tipo : 'triple';
}

function obtenerUltimosLlamadosTurneroMysqli(mysqli $conn, int $limit = 3): array {
    asegurarTablasTurneroMysqli($conn);
    $limit = max(1, min(10, $limit));
    $items = [];
    $res = $conn->query("SELECT l.id, l.numero, l.ventanilla, l.tipo, l.created_at,
                                COALESCE(NULLIF(TRIM(v.nombre), ''), CONCAT('Balanza ', l.ventanilla)) AS nombre
                         FROM balmanz_turnero_llamados l
                         LEFT JOIN balmanz_turnero_ventanillas v ON v.ventanilla = l.ventanilla
                         ORDER BY l.id DESC
                         LIMIT $limit");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = [
                'id' => (int)$row['id'],
                'numero' => (int)$row['numero'],
                'ventanilla' => (int)$row['ventanilla'],
                'nombre' => (string)$row['nombre'],
                'tipo' => (string)$row['tipo'],
                'created_at' => $row['created_at'],
            ];
        }
    }
    return $items;
}

function guardarConfigTurneroMysqli(mysqli $conn, array $payload): array {
    asegurarTablasTurneroMysqli($conn);

    $configActual = obtenerConfigTurneroMysqli($conn);
    $nombreRollo = trim((string)($payload['nombre_rollo'] ?? $configActual['nombre_rollo']));
    if ($nombreRollo === '') {
        $nombreRollo = 'Rollo 1';
    }

    $numeroDesde = max(1, (int)($payload['numero_desde'] ?? $configActual['numero_desde']));
    $numeroHasta = max($numeroDesde, (int)($payload['numero_hasta'] ?? $configActual['numero_hasta']));
    $numeroHasta = min(999, $numeroHasta);

    $nombreSql = $conn->real_escape_string($nombreRollo);
    $id = (int)$configActual['id'];

    if (!$conn->query("UPDATE balmanz_turnero_config
                       SET nombre_rollo = '$nombreSql', numero_desde = $numeroDesde, numero_hasta = $numeroHasta
                       WHERE id = $id LIMIT 1")) {
        throw new RuntimeException('No se pudo guardar la configuración del rollo');
    }

    return obtenerConfigTurneroMysqli($conn);
}

function registrarLlamadoTurneroMysqli(mysqli $conn, int $ventanilla, int $numero, string $tipo = 'llamar', bool $avanzarContador = false): array {
    asegurarTablasTurneroMysqli($conn);

    $errVent = validarVentanillaTurnero($ventanilla);
    if ($errVent !== null) {
        throw new InvalidArgumentException($errVent);
    }

    $configTurnero = obtenerConfigTurneroMysqli($conn);
    $errNum = validarNumeroTurnero($numero, $configTurnero);
    if ($errNum !== null) {
        throw new InvalidArgumentException($errNum);
    }

    $tipo = ($tipo === 'repetir') ? 'repetir' : 'llamar';
    $numero = normalizarNumeroTurnero($numero, $configTurnero);
    $idCfg = (int)$configTurnero['id'];

    $setExtra = '';
    if ($avanzarContador && $tipo === 'llamar') {
        $setExtra = ', ultimo_numero = ' . (int)$numero;
    }

    if (!$conn->query("UPDATE balmanz_turnero_config SET evento_global_id = evento_global_id + 1{$setExtra} WHERE id = $idCfg LIMIT 1")) {
        throw new RuntimeException('No se pudo actualizar el evento global');
    }

    $configTurnero = obtenerConfigTurneroMysqli($conn);
    $eventoId = (int)$configTurnero['evento_global_id'];

    $nombreVent = 'Balanza ' . $ventanilla;
    $resVent = $conn->query("SELECT nombre FROM balmanz_turnero_ventanillas WHERE ventanilla = $ventanilla LIMIT 1");
    if ($resVent && ($rowVent = $resVent->fetch_assoc())) {
        $nombreVent = trim((string)($rowVent['nombre'] ?? $nombreVent));
        if ($nombreVent === '') {
            $nombreVent = 'Balanza ' . $ventanilla;
        }
    }

    $nombreSql = $conn->real_escape_string($nombreVent);
    $sqlVent = "INSERT INTO balmanz_turnero_ventanillas (ventanilla, nombre, turno_actual, activa, evento_id, llamado_at)
                VALUES ($ventanilla, '$nombreSql', $numero, 1, $eventoId, NOW())
                ON DUPLICATE KEY UPDATE
                    turno_actual = VALUES(turno_actual),
                    evento_id = VALUES(evento_id),
                    llamado_at = VALUES(llamado_at),
                    activa = 1";
    if (!$conn->query($sqlVent)) {
        throw new RuntimeException('No se pudo actualizar la ventanilla');
    }

    $tipoSql = $conn->real_escape_string($tipo);
    $conn->query("INSERT INTO balmanz_turnero_llamados (numero, ventanilla, tipo) VALUES ($numero, $ventanilla, '$tipoSql')");

    $estado = obtenerEstadoTurneroMysqli($conn);
    $estado['numero_llamado'] = $numero;
    $estado['ventanilla_llamada'] = $ventanilla;
    return $estado;
}

function llamarSiguienteTurneroMysqli(mysqli $conn, int $ventanilla): array {
    asegurarTablasTurneroMysqli($conn);

    $errVent = validarVentanillaTurnero($ventanilla);
    if ($errVent !== null) {
        throw new InvalidArgumentException($errVent);
    }

    $configTurnero = obtenerConfigTurneroMysqli($conn);
    $proximo = $configTurnero['proximo_numero'] ?? null;
    if ($proximo === null) {
        $hasta = (int)$configTurnero['numero_hasta'];
        throw new InvalidArgumentException("Fin del rollo (llegó a $hasta). Cambiá el rollo y tocá Nuevo rollo.");
    }

    return registrarLlamadoTurneroMysqli($conn, $ventanilla, (int)$proximo, 'llamar', true);
}

function repetirLlamadoTurneroMysqli(mysqli $conn, int $ventanilla): array {
    asegurarTablasTurneroMysqli($conn);

    $errVent = validarVentanillaTurnero($ventanilla);
    if ($errVent !== null) {
        throw new InvalidArgumentException($errVent);
    }

    $res = $conn->query("SELECT turno_actual FROM balmanz_turnero_ventanillas WHERE ventanilla = $ventanilla LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    if (!$row || $row['turno_actual'] === null) {
        throw new InvalidArgumentException('No hay turno para repetir en esta ventanilla');
    }

    return registrarLlamadoTurneroMysqli($conn, $ventanilla, (int)$row['turno_actual'], 'repetir');
}

function limpiarVentanillaTurneroMysqli(mysqli $conn, int $ventanilla): array {
    asegurarTablasTurneroMysqli($conn);

    $errVent = validarVentanillaTurnero($ventanilla);
    if ($errVent !== null) {
        throw new InvalidArgumentException($errVent);
    }

    $conn->query("UPDATE balmanz_turnero_ventanillas
                  SET turno_actual = NULL, llamado_at = NULL
                  WHERE ventanilla = $ventanilla LIMIT 1");

    return obtenerEstadoTurneroMysqli($conn);
}

function nuevoRolloTurneroMysqli(mysqli $conn, array $payload = []): array {
    asegurarTablasTurneroMysqli($conn);

    if (!empty($payload)) {
        guardarConfigTurneroMysqli($conn, $payload);
    }

    $conn->query("UPDATE balmanz_turnero_ventanillas SET turno_actual = NULL, llamado_at = NULL, evento_id = 0");
    $config = obtenerConfigTurneroMysqli($conn);
    $conn->query("UPDATE balmanz_turnero_config
                  SET ultimo_numero = 0, evento_global_id = evento_global_id + 1
                  WHERE id = " . (int)$config['id'] . " LIMIT 1");

    return obtenerEstadoTurneroMysqli($conn);
}

function guardarNombreVentanillaTurneroMysqli(mysqli $conn, int $ventanilla, string $nombre): array {
    asegurarTablasTurneroMysqli($conn);

    $errVent = validarVentanillaTurnero($ventanilla);
    if ($errVent !== null) {
        throw new InvalidArgumentException($errVent);
    }

    $nombre = trim($nombre);
    if ($nombre === '') {
        $nombre = 'Ventanilla ' . $ventanilla;
    }
    $nombreSql = $conn->real_escape_string($nombre);

    $conn->query("INSERT INTO balmanz_turnero_ventanillas (ventanilla, nombre, activa, evento_id)
                  VALUES ($ventanilla, '$nombreSql', 1, 0)
                  ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)");

    return obtenerEstadoTurneroMysqli($conn);
}
