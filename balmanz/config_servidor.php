<?php
/**
 * CONFIG_SERVIDOR - Balmanz Cliente
 * ÚNICA fuente de configuración activa del cliente Balmanz.
 * Puede incluirse desde PHP o abrirse directamente en el navegador como panel simple de configuración.
 */

const BALMANZ_CONFIG_FILE = __DIR__ . '/config_servidor.local.json';

function balmanzConfigDefaults(): array
{
    return [
        'servidor_url' => 'http://192.168.192.49/frigo5demayo/api_servidor.php',
        'pc_id' => gethostname(),
        'servidor_timeout' => 4,
        'balanza_numero' => 1,
        'modo_venta_predeterminado' => 'minorista',
        'modo_interfaz' => 'neo',
        'peso_manual_default' => 0,
        'productos_acceso_directo_minorista' => [],
        'productos_acceso_directo_mayorista' => [],
        'productos_acceso_directo' => [],
        'balanza_tipo' => 'cuora_max',
        'balanza_puerto' => 'COM3',
        'balanza_puerto_secundario' => '',
        'balanza_baudrate' => 115200,
        'balanza_protocolo' => 'CUORA_MAX_V6.2',
        'balanza_baudrate_secundario' => 9600,
        'balanza_data_bits_b2' => 8,
        'balanza_parity_b2' => 'none',
        'balanza_stop_bits_b2' => '1',
        'balanza_protocolo_b2' => 'SYSTEL_NEXA',
        'balanza_peso_divisor_b2' => '10',
        'peso_cache_ttl_ms' => 80,
        'display_puerto' => 'COM1',
        'display_baudrate' => 2400,
        'display_habilitado' => 1,
        'display_mostrar_peso_estable' => 1,
        'display_mostrar_total_carrito' => 1,
        'display_mostrar_producto_agregado' => 1,
        'display_mostrar_total_cierre' => 1,
        'display_texto_bienvenida' => 'FRIGO 5',
        'display_texto_gracias' => 'GRACIAS',
        'display_texto_cancelado' => 'CANCELA',
        'display_ms_producto' => 1400,
        'display_ms_cierre' => 2800,
        'display_tv_id' => 'tvsecundaria',
        'printer_ticket_nombre' => '',
        'printer_ticket_ancho' => '58',
        'printer_ticket_margen' => 0,
        'printer_ticket_cortar' => 1,
    ];
}

function balmanzListarImpresorasWindows(): array
{
    $ps = <<<'PS'
$printers = Get-CimInstance Win32_Printer -ErrorAction SilentlyContinue | Select-Object Name, Default, PortName
if ($printers) {
    $printers | ConvertTo-Json -Compress
}
PS;
    $tmpPs = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'balmanz_list_printers_' . uniqid() . '.ps1';
    @file_put_contents($tmpPs, $ps);
    $cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($tmpPs) . ' 2>NUL';
    $out = trim((string)@shell_exec($cmd));
    @unlink($tmpPs);

    if ($out === '') {
        return [];
    }

    $decoded = json_decode($out, true);
    if (!is_array($decoded)) {
        return [];
    }
    if (isset($decoded['Name'])) {
        $decoded = [$decoded];
    }
    return $decoded;
}

function balmanzTiposBalanza(): array
{
    return [
        'cuora_max' => [
            'label' => 'Cuora Max',
            'class' => 'BalanzaCuoraMax',
            'file' => __DIR__ . '/BalanzaCuoraMax.php',
            'protocol' => 'CUORA_MAX_V6.2',
            'enabled' => true,
        ],
        'systel_nexa' => [
            'label' => 'Systel Nexa',
            'class' => 'BalanzaSystelNexa',
            'file' => __DIR__ . '/BalanzaSystelNexa.php',
            'protocol' => 'SYSTEL_NEXA',
            'enabled' => true,
        ],
        'systel_chroma' => [
            'label' => 'Systel Chroma',
            'class' => 'BalanzaSystelChroma',
            'file' => __DIR__ . '/BalanzaSystelChroma.php',
            'protocol' => 'SYSTEL_CHROMA',
            'enabled' => true,
        ],
        'generic_serial' => [
            'label' => 'Serial generica',
            'class' => null,
            'file' => null,
            'protocol' => 'GENERIC_SERIAL',
            'enabled' => false,
        ],
        'toledo' => [
            'label' => 'Toledo',
            'class' => null,
            'file' => null,
            'protocol' => 'TOLEDO',
            'enabled' => false,
        ],
    ];
}

