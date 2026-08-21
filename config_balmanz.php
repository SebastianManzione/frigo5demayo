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
        'tv_spotlight_zoom_speed' => 'medio',
        'tv_spotlight_media_every' => 2,
        'tv_media_fuente' => 'propia',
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
        'turnero_refresh_ms' => 2500,
        'turnero_sonido_activo' => true,
        'turnero_sonido_tipo' => 'triple',
        'turnero_spotlight_ms' => 6000,
        'turnero_cantidad_ventanillas' => 4,
        // Legacy: ya no fuerza turnero en todas las TVs; manda el tv_modo de cada TV.
        'turnero_en_lista_precios' => false,
    ];
}

function balmanzSanitizeMarquesinaMensajes($value, array $fallback = []) {
    if (is_string($value)) {
        $value = preg_split('/\r\n|\r|\n/', $value);
    }

    if (!is_array($value)) {
        $value = $fallback;
    }

    $mensajes = array_values(array_filter(array_map(function ($item) {
        return trim((string)$item);
    }, $value), function ($item) {
        return $item !== '';
    }));

    return count($mensajes) > 0 ? $mensajes : $fallback;
}

function balmanzSanitizeTvMediaFuente($value, $fallback = 'propia') {
    $mediaFuente = strtolower(trim((string)$value));
    if (!in_array($mediaFuente, ['propia', 'global', 'ambas'], true)) {
        $mediaFuente = strtolower(trim((string)$fallback));
    }
    return in_array($mediaFuente, ['propia', 'global', 'ambas'], true) ? $mediaFuente : 'propia';
}

function normalizarSonidoTurneroCfg($tipo) {
    $tipo = strtolower(trim((string)$tipo));
    return in_array($tipo, ['ding', 'campana', 'beep', 'triple'], true) ? $tipo : 'triple';
}

