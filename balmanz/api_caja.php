<?php
/**
 * API CAJA - Cliente que consulta servidor frigo5demayo
 *
 * Endpoints (proxy hacia servidor):
 * - GET peso              -> Lectura local desde cache del daemon
 * - GET productos         -> Lista desde servidor
 * - GET buscar            -> Busca en servidor
 * - GET obtener_carrito   -> Obtiene carrito compartido del servidor
 * - POST agregar_carrito  -> Agrega al carrito compartido del servidor
 * - POST finalizar_venta  -> Finaliza venta en servidor
 */

// Prevenir que warnings/notices de PHP corrompan la respuesta JSON
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'config_servidor.php';
if (file_exists(__DIR__ . '/../config_db_runtime.php')) {
    require_once __DIR__ . '/../config_db_runtime.php';
}

$action = trim((string)($_GET['action'] ?? 'status'));
if ($action === 'peso') {
    session_start(['read_and_close' => true]);
} else {
    session_start();
}

const BALMANZ_MODO_VENTA_SESSION_KEY = 'balmanz_modo_venta';
const BALMANZ_CLIENTE_VENTA_SESSION_KEY = 'balmanz_cliente_venta';
const BALMANZ_CODIGO_MODO_MAYORISTA = '9091';
const BALMANZ_CODIGO_MODO_MINORISTA = '9090';

function normalizarModoVenta($modo): string
{
    return strtolower(trim((string)$modo)) === 'mayorista' ? 'mayorista' : 'minorista';
}

function obtenerModoVentaConfigurado(): string
{
    $modo = defined('BALMANZ_MODO_VENTA_PREDETERMINADO') ? BALMANZ_MODO_VENTA_PREDETERMINADO : 'minorista';
    return normalizarModoVenta($modo);
}

function resolverModoDesdeCodigo($codigo): ?string
{
    $codigo = trim((string)$codigo);
    if ($codigo === BALMANZ_CODIGO_MODO_MAYORISTA) {
        return 'mayorista';
    }
    if ($codigo === BALMANZ_CODIGO_MODO_MINORISTA) {
        return 'minorista';
    }
    return null;
}

function obtenerModoVentaActual(): string
{
    if (isset($_SESSION[BALMANZ_MODO_VENTA_SESSION_KEY])) {
        return normalizarModoVenta($_SESSION[BALMANZ_MODO_VENTA_SESSION_KEY]);
    }

    $modo = obtenerModoVentaConfigurado();
    $_SESSION[BALMANZ_MODO_VENTA_SESSION_KEY] = $modo;
    return $modo;
}

function guardarModoVenta(string $modo): string
{
    $normalizado = normalizarModoVenta($modo);
    $_SESSION[BALMANZ_MODO_VENTA_SESSION_KEY] = $normalizado;
    return $normalizado;
}

function obtenerClienteVentaActual(): array
{
    $cliente = $_SESSION[BALMANZ_CLIENTE_VENTA_SESSION_KEY] ?? [];
    if (!is_array($cliente)) {
        $cliente = [];
    }

    return [
        'id_cliente' => (int)($cliente['id_cliente'] ?? 0),
        'nombre' => trim((string)($cliente['nombre'] ?? '')),
        'direccion' => trim((string)($cliente['direccion'] ?? '')),
        'telefono' => trim((string)($cliente['telefono'] ?? '')),
        'cta_cte' => (int)($cliente['cta_cte'] ?? 0),
    ];
}

function guardarClienteVenta(array $cliente): array
{
    $normalizado = [
        'id_cliente' => (int)($cliente['id_cliente'] ?? 0),
        'nombre' => trim((string)($cliente['nombre'] ?? '')),
        'direccion' => trim((string)($cliente['direccion'] ?? '')),
        'telefono' => trim((string)($cliente['telefono'] ?? '')),
        'cta_cte' => (int)($cliente['cta_cte'] ?? 0),
    ];

    $_SESSION[BALMANZ_CLIENTE_VENTA_SESSION_KEY] = $normalizado;
    return $normalizado;
}

function limpiarClienteVenta(): void
{
    unset($_SESSION[BALMANZ_CLIENTE_VENTA_SESSION_KEY]);
}

function obtenerCodigosAccesoDirectoProductos(string $modo = 'minorista'): array
{
    if (function_exists('balmanzProductosAccesoDirecto')) {
        return balmanzProductosAccesoDirecto($modo);
    }
    return [];
}

function normalizarCodigoVendedorSimple(string $codigo): string
{
    $limpio = trim($codigo);
    if ($limpio === '') {
        return '';
    }
    // Si es numérico, quitar ceros a la izquierda
    if (ctype_digit($limpio)) {
        return (string)(int)$limpio;
    }
    return $limpio;
}

$action = $_GET['action'] ?? 'status';
$response = [
    'success' => false,
    'action' => $action,
    'data' => [],
    'error' => null,
];

function obtenerPesoCacheLocal(string $cacheFile, int $ttlMs): ?array
{
    $wrapper = obtenerPesoCacheLocalWrapper($cacheFile);
    if ($wrapper === null) {
        return null;
    }

    $nowMs = (int)round(microtime(true) * 1000);
    if (($nowMs - (int)$wrapper['timestamp_ms']) > $ttlMs) {
        return null;
    }

    return $wrapper['payload'];
}

function balmanzJsonDecodeSeguro(string $raw): ?array
{
    if ($raw === '') {
        return null;
    }

    // Algunos writers de PowerShell generan UTF-8 con BOM.
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
        $raw = substr($raw, 3);
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function obtenerPesoCacheLocalWrapper(string $cacheFile): ?array
{
    if (!is_file($cacheFile)) {
        return null;
    }

    $raw = @file_get_contents($cacheFile);
    if ($raw === false || $raw === '') {
        return null;
    }

    $decoded = balmanzJsonDecodeSeguro($raw);
    if (!is_array($decoded) || !isset($decoded['timestamp_ms'], $decoded['payload']) || !is_array($decoded['payload'])) {
        return null;
    }

    return [
        'timestamp_ms' => (int)$decoded['timestamp_ms'],
        'payload' => $decoded['payload'],
    ];
}

function guardarPesoCacheLocal(string $cacheFile, array $payload): void
{
    $wrapper = [
        'timestamp_ms' => (int)round(microtime(true) * 1000),
        'payload' => $payload,
    ];

    @file_put_contents($cacheFile, json_encode($wrapper, JSON_UNESCAPED_UNICODE));
}

function obtenerPesoCacheDesdePyInstallerTmp(int $balanzaNumero, int $maxAgeMs = 5000): ?array
{
    $localAppData = getenv('LOCALAPPDATA');
    if (!$localAppData) {
        return null;
    }

    $pattern = rtrim($localAppData, '\\/') . DIRECTORY_SEPARATOR . 'Temp' . DIRECTORY_SEPARATOR . '_MEI*' . DIRECTORY_SEPARATOR . 'tmp_peso_cache_b' . $balanzaNumero . '.json';
    $candidates = glob($pattern);
    if (!is_array($candidates) || empty($candidates)) {
        return null;
    }

    usort($candidates, static function (string $a, string $b): int {
        return (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0);
    });

    $nowMs = (int)round(microtime(true) * 1000);
    foreach ($candidates as $file) {
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            continue;
        }

        $decoded = balmanzJsonDecodeSeguro($raw);
        if (!is_array($decoded) || !isset($decoded['timestamp_ms'], $decoded['payload']) || !is_array($decoded['payload'])) {
            continue;
        }

        $ageMs = $nowMs - (int)$decoded['timestamp_ms'];
        if ($ageMs > $maxAgeMs) {
            continue;
        }

        return $decoded['payload'];
    }

    return null;
}

function rutaEstadoDisplayLocal(): string
{
    return __DIR__ . '/tmp_display_estado_b' . (int)BALMANZ_BALANZA_NUMERO . '.json';
}