function balmanzNormalizarConfig(array $input): array
{
    $defaults = balmanzConfigDefaults();
    $tipos = balmanzTiposBalanza();

    $tipo = (string)($input['balanza_tipo'] ?? $defaults['balanza_tipo']);
    if (!isset($tipos[$tipo])) {
        $tipo = $defaults['balanza_tipo'];
    }

    $url = trim((string)($input['servidor_url'] ?? $defaults['servidor_url']));
    if ($url === '') {
        $url = $defaults['servidor_url'];
    } elseif (!preg_match('~^https?://~i', $url)) {
        $url = 'http://' . $url;
    }

    $pcId = trim((string)($input['pc_id'] ?? $defaults['pc_id']));
    if ($pcId === '') {
        $pcId = $defaults['pc_id'];
    }

    $puerto = strtoupper(trim((string)($input['balanza_puerto'] ?? $defaults['balanza_puerto'])));
    if ($puerto === '') {
        $puerto = $defaults['balanza_puerto'];
    }

    $puertoSecundario = strtoupper(trim((string)($input['balanza_puerto_secundario'] ?? $defaults['balanza_puerto_secundario'])));
    if ($puertoSecundario === $puerto) {
        $puertoSecundario = '';
    }

    $baudrate = (int)($input['balanza_baudrate'] ?? $defaults['balanza_baudrate']);
    if ($baudrate <= 0) {
        $baudrate = (int)$defaults['balanza_baudrate'];
    }

    $baudrateSecundario = (int)($input['balanza_baudrate_secundario'] ?? $defaults['balanza_baudrate_secundario']);
    if ($baudrateSecundario <= 0) {
        $baudrateSecundario = (int)$defaults['balanza_baudrate_secundario'];
    }

    $dataBitsB2 = (int)($input['balanza_data_bits_b2'] ?? $defaults['balanza_data_bits_b2']);
    if ($dataBitsB2 !== 7 && $dataBitsB2 !== 8) {
        $dataBitsB2 = (int)$defaults['balanza_data_bits_b2'];
    }

    $parityB2 = strtolower(trim((string)($input['balanza_parity_b2'] ?? $defaults['balanza_parity_b2'])));
    if (!in_array($parityB2, ['none', 'even', 'odd', 'n', 'e', 'o'], true)) {
        $parityB2 = (string)$defaults['balanza_parity_b2'];
    }

    $stopBitsB2 = trim((string)($input['balanza_stop_bits_b2'] ?? $defaults['balanza_stop_bits_b2']));
    if (!in_array($stopBitsB2, ['1', '1.5', '2'], true)) {
        $stopBitsB2 = (string)$defaults['balanza_stop_bits_b2'];
    }

    $protocoloB2 = strtoupper(trim((string)($input['balanza_protocolo_b2'] ?? $defaults['balanza_protocolo_b2'])));
    if ($protocoloB2 === '') {
        $protocoloB2 = (string)$defaults['balanza_protocolo_b2'];
    }

    $pesoDivisorB2 = trim((string)($input['balanza_peso_divisor_b2'] ?? $defaults['balanza_peso_divisor_b2']));
    if ($pesoDivisorB2 === '') {
        $pesoDivisorB2 = (string)$defaults['balanza_peso_divisor_b2'];
    }

    $timeout = (int)($input['servidor_timeout'] ?? $defaults['servidor_timeout']);
    if ($timeout <= 0) {
        $timeout = (int)$defaults['servidor_timeout'];
    }

    $balanzaNumero = (int)($input['balanza_numero'] ?? $defaults['balanza_numero']);
    if ($balanzaNumero < 1) {
        $balanzaNumero = 1;
    }
    if ($balanzaNumero > 99) {
        $balanzaNumero = 99;
    }

    $modoVenta = strtolower(trim((string)($input['modo_venta_predeterminado'] ?? $defaults['modo_venta_predeterminado'])));
    if ($modoVenta !== 'mayorista') {
        $modoVenta = 'minorista';
    }

    $modoInterfaz = strtolower(trim((string)($input['modo_interfaz'] ?? $defaults['modo_interfaz'])));
    if ($modoInterfaz === 'touch') {
        $modoInterfaz = 'neo';
    }
    if ($modoInterfaz !== 'neo') {
        $modoInterfaz = 'teclado';
    }

    $pesoManualDefault = $input['peso_manual_default'] ?? $defaults['peso_manual_default'];
    $pesoManualDefault = in_array((string)$pesoManualDefault, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $ttl = (int)($input['peso_cache_ttl_ms'] ?? $defaults['peso_cache_ttl_ms']);
    if ($ttl < 0) {
        $ttl = (int)$defaults['peso_cache_ttl_ms'];
    }

    $displayPuerto = strtoupper(trim((string)($input['display_puerto'] ?? $defaults['display_puerto'])));
    if ($displayPuerto === '') {
        $displayPuerto = $defaults['display_puerto'];
    }

    $displayBaudrate = (int)($input['display_baudrate'] ?? $defaults['display_baudrate']);
    if ($displayBaudrate <= 0) {
        $displayBaudrate = (int)$defaults['display_baudrate'];
    }

    $displayHabilitado = $input['display_habilitado'] ?? $defaults['display_habilitado'];
    $displayHabilitado = in_array((string)$displayHabilitado, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $displayMostrarPeso = $input['display_mostrar_peso_estable'] ?? $defaults['display_mostrar_peso_estable'];
    $displayMostrarPeso = in_array((string)$displayMostrarPeso, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $displayMostrarTotal = $input['display_mostrar_total_carrito'] ?? $defaults['display_mostrar_total_carrito'];
    $displayMostrarTotal = in_array((string)$displayMostrarTotal, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $displayMostrarProducto = $input['display_mostrar_producto_agregado'] ?? $defaults['display_mostrar_producto_agregado'];
    $displayMostrarProducto = in_array((string)$displayMostrarProducto, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $displayMostrarTotalCierre = $input['display_mostrar_total_cierre'] ?? $defaults['display_mostrar_total_cierre'];
    $displayMostrarTotalCierre = in_array((string)$displayMostrarTotalCierre, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $displayTextoBienvenida = trim((string)($input['display_texto_bienvenida'] ?? $defaults['display_texto_bienvenida']));
    if ($displayTextoBienvenida === '') {
        $displayTextoBienvenida = (string)$defaults['display_texto_bienvenida'];
    }
    if (mb_strlen($displayTextoBienvenida, 'UTF-8') > 40) {
        $displayTextoBienvenida = mb_substr($displayTextoBienvenida, 0, 40, 'UTF-8');
    }

    $displayTextoGracias = trim((string)($input['display_texto_gracias'] ?? $defaults['display_texto_gracias']));
    if ($displayTextoGracias === '') {
        $displayTextoGracias = (string)$defaults['display_texto_gracias'];
    }
    if (mb_strlen($displayTextoGracias, 'UTF-8') > 40) {
        $displayTextoGracias = mb_substr($displayTextoGracias, 0, 40, 'UTF-8');
    }

    $displayTextoCancelado = trim((string)($input['display_texto_cancelado'] ?? $defaults['display_texto_cancelado']));
    if ($displayTextoCancelado === '') {
        $displayTextoCancelado = (string)$defaults['display_texto_cancelado'];
    }
    if (mb_strlen($displayTextoCancelado, 'UTF-8') > 40) {
        $displayTextoCancelado = mb_substr($displayTextoCancelado, 0, 40, 'UTF-8');
    }

    $displayMsProducto = (int)($input['display_ms_producto'] ?? $defaults['display_ms_producto']);
    if ($displayMsProducto < 200) {
        $displayMsProducto = 200;
    }
    if ($displayMsProducto > 10000) {
        $displayMsProducto = 10000;
    }

    $displayMsCierre = (int)($input['display_ms_cierre'] ?? $defaults['display_ms_cierre']);
    if ($displayMsCierre < 300) {
        $displayMsCierre = 300;
    }
    if ($displayMsCierre > 15000) {
        $displayMsCierre = 15000;
    }

    $displayTvId = strtolower(trim((string)($input['display_tv_id'] ?? $defaults['display_tv_id'])));
    if ($displayTvId === '') {
        $displayTvId = (string)$defaults['display_tv_id'];
    }
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $displayTvId)) {
        $displayTvId = (string)$defaults['display_tv_id'];
    }

    $printerTicketNombre = trim((string)($input['printer_ticket_nombre'] ?? $defaults['printer_ticket_nombre']));
    if (mb_strlen($printerTicketNombre, 'UTF-8') > 100) {
        $printerTicketNombre = mb_substr($printerTicketNombre, 0, 100, 'UTF-8');
    }

    $printerTicketAncho = trim((string)($input['printer_ticket_ancho'] ?? $defaults['printer_ticket_ancho'] ?? '58'));
    if ($printerTicketAncho !== '80') {
        $printerTicketAncho = '58';
    }

    $printerTicketCortar = (int)($input['printer_ticket_cortar'] ?? $defaults['printer_ticket_cortar'] ?? 1);
    $printerTicketCortar = $printerTicketCortar === 0 ? 0 : 1;

    $printerTicketMargen = (int)($input['printer_ticket_margen'] ?? $defaults['printer_ticket_margen'] ?? 14);
    if ($printerTicketMargen < 0 || $printerTicketMargen > 30) {
        $printerTicketMargen = 14;
    }

    $legacyAccesos = $input['productos_acceso_directo'] ?? [];
    $tieneMinorista = array_key_exists('productos_acceso_directo_minorista', $input);
    $tieneMayorista = array_key_exists('productos_acceso_directo_mayorista', $input);
    $rawAccesosMinorista = $input['productos_acceso_directo_minorista'] ?? $legacyAccesos;
    $rawAccesosMayorista = $input['productos_acceso_directo_mayorista'] ?? $legacyAccesos;

    $accesosMinorista = balmanzNormalizarListaAccesos($rawAccesosMinorista);
    $accesosMayorista = balmanzNormalizarListaAccesos($rawAccesosMayorista);

    if (!$tieneMinorista && empty($accesosMinorista) && !empty($legacyAccesos)) {
        $accesosMinorista = balmanzNormalizarListaAccesos($legacyAccesos);
    }
    if (!$tieneMayorista && empty($accesosMayorista) && !empty($legacyAccesos)) {
        $accesosMayorista = balmanzNormalizarListaAccesos($legacyAccesos);
    }

    return [
        'servidor_url' => $url,
        'pc_id' => $pcId,
        'servidor_timeout' => $timeout,
        'balanza_numero' => $balanzaNumero,
        'modo_venta_predeterminado' => $modoVenta,
        'modo_interfaz' => $modoInterfaz,
        'peso_manual_default' => $pesoManualDefault,
        'productos_acceso_directo_minorista' => $accesosMinorista,
        'productos_acceso_directo_mayorista' => $accesosMayorista,
        'productos_acceso_directo' => $accesosMinorista,
        'balanza_tipo' => $tipo,
        'balanza_puerto' => $puerto,
        'balanza_puerto_secundario' => $puertoSecundario,
        'balanza_baudrate' => $baudrate,
        'balanza_protocolo' => $tipos[$tipo]['protocol'] ?? 'CUORA_MAX_V6.2',
        'balanza_baudrate_secundario' => $baudrateSecundario,
        'balanza_data_bits_b2' => $dataBitsB2,
        'balanza_parity_b2' => $parityB2,
        'balanza_stop_bits_b2' => $stopBitsB2,
        'balanza_protocolo_b2' => $protocoloB2,
        'balanza_peso_divisor_b2' => $pesoDivisorB2,
        'peso_cache_ttl_ms' => $ttl,
        'display_puerto' => $displayPuerto,
        'display_baudrate' => $displayBaudrate,
        'display_habilitado' => $displayHabilitado,
        'display_mostrar_peso_estable' => $displayMostrarPeso,
        'display_mostrar_total_carrito' => $displayMostrarTotal,
        'display_mostrar_producto_agregado' => $displayMostrarProducto,
        'display_mostrar_total_cierre' => $displayMostrarTotalCierre,
        'display_texto_bienvenida' => $displayTextoBienvenida,
        'display_texto_gracias' => $displayTextoGracias,
        'display_texto_cancelado' => $displayTextoCancelado,
        'display_ms_producto' => $displayMsProducto,
        'display_ms_cierre' => $displayMsCierre,
        'display_tv_id' => $displayTvId,
        'printer_ticket_nombre' => $printerTicketNombre,
        'printer_ticket_ancho' => $printerTicketAncho,
        'printer_ticket_margen' => $printerTicketMargen,
        'printer_ticket_cortar' => $printerTicketCortar,
    ];
}

function balmanzNormalizarListaAccesos($rawAccesos): array
{
    if (!is_array($rawAccesos)) {
        $rawAccesos = preg_split('/[,;\r\n]+/', (string)$rawAccesos);
    }

    $accesos = [];
    foreach ($rawAccesos as $item) {
        $codigo = trim((string)$item);
        if ($codigo === '') {
            continue;
        }
        if (!preg_match('/^[A-Za-z0-9\-_\.]+$/', $codigo)) {
            continue;
        }
        if (preg_match('/^\d+$/', $codigo)) {
            $codigo = str_pad((string)((int)$codigo), 3, '0', STR_PAD_LEFT);
        } else {
            $codigo = strtoupper($codigo);
        }
        $accesos[] = $codigo;
        if (count($accesos) >= 40) {
            break;
        }
    }

    return array_values(array_unique($accesos));
}

function balmanzCargarConfig(): array
{
    $defaults = balmanzConfigDefaults();

    if (!is_file(BALMANZ_CONFIG_FILE)) {
        return $defaults;
    }

    $raw = @file_get_contents(BALMANZ_CONFIG_FILE);
    if ($raw === false || trim($raw) === '') {
        return $defaults;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }

    return balmanzNormalizarConfig(array_merge($defaults, $decoded));
}

function balmanzGuardarConfig(array $input): array
{
    $configActual = balmanzCargarConfig();
    $config = balmanzNormalizarConfig(array_merge($configActual, $input));
    $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('No se pudo serializar la configuracion.');
    }

    $targetFile = BALMANZ_CONFIG_FILE;
    $targetDir = dirname($targetFile);
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }
    if (file_exists($targetFile) && !is_writable($targetFile)) {
        @chmod($targetFile, 0666);
    }

    $tmpFile = $targetFile . '.' . uniqid('cfg_', true) . '.tmp';
    $saved = false;
    if (@file_put_contents($tmpFile, $json . PHP_EOL, LOCK_EX) !== false) {
        if (@rename($tmpFile, $targetFile)) {
            $saved = true;
        } else {
            @unlink($tmpFile);
        }
    }

    if (!$saved) {
        if (@file_put_contents($targetFile, $json . PHP_EOL, LOCK_EX) === false) {
            clearstatcache(true, $targetFile);
            if (@file_put_contents($targetFile, $json . PHP_EOL) === false) {
                $err = error_get_last();
                $msg = $err ? (' (' . $err['message'] . ')') : '';
                throw new RuntimeException('No se pudo guardar ' . basename($targetFile) . $msg . '. Revisá permisos de escritura.');
            }
        }
    }

    return $config;
}

function balmanzDefinirConstante(string $name, $value): void
{
    if (!defined($name)) {
        define($name, $value);
    }
}

function balmanzModeloActual(): array
{
    $tipos = balmanzTiposBalanza();
    return $tipos[BALMANZ_TIPO] ?? $tipos['cuora_max'];
}

function balmanzCrearInstanciaBalanza(?string $puerto = null, bool $debug = false)
{
    $modelo = balmanzModeloActual();
    if (empty($modelo['enabled']) || empty($modelo['class']) || empty($modelo['file'])) {
        throw new RuntimeException('El tipo de balanza seleccionado todavia no esta implementado: ' . BALMANZ_TIPO);
    }

    require_once $modelo['file'];
    $className = $modelo['class'];

    if (!class_exists($className)) {
        throw new RuntimeException('No se encontro la clase de balanza: ' . $className);
    }

    return new $className($puerto ?: BALMANZ_PUERTO, $debug);
}

function balmanzApiEndpoints(): array
{
    return [
        'peso' => [
            'descripcion' => 'Lectura de peso (bruto, neto, estabilidad, tara)',
            'url' => '/balmanz/api_caja.php?action=peso',
            'metodo' => 'GET',
        ],
    ];
}

function balmanzProductosAccesoDirecto(string $modo = 'minorista'): array
{
    static $cache = [];
    $modoNormalizado = strtolower(trim($modo)) === 'mayorista' ? 'mayorista' : 'minorista';

    if (isset($cache[$modoNormalizado]) && is_array($cache[$modoNormalizado])) {
        return $cache[$modoNormalizado];
    }

    $config = balmanzCargarConfig();

    if ($modoNormalizado === 'mayorista') {
        $lista = $config['productos_acceso_directo_mayorista'] ?? [];
    } else {
        $lista = $config['productos_acceso_directo_minorista'] ?? ($config['productos_acceso_directo'] ?? []);
    }

    if (!is_array($lista)) {
        $lista = [];
    }

    $cache[$modoNormalizado] = array_values(array_filter(array_map(static function ($item) {
        return trim((string)$item);
    }, $lista), static function ($item) {
        return $item !== '';
    }));

    return $cache[$modoNormalizado];
}

function consultarServidor($action, $params = [], $method = 'GET') {
    $url = SERVIDOR_URL . '?action=' . $action;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, SERVIDOR_TIMEOUT);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, SERVIDOR_TIMEOUT);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } else {
        foreach ($params as $key => $value) {
            $url .= '&' . urlencode($key) . '=' . urlencode($value);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
    }

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return [
            'success' => false,
            'error' => 'Conexion al servidor fallida: ' . $error,
            'httpcode' => $httpcode
        ];
    }

    return json_decode($response, true) ?? [
        'success' => false,
        'error' => 'Respuesta invalida del servidor',
        'httpcode' => $httpcode
    ];
}