function balmanzSanitizeTvConfig(array $config, array $fallback = []) {
    $scrollSpeed = strtolower(trim((string)($config['tv_scroll_speed'] ?? $fallback['tv_scroll_speed'] ?? 'medio')));
    $zoomSpeed = strtolower(trim((string)($config['tv_spotlight_zoom_speed'] ?? $fallback['tv_spotlight_zoom_speed'] ?? 'medio')));
    $noticiasFuente = strtolower(trim((string)($config['tv_noticias_fuente'] ?? $fallback['tv_noticias_fuente'] ?? 'auto')));

    $sanitized = $config;
    $sanitized['tv_tema'] = in_array(strtolower(trim((string)($config['tv_tema'] ?? $fallback['tv_tema'] ?? 'oscuro'))), ['oscuro', 'claro'], true)
        ? strtolower(trim((string)($config['tv_tema'] ?? $fallback['tv_tema'] ?? 'oscuro')))
        : 'oscuro';
    $sanitized['tv_refresh_ms'] = max(5000, (int)($config['tv_refresh_ms'] ?? $fallback['tv_refresh_ms'] ?? 60000));
    $sanitized['tv_scroll_speed'] = in_array($scrollSpeed, ['lento', 'medio', 'rapido'], true) ? $scrollSpeed : 'medio';
    $sanitized['tv_spotlight_interval_ms'] = max(10000, (int)($config['tv_spotlight_interval_ms'] ?? $fallback['tv_spotlight_interval_ms'] ?? 45000));
    $sanitized['tv_spotlight_duration_ms'] = max(3000, (int)($config['tv_spotlight_duration_ms'] ?? $fallback['tv_spotlight_duration_ms'] ?? 9000));
    $sanitized['tv_spotlight_zoom_speed'] = in_array($zoomSpeed, ['suave', 'medio', 'intenso', 'cinematico'], true) ? $zoomSpeed : 'medio';
    $sanitized['tv_spotlight_media_every'] = max(1, (int)($config['tv_spotlight_media_every'] ?? $fallback['tv_spotlight_media_every'] ?? 2));
    $sanitized['tv_media_fuente'] = balmanzSanitizeTvMediaFuente(
        $config['tv_media_fuente'] ?? $fallback['tv_media_fuente'] ?? 'propia',
        $fallback['tv_media_fuente'] ?? 'propia'
    );
    $sanitized['tv_clima_activo'] = !empty($config['tv_clima_activo'] ?? $fallback['tv_clima_activo'] ?? false);
    $sanitized['tv_noticias_activo'] = !empty($config['tv_noticias_activo'] ?? $fallback['tv_noticias_activo'] ?? false);
    $sanitized['tv_noticias_fuente'] = in_array($noticiasFuente, ['auto', 'hacker_news', 'google_rss'], true) ? $noticiasFuente : 'auto';
    $sanitized['tv_noticias_cantidad'] = max(1, min(10, (int)($config['tv_noticias_cantidad'] ?? $fallback['tv_noticias_cantidad'] ?? 4)));
    $sanitized['tv_noticias_refresh_ms'] = max(120000, (int)($config['tv_noticias_refresh_ms'] ?? $fallback['tv_noticias_refresh_ms'] ?? 900000));
    $sanitized['tv_marquesina_mensajes'] = balmanzSanitizeMarquesinaMensajes(
        $config['tv_marquesina_mensajes'] ?? ($fallback['tv_marquesina_mensajes'] ?? []),
        $fallback['tv_marquesina_mensajes'] ?? []
    );
    $tvModo = strtolower(trim((string)($config['tv_modo'] ?? $fallback['tv_modo'] ?? 'precios')));
    $sanitized['tv_modo'] = in_array($tvModo, ['precios', 'ambos', 'precios_turnero', 'turnero'], true) ? $tvModo : 'precios';
    $sanitized['tv_turnero_activo'] = array_key_exists('tv_turnero_activo', $config)
        ? !empty($config['tv_turnero_activo'])
        : (in_array($sanitized['tv_modo'], ['ambos', 'precios_turnero', 'turnero'], true) || !empty($fallback['tv_turnero_activo']));
    $sanitized['tv_turnero_sonido_tipo'] = normalizarSonidoTurneroCfg($config['tv_turnero_sonido_tipo'] ?? $fallback['tv_turnero_sonido_tipo'] ?? $fallback['turnero_sonido_tipo'] ?? 'triple');
    $sanitized['tv_turnero_spotlight_ms'] = max(2500, min(20000, (int)($config['tv_turnero_spotlight_ms'] ?? $fallback['tv_turnero_spotlight_ms'] ?? $fallback['turnero_spotlight_ms'] ?? 6000)));

    if ($sanitized['tv_spotlight_duration_ms'] >= $sanitized['tv_spotlight_interval_ms']) {
        $sanitized['tv_spotlight_duration_ms'] = max(3000, $sanitized['tv_spotlight_interval_ms'] - 1500);
    }

    return $sanitized;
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

    $updated['tv_marquesina_mensajes'] = balmanzSanitizeMarquesinaMensajes(
        $updated['tv_marquesina_mensajes'] ?? ($current['tv_marquesina_mensajes'] ?? []),
        $current['tv_marquesina_mensajes'] ?? []
    );

    $updated['caja_refresh_ms'] = max(500, (int)($updated['caja_refresh_ms'] ?? $current['caja_refresh_ms']));
    $updated['panel_refresh_ms'] = max(500, (int)($updated['panel_refresh_ms'] ?? $current['panel_refresh_ms']));
    $updated['tv_refresh_ms'] = max(5000, (int)($updated['tv_refresh_ms'] ?? $current['tv_refresh_ms'] ?? 60000));
    $scrollSpeed = strtolower(trim((string)($updated['tv_scroll_speed'] ?? $current['tv_scroll_speed'] ?? 'medio')));
    $updated['tv_scroll_speed'] = in_array($scrollSpeed, ['lento', 'medio', 'rapido'], true) ? $scrollSpeed : 'medio';
    $updated['tv_spotlight_interval_ms'] = max(10000, (int)($updated['tv_spotlight_interval_ms'] ?? $current['tv_spotlight_interval_ms'] ?? 45000));
    $updated['tv_spotlight_duration_ms'] = max(3000, (int)($updated['tv_spotlight_duration_ms'] ?? $current['tv_spotlight_duration_ms'] ?? 9000));
    $tvSpotlightZoomSpeed = strtolower(trim((string)($updated['tv_spotlight_zoom_speed'] ?? $current['tv_spotlight_zoom_speed'] ?? 'medio')));
    $updated['tv_spotlight_zoom_speed'] = in_array($tvSpotlightZoomSpeed, ['suave', 'medio', 'intenso', 'cinematico'], true) ? $tvSpotlightZoomSpeed : 'medio';
    $updated['tv_spotlight_media_every'] = max(1, (int)($updated['tv_spotlight_media_every'] ?? $current['tv_spotlight_media_every'] ?? 2));
    $updated['tv_media_fuente'] = balmanzSanitizeTvMediaFuente(
        $updated['tv_media_fuente'] ?? ($current['tv_media_fuente'] ?? 'propia'),
        $current['tv_media_fuente'] ?? 'propia'
    );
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
    $updated['turnero_refresh_ms'] = max(1000, (int)($updated['turnero_refresh_ms'] ?? $current['turnero_refresh_ms'] ?? 2500));
    $updated['turnero_sonido_activo'] = !empty($updated['turnero_sonido_activo'] ?? ($current['turnero_sonido_activo'] ?? true));
    $updated['turnero_sonido_tipo'] = normalizarSonidoTurneroCfg($updated['turnero_sonido_tipo'] ?? ($current['turnero_sonido_tipo'] ?? 'triple'));
    $updated['turnero_spotlight_ms'] = max(2500, min(20000, (int)($updated['turnero_spotlight_ms'] ?? $current['turnero_spotlight_ms'] ?? 6000)));
    $updated['turnero_cantidad_ventanillas'] = max(1, min(8, (int)($updated['turnero_cantidad_ventanillas'] ?? $current['turnero_cantidad_ventanillas'] ?? 4)));
    $updated['turnero_en_lista_precios'] = array_key_exists('turnero_en_lista_precios', $updated)
        ? !empty($updated['turnero_en_lista_precios'])
        : !empty($current['turnero_en_lista_precios'] ?? false);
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
    foreach ($updated['tvs'] as $tvId => $tvEntry) {
        if (!is_array($tvEntry)) {
            unset($updated['tvs'][$tvId]);
            continue;
        }

        $entryConfig = [];
        if (isset($tvEntry['config']) && is_array($tvEntry['config'])) {
            $entryConfig = $tvEntry['config'];
        } else {
            $entryConfig = $tvEntry;
        }

        $updated['tvs'][$tvId]['config'] = balmanzSanitizeTvConfig($entryConfig, $updated);
        if (isset($updated['tvs'][$tvId]['tv_media_fuente'])) {
            unset($updated['tvs'][$tvId]['tv_media_fuente']);
        }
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
