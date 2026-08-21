<?php

require_once dirname(__DIR__, 2) . '/config_db_runtime.php';

function transferenciasEmailSystemTimezone(): DateTimeZone
{
    $tzName = defined('SYSTEM_TIMEZONE') ? (string)SYSTEM_TIMEZONE : 'America/Argentina/Buenos_Aires';
    if ($tzName === '' || !in_array($tzName, timezone_identifiers_list(), true)) {
        $tzName = 'America/Argentina/Buenos_Aires';
    }

    try {
        return new DateTimeZone($tzName);
    } catch (Throwable $e) {
        return new DateTimeZone('America/Argentina/Buenos_Aires');
    }
}

function transferenciasEmailEnsureConfigColumns(PDO $pdo): void
{
    $required = [
        'imap_host' => "VARCHAR(190) NULL DEFAULT NULL",
        'imap_port' => "INT NULL DEFAULT 993",
        'imap_encryption' => "VARCHAR(20) NULL DEFAULT 'ssl'",
        'imap_user' => "VARCHAR(190) NULL DEFAULT NULL",
        'imap_pass' => "VARCHAR(190) NULL DEFAULT NULL",
        'imap_folder' => "VARCHAR(120) NULL DEFAULT 'INBOX'",
        'imap_validate_cert' => "TINYINT(1) NOT NULL DEFAULT 0",
        'imap_default_limit' => "INT NULL DEFAULT 30",
    ];

    $cols = $pdo->query("SHOW COLUMNS FROM config")->fetchAll(PDO::FETCH_ASSOC);
    $existing = [];
    foreach ($cols as $col) {
        $name = trim((string)($col['Field'] ?? ''));
        if ($name !== '') {
            $existing[$name] = true;
        }
    }

    foreach ($required as $field => $definition) {
        if (!isset($existing[$field])) {
            $pdo->exec("ALTER TABLE config ADD COLUMN " . $field . " " . $definition);
        }
    }
}

function transferenciasEmailConfig(): array
{
    $dbConfig = [];
    try {
        $pdo = frigoDbRuntimePdo();
        transferenciasEmailEnsureConfigColumns($pdo);
        $stmt = $pdo->query("SELECT imap_host, imap_port, imap_encryption, imap_user, imap_pass, imap_folder, imap_validate_cert, imap_default_limit FROM config WHERE idConfig = 1 LIMIT 1");
        $dbConfig = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        $dbConfig = [];
    }

    $port = getenv('FRIGO_MAIL_IMAP_PORT');
    $limit = getenv('FRIGO_MAIL_IMAP_LIMIT');

    return [
        'host' => trim((string)($dbConfig['imap_host'] ?? (getenv('FRIGO_MAIL_IMAP_HOST') ?: ''))),
        'port' => (int)($dbConfig['imap_port'] ?? ($port !== false && $port !== '' ? $port : 993)),
        'encryption' => strtolower(trim((string)($dbConfig['imap_encryption'] ?? (getenv('FRIGO_MAIL_IMAP_ENCRYPTION') ?: 'ssl')))),
        'username' => trim((string)($dbConfig['imap_user'] ?? (getenv('FRIGO_MAIL_IMAP_USER') ?: ''))),
        'password' => (string)($dbConfig['imap_pass'] ?? (getenv('FRIGO_MAIL_IMAP_PASS') ?: '')),
        'folder' => trim((string)($dbConfig['imap_folder'] ?? (getenv('FRIGO_MAIL_IMAP_FOLDER') ?: 'INBOX'))),
        'validate_cert' => (int)($dbConfig['imap_validate_cert'] ?? (getenv('FRIGO_MAIL_IMAP_VALIDATE_CERT') ?: '0')) === 1,
        'default_limit' => (int)($dbConfig['imap_default_limit'] ?? ($limit !== false && $limit !== '' ? $limit : 30)),
    ];
}

function transferenciasEmailConfigErrors(array $cfg): array
{
    $errors = [];
    $envMap = [
        'host' => 'FRIGO_MAIL_IMAP_HOST',
        'username' => 'FRIGO_MAIL_IMAP_USER',
        'password' => 'FRIGO_MAIL_IMAP_PASS',
    ];
    foreach (['host', 'username', 'password'] as $key) {
        if (trim((string)($cfg[$key] ?? '')) === '') {
            $errors[] = 'Falta configurar ' . $envMap[$key];
        }
    }
    if ((int)($cfg['port'] ?? 0) <= 0) {
        $errors[] = 'FRIGO_MAIL_IMAP_PORT debe ser mayor a cero';
    }
    return $errors;
}

function transferenciasEmailCooldownFilePath(): string
{
    return dirname(__DIR__) . '/cache/imap_cooldown.json';
}

