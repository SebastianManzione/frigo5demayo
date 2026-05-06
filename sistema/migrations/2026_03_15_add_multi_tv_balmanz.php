<?php
include __DIR__ . '/../clases/conexion.php';
include __DIR__ . '/../../config_balmanz.php';

try {
    $pdo->beginTransaction();

    $pdo->exec("CREATE TABLE IF NOT EXISTS balmanz_tvs (
        id_tv VARCHAR(60) NOT NULL,
        nombre VARCHAR(120) NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        es_default TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id_tv),
        INDEX idx_balmanz_tvs_activo (activo),
        INDEX idx_balmanz_tvs_default (es_default)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS balmanz_tv_productos (
        id_tv VARCHAR(60) NOT NULL,
        idProducto INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_tv, idProducto),
        INDEX idx_balmanz_tv_prod_producto (idProducto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $cfg = loadBalmanzConfig();
    $tvDefaultId = strtolower(trim((string)($cfg['tv_default_id'] ?? 'default')));
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvDefaultId)) {
        $tvDefaultId = 'default';
    }

    $stTv = $pdo->prepare("INSERT INTO balmanz_tvs (id_tv, nombre, activo, es_default)
                           VALUES (:id_tv, :nombre, 1, 1)
                           ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1, es_default = 1");
    $stTv->execute([
        ':id_tv' => $tvDefaultId,
        ':nombre' => 'TV Principal',
    ]);

    $stUpdDefaults = $pdo->prepare("UPDATE balmanz_tvs SET es_default = CASE WHEN id_tv = :id_tv THEN 1 ELSE 0 END");
    $stUpdDefaults->execute([':id_tv' => $tvDefaultId]);

    $countMap = (int)$pdo->query("SELECT COUNT(*) FROM balmanz_tv_productos")->fetchColumn();
    if ($countMap === 0) {
        $resProductos = $pdo->query("SELECT idProducto FROM productos WHERE activo = 1 AND COALESCE(en_tv, 0) = 1");
        $stIns = $pdo->prepare("INSERT IGNORE INTO balmanz_tv_productos (id_tv, idProducto) VALUES (:id_tv, :idProducto)");
        while ($row = $resProductos->fetch(PDO::FETCH_ASSOC)) {
            $idProducto = (int)($row['idProducto'] ?? 0);
            if ($idProducto <= 0) {
                continue;
            }
            $stIns->execute([
                ':id_tv' => $tvDefaultId,
                ':idProducto' => $idProducto,
            ]);
        }
    }

    $pdo->commit();
    echo 'OK: multi-TV Balmanz creado. TV default=' . $tvDefaultId;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
