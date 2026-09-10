<?php
/**
 * BALMANZ TABLET - MICRO-ENDPOINT DE PESO REMOTO DE ULTRA ALTA VELOCIDAD (<1ms)
 * Sin conexión a base de datos ni includes pesados para latencia cero en tiempo real.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'guardar' : 'obtener');
$idBalanza = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_GET['id_balanza'] ?? $_POST['id_balanza'] ?? '99'));
if ($idBalanza === '') {
    $idBalanza = '99';
}

$cacheDir = sys_get_temp_dir();
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'frigo_peso_remoto_' . $idBalanza . '.json';

if ($action === 'guardar' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $input = $raw ? json_decode($raw, true) : null;
    if (!is_array($input)) {
        $input = $_POST;
    }

    $idBalanza = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['id_balanza'] ?? $idBalanza));
    $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'frigo_peso_remoto_' . $idBalanza . '.json';

    $pesoKg = (float)($input['peso_kg'] ?? $input['peso_neto_kg'] ?? $input['peso'] ?? 0);
    $pesoNetoKg = (float)($input['peso_neto_kg'] ?? $input['peso_kg'] ?? $pesoKg);
    $estable = !empty($input['estable']) && $input['estable'] !== '0' && $input['estable'] !== 'false';
    $tara = (float)($input['tara'] ?? 0);
    $nowMs = (int)round(microtime(true) * 1000);

    $payload = [
        'id_balanza' => $idBalanza,
        'peso_kg' => round($pesoKg, 3),
        'peso_neto_kg' => round($pesoNetoKg, 3),
        'estable' => $estable,
        'tara' => round($tara, 3),
        'pc_origen' => (string)($input['pc_origen'] ?? ''),
        'protocolo' => (string)($input['protocolo'] ?? ''),
        'puerto' => (string)($input['puerto'] ?? ''),
        'timestamp_ms' => $nowMs,
        'online' => true,
        'age_ms' => 0,
    ];

    @file_put_contents($cacheFile, json_encode($payload), LOCK_EX);
    echo json_encode(['success' => true, 'data' => $payload]);
    exit;
}

// GET: Obtener peso en tiempo real
$nowMs = (int)round(microtime(true) * 1000);
$maxAgeMs = isset($_GET['max_age_ms']) ? (int)$_GET['max_age_ms'] : 7500;

if (!is_file($cacheFile)) {
    echo json_encode([
        'success' => true,
        'data' => [
            'id_balanza' => $idBalanza,
            'peso_kg' => 0.0,
            'peso_neto_kg' => 0.0,
            'estable' => false,
            'online' => false,
            'age_ms' => 999999,
        ]
    ]);
    exit;
}

$content = @file_get_contents($cacheFile);
$data = $content ? json_decode($content, true) : null;

if (!is_array($data)) {
    echo json_encode([
        'success' => true,
        'data' => [
            'id_balanza' => $idBalanza,
            'peso_kg' => 0.0,
            'peso_neto_kg' => 0.0,
            'estable' => false,
            'online' => false,
            'age_ms' => 999999,
        ]
    ]);
    exit;
}

$lastMs = (int)($data['timestamp_ms'] ?? 0);
$ageMs = max(0, $nowMs - $lastMs);
$online = ($ageMs <= $maxAgeMs);

$data['online'] = $online;
$data['age_ms'] = $ageMs;

echo json_encode(['success' => true, 'data' => $data]);
