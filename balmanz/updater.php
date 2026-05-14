<?php
header('Content-Type: application/json; charset=utf-8');

session_start();

const BALMANZ_VERSION_FILE = __DIR__ . '/balmanz_version.txt';
const BALMANZ_REMOTE_BASE_HTTPS = 'https://manzftp.ddns.net/balanz';
const BALMANZ_REMOTE_BASE_HTTP = 'http://manzftp.ddns.net/balanz';

function balmanzUpdaterToken(): string
{
    if (empty($_SESSION['balmanz_updater_token'])) {
        $_SESSION['balmanz_updater_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['balmanz_updater_token'];
}

function balmanzVersionLocal(): string
{
    if (!is_file(BALMANZ_VERSION_FILE)) {
        return '0.0.0';
    }
    $raw = trim((string)@file_get_contents(BALMANZ_VERSION_FILE));
    return $raw !== '' ? $raw : '0.0.0';
}

function balmanzVersionRemota(): ?string
{
    $text = balmanzDownloadText('/version.txt');
    if ($text === null) {
        return null;
    }
    return trim($text);
}

function balmanzHayActualizacion(string $local, string $remota): bool
{
    if ($remota === '') {
        return false;
    }
    if (preg_match('/^\d+\.\d+\.\d+$/', $local) && preg_match('/^\d+\.\d+\.\d+$/', $remota)) {
        return version_compare($remota, $local, '>');
    }
    return $remota !== $local;
}

function balmanzDownloadText(string $path): ?string
{
    $urls = [
        BALMANZ_REMOTE_BASE_HTTPS . $path,
        BALMANZ_REMOTE_BASE_HTTP . $path,
    ];

    foreach ($urls as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error !== '') {
            continue;
        }

        if ($httpCode >= 200 && $httpCode < 300 && is_string($body) && $body !== '') {
            return $body;
        }
    }

    return null;
}

function balmanzFilesUpdatable(): array
{
    return [
        'index.php',
        '.htaccess',
        'caja.php',
        'caja.css',
        'caja.js',
        'api_caja.php',
        'BalanzaCuoraMax.php',
    ];
}

function balmanzActualizarArchivos(array $files): array
{
    $updated = [];

    foreach ($files as $file) {
        $remoteBody = balmanzDownloadText('/' . $file);
        if ($remoteBody === null || trim($remoteBody) === '') {
            throw new RuntimeException('No se pudo descargar ' . $file . ' desde el servidor remoto.');
        }

        $targetPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
        $tmpPath = $targetPath . '.new.tmp';

        if (@file_put_contents($tmpPath, $remoteBody) === false) {
            throw new RuntimeException('No se pudo escribir temporal para ' . $file . '.');
        }

        if (!@rename($tmpPath, $targetPath)) {
            @unlink($tmpPath);
            throw new RuntimeException('No se pudo reemplazar ' . $file . '.');
        }

        $updated[] = $file;
    }

    return $updated;
}

$action = $_GET['action'] ?? 'info';
$response = [
    'success' => false,
    'action' => $action,
    'data' => null,
    'error' => null,
];

try {
    if ($action === 'info') {
        $response['success'] = true;
        $response['data'] = [
            'version_local' => balmanzVersionLocal(),
            'token' => balmanzUpdaterToken(),
        ];
    } elseif ($action === 'check') {
        $local = balmanzVersionLocal();
        $remote = balmanzVersionRemota();

        if ($remote === null) {
            $response['success'] = true;
            $response['data'] = [
                'version_local' => $local,
                'version_remota' => null,
                'hay_actualizacion' => false,
                'updater_disponible' => false,
            ];
            $response['error'] = null;
        } else {
            $response['success'] = true;
            $response['data'] = [
                'version_local' => $local,
                'version_remota' => $remote,
                'hay_actualizacion' => balmanzHayActualizacion($local, $remote),
                'updater_disponible' => true,
            ];
        }
    } elseif ($action === 'update') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $response['error'] = 'Metodo no permitido.';
            http_response_code(405);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $token = (string)($payload['token'] ?? '');
        if ($token === '' || !hash_equals(balmanzUpdaterToken(), $token)) {
            $response['error'] = 'Token invalido.';
            http_response_code(403);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $local = balmanzVersionLocal();
        $remote = balmanzVersionRemota();

        if ($remote === null) {
            $response['error'] = 'No se pudo consultar la version remota.';
            http_response_code(502);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!balmanzHayActualizacion($local, $remote)) {
            $response['success'] = true;
            $response['data'] = [
                'version_local' => $local,
                'version_remota' => $remote,
                'hay_actualizacion' => false,
                'actualizados' => [],
            ];
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $updatedFiles = balmanzActualizarArchivos(balmanzFilesUpdatable());
        @file_put_contents(BALMANZ_VERSION_FILE, $remote . PHP_EOL);

        $response['success'] = true;
        $response['data'] = [
            'version_local_anterior' => $local,
            'version_local_nueva' => $remote,
            'version_remota' => $remote,
            'hay_actualizacion' => false,
            'actualizados' => $updatedFiles,
        ];
    } else {
        $response['error'] = 'Accion no valida.';
        http_response_code(400);
    }
} catch (Throwable $e) {
    $response['error'] = $e->getMessage();
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