$balmanzConfig = balmanzCargarConfig();

balmanzDefinirConstante('SERVIDOR_URL', $balmanzConfig['servidor_url']);
balmanzDefinirConstante('PC_ID', $balmanzConfig['pc_id']);
balmanzDefinirConstante('SERVIDOR_TIMEOUT', $balmanzConfig['servidor_timeout']);
balmanzDefinirConstante('BALMANZ_BALANZA_NUMERO', $balmanzConfig['balanza_numero']);
balmanzDefinirConstante('BALMANZ_MODO_VENTA_PREDETERMINADO', $balmanzConfig['modo_venta_predeterminado']);
balmanzDefinirConstante('BALMANZ_MODO_INTERFAZ', $balmanzConfig['modo_interfaz']);
balmanzDefinirConstante('BALMANZ_PESO_MANUAL_DEFAULT', (int)($balmanzConfig['peso_manual_default'] ?? 0));
balmanzDefinirConstante('BALMANZ_TIPO', $balmanzConfig['balanza_tipo']);
balmanzDefinirConstante('BALMANZ_PUERTO', $balmanzConfig['balanza_puerto']);
$puertoSecundario = trim((string)($balmanzConfig['balanza_puerto_secundario'] ?? ''));
balmanzDefinirConstante('BALMANZ_PUERTO_SECUNDARIO', $puertoSecundario);
balmanzDefinirConstante('BALMANZ_BALANZA_2_HABILITADA', $puertoSecundario !== '' ? 1 : 0);
balmanzDefinirConstante('BALMANZ_BAUDRATE_SECUNDARIO', (int)($balmanzConfig['balanza_baudrate_secundario'] ?? 9600));
balmanzDefinirConstante('BALMANZ_DATA_BITS_B2', (int)($balmanzConfig['balanza_data_bits_b2'] ?? 8));
balmanzDefinirConstante('BALMANZ_PARITY_B2', (string)($balmanzConfig['balanza_parity_b2'] ?? 'none'));
balmanzDefinirConstante('BALMANZ_STOP_BITS_B2', (string)($balmanzConfig['balanza_stop_bits_b2'] ?? '1'));
balmanzDefinirConstante('BALMANZ_PROTOCOLO_B2', (string)($balmanzConfig['balanza_protocolo_b2'] ?? 'SYSTEL_NEXA'));
balmanzDefinirConstante('BALMANZ_PESO_DIVISOR_B2', (string)($balmanzConfig['balanza_peso_divisor_b2'] ?? '10'));
balmanzDefinirConstante('BALMANZ_BAUDRATE', $balmanzConfig['balanza_baudrate']);
balmanzDefinirConstante('BALMANZ_PROTOCOLO', $balmanzConfig['balanza_protocolo']);
balmanzDefinirConstante('BALMANZ_PESO_CACHE_TTL_MS', $balmanzConfig['peso_cache_ttl_ms']);
balmanzDefinirConstante('BALMANZ_DISPLAY_PUERTO', $balmanzConfig['display_puerto']);
balmanzDefinirConstante('BALMANZ_DISPLAY_BAUD', $balmanzConfig['display_baudrate']);
balmanzDefinirConstante('BALMANZ_DISPLAY_HABILITADO', (int)($balmanzConfig['display_habilitado'] ?? 1));
balmanzDefinirConstante('BALMANZ_DISPLAY_MOSTRAR_PESO_ESTABLE', (int)($balmanzConfig['display_mostrar_peso_estable'] ?? 1));
balmanzDefinirConstante('BALMANZ_DISPLAY_MOSTRAR_TOTAL_CARRITO', (int)($balmanzConfig['display_mostrar_total_carrito'] ?? 1));
balmanzDefinirConstante('BALMANZ_DISPLAY_MOSTRAR_PRODUCTO_AGREGADO', (int)($balmanzConfig['display_mostrar_producto_agregado'] ?? 1));
balmanzDefinirConstante('BALMANZ_DISPLAY_MOSTRAR_TOTAL_CIERRE', (int)($balmanzConfig['display_mostrar_total_cierre'] ?? 1));
balmanzDefinirConstante('BALMANZ_DISPLAY_TEXTO_BIENVENIDA', (string)($balmanzConfig['display_texto_bienvenida'] ?? 'BALMANZ'));
balmanzDefinirConstante('BALMANZ_DISPLAY_TEXTO_GRACIAS', (string)($balmanzConfig['display_texto_gracias'] ?? 'GRACIAS'));
balmanzDefinirConstante('BALMANZ_DISPLAY_TEXTO_CANCELADO', (string)($balmanzConfig['display_texto_cancelado'] ?? 'CANCELA'));
balmanzDefinirConstante('BALMANZ_DISPLAY_MS_PRODUCTO', (int)($balmanzConfig['display_ms_producto'] ?? 1400));
balmanzDefinirConstante('BALMANZ_DISPLAY_MS_CIERRE', (int)($balmanzConfig['display_ms_cierre'] ?? 2800));
balmanzDefinirConstante('BALMANZ_DISPLAY_TV_ID', (string)($balmanzConfig['display_tv_id'] ?? 'tvsecundaria'));
balmanzDefinirConstante('BALMANZ_PRINTER_TICKET', (string)($balmanzConfig['printer_ticket_nombre'] ?? ''));
balmanzDefinirConstante('BALMANZ_PRINTER_TICKET_ANCHO', (string)($balmanzConfig['printer_ticket_ancho'] ?? '58'));
balmanzDefinirConstante('BALMANZ_PRINTER_TICKET_MARGEN', (int)($balmanzConfig['printer_ticket_margen'] ?? 14));
balmanzDefinirConstante('BALMANZ_PRINTER_TICKET_CORTAR', (int)($balmanzConfig['printer_ticket_cortar'] ?? 1));

