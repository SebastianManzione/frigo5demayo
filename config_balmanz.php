<?php
function balmanzDefaultConfig() {
    return [
        'nombre_negocio' => 'Frigo 5 de Mayo',
        'nombre_sistema' => 'Balmanz Central',
        'vendedores' => ['Juan', 'Maria', 'Carlos', 'Laura'],
        'caja_refresh_ms' => 700,
        'panel_refresh_ms' => 1500,
        'moneda' => '$',
        'mostrar_pc_origen' => true,
        'permitir_venta_sin_stock' => false,
        'tv_tema' => 'oscuro',
        'tv_refresh_ms' => 60000,
        'tv_scroll_speed' => 'medio',
        'tv_spotlight_interval_ms' => 45000,
        'tv_spotlight_duration_ms' => 9000,
        'tv_clima_activo' => true,
        'tv_clima_label' => 'Buenos Aires',
        'tv_clima_lat' => -34.6037,
        'tv_clima_lon' => -58.3816,
        'tv_clima_refresh_ms' => 600000,
        'tv_noticias_activo' => false,
        'tv_noticias_fuente' => 'auto',
        'tv_noticias_solo_es' => false,
        'tv_noticias_cantidad' => 4,
        'tv_noticias_refresh_ms' => 900000,
        'tv_marquesina_mensajes' => [
            'Bienvenidos a Frigo 5 de Mayo',
            'Consultá nuestras ofertas del día',
            'Precios sujetos a cambio sin previo aviso',
        ],
        'tv_default_id' => 'default',
        'tvs' => [],
    ];
}

function balmanzConfigPath() {
    return __DIR__ . DIRECTORY_SEPARATOR . 'balmanz_config.json';
}

function loadBalmanzConfig() {
    $default = balmanzDefaultConfig();
    $path = balmanzConfigPath();

    if (!file_exists($path)) {
        return $default;
    }

    $raw = file_get_contents($path);
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $default;
    }

    if (!isset($decoded['vendedores']) || !is_array($decoded['vendedores']) || count($decoded['vendedores']) === 0) {
        $decoded['vendedores'] = $default['vendedores'];
    }

    if (!isset($decoded['tvs']) || !is_array($decoded['tvs'])) {
        $decoded['tvs'] = [];
    }

    $tvDefaultId = strtolower(trim((string)($decoded['tv_default_id'] ?? $default['tv_default_id'] ?? 'default')));
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvDefaultId)) {
        $tvDefaultId = (string)($default['tv_default_id'] ?? 'default');
    }
    $decoded['tv_default_id'] = $tvDefaultId;

    return array_merge($default, $decoded);
}

