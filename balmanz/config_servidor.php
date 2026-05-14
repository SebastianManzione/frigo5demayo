<?php
/**
 * CONFIG_SERVIDOR - Balmanz Cliente
 * ÚNICA fuente de configuración activa del cliente Balmanz.
 * Puede incluirse desde PHP o abrirse directamente en el navegador como panel simple de configuración.
 */

const BALMANZ_CONFIG_FILE = __DIR__ . '/config_servidor.local.json';

function balmanzBasePath(): string
{
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptName !== '') {
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $basePath === '.' ? '' : $basePath;
    }

    return '/sistemaxpollo/balmanz';
}

function balmanzServidorUrlDefault(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if ($host === '') {
        $host = 'localhost';
    }

    $basePath = balmanzBasePath();
    $parentPath = preg_replace('#/balmanz$#', '', $basePath);
    if (!is_string($parentPath) || $parentPath === '' || $parentPath === $basePath) {
        $parentPath = '/sistemaxpollo';
    }

    return $scheme . '://' . $host . $parentPath . '/api_servidor.php';
}

function balmanzLogoEmpresaUrlDefault(): string
{
    $serverUrl = defined('SERVIDOR_URL') ? (string)SERVIDOR_URL : balmanzServidorUrlDefault();
    $parsedServidor = @parse_url($serverUrl);
    if (is_array($parsedServidor) && !empty($parsedServidor['scheme']) && !empty($parsedServidor['host'])) {
        $basePath = isset($parsedServidor['path']) ? rtrim(str_replace('\\', '/', dirname($parsedServidor['path'])), '/') : '';
        if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) {
            $basePath = '';
        }
        $portPart = isset($parsedServidor['port']) ? (':' . (int)$parsedServidor['port']) : '';
        return $parsedServidor['scheme'] . '://' . $parsedServidor['host'] . $portPart . $basePath . '/sistema/img/logo.png';
    }

    $basePath = preg_replace('#/balmanz$#', '', balmanzBasePath());
    if (!is_string($basePath) || $basePath === '' || $basePath === balmanzBasePath()) {
        $basePath = '/sistemaxpollo';
    }

    return $basePath . '/sistema/img/logo.png';
}

function balmanzCargarConfigSistema(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $config = [];
    $configFile = dirname(__DIR__) . '/sistema/clases/config.php';
    if (!is_file($configFile)) {
        return $config;
    }

    require_once $configFile;
    if (!function_exists('getConfig')) {
        return $config;
    }

    try {
        $loaded = getConfig();
        if (is_array($loaded)) {
            $config = $loaded;
        }
    } catch (Throwable $e) {
        error_log('Balmanz no pudo leer nombre_empresa del sistema: ' . $e->getMessage());
    }

    return $config;
}

function balmanzNombreEmpresaDefault(): string
{
    $configSistema = balmanzCargarConfigSistema();
    $nombre = trim((string)($configSistema['nombre_empresa'] ?? ''));
    return $nombre !== '' ? $nombre : 'Balmanz';
}

