<?php
/**
 * Configuración Balmanz Tablet
 */

function balmanzTabletConfig(): array {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    
    $uri = $_SERVER['REQUEST_URI'] ?? '/frigo5demayo/balmanz_tablet/';
    $idx = stripos($uri, '/balmanz_tablet');
    $base = ($idx !== false) ? substr($uri, 0, $idx) : '/frigo5demayo';
    $defaultServerUrl = $protocol . $host . $base . '/api_servidor.php';

    $defaults = [
        'servidor_url' => $defaultServerUrl,
        'id_balanza_default' => '99',
        'nombre_tablet' => 'Tablet Recepción',
        'intervalo_peso_ms' => 100,
        'sonido_habilitado' => true,
    ];

    $file = __DIR__ . '/config_tablet.json';
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $data = json_decode($raw, true);
        if (is_array($data)) {
            $defaults = array_merge($defaults, $data);
        }
    }

    return $defaults;
}