function saveBalmanzConfig($payload) {
    $current = loadBalmanzConfig();
    $updated = array_merge($current, is_array($payload) ? $payload : []);

    if (isset($updated['vendedores']) && is_string($updated['vendedores'])) {
        $updated['vendedores'] = array_values(array_filter(array_map('trim', explode(',', $updated['vendedores']))));
    }

    if (!isset($updated['vendedores']) || !is_array($updated['vendedores']) || count($updated['vendedores']) === 0) {
        $updated['vendedores'] = $current['vendedores'];
    }

    if (isset($updated['tv_marquesina_mensajes']) && is_string($updated['tv_marquesina_mensajes'])) {
        $updated['tv_marquesina_mensajes'] = preg_split('/\r\n|\r|\n/', $updated['tv_marquesina_mensajes']);
    }
    if (!isset($updated['tv_marquesina_mensajes']) || !is_array($updated['tv_marquesina_mensajes'])) {
        $updated['tv_marquesina_mensajes'] = $current['tv_marquesina_mensajes'] ?? [];
    }
    $updated['tv_marquesina_mensajes'] = array_values(array_filter(array_map(function ($item) {
        return trim((string)$item);
    }, $updated['tv_marquesina_mensajes']), function ($item) {
        return $item !== '';
    }));

    $updated['caja_refresh_ms'] = max(500, (int)($updated['caja_refresh_ms'] ?? $current['caja_refresh_ms']));
    $updated['panel_refresh_ms'] = max(500, (int)($updated['panel_refresh_ms'] ?? $current['panel_refresh_ms']));
    $updated['tv_refresh_ms'] = max(5000, (int)($updated['tv_refresh_ms'] ?? $current['tv_refresh_ms'] ?? 60000));
    $scrollSpeed = strtolower(trim((string)($updated['tv_scroll_speed'] ?? $current['tv_scroll_speed'] ?? 'medio')));
    $updated['tv_scroll_speed'] = in_array($scrollSpeed, ['lento', 'medio', 'rapido'], true) ? $scrollSpeed : 'medio';
    $updated['tv_spotlight_interval_ms'] = max(10000, (int)($updated['tv_spotlight_interval_ms'] ?? $current['tv_spotlight_interval_ms'] ?? 45000));
    $updated['tv_spotlight_duration_ms'] = max(3000, (int)($updated['tv_spotlight_duration_ms'] ?? $current['tv_spotlight_duration_ms'] ?? 9000));
    $updated['tv_clima_activo'] = !empty($updated['tv_clima_activo']);
    $updated['tv_clima_label'] = trim((string)($updated['tv_clima_label'] ?? $current['tv_clima_label'] ?? 'Buenos Aires'));
    if ($updated['tv_clima_label'] === '') {
        $updated['tv_clima_label'] = 'Clima';
    }
    $updated['tv_clima_lat'] = (float)($updated['tv_clima_lat'] ?? $current['tv_clima_lat'] ?? -34.6037);
    $updated['tv_clima_lon'] = (float)($updated['tv_clima_lon'] ?? $current['tv_clima_lon'] ?? -58.3816);
    if ($updated['tv_clima_lat'] < -90 || $updated['tv_clima_lat'] > 90) {
        $updated['tv_clima_lat'] = (float)($current['tv_clima_lat'] ?? -34.6037);
    }
    if ($updated['tv_clima_lon'] < -180 || $updated['tv_clima_lon'] > 180) {
        $updated['tv_clima_lon'] = (float)($current['tv_clima_lon'] ?? -58.3816);
    }
    $updated['tv_clima_refresh_ms'] = max(60000, (int)($updated['tv_clima_refresh_ms'] ?? $current['tv_clima_refresh_ms'] ?? 600000));
    $updated['tv_noticias_activo'] = !empty($updated['tv_noticias_activo']);
    $fuenteNoticias = strtolower(trim((string)($updated['tv_noticias_fuente'] ?? $current['tv_noticias_fuente'] ?? 'auto')));
    $updated['tv_noticias_fuente'] = in_array($fuenteNoticias, ['auto', 'hacker_news', 'google_rss'], true) ? $fuenteNoticias : 'auto';
    $updated['tv_noticias_solo_es'] = !empty($updated['tv_noticias_solo_es']);
    $updated['tv_noticias_cantidad'] = max(1, min(10, (int)($updated['tv_noticias_cantidad'] ?? $current['tv_noticias_cantidad'] ?? 4)));
    $updated['tv_noticias_refresh_ms'] = max(120000, (int)($updated['tv_noticias_refresh_ms'] ?? $current['tv_noticias_refresh_ms'] ?? 900000));
    if ($updated['tv_spotlight_duration_ms'] >= $updated['tv_spotlight_interval_ms']) {
        $updated['tv_spotlight_duration_ms'] = max(3000, $updated['tv_spotlight_interval_ms'] - 1500);
    }

    $tvDefaultId = strtolower(trim((string)($updated['tv_default_id'] ?? $current['tv_default_id'] ?? 'default')));
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvDefaultId)) {
        $tvDefaultId = (string)($current['tv_default_id'] ?? 'default');
    }
    $updated['tv_default_id'] = $tvDefaultId;
    if (!isset($updated['tvs']) || !is_array($updated['tvs'])) {
        $updated['tvs'] = is_array($current['tvs'] ?? null) ? $current['tvs'] : [];
    }

    $updated['nombre_negocio'] = trim((string)($updated['nombre_negocio'] ?? $current['nombre_negocio']));
    $updated['nombre_sistema'] = trim((string)($updated['nombre_sistema'] ?? $current['nombre_sistema']));
    $updated['moneda'] = trim((string)($updated['moneda'] ?? $current['moneda']));
    $updated['mostrar_pc_origen'] = !empty($updated['mostrar_pc_origen']);
    $updated['permitir_venta_sin_stock'] = !empty($updated['permitir_venta_sin_stock']);
    $temaTv = strtolower(trim((string)($updated['tv_tema'] ?? $current['tv_tema'] ?? 'oscuro')));
    $updated['tv_tema'] = in_array($temaTv, ['oscuro', 'claro'], true) ? $temaTv : 'oscuro';

    if (count($updated['tv_marquesina_mensajes']) === 0) {
        $updated['tv_marquesina_mensajes'] = $current['tv_marquesina_mensajes'] ?? [];
    }

    file_put_contents(
        balmanzConfigPath(),
        json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    return $updated;
}