function guardarEstadoDisplayLocal(array $payload): void
{
    $wrapper = [
        'timestamp_ms' => (int)round(microtime(true) * 1000),
        'payload' => $payload,
    ];
    @file_put_contents(rutaEstadoDisplayLocal(), json_encode($wrapper, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function obtenerEstadoDisplayLocal(): ?array
{
    $file = rutaEstadoDisplayLocal();
    if (!is_file($file)) {
        return null;
    }

    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || !isset($decoded['payload']) || !is_array($decoded['payload'])) {
        return null;
    }

    return [
        'timestamp_ms' => (int)($decoded['timestamp_ms'] ?? 0),
        'payload' => $decoded['payload'],
    ];
}

function rutaWorkerBalanzaStatusLocal(): string
{
    return __DIR__ . '/tmp_balanza_worker_status_b' . (int)BALMANZ_BALANZA_NUMERO . '.json';
}

function obtenerWorkerBalanzaStatusLocal(): ?array
{
    $file = rutaWorkerBalanzaStatusLocal();
    if (!is_file($file)) {
        return null;
    }

    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }

    return $decoded;
}

function cerrarSesionSiActiva(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

function abrirSesionSiNoActiva(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function balmanzPuertoSerialPermitido(string $puerto): bool
{
    return preg_match('/^COM\d{1,3}$/i', $puerto) === 1;
}

function balmanzDataBitsPermitido(int $dataBits): bool
{
    return in_array($dataBits, [7, 8], true);
}

function balmanzStopBitsPermitido(string $stopBits): bool
{
    return in_array($stopBits, ['1', '1.5', '2'], true);
}

function balmanzParityNormalizada(string $parity): ?string
{
    $p = strtolower(trim($parity));
    if ($p === '') {
        return 'none';
    }
    $map = [
        'none' => 'none',
        'n' => 'none',
        'even' => 'even',
        'e' => 'even',
        'odd' => 'odd',
        'o' => 'odd',
        'mark' => 'mark',
        'space' => 'space',
    ];
    return $map[$p] ?? null;
}

function balmanzParityToPsEnum(string $parity): string
{
    $map = [
        'none' => 'None',
        'even' => 'Even',
        'odd' => 'Odd',
        'mark' => 'Mark',
        'space' => 'Space',
    ];
    return $map[$parity] ?? 'None';
}

function balmanzResolverImpresoraTicket(): string
{
    $printerNombre = defined('BALMANZ_PRINTER_TICKET') ? trim((string)BALMANZ_PRINTER_TICKET) : '';
    if ($printerNombre !== '') {
        return $printerNombre;
    }

    $ps = <<<'PS'
$p = Get-CimInstance Win32_Printer -ErrorAction SilentlyContinue | Where-Object { $_.Default -eq $true } | Select-Object -First 1 -ExpandProperty Name
if ($p) { Write-Output $p }
PS;

    $tmpPs = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'balmanz_default_printer_' . uniqid() . '.ps1';
    @file_put_contents($tmpPs, $ps);
    $cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($tmpPs) . ' 2>NUL';
    $out = @shell_exec($cmd);
    @unlink($tmpPs);

    return trim((string)$out);
}

function balmanzPrinterTicketAnchoMm(): int
{
    $ancho = defined('BALMANZ_PRINTER_TICKET_ANCHO') ? (int)BALMANZ_PRINTER_TICKET_ANCHO : 80;
    return in_array($ancho, [58, 80], true) ? $ancho : 80;
}

function balmanzPrinterTicketMargenEspacios(): int
{
    if (defined('BALMANZ_PRINTER_TICKET_MARGEN')) {
        return max(0, min(20, (int)BALMANZ_PRINTER_TICKET_MARGEN));
    }
    return 0;
}

/**
 * @return array{ancho_mm:int,chars:int,ancho_util:int,pad:string,margin:string,nombre_max:int,campo_max:int,barcode_w:string,barcode_h:string}
 */
function balmanzPrinterTicketLayout(): array
{
    $anchoMm = balmanzPrinterTicketAnchoMm();
    $es58 = ($anchoMm === 58);
    $chars = $es58 ? 32 : 48;
    $margen = balmanzPrinterTicketMargenEspacios();
    if ($margen > ($chars - 10)) {
        $margen = 0;
    }
    $pad = str_repeat(' ', $margen);
    $anchoUtil = max(10, $chars - $margen);

    if ($es58) {
        return [
            'ancho_mm' => 58,
            'chars' => 32,
            'ancho_util' => $anchoUtil,
            'pad' => $pad,
            'margin' => "\x00\x00",
            'nombre_max' => max(8, $anchoUtil - 10),
            'campo_max' => max(8, $anchoUtil - 8),
            'barcode_w' => "\x01",
            'barcode_h' => "\x40",
        ];
    }

    return [
        'ancho_mm' => 80,
        'chars' => 48,
        'ancho_util' => $anchoUtil,
        'pad' => $pad,
        'margin' => "\x00\x00",
        'nombre_max' => max(14, $anchoUtil - 14),
        'campo_max' => max(14, $anchoUtil - 10),
        'barcode_w' => "\x02",
        'barcode_h' => "\x50",
    ];
}

function balmanzCentrarTextoEnBloque(string $texto, int $anchoUtil, string $pad): string
{
    $len = strlen($texto);
    if ($len >= $anchoUtil) {
        return $pad . substr($texto, 0, $anchoUtil) . "\n";
    }
    $espaciosIzq = (int)floor(($anchoUtil - $len) / 2);
    return $pad . str_repeat(' ', $espaciosIzq) . $texto . "\n";
}

/**
 * Layout del ticket de pedido preparado (cocina → caja).
 * Reutiliza el ancho configurado (58/80 mm) sin sangría extra que desborda el papel.
 *
 * @return array{ancho_mm:int,chars:int,pad:string,margin:string,nombre_max:int,campo_max:int,barcode_w:string,barcode_h:string}
 */
function balmanzPrinterTicketLayoutPreparacion(): array
{
    // Ticket de cocina: impresora de preparación suele ser 58 mm fija.
    return [
        'ancho_mm' => 58,
        'chars' => 32,
        'pad' => '',
        'margin' => "\x00\x00",
        'nombre_max' => 32,
        'campo_max' => 22,
        'barcode_w' => "\x01",
        'barcode_h' => "\x40",
    ];
}

function balmanzTicketTextoAncho(string $texto, int $max): string
{
    if ($max < 1) {
        return '';
    }
    if (strlen($texto) <= $max) {
        return $texto;
    }
    return substr($texto, 0, $max);
}

function balmanzTicketLinea(string $pad, int $chars, string $linea): string
{
    $max = max(1, $chars - strlen($pad));
    return $pad . balmanzTicketTextoAncho($linea, $max) . "\n";
}

function balmanzTicketSeparador(string $pad, int $chars): string
{
    $max = max(1, $chars - strlen($pad));
    return $pad . str_repeat('-', $max) . "\n";
}

function balmanzTicketItemPreparacion(string $pad, int $chars, int $nombreMax, array $item): string
{
    $nombre = trim((string)($item['nombre'] ?? ''));
    $cantidad = (float)($item['cantidad'] ?? 0);
    $unidad = balmanzPedidoPrepUnidadTicket($item);
    $subtotal = (float)($item['subtotal'] ?? 0);
    $precioUnitario = (float)($item['precio_unitario'] ?? $item['precio'] ?? 0);
    if ($precioUnitario <= 0 && $cantidad > 0 && $subtotal > 0) {
        $precioUnitario = $subtotal / $cantidad;
    }

    $max = max(1, $chars - strlen($pad));
    $out = '';

    if ($chars <= 32) {
        $nombreResto = $nombre !== '' ? $nombre : 'ITEM';
        $nombreMax = max(8, min($nombreMax, $max));
        while ($nombreResto !== '') {
            $out .= balmanzTicketLinea($pad, $chars, substr($nombreResto, 0, $nombreMax));
            $nombreResto = substr($nombreResto, $nombreMax);
        }

        $cantidadTxt = $unidad === 'KG'
            ? number_format($cantidad, 3, ',', '.') . ' kg'
            : ((string)((int)round($cantidad)) . ' u.');
        $out .= balmanzTicketLinea($pad, $chars, $cantidadTxt);

        if ($precioUnitario > 0) {
            $sufijoPrecio = $unidad === 'KG' ? 'kg' : 'u.';
            $out .= balmanzTicketLinea($pad, $chars, '$' . number_format($precioUnitario, 2, ',', '.') . '/' . $sufijoPrecio);
        }

        if ($subtotal > 0) {
            $subtotalTxt = '$' . number_format($subtotal, 2, ',', '.');
            $espacios = max(1, $max - strlen($subtotalTxt));
            $out .= $pad . str_repeat(' ', $espacios) . $subtotalTxt . "\n";
        }

        return $out . $pad . "\n";
    }

    $cantidadTxt = $unidad === 'KG'
        ? number_format($cantidad, 3, ',', '.') . ' KG'
        : ((string)((int)round($cantidad)) . ' UN');
    $subtotalTxt = $subtotal > 0 ? ('$' . number_format($subtotal, 2, ',', '.')) : '';
    $nombreCorto = $nombre !== '' ? substr($nombre, 0, $nombreMax) : 'ITEM';
    $izquierda = trim($nombreCorto . ' ' . $cantidadTxt);

    if ($subtotalTxt !== '') {
        $maxIzquierda = $max - 1 - strlen($subtotalTxt);
        if ($maxIzquierda < 1) {
            $maxIzquierda = 1;
        }
        $izquierda = substr($izquierda, 0, $maxIzquierda);
        $espacios = $max - strlen($izquierda) - strlen($subtotalTxt);
        if ($espacios < 1) {
            $espacios = 1;
        }
        $lineaItem = $izquierda . str_repeat(' ', $espacios) . $subtotalTxt;
    } else {
        $lineaItem = substr($izquierda, 0, $max);
    }

    $out .= balmanzTicketLinea($pad, $chars, $lineaItem);
    if ($precioUnitario > 0) {
        $sufijoPrecio = $unidad === 'KG' ? 'KG' : 'UN';
        $out .= balmanzTicketLinea($pad, $chars, '$' . number_format($precioUnitario, 2, ',', '.') . ' x ' . $sufijoPrecio);
    }

    return $out . $pad . "\n";
}

function balmanzResolverUnidadDeProducto(array $item): string
{
    $idUnidad = (int)($item['idUnidad'] ?? $item['id_unidad'] ?? 0);
    if ($idUnidad === 1) return 'UN';
    if ($idUnidad === 2) return 'KG';

    $unidadRaw = strtoupper(trim((string)($item['unidad'] ?? $item['unidad_simbolo'] ?? $item['simbolo'] ?? '')));
    if (in_array($unidadRaw, ['UN', 'U', 'UND', 'UNIDAD', 'UNIDADES', 'U.'], true)) return 'UN';
    if (in_array($unidadRaw, ['KG', 'KGS', 'KILO', 'KILOS'], true)) return 'KG';

    static $cacheUnidades = [];
    $idProd = (int)($item['idProducto'] ?? $item['id_producto'] ?? 0);
    $codigoProd = trim((string)($item['codigo'] ?? $item['codigo_producto'] ?? ''));
    $cacheKey = $idProd . '_' . $codigoProd;
    if (isset($cacheUnidades[$cacheKey])) {
        return $cacheUnidades[$cacheKey];
    }

    if (function_exists('frigoDbRuntimeMysqli')) {
        $conn = frigoDbRuntimeMysqli();
        if ($conn) {
            $where = [];
            if ($idProd > 0) $where[] = "p.idProducto = $idProd";
            if ($codigoProd !== '') {
                $codEsc = $conn->real_escape_string($codigoProd);
                $codNum = (int)ltrim($codigoProd, '0');
                $where[] = "p.cb = '$codEsc'";
                if ($codNum > 0) $where[] = "p.codProd = $codNum";
            }
            if (!empty($where)) {
                $sql = "SELECT p.idUnidad, UPPER(COALESCE(u.simbolo, '')) AS unidad 
                        FROM productos p 
                        LEFT JOIN unidades u ON u.idUnidad = p.idUnidad 
                        WHERE (" . implode(' OR ', $where) . ") 
                        LIMIT 1";
                $res = $conn->query($sql);
                if ($res && $res->num_rows > 0) {
                    $row = $res->fetch_assoc();
                    $idU = (int)($row['idUnidad'] ?? 0);
                    $sym = strtoupper(trim((string)($row['unidad'] ?? '')));
                    if ($idU === 1 || $sym === 'UN' || $sym === 'U') {
                        $cacheUnidades[$cacheKey] = 'UN';
                        return 'UN';
                    }
                    if ($idU === 2 || $sym === 'KG') {
                        $cacheUnidades[$cacheKey] = 'KG';
                        return 'KG';
                    }
                }
            }
        }
    }

    $cacheUnidades[$cacheKey] = 'KG';
    return 'KG';
}

function balmanzPedidoPrepUnidadTicket(array $item): string
{
    return balmanzResolverUnidadDeProducto($item);
}

function balmanzImprimirRawWindows(string $printerName, string $rawData, ?string &$error = null): bool
{
    $printerName = trim($printerName);
    if ($printerName === '') {
        $error = 'No se pudo resolver impresora predeterminada local';
        return false;
    }

    $tmpDir = rtrim(sys_get_temp_dir(), '/\\');
    $uid = uniqid('balmanz_raw_', true);
    $dataFile = $tmpDir . DIRECTORY_SEPARATOR . $uid . '.bin';
    $psFile = $tmpDir . DIRECTORY_SEPARATOR . $uid . '.ps1';

    if (@file_put_contents($dataFile, $rawData) === false) {
        $error = 'No se pudo escribir archivo temporal de impresion';
        return false;
    }

    $printerLiteral = str_replace("'", "''", $printerName);
    $dataLiteral = str_replace("'", "''", $dataFile);
    $ps = <<<'PS'
Add-Type -TypeDefinition @"
using System;
using System.Runtime.InteropServices;
public static class RawPrinterHelper {
    [StructLayout(LayoutKind.Sequential, CharSet=CharSet.Unicode)]
    public class DOCINFOA {
        [MarshalAs(UnmanagedType.LPWStr)] public string pDocName;
        [MarshalAs(UnmanagedType.LPWStr)] public string pOutputFile;
        [MarshalAs(UnmanagedType.LPWStr)] public string pDataType;
    }
    [DllImport("winspool.Drv", EntryPoint="OpenPrinterW", SetLastError=true, CharSet=CharSet.Unicode)]
    public static extern bool OpenPrinter(string szPrinter, out IntPtr hPrinter, IntPtr pd);
    [DllImport("winspool.Drv", SetLastError=true)]
    public static extern bool ClosePrinter(IntPtr hPrinter);
    [DllImport("winspool.Drv", SetLastError=true, CharSet=CharSet.Unicode)]
    public static extern bool StartDocPrinter(IntPtr hPrinter, Int32 Level, [In] DOCINFOA di);
    [DllImport("winspool.Drv", SetLastError=true)]
    public static extern bool EndDocPrinter(IntPtr hPrinter);
    [DllImport("winspool.Drv", SetLastError=true)]
    public static extern bool StartPagePrinter(IntPtr hPrinter);
    [DllImport("winspool.Drv", SetLastError=true)]
    public static extern bool EndPagePrinter(IntPtr hPrinter);
    [DllImport("winspool.Drv", SetLastError=true)]
    public static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, Int32 dwCount, out Int32 dwWritten);
}
"@

$printer = '__PRINTER__'
$file = '__DATAFILE__'
$bytes = [System.IO.File]::ReadAllBytes($file)
$h = [IntPtr]::Zero
$written = 0

if (-not [RawPrinterHelper]::OpenPrinter($printer, [ref]$h, [IntPtr]::Zero)) {
    throw 'OPEN_PRINTER_FAILED:' + [Runtime.InteropServices.Marshal]::GetLastWin32Error()
}

try {
    $doc = New-Object RawPrinterHelper+DOCINFOA
    $doc.pDocName = 'Balmanz Ticket'
    $doc.pDataType = 'RAW'

    if (-not [RawPrinterHelper]::StartDocPrinter($h, 1, $doc)) {
        throw 'START_DOC_FAILED:' + [Runtime.InteropServices.Marshal]::GetLastWin32Error()
    }
    try {
        if (-not [RawPrinterHelper]::StartPagePrinter($h)) {
            throw 'START_PAGE_FAILED:' + [Runtime.InteropServices.Marshal]::GetLastWin32Error()
        }
        $ptr = [Runtime.InteropServices.Marshal]::AllocCoTaskMem($bytes.Length)
        try {
            [Runtime.InteropServices.Marshal]::Copy($bytes, 0, $ptr, $bytes.Length)
            if (-not [RawPrinterHelper]::WritePrinter($h, $ptr, $bytes.Length, [ref]$written)) {
                throw 'WRITE_FAILED:' + [Runtime.InteropServices.Marshal]::GetLastWin32Error()
            }
        } finally {
            if ($ptr -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::FreeCoTaskMem($ptr) }
        }
        [void][RawPrinterHelper]::EndPagePrinter($h)
    } finally {
        [void][RawPrinterHelper]::EndDocPrinter($h)
    }
} finally {
    [void][RawPrinterHelper]::ClosePrinter($h)
}

Write-Output ('OK:' + $written)
PS;
    $ps = str_replace(['__PRINTER__', '__DATAFILE__'], [$printerLiteral, $dataLiteral], $ps);

    if (@file_put_contents($psFile, $ps) === false) {
        @unlink($dataFile);
        $error = 'No se pudo escribir script temporal de impresion';
        return false;
    }

    $cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1';
    $out = @shell_exec($cmd);
    @unlink($psFile);
    @unlink($dataFile);

    $out = trim((string)$out);
    if (strpos($out, 'OK:') === 0) {
        return true;
    }

    $error = $out !== '' ? $out : 'Error desconocido al enviar RAW a la impresora';
    return false;
}

function balmanzStopBitsToPsEnum(string $stopBits): string
{
    $map = [
        '1' => 'One',
        '1.5' => 'OnePointFive',
        '2' => 'Two',
    ];
    return $map[$stopBits] ?? 'One';
}

function balmanzHandshakeNormalizado(string $handshake): ?string
{
    $h = strtolower(trim($handshake));
    if ($h === '') {
        return 'none';
    }
    $map = [
        'none' => 'none',
        'n' => 'none',
        'xonxoff' => 'xonxoff',
        'xon/xoff' => 'xonxoff',
        'software' => 'xonxoff',
        'hardware' => 'requesttosend',
        'rtscts' => 'requesttosend',
        'rts/cts' => 'requesttosend',
        'requesttosend' => 'requesttosend',
        'requesttosendxonxoff' => 'requesttosendxonxoff',
    ];
    return $map[$h] ?? null;
}

function balmanzHandshakeToPsEnum(string $handshake): string
{
    $map = [
        'none' => 'None',
        'xonxoff' => 'XOnXOff',
        'requesttosend' => 'RequestToSend',
        'requesttosendxonxoff' => 'RequestToSendXOnXOff',
    ];
    return $map[$handshake] ?? 'None';
}

function balmanzHexABytes(string $hex): array
{
    $hex = trim($hex);
    if ($hex === '') {
        return [];
    }

    $tokens = preg_split('/[^A-Fa-f0-9]+/', $hex);
    $tokens = array_values(array_filter($tokens, static function ($token) {
        return $token !== '';
    }));

    $bytes = [];
    foreach ($tokens as $token) {
        $token = strtoupper(trim($token));
        if ($token === '') {
            continue;
        }
        if (strlen($token) > 2) {
            throw new InvalidArgumentException('Formato hex invalido. Usa bytes de 1 o 2 digitos: AA BB 0F');
        }
        $valor = hexdec($token);
        if ($valor < 0 || $valor > 255) {
            throw new InvalidArgumentException('Byte fuera de rango: ' . $token);
        }
        $bytes[] = $valor;
    }

    return $bytes;
}

function balmanzBytesAAscii(array $bytes): string
{
    $resultado = '';
    foreach ($bytes as $byte) {
        $resultado .= ($byte >= 32 && $byte <= 126) ? chr($byte) : '.';
    }
    return $resultado;
}

function balmanzDebugPuertoSerial(
    string $puerto,
    int $baudrate,
    int $timeoutMs,
    int $dataBits,
    string $stopBits,
    string $parity,
    string $handshake,
    bool $dtrEnable,
    bool $rtsEnable,
    int $interByteDelayMs,
    int $preSendDelayMs,
    int $repeatCount,
    int $repeatDelayMs,
    array $sendBytes
): array
{
    $tmpDir = rtrim(sys_get_temp_dir(), '\\/');
    @mkdir($tmpDir, 0777, true);

    $uid = getmypid() . '_' . uniqid('', true);
    $psFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_debug_' . $uid . '.ps1';
    $rxFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_debug_rx_' . $uid . '.hex';
    $rxPathQ = "'" . str_replace("'", "''", $rxFile) . "'";

    $hexList = implode(',', array_map(static fn($b) => (string)((int)$b), $sendBytes));
    $txHex = implode(' ', array_map(static fn($b) => sprintf('%02X', $b), $sendBytes));
    $safePuerto = str_replace('"', '`"', $puerto);
    $psStopBits = balmanzStopBitsToPsEnum($stopBits);
    $psParity = balmanzParityToPsEnum($parity);
    $psHandshake = balmanzHandshakeToPsEnum($handshake);
    $psDtrEnable = $dtrEnable ? '$true' : '$false';
    $psRtsEnable = $rtsEnable ? '$true' : '$false';

    $ps = <<<PS
\$port = New-Object System.IO.Ports.SerialPort "$safePuerto", $baudrate
\$port.DataBits = $dataBits
\$port.StopBits = [System.IO.Ports.StopBits]::$psStopBits
\$port.Parity = [System.IO.Ports.Parity]::$psParity
\$port.Handshake = [System.IO.Ports.Handshake]::$psHandshake
\$port.DtrEnable = $psDtrEnable
\$port.RtsEnable = $psRtsEnable
\$port.ReadTimeout = $timeoutMs
\$port.WriteTimeout = $timeoutMs
\$port.Open()
\$port.DiscardInBuffer()
\$port.DiscardOutBuffer()

if ($preSendDelayMs -gt 0) {
    Start-Sleep -Milliseconds $preSendDelayMs
}

\$tx = @($hexList)
if (\$tx.Count -gt 0) {
    for (\$r = 0; \$r -lt $repeatCount; \$r++) {
        if ($interByteDelayMs -gt 0) {
            foreach (\$b in \$tx) {
                \$port.Write([byte[]](\$b), 0, 1)
                Start-Sleep -Milliseconds $interByteDelayMs
            }
        } else {
            \$port.Write(\$tx, 0, \$tx.Length)
        }

        if (\$r -lt ($repeatCount - 1) -and $repeatDelayMs -gt 0) {
            Start-Sleep -Milliseconds $repeatDelayMs
        }
    }
}

Start-Sleep -Milliseconds 120

\$rx = @()
\$deadline = (Get-Date).AddMilliseconds($timeoutMs)
do {
  while (\$port.BytesToRead -gt 0) { \$rx += \$port.ReadByte() }
  if (\$rx.Count -gt 0) { Start-Sleep -Milliseconds 20 }
} while ((Get-Date) -lt \$deadline)

\$port.Close()

\$fw = [System.IO.StreamWriter]::new($rxPathQ, \$false, [System.Text.Encoding]::ASCII)
if (\$rx.Count -eq 0) {
  \$fw.WriteLine('EMPTY')
} else {
  foreach (\$b in \$rx) { \$fw.WriteLine([String]::Format('{0:X2}', \$b)) }
}
\$fw.Close()
PS;

    file_put_contents($psFile, $ps);
    $execOutput = shell_exec('powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1');
    @unlink($psFile);

    $output = trim((string)(@file_get_contents($rxFile) ?? ''));
    @unlink($rxFile);

    if ($output === '' || $output === 'EMPTY') {
        return [
            'puerto' => $puerto,
            'baudrate' => $baudrate,
            'timeout_ms' => $timeoutMs,
            'data_bits' => $dataBits,
            'stop_bits' => $stopBits,
            'parity' => $parity,
            'handshake' => $handshake,
            'dtr_enable' => $dtrEnable,
            'rts_enable' => $rtsEnable,
            'inter_byte_delay_ms' => $interByteDelayMs,
            'pre_send_delay_ms' => $preSendDelayMs,
            'repeat_count' => $repeatCount,
            'repeat_delay_ms' => $repeatDelayMs,
            'send_hex' => $txHex,
            'send_count' => count($sendBytes),
            'bytes_recibidos' => 0,
            'hex' => '',
            'ascii' => '',
            'raw_lines' => [],
            'detalle' => trim((string)$execOutput),
        ];
    }

    $hexValues = array_values(array_filter(
        preg_split('/\s+/', $output),
        static fn($h) => strlen($h) === 2 && ctype_xdigit($h)
    ));

    $bytes = array_map('hexdec', $hexValues);

    return [
        'puerto' => $puerto,
        'baudrate' => $baudrate,
        'timeout_ms' => $timeoutMs,
        'data_bits' => $dataBits,
        'stop_bits' => $stopBits,
        'parity' => $parity,
        'handshake' => $handshake,
        'dtr_enable' => $dtrEnable,
        'rts_enable' => $rtsEnable,
        'inter_byte_delay_ms' => $interByteDelayMs,
        'pre_send_delay_ms' => $preSendDelayMs,
        'repeat_count' => $repeatCount,
        'repeat_delay_ms' => $repeatDelayMs,
        'send_hex' => $txHex,
        'send_count' => count($sendBytes),
        'bytes_recibidos' => count($bytes),
        'hex' => implode(' ', $hexValues),
        'ascii' => balmanzBytesAAscii($bytes),
        'raw_lines' => $hexValues,
    ];
}

$accionesConEscrituraSesion = [
    'set_cliente_venta',
    'clear_cliente_venta',
    'set_modo_venta',
    'set_modo_desde_vendedor',
];

if (!in_array($action, $accionesConEscrituraSesion, true)) {
    cerrarSesionSiActiva();
}

try {
    switch ($action) {
        // ============== CONFIGURACIÓN SERVIDOR / LOCAL ==============
        case 'obtener_config':
            $response['success'] = true;
            $response['data'] = balmanzCargarConfig();
            break;

        case 'guardar_config':
            $inputConfig = $_POST;
            if (empty($inputConfig)) {
                $rawInput = file_get_contents('php://input');
                if (!empty($rawInput)) {
                    $jsonDecoded = json_decode($rawInput, true);
                    if (is_array($jsonDecoded)) {
                        $inputConfig = $jsonDecoded;
                    }
                }
            }
            if (empty($inputConfig)) {
                $response['success'] = false;
                $response['error'] = 'No se enviaron datos de configuración.';
                break;
            }
            try {
                $savedConfig = balmanzGuardarConfig($inputConfig);
                $response['success'] = true;
                $response['data'] = $savedConfig;
                $response['message'] = 'Configuración guardada correctamente.';
            } catch (Throwable $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
            }
            break;

        // ============== PESO (LOCAL) ==============
        case 'peso':
            // Peso no usa sesión — liberar lock inmediatamente
            session_write_close();

            $balanzaSolicitada = isset($_GET['balanza']) ? (int)$_GET['balanza'] : (int)BALMANZ_BALANZA_NUMERO;
            if ($balanzaSolicitada < 1 || $balanzaSolicitada > 99) {
                $balanzaSolicitada = (int)BALMANZ_BALANZA_NUMERO;
            }

            $balanza2Habilitada = ((defined('BALMANZ_BALANZA_2_HABILITADA') && (int)BALMANZ_BALANZA_2_HABILITADA === 1)
                || (defined('BALMANZ_PUERTO_SECUNDARIO') && trim((string)BALMANZ_PUERTO_SECUNDARIO) !== '')) ? 1 : 0;
            if ($balanzaSolicitada === 2 && $balanza2Habilitada !== 1) {
                $fallbackNumero = (int)BALMANZ_BALANZA_NUMERO;
                if ($fallbackNumero === 2) {
                    $fallbackNumero = 1;
                }
                $balanzaSolicitada = $fallbackNumero;
            }

            $cacheFile  = __DIR__ . '/tmp_peso_cache_b' . $balanzaSolicitada . '.json';
            $cacheTtlMs = max(0, (int)BALMANZ_PESO_CACHE_TTL_MS);

            $cacheGraceMs = max(2000, $cacheTtlMs * 10, 5000);

            $cacheWrapper = obtenerPesoCacheLocalWrapper($cacheFile);
            if ($cacheWrapper !== null) {
                $ageMs = (int)round(microtime(true) * 1000) - (int)$cacheWrapper['timestamp_ms'];
                // Evitar parpadeo "estable/error": sostener el último peso válido
                // durante una ventana de gracia aunque haya microcortes de lectura.
                if ($ageMs <= $cacheGraceMs) {
                    $response['success'] = true;
                    $response['data']    = $cacheWrapper['payload'];
                    break;
                }
            }

            // Compatibilidad temporal: si el daemon está corriendo desde un EXE
            // antiguo (PyInstaller onefile), puede estar escribiendo en _MEI*.
            $payloadTmp = obtenerPesoCacheDesdePyInstallerTmp($balanzaSolicitada, $cacheGraceMs);
            if ($payloadTmp !== null) {
                $response['success'] = true;
                $response['data']    = $payloadTmp;
                break;
            }

            // Fallback remoto: útil cuando este host no tiene daemon local,
            // pero existe una caja principal (pos1) con balanza activa.
            $permitirFallbackRemoto = empty($_GET['no_remote_fallback']);
            if ($permitirFallbackRemoto) {
                $remoteUrl = 'http://pos1/balmanz/api_caja.php?action=peso&balanza=' . $balanzaSolicitada . '&no_remote_fallback=1&_=' . rawurlencode((string)microtime(true));
                $ctx = stream_context_create([
                    'http' => [
                        'timeout' => 1.2,
                    ],
                ]);
                $rawRemote = @file_get_contents($remoteUrl, false, $ctx);
                if (is_string($rawRemote) && $rawRemote !== '') {
                    $remoteJson = json_decode($rawRemote, true);
                    if (!empty($remoteJson['success']) && is_array($remoteJson['data'] ?? null)) {
                        $response['success'] = true;
                        $response['data']    = $remoteJson['data'];
                        break;
                    }
                }
            }

            $response['error'] = 'Daemon de balanza no disponible o sin datos recientes';
            break;

        case 'set_display_estado':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            $state = $payload['payload'] ?? $payload;
            if (!is_array($state) || empty($state['type'])) {
                $response['error'] = 'Payload de display inválido';
                http_response_code(400);
                break;
            }

            $tiposPermitidos = ['standby', 'vendedor', 'carrito', 'venta_cerrada', 'cancelada', 'peso'];
            if (!in_array((string)$state['type'], $tiposPermitidos, true)) {
                $response['error'] = 'Tipo de estado display inválido';
                http_response_code(400);
                break;
            }

            $tipoEntrante = (string)$state['type'];
            if ($tipoEntrante === 'standby' || $tipoEntrante === 'vendedor' || $tipoEntrante === 'carrito') {
                $actual = obtenerEstadoDisplayLocal();
                $tipoActual = (string)($actual['payload']['type'] ?? '');
                $tsActual = (int)($actual['timestamp_ms'] ?? 0);
                $ageMs = $tsActual > 0 ? ((int)round(microtime(true) * 1000) - $tsActual) : PHP_INT_MAX;
                if ($tipoActual === 'venta_cerrada' && $ageMs >= 0 && $ageMs < 7500) {
                    $response['success'] = true;
                    $response['data'] = [
                        'guardado' => false,
                        'bloqueado_por_cierre' => true,
                        'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
                    ];
                    break;
                }
            }

            guardarEstadoDisplayLocal($state);
            $response['success'] = true;
            $response['data'] = [
                'guardado' => true,
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
            ];
            break;

        case 'get_display_estado':
            $estado = obtenerEstadoDisplayLocal();
            $response['success'] = true;
            $response['data'] = $estado ?: [
                'timestamp_ms' => 0,
                'payload' => ['type' => 'standby'],
            ];
            break;

        case 'worker_balanza_status':
            $response['error'] = 'Endpoint deshabilitado en produccion';
            http_response_code(410);
            break;

        // ============== PRODUCTOS (DEL SERVIDOR) ==============
        case 'productos':
            $result = consultarServidor('productos');
            $response = $result;
            break;

        case 'configuracion':
            $result = consultarServidor('configuracion');
            if (!empty($result['success']) && is_array($result['data'] ?? null)) {
                $result['data']['modo_venta_predeterminado'] = obtenerModoVentaActual();
                $result['data']['modo_terminal'] = defined('BALMANZ_MODO_VENTA_PREDETERMINADO') ? BALMANZ_MODO_VENTA_PREDETERMINADO : 'minorista';
                $result['data']['es_modo_preparacion'] = function_exists('balmanzEsModoPreparacionPedidos') && balmanzEsModoPreparacionPedidos();
                $result['data']['modo_interfaz'] = defined('BALMANZ_MODO_INTERFAZ') ? BALMANZ_MODO_INTERFAZ : 'teclado';
                $result['data']['peso_manual_default'] = defined('BALMANZ_PESO_MANUAL_DEFAULT') ? (int)BALMANZ_PESO_MANUAL_DEFAULT : 0;
                $result['data']['peso_manual_modo'] = defined('BALMANZ_PESO_MANUAL_MODO') ? (string)BALMANZ_PESO_MANUAL_MODO : 'con_clave';
                $result['data']['productos_acceso_directo'] = obtenerCodigosAccesoDirectoProductos();
                $result['data']['balanza_numero'] = (int)BALMANZ_BALANZA_NUMERO;
            }
            $response = $result;
            break;

        case 'vendedores':
            $result = consultarServidor('vendedores');
            $response = $result;
            break;

        case 'buscar_vendedor':
            $codigo = $_GET['codigo'] ?? '';
            $result = consultarServidor('buscar_vendedor', ['codigo' => $codigo]);
            $response = $result;
            break;

        case 'set_modo_desde_vendedor':
            // Cambia el modo de venta según el tipo asignado al vendedor (sin requerir clave de admin)
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)($payload['codigo_vendedor'] ?? '')));
            if ($codigoVendedor === '') {
                $response['error'] = 'codigo_vendedor requerido';
                http_response_code(400);
                break;
            }
            $vendResult = consultarServidor('buscar_vendedor', ['codigo' => $codigoVendedor]);
            if (empty($vendResult['success']) || empty($vendResult['data'])) {
                $response['error'] = 'Vendedor no encontrado';
                http_response_code(404);
                break;
            }
            $tipoVendedor = (string)($vendResult['data']['tipo'] ?? 'ambos');
            if (!in_array($tipoVendedor, ['mayorista', 'minorista'], true)) {
                // tipo 'ambos': no cambia el modo, solo informa el actual
                $response['success'] = true;
                $response['data'] = ['modo_venta' => obtenerModoVentaActual(), 'cambiado' => false];
                break;
            }
            $modoGuardado = guardarModoVenta($tipoVendedor);
            $response['success'] = true;
            $response['data'] = ['modo_venta' => $modoGuardado, 'cambiado' => true];
            break;

        case 'buscar_cliente':
            $query = $_GET['query'] ?? '';
            $result = consultarServidor('buscar_cliente', ['query' => $query]);
            $response = $result;
            break;

        case 'buscar_productos':
            $query = $_GET['query'] ?? '';
            $limit = (int)($_GET['limit'] ?? 0);
            $clienteVenta = obtenerClienteVentaActual();
            $params = [
                'query' => $query,
                'modo_venta' => obtenerModoVentaActual(),
                'id_cliente' => $clienteVenta['id_cliente'] ?? 0,
            ];
            if ($limit > 0) {
                $params['limit'] = $limit;
            }
            $result = consultarServidor('buscar_productos', $params);
            $response = $result;
            break;

        case 'buscar_productos_config_atajos':
            $query = $_GET['query'] ?? '';
            $limit = (int)($_GET['limit'] ?? 0);
            $modoConfigAtajos = isset($_GET['modo']) ? normalizarModoVenta($_GET['modo']) : 'minorista';
            $params = [
                'query' => $query,
                'modo_venta' => $modoConfigAtajos,
                'id_cliente' => 0,
            ];
            if ($limit > 0) {
                $params['limit'] = $limit;
            }
            $result = consultarServidor('buscar_productos', $params);
            $response = $result;
            break;

        case 'productos_acceso_directo':
            $modoParam = isset($_GET['modo']) ? normalizarModoVenta($_GET['modo']) : null;
            $modoActual = $modoParam ?? obtenerModoVentaActual();
            $codigos = obtenerCodigosAccesoDirectoProductos($modoActual);
            $clienteVenta = obtenerClienteVentaActual();
            $productos = [];

            foreach ($codigos as $codigo) {
                $item = consultarServidor('buscar', [
                    'codigo' => $codigo,
                    'modo_venta' => $modoActual,
                    'id_cliente' => $clienteVenta['id_cliente'] ?? 0,
                ]);

                if (!empty($item['success']) && is_array($item['data'] ?? null)) {
                    $productos[] = $item['data'];
                }
            }

            $response['success'] = true;
            $response['data'] = $productos;
            break;

        case 'obtener_productos_acceso_directo_config':
            $response['success'] = true;
            $response['data'] = [
                'minorista' => obtenerCodigosAccesoDirectoProductos('minorista'),
                'mayorista' => obtenerCodigosAccesoDirectoProductos('mayorista'),
                'modo_actual' => obtenerModoVentaActual(),
            ];
            break;

        case 'guardar_productos_acceso_directo':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            $codigos = $payload['codigos'] ?? ($_POST['codigos'] ?? ($_GET['codigos'] ?? []));
            $modoGuardar = normalizarModoVenta($payload['modo'] ?? ($_POST['modo'] ?? ($_GET['modo'] ?? 'minorista')));
            if (!is_array($codigos)) {
                $codigos = preg_split('/[,;\s]+/', (string)$codigos);
            }
            if (!is_array($codigos)) {
                $response['error'] = 'Formato de codigos invalido';
                http_response_code(400);
                break;
            }

            $configActual = function_exists('balmanzCargarConfig') ? balmanzCargarConfig() : [];
            $keyConfig = $modoGuardar === 'mayorista' ? 'productos_acceso_directo_mayorista' : 'productos_acceso_directo_minorista';
            $configActual[$keyConfig] = $codigos;

            if (!isset($configActual['productos_acceso_directo_minorista'])) {
                $configActual['productos_acceso_directo_minorista'] = obtenerCodigosAccesoDirectoProductos('minorista');
            }
            if (!isset($configActual['productos_acceso_directo_mayorista'])) {
                $configActual['productos_acceso_directo_mayorista'] = obtenerCodigosAccesoDirectoProductos('mayorista');
            }

            if (!function_exists('balmanzGuardarConfig')) {
                $response['error'] = 'No se pudo acceder al guardado de configuracion';
                http_response_code(500);
                break;
            }

            $guardada = balmanzGuardarConfig($configActual);
            $response['success'] = true;
            $response['data'] = [
                'modo' => $modoGuardar,
                'codigos' => $guardada[$keyConfig] ?? [],
                'minorista' => $guardada['productos_acceso_directo_minorista'] ?? ($guardada['productos_acceso_directo'] ?? []),
                'mayorista' => $guardada['productos_acceso_directo_mayorista'] ?? ($guardada['productos_acceso_directo'] ?? []),
            ];
            break;

        case 'buscar_clientes':
            $query = $_GET['query'] ?? '';
            $limit = (int)($_GET['limit'] ?? 0);
            $params = ['query' => $query];
            if ($limit > 0) {
                $params['limit'] = $limit;
            }
            $result = consultarServidor('buscar_clientes', $params);
            $response = $result;
            break;

        case 'get_cliente_venta':
            $response['success'] = true;
            $response['data'] = obtenerClienteVentaActual();
            break;

        case 'set_cliente_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $query = trim((string)($payload['query'] ?? $payload['id_cliente'] ?? ''));
            $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)($payload['codigo_vendedor'] ?? '')));
            if ($query === '') {
                $response['error'] = 'Cliente requerido';
                http_response_code(400);
                break;
            }

            cerrarSesionSiActiva();
            $result = consultarServidor('buscar_cliente', ['query' => $query]);
            if (empty($result['success']) || empty($result['data'])) {
                $response['error'] = $result['error'] ?? 'Cliente no encontrado';
                http_response_code(404);
                break;
            }

            abrirSesionSiNoActiva();
            $response['success'] = true;
            $response['data'] = guardarClienteVenta([
                'id_cliente' => (int)($result['data']['idCliente'] ?? 0),
                'nombre' => (string)($result['data']['nombre'] ?? ''),
                'direccion' => (string)($result['data']['direccion'] ?? ''),
                'telefono' => (string)($result['data']['telefono'] ?? ''),
                'cta_cte' => (int)($result['data']['ctaCte'] ?? 0),
            ]);
            $modoActual = obtenerModoVentaActual();
            cerrarSesionSiActiva();

            if ($codigoVendedor !== '') {
                $recotizacion = consultarServidor('recalcular_carrito_precios', [
                    'codigo_vendedor' => $codigoVendedor,
                    'modo_venta' => $modoActual,
                    'id_cliente' => (int)($response['data']['id_cliente'] ?? 0),
                ], 'POST');

                if (!empty($recotizacion['success']) && is_array($recotizacion['data'] ?? null)) {
                    $response['carrito'] = $recotizacion['data']['carrito'] ?? null;
                    $response['updated_count'] = (int)($recotizacion['data']['updated_count'] ?? 0);
                }
            }
            break;

        case 'clear_cliente_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)($payload['codigo_vendedor'] ?? '')));
            abrirSesionSiNoActiva();
            limpiarClienteVenta();
            $modoActual = obtenerModoVentaActual();
            $response['success'] = true;
            $response['data'] = [
                'id_cliente' => 0,
                'nombre' => '',
                'direccion' => '',
                'telefono' => '',
                'cta_cte' => 0,
            ];
            cerrarSesionSiActiva();

            if ($codigoVendedor !== '') {
                $recotizacion = consultarServidor('recalcular_carrito_precios', [
                    'codigo_vendedor' => $codigoVendedor,
                    'modo_venta' => $modoActual,
                    'id_cliente' => 0,
                ], 'POST');

                if (!empty($recotizacion['success']) && is_array($recotizacion['data'] ?? null)) {
                    $response['carrito'] = $recotizacion['data']['carrito'] ?? null;
                    $response['updated_count'] = (int)($recotizacion['data']['updated_count'] ?? 0);
                }
            }
            break;

        case 'get_modo_venta':
            $response['success'] = true;
            $response['data'] = [
                'modo_venta' => obtenerModoVentaActual(),
            ];
            break;

        case 'set_modo_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $modoActual = obtenerModoVentaActual();
            $modoSolicitado = normalizarModoVenta($payload['modo_venta'] ?? $payload['modo'] ?? resolverModoDesdeCodigo($payload['codigo'] ?? '') ?? '');
            if (!in_array($modoSolicitado, ['minorista', 'mayorista'], true)) {
                $response['error'] = 'Modo de venta inválido';
                http_response_code(400);
                break;
            }

            $requiereClave = ($modoSolicitado === 'mayorista' && $modoActual !== 'mayorista')
                || ($modoSolicitado === 'minorista' && $modoActual === 'mayorista');

            if ($requiereClave) {
                $claveEsperada = defined('BALMANZ_CLAVE_SUPERVISOR_INGRESO') ? (string)BALMANZ_CLAVE_SUPERVISOR_INGRESO : '';
                if ($claveEsperada === '') {
                    $claveEsperada = '1234';
                }
                $claveRecibida = trim((string)($payload['clave_admin'] ?? $payload['clave'] ?? ''));
                if ($claveRecibida !== $claveEsperada) {
                    $response['error'] = $modoSolicitado === 'mayorista'
                        ? 'Clave de administrador inválida para activar modo mayorista'
                        : 'Clave de administrador inválida para desactivar modo mayorista';
                    http_response_code(403);
                    break;
                }
            }

            $modoGuardado = guardarModoVenta($modoSolicitado);
            $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)($payload['codigo_vendedor'] ?? '')));

            $response['success'] = true;
            $response['data'] = [
                'modo_venta' => $modoGuardado,
                'mensaje' => 'Modo de venta actualizado',
            ];

            if ($codigoVendedor !== '') {
                $clienteVentaActual = obtenerClienteVentaActual();
                $recotizacion = consultarServidor('recalcular_carrito_precios', [
                    'codigo_vendedor' => $codigoVendedor,
                    'modo_venta' => $modoGuardado,
                    'id_cliente' => (int)($clienteVentaActual['id_cliente'] ?? 0),
                ], 'POST');

                if (!empty($recotizacion['success']) && is_array($recotizacion['data'] ?? null)) {
                    $response['carrito'] = $recotizacion['data']['carrito'] ?? null;
                    $response['updated_count'] = (int)($recotizacion['data']['updated_count'] ?? 0);
                }
            }
            break;

        // ============== BUSCAR PRODUCTO (DEL SERVIDOR) ==============
        case 'buscar':
            $codigo = $_GET['codigo'] ?? '';
            $idProveedor = (int)($_GET['id_proveedor'] ?? 0);
            $clienteVenta = obtenerClienteVentaActual();
            $idClienteSolicitado = (int)($_GET['id_cliente'] ?? 0);
            $paramsBuscar = [
                'codigo' => $codigo,
                'modo_venta' => obtenerModoVentaActual(),
                'id_cliente' => $idClienteSolicitado > 0 ? $idClienteSolicitado : (int)($clienteVenta['id_cliente'] ?? 0),
                'incluir_cb' => 1,
            ];
            if ($idProveedor > 0) {
                $paramsBuscar['id_proveedor'] = $idProveedor;
            }
            $result = consultarServidor('buscar', $paramsBuscar);
            $response = $result;
            break;

        // ============== OBTENER CARRITO COMPARTIDO (DEL SERVIDOR) ==============
        case 'obtener_carrito':
            $codigoVendedor = $_GET['codigo_vendedor'] ?? '';
            $result = consultarServidor('obtener_carrito', [
                'codigo_vendedor' => $codigoVendedor,
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
            ]);
            $response = $result;
            break;

        // ============== AGREGAR AL CARRITO COMPARTIDO ==============
        case 'agregar_carrito':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigo = $payload['codigo'] ?? '';
            $vendedor = $payload['vendedor'] ?? '';
            $peso = $payload['peso'] ?? 0;
            $clienteVenta = obtenerClienteVentaActual();
            $idClienteSolicitado = (int)($payload['id_cliente'] ?? 0);
            $idClienteAplicado = $idClienteSolicitado > 0 ? $idClienteSolicitado : (int)($clienteVenta['id_cliente'] ?? 0);
            
            if (!$codigo || !$vendedor || $peso <= 0) {
                $response['error'] = 'Datos incompletos';
                http_response_code(400);
                break;
            }
            
            // Agregar al servidor
            $result = consultarServidor('agregar_carrito', [
                'codigo' => $codigo,
                'vendedor' => $vendedor,
                'codigo_vendedor' => $payload['codigo_vendedor'] ?? '',
                'peso' => $peso,
                'lote_garron' => trim((string)($payload['lote_garron'] ?? '')),
                'pc' => PC_ID,
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
                'modo_venta' => obtenerModoVentaActual(),
                'id_cliente' => $idClienteAplicado,
            ], 'POST');
            
            $response = $result;
            break;

        // ============== REMOVER DEL CARRITO ==============
        case 'remover_carrito':
            $index = (int)($_GET['index'] ?? -1);
            $codigoVendedor = $_GET['codigo_vendedor'] ?? '';

            $result = consultarServidor('remover_carrito', ['index' => $index, 'codigo_vendedor' => $codigoVendedor]);
            $response = $result;
            break;

        // ============== IMPRIMIR TICKET (ESC/POS local, impresora USB en esta PC) ==============
        case 'imprimir_ticket':
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $tkCodigo   = preg_replace('/[^A-Z0-9\-]/', '', strtoupper(trim((string)($payload['ticket_codigo'] ?? ''))));
            $tkNumVenta = (int)($payload['numero_venta'] ?? 0);
            $tkTotal    = (float)($payload['total'] ?? 0);
            $tkModo     = strtoupper(trim((string)($payload['modo_venta'] ?? 'MINORISTA')));
            $tkVendedor = substr(trim((string)($payload['vendedor_cierre'] ?? '')), 0, 40);
            $tkFecha    = trim((string)($payload['fecha'] ?? date('d/m/Y H:i')));
            $itemsTicket = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            $printerNombre = balmanzResolverImpresoraTicket();

            if (!$tkCodigo) {
                $response['error'] = 'ticket_codigo requerido';
                http_response_code(400);
                break;
            }
            if ($printerNombre === '') {
                $response['success'] = false;
                $response['error'] = 'No hay impresora configurada ni predeterminada local disponible';
                http_response_code(500);
                break;
            }

            // ── Generar bytes ESC/POS ─────────────────────────────────────────────
            $tkLayout = balmanzPrinterTicketLayout();
            $tkChars = (int)$tkLayout['chars'];
            $anchoUtil = (int)($tkLayout['ancho_util'] ?? $tkChars);
            $pad = (string)$tkLayout['pad'];
            $tkNombreMax = (int)$tkLayout['nombre_max'];
            $tkCampoMax = (int)$tkLayout['campo_max'];
            $tkBarcodeW = (string)$tkLayout['barcode_w'];
            $tkBarcodeH = (string)$tkLayout['barcode_h'];

            $ESC = "\x1B"; $GS = "\x1D";
            $d  = $ESC . '@';                                  // init
            $d .= $GS  . 'L' . "\x00\x00";

            $d .= $ESC . 'a' . "\x00";                        // alineado por bloque
            $d .= $ESC . 'E' . "\x01";                        // bold on
            $d .= $GS  . '!' . "\x01";                        // double height (normal width)
            $d .= balmanzCentrarTextoEnBloque("FRIGO 5 DE MAYO", $anchoUtil, $pad);
            $d .= $GS  . '!' . "\x00";                        // normal size
            $d .= balmanzCentrarTextoEnBloque("TICKET DE COBRO", $anchoUtil, $pad);
            $d .= $ESC . 'E' . "\x00";                        // bold off
            $d .= balmanzCentrarTextoEnBloque("Presentar en caja", $anchoUtil, $pad);
            $d .= $ESC . 'd' . "\x01";                        // feed 1 line

            $d .= $ESC . 'a' . "\x00";                        // left
            $d .= $GS  . '!' . "\x00";
            if ($tkNumVenta > 0) {
                $d .= $pad . "Venta N : " . $tkNumVenta . "\n";
            }
            $d .= $pad . "Modo    : " . $tkModo . "\n";
            if ($tkVendedor !== '') {
                $d .= $pad . "Vendedor: " . substr($tkVendedor, 0, $anchoUtil - 10) . "\n";
            }
            $d .= $pad . "Fecha   : " . $tkFecha . "\n";
            $d .= $ESC . 'd' . "\x01";

            if (!empty($itemsTicket)) {
                $d .= $pad . str_repeat('-', $anchoUtil) . "\n";
                $d .= $pad . "DETALLE\n";
                foreach ($itemsTicket as $idx => $item) {
                    $nombre = trim((string)($item['nombre'] ?? ''));
                    $cantidad = (float)($item['cantidad'] ?? 0);
                    $unidad = balmanzResolverUnidadDeProducto($item);
                    $esUnidad = ($unidad === 'UN');
                    $subtotal = (float)($item['subtotal'] ?? 0);
                    $precioUnitario = (float)($item['precio_unitario'] ?? $item['precio'] ?? 0);
                    if ($precioUnitario <= 0 && $cantidad > 0 && $subtotal > 0) {
                        $precioUnitario = $subtotal / $cantidad;
                    }
                    if ($esUnidad) {
                        $cantInt = (int)round($cantidad);
                        $cantDetalle = (abs($cantidad - $cantInt) < 0.001) ? ((string)$cantInt . ' UN') : (number_format($cantidad, 2, ',', '.') . ' UN');
                        $sufijoPrecio = ($anchoUtil <= 34) ? '' : ' /UN';
                    } else {
                        $cantDetalle = number_format($cantidad, 3, ',', '.') . ' KG';
                        $sufijoPrecio = ($anchoUtil <= 34) ? '' : ' /KG';
                    }
                    $subtotalTxt = $subtotal > 0 ? ('$' . number_format($subtotal, 2, ',', '.')) : '';

                    $nombreCorto = $nombre !== '' ? $nombre : 'ITEM';
                    if ($subtotalTxt !== '') {
                        $maxNombre = $anchoUtil - strlen($subtotalTxt) - 1;
                        if ($maxNombre < 6) $maxNombre = 6;
                        $nombreCorto = substr($nombreCorto, 0, $maxNombre);
                        $espacios = $anchoUtil - strlen($nombreCorto) - strlen($subtotalTxt);
                        if ($espacios < 1) $espacios = 1;
                        $lineaPrincipal = $nombreCorto . str_repeat(' ', $espacios) . $subtotalTxt;
                    } else {
                        $lineaPrincipal = substr($nombreCorto, 0, $anchoUtil);
                    }
                    $d .= $pad . $lineaPrincipal . "\n";

                    $pesoKg = (float)($item['peso_kg'] ?? $item['pesoKg'] ?? 0);
                    if ($esUnidad && $pesoKg > 0.005) {
                        $cantDetalleExtra = $cantDetalle . ' (' . number_format($pesoKg, 3, ',', '.') . ' KG)';
                    } else {
                        $cantDetalleExtra = $cantDetalle;
                    }

                    if ($precioUnitario > 0) {
                        $lineaSub = '  ' . $cantDetalleExtra . ' x $' . number_format($precioUnitario, 2, ',', '.') . $sufijoPrecio;
                    } else {
                        $lineaSub = '  ' . $cantDetalleExtra;
                    }
                    $d .= $pad . substr($lineaSub, 0, $anchoUtil) . "\n";
                }
                $d .= $pad . str_repeat('-', $anchoUtil) . "\n";
            }
            $d .= $GS  . '!' . "\x00";

            $totalTxt = '$' . number_format($tkTotal, 2, ',', '.');
            $labelTotal = 'TOTAL';
            $espaciosTotal = max(1, $anchoUtil - strlen($labelTotal) - strlen($totalTxt));
            $lineaTotal = $labelTotal . str_repeat(' ', $espaciosTotal) . $totalTxt;

            $d .= $pad . str_repeat('=', $anchoUtil) . "\n";
            $d .= $ESC . 'E' . "\x01";                        // bold on
            $d .= $GS  . '!' . "\x01";                        // double height (normal width)
            $d .= $pad . $lineaTotal . "\n";
            $d .= $GS  . '!' . "\x00";
            $d .= $ESC . 'E' . "\x00";                        // bold off
            $d .= $pad . str_repeat('=', $anchoUtil) . "\n";
            $d .= $ESC . 'd' . "\x01";

            $barcodeData = ($tkNumVenta > 0) ? (string)$tkNumVenta : substr($tkCodigo, -8);
            $d .= $ESC . '@';                                   // reset completo
            $d .= $ESC . 'a' . "\x01";
            $d .= $GS  . 'H' . "\x02";                        // HRI texto abajo
            $d .= $GS  . 'h' . $tkBarcodeH;
            $d .= $GS  . 'w' . $tkBarcodeW;
            $d .= $GS  . 'k' . "\x04" . $barcodeData . "\x00"; // Code39
            $d .= $ESC . 'd' . "\x02";
            $d .= $ESC . 'a' . "\x00";
            $d .= balmanzCentrarTextoEnBloque("¡GRACIAS POR SU COMPRA!", $anchoUtil, $pad);
            $d .= $ESC . 'd' . "\x06";                        // avanzar líneas
            $d .= $GS  . 'V' . "\x00";                        // corte completo

            $printError = null;
            if (balmanzImprimirRawWindows($printerNombre, $d, $printError)) {
                $response['success'] = true;
                $response['data'] = ['impreso' => true, 'printer' => $printerNombre];
            } else {
                $response['success'] = false;
                $response['error'] = 'Error al imprimir en la impresora local "' . htmlspecialchars($printerNombre, ENT_QUOTES) . '": ' . $printError;
                http_response_code(500);
            }
            break;

        case 'imprimir_ticket_lote':
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $tkCodigo = preg_replace('/[^A-Z0-9\-]/', '', strtoupper(trim((string)($payload['ticket_codigo'] ?? ''))));
            $idLote = (int)($payload['id_lote'] ?? 0);
            $cantidadItems = (int)($payload['cantidad_items'] ?? 0);
            $totalKg = (float)($payload['total_kg'] ?? 0);
            $totalUn = (int)($payload['total_un'] ?? 0);
            $fuenteSistema = strtoupper(trim((string)($payload['fuente_sistema'] ?? 'MANUAL')));
            $tkFecha = trim((string)($payload['fecha'] ?? date('d/m/Y H:i')));
            $itemsTicket = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            $printerNombre = balmanzResolverImpresoraTicket();

            if (!$tkCodigo || $idLote <= 0) {
                $response['error'] = 'ticket_codigo e id_lote requeridos';
                http_response_code(400);
                break;
            }
            if ($printerNombre === '') {
                $response['success'] = false;
                $response['error'] = 'No hay impresora configurada ni predeterminada local disponible';
                http_response_code(500);
                break;
            }

            $tkLayout = balmanzPrinterTicketLayout();
            $tkChars = (int)$tkLayout['chars'];
            $anchoUtil = (int)($tkLayout['ancho_util'] ?? $tkChars);
            $pad = (string)$tkLayout['pad'];
            $tkBarcodeW = (string)$tkLayout['barcode_w'];
            $tkBarcodeH = (string)$tkLayout['barcode_h'];

            $ESC = "\x1B"; $GS = "\x1D";
            $d  = $ESC . '@';
            $d .= $GS  . 'L' . "\x00\x00";

            $d .= $ESC . 'a' . "\x00";                        // alineado por bloque
            $d .= $ESC . 'E' . "\x01";
            $d .= $GS  . '!' . "\x01";                        // double height
            $d .= balmanzCentrarTextoEnBloque("FRIGO 5 DE MAYO", $anchoUtil, $pad);
            $d .= $GS  . '!' . "\x00";
            $d .= balmanzCentrarTextoEnBloque("TICKET DE LOTE", $anchoUtil, $pad);
            $d .= $ESC . 'E' . "\x00";
            $d .= balmanzCentrarTextoEnBloque("Ingreso de stock", $anchoUtil, $pad);
            $d .= $ESC . 'd' . "\x01";

            $d .= $ESC . 'a' . "\x00";                        // left
            $d .= $pad . "Lote    : #" . $idLote . "\n";
            $d .= $pad . "Fecha   : " . $tkFecha . "\n";
            $d .= $pad . "Items   : " . $cantidadItems . "\n";
            $d .= $pad . "Total KG: " . number_format($totalKg, 3, ',', '.') . " KG\n";
            $d .= $pad . "Total UN: " . $totalUn . " UN\n";

            if (!empty($itemsTicket)) {
                $d .= $pad . str_repeat('-', $anchoUtil) . "\n";
                $d .= $pad . "DETALLE\n";
                foreach ($itemsTicket as $idx => $item) {
                    $nombre = trim((string)($item['nombre'] ?? ''));
                    $cantidad = (float)($item['cantidad'] ?? 0);
                    $pesoKg = (float)($item['peso_kg'] ?? $item['pesoKg'] ?? 0);
                    $unidad = strtoupper(substr(trim((string)($item['unidad'] ?? 'KG')), 0, 2));

                    if ($unidad === 'KG') {
                        $cantTxt = number_format($cantidad, 3, ',', '.') . ' KG';
                    } elseif ($pesoKg > 0.005) {
                        $cantTxt = ((int)round($cantidad)) . ' UN (' . number_format($pesoKg, 3, ',', '.') . ' KG)';
                    } else {
                        $cantTxt = ((int)round($cantidad)) . ' UN';
                    }

                    $nombreCorto = $nombre !== '' ? $nombre : 'ITEM';
                    $linea1 = ($idx + 1) . '. ' . $nombreCorto;
                    $d .= $pad . substr($linea1, 0, $anchoUtil) . "\n";
                    $d .= $pad . '   ' . substr($cantTxt, 0, $anchoUtil - 3) . "\n";
                }
            }

            $d .= $pad . str_repeat('-', $anchoUtil) . "\n";

            $barcodeData = (string)$idLote;
            $d .= $ESC . '@';
            $d .= $ESC . 'a' . "\x01";
            $d .= $GS  . 'H' . "\x02";
            $d .= $GS  . 'h' . $tkBarcodeH;
            $d .= $GS  . 'w' . $tkBarcodeW;
            $d .= $GS  . 'k' . "\x04" . $barcodeData . "\x00";
            $d .= $ESC . 'd' . "\x04";
            $d .= $GS  . 'V' . "\x00";

            $printError = null;
            if (balmanzImprimirRawWindows($printerNombre, $d, $printError)) {
                $response['success'] = true;
                $response['data'] = ['impreso' => true, 'printer' => $printerNombre, 'id_lote' => $idLote];
            } else {
                $response['success'] = false;
                $response['error'] = 'Error al imprimir ticket de lote en la impresora local "' . htmlspecialchars($printerNombre, ENT_QUOTES) . '": ' . $printError;
                http_response_code(500);
            }
            break;

        case 'probar_impresora': {
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $printerNombre = trim((string)($payload['printer_nombre'] ?? ''));
            if ($printerNombre === '') {
                $printerNombre = balmanzResolverImpresoraTicket();
            }
            if ($printerNombre === '') {
                $response['success'] = false;
                $response['error'] = 'No se especificó ninguna impresora y no hay una predeterminada en Windows';
                http_response_code(400);
                break;
            }

            $anchoMm = (int)($payload['ancho'] ?? 58);
            if ($anchoMm !== 80) $anchoMm = 58;
            $margen = max(0, min(30, (int)($payload['margen'] ?? 14)));
            $cortar = !empty($payload['cortar']);

            $es58 = ($anchoMm === 58);
            $chars = $es58 ? 32 : 48;
            $pad = str_repeat(' ', $margen);
            $maxText = max(10, $chars - $margen);

            $ESC = "\x1B";
            $GS = "\x1D";

            $d  = $ESC . '@';
            $d .= $GS  . 'L' . "\x00\x00";

            $d .= $ESC . 'a' . "\x01";
            $d .= $GS  . '!' . "\x11";
            $d .= $ESC . 'E' . "\x01";
            $d .= $pad . "FRIGO 5 DE MAYO\n";
            $d .= $GS  . '!' . "\x01";
            $d .= $pad . "TEST DE IMPRESION\n";
            $d .= $GS  . '!' . "\x00";
            $d .= $ESC . 'E' . "\x00";
            $d .= $pad . date('d/m/Y H:i:s') . "\n";
            $d .= $ESC . 'd' . "\x01";

            $d .= $ESC . 'a' . "\x00";
            $d .= $pad . str_repeat('-', $chars) . "\n";
            $d .= $pad . "Impresora: " . substr($printerNombre, 0, $maxText) . "\n";
            $d .= $pad . "Ancho    : " . $anchoMm . " mm (" . $chars . " col)\n";
            $d .= $pad . "Margen   : " . $margen . " espacios\n";
            $d .= $pad . "Corte    : " . ($cortar ? 'Activado' : 'Desactivado') . "\n";
            $d .= $pad . str_repeat('-', $chars) . "\n";
            $d .= $pad . "01234567890123456789012345678901\n";
            $d .= $pad . str_repeat('=', $chars) . "\n";

            $d .= $ESC . 'a' . "\x01";
            $d .= $pad . "¡IMPRESORA CONFIGURADA OK!\n";
            $d .= $ESC . 'd' . "\x02";

            if ($cortar) {
                $d .= $GS . 'V' . "\x00";
            } else {
                $d .= $ESC . 'd' . "\x02";
            }

            $printError = null;
            if (balmanzImprimirRawWindows($printerNombre, $d, $printError)) {
                $response['success'] = true;
                $response['data'] = [
                    'impreso' => true,
                    'printer' => $printerNombre,
                    'ancho' => $anchoMm,
                    'margen' => $margen,
                    'mensaje' => 'Ticket de prueba enviado correctamente a ' . $printerNombre
                ];
            } else {
                $response['success'] = false;
                $response['error'] = 'Error al enviar a la impresora "' . htmlspecialchars($printerNombre, ENT_QUOTES) . '": ' . $printError;
                http_response_code(500);
            }
            break;
        }

        case 'diagnostico_serial': {
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $puerto = trim((string)($payload['puerto'] ?? 'COM5'));
            $baud = (int)($payload['baudrate'] ?? 9600);
            $proto = trim((string)($payload['protocolo'] ?? 'SYSTEL_NEXA'));
            $frame = trim((string)($payload['frame'] ?? '8N1'));

            $dataBits = 8;
            $parity = 'None';
            $stop = 'One';
            if ($frame === '7E1') { $dataBits = 7; $parity = 'Even'; }
            elseif ($frame === '8E1') { $dataBits = 8; $parity = 'Even'; }

            $txHex = '';
            if ($proto === 'SYSTEL_NEXA') {
                $txHex = '0x05';
            } elseif ($proto === 'CUORA_MAX') {
                $txHex = '0x00,0x01,0x01';
            } elseif ($proto === 'ASCII_P') {
                $txHex = '0x50,0x0D,0x0A';
            } elseif ($proto === 'ASCII_CRLF') {
                $txHex = '0x0D,0x0A';
            }

            $psScript = <<<PS
\$ErrorActionPreference = 'SilentlyContinue'
\$sp = New-Object System.IO.Ports.SerialPort '$puerto', $baud, [System.IO.Ports.Parity]::$parity, $dataBits, [System.IO.Ports.StopBits]::$stop
\$sp.ReadTimeout = 300
\$sp.WriteTimeout = 300
\$sp.Open()
if (-not \$sp.IsOpen) {
    Write-Output 'ERROR: Puerto no abierto'
    exit
}
try { \$sp.DiscardInBuffer(); \$sp.DiscardOutBuffer() } catch {}

\$tx = @($txHex)
if (\$tx.Length -gt 0 -and \$tx[0] -ne '') {
    \$sp.Write(\$tx, 0, \$tx.Length)
}
Start-Sleep -Milliseconds 120

\$bytes = @()
\$deadline = (Get-Date).AddMilliseconds(250)
do {
    while (\$sp.BytesToRead -gt 0) { \$bytes += \$sp.ReadByte() }
    if (\$bytes.Count -gt 0) { Start-Sleep -Milliseconds 10 }
} while ((Get-Date) -lt \$deadline -and \$bytes.Count -lt 64)
\$sp.Close()

\$hex = (\$bytes | ForEach-Object { '{0:X2}' -f \$_ }) -join ' '
\$ascii = (\$bytes | ForEach-Object { if (\$_ -ge 32 -and \$_ -le 126) { [char]\$_ } else { '.' } }) -join ''

[PSCustomObject]@{
    count = \$bytes.Count
    hex = \$hex
    ascii = \$ascii
} | ConvertTo-Json -Compress
PS;

            $tmpPs = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'diag_serial_' . uniqid() . '.ps1';
            file_put_contents($tmpPs, $psScript);
            $cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($tmpPs) . ' 2>&1';
            $out = trim((string)shell_exec($cmd));
            @unlink($tmpPs);

            $decoded = json_decode($out, true);
            if (is_array($decoded)) {
                $hexStr = (string)($decoded['hex'] ?? '');
                $asciiStr = (string)($decoded['ascii'] ?? '');
                $count = (int)($decoded['count'] ?? 0);

                $pesoDetectado = null;
                $estable = true;

                if (preg_match('/([0-9]{4,6})/', $asciiStr, $m)) {
                    $rawP = (int)$m[1];
                    $pesoDetectado = round($rawP / 1000.0, 3);
                    if ($pesoDetectado > 60) $pesoDetectado = round($rawP / 10.0, 3);
                }

                $response['success'] = true;
                $response['data'] = [
                    'bytes_count' => $count,
                    'hex' => $hexStr,
                    'ascii' => $asciiStr,
                    'peso_detectado' => $pesoDetectado,
                    'estable' => $estable
                ];
            } else {
                $response['success'] = false;
                $response['error'] = 'Fallo al consultar puerto ' . $puerto . ': ' . $out;
            }
            break;
        }

        case 'diagnostico_autoscan': {
            $psFile = __DIR__ . DIRECTORY_SEPARATOR . 'diagnostico_b2.ps1';
            if (!is_file($psFile)) {
                $response['success'] = false;
                $response['error'] = 'No existe diagnostico_b2.ps1';
                break;
            }
            $cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1';
            $out = shell_exec($cmd);
            $response['success'] = true;
            $response['data'] = ['log' => (string)$out];
            break;
        }

        case 'reiniciar_daemon_b2': {
            $bat = __DIR__ . DIRECTORY_SEPARATOR . 'reiniciar_solo_b2.bat';
            if (is_file($bat)) {
                pclose(popen('start /B "" "' . $bat . '"', 'r'));
            }
            $response['success'] = true;
            $response['data'] = ['reiniciado' => true];
            break;
        }

        case 'prep_pedidos_obtener':
            $result = consultarServidor('prep_pedidos_obtener');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(502);
            }
            break;

        case 'prep_pedidos_cambiar_estado':
            $payloadPrep = json_decode(file_get_contents('php://input'), true) ?: [];
            $result = consultarServidor('prep_pedidos_cambiar_estado', [
                'idPedidoPrep' => (int)($payloadPrep['idPedidoPrep'] ?? 0),
                'estado' => trim((string)($payloadPrep['estado'] ?? '')),
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_actualizar_cantidad':
            $payloadPrep = json_decode(file_get_contents('php://input'), true) ?: [];
            $result = consultarServidor('prep_pedidos_actualizar_cantidad', [
                'idPedidoPrep' => (int)($payloadPrep['idPedidoPrep'] ?? 0),
                'idDetalle' => (int)($payloadPrep['idDetalle'] ?? 0),
                'cantidad' => (float)($payloadPrep['cantidad'] ?? 0),
                'idUnidad' => array_key_exists('idUnidad', $payloadPrep) ? (int)$payloadPrep['idUnidad'] : null,
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_marcar_sin_stock':
            $payloadPrep = json_decode(file_get_contents('php://input'), true) ?: [];
            $result = consultarServidor('prep_pedidos_marcar_sin_stock', [
                'idPedidoPrep' => (int)($payloadPrep['idPedidoPrep'] ?? 0),
                'idDetalle' => (int)($payloadPrep['idDetalle'] ?? 0),
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_cancelar':
            $payloadPrep = json_decode(file_get_contents('php://input'), true) ?: [];
            $result = consultarServidor('prep_pedidos_cancelar', [
                'idPedidoPrep' => (int)($payloadPrep['idPedidoPrep'] ?? 0),
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_reactivar':
            $payloadPrep = json_decode(file_get_contents('php://input'), true) ?: [];
            $result = consultarServidor('prep_pedidos_reactivar', [
                'idPedidoPrep' => (int)($payloadPrep['idPedidoPrep'] ?? 0),
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_obtener_cancelados':
            $result = consultarServidor('prep_pedidos_obtener_cancelados');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(502);
            }
            break;

        case 'prep_pedidos_panel':
            $result = consultarServidor('prep_pedidos_panel');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(502);
            }
            break;

        case 'imprimir_ticket_preparacion':
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $codPedido = preg_replace('/[^A-Z0-9\-]/', '', strtoupper(trim((string)($payload['cod_pedido'] ?? $payload['codPedido'] ?? ''))));
            $nombreCliente = substr(trim((string)($payload['nombre_cliente'] ?? $payload['nombreCliente'] ?? '')), 0, 40);
            $tkTotal = (float)($payload['total'] ?? 0);
            $tipoPrecio = strtoupper(trim((string)($payload['tipo_precio'] ?? $payload['tipoPrecio'] ?? 'minorista')));
            $tkModo = ($tipoPrecio === 'MAYORISTA' || strtolower($tipoPrecio) === 'mayorista') ? 'MAYORISTA' : 'MINORISTA';
            $tkFecha = trim((string)($payload['fecha'] ?? date('d/m/Y H:i')));
            $observaciones = substr(trim((string)($payload['observaciones'] ?? '')), 0, 80);
            $itemsTicket = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            $printerNombre = balmanzResolverImpresoraTicket();

            if ($codPedido === '') {
                $response['error'] = 'cod_pedido requerido';
                http_response_code(400);
                break;
            }
            if ($printerNombre === '') {
                $response['success'] = false;
                $response['error'] = 'No hay impresora configurada ni predeterminada local disponible';
                http_response_code(500);
                break;
            }

            $tkLayout = balmanzPrinterTicketLayoutPreparacion();
            $tkChars = (int)$tkLayout['chars'];
            $pad = (string)$tkLayout['pad'];
            $tkNombreMax = (int)$tkLayout['nombre_max'];
            $tkCampoMax = (int)$tkLayout['campo_max'];
            $tkBarcodeW = (string)$tkLayout['barcode_w'];
            $tkBarcodeH = (string)$tkLayout['barcode_h'];
            $es58 = (int)$tkLayout['ancho_mm'] === 58;
            $tituloMax = $es58 ? 16 : 24;

            $ESC = "\x1B"; $GS = "\x1D";
            $d  = $ESC . '@';
            $d .= $GS  . 'L' . $tkLayout['margin'];

            $d .= $ESC . 'a' . "\x01";
            $d .= $GS  . '!' . "\x11";
            $d .= $ESC . 'E' . "\x01";
            $d .= balmanzTicketTextoAncho('FRIGO 5 DE MAYO', $tituloMax) . "\n";
            $d .= $GS  . '!' . "\x00";
            $d .= $GS  . '!' . "\x01";
            $d .= balmanzTicketTextoAncho('PEDIDO PREPARADO', $tituloMax) . "\n";
            $d .= $GS  . '!' . "\x00";
            $d .= $ESC . 'E' . "\x00";
            $d .= balmanzTicketTextoAncho('Presentar en caja', $tkChars) . "\n";
            $d .= $ESC . 'd' . "\x01";
            $d .= $ESC . 'a' . "\x00";
            $d .= $GS  . '!' . "\x00";
            $d .= balmanzTicketLinea($pad, $tkChars, 'Pedido  : ' . $codPedido);
            if ($nombreCliente !== '') {
                $d .= balmanzTicketLinea($pad, $tkChars, 'Cliente : ' . substr($nombreCliente, 0, $tkCampoMax));
            }
            $d .= balmanzTicketLinea($pad, $tkChars, 'Modo    : ' . $tkModo);
            $d .= balmanzTicketLinea($pad, $tkChars, 'Fecha   : ' . $tkFecha);
            if ($observaciones !== '') {
                $d .= balmanzTicketLinea($pad, $tkChars, 'Obs     : ' . substr($observaciones, 0, $tkCampoMax));
            }
            $d .= $ESC . 'd' . "\x01";

            if (!empty($itemsTicket)) {
                $d .= balmanzTicketSeparador($pad, $tkChars);
                $d .= balmanzTicketLinea($pad, $tkChars, 'DETALLE');
                foreach ($itemsTicket as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $d .= balmanzTicketItemPreparacion($pad, $tkChars, $tkNombreMax, $item);
                }
                $d .= balmanzTicketSeparador($pad, $tkChars);
            }
            $d .= $GS  . '!' . "\x00";

            $totalTxt = 'TOTAL $' . number_format($tkTotal, 2, ',', '.');
            $d .= $ESC . 'a' . "\x01";
            $d .= $ESC . 'E' . "\x01";
            if ($es58) {
                $d .= $GS  . '!' . "\x01";
                $d .= balmanzTicketTextoAncho($totalTxt, $tkChars) . "\n";
            } else {
                $d .= $GS  . '!' . "\x11";
                $d .= balmanzTicketTextoAncho($totalTxt, $tituloMax) . "\n";
            }
            $d .= $GS  . '!' . "\x00";
            $d .= $ESC . 'E' . "\x00";
            $d .= $ESC . 'd' . "\x01";

            $barcodeData = strlen($codPedido) <= 12 ? $codPedido : substr($codPedido, -12);
            $d .= $ESC . '@';
            $d .= $GS  . 'L' . $tkLayout['margin'];
            $d .= $ESC . 'a' . "\x01";
            $d .= $GS  . 'H' . "\x02";
            $d .= $GS  . 'h' . $tkBarcodeH;
            $d .= $GS  . 'w' . $tkBarcodeW;
            $d .= $GS  . 'k' . "\x04" . $barcodeData . "\x00";
            $d .= $ESC . 'd' . "\x02";
            $d .= $ESC . 'a' . "\x01";
            $d .= balmanzTicketTextoAncho($codPedido, $tkChars) . "\n";
            $d .= $ESC . 'd' . "\x01";
            $d .= balmanzTicketTextoAncho('GRACIAS POR SU COMPRA', $tkChars) . "\n";
            $d .= $ESC . 'd' . "\x08";
            $d .= $GS  . 'V' . "\x00";

            $printError = null;
            if (balmanzImprimirRawWindows($printerNombre, $d, $printError)) {
                $response['success'] = true;
                $response['data'] = ['impreso' => true, 'printer' => $printerNombre, 'cod_pedido' => $codPedido];
            } else {
                $response['success'] = false;
                $response['error'] = 'Error al imprimir ticket de preparacion: ' . $printError;
                http_response_code(500);
            }
            break;

        // ============== FINALIZAR VENTA ==============
        case 'finalizar_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $vendedor = $payload['vendedor'] ?? 'Desconocido';
            $modoVentaActual = obtenerModoVentaActual();
            $clienteVenta = obtenerClienteVentaActual();
            $idClienteSolicitado = (int)($payload['id_cliente'] ?? 0);
            $idClienteAplicado = $idClienteSolicitado > 0 ? $idClienteSolicitado : (int)($clienteVenta['id_cliente'] ?? 0);
            $nombreClienteAplicado = trim((string)($payload['nombre_cliente'] ?? ''));
            if ($nombreClienteAplicado === '') {
                $nombreClienteAplicado = (string)($clienteVenta['nombre'] ?? '');
            }
            
            // Finalizar en servidor
            $result = consultarServidor('finalizar_venta', [
                'vendedor' => $vendedor,
                'codigo_vendedor' => $payload['codigo_vendedor'] ?? '',
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
                'modo_venta' => $modoVentaActual,
                'id_cliente' => $idClienteAplicado,
                'nombre_cliente' => $nombreClienteAplicado,
            ], 'POST');
            
            $response = $result;
            break;

        // ============== CANCELAR VENTA ==============
        case 'cancelar_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            
            // Cancelar en servidor
            $result = consultarServidor('cancelar_carrito', [
                'vendedor' => $payload['vendedor'] ?? '',
                'codigo_vendedor' => $payload['codigo_vendedor'] ?? '',
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
                'modo_venta' => obtenerModoVentaActual(),
            ], 'POST');
            $response = $result;
            break;

        case 'buscar_proveedores':
            $result = consultarServidor('buscar_proveedores', [
                'query' => $_GET['query'] ?? '',
                'limit' => (int)($_GET['limit'] ?? 100),
            ]);
            $response = $result;
            break;

        case 'ubicaciones_stock':
            $result = consultarServidor('ubicaciones_stock', [
                'include_inactive' => (int)($_GET['include_inactive'] ?? 0),
            ]);
            $response = $result;
            break;

        case 'registrar_ingreso_stock':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            // fuente_sistema: usa el valor enviado por el cliente (JS lo toma del modo_venta activo),
            // validado contra los valores permitidos; si viene vacío se usa 'manual'.
            $fuenteEnviada = strtolower(trim((string)($payload['fuente_sistema'] ?? '')));
            $fuentesPermitidas = ['minorista', 'mayorista', 'manual', 'otro'];
            $fuenteSistema = in_array($fuenteEnviada, $fuentesPermitidas, true) ? $fuenteEnviada : 'manual';

            $result = consultarServidor('registrar_ingreso_stock', [
                'idProducto' => (int)($payload['idProducto'] ?? $payload['id_producto'] ?? 0),
                'cantidad' => (float)($payload['cantidad'] ?? 0),
                'idUbicacion' => (int)($payload['idUbicacion'] ?? $payload['id_ubicacion'] ?? 0),
                'detalle' => (string)($payload['detalle'] ?? 'Ingreso desde Balmanz'),
                'idUsuario' => (int)($payload['idUsuario'] ?? $payload['id_usuario'] ?? 1),
                'idProveedor' => (int)($payload['idProveedor'] ?? 0),
                'precioCosto' => (float)($payload['precioCosto'] ?? 0),
                'fuente_sistema' => $fuenteSistema,
            ], 'POST');

            $response = $result;
            break;

        case 'ingreso_lote_abrir':
        case 'ingreso_lote_agregar_item':
        case 'ingreso_lote_quitar_item':
        case 'ingreso_lote_cerrar':
        case 'ingreso_lote_procesar': {
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $result = consultarServidor($action, $payload, 'POST');
            $response = $result;
            break;
        }

        case 'ctacte_proveedor_info': {
            $idProvQ = (int)($_GET['idProveedor'] ?? 0);
            $result = consultarServidor('ctacte_proveedor_info', ['idProveedor' => $idProvQ], 'GET');
            $response = $result;
            break;
        }

        case 'ctacte_proveedor_movimientos': {
            $idProvQ = (int)($_GET['idProveedor'] ?? 0);
            $limQ    = (int)($_GET['limit'] ?? 100);
            $result  = consultarServidor('ctacte_proveedor_movimientos', [], 'GET');
            // Pasamos parámetros vía URL
            if (defined('SERVIDOR_URL')) {
                $url = rtrim(SERVIDOR_URL, '/') . '?action=ctacte_proveedor_movimientos&idProveedor=' . $idProvQ . '&limit=' . $limQ;
                $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
                $raw = @file_get_contents($url, false, $ctx);
                $decoded = $raw !== false ? json_decode($raw, true) : null;
                $response = is_array($decoded) ? $decoded : ['success' => false, 'error' => 'Sin respuesta del servidor'];
            } else {
                $response = $result;
            }
            break;
        }

        case 'ctacte_proveedor_movimiento_manual':
        case 'ctacte_proveedor_habilitar': {
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $result = consultarServidor($action, $payload, 'POST');
            $response = $result;
            break;
        }

        case 'ingreso_lotes_pendientes': {
            $result = consultarServidor('ingreso_lotes_pendientes', [], 'GET');
            $response = $result;
            break;
        }

        case 'ingreso_lote_detalle': {
            $idLoteQ = (int)($_GET['idLote'] ?? 0);
            if (!$idLoteQ) {
                $p2 = json_decode(file_get_contents('php://input'), true);
                $idLoteQ = (int)($p2['idLote'] ?? 0);
            }
            $result = consultarServidor('ingreso_lote_detalle', ['idLote' => $idLoteQ], 'GET');
            $response = $result;
            break;
        }

        case 'debug_puerto':
            $response['error'] = 'Endpoint deshabilitado en produccion';
            http_response_code(410);
            break;

        case 'apagar_pc':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                $response['error'] = 'Metodo no permitido';
                http_response_code(405);
                break;
            }

            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $claveEsperada = defined('BALMANZ_CLAVE_SUPERVISOR_INGRESO')
                ? trim((string)BALMANZ_CLAVE_SUPERVISOR_INGRESO)
                : '1234';
            if ($claveEsperada === '') {
                $claveEsperada = '1234';
            }

            $claveRecibida = trim((string)($payload['clave_admin'] ?? ''));
            if ($claveRecibida === '' || $claveRecibida !== $claveEsperada) {
                $response['error'] = 'Clave de administrador invalida';
                http_response_code(403);
                break;
            }

            $cmd = 'cmd /c shutdown /s /f /t 10 > nul 2>&1';
            $cmdOut = [];
            $cmdRc = 1;
            exec($cmd, $cmdOut, $cmdRc);

            if ($cmdRc !== 0) {
                $response['error'] = 'No se pudo programar el apagado (rc=' . (int)$cmdRc . ')';
                http_response_code(500);
                break;
            }

            $response['success'] = true;
            $response['data'] = [
                'shutdown_programado' => true,
                'en_segundos' => 10,
            ];
            break;

        case 'alerta_sonido':
            // Beep del sistema Windows (no depende del autoplay de Chrome/kiosk).
            $tipo = strtolower(trim((string)($_GET['tipo'] ?? $_POST['tipo'] ?? 'aviso')));
            if ($tipo !== 'corto' && $tipo !== 'aviso' && $tipo !== 'test') {
                $tipo = 'aviso';
            }

            $wav = str_replace('/', '\\', __DIR__ . DIRECTORY_SEPARATOR . 'ck_beep.wav');
            $wavPs = str_replace("'", "''", $wav);

            if ($tipo === 'corto' || $tipo === 'test') {
                $psBeeps = "[console]::beep(880,220); Start-Sleep -Milliseconds 40; [console]::beep(1100,180)";
            } else {
                $psBeeps = "[console]::beep(740,180); Start-Sleep -Milliseconds 60; [console]::beep(990,220); Start-Sleep -Milliseconds 60; [console]::beep(740,280)";
            }

            $psPlayWav = '';
            if (is_file($wav)) {
                $psPlayWav = "try { \$p = New-Object System.Media.SoundPlayer '" . $wavPs . "'; \$p.PlaySync() } catch {} ; ";
            }

            $psCmd = $psPlayWav . $psBeeps;
            // start /B: no bloquear la API; WindowStyle Hidden: sin ventana
            $cmd = 'cmd /c start /B "" powershell.exe -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -Command '
                . escapeshellarg($psCmd);

            $lanzado = false;
            if (function_exists('popen')) {
                $h = @popen($cmd, 'r');
                if (is_resource($h)) {
                    @pclose($h);
                    $lanzado = true;
                }
            }
            if (!$lanzado) {
                @exec($cmd);
                $lanzado = true;
            }

            $response['success'] = true;
            $response['data'] = [
                'tipo' => $tipo,
                'lanzado' => $lanzado,
                'wav' => is_file($wav),
            ];
            break;

            $payload = [];
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $payload = json_decode(file_get_contents('php://input'), true);
                if (!is_array($payload)) {
                    $payload = [];
                }
            } else {
                $payload = $_GET;
            }

            $puerto = strtoupper(trim((string)($payload['puerto'] ?? BALMANZ_PUERTO)));
            $baudrate = (int)($payload['baudrate'] ?? BALMANZ_BAUDRATE);
            $timeoutMs = (int)($payload['timeout_ms'] ?? 1000);
            $sendHex = trim((string)($payload['send_hex'] ?? ''));
            $dataBits = (int)($payload['data_bits'] ?? 8);
            $stopBits = trim((string)($payload['stop_bits'] ?? '1'));
            $parity = balmanzParityNormalizada((string)($payload['parity'] ?? 'none'));
            $handshake = balmanzHandshakeNormalizado((string)($payload['handshake'] ?? 'none'));
            $dtrEnable = !empty($payload['dtr_enable']);
            $rtsEnable = !empty($payload['rts_enable']);
            $interByteDelayMs = (int)($payload['inter_byte_delay_ms'] ?? 0);
            $preSendDelayMs = (int)($payload['pre_send_delay_ms'] ?? 0);
            $repeatCount = (int)($payload['repeat_count'] ?? 1);
            $repeatDelayMs = (int)($payload['repeat_delay_ms'] ?? 0);

            if (!balmanzPuertoSerialPermitido($puerto)) {
                $response['error'] = 'Puerto invalido. Usa formato COMx (ej: COM3).';
                http_response_code(400);
                break;
            }

            if ($baudrate < 1200 || $baudrate > 921600) {
                $response['error'] = 'Baudrate fuera de rango.';
                http_response_code(400);
                break;
            }

            if (!balmanzDataBitsPermitido($dataBits)) {
                $response['error'] = 'Data bits inválido. Usa 7 u 8.';
                http_response_code(400);
                break;
            }

            if (!balmanzStopBitsPermitido($stopBits)) {
                $response['error'] = 'Stop bits inválido. Usa 1, 1.5 o 2.';
                http_response_code(400);
                break;
            }

            if ($parity === null) {
                $response['error'] = 'Paridad inválida. Usa none, even, odd, mark o space.';
                http_response_code(400);
                break;
            }

            if ($handshake === null) {
                $response['error'] = 'Handshake inválido. Usa none, xonxoff o requesttosend.';
                http_response_code(400);
                break;
            }

            if ($timeoutMs < 100) {
                $timeoutMs = 100;
            }
            if ($timeoutMs > 5000) {
                $timeoutMs = 5000;
            }

            if ($interByteDelayMs < 0) {
                $interByteDelayMs = 0;
            }
            if ($interByteDelayMs > 300) {
                $interByteDelayMs = 300;
            }

            if ($preSendDelayMs < 0) {
                $preSendDelayMs = 0;
            }
            if ($preSendDelayMs > 2000) {
                $preSendDelayMs = 2000;
            }

            if ($repeatCount < 1) {
                $repeatCount = 1;
            }
            if ($repeatCount > 10) {
                $repeatCount = 10;
            }

            if ($repeatDelayMs < 0) {
                $repeatDelayMs = 0;
            }
            if ($repeatDelayMs > 2000) {
                $repeatDelayMs = 2000;
            }

            try {
                $sendBytes = balmanzHexABytes($sendHex);
                $resultado = balmanzDebugPuertoSerial(
                    $puerto,
                    $baudrate,
                    $timeoutMs,
                    $dataBits,
                    $stopBits,
                    $parity,
                    $handshake,
                    $dtrEnable,
                    $rtsEnable,
                    $interByteDelayMs,
                    $preSendDelayMs,
                    $repeatCount,
                    $repeatDelayMs,
                    $sendBytes
                );
                $response['success'] = true;
                $response['data'] = $resultado;
            } catch (InvalidArgumentException $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_estado':
            $result = consultarServidor('turnero_estado');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'turnero_siguiente':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $balanzaNumero = (int)($payloadTurnero['balanza'] ?? $payloadTurnero['balanza_numero'] ?? (defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1));
            if ($balanzaNumero <= 0) {
                $balanzaNumero = defined('BALMANZ_BALANZA_NUMERO') ? (int)BALMANZ_BALANZA_NUMERO : 1;
            }
            $result = consultarServidor('turnero_siguiente', [
                'balanza' => $balanzaNumero,
                'balanza_numero' => $balanzaNumero,
                'ventanilla' => $balanzaNumero,
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        case 'turnero_repetir':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $balanzaNumero = (int)($payloadTurnero['balanza'] ?? $payloadTurnero['balanza_numero'] ?? (defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1));
            if ($balanzaNumero <= 0) {
                $balanzaNumero = defined('BALMANZ_BALANZA_NUMERO') ? (int)BALMANZ_BALANZA_NUMERO : 1;
            }
            $result = consultarServidor('turnero_repetir', [
                'ventanilla' => $balanzaNumero,
            ], 'POST');
            $response['success'] = !empty($result['success']);
            $response['data'] = $result['data'] ?? null;
            $response['error'] = $result['error'] ?? null;
            if (!$response['success']) {
                http_response_code(400);
            }
            break;

        default:
            $response['data'] = [
                'endpoints' => [
                    'peso (local)',
                    'configuracion (servidor)',
                    'vendedores (servidor)',
                    'buscar_vendedor (servidor)',
                    'buscar_cliente (servidor)',
                    'buscar_clientes (servidor)',
                    'buscar_productos (servidor)',
                    'productos_acceso_directo (local->servidor)',
                    'obtener_productos_acceso_directo_config (local)',
                    'guardar_productos_acceso_directo (local)',
                    'get_modo_venta (local)',
                    'set_modo_venta (local)',
                    'get_cliente_venta (local)',
                    'set_cliente_venta (local)',
                    'clear_cliente_venta (local)',
                    'productos (servidor)',
                    'buscar (servidor)',
                    'obtener_carrito (servidor)',
                    'agregar_carrito (servidor)',
                    'remover_carrito (servidor)',
                    'finalizar_venta (servidor)',
                    'cancelar_venta (servidor)',
                    'ubicaciones_stock (servidor)',
                    'registrar_ingreso_stock (servidor)',
                    'debug_puerto (local)',
                    'apagar_pc (local)',
                    'set_display_estado (local)',
                    'get_display_estado (local)',
                    'worker_balanza_status (local)',
                ],
                'servidor' => SERVIDOR_URL,
                'pc_id' => PC_ID,
                'balanza_numero' => (int)BALMANZ_BALANZA_NUMERO,
                'modo_venta' => obtenerModoVentaActual(),
                'cliente_venta' => obtenerClienteVentaActual(),
            ];
            $response['success'] = true;
    }
} catch (\Throwable $e) {
    $response['error'] = $e->getMessage();
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