function transferenciasEmailReadCooldownState(): array
{
    $path = transferenciasEmailCooldownFilePath();
    if (!is_file($path)) {
        return [];
    }

    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function transferenciasEmailWriteCooldownState(array $state): void
{
    $path = transferenciasEmailCooldownFilePath();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    @file_put_contents(
        $path,
        json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
}

function transferenciasEmailSetCooldown(int $seconds, string $reason): void
{
    $seconds = max(60, $seconds);
    transferenciasEmailWriteCooldownState([
        'blocked_until' => time() + $seconds,
        'reason' => trim($reason),
        'updated_at' => date('c'),
    ]);
}

function transferenciasEmailClearCooldown(): void
{
    $path = transferenciasEmailCooldownFilePath();
    if (is_file($path)) {
        @unlink($path);
    }
}

function transferenciasEmailCooldownMessage(): string
{
    $state = transferenciasEmailReadCooldownState();
    $until = (int)($state['blocked_until'] ?? 0);
    if ($until <= 0) {
        return '';
    }

    $remaining = $until - time();
    if ($remaining <= 0) {
        transferenciasEmailClearCooldown();
        return '';
    }

    $mins = (int)ceil($remaining / 60);
    return 'La casilla IMAP está temporalmente en cooldown para evitar más bloqueos. Reintentá en aproximadamente ' . $mins . ' minuto(s).';
}

function transferenciasEmailFriendlyImapError(string $rawError): string
{
    $msg = trim($rawError);
    if ($msg === '') {
        return 'No se pudo conectar a la casilla IMAP.';
    }

    $normalized = strtolower($msg);

    if (strpos($normalized, 'too many login failures') !== false || strpos($normalized, 'too many failed login attempts') !== false) {
        return 'La casilla IMAP fue bloqueada temporalmente por demasiados intentos fallidos. Espera 15-30 minutos y verificá usuario/clave (o clave de aplicación) antes de reintentar.';
    }

    if (strpos($normalized, 'authentication failed') !== false || strpos($normalized, 'invalid credentials') !== false) {
        return 'Autenticación IMAP fallida. Revisá usuario/contraseña y, si aplica, usá clave de aplicación.';
    }

    if (strpos($normalized, 'certificate') !== false || strpos($normalized, 'ssl') !== false || strpos($normalized, 'tls') !== false) {
        return 'Error SSL/TLS en IMAP. Revisá host, puerto y tipo de seguridad (SSL/TLS/notls).';
    }

    return $msg;
}

function transferenciasEmailShouldSetCooldown(string $rawError): bool
{
    $msg = strtolower(trim($rawError));
    if ($msg === '') {
        return false;
    }

    return (
        strpos($msg, 'too many login failures') !== false ||
        strpos($msg, 'too many failed login attempts') !== false ||
        strpos($msg, 'authentication failed') !== false ||
        strpos($msg, 'invalid credentials') !== false
    );
}

function transferenciasEmailMailboxString(array $cfg): string
{
    $flags = '/imap';
    if (($cfg['encryption'] ?? '') === 'ssl') {
        $flags .= '/ssl';
    } elseif (($cfg['encryption'] ?? '') === 'tls') {
        $flags .= '/tls';
    } elseif (($cfg['encryption'] ?? '') === 'notls') {
        $flags .= '/notls';
    }
    if (empty($cfg['validate_cert'])) {
        $flags .= '/novalidate-cert';
    }

    return '{' . $cfg['host'] . ':' . (int)$cfg['port'] . $flags . '}' . ($cfg['folder'] ?: 'INBOX');
}

function transferenciasEmailConfigFromArray(array $input): array
{
    return [
        'host' => trim((string)($input['imap_host'] ?? $input['host'] ?? '')),
        'port' => max(1, (int)($input['imap_port'] ?? $input['port'] ?? 993)),
        'encryption' => strtolower(trim((string)($input['imap_encryption'] ?? $input['encryption'] ?? 'ssl'))),
        'username' => trim((string)($input['imap_user'] ?? $input['username'] ?? '')),
        'password' => (string)($input['imap_pass'] ?? $input['password'] ?? ''),
        'folder' => trim((string)($input['imap_folder'] ?? $input['folder'] ?? 'INBOX')),
        'validate_cert' => (int)($input['imap_validate_cert'] ?? $input['validate_cert'] ?? 0) === 1,
        'default_limit' => max(1, (int)($input['imap_default_limit'] ?? $input['default_limit'] ?? 30)),
    ];
}

function transferenciasEmailEnsureTable(PDO $pdo): void
{
    transferenciasEmailEnsureConfigColumns($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS transferencias_email (
        id_transferencia_email INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        source_type ENUM('email','manual') NOT NULL DEFAULT 'email',
        mailbox_name VARCHAR(120) NOT NULL DEFAULT 'INBOX',
        uid_mailbox BIGINT NULL DEFAULT NULL,
        message_id VARCHAR(255) NULL DEFAULT NULL,
        fecha_email DATETIME NULL DEFAULT NULL,
        remitente_nombre VARCHAR(180) NULL DEFAULT NULL,
        remitente_email VARCHAR(180) NULL DEFAULT NULL,
        asunto VARCHAR(255) NULL DEFAULT NULL,
        cuerpo_resumen MEDIUMTEXT NULL,
        monto DECIMAL(14,2) NULL DEFAULT NULL,
        moneda VARCHAR(10) NOT NULL DEFAULT 'ARS',
        referencia VARCHAR(120) NULL DEFAULT NULL,
        cbu_alias VARCHAR(120) NULL DEFAULT NULL,
        ordenante VARCHAR(180) NULL DEFAULT NULL,
        estado ENUM('pendiente','confirmada','descartada') NOT NULL DEFAULT 'pendiente',
        observaciones TEXT NULL,
        payload_json LONGTEXT NULL,
        hash_email CHAR(64) NOT NULL,
        imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_transferencias_mail_uid (mailbox_name, uid_mailbox),
        UNIQUE KEY uk_transferencias_hash (hash_email),
        KEY idx_transferencias_estado (estado),
        KEY idx_transferencias_fecha (fecha_email),
        KEY idx_transferencias_monto (monto),
        KEY idx_transferencias_remitente (remitente_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Limpia fechas inválidas antiguas (epoch) por parseos previos.
    $pdo->exec("UPDATE transferencias_email
        SET fecha_email = NULL
        WHERE fecha_email IS NOT NULL AND fecha_email < '1971-01-01 00:00:00'");

    transferenciasPendientesEnsureObjects($pdo);
}

function transferenciasPendientesEnsureObjects(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS transferencias_pendientes (
        id_transferencia_pendiente INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        fuente ENUM('email','mercadopago','cuenta_dni','manual','otro') NOT NULL DEFAULT 'email',
        subfuente VARCHAR(80) NULL DEFAULT NULL,
        origen_notificacion VARCHAR(30) NOT NULL DEFAULT 'imap',
        estado ENUM('pendiente','confirmada','descartada','conciliada') NOT NULL DEFAULT 'pendiente',
        fecha_notificacion DATETIME NULL DEFAULT NULL,
        fecha_acreditacion DATETIME NULL DEFAULT NULL,
        monto DECIMAL(14,2) NULL DEFAULT NULL,
        moneda VARCHAR(10) NOT NULL DEFAULT 'ARS',
        referencia VARCHAR(120) NULL DEFAULT NULL,
        external_id VARCHAR(120) NULL DEFAULT NULL,
        ordenante_nombre VARCHAR(180) NULL DEFAULT NULL,
        ordenante_email VARCHAR(180) NULL DEFAULT NULL,
        asunto VARCHAR(255) NULL DEFAULT NULL,
        detalle MEDIUMTEXT NULL,
        mailbox_name VARCHAR(120) NULL DEFAULT NULL,
        uid_mailbox BIGINT NULL DEFAULT NULL,
        id_transferencia_email INT NULL DEFAULT NULL,
        id_venta INT NULL DEFAULT NULL,
        payload_json LONGTEXT NULL,
        observaciones TEXT NULL,
        hash_unico CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_transferencias_pendientes_hash (hash_unico),
        KEY idx_transferencias_pendientes_estado (estado),
        KEY idx_transferencias_pendientes_fuente (fuente),
        KEY idx_transferencias_pendientes_fecha (fecha_notificacion),
        KEY idx_transferencias_pendientes_external (external_id),
        KEY idx_transferencias_pendientes_mail (mailbox_name, uid_mailbox)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE OR REPLACE VIEW vw_transferencias_pendientes AS
        SELECT
            tp.id_transferencia_pendiente,
            tp.fuente,
            tp.subfuente,
            tp.origen_notificacion,
            tp.estado,
            tp.fecha_notificacion,
            tp.fecha_acreditacion,
            tp.monto,
            tp.moneda,
            tp.referencia,
            tp.external_id,
            tp.ordenante_nombre,
            tp.ordenante_email,
            tp.asunto,
            tp.detalle,
            tp.mailbox_name,
            tp.uid_mailbox,
            tp.id_transferencia_email,
            tp.id_venta,
            tp.observaciones,
            tp.payload_json,
            tp.created_at,
            tp.updated_at
        FROM transferencias_pendientes tp
        WHERE tp.estado = 'pendiente'");

    // Enlaza pendientes IMAP con su fila legacy si faltaba el id.
    $pdo->exec("UPDATE transferencias_pendientes tp
        INNER JOIN transferencias_email te
            ON te.mailbox_name = tp.mailbox_name
           AND te.uid_mailbox = tp.uid_mailbox
        SET tp.id_transferencia_email = te.id_transferencia_email
        WHERE tp.id_transferencia_email IS NULL
          AND tp.origen_notificacion = 'imap'");

    // Elimina duplicados de importaciones antiguas por mailbox+UID y conserva el más nuevo.
    $pdo->exec("DELETE tp_old
        FROM transferencias_pendientes tp_old
        INNER JOIN transferencias_pendientes tp_new
            ON tp_old.mailbox_name = tp_new.mailbox_name
           AND tp_old.uid_mailbox = tp_new.uid_mailbox
           AND tp_old.origen_notificacion = 'imap'
           AND tp_new.origen_notificacion = 'imap'
           AND tp_old.id_transferencia_pendiente < tp_new.id_transferencia_pendiente
        WHERE tp_old.uid_mailbox IS NOT NULL");

    // Limpia fechas inválidas antiguas (epoch) por parseos previos.
    $pdo->exec("UPDATE transferencias_pendientes
        SET fecha_notificacion = NULL
        WHERE fecha_notificacion IS NOT NULL AND fecha_notificacion < '1971-01-01 00:00:00'");
}

function transferenciasPendientesDetectFuente(string $subject, string $body, string $fromEmail = ''): array
{
    $normalize = static function (string $txt): string {
        $txt = mb_strtolower(trim($txt), 'UTF-8');
        $txt = preg_replace('/\s+/u', ' ', $txt) ?? $txt;
        // Normaliza tildes para comparar sin depender de encoding exacto.
        $txt = strtr($txt, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ]);
        return trim($txt);
    };

    $subjectNorm = $normalize($subject);
    $bodyNorm = $normalize($body);
    $fromNorm = $normalize($fromEmail);
    $haystack = trim($subjectNorm . "\n" . $bodyNorm . "\n" . $fromNorm);

    $wallet = transferenciasEmailExtractField($body, [
        '/billetera\s*: ?\s*([^\n\r]{3,80})/iu',
    ]);
    $walletNorm = $normalize($wallet);

    $esMercadoPago = (
        mb_strpos($haystack, 'mercadopago', 0, 'UTF-8') !== false ||
        mb_strpos($haystack, 'mercado pago', 0, 'UTF-8') !== false ||
        mb_strpos($haystack, 'mercado-pago', 0, 'UTF-8') !== false ||
        mb_strpos($haystack, 'mpago', 0, 'UTF-8') !== false ||
        mb_strpos($fromNorm, 'mercadopago', 0, 'UTF-8') !== false ||
        mb_strpos($fromNorm, 'mpago', 0, 'UTF-8') !== false ||
        mb_strpos($fromNorm, 'mercadopago.com', 0, 'UTF-8') !== false ||
        mb_strpos($walletNorm, 'mercadopago', 0, 'UTF-8') !== false ||
        mb_strpos($walletNorm, 'mercado pago', 0, 'UTF-8') !== false
    );

    if ($esMercadoPago) {
        $subfuente = 'email_mercadopago';
        if ($fromNorm !== '' && mb_strpos($fromNorm, 'mercadopago', 0, 'UTF-8') !== false) {
            $subfuente = 'email_mercadopago_oficial';
        }
        return ['fuente' => 'mercadopago', 'subfuente' => $subfuente];
    }

    $esCuentaDni = (
        mb_strpos($haystack, 'cuenta dni', 0, 'UTF-8') !== false ||
        mb_strpos($haystack, 'cuentadni', 0, 'UTF-8') !== false ||
        mb_strpos($haystack, 'banco provincia', 0, 'UTF-8') !== false ||
        mb_strpos($fromNorm, 'bancoprovincia', 0, 'UTF-8') !== false ||
        mb_strpos($fromNorm, 'cuentadni', 0, 'UTF-8') !== false ||
        mb_strpos($walletNorm, 'cuenta dni', 0, 'UTF-8') !== false
    );

    if ($esCuentaDni) {
        $subfuente = 'email_cuenta_dni';
        if ($fromNorm !== '' && mb_strpos($fromNorm, 'bancoprovincia', 0, 'UTF-8') !== false) {
            $subfuente = 'email_cuenta_dni_bapro';
        } elseif ($fromNorm !== '' && mb_strpos($fromNorm, 'cuentadni', 0, 'UTF-8') !== false) {
            $subfuente = 'email_cuenta_dni_app';
        }
        return ['fuente' => 'cuenta_dni', 'subfuente' => $subfuente];
    }

    return ['fuente' => 'email', 'subfuente' => 'email_generico'];
}

function transferenciasPendientesReclasificarFuentes(PDO $pdo, int $limit = 300): array
{
    $limit = max(10, min(1000, $limit));

    $sql = "SELECT
            id_transferencia_pendiente,
            fuente,
            subfuente,
            asunto,
            detalle,
            ordenante_email,
            payload_json
        FROM transferencias_pendientes
        WHERE estado = 'pendiente'
          AND origen_notificacion = 'imap'
          AND fuente IN ('email', 'cuenta_dni', 'mercadopago')
        ORDER BY COALESCE(updated_at, created_at) DESC, id_transferencia_pendiente DESC
        LIMIT $limit";

    $res = $pdo->query($sql);
    if (!$res) {
        return ['checked' => 0, 'updated' => 0];
    }

    $checked = 0;
    $updated = 0;
    $stUpd = $pdo->prepare("UPDATE transferencias_pendientes
        SET fuente = :fuente,
            subfuente = :subfuente,
            updated_at = CURRENT_TIMESTAMP
        WHERE id_transferencia_pendiente = :id");

    while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
        $checked++;
        $payload = [];
        $rawPayload = (string)($row['payload_json'] ?? '');
        if ($rawPayload !== '') {
            $decoded = json_decode($rawPayload, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $subject = trim((string)($payload['subject'] ?? $row['asunto'] ?? ''));
        $body = trim((string)($payload['body'] ?? $row['detalle'] ?? ''));
        $fromEmail = trim((string)($payload['from_email'] ?? $row['ordenante_email'] ?? ''));
        $ordenante = trim((string)($payload['ordenante'] ?? $row['ordenante_email'] ?? ''));
        $textoCompleto = trim($subject . "\n" . $body . "\n" . $fromEmail . "\n" . $ordenante);

        $detected = transferenciasPendientesDetectFuente($subject, $body, $fromEmail);
        if ($detected['fuente'] !== 'mercadopago' && preg_match('/mercado\s*pago|mercadopago|mpago/i', $textoCompleto)) {
            $detected = ['fuente' => 'mercadopago', 'subfuente' => 'reclasificado_mercadopago'];
        }
        $fuenteNueva = (string)($detected['fuente'] ?? 'email');
        $subfuenteNueva = (string)($detected['subfuente'] ?? 'email_generico');
        $fuenteActual = trim((string)($row['fuente'] ?? 'email'));
        $subfuenteActual = trim((string)($row['subfuente'] ?? ''));

        if ($fuenteNueva !== $fuenteActual || $subfuenteNueva !== $subfuenteActual) {
            $stUpd->execute([
                ':fuente' => $fuenteNueva,
                ':subfuente' => $subfuenteNueva !== '' ? $subfuenteNueva : null,
                ':id' => (int)($row['id_transferencia_pendiente'] ?? 0),
            ]);
            $updated++;
        }
    }

    return ['checked' => $checked, 'updated' => $updated];
}

function transferenciasPendientesUpsert(PDO $pdo, array $row): bool
{
    transferenciasPendientesEnsureObjects($pdo);

    $stmt = $pdo->prepare("INSERT INTO transferencias_pendientes (
        fuente, subfuente, origen_notificacion, estado, fecha_notificacion,
        fecha_acreditacion, monto, moneda, referencia, external_id,
        ordenante_nombre, ordenante_email, asunto, detalle, mailbox_name,
        uid_mailbox, id_transferencia_email, id_venta, payload_json,
        observaciones, hash_unico
    ) VALUES (
        :fuente, :subfuente, :origen_notificacion, :estado, :fecha_notificacion,
        :fecha_acreditacion, :monto, :moneda, :referencia, :external_id,
        :ordenante_nombre, :ordenante_email, :asunto, :detalle, :mailbox_name,
        :uid_mailbox, :id_transferencia_email, :id_venta, :payload_json,
        :observaciones, :hash_unico
    ) ON DUPLICATE KEY UPDATE
        fuente = VALUES(fuente),
        subfuente = VALUES(subfuente),
        origen_notificacion = VALUES(origen_notificacion),
        fecha_notificacion = VALUES(fecha_notificacion),
        fecha_acreditacion = COALESCE(VALUES(fecha_acreditacion), fecha_acreditacion),
        monto = VALUES(monto),
        moneda = VALUES(moneda),
        referencia = VALUES(referencia),
        external_id = VALUES(external_id),
        ordenante_nombre = VALUES(ordenante_nombre),
        ordenante_email = VALUES(ordenante_email),
        asunto = VALUES(asunto),
        detalle = VALUES(detalle),
        mailbox_name = VALUES(mailbox_name),
        uid_mailbox = VALUES(uid_mailbox),
        id_transferencia_email = COALESCE(VALUES(id_transferencia_email), id_transferencia_email),
        id_venta = COALESCE(VALUES(id_venta), id_venta),
        payload_json = VALUES(payload_json),
        observaciones = VALUES(observaciones),
        estado = CASE
            WHEN transferencias_pendientes.estado IN ('confirmada','descartada','conciliada') THEN transferencias_pendientes.estado
            ELSE VALUES(estado)
        END,
        updated_at = CURRENT_TIMESTAMP");

    return $stmt->execute([
        ':fuente' => $row['fuente'] ?? 'email',
        ':subfuente' => $row['subfuente'] ?? null,
        ':origen_notificacion' => $row['origen_notificacion'] ?? 'imap',
        ':estado' => $row['estado'] ?? 'pendiente',
        ':fecha_notificacion' => $row['fecha_notificacion'] ?? null,
        ':fecha_acreditacion' => $row['fecha_acreditacion'] ?? null,
        ':monto' => $row['monto'] ?? null,
        ':moneda' => $row['moneda'] ?? 'ARS',
        ':referencia' => $row['referencia'] ?? null,
        ':external_id' => $row['external_id'] ?? null,
        ':ordenante_nombre' => $row['ordenante_nombre'] ?? null,
        ':ordenante_email' => $row['ordenante_email'] ?? null,
        ':asunto' => $row['asunto'] ?? null,
        ':detalle' => $row['detalle'] ?? null,
        ':mailbox_name' => $row['mailbox_name'] ?? null,
        ':uid_mailbox' => $row['uid_mailbox'] ?? null,
        ':id_transferencia_email' => $row['id_transferencia_email'] ?? null,
        ':id_venta' => $row['id_venta'] ?? null,
        ':payload_json' => $row['payload_json'] ?? null,
        ':observaciones' => $row['observaciones'] ?? null,
        ':hash_unico' => $row['hash_unico'] ?? hash('sha256', json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
    ]);
}

function transferenciasPendientesBuildFromEmailParsed(array $parsed, ?int $idTransferenciaEmail = null): array
{
    $subject = trim((string)($parsed['asunto'] ?? ''));
    $body = trim((string)($parsed['cuerpo_resumen'] ?? ''));
    $fromEmail = trim((string)($parsed['remitente_email'] ?? ''));
    $detected = transferenciasPendientesDetectFuente($subject, $body, $fromEmail);

    $mailboxName = (string)($parsed['mailbox_name'] ?? 'INBOX');
    $uidMailbox = (string)($parsed['uid_mailbox'] ?? '');
    $messageId = (string)($parsed['message_id'] ?? '');

    return [
        'fuente' => $detected['fuente'],
        'subfuente' => $detected['subfuente'],
        'origen_notificacion' => ($parsed['source_type'] ?? '') === 'manual' ? 'manual' : 'imap',
        'estado' => $parsed['estado'] ?? 'pendiente',
        'fecha_notificacion' => $parsed['fecha_email'] ?? null,
        'monto' => $parsed['monto'] ?? null,
        'moneda' => $parsed['moneda'] ?? 'ARS',
        'referencia' => $parsed['referencia'] ?? null,
        'external_id' => $parsed['message_id'] ?? null,
        'ordenante_nombre' => $parsed['ordenante'] ?? ($parsed['remitente_nombre'] ?? null),
        'ordenante_email' => $parsed['remitente_email'] ?? null,
        'asunto' => $parsed['asunto'] ?? null,
        'detalle' => $parsed['cuerpo_resumen'] ?? null,
        'mailbox_name' => $parsed['mailbox_name'] ?? null,
        'uid_mailbox' => $parsed['uid_mailbox'] ?? null,
        'id_transferencia_email' => $idTransferenciaEmail,
        'payload_json' => $parsed['payload_json'] ?? null,
        'observaciones' => $parsed['observaciones'] ?? null,
        'hash_unico' => hash('sha256', 'imap|' . $mailboxName . '|' . $uidMailbox . '|' . $messageId),
    ];
}

function transferenciasPendientesUpdateState(PDO $pdo, int $idTransferenciaPendiente, string $estado, string $observaciones = ''): void
{
    transferenciasPendientesEnsureObjects($pdo);

    if (!in_array($estado, ['pendiente', 'confirmada', 'descartada', 'conciliada'], true)) {
        throw new InvalidArgumentException('Estado inválido para transferencias pendientes.');
    }

    $stmt = $pdo->prepare("UPDATE transferencias_pendientes
        SET estado = :estado,
            observaciones = :observaciones,
            updated_at = CURRENT_TIMESTAMP
        WHERE id_transferencia_pendiente = :id");
    $stmt->execute([
        ':estado' => $estado,
        ':observaciones' => trim($observaciones),
        ':id' => $idTransferenciaPendiente,
    ]);
}

function transferenciasPendientesSyncStateByEmailId(PDO $pdo, int $idTransferenciaEmail, string $estado, string $observaciones = ''): void
{
    transferenciasPendientesEnsureObjects($pdo);

    if ($idTransferenciaEmail <= 0) {
        return;
    }

    $stmt = $pdo->prepare("UPDATE transferencias_pendientes
        SET estado = :estado,
            observaciones = :observaciones,
            updated_at = CURRENT_TIMESTAMP
        WHERE id_transferencia_email = :idEmail");
    $stmt->execute([
        ':estado' => $estado,
        ':observaciones' => trim($observaciones),
        ':idEmail' => $idTransferenciaEmail,
    ]);
}

function transferenciasPendientesRegistrarMercadoPago(PDO $pdo, array $paymentData): void
{
    transferenciasPendientesEnsureObjects($pdo);

    $paymentId = trim((string)($paymentData['payment_id'] ?? ''));
    if ($paymentId === '') {
        throw new InvalidArgumentException('payment_id es obligatorio para registrar MercadoPago.');
    }

    $fecha = trim((string)($paymentData['fecha_notificacion'] ?? ''));
    if ($fecha === '') {
        $fecha = (new DateTimeImmutable('now', transferenciasEmailSystemTimezone()))->format('Y-m-d H:i:s');
    }

    $row = [
        'fuente' => 'mercadopago',
        'subfuente' => trim((string)($paymentData['subfuente'] ?? 'webhook_mp')) ?: 'webhook_mp',
        'origen_notificacion' => trim((string)($paymentData['origen_notificacion'] ?? 'webhook')) ?: 'webhook',
        'estado' => trim((string)($paymentData['estado'] ?? 'pendiente')) ?: 'pendiente',
        'fecha_notificacion' => $fecha,
        'fecha_acreditacion' => !empty($paymentData['fecha_acreditacion']) ? (string)$paymentData['fecha_acreditacion'] : null,
        'monto' => isset($paymentData['monto']) ? (float)$paymentData['monto'] : null,
        'moneda' => trim((string)($paymentData['moneda'] ?? 'ARS')) ?: 'ARS',
        'referencia' => trim((string)($paymentData['referencia'] ?? '')) ?: null,
        'external_id' => $paymentId,
        'ordenante_nombre' => trim((string)($paymentData['ordenante_nombre'] ?? '')) ?: null,
        'ordenante_email' => trim((string)($paymentData['ordenante_email'] ?? '')) ?: null,
        'asunto' => trim((string)($paymentData['asunto'] ?? 'Pago acreditado MercadoPago')),
        'detalle' => trim((string)($paymentData['detalle'] ?? 'Notificación de pago exitoso por MercadoPago')),
        'id_venta' => !empty($paymentData['id_venta']) ? (int)$paymentData['id_venta'] : null,
        'payload_json' => $paymentData['payload_json'] ?? null,
        'observaciones' => trim((string)($paymentData['observaciones'] ?? '')) ?: null,
        'hash_unico' => hash('sha256', 'mercadopago|' . $paymentId),
    ];

    transferenciasPendientesUpsert($pdo, $row);
}

function transferenciasEmailEnsureSidebar(PDO $pdo): void
{
    $exists = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE nombre_archivo = 'transferencias_email' LIMIT 1");
    $exists->execute();
    if ($exists->fetchColumn()) {
        return;
    }

    $parentId = 0;
    $stCaja = $pdo->prepare("SELECT idItemSidebar FROM items_sidebar_sub WHERE nombre_archivo = 'caja_admin' LIMIT 1");
    $stCaja->execute();
    $parentCaja = $stCaja->fetchColumn();
    if ($parentCaja) {
        $parentId = (int)$parentCaja;
    }

    if ($parentId <= 0) {
        $stParent = $pdo->query("SELECT idItemSidebar FROM items_sidebar WHERE LOWER(nombre) LIKE '%caja%' ORDER BY idItemSidebar ASC LIMIT 1");
        $parentId = (int)($stParent ? $stParent->fetchColumn() : 0);
    }

    if ($parentId <= 0) {
        $parentId = 16;
    }

    $stOrder = $pdo->prepare("SELECT COALESCE(MAX(orden), 0) FROM items_sidebar_sub WHERE idItemSidebar = :idParent");
    $stOrder->execute([':idParent' => $parentId]);
    $nextOrder = (int)$stOrder->fetchColumn() + 1;

    $stmt = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
                 VALUES (:idParent, :archivo, :nombre, :icono, :orden, 1)");
    $stmt->execute([
        ':idParent' => $parentId,
      ':archivo' => 'transferencias_email',
      ':nombre' => 'Transferencias Email',
      ':icono' => '<i class="fas fa-envelope-open-text nav-icon text-primary"></i>',
        ':orden' => $nextOrder,
    ]);
}

function transferenciasEmailDecodeHeader(?string $value): string
{
    $value = (string)$value;
    if ($value === '') {
        return '';
    }

    if (function_exists('imap_mime_header_decode')) {
        $parts = imap_mime_header_decode($value);
        if (is_array($parts) && !empty($parts)) {
            $decoded = '';
            foreach ($parts as $part) {
                $charset = strtoupper((string)($part->charset ?? 'UTF-8'));
                $text = (string)($part->text ?? '');
                if ($charset !== 'DEFAULT' && $charset !== 'UTF-8' && function_exists('iconv')) {
                    $converted = @iconv($charset, 'UTF-8//IGNORE', $text);
                    $decoded .= $converted !== false ? $converted : $text;
                } else {
                    $decoded .= $text;
                }
            }
            return trim($decoded);
        }
    }

    if (function_exists('iconv_mime_decode')) {
        $decoded = @iconv_mime_decode($value, 0, 'UTF-8');
        if (is_string($decoded) && $decoded !== '') {
            return trim($decoded);
        }
    }

    return trim($value);
}

function transferenciasEmailMailboxLabel(array $cfg): string
{
    return trim((string)($cfg['folder'] ?? 'INBOX')) ?: 'INBOX';
}

function transferenciasEmailNormalizeText(string $text): string
{
    // Normaliza NBSP y espacios unicode comunes antes de limpiar HTML.
    $text = str_replace(["\xC2\xA0", '&nbsp;'], ' ', $text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $text) ?? $text;
    $text = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $text) ?? $text;
    $text = strip_tags($text);
    $text = preg_replace('/\r\n|\r/u', "\n", $text) ?? $text;
    $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
    $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
    return trim($text);
}

function transferenciasEmailParseDate(?string $rawDate): ?string
{
    $rawDate = trim((string)$rawDate);
    if ($rawDate === '') {
        return null;
    }

    $tz = transferenciasEmailSystemTimezone();

    try {
        // Si el header no trae offset explícito, DateTime usaría la timezone del servidor.
        // Forzamos la timezone local del sistema para evitar corrimientos por UTC/Berlin.
        $dt = new DateTimeImmutable($rawDate, $tz);
        return $dt->setTimezone($tz)->format('Y-m-d H:i:s');
    } catch (Throwable $e) {
    }

    foreach (['D, d M Y H:i:s', 'D, d M Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'd/m/Y H:i:s', 'd/m/Y H:i'] as $format) {
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $rawDate, $tz);
        if ($dt instanceof DateTimeImmutable) {
            return $dt->setTimezone($tz)->format('Y-m-d H:i:s');
        }
    }

    return null;
}

function transferenciasEmailDecodeTransfer(string $raw, int $encoding): string
{
    switch ($encoding) {
        case 3: // BASE64
            $decoded = base64_decode($raw, true);
            return $decoded !== false ? $decoded : $raw;
        case 4: // QUOTED-PRINTABLE
            return quoted_printable_decode($raw);
        default:
            return $raw;
    }
}

function transferenciasEmailCharsetToUtf8(string $text, string $charset): string
{
    $charset = strtoupper(trim($charset));
    if ($charset === '' || $charset === 'UTF-8' || $charset === 'DEFAULT') {
        return $text;
    }

    if (function_exists('iconv')) {
        $converted = @iconv($charset, 'UTF-8//IGNORE', $text);
        if ($converted !== false) {
            return $converted;
        }
    }

    return $text;
}

function transferenciasEmailFlattenParts(stdClass $structure, string $prefix = ''): array
{
    $all = [];
    $partNo = $prefix === '' ? '1' : $prefix;
    $all[] = ['part_no' => $partNo, 'part' => $structure];

    if (!empty($structure->parts) && is_array($structure->parts)) {
        foreach ($structure->parts as $idx => $sub) {
            $subNo = $prefix === '' ? (string)($idx + 1) : ($prefix . '.' . ($idx + 1));
            foreach (transferenciasEmailFlattenParts($sub, $subNo) as $row) {
                $all[] = $row;
            }
        }
    }

    return $all;
}

function transferenciasEmailPartCharset(stdClass $part): string
{
    if (!empty($part->parameters) && is_array($part->parameters)) {
        foreach ($part->parameters as $param) {
            $attr = strtoupper((string)($param->attribute ?? ''));
            if ($attr === 'CHARSET') {
                return (string)($param->value ?? 'UTF-8');
            }
        }
    }
    return 'UTF-8';
}

function transferenciasEmailExtractBody($mailbox, int $uid): string
{
    $structure = @imap_fetchstructure($mailbox, $uid, FT_UID);
    if (!$structure || !($structure instanceof stdClass)) {
        $raw = (string)@imap_body($mailbox, $uid, FT_UID | FT_PEEK);
        return transferenciasEmailNormalizeText($raw);
    }

    $plainParts = [];
    $htmlParts = [];
    foreach (transferenciasEmailFlattenParts($structure) as $entry) {
        /** @var stdClass $part */
        $part = $entry['part'];
        $partNo = (string)$entry['part_no'];

        $isText = ((int)($part->type ?? -1) === 0);
        if (!$isText) {
            continue;
        }

        $subtype = strtoupper((string)($part->subtype ?? 'PLAIN'));
        $raw = (string)@imap_fetchbody($mailbox, $uid, $partNo, FT_UID | FT_PEEK);
        if ($raw === '' && $partNo === '1') {
            $raw = (string)@imap_body($mailbox, $uid, FT_UID | FT_PEEK);
        }

        $decoded = transferenciasEmailDecodeTransfer($raw, (int)($part->encoding ?? 0));
        $decoded = transferenciasEmailCharsetToUtf8($decoded, transferenciasEmailPartCharset($part));

        if ($subtype === 'PLAIN') {
            $plainParts[] = transferenciasEmailNormalizeText($decoded);
        } elseif ($subtype === 'HTML') {
            $htmlParts[] = transferenciasEmailNormalizeText($decoded);
        }
    }

    if (!empty($plainParts)) {
        return trim(implode("\n\n", array_filter($plainParts, static function ($v) {
            return trim((string)$v) !== '';
        })));
    }

    if (!empty($htmlParts)) {
        return trim(implode("\n\n", array_filter($htmlParts, static function ($v) {
            return trim((string)$v) !== '';
        })));
    }

    $raw = (string)@imap_body($mailbox, $uid, FT_UID | FT_PEEK);
    return transferenciasEmailNormalizeText($raw);
}

function transferenciasEmailLooksRelevant(string $subject, string $body, string $fromEmail = ''): bool
{
    $haystack = mb_strtolower($subject . "\n" . $body . "\n" . $fromEmail, 'UTF-8');

    // Excluye emails administrativos de acceso/cuenta que no representan cobros.
    $adminCuentaDni = [
        'recuperacion de cuenta',
        'recuperación de cuenta',
        'blanqueo de cuenta',
        'modificacion de contrasena',
        'modificación de contraseña',
        'tu codigo es',
        'tu código es',
        'clave de acceso',
    ];
    $hasAdminCue = false;
    foreach ($adminCuentaDni as $kw) {
        if (mb_strpos($haystack, $kw, 0, 'UTF-8') !== false) {
            $hasAdminCue = true;
            break;
        }
    }
    if ($hasAdminCue) {
        $transactionHints = ['importe', 'monto', 'operacion', 'operación', 'comprobante', 'acreditada', 'pago', 'cobro'];
        $hasTransactionHint = false;
        foreach ($transactionHints as $kw) {
            if (mb_strpos($haystack, $kw, 0, 'UTF-8') !== false) {
                $hasTransactionHint = true;
                break;
            }
        }
        if (!$hasTransactionHint) {
            return false;
        }
    }

    foreach ([
        'transferencia',
        'transferido',
        'acredit',
        'deposito',
        'recibiste dinero',
        'te enviaron',
        'cvu',
        'cbu',
        'alias',
        // Mercado Pago
        'mercadopago',
        'mercado pago',
        'mpago',
        'pago recibido',
        'cobro aprobado',
        'dinero disponible',
        // Cuenta DNI / BAPRO
        'cuenta dni',
        'cuentadni',
        'banco provincia',
        'operacion aceptada',
        'acreditada',
    ] as $keyword) {
        if (mb_strpos($haystack, $keyword, 0, 'UTF-8') !== false) {
            return true;
        }
    }

    // Fallback: asunto/cuerpo con monto y verbos típicos de cobro.
    if (
        preg_match('/\$\s*\d{1,3}(?:\.\d{3})*(?:,\d{2})?/u', $haystack) &&
        preg_match('/(pago|cobro|acredit|transfer|deposit|recib)/u', $haystack)
    ) {
        return true;
    }

    return false;
}

function transferenciasEmailExtractAmount(string $text): ?float
{
    $patterns = [
        '/(?:\$\s*|ars\s*)(\d{1,3}(?:\.\d{3})*(?:,\d{2})?|\d+(?:,\d{2})?)/iu',
        '/(\d{1,3}(?:\.\d{3})*(?:,\d{2})?|\d+(?:,\d{2})?)\s*(?:ars|pesos)/iu',
    ];
    $matches = [];
    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $text, $matches)) {
            $values = [];
            foreach (($matches[1] ?? []) as $raw) {
                $norm = str_replace(['.', ','], ['', '.'], trim((string)$raw));
                if (is_numeric($norm)) {
                    $values[] = (float)$norm;
                }
            }
            if (!empty($values)) {
                rsort($values);
                return round((float)$values[0], 2);
            }
        }
    }
    return null;
}

function transferenciasEmailExtractDateFromText(string $text): ?string
{
    $tz = transferenciasEmailSystemTimezone();
    if (preg_match('/\b(\d{2}\/\d{2}\/\d{4})\s*(?:-|a\s*las)?\s*(\d{2}:\d{2}(?::\d{2})?)\b/u', $text, $m)) {
        $d = trim((string)$m[1]);
        $h = trim((string)$m[2]);
        $fmt = strlen($h) === 5 ? 'd/m/Y H:i' : 'd/m/Y H:i:s';
        $dt = DateTimeImmutable::createFromFormat($fmt, $d . ' ' . $h, $tz);
        if ($dt instanceof DateTimeImmutable) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    return null;
}

function transferenciasEmailExtractField(string $text, array $patterns): string
{
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text, $match)) {
            $value = trim((string)($match[1] ?? ''));
            if ($value !== '') {
                return preg_replace('/\s+/u', ' ', $value) ?? $value;
            }
        }
    }
    return '';
}

function transferenciasEmailCompactSummary(string $text, int $maxLen = 2000): string
{
    $lines = preg_split('/\r\n|\r|\n/u', (string)$text) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '') {
            continue;
        }
        // Evita basura MIME residual
        if (strpos($line, '------=_Part_') === 0 || stripos($line, 'Content-Type:') === 0 || stripos($line, 'Content-Transfer-Encoding:') === 0) {
            continue;
        }
        $clean[] = $line;
    }

    if (empty($clean)) {
        return trim(mb_substr(trim($text), 0, $maxLen, 'UTF-8'));
    }

    $joined = implode("\n", $clean);
    return trim(mb_substr($joined, 0, $maxLen, 'UTF-8'));
}

function transferenciasEmailParseCuentaDniFields(string $text): array
{
    $fields = [
        'titular' => '',
        'dni' => '',
        'fecha' => '',
        'operacion' => '',
        'autorizacion' => '',
        'movimiento' => '',
        'billetera' => '',
        'estado' => '',
    ];

    if (preg_match('/Hemos\s+registrado\s+una\s+operaci[oó]n\s+de\s+(.+?)\s+el\s+\d{2}\/\d{2}\/\d{4}/iu', $text, $m)) {
        $fields['titular'] = trim((string)$m[1]);
    }
    if (preg_match('/DNI\s*:\s*([0-9]{6,12})/iu', $text, $m)) {
        $fields['dni'] = trim((string)$m[1]);
    }
    if (preg_match('/\b(\d{2}\/\d{2}\/\d{4})\s*-\s*(\d{2}:\d{2}:\d{2})\b/u', $text, $m)) {
        $fields['fecha'] = trim((string)$m[1] . ' ' . (string)$m[2]);
    }
    if (preg_match('/N\s*[°º]\s*de\s*operaci[oó]n\s*([0-9]{5,})/iu', $text, $m)) {
        $fields['operacion'] = trim((string)$m[1]);
    }
    if (preg_match('/C[oó]digo\s+de\s+autorizaci[oó]n\s*([A-Z0-9]{4,30})/iu', $text, $m)) {
        $fields['autorizacion'] = trim((string)$m[1]);
    }
    if (preg_match('/Movimiento\s*([A-ZÁÉÍÓÚÜÑ ]{6,80})(?=\s+Importe\s+neto|\s+Monto\s+del\s+comprobante|\s+Billetera|\s+Descuentos\s+aplicados|\s+Certificado|$)/u', $text, $m)) {
        $mov = preg_replace('/\s+/u', ' ', trim((string)$m[1])) ?? trim((string)$m[1]);
        $fields['movimiento'] = trim($mov);
    }
    if (preg_match('/Billetera\s*(Cuenta\s*DNI|MercadoPago|[A-ZÁÉÍÓÚÜÑa-z\s]{4,40})/u', $text, $m)) {
        $fields['billetera'] = preg_replace('/\s+/u', ' ', trim((string)$m[1])) ?? trim((string)$m[1]);
    }
    if (preg_match('/(ACEPTADA\s*-\s*ACREDITADA|ACREDITADA|APROBADA)/iu', $text, $m)) {
        $fields['estado'] = strtoupper(trim((string)$m[1]));
    }

    return $fields;
}

function transferenciasEmailBuildDisplaySummary(string $subject, string $body, string $fuente, ?float $amount = null, string $reference = ''): string
{
    $subject = trim($subject);
    $body = transferenciasEmailCompactSummary($body, 4000);
    $fuente = strtolower(trim($fuente));

    if ($fuente === 'cuenta_dni') {
        $f = transferenciasEmailParseCuentaDniFields($body);
        $lines = [];
        $lines[] = 'Cuenta DNI Comercios';
        if ($f['titular'] !== '') {
            $lineTit = 'Cliente: ' . $f['titular'];
            if ($f['dni'] !== '') {
                $lineTit .= ' (DNI ' . $f['dni'] . ')';
            }
            $lines[] = $lineTit;
        }
        if ($f['fecha'] !== '') {
            $lines[] = 'Fecha: ' . $f['fecha'];
        }
        if ($amount !== null && $amount > 0) {
            $lines[] = 'Monto: $' . number_format((float)$amount, 2, ',', '.');
        }
        $opRef = $f['operacion'] !== '' ? $f['operacion'] : trim($reference);
        if ($opRef !== '') {
            $lines[] = 'Operacion: ' . $opRef;
        }
        if ($f['autorizacion'] !== '') {
            $lines[] = 'Autorizacion: ' . $f['autorizacion'];
        }
        if ($f['movimiento'] !== '') {
            $lines[] = 'Movimiento: ' . $f['movimiento'];
        }
        if ($f['estado'] !== '') {
            $lines[] = 'Estado: ' . $f['estado'];
        }
        return implode("\n", $lines);
    }

    if ($fuente === 'mercadopago') {
        $lines = [];
        $lines[] = $subject !== '' ? $subject : 'MercadoPago';
        if ($amount !== null && $amount > 0) {
            $lines[] = 'Monto: $' . number_format((float)$amount, 2, ',', '.');
        }
        if (trim($reference) !== '') {
            $lines[] = 'Referencia: ' . trim($reference);
        }
        return implode("\n", $lines);
    }

    return transferenciasEmailCompactSummary($body !== '' ? $body : $subject, 2000);
}

function transferenciasEmailParseMessage(array $message): array
{
    $subject = trim((string)($message['subject'] ?? ''));
    $body = transferenciasEmailNormalizeText((string)($message['body'] ?? ''));
    $joined = trim($subject . "\n" . $body);

    $amount = transferenciasEmailExtractAmount($joined);
    $reference = transferenciasEmailExtractField($joined, [
        '/n\s*[°º]\s*de\s*operaci[oó]n\s*: ?\s*([0-9]{5,})/iu',
        '/c[oó]digo\s*de\s*autorizaci[oó]n\s*: ?\s*([A-Z0-9]{4,30})/iu',
        '/(?:operaci[oó]n|transferencia|comprobante|referencia|n[úu]mero)\s*(?:nro|nro\.|#|:)?\s*([A-Z0-9\-]*\d[A-Z0-9\-]{4,39})/iu',
        '/id\s*(?:de)?\s*transacci[oó]n\s*:?\s*([A-Z0-9\-]{6,40})/iu',
    ]);
    $cbuAlias = transferenciasEmailExtractField($joined, [
        '/(?:cbu|cvu|alias)\s*:?\s*([A-Z0-9\.\-_]{6,40})/iu',
    ]);
    $ordenante = transferenciasEmailExtractField($joined, [
        '/(?:ordenante|origen|remitente|te envi[oó])\s*:?\s*([^\n\r]{3,160})/iu',
    ]);

    $fechaParsed = transferenciasEmailParseDate((string)($message['date'] ?? ''));
    if ($fechaParsed === null) {
        $fechaParsed = transferenciasEmailExtractDateFromText($joined);
    }

    $detected = transferenciasPendientesDetectFuente($subject, $body, (string)($message['from_email'] ?? ''));
    $fuenteResumen = is_array($detected) && isset($detected['fuente']) && is_string($detected['fuente'])
        ? $detected['fuente']
        : 'email';
    $summary = transferenciasEmailBuildDisplaySummary($subject, $body, $fuenteResumen, $amount, $reference);
    $mailboxName = trim((string)($message['mailbox_name'] ?? 'INBOX')) ?: 'INBOX';
    $uid = isset($message['uid_mailbox']) ? (int)$message['uid_mailbox'] : 0;
    $hashBase = implode('|', [
        $mailboxName,
        (string)$uid,
        (string)($message['message_id'] ?? ''),
        'transferencia_email_v2',
    ]);

    return [
        'source_type' => 'email',
        'fuente_detectada' => $detected['fuente'],
        'subfuente_detectada' => $detected['subfuente'],
        'mailbox_name' => $mailboxName,
        'uid_mailbox' => $uid > 0 ? $uid : null,
        'message_id' => trim((string)($message['message_id'] ?? '')) ?: null,
        'fecha_email' => $fechaParsed,
        'remitente_nombre' => trim((string)($message['from_name'] ?? '')) ?: null,
        'remitente_email' => trim((string)($message['from_email'] ?? '')) ?: null,
        'asunto' => $subject !== '' ? $subject : null,
        'cuerpo_resumen' => $summary !== '' ? $summary : null,
        'monto' => $amount,
        'moneda' => 'ARS',
        'referencia' => $reference !== '' ? $reference : null,
        'cbu_alias' => $cbuAlias !== '' ? $cbuAlias : null,
        'ordenante' => $ordenante !== '' ? $ordenante : null,
        'estado' => 'pendiente',
        'observaciones' => null,
        'payload_json' => json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'hash_email' => hash('sha256', $hashBase),
    ];
}

function transferenciasEmailOpenMailbox(array $cfg, bool $readOnly = true)
{
    if (!function_exists('imap_open')) {
        throw new RuntimeException('La extensión IMAP no está disponible en PHP.');
    }

    $errors = transferenciasEmailConfigErrors($cfg);
    if (!empty($errors)) {
        throw new RuntimeException(implode(' | ', $errors));
    }

    $cooldown = transferenciasEmailCooldownMessage();
    if ($cooldown !== '') {
        throw new RuntimeException('No se pudo abrir la casilla IMAP: ' . $cooldown);
    }

    $mailbox = @imap_open(
        transferenciasEmailMailboxString($cfg),
        $cfg['username'],
        $cfg['password'],
        $readOnly ? OP_READONLY : 0,
        1
    );

    if ($mailbox === false) {
        $lastError = function_exists('imap_last_error') ? (string)imap_last_error() : '';
        if (transferenciasEmailShouldSetCooldown($lastError)) {
            transferenciasEmailSetCooldown(30 * 60, $lastError);
        }
        throw new RuntimeException('No se pudo abrir la casilla IMAP: ' . transferenciasEmailFriendlyImapError($lastError));
    }

    transferenciasEmailClearCooldown();

    return $mailbox;
}

function transferenciasEmailTestConnection(array $cfg): array
{
    if (!function_exists('imap_open')) {
        return [
            'ok' => false,
            'message' => 'La extensión IMAP no está disponible en PHP.',
        ];
    }

    $errors = transferenciasEmailConfigErrors($cfg);
    if (!empty($errors)) {
        return [
            'ok' => false,
            'message' => implode(' | ', $errors),
        ];
    }

    $cooldown = transferenciasEmailCooldownMessage();
    if ($cooldown !== '') {
        return [
            'ok' => false,
            'message' => $cooldown,
        ];
    }

    if (function_exists('imap_errors')) {
        @imap_errors();
    }
    if (function_exists('imap_alerts')) {
        @imap_alerts();
    }

    $mailboxString = transferenciasEmailMailboxString($cfg);
    $mailbox = @imap_open($mailboxString, $cfg['username'], $cfg['password'], OP_READONLY, 1);
    if ($mailbox === false) {
        $lastError = function_exists('imap_last_error') ? (string)imap_last_error() : 'Error desconocido al conectar IMAP.';
        if (transferenciasEmailShouldSetCooldown($lastError)) {
            transferenciasEmailSetCooldown(30 * 60, $lastError);
        }
        return [
            'ok' => false,
            'message' => 'No se pudo conectar a la casilla: ' . transferenciasEmailFriendlyImapError($lastError),
            'mailbox' => $mailboxString,
        ];
    }

    transferenciasEmailClearCooldown();

    $status = @imap_status($mailbox, $mailboxString, SA_MESSAGES | SA_UNSEEN | SA_UIDNEXT);
    $result = [
        'ok' => true,
        'message' => 'Conexión IMAP exitosa.',
        'mailbox' => $mailboxString,
        'messages' => (int)($status->messages ?? 0),
        'unseen' => (int)($status->unseen ?? 0),
        'uidnext' => (int)($status->uidnext ?? 0),
    ];

    @imap_close($mailbox);
    return $result;
}

function transferenciasEmailFetch(array $cfg, int $limit = 30, bool $onlyUnread = true): array
{
    $mailbox = transferenciasEmailOpenMailbox($cfg, true);
    try {
        $criteria = $onlyUnread ? 'UNSEEN' : 'ALL';
        $uids = imap_search($mailbox, $criteria, SE_UID);
        if (!is_array($uids) || empty($uids)) {
            return [];
        }

        if ($onlyUnread) {
            // Para UNSEEN drenamos de más viejo a más nuevo y evitamos starvation.
            sort($uids, SORT_NUMERIC);
        } else {
            // Para ALL nos quedamos con los más nuevos.
            rsort($uids, SORT_NUMERIC);
        }
        $uids = array_slice($uids, 0, max(1, $limit));
        $messages = [];
        $mailboxName = transferenciasEmailMailboxLabel($cfg);

        foreach ($uids as $uid) {
            $overview = imap_fetch_overview($mailbox, (string)$uid, FT_UID);
            $row = is_array($overview) && isset($overview[0]) ? $overview[0] : null;
            if (!$row) {
                continue;
            }

            $subject = transferenciasEmailDecodeHeader((string)($row->subject ?? ''));
            $body = transferenciasEmailExtractBody($mailbox, (int)$uid);
            $fromRaw = transferenciasEmailDecodeHeader((string)($row->from ?? ''));
            $fromEmail = '';
            $fromName = trim($fromRaw);
            if (preg_match('/<([^>]+)>/', $fromRaw, $match)) {
                $fromEmail = trim((string)$match[1]);
                $fromName = trim(str_replace($match[0], '', $fromRaw), ' \t\n\r\0\x0B\"');
            } elseif (filter_var($fromRaw, FILTER_VALIDATE_EMAIL)) {
                $fromEmail = $fromRaw;
            }

            if (!transferenciasEmailLooksRelevant($subject, $body, $fromEmail)) {
                continue;
            }

            $messages[] = [
                'uid_mailbox' => (int)$uid,
                'mailbox_name' => $mailboxName,
                'message_id' => trim((string)($row->message_id ?? '')),
                'date' => (string)($row->date ?? ''),
                'subject' => $subject,
                'from_name' => $fromName,
                'from_email' => $fromEmail,
                'body' => $body,
            ];
        }

        return $messages;
    } finally {
        imap_close($mailbox);
    }
}

function transferenciasEmailMarkSeen(array $cfg, array $uids): int
{
    $uids = array_values(array_unique(array_filter(array_map('intval', $uids), static function ($v) {
        return $v > 0;
    })));

    if (empty($uids)) {
        return 0;
    }

    $mailbox = transferenciasEmailOpenMailbox($cfg, false);
    try {
        $uidList = implode(',', $uids);
        $ok = @imap_setflag_full($mailbox, $uidList, '\\Seen', ST_UID);
        return $ok ? count($uids) : 0;
    } finally {
        @imap_close($mailbox);
    }
}

function transferenciasEmailUpsert(PDO $pdo, array $parsed): bool
{
    $stmt = $pdo->prepare("INSERT INTO transferencias_email (
            source_type, mailbox_name, uid_mailbox, message_id, fecha_email,
            remitente_nombre, remitente_email, asunto, cuerpo_resumen, monto,
            moneda, referencia, cbu_alias, ordenante, estado, observaciones,
            payload_json, hash_email
        ) VALUES (
            :source_type, :mailbox_name, :uid_mailbox, :message_id, :fecha_email,
            :remitente_nombre, :remitente_email, :asunto, :cuerpo_resumen, :monto,
            :moneda, :referencia, :cbu_alias, :ordenante, :estado, :observaciones,
            :payload_json, :hash_email
        ) ON DUPLICATE KEY UPDATE
            fecha_email = VALUES(fecha_email),
            remitente_nombre = VALUES(remitente_nombre),
            remitente_email = VALUES(remitente_email),
            asunto = VALUES(asunto),
            cuerpo_resumen = VALUES(cuerpo_resumen),
            monto = VALUES(monto),
            moneda = VALUES(moneda),
            referencia = VALUES(referencia),
            cbu_alias = VALUES(cbu_alias),
            ordenante = VALUES(ordenante),
            payload_json = VALUES(payload_json),
            updated_at = CURRENT_TIMESTAMP");

    $ok = $stmt->execute([
        ':source_type' => $parsed['source_type'] ?? 'email',
        ':mailbox_name' => $parsed['mailbox_name'] ?? 'INBOX',
        ':uid_mailbox' => $parsed['uid_mailbox'] ?? null,
        ':message_id' => $parsed['message_id'] ?? null,
        ':fecha_email' => $parsed['fecha_email'] ?? null,
        ':remitente_nombre' => $parsed['remitente_nombre'] ?? null,
        ':remitente_email' => $parsed['remitente_email'] ?? null,
        ':asunto' => $parsed['asunto'] ?? null,
        ':cuerpo_resumen' => $parsed['cuerpo_resumen'] ?? null,
        ':monto' => $parsed['monto'] ?? null,
        ':moneda' => $parsed['moneda'] ?? 'ARS',
        ':referencia' => $parsed['referencia'] ?? null,
        ':cbu_alias' => $parsed['cbu_alias'] ?? null,
        ':ordenante' => $parsed['ordenante'] ?? null,
        ':estado' => $parsed['estado'] ?? 'pendiente',
        ':observaciones' => $parsed['observaciones'] ?? null,
        ':payload_json' => $parsed['payload_json'] ?? null,
        ':hash_email' => $parsed['hash_email'],
    ]);

    if (!$ok) {
        return false;
    }

    $idTransferenciaEmail = null;
    $stId = $pdo->prepare("SELECT id_transferencia_email
        FROM transferencias_email
        WHERE mailbox_name = :mailbox
          AND uid_mailbox <=> :uid
        LIMIT 1");
    $stId->execute([
        ':mailbox' => $parsed['mailbox_name'] ?? 'INBOX',
        ':uid' => $parsed['uid_mailbox'] ?? null,
    ]);
    $idRow = $stId->fetch(PDO::FETCH_ASSOC);
    if (!is_array($idRow) || !isset($idRow['id_transferencia_email'])) {
        $stHash = $pdo->prepare("SELECT id_transferencia_email FROM transferencias_email WHERE hash_email = :hash LIMIT 1");
        $stHash->execute([':hash' => $parsed['hash_email']]);
        $idRow = $stHash->fetch(PDO::FETCH_ASSOC);
    }
    if (is_array($idRow) && isset($idRow['id_transferencia_email'])) {
        $idTransferenciaEmail = (int)$idRow['id_transferencia_email'];
    }

    $pendiente = transferenciasPendientesBuildFromEmailParsed($parsed, $idTransferenciaEmail);
    transferenciasPendientesUpsert($pdo, $pendiente);

    return true;
}

function transferenciasEmailImport(PDO $pdo, array $cfg, int $limit = 30, bool $onlyUnread = true, bool $dryRun = false): array
{
    transferenciasEmailEnsureTable($pdo);
    $messages = transferenciasEmailFetch($cfg, $limit, $onlyUnread);

    $imported = 0;
    $seenCandidates = [];
    $parsedRows = [];
    foreach ($messages as $message) {
        $parsed = transferenciasEmailParseMessage($message);
        $parsedRows[] = $parsed;
        if ($dryRun) {
            continue;
        }
        if (transferenciasEmailUpsert($pdo, $parsed)) {
            $imported++;
            $uid = (int)($message['uid_mailbox'] ?? 0);
            if ($uid > 0) {
                $seenCandidates[] = $uid;
            }
        }
    }

    $markedSeen = 0;
    if (!$dryRun && $onlyUnread && !empty($seenCandidates)) {
        $markedSeen = transferenciasEmailMarkSeen($cfg, $seenCandidates);
    }

    $reclass = ['checked' => 0, 'updated' => 0];
    if (!$dryRun) {
        $reclass = transferenciasPendientesReclasificarFuentes($pdo, 400);
    }

    return [
        'read' => count($messages),
        'saved' => $imported,
        'marked_seen' => $markedSeen,
        'used_all_fallback' => false,
        'reclassified' => $reclass,
        'rows' => $parsedRows,
    ];
}

function transferenciasEmailInsertManual(PDO $pdo, array $input): void
{
    transferenciasEmailEnsureTable($pdo);

    $fecha = trim((string)($input['fecha_email'] ?? ''));
    $tz = transferenciasEmailSystemTimezone();
    if ($fecha !== '') {
        try {
            $fechaSql = (new DateTimeImmutable($fecha, $tz))->setTimezone($tz)->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            $fechaSql = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
        }
    } else {
        $fechaSql = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
    }
    $asunto = trim((string)($input['asunto'] ?? 'Registro manual')) ?: 'Registro manual';
    $remitente = trim((string)($input['remitente_nombre'] ?? ''));
    $referencia = trim((string)($input['referencia'] ?? ''));
    $observaciones = trim((string)($input['observaciones'] ?? ''));
    $cuerpo = trim((string)($input['cuerpo_resumen'] ?? $observaciones));

    $parsed = [
        'source_type' => 'manual',
        'mailbox_name' => 'manual',
        'uid_mailbox' => null,
        'message_id' => null,
        'fecha_email' => $fechaSql,
        'remitente_nombre' => $remitente !== '' ? $remitente : null,
        'remitente_email' => trim((string)($input['remitente_email'] ?? '')) ?: null,
        'asunto' => $asunto,
        'cuerpo_resumen' => $cuerpo !== '' ? $cuerpo : null,
        'monto' => isset($input['monto']) && $input['monto'] !== '' ? round((float)$input['monto'], 2) : null,
        'moneda' => trim((string)($input['moneda'] ?? 'ARS')) ?: 'ARS',
        'referencia' => $referencia !== '' ? $referencia : null,
        'cbu_alias' => trim((string)($input['cbu_alias'] ?? '')) ?: null,
        'ordenante' => trim((string)($input['ordenante'] ?? '')) ?: null,
        'estado' => trim((string)($input['estado'] ?? 'pendiente')) ?: 'pendiente',
        'observaciones' => $observaciones !== '' ? $observaciones : null,
        'payload_json' => json_encode(['manual_input' => $input], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'hash_email' => hash('sha256', 'manual|' . $fechaSql . '|' . $asunto . '|' . ($input['monto'] ?? '') . '|' . microtime(true)),
    ];

    transferenciasEmailUpsert($pdo, $parsed);
}

function transferenciasEmailUpdateState(PDO $pdo, int $id, string $estado, string $observaciones): void
{
    transferenciasEmailEnsureTable($pdo);

    if (!in_array($estado, ['pendiente', 'confirmada', 'descartada'], true)) {
        throw new InvalidArgumentException('Estado inválido');
    }

    $stmt = $pdo->prepare("UPDATE transferencias_email
                           SET estado = :estado,
                               observaciones = :observaciones,
                               updated_at = CURRENT_TIMESTAMP
                           WHERE id_transferencia_email = :id");
    $stmt->execute([
        ':estado' => $estado,
        ':observaciones' => trim($observaciones),
        ':id' => $id,
    ]);

    transferenciasPendientesSyncStateByEmailId($pdo, $id, $estado, $observaciones);
}