function balmanzEsModoPreparacionPedidos(): bool
{
    $pcId = defined('PC_ID') ? strtolower(trim((string)PC_ID)) : '';
    if ($pcId === 'pedidos1' || $pcId === 'cocina' || $pcId === 'preparacion') {
        return true;
    }
    if (isset($_SESSION['balmanz_modo_preparacion'])) {
        return (bool)$_SESSION['balmanz_modo_preparacion'];
    }
    return false;
}

function balmanzEsAccesoDirecto(): bool
{
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if ($script === '') {
        return false;
    }
    $norm1 = strtolower(str_replace('\\', '/', realpath($script) ?: $script));
    $norm2 = strtolower(str_replace('\\', '/', realpath(__FILE__) ?: __FILE__));
    if ($norm1 === $norm2) {
        return true;
    }
    return basename($norm1) === basename($norm2) && basename($norm1) === 'config_servidor.php';
}

if (balmanzEsAccesoDirecto()) {
    $mensaje = '';
    $tipoMensaje = 'ok';
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_GET['ajax']) && $_GET['ajax'] == '1')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $inputData = $_POST;
        if (empty($inputData)) {
            $rawBody = file_get_contents('php://input');
            if (!empty($rawBody)) {
                $jsonBody = json_decode($rawBody, true);
                if (is_array($jsonBody)) {
                    $inputData = $jsonBody;
                }
            }
        }

        try {
            $balmanzConfig = balmanzGuardarConfig($inputData);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => 'Configuración guardada correctamente.',
                    'config' => $balmanzConfig
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $mensaje = 'Configuración guardada correctamente.';
            $tipoMensaje = 'ok';
        } catch (Throwable $e) {
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error' => $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            http_response_code(500);
            $mensaje = $e->getMessage();
            $tipoMensaje = 'error';
            $balmanzConfig = balmanzNormalizarConfig($inputData);
        }
    }

    $tipos = balmanzTiposBalanza();
    $atajosMinoristaTexto = htmlspecialchars(implode(', ', (array)($balmanzConfig['productos_acceso_directo_minorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])), ENT_QUOTES, 'UTF-8');
    $atajosMayoristaTexto = htmlspecialchars(implode(', ', (array)($balmanzConfig['productos_acceso_directo_mayorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])), ENT_QUOTES, 'UTF-8');
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Config Balmanz</title>
    <style>
        :root {
            --brand-start: #080808;
            --brand-end: #c9a227;
            --ink: #f4ead0;
            --line: rgba(201, 162, 39, 0.18);
            --bg: #0f0f0f;
            --card: #171717;
            --ok: #16a34a;
            --error: #dc2626;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(201, 162, 39, 0.18), transparent 26%),
                linear-gradient(180deg, #080808 0%, #14110d 52%, var(--bg) 100%);
            color: var(--ink);
        }
        .shell {
            max-width: 980px;
            margin: 0 auto;
            padding: 28px 18px 40px;
        }
        .hero {
            background: linear-gradient(135deg, var(--brand-start) 0%, var(--brand-end) 100%);
            color: #fff7e1;
            border-radius: 24px;
            padding: 26px 28px;
            box-shadow: 0 24px 54px rgba(0, 0, 0, 0.34);
        }
        .hero h1 {
            margin: 0 0 8px;
            font-size: clamp(28px, 4vw, 42px);
        }
        .hero p {
            margin: 0;
            font-size: 15px;
            max-width: 720px;
            opacity: 0.95;
        }
        .grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 18px;
            margin-top: 18px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 22px;
            box-shadow: 0 18px 36px rgba(0, 0, 0, 0.22);
        }
        .card h2 {
            margin: 0 0 18px;
            font-size: 20px;
            color: #d4af37;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .field.full { grid-column: 1 / -1; }
        label {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #d9c98d;
        }
        input, select {
            width: 100%;
            border: 1px solid rgba(201, 162, 39, 0.24);
            border-radius: 14px;
            padding: 14px 15px;
            font-size: 15px;
            color: var(--ink);
            background: #111111;
            transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }
        .atajos-switch {
            display: inline-flex;
            gap: 8px;
            padding: 5px;
            border: 1px solid rgba(201, 162, 39, 0.24);
            border-radius: 999px;
            background: #111111;
        }
        .atajos-switch button {
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #f4ead0;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 8px 12px;
            cursor: pointer;
        }
        .atajos-switch button.activo {
            background: linear-gradient(135deg, #8d6a1a 0%, #d4af37 100%);
            color: #090909;
        }
        .atajos-grupo {
            display: none;
            flex-direction: column;
            gap: 8px;
        }
        .atajos-grupo.activo {
            display: flex;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #d4af37;
            box-shadow: 0 0 0 4px rgba(201, 162, 39, 0.14);
            transform: translateY(-1px);
        }
        .notice {
            margin-bottom: 16px;
            border-radius: 14px;
            padding: 13px 15px;
            font-weight: 600;
        }
        .notice.ok {
            background: rgba(17, 131, 91, 0.10);
            color: var(--ok);
            border: 1px solid rgba(17, 131, 91, 0.18);
        }
        .notice.error {
            background: rgba(183, 61, 79, 0.10);
            color: var(--error);
            border: 1px solid rgba(183, 61, 79, 0.18);
        }
        .actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
        }
        .meta {
            font-size: 13px;
            color: #d2c094;
        }
        .btn {
            border: none;
            border-radius: 999px;
            padding: 14px 22px;
            font-size: 15px;
            font-weight: 800;
            color: #090909;
            cursor: pointer;
            background: linear-gradient(135deg, var(--brand-start) 0%, var(--brand-end) 100%);
            box-shadow: 0 18px 30px rgba(0, 0, 0, 0.28);
            transition: all 0.2s ease;
        }
        .btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-secundario {
            border: 1px solid rgba(201, 162, 39, 0.28);
            border-radius: 999px;
            padding: 11px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #f4ead0;
            cursor: pointer;
            background: #151515;
            transition: all 0.2s ease;
        }
        .btn-secundario:hover { filter: brightness(1.1); transform: translateY(-1px); }
        .stack {
            display: grid;
            gap: 14px;
        }
        .stat {
            padding: 16px;
            border-radius: 18px;
            background: linear-gradient(180deg, #1a1a1a 0%, #241c10 100%);
            border: 1px solid var(--line);
        }
        .stat small {
            display: block;
            font-size: 12px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #c9b98b;
            margin-bottom: 5px;
        }
        .stat strong {
            font-size: 18px;
            color: #f5e6b8;
            word-break: break-word;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 11px;
            border-radius: 999px;
            background: rgba(201, 162, 39, 0.14);
            color: #f3e7bb;
            font-weight: 700;
            font-size: 13px;
        }
        .muted {
            font-size: 13px;
            color: #c5b58a;
            line-height: 1.5;
        }
        .debug-wrap {
            margin-top: 20px;
            border-top: 1px dashed rgba(201, 162, 39, 0.25);
            padding-top: 16px;
            display: grid;
            gap: 10px;
        }
        .debug-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }
        .debug-log {
            width: 100%;
            min-height: 170px;
            border: 1px solid rgba(201, 162, 39, 0.24);
            border-radius: 12px;
            padding: 10px;
            font-size: 12px;
            color: #f4ead0;
            background: #0e0e0e;
            resize: vertical;
            font-family: Consolas, 'Courier New', monospace;
        }
        .section-divider {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0 2px;
        }
        .section-divider .line {
            height: 1px;
            flex: 1;
            background: linear-gradient(90deg, transparent, rgba(201, 162, 39, 0.34), transparent);
        }
        .section-divider .title {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #d4af37;
            white-space: nowrap;
        }
        .update-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        @media (max-width: 820px) {
            .grid, .form-grid {
                grid-template-columns: 1fr;
            }
            .debug-grid {
                grid-template-columns: 1fr;
            }
            .actions {
                flex-direction: column;
                align-items: stretch;
            }
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="shell">
        <section class="hero">
            <h1>Config Balmanz</h1>
            <p>Panel simple para apuntar el cliente al servidor correcto y ajustar la balanza local sin entrar al editor.</p>
        </section>

        <div class="grid">
            <section class="card">
                <h2>Parametros activos</h2>
                <div id="noticeBox" class="notice <?= $tipoMensaje === 'error' ? 'error' : 'ok' ?>" style="<?= $mensaje !== '' ? '' : 'display:none;' ?>">
                    <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <form method="post" id="formConfigServidor" onsubmit="guardarConfigForm(event)">
                    <div class="form-grid">
                        <div class="section-divider"><span class="line"></span><span class="title">Servidor</span><span class="line"></span></div>
                        <div class="field full">
                            <label for="servidor_url">URL del servidor</label>
                            <input type="text" id="servidor_url" name="servidor_url" value="<?= htmlspecialchars($balmanzConfig['servidor_url'], ENT_QUOTES, 'UTF-8') ?>" placeholder="http://192.168.192.49/frigo5demayo/api_servidor.php" required>
                        </div>
                        <div class="field">
                            <label for="servidor_timeout">Timeout servidor</label>
                            <input type="number" id="servidor_timeout" name="servidor_timeout" value="<?= (int)$balmanzConfig['servidor_timeout'] ?>" min="1" step="1" required>
                        </div>
                        <div class="field">
                            <label for="pc_id">Nombre / ID de esta PC</label>
                            <input type="text" id="pc_id" name="pc_id" value="<?= htmlspecialchars($balmanzConfig['pc_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="pedidos1" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Caja</span><span class="line"></span></div>
                        <div class="field">
                            <label for="modo_venta_predeterminado">Modo de venta</label>
                            <select id="modo_venta_predeterminado" name="modo_venta_predeterminado">
                                <option value="minorista" <?= ($balmanzConfig['modo_venta_predeterminado'] ?? 'minorista') === 'minorista' ? 'selected' : '' ?>>Minorista</option>
                                <option value="mayorista" <?= ($balmanzConfig['modo_venta_predeterminado'] ?? 'minorista') === 'mayorista' ? 'selected' : '' ?>>Mayorista</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="modo_interfaz">Modo interfaz caja</label>
                            <select id="modo_interfaz" name="modo_interfaz">
                                <option value="teclado" <?= ($balmanzConfig['modo_interfaz'] ?? 'teclado') === 'teclado' ? 'selected' : '' ?>>Teclado</option>
                                <option value="neo" <?= ($balmanzConfig['modo_interfaz'] ?? 'teclado') === 'neo' ? 'selected' : '' ?>>Neo</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="peso_manual_default">Peso manual por defecto</label>
                            <select id="peso_manual_default" name="peso_manual_default">
                                <option value="0" <?= ((int)($balmanzConfig['peso_manual_default'] ?? 0)) === 0 ? 'selected' : '' ?>>OFF</option>
                                <option value="1" <?= ((int)($balmanzConfig['peso_manual_default'] ?? 0)) === 1 ? 'selected' : '' ?>>ON</option>
                            </select>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Balanza</span><span class="line"></span></div>
                        <div class="field full" style="margin-bottom:12px;">
                            <a href="diagnostico_balanza.php" style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:#0284c7;color:#fff;text-decoration:none;font-weight:800;border-radius:8px;font-size:14px;box-shadow:0 2px 4px rgba(0,0,0,0.2);">⚖️ Abrir Panel de Diagnóstico y Escáner Serial de Balanzas</a>
                        </div>
                        <div class="field">
                            <label for="balanza_tipo">Tipo de balanza</label>
                            <select id="balanza_tipo" name="balanza_tipo">
                                <?php foreach ($tipos as $key => $tipo): ?>
                                    <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" <?= $balmanzConfig['balanza_tipo'] === $key ? 'selected' : '' ?>><?= htmlspecialchars($tipo['label'], ENT_QUOTES, 'UTF-8') ?><?= empty($tipo['enabled']) ? ' (proximamente)' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_puerto">Puerto COM</label>
                            <input type="text" id="balanza_puerto" name="balanza_puerto" value="<?= htmlspecialchars($balmanzConfig['balanza_puerto'], ENT_QUOTES, 'UTF-8') ?>" placeholder="COM3" required>
                        </div>
                        <div class="field">
                            <label for="balanza_puerto_secundario">Puerto COM secundario (opcional)</label>
                            <input type="text" id="balanza_puerto_secundario" name="balanza_puerto_secundario" value="<?= htmlspecialchars($balmanzConfig['balanza_puerto_secundario'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="COM5">
                        </div>
                        <div class="field">
                            <label for="balanza_baudrate">Baudios</label>
                            <input type="number" id="balanza_baudrate" name="balanza_baudrate" value="<?= (int)$balmanzConfig['balanza_baudrate'] ?>" min="1200" step="1" required>
                        </div>
                        <div class="field">
                            <label for="balanza_numero">Numero de balanza</label>
                            <input type="number" id="balanza_numero" name="balanza_numero" value="<?= (int)$balmanzConfig['balanza_numero'] ?>" min="1" max="99" step="1" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Performance</span><span class="line"></span></div>
                        <div class="field">
                            <label for="peso_cache_ttl_ms">Cache peso (ms)</label>
                            <input type="number" id="peso_cache_ttl_ms" name="peso_cache_ttl_ms" value="<?= (int)$balmanzConfig['peso_cache_ttl_ms'] ?>" min="0" step="1" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Impresora ticket (local USB / ESC-POS)</span><span class="line"></span></div>
                        <?php
                        $impresorasDetectadas = balmanzListarImpresorasWindows();
                        $printerActual = trim((string)($balmanzConfig['printer_ticket_nombre'] ?? ''));
                        $anchoActual = (string)($balmanzConfig['printer_ticket_ancho'] ?? '58');
                        $margenActual = (int)($balmanzConfig['printer_ticket_margen'] ?? 14);
                        $cortarActual = (int)($balmanzConfig['printer_ticket_cortar'] ?? 1);
                        ?>
                        <div class="field">
                            <label for="printer_ticket_select">Elegir impresora instalada en Windows</label>
                            <select id="printer_ticket_select" onchange="seleccionarImpresoraDetectada(this.value)">
                                <option value="" <?= $printerActual === '' ? 'selected' : '' ?>>-- Deshabilitada (No imprimir) --</option>
                                <?php foreach ($impresorasDetectadas as $p): ?>
                                    <?php
                                    $pName = trim((string)($p['Name'] ?? ''));
                                    if ($pName === '') continue;
                                    $isDef = !empty($p['Default']);
                                    $isSel = strcasecmp($printerActual, $pName) === 0;
                                    ?>
                                    <option value="<?= htmlspecialchars($pName, ENT_QUOTES, 'UTF-8') ?>" <?= $isSel ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pName, ENT_QUOTES, 'UTF-8') ?><?= $isDef ? ' ⭐ (Predeterminada Windows)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="__manual__" <?= ($printerActual !== '' && !in_array(strtolower($printerActual), array_map('strtolower', array_column($impresorasDetectadas, 'Name')), true)) ? 'selected' : '' ?>>-- Otra / Escribir nombre manual --</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="printer_ticket_nombre">Nombre exacto Windows de la impresora</label>
                            <input type="text" id="printer_ticket_nombre" name="printer_ticket_nombre" list="lista_impresoras_sugeridas" value="<?= htmlspecialchars($printerActual, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej: POS-58 (vacío para desactivar)">
                            <datalist id="lista_impresoras_sugeridas">
                                <?php foreach ($impresorasDetectadas as $p): ?>
                                    <option value="<?= htmlspecialchars($p['Name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="field">
                            <label for="printer_ticket_ancho">Formato / Ancho de papel</label>
                            <select id="printer_ticket_ancho" name="printer_ticket_ancho">
                                <option value="58" <?= $anchoActual === '58' ? 'selected' : '' ?>>58 mm (32 columnas - Impresoras chicas / POS-58)</option>
                                <option value="80" <?= $anchoActual === '80' ? 'selected' : '' ?>>80 mm (42-48 columnas - Impresoras estándar / POS-80)</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="printer_ticket_margen">Margen izquierdo / Desplazamiento</label>
                            <select id="printer_ticket_margen" name="printer_ticket_margen">
                                <option value="0" <?= $margenActual === 0 ? 'selected' : '' ?>>0 espacios (Sin margen)</option>
                                <option value="4" <?= $margenActual === 4 ? 'selected' : '' ?>>4 espacios</option>
                                <option value="8" <?= $margenActual === 8 ? 'selected' : '' ?>>8 espacios</option>
                                <option value="10" <?= $margenActual === 10 ? 'selected' : '' ?>>10 espacios</option>
                                <option value="12" <?= $margenActual === 12 ? 'selected' : '' ?>>12 espacios</option>
                                <option value="14" <?= $margenActual === 14 ? 'selected' : '' ?>>14 espacios (⭐ Recomendado)</option>
                                <option value="16" <?= $margenActual === 16 ? 'selected' : '' ?>>16 espacios (⭐ Si 14 aún roza a la izquierda)</option>
                                <option value="18" <?= $margenActual === 18 ? 'selected' : '' ?>>18 espacios</option>
                                <option value="20" <?= $margenActual === 20 ? 'selected' : '' ?>>20 espacios</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="printer_ticket_cortar">Corte automático de papel (Autocut)</label>
                            <select id="printer_ticket_cortar" name="printer_ticket_cortar">
                                <option value="1" <?= $cortarActual === 1 ? 'selected' : '' ?>>SI (Enviar comando de corte ESC/POS)</option>
                                <option value="0" <?= $cortarActual === 0 ? 'selected' : '' ?>>NO (Sin guillotina / corte manual)</option>
                            </select>
                        </div>
                        <div class="field full" style="display:flex;align-items:center;gap:12px;margin-top:6px;flex-wrap:wrap;">
                            <button type="button" class="btn-secundario" style="background:#1e3a8a;border-color:#3b82f6;color:#fff;cursor:pointer;padding:8px 16px;font-weight:800;" onclick="probarImpresionTicketConfig()">🖨 Probar impresión de ticket (Test)</button>
                            <span id="test_impresion_resultado" style="font-size:13px;font-weight:700;"></span>
                        </div>
                        <div class="section-divider"><span class="line"></span><span class="title">Display 8 chars (COM)</span><span class="line"></span></div>
                        <div class="field">
                            <label for="display_puerto">Display 8 chars · Puerto COM</label>
                            <input type="text" id="display_puerto" name="display_puerto" value="<?= htmlspecialchars($balmanzConfig['display_puerto'], ENT_QUOTES, 'UTF-8') ?>" placeholder="COM1" required>
                        </div>
                        <div class="field">
                            <label for="display_baudrate">Display 8 chars · Baudios</label>
                            <input type="number" id="display_baudrate" name="display_baudrate" value="<?= (int)$balmanzConfig['display_baudrate'] ?>" min="1200" step="1" required>
                        </div>
                        <div class="field">
                            <label for="display_habilitado">Display 8 chars · Habilitado</label>
                            <select id="display_habilitado" name="display_habilitado">
                                <option value="1" <?= ((int)($balmanzConfig['display_habilitado'] ?? 1)) === 1 ? 'selected' : '' ?>>ON</option>
                                <option value="0" <?= ((int)($balmanzConfig['display_habilitado'] ?? 1)) === 0 ? 'selected' : '' ?>>OFF</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="display_mostrar_peso_estable">Display · Mostrar peso estable</label>
                            <select id="display_mostrar_peso_estable" name="display_mostrar_peso_estable">
                                <option value="1" <?= ((int)($balmanzConfig['display_mostrar_peso_estable'] ?? 1)) === 1 ? 'selected' : '' ?>>SI</option>
                                <option value="0" <?= ((int)($balmanzConfig['display_mostrar_peso_estable'] ?? 1)) === 0 ? 'selected' : '' ?>>NO</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="display_mostrar_total_carrito">Display · Mostrar total de carrito</label>
                            <select id="display_mostrar_total_carrito" name="display_mostrar_total_carrito">
                                <option value="1" <?= ((int)($balmanzConfig['display_mostrar_total_carrito'] ?? 1)) === 1 ? 'selected' : '' ?>>SI</option>
                                <option value="0" <?= ((int)($balmanzConfig['display_mostrar_total_carrito'] ?? 1)) === 0 ? 'selected' : '' ?>>NO</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="display_mostrar_producto_agregado">Display · Mostrar producto agregado</label>
                            <select id="display_mostrar_producto_agregado" name="display_mostrar_producto_agregado">
                                <option value="1" <?= ((int)($balmanzConfig['display_mostrar_producto_agregado'] ?? 1)) === 1 ? 'selected' : '' ?>>SI</option>
                                <option value="0" <?= ((int)($balmanzConfig['display_mostrar_producto_agregado'] ?? 1)) === 0 ? 'selected' : '' ?>>NO</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="display_mostrar_total_cierre">Display · Mostrar total al cerrar venta</label>
                            <select id="display_mostrar_total_cierre" name="display_mostrar_total_cierre">
                                <option value="1" <?= ((int)($balmanzConfig['display_mostrar_total_cierre'] ?? 1)) === 1 ? 'selected' : '' ?>>SI</option>
                                <option value="0" <?= ((int)($balmanzConfig['display_mostrar_total_cierre'] ?? 1)) === 0 ? 'selected' : '' ?>>NO</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="display_ms_producto">Display · Tiempo producto (ms)</label>
                            <input type="number" id="display_ms_producto" name="display_ms_producto" value="<?= (int)($balmanzConfig['display_ms_producto'] ?? 1400) ?>" min="200" max="10000" step="1" required>
                        </div>
                        <div class="field">
                            <label for="display_ms_cierre">Display · Tiempo cierre (ms)</label>
                            <input type="number" id="display_ms_cierre" name="display_ms_cierre" value="<?= (int)($balmanzConfig['display_ms_cierre'] ?? 2800) ?>" min="300" max="15000" step="1" required>
                        </div>
                        <div class="field full">
                            <label for="display_texto_bienvenida">Display · Texto bienvenida</label>
                            <input type="text" id="display_texto_bienvenida" name="display_texto_bienvenida" value="<?= htmlspecialchars((string)($balmanzConfig['display_texto_bienvenida'] ?? 'BALMANZ'), ENT_QUOTES, 'UTF-8') ?>" maxlength="40" placeholder="BALMANZ">
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Display cliente (TV ofertas)</span><span class="line"></span></div>
                        <div class="field">
                            <label for="display_tv_id">Display cliente · TV ID ofertas</label>
                            <input type="text" id="display_tv_id" name="display_tv_id" value="<?= htmlspecialchars((string)($balmanzConfig['display_tv_id'] ?? 'tvsecundaria'), ENT_QUOTES, 'UTF-8') ?>" maxlength="60" placeholder="tvsecundaria">
                        </div>
                        <div class="field">
                            <label for="display_texto_gracias">Display · Texto gracias</label>
                            <input type="text" id="display_texto_gracias" name="display_texto_gracias" value="<?= htmlspecialchars((string)($balmanzConfig['display_texto_gracias'] ?? 'GRACIAS'), ENT_QUOTES, 'UTF-8') ?>" maxlength="40" placeholder="GRACIAS">
                        </div>
                        <div class="field">
                            <label for="display_texto_cancelado">Display · Texto cancelado</label>
                            <input type="text" id="display_texto_cancelado" name="display_texto_cancelado" value="<?= htmlspecialchars((string)($balmanzConfig['display_texto_cancelado'] ?? 'CANCELA'), ENT_QUOTES, 'UTF-8') ?>" maxlength="40" placeholder="CANCELA">
                        </div>
                        <div class="section-divider"><span class="line"></span><span class="title">Atajos</span><span class="line"></span></div>
                        <div class="field full">
                            <label>Productos acceso directo</label>
                            <div class="atajos-switch" role="tablist" aria-label="Modo de atajos">
                                <button type="button" id="btnAtajosMinorista" class="activo" onclick="mostrarAtajosModo('minorista')">Minorista</button>
                                <button type="button" id="btnAtajosMayorista" onclick="mostrarAtajosModo('mayorista')">Mayorista</button>
                            </div>
                            <div id="atajosGrupoMinorista" class="atajos-grupo activo">
                                <input type="text" id="productos_acceso_directo_minorista" name="productos_acceso_directo_minorista" value="<?= $atajosMinoristaTexto ?>" placeholder="Ej: 030, 058, 091">
                            </div>
                            <div id="atajosGrupoMayorista" class="atajos-grupo">
                                <input type="text" id="productos_acceso_directo_mayorista" name="productos_acceso_directo_mayorista" value="<?= $atajosMayoristaTexto ?>" placeholder="Ej: 030, 058, 091">
                            </div>
                        </div>
                    </div>

                    <div class="actions">
                        <div class="meta">Se guarda en <?= htmlspecialchars(basename(BALMANZ_CONFIG_FILE), ENT_QUOTES, 'UTF-8') ?> y luego toda la app usa esos valores.</div>
                        <button class="btn" id="btnGuardarConfig" type="submit">Guardar configuracion</button>
                    </div>
                </form>

                <div class="debug-wrap">
                    <h2 style="margin:0; font-size:18px; color:#d4af37;">Debug puerto serial</h2>
                    <p class="muted" style="margin:0;">Permite enviar bytes hex al COM y capturar la respuesta raw para diagnóstico.</p>
                    <div style="margin-top:8px;">
                        <a class="btn-secundario" href="probador_pantalla.php" style="display:inline-flex; text-decoration:none;">Abrir probador pantalla COM</a>
                    </div>
                    <div class="debug-grid">
                        <div class="field">
                            <label for="debug_puerto">Puerto</label>
                            <input type="text" id="debug_puerto" value="<?= htmlspecialchars($balmanzConfig['balanza_puerto'], ENT_QUOTES, 'UTF-8') ?>" placeholder="COM3">
                        </div>
                        <div class="field">
                            <label for="debug_baudrate">Baudios</label>
                            <input type="number" id="debug_baudrate" value="<?= (int)$balmanzConfig['balanza_baudrate'] ?>" min="1200" step="1">
                        </div>
                        <div class="field">
                            <label for="debug_timeout_ms">Timeout (ms)</label>
                            <input type="number" id="debug_timeout_ms" value="1200" min="100" max="5000" step="1">
                        </div>
                    </div>
                    <div class="field full">
                        <label for="debug_send_hex">Bytes HEX a enviar (opcional)</label>
                        <input type="text" id="debug_send_hex" placeholder="Ej: 00 26 26">
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="btn-secundario" onclick="ejecutarDebugPuertoSerial()">Capturar</button>
                        <button type="button" class="btn-secundario" onclick="copiarDebugPuertoSerial()">Copiar salida</button>
                    </div>
                    <textarea id="debug_serial_output" class="debug-log" readonly>Esperando captura...</textarea>
                </div>
            </section>

            <aside class="stack">
                <section class="card stat">
                    <small>PC</small>
                    <strong id="statPcId"><?= htmlspecialchars(PC_ID, ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Balanza activa</small>
                    <strong id="statBalanzaNumero">#<?= (int)BALMANZ_BALANZA_NUMERO ?></strong>
                </section>
                <section class="card stat">
                    <small>Modelo activo</small>
                    <strong id="statBalanzaModelo"><?= htmlspecialchars($tipos[$balmanzConfig['balanza_tipo']]['label'] ?? $balmanzConfig['balanza_tipo'], ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Protocolo resuelto</small>
                    <strong id="statBalanzaProtocolo"><?= htmlspecialchars(BALMANZ_PROTOCOLO, ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Modo de venta activo</small>
                    <strong id="statModoVenta"><?= htmlspecialchars(strtoupper(BALMANZ_MODO_VENTA_PREDETERMINADO), ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Modo interfaz caja</small>
                    <strong id="statModoInterfaz"><?= htmlspecialchars(strtoupper(BALMANZ_MODO_INTERFAZ), ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Peso manual por defecto</small>
                    <strong id="statPesoManual"><?= ((int)BALMANZ_PESO_MANUAL_DEFAULT) === 1 ? 'ON' : 'OFF' ?></strong>
                </section>
                <section class="card stat">
                    <small>Display 8 chars</small>
                    <strong id="statDisplay"><?= ((int)BALMANZ_DISPLAY_HABILITADO) === 1 ? 'ON' : 'OFF' ?> · <?= htmlspecialchars((string)BALMANZ_DISPLAY_PUERTO, ENT_QUOTES, 'UTF-8') ?> · <?= (int)BALMANZ_DISPLAY_BAUD ?></strong>
                </section>
                <section class="card stat">
                    <small>Atajos minorista / mayorista</small>
                    <strong id="statAtajos"><?= (int)count((array)($balmanzConfig['productos_acceso_directo_minorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])) ?> / <?= (int)count((array)($balmanzConfig['productos_acceso_directo_mayorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])) ?></strong>
                </section>
                <section class="card">
                    <div class="badge">Actualizaciones</div>
                    <p class="muted" id="updaterEstado" style="margin:12px 0 0;">Cargando estado de versión...</p>
                    <div class="update-actions">
                        <button type="button" class="btn-secundario" onclick="verificarActualizacionBalmanz()">Verificar ahora</button>
                        <button type="button" class="btn-secundario" id="btnEjecutarUpdate" style="display:none;" onclick="ejecutarActualizacionBalmanz()">Actualizar</button>
                    </div>
                    <textarea id="updaterLog" class="debug-log" readonly style="min-height:130px; margin-top:10px;">Sin eventos.</textarea>
                </section>
                <section class="card">
                    <div class="badge">Estado actual</div>
                    <p class="muted" style="margin: 12px 0 0;">
                        Modelos soportados: <strong>Cuora Max</strong>, <strong>Systel Nexa</strong>, <strong>Systel Chroma</strong>.
                    </p>
                </section>
            </aside>
        </div>
    </div>
    <script>
        var balmanzUpdaterToken = '';

        function mostrarAtajosModo(modo) {
            var esMayorista = modo === 'mayorista';
            var grupoMinorista = document.getElementById('atajosGrupoMinorista');
            var grupoMayorista = document.getElementById('atajosGrupoMayorista');
            var btnMinorista = document.getElementById('btnAtajosMinorista');
            var btnMayorista = document.getElementById('btnAtajosMayorista');

            if (grupoMinorista) grupoMinorista.classList.toggle('activo', !esMayorista);
            if (grupoMayorista) grupoMayorista.classList.toggle('activo', esMayorista);
            if (btnMinorista) btnMinorista.classList.toggle('activo', !esMayorista);
            if (btnMayorista) btnMayorista.classList.toggle('activo', esMayorista);
        }

        async function guardarConfigForm(e) {
            e.preventDefault();
            var form = document.getElementById('formConfigServidor');
            var btn = document.getElementById('btnGuardarConfig');
            var noticeBox = document.getElementById('noticeBox');

            var inputUrl = document.getElementById('servidor_url');
            if (inputUrl && inputUrl.value.trim() !== '') {
                var u = inputUrl.value.trim();
                if (!/^https?:\/\//i.test(u)) {
                    inputUrl.value = 'http://' + u;
                }
            }

            var originalBtnText = btn ? btn.textContent : 'Guardar configuracion';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Guardando...';
            }

            var formData = new FormData(form);
            try {
                var res = await fetch('config_servidor.php?ajax=1', {
                    method: 'POST',
                    body: formData
                });
                var data = await res.json();
                if (data && data.success) {
                    if (noticeBox) {
                        noticeBox.className = 'notice ok';
                        noticeBox.textContent = data.message || 'Configuración guardada correctamente.';
                        noticeBox.style.display = 'block';
                        noticeBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    if (btn) {
                        btn.textContent = '✓ Guardado!';
                        setTimeout(function() {
                            btn.disabled = false;
                            btn.textContent = originalBtnText;
                        }, 2000);
                    }

                    // Actualizar stats laterales en vivo
                    if (data.config) {
                        var cfg = data.config;
                        var statPc = document.getElementById('statPcId');
                        var statNum = document.getElementById('statBalanzaNumero');
                        var statMod = document.getElementById('statBalanzaModelo');
                        var statProt = document.getElementById('statBalanzaProtocolo');
                        var statModo = document.getElementById('statModoVenta');
                        var statInt = document.getElementById('statModoInterfaz');
                        var statMan = document.getElementById('statPesoManual');
                        var statDisp = document.getElementById('statDisplay');
                        var statAtaj = document.getElementById('statAtajos');

                        if (statPc) statPc.textContent = cfg.pc_id || '';
                        if (statNum) statNum.textContent = '#' + (cfg.balanza_numero || '1');
                        if (statMod) statMod.textContent = cfg.balanza_tipo || '';
                        if (statProt) statProt.textContent = cfg.balanza_protocolo || '';
                        if (statModo) statModo.textContent = String(cfg.modo_venta_predeterminado || '').toUpperCase();
                        if (statInt) statInt.textContent = String(cfg.modo_interfaz || '').toUpperCase();
                        if (statMan) statMan.textContent = cfg.peso_manual_default ? 'ON' : 'OFF';
                        if (statDisp) statDisp.textContent = (cfg.display_habilitado ? 'ON' : 'OFF') + ' · ' + (cfg.display_puerto || '') + ' · ' + (cfg.display_baudrate || '');
                        if (statAtaj) {
                            var cantMin = (cfg.productos_acceso_directo_minorista || []).length;
                            var cantMay = (cfg.productos_acceso_directo_mayorista || []).length;
                            statAtaj.textContent = cantMin + ' / ' + cantMay;
                        }
                    }
                } else {
                    throw new Error((data && data.error) ? data.error : 'Error desconocido al guardar');
                }
            } catch (err) {
                if (noticeBox) {
                    noticeBox.className = 'notice error';
                    noticeBox.textContent = 'Error al guardar: ' + (err.message || String(err));
                    noticeBox.style.display = 'block';
                    noticeBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = originalBtnText;
                }
            }
        }

        function logUpdater(texto) {
            var out = document.getElementById('updaterLog');
            if (!out) return;
            var linea = '[' + new Date().toLocaleTimeString() + '] ' + texto;
            out.value = (out.value && out.value !== 'Sin eventos.' ? out.value + '\n' : '') + linea;
            out.scrollTop = out.scrollHeight;
        }

        async function cargarInfoUpdater() {
            var estado = document.getElementById('updaterEstado');
            try {
                var response = await fetch('updater.php?action=info', { cache: 'no-store' });
                var data = await response.json();
                if (!data.success || !data.data) {
                    if (estado) estado.textContent = 'No se pudo cargar versión local.';
                    return;
                }

                balmanzUpdaterToken = String(data.data.token || '');
                if (estado) estado.textContent = 'Versión local: ' + String(data.data.version_local || '0.0.0');
            } catch (e) {
                if (estado) estado.textContent = 'No se pudo cargar updater.php';
            }
        }

        async function verificarActualizacionBalmanz() {
            var estado = document.getElementById('updaterEstado');
            var btnUpdate = document.getElementById('btnEjecutarUpdate');

            if (estado) estado.textContent = 'Verificando versión remota...';

            try {
                var response = await fetch('updater.php?action=check', { cache: 'no-store' });
                var data = await response.json();

                if (!data.success || !data.data) {
                    if (estado) estado.textContent = 'Error de verificación: ' + (data.error || 'sin detalle');
                    if (btnUpdate) btnUpdate.style.display = 'none';
                    logUpdater('Error al verificar: ' + (data.error || 'sin detalle'));
                    return;
                }

                var local = String(data.data.version_local || '0.0.0');
                var remota = String(data.data.version_remota || '0.0.0');
                var hay = !!data.data.hay_actualizacion;

                if (estado) {
                    estado.textContent = hay
                        ? ('Nueva versión disponible: ' + remota + ' (local: ' + local + ')')
                        : ('Sin actualizaciones. Local: ' + local + ' · Remota: ' + remota);
                }

                if (btnUpdate) btnUpdate.style.display = hay ? 'inline-flex' : 'none';
                logUpdater(hay ? ('Detectada actualización ' + local + ' → ' + remota) : 'No hay actualizaciones disponibles');
            } catch (e) {
                if (estado) estado.textContent = 'No se pudo consultar versión remota.';
                if (btnUpdate) btnUpdate.style.display = 'none';
                logUpdater('Fallo conexión al verificar actualización');
            }
        }

        async function ejecutarActualizacionBalmanz() {
            if (!balmanzUpdaterToken) {
                await cargarInfoUpdater();
            }

            var estado = document.getElementById('updaterEstado');
            var btnUpdate = document.getElementById('btnEjecutarUpdate');

            if (estado) estado.textContent = 'Actualizando archivos...';

            try {
                var response = await fetch('updater.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: balmanzUpdaterToken })
                });
                var data = await response.json();

                if (!data.success || !data.data) {
                    if (estado) estado.textContent = 'Error de actualización: ' + (data.error || 'sin detalle');
                    logUpdater('Error actualización: ' + (data.error || 'sin detalle'));
                    return;
                }

                var archivos = Array.isArray(data.data.actualizados) ? data.data.actualizados : [];
                var versionNueva = String(data.data.version_local_nueva || data.data.version_remota || data.data.version_local || '');

                if (estado) estado.textContent = 'Actualizado correctamente a versión ' + versionNueva;
                if (btnUpdate) btnUpdate.style.display = 'none';

                logUpdater('Actualización completada. Archivos: ' + (archivos.length ? archivos.join(', ') : 'sin cambios'));
            } catch (e) {
                if (estado) estado.textContent = 'No se pudo ejecutar actualización.';
                logUpdater('Fallo ejecución de update');
            }
        }

        async function ejecutarDebugPuertoSerial() {
            var output = document.getElementById('debug_serial_output');
            var puerto = (document.getElementById('debug_puerto') || {}).value || '';
            var baudrate = parseInt((document.getElementById('debug_baudrate') || {}).value || '115200', 10);
            var timeoutMs = parseInt((document.getElementById('debug_timeout_ms') || {}).value || '1200', 10);
            var sendHex = (document.getElementById('debug_send_hex') || {}).value || '';

            if (output) output.value = 'Capturando...';

            try {
                var response = await fetch('api_caja.php?action=debug_puerto', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        puerto: puerto,
                        baudrate: baudrate,
                        timeout_ms: timeoutMs,
                        send_hex: sendHex
                    })
                });

                var data = await response.json();
                if (!data.success || !data.data) {
                    if (output) output.value = 'ERROR: ' + (data.error || 'No se pudo capturar el puerto.');
                    return;
                }

                var d = data.data;
                var texto = [
                    'Puerto: ' + (d.puerto || ''),
                    'Baudios: ' + (d.baudrate || ''),
                    'Timeout: ' + (d.timeout_ms || '') + ' ms',
                    'Enviado (' + (d.send_count || 0) + '): ' + (d.send_hex || '(vacio)'),
                    'Recibido: ' + (d.bytes_recibidos || 0) + ' bytes',
                    'HEX: ' + (d.hex || '(sin datos)'),
                    'ASCII: ' + (d.ascii || '(sin datos)')
                ].join('\n');

                if (output) output.value = texto;
            } catch (e) {
                if (output) output.value = 'ERROR: No se pudo conectar con api_caja.php';
            }
        }

        function copiarDebugPuertoSerial() {
            var output = document.getElementById('debug_serial_output');
            if (!output) return;
            output.select();
            output.setSelectionRange(0, output.value.length);
            try {
                document.execCommand('copy');
            } catch (e) {}
        }

        function seleccionarImpresoraDetectada(val) {
            var input = document.getElementById('printer_ticket_nombre');
            if (!input) return;
            if (val === '__manual__') {
                input.focus();
                return;
            }
            input.value = val;
            var anchoSelect = document.getElementById('printer_ticket_ancho');
            if (anchoSelect) {
                if (/58/i.test(val)) {
                    anchoSelect.value = '58';
                } else if (/80/i.test(val)) {
                    anchoSelect.value = '80';
                }
            }
        }

        async function probarImpresionTicketConfig() {
            var resultadoSpan = document.getElementById('test_impresion_resultado');
            var printerInput = document.getElementById('printer_ticket_nombre');
            var anchoSelect = document.getElementById('printer_ticket_ancho');
            var margenSelect = document.getElementById('printer_ticket_margen');
            var cortarSelect = document.getElementById('printer_ticket_cortar');

            var printerNombre = (printerInput ? printerInput.value : '').trim();
            var ancho = (anchoSelect ? anchoSelect.value : '58');
            var margen = parseInt(margenSelect ? margenSelect.value : '3', 10);
            var cortar = (cortarSelect ? (cortarSelect.value === '1') : true);

            if (!printerNombre) {
                if (resultadoSpan) {
                    resultadoSpan.style.color = '#ef4444';
                    resultadoSpan.textContent = '⚠️ Primero seleccioná o escribí el nombre de la impresora.';
                }
                return;
            }

            if (resultadoSpan) {
                resultadoSpan.style.color = '#d4af37';
                resultadoSpan.textContent = 'Enviando ticket de prueba a "' + printerNombre + '" (' + ancho + 'mm, margen: ' + margen + ' esp)...';
            }

            try {
                var response = await fetch('api_caja.php?action=probar_impresora', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        printer_nombre: printerNombre,
                        ancho: parseInt(ancho, 10),
                        margen: margen,
                        cortar: cortar
                    })
                });

                var data = await response.json();
                if (data && data.success) {
                    if (resultadoSpan) {
                        resultadoSpan.style.color = '#22c55e';
                        resultadoSpan.textContent = '✓ Ticket de prueba enviado exitosamente a "' + printerNombre + '" (' + ancho + 'mm).';
                    }
                } else {
                    if (resultadoSpan) {
                        resultadoSpan.style.color = '#ef4444';
                        resultadoSpan.textContent = '✗ Error: ' + ((data && data.error) ? data.error : 'Fallo de impresión');
                    }
                }
            } catch (e) {
                if (resultadoSpan) {
                    resultadoSpan.style.color = '#ef4444';
                    resultadoSpan.textContent = '✗ No se pudo comunicar con api_caja.php: ' + (e && e.message ? e.message : String(e));
                }
            }
        }

        cargarInfoUpdater();
    </script>
</body>
</html>
<?php
    exit;
}
?>