function balmanzCortarTexto(string $value, int $maxLength): string
{
    if ($maxLength < 1) {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    return substr($value, 0, $maxLength);
}

function balmanzNormalizarPuertoSerial(string $value, string $default = ''): string
{
    $value = strtoupper(trim($value));
    if ($value === '') {
        return strtoupper(trim($default));
    }

    return preg_match('/^COM\d{1,3}$/i', $value) === 1
        ? $value
        : strtoupper(trim($default));
}

function balmanzNormalizarDataBits($value, int $default = 8): int
{
    $bits = (int)$value;
    return in_array($bits, [7, 8], true) ? $bits : $default;
}

function balmanzNormalizarParity($value, string $default = 'none'): string
{
    $map = [
        'none' => 'none',
        'n' => 'none',
        'even' => 'even',
        'e' => 'even',
        'odd' => 'odd',
        'o' => 'odd',
        'mark' => 'mark',
        'm' => 'mark',
        'space' => 'space',
        's' => 'space',
    ];

    $normalized = strtolower(trim((string)$value));
    if ($normalized === '' || !isset($map[$normalized])) {
        $normalized = strtolower(trim($default));
    }

    return $map[$normalized] ?? 'none';
}

function balmanzNormalizarStopBits($value, string $default = '1'): string
{
    $normalized = trim((string)$value);
    if (!in_array($normalized, ['1', '1.5', '2'], true)) {
        $normalized = trim($default);
    }

    return in_array($normalized, ['1', '1.5', '2'], true) ? $normalized : '1';
}

function balmanzNormalizarPesoDivisor($value, string $default = '1000'): string
{
    $candidate = trim(str_replace(',', '.', (string)$value));
    if ($candidate === '' || !is_numeric($candidate)) {
        $candidate = str_replace(',', '.', $default);
    }

    $numeric = (float)$candidate;
    if ($numeric <= 0) {
        $numeric = (float)str_replace(',', '.', $default);
    }

    $text = rtrim(rtrim(number_format($numeric, 4, '.', ''), '0'), '.');
    return $text !== '' ? $text : $default;
}

function balmanzConfigDefaults(): array
{
    return [
        'servidor_url' => balmanzServidorUrlDefault(),
        'pc_id' => gethostname(),
        'servidor_timeout' => 4,
        'balanza_numero' => 1,
        'modo_venta_predeterminado' => 'minorista',
        'modo_interfaz' => 'neo',
        'chrome_modo_kiosco' => 1,
        'peso_manual_default' => 0,
        'clave_supervisor_ingreso' => '',
        'productos_acceso_directo_minorista' => [],
        'productos_acceso_directo_mayorista' => [],
        'productos_acceso_directo' => [],
        'balanza_tipo' => 'cuora_max',
        'balanza_puerto' => 'COM3',
        'balanza_puerto_secundario' => '',
        'balanza_b2_habilitada' => 0,
        'balanza_baudrate' => 115200,
        'balanza_data_bits' => 8,
        'balanza_parity' => 'none',
        'balanza_stop_bits' => '1',
        'balanza_protocolo' => 'CUORA_MAX_V6.2',
        'balanza_peso_divisor' => '1000',
        'balanza_baudrate_secundario' => 9600,
        'balanza_data_bits_b2' => 8,
        'balanza_parity_b2' => 'none',
        'balanza_stop_bits_b2' => '1',
        'balanza_protocolo_b2' => 'SYSTEL_NEXA',
        'balanza_peso_divisor_b2' => '10',
        'balanza_peso_divisor_secundario' => '10',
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
    ];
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
    }

    $puerto = balmanzNormalizarPuertoSerial((string)($input['balanza_puerto'] ?? $defaults['balanza_puerto']), (string)$defaults['balanza_puerto']);

    $puertoSecundario = balmanzNormalizarPuertoSerial((string)($input['balanza_puerto_secundario'] ?? $defaults['balanza_puerto_secundario']), '');
    if ($puertoSecundario === $puerto) {
        $puertoSecundario = '';
    }

    $b2HabilitadaRaw = $input['balanza_b2_habilitada'] ?? ($puertoSecundario !== '' ? 1 : ($defaults['balanza_b2_habilitada'] ?? 0));
    $b2Habilitada = in_array((string)$b2HabilitadaRaw, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $baudrate = (int)($input['balanza_baudrate'] ?? $defaults['balanza_baudrate']);
    if ($baudrate <= 0) {
        $baudrate = (int)$defaults['balanza_baudrate'];
    }

    $dataBits = balmanzNormalizarDataBits($input['balanza_data_bits'] ?? $defaults['balanza_data_bits'], (int)$defaults['balanza_data_bits']);
    $parity = balmanzNormalizarParity($input['balanza_parity'] ?? $defaults['balanza_parity'], (string)$defaults['balanza_parity']);
    $stopBits = balmanzNormalizarStopBits($input['balanza_stop_bits'] ?? $defaults['balanza_stop_bits'], (string)$defaults['balanza_stop_bits']);
    $pesoDivisor = balmanzNormalizarPesoDivisor($input['balanza_peso_divisor'] ?? $defaults['balanza_peso_divisor'], (string)$defaults['balanza_peso_divisor']);

    $baudrateSecundario = (int)($input['balanza_baudrate_secundario'] ?? $defaults['balanza_baudrate_secundario']);
    if ($baudrateSecundario <= 0) {
        $baudrateSecundario = (int)$defaults['balanza_baudrate_secundario'];
    }

    $dataBitsB2 = balmanzNormalizarDataBits(
        $input['balanza_data_bits_b2'] ?? $input['balanza_data_bits'] ?? $defaults['balanza_data_bits_b2'],
        (int)$defaults['balanza_data_bits_b2']
    );
    $parityB2 = balmanzNormalizarParity(
        $input['balanza_parity_b2'] ?? $input['balanza_parity'] ?? $defaults['balanza_parity_b2'],
        (string)$defaults['balanza_parity_b2']
    );
    $stopBitsB2 = balmanzNormalizarStopBits(
        $input['balanza_stop_bits_b2'] ?? $input['balanza_stop_bits'] ?? $defaults['balanza_stop_bits_b2'],
        (string)$defaults['balanza_stop_bits_b2']
    );

    $protocoloB2 = strtoupper(trim((string)($input['balanza_protocolo_b2'] ?? $defaults['balanza_protocolo_b2'])));
    if ($protocoloB2 === '') {
        $protocoloB2 = (string)$defaults['balanza_protocolo_b2'];
    }
    $protocoloB2 = balmanzCortarTexto($protocoloB2, 40);

    $pesoDivisorB2 = balmanzNormalizarPesoDivisor(
        $input['balanza_peso_divisor_b2'] ?? $input['balanza_peso_divisor_secundario'] ?? $defaults['balanza_peso_divisor_b2'],
        (string)$defaults['balanza_peso_divisor_b2']
    );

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
    if ($b2Habilitada !== 1 && $balanzaNumero === 2) {
        $balanzaNumero = 1;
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

    $chromeModoKiosco = $input['chrome_modo_kiosco'] ?? $defaults['chrome_modo_kiosco'];
    $chromeModoKiosco = in_array((string)$chromeModoKiosco, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $pesoManualDefault = $input['peso_manual_default'] ?? $defaults['peso_manual_default'];
    $pesoManualDefault = in_array((string)$pesoManualDefault, ['1', 'true', 'on', 'si', 'yes'], true) ? 1 : 0;

    $claveSupervisorIngreso = trim((string)($input['clave_supervisor_ingreso'] ?? $defaults['clave_supervisor_ingreso']));
    if (mb_strlen($claveSupervisorIngreso, 'UTF-8') > 60) {
        $claveSupervisorIngreso = mb_substr($claveSupervisorIngreso, 0, 60, 'UTF-8');
    }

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
        'pc_id' => trim((string)($input['pc_id'] ?? $defaults['pc_id'])) ?: $defaults['pc_id'],
        'servidor_timeout' => $timeout,
        'balanza_numero' => $balanzaNumero,
        'modo_venta_predeterminado' => $modoVenta,
        'modo_interfaz' => $modoInterfaz,
        'chrome_modo_kiosco' => $chromeModoKiosco,
        'peso_manual_default' => $pesoManualDefault,
        'clave_supervisor_ingreso' => $claveSupervisorIngreso,
        'productos_acceso_directo_minorista' => $accesosMinorista,
        'productos_acceso_directo_mayorista' => $accesosMayorista,
        'productos_acceso_directo' => $accesosMinorista,
        'balanza_tipo' => $tipo,
        'balanza_puerto' => $puerto,
        'balanza_puerto_secundario' => $puertoSecundario,
        'balanza_b2_habilitada' => $b2Habilitada,
        'balanza_baudrate' => $baudrate,
        'balanza_data_bits' => $dataBits,
        'balanza_parity' => $parity,
        'balanza_stop_bits' => $stopBits,
        'balanza_protocolo' => $tipos[$tipo]['protocol'],
        'balanza_peso_divisor' => $pesoDivisor,
        'balanza_baudrate_secundario' => $baudrateSecundario,
        'balanza_data_bits_b2' => $dataBitsB2,
        'balanza_parity_b2' => $parityB2,
        'balanza_stop_bits_b2' => $stopBitsB2,
        'balanza_protocolo_b2' => $protocoloB2,
        'balanza_peso_divisor_b2' => $pesoDivisorB2,
        'balanza_peso_divisor_secundario' => $pesoDivisorB2,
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
    $config = balmanzNormalizarConfig($input);
    $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('No se pudo serializar la configuracion.');
    }

    if (@file_put_contents(BALMANZ_CONFIG_FILE, $json . PHP_EOL) === false) {
        throw new RuntimeException('No se pudo guardar ' . basename(BALMANZ_CONFIG_FILE) . '.');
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
            'url' => balmanzBasePath() . '/api_caja.php?action=peso',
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
balmanzDefinirConstante('BALMANZ_NOMBRE_EMPRESA', balmanzNombreEmpresaDefault());
balmanzDefinirConstante('BALMANZ_LOGO_URL', balmanzLogoEmpresaUrlDefault());
balmanzDefinirConstante('PC_ID', $balmanzConfig['pc_id']);
balmanzDefinirConstante('SERVIDOR_TIMEOUT', $balmanzConfig['servidor_timeout']);
balmanzDefinirConstante('BALMANZ_BALANZA_NUMERO', $balmanzConfig['balanza_numero']);
balmanzDefinirConstante('BALMANZ_MODO_VENTA_PREDETERMINADO', $balmanzConfig['modo_venta_predeterminado']);
balmanzDefinirConstante('BALMANZ_MODO_INTERFAZ', $balmanzConfig['modo_interfaz']);
balmanzDefinirConstante('BALMANZ_CHROME_MODO_KIOSCO', (int)($balmanzConfig['chrome_modo_kiosco'] ?? 1));
balmanzDefinirConstante('BALMANZ_PESO_MANUAL_DEFAULT', (int)($balmanzConfig['peso_manual_default'] ?? 0));
balmanzDefinirConstante('BALMANZ_CLAVE_SUPERVISOR_INGRESO', (string)($balmanzConfig['clave_supervisor_ingreso'] ?? ''));
balmanzDefinirConstante('BALMANZ_TIPO', $balmanzConfig['balanza_tipo']);
balmanzDefinirConstante('BALMANZ_PUERTO', $balmanzConfig['balanza_puerto']);
balmanzDefinirConstante('BALMANZ_PUERTO_SECUNDARIO', $balmanzConfig['balanza_puerto_secundario'] ?? '');
balmanzDefinirConstante('BALMANZ_B2_HABILITADA', (int)($balmanzConfig['balanza_b2_habilitada'] ?? 0));
balmanzDefinirConstante('BALMANZ_BAUDRATE', $balmanzConfig['balanza_baudrate']);
balmanzDefinirConstante('BALMANZ_DATA_BITS', (int)($balmanzConfig['balanza_data_bits'] ?? 8));
balmanzDefinirConstante('BALMANZ_PARITY', (string)($balmanzConfig['balanza_parity'] ?? 'none'));
balmanzDefinirConstante('BALMANZ_STOP_BITS', (string)($balmanzConfig['balanza_stop_bits'] ?? '1'));
balmanzDefinirConstante('BALMANZ_PROTOCOLO', $balmanzConfig['balanza_protocolo']);
balmanzDefinirConstante('BALMANZ_PESO_DIVISOR', (string)($balmanzConfig['balanza_peso_divisor'] ?? '1000'));
balmanzDefinirConstante('BALMANZ_BAUDRATE_SECUNDARIO', (int)($balmanzConfig['balanza_baudrate_secundario'] ?? 9600));
balmanzDefinirConstante('BALMANZ_DATA_BITS_B2', (int)($balmanzConfig['balanza_data_bits_b2'] ?? 8));
balmanzDefinirConstante('BALMANZ_PARITY_B2', (string)($balmanzConfig['balanza_parity_b2'] ?? 'none'));
balmanzDefinirConstante('BALMANZ_STOP_BITS_B2', (string)($balmanzConfig['balanza_stop_bits_b2'] ?? '1'));
balmanzDefinirConstante('BALMANZ_PROTOCOLO_B2', (string)($balmanzConfig['balanza_protocolo_b2'] ?? 'SYSTEL_NEXA'));
balmanzDefinirConstante('BALMANZ_PESO_DIVISOR_B2', (string)($balmanzConfig['balanza_peso_divisor_b2'] ?? '10'));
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

function balmanzEsAccesoDirecto(): bool
{
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';
    return $script !== '' && realpath($script) === __FILE__;
}

if (balmanzEsAccesoDirecto()) {
    $mensaje = '';
    $tipoMensaje = 'ok';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        try {
            $balmanzConfig = balmanzGuardarConfig($_POST);
            $mensaje = 'Configuracion guardada correctamente.';
        } catch (Throwable $e) {
            http_response_code(500);
            $mensaje = $e->getMessage();
            $tipoMensaje = 'error';
            $balmanzConfig = balmanzNormalizarConfig($_POST);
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
        }
        .btn:hover { filter: brightness(1.03); }
        .btn-secundario {
            border: 1px solid rgba(201, 162, 39, 0.28);
            border-radius: 999px;
            padding: 11px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #f4ead0;
            cursor: pointer;
            background: #151515;
        }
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
            <p>Configurá desde acá servidor, caja, balanzas, display y daemons. El JSON queda sólo como persistencia y no hace falta tocarlo a mano.</p>
        </section>

        <div class="grid">
            <section class="card">
                <h2>Parametros activos</h2>
                <?php if ($mensaje !== ''): ?>
                    <div class="notice <?= $tipoMensaje === 'error' ? 'error' : 'ok' ?>"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post">
                    <div class="form-grid">
                        <div class="section-divider"><span class="line"></span><span class="title">Servidor</span><span class="line"></span></div>
                        <div class="field full">
                            <label for="servidor_url">URL del servidor</label>
                            <input type="url" id="servidor_url" name="servidor_url" value="<?= htmlspecialchars($balmanzConfig['servidor_url'], ENT_QUOTES, 'UTF-8') ?>" placeholder="http://localhost/sistemaxpollo/api_servidor.php" required>
                        </div>
                        <div class="field">
                            <label for="servidor_timeout">Timeout servidor</label>
                            <input type="number" id="servidor_timeout" name="servidor_timeout" value="<?= (int)$balmanzConfig['servidor_timeout'] ?>" min="1" step="1" required>
                        </div>
                        <div class="field">
                            <label for="pc_id">ID de esta PC</label>
                            <input type="text" id="pc_id" name="pc_id" value="<?= htmlspecialchars((string)$balmanzConfig['pc_id'], ENT_QUOTES, 'UTF-8') ?>" maxlength="80" placeholder="POS-CAJA-1">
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
                            <label for="chrome_modo_kiosco">Chrome inicia en modo kiosco</label>
                            <select id="chrome_modo_kiosco" name="chrome_modo_kiosco">
                                <option value="1" <?= ((int)($balmanzConfig['chrome_modo_kiosco'] ?? 1)) === 1 ? 'selected' : '' ?>>SI</option>
                                <option value="0" <?= ((int)($balmanzConfig['chrome_modo_kiosco'] ?? 1)) === 0 ? 'selected' : '' ?>>NO</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="peso_manual_default">Peso manual por defecto</label>
                            <select id="peso_manual_default" name="peso_manual_default">
                                <option value="0" <?= ((int)($balmanzConfig['peso_manual_default'] ?? 0)) === 0 ? 'selected' : '' ?>>OFF</option>
                                <option value="1" <?= ((int)($balmanzConfig['peso_manual_default'] ?? 0)) === 1 ? 'selected' : '' ?>>ON</option>
                            </select>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Seguridad</span><span class="line"></span></div>
                        <div class="field full">
                            <label for="clave_supervisor_ingreso">Clave supervisor para ingreso de stock</label>
                            <input type="password" id="clave_supervisor_ingreso" name="clave_supervisor_ingreso" value="<?= htmlspecialchars((string)($balmanzConfig['clave_supervisor_ingreso'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="60" placeholder="Dejar vacio para desactivar" autocomplete="new-password">
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Balanza</span><span class="line"></span></div>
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
                            <label for="balanza_data_bits">B1 · Data bits</label>
                            <select id="balanza_data_bits" name="balanza_data_bits">
                                <option value="7" <?= ((int)($balmanzConfig['balanza_data_bits'] ?? 8)) === 7 ? 'selected' : '' ?>>7</option>
                                <option value="8" <?= ((int)($balmanzConfig['balanza_data_bits'] ?? 8)) === 8 ? 'selected' : '' ?>>8</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_parity">B1 · Parity</label>
                            <select id="balanza_parity" name="balanza_parity">
                                <option value="none" <?= (($balmanzConfig['balanza_parity'] ?? 'none') === 'none') ? 'selected' : '' ?>>None</option>
                                <option value="even" <?= (($balmanzConfig['balanza_parity'] ?? 'none') === 'even') ? 'selected' : '' ?>>Even</option>
                                <option value="odd" <?= (($balmanzConfig['balanza_parity'] ?? 'none') === 'odd') ? 'selected' : '' ?>>Odd</option>
                                <option value="mark" <?= (($balmanzConfig['balanza_parity'] ?? 'none') === 'mark') ? 'selected' : '' ?>>Mark</option>
                                <option value="space" <?= (($balmanzConfig['balanza_parity'] ?? 'none') === 'space') ? 'selected' : '' ?>>Space</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_stop_bits">B1 · Stop bits</label>
                            <select id="balanza_stop_bits" name="balanza_stop_bits">
                                <option value="1" <?= (($balmanzConfig['balanza_stop_bits'] ?? '1') === '1') ? 'selected' : '' ?>>1</option>
                                <option value="1.5" <?= (($balmanzConfig['balanza_stop_bits'] ?? '1') === '1.5') ? 'selected' : '' ?>>1.5</option>
                                <option value="2" <?= (($balmanzConfig['balanza_stop_bits'] ?? '1') === '2') ? 'selected' : '' ?>>2</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_peso_divisor">B1 · Divisor de peso</label>
                            <input type="number" id="balanza_peso_divisor" name="balanza_peso_divisor" value="<?= htmlspecialchars((string)($balmanzConfig['balanza_peso_divisor'] ?? '1000'), ENT_QUOTES, 'UTF-8') ?>" min="0.01" step="0.01" required>
                        </div>
                        <div class="field">
                            <label for="balanza_numero">Numero de balanza</label>
                            <input type="number" id="balanza_numero" name="balanza_numero" value="<?= (int)$balmanzConfig['balanza_numero'] ?>" min="1" max="99" step="1" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Balanza secundaria (B2)</span><span class="line"></span></div>
                        <div class="field">
                            <label for="balanza_b2_habilitada">B2 · Habilitada</label>
                            <select id="balanza_b2_habilitada" name="balanza_b2_habilitada">
                                <option value="1" <?= ((int)($balmanzConfig['balanza_b2_habilitada'] ?? 0)) === 1 ? 'selected' : '' ?>>ON</option>
                                <option value="0" <?= ((int)($balmanzConfig['balanza_b2_habilitada'] ?? 0)) === 0 ? 'selected' : '' ?>>OFF</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_baudrate_secundario">B2 · Baudios</label>
                            <input type="number" id="balanza_baudrate_secundario" name="balanza_baudrate_secundario" value="<?= (int)($balmanzConfig['balanza_baudrate_secundario'] ?? 9600) ?>" min="1200" step="1" required>
                        </div>
                        <div class="field">
                            <label for="balanza_data_bits_b2">B2 · Data bits</label>
                            <select id="balanza_data_bits_b2" name="balanza_data_bits_b2">
                                <option value="7" <?= ((int)($balmanzConfig['balanza_data_bits_b2'] ?? 8)) === 7 ? 'selected' : '' ?>>7</option>
                                <option value="8" <?= ((int)($balmanzConfig['balanza_data_bits_b2'] ?? 8)) === 8 ? 'selected' : '' ?>>8</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_parity_b2">B2 · Parity</label>
                            <select id="balanza_parity_b2" name="balanza_parity_b2">
                                <option value="none" <?= (($balmanzConfig['balanza_parity_b2'] ?? 'none') === 'none') ? 'selected' : '' ?>>None</option>
                                <option value="even" <?= (($balmanzConfig['balanza_parity_b2'] ?? 'none') === 'even') ? 'selected' : '' ?>>Even</option>
                                <option value="odd" <?= (($balmanzConfig['balanza_parity_b2'] ?? 'none') === 'odd') ? 'selected' : '' ?>>Odd</option>
                                <option value="mark" <?= (($balmanzConfig['balanza_parity_b2'] ?? 'none') === 'mark') ? 'selected' : '' ?>>Mark</option>
                                <option value="space" <?= (($balmanzConfig['balanza_parity_b2'] ?? 'none') === 'space') ? 'selected' : '' ?>>Space</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_stop_bits_b2">B2 · Stop bits</label>
                            <select id="balanza_stop_bits_b2" name="balanza_stop_bits_b2">
                                <option value="1" <?= (($balmanzConfig['balanza_stop_bits_b2'] ?? '1') === '1') ? 'selected' : '' ?>>1</option>
                                <option value="1.5" <?= (($balmanzConfig['balanza_stop_bits_b2'] ?? '1') === '1.5') ? 'selected' : '' ?>>1.5</option>
                                <option value="2" <?= (($balmanzConfig['balanza_stop_bits_b2'] ?? '1') === '2') ? 'selected' : '' ?>>2</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="balanza_protocolo_b2">B2 · Protocolo</label>
                            <input type="text" id="balanza_protocolo_b2" name="balanza_protocolo_b2" value="<?= htmlspecialchars((string)($balmanzConfig['balanza_protocolo_b2'] ?? 'SYSTEL_NEXA'), ENT_QUOTES, 'UTF-8') ?>" maxlength="40" placeholder="SYSTEL_NEXA">
                        </div>
                        <div class="field">
                            <label for="balanza_peso_divisor_b2">B2 · Divisor de peso</label>
                            <input type="number" id="balanza_peso_divisor_b2" name="balanza_peso_divisor_b2" value="<?= htmlspecialchars((string)($balmanzConfig['balanza_peso_divisor_b2'] ?? '10'), ENT_QUOTES, 'UTF-8') ?>" min="0.01" step="0.01" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Performance</span><span class="line"></span></div>
                        <div class="field">
                            <label for="peso_cache_ttl_ms">Cache peso (ms)</label>
                            <input type="number" id="peso_cache_ttl_ms" name="peso_cache_ttl_ms" value="<?= (int)$balmanzConfig['peso_cache_ttl_ms'] ?>" min="0" step="100" required>
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Impresora ticket (local USB)</span><span class="line"></span></div>
                        <div class="field">
                            <label for="printer_ticket_nombre">Nombre windows de la impresora</label>
                            <input type="text" id="printer_ticket_nombre" name="printer_ticket_nombre" value="<?= htmlspecialchars($balmanzConfig['printer_ticket_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="POS-58 (dejar vacío para no imprimir)">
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
                            <input type="number" id="display_ms_producto" name="display_ms_producto" value="<?= (int)($balmanzConfig['display_ms_producto'] ?? 1400) ?>" min="200" max="10000" step="100" required>
                        </div>
                        <div class="field">
                            <label for="display_ms_cierre">Display · Tiempo cierre (ms)</label>
                            <input type="number" id="display_ms_cierre" name="display_ms_cierre" value="<?= (int)($balmanzConfig['display_ms_cierre'] ?? 2800) ?>" min="300" max="15000" step="100" required>
                        </div>
                        <div class="field full">
                            <label for="display_texto_bienvenida">Display · Texto bienvenida</label>
                            <input type="text" id="display_texto_bienvenida" name="display_texto_bienvenida" value="<?= htmlspecialchars((string)($balmanzConfig['display_texto_bienvenida'] ?? 'BALMANZ'), ENT_QUOTES, 'UTF-8') ?>" maxlength="40" placeholder="BALMANZ">
                        </div>

                        <div class="section-divider"><span class="line"></span><span class="title">Display cliente (TV ofertas)</span><span class="line"></span></div>
                        <div class="field">
                            <label for="display_tv_id">Display cliente · TV ID ofertas</label>
                            <input type="text" id="display_tv_id" name="display_tv_id" value="<?= htmlspecialchars((string)($balmanzConfig['display_tv_id'] ?? 'tvsecundaria'), ENT_QUOTES, 'UTF-8') ?>" maxlength="60" placeholder="tvsecundaria" pattern="[a-zA-Z0-9_-]{1,60}">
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
                        <div class="meta">Configurá todo acá. <?= htmlspecialchars(basename(BALMANZ_CONFIG_FILE), ENT_QUOTES, 'UTF-8') ?> queda sólo como archivo de persistencia para PHP, PowerShell y Python.</div>
                        <button class="btn" type="submit">Guardar configuracion</button>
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
                            <input type="number" id="debug_timeout_ms" value="1200" min="100" max="5000" step="100">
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
                    <strong><?= htmlspecialchars(PC_ID, ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Balanza activa</small>
                    <strong>#<?= (int)BALMANZ_BALANZA_NUMERO ?></strong>
                </section>
                <section class="card stat">
                    <small>Modelo activo</small>
                    <strong><?= htmlspecialchars($tipos[$balmanzConfig['balanza_tipo']]['label'] ?? $balmanzConfig['balanza_tipo'], ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Protocolo resuelto</small>
                    <strong><?= htmlspecialchars(BALMANZ_PROTOCOLO, ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Modo de venta activo</small>
                    <strong><?= htmlspecialchars(strtoupper(BALMANZ_MODO_VENTA_PREDETERMINADO), ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Modo interfaz caja</small>
                    <strong><?= htmlspecialchars(strtoupper(BALMANZ_MODO_INTERFAZ), ENT_QUOTES, 'UTF-8') ?></strong>
                </section>
                <section class="card stat">
                    <small>Peso manual por defecto</small>
                    <strong><?= ((int)BALMANZ_PESO_MANUAL_DEFAULT) === 1 ? 'ON' : 'OFF' ?></strong>
                </section>
                <section class="card stat">
                    <small>Display 8 chars</small>
                    <strong><?= ((int)BALMANZ_DISPLAY_HABILITADO) === 1 ? 'ON' : 'OFF' ?> · <?= htmlspecialchars((string)BALMANZ_DISPLAY_PUERTO, ENT_QUOTES, 'UTF-8') ?> · <?= (int)BALMANZ_DISPLAY_BAUD ?></strong>
                </section>
                <section class="card stat">
                    <small>Atajos minorista / mayorista</small>
                    <strong><?= (int)count((array)($balmanzConfig['productos_acceso_directo_minorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])) ?> / <?= (int)count((array)($balmanzConfig['productos_acceso_directo_mayorista'] ?? $balmanzConfig['productos_acceso_directo'] ?? [])) ?></strong>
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
                        Hoy esta implementado <strong>Cuora Max</strong>. Los otros tipos ya aparecen en el panel para dejar preparada la configuracion, pero hasta que exista su clase/controlador no van a leer peso.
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

        cargarInfoUpdater();
    </script>
</body>
</html>
<?php
    exit;
}
?>
