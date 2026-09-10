<?php
/**
 * API SERVIDOR FRIGO 5 DE MAYO
 * Gestiona carrito compartido entre mÃƒÂºltiples balanzas
 * 
 * Endpoints:
 * - GET productos           Ã¢â€ â€™ Listar todas prodcutos
 * - GET buscar              Ã¢â€ â€™ Buscar producto por cÃƒÂ³digo
 * - GET obtener_carrito     Ã¢â€ â€™ Obtener carrito actual (compartido)
 * - POST agregar_carrito    Ã¢â€ â€™ Agregar item al carrito compartido
 * - GET remover_carrito     Ã¢â€ â€™ Remover item por ÃƒÂ­ndice
 * - POST finalizar_venta    Ã¢â€ â€™ Finalizar venta (vacÃƒÂ­a carrito, guarda en historial)
 * - POST cancelar_carrito   Ã¢â€ â€™ Cancelar sin guardar
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config_balmanz.php';
require_once __DIR__ . '/config_db_runtime.php';
require_once __DIR__ . '/turnero_funciones.php';
require_once __DIR__ . '/sistema/inc/caja_turno_totales.php';
require_once __DIR__ . '/sistema/inc/arca_tipo_factura.php';

// ConexiÃƒÂ³n a BD
try {
    $conn = frigoDbRuntimeMysqli();
} catch (Throwable $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'ConexiÃƒÂ³n BD fallida: ' . $e->getMessage()]));
}

$action = $_GET['action'] ?? 'status';
$response = [
    'success' => false,
    'action' => $action,
    'data' => null,
    'error' => null,
];

function normalizarCodigoVendedorSimple(string $codigo): string {
    $codigo = trim($codigo);
    if ($codigo === '') {
        return '';
    }
    if (preg_match('/^\d+$/', $codigo)) {
        return (string)((int)$codigo);
    }
    return $codigo;
}

function normalizarModoVentaServidor($modo): string {
    $modo = strtolower(trim((string)$modo));
    return $modo === 'mayorista' ? 'mayorista' : 'minorista';
}

function obtenerTimeoutReservaSegundos(): int {
    return 15 * 60;
}

function asegurarColumnasReservaTablaMysqli(mysqli $conn, string $tabla): void {
    static $cache = [];
    if (isset($cache[$tabla])) {
        return;
    }

    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    if ($tablaSafe === '') {
        return;
    }

    $cols = [];
    $resCols = $conn->query("SHOW COLUMNS FROM $tablaSafe");
    while ($resCols && ($row = $resCols->fetch_assoc())) {
        $cols[] = (string)($row['Field'] ?? '');
    }

    $alter = [];
    if (!in_array('reservado_por_cajero_id', $cols, true)) {
        $alter[] = "ADD COLUMN reservado_por_cajero_id INT NULL DEFAULT NULL";
    }
    if (!in_array('reservado_por_cajero_nombre', $cols, true)) {
        $alter[] = "ADD COLUMN reservado_por_cajero_nombre VARCHAR(120) NULL DEFAULT NULL";
    }
    if (!in_array('reservado_at', $cols, true)) {
        $alter[] = "ADD COLUMN reservado_at DATETIME NULL DEFAULT NULL";
    }

    if (!empty($alter)) {
        $conn->query("ALTER TABLE $tablaSafe " . implode(', ', $alter));
    }

    $cache[$tabla] = true;
}

function limpiarReservasExpiradasTablaMysqli(mysqli $conn, string $tabla, string $condicionExtra = '1=1'): void {
    asegurarColumnasReservaTablaMysqli($conn, $tabla);
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    $timeout = obtenerTimeoutReservaSegundos();
    $conn->query("UPDATE $tablaSafe
        SET reservado_por_cajero_id = NULL,
            reservado_por_cajero_nombre = NULL,
            reservado_at = NULL
        WHERE reservado_at IS NOT NULL
          AND TIMESTAMPDIFF(SECOND, reservado_at, NOW()) > $timeout
          AND ($condicionExtra)");
}

function sqlValorReservaMysqli(mysqli $conn, $valor, bool $esNumerico = false): string {
    if ($esNumerico) {
        return (string)((int)$valor);
    }
    return "'" . $conn->real_escape_string((string)$valor) . "'";
}

function obtenerEstadoReservaTablaMysqli(mysqli $conn, string $tabla, string $idCampo, $idValor, bool $esNumerico = false): ?array {
    asegurarColumnasReservaTablaMysqli($conn, $tabla);
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    $idCampoSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $idCampo);
    $idSql = sqlValorReservaMysqli($conn, $idValor, $esNumerico);
    $res = $conn->query("SELECT $idCampoSafe AS registro_id, reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at
        FROM $tablaSafe
        WHERE $idCampoSafe = $idSql
        LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return null;
    }
    $row = $res->fetch_assoc();
    $row['reserva_activa'] = ((int)($row['reservado_por_cajero_id'] ?? 0) > 0) && !empty($row['reservado_at']);
    return $row;
}

function reservarRegistroTablaMysqli(mysqli $conn, string $tabla, string $idCampo, $idValor, bool $esNumerico, int $idCajero, string $nombreCajero, string $condicionExtra, string $descripcion): array {
    asegurarColumnasReservaTablaMysqli($conn, $tabla);
    limpiarReservasExpiradasTablaMysqli($conn, $tabla, $condicionExtra);

    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    $idCampoSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $idCampo);
    $idSql = sqlValorReservaMysqli($conn, $idValor, $esNumerico);
    $nombreEsc = $conn->real_escape_string(trim($nombreCajero));
    $timeout = obtenerTimeoutReservaSegundos();

    $sql = "UPDATE $tablaSafe
        SET reservado_por_cajero_id = $idCajero,
            reservado_por_cajero_nombre = '$nombreEsc',
            reservado_at = NOW()
        WHERE $idCampoSafe = $idSql
          AND ($condicionExtra)
          AND (
            reservado_por_cajero_id IS NULL
            OR reservado_at IS NULL
            OR TIMESTAMPDIFF(SECOND, reservado_at, NOW()) > $timeout
            OR reservado_por_cajero_id = $idCajero
          )";
    $ok = $conn->query($sql);
    if ($ok && $conn->affected_rows > 0) {
        return ['ok' => true, 'estado' => obtenerEstadoReservaTablaMysqli($conn, $tabla, $idCampo, $idValor, $esNumerico)];
    }

    $estado = obtenerEstadoReservaTablaMysqli($conn, $tabla, $idCampo, $idValor, $esNumerico);
    if ($estado && (int)($estado['reservado_por_cajero_id'] ?? 0) === $idCajero) {
        return ['ok' => true, 'estado' => $estado];
    }

    $tomadoPor = trim((string)($estado['reservado_por_cajero_nombre'] ?? 'otro cajero'));
    return [
        'ok' => false,
        'estado' => $estado,
        'mensaje' => $descripcion . ' ya esta siendo atendido por ' . ($tomadoPor !== '' ? $tomadoPor : 'otro cajero') . '.'
    ];
}

function liberarRegistroTablaMysqli(mysqli $conn, string $tabla, string $idCampo, $idValor, bool $esNumerico, int $idCajero, string $condicionExtra = '1=1'): array {
    asegurarColumnasReservaTablaMysqli($conn, $tabla);
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    $idCampoSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $idCampo);
    $idSql = sqlValorReservaMysqli($conn, $idValor, $esNumerico);
    $conn->query("UPDATE $tablaSafe
        SET reservado_por_cajero_id = NULL,
            reservado_por_cajero_nombre = NULL,
            reservado_at = NULL
        WHERE $idCampoSafe = $idSql
          AND ($condicionExtra)
          AND (reservado_por_cajero_id = $idCajero OR reservado_por_cajero_id IS NULL)");

    return ['ok' => true, 'estado' => obtenerEstadoReservaTablaMysqli($conn, $tabla, $idCampo, $idValor, $esNumerico)];
}

function asegurarColumnasDetalleCtaCteMysqli(mysqli $conn): void {
    static $asegurado = false;
    if ($asegurado) {
        return;
    }

    $tablaExiste = $conn->query("SHOW TABLES LIKE 'ctacte'");
    if (!$tablaExiste || $tablaExiste->num_rows === 0) {
        $asegurado = true;
        return;
    }

    $cols = [];
    $resCols = $conn->query("SHOW COLUMNS FROM ctacte");
    while ($resCols && ($row = $resCols->fetch_assoc())) {
        $cols[] = (string)($row['Field'] ?? '');
    }

    $alter = [];
    if (!in_array('concepto', $cols, true)) {
        $alter[] = "ADD COLUMN concepto VARCHAR(500) DEFAULT NULL AFTER haber";
    }
    if (!in_array('origen', $cols, true)) {
        $alter[] = "ADD COLUMN origen VARCHAR(80) DEFAULT NULL AFTER concepto";
    }
    if (!in_array('referencia', $cols, true)) {
        $alter[] = "ADD COLUMN referencia VARCHAR(120) DEFAULT NULL AFTER origen";
    }

    if (!empty($alter)) {
        $conn->query("ALTER TABLE ctacte " . implode(', ', $alter));
    }

    $asegurado = true;
}

function registrarMovimientoCtaCteMysqli(mysqli $conn, int $idCliente, float $debe, float $haber, string $concepto = '', string $origen = '', string $referencia = '', string $fechaSql = 'NOW()'): bool {
    if ($idCliente <= 0) {
        return false;
    }

    $tablaExiste = $conn->query("SHOW TABLES LIKE 'ctacte'");
    if (!$tablaExiste || $tablaExiste->num_rows === 0) {
        return false;
    }

    asegurarColumnasDetalleCtaCteMysqli($conn);

    $debeSql = number_format(round($debe, 2), 2, '.', '');
    $haberSql = number_format(round($haber, 2), 2, '.', '');
    $conceptoSql = trim($concepto) !== '' ? "'" . $conn->real_escape_string(trim($concepto)) . "'" : 'NULL';
    $origenSql = trim($origen) !== '' ? "'" . $conn->real_escape_string(trim($origen)) . "'" : 'NULL';
    $referenciaSql = trim($referencia) !== '' ? "'" . $conn->real_escape_string(trim($referencia)) . "'" : 'NULL';

    return (bool)$conn->query("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
        VALUES ($idCliente, $debeSql, $haberSql, $fechaSql, $conceptoSql, $origenSql, $referenciaSql)");
}

function etiquetaTipoMovimientoCtaCteServidor(float $debe, float $haber, string $origen): string {
    $origen = strtolower(trim($origen));
    if ($debe > 0.001 && $haber <= 0.001) {
        $map = [
            'venta_cajero' => 'Venta',
            'reparto' => 'Reparto',
            'nota_credito_cajero' => 'Nota de crédito',
            'manual' => 'Cargo manual',
            'cierre_ctacte' => 'Cierre de saldo',
            'saldo_inicial' => 'Saldo inicial',
            'anulacion_cobro_admin' => 'Anulación cobro',
            'anulacion_cargo_admin' => 'Anulación cargo',
        ];
        return $map[$origen] ?? 'Cargo';
    }
    if ($haber > 0.001 && $debe <= 0.001) {
        $map = [
            'cobro_cajero' => 'Cobro',
            'cobro_admin' => 'Cobro',
            'cobro_chofer' => 'Cobro chofer',
            'nota_credito_cajero' => 'Nota de crédito',
            'reparto_retorno_caja' => 'Devolución reparto',
            'reparto_cancelacion' => 'Cancelación reparto',
            'manual' => 'Pago manual',
            'cierre_ctacte' => 'Cierre de saldo',
            'saldo_inicial' => 'Saldo inicial',
        ];
        return $map[$origen] ?? 'Pago';
    }
    return 'Ajuste';
}

function normalizarFechaYmdCtaCte($raw): string {
    $s = trim((string)$raw);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return '';
    }
    return $s;
}

function leerRangoFechasCtaCte(?array $payload = null): array {
    $src = is_array($payload) ? $payload : [];
    $desde = normalizarFechaYmdCtaCte($_GET['desde'] ?? ($src['desde'] ?? ''));
    $hasta = normalizarFechaYmdCtaCte($_GET['hasta'] ?? ($src['hasta'] ?? ''));
    if ($desde !== '' && $hasta !== '' && strcmp($desde, $hasta) > 0) {
        $tmp = $desde;
        $desde = $hasta;
        $hasta = $tmp;
    }
    return [$desde, $hasta];
}

function sqlFiltroFechaRangoCtaCte(mysqli $conn, string $columna, string $desde, string $hasta): string {
    $col = preg_replace('/[^a-zA-Z0-9_]+/', '', $columna);
    if ($col === '') {
        $col = 'fecha';
    }
    $sql = '';
    if ($desde !== '') {
        $d = $conn->real_escape_string($desde);
        $sql .= " AND $col >= '{$d} 00:00:00'";
    }
    if ($hasta !== '') {
        $h = $conn->real_escape_string($hasta);
        $sql .= " AND $col < DATE_ADD('{$h}', INTERVAL 1 DAY)";
    }
    return $sql;
}

function obtenerPrecioMayoristaPorCantidadProducto(array $producto, float $cantidad): float {
    $cantidad = $cantidad > 0 ? $cantidad : 1;

    $precioOferta = (float)($producto['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return $precioOferta;
    }

    // Ya no se usa productos.precioMayorista: base = minorista; tramos si la cantidad llega.
    $precioMayoristaBase = (float)($producto['precio'] ?? 0);

    $tramos = [
        ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)],
    ];

    usort($tramos, function(array $a, array $b): int {
        return ((float)$b['desde']) <=> ((float)$a['desde']);
    });

    foreach ($tramos as $tramo) {
        if ((float)$tramo['desde'] > 0 && (float)$tramo['precio'] > 0 && $cantidad >= (float)$tramo['desde']) {
            return (float)$tramo['precio'];
        }
    }

    return $precioMayoristaBase;
}

function obtenerPrecioProductoPorModo(array $producto, string $modoVenta, float $cantidad = 1): float {
    $precioOferta = (float)($producto['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return $precioOferta;
    }

    $precioTramo = obtenerPrecioTramoProductoAplicable($producto, $cantidad);
    if ($precioTramo !== null) {
        return round($precioTramo, 2);
    }

    return round((float)($producto['precio'] ?? 0), 2);
}

function asegurarColumnaPrecioOfertaMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }
    $res = $conn->query("SHOW COLUMNS FROM productos LIKE 'precioOferta'");
    if (!$res || $res->num_rows === 0) {
        $conn->query("ALTER TABLE productos ADD COLUMN precioOferta DECIMAL(12,2) NOT NULL DEFAULT 0");
    }
    $verificada = true;
}

function obtenerPrecioProductoPorModoYCliente(mysqli $conn, array $producto, string $modoVenta, int $idCliente = 0, float $cantidad = 1): float {
    $precioOferta = (float)($producto['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return $precioOferta;
    }

    $modo = normalizarModoVentaServidor($modoVenta);
    $cantidad = $cantidad > 0 ? $cantidad : 1;
    $precioModo = round(obtenerPrecioProductoPorModo($producto, $modo, $cantidad), 2);

    if ($idCliente > 0) {
        $idProducto = (int)($producto['idProducto'] ?? 0);
        if ($idProducto > 0) {
            $res = $conn->query("SELECT precio, descuentoPct FROM producto_precio_cliente WHERE idCliente = $idCliente AND idProducto = $idProducto LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();
                $base = (float)($row['precio'] ?? 0);
                $descuento = (float)($row['descuentoPct'] ?? 0);

                // Precio por cliente pisa tramo y minorista.
                if ($base <= 0) {
                    $base = $precioModo > 0 ? $precioModo : (float)($producto['precio'] ?? 0);
                }

                $precioCliente = round($base * (1 - ($descuento / 100)), 2);
                if ($precioCliente > 0) {
                    return $precioCliente;
                }
            }
        }
    }

    return $precioModo;
}

function obtenerPrecioTramoProductoAplicable(array $producto, float $cantidad): ?float {
    $cantidad = $cantidad > 0 ? $cantidad : 1;

    $tramos = [
        ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)],
    ];

    usort($tramos, function(array $a, array $b): int {
        return ((float)$b['desde']) <=> ((float)$a['desde']);
    });

    foreach ($tramos as $tramo) {
        if ((float)$tramo['desde'] > 0 && (float)$tramo['precio'] > 0 && $cantidad >= (float)$tramo['desde']) {
            return (float)$tramo['precio'];
        }
    }

    return null;
}

function obtenerPrecioProductoAltaManual(mysqli $conn, array $producto, string $modoVenta, int $idCliente = 0, float $cantidad = 1): float {
    $modo = normalizarModoVentaServidor($modoVenta);
    $precioOferta = (float)($producto['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return $precioOferta;
    }

    if ($idCliente > 0) {
        return obtenerPrecioProductoPorModoYCliente($conn, $producto, $modo, $idCliente, $cantidad);
    }

    return round(obtenerPrecioProductoPorModo($producto, $modo, $cantidad), 2);
}

function escaparColorHex(string $color): string {
    $color = trim($color);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        return strtoupper($color);
    }
    return '#667EEA';
}

function escaparIconoVendedor(string $icono): string {
    $icono = trim($icono);
    if ($icono === '') {
        return 'fa-user-circle';
    }
    if (preg_match('/^fa[srldb]?\s+fa-[a-z0-9-]+$/i', $icono)) {
        return strtolower($icono);
    }
    if (preg_match('/^fa-[a-z0-9-]+$/i', $icono)) {
        return 'fas ' . strtolower($icono);
    }
    return 'fa-user-circle';
}

function rutaPublicaApp(string $path): string {
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($base === '/' || $base === '.' || $base === '\\') {
        $base = '';
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function descargarContenidoUrl(string $url, int $timeoutSeg = 6): string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeoutSeg);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSeg);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (TV Marquee News Bot)');
        $out = curl_exec($ch);
        curl_close($ch);
        return is_string($out) ? $out : '';
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => $timeoutSeg,
            'ignore_errors' => true,
            'header' => "User-Agent: Mozilla/5.0 (TV Marquee News Bot)\r\n",
        ],
    ]);

    $out = @file_get_contents($url, false, $ctx);
    return is_string($out) ? $out : '';
}

function obtenerTitularesNoticiasApiPublica(int $cantidad = 4): array {
    $cantidad = max(1, min(10, $cantidad));

    // API pÃƒÂºblica sin key (Hacker News via Algolia)
    $apiUrl = 'https://hn.algolia.com/api/v1/search?tags=front_page&hitsPerPage=' . $cantidad;
    $jsonRaw = descargarContenidoUrl($apiUrl, 7);
    if ($jsonRaw === '') {
        return [];
    }

    $decoded = json_decode($jsonRaw, true);
    if (!is_array($decoded) || !isset($decoded['hits']) || !is_array($decoded['hits'])) {
        return [];
    }

    $out = [];
    foreach ($decoded['hits'] as $hit) {
        $titulo = trim((string)($hit['title'] ?? $hit['story_title'] ?? ''));
        if ($titulo === '') {
            continue;
        }

        $titulo = preg_replace('/\s+/', ' ', $titulo);
        if (mb_strlen($titulo, 'UTF-8') > 140) {
            $titulo = mb_substr($titulo, 0, 137, 'UTF-8') . '...';
        }

        $out[] = $titulo;
        if (count($out) >= $cantidad) {
            break;
        }
    }

    return $out;
}

function obtenerTitularesNoticiasRssFallback(int $cantidad = 4): array {
    $cantidad = max(1, min(10, $cantidad));
    $rssUrl = 'https://news.google.com/rss?hl=es-419&gl=AR&ceid=AR:es-419';
    $xmlRaw = descargarContenidoUrl($rssUrl, 7);
    if ($xmlRaw === '') {
        return [];
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xmlRaw, 'SimpleXMLElement', LIBXML_NOCDATA);
    if ($xml === false || !isset($xml->channel->item)) {
        return [];
    }

    $out = [];
    foreach ($xml->channel->item as $item) {
        $titulo = trim((string)($item->title ?? ''));
        if ($titulo === '') {
            continue;
        }

        $titulo = preg_replace('/\s+/', ' ', $titulo);
        if (mb_strlen($titulo, 'UTF-8') > 140) {
            $titulo = mb_substr($titulo, 0, 137, 'UTF-8') . '...';
        }

        $out[] = $titulo;
        if (count($out) >= $cantidad) {
            break;
        }
    }

    return $out;
}

function tituloPareceEspanol(string $titulo): bool {
    $t = mb_strtolower(trim($titulo), 'UTF-8');
    if ($t === '') return false;

    if (preg_match('/[ÃƒÂ¡ÃƒÂ©ÃƒÂ­ÃƒÂ³ÃƒÂºÃƒÂ±Ã‚Â¿Ã‚Â¡]/u', $t)) {
        return true;
    }

    $pistas = [
        ' de ', ' la ', ' el ', ' los ', ' las ', ' para ', ' con ', ' sin ', ' por ', ' del ', ' una ', ' un ',
        ' argentina', ' gobierno', ' economÃƒÂ­a', ' fÃƒÂºtbol', ' clima', ' salud', ' hoy '
    ];
    $hits = 0;
    foreach ($pistas as $w) {
        if (mb_strpos(' ' . $t . ' ', $w, 0, 'UTF-8') !== false) {
            $hits++;
            if ($hits >= 2) return true;
        }
    }

    return false;
}

function filtrarTitularesSoloEspanol(array $titulares, int $max): array {
    $max = max(1, min(10, $max));
    $out = [];
    foreach ($titulares as $t) {
        $txt = trim((string)$t);
        if ($txt === '') continue;
        if (!tituloPareceEspanol($txt)) continue;
        $out[] = $txt;
        if (count($out) >= $max) break;
    }
    return $out;
}

function whereCodigoVendedorSql($conn, string $codigoCampo, string $codigoInput): string {
    $codigo = normalizarCodigoVendedorSimple($codigoInput);
    if ($codigo === '') {
        return '';
    }

    $codigoSafe = $conn->real_escape_string($codigo);
    if (preg_match('/^\d+$/', $codigo)) {
        $codigoInt = (int)$codigo;
        return "($codigoCampo = '$codigoSafe' OR CAST($codigoCampo AS UNSIGNED) = $codigoInt)";
    }

    return "$codigoCampo = '$codigoSafe'";
}

function obtenerCarritoCentral($conn, $codigoVendedor = '') {
    $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)$codigoVendedor));
    $whereVendedor = '';
    if ($codigoVendedor !== '') {
        $condCodigo = whereCodigoVendedorSql($conn, 'c.codigo_vendedor', $codigoVendedor);
        $whereVendedor = $condCodigo !== '' ? " AND $condCodigo" : '';
    }

    $result = $conn->query("SELECT c.id, c.id_vendedor, c.codigo_vendedor, c.vendedor_nombre, c.codigo_producto, c.nombre, c.precio, c.cantidad, c.subtotal, c.vendedor, c.pc_origen, c.estado, c.added_at, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad FROM balmanz_carrito_actual c LEFT JOIN productos p ON p.idProducto = (SELECT p2.idProducto FROM productos p2 WHERE (p2.codProd > 0 AND p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) OR (TRIM(COALESCE(p2.cb, '')) <> '' AND TRIM(p2.cb) = c.codigo_producto) ORDER BY (p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) DESC LIMIT 1) LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE c.estado = 'activo'$whereVendedor ORDER BY c.added_at ASC");
    $items = [];
    $cantidadTotal = 0;
    $total = 0;

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $cantidadTotal += (float)$row['cantidad'];
        $total += (float)$row['subtotal'];
    }

    return [
        'items' => $items,
        'cantidad_total' => round($cantidadTotal, 3),
        'total' => round($total, 2),
        'items_count' => count($items),
    ];
}

function asegurarTablaCambiosCarritoMysqli(mysqli $conn): void {
    static $tablaLista = false;
    if ($tablaLista) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_carrito_cambios (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        carrito_id INT NULL,
        venta_id VARCHAR(32) NULL,
        tipo_cambio VARCHAR(20) NOT NULL,
        codigo_vendedor VARCHAR(30) NOT NULL DEFAULT '',
        vendedor_nombre VARCHAR(120) NOT NULL DEFAULT '',
        id_vendedor INT NOT NULL DEFAULT 0,
        codigo_producto VARCHAR(40) NOT NULL DEFAULT '',
        nombre_producto VARCHAR(255) NOT NULL DEFAULT '',
        cantidad_anterior DECIMAL(12,3) NULL,
        cantidad_nueva DECIMAL(12,3) NULL,
        precio_anterior DECIMAL(12,2) NULL,
        precio_nuevo DECIMAL(12,2) NULL,
        subtotal_anterior DECIMAL(14,2) NULL,
        subtotal_nuevo DECIMAL(14,2) NULL,
        detalle_anterior LONGTEXT NULL,
        detalle_nuevo LONGTEXT NULL,
        motivo VARCHAR(255) NULL,
        pc_origen VARCHAR(80) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_carrito_id (carrito_id),
        KEY idx_codigo_vendedor (codigo_vendedor),
        KEY idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $tablaLista = true;
}

function registrarCambioCarritoMysqli(mysqli $conn, string $tipoCambio, array $anterior = [], array $nuevo = [], array $contexto = []): void {
    asegurarTablaCambiosCarritoMysqli($conn);

    $carritoId = (int)($contexto['carrito_id'] ?? $anterior['id'] ?? $nuevo['id'] ?? 0);
    $ventaId = trim((string)($contexto['venta_id'] ?? ''));
    $codigoVendedor = trim((string)($contexto['codigo_vendedor'] ?? $anterior['codigo_vendedor'] ?? $nuevo['codigo_vendedor'] ?? ''));
    $vendedorNombre = trim((string)($contexto['vendedor_nombre'] ?? $anterior['vendedor_nombre'] ?? $nuevo['vendedor_nombre'] ?? ''));
    $idVendedor = (int)($contexto['id_vendedor'] ?? $anterior['id_vendedor'] ?? $nuevo['id_vendedor'] ?? 0);
    $codigoProducto = trim((string)($anterior['codigo_producto'] ?? $nuevo['codigo_producto'] ?? ''));
    $nombreProducto = trim((string)($anterior['nombre'] ?? $nuevo['nombre'] ?? ''));
    $cantidadAnterior = array_key_exists('cantidad', $anterior) ? (float)$anterior['cantidad'] : null;
    $cantidadNueva = array_key_exists('cantidad', $nuevo) ? (float)$nuevo['cantidad'] : null;
    $precioAnterior = array_key_exists('precio', $anterior) ? (float)$anterior['precio'] : null;
    $precioNuevo = array_key_exists('precio', $nuevo) ? (float)$nuevo['precio'] : null;
    $subtotalAnterior = array_key_exists('subtotal', $anterior) ? (float)$anterior['subtotal'] : null;
    $subtotalNuevo = array_key_exists('subtotal', $nuevo) ? (float)$nuevo['subtotal'] : null;
    $pcOrigen = trim((string)($contexto['pc_origen'] ?? $anterior['pc_origen'] ?? $nuevo['pc_origen'] ?? ''));
    $motivo = trim((string)($contexto['motivo'] ?? ''));

    $detalleAnterior = !empty($anterior)
        ? $conn->real_escape_string(json_encode($anterior, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}')
        : '';
    $detalleNuevo = !empty($nuevo)
        ? $conn->real_escape_string(json_encode($nuevo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}')
        : '';

    $sql = "INSERT INTO balmanz_carrito_cambios
        (carrito_id, venta_id, tipo_cambio, codigo_vendedor, vendedor_nombre, id_vendedor, codigo_producto, nombre_producto,
         cantidad_anterior, cantidad_nueva, precio_anterior, precio_nuevo, subtotal_anterior, subtotal_nuevo,
         detalle_anterior, detalle_nuevo, motivo, pc_origen)
        VALUES (
            " . ($carritoId > 0 ? (string)$carritoId : 'NULL') . ",
            " . ($ventaId !== '' ? "'" . $conn->real_escape_string($ventaId) . "'" : 'NULL') . ",
            '" . $conn->real_escape_string($tipoCambio) . "',
            '" . $conn->real_escape_string($codigoVendedor) . "',
            '" . $conn->real_escape_string($vendedorNombre) . "',
            $idVendedor,
            '" . $conn->real_escape_string($codigoProducto) . "',
            '" . $conn->real_escape_string($nombreProducto) . "',
            " . ($cantidadAnterior === null ? 'NULL' : number_format($cantidadAnterior, 3, '.', '')) . ",
            " . ($cantidadNueva === null ? 'NULL' : number_format($cantidadNueva, 3, '.', '')) . ",
            " . ($precioAnterior === null ? 'NULL' : number_format($precioAnterior, 2, '.', '')) . ",
            " . ($precioNuevo === null ? 'NULL' : number_format($precioNuevo, 2, '.', '')) . ",
            " . ($subtotalAnterior === null ? 'NULL' : number_format($subtotalAnterior, 2, '.', '')) . ",
            " . ($subtotalNuevo === null ? 'NULL' : number_format($subtotalNuevo, 2, '.', '')) . ",
            " . ($detalleAnterior !== '' ? "'" . $detalleAnterior . "'" : 'NULL') . ",
            " . ($detalleNuevo !== '' ? "'" . $detalleNuevo . "'" : 'NULL') . ",
            " . ($motivo !== '' ? "'" . $conn->real_escape_string($motivo) . "'" : 'NULL') . ",
            " . ($pcOrigen !== '' ? "'" . $conn->real_escape_string($pcOrigen) . "'" : 'NULL') . "
        )";

    @$conn->query($sql);
}

function recotizarCarritoCentralPorVendedor(mysqli $conn, string $codigoVendedor, string $modoVenta, int $idCliente = 0): array {
    $codigoVendedor = normalizarCodigoVendedorSimple(trim((string)$codigoVendedor));
    if ($codigoVendedor === '') {
        return [
            'updated' => 0,
            'carrito' => obtenerCarritoCentral($conn, ''),
        ];
    }

    $whereCodigo = whereCodigoVendedorSql($conn, 'c.codigo_vendedor', $codigoVendedor);
    if ($whereCodigo === '') {
        return [
            'updated' => 0,
            'carrito' => obtenerCarritoCentral($conn, $codigoVendedor),
        ];
    }

    $modo = normalizarModoVentaServidor($modoVenta);
    $idCliente = max(0, (int)$idCliente);

    $sql = "SELECT c.id, c.cantidad, c.codigo_producto,
                   p.idProducto, p.codProd, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta,
                   COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1,
                   COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                   COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2,
                   COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                   COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3,
                   COALESCE(p.precioMayorista3,0) AS precioMayorista3
            FROM balmanz_carrito_actual c
            LEFT JOIN productos p ON p.idProducto = (SELECT p2.idProducto FROM productos p2 WHERE (p2.codProd > 0 AND p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) OR (TRIM(COALESCE(p2.cb, '')) <> '' AND TRIM(p2.cb) = c.codigo_producto) ORDER BY (p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) DESC LIMIT 1)
            WHERE c.estado = 'activo' AND $whereCodigo
            ORDER BY c.id ASC";

    $res = $conn->query($sql);
    if (!$res) {
        return [
            'updated' => 0,
            'carrito' => obtenerCarritoCentral($conn, $codigoVendedor),
        ];
    }

    $rows = [];
    $totalesPorProducto = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
        $idProd = (int)($row['idProducto'] ?? 0);
        $codP = trim((string)($row['codigo_producto'] ?? ''));
        $key = $idProd > 0 ? "id:$idProd" : "cod:$codP";
        $totalesPorProducto[$key] = ($totalesPorProducto[$key] ?? 0.0) + (float)($row['cantidad'] ?? 0);
    }

    $updated = 0;
    foreach ($rows as $row) {
        $idItem = (int)($row['id'] ?? 0);
        $cantidad = (float)($row['cantidad'] ?? 0);
        if ($idItem <= 0 || $cantidad <= 0) {
            continue;
        }

        $producto = [
            'idProducto' => (int)($row['idProducto'] ?? 0),
            'precio' => (float)($row['precio'] ?? 0),
            'precioMayorista' => (float)($row['precioMayorista'] ?? 0),
            'precioOferta' => (float)($row['precioOferta'] ?? 0),
            'unidadesMayorista1' => (float)($row['unidadesMayorista1'] ?? 0),
            'precioMayorista1' => (float)($row['precioMayorista1'] ?? 0),
            'unidadesMayorista2' => (float)($row['unidadesMayorista2'] ?? 0),
            'precioMayorista2' => (float)($row['precioMayorista2'] ?? 0),
            'unidadesMayorista3' => (float)($row['unidadesMayorista3'] ?? 0),
            'precioMayorista3' => (float)($row['precioMayorista3'] ?? 0),
        ];

        $idProd = (int)($row['idProducto'] ?? 0);
        $codP = trim((string)($row['codigo_producto'] ?? ''));
        $cantTotalProd = (float)($totalesPorProducto["id:$idProd"] ?? $totalesPorProducto["cod:$codP"] ?? $cantidad);
        $precio = obtenerPrecioProductoPorModoYCliente($conn, $producto, $modo, $idCliente, $cantTotalProd);
        $subtotal = round($precio * $cantidad, 2);
        $precio = round($precio, 2);

        if ($conn->query("UPDATE balmanz_carrito_actual SET precio = $precio, subtotal = $subtotal WHERE id = $idItem LIMIT 1")) {
            $updated++;
        }
    }

    return [
        'updated' => $updated,
        'carrito' => obtenerCarritoCentral($conn, $codigoVendedor),
    ];
}

function obtenerCarritosAgrupadosPorVendedor($conn) {
    $result = $conn->query("SELECT c.id, c.id_vendedor, c.codigo_vendedor, c.vendedor_nombre, c.codigo_producto, c.nombre, c.precio, c.cantidad, c.subtotal, c.vendedor, c.pc_origen, c.added_at, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, COALESCE(v.color_hex, '#667EEA') AS vendedor_color, COALESCE(v.icono, 'fa-user-circle') AS vendedor_icono FROM balmanz_carrito_actual c LEFT JOIN productos p ON p.idProducto = (SELECT p2.idProducto FROM productos p2 WHERE (p2.codProd > 0 AND p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) OR (TRIM(COALESCE(p2.cb, '')) <> '' AND TRIM(p2.cb) = c.codigo_producto) ORDER BY (p2.codProd = CAST(c.codigo_producto AS UNSIGNED)) DESC LIMIT 1) LEFT JOIN unidades u ON u.idUnidad = p.idUnidad LEFT JOIN balmanz_vendedores v ON v.id_vendedor = c.id_vendedor WHERE c.estado = 'activo' ORDER BY CAST(c.codigo_vendedor AS UNSIGNED), c.codigo_vendedor ASC, c.added_at ASC");
    $map = [];

    while ($row = $result->fetch_assoc()) {
        $codigo = (string)($row['codigo_vendedor'] ?? 'SIN-CODIGO');
        if (!isset($map[$codigo])) {
            $map[$codigo] = [
                'id_vendedor' => $row['id_vendedor'] ?? null,
                'codigo_vendedor' => $row['codigo_vendedor'] ?? '',
                'vendedor_nombre' => $row['vendedor_nombre'] ?? ($row['vendedor'] ?? 'Sin vendedor'),
                'items' => [],
                'cantidad_total' => 0,
                'total' => 0,
                'items_count' => 0,
                'color_hex' => $row['vendedor_color'] ?? '#667EEA',
                'icono' => escaparIconoVendedor((string)($row['vendedor_icono'] ?? 'fa-user-circle')),
            ];
        }

        $map[$codigo]['items'][] = $row;
        $map[$codigo]['cantidad_total'] += (float)$row['cantidad'];
        $map[$codigo]['total'] += (float)$row['subtotal'];
        $map[$codigo]['items_count'] += 1;
    }

    $grupos = array_values($map);
    foreach ($grupos as &$grupo) {
        $grupo['cantidad_total'] = round($grupo['cantidad_total'], 3);
        $grupo['total'] = round($grupo['total'], 2);
    }

    return $grupos;
}

function extraerDetalleVentaDesdeItemsJson($itemsJson): array {
    $itemsJson = json_decode((string)$itemsJson, true);
    $activos = [];
    $anulados = [];

    if (is_array($itemsJson)) {
        if (isset($itemsJson['activos']) || isset($itemsJson['anulados'])) {
            $activos = is_array($itemsJson['activos'] ?? null) ? $itemsJson['activos'] : [];
            $anulados = is_array($itemsJson['anulados'] ?? null) ? $itemsJson['anulados'] : [];
        } else {
            $activos = $itemsJson;
        }
    }

    return [
        'activos' => $activos,
        'anulados' => $anulados,
    ];
}

function asegurarColumnasVentasDetallesBalmanzMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $cols = obtenerColumnasTablaMysqli($conn, 'balmanz_ventas_detalles');
    if (empty($cols)) {
        return;
    }

    if (!in_array('id_producto', $cols, true)) {
        $alter[] = "ADD COLUMN id_producto INT NULL DEFAULT NULL AFTER codigo_producto, ADD INDEX idx_bvd_id_producto (id_producto)";
    }
    if (!in_array('estado_item', $cols, true)) {
        $alter[] = "ADD COLUMN estado_item VARCHAR(20) NOT NULL DEFAULT 'activo' AFTER vendedor";
    }
    if (!in_array('anulado_at', $cols, true)) {
        $alter[] = "ADD COLUMN anulado_at DATETIME NULL DEFAULT NULL AFTER estado_item";
    }
    if (!in_array('anulado_por_codigo', $cols, true)) {
        $alter[] = "ADD COLUMN anulado_por_codigo VARCHAR(30) NULL DEFAULT NULL AFTER anulado_at";
    }
    if (!in_array('anulado_por_nombre', $cols, true)) {
        $alter[] = "ADD COLUMN anulado_por_nombre VARCHAR(120) NULL DEFAULT NULL AFTER anulado_por_codigo";
    }
    if (!in_array('pc_origen', $cols, true)) {
        $alter[] = "ADD COLUMN pc_origen VARCHAR(80) NULL DEFAULT NULL AFTER anulado_por_nombre";
    }
    if (!in_array('added_at', $cols, true)) {
        $alter[] = "ADD COLUMN added_at DATETIME NULL DEFAULT NULL AFTER pc_origen";
    }
    if (!in_array('unidad', $cols, true)) {
        $alter[] = "ADD COLUMN unidad VARCHAR(20) NULL DEFAULT NULL AFTER added_at";
    }
    if (!in_array('precio_manual', $cols, true)) {
        $alter[] = "ADD COLUMN precio_manual TINYINT(1) NOT NULL DEFAULT 0 AFTER unidad";
    }

    if (!empty($alter)) {
        $conn->query("ALTER TABLE balmanz_ventas_detalles " . implode(', ', $alter));
    }

    $verificada = true;
}

function normalizarItemDetalleVentaBalmanz(array $item, string $estadoDefault = 'activo'): array {
    $estadoDefNorm = strtolower(trim($estadoDefault)) === 'anulado' ? 'anulado' : 'activo';
    $estadoRaw = strtolower(trim((string)($item['estado_item'] ?? $item['estado'] ?? '')));
    $estado = ($estadoRaw === 'anulado' || $estadoDefNorm === 'anulado') ? 'anulado' : 'activo';

    $cantidad = round((float)($item['cantidad'] ?? 0), 3);
    $precio = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
    $subtotal = round((float)($item['subtotal'] ?? ($cantidad * $precio)), 2);
    $idProducto = (int)($item['id_producto'] ?? $item['idProducto'] ?? 0);

    $unRaw = strtoupper(trim((string)($item['unidad'] ?? $item['unidad_simbolo'] ?? $item['simbolo'] ?? '')));
    $idUnidad = (int)($item['idUnidad'] ?? $item['id_unidad'] ?? 0);
    if ($idUnidad === 1 || in_array($unRaw, ['UN', 'U', 'UND', 'UNIDAD', 'UNIDADES', 'U.'], true)) {
        $unidad = 'UN';
    } elseif ($idUnidad === 2 || in_array($unRaw, ['KG', 'KGS', 'KILO', 'KILOS'], true)) {
        $unidad = 'KG';
    } else {
        $unidad = $unRaw;
    }

    return [
        'id' => (int)($item['id'] ?? 0),
        'id_producto' => $idProducto > 0 ? $idProducto : null,
        'idProducto' => $idProducto > 0 ? $idProducto : null,
        'codigo_producto' => trim((string)($item['codigo_producto'] ?? $item['codigo'] ?? '')),
        'nombre' => trim((string)($item['nombre'] ?? $item['producto'] ?? 'Producto')),
        'precio' => $precio,
        'precio_unitario' => $precio,
        'cantidad' => $cantidad,
        'subtotal' => $subtotal,
        'vendedor' => trim((string)($item['vendedor'] ?? $item['vendedor_nombre'] ?? '')),
        'vendedor_nombre' => trim((string)($item['vendedor_nombre'] ?? $item['vendedor'] ?? '')),
        'id_vendedor' => (int)($item['id_vendedor'] ?? $item['idVendedor'] ?? 0),
        'codigo_vendedor' => trim((string)($item['codigo_vendedor'] ?? '')),
        'pc_origen' => trim((string)($item['pc_origen'] ?? '')),
        'added_at' => trim((string)($item['added_at'] ?? '')),
        'unidad' => $unidad,
        'precio_manual' => !empty($item['precio_manual']) ? 1 : 0,
        'estado' => $estado,
        'estado_item' => $estado,
        'anulado_at' => trim((string)($item['anulado_at'] ?? '')),
        'anulado_por_codigo' => trim((string)($item['anulado_por_codigo'] ?? '')),
        'anulado_por_nombre' => trim((string)($item['anulado_por_nombre'] ?? '')),
    ];
}

function obtenerDetalleVentaBalmanzNormalizado(mysqli $conn, string $ventaId, $itemsJsonFallback = ''): array {
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return ['activos' => [], 'anulados' => []];
    }

    asegurarColumnasVentasDetallesBalmanzMysqli($conn);
    $activos = [];
    $anulados = [];
    $res = $conn->query("SELECT bvd.id, bvd.id_producto, bvd.codigo_producto, bvd.nombre, bvd.precio, bvd.cantidad, bvd.subtotal, bvd.vendedor, bvd.id_vendedor, bvd.codigo_vendedor, bvd.estado_item, bvd.anulado_at, bvd.anulado_por_codigo, bvd.anulado_por_nombre, bvd.pc_origen, bvd.added_at, COALESCE(NULLIF(bvd.unidad, ''), UPPER(u.simbolo), 'KG') AS unidad, bvd.precio_manual FROM balmanz_ventas_detalles bvd LEFT JOIN productos p ON p.idProducto = COALESCE(NULLIF(bvd.id_producto, 0), (SELECT p2.idProducto FROM productos p2 WHERE (p2.codProd > 0 AND p2.codProd = CAST(bvd.codigo_producto AS UNSIGNED)) OR (TRIM(COALESCE(p2.cb, '')) <> '' AND TRIM(p2.cb) = bvd.codigo_producto) ORDER BY (p2.codProd = CAST(bvd.codigo_producto AS UNSIGNED)) DESC LIMIT 1)) LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE bvd.venta_id = '$ventaIdSafe' ORDER BY COALESCE(bvd.added_at, bvd.anulado_at, NOW()) ASC, bvd.id ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $item = normalizarItemDetalleVentaBalmanz($row, (string)($row['estado_item'] ?? 'activo'));
            if ($item['cantidad'] <= 0) {
                continue;
            }
            if ($item['estado'] === 'anulado') {
                $anulados[] = $item;
            } else {
                $activos[] = $item;
            }
        }
    }

    if (!empty($activos) || !empty($anulados)) {
        return ['activos' => $activos, 'anulados' => $anulados];
    }

    return extraerDetalleVentaDesdeItemsJson($itemsJsonFallback);
}

function guardarDetalleVentaBalmanzMysqli(mysqli $conn, string $ventaId, array $activos, array $anulados = [], string $vendedorDefault = ''): void {
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        throw new Exception('venta_id invalido para detalle');
    }

    asegurarColumnasVentasDetallesBalmanzMysqli($conn);
    if (!$conn->query("DELETE FROM balmanz_ventas_detalles WHERE venta_id = '$ventaIdSafe'")) {
        throw new Exception('No se pudo limpiar detalle de venta: ' . $conn->error);
    }

    $itemsGuardar = [];
    foreach ($activos as $item) {
        $item['estado'] = 'activo';
        $item['estado_item'] = 'activo';
        $itemsGuardar[] = normalizarItemDetalleVentaBalmanz($item, 'activo');
    }
    foreach ($anulados as $item) {
        $item['estado'] = 'anulado';
        $item['estado_item'] = 'anulado';
        $itemsGuardar[] = normalizarItemDetalleVentaBalmanz($item, 'anulado');
    }

    foreach ($itemsGuardar as $item) {
        if ($item['cantidad'] <= 0) {
            continue;
        }
        $codigo = $conn->real_escape_string($item['codigo_producto']);
        $nombre = $conn->real_escape_string($item['nombre']);
        $precioSql = number_format($item['precio'], 2, '.', '');
        $cantidadSql = number_format($item['cantidad'], 3, '.', '');
        $subtotalSql = number_format($item['subtotal'], 2, '.', '');
        $idVendedor = (int)$item['id_vendedor'];
        $codigoVendedor = $conn->real_escape_string($item['codigo_vendedor']);
        $vendedor = $conn->real_escape_string($item['vendedor'] !== '' ? $item['vendedor'] : $vendedorDefault);
        $estadoItem = $conn->real_escape_string($item['estado']);
        $anuladoAtSql = $item['anulado_at'] !== '' ? "'" . $conn->real_escape_string($item['anulado_at']) . "'" : 'NULL';
        $anuladoPorCodigoSql = $item['anulado_por_codigo'] !== '' ? "'" . $conn->real_escape_string($item['anulado_por_codigo']) . "'" : 'NULL';
        $anuladoPorNombreSql = $item['anulado_por_nombre'] !== '' ? "'" . $conn->real_escape_string($item['anulado_por_nombre']) . "'" : 'NULL';
        $pcOrigenSql = $item['pc_origen'] !== '' ? "'" . $conn->real_escape_string($item['pc_origen']) . "'" : 'NULL';
        $addedAtSql = $item['added_at'] !== '' ? "'" . $conn->real_escape_string($item['added_at']) . "'" : 'NULL';
        $unidadSql = $item['unidad'] !== '' ? "'" . $conn->real_escape_string($item['unidad']) . "'" : 'NULL';
        $precioManualSql = !empty($item['precio_manual']) ? '1' : '0';

        $idProducto = (int)($item['id_producto'] ?? $item['idProducto'] ?? 0);
        if ($idProducto <= 0 && $codigo !== '') {
            $pBuscado = buscarProductoPorCodigoBalmanz($conn, $codigo);
            if ($pBuscado && (int)($pBuscado['idProducto'] ?? 0) > 0) {
                $idProducto = (int)$pBuscado['idProducto'];
            }
        }
        $idProductoSql = $idProducto > 0 ? (string)$idProducto : 'NULL';

        $sql = "INSERT INTO balmanz_ventas_detalles
            (venta_id, id_vendedor, codigo_vendedor, codigo_producto, id_producto, nombre, precio, cantidad, subtotal, vendedor, estado_item, anulado_at, anulado_por_codigo, anulado_por_nombre, pc_origen, added_at, unidad, precio_manual)
            VALUES
            ('$ventaIdSafe', $idVendedor, '$codigoVendedor', '$codigo', $idProductoSql, '$nombre', $precioSql, $cantidadSql, $subtotalSql, '$vendedor', '$estadoItem', $anuladoAtSql, $anuladoPorCodigoSql, $anuladoPorNombreSql, $pcOrigenSql, $addedAtSql, $unidadSql, $precioManualSql)";
        if (!$conn->query($sql)) {
            throw new Exception('No se pudo guardar detalle de venta: ' . $conn->error);
        }
    }
}

function obtenerEstadoCuentaClienteMysqli(mysqli $conn, int $idCliente): ?array {
    $idCliente = (int)$idCliente;
    if ($idCliente <= 0) {
        return null;
    }

    asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
    asegurarColumnaActivoClientesMysqli($conn);
    asegurarColumnaTipoCtaCteClientesMysqli($conn);
    asegurarColumnasClienteFiscalesMysqli($conn);

    $res = $conn->query("SELECT idCliente, nombre, telefono, ctaCte, COALESCE(tipoCtaCte, 'normal') AS tipoCtaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE idCliente = $idCliente LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return null;
    }

    $row = $res->fetch_assoc();
    $saldo = round((float)($row['saldoCtaCte'] ?? 0), 2);
    $limiteSaldoDeudor = max(0, round((float)($row['limiteSaldoDeudor'] ?? 0), 2));
    $disponibleSaldoDeudor = $limiteSaldoDeudor > 0 ? round($limiteSaldoDeudor - $saldo, 2) : null;
    $excedeLimiteSaldoDeudor = $limiteSaldoDeudor > 0 && $saldo > ($limiteSaldoDeudor + 0.001);
    $nivelSaldoDeudor = 'sin_limite';
    if ($limiteSaldoDeudor > 0) {
        if ($excedeLimiteSaldoDeudor) {
            $nivelSaldoDeudor = 'excedido';
        } elseif ($saldo >= ($limiteSaldoDeudor * 0.85)) {
            $nivelSaldoDeudor = 'alto';
        } else {
            $nivelSaldoDeudor = 'ok';
        }
    }

    $tipoCta = ($row['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal';
    $labelCta = ($tipoCta === 'reparto' ? 'Cuenta corriente de reparto' : 'Cuenta corriente normal');
    $estadoTexto = ((int)($row['ctaCte'] ?? 0) === 1 ? $labelCta : 'Sin cuenta corriente');
    if ((int)($row['ctaCte'] ?? 0) === 1) {
        if ($limiteSaldoDeudor > 0) {
            $estadoTexto .= ' · Límite $' . number_format($limiteSaldoDeudor, 2, '.', '');
        } else {
            $estadoTexto .= ' · Sin límite';
        }
    }

    return [
        'idCliente' => (int)($row['idCliente'] ?? 0),
        'nombre' => (string)($row['nombre'] ?? ''),
        'telefono' => (string)($row['telefono'] ?? ''),
        'ctaCte' => (int)($row['ctaCte'] ?? 0),
        'tipoCtaCte' => $tipoCta,
        'saldoCtaCte' => $saldo,
        'limiteSaldoDeudor' => $limiteSaldoDeudor,
        'disponibleSaldoDeudor' => $disponibleSaldoDeudor,
        'excedeLimiteSaldoDeudor' => $excedeLimiteSaldoDeudor,
        'nivelSaldoDeudor' => $nivelSaldoDeudor,
        'estadoTexto' => $estadoTexto,
    ];
}

function obtenerSaldosCtaCteParaTicketMysqli(mysqli $conn, int $idCliente, string $ventaId = '', float $montoCargoHint = 0.0, float $montoBajaHint = 0.0): array {
    $estado = $idCliente > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idCliente) : null;
    $ctaActiva = $estado && (int)($estado['ctaCte'] ?? 0) === 1;
    $saldoActual = $estado ? round((float)($estado['saldoCtaCte'] ?? 0), 2) : 0.0;

    $debeVenta = 0.0;
    $haberVenta = 0.0;
    $idMovMaxEstaVenta = 0;
    $idCampoCta = 'idMovimiento';
    $tieneTabla = false;

    $ventaId = trim($ventaId);
    if ($idCliente > 0 && $ventaId !== '') {
        $tablaExiste = $conn->query("SHOW TABLES LIKE 'ctacte'");
        $tieneTabla = $tablaExiste && $tablaExiste->num_rows > 0;
        if ($tieneTabla) {
            asegurarColumnasDetalleCtaCteMysqli($conn);
            $colsCta = [];
            $resCols = $conn->query("SHOW COLUMNS FROM ctacte");
            while ($resCols && ($col = $resCols->fetch_assoc())) {
                $colsCta[] = (string)($col['Field'] ?? '');
            }
            $idCampoCta = in_array('idMovimiento', $colsCta, true) ? 'idMovimiento' : (in_array('id', $colsCta, true) ? 'id' : 'idMovimiento');
            if (in_array('referencia', $colsCta, true)) {
                $ventaIdSafe = $conn->real_escape_string($ventaId);
                $resMov = $conn->query("SELECT COALESCE(SUM(debe),0) AS debe, COALESCE(SUM(haber),0) AS haber, MAX(`$idCampoCta`) AS idMax
                    FROM ctacte
                    WHERE idCliente = $idCliente AND referencia = '$ventaIdSafe'");
                if ($resMov && ($rowMov = $resMov->fetch_assoc())) {
                    $debeVenta = round((float)($rowMov['debe'] ?? 0), 2);
                    $haberVenta = round((float)($rowMov['haber'] ?? 0), 2);
                    $idMovMaxEstaVenta = (int)($rowMov['idMax'] ?? 0);
                }
            }
        }
    }

    $netoVenta = round($debeVenta - $haberVenta, 2);
    if (abs($netoVenta) < 0.001) {
        $netoVenta = round($montoCargoHint - $montoBajaHint, 2);
    }

    $nuevo = $saldoActual;
    if ($tieneTabla && $idMovMaxEstaVenta > 0) {
        $resPost = $conn->query("SELECT COALESCE(SUM(debe),0) AS debe, COALESCE(SUM(haber),0) AS haber
            FROM ctacte
            WHERE idCliente = $idCliente AND `$idCampoCta` > $idMovMaxEstaVenta");
        if ($resPost && ($rowPost = $resPost->fetch_assoc())) {
            $debePost = round((float)($rowPost['debe'] ?? 0), 2);
            $haberPost = round((float)($rowPost['haber'] ?? 0), 2);
            $nuevo = round($saldoActual - $debePost + $haberPost, 2);
        }
    }

    $anterior = round($nuevo - $netoVenta, 2);
    $mostrar = $ctaActiva || abs($netoVenta) >= 0.001 || $idMovMaxEstaVenta > 0;

    return [
        'cta_activa' => $ctaActiva,
        'mostrar' => $mostrar,
        'saldo_cta_cte_anterior' => $mostrar ? $anterior : null,
        'saldo_cta_cte_nuevo' => $mostrar ? $nuevo : null,
        'estado' => $estado,
    ];
}

function asegurarColumnaLimiteSaldoDeudorClientesMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'limiteSaldoDeudor'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN limiteSaldoDeudor DOUBLE NOT NULL DEFAULT 0 AFTER saldoCtaCte");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

function asegurarColumnaActivoClientesMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'activo'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER fechaAlta");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

function asegurarColumnaTipoCtaCteClientesMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'tipoCtaCte'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN tipoCtaCte VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER ctaCte");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

/**
 * Asegura que la tabla ctacte_proveedores y las columnas ctaCte, saldoCtaCte,
 * limiteSaldoAcreedor existan en la tabla proveedores.
 */
function asegurarCtaCteProveedoresMysqli(mysqli $conn): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    // Columnas en proveedores
    foreach (['ctaCte TINYINT(1) NOT NULL DEFAULT 0', 'saldoCtaCte DECIMAL(14,2) NOT NULL DEFAULT 0.00', 'limiteSaldoAcreedor DECIMAL(14,2) NOT NULL DEFAULT 0.00'] as $colDef) {
        $colName = explode(' ', $colDef)[0];
        $chk = $conn->query("SHOW COLUMNS FROM proveedores LIKE '$colName'");
        if ($chk && $chk->num_rows === 0) {
            $conn->query("ALTER TABLE proveedores ADD COLUMN $colDef");
        }
    }

    // Tabla de movimientos
    $conn->query("CREATE TABLE IF NOT EXISTS ctacte_proveedores (
        idMovimiento   INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        debe           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        haber          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        id_lote        INT(11) DEFAULT NULL,
        id_usuario     INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $verificado = true;
}

function enriquecerLotesConPagoProveedor(mysqli $conn, array $lotes): array {
    if (empty($lotes)) {
        return $lotes;
    }
    asegurarCtaCteProveedoresMysqli($conn);
    $ids = [];
    foreach ($lotes as $lote) {
        $idL = (int)($lote['idLote'] ?? $lote['id_lote'] ?? 0);
        if ($idL > 0) {
            $ids[$idL] = $idL;
        }
    }
    if (empty($ids)) {
        return $lotes;
    }
    $idsSql = implode(',', array_map('intval', array_values($ids)));
    $pagos = [];
    $resMov = $conn->query("SELECT id_lote, debe, haber, concepto FROM ctacte_proveedores WHERE id_lote IN ($idsSql) ORDER BY idMovimiento ASC");
    while ($resMov && ($row = $resMov->fetch_assoc())) {
        $idL = (int)($row['id_lote'] ?? 0);
        if ($idL > 0 && !isset($pagos[$idL])) {
            $pagos[$idL] = $row;
        }
    }
    foreach ($lotes as &$lote) {
        $idL = (int)($lote['idLote'] ?? $lote['id_lote'] ?? 0);
        $mov = $pagos[$idL] ?? null;
        $metodo = '';
        $metodoLabel = '';
        if ($mov) {
            $debe = (float)($mov['debe'] ?? 0);
            $haber = (float)($mov['haber'] ?? 0);
            $concepto = (string)($mov['concepto'] ?? '');
            if ($debe > 0.009 && abs($debe - $haber) < 0.01) {
                $metodo = 'efectivo';
                $metodoLabel = 'Efectivo';
            } elseif ($debe > 0.009 && $haber < 0.01) {
                $metodo = 'ctacte';
                $metodoLabel = 'Cuenta corriente';
            } elseif (stripos($concepto, 'Efectivo') !== false) {
                $metodo = 'efectivo';
                $metodoLabel = 'Efectivo';
            }
        }
        $lote['metodoPago'] = $metodo;
        $lote['metodoPagoLabel'] = $metodoLabel;
        $lote['metodo_pago_proveedor'] = $metodo;
    }
    unset($lote);
    return $lotes;
}

function obtenerSaldosCtaCteLoteProveedorMysqli(mysqli $conn, int $idLote, int $idProveedor): array
{
    asegurarCtaCteProveedoresMysqli($conn);
    $out = [
        'saldo_anterior' => null,
        'saldo_nuevo' => null,
        'cargo' => 0.0,
        'metodo' => '',
    ];
    if ($idLote <= 0 || $idProveedor <= 0) {
        return $out;
    }

    $resMov = $conn->query("SELECT idMovimiento, debe, haber
        FROM ctacte_proveedores
        WHERE id_lote = $idLote AND idProveedor = $idProveedor
        ORDER BY idMovimiento ASC
        LIMIT 1");
    $mov = $resMov ? $resMov->fetch_assoc() : null;
    if (!$mov) {
        $resP = $conn->query("SELECT COALESCE(saldoCtaCte,0) AS saldo FROM proveedores WHERE idProveedor = $idProveedor LIMIT 1");
        $rowP = $resP ? $resP->fetch_assoc() : null;
        if ($rowP) {
            $saldo = round((float)($rowP['saldo'] ?? 0), 2);
            $out['saldo_anterior'] = $saldo;
            $out['saldo_nuevo'] = $saldo;
        }
        return $out;
    }

    $idMov = (int)($mov['idMovimiento'] ?? 0);
    $debe = round((float)($mov['debe'] ?? 0), 2);
    $haber = round((float)($mov['haber'] ?? 0), 2);
    $out['cargo'] = $debe;
    if ($debe > 0.009 && abs($debe - $haber) < 0.01) {
        $out['metodo'] = 'efectivo';
    } elseif ($debe > 0.009 && $haber < 0.01) {
        $out['metodo'] = 'ctacte';
    }

    $saldoNuevo = 0.0;
    if ($idMov > 0) {
        $resNuevo = $conn->query("SELECT ROUND(COALESCE(SUM(haber - debe),0), 2) AS saldo
            FROM ctacte_proveedores
            WHERE idProveedor = $idProveedor AND idMovimiento <= $idMov");
        $rowNuevo = $resNuevo ? $resNuevo->fetch_assoc() : null;
        $saldoNuevo = round((float)($rowNuevo['saldo'] ?? 0), 2);
    }
    $out['saldo_nuevo'] = $saldoNuevo;
    $out['saldo_anterior'] = round($saldoNuevo - ($haber - $debe), 2);
    return $out;
}

function asegurarTablaPagosProveedoresMysqli(mysqli $conn): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS pagos_proveedores (
        idPago         INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        monto          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        metodo_pago    VARCHAR(100) DEFAULT 'Efectivo',
        id_usuario     INT(11) DEFAULT NULL,
        nombre_usuario VARCHAR(150) DEFAULT NULL,
        id_turno_admin INT(11) DEFAULT NULL,
        id_turno_caja  INT(11) DEFAULT NULL,
        id_movimiento_caja INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idPago),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_turno_admin (id_turno_admin),
        INDEX idx_turno_caja (id_turno_caja),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $cols = [];
    $resCols = $conn->query("SHOW COLUMNS FROM pagos_proveedores");
    while ($resCols && ($row = $resCols->fetch_assoc())) {
        $cols[(string)($row['Field'] ?? '')] = true;
    }
    if (!isset($cols['id_turno_admin'])) {
        $conn->query("ALTER TABLE pagos_proveedores ADD COLUMN id_turno_admin INT(11) DEFAULT NULL AFTER nombre_usuario");
    }
    if (!isset($cols['id_turno_caja'])) {
        $conn->query("ALTER TABLE pagos_proveedores ADD COLUMN id_turno_caja INT(11) DEFAULT NULL AFTER id_turno_admin");
    }
    if (!isset($cols['id_movimiento_caja'])) {
        $conn->query("ALTER TABLE pagos_proveedores ADD COLUMN id_movimiento_caja INT(11) DEFAULT NULL AFTER id_turno_caja");
    }

    $verificado = true;
}

function etiquetaTipoMovimientoCtaCteProveedor(float $debe, float $haber, int $idLote = 0, string $concepto = ''): string {
    if ($debe > 0.001 && $haber <= 0.001) {
        return ($idLote > 0 || stripos($concepto, 'lote #') !== false) ? 'Ingreso mercadería' : 'Cargo';
    }
    if ($haber > 0.001 && $debe <= 0.001) {
        return 'Pago';
    }
    if ($debe > 0.001 && $haber > 0.001) {
        return 'Ingreso y pago';
    }
    return 'Ajuste';
}

function asegurarMetodoCuentaCorrienteMysqli(mysqli $conn): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $res = $conn->query("SELECT id_metodo_pago, codigo, nombre, activo FROM balmanz_metodos_pago
                        WHERE LOWER(codigo) IN ('cuenta_corriente','cta_cte','cuentacorriente')
                           OR LOWER(nombre) LIKE '%cuenta corriente%'
                        ORDER BY id_metodo_pago ASC LIMIT 1");

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $idMetodo = (int)($row['id_metodo_pago'] ?? 0);
        if ($idMetodo > 0) {
            $conn->query("UPDATE balmanz_metodos_pago
                         SET codigo = 'cuenta_corriente',
                             nombre = 'Cuenta corriente',
                             activo = 1,
                             requiere_referencia = 0,
                             permite_vuelto = 0,
                             color_hex = '#7c3aed'
                         WHERE id_metodo_pago = $idMetodo");
            $verificado = true;
            return;
        }
    }

    $orden = 100;
    $resMax = $conn->query("SELECT COALESCE(MAX(orden_visual), 0) AS max_orden FROM balmanz_metodos_pago");
    if ($resMax && $resMax->num_rows > 0) {
        $orden = (int)($resMax->fetch_assoc()['max_orden'] ?? 0) + 10;
    }

    $conn->query("INSERT INTO balmanz_metodos_pago (codigo, nombre, requiere_referencia, permite_vuelto, color_hex, orden_visual, activo)
                  VALUES ('cuenta_corriente', 'Cuenta corriente', 0, 0, '#7c3aed', $orden, 1)");

    $verificado = true;
}

function asegurarMetodoMercadoPagoMysqli(mysqli $conn): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $res = $conn->query("SELECT id_metodo_pago, codigo, nombre, activo FROM balmanz_metodos_pago
                        WHERE LOWER(codigo) IN ('mercadopago','mercado_pago','mp')
                           OR LOWER(nombre) LIKE '%mercado pago%'
                        ORDER BY id_metodo_pago ASC LIMIT 1");

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $idMetodo = (int)($row['id_metodo_pago'] ?? 0);
        if ($idMetodo > 0) {
            $conn->query("UPDATE balmanz_metodos_pago
                         SET codigo = 'mercadopago',
                             nombre = 'MercadoPago',
                             activo = 1,
                             requiere_referencia = 1,
                             permite_vuelto = 0,
                             color_hex = '#009ee3'
                         WHERE id_metodo_pago = $idMetodo");
            $verificado = true;
            return;
        }
    }

    $orden = 100;
    $resMax = $conn->query("SELECT COALESCE(MAX(orden_visual), 0) AS max_orden FROM balmanz_metodos_pago");
    if ($resMax && $resMax->num_rows > 0) {
        $orden = (int)($resMax->fetch_assoc()['max_orden'] ?? 0) + 5;
    }

    $conn->query("INSERT INTO balmanz_metodos_pago (codigo, nombre, requiere_referencia, permite_vuelto, color_hex, orden_visual, activo)
                  VALUES ('mercadopago', 'MercadoPago', 1, 0, '#009ee3', $orden, 1)");

    $verificado = true;
}

function recotizarVentaPendienteBalmanz(mysqli $conn, string $ventaId, int $idCliente, string $modoVenta): array {
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return ['success' => false, 'error' => 'venta_id invÃƒÂ¡lido'];
    }

    $modoFinal = normalizarModoVentaServidor($modoVenta);
    $detalleVenta = $conn->query("SELECT items_json, total_pagado, estado_cobro, id_cliente, nombre_cliente, modo_venta, id_pedido_prep FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    if (!$detalleVenta || $detalleVenta->num_rows === 0) {
        return ['success' => false, 'error' => 'Venta no encontrada'];
    }

    $venta = $detalleVenta->fetch_assoc();
    $idPedidoPrepVenta = (int)($venta['id_pedido_prep'] ?? 0);
    if ($idPedidoPrepVenta > 0 && ($idCliente <= 0 || $modoFinal !== 'mayorista')) {
        $resPedidoMeta = $conn->query("SELECT idCliente, nombreCliente, tipoPrecio FROM pedidos_preparacion WHERE idPedidoPrep = $idPedidoPrepVenta LIMIT 1");
        if ($resPedidoMeta && $resPedidoMeta->num_rows > 0) {
            $pedidoMeta = $resPedidoMeta->fetch_assoc();
            $idClientePedido = (int)($pedidoMeta['idCliente'] ?? 0);
            if ($idClientePedido > 0 && $idCliente <= 0) {
                $idCliente = $idClientePedido;
            }
            $tipoPrecioPedido = strtolower(trim((string)($pedidoMeta['tipoPrecio'] ?? '')));
            $modoFinal = 'minorista';

            $nombreClientePedido = $conn->real_escape_string(trim((string)($pedidoMeta['nombreCliente'] ?? '')));
            $modoFinalSql = $conn->real_escape_string($modoFinal);
            $idClienteSql = $idCliente > 0 ? (string)$idCliente : 'NULL';
            $nombreClienteSql = $nombreClientePedido !== '' ? "'$nombreClientePedido'" : 'NULL';
            $conn->query("UPDATE balmanz_ventas
                          SET id_cliente = $idClienteSql,
                              nombre_cliente = COALESCE($nombreClienteSql, nombre_cliente),
                              modo_venta = '$modoFinalSql'
                          WHERE venta_id = '$ventaIdSafe'");
        }
    }

    $resExistDet = $conn->query("SELECT id FROM balmanz_ventas_detalles WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    $tieneDetalleExistente = ($resExistDet && $resExistDet->num_rows > 0);

    if ($idPedidoPrepVenta > 0) {
        require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
        $resMetaVenta = $conn->query("SELECT id_vendedor_cierre, vendedor_cierre FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
        $idCajeroSync = 0;
        $nombreCajeroSync = 'Cajero';
        if ($resMetaVenta && $resMetaVenta->num_rows > 0) {
            $metaVenta = $resMetaVenta->fetch_assoc();
            $idCajeroSync = (int)($metaVenta['id_vendedor_cierre'] ?? 0);
            $nombreCajeroSync = trim((string)($metaVenta['vendedor_cierre'] ?? 'Cajero'));
            if ($nombreCajeroSync === '') {
                $nombreCajeroSync = 'Cajero';
            }
        }
        $sync = pedidosPrepSincronizarBalmanzVentaMysqli($conn, $ventaIdSafe, $idPedidoPrepVenta, $idCajeroSync, $nombreCajeroSync);
        if (!empty($sync['success'])) {
            return $sync;
        }
    }

    $detalle = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaIdSafe, $venta['items_json'] ?? '');
    $activos = is_array($detalle['activos'] ?? null) ? $detalle['activos'] : [];
    $anulados = is_array($detalle['anulados'] ?? null) ? $detalle['anulados'] : [];

    $cantidadTotal = 0.0;
    $total = 0.0;
    $preciosPorCodigo = [];
    $preciosPorProducto = [];

    $totalesPorProducto = [];
    foreach ($activos as $item) {
        $idP = (int)($item['id_producto'] ?? $item['idProducto'] ?? 0);
        $cItem = trim((string)($item['codigo_producto'] ?? $item['codigo'] ?? ''));
        $cNum = (int)ltrim($cItem, '0');
        $key = $idP > 0 ? "id:$idP" : ($cNum > 0 ? "num:$cNum" : "cod:$cItem");
        $totalesPorProducto[$key] = ($totalesPorProducto[$key] ?? 0.0) + (float)($item['cantidad'] ?? 0);
    }

    foreach ($activos as $idx => $item) {
        $codigoItem = trim((string)($item['codigo_producto'] ?? $item['codigo'] ?? ''));
        $codigoNum = (int)ltrim($codigoItem, '0');
        $idProductoItem = (int)($item['id_producto'] ?? $item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        $precioManual = !empty($item['precio_manual']);
        if ($cantidad < 0) {
            $cantidad = 0;
        }

        $precioActual = (float)($item['precio'] ?? $item['precio_unitario'] ?? 0);
        $precioNuevo = $precioActual;
        $producto = null;

        if ($idProductoItem > 0) {
            $prodRes = $conn->query("SELECT p.idProducto, p.codProd, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta,
                                     COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1,
                                     COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                                     COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2,
                                     COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                                     COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3,
                                     COALESCE(p.precioMayorista3,0) AS precioMayorista3
                                     FROM productos p
                                     WHERE p.activo = 1 AND p.idProducto = $idProductoItem
                                     LIMIT 1");
            if ($prodRes && $prodRes->num_rows > 0) {
                $producto = $prodRes->fetch_assoc();
            }
        }

        if (!$producto && $codigoItem !== '') {
            $producto = buscarProductoPorCodigoBalmanz($conn, $codigoItem);
            if (!$producto && $codigoNum > 0) {
                $prodRes2 = $conn->query("SELECT p.idProducto, p.codProd, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta,
                                         COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1,
                                         COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                                         COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2,
                                         COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                                         COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3,
                                         COALESCE(p.precioMayorista3,0) AS precioMayorista3
                                         FROM productos p
                                         WHERE p.activo = 1 AND p.codProd = $codigoNum
                                         LIMIT 1");
                if ($prodRes2 && $prodRes2->num_rows > 0) {
                    $producto = $prodRes2->fetch_assoc();
                }
            }
        }

        if ($producto && !$precioManual) {
            $idProductoItem = (int)($producto['idProducto'] ?? $idProductoItem);
            $cantTotalProd = (float)($totalesPorProducto["id:$idProductoItem"] ?? $totalesPorProducto["num:" . ((int)($producto['codProd'] ?? 0))] ?? $totalesPorProducto["cod:$codigoItem"] ?? $cantidad);
            $precioNuevo = obtenerPrecioProductoPorModoYCliente($conn, $producto, $modoFinal, $idCliente, $cantTotalProd);
        }

        $subtotalNuevo = round($precioNuevo * $cantidad, 2);
        $activos[$idx]['precio'] = round($precioNuevo, 2);
        $activos[$idx]['precio_unitario'] = round($precioNuevo, 2);
        $activos[$idx]['subtotal'] = $subtotalNuevo;
        if ($idProductoItem > 0) {
            $activos[$idx]['idProducto'] = $idProductoItem;
            $activos[$idx]['id_producto'] = $idProductoItem;
        }

        $idDetalleRow = (int)($item['id'] ?? 0);
        if ($idDetalleRow > 0) {
            $precioSql = number_format($precioNuevo, 2, '.', '');
            $subSql = number_format($subtotalNuevo, 2, '.', '');
            $setProdSql = ($idProductoItem > 0) ? ", id_producto = $idProductoItem" : "";
            $conn->query("UPDATE balmanz_ventas_detalles
                         SET precio = $precioSql,
                             subtotal = $subSql$setProdSql
                         WHERE id = $idDetalleRow");
        }

        $cantidadTotal += $cantidad;
        $total += $subtotalNuevo;
    }

    $total = round($total, 2);
    $cantidadTotal = round($cantidadTotal, 3);
    $totalPagado = round((float)($venta['total_pagado'] ?? 0), 2);
    $saldoPendiente = max(0, round($total - $totalPagado, 2));
    $estadoCobroActual = strtolower(trim((string)($venta['estado_cobro'] ?? 'pendiente')));
    $estadoCobroNuevo = $estadoCobroActual;
    if ($estadoCobroActual !== 'pagado') {
        if ($totalPagado <= 0) {
            $estadoCobroNuevo = 'pendiente';
        } else {
            $estadoCobroNuevo = $saldoPendiente <= 0.001 ? 'pagado' : 'parcial';
        }
    }

    $totalSql = number_format($total, 2, '.', '');
    $cantSql = number_format($cantidadTotal, 3, '.', '');
    $saldoSql = number_format($saldoPendiente, 2, '.', '');
    $itemsCount = count($activos);
    $estadoCobroSql = $conn->real_escape_string($estadoCobroNuevo);

    $okVenta = $conn->query("UPDATE balmanz_ventas
        SET items_count = $itemsCount,
            cantidad_total = $cantSql,
            total = $totalSql,
            saldo_pendiente = $saldoSql,
            estado_cobro = '$estadoCobroSql',
            items_json = ''
        WHERE venta_id = '$ventaIdSafe'");

    if (!$okVenta) {
        return ['success' => false, 'error' => 'No se pudo recotizar venta: ' . $conn->error];
    }

    return [
        'success' => true,
        'total' => $total,
        'saldo_pendiente' => $saldoPendiente,
        'items_count' => $itemsCount,
        'cantidad_total' => $cantidadTotal,
        'estado_cobro' => $estadoCobroNuevo,
        'activos' => $activos,
        'anulados' => $anulados,
    ];
}

function asegurarTablaCambiosVentaPendienteMysqli(mysqli $conn): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_venta_cambios (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        venta_id VARCHAR(32) NOT NULL,
        numero_venta INT NOT NULL DEFAULT 0,
        id_cajero INT NOT NULL DEFAULT 0,
        nombre_cajero VARCHAR(120) NOT NULL DEFAULT '',
        codigo_vendedor VARCHAR(30) NOT NULL DEFAULT '',
        tipo_cambio VARCHAR(20) NOT NULL,
        item_indice INT NULL,
        item_codigo VARCHAR(40) NOT NULL DEFAULT '',
        item_nombre VARCHAR(255) NOT NULL DEFAULT '',
        detalle_anterior LONGTEXT NULL,
        detalle_nuevo LONGTEXT NULL,
        motivo VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_venta_id (venta_id),
        KEY idx_cajero (id_cajero),
        KEY idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $verificado = true;
}

function registrarCambioVentaPendienteMysqli(mysqli $conn, array $venta, string $tipoCambio, array $anterior = [], array $nuevo = [], string $motivo = '', int $indice = null): void {
    asegurarTablaCambiosVentaPendienteMysqli($conn);

    $ventaId = trim((string)($venta['venta_id'] ?? ''));
    if ($ventaId === '') {
        return;
    }

    $numeroVenta = (int)($venta['id'] ?? $venta['numero_venta'] ?? 0);
    $idCajero = (int)($venta['reservado_por_cajero_id'] ?? 0);
    $nombreCajero = trim((string)($venta['reservado_por_cajero_nombre'] ?? ''));
    $codigoVendedor = trim((string)($venta['codigo_vendedor_cierre'] ?? ''));
    $codigoItem = trim((string)($anterior['codigo_producto'] ?? $nuevo['codigo_producto'] ?? ''));
    $nombreItem = trim((string)($anterior['nombre'] ?? $nuevo['nombre'] ?? ''));

    $detalleAnterior = !empty($anterior) ? $conn->real_escape_string(json_encode($anterior, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') : '';
    $detalleNuevo = !empty($nuevo) ? $conn->real_escape_string(json_encode($nuevo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') : '';
    $tipoCambio = $conn->real_escape_string($tipoCambio);
    $motivo = trim($motivo);
    $motivoSql = $motivo !== '' ? "'" . $conn->real_escape_string($motivo) . "'" : 'NULL';
    $indiceSql = $indice === null ? 'NULL' : (string)(int)$indice;

    $conn->query("INSERT INTO balmanz_venta_cambios
        (venta_id, numero_venta, id_cajero, nombre_cajero, codigo_vendedor, tipo_cambio, item_indice, item_codigo, item_nombre, detalle_anterior, detalle_nuevo, motivo)
        VALUES (
            '" . $conn->real_escape_string($ventaId) . "',
            $numeroVenta,
            $idCajero,
            '" . $conn->real_escape_string($nombreCajero) . "',
            '" . $conn->real_escape_string($codigoVendedor) . "',
            '$tipoCambio',
            $indiceSql,
            '" . $conn->real_escape_string($codigoItem) . "',
            '" . $conn->real_escape_string($nombreItem) . "',
            " . ($detalleAnterior !== '' ? "'" . $detalleAnterior . "'" : 'NULL') . ",
            " . ($detalleNuevo !== '' ? "'" . $detalleNuevo . "'" : 'NULL') . ",
            $motivoSql
        )");
}

function obtenerVentaPendienteActivoYAnulados(mysqli $conn, string $ventaId): ?array {
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return null;
    }

    $res = $conn->query("SELECT * FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return null;
    }

    $venta = $res->fetch_assoc();
    $detalle = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaIdSafe, $venta['items_json'] ?? '');
    $activos = is_array($detalle['activos'] ?? null) ? $detalle['activos'] : [];
    $anulados = is_array($detalle['anulados'] ?? null) ? $detalle['anulados'] : [];

    $venta['activos'] = $activos;
    $venta['anulados'] = $anulados;
    return $venta;
}

function guardarVentaPendienteActualizada(mysqli $conn, array $venta, array $activos, array $anulados, string $modoVenta, int $idCliente = 0, string $nombreCliente = ''): array {
    $ventaIdSafe = $conn->real_escape_string(trim((string)($venta['venta_id'] ?? '')));
    if ($ventaIdSafe === '') {
        return ['success' => false, 'error' => 'venta_id invÃƒÂ¡lido'];
    }

    $total = 0.0;
    $cantidadTotal = 0.0;
    $activosNormalizados = [];
    foreach ($activos as $item) {
        $cantidad = round((float)($item['cantidad'] ?? 0), 3);
        $precio = round((float)($item['precio'] ?? 0), 2);
        $subtotal = round((float)($item['subtotal'] ?? ($cantidad * $precio)), 2);
        if ($cantidad <= 0 || $precio < 0) {
            continue;
        }
        $item['cantidad'] = $cantidad;
        $item['precio'] = $precio;
        $item['subtotal'] = $subtotal;
        $activosNormalizados[] = $item;
        $cantidadTotal += $cantidad;
        $total += $subtotal;
    }

    $cantidadTotal = round($cantidadTotal, 3);
    $total = round($total, 2);
    $totalPagado = round((float)($venta['total_pagado'] ?? 0), 2);
    $saldoPendiente = max(0, round($total - $totalPagado, 2));
    $estadoCobroActual = strtolower(trim((string)($venta['estado_cobro'] ?? 'pendiente')));
    $estadoCobroNuevo = $estadoCobroActual === 'pagado' ? 'pagado' : ($totalPagado <= 0 ? 'pendiente' : ($saldoPendiente <= 0.001 ? 'pagado' : 'parcial'));

    $modoFinal = normalizarModoVentaServidor($modoVenta);
    $totalSql = number_format($total, 2, '.', '');
    $cantSql = number_format($cantidadTotal, 3, '.', '');
    $saldoSql = number_format($saldoPendiente, 2, '.', '');
    $itemsCount = count($activosNormalizados);
    $estadoCobroSql = $conn->real_escape_string($estadoCobroNuevo);
    $idClienteSql = $idCliente > 0 ? (string)$idCliente : 'NULL';
    $nombreClienteSql = trim($nombreCliente) !== '' ? "'" . $conn->real_escape_string(trim($nombreCliente)) . "'" : 'NULL';

    $okVenta = $conn->query("UPDATE balmanz_ventas
        SET id_cliente = $idClienteSql,
            nombre_cliente = COALESCE($nombreClienteSql, nombre_cliente),
            modo_venta = '" . $conn->real_escape_string($modoFinal) . "',
            items_count = $itemsCount,
            cantidad_total = $cantSql,
            total = $totalSql,
            saldo_pendiente = $saldoSql,
            estado_cobro = '$estadoCobroSql',
            items_json = ''
        WHERE venta_id = '$ventaIdSafe'");

    if (!$okVenta) {
        return ['success' => false, 'error' => 'No se pudo actualizar la venta: ' . $conn->error];
    }

    try {
        guardarDetalleVentaBalmanzMysqli($conn, $ventaIdSafe, $activosNormalizados, $anulados, (string)($venta['vendedor_cierre'] ?? ''));
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }

    return [
        'success' => true,
        'venta_id' => $ventaIdSafe,
        'total' => $total,
        'saldo_pendiente' => $saldoPendiente,
        'items_count' => $itemsCount,
        'cantidad_total' => $cantidadTotal,
        'estado_cobro' => $estadoCobroNuevo,
        'activos' => $activosNormalizados,
        'anulados' => array_values($anulados),
        'modo_venta' => $modoFinal,
    ];
}

function normalizarCodigoProductoVisibleBalmanz($cb, $codProd): string {
    // En cajero/venta directa el código visible es codProd (PLU interno), no cb.
    return (string)max(0, (int)$codProd);
}

function sqlExpresionCodigoProductoVisibleBalmanz(string $aliasProducto = 'p'): string {
    $p = preg_replace('/[^a-zA-Z0-9_]/', '', $aliasProducto) ?: 'p';
    // Evitar LPAD(...,3,...) que trunca códigos > 999.
    return "CAST($p.codProd AS CHAR)";
}

function sqlWhereProductoPorCodigoBalmanz(mysqli $conn, string $codigo, string $aliasProducto = 'p'): array {
    $p = preg_replace('/[^a-zA-Z0-9_]/', '', $aliasProducto) ?: 'p';
    $codigo = trim($codigo);
    $codigoEsc = $conn->real_escape_string($codigo);
    $codigoNum = (int)ltrim($codigo, '0');
    $whereParts = [];
    if ($codigoNum > 0) {
        $whereParts[] = "$p.codProd = $codigoNum";
    }
    $whereParts[] = "CAST($p.codProd AS CHAR) = '$codigoEsc'";
    // cb/barcode como respaldo (sin priorizar sobre codProd).
    $whereParts[] = "(TRIM(COALESCE($p.cb, '')) <> '' AND (
        TRIM($p.cb) = '$codigoEsc'
        OR CAST(TRIM($p.cb) AS UNSIGNED) = $codigoNum
    ))";
    $where = implode(' OR ', $whereParts);
    $order = "CASE
        WHEN $p.codProd = $codigoNum THEN 0
        WHEN CAST($p.codProd AS CHAR) = '$codigoEsc' THEN 0
        WHEN TRIM(COALESCE($p.cb, '')) <> '' AND (
            TRIM($p.cb) = '$codigoEsc' OR CAST(TRIM($p.cb) AS UNSIGNED) = $codigoNum
        ) THEN 1
        ELSE 2
    END";
    return ['where' => $where, 'order' => $order, 'codigo_num' => $codigoNum, 'codigo_esc' => $codigoEsc];
}

function enriquecerProductoCodigoBalmanz(array $producto): array {
    $cb = trim((string)($producto['cb'] ?? ''));
    $codProd = (int)($producto['codProd'] ?? 0);
    if ($codProd <= 0 && isset($producto['codigo'])) {
        $codProd = (int)$producto['codigo'];
    }
    $producto['codProd'] = $codProd;
    $producto['cb'] = $cb;
    $producto['codigo'] = normalizarCodigoProductoVisibleBalmanz($cb, $codProd);
    $producto['peso_por_unidad'] = round((float)($producto['peso_por_unidad'] ?? 0), 3);
    $producto['kilos_por_unidad'] = $producto['peso_por_unidad'];
    return $producto;
}

function buscarProductoPorCodigoBalmanz(mysqli $conn, string $codigo, bool $incluirCb = true): ?array {
    $codigo = trim($codigo);
    if ($codigo === '') {
        return null;
    }

    asegurarColumnaPrecioOfertaMysqli($conn);
    asegurarColumnaPesoPorUnidadMysqli($conn);

    $codigoEsc = $conn->real_escape_string($codigo);
    $codigoNum = (int)ltrim($codigo, '0');
    $exprCodigo = sqlExpresionCodigoProductoVisibleBalmanz('p');
    $select = "SELECT p.idProducto, p.codProd, TRIM(COALESCE(p.cb, '')) AS cb, p.activo,
               $exprCodigo AS codigo, p.nombre, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta,
               COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1, COALESCE(p.precioMayorista1,0) AS precioMayorista1,
               COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2, COALESCE(p.precioMayorista2,0) AS precioMayorista2,
               COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3, COALESCE(p.precioMayorista3,0) AS precioMayorista3,
               COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad, p.idUnidad,
               p.stock, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad
               FROM productos p
               LEFT JOIN unidades u ON u.idUnidad = p.idUnidad";

    // 1. Coincidencia exacta en código de barras / QR (cb)
    $resCbExacto = $conn->query("$select WHERE p.activo = 1 AND TRIM(COALESCE(p.cb, '')) <> '' AND TRIM(p.cb) = '$codigoEsc' ORDER BY p.idProducto ASC LIMIT 1");
    if ($resCbExacto && $resCbExacto->num_rows > 0) {
        return enriquecerProductoCodigoBalmanz($resCbExacto->fetch_assoc());
    }

    // 2. Coincidencia por codProd (PLU numérico de balanza / puesto)
    if ($codigoNum > 0) {
        $res = $conn->query("$select WHERE p.activo = 1 AND p.codProd = $codigoNum ORDER BY p.idProducto ASC LIMIT 1");
        if ($res && $res->num_rows > 0) {
            return enriquecerProductoCodigoBalmanz($res->fetch_assoc());
        }
    }
    $res = $conn->query("$select WHERE p.activo = 1 AND CAST(p.codProd AS CHAR) = '$codigoEsc' ORDER BY p.idProducto ASC LIMIT 1");
    if ($res && $res->num_rows > 0) {
        return enriquecerProductoCodigoBalmanz($res->fetch_assoc());
    }

    // 3. Fallbacks de cb (ceros a la izquierda o numérico)
    if ($incluirCb) {
        $res = $conn->query("$select WHERE p.activo = 1 AND TRIM(COALESCE(p.cb, '')) <> '' AND (
                LPAD(TRIM(p.cb), 13, '0') = LPAD('$codigoEsc', 13, '0')
                OR LPAD(TRIM(p.cb), 5, '0') = LPAD('$codigoEsc', 5, '0')
                OR ($codigoNum > 0 AND CAST(TRIM(p.cb) AS UNSIGNED) = $codigoNum)
            ) ORDER BY p.idProducto ASC LIMIT 1");
        if ($res && $res->num_rows > 0) {
            return enriquecerProductoCodigoBalmanz($res->fetch_assoc());
        }
    }

    return null;
}

function asegurarColumnaProductoTvMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM productos LIKE 'en_tv'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE productos ADD COLUMN en_tv TINYINT(1) NOT NULL DEFAULT 0 AFTER destacado");
    }
    if ($res) {
        $res->free();
    }
    $verificada = true;
}

function asegurarColumnaPesoPorUnidadMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM productos LIKE 'peso_por_unidad'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE productos ADD COLUMN peso_por_unidad DECIMAL(10,3) NOT NULL DEFAULT 0.000 AFTER idUnidad");
    }
    if ($res) {
        $res->free();
    }
    $verificada = true;
}

function normalizarTvIdPublico($tvId): string {
    $tvId = strtolower(trim((string)$tvId));
    if ($tvId === '') {
        return '';
    }
    if (!preg_match('/^[a-z0-9_-]{1,60}$/', $tvId)) {
        return '';
    }
    return $tvId;
}

function asegurarTablasMultiTvMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_tvs (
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

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_tv_productos (
        id_tv VARCHAR(60) NOT NULL,
        idProducto INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_tv, idProducto),
        INDEX idx_balmanz_tv_prod_producto (idProducto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $cfg = loadBalmanzConfig();
    $tvDefaultId = normalizarTvIdPublico($cfg['tv_default_id'] ?? 'default');
    if ($tvDefaultId === '') {
        $tvDefaultId = 'default';
    }

    $tvDefaultIdSql = $conn->real_escape_string($tvDefaultId);
    $resExists = $conn->query("SELECT id_tv FROM balmanz_tvs WHERE id_tv = '$tvDefaultIdSql' LIMIT 1");
    $defaultExists = $resExists && $resExists->num_rows > 0;
    if (!$defaultExists) {
        $nombreDefault = $conn->real_escape_string('TV Principal');
        $conn->query("INSERT INTO balmanz_tvs (id_tv, nombre, activo, es_default) VALUES ('$tvDefaultIdSql', '$nombreDefault', 1, 1)");
    } else {
        $conn->query("UPDATE balmanz_tvs SET es_default = CASE WHEN id_tv = '$tvDefaultIdSql' THEN 1 ELSE 0 END");
    }

    $verificada = true;
}

function resolverTvSolicitadaMysqli(mysqli $conn, $tvIdSolicitada = null): array {
    asegurarTablasMultiTvMysqli($conn);

    $tvId = normalizarTvIdPublico($tvIdSolicitada);
    if ($tvId !== '') {
        $tvIdSql = $conn->real_escape_string($tvId);
        $res = $conn->query("SELECT id_tv, nombre, activo, es_default FROM balmanz_tvs WHERE id_tv = '$tvIdSql' LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if ((int)($row['activo'] ?? 0) === 1) {
                return [
                    'id_tv' => (string)$row['id_tv'],
                    'nombre' => (string)($row['nombre'] ?? $row['id_tv']),
                    'activo' => (bool)(int)($row['activo'] ?? 0),
                    'es_default' => (bool)(int)($row['es_default'] ?? 0),
                ];
            }
        }
    }

    $resDefault = $conn->query("SELECT id_tv, nombre, activo, es_default FROM balmanz_tvs WHERE es_default = 1 AND activo = 1 ORDER BY updated_at DESC LIMIT 1");
    if ($resDefault && $resDefault->num_rows > 0) {
        $row = $resDefault->fetch_assoc();
        return [
            'id_tv' => (string)$row['id_tv'],
            'nombre' => (string)($row['nombre'] ?? $row['id_tv']),
            'activo' => true,
            'es_default' => true,
        ];
    }

    $resAny = $conn->query("SELECT id_tv, nombre, activo, es_default FROM balmanz_tvs WHERE activo = 1 ORDER BY updated_at DESC LIMIT 1");
    if ($resAny && $resAny->num_rows > 0) {
        $row = $resAny->fetch_assoc();
        return [
            'id_tv' => (string)$row['id_tv'],
            'nombre' => (string)($row['nombre'] ?? $row['id_tv']),
            'activo' => true,
            'es_default' => (bool)(int)($row['es_default'] ?? 0),
        ];
    }

    return [
        'id_tv' => 'default',
        'nombre' => 'TV Principal',
        'activo' => true,
        'es_default' => true,
    ];
}

function obtenerConfigTvEfectiva(array $cfg, string $tvId): array {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return $cfg;
    }

    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    if (!isset($tvs[$tvId]) || !is_array($tvs[$tvId])) {
        return $cfg;
    }

    $entry = $tvs[$tvId];
    $override = [];
    if (isset($entry['config']) && is_array($entry['config'])) {
        $override = $entry['config'];
    } else {
        $override = $entry;
    }

    unset($override['tv_id'], $override['nombre'], $override['activo'], $override['es_default'], $override['producto_ids']);
    return array_merge($cfg, $override);
}

function obtenerIdsProductoPorTvMysqli(mysqli $conn, string $tvId): array {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return [];
    }

    asegurarTablasMultiTvMysqli($conn);
    $tvIdSql = $conn->real_escape_string($tvId);
    $res = $conn->query("SELECT idProducto FROM balmanz_tv_productos WHERE id_tv = '$tvIdSql' ORDER BY idProducto ASC");
    if (!$res) {
        return [];
    }

    $ids = [];
    while ($row = $res->fetch_assoc()) {
        $idProducto = (int)($row['idProducto'] ?? 0);
        if ($idProducto > 0) {
            $ids[] = $idProducto;
        }
    }
    return $ids;
}

function obtenerIdsProductoEfectivosPorTvMysqli(mysqli $conn, string $tvId): array {
    $ids = obtenerIdsProductoPorTvMysqli($conn, $tvId);
    if (!empty($ids)) {
        return $ids;
    }

    asegurarColumnaProductoTvMysqli($conn);
    $res = $conn->query("SELECT idProducto FROM productos WHERE activo = 1 AND COALESCE(en_tv, 0) = 1 ORDER BY codProd, codSubProd, nombre");
    if (!$res) {
        return [];
    }

    $fallback = [];
    while ($row = $res->fetch_assoc()) {
        $idProducto = (int)($row['idProducto'] ?? 0);
        if ($idProducto > 0) {
            $fallback[] = $idProducto;
        }
    }

    return $fallback;
}

function guardarIdsProductoPorTvMysqli(mysqli $conn, string $tvId, array $ids): void {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return;
    }

    asegurarTablasMultiTvMysqli($conn);
    $tvIdSql = $conn->real_escape_string($tvId);

    $idsLimpios = [];
    foreach ($ids as $id) {
        $id = (int)$id;
        if ($id > 0) {
            $idsLimpios[$id] = $id;
        }
    }

    $conn->query("DELETE FROM balmanz_tv_productos WHERE id_tv = '$tvIdSql'");
    if (empty($idsLimpios)) {
        return;
    }

    foreach ($idsLimpios as $idProducto) {
        $conn->query("INSERT INTO balmanz_tv_productos (id_tv, idProducto) VALUES ('$tvIdSql', $idProducto)");
    }
}

function tvTieneFiltroProductosExplicito(string $tvId): bool {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return false;
    }

    $cfg = loadBalmanzConfig();
    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    $entry = $tvs[$tvId] ?? null;
    if (!is_array($entry)) {
        return false;
    }

    return !empty($entry['producto_ids_configurados']);
}

function guardarEstadoFiltroProductosTv(string $tvId, bool $configurado): void {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return;
    }

    $cfgActual = loadBalmanzConfig();
    $tvsCfg = is_array($cfgActual['tvs'] ?? null) ? $cfgActual['tvs'] : [];
    $entryActual = (isset($tvsCfg[$tvId]) && is_array($tvsCfg[$tvId])) ? $tvsCfg[$tvId] : [];
    $entryActual['producto_ids_configurados'] = $configurado;
    $tvsCfg[$tvId] = $entryActual;
    saveBalmanzConfig(['tvs' => $tvsCfg]);
}

function obtenerModosPrecioProductoPorTv(string $tvId): array {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return [];
    }

    $cfg = loadBalmanzConfig();
    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    $entry = $tvs[$tvId] ?? null;
    if (!is_array($entry)) {
        return [];
    }

    $raw = $entry['producto_precio_modos'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $permitidos = ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'];
    $out = [];
    foreach ($raw as $idRaw => $modoRaw) {
        $id = (int)$idRaw;
        if ($id <= 0) {
            continue;
        }
        $modo = strtolower(trim((string)$modoRaw));
        if (!in_array($modo, $permitidos, true)) {
            $modo = 'minorista';
        }
        $out[(string)$id] = $modo;
    }
    return $out;
}

function guardarModosPrecioProductoPorTv(string $tvId, array $modos): void {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return;
    }

    $permitidos = ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'];
    $limpios = [];
    foreach ($modos as $idRaw => $modoRaw) {
        $id = (int)$idRaw;
        if ($id <= 0) {
            continue;
        }
        $modo = strtolower(trim((string)$modoRaw));
        if (!in_array($modo, $permitidos, true)) {
            $modo = 'minorista';
        }
        $limpios[(string)$id] = $modo;
    }

    ksort($limpios, SORT_NATURAL);

    $cfgActual = loadBalmanzConfig();
    $tvsCfg = is_array($cfgActual['tvs'] ?? null) ? $cfgActual['tvs'] : [];
    $entryActual = (isset($tvsCfg[$tvId]) && is_array($tvsCfg[$tvId])) ? $tvsCfg[$tvId] : [];
    $entryActual['producto_precio_modos'] = $limpios;
    $tvsCfg[$tvId] = $entryActual;
    saveBalmanzConfig(['tvs' => $tvsCfg]);
}

function obtenerIdsDestacadosPorTv(string $tvId): array {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return [];
    }

    $cfg = loadBalmanzConfig();
    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    $entry = $tvs[$tvId] ?? null;
    if (!is_array($entry)) {
        return [];
    }

    $idsRaw = $entry['destacado_ids'] ?? [];
    if (!is_array($idsRaw)) {
        return [];
    }

    $ids = [];
    foreach ($idsRaw as $idRaw) {
        $id = (int)$idRaw;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }

    $out = array_values($ids);
    sort($out, SORT_NUMERIC);
    return $out;
}

function obtenerEtiquetasDestacadosPorTv(string $tvId): array {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return [];
    }

    $cfg = loadBalmanzConfig();
    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    $entry = $tvs[$tvId] ?? null;
    if (!is_array($entry)) {
        return [];
    }

    $raw = $entry['destacado_labels'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $out = [];
    foreach ($raw as $idRaw => $labelRaw) {
        $id = (int)$idRaw;
        if ($id <= 0) {
            continue;
        }
        $label = trim((string)$labelRaw);
        if ($label === '') {
            continue;
        }
        if (mb_strlen($label, 'UTF-8') > 40) {
            $label = mb_substr($label, 0, 40, 'UTF-8');
        }
        $out[(string)$id] = $label;
    }

    return $out;
}

function tvTieneDestacadosExplicitos(string $tvId): bool {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return false;
    }

    $cfg = loadBalmanzConfig();
    $tvs = is_array($cfg['tvs'] ?? null) ? $cfg['tvs'] : [];
    $entry = $tvs[$tvId] ?? null;
    if (!is_array($entry)) {
        return false;
    }

    return !empty($entry['destacado_ids_configurados']);
}

function guardarIdsDestacadosPorTv(string $tvId, array $ids): void {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return;
    }

    $idsLimpios = [];
    foreach ($ids as $idRaw) {
        $id = (int)$idRaw;
        if ($id > 0) {
            $idsLimpios[$id] = $id;
        }
    }
    $idsFinal = array_values($idsLimpios);
    sort($idsFinal, SORT_NUMERIC);

    $cfgActual = loadBalmanzConfig();
    $tvsCfg = is_array($cfgActual['tvs'] ?? null) ? $cfgActual['tvs'] : [];
    $entryActual = (isset($tvsCfg[$tvId]) && is_array($tvsCfg[$tvId])) ? $tvsCfg[$tvId] : [];
    $entryActual['destacado_ids'] = $idsFinal;

    // Mantener solo etiquetas de productos que sigan marcados como destacados.
    $labelsActuales = is_array($entryActual['destacado_labels'] ?? null) ? $entryActual['destacado_labels'] : [];
    $labelsFiltradas = [];
    if (!empty($labelsActuales) && !empty($idsFinal)) {
        $idsSet = [];
        foreach ($idsFinal as $idDest) {
            $idsSet[(string)((int)$idDest)] = true;
        }
        foreach ($labelsActuales as $idRaw => $labelRaw) {
            $id = (int)$idRaw;
            if ($id <= 0 || empty($idsSet[(string)$id])) {
                continue;
            }
            $label = trim((string)$labelRaw);
            if ($label === '') {
                continue;
            }
            if (mb_strlen($label, 'UTF-8') > 40) {
                $label = mb_substr($label, 0, 40, 'UTF-8');
            }
            $labelsFiltradas[(string)$id] = $label;
        }
    }
    $entryActual['destacado_labels'] = $labelsFiltradas;

    $entryActual['destacado_ids_configurados'] = true;
    $tvsCfg[$tvId] = $entryActual;
    saveBalmanzConfig(['tvs' => $tvsCfg]);
}

function guardarEtiquetasDestacadosPorTv(string $tvId, array $labels, array $idsPermitidos = []): void {
    $tvId = normalizarTvIdPublico($tvId);
    if ($tvId === '') {
        return;
    }

    $idsSet = [];
    foreach ($idsPermitidos as $idRaw) {
        $id = (int)$idRaw;
        if ($id > 0) {
            $idsSet[(string)$id] = true;
        }
    }

    $labelsLimpias = [];
    foreach ($labels as $idRaw => $labelRaw) {
        $id = (int)$idRaw;
        if ($id <= 0) {
            continue;
        }
        if (!empty($idsSet) && empty($idsSet[(string)$id])) {
            continue;
        }
        $label = trim((string)$labelRaw);
        if ($label === '') {
            continue;
        }
        if (mb_strlen($label, 'UTF-8') > 40) {
            $label = mb_substr($label, 0, 40, 'UTF-8');
        }
        $labelsLimpias[(string)$id] = $label;
    }

    $cfgActual = loadBalmanzConfig();
    $tvsCfg = is_array($cfgActual['tvs'] ?? null) ? $cfgActual['tvs'] : [];
    $entryActual = (isset($tvsCfg[$tvId]) && is_array($tvsCfg[$tvId])) ? $tvsCfg[$tvId] : [];
    $entryActual['destacado_labels'] = $labelsLimpias;
    $tvsCfg[$tvId] = $entryActual;
    saveBalmanzConfig(['tvs' => $tvsCfg]);
}

function listarTvsMysqli(mysqli $conn): array {
    asegurarTablasMultiTvMysqli($conn);
    $res = $conn->query("SELECT id_tv, nombre, activo, es_default, updated_at FROM balmanz_tvs ORDER BY es_default DESC, id_tv ASC");
    $rows = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                'id_tv' => (string)($row['id_tv'] ?? ''),
                'nombre' => (string)($row['nombre'] ?? ''),
                'activo' => (bool)(int)($row['activo'] ?? 0),
                'es_default' => (bool)(int)($row['es_default'] ?? 0),
                'updated_at' => (string)($row['updated_at'] ?? ''),
            ];
        }
    }
    return $rows;
}

function asegurarColumnaVendedorIconoMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM balmanz_vendedores LIKE 'icono'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE balmanz_vendedores ADD COLUMN icono VARCHAR(40) NOT NULL DEFAULT 'fa-user-circle' AFTER color_hex");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

function asegurarColumnaTipoVendedorMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM balmanz_vendedores LIKE 'tipo'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE balmanz_vendedores ADD COLUMN tipo VARCHAR(10) NOT NULL DEFAULT 'ambos' AFTER icono");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

/**
 * Dónde aparece el vendedor: ambos | carniceria (Balmanz) | entrega (tablet entregas).
 */
function asegurarColumnaDestinoVendedorMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $res = $conn->query("SHOW COLUMNS FROM balmanz_vendedores LIKE 'destino'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE balmanz_vendedores ADD COLUMN destino VARCHAR(20) NOT NULL DEFAULT 'ambos' AFTER tipo");
    }
    if ($res) {
        $res->free();
    }

    $verificada = true;
}

function normalizarDestinoVendedor($destino): string {
    $destino = strtolower(trim((string)$destino));
    if (in_array($destino, ['ambos', 'carniceria', 'entrega'], true)) {
        return $destino;
    }
    return 'ambos';
}

/** Filtro SQL para listados según pantalla (carniceria / entrega). Admin = sin filtro. */
function whereDestinoVendedorSql(string $contexto): string {
    $contexto = strtolower(trim($contexto));
    if ($contexto === 'carniceria') {
        return "COALESCE(destino, 'ambos') IN ('ambos', 'carniceria')";
    }
    if ($contexto === 'entrega') {
        return "COALESCE(destino, 'ambos') IN ('ambos', 'entrega')";
    }
    return '1=1';
}

function asegurarColumnasClienteFiscalesMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    // Verificar y agregar CUIT
    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'cuitCliente'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN cuitCliente VARCHAR(20) NULL AFTER limiteSaldoDeudor");
    }
    if ($res) $res->free();

    // Verificar y agregar RazÃƒÂ³n Social
    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'razonSocialCliente'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN razonSocialCliente VARCHAR(255) NULL AFTER cuitCliente");
    }
    if ($res) $res->free();

    // Verificar y agregar CondiciÃƒÂ³n IVA (9=No responsable, 2=Responsable No Inscripto, 3=Responsable Inscripto, 4=Exento, 5=No Alcanzado)
    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'idCondicionIvaCliente'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN idCondicionIvaCliente INT NULL DEFAULT NULL AFTER razonSocialCliente");
    }
    if ($res) $res->free();

    // Verificar y agregar Tipo Documento
    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'tipoDocCliente'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN tipoDocCliente INT NULL DEFAULT NULL AFTER idCondicionIvaCliente");
    }
    if ($res) $res->free();

    // Verificar y agregar NÃƒÂºmero Documento
    $res = $conn->query("SHOW COLUMNS FROM clientes LIKE 'nroDocCliente'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN nroDocCliente VARCHAR(20) NULL AFTER tipoDocCliente");
    }
    if ($res) $res->free();

    $verificada = true;
}

function decidirTipoFacturaArcaAutomatico(mysqli $conn, ?int $idCliente): array {
    $condicionEmisor = 'Responsable Inscripto';
    $cfgRes = $conn->query("SELECT afip_condicion_iva FROM config WHERE idConfig = 1 LIMIT 1");
    if ($cfgRes && $cfgRes->num_rows > 0) {
        $condicionEmisor = (string)($cfgRes->fetch_assoc()['afip_condicion_iva'] ?? $condicionEmisor);
    }

    $cliente = null;
    if ($idCliente && $idCliente > 0) {
        asegurarColumnasClienteFiscalesMysqli($conn);
        $stmt = $conn->prepare("SELECT nombre, cuitCliente, razonSocialCliente, idCondicionIvaCliente, tipoDocCliente, nroDocCliente FROM clientes WHERE idCliente = ?");
        if ($stmt) {
            $stmt->bind_param('i', $idCliente);
            $stmt->execute();
            $result = $stmt->get_result();
            $cliente = $result ? $result->fetch_assoc() : null;
            $stmt->close();
        }
    }

    return arca_decidir_tipo_factura($cliente ?: null, $condicionEmisor);
}

function obtenerColumnasTablaMysqli(mysqli $conn, string $tabla): array {
    static $cache = [];
    if (isset($cache[$tabla])) {
        return $cache[$tabla];
    }

    $cols = [];
    $res = $conn->query("SHOW COLUMNS FROM `$tabla`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $field = (string)($row['Field'] ?? '');
            if ($field !== '') {
                $cols[] = $field;
            }
        }
    }
    $cache[$tabla] = $cols;
    return $cols;
}

function asegurarTablaMovimientosCajaMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_movimientos_caja (
        id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
        id_turno_caja INT NOT NULL,
        id_cajero INT NOT NULL,
        id_admin_control INT DEFAULT NULL,
        id_turno_admin_control INT DEFAULT NULL,
        tipo ENUM('ingreso','egreso','tirada_buzon') NOT NULL,
        id_metodo_pago INT DEFAULT NULL,
        monto DECIMAL(12,2) NOT NULL,
        numero_sobre INT DEFAULT NULL,
        referencia VARCHAR(150) DEFAULT NULL,
        descripcion TEXT DEFAULT NULL,
        observacion_control TEXT DEFAULT NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'pendiente',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        controlado_at TIMESTAMP NULL DEFAULT NULL,
        anulado_at DATETIME NULL DEFAULT NULL,
        anulado_por INT NULL DEFAULT NULL,
        anulado_por_nombre VARCHAR(150) NULL DEFAULT NULL,
        motivo_anulacion TEXT NULL DEFAULT NULL,
        INDEX idx_mov_caja_turno (id_turno_caja),
        INDEX idx_mov_caja_estado (estado),
        INDEX idx_mov_caja_tipo (tipo),
        INDEX idx_mov_caja_fecha (created_at),
        INDEX idx_mov_caja_sobre (numero_sobre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $resCols = $conn->query("SHOW COLUMNS FROM balmanz_movimientos_caja");
    $cols = [];
    if ($resCols) {
        while ($r = $resCols->fetch_assoc()) {
            $name = (string)($r['Field'] ?? '');
            if ($name !== '') {
                $cols[$name] = (string)($r['Type'] ?? '');
            }
        }
    }

    if (isset($cols['estado']) && strpos(strtolower($cols['estado']), 'enum') !== false && strpos(strtolower($cols['estado']), 'anulado') === false) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja MODIFY COLUMN estado VARCHAR(30) NOT NULL DEFAULT 'pendiente'");
    }
    if (!isset($cols['id_admin_control'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_admin_control INT DEFAULT NULL AFTER id_cajero");
    }
    if (!isset($cols['id_turno_admin_control'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_turno_admin_control INT DEFAULT NULL AFTER id_admin_control");
    }
    if (!isset($cols['numero_sobre'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN numero_sobre INT DEFAULT NULL AFTER monto");
    }
    if (!isset($cols['observacion_control'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN observacion_control TEXT DEFAULT NULL AFTER descripcion");
    }
    if (!isset($cols['subtransferencias_json'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN subtransferencias_json LONGTEXT NULL DEFAULT NULL AFTER descripcion");
    }
    if (!isset($cols['controlado_at'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN controlado_at TIMESTAMP NULL DEFAULT NULL AFTER created_at");
    }
    if (!isset($cols['anulado_at'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_at DATETIME NULL DEFAULT NULL AFTER controlado_at");
    }
    if (!isset($cols['anulado_por'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_por INT NULL DEFAULT NULL AFTER anulado_at");
    }
    if (!isset($cols['anulado_por_nombre'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN anulado_por_nombre VARCHAR(150) NULL DEFAULT NULL AFTER anulado_por");
    }
    if (!isset($cols['motivo_anulacion'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN motivo_anulacion TEXT NULL DEFAULT NULL AFTER anulado_por_nombre");
    }

    $verificada = true;
}

function asegurarTablasSubtransferenciasMysqli(mysqli $conn): void {
    static $subVerificada = false;
    if ($subVerificada) return;

    $conn->query("CREATE TABLE IF NOT EXISTS cobros_clientes_subtransferencias (
        idSubtransferencia INT(11) NOT NULL AUTO_INCREMENT,
        idCobro            INT(11) NOT NULL,
        monto              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nro_comprobante    VARCHAR(150) DEFAULT NULL,
        banco_origen       VARCHAR(150) DEFAULT NULL,
        observacion        VARCHAR(500) DEFAULT NULL,
        fecha              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSubtransferencia),
        INDEX idx_cobro (idCobro)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS pagos_proveedores_subtransferencias (
        idSubtransferencia INT(11) NOT NULL AUTO_INCREMENT,
        idPago             INT(11) NOT NULL,
        monto              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nro_comprobante    VARCHAR(150) DEFAULT NULL,
        banco_origen       VARCHAR(150) DEFAULT NULL,
        observacion        VARCHAR(500) DEFAULT NULL,
        fecha              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSubtransferencia),
        INDEX idx_pago (idPago)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $resCob = $conn->query("SHOW COLUMNS FROM cobros_clientes LIKE 'subtransferencias_json'");
    if (!$resCob || $resCob->num_rows === 0) {
        $conn->query("ALTER TABLE cobros_clientes ADD COLUMN subtransferencias_json LONGTEXT NULL DEFAULT NULL");
    }

    $resPag = $conn->query("SHOW COLUMNS FROM pagos_proveedores LIKE 'subtransferencias_json'");
    if (!$resPag || $resPag->num_rows === 0) {
        $conn->query("ALTER TABLE pagos_proveedores ADD COLUMN subtransferencias_json LONGTEXT NULL DEFAULT NULL");
    }

    $subVerificada = true;
}

function asegurarTipoTurnoCajaMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }
    $res = $conn->query("SHOW COLUMNS FROM balmanz_caja_turnos LIKE 'tipo_turno'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE balmanz_caja_turnos ADD COLUMN tipo_turno VARCHAR(20) NOT NULL DEFAULT 'cajero' AFTER estado");
    }
    if ($res) {
        $res->free();
    }
    $verificada = true;
}

function asegurarColumnasClienteBalmanzMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $colsVentas = obtenerColumnasTablaMysqli($conn, 'balmanz_ventas');
    if (!in_array('id_cliente', $colsVentas, true)) {
        $conn->query("ALTER TABLE balmanz_ventas ADD COLUMN id_cliente INT DEFAULT NULL AFTER codigo_vendedor_cierre");
    }
    if (!in_array('nombre_cliente', $colsVentas, true)) {
        $conn->query("ALTER TABLE balmanz_ventas ADD COLUMN nombre_cliente VARCHAR(255) DEFAULT NULL AFTER id_cliente");
    }
    if (!in_array('modo_venta', $colsVentas, true)) {
        $conn->query("ALTER TABLE balmanz_ventas ADD COLUMN modo_venta VARCHAR(20) DEFAULT 'minorista' AFTER nombre_cliente");
    }

    $colsVentasLeg = obtenerColumnasTablaMysqli($conn, 'ventas');
    if (!in_array('modo_venta', $colsVentasLeg, true)) {
        $conn->query("ALTER TABLE ventas ADD COLUMN modo_venta VARCHAR(20) DEFAULT 'minorista' AFTER total");
    }

    asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
    asegurarColumnasClienteFiscalesMysqli($conn);

    $verificada = true;
}

function obtenerAjusteEfectivoMovimientosConfirmados(mysqli $conn, int $idTurno): array {
    $idTurno = max(0, (int)$idTurno);
    if ($idTurno <= 0) {
        return [
            'ingresos_efectivo' => 0.0,
            'egresos_efectivo' => 0.0,
            'tiradas_efectivo' => 0.0,
            'neto' => 0.0,
        ];
    }

    asegurarTablaMovimientosCajaMysqli($conn);
    $whereNcMov = cajaSqlWhereMovimientoNotaCredito('m');
    $estadoConfirmado = cajaSqlEqTexto('m.estado', "'confirmado'");
    $codigoEfectivo = cajaSqlInTexto('LOWER(TRIM(' . cajaSqlTexto('codigo') . '))', ['efectivo', 'cash']);
    $sql = "SELECT tipo, COALESCE(SUM(monto),0) AS total
            FROM balmanz_movimientos_caja m
            WHERE id_turno_caja = $idTurno
              AND $estadoConfirmado
              AND (
                    id_metodo_pago IN (
                      SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE $codigoEfectivo
                    )
                    OR (
                      id_metodo_pago IS NULL
                      AND NOT ($whereNcMov)
                    )
                  )
            GROUP BY tipo";
    $res = $conn->query($sql);

    $ingresos = 0.0;
    $egresos = 0.0;
    $tiradas = 0.0;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $tipo = (string)($row['tipo'] ?? '');
            $tot = round((float)($row['total'] ?? 0), 2);
            if ($tipo === 'ingreso') {
                $ingresos += $tot;
            } elseif ($tipo === 'egreso') {
                $egresos += $tot;
            } elseif ($tipo === 'tirada_buzon') {
                $tiradas += $tot;
            }
        }
    }

    return [
        'ingresos_efectivo' => round($ingresos, 2),
        'egresos_efectivo' => round($egresos, 2),
        'tiradas_efectivo' => round($tiradas, 2),
        'neto' => round($ingresos - $egresos - $tiradas, 2),
    ];
}

function obtenerEgresosNotaCreditoTurnoMysqli(mysqli $conn, int $idTurno): array {
    $idTurno = max(0, (int)$idTurno);
    $vacio = [
        'total' => 0.0,
        'por_metodo' => [],
        'por_vendedor' => [],
        'debug' => [
            'notas' => 0,
            'origen' => 'ninguno',
            'filas_metodo' => 0,
            'error' => '',
        ],
    ];
    if ($idTurno <= 0) {
        return $vacio;
    }

    try {
        asegurarTablaMovimientosCajaMysqli($conn);
        asegurarTablasNotasCreditoCajeroMysqli($conn);

        $notas = cajaRecolectarNotasCreditoTurnoMysqli($conn, $idTurno);
        $porMetodo = cajaAsignarNcAMetodosDesdeNotas(
            $notas,
            static function (string $ventaId) use ($conn): array {
                return cajaPagosVentaParaNcMysqli($conn, $ventaId);
            },
            static function (int $idNota) use ($conn): array {
                return cajaDevolucionesDeNotaMysqli($conn, $idNota);
            }
        );
        $origen = !empty($porMetodo) ? 'notas' : '';
        if (empty($porMetodo)) {
            $porMetodo = cajaNcRowsDesdeMovimientosTurnoMysqli($conn, $idTurno);
            $origen = !empty($porMetodo) ? 'movimientos' : 'ninguno';
        }
        $total = 0.0;
        foreach ($porMetodo as $rowVenta) {
            $total = round($total + (float)($rowVenta['total'] ?? 0), 2);
        }

        $porVendedor = [];
        $vendMap = [];
        foreach ($notas as $nc) {
            $ventaId = $conn->real_escape_string((string)($nc['venta_id'] ?? ''));
            $codigoVend = '';
            $nombreVend = 'Sin vendedor';
            if ($ventaId !== '') {
                $ventaEq = cajaSqlEqTexto('venta_id', "'$ventaId'");
                $resV = $conn->query("SELECT COALESCE(codigo_vendedor_cierre, '') AS codigo_vendedor,
                                             COALESCE(vendedor_cierre, 'Sin vendedor') AS vendedor
                                      FROM balmanz_ventas
                                      WHERE $ventaEq
                                      LIMIT 1");
                if ($resV && ($rowV = $resV->fetch_assoc())) {
                    $codigoVend = (string)($rowV['codigo_vendedor'] ?? '');
                    $nombreVend = (string)($rowV['vendedor'] ?? 'Sin vendedor');
                }
            }
            [$montoCaja, $montoCta] = cajaMontoCajaDeNota($nc);
            $montoVend = round($montoCaja + $montoCta, 2);
            if ($montoVend <= 0.001) {
                continue;
            }
            $key = strtolower($codigoVend . '|' . $nombreVend);
            if (!isset($vendMap[$key])) {
                $vendMap[$key] = [
                    'codigo_vendedor' => $codigoVend,
                    'vendedor' => $nombreVend,
                    'total' => 0.0,
                ];
            }
            $vendMap[$key]['total'] = round($vendMap[$key]['total'] + $montoVend, 2);
        }
        $porVendedor = array_values($vendMap);

        return [
            'total' => $total,
            'por_metodo' => $porMetodo,
            'por_vendedor' => $porVendedor,
            'debug' => [
                'notas' => count($notas),
                'origen' => $origen,
                'filas_metodo' => count($porMetodo),
                'error' => count($notas) > 0 ? '' : (string)$conn->error,
            ],
        ];
    } catch (Throwable $eNcTurno) {
        $vacio['debug']['error'] = $eNcTurno->getMessage();
        return $vacio;
    }
}

function restarNotasCreditoDeTotalesTurno(array $totales, float $granTotal, array $totalesVendedor, array $ncInfo): array {
    $totales = cajaAplicarNcAListaMetodos($totales, (array)($ncInfo['por_metodo'] ?? []));

    $ncVendMap = [];
    foreach ((array)($ncInfo['por_vendedor'] ?? []) as $row) {
        $cod = trim((string)($row['codigo_vendedor'] ?? ''));
        $nom = trim((string)($row['vendedor'] ?? 'Sin vendedor'));
        $key = strtolower($cod . '|' . $nom);
        $ncVendMap[$key] = round(($ncVendMap[$key] ?? 0) + (float)($row['total'] ?? 0), 2);
    }
    foreach ($totalesVendedor as &$vend) {
        $cod = trim((string)($vend['codigo_vendedor'] ?? ''));
        $nom = trim((string)($vend['vendedor'] ?? 'Sin vendedor'));
        $key = strtolower($cod . '|' . $nom);
        $restar = round((float)($ncVendMap[$key] ?? 0), 2);
        $bruto = round((float)($vend['total'] ?? 0), 2);
        $vend['total_bruto'] = $bruto;
        $vend['notas_credito'] = $restar;
        $vend['total'] = round(max(0, $bruto - $restar), 2);
    }
    unset($vend);

    return [
        'totales' => $totales,
        'totales_vendedor' => $totalesVendedor,
        'gran_total' => round(max(0, $granTotal - (float)($ncInfo['total'] ?? 0)), 2),
        'notas_credito_total' => round((float)($ncInfo['total'] ?? 0), 2),
    ];
}

function obtenerSiguienteNumeroSobre(mysqli $conn): int {
    asegurarTablaMovimientosCajaMysqli($conn);
    $row = $conn->query("SELECT COALESCE(MAX(numero_sobre), 0) + 1 AS next_sobre FROM balmanz_movimientos_caja WHERE tipo = 'tirada_buzon'")->fetch_assoc();
    return max(1, (int)($row['next_sobre'] ?? 1));
}

function mapearOrigenComprobantePorMetodo(string $codigoMetodo): int {
    $codigo = strtolower(trim($codigoMetodo));
    if ($codigo === 'efectivo') return 1;
    if (in_array($codigo, ['qr', 'mercadopago', 'mercado_pago', 'mp'], true)) return 2;
    return 0;
}

function existeTablaMysqli(mysqli $conn, string $tabla): bool {
    static $cache = [];
    $tabla = trim($tabla);
    if ($tabla === '') {
        return false;
    }
    if (array_key_exists($tabla, $cache)) {
        return (bool)$cache[$tabla];
    }
    $tablaEsc = $conn->real_escape_string($tabla);
    $res = $conn->query("SHOW TABLES LIKE '$tablaEsc'");
    $ok = (bool)($res && $res->num_rows > 0);
    $cache[$tabla] = $ok;
    return $ok;
}

function normalizarReferenciaTransferencia(string $valor): string {
    $valor = strtolower(trim($valor));
    if ($valor === '') {
        return '';
    }
    $valor = preg_replace('/[^a-z0-9]+/', '', $valor) ?? '';
    return trim($valor);
}

function asegurarColumnasAsociacionVentaPagosMysqli(mysqli $conn): void {
    static $ok = false;
    if ($ok) {
        return;
    }

    if (!existeTablaMysqli($conn, 'balmanz_venta_pagos')) {
        $ok = true;
        return;
    }

    $cols = obtenerColumnasTablaMysqli($conn, 'balmanz_venta_pagos');
    if (empty($cols)) {
        $ok = true;
        return;
    }

    $alterMap = [
        'id_comprobante_pago' => "ADD COLUMN id_comprobante_pago INT NULL DEFAULT NULL AFTER detalle_otro",
        'id_transferencia_pendiente' => "ADD COLUMN id_transferencia_pendiente INT NULL DEFAULT NULL AFTER id_comprobante_pago",
        'metadata_asociacion' => "ADD COLUMN metadata_asociacion LONGTEXT NULL AFTER id_transferencia_pendiente",
        'subtransferencias_json' => "ADD COLUMN subtransferencias_json LONGTEXT NULL AFTER metadata_asociacion",
    ];

    foreach ($alterMap as $col => $sqlAlter) {
        if (!in_array($col, $cols, true)) {
            @$conn->query("ALTER TABLE balmanz_venta_pagos $sqlAlter");
        }
    }

    $ok = true;
}

function obtenerIdVentaLegacyPorVentaBalmanzMysqli(mysqli $conn, string $ventaIdBalmanz): int {
    $ventaIdBalmanz = trim($ventaIdBalmanz);
    if ($ventaIdBalmanz === '' || !existeTablaMysqli($conn, 'ventas')) {
        return 0;
    }

    $ventaIdEsc = $conn->real_escape_string($ventaIdBalmanz);
    $res = $conn->query("SELECT idVenta FROM ventas WHERE codVenta = '$ventaIdEsc' LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return 0;
    }
    $row = $res->fetch_assoc();
    return (int)($row['idVenta'] ?? 0);
}

function obtenerPagosVentaBalmanzMysqli(mysqli $conn, string $ventaIdBalmanz): array {
    $ventaIdBalmanz = trim($ventaIdBalmanz);
    if ($ventaIdBalmanz === '' || !existeTablaMysqli($conn, 'balmanz_venta_pagos')) {
        return [];
    }

    $colsPagos = obtenerColumnasTablaMysqli($conn, 'balmanz_venta_pagos');
    if (empty($colsPagos)) {
        return [];
    }

    $selectCols = [
        'vp.id_metodo_pago',
        'vp.monto',
        'vp.referencia',
        'vp.detalle_otro',
        'vp.estado',
        'vp.created_at',
        'mp.nombre AS nombre_metodo',
        'mp.color_hex AS color_metodo',
        'LOWER(COALESCE(mp.codigo, \'\')) AS codigo_metodo',
    ];
    if (in_array('id_venta_pago', $colsPagos, true)) {
        $selectCols[] = 'vp.id_venta_pago';
    }
    if (in_array('id_comprobante_pago', $colsPagos, true)) {
        $selectCols[] = 'vp.id_comprobante_pago';
    }
    if (in_array('id_transferencia_pendiente', $colsPagos, true)) {
        $selectCols[] = 'vp.id_transferencia_pendiente';
    }
    if (in_array('subtransferencias_json', $colsPagos, true)) {
        $selectCols[] = 'vp.subtransferencias_json';
    }

    $ventaIdSafe = $conn->real_escape_string($ventaIdBalmanz);
    $sqlPagos = "SELECT " . implode(', ', $selectCols) . "
        FROM balmanz_venta_pagos vp
        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
        WHERE vp.venta_id = '$ventaIdSafe'
        ORDER BY vp.created_at ASC";

    $resPagos = $conn->query($sqlPagos);
    $pagosVenta = [];
    while ($resPagos && ($rowPago = $resPagos->fetch_assoc())) {
        $subJson = (string)($rowPago['subtransferencias_json'] ?? '');
        $subArr = [];
        if ($subJson !== '' && $subJson !== '[]') {
            $parsed = json_decode($subJson, true);
            if (is_array($parsed)) {
                $subArr = $parsed;
            }
        }
        $pagosVenta[] = [
            'id_venta_pago' => (int)($rowPago['id_venta_pago'] ?? 0),
            'id_metodo_pago' => (int)($rowPago['id_metodo_pago'] ?? 0),
            'id_comprobante_pago' => (int)($rowPago['id_comprobante_pago'] ?? 0),
            'id_transferencia_pendiente' => (int)($rowPago['id_transferencia_pendiente'] ?? 0),
            'nombre_metodo' => (string)($rowPago['nombre_metodo'] ?? '-'),
            'codigo_metodo' => strtolower(trim((string)($rowPago['codigo_metodo'] ?? ''))),
            'color_metodo'  => (string)($rowPago['color_metodo'] ?? '#667EEA'),
            'monto'         => (float)($rowPago['monto'] ?? 0),
            'referencia'    => (string)($rowPago['referencia'] ?? ''),
            'detalle_otro'  => (string)($rowPago['detalle_otro'] ?? ''),
            'estado'        => (string)($rowPago['estado'] ?? ''),
            'created_at'    => (string)($rowPago['created_at'] ?? ''),
            'subtransferencias_json' => $subJson,
            'subtransferencias' => $subArr,
        ];
    }

    return $pagosVenta;
}

function obtenerAsociacionesCobroVentaMysqli(mysqli $conn, string $ventaIdBalmanz, int $idVentaLegacy = 0): array {
    $ventaIdBalmanz = trim($ventaIdBalmanz);
    if ($idVentaLegacy <= 0) {
        $idVentaLegacy = obtenerIdVentaLegacyPorVentaBalmanzMysqli($conn, $ventaIdBalmanz);
    }

    $transferencias = [];
    if ($idVentaLegacy > 0 && existeTablaMysqli($conn, 'transferencias_pendientes')) {
        $sqlTx = "SELECT
                id_transferencia_pendiente,
                fuente,
                monto,
                moneda,
                referencia,
                external_id,
                estado,
                fecha_notificacion,
                updated_at
            FROM transferencias_pendientes
            WHERE id_venta = $idVentaLegacy
            ORDER BY COALESCE(updated_at, fecha_notificacion, created_at) DESC, id_transferencia_pendiente DESC";
        $resTx = $conn->query($sqlTx);
        while ($resTx && ($tx = $resTx->fetch_assoc())) {
            $transferencias[] = [
                'id_transferencia_pendiente' => (int)($tx['id_transferencia_pendiente'] ?? 0),
                'fuente' => (string)($tx['fuente'] ?? ''),
                'monto' => round((float)($tx['monto'] ?? 0), 2),
                'moneda' => (string)($tx['moneda'] ?? 'ARS'),
                'referencia' => (string)($tx['referencia'] ?? ''),
                'external_id' => (string)($tx['external_id'] ?? ''),
                'estado' => (string)($tx['estado'] ?? ''),
                'fecha_notificacion' => (string)($tx['fecha_notificacion'] ?? ''),
                'updated_at' => (string)($tx['updated_at'] ?? ''),
            ];
        }
    }

    $comprobantes = [];
    if ($idVentaLegacy > 0 && existeTablaMysqli($conn, 'comprobantes_pago')) {
        $colsComp = obtenerColumnasTablaMysqli($conn, 'comprobantes_pago');
        if (!empty($colsComp) && in_array('idComprobante', $colsComp, true) && in_array('idVenta', $colsComp, true)) {
            $selectComp = ['idComprobante', 'idVenta'];
            foreach (['estado', 'monto', 'referenciaPago', 'observaciones', 'fechaAprobacion', 'datosMercadoPago', 'id_transferencia_pendiente'] as $optCol) {
                if (in_array($optCol, $colsComp, true)) {
                    $selectComp[] = $optCol;
                }
            }

            $sqlComp = "SELECT " . implode(', ', $selectComp) . "
                FROM comprobantes_pago
                WHERE idVenta = $idVentaLegacy
                ORDER BY idComprobante DESC";
            $resComp = $conn->query($sqlComp);
            while ($resComp && ($comp = $resComp->fetch_assoc())) {
                $idTxComp = (int)($comp['id_transferencia_pendiente'] ?? 0);
                $datosMpRaw = (string)($comp['datosMercadoPago'] ?? '');
                $datosMp = $datosMpRaw !== '' ? json_decode($datosMpRaw, true) : null;
                if ($idTxComp <= 0 && is_array($datosMp)) {
                    $idTxComp = (int)($datosMp['id_transferencia_pendiente'] ?? 0);
                }

                $comprobantes[] = [
                    'idComprobante' => (int)($comp['idComprobante'] ?? 0),
                    'idVenta' => (int)($comp['idVenta'] ?? 0),
                    'estado' => (string)($comp['estado'] ?? ''),
                    'monto' => round((float)($comp['monto'] ?? 0), 2),
                    'referenciaPago' => (string)($comp['referenciaPago'] ?? ''),
                    'observaciones' => (string)($comp['observaciones'] ?? ''),
                    'fechaAprobacion' => (string)($comp['fechaAprobacion'] ?? ''),
                    'id_transferencia_pendiente' => $idTxComp,
                    'datosMercadoPago' => is_array($datosMp) ? $datosMp : null,
                ];
            }
        }
    }

    return [
        'id_venta_legacy' => $idVentaLegacy,
        'comprobantes' => $comprobantes,
        'transferencias' => $transferencias,
        'resumen' => [
            'comprobantes_count' => count($comprobantes),
            'transferencias_count' => count($transferencias),
        ],
    ];
}

function buscarTransferenciaPendienteParaPago(mysqli $conn, array $pago, string $codigoMetodo = ''): ?array {
    if (!existeTablaMysqli($conn, 'transferencias_pendientes')) {
        return null;
    }

    $idTransferencia = (int)($pago['id_transferencia_pendiente'] ?? 0);
    $montoPago = round((float)($pago['monto'] ?? 0), 2);
    if ($idTransferencia > 0) {
        $resById = $conn->query("SELECT id_transferencia_pendiente, fuente, referencia, external_id, monto
            FROM transferencias_pendientes
            WHERE id_transferencia_pendiente = $idTransferencia
              AND estado = 'pendiente'
            LIMIT 1");
        if ($resById && $resById->num_rows > 0) {
            $rowById = $resById->fetch_assoc();
            $montoTx = round((float)($rowById['monto'] ?? 0), 2);
            if ($montoPago > 0 && abs($montoTx - $montoPago) > 0.01) {
                return null;
            }
            return $rowById;
        }
        return null;
    }

    $monto = $montoPago;
    if ($monto <= 0) {
        return null;
    }

    $refNorm = normalizarReferenciaTransferencia((string)($pago['referencia'] ?? ''));
    if ($refNorm === '') {
        // Sin referencia no asociamos automáticamente para evitar falsos positivos.
        return null;
    }

    $codigoMetodo = strtolower(trim($codigoMetodo));
    $filtroFuente = "1=1";
    if (in_array($codigoMetodo, ['qr', 'mercadopago', 'mercado_pago', 'mp'], true)) {
        $filtroFuente = "fuente IN ('mercadopago', 'email', 'otro')";
    } elseif (in_array($codigoMetodo, ['transferencia', 'transfer', 'cuenta_dni', 'cuentadni', 'banco'], true)) {
        $filtroFuente = "fuente IN ('cuenta_dni', 'email', 'otro')";
    }

    $montoSql = number_format($monto, 2, '.', '');
    $res = $conn->query("SELECT id_transferencia_pendiente, fuente, referencia, external_id, asunto, detalle, monto
        FROM transferencias_pendientes
        WHERE estado = 'pendiente'
          AND monto IS NOT NULL
          AND ABS(monto - $montoSql) <= 0.01
          AND $filtroFuente
        ORDER BY COALESCE(fecha_notificacion, created_at) DESC, id_transferencia_pendiente DESC
        LIMIT 150");
    if (!$res) {
        return null;
    }

    $best = null;
    $bestScore = -1;
    while ($row = $res->fetch_assoc()) {
        $refDb = normalizarReferenciaTransferencia((string)($row['referencia'] ?? ''));
        $extDb = normalizarReferenciaTransferencia((string)($row['external_id'] ?? ''));
        $asuntoDb = normalizarReferenciaTransferencia((string)($row['asunto'] ?? ''));
        $detalleDb = normalizarReferenciaTransferencia((string)($row['detalle'] ?? ''));

        $score = -1;
        if ($refDb !== '' && $refDb === $refNorm) {
            $score = 100;
        } elseif ($extDb !== '' && $extDb === $refNorm) {
            $score = 95;
        } elseif ($detalleDb !== '' && strpos($detalleDb, $refNorm) !== false) {
            $score = 80;
        } elseif ($asuntoDb !== '' && strpos($asuntoDb, $refNorm) !== false) {
            $score = 70;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
        }
    }

    if ($bestScore < 70 || !$best) {
        return null;
    }

    return $best;
}

function vincularTransferenciaPendienteConCobro(
    mysqli $conn,
    int $idTransferenciaPendiente,
    int $idVentaLegacy,
    string $ventaIdBalmanz,
    int $idComprobante,
    int $idCajero,
    string $nombreMetodo
): bool {
    if ($idTransferenciaPendiente <= 0 || $idVentaLegacy <= 0) {
        return false;
    }
    if (!existeTablaMysqli($conn, 'transferencias_pendientes')) {
        return false;
    }

    $obs = $conn->real_escape_string('Conciliada en cajero (venta ' . $ventaIdBalmanz . ', comprobante #' . $idComprobante . ', metodo ' . trim($nombreMetodo) . ').');
    $idVentaSql = (int)$idVentaLegacy;
    $idCajeroSql = max(0, (int)$idCajero);
    $idTxSql = (int)$idTransferenciaPendiente;

    $ok = $conn->query("UPDATE transferencias_pendientes
        SET estado = 'conciliada',
            id_venta = $idVentaSql,
            observaciones = TRIM(CONCAT(COALESCE(observaciones, ''), CASE WHEN COALESCE(observaciones, '') = '' THEN '' ELSE ' | ' END, '$obs')),
            updated_at = CURRENT_TIMESTAMP
        WHERE id_transferencia_pendiente = $idTxSql
          AND estado = 'pendiente'");

    if (!$ok || $conn->affected_rows <= 0) {
        $ya = $conn->query("SELECT id_transferencia_pendiente FROM transferencias_pendientes WHERE id_transferencia_pendiente = $idTxSql AND estado = 'conciliada' LIMIT 1");
        if (!$ya || $ya->num_rows === 0) {
            return false;
        }
    }

    if (existeTablaMysqli($conn, 'transferencias_email')) {
        $obsEmail = $conn->real_escape_string('Confirmada desde cajero por transferencia conciliada.');
        $conn->query("UPDATE transferencias_email te
            INNER JOIN transferencias_pendientes tp ON tp.id_transferencia_email = te.id_transferencia_email
            SET te.estado = 'confirmada',
                te.observaciones = TRIM(CONCAT(COALESCE(te.observaciones, ''), CASE WHEN COALESCE(te.observaciones, '') = '' THEN '' ELSE ' | ' END, '$obsEmail')),
                te.updated_at = CURRENT_TIMESTAMP
            WHERE tp.id_transferencia_pendiente = $idTxSql");
    }

    if ($idCajeroSql > 0) {
        // Marca mínima de auditoría en pendiente (si existe columna de usuario no se asume aquí).
        $conn->query("UPDATE transferencias_pendientes
            SET observaciones = TRIM(CONCAT(COALESCE(observaciones, ''), ' | Cajero ID: $idCajeroSql'))
            WHERE id_transferencia_pendiente = $idTxSql");
    }

    return true;
}

function asegurarVentaLegacyDesdeBalmanz(mysqli $conn, string $ventaId): array {
    $ventaId = trim($ventaId);
    if ($ventaId === '') {
        return ['ok' => false, 'error' => 'venta_id vacío'];
    }

    $ventaIdSafe = $conn->real_escape_string($ventaId);
    asegurarColumnasClienteBalmanzMysqli($conn);

    $resBal = $conn->query("SELECT venta_id, vendedor_cierre, id_cliente, nombre_cliente, modo_venta, items_count, cantidad_total, total, created_at FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    if (!$resBal || $resBal->num_rows === 0) {
        return ['ok' => false, 'error' => 'No existe venta balmanz para sincronizar'];
    }
    $ventaBal = $resBal->fetch_assoc();

    $totalSql = number_format((float)($ventaBal['total'] ?? 0), 2, '.', '');
    $modoVenta = $conn->real_escape_string(normalizarModoVentaServidor($ventaBal['modo_venta'] ?? 'minorista'));
    $nombreCliente = $conn->real_escape_string((string)($ventaBal['nombre_cliente'] ?? $ventaBal['vendedor_cierre'] ?? 'Mostrador Balmanz'));
    $idCliente = isset($ventaBal['id_cliente']) ? (int)$ventaBal['id_cliente'] : 0;
    $createdAt = $conn->real_escape_string((string)($ventaBal['created_at'] ?? date('Y-m-d H:i:s')));
    $nota = $conn->real_escape_string('Balmanz cierre ' . $ventaId);

    $colsVentas = obtenerColumnasTablaMysqli($conn, 'ventas');
    if (empty($colsVentas)) {
        return ['ok' => false, 'error' => 'No se pudo leer estructura de tabla ventas'];
    }

    $resExiste = $conn->query("SELECT idVenta FROM ventas WHERE codVenta = '$ventaIdSafe' LIMIT 1");
    if ($resExiste && $resExiste->num_rows > 0) {
        $row = $resExiste->fetch_assoc();
        $idVenta = (int)($row['idVenta'] ?? 0);
        $updateSets = [
            "total = $totalSql",
            "nombre = '$nombreCliente'"
        ];
        if (in_array('modo_venta', $colsVentas, true)) {
            $updateSets[] = "modo_venta = '$modoVenta'";
        }
        $conn->query("UPDATE ventas SET " . implode(', ', $updateSets) . " WHERE idVenta = $idVenta LIMIT 1");
        $created = false;
    } else {
        $insertCols = [];
        $insertVals = [];
        $addCol = function (string $col, string $valSql) use (&$insertCols, &$insertVals, $colsVentas) {
            if (in_array($col, $colsVentas, true)) {
                $insertCols[] = "`$col`";
                $insertVals[] = $valSql;
            }
        };

        $addCol('codVenta', "'$ventaIdSafe'");
        if ($idCliente > 0) {
            $addCol('idCliente', (string)$idCliente);
        }
        $addCol('nombre', "'$nombreCliente'");
        $addCol('total', "$totalSql");
        $addCol('fechaAlta', "'$createdAt'");
        $addCol('origen', "'vendedor'");
        $addCol('modo_venta', "'$modoVenta'");
        $addCol('estado', "'pendiente'");
        $addCol('idEstadoVenta', "1");
        $addCol('nota', "'$nota'");
        $addCol('metodoPago', "'pendiente'");
        $addCol('efectivo', "0");
        $addCol('vuelto', "0");
        if (in_array('metodoElegido', $colsVentas, true)) $addCol('metodoElegido', "'0'");
        if (in_array('idMetodoPago', $colsVentas, true)) $addCol('idMetodoPago', "NULL");

        if (empty($insertCols)) {
            return ['ok' => false, 'error' => 'No hay columnas válidas para insertar en ventas'];
        }

        $sqlInsVenta = "INSERT INTO ventas (" . implode(',', $insertCols) . ") VALUES (" . implode(',', $insertVals) . ")";
        if (!$conn->query($sqlInsVenta)) {
            return ['ok' => false, 'error' => 'No se pudo insertar en ventas: ' . $conn->error];
        }
        $idVenta = (int)$conn->insert_id;
        $created = true;
    }

    // Sincronizar venta_detalle siempre desde los datos reales de balmanz_ventas_detalles
    $colsVD = obtenerColumnasTablaMysqli($conn, 'venta_detalle');
    if (!empty($colsVD) && $idVenta > 0) {
        $conn->query("DELETE FROM venta_detalle WHERE idVenta = $idVenta");
        $detRes = $conn->query("SELECT bvd.codigo_producto, bvd.id_producto, bvd.nombre, bvd.precio, bvd.cantidad, bvd.subtotal 
                                FROM balmanz_ventas_detalles bvd 
                                WHERE bvd.venta_id = '$ventaIdSafe' AND bvd.estado_item = 'activo'
                                ORDER BY bvd.id ASC");
        if ($detRes) {
            while ($det = $detRes->fetch_assoc()) {
                $codigoProd = (int)($det['codigo_producto'] ?? 0);
                $idProdItem = (int)($det['id_producto'] ?? 0);
                $prod = null;
                if ($idProdItem > 0) {
                    $pRes = $conn->query("SELECT idProducto, codProd, codSubProd, detalle FROM productos WHERE idProducto = $idProdItem LIMIT 1");
                    if ($pRes && $pRes->num_rows > 0) $prod = $pRes->fetch_assoc();
                }
                if (!$prod && $codigoProd > 0) {
                    $prodRes = $conn->query("SELECT idProducto, codProd, codSubProd, detalle FROM productos WHERE codProd = $codigoProd LIMIT 1");
                    if ($prodRes && $prodRes->num_rows > 0) $prod = $prodRes->fetch_assoc();
                }

                $vdCols = [];
                $vdVals = [];
                $addVD = function (string $col, string $valSql) use (&$vdCols, &$vdVals, $colsVD) {
                    if (in_array($col, $colsVD, true)) {
                        $vdCols[] = "`$col`";
                        $vdVals[] = $valSql;
                    }
                };

                $nombreProd = $conn->real_escape_string((string)($det['nombre'] ?? 'Producto'));
                $precio = number_format((float)($det['precio'] ?? 0), 2, '.', '');
                $cantidad = number_format((float)($det['cantidad'] ?? 0), 3, '.', '');
                $totalLinea = number_format((float)($det['subtotal'] ?? 0), 2, '.', '');
                $detalleTxt = $conn->real_escape_string((string)($prod['detalle'] ?? ''));

                $addVD('idVenta', (string)$idVenta);
                $addVD('idProducto', isset($prod['idProducto']) ? (string)((int)$prod['idProducto']) : (string)$idProdItem);
                $addVD('cantidad', "$cantidad");
                $addVD('precio', "$precio");
                $addVD('totalLinea', "$totalLinea");
                $addVD('nombre', "'$nombreProd'");
                $addVD('detalle', "'$detalleTxt'");
                $addVD('codProd', (string)$codigoProd);
                $addVD('codSubProd', isset($prod['codSubProd']) ? (string)((int)$prod['codSubProd']) : '0');
                $addVD('idFraccionamiento', '0');

                if (!empty($vdCols)) {
                    $sqlVD = "INSERT INTO venta_detalle (" . implode(',', $vdCols) . ") VALUES (" . implode(',', $vdVals) . ")";
                    $conn->query($sqlVD);
                }
            }
        }
    }

    return ['ok' => true, 'idVenta' => $idVenta, 'created' => $created];
}

function registrarComprobanteDesdePagoBalmanz(mysqli $conn, int $idVentaLegacy, string $ventaIdBalmanz, array $pago, int $idCajero, ?array $transferenciaMatch = null): array {
    if ($idVentaLegacy <= 0) return ['ok' => false, 'error' => 'idVentaLegacy invalido'];

    $idMetodo = (int)($pago['id_metodo_pago'] ?? 0);
    if ($idMetodo <= 0) return ['ok' => false, 'error' => 'idMetodo invalido'];

    $metRes = $conn->query("SELECT codigo, nombre FROM balmanz_metodos_pago WHERE id_metodo_pago = $idMetodo LIMIT 1");
    if (!$metRes || $metRes->num_rows === 0) return ['ok' => false, 'error' => 'metodo no encontrado'];
    $met = $metRes->fetch_assoc();
    $codigoMetodo = (string)($met['codigo'] ?? 'otro');
    $nombreMetodo = (string)($met['nombre'] ?? 'MÃƒÂ©todo');

    $colsComp = obtenerColumnasTablaMysqli($conn, 'comprobantes_pago');
    if (empty($colsComp)) return ['ok' => false, 'error' => 'tabla comprobantes_pago no disponible'];

    $monto = round((float)($pago['monto'] ?? 0), 2);
    if ($monto <= 0) return ['ok' => false, 'error' => 'monto invalido'];

    $origen = mapearOrigenComprobantePorMetodo($codigoMetodo);
    $ref = $conn->real_escape_string((string)($pago['referencia'] ?? ''));
    $detalleOtro = $conn->real_escape_string((string)($pago['detalle_otro'] ?? ''));
    $idTransferenciaPendiente = (int)($transferenciaMatch['id_transferencia_pendiente'] ?? 0);
    $fuenteTransferencia = trim((string)($transferenciaMatch['fuente'] ?? ''));
    $obsComp = 'Cobro automÃƒÂ¡tico Balmanz: ' . $nombreMetodo;
    if ($idTransferenciaPendiente > 0) {
        $obsComp .= ' | Transferencia asociada #' . $idTransferenciaPendiente;
    }
    if ($fuenteTransferencia !== '') {
        $obsComp .= ' (' . $fuenteTransferencia . ')';
    }
    $obsCompEsc = $conn->real_escape_string($obsComp);
    $datosMp = $conn->real_escape_string(json_encode([
        'venta_id_balmanz' => $ventaIdBalmanz,
        'metodo_codigo' => $codigoMetodo,
        'metodo_nombre' => $nombreMetodo,
        'referencia' => $ref,
        'detalle_otro' => $detalleOtro,
        'id_transferencia_pendiente' => $idTransferenciaPendiente > 0 ? $idTransferenciaPendiente : null,
        'fuente_transferencia' => $fuenteTransferencia !== '' ? $fuenteTransferencia : null,
    ], JSON_UNESCAPED_UNICODE));

    $insCols = [];
    $insVals = [];
    $addC = function (string $col, string $valSql) use (&$insCols, &$insVals, $colsComp) {
        if (in_array($col, $colsComp, true)) {
            $insCols[] = "`$col`";
            $insVals[] = $valSql;
        }
    };

    $addC('idVenta', (string)$idVentaLegacy);
    $addC('archivo', "''");
    $addC('estado', "'aprobado'");
    $addC('idUsuarioAprobador', $idCajero > 0 ? (string)$idCajero : 'NULL');
    $addC('fechaAprobacion', 'NOW()');
    $addC('observaciones', "'$obsCompEsc'");
    $addC('idOrigenComprobante', (string)$origen);
    $addC('referenciaPago', $ref !== '' ? "'$ref'" : "'BAL-$ventaIdBalmanz'");
    $addC('monto', number_format($monto, 2, '.', ''));
    $addC('datosMercadoPago', "'$datosMp'");

    if (empty($insCols)) return ['ok' => false, 'error' => 'sin columnas para insertar comprobante'];

    $sqlComp = "INSERT INTO comprobantes_pago (" . implode(',', $insCols) . ") VALUES (" . implode(',', $insVals) . ")";
    if (!$conn->query($sqlComp)) return ['ok' => false, 'error' => 'insert comprobante fallido'];

    $idComprobante = (int)$conn->insert_id;
    if ($idComprobante <= 0) return ['ok' => false, 'error' => 'idComprobante invalido'];

    $transferenciaVinculada = null;
    if ($idTransferenciaPendiente > 0) {
        $okLink = vincularTransferenciaPendienteConCobro(
            $conn,
            $idTransferenciaPendiente,
            $idVentaLegacy,
            $ventaIdBalmanz,
            $idComprobante,
            $idCajero,
            $nombreMetodo
        );
        if ($okLink) {
            $transferenciaVinculada = [
                'id_transferencia_pendiente' => $idTransferenciaPendiente,
                'fuente' => $fuenteTransferencia,
                'idComprobante' => $idComprobante,
                'idVenta' => $idVentaLegacy,
            ];
        }
    }

    // Decidir si generar factura ARCA: no facturar imputación a cta cte.
    $debeGenerarFactura = false;
    $facturarEfectivo = false;
    $metodosJsonCfg = null;
    $cfgEfectivo = $conn->query("SELECT facturar_cobros_efectivo, arca_metodos_facturar_json FROM config WHERE idConfig = 1 LIMIT 1");
    if ($cfgEfectivo && $cfgEfectivo->num_rows > 0) {
        $rowCfgF = $cfgEfectivo->fetch_assoc();
        $facturarEfectivo = (bool)($rowCfgF['facturar_cobros_efectivo'] ?? 0);
        $metodosJsonCfg = (string)($rowCfgF['arca_metodos_facturar_json'] ?? '');
    }
    $debeGenerarFactura = arca_debe_facturar_metodo($codigoMetodo, $facturarEfectivo, $metodosJsonCfg);

    if ($debeGenerarFactura) {
        prepararComprobanteArcaPendiente($conn, $idVentaLegacy, $idComprobante, $monto, $codigoMetodo, $nombreMetodo, $ref, $ventaIdBalmanz);
    }

    return [
        'ok' => true,
        'idComprobante' => $idComprobante,
        'transferencia' => $transferenciaVinculada,
    ];
}

function esMetodoNoEfectivoBalmanz(string $codigoMetodo): bool {
    $codigo = strtolower(trim($codigoMetodo));
    return !in_array($codigo, ['efectivo', 'cash', 'efvo'], true);
}

function prepararComprobanteArcaPendiente(
    mysqli $conn,
    int $idVentaLegacy,
    int $idComprobante,
    float $monto,
    string $codigoMetodo,
    string $nombreMetodo,
    string $referenciaPago,
    string $ventaIdBalmanz = '',
    int $idClienteForzado = 0,
    string $origenArca = ''
): void {
    if ($idComprobante <= 0 || $monto <= 0) {
        return;
    }
    if ($idVentaLegacy <= 0 && $idClienteForzado <= 0) {
        return;
    }

    $facturarEfectivo = false;
    $metodosJsonCfg = null;
    $cfgEfectivo = $conn->query("SELECT facturar_cobros_efectivo, arca_metodos_facturar_json FROM config WHERE idConfig = 1 LIMIT 1");
    if ($cfgEfectivo && $cfgEfectivo->num_rows > 0) {
        $rowCfgF = $cfgEfectivo->fetch_assoc();
        $facturarEfectivo = (bool)($rowCfgF['facturar_cobros_efectivo'] ?? 0);
        $metodosJsonCfg = (string)($rowCfgF['arca_metodos_facturar_json'] ?? '');
    }
    if (!arca_debe_facturar_metodo($codigoMetodo, $facturarEfectivo, $metodosJsonCfg)) {
        return;
    }

    $colsArca = obtenerColumnasTablaMysqli($conn, 'facturas_arca');
    if (empty($colsArca)) {
        return;
    }

    $idCompCheck = (int)$idComprobante;
    $existe = $conn->query("SELECT idFacturaArca FROM facturas_arca WHERE idComprobante = $idCompCheck LIMIT 1");
    if ($existe && $existe->num_rows > 0) {
        return;
    }

    $ptoVta = 1;
    $cfgRes = $conn->query("SELECT afip_pto_vta FROM config WHERE idConfig = 1 LIMIT 1");
    if ($cfgRes && $cfgRes->num_rows > 0) {
        $cfg = $cfgRes->fetch_assoc();
        $ptoCfg = (int)($cfg['afip_pto_vta'] ?? 0);
        if ($ptoCfg > 0) {
            $ptoVta = $ptoCfg;
        }
    }

    $idCliente = $idClienteForzado > 0 ? $idClienteForzado : 0;
    $ventaIdBal = trim($ventaIdBalmanz);
    if ($idCliente <= 0 && $ventaIdBal !== '') {
        $vid = $conn->real_escape_string($ventaIdBal);
        $ventaRes = $conn->query("SELECT id_cliente FROM balmanz_ventas WHERE venta_id = '$vid' LIMIT 1");
        if ($ventaRes && $ventaRes->num_rows > 0) {
            $idCliente = (int)($ventaRes->fetch_assoc()['id_cliente'] ?? 0);
        }
    }
    if ($idCliente <= 0 && $idVentaLegacy > 0) {
        $ventaRes = $conn->query("SELECT idCliente FROM ventas WHERE idVenta = $idVentaLegacy LIMIT 1");
        if ($ventaRes && $ventaRes->num_rows > 0) {
            $idCliente = (int)($ventaRes->fetch_assoc()['idCliente'] ?? 0);
        }
    }

    $tipoFactura = decidirTipoFacturaArcaAutomatico($conn, $idCliente > 0 ? $idCliente : null);
    $importes = arca_calcular_importes_iva($monto);
    $importeTotal = $importes['total'];
    $importeNeto = $importes['neto'];
    $importeIVA = $importes['iva'];
    $referenciaSegura = $conn->real_escape_string(trim($referenciaPago));
    $observacion = 'Pendiente ARCA (auto) - metodo: ' . trim($nombreMetodo) . ' [' . trim($codigoMetodo) . ']';
    if ($origenArca === 'cobro_cta_cte') {
        $observacion .= ' - cobro cuenta corriente';
    }
    if ($referenciaSegura !== '') {
        $observacion .= ' ref: ' . $referenciaSegura;
    }
    $observacion = $conn->real_escape_string($observacion);
    $rSocial = $conn->real_escape_string((string)($tipoFactura['rSocial'] ?? 'Consumidor Final'));
    $nroDocSql = $conn->real_escape_string((string)($tipoFactura['nroDoc'] ?? '0'));
    $tipoDoc = (int)($tipoFactura['tipoDoc'] ?? 99);
    $idTipo = (int)($tipoFactura['idTipoFactura'] ?? 6);
    $impTotalSql = number_format($importeTotal, 2, '.', '');
    $impNetoSql = number_format($importeNeto, 2, '.', '');
    $impIvaSql = number_format($importeIVA, 2, '.', '');

    $insColsArca = [];
    $insValsArca = [];
    $addArca = function (string $col, string $valSql) use (&$insColsArca, &$insValsArca, $colsArca): void {
        if (in_array($col, $colsArca, true)) {
            $insColsArca[] = "`$col`";
            $insValsArca[] = $valSql;
        }
    };

    $addArca('idVenta', (string)$idVentaLegacy);
    $addArca('idComprobante', (string)$idComprobante);
    $addArca('idTipoFactura', (string)$idTipo);
    $addArca('ptoVenta', (string)$ptoVta);
    $addArca('PtoVta', (string)$ptoVta);
    $addArca('CbteTipo', (string)$idTipo);
    $addArca('tipoDoc', (string)$tipoDoc);
    $addArca('DocTipo', (string)$tipoDoc);
    $addArca('nroDoc', "'$nroDocSql'");
    $addArca('DocNro', "'$nroDocSql'");
    $addArca('importeTotal', $impTotalSql);
    $addArca('ImpTotal', $impTotalSql);
    $addArca('importeNeto', $impNetoSql);
    $addArca('ImpNeto', $impNetoSql);
    $addArca('importeIVA', $impIvaSql);
    $addArca('ImpIva', $impIvaSql);
    $addArca('fechaEmision', 'NOW()');
    $addArca('fecha', 'NOW()');
    $addArca('concepto', '1');
    $addArca('observaciones', "'$observacion'");
    $addArca('observacion', "'$observacion'");
    $addArca('rSocial', "'$rSocial'");
    $addArca('moneda', "'PES'");
    $addArca('cae', "''");

    if (empty($insColsArca)) {
        return;
    }

    $sqlArca = "INSERT INTO facturas_arca (" . implode(',', $insColsArca) . ") VALUES (" . implode(',', $insValsArca) . ")";
    if (!$conn->query($sqlArca)) {
        error_log('ARCA pendiente INSERT falló: ' . $conn->error . ' SQL=' . $sqlArca);
        return;
    }

    $idFacturaArca = (int)$conn->insert_id;
    if ($idFacturaArca <= 0) {
        return;
    }

    $colsComp = obtenerColumnasTablaMysqli($conn, 'comprobantes_pago');
    if (in_array('idFacturaArca', $colsComp, true)) {
        $conn->query("UPDATE comprobantes_pago SET idFacturaArca = $idFacturaArca WHERE idComprobante = $idComprobante");
    }
}

function registrarArcaPendienteCobroCtaCteMysqli(
    mysqli $conn,
    int $idCliente,
    int $idCajero,
    float $monto,
    string $codigoMetodo,
    string $nombreMetodo,
    string $referencia
): void {
    if ($idCliente <= 0 || $monto <= 0) {
        return;
    }

    $facturarEfectivo = false;
    $metodosJsonCfg = null;
    $cfgEfectivo = $conn->query("SELECT facturar_cobros_efectivo, arca_metodos_facturar_json FROM config WHERE idConfig = 1 LIMIT 1");
    if ($cfgEfectivo && $cfgEfectivo->num_rows > 0) {
        $rowCfgF = $cfgEfectivo->fetch_assoc();
        $facturarEfectivo = (bool)($rowCfgF['facturar_cobros_efectivo'] ?? 0);
        $metodosJsonCfg = (string)($rowCfgF['arca_metodos_facturar_json'] ?? '');
    }
    if (!arca_debe_facturar_metodo($codigoMetodo, $facturarEfectivo, $metodosJsonCfg)) {
        return;
    }

    $colsComp = obtenerColumnasTablaMysqli($conn, 'comprobantes_pago');
    if (empty($colsComp)) {
        return;
    }

    $origen = mapearOrigenComprobantePorMetodo($codigoMetodo);
    $ref = $conn->real_escape_string($referencia);
    $obsCompEsc = $conn->real_escape_string('Cobro cuenta corriente: ' . $nombreMetodo);
    $datosMp = $conn->real_escape_string(json_encode([
        'fuente' => 'cobro_cta_cte',
        'id_cliente' => $idCliente,
        'metodo_codigo' => $codigoMetodo,
        'metodo_nombre' => $nombreMetodo,
        'referencia' => $referencia,
    ], JSON_UNESCAPED_UNICODE));

    $insCols = [];
    $insVals = [];
    $addC = function (string $col, string $valSql) use (&$insCols, &$insVals, $colsComp): void {
        if (in_array($col, $colsComp, true)) {
            $insCols[] = "`$col`";
            $insVals[] = $valSql;
        }
    };
    $addC('idVenta', '0');
    $addC('archivo', "''");
    $addC('estado', "'aprobado'");
    $addC('idUsuarioAprobador', $idCajero > 0 ? (string)$idCajero : 'NULL');
    $addC('fechaAprobacion', 'NOW()');
    $addC('observaciones', "'$obsCompEsc'");
    $addC('idOrigenComprobante', (string)$origen);
    $addC('referenciaPago', $ref !== '' ? "'$ref'" : "'CTA-$idCliente'");
    $addC('monto', number_format($monto, 2, '.', ''));
    $addC('datosMercadoPago', "'$datosMp'");
    if (empty($insCols)) {
        return;
    }
    $sqlComp = "INSERT INTO comprobantes_pago (" . implode(',', $insCols) . ") VALUES (" . implode(',', $insVals) . ")";
    if (!$conn->query($sqlComp)) {
        return;
    }
    $idComprobante = (int)$conn->insert_id;
    if ($idComprobante <= 0) {
        return;
    }

    prepararComprobanteArcaPendiente(
        $conn,
        0,
        $idComprobante,
        $monto,
        $codigoMetodo,
        $nombreMetodo,
        $referencia,
        '',
        $idCliente,
        'cobro_cta_cte'
    );
}

function obtenerVentasRecientes($conn, $limit = 8) {
    $limit = max(1, (int)$limit);
    $result = $conn->query("SELECT id AS numero_venta, venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, items_json, created_at FROM balmanz_ventas ORDER BY created_at DESC LIMIT $limit");
    $ventas = [];
    while ($row = $result->fetch_assoc()) {
        $row['numero_venta'] = (int)($row['numero_venta'] ?? 0);
        $row['anulados_count'] = 0;
        $row['anulados_total'] = 0;

        $detalle = obtenerDetalleVentaBalmanzNormalizado($conn, (string)($row['venta_id'] ?? ''), $row['items_json'] ?? '');
        $anulados = $detalle['anulados'];
        $activos = $detalle['activos'];

        if (!empty($anulados)) {
            $row['anulados_count'] = count($anulados);
            $anuladosTotal = 0;
            foreach ($anulados as $anulado) {
                $anuladosTotal += (float)($anulado['subtotal'] ?? 0);
            }
            $row['anulados_total'] = round($anuladosTotal, 2);
        }

        $preview = [];
        $maxPreview = min(3, count($activos));
        for ($i = 0; $i < $maxPreview; $i++) {
            $itemPrev = $activos[$i];
            $preview[] = [
                'codigo_producto' => (string)($itemPrev['codigo_producto'] ?? ''),
                'nombre' => (string)($itemPrev['nombre'] ?? 'Producto'),
                'cantidad' => (float)($itemPrev['cantidad'] ?? 0),
                'subtotal' => round((float)($itemPrev['subtotal'] ?? 0), 2),
            ];
        }
        $row['detalle_preview'] = $preview;
        $row['detalle_preview_restantes'] = max(0, count($activos) - count($preview));

        $asociaciones = obtenerAsociacionesCobroVentaMysqli($conn, (string)($row['venta_id'] ?? ''));
        $row['comprobantes_asociados_count'] = (int)($asociaciones['resumen']['comprobantes_count'] ?? 0);
        $row['transferencias_asociadas_count'] = (int)($asociaciones['resumen']['transferencias_count'] ?? 0);
        $row['comprobantes_asociados'] = array_slice((array)($asociaciones['comprobantes'] ?? []), 0, 3);
        $row['transferencias_asociadas'] = array_slice((array)($asociaciones['transferencias'] ?? []), 0, 3);

        unset($row['items_json']);
        $ventas[] = $row;
    }
    return $ventas;
}

function obtenerVendedoresActivosConColor($conn) {
    asegurarColumnaDestinoVendedorMysqli($conn);
    $whereDest = whereDestinoVendedorSql('carniceria');
    $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono FROM balmanz_vendedores WHERE activo = 1 AND $whereDest ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
    $vendedores = [];
    while ($row = $result->fetch_assoc()) {
        $row['codigo'] = normalizarCodigoVendedorSimple((string)$row['codigo']);
        $row['icono'] = escaparIconoVendedor((string)($row['icono'] ?? 'fa-user-circle'));
        $vendedores[] = $row;
    }
    return $vendedores;
}

function obtenerResumenDiaPanel($conn): array {
    $hoy = date('Y-m-d');
    $desde = $conn->real_escape_string($hoy . ' 00:00:00');
    $hasta = $conn->real_escape_string($hoy . ' 23:59:59');

    $resTot = $conn->query("SELECT COUNT(*) AS ventas, COALESCE(SUM(total),0) AS total, COALESCE(SUM(cantidad_total),0) AS kg FROM balmanz_ventas WHERE created_at BETWEEN '$desde' AND '$hasta'");
    $totRow = $resTot ? $resTot->fetch_assoc() : ['ventas' => 0, 'total' => 0, 'kg' => 0];

    $ventasHoy = (int)($totRow['ventas'] ?? 0);
    $totalHoy = round((float)($totRow['total'] ?? 0), 2);
    $kgHoy = round((float)($totRow['kg'] ?? 0), 3);
    $ticketProm = $ventasHoy > 0 ? round($totalHoy / $ventasHoy, 2) : 0;

    $resTop = $conn->query("SELECT v.codigo_vendedor_cierre, v.vendedor_cierre, COUNT(*) AS ventas, COALESCE(SUM(v.total),0) AS total, COALESCE(SUM(v.cantidad_total),0) AS kg, COALESCE(MAX(vend.icono), 'fa-user-circle') AS icono FROM balmanz_ventas v LEFT JOIN balmanz_vendedores vend ON vend.codigo = v.codigo_vendedor_cierre WHERE v.created_at BETWEEN '$desde' AND '$hasta' GROUP BY v.codigo_vendedor_cierre, v.vendedor_cierre ORDER BY total DESC, ventas DESC LIMIT 1");
    $top = null;
    if ($resTop && $resTop->num_rows > 0) {
        $topRow = $resTop->fetch_assoc();
        $top = [
            'codigo_vendedor' => (string)($topRow['codigo_vendedor_cierre'] ?? ''),
            'vendedor' => (string)($topRow['vendedor_cierre'] ?? 'Sin vendedor'),
            'ventas' => (int)($topRow['ventas'] ?? 0),
            'total' => round((float)($topRow['total'] ?? 0), 2),
            'kg' => round((float)($topRow['kg'] ?? 0), 3),
            'icono' => escaparIconoVendedor((string)($topRow['icono'] ?? 'fa-user-circle')),
        ];
    }

    $resTopCobrador = $conn->query("SELECT TRIM(COALESCE(nombre_cajero_cobro,'')) AS cobrador, COUNT(*) AS cobros, COALESCE(SUM(total_pagado),0) AS total_cobrado FROM balmanz_ventas WHERE created_at BETWEEN '$desde' AND '$hasta' AND TRIM(COALESCE(nombre_cajero_cobro,'')) <> '' AND COALESCE(total_pagado,0) > 0 GROUP BY TRIM(COALESCE(nombre_cajero_cobro,'')) ORDER BY total_cobrado DESC, cobros DESC LIMIT 1");
    $topCobrador = null;
    if ($resTopCobrador && $resTopCobrador->num_rows > 0) {
        $topCobRow = $resTopCobrador->fetch_assoc();
        $topCobrador = [
            'cobrador' => (string)($topCobRow['cobrador'] ?? ''),
            'cobros' => (int)($topCobRow['cobros'] ?? 0),
            'total_cobrado' => round((float)($topCobRow['total_cobrado'] ?? 0), 2),
        ];
    }

    $topCobradores = [];
    $resTopCobradores = $conn->query("SELECT TRIM(COALESCE(nombre_cajero_cobro,'')) AS cobrador, COUNT(*) AS cobros, COALESCE(SUM(total_pagado),0) AS total_cobrado FROM balmanz_ventas WHERE created_at BETWEEN '$desde' AND '$hasta' AND TRIM(COALESCE(nombre_cajero_cobro,'')) <> '' AND COALESCE(total_pagado,0) > 0 GROUP BY TRIM(COALESCE(nombre_cajero_cobro,'')) ORDER BY total_cobrado DESC, cobros DESC LIMIT 3");
    if ($resTopCobradores) {
        while ($cRow = $resTopCobradores->fetch_assoc()) {
            $topCobradores[] = [
                'cobrador' => (string)($cRow['cobrador'] ?? ''),
                'cobros' => (int)($cRow['cobros'] ?? 0),
                'total_cobrado' => round((float)($cRow['total_cobrado'] ?? 0), 2),
            ];
        }
    }

    return [
        'fecha' => $hoy,
        'ventas_hoy' => $ventasHoy,
        'total_hoy' => $totalHoy,
        'kg_hoy' => $kgHoy,
        'ticket_promedio' => $ticketProm,
        'mejor_vendedor' => $top,
        'mejor_cobrador' => $topCobrador,
        'top_cobradores' => $topCobradores,
    ];
}

function asegurarTablasRepartoAsignacionesMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS ventas_chofer (
        idVentaConductor INT NOT NULL AUTO_INCREMENT,
        idVehiculo INT NOT NULL DEFAULT 0,
        idUsuarioChofer INT NOT NULL DEFAULT 0,
        cliente VARCHAR(255) DEFAULT NULL,
        total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nota TEXT DEFAULT NULL,
        fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idVentaConductor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $conn->query("CREATE TABLE IF NOT EXISTS detalle_venta_chofer (
        idDetalleVentaConductor INT NOT NULL AUTO_INCREMENT,
        idVentaConductor INT NOT NULL,
        idStockVehiculo INT NOT NULL DEFAULT 0,
        idProducto INT NOT NULL DEFAULT 0,
        cantidad DECIMAL(14,3) NOT NULL DEFAULT 0.000,
        precio DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (idDetalleVentaConductor),
        KEY idx_venta_conductor (idVentaConductor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $conn->query("CREATE TABLE IF NOT EXISTS chofer_recordatorios_deuda (
        id INT AUTO_INCREMENT PRIMARY KEY,
        idCliente INT NOT NULL,
        idVehiculo INT NOT NULL DEFAULT 0,
        fecha_aviso DATE NOT NULL,
        nota VARCHAR(255) NOT NULL DEFAULT '',
        creado_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        actualizado_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_cliente_vehiculo (idCliente, idVehiculo),
        INDEX idx_cliente (idCliente),
        INDEX idx_fecha (fecha_aviso)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $colsVentasChofer = obtenerColumnasTablaMysqli($conn, 'ventas_chofer');
    $alterVentasChofer = [];
    if (!in_array('venta_id_balmanz', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN venta_id_balmanz VARCHAR(60) NULL DEFAULT NULL AFTER fechaRegistro";
    }
    if (!in_array('numero_venta_balmanz', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN numero_venta_balmanz INT NULL DEFAULT NULL AFTER venta_id_balmanz";
    }
    if (!in_array('id_cliente', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN id_cliente INT NULL DEFAULT NULL AFTER numero_venta_balmanz";
    }
    if (!in_array('telefono_cliente', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN telefono_cliente VARCHAR(120) NULL DEFAULT NULL AFTER id_cliente";
    }
    if (!in_array('direccion_entrega', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN direccion_entrega VARCHAR(255) NULL DEFAULT NULL AFTER telefono_cliente";
    }
    if (!in_array('forma_cobro', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN forma_cobro VARCHAR(30) NOT NULL DEFAULT 'efectivo' AFTER direccion_entrega";
    }
    if (!in_array('monto_cobrar', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN monto_cobrar DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER forma_cobro";
    }
    if (!in_array('estado_entrega', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN estado_entrega VARCHAR(20) NOT NULL DEFAULT 'pendiente' AFTER monto_cobrar";
    }
    if (!in_array('origen', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN origen VARCHAR(30) NOT NULL DEFAULT 'manual' AFTER estado_entrega";
    }
    if (!in_array('entregado_at', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN entregado_at DATETIME NULL DEFAULT NULL AFTER origen";
    }
    if (!in_array('cobrado_at', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN cobrado_at DATETIME NULL DEFAULT NULL AFTER entregado_at";
    }
    if (!in_array('monto_cobrado', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN monto_cobrado DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER cobrado_at";
    }
    if (!in_array('rendido_at', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN rendido_at DATETIME NULL DEFAULT NULL AFTER monto_cobrado";
    }
    if (!in_array('devuelto_at', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN devuelto_at DATETIME NULL DEFAULT NULL AFTER rendido_at";
    }
    if (!in_array('motivo_no_entrega', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN motivo_no_entrega TEXT NULL DEFAULT NULL AFTER devuelto_at";
    }
    if (!in_array('ctacte_registrada_at', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN ctacte_registrada_at DATETIME NULL DEFAULT NULL AFTER motivo_no_entrega";
    }
    if (!in_array('stock_restaurado_at', $colsVentasChofer, true)) {
        $afterStock = in_array('id_rendicion', $colsVentasChofer, true) ? 'id_rendicion' : 'ctacte_registrada_at';
        $alterVentasChofer[] = "ADD COLUMN stock_restaurado_at DATETIME NULL DEFAULT NULL AFTER $afterStock";
    }
    if (!in_array('id_rendicion', $colsVentasChofer, true)) {
        $alterVentasChofer[] = "ADD COLUMN id_rendicion INT NULL DEFAULT NULL AFTER stock_restaurado_at";
    }
    if (!empty($alterVentasChofer)) {
        $conn->query("ALTER TABLE ventas_chofer " . implode(', ', $alterVentasChofer));
    }

    asegurarTablaRendicionesChoferMysqli($conn);

    $colsDetalleChofer = obtenerColumnasTablaMysqli($conn, 'detalle_venta_chofer');
    $alterDetalleChofer = [];
    if (!in_array('codigo_producto', $colsDetalleChofer, true)) {
        $alterDetalleChofer[] = "ADD COLUMN codigo_producto VARCHAR(60) NULL DEFAULT NULL AFTER subtotal";
    }
    if (!in_array('nombre_producto', $colsDetalleChofer, true)) {
        $alterDetalleChofer[] = "ADD COLUMN nombre_producto VARCHAR(255) NULL DEFAULT NULL AFTER codigo_producto";
    }
    if (!in_array('unidad', $colsDetalleChofer, true)) {
        $alterDetalleChofer[] = "ADD COLUMN unidad VARCHAR(20) NULL DEFAULT NULL AFTER nombre_producto";
    }
    if (!empty($alterDetalleChofer)) {
        $conn->query("ALTER TABLE detalle_venta_chofer " . implode(', ', $alterDetalleChofer));
    }

    $verificada = true;
}

function obtenerChoferesRepartoMysqli(mysqli $conn): array {
    $choferes = [];
    $res = $conn->query("SELECT u.idUsuario, u.nombre, u.celular,
            v.idVehiculo,
            COALESCE(v.patente, '') AS patente,
            COALESCE(v.descripcion, '') AS descripcion_vehiculo
        FROM usuario u
        LEFT JOIN vehiculos v ON v.idUsuarioChoferAsignado = u.idUsuario
        WHERE u.activo = 1 AND u.rol = 6
        ORDER BY u.nombre ASC, v.patente ASC, v.descripcion ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $idUsuario = (int)($row['idUsuario'] ?? 0);
            if ($idUsuario <= 0) {
                continue;
            }
            if (!isset($choferes[$idUsuario])) {
                $choferes[$idUsuario] = [
                    'idUsuario' => $idUsuario,
                    'nombre' => (string)($row['nombre'] ?? 'Chofer'),
                    'celular' => (string)($row['celular'] ?? ''),
                    'idVehiculo' => (int)($row['idVehiculo'] ?? 0),
                    'patente' => (string)($row['patente'] ?? ''),
                    'descripcion_vehiculo' => (string)($row['descripcion_vehiculo'] ?? ''),
                ];
            }
            if ((int)($choferes[$idUsuario]['idVehiculo'] ?? 0) <= 0 && (int)($row['idVehiculo'] ?? 0) > 0) {
                $choferes[$idUsuario]['idVehiculo'] = (int)($row['idVehiculo'] ?? 0);
                $choferes[$idUsuario]['patente'] = (string)($row['patente'] ?? '');
                $choferes[$idUsuario]['descripcion_vehiculo'] = (string)($row['descripcion_vehiculo'] ?? '');
            }
        }
    }
    return array_values($choferes);
}

function obtenerVehiculoAsignadoChoferMysqli(mysqli $conn, int $idChofer): ?array {
    if ($idChofer <= 0) {
        return null;
    }

    $res = $conn->query("SELECT idVehiculo, patente, descripcion
        FROM vehiculos
        WHERE idUsuarioChoferAsignado = $idChofer
        ORDER BY patente ASC, descripcion ASC, idVehiculo ASC
        LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return null;
    }

    return $res->fetch_assoc();
}

function sqlMontoPendienteRendicionReparto(string $alias = 'vc'): string {
    return "CASE
                WHEN COALESCE($alias.forma_cobro, 'efectivo') = 'cuenta_corriente'
                     AND COALESCE($alias.origen, 'manual') <> 'cobro_ctacte_chofer'
                THEN COALESCE($alias.monto_cobrado, 0)
                WHEN COALESCE($alias.monto_cobrado, 0) > 0 THEN $alias.monto_cobrado
                ELSE COALESCE($alias.monto_cobrar, 0)
            END";
}

function sqlMontoTotalRendicionReparto(string $alias = 'vc'): string {
    return "CASE WHEN COALESCE($alias.total, 0) > 0 THEN $alias.total ELSE " . sqlMontoPendienteRendicionReparto($alias) . " END";
}

function asegurarTablaRendicionesChoferMysqli(mysqli $conn): void {
    static $ok = false;
    if ($ok) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_rendiciones_chofer (
        id_rendicion INT NOT NULL AUTO_INCREMENT,
        id_turno_caja INT NOT NULL DEFAULT 0,
        id_cajero INT NOT NULL DEFAULT 0,
        nombre_cajero VARCHAR(180) DEFAULT NULL,
        id_chofer INT NOT NULL DEFAULT 0,
        nombre_chofer VARCHAR(180) DEFAULT NULL,
        id_vehiculo INT NOT NULL DEFAULT 0,
        patente_vehiculo VARCHAR(80) DEFAULT NULL,
        descripcion_vehiculo VARCHAR(180) DEFAULT NULL,
        id_movimiento_caja INT DEFAULT NULL,
        cantidad_cobros INT NOT NULL DEFAULT 0,
        cantidad_devoluciones INT NOT NULL DEFAULT 0,
        monto_caja DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        total_rendicion DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        observacion TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_rendicion),
        KEY idx_rend_chofer (id_chofer),
        KEY idx_rend_vehiculo (id_vehiculo),
        KEY idx_rend_fecha (created_at),
        KEY idx_rend_turno (id_turno_caja)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $ok = true;
}

function obtenerHistorialRendicionesChoferMysqli(mysqli $conn, string $fechaDesde = '', string $fechaHasta = '', int $idChofer = 0, int $limit = 100): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);
    asegurarTablaRendicionesChoferMysqli($conn);

    $limit = max(1, min(300, $limit));
    $where = ['1=1'];
    if ($fechaDesde !== '') {
        $where[] = "DATE(r.created_at) >= '" . $conn->real_escape_string($fechaDesde) . "'";
    }
    if ($fechaHasta !== '') {
        $where[] = "DATE(r.created_at) <= '" . $conn->real_escape_string($fechaHasta) . "'";
    }
    if ($idChofer > 0) {
        $where[] = 'r.id_chofer = ' . (int)$idChofer;
    }
    $whereSql = implode(' AND ', $where);

    $items = [];
    $res = $conn->query("SELECT r.*,
            COALESCE(u.nombre, r.nombre_chofer, 'Chofer') AS nombre_chofer_live,
            COALESCE(v.patente, r.patente_vehiculo, '') AS patente_live,
            COALESCE(v.descripcion, r.descripcion_vehiculo, '') AS descripcion_live,
            COALESCE(c.nombre, r.nombre_cajero, 'Cajero') AS nombre_cajero_live
        FROM balmanz_rendiciones_chofer r
        LEFT JOIN usuario u ON u.idUsuario = r.id_chofer
        LEFT JOIN usuario c ON c.idUsuario = r.id_cajero
        LEFT JOIN vehiculos v ON v.idVehiculo = r.id_vehiculo
        WHERE $whereSql
        ORDER BY r.created_at DESC, r.id_rendicion DESC
        LIMIT $limit");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = [
                'id_rendicion' => (int)($row['id_rendicion'] ?? 0),
                'created_at' => (string)($row['created_at'] ?? ''),
                'id_chofer' => (int)($row['id_chofer'] ?? 0),
                'nombre_chofer' => (string)($row['nombre_chofer_live'] ?? $row['nombre_chofer'] ?? 'Chofer'),
                'id_vehiculo' => (int)($row['id_vehiculo'] ?? 0),
                'patente' => (string)($row['patente_live'] ?? $row['patente_vehiculo'] ?? ''),
                'descripcion_vehiculo' => (string)($row['descripcion_live'] ?? $row['descripcion_vehiculo'] ?? ''),
                'id_cajero' => (int)($row['id_cajero'] ?? 0),
                'nombre_cajero' => (string)($row['nombre_cajero_live'] ?? $row['nombre_cajero'] ?? 'Cajero'),
                'id_turno_caja' => (int)($row['id_turno_caja'] ?? 0),
                'id_movimiento_caja' => (int)($row['id_movimiento_caja'] ?? 0),
                'cantidad_cobros' => (int)($row['cantidad_cobros'] ?? 0),
                'cantidad_devoluciones' => (int)($row['cantidad_devoluciones'] ?? 0),
                'monto_caja' => round((float)($row['monto_caja'] ?? 0), 2),
                'total_rendicion' => round((float)($row['total_rendicion'] ?? 0), 2),
                'observacion' => (string)($row['observacion'] ?? ''),
            ];
        }
    }

    // Fallback: movimientos de caja antiguos sin fila en historial
    if (empty($items) || ($fechaDesde === '' && $fechaHasta === '' && $idChofer <= 0 && count($items) < 20)) {
        asegurarTablaMovimientosCajaMysqli($conn);
        $whereMov = ["m.referencia = 'rendicion_chofer'", "m.estado = 'confirmado'"];
        if ($fechaDesde !== '') {
            $whereMov[] = "DATE(m.created_at) >= '" . $conn->real_escape_string($fechaDesde) . "'";
        }
        if ($fechaHasta !== '') {
            $whereMov[] = "DATE(m.created_at) <= '" . $conn->real_escape_string($fechaHasta) . "'";
        }
        $whereMovSql = implode(' AND ', $whereMov);
        $idsExistentes = [];
        foreach ($items as $it) {
            $idMov = (int)($it['id_movimiento_caja'] ?? 0);
            if ($idMov > 0) {
                $idsExistentes[$idMov] = true;
            }
        }
        $resMov = $conn->query("SELECT m.id_movimiento, m.id_turno_caja, m.id_cajero, m.monto, m.descripcion, m.created_at,
                COALESCE(c.nombre, 'Cajero') AS nombre_cajero
            FROM balmanz_movimientos_caja m
            LEFT JOIN usuario c ON c.idUsuario = m.id_cajero
            WHERE $whereMovSql
            ORDER BY m.created_at DESC, m.id_movimiento DESC
            LIMIT $limit");
        if ($resMov) {
            while ($row = $resMov->fetch_assoc()) {
                $idMov = (int)($row['id_movimiento'] ?? 0);
                if ($idMov > 0 && isset($idsExistentes[$idMov])) {
                    continue;
                }
                $desc = (string)($row['descripcion'] ?? '');
                $idChoferMov = 0;
                $nombreChoferMov = 'Chofer';
                if (preg_match('/Rendici[oó]n chofer #(\d+)\s+([^\·]+)/u', $desc, $m)) {
                    $idChoferMov = (int)$m[1];
                    $nombreChoferMov = trim($m[2]);
                }
                if ($idChofer > 0 && $idChoferMov !== $idChofer) {
                    continue;
                }
                $patente = '';
                if (preg_match('/Veh[ií]culo\s+([^\·]+)/u', $desc, $mv)) {
                    $patente = trim($mv[1]);
                }
                $items[] = [
                    'id_rendicion' => 0,
                    'id_movimiento_caja' => $idMov,
                    'created_at' => (string)($row['created_at'] ?? ''),
                    'id_chofer' => $idChoferMov,
                    'nombre_chofer' => $nombreChoferMov,
                    'id_vehiculo' => 0,
                    'patente' => $patente,
                    'descripcion_vehiculo' => '',
                    'id_cajero' => (int)($row['id_cajero'] ?? 0),
                    'nombre_cajero' => (string)($row['nombre_cajero'] ?? 'Cajero'),
                    'id_turno_caja' => (int)($row['id_turno_caja'] ?? 0),
                    'cantidad_cobros' => 0,
                    'cantidad_devoluciones' => 0,
                    'monto_caja' => round((float)($row['monto'] ?? 0), 2),
                    'total_rendicion' => round((float)($row['monto'] ?? 0), 2),
                    'observacion' => $desc,
                    'legacy' => true,
                ];
            }
        }
        usort($items, static function ($a, $b) {
            return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
        });
        $items = array_slice($items, 0, $limit);
    }

    return $items;
}

function obtenerDetalleHistorialRendicionChoferMysqli(mysqli $conn, int $idRendicion): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);
    asegurarTablaRendicionesChoferMysqli($conn);

    if ($idRendicion <= 0) {
        throw new Exception('Rendición inválida');
    }

    $res = $conn->query("SELECT r.*,
            COALESCE(u.nombre, r.nombre_chofer, 'Chofer') AS nombre_chofer_live,
            COALESCE(c.nombre, r.nombre_cajero, 'Cajero') AS nombre_cajero_live,
            COALESCE(v.patente, r.patente_vehiculo, '') AS patente_live,
            COALESCE(v.descripcion, r.descripcion_vehiculo, '') AS descripcion_live
        FROM balmanz_rendiciones_chofer r
        LEFT JOIN usuario u ON u.idUsuario = r.id_chofer
        LEFT JOIN usuario c ON c.idUsuario = r.id_cajero
        LEFT JOIN vehiculos v ON v.idVehiculo = r.id_vehiculo
        WHERE r.id_rendicion = $idRendicion
        LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        throw new Exception('No se encontró la rendición');
    }
    $header = $res->fetch_assoc();

    $cobros = [];
    $devoluciones = [];
    $idsVentas = [];
    $resItems = $conn->query("SELECT idVentaConductor, fecha, cliente, total, forma_cobro, monto_cobrar, monto_cobrado,
            estado_entrega, entregado_at, cobrado_at, rendido_at, devuelto_at, motivo_no_entrega,
            numero_venta_balmanz, venta_id_balmanz, direccion_entrega, telefono_cliente, nota, origen
        FROM ventas_chofer
        WHERE id_rendicion = $idRendicion
        ORDER BY COALESCE(rendido_at, cobrado_at, entregado_at, fecha) ASC, idVentaConductor ASC");
    if ($resItems) {
        while ($row = $resItems->fetch_assoc()) {
            $idVenta = (int)($row['idVentaConductor'] ?? 0);
            if ($idVenta > 0) {
                $idsVentas[$idVenta] = $idVenta;
            }
            $item = [
                'idVentaConductor' => $idVenta,
                'fecha' => (string)($row['fecha'] ?? ''),
                'cliente' => (string)($row['cliente'] ?? ''),
                'total' => round((float)($row['total'] ?? 0), 2),
                'forma_cobro' => (string)($row['forma_cobro'] ?? 'efectivo'),
                'monto_cobrar' => round((float)($row['monto_cobrar'] ?? 0), 2),
                'monto_cobrado' => round((float)($row['monto_cobrado'] ?? 0), 2),
                'estado_entrega' => (string)($row['estado_entrega'] ?? ''),
                'entregado_at' => (string)($row['entregado_at'] ?? ''),
                'cobrado_at' => (string)($row['cobrado_at'] ?? ''),
                'rendido_at' => (string)($row['rendido_at'] ?? ''),
                'devuelto_at' => (string)($row['devuelto_at'] ?? ''),
                'motivo_no_entrega' => (string)($row['motivo_no_entrega'] ?? ''),
                'numero_venta_balmanz' => (int)($row['numero_venta_balmanz'] ?? 0),
                'venta_id_balmanz' => (string)($row['venta_id_balmanz'] ?? ''),
                'direccion_entrega' => (string)($row['direccion_entrega'] ?? ''),
                'telefono_cliente' => (string)($row['telefono_cliente'] ?? ''),
                'nota' => (string)($row['nota'] ?? ''),
                'origen' => (string)($row['origen'] ?? ''),
                'detalle' => [],
            ];
            if ((string)($row['estado_entrega'] ?? '') === 'devuelto') {
                $devoluciones[] = $item;
            } else {
                $cobros[] = $item;
            }
        }
    }

    $detallesPorVenta = [];
    if (!empty($idsVentas)) {
        $idsSql = implode(',', array_map('intval', array_values($idsVentas)));
        $resDet = $conn->query("SELECT idVentaConductor, codigo_producto, nombre_producto, cantidad, precio, subtotal
            FROM detalle_venta_chofer
            WHERE idVentaConductor IN ($idsSql)
            ORDER BY idVentaConductor ASC, idDetalleVentaConductor ASC");
        if ($resDet) {
            while ($rowDet = $resDet->fetch_assoc()) {
                $idVenta = (int)($rowDet['idVentaConductor'] ?? 0);
                if ($idVenta <= 0) {
                    continue;
                }
                if (!isset($detallesPorVenta[$idVenta])) {
                    $detallesPorVenta[$idVenta] = [];
                }
                $detallesPorVenta[$idVenta][] = [
                    'codigo_producto' => (string)($rowDet['codigo_producto'] ?? ''),
                    'nombre_producto' => (string)($rowDet['nombre_producto'] ?? 'Producto'),
                    'cantidad' => round((float)($rowDet['cantidad'] ?? 0), 3),
                    'precio' => round((float)($rowDet['precio'] ?? 0), 2),
                    'subtotal' => round((float)($rowDet['subtotal'] ?? 0), 2),
                ];
            }
        }
    }

    $attachDetalle = static function (array $items) use ($detallesPorVenta): array {
        foreach ($items as &$item) {
            $idVenta = (int)($item['idVentaConductor'] ?? 0);
            $item['detalle'] = $detallesPorVenta[$idVenta] ?? [];
        }
        unset($item);
        return $items;
    };
    $cobros = $attachDetalle($cobros);
    $devoluciones = $attachDetalle($devoluciones);

    $totalEfectivo = 0.0;
    $totalCtaCte = 0.0;
    foreach ($cobros as $cobro) {
        $monto = round((float)(((float)($cobro['monto_cobrado'] ?? 0)) > 0
            ? ($cobro['monto_cobrado'] ?? 0)
            : (((float)($cobro['monto_cobrar'] ?? 0)) > 0 ? ($cobro['monto_cobrar'] ?? 0) : ($cobro['total'] ?? 0))), 2);
        if (strtolower(trim((string)($cobro['forma_cobro'] ?? 'efectivo'))) === 'cuenta_corriente') {
            $totalCtaCte += round((float)($cobro['total'] ?? $monto), 2);
        } else {
            $totalEfectivo += $monto;
        }
    }

    return [
        'rendicion' => [
            'id_rendicion' => (int)($header['id_rendicion'] ?? 0),
            'created_at' => (string)($header['created_at'] ?? ''),
            'id_chofer' => (int)($header['id_chofer'] ?? 0),
            'nombre_chofer' => (string)($header['nombre_chofer_live'] ?? $header['nombre_chofer'] ?? 'Chofer'),
            'id_vehiculo' => (int)($header['id_vehiculo'] ?? 0),
            'patente' => (string)($header['patente_live'] ?? $header['patente_vehiculo'] ?? ''),
            'descripcion_vehiculo' => (string)($header['descripcion_live'] ?? $header['descripcion_vehiculo'] ?? ''),
            'id_cajero' => (int)($header['id_cajero'] ?? 0),
            'nombre_cajero' => (string)($header['nombre_cajero_live'] ?? $header['nombre_cajero'] ?? 'Cajero'),
            'id_turno_caja' => (int)($header['id_turno_caja'] ?? 0),
            'cantidad_cobros' => (int)($header['cantidad_cobros'] ?? 0),
            'cantidad_devoluciones' => (int)($header['cantidad_devoluciones'] ?? 0),
            'monto_caja' => round((float)($header['monto_caja'] ?? 0), 2),
            'total_rendicion' => round((float)($header['total_rendicion'] ?? 0), 2),
            'total_efectivo' => round($totalEfectivo, 2),
            'total_ctacte' => round($totalCtaCte, 2),
            'observacion' => (string)($header['observacion'] ?? ''),
            'id_movimiento_caja' => (int)($header['id_movimiento_caja'] ?? 0),
        ],
        'cobros' => $cobros,
        'devoluciones' => $devoluciones,
    ];
}

function sqlCondicionItemsRendicionReparto(string $alias = 'vc'): string {
    return "COALESCE($alias.estado_entrega, 'pendiente') NOT IN ('devuelto', 'en_caja', 'cancelado')
            AND $alias.rendido_at IS NULL
            AND COALESCE($alias.entregado_at, $alias.cobrado_at) IS NOT NULL";
}

function sqlCondicionOrigenRendicionReparto(string $alias = 'vc'): string {
    return "COALESCE($alias.origen, 'manual') IN ('cajero_balmanz', 'cobro_ctacte_chofer')";
}

function sqlCondicionPendienteRendicionReparto(string $alias = 'vc'): string {
    return "COALESCE($alias.estado_entrega, 'pendiente') NOT IN ('devuelto', 'en_caja', 'cancelado')
            AND $alias.rendido_at IS NULL
            AND (
                (
                    COALESCE($alias.forma_cobro, 'efectivo') = 'efectivo'
                    AND (
                        ($alias.cobrado_at IS NOT NULL AND COALESCE($alias.monto_cobrado, 0) > 0)
                        OR ($alias.entregado_at IS NOT NULL AND COALESCE($alias.monto_cobrar, 0) > 0)
                    )
                )
                OR (
                    COALESCE($alias.forma_cobro, 'efectivo') = 'cuenta_corriente'
                    AND $alias.cobrado_at IS NOT NULL
                    AND COALESCE($alias.monto_cobrado, 0) > 0
                )
            )";
}

function sqlVehiculoEfectivoIdReparto(string $aliasVenta = 'vc', string $aliasVehiculoFila = 'vf', string $aliasVehiculoChofer = 'va'): string {
    return "CASE
                WHEN COALESCE($aliasVehiculoFila.idUsuarioChoferAsignado, 0) <> $aliasVenta.idUsuarioChofer
                 AND COALESCE($aliasVehiculoChofer.idVehiculo, 0) > 0
                THEN $aliasVehiculoChofer.idVehiculo
                ELSE $aliasVenta.idVehiculo
            END";
}

function sqlVehiculoEfectivoPatenteReparto(string $aliasVenta = 'vc', string $aliasVehiculoFila = 'vf', string $aliasVehiculoChofer = 'va'): string {
    return "CASE
                WHEN COALESCE($aliasVehiculoFila.idUsuarioChoferAsignado, 0) <> $aliasVenta.idUsuarioChofer
                 AND COALESCE($aliasVehiculoChofer.idVehiculo, 0) > 0
                THEN COALESCE($aliasVehiculoChofer.patente, '')
                ELSE COALESCE($aliasVehiculoFila.patente, '')
            END";
}

function sqlVehiculoEfectivoDescripcionReparto(string $aliasVenta = 'vc', string $aliasVehiculoFila = 'vf', string $aliasVehiculoChofer = 'va'): string {
    return "CASE
                WHEN COALESCE($aliasVehiculoFila.idUsuarioChoferAsignado, 0) <> $aliasVenta.idUsuarioChofer
                 AND COALESCE($aliasVehiculoChofer.idVehiculo, 0) > 0
                THEN COALESCE($aliasVehiculoChofer.descripcion, '')
                ELSE COALESCE($aliasVehiculoFila.descripcion, '')
            END";
}

function sqlCondicionVehiculoEfectivoReparto(int $idVehiculo, string $aliasVenta = 'vc', string $aliasVehiculoFila = 'vf', string $aliasVehiculoChofer = 'va'): string {
    return sqlVehiculoEfectivoIdReparto($aliasVenta, $aliasVehiculoFila, $aliasVehiculoChofer) . ' = ' . (int)$idVehiculo;
}

function obtenerRendicionesPendientesRepartoMysqli(mysqli $conn): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    $rendiciones = [];
    $condicionRendicion = sqlCondicionItemsRendicionReparto('vc');
    $condicionPendiente = sqlCondicionPendienteRendicionReparto('vc');
    $montoPendiente = sqlMontoPendienteRendicionReparto('vc');
    $montoTotalRendicion = sqlMontoTotalRendicionReparto('vc');
    $vehiculoEfectivoId = sqlVehiculoEfectivoIdReparto('vc', 'vf', 'va');
    $vehiculoEfectivoPatente = sqlVehiculoEfectivoPatenteReparto('vc', 'vf', 'va');
    $vehiculoEfectivoDescripcion = sqlVehiculoEfectivoDescripcionReparto('vc', 'vf', 'va');
    $sql = "SELECT
                vc.idUsuarioChofer,
                COALESCE(u.nombre, 'Chofer') AS nombre_chofer,
                $vehiculoEfectivoId AS idVehiculo,
                $vehiculoEfectivoPatente AS patente,
                $vehiculoEfectivoDescripcion AS descripcion,
                SUM(CASE WHEN $condicionRendicion THEN 1 ELSE 0 END) AS cantidad_cobros,
                COALESCE(SUM(CASE WHEN $condicionRendicion THEN $montoTotalRendicion ELSE 0 END), 0) AS total_rendicion,
                COALESCE(SUM(CASE WHEN $condicionPendiente THEN $montoPendiente ELSE 0 END), 0) AS total_pendiente,
                MAX(COALESCE(vc.cobrado_at, vc.entregado_at, vc.fecha)) AS ultimo_cobro_at
            FROM ventas_chofer vc
            LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer
            LEFT JOIN vehiculos vf ON vf.idVehiculo = vc.idVehiculo
            LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = vc.idUsuarioChofer
            WHERE " . sqlCondicionOrigenRendicionReparto('vc') . "
            GROUP BY vc.idUsuarioChofer, u.nombre, $vehiculoEfectivoId, $vehiculoEfectivoPatente, $vehiculoEfectivoDescripcion
            HAVING total_rendicion > 0
            ORDER BY nombre_chofer ASC, patente ASC, vc.idVehiculo ASC";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rendiciones[] = [
                'id_chofer' => (int)($row['idUsuarioChofer'] ?? 0),
                'nombre_chofer' => (string)($row['nombre_chofer'] ?? 'Chofer'),
                'id_vehiculo' => (int)($row['idVehiculo'] ?? 0),
                'patente' => (string)($row['patente'] ?? ''),
                'descripcion' => (string)($row['descripcion'] ?? ''),
                'cantidad_cobros' => (int)($row['cantidad_cobros'] ?? 0),
                'total_rendicion' => round((float)($row['total_rendicion'] ?? 0), 2),
                'total_pendiente' => round((float)($row['total_pendiente'] ?? 0), 2),
                'ultimo_cobro_at' => (string)($row['ultimo_cobro_at'] ?? ''),
            ];
        }
    }

    return $rendiciones;
}

function resolverUrlWhatsAppReparto(string $telefono, string $nombreCliente = '', float $saldoDeuda = 0): string {
    $digits = preg_replace('/\D+/', '', $telefono);
    if ($digits === '') {
        return '';
    }
    if (substr($digits, 0, 3) === '549') {
        $digits = substr($digits, 3);
    } elseif (substr($digits, 0, 2) === '54') {
        $digits = substr($digits, 2);
    }
    if (substr($digits, 0, 1) === '0') {
        $digits = substr($digits, 1);
    }
    if (preg_match('/^(11)15(\d{8})$/', $digits, $m)) {
        $digits = $m[1] . $m[2];
    } elseif (preg_match('/^(\d{3,4})15(\d{6,7})$/', $digits, $m)) {
        $digits = $m[1] . $m[2];
    }
    $digits = '549' . $digits;
    $msg = 'Hola ' . trim($nombreCliente) . ', te contacto de Frigorífico 5 de Mayo.';
    if ($saldoDeuda > 0) {
        $msg .= ' Te recordamos que tenés un saldo pendiente de $' . number_format($saldoDeuda, 0, '.', ',') . '.';
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
}

function obtenerPanelRendicionRepartoMysqli(mysqli $conn): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    $items = [];
    $condicionRendicion = sqlCondicionItemsRendicionReparto('vc');
    $condicionPendiente = sqlCondicionPendienteRendicionReparto('vc');
    $montoPendiente = sqlMontoPendienteRendicionReparto('vc');
    $montoTotalRendicion = sqlMontoTotalRendicionReparto('vc');
    $vehiculoEfectivoId = sqlVehiculoEfectivoIdReparto('vc', 'vf', 'va');
    $vehiculoEfectivoPatente = sqlVehiculoEfectivoPatenteReparto('vc', 'vf', 'va');
    $vehiculoEfectivoDescripcion = sqlVehiculoEfectivoDescripcionReparto('vc', 'vf', 'va');
    $sql = "SELECT
                vc.idUsuarioChofer,
                COALESCE(u.nombre, 'Chofer') AS nombre_chofer,
                $vehiculoEfectivoId AS idVehiculo,
                $vehiculoEfectivoPatente AS patente,
                $vehiculoEfectivoDescripcion AS descripcion,
                SUM(CASE WHEN $condicionRendicion THEN 1 ELSE 0 END) AS cantidad_cobros,
                COALESCE(SUM(CASE WHEN $condicionRendicion THEN $montoTotalRendicion ELSE 0 END), 0) AS total_rendicion,
                                COALESCE(SUM(CASE WHEN $condicionPendiente THEN $montoPendiente ELSE 0 END), 0) AS total_pendiente,
                    SUM(CASE
                        WHEN COALESCE(vc.estado_entrega, 'pendiente') IN ('devuelto', 'en_caja', 'cancelado') THEN 0
                                            ELSE CASE WHEN vc.entregado_at IS NULL THEN 1 ELSE 0 END
                    END) AS pedidos_abiertos,
                SUM(CASE WHEN COALESCE(vc.estado_entrega, 'pendiente') = 'devuelto' AND vc.rendido_at IS NULL THEN 1 ELSE 0 END) AS devoluciones,
                SUM(CASE WHEN COALESCE(vc.estado_entrega, 'pendiente') = 'devuelto' AND vc.rendido_at IS NOT NULL AND COALESCE(vc.id_rendicion, 0) = 0 THEN 1 ELSE 0 END) AS devoluciones_cerradas,
                                MAX(COALESCE(vc.rendido_at, vc.cobrado_at, vc.entregado_at, vc.devuelto_at, vc.fecha)) AS ultimo_movimiento_at
            FROM ventas_chofer vc
            LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer
            LEFT JOIN vehiculos vf ON vf.idVehiculo = vc.idVehiculo
            LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = vc.idUsuarioChofer
            WHERE " . sqlCondicionOrigenRendicionReparto('vc') . "
            GROUP BY vc.idUsuarioChofer, u.nombre, $vehiculoEfectivoId, $vehiculoEfectivoPatente, $vehiculoEfectivoDescripcion
            HAVING cantidad_cobros > 0 OR pedidos_abiertos > 0 OR devoluciones > 0 OR devoluciones_cerradas > 0
            ORDER BY nombre_chofer ASC, patente ASC, vc.idVehiculo ASC";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $idVehItem = (int)($row['idVehiculo'] ?? 0);
            $cantRecItem = 0;
            if ($idVehItem > 0) {
                $resRecItem = $conn->query("SELECT COUNT(*) AS c FROM chofer_recordatorios_deuda crd
                                            INNER JOIN clientes cl ON cl.idCliente = crd.idCliente
                                            WHERE crd.idVehiculo = $idVehItem AND cl.saldoCtaCte > 0.009");
                if ($resRecItem) {
                    $cantRecItem = (int)($resRecItem->fetch_assoc()['c'] ?? 0);
                }
            }

            $items[] = [
                'id_chofer' => (int)($row['idUsuarioChofer'] ?? 0),
                'nombre_chofer' => (string)($row['nombre_chofer'] ?? 'Chofer'),
                'id_vehiculo' => (int)($row['idVehiculo'] ?? 0),
                'patente' => (string)($row['patente'] ?? ''),
                'descripcion' => (string)($row['descripcion'] ?? ''),
                'cantidad_cobros' => (int)($row['cantidad_cobros'] ?? 0),
                'total_rendicion' => round((float)($row['total_rendicion'] ?? 0), 2),
                'total_pendiente' => round((float)($row['total_pendiente'] ?? 0), 2),
                'pedidos_abiertos' => (int)($row['pedidos_abiertos'] ?? 0),
                'devoluciones' => (int)($row['devoluciones'] ?? 0),
                'devoluciones_cerradas' => (int)($row['devoluciones_cerradas'] ?? 0),
                'recordatorios' => $cantRecItem,
                'ultimo_movimiento_at' => (string)($row['ultimo_movimiento_at'] ?? ''),
            ];
        }
    }

    return $items;
}

function obtenerDetalleRendicionChoferMysqli(mysqli $conn, int $idChofer, int $idVehiculo): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Chofer y vehículo son requeridos');
    }

    $chofer = ['idUsuario' => $idChofer, 'nombre' => 'Chofer'];
    $choferRes = $conn->query("SELECT idUsuario, nombre FROM usuario WHERE idUsuario = $idChofer LIMIT 1");
    if ($choferRes && $choferRes->num_rows > 0) {
        $chofer = $choferRes->fetch_assoc();
    }

    $vehiculo = ['idVehiculo' => $idVehiculo, 'patente' => '', 'descripcion' => ''];
    $vehiculoRes = $conn->query("SELECT idVehiculo, patente, descripcion FROM vehiculos WHERE idVehiculo = $idVehiculo LIMIT 1");
    if ($vehiculoRes && $vehiculoRes->num_rows > 0) {
        $vehiculo = $vehiculoRes->fetch_assoc();
    }

    $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'vc', 'vf', 'va');
    $baseSql = "
        SELECT
            vc.idVentaConductor,
            vc.fecha,
            vc.fechaRegistro,
            vc.venta_id_balmanz,
            vc.numero_venta_balmanz,
            vc.cliente,
            vc.total,
            vc.nota,
            vc.direccion_entrega,
            vc.forma_cobro,
            vc.monto_cobrar,
            vc.estado_entrega,
            vc.entregado_at,
            vc.cobrado_at,
            vc.monto_cobrado,
            vc.rendido_at,
            vc.devuelto_at,
            vc.motivo_no_entrega,
            vc.origen
        FROM ventas_chofer vc
                LEFT JOIN vehiculos vf ON vf.idVehiculo = vc.idVehiculo
                LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = vc.idUsuarioChofer
        WHERE vc.idUsuarioChofer = $idChofer
                    AND $condicionVehiculoEfectivo
          AND " . sqlCondicionOrigenRendicionReparto('vc');

    $condicionRendicion = sqlCondicionItemsRendicionReparto('vc');

    $cobros = [];
    $resCobros = $conn->query($baseSql . "
                    AND $condicionRendicion
                ORDER BY COALESCE(vc.cobrado_at, vc.entregado_at, vc.fecha) ASC, vc.idVentaConductor ASC");
    if ($resCobros) {
        while ($row = $resCobros->fetch_assoc()) {
            $cobros[] = $row;
        }
    }

    $pedidosAbiertos = [];
    $resPend = $conn->query($baseSql . "
          AND COALESCE(vc.estado_entrega, 'pendiente') NOT IN ('devuelto', 'en_caja', 'cancelado')
                    AND vc.entregado_at IS NULL
        ORDER BY vc.fecha DESC, vc.idVentaConductor DESC");
    if ($resPend) {
        while ($row = $resPend->fetch_assoc()) {
            $pedidosAbiertos[] = $row;
        }
    }

    $devoluciones = [];
    $resDev = $conn->query($baseSql . "
                    AND COALESCE(vc.estado_entrega, 'pendiente') = 'devuelto'
                    AND vc.rendido_at IS NULL
        ORDER BY COALESCE(vc.devuelto_at, vc.fecha) DESC, vc.idVentaConductor DESC
        LIMIT 100");
    if ($resDev) {
        while ($row = $resDev->fetch_assoc()) {
            $devoluciones[] = $row;
        }
    }

    // Historial del panel: solo devoluciones confirmadas de la rendición abierta (aún sin id_rendicion).
    // Al cerrar la rendición se archivan y dejan de listarse acá.
    $devolucionesCerradas = [];
    $resDevCerradas = $conn->query($baseSql . "
          AND COALESCE(vc.estado_entrega, 'pendiente') = 'devuelto'
          AND vc.rendido_at IS NOT NULL
          AND COALESCE(vc.id_rendicion, 0) = 0
        ORDER BY COALESCE(vc.rendido_at, vc.devuelto_at, vc.fecha) DESC, vc.idVentaConductor DESC
        LIMIT 100");
    if ($resDevCerradas) {
        while ($row = $resDevCerradas->fetch_assoc()) {
            $devolucionesCerradas[] = $row;
        }
    }

    $detallesPorVenta = [];
    $ids = [];
    foreach (array_merge($cobros, $pedidosAbiertos, $devoluciones, $devolucionesCerradas) as $row) {
        $idVentaConductor = (int)($row['idVentaConductor'] ?? 0);
        if ($idVentaConductor > 0) {
            $ids[$idVentaConductor] = $idVentaConductor;
        }
    }
    if (!empty($ids)) {
        $idsSql = implode(',', array_map('intval', array_values($ids)));
        $resDet = $conn->query("SELECT idVentaConductor, codigo_producto, nombre_producto, cantidad, precio, subtotal FROM detalle_venta_chofer WHERE idVentaConductor IN ($idsSql) ORDER BY idVentaConductor ASC, idDetalleVentaConductor ASC");
        if ($resDet) {
            while ($rowDet = $resDet->fetch_assoc()) {
                $idVentaConductor = (int)($rowDet['idVentaConductor'] ?? 0);
                if (!isset($detallesPorVenta[$idVentaConductor])) {
                    $detallesPorVenta[$idVentaConductor] = [];
                }
                $detallesPorVenta[$idVentaConductor][] = [
                    'codigo_producto' => (string)($rowDet['codigo_producto'] ?? ''),
                    'nombre_producto' => (string)($rowDet['nombre_producto'] ?? 'Producto'),
                    'cantidad' => round((float)($rowDet['cantidad'] ?? 0), 3),
                    'precio' => round((float)($rowDet['precio'] ?? 0), 2),
                    'subtotal' => round((float)($rowDet['subtotal'] ?? 0), 2),
                ];
            }
        }
    }

    $normalizarFila = function (array $row) use ($detallesPorVenta) {
        $idVentaConductor = (int)($row['idVentaConductor'] ?? 0);
        $formaCobro = strtolower(trim((string)($row['forma_cobro'] ?? 'efectivo')));
        $origen = strtolower(trim((string)($row['origen'] ?? 'manual')));
        $total = round((float)($row['total'] ?? 0), 2);
        $montoCobrado = round((float)($row['monto_cobrado'] ?? 0), 2);
        $montoCobrar = round((float)($row['monto_cobrar'] ?? 0), 2);
        $esCtaCteVenta = ($formaCobro === 'cuenta_corriente' && $origen !== 'cobro_ctacte_chofer');
        $montoRendir = $esCtaCteVenta
            ? ($montoCobrado > 0 ? $montoCobrado : 0.0)
            : round(($montoCobrado > 0 ? $montoCobrado : $montoCobrar), 2);
        return [
            'idVentaConductor' => $idVentaConductor,
            'fecha' => (string)($row['fecha'] ?? ''),
            'venta_id_balmanz' => (string)($row['venta_id_balmanz'] ?? ''),
            'numero_venta_balmanz' => (int)($row['numero_venta_balmanz'] ?? 0),
            'cliente' => (string)($row['cliente'] ?? ''),
            'total' => $total,
            'nota' => (string)($row['nota'] ?? ''),
            'direccion_entrega' => (string)($row['direccion_entrega'] ?? ''),
            'forma_cobro' => (string)($row['forma_cobro'] ?? 'efectivo'),
            'monto_cobrar' => $montoCobrar,
            'total_rendicion' => $esCtaCteVenta ? $total : $montoRendir,
            'estado_entrega' => (string)($row['estado_entrega'] ?? 'pendiente'),
            'entregado_at' => (string)($row['entregado_at'] ?? ''),
            'cobrado_at' => (string)($row['cobrado_at'] ?? ''),
            'monto_cobrado' => $montoCobrado,
            'monto_rendir' => $montoRendir,
            'rendido_at' => (string)($row['rendido_at'] ?? ''),
            'devuelto_at' => (string)($row['devuelto_at'] ?? ''),
            'cerrado_at' => (string)($row['rendido_at'] ?? ''),
            'motivo_no_entrega' => (string)($row['motivo_no_entrega'] ?? ''),
            'origen' => (string)($row['origen'] ?? 'manual'),
            'detalle' => $detallesPorVenta[$idVentaConductor] ?? [],
        ];
    };

    $cobros = array_map($normalizarFila, $cobros);
    $pedidosAbiertos = array_map($normalizarFila, $pedidosAbiertos);
    $devoluciones = array_map($normalizarFila, $devoluciones);
    $devolucionesCerradas = array_map($normalizarFila, $devolucionesCerradas);

    $resumenEfectivo = array_reduce($cobros, function ($carry, $item) {
        $monto = round((float)($item['monto_rendir'] ?? 0), 2);
        if ($monto <= 0) {
            return $carry;
        }
        $carry['cantidad']++;
        $carry['monto'] += $monto;
        return $carry;
    }, ['cantidad' => 0, 'monto' => 0.0]);
    $resumenCuentaCorriente = array_reduce($cobros, function ($carry, $item) {
        if (strtolower(trim((string)($item['forma_cobro'] ?? 'efectivo'))) !== 'cuenta_corriente') {
            return $carry;
        }
        if (strtolower(trim((string)($item['origen'] ?? 'manual'))) === 'cobro_ctacte_chofer') {
            return $carry;
        }
        $carry['cantidad']++;
        $carry['monto'] += (float)($item['total'] ?? $item['total_rendicion'] ?? 0);
        return $carry;
    }, ['cantidad' => 0, 'monto' => 0.0]);
    $resumenDevoluciones = array_reduce($devoluciones, function ($carry, $item) {
        $carry['cantidad']++;
        $carry['monto'] += (float)($item['total_rendicion'] ?? 0);
        return $carry;
    }, ['cantidad' => 0, 'monto' => 0.0]);
    $resumenDevolucionesCerradas = array_reduce($devolucionesCerradas, function ($carry, $item) {
        $carry['cantidad']++;
        $carry['monto'] += (float)($item['total_rendicion'] ?? 0);
        return $carry;
    }, ['cantidad' => 0, 'monto' => 0.0]);

    // Recordatorios de deuda y compromisos del chofer para este vehículo
    asegurarColumnaTipoCtaCteClientesMysqli($conn);
    $recordatorios = [];
    $totalDeudaRecordatorios = 0.0;
    $cantRecordatoriosHoy = 0;
    $cantRecordatoriosFuturo = 0;

    $sqlRec = "SELECT c.idCliente, c.nombre, c.telefono, c.direccion, c.saldoCtaCte,
                      crd.id AS id_recordatorio,
                      crd.fecha_aviso,
                      COALESCE(crd.nota, '') AS nota_recordatorio,
                      crd.actualizado_at,
                      CASE
                        WHEN crd.fecha_aviso IS NULL OR crd.fecha_aviso <= CURDATE() THEN 'hoy'
                        ELSE 'futuro'
                      END AS estado_aviso,
                      CASE
                        WHEN crd.fecha_aviso IS NOT NULL THEN DATEDIFF(crd.fecha_aviso, CURDATE())
                        ELSE 0
                      END AS dias_para_aviso
               FROM clientes c
               LEFT JOIN chofer_recordatorios_deuda crd ON crd.idCliente = c.idCliente AND crd.idVehiculo = $idVehiculo
               WHERE c.saldoCtaCte > 0.009
                 AND (c.ctaCte = 1 OR c.ctaCte > 0)
                 AND COALESCE(c.tipoCtaCte, 'normal') = 'reparto'
                 AND (
                   crd.id IS NOT NULL
                   OR EXISTS (
                     SELECT 1 FROM ventas_chofer vc
                     WHERE vc.id_cliente = c.idCliente
                       AND (vc.idVehiculo = $idVehiculo OR vc.idUsuarioChofer = $idChofer)
                   )
                 )
               ORDER BY (crd.id IS NOT NULL) DESC,
                        (CASE WHEN crd.fecha_aviso IS NULL OR crd.fecha_aviso <= CURDATE() THEN 0 ELSE 1 END) ASC,
                        crd.fecha_aviso ASC,
                        c.saldoCtaCte DESC";
    $resRec = $conn->query($sqlRec);
    if ($resRec) {
        while ($rRec = $resRec->fetch_assoc()) {
            $saldoCli = round((float)($rRec['saldoCtaCte'] ?? 0), 2);
            $totalDeudaRecordatorios += $saldoCli;
            $estadoAviso = ($rRec['estado_aviso'] ?? 'hoy') === 'futuro' ? 'futuro' : 'hoy';
            if ($estadoAviso === 'futuro') {
                $cantRecordatoriosFuturo++;
            } else {
                $cantRecordatoriosHoy++;
            }
            $tel = trim((string)($rRec['telefono'] ?? ''));
            $nom = trim((string)($rRec['nombre'] ?? 'Cliente'));
            $urlWa = resolverUrlWhatsAppReparto($tel, $nom, $saldoCli);
            $recordatorios[] = [
                'id_recordatorio' => (int)($rRec['id_recordatorio'] ?? 0),
                'id_cliente' => (int)($rRec['idCliente'] ?? 0),
                'nombre' => $nom,
                'telefono' => $tel,
                'direccion' => trim((string)($rRec['direccion'] ?? '')),
                'saldo' => $saldoCli,
                'fecha_aviso' => (string)($rRec['fecha_aviso'] ?? ''),
                'nota' => (string)($rRec['nota_recordatorio'] ?? ''),
                'estado_aviso' => $estadoAviso,
                'dias_para_aviso' => (int)($rRec['dias_para_aviso'] ?? 0),
                'actualizado_at' => (string)($rRec['actualizado_at'] ?? ''),
                'url_wa' => $urlWa,
            ];
        }
    }

    return [
        'chofer' => [
            'idUsuario' => (int)($chofer['idUsuario'] ?? $idChofer),
            'nombre' => (string)($chofer['nombre'] ?? 'Chofer'),
        ],
        'vehiculo' => [
            'idVehiculo' => (int)($vehiculo['idVehiculo'] ?? $idVehiculo),
            'patente' => (string)($vehiculo['patente'] ?? ''),
            'descripcion' => (string)($vehiculo['descripcion'] ?? ''),
        ],
        'resumen' => [
            'cantidad_cobros' => count($cobros),
            'total_rendicion' => round((float)($resumenEfectivo['monto'] ?? 0), 2),
            'total_pendiente' => round((float)($resumenEfectivo['monto'] ?? 0), 2),
            'cantidad_efectivo' => (int)($resumenEfectivo['cantidad'] ?? 0),
            'total_efectivo' => round((float)($resumenEfectivo['monto'] ?? 0), 2),
            'cantidad_ctacte' => (int)($resumenCuentaCorriente['cantidad'] ?? 0),
            'total_ctacte' => round((float)($resumenCuentaCorriente['monto'] ?? 0), 2),
            'pedidos_abiertos' => count($pedidosAbiertos),
            'devoluciones' => count($devoluciones),
            'total_devoluciones' => round((float)($resumenDevoluciones['monto'] ?? 0), 2),
            'devoluciones_cerradas' => count($devolucionesCerradas),
            'total_devoluciones_cerradas' => round((float)($resumenDevolucionesCerradas['monto'] ?? 0), 2),
            'cant_recordatorios' => count($recordatorios),
            'cant_recordatorios_hoy' => $cantRecordatoriosHoy,
            'cant_recordatorios_futuro' => $cantRecordatoriosFuturo,
            'total_deuda_recordatorios' => round($totalDeudaRecordatorios, 2),
        ],
        'cobros_pendientes' => $cobros,
        'pedidos_abiertos' => $pedidosAbiertos,
        'devoluciones' => $devoluciones,
        'devoluciones_cerradas' => $devolucionesCerradas,
        'recordatorios_chofer' => $recordatorios,
    ];
}

function marcarVentaChoferComoDevueltaMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo, string $motivo = ''): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $motivo = trim($motivo);
    if ($motivo === '') {
        throw new Exception('Ingresá el motivo de la devolución');
    }

    $conn->begin_transaction();
    try {
                $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
                $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente,
                        ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro,
                        ventas_chofer.monto_cobrar, ventas_chofer.total, ventas_chofer.cobrado_at,
                        ventas_chofer.estado_entrega, ventas_chofer.ctacte_registrada_at, ventas_chofer.stock_restaurado_at
                        FROM ventas_chofer
                        LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                        LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                        WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                            AND ventas_chofer.idUsuarioChofer = $idChofer
                            AND $condicionVehiculoEfectivo
                        LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró el pedido para marcar como devolución');
        }
        $venta = $res->fetch_assoc();
        if (!empty($venta['cobrado_at'])) {
            throw new Exception('Ese pedido ya fue cobrado; no se puede marcar como devolución');
        }
        if ((string)($venta['estado_entrega'] ?? '') === 'devuelto') {
            throw new Exception('Ese pedido ya estaba marcado como devolución');
        }

        $idCliente = (int)($venta['id_cliente'] ?? 0);
        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        if ($montoCobrar <= 0) {
            $montoCobrar = round((float)($venta['total'] ?? 0), 2);
        }
        $ventaIdBalmanz = trim((string)($venta['venta_id_balmanz'] ?? ''));
        $numeroVentaBalmanz = (int)($venta['numero_venta_balmanz'] ?? 0);
        $ctacteRegistrada = !empty($venta['ctacte_registrada_at']);
        $stockYaRestaurado = !empty($venta['stock_restaurado_at']);
        $montoCtaCteRevertido = 0.0;
        $stockRestaurado = [];

        // Reverso de CC si la venta a cuenta corriente ya había cargado el debe
        if ($ctacteRegistrada && $formaCobro === 'cuenta_corriente' && $idCliente > 0 && $montoCobrar > 0) {
            $resClienteLock = $conn->query("SELECT idCliente, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
            if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                throw new Exception('Cliente no encontrado para revertir la cuenta corriente');
            }
            $montoSql = number_format($montoCobrar, 2, '.', '');
            $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoSql, 2) WHERE idCliente = $idCliente LIMIT 1");
            $conceptoCta = 'Devolución reparto venta #' . $numeroVentaBalmanz;
            if ($motivo !== '') {
                $conceptoCta .= ' - ' . $motivo;
            }
            registrarMovimientoCtaCteMysqli(
                $conn,
                $idCliente,
                0,
                $montoCobrar,
                $conceptoCta,
                'reparto_devolucion',
                $ventaIdBalmanz !== '' ? $ventaIdBalmanz : ('DEV-' . $numeroVentaBalmanz)
            );
            $montoCtaCteRevertido = $montoCobrar;
            $ctacteRegistrada = false;
        }

        if (!$stockYaRestaurado) {
            $stockRestaurado = restaurarStockCancelacionRepartoMysqli($conn, $idVentaConductor, $ventaIdBalmanz, 0);
            $stockYaRestaurado = true;
        }

        $motivoSql = "'" . $conn->real_escape_string($motivo) . "'";
        $ctacteSql = $ctacteRegistrada ? 'ctacte_registrada_at' : 'NULL';
        $stockSql = $stockYaRestaurado ? 'NOW()' : 'NULL';
        $conn->query("UPDATE ventas_chofer
            SET estado_entrega = 'devuelto',
                devuelto_at = NOW(),
                motivo_no_entrega = $motivoSql,
                ctacte_registrada_at = $ctacteSql,
                stock_restaurado_at = $stockSql
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo marcar la devolución');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => $numeroVentaBalmanz,
            'venta_id_balmanz' => $ventaIdBalmanz,
            'motivo_no_entrega' => $motivo,
            'estado_entrega' => 'devuelto',
            'monto_ctacte_revertido' => round($montoCtaCteRevertido, 2),
            'stock_restaurado' => $stockRestaurado,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function cerrarDevolucionChoferMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $conn->begin_transaction();
    try {
        $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
        $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente,
                ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro,
                ventas_chofer.monto_cobrar, ventas_chofer.total, ventas_chofer.estado_entrega,
                ventas_chofer.rendido_at, ventas_chofer.ctacte_registrada_at, ventas_chofer.stock_restaurado_at,
                ventas_chofer.motivo_no_entrega
                FROM ventas_chofer
                LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                    AND ventas_chofer.idUsuarioChofer = $idChofer
                    AND $condicionVehiculoEfectivo
                LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró la devolución para cerrar');
        }
        $venta = $res->fetch_assoc();
        if ((string)($venta['estado_entrega'] ?? '') !== 'devuelto') {
            throw new Exception('Ese pedido no está marcado como devolución');
        }
        if (!empty($venta['rendido_at'])) {
            throw new Exception('Esa devolución ya fue cerrada');
        }

        // Seguridad: si quedó marcada como devolución sin revertir CC (datos previos), revertir ahora
        $idCliente = (int)($venta['id_cliente'] ?? 0);
        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        if ($montoCobrar <= 0) {
            $montoCobrar = round((float)($venta['total'] ?? 0), 2);
        }
        $ventaIdBalmanz = trim((string)($venta['venta_id_balmanz'] ?? ''));
        $numeroVentaBalmanz = (int)($venta['numero_venta_balmanz'] ?? 0);
        $ctacteRegistrada = !empty($venta['ctacte_registrada_at']);
        $stockYaRestaurado = !empty($venta['stock_restaurado_at']);
        $montoCtaCteRevertido = 0.0;
        $stockRestaurado = [];

        if ($ctacteRegistrada && $formaCobro === 'cuenta_corriente' && $idCliente > 0 && $montoCobrar > 0) {
            $resClienteLock = $conn->query("SELECT idCliente, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
            if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                throw new Exception('Cliente no encontrado para revertir la cuenta corriente');
            }
            $montoSql = number_format($montoCobrar, 2, '.', '');
            $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoSql, 2) WHERE idCliente = $idCliente LIMIT 1");
            $motivo = trim((string)($venta['motivo_no_entrega'] ?? ''));
            $conceptoCta = 'Devolución reparto venta #' . $numeroVentaBalmanz;
            if ($motivo !== '') {
                $conceptoCta .= ' - ' . $motivo;
            }
            registrarMovimientoCtaCteMysqli(
                $conn,
                $idCliente,
                0,
                $montoCobrar,
                $conceptoCta,
                'reparto_devolucion',
                $ventaIdBalmanz !== '' ? $ventaIdBalmanz : ('DEV-' . $numeroVentaBalmanz)
            );
            $montoCtaCteRevertido = $montoCobrar;
            $ctacteRegistrada = false;
        }

        if (!$stockYaRestaurado) {
            $stockRestaurado = restaurarStockCancelacionRepartoMysqli($conn, $idVentaConductor, $ventaIdBalmanz, 0);
            $stockYaRestaurado = true;
        }

        $ctacteSql = $ctacteRegistrada ? 'ctacte_registrada_at' : 'NULL';
        $stockSql = $stockYaRestaurado ? 'COALESCE(stock_restaurado_at, NOW())' : 'NULL';
        $conn->query("UPDATE ventas_chofer
            SET rendido_at = NOW(),
                ctacte_registrada_at = $ctacteSql,
                stock_restaurado_at = $stockSql
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo cerrar la devolución');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => $numeroVentaBalmanz,
            'venta_id_balmanz' => $ventaIdBalmanz,
            'estado_entrega' => 'devuelto',
            'cerrado_at' => date('Y-m-d H:i:s'),
            'monto_ctacte_revertido' => round($montoCtaCteRevertido, 2),
            'stock_restaurado' => $stockRestaurado,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function reintentarEntregaChoferMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $conn->begin_transaction();
    try {
        $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
        $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente,
                ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro,
                ventas_chofer.monto_cobrar, ventas_chofer.total, ventas_chofer.estado_entrega,
                ventas_chofer.cobrado_at, ventas_chofer.ctacte_registrada_at, ventas_chofer.stock_restaurado_at,
                ventas_chofer.nota
                FROM ventas_chofer
                LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                    AND ventas_chofer.idUsuarioChofer = $idChofer
                    AND $condicionVehiculoEfectivo
                LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró la devolución para reintentar');
        }
        $venta = $res->fetch_assoc();
        if ((string)($venta['estado_entrega'] ?? '') !== 'devuelto') {
            throw new Exception('Ese pedido no está en devoluciones');
        }
        if (!empty($venta['cobrado_at'])) {
            throw new Exception('Ese pedido ya fue cobrado; no se puede reintentar');
        }

        $idCliente = (int)($venta['id_cliente'] ?? 0);
        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        if ($montoCobrar <= 0) {
            $montoCobrar = round((float)($venta['total'] ?? 0), 2);
        }
        $ventaIdBalmanz = trim((string)($venta['venta_id_balmanz'] ?? ''));
        $numeroVentaBalmanz = (int)($venta['numero_venta_balmanz'] ?? 0);
        $ctacteRegistrada = !empty($venta['ctacte_registrada_at']);
        $stockYaRestaurado = !empty($venta['stock_restaurado_at']);
        $montoCtaCteReimputado = 0.0;
        $stockDescontado = [];

        // Si la devolución había revertido CC, volver a imputar al reabrir la entrega
        if (!$ctacteRegistrada && $formaCobro === 'cuenta_corriente' && $idCliente > 0 && $montoCobrar > 0) {
            $resClienteLock = $conn->query("SELECT idCliente, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
            if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                throw new Exception('Cliente no encontrado para reimputar la cuenta corriente');
            }
            $clienteLock = $resClienteLock->fetch_assoc();
            if ((int)($clienteLock['ctaCte'] ?? 0) !== 1) {
                throw new Exception('El cliente no tiene cuenta corriente habilitada');
            }
            $montoSql = number_format($montoCobrar, 2, '.', '');
            $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + $montoSql, 2) WHERE idCliente = $idCliente LIMIT 1");
            $notaBase = trim((string)($venta['nota'] ?? ''));
            $conceptoCta = 'Reparto venta #' . $numeroVentaBalmanz . ' (reintento)';
            if ($notaBase !== '') {
                $conceptoCta .= ' - ' . $notaBase;
            }
            registrarMovimientoCtaCteMysqli(
                $conn,
                $idCliente,
                $montoCobrar,
                0,
                $conceptoCta,
                'reparto',
                $ventaIdBalmanz !== '' ? $ventaIdBalmanz : ('REP-' . $numeroVentaBalmanz)
            );
            $ctacteRegistrada = true;
            $montoCtaCteReimputado = $montoCobrar;
        }

        if ($stockYaRestaurado) {
            $stockDescontado = descontarStockRepartoMysqli($conn, $idVentaConductor);
            $stockYaRestaurado = false;
        }

        $ctacteSql = $ctacteRegistrada ? 'NOW()' : 'NULL';
        $stockSql = $stockYaRestaurado ? 'stock_restaurado_at' : 'NULL';
        $conn->query("UPDATE ventas_chofer
            SET estado_entrega = 'pendiente',
                devuelto_at = NULL,
                motivo_no_entrega = NULL,
                rendido_at = NULL,
                ctacte_registrada_at = $ctacteSql,
                stock_restaurado_at = $stockSql
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo reabrir la entrega');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => $numeroVentaBalmanz,
            'venta_id_balmanz' => $ventaIdBalmanz,
            'estado_entrega' => 'pendiente',
            'monto_ctacte_reimputado' => round($montoCtaCteReimputado, 2),
            'stock_descontado' => $stockDescontado,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function devolverPedidoRepartoACajeroMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo, string $motivo = ''): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $motivo = trim($motivo);
    if ($motivo === '') {
        $motivo = 'Devuelto a caja para revisar la venta';
    }

    $conn->begin_transaction();
    try {
        $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
        $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente, ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro, ventas_chofer.monto_cobrar, ventas_chofer.estado_entrega, ventas_chofer.cobrado_at, ventas_chofer.ctacte_registrada_at
                FROM ventas_chofer
                LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                    AND ventas_chofer.idUsuarioChofer = $idChofer
                    AND $condicionVehiculoEfectivo
                LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró el pedido para devolver a caja');
        }

        $venta = $res->fetch_assoc();
        $estadoActual = (string)($venta['estado_entrega'] ?? 'pendiente');
        $yaEnCaja = $estadoActual === 'en_caja';
        if (!empty($venta['cobrado_at'])) {
            throw new Exception('Ese pedido ya fue cobrado; no puede volver a caja como pendiente');
        }

        $idCliente = (int)($venta['id_cliente'] ?? 0);
        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        $ventaIdBalmanz = trim((string)($venta['venta_id_balmanz'] ?? ''));
        $numeroVentaBalmanz = (int)($venta['numero_venta_balmanz'] ?? 0);
        $ctacteRegistrada = !empty($venta['ctacte_registrada_at']);

        $ventaCaja = null;
        if ($ventaIdBalmanz !== '') {
            $ventaCajaRes = $conn->query("SELECT venta_id, total, total_pagado, saldo_pendiente, estado_cobro FROM balmanz_ventas WHERE venta_id = '" . $conn->real_escape_string($ventaIdBalmanz) . "' LIMIT 1 FOR UPDATE");
            if ($ventaCajaRes && $ventaCajaRes->num_rows > 0) {
                $ventaCaja = $ventaCajaRes->fetch_assoc();
            }
        }

        if ($ctacteRegistrada && $formaCobro === 'cuenta_corriente' && $idCliente > 0 && $montoCobrar > 0) {
            $resClienteLock = $conn->query("SELECT idCliente, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
            if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                throw new Exception('Cliente no encontrado para revertir la cuenta corriente');
            }
            $montoSql = number_format($montoCobrar, 2, '.', '');
            $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoSql, 2) WHERE idCliente = $idCliente LIMIT 1");
            $conceptoCta = 'Reverso reparto venta #' . $numeroVentaBalmanz;
            if ($motivo !== '') {
                $conceptoCta .= ' - ' . $motivo;
            }
            registrarMovimientoCtaCteMysqli($conn, $idCliente, 0, $montoCobrar, $conceptoCta, 'reparto_retorno_caja', $ventaIdBalmanz !== '' ? $ventaIdBalmanz : ('RET-' . $numeroVentaBalmanz));
        }

        if ($ventaCaja) {
            $montoRevertir = min(
                round((float)($ventaCaja['total_pagado'] ?? 0), 2),
                max(0, $montoCobrar)
            );
            if ($montoRevertir > 0) {
                $pendienteReversion = $montoRevertir;
                $resPagos = $conn->query("SELECT id_venta_pago, monto
                    FROM balmanz_venta_pagos
                    WHERE venta_id = '" . $conn->real_escape_string($ventaIdBalmanz) . "'
                      AND estado = 'aplicado'
                    ORDER BY created_at DESC, id_venta_pago DESC");
                if ($resPagos) {
                    while ($pendienteReversion > 0.0001 && ($pago = $resPagos->fetch_assoc())) {
                        $idVentaPago = (int)($pago['id_venta_pago'] ?? 0);
                        $montoPago = round((float)($pago['monto'] ?? 0), 2);
                        if ($idVentaPago <= 0 || $montoPago <= 0) {
                            continue;
                        }
                        if ($montoPago <= $pendienteReversion + 0.0001) {
                            $conn->query("UPDATE balmanz_venta_pagos
                                SET estado = 'anulado',
                                    anulado_at = NOW()
                                WHERE id_venta_pago = $idVentaPago
                                LIMIT 1");
                            $pendienteReversion = round($pendienteReversion - $montoPago, 2);
                        } else {
                            $montoRestanteSql = number_format($montoPago - $pendienteReversion, 2, '.', '');
                            $conn->query("UPDATE balmanz_venta_pagos
                                SET monto = $montoRestanteSql
                                WHERE id_venta_pago = $idVentaPago
                                LIMIT 1");
                            $pendienteReversion = 0.0;
                        }
                    }
                }

                $nuevoTotalPagado = max(0, round((float)($ventaCaja['total_pagado'] ?? 0) - $montoRevertir, 2));
                $totalVentaCaja = round((float)($ventaCaja['total'] ?? 0), 2);
                $nuevoSaldo = max(0, round($totalVentaCaja - $nuevoTotalPagado, 2));
                $nuevoEstado = $nuevoTotalPagado <= 0.0001 ? 'pendiente' : ($nuevoSaldo <= 0.001 ? 'pagado' : 'parcial');
                $cobradoAtSql = $nuevoEstado === 'pagado' ? 'cobrado_at' : 'NULL';
                $conn->query("UPDATE balmanz_ventas
                    SET total_pagado = " . number_format($nuevoTotalPagado, 2, '.', '') . ",
                        saldo_pendiente = " . number_format($nuevoSaldo, 2, '.', '') . ",
                        estado_cobro = '" . $conn->real_escape_string($nuevoEstado) . "',
                        cobrado_at = $cobradoAtSql,
                        reservado_por_cajero_id = NULL,
                        reservado_por_cajero_nombre = NULL,
                        reservado_at = NULL
                    WHERE venta_id = '" . $conn->real_escape_string($ventaIdBalmanz) . "'
                    LIMIT 1");
            }
        }

        if (!$yaEnCaja) {
            $motivoSql = "'" . $conn->real_escape_string($motivo) . "'";
            $conn->query("UPDATE ventas_chofer
                SET estado_entrega = 'en_caja',
                    nota = CONCAT(COALESCE(NULLIF(nota, ''), ''), CASE WHEN COALESCE(NULLIF(nota, ''), '') = '' THEN '' ELSE ' | ' END, 'Caja: ', $motivoSql),
                    rendido_at = NOW(),
                    ctacte_registrada_at = NULL
                WHERE idVentaConductor = $idVentaConductor
                LIMIT 1");
            if ($conn->affected_rows <= 0) {
                throw new Exception('No se pudo devolver el pedido a caja');
            }
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => $numeroVentaBalmanz,
            'venta_id_balmanz' => $ventaIdBalmanz,
            'estado_entrega' => 'en_caja',
            'motivo' => $motivo,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function restaurarStockCancelacionRepartoMysqli(mysqli $conn, int $idVentaConductor, string $ventaIdBalmanz = '', int $idUsuario = 0): array {
    $items = [];
    $restauradoPorProducto = [];

    $detRes = $conn->query("SELECT idDetalleVentaConductor, idStockVehiculo, idProducto, codigo_producto, nombre_producto, cantidad, precio
        FROM detalle_venta_chofer
        WHERE idVentaConductor = $idVentaConductor
        ORDER BY idDetalleVentaConductor ASC");
    if ($detRes) {
        while ($det = $detRes->fetch_assoc()) {
            $cantidad = round((float)($det['cantidad'] ?? 0), 3);
            if ($cantidad <= 0) {
                continue;
            }

            $idStockVehiculo = (int)($det['idStockVehiculo'] ?? 0);
            if ($idStockVehiculo > 0) {
                $conn->query("UPDATE stock_vehiculo
                    SET vendido = 0, fechaVenta = NULL
                    WHERE idStockVehiculo = $idStockVehiculo
                    LIMIT 1");
            }

            $idProducto = (int)($det['idProducto'] ?? 0);
            if ($idProducto <= 0) {
                $codigoProducto = trim((string)($det['codigo_producto'] ?? ''));
                if ($codigoProducto !== '') {
                    $codigoEsc = $conn->real_escape_string($codigoProducto);
                    $codigoNum = (int)ltrim($codigoProducto, '0');
                    $whereCodigoNum = $codigoNum > 0 ? " OR codProd = $codigoNum OR idProducto = $codigoNum" : '';
                    $prodRes = $conn->query("SELECT idProducto FROM productos
                        WHERE LPAD(codProd, 3, '0') = '$codigoEsc'
                           OR cb = '$codigoEsc'
                           $whereCodigoNum
                        LIMIT 1");
                    if ($prodRes && $prodRes->num_rows > 0) {
                        $idProducto = (int)($prodRes->fetch_assoc()['idProducto'] ?? 0);
                    }
                }
            }
            if ($idProducto <= 0) {
                continue;
            }

            if (!isset($restauradoPorProducto[$idProducto])) {
                $restauradoPorProducto[$idProducto] = [
                    'idProducto' => $idProducto,
                    'nombre' => (string)($det['nombre_producto'] ?? 'Producto'),
                    'cantidad' => 0.0,
                    'precio' => round((float)($det['precio'] ?? 0), 2),
                ];
            }
            $restauradoPorProducto[$idProducto]['cantidad'] = round($restauradoPorProducto[$idProducto]['cantidad'] + $cantidad, 3);
        }
    }

    // Si hubo salidas de mercadería por cobro completo, también las contemplamos
    if ($ventaIdBalmanz !== '') {
        $tablaSalidas = $conn->query("SHOW TABLES LIKE 'stock_salidas_mercaderia'");
        if ($tablaSalidas && $tablaSalidas->num_rows > 0) {
            $ventaEsc = $conn->real_escape_string($ventaIdBalmanz);
            $salRes = $conn->query("SELECT idProducto, SUM(cantidad) AS cant
                FROM stock_salidas_mercaderia
                WHERE detalle LIKE '%$ventaEsc%'
                GROUP BY idProducto");
            if ($salRes) {
                while ($sal = $salRes->fetch_assoc()) {
                    $idProducto = (int)($sal['idProducto'] ?? 0);
                    $cantidad = round((float)($sal['cant'] ?? 0), 3);
                    if ($idProducto <= 0 || $cantidad <= 0) {
                        continue;
                    }
                    if (!isset($restauradoPorProducto[$idProducto])) {
                        $restauradoPorProducto[$idProducto] = [
                            'idProducto' => $idProducto,
                            'nombre' => 'Producto',
                            'cantidad' => 0.0,
                            'precio' => 0.0,
                        ];
                    }
                    // Evitar sumar dos veces: si ya viene del detalle, usamos el máximo
                    $restauradoPorProducto[$idProducto]['cantidad'] = max(
                        round((float)$restauradoPorProducto[$idProducto]['cantidad'], 3),
                        $cantidad
                    );
                }
            }
        }
    }

    foreach ($restauradoPorProducto as $item) {
        $idProducto = (int)$item['idProducto'];
        $cantidad = round((float)$item['cantidad'], 3);
        if ($idProducto <= 0 || $cantidad <= 0) {
            continue;
        }
        $cantSql = number_format($cantidad, 3, '.', '');
        $conn->query("UPDATE productos SET stock = COALESCE(stock, 0) + $cantSql WHERE idProducto = $idProducto LIMIT 1");

        $items[] = [
            'idProducto' => $idProducto,
            'nombre' => (string)$item['nombre'],
            'cantidad' => $cantidad,
        ];
    }

    return $items;
}

function esMetodoCuentaCorrienteCodigo(?string $codigo): bool {
    $codigo = strtolower(trim((string)$codigo));
    return in_array($codigo, ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true);
}

function asegurarTablasNotasCreditoCajeroMysqli(mysqli $conn): void {
    static $verificada = false;
    if ($verificada) {
        return;
    }

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_notas_credito (
        id_nota_credito INT NOT NULL AUTO_INCREMENT,
        venta_id VARCHAR(80) NOT NULL,
        numero_venta INT NOT NULL DEFAULT 0,
        id_cliente INT NULL DEFAULT NULL,
        id_cajero INT NOT NULL DEFAULT 0,
        nombre_cajero VARCHAR(120) NULL DEFAULT NULL,
        id_turno_caja INT NULL DEFAULT NULL,
        motivo VARCHAR(500) NULL DEFAULT NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        monto_cta_cte DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        monto_caja DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        id_movimiento_caja INT NULL DEFAULT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'confirmada',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_nota_credito),
        KEY idx_nc_venta (venta_id),
        KEY idx_nc_cliente (id_cliente),
        KEY idx_nc_turno (id_turno_caja),
        KEY idx_nc_fecha (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_notas_credito_items (
        id_item INT NOT NULL AUTO_INCREMENT,
        id_nota_credito INT NOT NULL,
        venta_id VARCHAR(80) NOT NULL,
        codigo_producto VARCHAR(50) NULL DEFAULT NULL,
        id_producto INT NULL DEFAULT NULL,
        nombre VARCHAR(255) NULL DEFAULT NULL,
        cantidad DECIMAL(12,3) NOT NULL DEFAULT 0.000,
        precio DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (id_item),
        KEY idx_nci_nc (id_nota_credito),
        KEY idx_nci_venta (venta_id),
        KEY idx_nci_producto (id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS balmanz_notas_credito_devoluciones (
        id_devolucion INT NOT NULL AUTO_INCREMENT,
        id_nota_credito INT NOT NULL,
        venta_id VARCHAR(80) NOT NULL,
        id_metodo_pago INT NULL DEFAULT NULL,
        codigo_metodo VARCHAR(50) NULL DEFAULT NULL,
        nombre_metodo VARCHAR(120) NULL DEFAULT NULL,
        monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        tipo VARCHAR(20) NOT NULL DEFAULT 'caja',
        id_movimiento_caja INT NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_devolucion),
        KEY idx_ncd_nc (id_nota_credito),
        KEY idx_ncd_venta (venta_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $colsNc = [];
    $resColsNc = $conn->query("SHOW COLUMNS FROM balmanz_notas_credito");
    if ($resColsNc) {
        while ($colNc = $resColsNc->fetch_assoc()) {
            $nameNc = (string)($colNc['Field'] ?? '');
            if ($nameNc !== '') {
                $colsNc[$nameNc] = true;
            }
        }
    }
    $faltantesNc = [
        'id_turno_caja' => "ADD COLUMN id_turno_caja INT NULL DEFAULT NULL",
        'id_cajero' => "ADD COLUMN id_cajero INT NOT NULL DEFAULT 0",
        'nombre_cajero' => "ADD COLUMN nombre_cajero VARCHAR(120) NULL DEFAULT NULL",
        'monto_cta_cte' => "ADD COLUMN monto_cta_cte DECIMAL(12,2) NOT NULL DEFAULT 0.00",
        'monto_caja' => "ADD COLUMN monto_caja DECIMAL(12,2) NOT NULL DEFAULT 0.00",
        'id_movimiento_caja' => "ADD COLUMN id_movimiento_caja INT NULL DEFAULT NULL",
        'motivo' => "ADD COLUMN motivo VARCHAR(500) NULL DEFAULT NULL",
        'total' => "ADD COLUMN total DECIMAL(12,2) NOT NULL DEFAULT 0.00",
        'estado' => "ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'confirmada'",
    ];
    foreach ($faltantesNc as $colName => $alterSql) {
        if (!isset($colsNc[$colName])) {
            try {
                $conn->query("ALTER TABLE balmanz_notas_credito $alterSql");
            } catch (Throwable $eAlterNc) {
                // Si la columna ya existe o el ALTER falla, el SELECT de NC se saltea.
            }
        }
    }

    $verificada = true;
}

function obtenerIdUbicacionDepositoNcMysqli(mysqli $conn): int {
    if (!existeTablaMysqli($conn, 'stock_ubicaciones')) {
        return 0;
    }
    $res = $conn->query("SELECT idUbicacion FROM stock_ubicaciones
        WHERE COALESCE(activo, 1) = 1
        ORDER BY CASE WHEN tipo = 'deposito' THEN 0 ELSE 1 END,
                 CASE WHEN nombre LIKE '%Central%' THEN 0 ELSE 1 END,
                 idUbicacion ASC
        LIMIT 1");
    if ($res && $res->num_rows > 0) {
        return (int)($res->fetch_assoc()['idUbicacion'] ?? 0);
    }
    return 0;
}

function resolverProductoParaStockVentaMysqli(mysqli $conn, string $codigo): ?array {
    $codigo = trim($codigo);
    if ($codigo === '') {
        return null;
    }

    $prod = buscarProductoPorCodigoBalmanz($conn, $codigo, true);
    if ($prod) {
        return $prod;
    }

    $codigoEsc = $conn->real_escape_string($codigo);
    $codigoNum = (int)ltrim($codigo, '0');
    $whereNum = $codigoNum > 0
        ? " OR p.codProd = $codigoNum OR p.idProducto = $codigoNum OR CAST(TRIM(COALESCE(p.cb,'')) AS UNSIGNED) = $codigoNum"
        : '';
    $res = $conn->query("SELECT p.idProducto, p.codProd, TRIM(COALESCE(p.cb,'')) AS cb, p.nombre, p.stock
        FROM productos p
        WHERE TRIM(COALESCE(p.cb,'')) = '$codigoEsc'
           OR CAST(p.codProd AS CHAR) = '$codigoEsc'
           $whereNum
        ORDER BY p.activo DESC, p.idProducto ASC
        LIMIT 1");
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return null;
}

function obtenerNotasCreditoVentaMysqli(mysqli $conn, string $ventaId): array {
    asegurarTablasNotasCreditoCajeroMysqli($conn);
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return [];
    }

    $notas = [];
    $res = $conn->query("SELECT id_nota_credito, venta_id, numero_venta, id_cliente, id_cajero, nombre_cajero,
            id_turno_caja, motivo, total, monto_cta_cte, monto_caja, id_movimiento_caja, estado, created_at
        FROM balmanz_notas_credito
        WHERE venta_id = '$ventaIdSafe'
        ORDER BY id_nota_credito ASC");
    if (!$res) {
        return [];
    }
    while ($row = $res->fetch_assoc()) {
        $idNc = (int)($row['id_nota_credito'] ?? 0);
        $items = [];
        if ($idNc > 0) {
            $resItems = $conn->query("SELECT codigo_producto, id_producto, nombre, cantidad, precio, subtotal
                FROM balmanz_notas_credito_items
                WHERE id_nota_credito = $idNc
                ORDER BY id_item ASC");
            if ($resItems) {
                while ($it = $resItems->fetch_assoc()) {
                    $items[] = [
                        'codigo_producto' => (string)($it['codigo_producto'] ?? ''),
                        'id_producto' => (int)($it['id_producto'] ?? 0),
                        'nombre' => (string)($it['nombre'] ?? ''),
                        'cantidad' => round((float)($it['cantidad'] ?? 0), 3),
                        'precio' => round((float)($it['precio'] ?? 0), 2),
                        'subtotal' => round((float)($it['subtotal'] ?? 0), 2),
                    ];
                }
            }
        }
        $itemsSumNc = 0.0;
        foreach ($items as $itSumNc) {
            $itemsSumNc = round($itemsSumNc + (float)($itSumNc['subtotal'] ?? 0), 2);
        }
        $totalNcRow = round((float)($row['total'] ?? 0), 2);
        $notas[] = [
            'id_nota_credito' => $idNc,
            'venta_id' => (string)($row['venta_id'] ?? ''),
            'numero_venta' => (int)($row['numero_venta'] ?? 0),
            'id_cliente' => (int)($row['id_cliente'] ?? 0),
            'id_cajero' => (int)($row['id_cajero'] ?? 0),
            'nombre_cajero' => (string)($row['nombre_cajero'] ?? ''),
            'motivo' => (string)($row['motivo'] ?? ''),
            'total' => $totalNcRow,
            'monto_ajuste' => round($totalNcRow - $itemsSumNc, 2),
            'monto_cta_cte' => round((float)($row['monto_cta_cte'] ?? 0), 2),
            'monto_caja' => round((float)($row['monto_caja'] ?? 0), 2),
            'id_movimiento_caja' => (int)($row['id_movimiento_caja'] ?? 0),
            'estado' => (string)($row['estado'] ?? 'confirmada'),
            'created_at' => (string)($row['created_at'] ?? ''),
            'items' => $items,
            'devoluciones' => [],
        ];
    }

    $devs = obtenerDevolucionesNotaCreditoRowsMysqli($conn, $ventaId);
    if (!empty($devs)) {
        $porNc = [];
        foreach ($devs as $dev) {
            $idNcDev = (int)($dev['id_nota_credito'] ?? 0);
            if ($idNcDev <= 0) {
                continue;
            }
            if (!isset($porNc[$idNcDev])) {
                $porNc[$idNcDev] = [];
            }
            $porNc[$idNcDev][] = $dev;
        }
        foreach ($notas as &$nota) {
            $idNcDev = (int)($nota['id_nota_credito'] ?? 0);
            if (isset($porNc[$idNcDev])) {
                $nota['devoluciones'] = $porNc[$idNcDev];
            }
        }
        unset($nota);
    }
    return $notas;
}

function obtenerCantidadesAcreditadasPorCodigoMysqli(mysqli $conn, string $ventaId): array {
    asegurarTablasNotasCreditoCajeroMysqli($conn);
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    $map = [];
    if ($ventaIdSafe === '') {
        return $map;
    }
    $res = $conn->query("SELECT codigo_producto, SUM(cantidad) AS cant
        FROM balmanz_notas_credito_items
        WHERE venta_id = '$ventaIdSafe'
        GROUP BY codigo_producto");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $codigo = trim((string)($row['codigo_producto'] ?? ''));
            if ($codigo === '') {
                continue;
            }
            $map[$codigo] = round((float)($row['cant'] ?? 0), 3);
        }
    }
    return $map;
}

function obtenerMontoCtaCtePagosVentaMysqli(mysqli $conn, string $ventaId): float {
    $pagos = obtenerPagosVentaBalmanzMysqli($conn, $ventaId);
    $total = 0.0;
    foreach ($pagos as $pago) {
        if (esMetodoCuentaCorrienteCodigo((string)($pago['codigo_metodo'] ?? ''))) {
            $total += round((float)($pago['monto'] ?? 0), 2);
        }
    }
    return round($total, 2);
}

function obtenerMontoCtaCteYaRevertidoMysqli(mysqli $conn, string $ventaId): float {
    asegurarTablasNotasCreditoCajeroMysqli($conn);
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return 0.0;
    }
    $res = $conn->query("SELECT COALESCE(SUM(monto_cta_cte), 0) AS total
        FROM balmanz_notas_credito
        WHERE venta_id = '$ventaIdSafe'");
    if (!$res) {
        return 0.0;
    }
    return round((float)($res->fetch_assoc()['total'] ?? 0), 2);
}

function obtenerMetodoPagoPorCodigoMysqli(mysqli $conn, string $codigo): ?array {
    $codigoEsc = $conn->real_escape_string(strtolower(trim($codigo)));
    if ($codigoEsc === '') {
        return null;
    }
    $res = $conn->query("SELECT id_metodo_pago, LOWER(COALESCE(codigo,'')) AS codigo, nombre
        FROM balmanz_metodos_pago
        WHERE LOWER(codigo) = '$codigoEsc'
        ORDER BY activo DESC, id_metodo_pago ASC
        LIMIT 1");
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return null;
}

function obtenerMetodoPagoPorIdMysqli(mysqli $conn, int $idMetodo): ?array {
    if ($idMetodo <= 0) {
        return null;
    }
    $res = $conn->query("SELECT id_metodo_pago, LOWER(COALESCE(codigo,'')) AS codigo, nombre
        FROM balmanz_metodos_pago
        WHERE id_metodo_pago = $idMetodo
        LIMIT 1");
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return null;
}

function claveMetodoPagoNc(int $idMetodo, string $codigo): string {
    if ($idMetodo > 0) {
        return 'id:' . $idMetodo;
    }
    $codigo = strtolower(trim($codigo));
    return $codigo !== '' ? ('cod:' . $codigo) : 'id:0';
}

function agruparMontosPorMetodoPagoNc(array $filas): array {
    $map = [];
    foreach ($filas as $fila) {
        $id = (int)($fila['id_metodo_pago'] ?? 0);
        $codigo = strtolower(trim((string)($fila['codigo_metodo'] ?? $fila['codigo'] ?? '')));
        $nombre = trim((string)($fila['nombre_metodo'] ?? $fila['nombre'] ?? ''));
        $key = claveMetodoPagoNc($id, $codigo);
        if (!isset($map[$key])) {
            $map[$key] = [
                'id_metodo_pago' => $id,
                'codigo_metodo' => $codigo,
                'nombre_metodo' => $nombre !== '' ? $nombre : 'Pago',
                'monto' => 0.0,
                'es_cta_cte' => esMetodoCuentaCorrienteCodigo($codigo) || ((string)($fila['tipo'] ?? '') === 'cta_cte'),
            ];
        }
        $map[$key]['monto'] = round($map[$key]['monto'] + (float)($fila['monto'] ?? 0), 2);
        if ($id > 0 && (int)$map[$key]['id_metodo_pago'] <= 0) {
            $map[$key]['id_metodo_pago'] = $id;
        }
        if ($nombre !== '' && $map[$key]['nombre_metodo'] === 'Pago') {
            $map[$key]['nombre_metodo'] = $nombre;
        }
        if (esMetodoCuentaCorrienteCodigo($codigo) || ((string)($fila['tipo'] ?? '') === 'cta_cte')) {
            $map[$key]['es_cta_cte'] = true;
        }
    }
    return array_values($map);
}

function obtenerDevolucionesNotaCreditoRowsMysqli(mysqli $conn, string $ventaId, int $idNotaCredito = 0): array {
    asegurarTablasNotasCreditoCajeroMysqli($conn);
    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        return [];
    }

    $whereNc = $idNotaCredito > 0 ? (' AND id_nota_credito = ' . $idNotaCredito) : '';
    $rows = [];
    $res = $conn->query("SELECT id_nota_credito, id_metodo_pago, codigo_metodo, nombre_metodo, monto, tipo, id_movimiento_caja
        FROM balmanz_notas_credito_devoluciones
        WHERE venta_id = '$ventaIdSafe' $whereNc
        ORDER BY id_devolucion ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $codigo = strtolower(trim((string)($row['codigo_metodo'] ?? '')));
            $tipo = strtolower(trim((string)($row['tipo'] ?? 'caja')));
            $idNcRow = (int)($row['id_nota_credito'] ?? 0);
            $rows[] = [
                'id_nota_credito' => $idNcRow,
                'id_metodo_pago' => (int)($row['id_metodo_pago'] ?? 0),
                'codigo_metodo' => $codigo,
                'nombre_metodo' => (string)($row['nombre_metodo'] ?? 'Pago'),
                'monto' => round((float)($row['monto'] ?? 0), 2),
                'tipo' => $tipo !== '' ? $tipo : 'caja',
                'es_cta_cte' => $tipo === 'cta_cte' || esMetodoCuentaCorrienteCodigo($codigo),
                'id_movimiento_caja' => (int)($row['id_movimiento_caja'] ?? 0),
            ];
        }
    }

    $idsConFilas = [];
    foreach ($rows as $rowDev) {
        $idsConFilas[(int)($rowDev['id_nota_credito'] ?? 0)] = true;
    }

    $resNc = $conn->query("SELECT id_nota_credito, monto_cta_cte, monto_caja
        FROM balmanz_notas_credito
        WHERE venta_id = '$ventaIdSafe' $whereNc
        ORDER BY id_nota_credito ASC");
    if (!$resNc) {
        return $rows;
    }
    $metodoEf = obtenerMetodoPagoPorCodigoMysqli($conn, 'efectivo');
    $metodoCta = obtenerMetodoPagoPorCodigoMysqli($conn, 'cuenta_corriente');
    while ($nc = $resNc->fetch_assoc()) {
        $idNc = (int)($nc['id_nota_credito'] ?? 0);
        if ($idNc > 0 && isset($idsConFilas[$idNc])) {
            continue;
        }
        $montoCta = round((float)($nc['monto_cta_cte'] ?? 0), 2);
        $montoCaja = round((float)($nc['monto_caja'] ?? 0), 2);
        if ($montoCta > 0.001) {
            $rows[] = [
                'id_nota_credito' => $idNc,
                'id_metodo_pago' => (int)($metodoCta['id_metodo_pago'] ?? 0),
                'codigo_metodo' => 'cuenta_corriente',
                'nombre_metodo' => (string)($metodoCta['nombre'] ?? 'Cuenta corriente'),
                'monto' => $montoCta,
                'tipo' => 'cta_cte',
                'es_cta_cte' => true,
                'id_movimiento_caja' => 0,
            ];
        }
        if ($montoCaja > 0.001) {
            $rows[] = [
                'id_nota_credito' => $idNc,
                'id_metodo_pago' => (int)($metodoEf['id_metodo_pago'] ?? 0),
                'codigo_metodo' => 'efectivo',
                'nombre_metodo' => (string)($metodoEf['nombre'] ?? 'Efectivo'),
                'monto' => $montoCaja,
                'tipo' => 'caja',
                'es_cta_cte' => false,
                'id_movimiento_caja' => 0,
            ];
        }
    }
    return $rows;
}

function armarItemsNetosTicketNotaCredito(array $activos, array $notas): array {
    $acreditar = [];
    foreach ($notas as $nc) {
        foreach ((array)($nc['items'] ?? []) as $it) {
            $cod = trim((string)($it['codigo_producto'] ?? ''));
            if ($cod === '') {
                continue;
            }
            $acreditar[$cod] = round(($acreditar[$cod] ?? 0) + (float)($it['cantidad'] ?? 0), 3);
        }
    }

    $netos = [];
    foreach ($activos as $item) {
        if (!is_array($item)) {
            continue;
        }
        $cod = trim((string)($item['codigo_producto'] ?? $item['codigo'] ?? ''));
        $cant = round((float)($item['cantidad'] ?? 0), 3);
        $precio = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
        if ($cod === '' || $cant <= 0) {
            continue;
        }
        $dev = round((float)($acreditar[$cod] ?? 0), 3);
        $tomar = round(min($cant, $dev), 3);
        $acreditar[$cod] = round(max(0, $dev - $tomar), 3);
        $rest = round($cant - $tomar, 3);
        if ($rest <= 0.0005) {
            continue;
        }
        $nuevo = $item;
        $nuevo['cantidad'] = $rest;
        $nuevo['cantidad_original'] = $cant;
        $nuevo['cantidad_acreditada'] = $tomar;
        $nuevo['precio'] = $precio;
        $nuevo['precio_unitario'] = $precio;
        $nuevo['subtotal'] = round($rest * $precio, 2);
        $netos[] = $nuevo;
    }
    return $netos;
}

function obtenerMetodosDisponiblesDevolucionNcMysqli(mysqli $conn, string $ventaId, array $pagos): array {
    $originales = agruparMontosPorMetodoPagoNc($pagos);
    $devueltos = agruparMontosPorMetodoPagoNc(obtenerDevolucionesNotaCreditoRowsMysqli($conn, $ventaId));
    $devMap = [];
    foreach ($devueltos as $d) {
        $id = (int)($d['id_metodo_pago'] ?? 0);
        $codigo = (string)($d['codigo_metodo'] ?? '');
        $devMap[claveMetodoPagoNc($id, $codigo)] = (float)($d['monto'] ?? 0);
        if ($codigo !== '') {
            $devMap['cod:' . $codigo] = (float)($d['monto'] ?? 0);
        }
    }

    $out = [];
    $tieneEfectivo = false;
    foreach ($originales as $m) {
        $id = (int)($m['id_metodo_pago'] ?? 0);
        $codigo = (string)($m['codigo_metodo'] ?? '');
        $key = claveMetodoPagoNc($id, $codigo);
        $dev = 0.0;
        if (isset($devMap[$key])) {
            $dev = (float)$devMap[$key];
        } elseif ($codigo !== '' && isset($devMap['cod:' . $codigo])) {
            $dev = (float)$devMap['cod:' . $codigo];
        }
        $restante = round(max(0, (float)($m['monto'] ?? 0) - $dev), 2);
        if ($codigo === 'efectivo') {
            $tieneEfectivo = true;
        }
        $out[] = [
            'id_metodo_pago' => $id,
            'codigo_metodo' => $codigo,
            'nombre_metodo' => (string)($m['nombre_metodo'] ?? 'Pago'),
            'monto_original' => round((float)($m['monto'] ?? 0), 2),
            'monto_devuelto' => round($dev, 2),
            'monto_disponible' => $restante,
            'es_cta_cte' => !empty($m['es_cta_cte']),
            'es_efectivo' => $codigo === 'efectivo',
            'permite_extra_efectivo' => $codigo === 'efectivo',
        ];
    }

    if (!$tieneEfectivo) {
        $ef = obtenerMetodoPagoPorCodigoMysqli($conn, 'efectivo');
        if ($ef) {
            $out[] = [
                'id_metodo_pago' => (int)($ef['id_metodo_pago'] ?? 0),
                'codigo_metodo' => 'efectivo',
                'nombre_metodo' => (string)($ef['nombre'] ?? 'Efectivo'),
                'monto_original' => 0.0,
                'monto_devuelto' => 0.0,
                'monto_disponible' => 0.0,
                'es_cta_cte' => false,
                'es_efectivo' => true,
                'permite_extra_efectivo' => true,
            ];
        }
    }

    return $out;
}

function sugerirDistribucionDevolucionNc(float $totalNc, array $disponibles): array {
    $rest = round($totalNc, 2);
    $alloc = [];
    $aplicar = static function (array $m, float $max) use (&$rest, &$alloc): void {
        if ($rest <= 0.001 || $max <= 0.001) {
            return;
        }
        $tomar = round(min($rest, $max), 2);
        if ($tomar <= 0) {
            return;
        }
        $alloc[] = [
            'id_metodo_pago' => (int)($m['id_metodo_pago'] ?? 0),
            'codigo_metodo' => (string)($m['codigo_metodo'] ?? ''),
            'nombre_metodo' => (string)($m['nombre_metodo'] ?? 'Pago'),
            'monto' => $tomar,
            'es_cta_cte' => !empty($m['es_cta_cte']),
            'es_efectivo' => !empty($m['es_efectivo']) || ((string)($m['codigo_metodo'] ?? '') === 'efectivo'),
        ];
        $rest = round($rest - $tomar, 2);
    };

    foreach ($disponibles as $m) {
        if (!empty($m['es_cta_cte'])) {
            $aplicar($m, (float)($m['monto_disponible'] ?? 0));
        }
    }
    foreach ($disponibles as $m) {
        if (!empty($m['es_cta_cte']) || !empty($m['es_efectivo']) || ((string)($m['codigo_metodo'] ?? '') === 'efectivo')) {
            continue;
        }
        $aplicar($m, (float)($m['monto_disponible'] ?? 0));
    }
    foreach ($disponibles as $m) {
        if (empty($m['es_efectivo']) && ((string)($m['codigo_metodo'] ?? '') !== 'efectivo')) {
            continue;
        }
        $maxEf = (float)($m['monto_disponible'] ?? 0);
        if (!empty($m['permite_extra_efectivo'])) {
            $maxEf = max($maxEf, $rest);
        }
        $aplicar($m, $maxEf);
    }
    if ($rest > 0.001) {
        foreach ($disponibles as $m) {
            if (!empty($m['es_cta_cte'])) {
                continue;
            }
            $aplicar($m, $rest);
            if ($rest <= 0.001) {
                break;
            }
        }
    }
    return $alloc;
}

function armarPagosNetosTicketNc(array $pagos, array $devoluciones): array {
    $orig = agruparMontosPorMetodoPagoNc($pagos);
    $dev = agruparMontosPorMetodoPagoNc($devoluciones);
    $devMap = [];
    foreach ($dev as $d) {
        $id = (int)($d['id_metodo_pago'] ?? 0);
        $codigo = (string)($d['codigo_metodo'] ?? '');
        $devMap[claveMetodoPagoNc($id, $codigo)] = (float)($d['monto'] ?? 0);
        if ($codigo !== '') {
            $devMap['cod:' . $codigo] = (float)($d['monto'] ?? 0);
        }
    }
    $netos = [];
    foreach ($orig as $m) {
        $id = (int)($m['id_metodo_pago'] ?? 0);
        $codigo = (string)($m['codigo_metodo'] ?? '');
        $key = claveMetodoPagoNc($id, $codigo);
        $restar = 0.0;
        if (isset($devMap[$key])) {
            $restar = (float)$devMap[$key];
        } elseif ($codigo !== '' && isset($devMap['cod:' . $codigo])) {
            $restar = (float)$devMap['cod:' . $codigo];
        }
        $restante = round((float)($m['monto'] ?? 0) - $restar, 2);
        if ($restante <= 0.001) {
            continue;
        }
        $netos[] = [
            'id_metodo_pago' => $id,
            'nombre_metodo' => (string)($m['nombre_metodo'] ?? 'Pago'),
            'codigo_metodo' => $codigo,
            'monto' => $restante,
            'referencia' => '',
        ];
    }
    return $netos;
}

function parsearAjustePagoDetalleOtroNc(string $detalle): ?array {
    $detalle = trim($detalle);
    if ($detalle === '') {
        return null;
    }
    if (!preg_match('/(aumento|descuento|recargo)\s+([\d]+(?:[.,]\d+)?)\s*%/iu', $detalle, $m)) {
        return null;
    }
    $sentidoRaw = strtolower(trim((string)($m[1] ?? '')));
    $sentido = $sentidoRaw === 'descuento' ? 'descuento' : 'aumento';
    $porcentaje = (float)str_replace(',', '.', (string)($m[2] ?? '0'));
    $monto = 0.0;
    if (preg_match('/\((?:\+|−|-)?\s*\$?\s*([\d]+(?:[.,]\d+)?)\)/u', $detalle, $m2)) {
        $monto = (float)str_replace(',', '.', (string)($m2[1] ?? '0'));
    }
    return [
        'sentido' => $sentido,
        'porcentaje' => round($porcentaje, 4),
        'monto' => round($monto, 2),
    ];
}

function sumarSubtotalItemsVentaNc(array $activos): float {
    $total = 0.0;
    foreach ($activos as $item) {
        if (!is_array($item)) {
            continue;
        }
        $cant = round((float)($item['cantidad'] ?? 0), 3);
        $precio = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
        $sub = (float)($item['subtotal'] ?? ($cant * $precio));
        $total = round($total + $sub, 2);
    }
    return round($total, 2);
}

function obtenerResumenAjusteCobroVentaMysqli(array $venta, array $activos, array $pagos = []): array {
    $itemsSub = sumarSubtotalItemsVentaNc($activos);
    $totalVenta = round((float)($venta['total'] ?? 0), 2);
    $delta = round($totalVenta - $itemsSub, 2);
    $factor = $itemsSub > 0.001 ? ($totalVenta / $itemsSub) : 1.0;

    $parsed = null;
    $metodo = '';
    foreach ($pagos as $pago) {
        $info = parsearAjustePagoDetalleOtroNc((string)($pago['detalle_otro'] ?? ''));
        if ($info) {
            $parsed = $info;
            $metodo = trim((string)($pago['nombre_metodo'] ?? ''));
            break;
        }
    }

    $sentido = $delta < -0.009 ? 'descuento' : 'aumento';
    $porcentaje = 0.0;
    if ($parsed) {
        $sentido = (string)($parsed['sentido'] ?? $sentido);
        $porcentaje = (float)($parsed['porcentaje'] ?? 0);
        if ((float)($parsed['monto'] ?? 0) > 0.001 && abs($delta) < 0.01) {
            $delta = $sentido === 'descuento'
                ? -abs((float)$parsed['monto'])
                : abs((float)$parsed['monto']);
        }
    } elseif ($itemsSub > 0.001 && abs($delta) >= 0.01) {
        $porcentaje = round(abs($delta) / $itemsSub * 100, 4);
    }

    return [
        'aplica' => abs($delta) >= 0.01,
        'items_subtotal' => $itemsSub,
        'total_venta' => $totalVenta,
        'monto' => $delta,
        'porcentaje' => round($porcentaje, 4),
        'sentido' => $sentido,
        'metodo' => $metodo,
        'factor' => $factor,
    ];
}

function aplicarAjusteCobroAMontoNc(float $montoItemsNc, array $ajuste, float $yaAcreditadoTotal, bool $devuelveTodoLoRestante): float {
    $montoItemsNc = round($montoItemsNc, 2);
    if (empty($ajuste['aplica'])) {
        return $montoItemsNc;
    }
    $totalVenta = round((float)($ajuste['total_venta'] ?? 0), 2);
    if ($devuelveTodoLoRestante) {
        return round(max(0, $totalVenta - $yaAcreditadoTotal), 2);
    }
    $factor = (float)($ajuste['factor'] ?? 1);
    if ($factor <= 0) {
        $factor = 1;
    }
    return round($montoItemsNc * $factor, 2);
}

function armarItemsDisponiblesNotaCreditoMysqli(mysqli $conn, string $ventaId, array $activos): array {
    $yaAcreditado = obtenerCantidadesAcreditadasPorCodigoMysqli($conn, $ventaId);
    $items = [];
    foreach ($activos as $item) {
        $codigo = trim((string)($item['codigo_producto'] ?? $item['codigo'] ?? ''));
        $cantidad = round((float)($item['cantidad'] ?? 0), 3);
        $precio = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
        if ($codigo === '' || $cantidad <= 0) {
            continue;
        }
        $devuelto = round((float)($yaAcreditado[$codigo] ?? 0), 3);
        $disponible = round(max(0, $cantidad - $devuelto), 3);
        $yaAcreditado[$codigo] = round(max(0, $devuelto - $cantidad), 3);
        $items[] = [
            'codigo_producto' => $codigo,
            'nombre' => (string)($item['nombre'] ?? 'Producto'),
            'unidad' => strtoupper(trim((string)($item['unidad'] ?? ''))),
            'precio' => $precio,
            'cantidad_vendida' => $cantidad,
            'cantidad_acreditada' => round($cantidad - $disponible, 3),
            'cantidad_disponible' => $disponible,
            'subtotal_disponible' => round($disponible * $precio, 2),
        ];
    }
    return $items;
}

function obtenerBloqueoNotaCreditoRepartoMysqli(mysqli $conn, string $ventaId): string {
    if (!existeTablaMysqli($conn, 'ventas_chofer')) {
        return '';
    }
    $ventaEsc = $conn->real_escape_string($ventaId);
    $cols = obtenerColumnasTablaMysqli($conn, 'ventas_chofer');
    if (!in_array('venta_id_balmanz', $cols, true)) {
        return '';
    }
    $res = $conn->query("SELECT COALESCE(estado_entrega, 'pendiente') AS estado_entrega,
            " . (in_array('stock_restaurado_at', $cols, true) ? 'stock_restaurado_at' : 'NULL AS stock_restaurado_at') . "
        FROM ventas_chofer
        WHERE venta_id_balmanz = '$ventaEsc'
        ORDER BY idVentaConductor DESC
        LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return '';
    }
    $row = $res->fetch_assoc();
    $estado = strtolower(trim((string)($row['estado_entrega'] ?? '')));
    if (in_array($estado, ['pendiente', 'en_camino', 'en_reparto'], true)) {
        return 'Esta venta está en reparto. La devolución se hace desde rendición de chofer.';
    }
    if (in_array($estado, ['devuelto', 'cancelado'], true) || !empty($row['stock_restaurado_at'])) {
        return 'Esta venta ya fue devuelta por rendición de chofer.';
    }
    return '';
}

function descontarStockRepartoMysqli(mysqli $conn, int $idVentaConductor): array {
    $items = [];
    $descontadoPorProducto = [];

    $detRes = $conn->query("SELECT idDetalleVentaConductor, idStockVehiculo, idProducto, codigo_producto, nombre_producto, cantidad
        FROM detalle_venta_chofer
        WHERE idVentaConductor = $idVentaConductor
        ORDER BY idDetalleVentaConductor ASC");
    if ($detRes) {
        while ($det = $detRes->fetch_assoc()) {
            $cantidad = round((float)($det['cantidad'] ?? 0), 3);
            if ($cantidad <= 0) {
                continue;
            }

            $idStockVehiculo = (int)($det['idStockVehiculo'] ?? 0);
            if ($idStockVehiculo > 0) {
                $conn->query("UPDATE stock_vehiculo
                    SET vendido = 1, fechaVenta = NOW()
                    WHERE idStockVehiculo = $idStockVehiculo
                    LIMIT 1");
            }

            $idProducto = (int)($det['idProducto'] ?? 0);
            if ($idProducto <= 0) {
                $codigoProducto = trim((string)($det['codigo_producto'] ?? ''));
                if ($codigoProducto !== '') {
                    $codigoEsc = $conn->real_escape_string($codigoProducto);
                    $codigoNum = (int)ltrim($codigoProducto, '0');
                    $whereCodigoNum = $codigoNum > 0 ? " OR codProd = $codigoNum OR idProducto = $codigoNum" : '';
                    $prodRes = $conn->query("SELECT idProducto FROM productos
                        WHERE LPAD(codProd, 3, '0') = '$codigoEsc'
                           OR cb = '$codigoEsc'
                           $whereCodigoNum
                        LIMIT 1");
                    if ($prodRes && $prodRes->num_rows > 0) {
                        $idProducto = (int)($prodRes->fetch_assoc()['idProducto'] ?? 0);
                    }
                }
            }
            if ($idProducto <= 0) {
                continue;
            }

            if (!isset($descontadoPorProducto[$idProducto])) {
                $descontadoPorProducto[$idProducto] = [
                    'idProducto' => $idProducto,
                    'nombre' => (string)($det['nombre_producto'] ?? 'Producto'),
                    'cantidad' => 0.0,
                ];
            }
            $descontadoPorProducto[$idProducto]['cantidad'] = round($descontadoPorProducto[$idProducto]['cantidad'] + $cantidad, 3);
        }
    }

    foreach ($descontadoPorProducto as $item) {
        $idProducto = (int)$item['idProducto'];
        $cantidad = round((float)$item['cantidad'], 3);
        if ($idProducto <= 0 || $cantidad <= 0) {
            continue;
        }
        $cantSql = number_format($cantidad, 3, '.', '');
        $conn->query("UPDATE productos SET stock = COALESCE(stock, 0) - $cantSql WHERE idProducto = $idProducto LIMIT 1");
        $items[] = [
            'idProducto' => $idProducto,
            'nombre' => (string)$item['nombre'],
            'cantidad' => $cantidad,
        ];
    }

    return $items;
}

function cancelarPedidoRepartoMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo, string $motivo = '', int $idUsuario = 0): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $motivo = trim($motivo);
    if ($motivo === '') {
        throw new Exception('Ingresá el motivo de la cancelación');
    }

    $conn->begin_transaction();
    try {
        $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
        $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente,
                ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro,
                ventas_chofer.monto_cobrar, ventas_chofer.total, ventas_chofer.estado_entrega, ventas_chofer.cobrado_at,
                ventas_chofer.entregado_at, ventas_chofer.ctacte_registrada_at
            FROM ventas_chofer
            LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
            LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
            WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                AND ventas_chofer.idUsuarioChofer = $idChofer
                AND $condicionVehiculoEfectivo
            LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró el pedido para cancelar');
        }

        $venta = $res->fetch_assoc();
        $estadoActual = trim((string)($venta['estado_entrega'] ?? 'pendiente'));
        if ($estadoActual === 'cancelado') {
            throw new Exception('Ese pedido ya estaba cancelado');
        }
        if ($estadoActual === 'en_caja') {
            throw new Exception('Ese pedido ya volvió a caja; cancelalo desde pendientes de caja');
        }
        if (!empty($venta['cobrado_at'])) {
            throw new Exception('Ese pedido ya fue cobrado; no se puede cancelar');
        }
        if (!empty($venta['entregado_at'])) {
            throw new Exception('Ese pedido ya fue entregado; no se puede cancelar');
        }

        $idCliente = (int)($venta['id_cliente'] ?? 0);
        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        if ($montoCobrar <= 0) {
            $montoCobrar = round((float)($venta['total'] ?? 0), 2);
        }
        $ventaIdBalmanz = trim((string)($venta['venta_id_balmanz'] ?? ''));
        $numeroVentaBalmanz = (int)($venta['numero_venta_balmanz'] ?? 0);
        $ctacteRegistrada = !empty($venta['ctacte_registrada_at']);
        $montoCtaCteRevertido = 0.0;

        if ($ctacteRegistrada && $formaCobro === 'cuenta_corriente' && $idCliente > 0 && $montoCobrar > 0) {
            $resClienteLock = $conn->query("SELECT idCliente, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
            if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                throw new Exception('Cliente no encontrado para revertir la cuenta corriente');
            }
            $montoSql = number_format($montoCobrar, 2, '.', '');
            $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoSql, 2) WHERE idCliente = $idCliente LIMIT 1");
            $conceptoCta = 'Cancelación reparto venta #' . $numeroVentaBalmanz;
            if ($motivo !== '') {
                $conceptoCta .= ' - ' . $motivo;
            }
            registrarMovimientoCtaCteMysqli(
                $conn,
                $idCliente,
                0,
                $montoCobrar,
                $conceptoCta,
                'reparto_cancelacion',
                $ventaIdBalmanz !== '' ? $ventaIdBalmanz : ('CAN-' . $numeroVentaBalmanz)
            );
            $montoCtaCteRevertido = $montoCobrar;
        }

        if ($ventaIdBalmanz !== '') {
            $ventaEsc = $conn->real_escape_string($ventaIdBalmanz);
            $ventaCajaRes = $conn->query("SELECT venta_id, total, total_pagado, saldo_pendiente, estado_cobro
                FROM balmanz_ventas WHERE venta_id = '$ventaEsc' LIMIT 1 FOR UPDATE");
            if ($ventaCajaRes && $ventaCajaRes->num_rows > 0) {
                $ventaCaja = $ventaCajaRes->fetch_assoc();
                $estadoCobro = trim((string)($ventaCaja['estado_cobro'] ?? ''));
                if ($estadoCobro !== 'cancelado') {
                    $conn->query("UPDATE balmanz_venta_pagos
                        SET estado = 'anulado', anulado_at = NOW()
                        WHERE venta_id = '$ventaEsc' AND estado = 'aplicado'");
                    $conn->query("UPDATE balmanz_ventas
                        SET estado_cobro = 'cancelado',
                            total_pagado = 0,
                            saldo_pendiente = 0,
                            cobrado_at = NULL,
                            reservado_por_cajero_id = NULL,
                            reservado_por_cajero_nombre = NULL,
                            reservado_at = NULL
                        WHERE venta_id = '$ventaEsc'
                        LIMIT 1");
                }
            }
        }

        $stockRestaurado = restaurarStockCancelacionRepartoMysqli($conn, $idVentaConductor, $ventaIdBalmanz, $idUsuario);

        $motivoSql = "'" . $conn->real_escape_string($motivo) . "'";
        $conn->query("UPDATE ventas_chofer
            SET estado_entrega = 'cancelado',
                motivo_no_entrega = $motivoSql,
                nota = CONCAT(COALESCE(NULLIF(nota, ''), ''), CASE WHEN COALESCE(NULLIF(nota, ''), '') = '' THEN '' ELSE ' | ' END, 'Cancelado: ', $motivoSql),
                rendido_at = NOW(),
                ctacte_registrada_at = NULL,
                stock_restaurado_at = NOW(),
                devuelto_at = COALESCE(devuelto_at, NOW())
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo cancelar el pedido');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => $numeroVentaBalmanz,
            'venta_id_balmanz' => $ventaIdBalmanz,
            'estado_entrega' => 'cancelado',
            'motivo' => $motivo,
            'monto_ctacte_revertido' => round($montoCtaCteRevertido, 2),
            'stock_restaurado' => $stockRestaurado,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function marcarCobroChoferDesdeRendicionMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $conn->begin_transaction();
    try {
                $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
                $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.cliente, ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro, ventas_chofer.monto_cobrar, ventas_chofer.entregado_at, ventas_chofer.cobrado_at, ventas_chofer.estado_entrega
                        FROM ventas_chofer
                        LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                        LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                        WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                            AND ventas_chofer.idUsuarioChofer = $idChofer
                            AND $condicionVehiculoEfectivo
                        LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró el pedido para marcar el cobro');
        }
        $venta = $res->fetch_assoc();

        if ((string)($venta['estado_entrega'] ?? '') === 'devuelto') {
            throw new Exception('Ese pedido está marcado como devolución');
        }

        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        if ($formaCobro === 'cuenta_corriente' || $montoCobrar <= 0) {
            throw new Exception('Ese pedido no requiere cobro en efectivo');
        }
        if (!empty($venta['cobrado_at'])) {
            throw new Exception('Ese pedido ya estaba cobrado');
        }

        $montoSql = number_format($montoCobrar, 2, '.', '');
        $entregadoSql = !empty($venta['entregado_at']) ? 'entregado_at' : 'NOW()';
        $conn->query("UPDATE ventas_chofer
            SET entregado_at = $entregadoSql,
                cobrado_at = NOW(),
                monto_cobrado = $montoSql,
                estado_entrega = 'entregado'
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo registrar el cobro');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => (int)($venta['numero_venta_balmanz'] ?? 0),
            'venta_id_balmanz' => (string)($venta['venta_id_balmanz'] ?? ''),
            'monto_cobrado' => $montoCobrar,
            'estado_entrega' => 'entregado',
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function marcarEntregaChoferDesdeRendicionMysqli(mysqli $conn, int $idVentaConductor, int $idChofer, int $idVehiculo): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    if ($idVentaConductor <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Venta, chofer y vehículo son requeridos');
    }

    $conn->begin_transaction();
    try {
                $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
                $res = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.cliente, ventas_chofer.numero_venta_balmanz, ventas_chofer.venta_id_balmanz, ventas_chofer.forma_cobro, ventas_chofer.monto_cobrar, ventas_chofer.entregado_at, ventas_chofer.cobrado_at, ventas_chofer.estado_entrega
                        FROM ventas_chofer
                        LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                        LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                        WHERE ventas_chofer.idVentaConductor = $idVentaConductor
                            AND ventas_chofer.idUsuarioChofer = $idChofer
                            AND $condicionVehiculoEfectivo
                        LIMIT 1 FOR UPDATE");
        if (!$res || $res->num_rows === 0) {
            throw new Exception('No se encontró el pedido para marcar la entrega');
        }
        $venta = $res->fetch_assoc();

        if ((string)($venta['estado_entrega'] ?? '') === 'devuelto') {
            throw new Exception('Ese pedido está marcado como devolución');
        }
        if (!empty($venta['entregado_at'])) {
            throw new Exception('Ese pedido ya estaba marcado como entregado');
        }

        $formaCobro = trim((string)($venta['forma_cobro'] ?? 'efectivo'));
        $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
        $yaCobrado = !empty($venta['cobrado_at']);
        $estadoEntrega = 'entregado';
        $actualizaciones = [
            "entregado_at = NOW()",
            "estado_entrega = 'entregado'",
        ];

        if (!$yaCobrado && $formaCobro === 'efectivo' && $montoCobrar > 0) {
            $actualizaciones[] = "cobrado_at = NOW()";
            $actualizaciones[] = "monto_cobrado = " . number_format($montoCobrar, 2, '.', '');
        }

        $conn->query("UPDATE ventas_chofer
            SET " . implode(",\n                ", $actualizaciones) . "
            WHERE idVentaConductor = $idVentaConductor
            LIMIT 1");
        if ($conn->affected_rows <= 0) {
            throw new Exception('No se pudo registrar la entrega');
        }

        $conn->commit();
        return [
            'idVentaConductor' => $idVentaConductor,
            'cliente' => (string)($venta['cliente'] ?? ''),
            'numero_venta_balmanz' => (int)($venta['numero_venta_balmanz'] ?? 0),
            'venta_id_balmanz' => (string)($venta['venta_id_balmanz'] ?? ''),
            'estado_entrega' => $estadoEntrega,
            'monto_cobrado' => (!$yaCobrado && $formaCobro === 'efectivo' && $montoCobrar > 0) ? $montoCobrar : round((float)($venta['monto_cobrado'] ?? 0), 2),
            'cobrado_at' => (!$yaCobrado && $formaCobro === 'efectivo' && $montoCobrar > 0) ? date('Y-m-d H:i:s') : (string)($venta['cobrado_at'] ?? ''),
            'entregado_at' => date('Y-m-d H:i:s'),
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function rendirChoferEnCajaMysqli(mysqli $conn, int $idTurnoCaja, int $idCajero, int $idChofer, int $idVehiculo, string $observacion = ''): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);
    asegurarTablaMovimientosCajaMysqli($conn);

    if ($idTurnoCaja <= 0 || $idCajero <= 0 || $idChofer <= 0 || $idVehiculo <= 0) {
        throw new Exception('Turno, cajero, chofer y vehículo son requeridos');
    }

    $turnoOwn = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoCaja AND estado='abierto' AND id_cajero = $idCajero AND COALESCE(tipo_turno,'cajero')='cajero' LIMIT 1");
    if (!$turnoOwn || $turnoOwn->num_rows === 0) {
        throw new Exception('El turno no pertenece al cajero actual o no está abierto');
    }

    $chofer = ['nombre' => 'Chofer'];
    $choferRes = $conn->query("SELECT idUsuario, nombre FROM usuario WHERE idUsuario = $idChofer LIMIT 1");
    if ($choferRes && $choferRes->num_rows > 0) {
        $chofer = $choferRes->fetch_assoc();
    }

    $vehiculo = ['patente' => '', 'descripcion' => ''];
    $vehiculoRes = $conn->query("SELECT idVehiculo, patente, descripcion FROM vehiculos WHERE idVehiculo = $idVehiculo LIMIT 1");
    if ($vehiculoRes && $vehiculoRes->num_rows > 0) {
        $vehiculo = $vehiculoRes->fetch_assoc();
    }

    $efectivoMetodoId = 0;
    $efectivoMetodoNombre = 'Efectivo';
    $resEf = $conn->query("SELECT id_metodo_pago, nombre FROM balmanz_metodos_pago WHERE codigo='efectivo' AND activo=1 LIMIT 1");
    if ($resEf && $resEf->num_rows > 0) {
        $rowEf = $resEf->fetch_assoc();
        $efectivoMetodoId = (int)($rowEf['id_metodo_pago'] ?? 0);
        $efectivoMetodoNombre = (string)($rowEf['nombre'] ?? 'Efectivo');
    }

    $conn->begin_transaction();
    try {
        $condicionRendicion = sqlCondicionItemsRendicionReparto('ventas_chofer');
        $condicionOrigen = sqlCondicionOrigenRendicionReparto('ventas_chofer');
        $ventas = [];
        $condicionVehiculoEfectivo = sqlCondicionVehiculoEfectivoReparto($idVehiculo, 'ventas_chofer', 'vf', 'va');
        $ventasRes = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.total, ventas_chofer.forma_cobro, ventas_chofer.monto_cobrado, ventas_chofer.monto_cobrar, ventas_chofer.cobrado_at, ventas_chofer.entregado_at, ventas_chofer.venta_id_balmanz, ventas_chofer.origen
            FROM ventas_chofer
                        LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
                        LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
                        WHERE ventas_chofer.idUsuarioChofer = $idChofer
                            AND $condicionVehiculoEfectivo
              AND $condicionOrigen
              AND $condicionRendicion
            ORDER BY COALESCE(cobrado_at, entregado_at, fecha) ASC, idVentaConductor ASC
            FOR UPDATE");
        if ($ventasRes) {
            while ($row = $ventasRes->fetch_assoc()) {
                $ventas[] = $row;
            }
        }

        $devolucionesPendientes = [];
        $devsRes = $conn->query("SELECT ventas_chofer.idVentaConductor, ventas_chofer.id_cliente, ventas_chofer.cliente,
                ventas_chofer.motivo_no_entrega, ventas_chofer.total, ventas_chofer.monto_cobrar,
                ventas_chofer.forma_cobro, ventas_chofer.venta_id_balmanz, ventas_chofer.numero_venta_balmanz,
                ventas_chofer.ctacte_registrada_at, ventas_chofer.stock_restaurado_at
            FROM ventas_chofer
            LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
            LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
            WHERE ventas_chofer.idUsuarioChofer = $idChofer
              AND $condicionVehiculoEfectivo
              AND $condicionOrigen
              AND COALESCE(ventas_chofer.estado_entrega, 'pendiente') = 'devuelto'
              AND ventas_chofer.rendido_at IS NULL
            ORDER BY COALESCE(ventas_chofer.devuelto_at, ventas_chofer.fecha) ASC, ventas_chofer.idVentaConductor ASC
            FOR UPDATE");
        if ($devsRes) {
            while ($row = $devsRes->fetch_assoc()) {
                $devolucionesPendientes[] = $row;
            }
        }

        // Devoluciones ya confirmadas en el panel (historial abierto): se archivan al cierre y el historial se limpia.
        $devolucionesHistorialAbiertas = [];
        $devsHistRes = $conn->query("SELECT ventas_chofer.idVentaConductor
            FROM ventas_chofer
            LEFT JOIN vehiculos vf ON vf.idVehiculo = ventas_chofer.idVehiculo
            LEFT JOIN vehiculos va ON va.idUsuarioChoferAsignado = ventas_chofer.idUsuarioChofer
            WHERE ventas_chofer.idUsuarioChofer = $idChofer
              AND $condicionVehiculoEfectivo
              AND $condicionOrigen
              AND COALESCE(ventas_chofer.estado_entrega, 'pendiente') = 'devuelto'
              AND ventas_chofer.rendido_at IS NOT NULL
              AND COALESCE(ventas_chofer.id_rendicion, 0) = 0
            ORDER BY COALESCE(ventas_chofer.rendido_at, ventas_chofer.devuelto_at, ventas_chofer.fecha) ASC, ventas_chofer.idVentaConductor ASC
            FOR UPDATE");
        if ($devsHistRes) {
            while ($row = $devsHistRes->fetch_assoc()) {
                $devolucionesHistorialAbiertas[] = $row;
            }
        }

        if (empty($ventas) && empty($devolucionesPendientes) && empty($devolucionesHistorialAbiertas)) {
            throw new Exception('Ese chofer no tiene ventas ni devoluciones pendientes de rendición');
        }

        $cantidadCobros = count($ventas);
        $idsDevolucionesHistorial = [];
        foreach ($devolucionesHistorialAbiertas as $devHist) {
            $idDevHist = (int)($devHist['idVentaConductor'] ?? 0);
            if ($idDevHist > 0) {
                $idsDevolucionesHistorial[] = $idDevHist;
            }
        }
        $cantidadDevoluciones = count($devolucionesPendientes) + count($idsDevolucionesHistorial);
        $montoTotalRendicion = 0.0;
        $montoTotal = 0.0;
        $idsVentas = [];
        foreach ($ventas as $venta) {
            $formaVenta = strtolower(trim((string)($venta['forma_cobro'] ?? 'efectivo')));
            $origenVenta = strtolower(trim((string)($venta['origen'] ?? 'manual')));
            $totalVenta = round((float)((float)($venta['total'] ?? 0) > 0 ? ($venta['total'] ?? 0) : (((float)($venta['monto_cobrado'] ?? 0)) > 0 ? ($venta['monto_cobrado'] ?? 0) : ($venta['monto_cobrar'] ?? 0))), 2);
            $montoCobrado = round((float)($venta['monto_cobrado'] ?? 0), 2);
            $montoCobrar = round((float)($venta['monto_cobrar'] ?? 0), 2);
            if ($origenVenta === 'cobro_ctacte_chofer' || $formaVenta === 'efectivo') {
                $montoVenta = $montoCobrado > 0 ? $montoCobrado : $montoCobrar;
            } else {
                // Cuenta corriente: solo el efectivo cobrado a saldo (si hubo).
                $montoVenta = $montoCobrado > 0 ? $montoCobrado : 0.0;
            }
            $montoTotalRendicion += ($formaVenta === 'cuenta_corriente' && $origenVenta !== 'cobro_ctacte_chofer')
                ? $montoVenta
                : $totalVenta;
            if ($montoVenta > 0) {
                $montoTotal += $montoVenta;
            }
            $idsVentas[] = (int)($venta['idVentaConductor'] ?? 0);
        }
        $montoTotalRendicion = round($montoTotalRendicion, 2);
        $montoTotal = round($montoTotal, 2);
        if ($cantidadCobros > 0 && $montoTotalRendicion <= 0 && $cantidadDevoluciones <= 0) {
            throw new Exception('No hay monto pendiente para rendir');
        }

        $choferNombre = trim((string)($chofer['nombre'] ?? 'Chofer')) ?: 'Chofer';
        $vehiculoPatente = trim((string)($vehiculo['patente'] ?? ''));
        $vehiculoDescripcion = trim((string)($vehiculo['descripcion'] ?? ''));
        $descripcionBase = 'Rendición chofer #' . $idChofer . ' ' . $choferNombre;
        if ($vehiculoPatente !== '') {
            $descripcionBase .= ' · Vehículo ' . $vehiculoPatente;
        } elseif ($vehiculoDescripcion !== '') {
            $descripcionBase .= ' · Vehículo ' . $vehiculoDescripcion;
        }
        if ($cantidadCobros > 0) {
            $descripcionBase .= ' · ' . $cantidadCobros . ' venta' . ($cantidadCobros === 1 ? '' : 's');
            $descripcionBase .= ' · total $' . number_format($montoTotalRendicion, 2, '.', '');
        }
        if ($cantidadDevoluciones > 0) {
            $descripcionBase .= ' · ' . $cantidadDevoluciones . ' devolucion' . ($cantidadDevoluciones === 1 ? '' : 'es') . ' a historial';
        }
        $observacion = trim($observacion);
        if ($observacion !== '') {
            $descripcionBase .= ' · ' . $observacion;
        }

        $idMovimiento = 0;
        if ($montoTotal > 0) {
            $descripcionSql = $conn->real_escape_string($descripcionBase);
            $montoSql = number_format($montoTotal, 2, '.', '');
            $metodoSql = $efectivoMetodoId > 0 ? (string)$efectivoMetodoId : 'NULL';
            $conn->query("INSERT INTO balmanz_movimientos_caja
                (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, estado)
                VALUES ($idTurnoCaja, $idCajero, 'ingreso', $metodoSql, $montoSql, 'rendicion_chofer', '$descripcionSql', 'confirmado')");
            if ($conn->affected_rows <= 0) {
                throw new Exception('No se pudo registrar el ingreso en caja');
            }
            $idMovimiento = (int)$conn->insert_id;
        }

        $idsVentas = array_values(array_filter(array_map('intval', $idsVentas)));
        if (!empty($idsVentas)) {
            $idsVentasSql = implode(',', $idsVentas);
            $conn->query("UPDATE ventas_chofer
                SET rendido_at = NOW(),
                    entregado_at = COALESCE(entregado_at, cobrado_at, NOW()),
                    cobrado_at = CASE WHEN COALESCE(forma_cobro, 'efectivo') = 'efectivo' AND COALESCE(monto_cobrar, 0) > 0 THEN COALESCE(cobrado_at, NOW()) ELSE cobrado_at END,
                    monto_cobrado = CASE WHEN COALESCE(forma_cobro, 'efectivo') = 'efectivo' AND COALESCE(monto_cobrar, 0) > 0 THEN CASE WHEN COALESCE(monto_cobrado, 0) > 0 THEN monto_cobrado ELSE COALESCE(monto_cobrar, 0) END ELSE monto_cobrado END,
                    estado_entrega = 'entregado'
                WHERE idVentaConductor IN ($idsVentasSql)");
            if ($conn->affected_rows <= 0) {
                throw new Exception('No se pudieron marcar los cobros como rendidos');
            }

            // Liquidar en caja las ventas Balmanz asociadas (evita que reaparezcan como pendientes).
            foreach ($ventas as $ventaRendida) {
                $ventaIdBal = trim((string)($ventaRendida['venta_id_balmanz'] ?? ''));
                if ($ventaIdBal === '') {
                    continue;
                }
                $formaRendida = strtolower(trim((string)($ventaRendida['forma_cobro'] ?? 'efectivo')));
                if ($formaRendida === 'cuenta_corriente') {
                    continue; // ya se liquidó al enviar a reparto
                }
                $ventaIdBalSql = "'" . $conn->real_escape_string($ventaIdBal) . "'";
                $conn->query("UPDATE balmanz_ventas
                    SET total_pagado = total,
                        saldo_pendiente = 0.00,
                        estado_cobro = 'pagado',
                        cobrado_at = COALESCE(cobrado_at, NOW()),
                        reservado_por_cajero_id = NULL,
                        reservado_por_cajero_nombre = NULL,
                        reservado_at = NULL
                    WHERE venta_id = $ventaIdBalSql
                      AND COALESCE(estado_cobro, 'pendiente') IN ('pendiente', 'parcial')
                    LIMIT 1");
            }
        }

        // Historial de devoluciones: se guarda al cerrar la rendición del chofer
        $idsDevoluciones = [];
        foreach ($devolucionesPendientes as $dev) {
            $idDev = (int)($dev['idVentaConductor'] ?? 0);
            if ($idDev <= 0) {
                continue;
            }
            $idsDevoluciones[] = $idDev;

            // Seguridad: revertir CC si la devolución aún tenía cargo pendiente (datos previos al fix)
            $idClienteDev = (int)($dev['id_cliente'] ?? 0);
            $formaCobroDev = trim((string)($dev['forma_cobro'] ?? 'efectivo'));
            $montoCobrarDev = round((float)($dev['monto_cobrar'] ?? 0), 2);
            if ($montoCobrarDev <= 0) {
                $montoCobrarDev = round((float)($dev['total'] ?? 0), 2);
            }
            $ctacteRegistradaDev = !empty($dev['ctacte_registrada_at']);
            if ($ctacteRegistradaDev && $formaCobroDev === 'cuenta_corriente' && $idClienteDev > 0 && $montoCobrarDev > 0) {
                $resClienteLock = $conn->query("SELECT idCliente FROM clientes WHERE idCliente = $idClienteDev LIMIT 1 FOR UPDATE");
                if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                    throw new Exception('Cliente no encontrado para revertir la cuenta corriente de una devolución');
                }
                $montoSql = number_format($montoCobrarDev, 2, '.', '');
                $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoSql, 2) WHERE idCliente = $idClienteDev LIMIT 1");
                $numeroVentaDev = (int)($dev['numero_venta_balmanz'] ?? 0);
                $ventaIdDev = trim((string)($dev['venta_id_balmanz'] ?? ''));
                $motivoDev = trim((string)($dev['motivo_no_entrega'] ?? ''));
                $conceptoCta = 'Devolución reparto venta #' . $numeroVentaDev;
                if ($motivoDev !== '') {
                    $conceptoCta .= ' - ' . $motivoDev;
                }
                registrarMovimientoCtaCteMysqli(
                    $conn,
                    $idClienteDev,
                    0,
                    $montoCobrarDev,
                    $conceptoCta,
                    'reparto_devolucion',
                    $ventaIdDev !== '' ? $ventaIdDev : ('DEV-' . $numeroVentaDev)
                );
                $conn->query("UPDATE ventas_chofer SET ctacte_registrada_at = NULL WHERE idVentaConductor = $idDev LIMIT 1");
            }

            // Seguridad: restaurar stock si la devolución quedó abierta sin devolver mercadería
            if (empty($dev['stock_restaurado_at'])) {
                $ventaIdDevStock = trim((string)($dev['venta_id_balmanz'] ?? ''));
                restaurarStockCancelacionRepartoMysqli($conn, $idDev, $ventaIdDevStock, $idCajero);
                $conn->query("UPDATE ventas_chofer SET stock_restaurado_at = NOW() WHERE idVentaConductor = $idDev LIMIT 1");
            }
        }
        if (!empty($idsDevoluciones)) {
            $idsDevSql = implode(',', $idsDevoluciones);
            $conn->query("UPDATE ventas_chofer
                SET rendido_at = NOW()
                WHERE idVentaConductor IN ($idsDevSql)
                  AND COALESCE(estado_entrega, 'pendiente') = 'devuelto'
                  AND rendido_at IS NULL");
            if ($conn->affected_rows <= 0) {
                throw new Exception('No se pudieron guardar las devoluciones en el historial');
            }
        }

        // Archivar también las del historial abierto del panel (ya confirmadas) para limpiarlo al cierre.
        $idsDevoluciones = array_values(array_unique(array_merge($idsDevoluciones, $idsDevolucionesHistorial)));
        $idsDevoluciones = array_values(array_filter(array_map('intval', $idsDevoluciones)));

        // Guardar cabecera de historial de rendición
        asegurarTablaRendicionesChoferMysqli($conn);
        $nombreCajero = 'Cajero';
        $cajRes = $conn->query("SELECT nombre FROM usuario WHERE idUsuario = $idCajero LIMIT 1");
        if ($cajRes && $cajRes->num_rows > 0) {
            $nombreCajero = trim((string)($cajRes->fetch_assoc()['nombre'] ?? 'Cajero')) ?: 'Cajero';
        }
        $nombreCajeroSql = "'" . $conn->real_escape_string($nombreCajero) . "'";
        $nombreChoferSql = "'" . $conn->real_escape_string($choferNombre) . "'";
        $patenteSql = "'" . $conn->real_escape_string($vehiculoPatente) . "'";
        $descVehSql = "'" . $conn->real_escape_string($vehiculoDescripcion) . "'";
        $obsSql = $observacion !== '' ? ("'" . $conn->real_escape_string($observacion) . "'") : 'NULL';
        $idMovSql = $idMovimiento > 0 ? (string)$idMovimiento : 'NULL';
        $montoCajaSql = number_format($montoTotal, 2, '.', '');
        $totalRendSql = number_format($montoTotalRendicion, 2, '.', '');
        $conn->query("INSERT INTO balmanz_rendiciones_chofer
            (id_turno_caja, id_cajero, nombre_cajero, id_chofer, nombre_chofer, id_vehiculo, patente_vehiculo, descripcion_vehiculo,
             id_movimiento_caja, cantidad_cobros, cantidad_devoluciones, monto_caja, total_rendicion, observacion)
            VALUES (
             $idTurnoCaja, $idCajero, $nombreCajeroSql, $idChofer, $nombreChoferSql, $idVehiculo, $patenteSql, $descVehSql,
             $idMovSql, $cantidadCobros, $cantidadDevoluciones, $montoCajaSql, $totalRendSql, $obsSql
            )");
        $idRendicion = (int)$conn->insert_id;
        if ($idRendicion <= 0) {
            throw new Exception('No se pudo guardar el historial de la rendición');
        }

        $idsTodos = array_values(array_unique(array_merge($idsVentas, $idsDevoluciones)));
        if (!empty($idsTodos)) {
            $idsTodosSql = implode(',', array_map('intval', $idsTodos));
            $conn->query("UPDATE ventas_chofer SET id_rendicion = $idRendicion WHERE idVentaConductor IN ($idsTodosSql)");
        }

        $conn->commit();

        return [
            'id_movimiento' => $idMovimiento,
            'id_rendicion' => $idRendicion,
            'id_chofer' => $idChofer,
            'chofer' => [
                'idUsuario' => $idChofer,
                'nombre' => $choferNombre,
            ],
            'id_vehiculo' => $idVehiculo,
            'vehiculo' => [
                'idVehiculo' => $idVehiculo,
                'patente' => $vehiculoPatente,
                'descripcion' => $vehiculoDescripcion,
            ],
            'cantidad_cobros' => $cantidadCobros,
            'cantidad_devoluciones' => $cantidadDevoluciones,
            'monto' => $montoTotal,
            'monto_caja' => $montoTotal,
            'total_rendicion' => $montoTotalRendicion,
            'metodo_nombre' => $efectivoMetodoNombre,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function obtenerSaldoPendienteVentaBalmanz(array $venta): float {
    $totalVenta = round((float)($venta['total'] ?? 0), 2);
    $totalPagado = round((float)($venta['total_pagado'] ?? 0), 2);
    $saldoPendiente = round((float)($venta['saldo_pendiente'] ?? 0), 2);
    if ($saldoPendiente > 0.001) {
        return $saldoPendiente;
    }
    return max(0.0, round($totalVenta - $totalPagado, 2));
}

function enviarVentaBalmanzARepartoMysqli(mysqli $conn, string $ventaId, int $idChofer, int $idVehiculo, string $formaCobro, string $nota = '', bool $forzarDuplicado = false): array {
    asegurarTablasRepartoAsignacionesMysqli($conn);

    $ventaIdSafe = $conn->real_escape_string(trim($ventaId));
    if ($ventaIdSafe === '') {
        throw new Exception('venta_id requerido');
    }
    if ($idChofer <= 0) {
        throw new Exception('Chofer requerido');
    }

    $formaCobroNormalizada = strtolower(trim($formaCobro));
    if (!in_array($formaCobroNormalizada, ['efectivo', 'cuenta_corriente'], true)) {
        throw new Exception('Forma de cobro invalida');
    }

    $vehiculo = obtenerVehiculoAsignadoChoferMysqli($conn, $idChofer);
    if (!$vehiculo) {
        throw new Exception('El chofer no tiene un vehículo asignado');
    }
    $idVehiculo = (int)($vehiculo['idVehiculo'] ?? 0);
    if ($idVehiculo <= 0) {
        throw new Exception('El chofer no tiene un vehículo válido asignado');
    }

    $choferRes = $conn->query("SELECT idUsuario, nombre FROM usuario WHERE idUsuario = $idChofer AND activo = 1 LIMIT 1");
    if (!$choferRes || $choferRes->num_rows === 0) {
        throw new Exception('Chofer no encontrado');
    }
    $chofer = $choferRes->fetch_assoc();

    $clientePreRes = $conn->query("SELECT v.id_cliente FROM balmanz_ventas v WHERE v.venta_id = '$ventaIdSafe' LIMIT 1");
    if (!$clientePreRes || $clientePreRes->num_rows === 0) {
        throw new Exception('Venta no encontrada');
    }
    $idClientePre = (int)($clientePreRes->fetch_assoc()['id_cliente'] ?? 0);
    if ($idClientePre <= 0) {
        throw new Exception('La venta debe tener un cliente asignado para enviarse a reparto');
    }

    $clienteRes = $conn->query("SELECT idCliente, nombre, telefono, direccion, ctaCte FROM clientes WHERE idCliente = $idClientePre LIMIT 1");
    if (!$clienteRes || $clienteRes->num_rows === 0) {
        throw new Exception('Cliente no encontrado');
    }
    $cliente = $clienteRes->fetch_assoc();
    $idCliente = (int)($cliente['idCliente'] ?? 0);

    $direccionEntrega = trim((string)($cliente['direccion'] ?? ''));

    if ($formaCobroNormalizada === 'cuenta_corriente' && (int)($cliente['ctaCte'] ?? 0) !== 1) {
        throw new Exception('El cliente no tiene cuenta corriente habilitada');
    }

    $detalleVenta = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaIdSafe, '');
    $activosTicket = is_array($detalleVenta['activos'] ?? null) ? $detalleVenta['activos'] : [];
    $detalles = [];
    $detRes = $conn->query("SELECT codigo_producto, nombre, precio, cantidad, subtotal FROM balmanz_ventas_detalles WHERE venta_id = '$ventaIdSafe' ORDER BY codigo_producto ASC, nombre ASC");
    if ($detRes) {
        while ($row = $detRes->fetch_assoc()) {
            $detalles[] = $row;
        }
    }

    $conn->begin_transaction();
    try {
        $ventaRes = $conn->query("SELECT id, venta_id, id_cliente, nombre_cliente, total, total_pagado, saldo_pendiente, estado_cobro, modo_venta, vendedor_cierre, codigo_vendedor_cierre, created_at, items_json
            FROM balmanz_ventas
            WHERE venta_id = '$ventaIdSafe'
            LIMIT 1
            FOR UPDATE");
        if (!$ventaRes || $ventaRes->num_rows === 0) {
            throw new Exception('Venta no encontrada');
        }
        $venta = $ventaRes->fetch_assoc();

        if (empty($detalles) && !empty($activosTicket)) {
            foreach ($activosTicket as $item) {
                $cantidadItem = round((float)($item['cantidad'] ?? 0), 3);
                $precioItem = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
                $subtotalItem = round((float)($item['subtotal'] ?? ($cantidadItem * $precioItem)), 2);
                if ($cantidadItem <= 0) {
                    continue;
                }
                $detalles[] = [
                    'codigo_producto' => (string)($item['codigo_producto'] ?? $item['codigo'] ?? ''),
                    'nombre' => (string)($item['nombre'] ?? $item['producto'] ?? 'Producto'),
                    'precio' => $precioItem,
                    'cantidad' => $cantidadItem,
                    'subtotal' => $subtotalItem,
                ];
            }
        }
        if (empty($detalles)) {
            // Reintentar con items_json de la fila bloqueada
            $detalleVenta = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaIdSafe, $venta['items_json'] ?? '');
            $activosTicket = is_array($detalleVenta['activos'] ?? null) ? $detalleVenta['activos'] : [];
            foreach ($activosTicket as $item) {
                $cantidadItem = round((float)($item['cantidad'] ?? 0), 3);
                $precioItem = round((float)($item['precio'] ?? $item['precio_unitario'] ?? 0), 2);
                $subtotalItem = round((float)($item['subtotal'] ?? ($cantidadItem * $precioItem)), 2);
                if ($cantidadItem <= 0) {
                    continue;
                }
                $detalles[] = [
                    'codigo_producto' => (string)($item['codigo_producto'] ?? $item['codigo'] ?? ''),
                    'nombre' => (string)($item['nombre'] ?? $item['producto'] ?? 'Producto'),
                    'precio' => $precioItem,
                    'cantidad' => $cantidadItem,
                    'subtotal' => $subtotalItem,
                ];
            }
        }
        if (empty($detalles)) {
            throw new Exception('La venta no tiene detalle para enviar al reparto');
        }

        if (empty($activosTicket)) {
            foreach ($detalles as $detalle) {
                $activosTicket[] = [
                    'codigo_producto' => (string)($detalle['codigo_producto'] ?? ''),
                    'nombre' => (string)($detalle['nombre'] ?? 'Producto'),
                    'precio' => round((float)($detalle['precio'] ?? 0), 2),
                    'precio_unitario' => round((float)($detalle['precio'] ?? 0), 2),
                    'cantidad' => round((float)($detalle['cantidad'] ?? 0), 3),
                    'subtotal' => round((float)($detalle['subtotal'] ?? 0), 2),
                ];
            }
        }
        $anuladosTicket = is_array($detalleVenta['anulados'] ?? null) ? $detalleVenta['anulados'] : [];

        $totalVenta = round((float)($venta['total'] ?? 0), 2);
        $totalPagado = round((float)($venta['total_pagado'] ?? 0), 2);
        $saldoPendiente = obtenerSaldoPendienteVentaBalmanz($venta);
        $montoCobrar = $saldoPendiente;
        if ($montoCobrar <= 0.001 && $totalVenta > 0.001 && ($totalPagado + 0.001) < $totalVenta) {
            $montoCobrar = max(0.0, round($totalVenta - $totalPagado, 2));
        }
        if ($formaCobroNormalizada === 'efectivo' && $montoCobrar <= 0.001 && ($totalPagado + 0.001) < $totalVenta) {
            throw new Exception('La venta tiene saldo pendiente pero el monto a cobrar quedó en $0. Revisá el cobro en caja antes de enviar a reparto.');
        }
        if ($formaCobroNormalizada === 'cuenta_corriente' && $montoCobrar <= 0.001) {
            throw new Exception('La venta no tiene saldo pendiente para cargar en cuenta corriente');
        }

        $clienteEstado = obtenerEstadoCuentaClienteMysqli($conn, $idCliente);

        $notaBase = trim($nota);
        if ($notaBase === '') {
            $notaBase = $formaCobroNormalizada === 'cuenta_corriente' ? 'Entrega a cuenta corriente' : 'Entrega con cobro en efectivo';
        }

        $totalSql = number_format($totalVenta, 2, '.', '');
        $montoCobrarSql = number_format($montoCobrar, 2, '.', '');
        $numeroVentaBalmanz = (int)($venta['id'] ?? 0);

        // Bloquear reenvíos: solo se puede actualizar si sigue pendiente; entregado/devuelto no se duplican.
        $existente = null;
        $existenteRes = $conn->query("SELECT idVentaConductor, forma_cobro, ctacte_registrada_at, estado_entrega
            FROM ventas_chofer
            WHERE venta_id_balmanz = '$ventaIdSafe'
              AND COALESCE(origen, 'manual') = 'cajero_balmanz'
              AND COALESCE(estado_entrega, 'pendiente') NOT IN ('en_caja', 'cancelado')
            ORDER BY idVentaConductor DESC
            LIMIT 1
            FOR UPDATE");
        if ($existenteRes && $existenteRes->num_rows > 0) {
            $existente = $existenteRes->fetch_assoc();
            $estadoExistente = trim((string)($existente['estado_entrega'] ?? 'pendiente'));
            if ($estadoExistente !== 'pendiente') {
                throw new Exception('Esa venta ya está en reparto (' . $estadoExistente . '). No se puede volver a enviar. Si volvió a caja, debe figurar como “en_caja”.');
            }
        }

        // Evitar tickets gemelos: mismo cliente + mismo importe en reparto activo reciente.
        if (!$forzarDuplicado && $idCliente > 0 && $totalVenta > 0.009) {
            $dupRes = $conn->query("SELECT idVentaConductor, numero_venta_balmanz, fecha, estado_entrega, forma_cobro, total
                FROM ventas_chofer
                WHERE id_cliente = $idCliente
                  AND venta_id_balmanz <> '$ventaIdSafe'
                  AND ABS(COALESCE(total, 0) - $totalSql) < 0.02
                  AND COALESCE(origen, 'manual') = 'cajero_balmanz'
                  AND COALESCE(estado_entrega, 'pendiente') NOT IN ('en_caja', 'cancelado')
                  AND fecha >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
                ORDER BY idVentaConductor DESC
                LIMIT 1
                FOR UPDATE");
            if ($dupRes && $dupRes->num_rows > 0) {
                $dup = $dupRes->fetch_assoc();
                $nroDup = (int)($dup['numero_venta_balmanz'] ?? 0);
                $labelDup = $nroDup > 0 ? ('venta N° ' . $nroDup) : ('reparto #' . (int)($dup['idVentaConductor'] ?? 0));
                throw new Exception(
                    'DUPLICADO_REPARTO: Ya hay un reparto activo de este cliente por $'
                    . number_format($totalVenta, 2, '.', ',')
                    . ' (' . $labelDup . ', '
                    . trim((string)($dup['estado_entrega'] ?? 'pendiente'))
                    . '). Si es otra entrega distinta, confirmá para forzar el envío.'
                );
            }
        }

        // Evitar doble cargo a CC si quedó una fila previa con ctacte_registrada_at
        $ctactePreviaRes = $conn->query("SELECT idVentaConductor, ctacte_registrada_at, estado_entrega
            FROM ventas_chofer
            WHERE venta_id_balmanz = '$ventaIdSafe'
              AND COALESCE(origen, 'manual') = 'cajero_balmanz'
              AND ctacte_registrada_at IS NOT NULL
            ORDER BY idVentaConductor DESC
            LIMIT 1
            FOR UPDATE");
        $ctactePrevia = ($ctactePreviaRes && $ctactePreviaRes->num_rows > 0) ? $ctactePreviaRes->fetch_assoc() : null;

        $idVentaConductor = (int)($existente['idVentaConductor'] ?? 0);
        $saldoCtaCteAnterior = null;
        $saldoCtaCteNuevo = null;
        $montoCuentaCorriente = 0.0;
        $actualizado = $idVentaConductor > 0;

        $notaSql = "'" . $conn->real_escape_string($notaBase) . "'";
        $clienteNombreSql = "'" . $conn->real_escape_string(trim((string)($cliente['nombre'] ?? $venta['nombre_cliente'] ?? 'Cliente'))) . "'";
        $telefonoSql = "'" . $conn->real_escape_string(trim((string)($cliente['telefono'] ?? ''))) . "'";
        $direccionSql = "'" . $conn->real_escape_string($direccionEntrega) . "'";
        $formaSql = "'" . $conn->real_escape_string($formaCobroNormalizada) . "'";
        $ventaIdBalmanzSql = "'" . $ventaIdSafe . "'";

        $ctacteYaRegistrada = false;
        if ($idVentaConductor > 0) {
            $ctacteYaRegistrada = !empty($existente['ctacte_registrada_at']);
            if ($ctacteYaRegistrada && $formaCobroNormalizada !== 'cuenta_corriente') {
                throw new Exception('La venta ya fue imputada a cuenta corriente. No puede volver a enviarse como efectivo.');
            }
        }
        if (!$ctacteYaRegistrada && $ctactePrevia && !empty($ctactePrevia['ctacte_registrada_at'])) {
            $estadoCtaPrevia = trim((string)($ctactePrevia['estado_entrega'] ?? ''));
            if (!in_array($estadoCtaPrevia, ['en_caja', 'cancelado', 'devuelto'], true)) {
                $ctacteYaRegistrada = true;
            }
            if ($ctacteYaRegistrada && $formaCobroNormalizada !== 'cuenta_corriente') {
                throw new Exception('La venta ya tiene cargo en cuenta corriente por un envío anterior. No se puede enviar como efectivo.');
            }
        }

        if ($formaCobroNormalizada === 'cuenta_corriente') {
            if (!$ctacteYaRegistrada) {
                $resClienteLock = $conn->query("SELECT idCliente, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliente LIMIT 1 FOR UPDATE");
                if (!$resClienteLock || $resClienteLock->num_rows === 0) {
                    throw new Exception('Cliente no encontrado para imputar la cuenta corriente');
                }
                $clienteLock = $resClienteLock->fetch_assoc();
                if ((int)($clienteLock['ctaCte'] ?? 0) !== 1) {
                    throw new Exception('El cliente no tiene cuenta corriente habilitada');
                }

                $saldoCtaCteAnterior = round((float)($clienteLock['saldoCtaCte'] ?? 0), 2);
                $montoCuentaCorriente = $montoCobrar;
                if ($montoCuentaCorriente <= 0) {
                    throw new Exception('La venta no tiene saldo pendiente para cargar en cuenta corriente');
                }

                $montoCuentaCorrienteSql = number_format($montoCuentaCorriente, 2, '.', '');
                if (!$conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + $montoCuentaCorrienteSql, 2) WHERE idCliente = $idCliente LIMIT 1")) {
                    throw new Exception('No se pudo actualizar el saldo de cuenta corriente');
                }
                $saldoCtaCteNuevo = round($saldoCtaCteAnterior + $montoCuentaCorriente, 2);

                $conceptoCta = 'Reparto venta #' . $numeroVentaBalmanz;
                if ($notaBase !== '') {
                    $conceptoCta .= ' - ' . $notaBase;
                }
                if (!registrarMovimientoCtaCteMysqli($conn, $idCliente, $montoCuentaCorriente, 0, $conceptoCta, 'reparto', $ventaIdSafe !== '' ? $ventaIdSafe : ('REP-' . $numeroVentaBalmanz))) {
                    throw new Exception('No se pudo registrar el movimiento de cuenta corriente');
                }
                $ctacteYaRegistrada = true;

                // La venta queda liquidada por CC: no debe reaparecer en pendientes de caja.
                $nuevoTotalPagadoSql = number_format($totalVenta, 2, '.', '');
                $conn->query("UPDATE balmanz_ventas
                    SET total_pagado = $nuevoTotalPagadoSql,
                        saldo_pendiente = 0.00,
                        estado_cobro = 'pagado',
                        cobrado_at = COALESCE(cobrado_at, NOW()),
                        reservado_por_cajero_id = NULL,
                        reservado_por_cajero_nombre = NULL,
                        reservado_at = NULL
                    WHERE venta_id = '$ventaIdSafe'
                    LIMIT 1");
                $totalPagado = $totalVenta;
                $saldoPendiente = 0.0;
            } else {
                $saldoCtaCteAnterior = round((float)($clienteEstado['saldoCtaCte'] ?? 0), 2);
                $saldoCtaCteNuevo = $saldoCtaCteAnterior;
            }
        }

        if ($saldoCtaCteAnterior === null && $clienteEstado && (int)($clienteEstado['ctaCte'] ?? 0) === 1) {
            $saldoCtaCteAnterior = round((float)($clienteEstado['saldoCtaCte'] ?? 0), 2);
            $saldoCtaCteNuevo = $saldoCtaCteAnterior;
        }

        if ($idVentaConductor > 0) {
            $ctacteSqlUpdate = $ctacteYaRegistrada ? ', ctacte_registrada_at = COALESCE(ctacte_registrada_at, NOW())' : ', ctacte_registrada_at = NULL';
            $conn->query("UPDATE ventas_chofer SET
                idVehiculo = $idVehiculo,
                idUsuarioChofer = $idChofer,
                cliente = $clienteNombreSql,
                total = $totalSql,
                nota = $notaSql,
                fecha = NOW(),
                venta_id_balmanz = $ventaIdBalmanzSql,
                numero_venta_balmanz = $numeroVentaBalmanz,
                id_cliente = $idCliente,
                telefono_cliente = $telefonoSql,
                direccion_entrega = $direccionSql,
                forma_cobro = $formaSql,
                monto_cobrar = $montoCobrarSql,
                estado_entrega = 'pendiente',
                origen = 'cajero_balmanz',
                entregado_at = NULL,
                cobrado_at = NULL,
                monto_cobrado = 0.00,
                rendido_at = NULL,
                id_rendicion = NULL
                $ctacteSqlUpdate
                WHERE idVentaConductor = $idVentaConductor");
            $conn->query("DELETE FROM detalle_venta_chofer WHERE idVentaConductor = $idVentaConductor");
        } else {
            $ctacteSqlInsert = $ctacteYaRegistrada ? 'NOW()' : 'NULL';
            if (!$conn->query("INSERT INTO ventas_chofer (
                idVehiculo, idUsuarioChofer, cliente, total, nota, fecha, fechaRegistro,
                venta_id_balmanz, numero_venta_balmanz, id_cliente, telefono_cliente,
                direccion_entrega, forma_cobro, monto_cobrar, estado_entrega, origen, ctacte_registrada_at
            ) VALUES (
                $idVehiculo, $idChofer, $clienteNombreSql, $totalSql, $notaSql, NOW(), NOW(),
                $ventaIdBalmanzSql, $numeroVentaBalmanz, $idCliente, $telefonoSql,
                $direccionSql, $formaSql, $montoCobrarSql, 'pendiente', 'cajero_balmanz', $ctacteSqlInsert
            )")) {
                throw new Exception('No se pudo crear la venta de reparto');
            }
            $idVentaConductor = (int)$conn->insert_id;
            if ($idVentaConductor <= 0) {
                throw new Exception('No se pudo obtener el ID de la venta de reparto');
            }
        }

        foreach ($detalles as $detalle) {
            $idProducto = 0;
            $codigoProducto = trim((string)($detalle['codigo_producto'] ?? ''));
            if ($codigoProducto !== '') {
                $codigoEsc = $conn->real_escape_string($codigoProducto);
                $codigoNum = (int)ltrim($codigoProducto, '0');
                $whereCodigoNum = $codigoNum > 0 ? " OR codProd = $codigoNum" : '';
                $prodRes = $conn->query("SELECT idProducto FROM productos WHERE LPAD(codProd, 3, '0') = '$codigoEsc'$whereCodigoNum OR cb = '$codigoEsc' LIMIT 1");
                if ($prodRes && $prodRes->num_rows > 0) {
                    $idProducto = (int)($prodRes->fetch_assoc()['idProducto'] ?? 0);
                }
            }
            $nombreProductoSql = "'" . $conn->real_escape_string((string)($detalle['nombre'] ?? 'Producto')) . "'";
            $codigoProductoSql = $codigoProducto !== '' ? "'" . $conn->real_escape_string($codigoProducto) . "'" : 'NULL';
            $cantidadSql = number_format((float)($detalle['cantidad'] ?? 0), 3, '.', '');
            $precioSql = number_format((float)($detalle['precio'] ?? 0), 2, '.', '');
            $subtotalSql = number_format((float)($detalle['subtotal'] ?? 0), 2, '.', '');
            if (!$conn->query("INSERT INTO detalle_venta_chofer (
                idVentaConductor, idStockVehiculo, idProducto, cantidad, precio, subtotal, codigo_producto, nombre_producto, unidad
            ) VALUES (
                $idVentaConductor, 0, $idProducto, $cantidadSql, $precioSql, $subtotalSql, $codigoProductoSql, $nombreProductoSql, NULL
            )")) {
                throw new Exception('No se pudo guardar el detalle de reparto');
            }
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }

    return [
        'idVentaConductor' => $idVentaConductor,
        'venta_id_balmanz' => $ventaId,
        'numero_venta_balmanz' => $numeroVentaBalmanz,
        'venta_id' => $ventaId,
        'numero_venta' => $numeroVentaBalmanz,
        'modo_venta' => normalizarModoVentaServidor($venta['modo_venta'] ?? 'minorista'),
        'estado_cobro' => $formaCobroNormalizada === 'cuenta_corriente' ? 'pagado' : (string)($venta['estado_cobro'] ?? 'pendiente'),
        'id_cliente' => $idCliente,
        'nombre_cliente' => trim((string)($cliente['nombre'] ?? $venta['nombre_cliente'] ?? 'Cliente')),
        'cliente_estado_cuenta' => obtenerEstadoCuentaClienteMysqli($conn, $idCliente),
        'vendedor_cierre' => (string)($venta['vendedor_cierre'] ?? ''),
        'codigo_vendedor_cierre' => (string)($venta['codigo_vendedor_cierre'] ?? ''),
        'created_at' => (string)($venta['created_at'] ?? date('Y-m-d H:i:s')),
        'total' => $totalVenta,
        'total_pagado' => $totalPagado,
        'saldo_pendiente' => $saldoPendiente,
        'pagos' => [],
        'activos' => $activosTicket,
        'anulados' => $anuladosTicket,
        'ticket_contexto' => 'reparto',
        'ticket_reparto' => [
            'chofer_nombre' => (string)($chofer['nombre'] ?? 'Chofer'),
            'vehiculo_patente' => (string)($vehiculo['patente'] ?? ''),
            'vehiculo_descripcion' => (string)($vehiculo['descripcion'] ?? ''),
            'forma_cobro' => $formaCobroNormalizada,
            'monto_cobrar' => $montoCobrar,
            'saldo_cta_cte_anterior' => $saldoCtaCteAnterior,
            'saldo_cta_cte_nuevo' => $saldoCtaCteNuevo,
            'nota' => $notaBase,
        ],
        'chofer' => [
            'idUsuario' => $idChofer,
            'nombre' => (string)($chofer['nombre'] ?? 'Chofer'),
        ],
        'vehiculo' => [
            'idVehiculo' => $idVehiculo,
            'patente' => (string)($vehiculo['patente'] ?? ''),
            'descripcion' => (string)($vehiculo['descripcion'] ?? ''),
        ],
        'cliente' => [
            'idCliente' => $idCliente,
            'nombre' => trim((string)($cliente['nombre'] ?? $venta['nombre_cliente'] ?? 'Cliente')),
            'telefono' => trim((string)($cliente['telefono'] ?? '')),
            'direccion' => $direccionEntrega,
        ],
        'forma_cobro' => $formaCobroNormalizada,
        'monto_cobrar' => $montoCobrar,
        'monto_cuenta_corriente' => $montoCuentaCorriente,
        'saldo_cta_cte_anterior' => $saldoCtaCteAnterior,
        'saldo_cta_cte_nuevo' => $saldoCtaCteNuevo,
        'total_venta' => $totalVenta,
        'actualizado' => $actualizado,
    ];
}

function rutaCachePesoRemoto(string $idBalanza = '1'): string {
    $idBalanzaSafe = preg_replace('/[^a-zA-Z0-9_\-]/', '', $idBalanza);
    if ($idBalanzaSafe === '') {
        $idBalanzaSafe = '1';
    }
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'frigo_peso_remoto_' . $idBalanzaSafe . '.json';
}

function guardarPesoRemotoEnServidor(array $input): array {
    $idBalanza = trim((string)($input['id_balanza'] ?? $input['balanza_id'] ?? $input['balanza_numero'] ?? '1'));
    if ($idBalanza === '') {
        $idBalanza = '1';
    }
    
    $pesoKg = (float)($input['peso_kg'] ?? $input['peso_neto_kg'] ?? $input['peso'] ?? 0);
    $pesoNetoKg = (float)($input['peso_neto_kg'] ?? $input['peso_kg'] ?? $pesoKg);
    $estable = !empty($input['estable']) && $input['estable'] !== '0' && $input['estable'] !== 'false';
    $tara = (float)($input['tara'] ?? 0);
    $pcOrigen = trim((string)($input['pc_origen'] ?? $input['pc_id'] ?? $_SERVER['REMOTE_ADDR'] ?? ''));
    $protocolo = trim((string)($input['protocolo'] ?? ''));
    $puerto = trim((string)($input['puerto'] ?? $input['puerto_com'] ?? ''));
    $nowMs = (int)round(microtime(true) * 1000);
    
    $payload = [
        'id_balanza' => $idBalanza,
        'peso_kg' => round($pesoKg, 3),
        'peso_neto_kg' => round($pesoNetoKg, 3),
        'estable' => $estable,
        'tara' => round($tara, 3),
        'pc_origen' => $pcOrigen,
        'protocolo' => $protocolo,
        'puerto' => $puerto,
        'timestamp_ms' => $nowMs,
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    
    $filePath = rutaCachePesoRemoto($idBalanza);
    @file_put_contents($filePath, json_encode($payload, JSON_UNESCAPED_UNICODE), LOCK_EX);
    
    $registryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'frigo_balanzas_remotas_registry.json';
    $registry = [];
    if (is_file($registryPath)) {
        $raw = @file_get_contents($registryPath);
        if ($raw) {
            $registry = json_decode($raw, true) ?: [];
        }
    }
    $registry[$idBalanza] = [
        'id_balanza' => $idBalanza,
        'pc_origen' => $pcOrigen,
        'protocolo' => $protocolo,
        'puerto' => $puerto,
        'last_seen_ms' => $nowMs,
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    @file_put_contents($registryPath, json_encode($registry, JSON_UNESCAPED_UNICODE), LOCK_EX);
    
    return $payload;
}

function obtenerPesoRemotoDeServidor(string $idBalanza = '1', int $maxAgeMs = 3500): array {
    $idBalanza = trim($idBalanza);
    if ($idBalanza === '') {
        $idBalanza = '1';
    }
    $filePath = rutaCachePesoRemoto($idBalanza);
    $nowMs = (int)round(microtime(true) * 1000);
    
    if (!is_file($filePath)) {
        return [
            'id_balanza' => $idBalanza,
            'peso_kg' => 0.0,
            'peso_neto_kg' => 0.0,
            'estable' => false,
            'tara' => 0.0,
            'online' => false,
            'age_ms' => null,
            'timestamp_ms' => 0,
            'error' => 'No hay transmisión activa para la balanza ' . $idBalanza,
        ];
    }
    
    $raw = @file_get_contents($filePath);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return [
            'id_balanza' => $idBalanza,
            'peso_kg' => 0.0,
            'peso_neto_kg' => 0.0,
            'estable' => false,
            'tara' => 0.0,
            'online' => false,
            'age_ms' => null,
            'timestamp_ms' => 0,
            'error' => 'Dato corrupto en caché de balanza',
        ];
    }
    
    $timestampMs = (int)($data['timestamp_ms'] ?? 0);
    $ageMs = max(0, $nowMs - $timestampMs);
    $online = ($ageMs <= $maxAgeMs);
    
    $data['online'] = $online;
    $data['age_ms'] = $ageMs;
    if (!$online) {
        $data['estable'] = false;
    }
    
    return $data;
}

function listarBalanzasRemotasServidor(int $maxAgeMs = 60000): array {
    $registryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'frigo_balanzas_remotas_registry.json';
    $registry = [];
    if (is_file($registryPath)) {
        $raw = @file_get_contents($registryPath);
        if ($raw) {
            $registry = json_decode($raw, true) ?: [];
        }
    }
    
    $nowMs = (int)round(microtime(true) * 1000);
    $lista = [];
    foreach ($registry as $id => $info) {
        $lastSeen = (int)($info['last_seen_ms'] ?? 0);
        $ageMs = max(0, $nowMs - $lastSeen);
        if ($ageMs <= $maxAgeMs) {
            $pesoData = obtenerPesoRemotoDeServidor((string)$id, 3500);
            $info['online'] = !empty($pesoData['online']);
            $info['peso_actual'] = $pesoData;
            $lista[] = $info;
        }
    }
    
    if (empty($lista)) {
        $pesoData = obtenerPesoRemotoDeServidor('1', 3500);
        $lista[] = [
            'id_balanza' => '1',
            'pc_origen' => 'Balanza 1',
            'protocolo' => '',
            'puerto' => '',
            'last_seen_ms' => $pesoData['timestamp_ms'] ?? 0,
            'online' => !empty($pesoData['online']),
            'peso_actual' => $pesoData,
        ];
    }
    
    return $lista;
}

try {
    asegurarColumnaVendedorIconoMysqli($conn);
    asegurarColumnaTipoVendedorMysqli($conn);
    asegurarColumnaDestinoVendedorMysqli($conn);
    asegurarColumnaPrecioOfertaMysqli($conn);
    asegurarColumnasClienteBalmanzMysqli($conn);

    switch ($action) {
        case 'vendedores':
            $soloActivos = empty($_GET['include_inactive']);
            // contexto: admin (usuarios) | carniceria (Balmanz, default) | entrega (tablet)
            $contexto = strtolower(trim((string)($_GET['contexto'] ?? $_GET['destino_filtro'] ?? '')));
            if ($contexto === '') {
                $contexto = $soloActivos ? 'carniceria' : 'admin';
            }
            if (!in_array($contexto, ['admin', 'carniceria', 'entrega'], true)) {
                $contexto = $soloActivos ? 'carniceria' : 'admin';
            }
            $parts = [];
            if ($soloActivos) {
                $parts[] = 'activo = 1';
            }
            $whereDest = whereDestinoVendedorSql($contexto);
            if ($whereDest !== '1=1') {
                $parts[] = $whereDest;
            }
            $where = $parts ? ('WHERE ' . implode(' AND ', $parts)) : '';
            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, COALESCE(tipo, 'ambos') AS tipo, COALESCE(destino, 'ambos') AS destino, activo FROM balmanz_vendedores $where ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
            $vendedores = [];
            while ($row = $result->fetch_assoc()) {
                $row['codigo'] = normalizarCodigoVendedorSimple((string)$row['codigo']);
                $row['icono'] = escaparIconoVendedor((string)($row['icono'] ?? 'fa-user-circle'));
                $row['tipo'] = in_array($row['tipo'] ?? '', ['mayorista', 'minorista', 'ambos'], true) ? $row['tipo'] : 'ambos';
                $row['destino'] = normalizarDestinoVendedor($row['destino'] ?? 'ambos');
                $vendedores[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $vendedores;
            break;

        case 'buscar_vendedor':
            $codigoInput = normalizarCodigoVendedorSimple(trim($_GET['codigo'] ?? ''));
            $codigo = $conn->real_escape_string($codigoInput);
            if ($codigo === '') {
                $response['error'] = 'Codigo de vendedor requerido';
                http_response_code(400);
                break;
            }

            $whereCodigo = whereCodigoVendedorSql($conn, 'codigo', $codigoInput);
            $whereDestBuscar = whereDestinoVendedorSql('carniceria');
            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, COALESCE(tipo, 'ambos') AS tipo, COALESCE(destino, 'ambos') AS destino, activo FROM balmanz_vendedores WHERE activo = 1 AND $whereDestBuscar AND $whereCodigo LIMIT 1");
            if ($result->num_rows > 0) {
                $response['success'] = true;
                $vendor = $result->fetch_assoc();
                $vendor['codigo'] = normalizarCodigoVendedorSimple((string)$vendor['codigo']);
                $vendor['icono'] = escaparIconoVendedor((string)($vendor['icono'] ?? 'fa-user-circle'));
                $vendor['tipo'] = in_array($vendor['tipo'] ?? '', ['mayorista', 'minorista', 'ambos'], true) ? $vendor['tipo'] : 'ambos';
                $vendor['destino'] = normalizarDestinoVendedor($vendor['destino'] ?? 'ambos');
                $response['data'] = $vendor;
            } else {
                $response['error'] = 'Vendedor no encontrado';
                http_response_code(404);
            }
            break;

        case 'guardar_vendedor':
            $payload = json_decode(file_get_contents('php://input'), true);
            $idVendedor = (int)($payload['id_vendedor'] ?? 0);
            $codigoNormalizado = normalizarCodigoVendedorSimple(trim($payload['codigo'] ?? ''));
            $codigo = $conn->real_escape_string($codigoNormalizado);
            $nombre = $conn->real_escape_string(trim($payload['nombre'] ?? ''));
            $colorHex = $conn->real_escape_string(escaparColorHex((string)($payload['color_hex'] ?? '#667EEA')));
            $icono = $conn->real_escape_string(escaparIconoVendedor((string)($payload['icono'] ?? 'fa-user-circle')));
            $tipoRaw = trim((string)($payload['tipo'] ?? 'ambos'));
            $tipo = in_array($tipoRaw, ['mayorista', 'minorista', 'ambos'], true) ? $tipoRaw : 'ambos';
            $destino = normalizarDestinoVendedor($payload['destino'] ?? 'ambos');
            $activo = !empty($payload['activo']) ? 1 : 0;

            if ($codigo === '' || $nombre === '') {
                $response['error'] = 'Codigo y nombre son obligatorios';
                http_response_code(400);
                break;
            }

            if ($idVendedor > 0) {
                $sql = "UPDATE balmanz_vendedores SET codigo = '$codigo', nombre = '$nombre', color_hex = '$colorHex', icono = '$icono', tipo = '$tipo', destino = '$destino', activo = $activo WHERE id_vendedor = $idVendedor";
            } else {
                $sql = "INSERT INTO balmanz_vendedores (codigo, nombre, color_hex, icono, tipo, destino, activo) VALUES ('$codigo', '$nombre', '$colorHex', '$icono', '$tipo', '$destino', $activo)";
            }

            if (!$conn->query($sql)) {
                $response['error'] = 'No se pudo guardar vendedor: ' . $conn->error;
                http_response_code(500);
                break;
            }

            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, COALESCE(tipo, 'ambos') AS tipo, COALESCE(destino, 'ambos') AS destino, activo FROM balmanz_vendedores ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
            $vendedores = [];
            while ($row = $result->fetch_assoc()) {
                $row['codigo'] = normalizarCodigoVendedorSimple((string)$row['codigo']);
                $row['icono'] = escaparIconoVendedor((string)($row['icono'] ?? 'fa-user-circle'));
                $row['tipo'] = in_array($row['tipo'] ?? '', ['mayorista', 'minorista', 'ambos'], true) ? $row['tipo'] : 'ambos';
                $row['destino'] = normalizarDestinoVendedor($row['destino'] ?? 'ambos');
                $vendedores[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $vendedores;
            break;

        case 'configuracion':
            $response['success'] = true;
            $response['data'] = loadBalmanzConfig();
            break;

        case 'guardar_configuracion':
            $payload = json_decode(file_get_contents('php://input'), true);
            $response['success'] = true;
            $response['data'] = saveBalmanzConfig($payload);
            break;

        case 'tvs_listar':
            $response['success'] = true;
            $response['data'] = [
                'items' => listarTvsMysqli($conn),
                'config' => [
                    'tv_default_id' => (string)(loadBalmanzConfig()['tv_default_id'] ?? 'default'),
                ],
            ];
            break;

        case 'tv_guardar':
            $payload = json_decode(file_get_contents('php://input'), true);
            $tvId = normalizarTvIdPublico($payload['tv_id'] ?? '');
            if ($tvId === '') {
                $response['error'] = 'tv_id invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $nombre = trim((string)($payload['nombre'] ?? $tvId));
            if ($nombre === '') {
                $nombre = $tvId;
            }
            $nombreSql = $conn->real_escape_string($nombre);
            $tvIdSql = $conn->real_escape_string($tvId);
            $activo = !empty($payload['activo']) ? 1 : 0;
            $esDefault = !empty($payload['es_default']) ? 1 : 0;

            asegurarTablasMultiTvMysqli($conn);
            $conn->query("INSERT INTO balmanz_tvs (id_tv, nombre, activo, es_default)
                         VALUES ('$tvIdSql', '$nombreSql', $activo, $esDefault)
                         ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = VALUES(activo), es_default = VALUES(es_default)");

            if ($esDefault === 1) {
                $conn->query("UPDATE balmanz_tvs SET es_default = CASE WHEN id_tv = '$tvIdSql' THEN 1 ELSE 0 END");
                saveBalmanzConfig(['tv_default_id' => $tvId]);
            }

            $response['success'] = true;
            $response['data'] = [
                'tv' => resolverTvSolicitadaMysqli($conn, $tvId),
                'items' => listarTvsMysqli($conn),
            ];
            break;

        case 'tv_configuracion':
            $tv = resolverTvSolicitadaMysqli($conn, $_GET['tv_id'] ?? '');
            $cfg = loadBalmanzConfig();
            $response['success'] = true;
            $response['data'] = [
                'tv' => $tv,
                'config' => obtenerConfigTvEfectiva($cfg, $tv['id_tv']),
                'config_global' => $cfg,
            ];
            break;

        case 'tv_guardar_configuracion':
            $payload = json_decode(file_get_contents('php://input'), true);
            $tvId = normalizarTvIdPublico($payload['tv_id'] ?? '');
            if ($tvId === '') {
                $response['error'] = 'tv_id invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $configTv = $payload['config'] ?? [];
            if (!is_array($configTv)) {
                $response['error'] = 'config invÃƒÂ¡lida';
                http_response_code(400);
                break;
            }

            $cfgActual = loadBalmanzConfig();
            $tvsCfg = is_array($cfgActual['tvs'] ?? null) ? $cfgActual['tvs'] : [];
            $entryActual = (isset($tvsCfg[$tvId]) && is_array($tvsCfg[$tvId])) ? $tvsCfg[$tvId] : [];
            $configActual = is_array($entryActual['config'] ?? null) ? $entryActual['config'] : [];

            $entryActual['tv_id'] = $tvId;
            $entryActual['config'] = array_merge($configActual, $configTv);
            $tvsCfg[$tvId] = $entryActual;

            $cfgGuardada = saveBalmanzConfig(['tvs' => $tvsCfg]);
            $response['success'] = true;
            $response['data'] = [
                'tv' => resolverTvSolicitadaMysqli($conn, $tvId),
                'config' => obtenerConfigTvEfectiva($cfgGuardada, $tvId),
            ];
            break;

        case 'tv_productos':
            $tv = resolverTvSolicitadaMysqli($conn, $_GET['tv_id'] ?? '');
            $productoIdsExplicitos = obtenerIdsProductoPorTvMysqli($conn, $tv['id_tv']);
            $tieneFiltroExplicito = tvTieneFiltroProductosExplicito($tv['id_tv']);
            $response['success'] = true;
            $response['data'] = [
                'tv' => $tv,
                'producto_ids' => ($tieneFiltroExplicito || !empty($productoIdsExplicitos)) ? $productoIdsExplicitos : obtenerIdsProductoEfectivosPorTvMysqli($conn, $tv['id_tv']),
                'precio_modos' => obtenerModosPrecioProductoPorTv((string)$tv['id_tv']),
                'filtro' => ($tieneFiltroExplicito || !empty($productoIdsExplicitos)) ? 'tv_productos' : 'en_tv_global',
            ];
            break;

        case 'tv_guardar_productos':
            $payload = json_decode(file_get_contents('php://input'), true);
            $tvId = normalizarTvIdPublico($payload['tv_id'] ?? '');
            if ($tvId === '') {
                $response['error'] = 'tv_id invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $productoIds = $payload['producto_ids'] ?? [];
            if (!is_array($productoIds)) {
                $response['error'] = 'producto_ids invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $precioModos = $payload['precio_modos'] ?? [];
            if (!is_array($precioModos)) {
                $response['error'] = 'precio_modos invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            guardarIdsProductoPorTvMysqli($conn, $tvId, $productoIds);
            guardarModosPrecioProductoPorTv($tvId, $precioModos);
            guardarEstadoFiltroProductosTv($tvId, true);
            $response['success'] = true;
            $response['data'] = [
                'tv' => resolverTvSolicitadaMysqli($conn, $tvId),
                'producto_ids' => obtenerIdsProductoPorTvMysqli($conn, $tvId),
                'precio_modos' => obtenerModosPrecioProductoPorTv($tvId),
            ];
            break;

        case 'tv_destacados':
            $tv = resolverTvSolicitadaMysqli($conn, $_GET['tv_id'] ?? '');
            $destacadoIds = obtenerIdsDestacadosPorTv((string)$tv['id_tv']);
            $destacadoLabels = obtenerEtiquetasDestacadosPorTv((string)$tv['id_tv']);
            $tieneDestacadosExplicitos = tvTieneDestacadosExplicitos((string)$tv['id_tv']);
            $response['success'] = true;
            $response['data'] = [
                'tv' => $tv,
                'destacado_ids' => $destacadoIds,
                'destacado_labels' => $destacadoLabels,
                'filtro' => $tieneDestacadosExplicitos ? 'tv_destacados' : 'sin_destacados',
            ];
            break;

        case 'tv_guardar_destacados':
            $payload = json_decode(file_get_contents('php://input'), true);
            $tvId = normalizarTvIdPublico($payload['tv_id'] ?? '');
            if ($tvId === '') {
                $response['error'] = 'tv_id invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $destacadoIds = $payload['destacado_ids'] ?? [];
            if (!is_array($destacadoIds)) {
                $response['error'] = 'destacado_ids invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            $destacadoLabels = $payload['destacado_labels'] ?? [];
            if (!is_array($destacadoLabels)) {
                $response['error'] = 'destacado_labels invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            guardarIdsDestacadosPorTv($tvId, $destacadoIds);
            guardarEtiquetasDestacadosPorTv($tvId, $destacadoLabels, $destacadoIds);
            $ids = obtenerIdsDestacadosPorTv($tvId);
            $labels = obtenerEtiquetasDestacadosPorTv($tvId);

            $response['success'] = true;
            $response['data'] = [
                'tv' => resolverTvSolicitadaMysqli($conn, $tvId),
                'destacado_ids' => $ids,
                'destacado_labels' => $labels,
            ];
            break;

        case 'guardar_peso_remoto':
        case 'publicar_peso_remoto':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input) || empty($input)) {
                $input = $_POST ?: $_GET;
            }
            $saved = guardarPesoRemotoEnServidor($input);
            $response['success'] = true;
            $response['data'] = $saved;
            break;

        case 'obtener_peso_remoto':
        case 'leer_peso_remoto':
            $idBalanza = trim((string)($_GET['id_balanza'] ?? $_GET['balanza_id'] ?? $_GET['balanza_numero'] ?? '1'));
            $maxAge = isset($_GET['max_age_ms']) ? (int)$_GET['max_age_ms'] : 3500;
            $pesoData = obtenerPesoRemotoDeServidor($idBalanza, $maxAge);
            $response['success'] = true;
            $response['data'] = $pesoData;
            break;

        case 'listar_balanzas_remotas':
            $maxAge = isset($_GET['max_age_ms']) ? (int)$_GET['max_age_ms'] : 60000;
            $balanzas = listarBalanzasRemotasServidor($maxAge);
            $response['success'] = true;
            $response['data'] = [
                'balanzas' => $balanzas,
                'total' => count($balanzas),
            ];
            break;

        case 'guardar_atajos_tablet':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST ?: [];
            }
            $atajos = $input['atajos'] ?? $input;
            if (!is_array($atajos)) {
                $atajos = [];
            }
            $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'frigo_atajos_tablet.json';
            @file_put_contents($file, json_encode($atajos, JSON_UNESCAPED_UNICODE), LOCK_EX);
            $response['success'] = true;
            $response['data'] = $atajos;
            break;

        case 'obtener_atajos_tablet':
            $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'frigo_atajos_tablet.json';
            $atajos = [];
            if (is_file($file)) {
                $raw = @file_get_contents($file);
                $atajos = $raw ? json_decode($raw, true) : [];
            }
            $response['success'] = true;
            $response['data'] = is_array($atajos) ? $atajos : [];
            break;

        case 'panel_estado':
            $response['success'] = true;
            $response['data'] = [
                'config' => loadBalmanzConfig(),
                'vendedores' => obtenerVendedoresActivosConColor($conn),
                'carrito' => obtenerCarritoCentral($conn),
                'carritos_por_vendedor' => obtenerCarritosAgrupadosPorVendedor($conn),
                'ventas_recientes' => obtenerVentasRecientes($conn, 10),
                'resumen_dia' => obtenerResumenDiaPanel($conn),
                'server_time' => date('Y-m-d H:i:s'),
            ];
            break;

        case 'venta_detalle':
            $ventaLookupRaw = trim((string)($_GET['venta_id'] ?? $_GET['codigo'] ?? ''));
            $ventaId = $conn->real_escape_string($ventaLookupRaw);
            if ($ventaId === '') {
                $response['error'] = 'venta_id requerido';
                http_response_code(400);
                break;
            }

            // 1. Primero intentar por venta_id exacto
            $result = $conn->query("SELECT id AS numero_venta, venta_id, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, total_pagado, saldo_pendiente, estado_cobro, id_cliente, nombre_cliente, modo_venta, items_json, created_at FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
            if (!$result || $result->num_rows === 0) {
                // 2. Si no se encontró por venta_id y el parámetro es numérico (ej. "545" o "#545")
                if (preg_match('/^\s*#?(\d+)\s*$/', $ventaLookupRaw, $m)) {
                    $numMatch = (int)$m[1];
                    $result = $conn->query("SELECT id AS numero_venta, venta_id, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, total_pagado, saldo_pendiente, estado_cobro, id_cliente, nombre_cliente, modo_venta, items_json, created_at FROM balmanz_ventas WHERE id = $numMatch LIMIT 1");
                }
            }

            if (!$result || $result->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }

            $venta = $result->fetch_assoc();
            $ventaId = (string)($venta['venta_id'] ?? '');
            $estadoCobroVenta = strtolower(trim((string)($venta['estado_cobro'] ?? '')));
            if (in_array($estadoCobroVenta, ['pendiente', 'parcial'], true)) {
                $recot = recotizarVentaPendienteBalmanz($conn, $ventaId, (int)($venta['id_cliente'] ?? 0), (string)($venta['modo_venta'] ?? ''));
                if (!empty($recot['success'])) {
                    $result = $conn->query("SELECT id AS numero_venta, venta_id, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, total_pagado, saldo_pendiente, estado_cobro, id_cliente, nombre_cliente, modo_venta, items_json, created_at FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
                    if ($result && $result->num_rows > 0) {
                        $venta = $result->fetch_assoc();
                    }
                }
            }
            $detalle = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaId, $venta['items_json'] ?? '');
            $activos = $detalle['activos'];
            $anulados = $detalle['anulados'];
            $idClienteVenta = (int)($venta['id_cliente'] ?? 0);
            $modoVentaDetalle = normalizarModoVentaServidor($venta['modo_venta'] ?? 'minorista');
            $clienteEstado = $idClienteVenta > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idClienteVenta) : null;

            // Obtener pagos registrados para esta venta + asociaciones de comprobantes/transferencias
            $pagosVenta = obtenerPagosVentaBalmanzMysqli($conn, $ventaId);
            $asociacionesCobro = obtenerAsociacionesCobroVentaMysqli($conn, $ventaId);
            $notasCreditoVenta = obtenerNotasCreditoVentaMysqli($conn, $ventaId);
            $itemsNc = armarItemsDisponiblesNotaCreditoMysqli($conn, $ventaId, $activos);
            $montoCtaCteVenta = obtenerMontoCtaCtePagosVentaMysqli($conn, $ventaId);
            $montoCtaCteRevertido = obtenerMontoCtaCteYaRevertidoMysqli($conn, $ventaId);
            $devolucionesNc = obtenerDevolucionesNotaCreditoRowsMysqli($conn, $ventaId);
            $activosNetosNc = armarItemsNetosTicketNotaCredito($activos, $notasCreditoVenta);
            $totalNotasCredito = 0.0;
            foreach ($notasCreditoVenta as $ncRow) {
                $totalNotasCredito = round($totalNotasCredito + (float)($ncRow['total'] ?? 0), 2);
            }
            $totalOriginalVenta = round((float)($venta['total'] ?? 0), 2);
            $pagosNetosNc = armarPagosNetosTicketNc($pagosVenta, $devolucionesNc);
            $pagosDispDevNc = obtenerMetodosDisponiblesDevolucionNcMysqli($conn, $ventaId, $pagosVenta);
            $ajusteCobroNc = obtenerResumenAjusteCobroVentaMysqli($venta, $activos, $pagosVenta);
            $bloqueoNc = '';
            if (!in_array($estadoCobroVenta, ['pagado', 'parcial'], true) || (float)($venta['total_pagado'] ?? 0) <= 0) {
                $bloqueoNc = 'La venta todavía no está cobrada.';
            } else {
                $bloqueoNc = obtenerBloqueoNotaCreditoRepartoMysqli($conn, $ventaId);
            }
            $disponibleItemsNc = 0.0;
            foreach ($itemsNc as $itemNcDisp) {
                $disponibleItemsNc += (float)($itemNcDisp['subtotal_disponible'] ?? 0);
            }
            $disponibleNcTotal = aplicarAjusteCobroAMontoNc($disponibleItemsNc, $ajusteCobroNc, $totalNotasCredito, true);
            $totalNetoVenta = round(max(0, $totalOriginalVenta - $totalNotasCredito), 2);
            $saldosTicketCta = obtenerSaldosCtaCteParaTicketMysqli(
                $conn,
                $idClienteVenta,
                (string)($venta['venta_id'] ?? $ventaId),
                (float)$montoCtaCteVenta,
                (float)$montoCtaCteRevertido
            );
            if (!empty($saldosTicketCta['estado'])) {
                $clienteEstado = $saldosTicketCta['estado'];
            }

            $response['success'] = true;
            $response['data'] = [
                'numero_venta' => (int)($venta['numero_venta'] ?? 0),
                'venta_id' => $venta['venta_id'],
                'idVenta' => (int)($asociacionesCobro['id_venta_legacy'] ?? 0),
                'codigo_vendedor_cierre' => $venta['codigo_vendedor_cierre'],
                'vendedor_cierre' => $venta['vendedor_cierre'],
                'items_count' => (int)$venta['items_count'],
                'cantidad_total' => (float)$venta['cantidad_total'],
                'total' => (float)$venta['total'],
                'total_pagado' => (float)($venta['total_pagado'] ?? 0),
                'saldo_pendiente' => (float)($venta['saldo_pendiente'] ?? 0),
                'estado_cobro' => (string)($venta['estado_cobro'] ?? 'pendiente'),
                'modo_venta' => $modoVentaDetalle,
                'id_cliente' => $idClienteVenta,
                'nombre_cliente' => (string)($venta['nombre_cliente'] ?? ''),
                'cliente_estado_cuenta' => $clienteEstado,
                'saldo_cta_cte_anterior' => $saldosTicketCta['saldo_cta_cte_anterior'],
                'saldo_cta_cte_nuevo' => $saldosTicketCta['saldo_cta_cte_nuevo'],
                'created_at' => $venta['created_at'],
                'activos' => $activos,
                'activos_netos' => $activosNetosNc,
                'anulados' => $anulados,
                'pagos' => $pagosVenta,
                'pagos_netos' => $pagosNetosNc,
                'pagos_disponibles_devolucion' => $pagosDispDevNc,
                'devoluciones' => $devolucionesNc,
                'total_original' => $totalOriginalVenta,
                'total_notas_credito' => $totalNotasCredito,
                'total_neto' => $totalNetoVenta,
                'ajuste_cobro' => $ajusteCobroNc,
                'comprobantes_asociados' => (array)($asociacionesCobro['comprobantes'] ?? []),
                'transferencias_asociadas' => (array)($asociacionesCobro['transferencias'] ?? []),
                'asociaciones_cobro' => (array)($asociacionesCobro['resumen'] ?? []),
                'monto_cuenta_corriente' => $montoCtaCteVenta,
                'monto_cta_cte_revertido' => $montoCtaCteRevertido,
                'monto_cta_cte_disponible' => round(max(0, $montoCtaCteVenta - $montoCtaCteRevertido), 2),
                'notas_credito' => $notasCreditoVenta,
                'nota_credito' => [
                    'puede' => $bloqueoNc === '' && $disponibleNcTotal > 0.001,
                    'bloqueo' => $bloqueoNc,
                    'items' => $itemsNc,
                    'total_disponible' => round($disponibleNcTotal, 2),
                    'items_subtotal_disponible' => round($disponibleItemsNc, 2),
                    'ajuste_cobro' => $ajusteCobroNc,
                    'pagos_disponibles_devolucion' => $pagosDispDevNc,
                ],
            ];
            break;

        case 'nota_credito_venta':
            $payloadNc = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($payloadNc)) {
                $payloadNc = [];
            }
            $ventaLookupNc = trim((string)($payloadNc['venta_id'] ?? ''));
            $idTurnoNc = (int)($payloadNc['id_turno_caja'] ?? 0);
            $idCajeroNc = (int)($payloadNc['id_cajero'] ?? 0);
            $nombreCajeroNc = trim((string)($payloadNc['nombre_cajero'] ?? ''));
            $motivoNc = trim((string)($payloadNc['motivo'] ?? ''));
            $itemsReqNc = is_array($payloadNc['items'] ?? null) ? $payloadNc['items'] : [];
            $devolverTodoNc = !empty($payloadNc['devolver_todo']);
            $devolucionesReqNc = is_array($payloadNc['devoluciones'] ?? null) ? $payloadNc['devoluciones'] : [];

            if ($ventaLookupNc === '') {
                $response['error'] = 'venta_id requerido';
                http_response_code(400);
                break;
            }
            if ($idTurnoNc <= 0 || $idCajeroNc <= 0) {
                $response['error'] = 'Abrí un turno de caja antes de emitir la nota de crédito';
                http_response_code(409);
                break;
            }
            if ($motivoNc === '') {
                $response['error'] = 'Indicá un motivo para la nota de crédito';
                http_response_code(400);
                break;
            }

            asegurarTablasNotasCreditoCajeroMysqli($conn);
            asegurarTablaMovimientosCajaMysqli($conn);

            $ventaLookupEsc = $conn->real_escape_string($ventaLookupNc);
            $whereVentaNc = "venta_id = '$ventaLookupEsc'";
            if (preg_match('/^\d+$/', $ventaLookupNc)) {
                $whereVentaNc = "(venta_id = '$ventaLookupEsc' OR id = " . (int)$ventaLookupNc . ")";
            }
            $ventaResNc = $conn->query("SELECT id, venta_id, total, total_pagado, saldo_pendiente, estado_cobro, items_json, id_cliente, nombre_cliente, modo_venta
                FROM balmanz_ventas
                WHERE $whereVentaNc
                LIMIT 1");
            if (!$ventaResNc || $ventaResNc->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }
            $ventaNc = $ventaResNc->fetch_assoc();
            $ventaIdNc = (string)($ventaNc['venta_id'] ?? '');
            $numeroVentaNc = (int)($ventaNc['id'] ?? 0);
            $estadoCobroNc = strtolower(trim((string)($ventaNc['estado_cobro'] ?? '')));
            if (!in_array($estadoCobroNc, ['pagado', 'parcial'], true) || (float)($ventaNc['total_pagado'] ?? 0) <= 0) {
                $response['error'] = 'Solo se puede emitir nota de crédito de una venta cobrada';
                http_response_code(409);
                break;
            }

            $turnoOwnNc = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos
                WHERE id_turno_caja = $idTurnoNc AND estado='abierto' AND id_cajero = $idCajeroNc
                  AND COALESCE(tipo_turno,'cajero')='cajero'
                LIMIT 1");
            if (!$turnoOwnNc || $turnoOwnNc->num_rows === 0) {
                $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                http_response_code(409);
                break;
            }

            $bloqueoRepartoNc = obtenerBloqueoNotaCreditoRepartoMysqli($conn, $ventaIdNc);
            if ($bloqueoRepartoNc !== '') {
                $response['error'] = $bloqueoRepartoNc;
                http_response_code(409);
                break;
            }

            $detalleNc = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaIdNc, $ventaNc['items_json'] ?? '');
            $itemsDispNc = armarItemsDisponiblesNotaCreditoMysqli($conn, $ventaIdNc, $detalleNc['activos'] ?? []);
            $dispPorCodigo = [];
            foreach ($itemsDispNc as $idxDisp => $itemDisp) {
                $codDisp = trim((string)($itemDisp['codigo_producto'] ?? ''));
                if ($codDisp === '') {
                    continue;
                }
                if (!isset($dispPorCodigo[$codDisp])) {
                    $dispPorCodigo[$codDisp] = [];
                }
                $dispPorCodigo[$codDisp][] = $idxDisp;
            }

            $solicitadoPorCodigo = [];
            if ($devolverTodoNc) {
                foreach ($itemsDispNc as $itemDisp) {
                    $codDisp = trim((string)($itemDisp['codigo_producto'] ?? ''));
                    $cantDisp = round((float)($itemDisp['cantidad_disponible'] ?? 0), 3);
                    if ($codDisp === '' || $cantDisp <= 0) {
                        continue;
                    }
                    $solicitadoPorCodigo[$codDisp] = round(($solicitadoPorCodigo[$codDisp] ?? 0) + $cantDisp, 3);
                }
            } else {
                foreach ($itemsReqNc as $itemReq) {
                    $codReq = trim((string)($itemReq['codigo_producto'] ?? $itemReq['codigo'] ?? ''));
                    $cantReq = round((float)($itemReq['cantidad'] ?? 0), 3);
                    if ($codReq === '' || $cantReq <= 0) {
                        continue;
                    }
                    $solicitadoPorCodigo[$codReq] = round(($solicitadoPorCodigo[$codReq] ?? 0) + $cantReq, 3);
                }
            }

            if (empty($solicitadoPorCodigo)) {
                $response['error'] = 'Indicá al menos un ítem y cantidad a devolver';
                http_response_code(400);
                break;
            }

            $itemsNcFinal = [];
            $totalNc = 0.0;
            foreach ($solicitadoPorCodigo as $codSol => $cantSol) {
                $restanteSol = round((float)$cantSol, 3);
                $indices = $dispPorCodigo[$codSol] ?? [];
                if (empty($indices)) {
                    $response['error'] = 'El producto ' . $codSol . ' no está en la venta o ya fue acreditado';
                    http_response_code(409);
                    break 2;
                }
                foreach ($indices as $idxDisp) {
                    if ($restanteSol <= 0) {
                        break;
                    }
                    $itemDisp = $itemsDispNc[$idxDisp];
                    $cantDisp = round((float)($itemDisp['cantidad_disponible'] ?? 0), 3);
                    if ($cantDisp <= 0) {
                        continue;
                    }
                    $tomar = round(min($restanteSol, $cantDisp), 3);
                    if ($tomar <= 0) {
                        continue;
                    }
                    $precioDisp = round((float)($itemDisp['precio'] ?? 0), 2);
                    $subtotalDisp = round($tomar * $precioDisp, 2);
                    $prodNc = resolverProductoParaStockVentaMysqli($conn, $codSol);
                    if (!$prodNc) {
                        $response['error'] = 'No se pudo resolver el producto ' . $codSol . ' para devolver stock';
                        http_response_code(409);
                        break 3;
                    }
                    $itemsNcFinal[] = [
                        'codigo_producto' => $codSol,
                        'id_producto' => (int)($prodNc['idProducto'] ?? 0),
                        'nombre' => (string)($itemDisp['nombre'] ?? $prodNc['nombre'] ?? 'Producto'),
                        'cantidad' => $tomar,
                        'precio' => $precioDisp,
                        'subtotal' => $subtotalDisp,
                    ];
                    $totalNc = round($totalNc + $subtotalDisp, 2);
                    $restanteSol = round($restanteSol - $tomar, 3);
                    $itemsDispNc[$idxDisp]['cantidad_disponible'] = round($cantDisp - $tomar, 3);
                }
                if ($restanteSol > 0.0005) {
                    $response['error'] = 'La cantidad a devolver de ' . $codSol . ' supera lo vendido pendiente de acreditar';
                    http_response_code(409);
                    break 2;
                }
            }

            if (empty($itemsNcFinal) || $totalNc <= 0) {
                $response['error'] = 'No hay monto para acreditar';
                http_response_code(400);
                break;
            }

            $pagosVentaNc = obtenerPagosVentaBalmanzMysqli($conn, $ventaIdNc);
            $ajusteCobroNc = obtenerResumenAjusteCobroVentaMysqli($ventaNc, $detalleNc['activos'] ?? [], $pagosVentaNc);
            $yaAcreditadoTotalNc = 0.0;
            foreach (obtenerNotasCreditoVentaMysqli($conn, $ventaIdNc) as $ncPrevAj) {
                $yaAcreditadoTotalNc = round($yaAcreditadoTotalNc + (float)($ncPrevAj['total'] ?? 0), 2);
            }
            $quedaDisponibleNc = 0.0;
            foreach ($itemsDispNc as $itemDispRest) {
                $quedaDisponibleNc += (float)($itemDispRest['cantidad_disponible'] ?? 0);
            }
            $totalItemsNc = $totalNc;
            $totalNc = aplicarAjusteCobroAMontoNc($totalItemsNc, $ajusteCobroNc, $yaAcreditadoTotalNc, $quedaDisponibleNc <= 0.0005);
            if ($totalNc <= 0) {
                $response['error'] = 'No hay monto para acreditar';
                http_response_code(400);
                break;
            }

            $metodosDispNc = obtenerMetodosDisponiblesDevolucionNcMysqli($conn, $ventaIdNc, $pagosVentaNc);
            $metodosDispMapNc = [];
            foreach ($metodosDispNc as $metDisp) {
                $idDisp = (int)($metDisp['id_metodo_pago'] ?? 0);
                $codDispMet = (string)($metDisp['codigo_metodo'] ?? '');
                $metodosDispMapNc[claveMetodoPagoNc($idDisp, $codDispMet)] = $metDisp;
                if ($idDisp > 0) {
                    $metodosDispMapNc['id:' . $idDisp] = $metDisp;
                }
                if ($codDispMet !== '') {
                    $metodosDispMapNc['cod:' . $codDispMet] = $metDisp;
                }
            }

            $distribucionNc = [];
            if (!empty($devolucionesReqNc)) {
                $sumaReqNc = 0.0;
                foreach ($devolucionesReqNc as $devReqPre) {
                    $sumaReqNc = round($sumaReqNc + (float)($devReqPre['monto'] ?? 0), 2);
                }
                if (abs($sumaReqNc - $totalNc) > 0.05) {
                    $devolucionesReqNc = [];
                }
            }
            if (!empty($devolucionesReqNc)) {
                foreach ($devolucionesReqNc as $devReq) {
                    $idMetReq = (int)($devReq['id_metodo_pago'] ?? 0);
                    $codMetReq = strtolower(trim((string)($devReq['codigo_metodo'] ?? '')));
                    $montoReq = round((float)($devReq['monto'] ?? 0), 2);
                    if ($montoReq <= 0.001) {
                        continue;
                    }
                    $metDisp = null;
                    if ($idMetReq > 0 && isset($metodosDispMapNc['id:' . $idMetReq])) {
                        $metDisp = $metodosDispMapNc['id:' . $idMetReq];
                    } elseif ($codMetReq !== '' && isset($metodosDispMapNc['cod:' . $codMetReq])) {
                        $metDisp = $metodosDispMapNc['cod:' . $codMetReq];
                    }
                    if (!$metDisp) {
                        $response['error'] = 'El método de devolución no corresponde a los pagos de esta venta';
                        http_response_code(400);
                        break 2;
                    }
                    $distribucionNc[] = [
                        'id_metodo_pago' => (int)($metDisp['id_metodo_pago'] ?? $idMetReq),
                        'codigo_metodo' => (string)($metDisp['codigo_metodo'] ?? $codMetReq),
                        'nombre_metodo' => (string)($metDisp['nombre_metodo'] ?? 'Pago'),
                        'monto' => $montoReq,
                        'es_cta_cte' => !empty($metDisp['es_cta_cte']),
                        'es_efectivo' => !empty($metDisp['es_efectivo']) || ((string)($metDisp['codigo_metodo'] ?? '') === 'efectivo'),
                        'permite_extra_efectivo' => !empty($metDisp['permite_extra_efectivo']),
                        'monto_disponible' => (float)($metDisp['monto_disponible'] ?? 0),
                    ];
                }
            }
            if (empty($distribucionNc)) {
                $distribucionNc = sugerirDistribucionDevolucionNc($totalNc, $metodosDispNc);
            }

            $sumaDistNc = 0.0;
            $montoCtaNc = 0.0;
            $montoCajaNc = 0.0;
            foreach ($distribucionNc as $idxDist => $distNc) {
                $montoDist = round((float)($distNc['monto'] ?? 0), 2);
                if ($montoDist <= 0.001) {
                    continue;
                }
                $sumaDistNc = round($sumaDistNc + $montoDist, 2);
                $idDist = (int)($distNc['id_metodo_pago'] ?? 0);
                $codDist = (string)($distNc['codigo_metodo'] ?? '');
                $metDisp = $metodosDispMapNc['id:' . $idDist] ?? ($codDist !== '' ? ($metodosDispMapNc['cod:' . $codDist] ?? null) : null);
                $maxDist = round((float)($metDisp['monto_disponible'] ?? $distNc['monto_disponible'] ?? 0), 2);
                $esCtaDist = !empty($distNc['es_cta_cte']) || !empty($metDisp['es_cta_cte']);
                $esEfDist = !empty($distNc['es_efectivo']) || !empty($metDisp['es_efectivo']) || $codDist === 'efectivo' || !empty($metDisp['permite_extra_efectivo']);
                $distribucionNc[$idxDist]['es_cta_cte'] = $esCtaDist;
                $distribucionNc[$idxDist]['es_efectivo'] = $esEfDist;
                $distribucionNc[$idxDist]['nombre_metodo'] = (string)($distNc['nombre_metodo'] ?? $metDisp['nombre_metodo'] ?? 'Pago');
                if ($esCtaDist) {
                    if ($montoDist - $maxDist > 0.01) {
                        $response['error'] = 'La devolución de cuenta corriente supera lo pagado pendiente de acreditar';
                        http_response_code(409);
                        break 2;
                    }
                    $montoCtaNc = round($montoCtaNc + $montoDist, 2);
                } else {
                    if (!$esEfDist && $montoDist - $maxDist > 0.01) {
                        $response['error'] = 'La devolución en ' . (string)($distribucionNc[$idxDist]['nombre_metodo'] ?? 'ese medio') . ' supera lo cobrado por ese método';
                        http_response_code(409);
                        break 2;
                    }
                    $montoCajaNc = round($montoCajaNc + $montoDist, 2);
                }
            }
            if (abs($sumaDistNc - $totalNc) > 0.05) {
                $response['error'] = 'La suma de los medios de devolución debe coincidir con el total de la nota de crédito ($' . number_format($totalNc, 2, ',', '.') . ')';
                http_response_code(400);
                break;
            }
            $idClienteNc = (int)($ventaNc['id_cliente'] ?? 0);

            if ($montoCtaNc > 0 && $idClienteNc <= 0) {
                $response['error'] = 'La venta a cuenta corriente no tiene cliente para revertir el saldo';
                http_response_code(409);
                break;
            }

            $conn->begin_transaction();
            try {
                $nombreCajeroNcSql = $conn->real_escape_string($nombreCajeroNc !== '' ? $nombreCajeroNc : 'Cajero');
                $motivoNcSql = $conn->real_escape_string($motivoNc);
                $ventaIdNcSql = $conn->real_escape_string($ventaIdNc);
                $totalNcSql = number_format($totalNc, 2, '.', '');
                $montoCtaNcSql = number_format($montoCtaNc, 2, '.', '');
                $montoCajaNcSql = number_format($montoCajaNc, 2, '.', '');
                $idClienteNcSql = $idClienteNc > 0 ? (string)$idClienteNc : 'NULL';

                if (!$conn->query("INSERT INTO balmanz_notas_credito
                    (venta_id, numero_venta, id_cliente, id_cajero, nombre_cajero, id_turno_caja, motivo, total, monto_cta_cte, monto_caja, estado)
                    VALUES ('$ventaIdNcSql', $numeroVentaNc, $idClienteNcSql, $idCajeroNc, '$nombreCajeroNcSql', $idTurnoNc, '$motivoNcSql', $totalNcSql, $montoCtaNcSql, $montoCajaNcSql, 'confirmada')")) {
                    throw new Exception('No se pudo guardar la nota de crédito');
                }
                $idNotaCredito = (int)$conn->insert_id;
                if ($idNotaCredito <= 0) {
                    throw new Exception('No se pudo obtener el número de nota de crédito');
                }

                $stockRestauradoNc = [];
                $idUbicacionNc = obtenerIdUbicacionDepositoNcMysqli($conn);
                $tieneIngresosNc = existeTablaMysqli($conn, 'stock_ingresos_mercaderia');
                $colsIngresosNc = $tieneIngresosNc ? obtenerColumnasTablaMysqli($conn, 'stock_ingresos_mercaderia') : [];

                foreach ($itemsNcFinal as $itemNc) {
                    $codItemSql = $conn->real_escape_string((string)$itemNc['codigo_producto']);
                    $nomItemSql = $conn->real_escape_string((string)$itemNc['nombre']);
                    $cantItemSql = number_format((float)$itemNc['cantidad'], 3, '.', '');
                    $precioItemSql = number_format((float)$itemNc['precio'], 2, '.', '');
                    $subItemSql = number_format((float)$itemNc['subtotal'], 2, '.', '');
                    $idProdItem = (int)$itemNc['id_producto'];
                    if (!$conn->query("INSERT INTO balmanz_notas_credito_items
                        (id_nota_credito, venta_id, codigo_producto, id_producto, nombre, cantidad, precio, subtotal)
                        VALUES ($idNotaCredito, '$ventaIdNcSql', '$codItemSql', $idProdItem, '$nomItemSql', $cantItemSql, $precioItemSql, $subItemSql)")) {
                        throw new Exception('No se pudieron guardar los ítems de la nota de crédito');
                    }

                    if ($idProdItem > 0 && (float)$itemNc['cantidad'] > 0) {
                        if (!$conn->query("UPDATE productos SET stock = COALESCE(stock, 0) + $cantItemSql WHERE idProducto = $idProdItem LIMIT 1")) {
                            throw new Exception('No se pudo devolver el stock del producto ' . $itemNc['nombre']);
                        }
                        if ($tieneIngresosNc && $idUbicacionNc > 0 && in_array('idProducto', $colsIngresosNc, true)) {
                            $detalleIng = $conn->real_escape_string('Nota de crédito venta #' . $numeroVentaNc . ' · ' . $motivoNc);
                            $idUbicSql = in_array('idUbicacion', $colsIngresosNc, true) ? (string)$idUbicacionNc : null;
                            $colsIng = ['idProducto', 'cantidad', 'detalle', 'idUsuario'];
                            $valsIng = [(string)$idProdItem, $cantItemSql, "'$detalleIng'", (string)$idCajeroNc];
                            if ($idUbicSql !== null) {
                                $colsIng[] = 'idUbicacion';
                                $valsIng[] = $idUbicSql;
                            }
                            if (in_array('tipoStock', $colsIngresosNc, true)) {
                                $colsIng[] = 'tipoStock';
                                $valsIng[] = "'normal'";
                            }
                            $conn->query("INSERT INTO stock_ingresos_mercaderia (" . implode(', ', $colsIng) . ") VALUES (" . implode(', ', $valsIng) . ")");
                        }
                        $stockRestauradoNc[] = [
                            'codigo_producto' => (string)$itemNc['codigo_producto'],
                            'id_producto' => $idProdItem,
                            'nombre' => (string)$itemNc['nombre'],
                            'cantidad' => (float)$itemNc['cantidad'],
                        ];
                    }
                }

                $saldoCtaAnteriorNc = null;
                $saldoCtaNuevoNc = null;
                if ($montoCtaNc > 0 && $idClienteNc > 0) {
                    $resCliNc = $conn->query("SELECT idCliente, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idClienteNc LIMIT 1 FOR UPDATE");
                    if (!$resCliNc || $resCliNc->num_rows === 0) {
                        throw new Exception('Cliente no encontrado para revertir cuenta corriente');
                    }
                    $cliNc = $resCliNc->fetch_assoc();
                    $saldoCtaAnteriorNc = round((float)($cliNc['saldoCtaCte'] ?? 0), 2);
                    if (!$conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - $montoCtaNcSql, 2) WHERE idCliente = $idClienteNc LIMIT 1")) {
                        throw new Exception('No se pudo actualizar el saldo de cuenta corriente');
                    }
                    $saldoCtaNuevoNc = round($saldoCtaAnteriorNc - $montoCtaNc, 2);
                    $conceptoCtaNc = 'Nota de crédito caja venta #' . $numeroVentaNc;
                    if ($motivoNc !== '') {
                        $conceptoCtaNc .= ' - ' . $motivoNc;
                    }
                    registrarMovimientoCtaCteMysqli(
                        $conn,
                        $idClienteNc,
                        0,
                        $montoCtaNc,
                        $conceptoCtaNc,
                        'nota_credito_cajero',
                        $ventaIdNc
                    );
                }

                $idMovCajaNc = 0;
                $devolucionesGuardadasNc = [];
                $descCajaNc = $conn->real_escape_string('Nota de crédito venta #' . $numeroVentaNc . ($motivoNc !== '' ? (' - ' . $motivoNc) : ''));
                foreach ($distribucionNc as $distNc) {
                    $montoDist = round((float)($distNc['monto'] ?? 0), 2);
                    if ($montoDist <= 0.001) {
                        continue;
                    }
                    $idMetDist = (int)($distNc['id_metodo_pago'] ?? 0);
                    $codMetDist = strtolower(trim((string)($distNc['codigo_metodo'] ?? '')));
                    $nomMetDist = trim((string)($distNc['nombre_metodo'] ?? 'Pago'));
                    if ($idMetDist <= 0 && $codMetDist !== '') {
                        $codBusca = $conn->real_escape_string($codMetDist);
                        $resIdMet = $conn->query("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE LOWER(TRIM(codigo)) = '$codBusca' LIMIT 1");
                        if ($resIdMet && $resIdMet->num_rows > 0) {
                            $idMetDist = (int)($resIdMet->fetch_assoc()['id_metodo_pago'] ?? 0);
                        }
                    }
                    $esCtaDist = !empty($distNc['es_cta_cte']);
                    $tipoDist = $esCtaDist ? 'cta_cte' : 'caja';
                    $idMovDist = 0;
                    if (!$esCtaDist) {
                        $idMetSql = $idMetDist > 0 ? (string)$idMetDist : 'NULL';
                        $montoDistSql = number_format($montoDist, 2, '.', '');
                        if (!$conn->query("INSERT INTO balmanz_movimientos_caja
                            (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, estado)
                            VALUES ($idTurnoNc, $idCajeroNc, 'egreso', $idMetSql, $montoDistSql, 'nota_credito', '$descCajaNc', 'confirmado')")) {
                            throw new Exception('No se pudo registrar el egreso de caja de la nota de crédito');
                        }
                        $idMovDist = (int)$conn->insert_id;
                        if ($idMovCajaNc <= 0) {
                            $idMovCajaNc = $idMovDist;
                        }
                    }
                    $codMetSql = $conn->real_escape_string($codMetDist);
                    $nomMetSql = $conn->real_escape_string($nomMetDist !== '' ? $nomMetDist : 'Pago');
                    $montoDistInsSql = number_format($montoDist, 2, '.', '');
                    $idMetInsSql = $idMetDist > 0 ? (string)$idMetDist : 'NULL';
                    $idMovInsSql = $idMovDist > 0 ? (string)$idMovDist : 'NULL';
                    if (!$conn->query("INSERT INTO balmanz_notas_credito_devoluciones
                        (id_nota_credito, venta_id, id_metodo_pago, codigo_metodo, nombre_metodo, monto, tipo, id_movimiento_caja)
                        VALUES ($idNotaCredito, '$ventaIdNcSql', $idMetInsSql, '$codMetSql', '$nomMetSql', $montoDistInsSql, '$tipoDist', $idMovInsSql)")) {
                        throw new Exception('No se pudo guardar la devolución por método de pago');
                    }
                    $devolucionesGuardadasNc[] = [
                        'id_metodo_pago' => $idMetDist,
                        'codigo_metodo' => $codMetDist,
                        'nombre_metodo' => $nomMetDist,
                        'monto' => $montoDist,
                        'tipo' => $tipoDist,
                        'es_cta_cte' => $esCtaDist,
                        'id_movimiento_caja' => $idMovDist,
                    ];
                }
                if ($idMovCajaNc > 0) {
                    $conn->query("UPDATE balmanz_notas_credito SET id_movimiento_caja = $idMovCajaNc WHERE id_nota_credito = $idNotaCredito LIMIT 1");
                }

                $conn->commit();

                $clienteEstadoNc = $idClienteNc > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idClienteNc) : null;
                $response['success'] = true;
                $response['data'] = [
                    'id_nota_credito' => $idNotaCredito,
                    'venta_id' => $ventaIdNc,
                    'numero_venta' => $numeroVentaNc,
                    'motivo' => $motivoNc,
                    'total' => $totalNc,
                    'total_items' => $totalItemsNc,
                    'monto_ajuste' => round($totalNc - $totalItemsNc, 2),
                    'ajuste_cobro' => $ajusteCobroNc,
                    'monto_cta_cte' => $montoCtaNc,
                    'monto_caja' => $montoCajaNc,
                    'id_movimiento_caja' => $idMovCajaNc,
                    'id_cliente' => $idClienteNc,
                    'nombre_cliente' => (string)($ventaNc['nombre_cliente'] ?? ''),
                    'saldo_cta_cte_anterior' => $saldoCtaAnteriorNc,
                    'saldo_cta_cte_nuevo' => $saldoCtaNuevoNc,
                    'cliente_estado_cuenta' => $clienteEstadoNc,
                    'items' => $itemsNcFinal,
                    'stock_restaurado' => $stockRestauradoNc,
                    'devoluciones' => $devolucionesGuardadasNc,
                ];
            } catch (Throwable $eNc) {
                $conn->rollback();
                $response['error'] = $eNc->getMessage();
                http_response_code(500);
            }
            break;

        case 'ventas_historial':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
            $limit = max(1, min(500, $limit));
            $offset = max(0, $offset);

            $desde = trim((string)($_GET['desde'] ?? ''));
            $hasta = trim((string)($_GET['hasta'] ?? ''));
            $codigoVend = normalizarCodigoVendedorSimple(trim((string)($_GET['codigo_vendedor'] ?? '')));
            $cobrador = trim((string)($_GET['cobrador'] ?? ''));
            $soloCobradas = !empty($_GET['solo_cobradas']) && (string)$_GET['solo_cobradas'] !== '0';

            $whereBase = [];
            if ($desde !== '') {
                $desdeSafe = $conn->real_escape_string($desde . ' 00:00:00');
                $whereBase[] = "v.created_at >= '$desdeSafe'";
            }
            if ($hasta !== '') {
                $hastaSafe = $conn->real_escape_string($hasta . ' 23:59:59');
                $whereBase[] = "v.created_at <= '$hastaSafe'";
            }
            if ($codigoVend !== '') {
                $codigoVendSafe = $conn->real_escape_string($codigoVend);
                if (preg_match('/^\d+$/', $codigoVend)) {
                    $whereBase[] = "(v.codigo_vendedor_cierre = '$codigoVendSafe' OR CAST(v.codigo_vendedor_cierre AS UNSIGNED) = " . (int)$codigoVend . ")";
                } else {
                    $whereBase[] = "v.codigo_vendedor_cierre = '$codigoVendSafe'";
                }
            }

            $where = $whereBase;
            if ($cobrador !== '') {
                $cobradorSafe = $conn->real_escape_string($cobrador);
                $where[] = "TRIM(COALESCE(v.nombre_cajero_cobro,'')) = '$cobradorSafe'";
            }
            if ($soloCobradas) {
                $where[] = "COALESCE(v.estado_cobro, '') IN ('pagado', 'parcial')";
                $where[] = "COALESCE(v.total_pagado, 0) > 0";
            }

            $queryHist = trim((string)($_GET['query'] ?? $_GET['q'] ?? ''));
            $colsHist = obtenerColumnasTablaMysqli($conn, 'balmanz_ventas');
            if ($queryHist !== '') {
                $qSafe = $conn->real_escape_string($queryHist);
                $qNum = preg_match('/^\d+$/', $queryHist) ? (int)$queryHist : 0;
                $whereQuery = [];
                if ($qNum > 0) {
                    $whereQuery[] = "v.id = $qNum";
                }
                $whereQuery[] = "v.venta_id LIKE '%$qSafe%'";
                $whereQuery[] = "v.vendedor_cierre LIKE '%$qSafe%'";
                if (in_array('nombre_cliente', $colsHist, true)) {
                    $whereQuery[] = "v.nombre_cliente LIKE '%$qSafe%'";
                }
                $where[] = '(' . implode(' OR ', $whereQuery) . ')';
            }

            $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
            $extraColsHist = '';
            if (in_array('id_pedido_prep', $colsHist, true)) {
                $extraColsHist .= ', COALESCE(v.id_pedido_prep, 0) AS id_pedido_prep';
            }
            if (in_array('id_cliente', $colsHist, true)) {
                $extraColsHist .= ', COALESCE(v.id_cliente, 0) AS id_cliente';
            }
            if (in_array('nombre_cliente', $colsHist, true)) {
                $extraColsHist .= ", COALESCE(v.nombre_cliente, '') AS nombre_cliente";
            }
            $orderHistSql = $soloCobradas
                ? 'ORDER BY COALESCE(v.cobrado_at, v.created_at) DESC, v.id DESC'
                : 'ORDER BY v.created_at DESC';
            $sql = "SELECT v.id AS numero_venta, v.venta_id, v.codigo_vendedor_cierre, v.vendedor_cierre, v.items_count, v.cantidad_total, v.total, v.estado_cobro, v.total_pagado, v.saldo_pendiente, v.created_at, COALESCE(v.nombre_cajero_cobro, '') AS nombre_cajero_cobro, v.cobrado_at, v.items_json, COALESCE(vend.color_hex,'#667EEA') AS color_hex$extraColsHist FROM balmanz_ventas v LEFT JOIN balmanz_vendedores vend ON vend.codigo = v.codigo_vendedor_cierre $whereSql $orderHistSql LIMIT $limit OFFSET $offset";
            $result = $conn->query($sql);

            if (!$result) {
                $response['error'] = 'No se pudo consultar historial: ' . $conn->error;
                http_response_code(500);
                break;
            }

            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $row['numero_venta'] = (int)($row['numero_venta'] ?? 0);
                $row['items_count'] = (int)($row['items_count'] ?? 0);
                $row['cantidad_total'] = (float)($row['cantidad_total'] ?? 0);
                $row['total'] = (float)($row['total'] ?? 0);
                $row['total_pagado'] = (float)($row['total_pagado'] ?? 0);
                $row['saldo_pendiente'] = (float)($row['saldo_pendiente'] ?? 0);
                $row['id_pedido_prep'] = (int)($row['id_pedido_prep'] ?? 0);
                $row['id_cliente'] = (int)($row['id_cliente'] ?? 0);
                $row['nombre_cliente'] = trim((string)($row['nombre_cliente'] ?? ''));
                $ventaIdHist = trim((string)($row['venta_id'] ?? ''));
                $codigoVendHist = strtoupper(trim((string)($row['codigo_vendedor_cierre'] ?? '')));
                if ($row['id_pedido_prep'] > 0) {
                    $row['tipo_venta'] = 'pedido';
                } elseif (stripos($ventaIdHist, 'VD') === 0 || $codigoVendHist === 'CAJERO') {
                    $row['tipo_venta'] = 'directa';
                } else {
                    $row['tipo_venta'] = 'venta';
                }
                $row['anulados_count'] = 0;
                $row['anulados_total'] = 0;

                $detalle = obtenerDetalleVentaBalmanzNormalizado($conn, (string)($row['venta_id'] ?? ''), $row['items_json'] ?? '');
                $anulados = $detalle['anulados'];
                $activos = $detalle['activos'];

                if (!empty($anulados)) {
                    $row['anulados_count'] = count($anulados);
                    $anuladosTotal = 0;
                    foreach ($anulados as $anuladoItem) {
                        $anuladosTotal += (float)($anuladoItem['subtotal'] ?? 0);
                    }
                    $row['anulados_total'] = round($anuladosTotal, 2);
                }

                $preview = [];
                $maxPreview = min(3, count($activos));
                for ($i = 0; $i < $maxPreview; $i++) {
                    $itemPrev = $activos[$i];
                    $preview[] = [
                        'codigo_producto' => (string)($itemPrev['codigo_producto'] ?? ''),
                        'nombre' => (string)($itemPrev['nombre'] ?? 'Producto'),
                        'cantidad' => (float)($itemPrev['cantidad'] ?? 0),
                        'subtotal' => round((float)($itemPrev['subtotal'] ?? 0), 2),
                    ];
                }
                $row['detalle_preview'] = $preview;
                $row['detalle_preview_restantes'] = max(0, count($activos) - count($preview));

                $asociaciones = obtenerAsociacionesCobroVentaMysqli($conn, (string)($row['venta_id'] ?? ''));
                $row['comprobantes_asociados_count'] = (int)($asociaciones['resumen']['comprobantes_count'] ?? 0);
                $row['transferencias_asociadas_count'] = (int)($asociaciones['resumen']['transferencias_count'] ?? 0);
                $row['comprobantes_asociados'] = array_slice((array)($asociaciones['comprobantes'] ?? []), 0, 4);
                $row['transferencias_asociadas'] = array_slice((array)($asociaciones['transferencias'] ?? []), 0, 4);
                $pagosHist = obtenerPagosVentaBalmanzMysqli($conn, $ventaIdHist);
                $row['pagos'] = [];
                foreach ($pagosHist as $pagoHist) {
                    $row['pagos'][] = [
                        'nombre_metodo' => (string)($pagoHist['nombre_metodo'] ?? 'Pago'),
                        'codigo_metodo' => (string)($pagoHist['codigo_metodo'] ?? ''),
                        'monto' => round((float)($pagoHist['monto'] ?? 0), 2),
                        'referencia' => (string)($pagoHist['referencia'] ?? ''),
                        'detalle_otro' => (string)($pagoHist['detalle_otro'] ?? ''),
                    ];
                }

                unset($row['items_json']);
                $rows[] = $row;
            }

            $countRes = $conn->query("SELECT COUNT(*) AS total FROM balmanz_ventas v $whereSql");
            $totalRegistros = $countRes ? (int)($countRes->fetch_assoc()['total'] ?? 0) : count($rows);

            $whereCob = $whereBase;
            $whereCob[] = "TRIM(COALESCE(v.nombre_cajero_cobro,'')) <> ''";
            $whereCob[] = "COALESCE(v.total_pagado,0) > 0";
            $whereCobSql = 'WHERE ' . implode(' AND ', $whereCob);

            $cobradores = [];
            $resCobradores = $conn->query("SELECT DISTINCT TRIM(COALESCE(v.nombre_cajero_cobro,'')) AS cobrador FROM balmanz_ventas v $whereCobSql ORDER BY cobrador ASC");
            if ($resCobradores) {
                while ($cRow = $resCobradores->fetch_assoc()) {
                    $nombreCob = trim((string)($cRow['cobrador'] ?? ''));
                    if ($nombreCob !== '') {
                        $cobradores[] = $nombreCob;
                    }
                }
            }

            $whereStats = $where;
            $whereStats[] = "TRIM(COALESCE(v.nombre_cajero_cobro,'')) <> ''";
            $whereStats[] = "COALESCE(v.total_pagado,0) > 0";
            $whereStatsSql = 'WHERE ' . implode(' AND ', $whereStats);

            $ranking = [];
            $resRanking = $conn->query("SELECT TRIM(COALESCE(v.nombre_cajero_cobro,'')) AS cobrador, COUNT(*) AS ventas_cobradas, COALESCE(SUM(v.total_pagado),0) AS total_cobrado FROM balmanz_ventas v $whereStatsSql GROUP BY TRIM(COALESCE(v.nombre_cajero_cobro,'')) ORDER BY total_cobrado DESC, ventas_cobradas DESC LIMIT 10");
            if ($resRanking) {
                while ($rRow = $resRanking->fetch_assoc()) {
                    $ranking[] = [
                        'cobrador' => (string)($rRow['cobrador'] ?? ''),
                        'ventas_cobradas' => (int)($rRow['ventas_cobradas'] ?? 0),
                        'total_cobrado' => round((float)($rRow['total_cobrado'] ?? 0), 2),
                    ];
                }
            }

            $mejorCobrador = !empty($ranking) ? $ranking[0] : null;

            $response['success'] = true;
            $response['data'] = [
                'rows' => $rows,
                'total' => $totalRegistros,
                'limit' => $limit,
                'offset' => $offset,
                'cobradores' => $cobradores,
                'resumen_cobros' => [
                    'mejor_cobrador' => $mejorCobrador,
                    'ranking' => $ranking,
                ],
            ];
            break;

        // ============== PRODUCTOS ==============
        case 'productos':
            asegurarColumnaPrecioOfertaMysqli($conn);
            $result = $conn->query("SELECT p.idProducto, LPAD(p.codProd, 3, '0') AS codigo, p.nombre, p.precio, COALESCE(p.precioOferta,0) AS precioOferta, COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad, p.idUnidad, p.stock, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, p.activo, COALESCE(p.destacado, 0) AS destacado FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE p.activo = 1 ORDER BY p.codProd, p.codSubProd, p.nombre");
            $productos = [];
            while ($row = $result->fetch_assoc()) {
                $precioOferta = (float)($row['precioOferta'] ?? 0);
                if ($precioOferta > 0) {
                    $row['precio'] = $precioOferta;
                }
                $row['peso_por_unidad'] = round((float)($row['peso_por_unidad'] ?? 0), 3);
                $row['kilos_por_unidad'] = $row['peso_por_unidad'];
                $productos[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $productos;
            break;

        // ============== BUSCAR PRODUCTO ==============
        case 'buscar':
            $codigo = $conn->real_escape_string($_GET['codigo'] ?? '');
            $modoVenta = normalizarModoVentaServidor($_GET['modo_venta'] ?? 'minorista');
            $idCliente = (int)($_GET['id_cliente'] ?? 0);
            $cantidadBuscar = round((float)($_GET['cantidad'] ?? 1), 3);
            if ($cantidadBuscar <= 0) {
                $cantidadBuscar = 1;
            }
            $idProveedorBuscar = (int)($_GET['id_proveedor'] ?? 0);
            if (!$codigo) {
                $response['error'] = 'Código requerido';
                http_response_code(400);
                break;
            }

            $incluirCb = !empty($_GET['incluir_cb']) && (string)$_GET['incluir_cb'] !== '0';
            $producto = buscarProductoPorCodigoBalmanz($conn, (string)($_GET['codigo'] ?? ''), $incluirCb);
            if ($producto) {
                // Releer campos de costo/activo con el id ya resuelto (codProd primero).
                $idProdBuscar = (int)($producto['idProducto'] ?? 0);
                $exprCodigo = sqlExpresionCodigoProductoVisibleBalmanz('p');
                $result = $conn->query("SELECT p.idProducto, p.codProd, TRIM(COALESCE(p.cb,'')) AS cb, $exprCodigo AS codigo,
                    p.nombre, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta, p.precioCosto, p.stock,
                    COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1, COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                    COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2, COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                    COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3, COALESCE(p.precioMayorista3,0) AS precioMayorista3,
                    COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad, p.idUnidad,
                    UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, p.activo
                    FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                    WHERE p.idProducto = $idProdBuscar LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $producto = enriquecerProductoCodigoBalmanz($result->fetch_assoc());
                }
                $producto['precio_minorista'] = (float)($producto['precio'] ?? 0);
                $producto['precio_mayorista'] = (float)($producto['precioMayorista'] ?? 0);
                $producto['modo_venta'] = $modoVenta;
                $producto['id_cliente'] = $idCliente;
                $producto['cantidad_precio'] = $cantidadBuscar;
                $producto['precio'] = obtenerPrecioProductoPorModoYCliente($conn, $producto, $modoVenta, $idCliente, $cantidadBuscar);
                // precio costo: usar precio del proveedor si estÃƒÂ¡ asignado, sino precioCosto del producto
                $precioCostoFinal = (float)($producto['precioCosto'] ?? 0);
                if ($idProveedorBuscar > 0) {
                    $resProv = $conn->query("SELECT precio FROM producto_precio_proveedor WHERE idProducto = {$producto['idProducto']} AND idProveedor = $idProveedorBuscar LIMIT 1");
                    if ($resProv && $resProv->num_rows > 0) {
                        $precioCostoFinal = (float)$resProv->fetch_assoc()['precio'];
                    }
                }
                $producto['precio_costo_ingreso'] = $precioCostoFinal;
                $response['success'] = true;
                $response['data'] = $producto;
            } else {
                $response['error'] = 'Producto no encontrado';
                http_response_code(404);
            }
            break;

        case 'debug_codigo_producto':
            // Diagnóstico temporal: qué matchea un código por codProd vs cb.
            $codigoDbg = trim((string)($_GET['codigo'] ?? ''));
            if ($codigoDbg === '') {
                $response['error'] = 'codigo requerido';
                http_response_code(400);
                break;
            }
            $codigoNumDbg = (int)ltrim($codigoDbg, '0');
            $codigoEscDbg = $conn->real_escape_string($codigoDbg);
            $porCodProd = [];
            $porCb = [];
            if ($codigoNumDbg > 0) {
                $r1 = $conn->query("SELECT idProducto, codProd, TRIM(COALESCE(cb,'')) AS cb, nombre, activo FROM productos WHERE codProd = $codigoNumDbg ORDER BY idProducto");
                while ($r1 && ($row = $r1->fetch_assoc())) { $porCodProd[] = $row; }
                $r2 = $conn->query("SELECT idProducto, codProd, TRIM(COALESCE(cb,'')) AS cb, nombre, activo FROM productos WHERE TRIM(COALESCE(cb,'')) <> '' AND (TRIM(cb) = '$codigoEscDbg' OR CAST(TRIM(cb) AS UNSIGNED) = $codigoNumDbg) ORDER BY idProducto");
                while ($r2 && ($row = $r2->fetch_assoc())) { $porCb[] = $row; }
            }
            $resuelto = buscarProductoPorCodigoBalmanz($conn, $codigoDbg, false);
            $resueltoCb = buscarProductoPorCodigoBalmanz($conn, $codigoDbg, true);
            $response['success'] = true;
            $response['data'] = [
                'codigo_consultado' => $codigoDbg,
                'matches_codProd' => $porCodProd,
                'matches_cb' => $porCb,
                'resuelto_sin_cb' => $resuelto,
                'resuelto_con_cb' => $resueltoCb,
            ];
            break;

        // ============== OBTENER CARRITO COMPARTIDO ==============
        case 'obtener_carrito':
            $codigoVendedor = trim($_GET['codigo_vendedor'] ?? '');
            $response['success'] = true;
            $response['data'] = obtenerCarritoCentral($conn, $codigoVendedor);
            break;

        case 'recalcular_carrito_precios':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigoVendedor = trim((string)($payload['codigo_vendedor'] ?? $_GET['codigo_vendedor'] ?? ''));
            if ($codigoVendedor === '') {
                $response['error'] = 'CÃƒÂ³digo de vendedor requerido';
                http_response_code(400);
                break;
            }

            $modoVenta = normalizarModoVentaServidor($payload['modo_venta'] ?? $_GET['modo_venta'] ?? 'minorista');
            $idCliente = (int)($payload['id_cliente'] ?? $_GET['id_cliente'] ?? 0);
            $resultadoRecotizacion = recotizarCarritoCentralPorVendedor($conn, $codigoVendedor, $modoVenta, $idCliente);

            $response['success'] = true;
            $response['data'] = [
                'codigo_vendedor' => normalizarCodigoVendedorSimple($codigoVendedor),
                'modo_venta' => $modoVenta,
                'id_cliente' => $idCliente,
                'updated_count' => (int)($resultadoRecotizacion['updated'] ?? 0),
                'carrito' => $resultadoRecotizacion['carrito'] ?? obtenerCarritoCentral($conn, $codigoVendedor),
            ];
            break;

        // ============== AGREGAR AL CARRITO COMPARTIDO ==============
        case 'agregar_carrito':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigo = $payload['codigo'] ?? '';
            $peso = (float)($payload['peso'] ?? 0);
            $loteGarron = trim((string)($payload['lote_garron'] ?? ''));
            $modoVenta = normalizarModoVentaServidor($payload['modo_venta'] ?? 'minorista');
            $idCliente = (int)($payload['id_cliente'] ?? 0);
            $codigoVendedorInput = normalizarCodigoVendedorSimple(trim($payload['codigo_vendedor'] ?? ''));
            $codigoVendedor = $conn->real_escape_string($codigoVendedorInput);
            $pc = $payload['pc'] ?? 'unknown';
            
            if (!$codigo || $peso <= 0) {
                $response['error'] = 'Datos incompletos';
                http_response_code(400);
                break;
            }

            $whereCodigoVendedor = whereCodigoVendedorSql($conn, 'codigo', $codigoVendedorInput);
            $vendedorResult = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex FROM balmanz_vendedores WHERE activo = 1 AND $whereCodigoVendedor LIMIT 1");
            if ($vendedorResult->num_rows === 0) {
                $response['error'] = 'Vendedor no encontrado';
                http_response_code(404);
                break;
            }

            $vendedorData = $vendedorResult->fetch_assoc();
            
            // Buscar producto (prioriza PLU/cb sobre codProd interno)
            $producto = buscarProductoPorCodigoBalmanz($conn, (string)$codigo);
            if (!$producto) {
                $response['error'] = 'Producto no encontrado';
                http_response_code(404);
                break;
            }
            $exprCodigo = sqlExpresionCodigoProductoVisibleBalmanz('p');
            $idProdCart = (int)($producto['idProducto'] ?? 0);
            $result = $conn->query("SELECT p.idProducto, p.codProd, TRIM(COALESCE(p.cb,'')) AS cb, $exprCodigo AS codigo, p.nombre, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta, p.stock,
                COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1, COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2, COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3, COALESCE(p.precioMayorista3,0) AS precioMayorista3,
                COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad, p.idUnidad,
                UPPER(COALESCE(u.simbolo, 'KG')) AS unidad
                FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                WHERE p.idProducto = $idProdCart LIMIT 1");
            if (!$result || $result->num_rows === 0) {
                $response['error'] = 'Producto no encontrado';
                http_response_code(404);
                break;
            }
            
            $producto = enriquecerProductoCodigoBalmanz($result->fetch_assoc());
            $precioSeleccionado = obtenerPrecioProductoPorModoYCliente($conn, $producto, $modoVenta, $idCliente, $peso);
            $subtotal = $precioSeleccionado * $peso;

            if ($loteGarron !== '') {
                $loteGarron = preg_replace('/[^A-Za-z0-9\-\._\/ ]+/', '', $loteGarron) ?? '';
                $loteGarron = trim($loteGarron);
                if (strlen($loteGarron) > 40) {
                    $loteGarron = substr($loteGarron, 0, 40);
                }
            }
            
            // Insertar en carrito compartido
            $nombreItem = (string)$producto['nombre'];
            if ($loteGarron !== '') {
                $nombreItem .= ' [Lote/G: ' . $loteGarron . ']';
            }
            $nombre = $conn->real_escape_string($nombreItem);
            $precio = $precioSeleccionado;
            $vendedor = $conn->real_escape_string($vendedorData['nombre']);
            $pc = $conn->real_escape_string($pc);
            
                $sql = "INSERT INTO balmanz_carrito_actual (id_vendedor, codigo_vendedor, vendedor_nombre, codigo_producto, nombre, precio, cantidad, subtotal, vendedor, pc_origen, estado)
                    VALUES ({$vendedorData['id_vendedor']}, '{$vendedorData['codigo']}', '$vendedor', '{$producto['codigo']}', '$nombre', $precio, $peso, $subtotal, '$vendedor', '$pc', 'activo')";
            
            if ($conn->query($sql)) {
                    $carritoId = (int)$conn->insert_id;
                    registrarCambioCarritoMysqli($conn, 'agregado', [], [
                        'id' => $carritoId,
                        'id_vendedor' => (int)$vendedorData['id_vendedor'],
                        'codigo_vendedor' => (string)$vendedorData['codigo'],
                        'vendedor_nombre' => (string)$vendedorData['nombre'],
                        'codigo_producto' => (string)$producto['codigo'],
                        'nombre' => $nombreItem,
                        'precio' => (float)$precio,
                        'cantidad' => (float)$peso,
                        'subtotal' => round($subtotal, 2),
                        'pc_origen' => (string)($payload['pc'] ?? 'unknown'),
                        'estado' => 'activo',
                    ], [
                        'carrito_id' => $carritoId,
                        'codigo_vendedor' => (string)$vendedorData['codigo'],
                        'vendedor_nombre' => (string)$vendedorData['nombre'],
                        'id_vendedor' => (int)$vendedorData['id_vendedor'],
                        'pc_origen' => (string)($payload['pc'] ?? 'unknown'),
                        'motivo' => 'Alta de producto en carrito',
                    ]);

                $recotizado = recotizarCarritoCentralPorVendedor($conn, (string)$vendedorData['codigo'], $modoVenta, $idCliente);
                $carritoActualizado = $recotizado['carrito'] ?? obtenerCarritoCentral($conn, $vendedorData['codigo']);

                $response['success'] = true;
                $response['data'] = [
                    'message' => 'Producto agregado al carrito compartido',
                    'item' => [
                        'codigo_producto' => $producto['codigo'],
                        'nombre' => $producto['nombre'],
                        'precio' => $precioSeleccionado,
                        'precio_minorista' => (float)($producto['precio'] ?? 0),
                        'precio_mayorista' => (float)($producto['precioMayorista'] ?? 0),
                        'modo_venta' => $modoVenta,
                        'id_cliente' => $idCliente,
                        'lote_garron' => $loteGarron,
                        'cantidad' => $peso,
                        'subtotal' => round($subtotal, 2),
                        'id_vendedor' => $vendedorData['id_vendedor'],
                        'codigo_vendedor' => $vendedorData['codigo'],
                        'vendedor_nombre' => $vendedorData['nombre'],
                        'color_hex' => $vendedorData['color_hex'] ?? '#667EEA',
                        'vendedor' => $vendedorData['nombre'],
                        'pc_origen' => $payload['pc'] ?? 'unknown',
                    ],
                    'carrito' => $carritoActualizado,
                ];
            } else {
                $response['error'] = 'Error al agregar: ' . $conn->error;
                http_response_code(500);
            }
            break;

        case 'buscar_cliente':
            $query = trim((string)($_GET['query'] ?? ''));
            if ($query === '') {
                $response['error'] = 'Cliente requerido';
                http_response_code(400);
                break;
            }

            asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
            asegurarColumnaActivoClientesMysqli($conn);

            $querySafe = $conn->real_escape_string($query);
            $filtroActivo = "COALESCE(activo, 1) = 1";
            if (preg_match('/^\d+$/', $query)) {
                $sqlCliente = "SELECT idCliente, nombre, direccion, telefono, ctaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE $filtroActivo AND idCliente = " . (int)$query . " LIMIT 1";
            } else {
                $sqlCliente = "SELECT idCliente, nombre, direccion, telefono, ctaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE $filtroActivo AND nombre LIKE '%$querySafe%' ORDER BY nombre ASC LIMIT 1";
            }

            $resCliente = $conn->query($sqlCliente);
            if ($resCliente && $resCliente->num_rows > 0) {
                $response['success'] = true;
                $response['data'] = $resCliente->fetch_assoc();
            } else {
                $response['error'] = 'Cliente no encontrado';
                http_response_code(404);
            }
            break;

        case 'buscar_productos':
            $query = trim((string)($_GET['query'] ?? ''));
            $modoVenta = normalizarModoVentaServidor($_GET['modo_venta'] ?? 'minorista');
            $idCliente = (int)($_GET['id_cliente'] ?? 0);
            $idProveedorBuscar = (int)($_GET['id_proveedor'] ?? $_GET['idProveedor'] ?? 0);
            $unidadFiltro = strtoupper(trim((string)($_GET['unidad'] ?? '')));
            $limit = (int)($_GET['limit'] ?? 120);
            if ($limit <= 0) {
                $limit = 120;
            }
            if ($limit > 2000) {
                $limit = 2000;
            }

            $whereUnidad = '';
            if ($unidadFiltro === 'KG' || $unidadFiltro === 'KGS' || $unidadFiltro === 'KILO' || $unidadFiltro === 'KILOS') {
                $whereUnidad = " AND UPPER(COALESCE(u.simbolo, 'KG')) NOT IN ('UN','U','UND','UNIDAD')";
            } elseif ($unidadFiltro === 'UN' || $unidadFiltro === 'U' || $unidadFiltro === 'UND' || $unidadFiltro === 'UNIDAD') {
                $whereUnidad = " AND UPPER(COALESCE(u.simbolo, 'KG')) IN ('UN','U','UND','UNIDAD')";
            }

            $exprCodigo = sqlExpresionCodigoProductoVisibleBalmanz('p');
            $selectBase = "SELECT p.idProducto, p.codProd, TRIM(COALESCE(p.cb,'')) AS cb, $exprCodigo AS codigo, p.nombre, p.precio, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta, COALESCE(p.precioCosto,0) AS precioCosto, p.stock, p.activo,
                    COALESCE(p.unidadesMayorista1,0) AS unidadesMayorista1, COALESCE(p.precioMayorista1,0) AS precioMayorista1,
                    COALESCE(p.unidadesMayorista2,0) AS unidadesMayorista2, COALESCE(p.precioMayorista2,0) AS precioMayorista2,
                    COALESCE(p.unidadesMayorista3,0) AS unidadesMayorista3, COALESCE(p.precioMayorista3,0) AS precioMayorista3,
                    COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad, p.idUnidad,
                    UPPER(COALESCE(u.simbolo, 'KG')) AS unidad
                    FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad";

            if ($query === '') {
                $sqlProductos = "$selectBase WHERE p.activo = 1$whereUnidad ORDER BY p.nombre ASC LIMIT $limit";
            } else {
                $querySafe = $conn->real_escape_string($query);
                $queryNum = (int)ltrim($query, '0');
                $esQueryNumerica = preg_match('/^\d+$/', $query) === 1;
                // En búsqueda numérica (cajero) NO matchear cb/00260 al tipear 260.
                if ($esQueryNumerica) {
                    $whereCodigo = $queryNum > 0 ? " OR p.codProd = $queryNum" : '';
                    $sqlProductos = "$selectBase
                        WHERE p.activo = 1$whereUnidad AND (
                            CAST(p.codProd AS CHAR) LIKE '%$querySafe%'
                            $whereCodigo
                        )
                        ORDER BY (
                            CASE
                                WHEN p.codProd = $queryNum THEN 0
                                WHEN CAST(p.codProd AS CHAR) LIKE '$querySafe%' THEN 1
                                ELSE 2
                            END
                        ), p.nombre ASC LIMIT $limit";
                } else {
                    $whereCodigo = $queryNum > 0 ? " OR p.codProd = $queryNum" : '';
                    $sqlProductos = "$selectBase
                        WHERE p.activo = 1$whereUnidad AND (
                            p.nombre LIKE '%$querySafe%'
                            OR CAST(p.codProd AS CHAR) LIKE '%$querySafe%'
                            OR TRIM(COALESCE(p.cb,'')) LIKE '%$querySafe%'
                            $whereCodigo
                        )
                        ORDER BY (
                            CASE
                                WHEN p.codProd = $queryNum THEN 0
                                WHEN p.nombre LIKE '$querySafe%' THEN 1
                                ELSE 2
                            END
                        ), p.nombre ASC LIMIT $limit";
                }
            }

            $resProductos = $conn->query($sqlProductos);
            if (!$resProductos) {
                $response['error'] = 'Error buscando productos';
                http_response_code(500);
                break;
            }

            $productos = [];
            while ($producto = $resProductos->fetch_assoc()) {
                $producto = enriquecerProductoCodigoBalmanz($producto);
                $producto['activo'] = (int)($producto['activo'] ?? 0);
                $producto['precio_minorista'] = (float)($producto['precio'] ?? 0);
                $producto['precio_mayorista'] = (float)($producto['precioMayorista'] ?? 0);
                $producto['modo_venta'] = $modoVenta;
                $producto['id_cliente'] = $idCliente;
                $producto['precio'] = obtenerPrecioProductoAltaManual($conn, $producto, $modoVenta, $idCliente);
                if ($idProveedorBuscar > 0) {
                    $resProv = $conn->query("SELECT precio FROM producto_precio_proveedor WHERE idProducto = " . (int)$producto['idProducto'] . " AND idProveedor = $idProveedorBuscar LIMIT 1");
                    if ($resProv && $resProv->num_rows > 0) {
                        $pProv = (float)$resProv->fetch_assoc()['precio'];
                        if ($pProv > 0) {
                            $producto['precioCosto'] = $pProv;
                            $producto['precio_costo_ingreso'] = $pProv;
                        }
                    }
                }
                $productos[] = $producto;
            }

            $response['success'] = true;
            $response['data'] = $productos;
            break;

        case 'clientes':
        case 'buscar_clientes':
            $query = trim((string)($_GET['query'] ?? ''));
            $limit = (int)($_GET['limit'] ?? 500);
            if ($limit <= 0) { $limit = 500; }
            if ($limit > 1000) { $limit = 1000; }

            asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
            asegurarColumnaActivoClientesMysqli($conn);
            asegurarColumnaTipoCtaCteClientesMysqli($conn);

            $filtroActivo = "COALESCE(activo, 1) = 1";
            if ($query === '') {
                $sqlClientes = "SELECT idCliente, nombre, direccion, telefono, ctaCte, COALESCE(tipoCtaCte, 'normal') AS tipoCtaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE $filtroActivo ORDER BY nombre ASC LIMIT $limit";
            } else {
                $querySafe = $conn->real_escape_string($query);
                if (preg_match('/^\d+$/', $query)) {
                    $sqlClientes = "SELECT idCliente, nombre, direccion, telefono, ctaCte, COALESCE(tipoCtaCte, 'normal') AS tipoCtaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE $filtroActivo AND (CAST(idCliente AS CHAR) LIKE '%$querySafe%' OR telefono LIKE '%$querySafe%') ORDER BY (CASE WHEN idCliente = " . (int)$query . " THEN 0 WHEN CAST(idCliente AS CHAR) LIKE '$querySafe%' THEN 1 ELSE 2 END), idCliente DESC LIMIT $limit";
                } else {
                    $sqlClientes = "SELECT idCliente, nombre, direccion, telefono, ctaCte, COALESCE(tipoCtaCte, 'normal') AS tipoCtaCte, saldoCtaCte, COALESCE(limiteSaldoDeudor, 0) AS limiteSaldoDeudor FROM clientes WHERE $filtroActivo AND (nombre LIKE '%$querySafe%' OR direccion LIKE '%$querySafe%' OR telefono LIKE '%$querySafe%') ORDER BY (CASE WHEN nombre LIKE '$querySafe%' THEN 0 ELSE 1 END), nombre ASC LIMIT $limit";
                }
            }

            $resClientes = $conn->query($sqlClientes);
            if (!$resClientes) {
                $response['error'] = 'Error buscando clientes';
                http_response_code(500);
                break;
            }

            $clientes = [];
            while ($row = $resClientes->fetch_assoc()) {
                $row['idCliente'] = (int)($row['idCliente'] ?? 0);
                $row['ctaCte'] = (int)($row['ctaCte'] ?? 0);
                $row['tipoCtaCte'] = (string)($row['tipoCtaCte'] ?? 'normal');
                $row['saldoCtaCte'] = round((float)($row['saldoCtaCte'] ?? 0), 2);
                $clientes[] = $row;
            }

            $response['success'] = true;
            $response['data'] = $clientes;
            break;

        case 'proveedores':
        case 'buscar_proveedores':
            asegurarCtaCteProveedoresMysqli($conn);
            $queryProv = trim((string)($_GET['query'] ?? ''));
            $limitProv = (int)($_GET['limit'] ?? 100);
            if ($limitProv <= 0 || $limitProv > 500) { $limitProv = 100; }
            $colsProvSel = "idProveedor, nombre, telefono, email, COALESCE(ctaCte,0) AS ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoAcreedor,0) AS limiteSaldoAcreedor";
            if ($queryProv === '') {
                $sqlProv = "SELECT $colsProvSel FROM proveedores WHERE activo = 1 ORDER BY nombre ASC LIMIT $limitProv";
            } else {
                $queryProvSafe = $conn->real_escape_string($queryProv);
                if (preg_match('/^\d+$/', $queryProv)) {
                    $idExacto = (int)$queryProv;
                    $sqlProv = "SELECT $colsProvSel FROM proveedores WHERE activo = 1 AND (idProveedor = $idExacto OR CAST(idProveedor AS CHAR) LIKE '%$queryProvSafe%' OR telefono LIKE '%$queryProvSafe%' OR nombre LIKE '%$queryProvSafe%') ORDER BY (CASE WHEN idProveedor = $idExacto THEN 0 WHEN CAST(idProveedor AS CHAR) LIKE '$queryProvSafe%' THEN 1 ELSE 2 END), nombre ASC LIMIT $limitProv";
                } else {
                    $sqlProv = "SELECT $colsProvSel FROM proveedores WHERE activo = 1 AND (nombre LIKE '%$queryProvSafe%' OR telefono LIKE '%$queryProvSafe%' OR email LIKE '%$queryProvSafe%') ORDER BY (CASE WHEN nombre LIKE '$queryProvSafe%' THEN 0 ELSE 1 END), nombre ASC LIMIT $limitProv";
                }
            }
            $resProv = $conn->query($sqlProv);
            $proveedores = [];
            if ($resProv) {
                while ($row = $resProv->fetch_assoc()) {
                    $row['idProveedor'] = (int)($row['idProveedor'] ?? 0);
                    $row['ctaCte'] = (int)($row['ctaCte'] ?? 0);
                    $row['saldoCtaCte'] = round((float)($row['saldoCtaCte'] ?? 0), 2);
                    $row['limiteSaldoAcreedor'] = round((float)($row['limiteSaldoAcreedor'] ?? 0), 2);
                    $proveedores[] = $row;
                }
            }
            $response['success'] = true;
            $response['data'] = $proveedores;
            break;

        case 'ubicaciones_stock':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            $soloActivas = empty($_GET['include_inactive']);
            $ubicaciones = getUbicacionesStock($soloActivas);

            $response['success'] = true;
            $response['data'] = is_array($ubicaciones) ? $ubicaciones : [];
            break;

        case 'registrar_ingreso_stock':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $idProducto = (int)($payload['idProducto'] ?? $payload['id_producto'] ?? 0);
            $cantidad = (float)($payload['cantidad'] ?? 0);
            $idUbicacion = (int)($payload['idUbicacion'] ?? $payload['id_ubicacion'] ?? 0);
            $detalle = trim((string)($payload['detalle'] ?? 'Ingreso desde Balmanz'));
            $idUsuario = (int)($payload['idUsuario'] ?? $payload['id_usuario'] ?? 0);
            $idProveedorIngreso = (int)($payload['idProveedor'] ?? 0);
            $cantidadIngreso = (float)($payload['cantidad'] ?? 0);
            $precioCostoIngreso = (float)($payload['precioCosto'] ?? 0);
            if ($precioCostoIngreso <= 0) {
                $precioCostoIngreso = (float)($payload['precio_unitario'] ?? $payload['precio'] ?? 0);
            }
            if ($precioCostoIngreso <= 0 && $cantidadIngreso > 0) {
                $subtotalIngreso = (float)($payload['subtotal'] ?? 0);
                if ($subtotalIngreso > 0) {
                    $precioCostoIngreso = $subtotalIngreso / $cantidadIngreso;
                }
            }
            $fuenteSistemaIngreso = strtolower(trim((string)($payload['fuente_sistema'] ?? '')));
            if ($fuenteSistemaIngreso === 'balmanz_tablet') {
                $fuenteSistemaIngreso = 'tablet';
            }
            if (empty($fuenteSistemaIngreso) || $fuenteSistemaIngreso === 'manual') {
                if (stripos((string)($payload['detalle'] ?? ''), 'tablet') !== false) {
                    $fuenteSistemaIngreso = 'tablet';
                } elseif (stripos((string)($payload['detalle'] ?? ''), 'cocina') !== false) {
                    $fuenteSistemaIngreso = 'cocina';
                }
            }
            $fuentesPermitidas = ['minorista', 'mayorista', 'manual', 'tablet', 'cocina', 'otro'];
            if (!in_array($fuenteSistemaIngreso, $fuentesPermitidas, true)) {
                $fuenteSistemaIngreso = $fuenteSistemaIngreso !== '' ? $fuenteSistemaIngreso : null;
            }

            if ($idProducto <= 0 || $cantidad <= 0 || $idUbicacion <= 0) {
                $response['error'] = 'Datos incompletos para registrar ingreso de stock';
                http_response_code(400);
                break;
            }

            if ($idUsuario <= 0) {
                $idUsuario = 1;
            }

            require_once __DIR__ . '/sistema/clases/productos.php';
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            $resultadoIngreso = registrarIngresoStockMercaderia($idProducto, $cantidad, $idUbicacion, $idUsuario, $detalle, $idProveedorIngreso, $precioCostoIngreso, $fuenteSistemaIngreso);

            if (empty($resultadoIngreso['exito'])) {
                $response['error'] = $resultadoIngreso['mensaje'] ?? 'No se pudo registrar ingreso de stock';
                http_response_code(400);
                break;
            }

            $stockUbicacion = getStockProductoEnUbicacion($idUbicacion, $idProducto);

            $response['success'] = true;
            $response['data'] = [
                'mensaje' => $resultadoIngreso['mensaje'] ?? 'Ingreso registrado',
                'tipoStock' => $resultadoIngreso['tipoStock'] ?? 'normal',
                'idProductoStock' => $resultadoIngreso['idProductoStock'] ?? null,
                'stock_ubicacion' => $stockUbicacion,
            ];
            break;

        // ============== LOTES DE INGRESO (flujo carrito operador → cajero) ==============

        case 'ingreso_lote_abrir':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $pcId = trim($payload['pc_id'] ?? '');
            $fuente = strtolower(trim($payload['fuente_sistema'] ?? ''));
            if (empty($fuente) || $fuente === 'manual') {
                if (stripos($pcId, 'tablet') !== false) {
                    $fuente = 'tablet';
                } elseif (stripos($pcId, 'cocina') !== false) {
                    $fuente = 'cocina';
                }
            }
            if ($fuente === 'balmanz_tablet') {
                $fuente = 'tablet';
            }
            if ($fuente === '') {
                $fuente = 'manual';
            }
            $idUsr = (int)($payload['idUsuario'] ?? 1);
            $forzarNuevo = !empty($payload['forzar_nuevo']) || !empty($payload['forzarNuevo']);
            $res = abrirOObtenerLoteIngreso($pcId, $fuente, $idUsr, $forzarNuevo);
            $response['success'] = $res['exito'];
            $response['data'] = $res;
            if (!$response['success']) {
                $response['error'] = $res['mensaje'] ?? 'No se pudo abrir el lote';
                http_response_code(400);
            }
            break;

        case 'ingreso_lote_agregar_item':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];

            $cantidadItem = (float)($payload['cantidad'] ?? 0);
            $precioCostoItem = isset($payload['precioCosto']) ? (float)$payload['precioCosto'] : 0.0;
            if ($precioCostoItem <= 0) {
                $precioCostoItem = (float)($payload['precio_unitario'] ?? $payload['precio'] ?? 0);
            }
            if ($precioCostoItem <= 0 && $cantidadItem > 0) {
                $subtotalItem = (float)($payload['subtotal'] ?? 0);
                if ($subtotalItem > 0) {
                    $precioCostoItem = $subtotalItem / $cantidadItem;
                }
            }

            $esManualItem = !empty($payload['es_manual']) || (strtolower(trim((string)($payload['origen_peso'] ?? ''))) === 'manual') ? 1 : 0;
            $origenPesoItem = $esManualItem === 1 ? 'manual' : 'balanza';

            $res = agregarItemALote(
                (int)($payload['idLote'] ?? 0),
                (int)($payload['idProducto'] ?? 0),
                trim($payload['nombreProducto'] ?? ''),
                trim($payload['codigoProducto'] ?? ''),
                $cantidadItem,
                $precioCostoItem > 0 ? $precioCostoItem : null,
                (float)($payload['unidades'] ?? 0),
                (float)($payload['peso_kg'] ?? $payload['pesoKg'] ?? 0),
                (float)($payload['peso_por_unidad'] ?? $payload['pesoPorUnidad'] ?? 0),
                $esManualItem,
                $origenPesoItem
            );
            $response['success'] = $res['exito'];
            $response['data'] = $res;
            if (!$response['success']) {
                $response['error'] = $res['mensaje'] ?? 'No se pudo agregar el ítem al lote';
                http_response_code(400);
            }
            break;

        case 'ingreso_lote_quitar_item':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $res = quitarItemDeLote((int)($payload['idItem'] ?? 0), (int)($payload['idLote'] ?? 0));
            $response['success'] = $res['exito'];
            $response['data'] = $res;
            break;

        case 'ingreso_lote_cerrar':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $itemsBackup = (isset($payload['items']) && is_array($payload['items'])) ? $payload['items'] : [];
            $res = cerrarLoteIngreso((int)($payload['idLote'] ?? 0), $itemsBackup);
            $response['success'] = $res['exito'];
            $response['data'] = $res;
            if (!$response['success']) {
                $response['error'] = $res['mensaje'] ?? 'No se pudo cerrar el lote';
                http_response_code(400);
            }
            break;

        case 'ingreso_lote_reabrir':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $idLoteReabrir = (int)($payload['idLote'] ?? 0);
            if ($idLoteReabrir <= 0) {
                $response['success'] = false;
                $response['error'] = 'idLote requerido';
                http_response_code(400);
                break;
            }
            $res = reabrirLoteIngreso($idLoteReabrir);
            $response['success'] = $res['exito'];
            $response['data'] = $res;
            if (!$response['success']) {
                $response['error'] = $res['mensaje'] ?? 'No se pudo reabrir el lote';
                http_response_code(409);
            }
            break;

        case 'ingreso_lotes_pendientes':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            asegurarColumnasReservaTablaMysqli($conn, 'stock_ingreso_lotes');
            limpiarReservasExpiradasTablaMysqli($conn, 'stock_ingreso_lotes', "estado IN ('cerrado', 'abierto')");
            $lista = getLotesPendientesIngreso();
            $idsLotes = [];
            foreach (($lista ?: []) as $loteTmp) {
                $idTmp = (int)($loteTmp['idLote'] ?? $loteTmp['id_lote'] ?? 0);
                if ($idTmp > 0) {
                    $idsLotes[] = $idTmp;
                }
            }
            $reservas = [];
            if (!empty($idsLotes)) {
                $idsSql = implode(',', array_map('intval', array_values(array_unique($idsLotes))));
                $resReservas = $conn->query("SELECT idLote, reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at FROM stock_ingreso_lotes WHERE idLote IN ($idsSql)");
                while ($resReservas && ($rowReserva = $resReservas->fetch_assoc())) {
                    $reservas[(int)$rowReserva['idLote']] = $rowReserva;
                }
            }
            $listaFinal = [];
            foreach (($lista ?: []) as $loteItem) {
                $idTmp = (int)($loteItem['idLote'] ?? $loteItem['id_lote'] ?? 0);
                $reservaItem = $reservas[$idTmp] ?? [];
                $loteItem['reservado_por_cajero_id'] = (int)($reservaItem['reservado_por_cajero_id'] ?? 0);
                $loteItem['reservado_por_cajero_nombre'] = (string)($reservaItem['reservado_por_cajero_nombre'] ?? '');
                $loteItem['reservado_at'] = (string)($reservaItem['reservado_at'] ?? '');
                $loteItem['reserva_activa'] = $loteItem['reservado_por_cajero_id'] > 0 && $loteItem['reservado_at'] !== '';
                $listaFinal[] = $loteItem;
            }
            $response['success'] = true;
            $response['data'] = ['lotes' => $listaFinal];
            break;

        case 'ingreso_lotes_historial':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $limitHist = (int)($_GET['limit'] ?? $_POST['limit'] ?? 50);
            $estadoHist = (string)($_GET['estado'] ?? $_POST['estado'] ?? 'todos');
            if ($limitHist <= 0) {
                $payloadHist = json_decode(file_get_contents('php://input'), true);
                if (is_array($payloadHist)) {
                    $limitHist = (int)($payloadHist['limit'] ?? 50);
                    if (!empty($payloadHist['estado'])) {
                        $estadoHist = (string)$payloadHist['estado'];
                    }
                }
            }
            $listaHist = getLotesHistorialIngreso($limitHist > 0 ? $limitHist : 50, $estadoHist);
            $listaHist = is_array($listaHist) ? $listaHist : [];
            $listaHist = enriquecerLotesConPagoProveedor($conn, $listaHist);
            $response['success'] = true;
            $response['data'] = ['lotes' => $listaHist];
            break;

        case 'ingreso_lotes_procesados':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $limitProc = (int)($_GET['limit'] ?? $_POST['limit'] ?? 40);
            if ($limitProc <= 0) {
                $payloadProc = json_decode(file_get_contents('php://input'), true);
                if (is_array($payloadProc)) {
                    $limitProc = (int)($payloadProc['limit'] ?? 40);
                }
            }
            if ($limitProc <= 0) {
                $limitProc = 40;
            }
            $listaProc = getLotesHistorialIngreso($limitProc, 'procesado');
            $listaProc = is_array($listaProc) ? $listaProc : [];
            $listaProc = enriquecerLotesConPagoProveedor($conn, $listaProc);
            $response['success'] = true;
            $response['data'] = ['lotes' => $listaProc];
            break;

        case 'reserve_ingreso_lote':
            $payload = json_decode(file_get_contents('php://input'), true);
            $idLote = (int)($payload['idLote'] ?? 0);
            $idCajero = (int)($payload['id_cajero'] ?? $payload['idUsuario'] ?? 0);
            $nombreCajero = trim((string)($payload['nombre_cajero'] ?? ''));
            if ($idLote <= 0 || $idCajero <= 0) {
                $response['error'] = 'idLote e id_cajero son requeridos';
                http_response_code(400);
                break;
            }
            $reserva = reservarRegistroTablaMysqli($conn, 'stock_ingreso_lotes', 'idLote', $idLote, true, $idCajero, $nombreCajero !== '' ? $nombreCajero : 'Cajero', "estado IN ('cerrado', 'abierto')", 'El lote');
            $response['success'] = !empty($reserva['ok']);
            $response['data'] = $reserva['estado'] ?? null;
            if (!$response['success']) {
                $response['error'] = $reserva['mensaje'] ?? 'No se pudo reservar el lote';
                http_response_code(409);
            }
            break;

        case 'release_ingreso_lote':
            $payload = json_decode(file_get_contents('php://input'), true);
            $idLote = (int)($payload['idLote'] ?? 0);
            $idCajero = (int)($payload['id_cajero'] ?? $payload['idUsuario'] ?? 0);
            if ($idLote <= 0 || $idCajero <= 0) {
                $response['error'] = 'idLote e id_cajero son requeridos';
                http_response_code(400);
                break;
            }
            $lib = liberarRegistroTablaMysqli($conn, 'stock_ingreso_lotes', 'idLote', $idLote, true, $idCajero, "estado IN ('cerrado', 'abierto', 'procesado')");
            $response['success'] = true;
            $response['data'] = $lib['estado'] ?? null;
            break;

        case 'ingreso_lote_detalle':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $idLoteD = (int)($_GET['idLote'] ?? $_POST['idLote'] ?? 0);
            $idProveedorDetalle = (int)($_GET['idProveedor'] ?? $_POST['idProveedor'] ?? 0);
            $idClienteDetalle = (int)($_GET['idCliente'] ?? $_POST['idCliente'] ?? 0);
            if (!$idLoteD) {
                $p2 = json_decode(file_get_contents('php://input'), true);
                $idLoteD = (int)($p2['idLote'] ?? 0);
                $idProveedorDetalle = (int)($p2['idProveedor'] ?? $idProveedorDetalle);
                $idClienteDetalle = (int)($p2['idCliente'] ?? $idClienteDetalle);
            }
            $res = getLoteConItems($idLoteD, $idProveedorDetalle, $idClienteDetalle);
            $response['success'] = $res !== null;
            if ($res === null) {
                $response['data'] = ['lote' => null, 'items' => [], 'totales' => ['cantidadTotal' => 0, 'totalCosto' => 0, 'cantidadItems' => 0]];
            } else {
                $idProvCta = (int)($idProveedorDetalle ?: ($res['lote']['idProveedor'] ?? 0));
                if ($idProvCta > 0) {
                    $res['cta_cte_proveedor'] = obtenerSaldosCtaCteLoteProveedorMysqli($conn, $idLoteD, $idProvCta);
                }
                $idCliCta = (int)($idClienteDetalle ?: ($res['lote']['idCliente'] ?? 0));
                if ($idCliCta > 0) {
                    $resCli = $conn->query("SELECT idCliente, nombre, direccion, telefono, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idCliCta LIMIT 1");
                    if ($resCli && ($rowCli = $resCli->fetch_assoc())) {
                        $res['cta_cte_cliente'] = [
                            'idCliente' => (int)$rowCli['idCliente'],
                            'nombre' => (string)$rowCli['nombre'],
                            'saldoCtaCte' => round((float)$rowCli['saldoCtaCte'], 2),
                            'ctaCte' => (int)$rowCli['ctaCte'],
                        ];
                    }
                }
                $response['data'] = $res;
            }
            break;

        case 'ingreso_lote_guardar_correcciones':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payloadCorr = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadCorr)) $payloadCorr = [];
            $idLoteCorr = (int)($payloadCorr['idLote'] ?? 0);
            if ($idLoteCorr <= 0) {
                $response['success'] = false;
                $response['error'] = 'idLote requerido';
                http_response_code(400);
                break;
            }
            $tipoEntCorr = !empty($payloadCorr['tipo_entidad']) ? strtolower(trim((string)$payloadCorr['tipo_entidad'])) : null;
            $idProvCorr = isset($payloadCorr['idProveedor']) ? (int)$payloadCorr['idProveedor'] : null;
            $idCliCorr = isset($payloadCorr['idCliente']) ? (int)$payloadCorr['idCliente'] : null;
            if ($tipoEntCorr === 'cliente' || ($idCliCorr !== null && $idCliCorr > 0)) {
                $tipoEntCorr = 'cliente';
                $idProvCorr = null;
            } elseif ($tipoEntCorr === 'proveedor' || ($idProvCorr !== null && $idProvCorr > 0)) {
                $tipoEntCorr = 'proveedor';
                $idCliCorr = null;
            }
            $resCorr = guardarCorreccionesLoteIngreso(
                $idLoteCorr,
                $payloadCorr['correcciones'] ?? ($payloadCorr['items_correccion'] ?? []),
                $idProvCorr,
                $idCliCorr,
                $tipoEntCorr
            );
            $response['success'] = !empty($resCorr['exito']);
            $response['data'] = $resCorr;
            if (!$response['success']) {
                $response['error'] = $resCorr['mensaje'] ?? 'No se pudieron guardar las correcciones';
                http_response_code(409);
            }
            break;

        case 'ingreso_lote_editar_admin':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payloadEdit = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadEdit)) $payloadEdit = [];
            $idLoteEdit = (int)($payloadEdit['idLote'] ?? 0);
            if ($idLoteEdit <= 0) {
                $response['success'] = false;
                $response['error'] = 'idLote requerido';
                http_response_code(400);
                break;
            }
            $idUsuarioAdmin = (int)($payloadEdit['idUsuario'] ?? ($_SESSION['login']['idUsuario'] ?? 1));
            $datosLote = [
                'tipo_entidad' => !empty($payloadEdit['tipo_entidad']) ? (string)$payloadEdit['tipo_entidad'] : null,
                'idProveedor' => isset($payloadEdit['idProveedor']) ? (int)$payloadEdit['idProveedor'] : null,
                'idCliente' => isset($payloadEdit['idCliente']) ? (int)$payloadEdit['idCliente'] : null,
                'idUbicacion' => isset($payloadEdit['idUbicacion']) ? (int)$payloadEdit['idUbicacion'] : null,
                'observacion' => isset($payloadEdit['observacion']) ? (string)$payloadEdit['observacion'] : null,
                'fechaProcesado' => !empty($payloadEdit['fechaProcesado']) ? (string)$payloadEdit['fechaProcesado'] : null,
            ];
            $itemsEdit = is_array($payloadEdit['items'] ?? null) ? $payloadEdit['items'] : [];
            $resEdit = editarLoteIngresoAdmin($idLoteEdit, $datosLote, $itemsEdit, $idUsuarioAdmin);
            $response['success'] = !empty($resEdit['exito']);
            $response['data'] = $resEdit;
            if (!$response['success']) {
                $response['error'] = $resEdit['mensaje'] ?? 'No se pudo editar el lote';
                http_response_code(409);
            }
            break;

        case 'ingreso_lote_procesar':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            asegurarColumnasReservaTablaMysqli($conn, 'stock_ingreso_lotes');
            limpiarReservasExpiradasTablaMysqli($conn, 'stock_ingreso_lotes', "estado IN ('cerrado', 'abierto')");
            $idLoteProcesar = (int)($payload['idLote'] ?? 0);
            $idUsuarioProcesa = (int)($payload['idUsuario'] ?? 1);
            $nombreCajeroProcesa = trim((string)($payload['nombre_cajero'] ?? ''));
            $reservaLote = reservarRegistroTablaMysqli($conn, 'stock_ingreso_lotes', 'idLote', $idLoteProcesar, true, $idUsuarioProcesa, $nombreCajeroProcesa !== '' ? $nombreCajeroProcesa : 'Cajero', "estado IN ('cerrado', 'abierto')", 'El lote');
            if (empty($reservaLote['ok'])) {
                $response['success'] = false;
                $response['error'] = $reservaLote['mensaje'] ?? 'No se pudo reservar el lote';
                http_response_code(409);
                break;
            }
            try {
                $tipoEntidad = strtolower(trim((string)($payload['tipo_entidad'] ?? 'proveedor')));
                $idProveedorLote = (int)($payload['idProveedor'] ?? 0);
                $idClienteLote = (int)($payload['idCliente'] ?? 0);
                if ($tipoEntidad === 'cliente' || $idClienteLote > 0) {
                    $tipoEntidad = 'cliente';
                    $idProveedorLote = 0;
                } else {
                    $tipoEntidad = 'proveedor';
                    $idClienteLote = 0;
                }
                $metodoPagoProveedor = strtolower(trim((string)($payload['metodo_pago_proveedor'] ?? '')));
                $res = procesarLoteIngreso(
                    $idLoteProcesar,
                    $idProveedorLote,
                    (int)($payload['idUbicacion'] ?? 0),
                    $idUsuarioProcesa,
                    trim($payload['observacion'] ?? ''),
                    $payload['correcciones'] ?? ($payload['items_correccion'] ?? []),
                    $idClienteLote,
                    $tipoEntidad
                );
                $response['success'] = !empty($res['exito']);
                $response['data'] = $res;
                if (!$response['success']) {
                    $response['error'] = $res['mensaje'] ?? 'No se pudo procesar el lote';
                } else {
                    liberarRegistroTablaMysqli($conn, 'stock_ingreso_lotes', 'idLote', $idLoteProcesar, true, $idUsuarioProcesa, "estado IN ('cerrado', 'abierto', 'procesado')");

                    // Registrar en cuenta corriente del proveedor si corresponde (solo cuando tipo_entidad es proveedor)
                    if ($tipoEntidad === 'proveedor' && $idProveedorLote > 0 && in_array($metodoPagoProveedor, ['ctacte', 'efectivo'], true)) {
                        asegurarCtaCteProveedoresMysqli($conn);
                        $totalCosto = round((float)($res['totalCosto'] ?? 0), 2);
                        if ($totalCosto > 0) {
                            $concepto = trim((string)($payload['observacion'] ?? ''));
                            if ($concepto === '') {
                                $concepto = 'Lote #' . $idLoteProcesar;
                            }
                            $conceptoSafe = $conn->real_escape_string($concepto);
                            $totalCostoSql = number_format($totalCosto, 2, '.', '');

                            if ($metodoPagoProveedor === 'ctacte') {
                                // Recibimos mercadería → le debemos → debe
                                $conn->query("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_lote, id_usuario)
                                    VALUES ($idProveedorLote, $totalCostoSql, 0, '$conceptoSafe', $idLoteProcesar, $idUsuarioProcesa)");
                                $conn->query("UPDATE proveedores SET ctaCte = 1, saldoCtaCte = ROUND(saldoCtaCte - $totalCostoSql, 2) WHERE idProveedor = $idProveedorLote");
                            } elseif ($metodoPagoProveedor === 'efectivo') {
                                // Pagamos en efectivo → registramos el debe (merch recibida) y el haber (pagado) en el mismo movimiento
                                $conn->query("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_lote, id_usuario)
                                    VALUES ($idProveedorLote, $totalCostoSql, $totalCostoSql, '$conceptoSafe (Efectivo)', $idLoteProcesar, $idUsuarioProcesa)");
                                // saldo queda neutro (ya pagado), no modifica saldoCtaCte
                            }
                        }
                        $response['data']['metodo_pago_proveedor'] = $metodoPagoProveedor;
                        $response['data']['total_costo_proveedor'] = $totalCosto;
                    }
                }
            } catch (Throwable $e) {
                http_response_code(500);
                $response['success'] = false;
                $response['error'] = 'Error interno al procesar el lote: ' . $e->getMessage();
            }
            break;

        // ============== CUENTA CORRIENTE PROVEEDORES ==============
        case 'ingreso_lote_eliminar':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $idLoteElim = (int)($payload['idLote'] ?? 0);
            $idAdminElim = (int)($payload['idUsuario'] ?? 0);
            if ($idLoteElim <= 0) {
                $response['success'] = false;
                $response['error'] = 'Parámetros inválidos';
                http_response_code(400);
                break;
            }

            // Verificar rol: EXCLUSIVO ADMINISTRADOR (rol != 5)
            if ($idAdminElim > 0) {
                $resRolAdm = $conn->query("SELECT rol FROM usuario WHERE idUsuario = $idAdminElim LIMIT 1");
                $rowRolAdm = $resRolAdm ? $resRolAdm->fetch_assoc() : null;
                $esAdmin = $rowRolAdm && (int)($rowRolAdm['rol'] ?? 5) !== 5;
            } else {
                $esAdmin = false;
            }

            if (!$esAdmin) {
                $response['success'] = false;
                $response['error'] = 'Solo un administrador puede eliminar o descartar lotes';
                http_response_code(403);
                break;
            }
            // Verificar que el lote no esté procesado
            $resEstadoLote = $conn->query("SELECT estado FROM stock_ingreso_lotes WHERE idLote = $idLoteElim LIMIT 1");
            $rowEstadoLote = $resEstadoLote ? $resEstadoLote->fetch_assoc() : null;
            if (!$rowEstadoLote) {
                $response['success'] = false;
                $response['error'] = 'Lote no encontrado';
                http_response_code(404);
                break;
            }
            if (strtolower(trim($rowEstadoLote['estado'] ?? '')) === 'procesado') {
                $response['success'] = false;
                $response['error'] = 'No se puede eliminar un lote ya procesado';
                http_response_code(409);
                break;
            }
            // Eliminar ítems y lote
            $conn->query("DELETE FROM stock_ingreso_lotes_items WHERE idLote = $idLoteElim");
            $conn->query("DELETE FROM stock_ingreso_lotes WHERE idLote = $idLoteElim AND estado != 'procesado'");
            $eliminados = (int)$conn->affected_rows;
            $response['success'] = $eliminados > 0;
            if ($response['success']) {
                $response['data'] = ['mensaje' => "Lote #$idLoteElim eliminado"];
            } else {
                $response['error'] = 'No se pudo eliminar el lote (puede que ya no exista o esté procesado)';
            }
            break;

        case 'ingreso_lotes_limpiar_vacios':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $idAdminLimpiar = (int)($payload['idUsuario'] ?? 0);
            if ($idAdminLimpiar > 0) {
                $resRolAdm = $conn->query("SELECT rol FROM usuario WHERE idUsuario = $idAdminLimpiar LIMIT 1");
                $rowRolAdm = $resRolAdm ? $resRolAdm->fetch_assoc() : null;
                $esAdmin = $rowRolAdm && (int)($rowRolAdm['rol'] ?? 5) !== 5;
            } else {
                $esAdmin = false;
            }
            if (!$esAdmin) {
                $response['success'] = false;
                $response['error'] = 'Solo un administrador puede descartar lotes vacíos';
                http_response_code(403);
                break;
            }

            $conn->query("DELETE l FROM stock_ingreso_lotes l
                LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote AND i.anulado = 0
                WHERE l.estado = 'abierto' AND i.idItem IS NULL");
            $delCount = (int)$conn->affected_rows;
            $response['success'] = true;
            $response['data'] = ['mensaje' => "Se descartaron $delCount lote(s) vacíos sin pesadas."];
            break;

        case 'ingreso_lote_reenviar_cajero':
            require_once __DIR__ . '/sistema/clases/stockUbicaciones.php';
            asegurarEstructuraStockUbicaciones();
            asegurarCtaCteProveedoresMysqli($conn);
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $idLoteReenviar = (int)($payload['idLote'] ?? 0);
            $idAdminReenviar = (int)($payload['idUsuario'] ?? 0);
            if ($idLoteReenviar <= 0 || $idAdminReenviar <= 0) {
                $response['success'] = false;
                $response['error'] = 'Parámetros inválidos';
                http_response_code(400);
                break;
            }

            $resRolReenvio = $conn->query("SELECT rol, COALESCE(nombre, '') AS nombre FROM usuario WHERE idUsuario = $idAdminReenviar LIMIT 1");
            $rowRolReenvio = $resRolReenvio ? $resRolReenvio->fetch_assoc() : null;
            if (!$rowRolReenvio || (int)($rowRolReenvio['rol'] ?? 5) === 5) {
                $response['success'] = false;
                $response['error'] = 'Solo un administrador puede reenviar ingresos al cajero';
                http_response_code(403);
                break;
            }

            try {
                $conn->begin_transaction();
                asegurarColumnasReservaTablaMysqli($conn, 'stock_ingreso_lotes');

                $resLoteReenvio = $conn->query("SELECT idLote, estado, tipo_entidad, idProveedor, idCliente, idUbicacion, COALESCE(observacion, '') AS observacion, fechaProcesado
                    FROM stock_ingreso_lotes
                    WHERE idLote = $idLoteReenviar
                    LIMIT 1 FOR UPDATE");
                $loteReenvio = $resLoteReenvio ? $resLoteReenvio->fetch_assoc() : null;
                if (!$loteReenvio) {
                    throw new Exception('Lote no encontrado');
                }

                if (strtolower(trim((string)($loteReenvio['estado'] ?? ''))) !== 'procesado') {
                    throw new Exception('Solo se pueden reenviar lotes procesados');
                }

                $idProveedorLote = (int)($loteReenvio['idProveedor'] ?? 0);
                $idClienteLote = (int)($loteReenvio['idCliente'] ?? 0);
                $tipoEntidadLote = (string)($loteReenvio['tipo_entidad'] ?? ($idClienteLote > 0 ? 'cliente' : 'proveedor'));
                $idUbicacionLote = (int)($loteReenvio['idUbicacion'] ?? 0);
                $observacionLote = trim((string)($loteReenvio['observacion'] ?? ''));
                $detalleProceso = $observacionLote !== '' ? $observacionLote : ('Lote #' . $idLoteReenviar);
                $detalleProcesoSql = $conn->real_escape_string($detalleProceso);
                $fechaProcesadoSql = $conn->real_escape_string((string)($loteReenvio['fechaProcesado'] ?? ''));

                $movimientosCta = [];
                $resMovCta = $conn->query("SELECT idProveedor, COALESCE(SUM(debe),0) AS debe_total, COALESCE(SUM(haber),0) AS haber_total
                    FROM ctacte_proveedores
                    WHERE id_lote = $idLoteReenviar
                    GROUP BY idProveedor");
                while ($resMovCta && ($rowMovCta = $resMovCta->fetch_assoc())) {
                    $movimientosCta[] = $rowMovCta;
                }

                // Revertir Cta Cte del cliente si fue devolución de sucursal / cliente
                $refDevCli = 'LOTE-' . $idLoteReenviar;
                $refDevCliSql = $conn->real_escape_string($refDevCli);
                $resMovCli = $conn->query("SELECT idCliente, COALESCE(SUM(haber),0) AS haber_total
                    FROM ctacte
                    WHERE origen = 'devolucion_sucursal' AND (referencia = '$refDevCliSql' OR concepto LIKE '%Lote #$idLoteReenviar%')
                    GROUP BY idCliente");
                while ($resMovCli && ($rowMovCli = $resMovCli->fetch_assoc())) {
                    $idCliMov = (int)($rowMovCli['idCliente'] ?? 0);
                    $montoRevertir = round((float)($rowMovCli['haber_total'] ?? 0), 2);
                    if ($idCliMov > 0 && $montoRevertir > 0) {
                        $montoSql = number_format($montoRevertir, 2, '.', '');
                        $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte, 0) + $montoSql, 2) WHERE idCliente = $idCliMov LIMIT 1");
                    }
                }
                $conn->query("DELETE FROM ctacte WHERE origen = 'devolucion_sucursal' AND (referencia = '$refDevCliSql' OR concepto LIKE '%Lote #$idLoteReenviar%')");

                $idsIngresoEliminar = [];
                if ($idUbicacionLote > 0 && $fechaProcesadoSql !== '') {
                    $resIngresos = $conn->query("SELECT idIngresoStock
                        FROM stock_ingresos_mercaderia
                        WHERE idUbicacion = $idUbicacionLote
                          AND detalle = '$detalleProcesoSql'
                          AND fechaAlta BETWEEN DATE_SUB('$fechaProcesadoSql', INTERVAL 10 MINUTE) AND DATE_ADD('$fechaProcesadoSql', INTERVAL 10 MINUTE)");
                    while ($resIngresos && ($rowIngreso = $resIngresos->fetch_assoc())) {
                        $idsIngresoEliminar[] = (int)($rowIngreso['idIngresoStock'] ?? 0);
                    }
                }

                if (!empty($idsIngresoEliminar)) {
                    $idsIngresoSql = implode(',', array_map('intval', $idsIngresoEliminar));
                    $conn->query("DELETE FROM stock_ingresos_mercaderia WHERE idIngresoStock IN ($idsIngresoSql)");
                }

                foreach ($movimientosCta as $movCta) {
                    $idProveedorMov = (int)($movCta['idProveedor'] ?? 0);
                    if ($idProveedorMov <= 0) {
                        continue;
                    }
                    $ajusteSaldo = round((float)($movCta['debe_total'] ?? 0) - (float)($movCta['haber_total'] ?? 0), 2);
                    if (abs($ajusteSaldo) > 0.0001) {
                        $ajusteSaldoSql = number_format($ajusteSaldo, 2, '.', '');
                        $conn->query("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte, 0) + $ajusteSaldoSql, 2) WHERE idProveedor = $idProveedorMov LIMIT 1");
                    }
                }
                $conn->query("DELETE FROM ctacte_proveedores WHERE id_lote = $idLoteReenviar");

                $conn->query("UPDATE stock_ingreso_lotes
                    SET estado = 'cerrado',
                        idProveedor = NULL,
                        idCliente = NULL,
                        tipo_entidad = 'proveedor',
                        idUbicacion = NULL,
                        observacion = NULL,
                        fechaProcesado = NULL,
                        reservado_por_cajero_id = NULL,
                        reservado_por_cajero_nombre = NULL,
                        reservado_at = NULL
                    WHERE idLote = $idLoteReenviar LIMIT 1");

                $conn->commit();
                $response['success'] = true;
                $response['data'] = [
                    'mensaje' => 'Lote reenviado a revisión del cajero',
                    'idLote' => $idLoteReenviar,
                    'ingresos_stock_eliminados' => count($idsIngresoEliminar),
                    'movimientos_ctacte_revertidos' => count($movimientosCta),
                ];
            } catch (Throwable $e) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                }
                $response['success'] = false;
                $response['error'] = 'No se pudo reenviar el ingreso al cajero: ' . $e->getMessage();
                http_response_code(500);
            }
            break;

        // ============== CUENTA CORRIENTE CLIENTES Y PROVEEDORES ==============
        case 'ctacte_cliente_info':
            $idCliCtaCte = (int)($_GET['idCliente'] ?? $_POST['idCliente'] ?? 0);
            if (!$idCliCtaCte) {
                $p2 = json_decode(file_get_contents('php://input'), true);
                $idCliCtaCte = (int)($p2['idCliente'] ?? 0);
            }
            if ($idCliCtaCte <= 0) {
                $response['error'] = 'idCliente requerido';
                http_response_code(400);
                break;
            }
            asegurarColumnaTipoCtaCteClientesMysqli($conn);
            $resCliCta = $conn->query("SELECT idCliente, nombre, direccion, telefono, ctaCte, COALESCE(tipoCtaCte, 'normal') AS tipoCtaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoDeudor,0) AS limiteSaldoDeudor FROM clientes WHERE idCliente = $idCliCtaCte LIMIT 1");
            if (!$resCliCta || $resCliCta->num_rows === 0) {
                $response['error'] = 'Cliente no encontrado';
                http_response_code(404);
                break;
            }
            $rowCli = $resCliCta->fetch_assoc();
            $saldoCli = round((float)($rowCli['saldoCtaCte'] ?? 0), 2);
            $limiteCli = max(0, round((float)($rowCli['limiteSaldoDeudor'] ?? 0), 2));
            $tipoCtaCli = ($rowCli['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal';
            $labelCtaCli = ($tipoCtaCli === 'reparto' ? 'Cuenta corriente de reparto' : 'Cuenta corriente normal');
            $estadoTextoCli = ((int)($rowCli['ctaCte'] ?? 0) === 1 ? $labelCtaCli : 'Sin cuenta corriente');
            $response['success'] = true;
            $response['data'] = [
                'idCliente'          => (int)$rowCli['idCliente'],
                'nombre'             => (string)($rowCli['nombre'] ?? ''),
                'direccion'          => (string)($rowCli['direccion'] ?? ''),
                'telefono'           => (string)($rowCli['telefono'] ?? ''),
                'ctaCte'             => (int)($rowCli['ctaCte'] ?? 0),
                'tipoCtaCte'         => $tipoCtaCli,
                'saldo'              => $saldoCli,
                'saldoCtaCte'        => $saldoCli,
                'limite'             => $limiteCli,
                'estado'             => $estadoTextoCli,
                'saldo_formateado'   => '$' . number_format($saldoCli, 2, ',', '.'),
            ];
            break;

        case 'ctacte_proveedor_info':
            asegurarCtaCteProveedoresMysqli($conn);
            $idProvCtaCte = (int)($_GET['idProveedor'] ?? $_POST['idProveedor'] ?? 0);
            if (!$idProvCtaCte) {
                $p2 = json_decode(file_get_contents('php://input'), true);
                $idProvCtaCte = (int)($p2['idProveedor'] ?? 0);
            }
            if ($idProvCtaCte <= 0) {
                $response['error'] = 'idProveedor requerido';
                http_response_code(400);
                break;
            }
            $resProvCta = $conn->query("SELECT idProveedor, nombre, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoAcreedor,0) AS limiteSaldoAcreedor FROM proveedores WHERE idProveedor = $idProvCtaCte LIMIT 1");
            if (!$resProvCta || $resProvCta->num_rows === 0) {
                $response['error'] = 'Proveedor no encontrado';
                http_response_code(404);
                break;
            }
            $rowProv = $resProvCta->fetch_assoc();
            $saldoProv = round((float)($rowProv['saldoCtaCte'] ?? 0), 2);
            $limiteProv = max(0, round((float)($rowProv['limiteSaldoAcreedor'] ?? 0), 2));
            $estadoTextoProv = ((int)($rowProv['ctaCte'] ?? 0) === 1 ? 'Cuenta corriente activa' : 'Sin cuenta corriente');
            $response['success'] = true;
            $response['data'] = [
                'idProveedor'        => (int)$rowProv['idProveedor'],
                'nombre'             => (string)($rowProv['nombre'] ?? ''),
                'ctaCte'             => (int)($rowProv['ctaCte'] ?? 0),
                'saldo'              => $saldoProv,
                'limite'             => $limiteProv,
                'estado'             => $estadoTextoProv,
                'saldo_formateado'   => ($saldoProv < -0.009 ? '-' : '') . '$' . number_format(abs($saldoProv), 2, ',', '.'),
            ];
            break;

        case 'ctacte_proveedor_movimientos':
            asegurarCtaCteProveedoresMysqli($conn);
            $idProvMov = (int)($_GET['idProveedor'] ?? $_GET['id_proveedor'] ?? 0);
            $payloadProvMov = null;
            if ($idProvMov <= 0) {
                $payloadProvMov = json_decode(file_get_contents('php://input'), true);
                if (is_array($payloadProvMov)) {
                    $idProvMov = (int)($payloadProvMov['idProveedor'] ?? $payloadProvMov['id_proveedor'] ?? 0);
                }
            }
            if ($idProvMov <= 0) {
                $response['error'] = 'idProveedor requerido';
                http_response_code(400);
                break;
            }
            [$desdeProv, $hastaProv] = leerRangoFechasCtaCte(is_array($payloadProvMov) ? $payloadProvMov : null);
            $hayFechasProv = ($desdeProv !== '' || $hastaProv !== '');
            $limiteMov = $hayFechasProv
                ? max(1, min(2000, (int)($_GET['limit'] ?? 1000)))
                : max(1, min(500, (int)($_GET['limit'] ?? 200)));
            $resProvMovInfo = $conn->query("SELECT idProveedor, nombre, telefono, COALESCE(ctaCte,0) AS ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoAcreedor,0) AS limiteSaldoAcreedor FROM proveedores WHERE idProveedor = $idProvMov LIMIT 1");
            if (!$resProvMovInfo || $resProvMovInfo->num_rows === 0) {
                $response['error'] = 'Proveedor no encontrado';
                http_response_code(404);
                break;
            }
            $provMovInfo = $resProvMovInfo->fetch_assoc();
            $ctaProvActiva = (int)($provMovInfo['ctaCte'] ?? 0) === 1;
            $saldoProvActual = round((float)($provMovInfo['saldoCtaCte'] ?? 0), 2);
            $saldoAnteriorProv = 0.0;
            if ($desdeProv !== '') {
                $desdeProvEsc = $conn->real_escape_string($desdeProv);
                $resAntProv = $conn->query("SELECT COALESCE(SUM(COALESCE(haber,0) - COALESCE(debe,0)), 0) AS saldo_ant
                    FROM ctacte_proveedores
                    WHERE idProveedor = $idProvMov AND fecha < '{$desdeProvEsc} 00:00:00'");
                if ($resAntProv && ($rowAntProv = $resAntProv->fetch_assoc())) {
                    $saldoAnteriorProv = round((float)($rowAntProv['saldo_ant'] ?? 0), 2);
                }
            }
            $filtroFechaProv = sqlFiltroFechaRangoCtaCte($conn, 'fecha', $desdeProv, $hastaProv);
            $resMov = $conn->query("SELECT idMovimiento, debe, haber, concepto, id_lote, id_usuario, fecha FROM ctacte_proveedores WHERE idProveedor = $idProvMov $filtroFechaProv ORDER BY fecha ASC, idMovimiento ASC LIMIT $limiteMov");
            $movimientos = [];
            $totalDebe = 0.0;
            $totalHaber = 0.0;
            $saldoCorridoProv = $hayFechasProv ? $saldoAnteriorProv : 0.0;
            while ($resMov && ($rowMov = $resMov->fetch_assoc())) {
                $debeMovP = round((float)($rowMov['debe'] ?? 0), 2);
                $haberMovP = round((float)($rowMov['haber'] ?? 0), 2);
                $totalDebe  += $debeMovP;
                $totalHaber += $haberMovP;
                $saldoCorridoProv = round($saldoCorridoProv - $debeMovP + $haberMovP, 2);
                $conceptoMovP = trim((string)($rowMov['concepto'] ?? ''));
                $idLoteMovP = (int)($rowMov['id_lote'] ?? 0);
                $movimientos[] = [
                    'idMovimiento' => (int)($rowMov['idMovimiento'] ?? 0),
                    'debe' => $debeMovP,
                    'haber' => $haberMovP,
                    'concepto' => $conceptoMovP,
                    'id_lote' => $idLoteMovP,
                    'id_usuario' => (int)($rowMov['id_usuario'] ?? 0),
                    'fecha' => (string)($rowMov['fecha'] ?? ''),
                    'tipo' => etiquetaTipoMovimientoCtaCteProveedor($debeMovP, $haberMovP, $idLoteMovP, $conceptoMovP),
                    'saldo_parcial' => $saldoCorridoProv,
                ];
            }
            $saldoFinalPeriodoProv = round($saldoCorridoProv, 2);
            $movimientos = array_reverse($movimientos);
            $response['success'] = true;
            $response['data'] = [
                'proveedor' => [
                    'idProveedor' => (int)($provMovInfo['idProveedor'] ?? 0),
                    'nombre' => (string)($provMovInfo['nombre'] ?? ''),
                    'telefono' => (string)($provMovInfo['telefono'] ?? ''),
                    'ctaCte' => (int)($provMovInfo['ctaCte'] ?? 0),
                    'saldoCtaCte' => $saldoProvActual,
                    'limiteSaldoAcreedor' => round((float)($provMovInfo['limiteSaldoAcreedor'] ?? 0), 2),
                    'estadoTexto' => $ctaProvActiva ? 'Cuenta corriente activa' : 'Sin cuenta corriente',
                ],
                'movimientos' => $movimientos,
                'total_debe'  => round($totalDebe, 2),
                'total_haber' => round($totalHaber, 2),
                'saldo'       => $saldoProvActual,
                'saldo_actual' => $saldoProvActual,
                'saldo_movimientos' => round($totalHaber - $totalDebe, 2),
                'saldo_anterior' => round($saldoAnteriorProv, 2),
                'saldo_final_periodo' => $saldoFinalPeriodoProv,
                'desde' => $desdeProv !== '' ? $desdeProv : null,
                'hasta' => $hastaProv !== '' ? $hastaProv : null,
            ];
            break;

        case 'ctacte_cliente_movimientos':
            $idClienteMov = (int)($_GET['id_cliente'] ?? $_GET['idCliente'] ?? 0);
            if ($idClienteMov <= 0) {
                $response['error'] = 'id_cliente requerido';
                http_response_code(400);
                break;
            }
            [$desdeCli, $hastaCli] = leerRangoFechasCtaCte();
            $hayFechasCli = ($desdeCli !== '' || $hastaCli !== '');
            $limiteMovCli = $hayFechasCli
                ? max(1, min(2000, (int)($_GET['limit'] ?? 1000)))
                : max(1, min(500, (int)($_GET['limit'] ?? 200)));

            $estadoCliMov = obtenerEstadoCuentaClienteMysqli($conn, $idClienteMov);
            if (!$estadoCliMov) {
                $response['error'] = 'Cliente no encontrado';
                http_response_code(404);
                break;
            }

            asegurarColumnasDetalleCtaCteMysqli($conn);
            $tablaCta = $conn->query("SHOW TABLES LIKE 'ctacte'");
            $movimientosCli = [];
            $totalDebeCli = 0.0;
            $totalHaberCli = 0.0;
            $saldoAnteriorCli = 0.0;
            $saldoCorrido = 0.0;

            if ($tablaCta && $tablaCta->num_rows > 0) {
                $colsCtaCli = [];
                $resColsCta = $conn->query("SHOW COLUMNS FROM ctacte");
                while ($resColsCta && ($colCta = $resColsCta->fetch_assoc())) {
                    $colsCtaCli[] = (string)($colCta['Field'] ?? '');
                }
                $idCampoCta = in_array('idMovimiento', $colsCtaCli, true) ? 'idMovimiento' : 'id';
                $conceptoSel = in_array('concepto', $colsCtaCli, true) ? 'COALESCE(concepto, \'\') AS concepto' : "'' AS concepto";
                $origenSel = in_array('origen', $colsCtaCli, true) ? 'COALESCE(origen, \'\') AS origen' : "'' AS origen";
                $refSel = in_array('referencia', $colsCtaCli, true) ? 'COALESCE(referencia, \'\') AS referencia' : "'' AS referencia";

                if ($desdeCli !== '') {
                    $desdeCliEsc = $conn->real_escape_string($desdeCli);
                    $resAntCli = $conn->query("SELECT COALESCE(SUM(COALESCE(debe,0) - COALESCE(haber,0)), 0) AS saldo_ant
                        FROM ctacte
                        WHERE idCliente = $idClienteMov AND fecha < '{$desdeCliEsc} 00:00:00'");
                    if ($resAntCli && ($rowAntCli = $resAntCli->fetch_assoc())) {
                        $saldoAnteriorCli = round((float)($rowAntCli['saldo_ant'] ?? 0), 2);
                    }
                }
                $saldoCorrido = $hayFechasCli ? $saldoAnteriorCli : 0.0;
                $filtroFechaCli = sqlFiltroFechaRangoCtaCte($conn, 'fecha', $desdeCli, $hastaCli);

                $resMovCli = $conn->query("SELECT $idCampoCta AS idMovimiento, fecha, COALESCE(debe,0) AS debe, COALESCE(haber,0) AS haber, $conceptoSel, $origenSel, $refSel
                    FROM ctacte
                    WHERE idCliente = $idClienteMov
                    $filtroFechaCli
                    ORDER BY fecha ASC, $idCampoCta ASC
                    LIMIT $limiteMovCli");

                while ($resMovCli && ($rowMovCli = $resMovCli->fetch_assoc())) {
                    $debeMov = round((float)($rowMovCli['debe'] ?? 0), 2);
                    $haberMov = round((float)($rowMovCli['haber'] ?? 0), 2);
                    $totalDebeCli += $debeMov;
                    $totalHaberCli += $haberMov;
                    $saldoCorrido = round($saldoCorrido + $debeMov - $haberMov, 2);
                    $origenMov = (string)($rowMovCli['origen'] ?? '');
                    $conceptoMov = trim((string)($rowMovCli['concepto'] ?? ''));
                    if ($conceptoMov === '') {
                        $conceptoMov = $debeMov > 0.001 ? 'Cargo en cuenta corriente' : ($haberMov > 0.001 ? 'Pago / acreditación' : 'Ajuste');
                    }
                    $movimientosCli[] = [
                        'idMovimiento' => (int)($rowMovCli['idMovimiento'] ?? 0),
                        'fecha' => (string)($rowMovCli['fecha'] ?? ''),
                        'debe' => $debeMov,
                        'haber' => $haberMov,
                        'concepto' => $conceptoMov,
                        'origen' => $origenMov,
                        'referencia' => (string)($rowMovCli['referencia'] ?? ''),
                        'tipo' => etiquetaTipoMovimientoCtaCteServidor($debeMov, $haberMov, $origenMov),
                        'saldo_parcial' => $saldoCorrido,
                    ];
                }
            }

            $saldoFinalPeriodoCli = round($saldoCorrido, 2);
            $movimientosCli = array_reverse($movimientosCli);
            $response['success'] = true;
            $response['data'] = [
                'cliente' => $estadoCliMov,
                'movimientos' => $movimientosCli,
                'total_debe' => round($totalDebeCli, 2),
                'total_haber' => round($totalHaberCli, 2),
                'saldo_movimientos' => round($totalDebeCli - $totalHaberCli, 2),
                'saldo_actual' => round((float)($estadoCliMov['saldoCtaCte'] ?? 0), 2),
                'saldo_anterior' => round($saldoAnteriorCli, 2),
                'saldo_final_periodo' => $saldoFinalPeriodoCli,
                'desde' => $desdeCli !== '' ? $desdeCli : null,
                'hasta' => $hastaCli !== '' ? $hastaCli : null,
            ];
            break;

        case 'ctacte_proveedor_movimiento_manual':
            asegurarCtaCteProveedoresMysqli($conn);
            $payloadCta = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadCta)) $payloadCta = [];
            $idProvManual = (int)($payloadCta['idProveedor'] ?? 0);
            $tipoMov      = strtolower(trim((string)($payloadCta['tipo'] ?? ''))); // 'debe' o 'haber'
            $montoMov     = round((float)($payloadCta['monto'] ?? 0), 2);
            $conceptoMov  = trim((string)($payloadCta['concepto'] ?? ''));
            $idUsuMov     = (int)($payloadCta['idUsuario'] ?? 1);
            if ($idProvManual <= 0 || !in_array($tipoMov, ['debe', 'haber'], true) || $montoMov <= 0) {
                $response['error'] = 'idProveedor, tipo (debe|haber) y monto > 0 son requeridos';
                http_response_code(400);
                break;
            }
            $conceptoMovSafe = $conn->real_escape_string($conceptoMov !== '' ? $conceptoMov : 'Movimiento manual');
            $montoMovSql     = number_format($montoMov, 2, '.', '');
            $debeVal  = $tipoMov === 'debe'  ? $montoMovSql : '0.00';
            $haberVal = $tipoMov === 'haber' ? $montoMovSql : '0.00';
            $conn->query("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES ($idProvManual, $debeVal, $haberVal, '$conceptoMovSafe', $idUsuMov)");
            // Actualizar saldo: saldo = haber - debe acumulado; cuando debeÃ¢â€ â€˜ saldo baja (le debemos mÃƒÂ¡s)
            if ($tipoMov === 'debe') {
                $conn->query("UPDATE proveedores SET saldoCtaCte = ROUND(saldoCtaCte - $montoMovSql, 2) WHERE idProveedor = $idProvManual");
            } else {
                $conn->query("UPDATE proveedores SET saldoCtaCte = ROUND(saldoCtaCte + $montoMovSql, 2) WHERE idProveedor = $idProvManual");
            }
            $response['success'] = true;
            $response['data'] = ['idMovimiento' => (int)$conn->insert_id, 'tipo' => $tipoMov, 'monto' => $montoMov];
            break;

        case 'ctacte_proveedor_habilitar':
            asegurarCtaCteProveedoresMysqli($conn);
            $payloadHab = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadHab)) $payloadHab = [];
            $idProvHab = (int)($payloadHab['idProveedor'] ?? 0);
            $habFlag   = (int)(!empty($payloadHab['habilitar']));
            if ($idProvHab <= 0) {
                $response['error'] = 'idProveedor requerido';
                http_response_code(400);
                break;
            }
            $conn->query("UPDATE proveedores SET ctaCte = $habFlag WHERE idProveedor = $idProvHab");
            $response['success'] = true;
            $response['data'] = ['ctaCte' => $habFlag];
            break;

        // ============== REMOVER DEL CARRITO ==============
        case 'remover_carrito':
            $index = (int)($_GET['index'] ?? -1);
            $codigoAnuladorInput = normalizarCodigoVendedorSimple(trim($_GET['codigo_vendedor'] ?? ''));
            $codigoAnulador = $conn->real_escape_string($codigoAnuladorInput);
            
            if ($index < 0) {
                $response['error'] = 'ÃƒÂndice invÃƒÂ¡lido';
                http_response_code(400);
                break;
            }

            if ($codigoAnulador === '') {
                $response['error'] = 'Codigo de vendedor requerido';
                http_response_code(400);
                break;
            }

            $anuladorNombre = 'Sistema';
            if ($codigoAnulador !== '') {
                $whereAnulador = whereCodigoVendedorSql($conn, 'codigo', $codigoAnuladorInput);
                $anuladorResult = $conn->query("SELECT nombre FROM balmanz_vendedores WHERE $whereAnulador LIMIT 1");
                if ($anuladorResult->num_rows > 0) {
                    $anulador = $anuladorResult->fetch_assoc();
                    $anuladorNombre = $conn->real_escape_string($anulador['nombre']);
                }
            }
            
            // Obtener todas las filas del carrito
            $whereCodigoCarrito = whereCodigoVendedorSql($conn, 'codigo_vendedor', $codigoAnuladorInput);
            $result = $conn->query("SELECT id FROM balmanz_carrito_actual WHERE estado = 'activo' AND $whereCodigoCarrito ORDER BY added_at ASC LIMIT 1 OFFSET $index");
            if ($result->num_rows === 0) {
                $response['error'] = 'Item no encontrado';
                http_response_code(404);
                break;
            }
            
            $row = $result->fetch_assoc();
            $id = $row['id'];
            
            if ($conn->query("UPDATE balmanz_carrito_actual SET estado = 'anulado', anulado_at = NOW(), anulado_por_codigo = '$codigoAnulador', anulado_por_nombre = '$anuladorNombre' WHERE id = $id")) {
                registrarCambioCarritoMysqli($conn, 'anulado', $row, [
                    'id' => (int)$row['id'],
                    'id_vendedor' => (int)($row['id_vendedor'] ?? 0),
                    'codigo_vendedor' => (string)($row['codigo_vendedor'] ?? ''),
                    'vendedor_nombre' => (string)($row['vendedor_nombre'] ?? ''),
                    'codigo_producto' => (string)($row['codigo_producto'] ?? ''),
                    'nombre' => (string)($row['nombre'] ?? ''),
                    'precio' => (float)($row['precio'] ?? 0),
                    'cantidad' => (float)($row['cantidad'] ?? 0),
                    'subtotal' => (float)($row['subtotal'] ?? 0),
                    'pc_origen' => (string)($row['pc_origen'] ?? ''),
                    'estado' => 'anulado',
                    'anulado_at' => date('Y-m-d H:i:s'),
                    'anulado_por_codigo' => $codigoAnuladorInput,
                    'anulado_por_nombre' => $anuladorNombre,
                ], [
                    'carrito_id' => (int)$row['id'],
                    'codigo_vendedor' => $codigoAnuladorInput,
                    'vendedor_nombre' => $anuladorNombre,
                    'id_vendedor' => (int)($row['id_vendedor'] ?? 0),
                    'pc_origen' => (string)($row['pc_origen'] ?? ''),
                    'motivo' => 'Item anulado desde caja',
                ]);
                $response['success'] = true;
                $response['data'] = [
                    'message' => 'Item anulado',
                    'carrito' => obtenerCarritoCentral($conn, $codigoAnulador),
                ];
            } else {
                $response['error'] = 'Error al remover';
                http_response_code(500);
            }
            break;

        // ============== EDITAR ITEM DEL CARRITO ==============
        case 'editar_carrito':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $idItem = (int)($payload['id_item'] ?? $payload['id'] ?? 0);
            $codigoVendedorInput = normalizarCodigoVendedorSimple(trim((string)($payload['codigo_vendedor'] ?? '')));
            $cantidadNueva = round((float)($payload['cantidad_nueva'] ?? 0), 3);
            $precioNuevoInput = array_key_exists('precio_nuevo', $payload) ? round((float)$payload['precio_nuevo'], 2) : null;
            $modoVentaEditar = normalizarModoVentaServidor((string)($payload['modo_venta'] ?? 'minorista'));
            $idClienteEditar = (int)($payload['id_cliente'] ?? 0);
            $motivo = trim((string)($payload['motivo'] ?? 'EdiciÃƒÂ³n manual del cajero'));

            if ($idItem <= 0 || $codigoVendedorInput === '') {
                $response['error'] = 'Datos incompletos';
                http_response_code(400);
                break;
            }
            if ($cantidadNueva <= 0) {
                $response['error'] = 'La cantidad debe ser mayor a cero';
                http_response_code(400);
                break;
            }

            $whereCodigoCarrito = whereCodigoVendedorSql($conn, 'codigo_vendedor', $codigoVendedorInput);
            if ($whereCodigoCarrito === '') {
                $response['error'] = 'Codigo de vendedor invalido';
                http_response_code(400);
                break;
            }

            $result = $conn->query("SELECT * FROM balmanz_carrito_actual WHERE id = $idItem AND estado = 'activo' AND $whereCodigoCarrito LIMIT 1");
            if (!$result || $result->num_rows === 0) {
                $response['error'] = 'Item no encontrado';
                http_response_code(404);
                break;
            }

            $anterior = $result->fetch_assoc();
            $precioBase = $precioNuevoInput !== null && $precioNuevoInput > 0 ? $precioNuevoInput : (float)($anterior['precio'] ?? 0);

            $codigoProductoEditar = trim((string)($anterior['codigo_producto'] ?? ''));
            if ($codigoProductoEditar !== '') {
                $productoEditar = buscarProductoPorCodigoBalmanz($conn, $codigoProductoEditar);
                if ($productoEditar) {
                    $precioBase = obtenerPrecioProductoPorModoYCliente($conn, $productoEditar, $modoVentaEditar, $idClienteEditar, $cantidadNueva);
                }
            }

            if ($precioBase <= 0) {
                $precioBase = (float)($anterior['precio'] ?? 0);
            }
            $subtotalNuevo = round($precioBase * $cantidadNueva, 2);

            $cantidadSql = number_format($cantidadNueva, 3, '.', '');
            $precioSql = number_format($precioBase, 2, '.', '');
            $subtotalSql = number_format($subtotalNuevo, 2, '.', '');

            if ($conn->query("UPDATE balmanz_carrito_actual SET cantidad = $cantidadSql, precio = $precioSql, subtotal = $subtotalSql WHERE id = $idItem LIMIT 1")) {
                $nuevo = $anterior;
                $nuevo['cantidad'] = $cantidadNueva;
                $nuevo['precio'] = $precioBase;
                $nuevo['subtotal'] = $subtotalNuevo;
                registrarCambioCarritoMysqli($conn, 'editado', $anterior, $nuevo, [
                    'carrito_id' => $idItem,
                    'codigo_vendedor' => $codigoVendedorInput,
                    'vendedor_nombre' => (string)($anterior['vendedor_nombre'] ?? ''),
                    'id_vendedor' => (int)($anterior['id_vendedor'] ?? 0),
                    'pc_origen' => (string)($anterior['pc_origen'] ?? ''),
                    'motivo' => $motivo !== '' ? $motivo : 'EdiciÃƒÂ³n manual del cajero',
                ]);

                $response['success'] = true;
                $response['data'] = [
                    'message' => 'Item actualizado',
                    'item' => [
                        'id' => $idItem,
                        'cantidad' => $cantidadNueva,
                        'precio' => $precioBase,
                        'subtotal' => $subtotalNuevo,
                    ],
                    'carrito' => obtenerCarritoCentral($conn, $codigoVendedorInput),
                ];
            } else {
                $response['error'] = 'Error al actualizar item';
                http_response_code(500);
            }
            break;

        // ============== FINALIZAR VENTA ==============
        case 'finalizar_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigoVendedorInput = normalizarCodigoVendedorSimple(trim($payload['codigo_vendedor'] ?? ''));
            $codigoVendedor = $conn->real_escape_string($codigoVendedorInput);
            $idCliente = (int)($payload['id_cliente'] ?? 0);
            $nombreClienteVenta = trim((string)($payload['nombre_cliente'] ?? ''));
            $modoVentaCierre = normalizarModoVentaServidor($payload['modo_venta'] ?? 'minorista');

            asegurarColumnasClienteBalmanzMysqli($conn);

            $whereVendedorCierre = whereCodigoVendedorSql($conn, 'codigo', $codigoVendedorInput);
            $vendedorResult = $conn->query("SELECT id_vendedor, codigo, nombre FROM balmanz_vendedores WHERE activo = 1 AND $whereVendedorCierre LIMIT 1");
            if ($vendedorResult->num_rows === 0) {
                $response['error'] = 'Vendedor de cierre no encontrado';
                http_response_code(404);
                break;
            }

            $vendedorData = $vendedorResult->fetch_assoc();
            $vendedor = $vendedorData['nombre'];
            
            // Recotizar precios por tramos antes de cerrar la venta
            recotizarCarritoCentralPorVendedor($conn, $codigoVendedorInput, $modoVentaCierre, $idCliente);

            // Obtener items del carrito
            $codigoVendedorVenta = $conn->real_escape_string($vendedorData['codigo']);
            $whereCarritoCierre = whereCodigoVendedorSql($conn, 'codigo_vendedor', $vendedorData['codigo']);
            $result = $conn->query("SELECT * FROM balmanz_carrito_actual WHERE estado = 'activo' AND $whereCarritoCierre ORDER BY added_at ASC");
            $items = [];
            $cantidadTotal = 0;
            $total = 0;
            
            while ($row = $result->fetch_assoc()) {
                $items[] = $row;
                $cantidadTotal += (float)$row['cantidad'];
                $total += (float)$row['subtotal'];
            }
            
            if (empty($items)) {
                $response['error'] = 'Carrito vacÃƒÂ­o';
                http_response_code(400);
                break;
            }

            $productosDescuento = [];
            foreach ($items as $itemStock) {
                $codigoProd = isset($itemStock['codigo_producto']) ? (int)$itemStock['codigo_producto'] : 0;
                if ($codigoProd <= 0) {
                    continue;
                }
                if (!isset($productosDescuento[$codigoProd])) {
                    $productosDescuento[$codigoProd] = [
                        'cantidad' => 0,
                        'nombre' => (string)($itemStock['nombre'] ?? ('Producto ' . $codigoProd)),
                    ];
                }
                $productosDescuento[$codigoProd]['cantidad'] += (float)($itemStock['cantidad'] ?? 0);
            }

            // Traer anulados de la sesiÃƒÂ³n actual del carrito (desde el primer item activo del cierre)
            $sessionStart = $items[0]['added_at'] ?? null;
            $whereDesdeSesion = '';
            if (!empty($sessionStart)) {
                $sessionStartSafe = $conn->real_escape_string($sessionStart);
                $whereDesdeSesion = " AND anulado_at >= '$sessionStartSafe'";
            }

            $anuladosResult = $conn->query("SELECT id, id_vendedor, codigo_vendedor, vendedor_nombre, codigo_producto, nombre, precio, cantidad, subtotal, anulado_at, anulado_por_codigo, anulado_por_nombre FROM balmanz_carrito_actual WHERE estado = 'anulado' AND $whereCarritoCierre AND anulado_at IS NOT NULL$whereDesdeSesion ORDER BY anulado_at ASC");
            $anulados = [];
            $anuladosTotal = 0;
            if ($anuladosResult) {
                while ($rowAnulado = $anuladosResult->fetch_assoc()) {
                    $anulados[] = $rowAnulado;
                    $anuladosTotal += (float)($rowAnulado['subtotal'] ?? 0);
                }
            }
            
            // Generar ID de venta ÃƒÂºnico
            $venta_id = 'V' . date('YmdHis') . rand(100, 999);
            $vendedor = $conn->real_escape_string($vendedor);
            $balmanzCfg = loadBalmanzConfig();
            $permitirSinStock = !empty($balmanzCfg['permitir_venta_sin_stock']);

            $numeroVenta = 0;
            $conn->begin_transaction();
            try {
                $clienteCols = '';
                $clienteVals = '';
                if ($idCliente > 0) {
                    $nombreClienteVentaSql = $conn->real_escape_string($nombreClienteVenta);
                    $clienteCols = ', id_cliente, nombre_cliente';
                    $clienteVals = ", $idCliente, '$nombreClienteVentaSql'";
                }

                $modoVentaSql = $conn->real_escape_string($modoVentaCierre);

                $sql = "INSERT INTO balmanz_ventas (venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre$clienteCols, modo_venta, items_count, cantidad_total, total, items_json)
                    VALUES ('$venta_id', {$vendedorData['id_vendedor']}, '{$vendedorData['codigo']}', '$vendedor'$clienteVals, '$modoVentaSql', " . count($items) . ", $cantidadTotal, $total, '')";
                if (!$conn->query($sql)) {
                    throw new Exception('Error al guardar venta: ' . $conn->error);
                }

                $numeroVenta = (int)$conn->insert_id;

                guardarDetalleVentaBalmanzMysqli($conn, $venta_id, $items, $anulados, $vendedor);

                $okDelete = $conn->query("DELETE FROM balmanz_carrito_actual WHERE estado = 'activo' AND $whereCarritoCierre");
                if (!$okDelete) {
                    throw new Exception('Error al limpiar carrito luego del cierre: ' . $conn->error);
                }

                // La cuenta corriente se imputa al momento del cobro segÃƒÂºn mÃƒÂ©todo de pago.

                $conn->commit();
            } catch (Exception $txe) {
                $conn->rollback();
                $response['error'] = $txe->getMessage();
                if (stripos($response['error'], 'Stock insuficiente') !== false) {
                    http_response_code(409);
                } else {
                    http_response_code(500);
                }
                break;
            }
            
            $response['success'] = true;
            $syncLegacy = asegurarVentaLegacyDesdeBalmanz($conn, $venta_id);
            $ticketCodigo = $venta_id;
            $ticketCodigoUrl = rawurlencode($ticketCodigo);
            $ticketBarcodeUrl = rutaPublicaApp('sistema/inc/barcode_render.php?text=' . $ticketCodigoUrl . '&size=62&sf=2');
            $response['data'] = [
                'numero_venta' => $numeroVenta,
                'venta_id' => $venta_id,
                'ticket_codigo' => $ticketCodigo,
                'ticket_barcode_url' => $ticketBarcodeUrl,
                'mensaje' => 'Venta finalizada',
                'items' => count($items),
                'total' => $total,
                'stock_descontado' => array_map(function($codigoProd, $prodInfo) {
                    return [
                        'codigo_producto' => (int)$codigoProd,
                        'nombre' => (string)($prodInfo['nombre'] ?? ('Producto ' . (int)$codigoProd)),
                        'cantidad' => round((float)($prodInfo['cantidad'] ?? 0), 3),
                    ];
                }, array_keys($productosDescuento), $productosDescuento),
                'anulados_count' => count($anulados),
                'anulados_total' => round($anuladosTotal, 2),
                'ventas_recientes' => obtenerVentasRecientes($conn, 10),
                'venta_legacy_sync' => [
                    'ok' => (bool)($syncLegacy['ok'] ?? false),
                    'idVenta' => (int)($syncLegacy['idVenta'] ?? 0),
                    'created' => (bool)($syncLegacy['created'] ?? false),
                    'error' => (string)($syncLegacy['error'] ?? ''),
                ],
            ];
            break;

        // ============== IMPRIMIR TICKET COBRO (ESC/POS directo) ==============
        case 'imprimir_ticket':
            $payload = json_decode(file_get_contents('php://input'), true) ?: [];
            $tkCodigo   = preg_replace('/[^A-Za-z0-9\-]/', '', trim((string)($payload['ticket_codigo'] ?? '')));
            $tkNumVenta = (int)($payload['numero_venta'] ?? 0);
            $tkTotal    = (float)($payload['total'] ?? 0);
            $tkModo     = strtoupper(trim((string)($payload['modo_venta'] ?? 'MINORISTA')));
            $tkVendedor = substr(trim((string)($payload['vendedor_cierre'] ?? '')), 0, 40);
            $tkFecha    = trim((string)($payload['fecha'] ?? date('d/m/Y H:i')));
            $itemsTicket = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            if (!$tkCodigo) {
                $response['error'] = 'ticket_codigo requerido';
                http_response_code(400);
                break;
            }
            try {
                require_once __DIR__ . '/sistema/clases/ticket/autoload.php';
                $connector = new \Mike42\Escpos\PrintConnectors\WindowsPrintConnector("smb://red:red@almacen/POS-58");
                $printer = new \Mike42\Escpos\Printer($connector);

                // Ã¢â€â‚¬Ã¢â€â‚¬ Header centrado Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
                $printer->setJustification(\Mike42\Escpos\Printer::JUSTIFY_CENTER);
                $printer->selectPrintMode(\Mike42\Escpos\Printer::MODE_DOUBLE_HEIGHT | \Mike42\Escpos\Printer::MODE_EMPHASIZED);
                $printer->text("FRIGO 5 DE MAYO\n");
                $printer->selectPrintMode();
                $printer->setEmphasis(true);
                $printer->text("TICKET DE COBRO\n");
                $printer->setEmphasis(false);
                $printer->text("Presente este ticket en caja\n");
                $printer->feed();

                // Ã¢â€â‚¬Ã¢â€â‚¬ Datos de venta Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
                $printer->setJustification(\Mike42\Escpos\Printer::JUSTIFY_LEFT);
                if ($tkNumVenta > 0) {
                    $printer->text("Venta N: " . $tkNumVenta . "\n");
                }
                $printer->text("Modo  : " . $tkModo . "\n");
                if ($tkVendedor !== '') {
                    $printer->text("Vend. : " . $tkVendedor . "\n");
                }
                $printer->text("Fecha : " . $tkFecha . "\n");
                $printer->feed();

                if (!empty($itemsTicket)) {
                    $anchoLinea = 32;
                    $alinearDerecha = function (string $left, string $right) use ($anchoLinea): string {
                        $left = substr($left, 0, $anchoLinea);
                        if ($right === '') return $left;
                        $maxLeft = $anchoLinea - 1 - strlen($right);
                        if ($maxLeft < 1) $maxLeft = 1;
                        $left = substr($left, 0, $maxLeft);
                        $espacios = $anchoLinea - strlen($left) - strlen($right);
                        if ($espacios < 1) $espacios = 1;
                        return $left . str_repeat(' ', $espacios) . $right;
                    };

                    $printer->text(str_repeat('-', $anchoLinea) . "\n");
                    $printer->text("DETALLE\n");
                    foreach ($itemsTicket as $item) {
                        $nombre = trim((string)($item['nombre'] ?? ''));
                        $cantidad = (float)($item['cantidad'] ?? 0);
                        $unidad = strtoupper(substr(trim((string)($item['unidad'] ?? 'KG')), 0, 2));
                        $subtotal = (float)($item['subtotal'] ?? 0);
                        $precioUnitario = (float)($item['precio_unitario'] ?? $item['precio'] ?? 0);
                        if ($precioUnitario <= 0 && $cantidad > 0 && $subtotal > 0) {
                            $precioUnitario = $subtotal / $cantidad;
                        }

                        $cantidadTxt = $unidad === 'KG'
                            ? number_format($cantidad, 3, ',', '.') . ' KG'
                            : ((string)((int)round($cantidad)) . ' UN');
                        $subtotalTxt = $subtotal > 0 ? ('$' . number_format($subtotal, 2, ',', '.')) : '';
                        $nombreCorto = $nombre !== '' ? substr($nombre, 0, 20) : 'ITEM';
                        $lineaItem = $alinearDerecha(trim($nombreCorto . ' ' . $cantidadTxt), $subtotalTxt);
                        $printer->text($lineaItem . "\n");

                        if ($precioUnitario > 0) {
                            $sufijo = $unidad === 'KG' ? '/KG' : '/UN';
                            $lineaPrecio = '$' . number_format($precioUnitario, 2, ',', '.') . $sufijo;
                            $printer->text(substr($lineaPrecio, 0, $anchoLinea) . "\n");
                        }
                    }
                    $printer->text(str_repeat('-', $anchoLinea) . "\n");
                    $printer->feed();
                }

                // Ã¢â€â‚¬Ã¢â€â‚¬ Total Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
                $printer->setJustification(\Mike42\Escpos\Printer::JUSTIFY_CENTER);
                $printer->setEmphasis(true);
                $printer->selectPrintMode(\Mike42\Escpos\Printer::MODE_DOUBLE_HEIGHT | \Mike42\Escpos\Printer::MODE_DOUBLE_WIDTH);
                $printer->text("TOTAL $" . number_format($tkTotal, 2, ',', '.') . "\n");
                $printer->selectPrintMode();
                $printer->setEmphasis(false);
                $printer->feed();

                // Ã¢â€â‚¬Ã¢â€â‚¬ CÃƒÂ³digo de barras Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
                $printer->setJustification(\Mike42\Escpos\Printer::JUSTIFY_CENTER);
                $printer->setBarcodeHeight(60);
                $printer->setBarcodeWidth(2);
                $printer->setBarcodeTextPosition(\Mike42\Escpos\Printer::BARCODE_TEXT_BELOW);
                $printer->barcode(strtoupper($tkCodigo), \Mike42\Escpos\Printer::BARCODE_CODE39);
                $printer->feed();

                // Ã¢â€â‚¬Ã¢â€â‚¬ Pie Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
                $printer->setJustification(\Mike42\Escpos\Printer::JUSTIFY_CENTER);
                $printer->text("- Escanear o ingresar codigo -\n");
                $printer->feed(4);
                $printer->cut();
                $printer->close();

                $response['success'] = true;
                $response['data'] = ['impreso' => true, 'codigo' => $tkCodigo];
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = 'Error al imprimir: ' . $e->getMessage();
                http_response_code(500);
            }
            break;

        // ============== MÃƒâ€°TODOS DE PAGO ==============
        case 'metodos_pago':
            asegurarMetodoCuentaCorrienteMysqli($conn);
            asegurarMetodoMercadoPagoMysqli($conn);
            $result = $conn->query("SELECT id_metodo_pago, codigo, nombre, requiere_referencia, permite_vuelto, color_hex, orden_visual FROM balmanz_metodos_pago WHERE activo = 1 ORDER BY orden_visual ASC");
            $metodos = [];
            while ($row = $result->fetch_assoc()) {
                $metodos[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $metodos;
            break;

        case 'reparto_catalogos':
            asegurarTablasRepartoAsignacionesMysqli($conn);
            $vehiculos = [];
            $vehiculosRes = $conn->query("SELECT idVehiculo, patente, descripcion FROM vehiculos ORDER BY patente ASC, descripcion ASC");
            if ($vehiculosRes) {
                while ($vehiculo = $vehiculosRes->fetch_assoc()) {
                    $vehiculos[] = [
                        'idVehiculo' => (int)($vehiculo['idVehiculo'] ?? 0),
                        'patente' => (string)($vehiculo['patente'] ?? ''),
                        'descripcion' => (string)($vehiculo['descripcion'] ?? ''),
                    ];
                }
            }
            $response['success'] = true;
            $response['data'] = [
                'choferes' => obtenerChoferesRepartoMysqli($conn),
                'vehiculos' => $vehiculos,
            ];
            break;

        case 'reparto_rendiciones_pendientes':
            $rendiciones = obtenerRendicionesPendientesRepartoMysqli($conn);
            $response['success'] = true;
            $response['data'] = [
                'rendiciones' => $rendiciones,
                'total_pendiente' => array_reduce($rendiciones, function ($carry, $item) {
                    return $carry + (float)($item['total_pendiente'] ?? 0);
                }, 0.0),
            ];
            break;

        case 'reparto_rendicion_panel':
            $items = obtenerPanelRendicionRepartoMysqli($conn);
            $response['success'] = true;
            $response['data'] = [
                'items' => $items,
                'total_pendiente' => array_reduce($items, function ($carry, $item) {
                    return $carry + (float)($item['total_pendiente'] ?? 0);
                }, 0.0),
            ];
            break;

        case 'reparto_rendicion_detalle':
            try {
                $response['success'] = true;
                $response['data'] = obtenerDetalleRendicionChoferMysqli(
                    $conn,
                    (int)($_GET['id_chofer'] ?? 0),
                    (int)($_GET['id_vehiculo'] ?? 0)
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_marcar_devolucion':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = marcarVentaChoferComoDevueltaMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0),
                    trim((string)($payload['motivo'] ?? ''))
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_cerrar_devolucion':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = cerrarDevolucionChoferMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0)
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_reintentar_entrega':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = reintentarEntregaChoferMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0)
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_devolver_a_caja':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = devolverPedidoRepartoACajeroMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0),
                    trim((string)($payload['motivo'] ?? ''))
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_cancelar_pedido':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $idUsuarioCancel = (int)($payload['id_usuario'] ?? 0);
                if ($idUsuarioCancel <= 0 && isset($_SESSION['login']['idUsuario'])) {
                    $idUsuarioCancel = (int)$_SESSION['login']['idUsuario'];
                }
                $response['success'] = true;
                $response['data'] = cancelarPedidoRepartoMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0),
                    trim((string)($payload['motivo'] ?? '')),
                    $idUsuarioCancel
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_guardar_recordatorio':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $idCliente = (int)($payload['id_cliente'] ?? 0);
                $idVehiculo = (int)($payload['id_vehiculo'] ?? 0);
                $fechaAviso = trim((string)($payload['fecha_aviso'] ?? ''));
                $nota = trim((string)($payload['nota'] ?? ''));
                if ($idCliente <= 0) {
                    throw new Exception('Cliente requerido para el recordatorio');
                }
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaAviso)) {
                    $fechaAviso = date('Y-m-d');
                }
                $notaEsc = $conn->real_escape_string(mb_substr($nota, 0, 255));
                $conn->query("INSERT INTO chofer_recordatorios_deuda (idCliente, idVehiculo, fecha_aviso, nota, actualizado_at)
                              VALUES ($idCliente, $idVehiculo, '$fechaAviso', '$notaEsc', NOW())
                              ON DUPLICATE KEY UPDATE fecha_aviso = VALUES(fecha_aviso), nota = VALUES(nota), actualizado_at = NOW()");
                $response['success'] = true;
                $response['data'] = ['mensaje' => 'Recordatorio guardado correctamente'];
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_eliminar_recordatorio':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $idCliente = (int)($payload['id_cliente'] ?? 0);
                $idVehiculo = (int)($payload['id_vehiculo'] ?? 0);
                if ($idCliente <= 0) {
                    throw new Exception('Cliente requerido');
                }
                $conn->query("DELETE FROM chofer_recordatorios_deuda WHERE idCliente = $idCliente AND idVehiculo = $idVehiculo");
                $response['success'] = true;
                $response['data'] = ['mensaje' => 'Recordatorio quitado correctamente'];
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_marcar_cobro':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = marcarCobroChoferDesdeRendicionMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0)
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_marcar_entregado':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = marcarEntregaChoferDesdeRendicionMysqli(
                    $conn,
                    (int)($payload['id_venta_conductor'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0)
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'enviar_venta_reparto':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = enviarVentaBalmanzARepartoMysqli(
                    $conn,
                    trim((string)($payload['venta_id'] ?? '')),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0),
                    trim((string)($payload['forma_cobro'] ?? 'efectivo')),
                    trim((string)($payload['nota'] ?? '')),
                    !empty($payload['forzar_duplicado'])
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $msg = $e->getMessage();
                if (strpos($msg, 'DUPLICADO_REPARTO:') === 0) {
                    $response['error'] = trim(substr($msg, strlen('DUPLICADO_REPARTO:')));
                    $response['error_code'] = 'duplicado_reparto';
                } else {
                    $response['error'] = $msg;
                }
                http_response_code(400);
            }
            break;

        case 'rendir_reparto_caja':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = rendirChoferEnCajaMysqli(
                    $conn,
                    (int)($payload['id_turno_caja'] ?? 0),
                    (int)($payload['id_cajero'] ?? 0),
                    (int)($payload['id_chofer'] ?? 0),
                    (int)($payload['id_vehiculo'] ?? 0),
                    trim((string)($payload['observacion'] ?? ''))
                );
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_rendiciones_historial':
            try {
                $fechaDesde = trim((string)($_GET['fecha_desde'] ?? ''));
                $fechaHasta = trim((string)($_GET['fecha_hasta'] ?? ''));
                $idChoferHist = (int)($_GET['id_chofer'] ?? 0);
                $limitHist = (int)($_GET['limit'] ?? 100);
                $response['success'] = true;
                $response['data'] = [
                    'items' => obtenerHistorialRendicionesChoferMysqli($conn, $fechaDesde, $fechaHasta, $idChoferHist, $limitHist),
                ];
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'reparto_rendicion_historial_detalle':
            try {
                $idRendicion = (int)($_GET['id_rendicion'] ?? 0);
                $idMovimientoLegacy = (int)($_GET['id_movimiento'] ?? 0);
                if ($idRendicion > 0) {
                    $response['success'] = true;
                    $response['data'] = obtenerDetalleHistorialRendicionChoferMysqli($conn, $idRendicion);
                } elseif ($idMovimientoLegacy > 0) {
                    asegurarTablaMovimientosCajaMysqli($conn);
                    $resMov = $conn->query("SELECT m.*, COALESCE(c.nombre, 'Cajero') AS nombre_cajero
                        FROM balmanz_movimientos_caja m
                        LEFT JOIN usuario c ON c.idUsuario = m.id_cajero
                        WHERE m.id_movimiento = $idMovimientoLegacy
                          AND m.referencia = 'rendicion_chofer'
                        LIMIT 1");
                    if (!$resMov || $resMov->num_rows === 0) {
                        throw new Exception('No se encontró el movimiento de rendición');
                    }
                    $row = $resMov->fetch_assoc();
                    $desc = (string)($row['descripcion'] ?? '');
                    $idChoferMov = 0;
                    $nombreChoferMov = 'Chofer';
                    if (preg_match('/Rendici[oó]n chofer #(\d+)\s+([^\·]+)/u', $desc, $m)) {
                        $idChoferMov = (int)$m[1];
                        $nombreChoferMov = trim($m[2]);
                    }
                    $patente = '';
                    if (preg_match('/Veh[ií]culo\s+([^\·]+)/u', $desc, $mv)) {
                        $patente = trim($mv[1]);
                    }
                    $response['success'] = true;
                    $response['data'] = [
                        'rendicion' => [
                            'id_rendicion' => 0,
                            'created_at' => (string)($row['created_at'] ?? ''),
                            'id_chofer' => $idChoferMov,
                            'nombre_chofer' => $nombreChoferMov,
                            'id_vehiculo' => 0,
                            'patente' => $patente,
                            'descripcion_vehiculo' => '',
                            'id_cajero' => (int)($row['id_cajero'] ?? 0),
                            'nombre_cajero' => (string)($row['nombre_cajero'] ?? 'Cajero'),
                            'cantidad_cobros' => 0,
                            'cantidad_devoluciones' => 0,
                            'monto_caja' => round((float)($row['monto'] ?? 0), 2),
                            'total_rendicion' => round((float)($row['monto'] ?? 0), 2),
                            'observacion' => $desc,
                            'id_movimiento_caja' => $idMovimientoLegacy,
                            'legacy' => true,
                        ],
                        'cobros' => [],
                        'devoluciones' => [],
                    ];
                } else {
                    throw new Exception('Rendición inválida');
                }
            } catch (Exception $e) {
                $response['success'] = false;
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        // ============== ABRIR TURNO DE CAJA ==============
        case 'abrir_turno':
            asegurarTipoTurnoCajaMysqli($conn);
            $payload = json_decode(file_get_contents('php://input'), true);
            $idCajero      = (int)($payload['id_cajero'] ?? 0);
            $nombreCajero  = $conn->real_escape_string(trim($payload['nombre_cajero'] ?? 'Cajero'));
            $fondoInicial  = (float)($payload['fondo_inicial'] ?? 0);
            $obsApertura   = $conn->real_escape_string(trim($payload['observaciones_apertura'] ?? ''));
            $codigoVend    = $conn->real_escape_string(normalizarCodigoVendedorSimple(trim($payload['codigo_vendedor'] ?? '')));
            $fondoSafe     = number_format($fondoInicial, 2, '.', '');

            if ($idCajero <= 0) {
                $response['error'] = 'id_cajero requerido';
                http_response_code(400);
                break;
            }

            // Cada cajero maneja su propia caja/turno
            $existing = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado = 'abierto' AND id_cajero = $idCajero AND COALESCE(tipo_turno,'cajero')='cajero' LIMIT 1");
            if ($existing->num_rows > 0) {
                $ea = $existing->fetch_assoc();
                $response['error'] = 'Ya hay un turno abierto para este cajero (id ' . $ea['id_turno_caja'] . ')';
                http_response_code(409);
                break;
            }

            $conn->query("INSERT INTO balmanz_caja_turnos (estado, tipo_turno, id_cajero, nombre_cajero, codigo_vendedor, fondo_inicial, observaciones_apertura)
                          VALUES ('abierto', 'cajero', $idCajero, '$nombreCajero', '$codigoVend', $fondoSafe, '$obsApertura')");
            $nuevoId = $conn->insert_id;
            $turno = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE id_turno_caja = $nuevoId")->fetch_assoc();
            $response['success'] = true;
            $response['data'] = $turno;
            break;

        // ============== ESTADO TURNO ACTUAL ==============
        case 'estado_turno':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarTipoTurnoCajaMysqli($conn);
            $idCajero = (int)($_GET['id_cajero'] ?? 0);
            $whereCajero = $idCajero > 0 ? " AND id_cajero = $idCajero" : '';
            $result = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE estado = 'abierto' AND COALESCE(tipo_turno,'cajero')='cajero'$whereCajero ORDER BY opened_at DESC LIMIT 1");
            if (!$result || $result->num_rows === 0) {
                $response['success'] = true;
                $response['data'] = null;
                break;
            }
            $turno = $result->fetch_assoc() ?: [];
            $idTurno = (int)($turno['id_turno_caja'] ?? 0);
            $totales = [];
            $granTotal = 0.0;
            $totalesVendedor = [];
            $ventasCount = 0;
            $ajusteEfectivo = [
                'ingresos_efectivo' => 0.0,
                'egresos_efectivo' => 0.0,
                'tiradas_efectivo' => 0.0,
                'neto' => 0.0,
            ];
            $ncTurno = ['total' => 0.0, 'por_metodo' => [], 'por_vendedor' => [], 'debug' => ['notas' => 0, 'origen' => 'ninguno', 'filas_metodo' => 0, 'error' => '']];
            $granTotalNeto = 0.0;
            $movPend = 0;
            $movs = [];
            $totalesNcOk = false;
            $estadoTurnoError = '';
            try {
                $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
                $codigoMet = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
                $nombreMet = cajaSqlCoalesceTexto(['mp.nombre', "'Pago'"]);
                $totRes = $conn->query("SELECT
                        COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0) AS id_metodo_pago,
                        $codigoMet AS codigo,
                        $nombreMet AS nombre,
                        COALESCE(mp.color_hex, '#667EEA') AS color_hex,
                        SUM(vp.monto) AS total
                    FROM balmanz_venta_pagos vp
                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                    WHERE vp.id_turno_caja = $idTurno AND $estadoAplicado
                    GROUP BY COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0), $codigoMet, $nombreMet, COALESCE(mp.color_hex, '#667EEA')
                    ORDER BY COALESCE(mp.orden_visual, 999) ASC");
                if ($totRes) {
                    while ($tr = $totRes->fetch_assoc()) {
                        $tr['total'] = round((float)$tr['total'], 2);
                        $totales[] = $tr;
                        $granTotal += $tr['total'];
                    }
                }
                $ventaJoin = cajaSqlEqTexto('v.venta_id', 'vp.venta_id');
                $totVendRes = $conn->query("SELECT
                        COALESCE(v.codigo_vendedor_cierre, '') AS codigo_vendedor,
                        COALESCE(v.vendedor_cierre, 'Sin vendedor') AS vendedor,
                        COUNT(DISTINCT vp.venta_id) AS ventas,
                        COALESCE(SUM(vp.monto),0) AS total
                    FROM balmanz_venta_pagos vp
                    LEFT JOIN balmanz_ventas v ON $ventaJoin
                    WHERE vp.id_turno_caja = $idTurno AND $estadoAplicado
                    GROUP BY COALESCE(v.codigo_vendedor_cierre, ''), COALESCE(v.vendedor_cierre, 'Sin vendedor')
                    ORDER BY total DESC, vendedor ASC");
                if ($totVendRes) {
                    while ($tv = $totVendRes->fetch_assoc()) {
                        $tv['ventas'] = (int)($tv['ventas'] ?? 0);
                        $tv['total'] = round((float)($tv['total'] ?? 0), 2);
                        $totalesVendedor[] = $tv;
                    }
                }
                $estadoAplicadoSolo = cajaSqlEqTexto('estado', "'aplicado'");
                $ventasCountRes = $conn->query("SELECT COUNT(DISTINCT venta_id) AS c FROM balmanz_venta_pagos WHERE id_turno_caja = $idTurno AND $estadoAplicadoSolo");
                if ($ventasCountRes) {
                    $ventasCount = (int)($ventasCountRes->fetch_assoc()['c'] ?? 0);
                }
                $ajusteEfectivo = obtenerAjusteEfectivoMovimientosConfirmados($conn, $idTurno);
                $ncTurno = obtenerEgresosNotaCreditoTurnoMysqli($conn, $idTurno);
                $totalesAjustados = restarNotasCreditoDeTotalesTurno($totales, (float)$granTotal, $totalesVendedor, $ncTurno);
                $totales = $totalesAjustados['totales'];
                $totalesVendedor = $totalesAjustados['totales_vendedor'];
                $granTotalNeto = $totalesAjustados['gran_total'];
                $totalesNcOk = true;
                $movPendRes = $conn->query("SELECT COUNT(*) AS c FROM balmanz_movimientos_caja WHERE id_turno_caja = $idTurno AND estado = 'pendiente'");
                if ($movPendRes) {
                    $movPend = (int)($movPendRes->fetch_assoc()['c'] ?? 0);
                }
                $movRes = $conn->query("SELECT m.id_movimiento, m.tipo, m.estado, m.monto, m.numero_sobre, m.referencia, m.descripcion, m.created_at,
                                     m.id_admin_control, m.controlado_at, m.anulado_at, m.anulado_por_nombre, m.motivo_anulacion,
                                     COALESCE(mp.nombre, 'Sin método') AS metodo_nombre,
                                     COALESCE(u.nombre, '') AS admin_control_nombre
                                 FROM balmanz_movimientos_caja m
                                 LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                 LEFT JOIN usuario u ON u.idUsuario = m.id_admin_control
                                        WHERE m.id_turno_caja = $idTurno
                                        ORDER BY m.id_movimiento DESC
                                        LIMIT 15");
                if ($movRes) {
                    while ($mr = $movRes->fetch_assoc()) {
                        $mr['monto'] = round((float)($mr['monto'] ?? 0), 2);
                        $movs[] = $mr;
                    }
                }
            } catch (Throwable $eTurno) {
                $estadoTurnoError = $eTurno->getMessage();
                if (!$totalesNcOk) {
                    $granTotalNeto = round((float)$granTotal, 2);
                }
            }
            $turno['totales_por_metodo'] = $totales;
            $turno['gran_total'] = $granTotalNeto;
            $turno['gran_total_bruto'] = round((float)$granTotal, 2);
            $turno['notas_credito_turno'] = $ncTurno['total'] ?? 0;
            $turno['nc_debug'] = $ncTurno['debug'] ?? [
                'notas' => 0,
                'origen' => 'ninguno',
                'filas_metodo' => 0,
                'error' => $estadoTurnoError,
            ];
            if ($estadoTurnoError !== '') {
                $turno['nc_debug']['error'] = trim((string)($turno['nc_debug']['error'] ?? '') . ' ' . $estadoTurnoError);
            }
            $turno['ventas_cobradas'] = (int)$ventasCount;
            $turno['ajuste_efectivo_movimientos'] = $ajusteEfectivo;
            $efectivoCobrado = cajaBrutoEfectivoDeMetodos($totales);
            $turno['efectivo_esperado'] = round(
                (float)($turno['fondo_inicial'] ?? 0)
                + $efectivoCobrado
                + (float)($ajusteEfectivo['neto'] ?? 0),
                2
            );
            $turno['movimientos_pendientes'] = (int)$movPend;
            $turno['movimientos_turno'] = $movs;
            $turno['totales_por_vendedor'] = $totalesVendedor;
            $response['success'] = true;
            $response['data'] = $turno;
            break;

        // ============== VENTAS PENDIENTES DE COBRO ==============
        case 'ventas_pendientes':
            asegurarColumnasReservaTablaMysqli($conn, 'balmanz_ventas');
            asegurarTablasRepartoAsignacionesMysqli($conn);
            limpiarReservasExpiradasTablaMysqli($conn, 'balmanz_ventas', "estado_cobro IN ('pendiente','parcial')");
            $soloHoy   = !empty($_GET['solo_hoy']);
            $whereHoy  = $soloHoy ? " AND DATE(v.created_at) = CURDATE()" : '';
            $codigoFilt = normalizarCodigoVendedorSimple(trim($_GET['codigo_vendedor'] ?? ''));
            $whereVend = '';
            if ($codigoFilt !== '') {
                $cfs = $conn->real_escape_string($codigoFilt);
                $whereVend = " AND (v.codigo_vendedor_cierre = '$cfs' OR CAST(v.codigo_vendedor_cierre AS UNSIGNED) = " . (int)$cfs . ")";
            }
            $result = $conn->query("SELECT v.id AS numero_venta, v.venta_id, v.codigo_vendedor_cierre, v.vendedor_cierre, v.items_count, v.cantidad_total, v.total, v.total_pagado, v.saldo_pendiente, v.estado_cobro, v.created_at, v.id_cliente, v.nombre_cliente, v.modo_venta, v.id_pedido_prep, v.reservado_por_cajero_id, v.reservado_por_cajero_nombre, v.reservado_at, COALESCE(vend.color_hex,'#667EEA') AS color_hex FROM balmanz_ventas v LEFT JOIN balmanz_vendedores vend ON vend.codigo = v.codigo_vendedor_cierre WHERE COALESCE(NULLIF(TRIM(v.estado_cobro), ''), 'pendiente') IN ('pendiente','parcial')$whereHoy$whereVend AND NOT EXISTS (SELECT 1 FROM ventas_chofer vc WHERE vc.venta_id_balmanz = v.venta_id AND COALESCE(vc.origen, 'manual') = 'cajero_balmanz' AND COALESCE(vc.estado_entrega, 'pendiente') NOT IN ('en_caja', 'cancelado')) ORDER BY v.created_at DESC LIMIT 100");
            $ventas = [];
            while ($row = $result->fetch_assoc()) {
                $idPedidoPrepRow = (int)($row['id_pedido_prep'] ?? 0);
                if ($idPedidoPrepRow > 0) {
                    $recot = recotizarVentaPendienteBalmanz($conn, (string)($row['venta_id'] ?? ''), (int)($row['id_cliente'] ?? 0), (string)($row['modo_venta'] ?? ''));
                    if (!empty($recot['success'])) {
                        $row['total'] = (float)($recot['total'] ?? 0);
                        $row['saldo_pendiente'] = (float)($recot['saldo_pendiente'] ?? 0);
                        $row['items_count'] = (int)($recot['items_count'] ?? ($row['items_count'] ?? 0));
                        $row['cantidad_total'] = (float)($recot['cantidad_total'] ?? ($row['cantidad_total'] ?? 0));
                        $row['estado_cobro'] = (string)($recot['estado_cobro'] ?? ($row['estado_cobro'] ?? 'pendiente'));
                    }
                } elseif ((float)($row['total'] ?? 0) <= 0) {
                    $recot = recotizarVentaPendienteBalmanz($conn, (string)($row['venta_id'] ?? ''), (int)($row['id_cliente'] ?? 0), (string)($row['modo_venta'] ?? ''));
                    if (!empty($recot['success'])) {
                        $row['total'] = (float)($recot['total'] ?? 0);
                        $row['saldo_pendiente'] = (float)($recot['saldo_pendiente'] ?? 0);
                        $row['items_count'] = (int)($recot['items_count'] ?? ($row['items_count'] ?? 0));
                        $row['cantidad_total'] = (float)($recot['cantidad_total'] ?? ($row['cantidad_total'] ?? 0));
                        $row['estado_cobro'] = (string)($recot['estado_cobro'] ?? ($row['estado_cobro'] ?? 'pendiente'));
                    }
                }
                // Evita mostrar ventas "fantasma" (sin importe ni saldo) que pueden quedar en pendiente tras limpiezas.
                if ((float)($row['total'] ?? 0) <= 0.0001 && (float)($row['saldo_pendiente'] ?? 0) <= 0.0001) {
                    continue;
                }
                $idClienteVenta = (int)($row['id_cliente'] ?? 0);
                $row['numero_venta'] = (int)($row['numero_venta'] ?? 0);
                $row['total'] = (float)$row['total'];
                $row['total_pagado'] = (float)$row['total_pagado'];
                $row['saldo_pendiente'] = (float)$row['saldo_pendiente'];
                $row['id_cliente'] = $idClienteVenta;
                $row['modo_venta'] = normalizarModoVentaServidor($row['modo_venta'] ?? 'minorista');
                $row['cliente_estado_cuenta'] = $idClienteVenta > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idClienteVenta) : null;
                $row['reserva_activa'] = ((int)($row['reservado_por_cajero_id'] ?? 0) > 0) && !empty($row['reservado_at']);
                $ventas[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $ventas;
            break;

        case 'transferencias_pendientes_buscar':
            if (!existeTablaMysqli($conn, 'transferencias_pendientes')) {
                $response['success'] = true;
                $response['data'] = [];
                break;
            }

            $idBusca = (int)($_GET['id_transferencia_pendiente'] ?? 0);
            $montoBusca = round((float)($_GET['monto'] ?? 0), 2);
            $codigoMetodoBusca = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));
            $referenciaBusca = trim((string)($_GET['referencia'] ?? ''));
            $limitBusca = max(5, min(200, (int)($_GET['limit'] ?? 20)));
            $incluirRecientes = (int)($_GET['incluir_recientes'] ?? 1) === 1;

            $where = ["estado = 'pendiente'"];
            if ($idBusca > 0) {
                $where[] = "id_transferencia_pendiente = $idBusca";
            }
            if ($montoBusca > 0) {
                $montoSql = number_format($montoBusca, 2, '.', '');
                $where[] = "monto IS NOT NULL";
                $where[] = "ABS(monto - $montoSql) <= 0.01";
            }

            if (in_array($codigoMetodoBusca, ['qr', 'mercadopago', 'mercado_pago', 'mp'], true)) {
                $where[] = "fuente = 'mercadopago'";
            } elseif (in_array($codigoMetodoBusca, ['cuenta_dni', 'cuentadni', 'dni', 'transferencia', 'transfer'], true)) {
                $where[] = "fuente = 'cuenta_dni'";
            }

            if ($referenciaBusca !== '') {
                $refLike = '%' . $conn->real_escape_string($referenciaBusca) . '%';
                $where[] = "(
                    referencia LIKE '$refLike'
                    OR external_id LIKE '$refLike'
                    OR asunto LIKE '$refLike'
                    OR detalle LIKE '$refLike'
                )";
            }

            $sqlBusca = "SELECT
                    id_transferencia_pendiente,
                    fuente,
                    subfuente,
                    fecha_notificacion,
                    monto,
                    moneda,
                    referencia,
                    external_id,
                    ordenante_nombre,
                    ordenante_email,
                    asunto
                FROM transferencias_pendientes
                WHERE " . implode(' AND ', $where) . "
                ORDER BY COALESCE(fecha_notificacion, created_at) DESC, id_transferencia_pendiente DESC
                LIMIT $limitBusca";

            $resBusca = $conn->query($sqlBusca);
            $rowsBusca = [];
            $idsVistos = [];
            while ($resBusca && ($rowBusca = $resBusca->fetch_assoc())) {
                $rowBusca['id_transferencia_pendiente'] = (int)($rowBusca['id_transferencia_pendiente'] ?? 0);
                $rowBusca['monto'] = round((float)($rowBusca['monto'] ?? 0), 2);
                $idsVistos[$rowBusca['id_transferencia_pendiente']] = true;
                $rowsBusca[] = $rowBusca;
            }

            // Si los filtros estrictos (monto/ref) dejan pocos resultados, completa con las últimas pendientes.
            if ($incluirRecientes && $idBusca <= 0 && count($rowsBusca) < $limitBusca) {
                $faltan = $limitBusca - count($rowsBusca);
                $whereRecientes = ["estado = 'pendiente'"];
                if (in_array($codigoMetodoBusca, ['qr', 'mercadopago', 'mercado_pago', 'mp'], true)) {
                    $whereRecientes[] = "fuente = 'mercadopago'";
                } elseif (in_array($codigoMetodoBusca, ['cuenta_dni', 'cuentadni', 'dni', 'transferencia', 'transfer'], true)) {
                    $whereRecientes[] = "fuente = 'cuenta_dni'";
                }

                $sqlRecientes = "SELECT
                        id_transferencia_pendiente,
                        fuente,
                        subfuente,
                        fecha_notificacion,
                        monto,
                        moneda,
                        referencia,
                        external_id,
                        ordenante_nombre,
                        ordenante_email,
                        asunto
                    FROM transferencias_pendientes
                    WHERE " . implode(' AND ', $whereRecientes) . "
                    ORDER BY COALESCE(fecha_notificacion, created_at) DESC, id_transferencia_pendiente DESC
                    LIMIT " . max(15, min(200, $faltan * 5));

                $resRec = $conn->query($sqlRecientes);
                while ($resRec && ($rowRec = $resRec->fetch_assoc())) {
                    $idRec = (int)($rowRec['id_transferencia_pendiente'] ?? 0);
                    if ($idRec <= 0 || isset($idsVistos[$idRec])) {
                        continue;
                    }
                    $rowRec['id_transferencia_pendiente'] = $idRec;
                    $rowRec['monto'] = round((float)($rowRec['monto'] ?? 0), 2);
                    $rowsBusca[] = $rowRec;
                    $idsVistos[$idRec] = true;
                    if (count($rowsBusca) >= $limitBusca) {
                        break;
                    }
                }
            }

            $response['success'] = true;
            $response['data'] = $rowsBusca;
            break;

        case 'reserve_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $ventaId = trim((string)($payload['venta_id'] ?? ''));
            $idCajero = (int)($payload['id_cajero'] ?? 0);
            $nombreCajero = trim((string)($payload['nombre_cajero'] ?? ''));
            if ($ventaId === '' || $idCajero <= 0) {
                $response['error'] = 'venta_id e id_cajero son requeridos';
                http_response_code(400);
                break;
            }
            $reserva = reservarRegistroTablaMysqli($conn, 'balmanz_ventas', 'venta_id', $ventaId, false, $idCajero, $nombreCajero !== '' ? $nombreCajero : 'Cajero', "estado_cobro IN ('pendiente','parcial')", 'La venta');
            $response['success'] = !empty($reserva['ok']);
            $response['data'] = $reserva['estado'] ?? null;
            if (!$response['success']) {
                $response['error'] = $reserva['mensaje'] ?? 'No se pudo reservar la venta';
                http_response_code(409);
            }
            break;

        case 'release_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $ventaId = trim((string)($payload['venta_id'] ?? ''));
            $idCajero = (int)($payload['id_cajero'] ?? 0);
            if ($ventaId === '' || $idCajero <= 0) {
                $response['error'] = 'venta_id e id_cajero son requeridos';
                http_response_code(400);
                break;
            }
            $lib = liberarRegistroTablaMysqli($conn, 'balmanz_ventas', 'venta_id', $ventaId, false, $idCajero, "estado_cobro IN ('pendiente','parcial','pagado')");
            $response['success'] = true;
            $response['data'] = $lib['estado'] ?? null;
            break;

        case 'asignar_cliente_venta_pendiente':
            $payload = json_decode(file_get_contents('php://input'), true);
            $ventaId = $conn->real_escape_string(trim((string)($payload['venta_id'] ?? '')));
            $idCliente = (int)($payload['id_cliente'] ?? 0);
            $modoVentaSolicitado = normalizarModoVentaServidor($payload['modo_venta'] ?? 'minorista');

            if ($ventaId === '') {
                $response['error'] = 'venta_id requerido';
                http_response_code(400);
                break;
            }

            asegurarColumnasClienteBalmanzMysqli($conn);

            $ventaRes = $conn->query("SELECT venta_id, estado_cobro, id_cliente, nombre_cliente, modo_venta FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
            if (!$ventaRes || $ventaRes->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }

            $venta = $ventaRes->fetch_assoc();
            $estadoCobro = strtolower(trim((string)($venta['estado_cobro'] ?? '')));
            if (!in_array($estadoCobro, ['pendiente', 'parcial'], true)) {
                $response['error'] = 'Solo se puede asignar cliente en ventas pendientes/parciales';
                http_response_code(409);
                break;
            }

            if ($idCliente > 0) {
                $cliRes = $conn->query("SELECT idCliente, nombre FROM clientes WHERE idCliente = $idCliente LIMIT 1");
                if (!$cliRes || $cliRes->num_rows === 0) {
                    $response['error'] = 'Cliente no encontrado';
                    http_response_code(404);
                    break;
                }

                $cli = $cliRes->fetch_assoc();
                $idClienteFinal = (int)($cli['idCliente'] ?? 0);
                $nombreClienteFinal = $conn->real_escape_string(trim((string)($cli['nombre'] ?? '')));
                // Respeta el modo solicitado (p.ej. venta directa minorista + cuenta corriente).
                $modoVentaFinal = $modoVentaSolicitado === 'minorista' ? 'minorista' : 'mayorista';

                $okUpdate = $conn->query("UPDATE balmanz_ventas
                    SET id_cliente = $idClienteFinal,
                        nombre_cliente = '$nombreClienteFinal',
                        modo_venta = '$modoVentaFinal'
                    WHERE venta_id = '$ventaId'");

                if (!$okUpdate) {
                    $response['error'] = 'No se pudo asignar cliente: ' . $conn->error;
                    http_response_code(500);
                    break;
                }

                $recotizacion = recotizarVentaPendienteBalmanz($conn, $ventaId, $idClienteFinal, $modoVentaFinal);
                if (empty($recotizacion['success'])) {
                    $response['error'] = $recotizacion['error'] ?? 'No se pudo recotizar venta';
                    http_response_code(500);
                    break;
                }

                $response['success'] = true;
                $response['data'] = [
                    'venta_id' => $ventaId,
                    'id_cliente' => $idClienteFinal,
                    'nombre_cliente' => trim((string)($cli['nombre'] ?? '')),
                    'modo_venta' => $modoVentaFinal,
                    'cliente_estado_cuenta' => obtenerEstadoCuentaClienteMysqli($conn, $idClienteFinal),
                    'recotizacion' => $recotizacion,
                ];
                break;
            }

            $modoVentaFinal = $modoVentaSolicitado === 'mayorista' ? 'mayorista' : 'minorista';
            $okClear = $conn->query("UPDATE balmanz_ventas
                SET id_cliente = NULL,
                    nombre_cliente = NULL,
                    modo_venta = '$modoVentaFinal'
                WHERE venta_id = '$ventaId'");

            if (!$okClear) {
                $response['error'] = 'No se pudo limpiar cliente: ' . $conn->error;
                http_response_code(500);
                break;
            }

            $recotizacion = recotizarVentaPendienteBalmanz($conn, $ventaId, 0, $modoVentaFinal);
            if (empty($recotizacion['success'])) {
                $response['error'] = $recotizacion['error'] ?? 'No se pudo recotizar venta';
                http_response_code(500);
                break;
            }

            $response['success'] = true;
            $response['data'] = [
                'venta_id' => $ventaId,
                'id_cliente' => 0,
                'nombre_cliente' => '',
                'modo_venta' => $modoVentaFinal,
                'cliente_estado_cuenta' => null,
                'recotizacion' => $recotizacion,
            ];
            break;

        case 'editar_venta_pendiente':
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $ventaId = trim((string)($payload['venta_id'] ?? ''));
            $idCajero = (int)($payload['id_cajero'] ?? 0);
            if ($idCajero <= 0) {
                $idCajero = (int)($_SESSION['login']['idUsuario'] ?? 1);
            }
            $nombreCajero = trim((string)($payload['nombre_cajero'] ?? ''));
            $operacion = strtolower(trim((string)($payload['operacion'] ?? 'editar')));
            $indice = isset($payload['indice']) ? (int)$payload['indice'] : null;
            $cantidadNueva = isset($payload['cantidad']) ? round((float)$payload['cantidad'], 3) : null;
            $codigoProducto = trim((string)($payload['codigo_producto'] ?? ''));
            $tipoAjuste = strtolower(trim((string)($payload['tipo_ajuste'] ?? 'porcentaje')));
            $sentidoAjuste = strtolower(trim((string)($payload['sentido_ajuste'] ?? 'descuento')));
            $valorAjuste = round((float)($payload['valor_ajuste'] ?? 0), 4);
            $motivo = trim((string)($payload['motivo'] ?? 'Edición previa al cobro'));

            if ($ventaId === '' || $idCajero <= 0 || !in_array($operacion, ['editar', 'agregar', 'quitar', 'editar_precio', 'ajuste_total'], true)) {
                $response['error'] = 'Datos incompletos';
                http_response_code(400);
                break;
            }

            asegurarColumnasReservaTablaMysqli($conn, 'balmanz_ventas');
            limpiarReservasExpiradasTablaMysqli($conn, 'balmanz_ventas', "estado_cobro IN ('pendiente','parcial')");

            $ventaState = obtenerVentaPendienteActivoYAnulados($conn, $ventaId);
            if (!$ventaState) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }

            $estadoCobroVenta = strtolower(trim((string)($ventaState['estado_cobro'] ?? '')));
            if (!in_array($estadoCobroVenta, ['pendiente', 'parcial'], true)) {
                $response['error'] = 'Solo se pueden editar ventas pendientes o parciales';
                http_response_code(409);
                break;
            }

            $cajeroReservado = (int)($ventaState['reservado_por_cajero_id'] ?? 0);
            if ($cajeroReservado > 0 && $cajeroReservado !== $idCajero) {
                $response['error'] = 'La venta está reservada por otro cajero';
                http_response_code(409);
                break;
            }

            $activos = is_array($ventaState['activos'] ?? null) ? $ventaState['activos'] : [];
            $anulados = is_array($ventaState['anulados'] ?? null) ? $ventaState['anulados'] : [];
            $ventaActual = $ventaState;
            $detalleAntes = [
                'activos' => $activos,
                'anulados' => $anulados,
            ];

            $conn->begin_transaction();
            try {
                if ($operacion === 'agregar') {
                    if ($codigoProducto === '') {
                        throw new Exception('Código de producto requerido');
                    }

                    $producto = buscarProductoPorCodigoBalmanz($conn, $codigoProducto);
                    if (!$producto) {
                        throw new Exception('Producto no encontrado');
                    }

                    $idClienteVenta = (int)($ventaState['id_cliente'] ?? 0);
                    $modoVentaVenta = normalizarModoVentaServidor((string)($ventaState['modo_venta'] ?? 'minorista'));
                    $cantidad = $cantidadNueva !== null && $cantidadNueva > 0 ? $cantidadNueva : 1;
                    $precio = obtenerPrecioProductoAltaManual($conn, $producto, $modoVentaVenta, $idClienteVenta, $cantidad);
                    $subtotal = round($precio * $cantidad, 2);

                    $activos[] = [
                        'idProducto' => (int)($producto['idProducto'] ?? 0),
                        'codigo_producto' => (string)($producto['codigo'] ?? $codigoProducto),
                        'nombre' => (string)($producto['nombre'] ?? 'Producto'),
                        'precio' => round($precio, 2),
                        'cantidad' => $cantidad,
                        'subtotal' => $subtotal,
                        'unidad' => strtoupper((string)($producto['unidad'] ?? 'KG')),
                        'vendedor' => (string)($ventaState['vendedor_cierre'] ?? ''),
                        'id_vendedor' => (int)($ventaState['id_vendedor_cierre'] ?? 0),
                        'codigo_vendedor' => (string)($ventaState['codigo_vendedor_cierre'] ?? ''),
                    ];

                    registrarCambioVentaPendienteMysqli($conn, $ventaState, 'agregado', [], $activos[count($activos) - 1], $motivo, count($activos) - 1);
                } elseif ($operacion === 'editar') {
                    if ($indice === null || !isset($activos[$indice])) {
                        throw new Exception('ÃƒÂtem no encontrado');
                    }

                    if ($cantidadNueva === null || $cantidadNueva <= 0) {
                        throw new Exception('La cantidad debe ser mayor a cero');
                    }

                    $anterior = $activos[$indice];
                    $activos[$indice]['cantidad'] = $cantidadNueva;
                    $activos[$indice]['subtotal'] = round((float)($anterior['precio'] ?? 0) * $cantidadNueva, 2);

                    registrarCambioVentaPendienteMysqli($conn, $ventaState, 'editado', $anterior, $activos[$indice], $motivo, $indice);
                } elseif ($operacion === 'quitar') {
                    if ($indice === null || !isset($activos[$indice])) {
                        throw new Exception('ÃƒÂtem no encontrado');
                    }

                    $anterior = $activos[$indice];
                    unset($activos[$indice]);
                    $activos = array_values($activos);
                    $anterior['anulado_at'] = date('Y-m-d H:i:s');
                    $anterior['anulado_por_cajero_id'] = $idCajero;
                    $anterior['anulado_por_cajero_nombre'] = $nombreCajero !== '' ? $nombreCajero : 'Cajero';
                    $anulado = $anterior;
                    $anulados[] = $anulado;

                    registrarCambioVentaPendienteMysqli($conn, $ventaState, 'anulado', $anterior, $anulado, $motivo, $indice);
                } elseif ($operacion === 'editar_precio') {
                    if ($indice === null || !isset($activos[$indice])) {
                        throw new Exception('ÃƒÂtem no encontrado');
                    }
                    if ($tipoAjuste !== 'porcentaje') {
                        throw new Exception('Solo se permiten ajustes porcentuales');
                    }
                    if (!in_array($sentidoAjuste, ['descuento', 'aumento'], true)) {
                        throw new Exception('Sentido de ajuste invÃƒÂ¡lido');
                    }
                    if ($valorAjuste <= 0) {
                        throw new Exception('El valor del ajuste debe ser mayor a cero');
                    }

                    $anterior = $activos[$indice];
                    $cantidadItem = round((float)($anterior['cantidad'] ?? 0), 3);
                    if ($cantidadItem <= 0) {
                        throw new Exception('Cantidad invÃƒÂ¡lida en el ÃƒÂ­tem');
                    }

                    $subtotalActual = round((float)($anterior['subtotal'] ?? ((float)($anterior['precio'] ?? 0) * $cantidadItem)), 2);
                    $ajusteMonto = 0.0;
                    if ($sentidoAjuste === 'descuento' && $valorAjuste > 100) {
                        throw new Exception('El descuento porcentual no puede superar 100%');
                    }
                    $ajusteMonto = round($subtotalActual * ($valorAjuste / 100), 2);

                    $subtotalNuevo = $sentidoAjuste === 'descuento'
                        ? round($subtotalActual - $ajusteMonto, 2)
                        : round($subtotalActual + $ajusteMonto, 2);
                    if ($subtotalNuevo < 0) {
                        throw new Exception('El ajuste deja subtotal negativo');
                    }

                    $precioNuevo = round($subtotalNuevo / $cantidadItem, 2);
                    if ($precioNuevo < 0) {
                        throw new Exception('Precio resultante invÃƒÂ¡lido');
                    }

                    $activos[$indice]['precio'] = $precioNuevo;
                    $activos[$indice]['precio_unitario'] = $precioNuevo;
                    $activos[$indice]['subtotal'] = round($precioNuevo * $cantidadItem, 2);
                    $activos[$indice]['precio_manual'] = 1;

                    registrarCambioVentaPendienteMysqli($conn, $ventaState, 'ajuste_item', $anterior, $activos[$indice], $motivo, $indice);
                } else {
                    if ($tipoAjuste !== 'porcentaje') {
                        throw new Exception('Solo se permiten ajustes porcentuales');
                    }
                    if (!in_array($sentidoAjuste, ['descuento', 'aumento'], true)) {
                        throw new Exception('Sentido de ajuste invÃƒÂ¡lido');
                    }
                    if ($valorAjuste <= 0) {
                        throw new Exception('El valor del ajuste debe ser mayor a cero');
                    }
                    if (empty($activos)) {
                        throw new Exception('No hay ÃƒÂ­tems activos para ajustar');
                    }

                    $totalActual = 0.0;
                    foreach ($activos as $it) {
                        $totalActual += round((float)($it['subtotal'] ?? 0), 2);
                    }
                    $totalActual = round($totalActual, 2);
                    if ($totalActual <= 0) {
                        throw new Exception('El total de la venta es cero, no se puede ajustar');
                    }

                    if ($sentidoAjuste === 'descuento' && $valorAjuste > 100) {
                        throw new Exception('El descuento porcentual no puede superar 100%');
                    }
                    $factor = $sentidoAjuste === 'descuento'
                        ? (1 - ($valorAjuste / 100))
                        : (1 + ($valorAjuste / 100));

                    if ($factor < 0) {
                        throw new Exception('Factor de ajuste invÃƒÂ¡lido');
                    }

                    foreach ($activos as $idx => $it) {
                        $anterior = $it;
                        $cantidadItem = round((float)($it['cantidad'] ?? 0), 3);
                        if ($cantidadItem <= 0) {
                            continue;
                        }
                        $precioActual = round((float)($it['precio'] ?? 0), 2);
                        $precioNuevo = round($precioActual * $factor, 2);
                        if ($precioNuevo < 0) {
                            $precioNuevo = 0;
                        }
                        $activos[$idx]['precio'] = $precioNuevo;
                        $activos[$idx]['precio_unitario'] = $precioNuevo;
                        $activos[$idx]['subtotal'] = round($precioNuevo * $cantidadItem, 2);
                        $activos[$idx]['precio_manual'] = 1;
                        registrarCambioVentaPendienteMysqli($conn, $ventaState, 'ajuste_total', $anterior, $activos[$idx], $motivo, $idx);
                    }
                }

                $resultado = guardarVentaPendienteActualizada(
                    $conn,
                    $ventaActual,
                    $activos,
                    $anulados,
                    (string)($ventaState['modo_venta'] ?? 'minorista'),
                    (int)($ventaState['id_cliente'] ?? 0),
                    (string)($ventaState['nombre_cliente'] ?? '')
                );

                if (empty($resultado['success'])) {
                    throw new Exception($resultado['error'] ?? 'No se pudo actualizar la venta');
                }

                $conn->commit();
                $ventaActualizada = obtenerVentaPendienteActivoYAnulados($conn, $ventaId);
                $response['success'] = true;
                $response['data'] = [
                    'venta_id' => $ventaId,
                    'numero_venta' => (int)($ventaState['id'] ?? 0),
                    'activos' => $ventaActualizada['activos'] ?? ($resultado['activos'] ?? []),
                    'anulados' => $ventaActualizada['anulados'] ?? ($resultado['anulados'] ?? []),
                    'total' => (float)($resultado['total'] ?? 0),
                    'saldo_pendiente' => (float)($resultado['saldo_pendiente'] ?? 0),
                    'items_count' => (int)($resultado['items_count'] ?? 0),
                    'cantidad_total' => (float)($resultado['cantidad_total'] ?? 0),
                    'estado_cobro' => (string)($resultado['estado_cobro'] ?? 'pendiente'),
                    'modo_venta' => (string)($resultado['modo_venta'] ?? ($ventaState['modo_venta'] ?? 'minorista')),
                    'cliente_estado_cuenta' => ((int)($ventaState['id_cliente'] ?? 0) > 0) ? obtenerEstadoCuentaClienteMysqli($conn, (int)$ventaState['id_cliente']) : null,
                ];
            } catch (Throwable $e) {
                $conn->rollback();
                $response['error'] = $e->getMessage();
                $statusCode = 500;
                if ($response['error'] === 'CÃƒÂ³digo de producto requerido') {
                    $statusCode = 400;
                } elseif ($response['error'] === 'Producto no encontrado') {
                    $statusCode = 404;
                }
                http_response_code($statusCode);
            }
            break;

        // ============== COBRAR VENTA ==============
        case 'cobrar_venta':
            $payload      = json_decode(file_get_contents('php://input'), true);
            $ventaId      = $conn->real_escape_string(trim($payload['venta_id'] ?? ''));
            $idTurnoCaja  = (int)($payload['id_turno_caja'] ?? 0);
            $idCajero     = (int)($payload['id_cajero'] ?? 0);
            $nombreCajero = $conn->real_escape_string(trim($payload['nombre_cajero'] ?? ''));
            $pagos        = is_array($payload['pagos'] ?? null) ? $payload['pagos'] : [];

            asegurarColumnasReservaTablaMysqli($conn, 'balmanz_ventas');
            limpiarReservasExpiradasTablaMysqli($conn, 'balmanz_ventas', "estado_cobro IN ('pendiente','parcial')");

            if ($ventaId === '' || empty($pagos)) {
                $response['error'] = 'venta_id y pagos son requeridos';
                http_response_code(400);
                break;
            }

            // Traer venta
            $ventaRes = $conn->query("SELECT id, total, total_pagado, saldo_pendiente, estado_cobro, items_json, id_cliente, nombre_cliente, modo_venta, vendedor_cierre, codigo_vendedor_cierre, created_at, reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
            if ($ventaRes->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }
            $venta = $ventaRes->fetch_assoc();
            if ((int)($venta['reservado_por_cajero_id'] ?? 0) > 0 && (int)($venta['reservado_por_cajero_id'] ?? 0) !== $idCajero) {
                $response['error'] = 'Esta venta ya esta siendo atendida por ' . trim((string)($venta['reservado_por_cajero_nombre'] ?? 'otro cajero'));
                http_response_code(409);
                break;
            }
            if ($venta['estado_cobro'] === 'pagado') {
                $response['error'] = 'Esta venta ya fue cobrada';
                http_response_code(409);
                break;
            }

            $saldoAnterior = (float)$venta['saldo_pendiente'];
            if ($saldoAnterior <= 0) {
                $saldoAnterior = (float)$venta['total'] - (float)$venta['total_pagado'];
            }

            $ajusteCobroPayload = is_array($payload['ajuste_cobro'] ?? null) ? $payload['ajuste_cobro'] : [];
            $ajusteCobroAplicado = null;
            if (!empty($ajusteCobroPayload)) {
                $tipoAjusteCobro = strtolower(trim((string)($ajusteCobroPayload['tipo'] ?? 'porcentaje')));
                $sentidoAjusteCobro = strtolower(trim((string)($ajusteCobroPayload['sentido'] ?? 'aumento')));
                $porcentajeAjusteCobro = round((float)($ajusteCobroPayload['porcentaje'] ?? 0), 4);
                $metodoAjusteCobro = trim((string)($ajusteCobroPayload['metodo'] ?? ''));
                $idMetodoAjusteCobro = (int)($ajusteCobroPayload['idMetodo'] ?? 0);
                $baseMontoAjusteCobro = round((float)($ajusteCobroPayload['base_monto'] ?? 0), 2);
                $montoClienteAjusteCobro = round((float)($ajusteCobroPayload['monto'] ?? 0), 2);

                if ($tipoAjusteCobro !== 'porcentaje') {
                    $response['error'] = 'Solo se permiten aumentos porcentuales al cobrar';
                    http_response_code(400);
                    break;
                }
                if ($sentidoAjusteCobro !== 'aumento') {
                    $response['error'] = 'Sentido de ajuste de cobro inválido';
                    http_response_code(400);
                    break;
                }
                if ($porcentajeAjusteCobro <= 0) {
                    $response['error'] = 'El aumento de cobro debe ser mayor a cero';
                    http_response_code(400);
                    break;
                }
                if ($saldoAnterior <= 0) {
                    $response['error'] = 'No hay saldo pendiente para aplicar el aumento';
                    http_response_code(409);
                    break;
                }

                // El % se aplica sobre el monto del método de pago, no sobre el saldo total de la venta.
                if ($baseMontoAjusteCobro <= 0 && $idMetodoAjusteCobro > 0) {
                    $sumaPagosMetodo = 0.0;
                    foreach ($pagos as $pagoAjuste) {
                        if ((int)($pagoAjuste['id_metodo_pago'] ?? 0) === $idMetodoAjusteCobro) {
                            $sumaPagosMetodo += round((float)($pagoAjuste['monto'] ?? 0), 2);
                        }
                    }
                    if ($sumaPagosMetodo > 0) {
                        // El pago ya puede incluir el aumento: recuperar la base.
                        $factorAumento = 1 + ($porcentajeAjusteCobro / 100);
                        $baseMontoAjusteCobro = $factorAumento > 0
                            ? round($sumaPagosMetodo / $factorAumento, 2)
                            : 0.0;
                    }
                }

                if ($baseMontoAjusteCobro <= 0) {
                    $response['error'] = 'El aumento debe calcularse sobre el monto del método de pago';
                    http_response_code(400);
                    break;
                }

                $montoAjusteCobro = round($baseMontoAjusteCobro * ($porcentajeAjusteCobro / 100), 2);
                if ($montoClienteAjusteCobro > 0 && abs($montoClienteAjusteCobro - $montoAjusteCobro) <= 0.05) {
                    $montoAjusteCobro = $montoClienteAjusteCobro;
                }
                if ($montoAjusteCobro <= 0) {
                    $response['error'] = 'El aumento calculado no es válido';
                    http_response_code(400);
                    break;
                }

                $venta['total'] = round((float)$venta['total'] + $montoAjusteCobro, 2);
                $saldoAnterior = round($saldoAnterior + $montoAjusteCobro, 2);
                $ajusteCobroAplicado = [
                    'tipo' => 'porcentaje',
                    'sentido' => 'aumento',
                    'porcentaje' => $porcentajeAjusteCobro,
                    'monto' => $montoAjusteCobro,
                    'base_monto' => $baseMontoAjusteCobro,
                    'metodo' => $metodoAjusteCobro,
                ];
            }

            // Validar y sumar pagos
            $sumaPagos = 0;
            $pagosValidados = [];
            foreach ($pagos as $pago) {
                $idMetodo = (int)($pago['id_metodo_pago'] ?? 0);
                $monto    = round((float)($pago['monto'] ?? 0), 2);
                $ref      = $conn->real_escape_string(trim($pago['referencia'] ?? ''));
                $detalle  = $conn->real_escape_string(trim($pago['detalle_otro'] ?? ''));
                $idTransferenciaPendiente = (int)($pago['id_transferencia_pendiente'] ?? 0);

                $subtransferenciasJson = null;
                $subtransferenciasArr = [];
                if (!empty($pago['subtransferencias']) && is_array($pago['subtransferencias'])) {
                    $subValidas = [];
                    foreach ($pago['subtransferencias'] as $sub) {
                        $subMonto = round((float)($sub['monto'] ?? 0), 2);
                        if ($subMonto > 0) {
                            $subValidas[] = [
                                'monto' => $subMonto,
                                'nro_comprobante' => trim((string)($sub['nro_comprobante'] ?? '')),
                                'banco_origen' => trim((string)($sub['banco_origen'] ?? '')),
                                'observacion' => trim((string)($sub['observacion'] ?? ''))
                            ];
                        }
                    }
                    if (!empty($subValidas)) {
                        $subtransferenciasJson = json_encode($subValidas, JSON_UNESCAPED_UNICODE);
                        $subtransferenciasArr = $subValidas;
                        if ($monto <= 0) {
                            $monto = array_sum(array_column($subValidas, 'monto'));
                        }
                    }
                }

                if ($idMetodo <= 0 || $monto <= 0) {
                    continue;
                }
                $metodoRes = $conn->query("SELECT id_metodo_pago, codigo, permite_vuelto FROM balmanz_metodos_pago WHERE id_metodo_pago = $idMetodo AND activo = 1 LIMIT 1");
                if ($metodoRes->num_rows === 0) {
                    continue;
                }
                $metodo = $metodoRes->fetch_assoc();
                if ($idTransferenciaPendiente > 0) {
                    $matchManual = buscarTransferenciaPendienteParaPago($conn, [
                        'id_transferencia_pendiente' => $idTransferenciaPendiente,
                        'monto' => $monto,
                    ], strtolower(trim((string)($metodo['codigo'] ?? ''))));
                    if (!$matchManual) {
                        $response['error'] = 'La transferencia #' . $idTransferenciaPendiente . ' no está pendiente o no coincide con el monto del pago.';
                        http_response_code(409);
                        break 2;
                    }
                }
                $sumaPagos += $monto;
                $pagosValidados[] = [
                    'id_metodo_pago' => $idMetodo,
                    'monto' => $monto,
                    'referencia' => $ref,
                    'detalle_otro' => $detalle,
                    'id_transferencia_pendiente' => $idTransferenciaPendiente > 0 ? $idTransferenciaPendiente : 0,
                    'permite_vuelto' => (bool)$metodo['permite_vuelto'],
                    'codigo_metodo' => strtolower(trim((string)($metodo['codigo'] ?? ''))),
                    'subtransferencias_json' => $subtransferenciasJson,
                    'subtransferencias' => $subtransferenciasArr,
                ];
            }

            if (empty($pagosValidados)) {
                $response['error'] = 'Sin pagos válidos';
                http_response_code(400);
                break;
            }

            // Validar que el turno pertenezca al cajero logueado
            if ($idTurnoCaja > 0) {
                $whereCajeroTurno = $idCajero > 0 ? " AND id_cajero = $idCajero" : '';
                $turnoOwn = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoCaja AND estado='abierto' AND COALESCE(tipo_turno,'cajero')='cajero'$whereCajeroTurno LIMIT 1");
                if ($turnoOwn->num_rows === 0) {
                    $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                    http_response_code(409);
                    break;
                }
            }

            // Calcular vuelto y monto real a acreditar (no se acredita demás)
            $vuelto = max(0, round($sumaPagos - $saldoAnterior, 2));
            $montoAcreditar = round(min($sumaPagos, $saldoAnterior), 2);

            $montoCuentaCorriente = 0.0;
            $restanteAcreditar = $montoAcreditar;
            foreach ($pagosValidados as $pv) {
                if ($restanteAcreditar <= 0) {
                    break;
                }
                $montoPago = round((float)($pv['monto'] ?? 0), 2);
                if ($montoPago <= 0) {
                    continue;
                }
                $aplicable = min($montoPago, $restanteAcreditar);
                if ($aplicable <= 0) {
                    continue;
                }
                $codigoMetodo = strtolower(trim((string)($pv['codigo_metodo'] ?? '')));
                if (in_array($codigoMetodo, ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true)) {
                    $montoCuentaCorriente += $aplicable;
                }
                $restanteAcreditar = round($restanteAcreditar - $aplicable, 2);
            }
            $montoCuentaCorriente = round($montoCuentaCorriente, 2);

            asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
            $idClienteOriginalVenta = (int)($venta['id_cliente'] ?? 0);
            $idClienteVentaCobro = $idClienteOriginalVenta;
            $nombreClienteVentaCobro = trim((string)($venta['nombre_cliente'] ?? ''));
            $modoVentaClienteCobro = strtolower(trim((string)($venta['modo_venta'] ?? '')));

            if ($idClienteVentaCobro <= 0) {
                $colIdPedidoPrep = $conn->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'");
                $tablaPedidosPrep = $conn->query("SHOW TABLES LIKE 'pedidos_preparacion'");
                if ($colIdPedidoPrep && $colIdPedidoPrep->num_rows > 0 && $tablaPedidosPrep && $tablaPedidosPrep->num_rows > 0) {
                    $resCliPedido = $conn->query("SELECT p.idCliente, p.nombreCliente, p.tipoPrecio
                                                 FROM balmanz_ventas v
                                                 LEFT JOIN pedidos_preparacion p ON p.idPedidoPrep = v.id_pedido_prep
                                                 WHERE v.venta_id = '$ventaId'
                                                 LIMIT 1");
                    if ($resCliPedido && $resCliPedido->num_rows > 0) {
                        $rowCliPedido = $resCliPedido->fetch_assoc();
                        $idClientePedido = (int)($rowCliPedido['idCliente'] ?? 0);
                        if ($idClientePedido > 0) {
                            $idClienteVentaCobro = $idClientePedido;
                            $nombreClienteVentaCobro = trim((string)($rowCliPedido['nombreCliente'] ?? ''));
                            $tipoPrecioPedido = strtolower(trim((string)($rowCliPedido['tipoPrecio'] ?? '')));
                            $modoVentaClienteCobro = $tipoPrecioPedido === 'mayorista' ? 'mayorista' : 'minorista';
                        }
                    }
                }
            }

            if ($montoCuentaCorriente > 0) {
                if ($idClienteVentaCobro <= 0) {
                    $response['error'] = 'No se puede cobrar a cuenta corriente sin cliente asignado';
                    http_response_code(409);
                    break;
                }

                $resCtaLimite = $conn->query("SELECT ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoDeudor,0) AS limiteSaldoDeudor FROM clientes WHERE idCliente = $idClienteVentaCobro LIMIT 1");
                if (!$resCtaLimite || $resCtaLimite->num_rows === 0) {
                    $response['error'] = 'Cliente no encontrado para cuenta corriente';
                    http_response_code(404);
                    break;
                }

                $ctaRowLimite = $resCtaLimite->fetch_assoc();
                $ctaClienteLimite = (int)($ctaRowLimite['ctaCte'] ?? 0);
                if ($ctaClienteLimite !== 1) {
                    $response['error'] = 'El cliente no tiene cuenta corriente habilitada';
                    http_response_code(409);
                    break;
                }

                $saldoActualCta = round((float)($ctaRowLimite['saldoCtaCte'] ?? 0), 2);
                $limiteSaldoDeudor = max(0, round((float)($ctaRowLimite['limiteSaldoDeudor'] ?? 0), 2));
                $saldoProyectado = round($saldoActualCta + $montoCuentaCorriente, 2);

                if ($limiteSaldoDeudor > 0 && $saldoProyectado > ($limiteSaldoDeudor + 0.001)) {
                    $response['error'] = 'Cobro bloqueado: supera el límite de cuenta corriente del cliente';
                    $response['data'] = [
                        'id_cliente' => $idClienteVentaCobro,
                        'saldo_actual' => $saldoActualCta,
                        'monto_cuenta_corriente' => $montoCuentaCorriente,
                        'saldo_proyectado' => $saldoProyectado,
                        'limite_saldo_deudor' => $limiteSaldoDeudor,
                    ];
                    http_response_code(409);
                    break;
                }
            }

            // Insertar pagos
            asegurarColumnasAsociacionVentaPagosMysqli($conn);
            $colsVentaPagos = obtenerColumnasTablaMysqli($conn, 'balmanz_venta_pagos');
            $tieneIdComprobantePago = in_array('id_comprobante_pago', $colsVentaPagos, true);
            $tieneIdTransferenciaPago = in_array('id_transferencia_pendiente', $colsVentaPagos, true);
            $tieneMetadataAsociacionPago = in_array('metadata_asociacion', $colsVentaPagos, true);
            $tieneSubtransferenciasJson = in_array('subtransferencias_json', $colsVentaPagos, true);
            $idTurnoSql = $idTurnoCaja > 0 ? $idTurnoCaja : 'NULL';
            $pagosInsertados = [];
            foreach ($pagosValidados as $pv) {
                $montoP = number_format($pv['monto'], 2, '.', '');
                $insColsPago = ['venta_id', 'id_metodo_pago', 'id_turno_caja', 'monto', 'referencia', 'detalle_otro', 'estado'];
                $insValsPago = [
                    "'$ventaId'",
                    (string)((int)$pv['id_metodo_pago']),
                    (string)$idTurnoSql,
                    $montoP,
                    "'{$pv['referencia']}'",
                    "'{$pv['detalle_otro']}'",
                    "'aplicado'",
                ];
                if ($tieneIdComprobantePago) {
                    $insColsPago[] = 'id_comprobante_pago';
                    $insValsPago[] = 'NULL';
                }
                if ($tieneIdTransferenciaPago) {
                    $insColsPago[] = 'id_transferencia_pendiente';
                    $idTxPago = (int)($pv['id_transferencia_pendiente'] ?? 0);
                    $insValsPago[] = $idTxPago > 0 ? (string)$idTxPago : 'NULL';
                }
                if ($tieneMetadataAsociacionPago) {
                    $insColsPago[] = 'metadata_asociacion';
                    $insValsPago[] = 'NULL';
                }
                if ($tieneSubtransferenciasJson) {
                    $insColsPago[] = 'subtransferencias_json';
                    $insValsPago[] = !empty($pv['subtransferencias_json']) ? "'" . $conn->real_escape_string($pv['subtransferencias_json']) . "'" : 'NULL';
                }

                $sqlPagoIns = "INSERT INTO balmanz_venta_pagos (" . implode(', ', $insColsPago) . ") VALUES (" . implode(', ', $insValsPago) . ")";
                $conn->query($sqlPagoIns);
                $pv['id_venta_pago'] = (int)$conn->insert_id;
                $pagosInsertados[] = $pv;
            }

            // Actualizar venta
            $nuevoTotalPagado   = round((float)$venta['total_pagado'] + $montoAcreditar, 2);
            $nuevoSaldo         = round((float)$venta['total'] - $nuevoTotalPagado, 2);
            $nuevoSaldo         = max(0, $nuevoSaldo);
            $nuevoEstado        = $nuevoSaldo <= 0.001 ? 'pagado' : 'parcial';
            $cobradoAt          = $nuevoEstado === 'pagado' ? ", cobrado_at = NOW()" : '';
            $cajeroSql          = $nombreCajero !== '' ? ", nombre_cajero_cobro = '$nombreCajero'" : '';
            if ($idCajero > 0) {
                $cajeroSql .= ", id_cajero_cobro = $idCajero";
            }
            $turnoSql           = $idTurnoCaja > 0 ? ", id_turno_caja = $idTurnoCaja" : '';
            $totalVentaSql      = number_format((float)$venta['total'], 2, '.', '');
            $nuevoTotalPagadoSql = number_format($nuevoTotalPagado, 2, '.', '');
            $nuevoSaldoSql       = number_format($nuevoSaldo, 2, '.', '');

            $conn->query("UPDATE balmanz_ventas SET total = $totalVentaSql, total_pagado = $nuevoTotalPagadoSql, saldo_pendiente = $nuevoSaldoSql, estado_cobro = '$nuevoEstado'$cobradoAt$cajeroSql$turnoSql, reservado_por_cajero_id = NULL, reservado_por_cajero_nombre = NULL, reservado_at = NULL WHERE venta_id = '$ventaId'");

            // Entrega local: al pagar → listo_para_entregar (prep y/o modo todas_caja)
            if ($nuevoEstado === 'pagado') {
                try {
                    require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
                    // Asegurar columnas vía mysqli mínimo
                    $colEnt = @$conn->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'estado_entrega_local'");
                    if (!$colEnt || $colEnt->num_rows === 0) {
                        @$conn->query("ALTER TABLE balmanz_ventas ADD COLUMN estado_entrega_local VARCHAR(30) NOT NULL DEFAULT 'ninguno'");
                        @$conn->query("ALTER TABLE balmanz_ventas ADD COLUMN entregado_at DATETIME NULL DEFAULT NULL");
                        @$conn->query("ALTER TABLE balmanz_ventas ADD COLUMN entregado_por_id INT NULL DEFAULT NULL");
                        @$conn->query("ALTER TABLE balmanz_ventas ADD COLUMN entregado_por_nombre VARCHAR(120) NULL DEFAULT NULL");
                    }

                    $idPedidoPrepCobro = 0;
                    $colPrep = @$conn->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'");
                    if ($colPrep && $colPrep->num_rows > 0) {
                        $rp = $conn->query("SELECT id_pedido_prep FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
                        if ($rp && $rp->num_rows > 0) {
                            $idPedidoPrepCobro = (int)($rp->fetch_assoc()['id_pedido_prep'] ?? 0);
                        }
                    }

                    $modoEntrega = 'prep';
                    $rm = @$conn->query("SELECT COALESCE(entrega_local_modo,'prep') AS m FROM config WHERE idConfig = 1 LIMIT 1");
                    if ($rm && $rm->num_rows > 0) {
                        $modoEntrega = strtolower(trim((string)($rm->fetch_assoc()['m'] ?? 'prep')));
                        if ($modoEntrega !== 'todas_caja') {
                            $modoEntrega = 'prep';
                        }
                    }

                    if ($idPedidoPrepCobro > 0) {
                        @$conn->query("ALTER TABLE pedidos_preparacion MODIFY COLUMN estado ENUM('pendiente','en_preparacion','preparado','vendido','cancelado','listo_para_entregar','entregado') NOT NULL DEFAULT 'pendiente'");
                        $idVentaLeg = (int)($venta['id'] ?? 0);
                        $conn->query("UPDATE pedidos_preparacion
                            SET estado = 'listo_para_entregar',
                                idVenta = COALESCE(NULLIF(idVenta, 0), " . ($idVentaLeg > 0 ? $idVentaLeg : 'NULL') . "),
                                reservado_por_cajero_id = NULL,
                                reservado_por_cajero_nombre = NULL,
                                reservado_at = NULL
                            WHERE idPedidoPrep = $idPedidoPrepCobro
                              AND estado IN ('preparado','en_preparacion','pendiente','vendido')");
                        $conn->query("UPDATE balmanz_ventas SET estado_entrega_local = 'listo_para_entregar' WHERE venta_id = '$ventaId'");
                    } elseif ($modoEntrega === 'todas_caja') {
                        $conn->query("UPDATE balmanz_ventas SET estado_entrega_local = 'listo_para_entregar' WHERE venta_id = '$ventaId'");
                    }
                } catch (Throwable $eEntrega) {
                }
            }

            $saldoCtaCteAnterior = null;
            $saldoCtaCteNuevo = null;
            if ($idClienteOriginalVenta <= 0 && $idClienteVentaCobro > 0) {
                $nombreClienteVentaCobroSql = $conn->real_escape_string($nombreClienteVentaCobro);
                $modoVentaClienteCobroSql = $conn->real_escape_string($modoVentaClienteCobro !== '' ? $modoVentaClienteCobro : 'minorista');
                $conn->query("UPDATE balmanz_ventas
                              SET id_cliente = $idClienteVentaCobro,
                                  nombre_cliente = '" . $nombreClienteVentaCobroSql . "',
                                  modo_venta = '$modoVentaClienteCobroSql'
                              WHERE venta_id = '$ventaId' AND (id_cliente IS NULL OR id_cliente = 0)");
            }
            if ($idClienteVentaCobro > 0) {
                $resCta = $conn->query("SELECT ctaCte, saldoCtaCte FROM clientes WHERE idCliente = $idClienteVentaCobro LIMIT 1 FOR UPDATE");
                $ctaRow = ($resCta && $resCta->num_rows > 0) ? $resCta->fetch_assoc() : null;
                $ctaCliente = (int)($ctaRow['ctaCte'] ?? 0);
                if ($ctaCliente === 1) {
                    $saldoCtaCteAnterior = $ctaRow ? round((float)($ctaRow['saldoCtaCte'] ?? 0), 2) : 0.0;
                    $saldoCtaCteNuevo = $saldoCtaCteAnterior;
                    if ($montoCuentaCorriente > 0) {
                        $montoCuentaCorrienteSql = number_format($montoCuentaCorriente, 2, '.', '');
                        $conn->query("UPDATE clientes SET saldoCtaCte = COALESCE(saldoCtaCte,0) + $montoCuentaCorrienteSql WHERE idCliente = $idClienteVentaCobro");
                        $saldoCtaCteNuevo = round((float)($saldoCtaCteAnterior ?? 0) + $montoCuentaCorriente, 2);

                        $numeroVentaCta = (int)($venta['id'] ?? 0);
                        $conceptoCta = 'Venta caja #' . $numeroVentaCta . ' a cuenta corriente';
                        registrarMovimientoCtaCteMysqli($conn, $idClienteVentaCobro, $montoCuentaCorriente, 0, $conceptoCta, 'venta_cajero', $ventaId);
                    }
                }
            }

            $syncLegacy = asegurarVentaLegacyDesdeBalmanz($conn, $ventaId);
            $idVentaLegacy = (int)($syncLegacy['idVenta'] ?? 0);
            $transferenciasAsociadas = [];
            $comprobantesAsociados = [];
            if (!empty($syncLegacy['ok']) && $idVentaLegacy > 0) {
                $colsVentas = obtenerColumnasTablaMysqli($conn, 'ventas');
                $setsVentas = [];
                if (in_array('estado', $colsVentas, true)) {
                    $setsVentas[] = "estado = '" . ($nuevoEstado === 'pagado' ? 'completada' : 'pendiente') . "'";
                }
                if (in_array('idEstadoVenta', $colsVentas, true)) {
                    $setsVentas[] = "idEstadoVenta = " . ($nuevoEstado === 'pagado' ? '2' : '1');
                }
                if (in_array('metodoPago', $colsVentas, true) && !empty($pagosValidados)) {
                    $idsMetodos = array_map(static function ($pv) { return (int)($pv['id_metodo_pago'] ?? 0); }, $pagosValidados);
                    $idsMetodos = array_values(array_filter($idsMetodos, static function ($v) { return $v > 0; }));
                    if (!empty($idsMetodos)) {
                        $idsSql = implode(',', $idsMetodos);
                        $metodosTxt = [];
                        $mRes = $conn->query("SELECT nombre FROM balmanz_metodos_pago WHERE id_metodo_pago IN ($idsSql) ORDER BY orden_visual ASC");
                        if ($mRes) {
                            while ($mRow = $mRes->fetch_assoc()) {
                                $nomMet = trim((string)($mRow['nombre'] ?? ''));
                                if ($nomMet !== '') {
                                    $metodosTxt[] = $nomMet;
                                }
                            }
                        }
                        if (!empty($metodosTxt)) {
                            $metodoPagoTxt = $conn->real_escape_string(implode(' + ', array_unique($metodosTxt)));
                            $setsVentas[] = "metodoPago = '$metodoPagoTxt'";
                        }
                    }
                }
                if (in_array('total', $colsVentas, true)) {
                    $setsVentas[] = "total = " . number_format((float)$venta['total'], 2, '.', '');
                }

                if (!empty($setsVentas)) {
                    $conn->query("UPDATE ventas SET " . implode(', ', $setsVentas) . " WHERE idVenta = $idVentaLegacy");
                }

                foreach ($pagosInsertados as $idxPv => $pv) {
                    $transferenciaMatch = null;
                    if ((int)($pv['id_transferencia_pendiente'] ?? 0) > 0) {
                        $transferenciaMatch = buscarTransferenciaPendienteParaPago($conn, $pv, (string)($pv['codigo_metodo'] ?? ''));
                    }
                    $resComp = registrarComprobanteDesdePagoBalmanz($conn, $idVentaLegacy, $ventaId, $pv, $idCajero, $transferenciaMatch);
                    $idComp = (int)($resComp['idComprobante'] ?? 0);
                    if ($idComp > 0) {
                        $comprobantesAsociados[] = [
                            'idComprobante' => $idComp,
                            'id_venta_pago' => (int)($pv['id_venta_pago'] ?? 0),
                            'id_metodo_pago' => (int)($pv['id_metodo_pago'] ?? 0),
                            'monto' => round((float)($pv['monto'] ?? 0), 2),
                            'referencia' => (string)($pv['referencia'] ?? ''),
                            'id_transferencia_pendiente' => (int)($pv['id_transferencia_pendiente'] ?? 0),
                        ];
                    }
                    if (!empty($resComp['transferencia']) && is_array($resComp['transferencia'])) {
                        $transferenciasAsociadas[] = $resComp['transferencia'];
                    }

                    $idVentaPago = (int)($pv['id_venta_pago'] ?? 0);
                    if ($idVentaPago > 0 && ($tieneIdComprobantePago || $tieneIdTransferenciaPago || $tieneMetadataAsociacionPago)) {
                        $setPago = [];
                        if ($tieneIdComprobantePago) {
                            $setPago[] = 'id_comprobante_pago = ' . ($idComp > 0 ? (string)$idComp : 'NULL');
                        }
                        $idTxAsoc = (int)($pv['id_transferencia_pendiente'] ?? 0);
                        if ($idTxAsoc <= 0 && !empty($resComp['transferencia']) && is_array($resComp['transferencia'])) {
                            $idTxAsoc = (int)($resComp['transferencia']['id_transferencia_pendiente'] ?? 0);
                        }
                        if ($tieneIdTransferenciaPago) {
                            $setPago[] = 'id_transferencia_pendiente = ' . ($idTxAsoc > 0 ? (string)$idTxAsoc : 'NULL');
                        }
                        if ($tieneMetadataAsociacionPago) {
                            $metaPago = [
                                'idComprobante' => $idComp > 0 ? $idComp : null,
                                'id_transferencia_pendiente' => $idTxAsoc > 0 ? $idTxAsoc : null,
                                'sync_legacy_ok' => true,
                            ];
                            $metaPagoEsc = $conn->real_escape_string(json_encode($metaPago, JSON_UNESCAPED_UNICODE));
                            $setPago[] = "metadata_asociacion = '$metaPagoEsc'";
                        }
                        if (!empty($setPago)) {
                            $conn->query("UPDATE balmanz_venta_pagos SET " . implode(', ', $setPago) . " WHERE id_venta_pago = $idVentaPago LIMIT 1");
                        }
                    }
                }
            }

            $stockDescontado = [];
            $stockRes = $conn->query("SELECT id_producto, codigo_producto, nombre, SUM(cantidad) AS cant_total, SUM(subtotal) AS sub_total FROM balmanz_ventas_detalles WHERE venta_id = '$ventaId' AND estado_item = 'activo' GROUP BY id_producto, codigo_producto, nombre ORDER BY id ASC");
            if ($stockRes) {
                while ($stockRow = $stockRes->fetch_assoc()) {
                    $codP = (int)($stockRow['codigo_producto'] ?? 0);
                    $idProdDet = (int)($stockRow['id_producto'] ?? 0);
                    $cant = round((float)($stockRow['cant_total'] ?? 0), 3);

                    // Buscar producto: id_producto primero, luego codProd, luego cb/barcode
                    $pRow = null;
                    if ($idProdDet > 0) {
                        $rrId = $conn->query("SELECT idProducto, nombre FROM productos WHERE idProducto = $idProdDet LIMIT 1");
                        if ($rrId && $rrId->num_rows > 0) {
                            $pRow = $rrId->fetch_assoc();
                        }
                    }
                    if (!$pRow && $codP > 0) {
                        $codEscStock = $conn->real_escape_string((string)$codP);
                        $rr = $conn->query("SELECT idProducto, nombre FROM productos WHERE codProd = $codP LIMIT 1");
                        if ($rr && $rr->num_rows > 0) {
                            $pRow = $rr->fetch_assoc();
                        } else {
                            $rr = $conn->query("SELECT idProducto, nombre FROM productos
                                WHERE (TRIM(COALESCE(cb,'')) <> '' AND CAST(TRIM(cb) AS UNSIGNED) = $codP)
                                   OR TRIM(COALESCE(cb,'')) = '$codEscStock'
                                ORDER BY idProducto ASC LIMIT 1");
                            if ($rr && $rr->num_rows > 0) {
                                $pRow = $rr->fetch_assoc();
                            } else {
                                $rr2 = $conn->query("SELECT idProducto, nombre FROM productos WHERE idProducto = $codP LIMIT 1");
                                if ($rr2 && $rr2->num_rows > 0) {
                                    $pRow = $rr2->fetch_assoc();
                                }
                            }
                        }
                    }

                    $stockDescontado[] = [
                        'codigo_producto' => $codP,
                        'nombre' => $pRow ? (string)($pRow['nombre'] ?? $stockRow['nombre']) : (string)($stockRow['nombre'] ?? 'Producto'),
                        'cantidad' => $cant,
                    ];

                    // Descontar stock solo cuando la venta queda completamente pagada
                    if ($nuevoEstado === 'pagado' && $pRow && $cant > 0) {
                        $idProd    = (int)$pRow['idProducto'];
                        $cantSql   = number_format($cant, 3, '.', '');
                        $conn->query("UPDATE productos SET stock = COALESCE(stock, 0) - $cantSql WHERE idProducto = $idProd");

                        $idVentaLS   = $idVentaLegacy > 0 ? $idVentaLegacy : 'NULL';
                        $idUsuarioS  = $idCajero > 0 ? $idCajero : 'NULL';
                        $detalleS    = $conn->real_escape_string('Venta caja ' . $ventaId);
                        $precioUnitS = number_format((float)($stockRow['sub_total'] ?? 0) / max($cant, 0.001), 2, '.', '');

                        // Buscar ÃƒÂºltimo costo de compra registrado para este producto
                        $costoUnitS  = 'NULL';
                        $costoTotalS = 'NULL';
                        $rCosto = $conn->query("SELECT precioCosto FROM stock_ingresos_mercaderia WHERE idProducto = $idProd AND precioCosto IS NOT NULL ORDER BY fechaAlta DESC LIMIT 1");
                        if ($rCosto && ($rowCosto = $rCosto->fetch_assoc()) && $rowCosto['precioCosto'] !== null) {
                            $costoUnit  = (float)$rowCosto['precioCosto'];
                            $costoUnitS  = number_format($costoUnit, 2, '.', '');
                            $costoTotalS = number_format($costoUnit * $cant, 2, '.', '');
                        }

                        $conn->query("INSERT INTO stock_salidas_mercaderia (idVenta, idProducto, cantidad, precioVenta, costoUnitario, costoTotal, idUsuario, detalle) VALUES ($idVentaLS, $idProd, $cantSql, $precioUnitS, $costoUnitS, $costoTotalS, $idUsuarioS, '$detalleS')");
                    }
                }
            }

            $detalleVentaFinal = obtenerDetalleVentaBalmanzNormalizado($conn, $ventaId, $venta['items_json'] ?? '');
            $idClienteVenta = $idClienteVentaCobro > 0 ? $idClienteVentaCobro : (int)($venta['id_cliente'] ?? 0);
            $nombreClienteFinal = trim((string)($venta['nombre_cliente'] ?? ''));
            if ($nombreClienteFinal === '' && $idClienteVentaCobro > 0) {
                $nombreClienteFinal = $nombreClienteVentaCobro;
            }
            $clienteEstado = $idClienteVenta > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idClienteVenta) : null;
            $modoVentaFinal = normalizarModoVentaServidor($venta['modo_venta'] ?? 'minorista');

            $response['success'] = true;
            $response['data'] = [
                'venta_id'      => $ventaId,
                'idVenta'       => $idVentaLegacy,
                'estado_cobro'  => $nuevoEstado,
                'numero_venta'  => (int)($venta['id'] ?? 0),
                'modo_venta'    => $modoVentaFinal,
                'id_cliente'    => $idClienteVenta,
                'nombre_cliente' => $nombreClienteFinal,
                'cliente_estado_cuenta' => $clienteEstado,
                'vendedor_cierre' => (string)($venta['vendedor_cierre'] ?? ''),
                'codigo_vendedor_cierre' => (string)($venta['codigo_vendedor_cierre'] ?? ''),
                'created_at' => (string)($venta['created_at'] ?? date('Y-m-d H:i:s')),
                'total'         => (float)$venta['total'],
                'total_pagado'  => $nuevoTotalPagado,
                'saldo_pendiente' => $nuevoSaldo,
                'vuelto'        => $vuelto,
                'ajuste_cobro'  => $ajusteCobroAplicado,
                'monto_cuenta_corriente' => $montoCuentaCorriente,
                'saldo_cta_cte_anterior' => $saldoCtaCteAnterior,
                'saldo_cta_cte_nuevo' => $saldoCtaCteNuevo,
                'pagos' => array_map(static function ($pv) {
                    return [
                        'id_metodo_pago' => (int)($pv['id_metodo_pago'] ?? 0),
                        'monto' => round((float)($pv['monto'] ?? 0), 2),
                        'referencia' => (string)($pv['referencia'] ?? ''),
                        'detalle_otro' => (string)($pv['detalle_otro'] ?? ''),
                    ];
                }, $pagosValidados),
                'activos' => $detalleVentaFinal['activos'],
                'anulados' => $detalleVentaFinal['anulados'],
                'stock_descontado' => $stockDescontado,
                'transferencias_asociadas' => $transferenciasAsociadas,
                'comprobantes_asociados' => $comprobantesAsociados,
                'venta_legacy_sync' => [
                    'ok' => (bool)($syncLegacy['ok'] ?? false),
                    'idVenta' => (int)($syncLegacy['idVenta'] ?? 0),
                    'created' => (bool)($syncLegacy['created'] ?? false),
                    'error' => (string)($syncLegacy['error'] ?? ''),
                ],
            ];
            break;

        // ============== CERRAR TURNO ==============
        case 'cerrar_turno':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarTipoTurnoCajaMysqli($conn);
            $payload        = json_decode(file_get_contents('php://input'), true);
            $idTurno        = (int)($payload['id_turno_caja'] ?? 0);
            $idCajero       = (int)($payload['id_cajero'] ?? 0);
            $efectivoContado = (float)($payload['efectivo_contado'] ?? 0);
            $obsCierre      = $conn->real_escape_string(trim($payload['observaciones_cierre'] ?? ''));

            if ($idTurno <= 0) {
                $response['error'] = 'id_turno_caja requerido';
                http_response_code(400);
                break;
            }

            $whereCajeroTurno = $idCajero > 0 ? " AND id_cajero = $idCajero" : '';
            $turnoRes = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurno AND estado = 'abierto' AND COALESCE(tipo_turno,'cajero')='cajero'$whereCajeroTurno LIMIT 1");
            if ($turnoRes->num_rows === 0) {
                $response['error'] = 'Turno no encontrado, no pertenece al cajero o ya cerrado';
                http_response_code(404);
                break;
            }
            $turno = $turnoRes->fetch_assoc();

            // Calcular efectivo del sistema (pagos efectivo + fondo + ajustes confirmados)
            $efPagosRes = $conn->query("SELECT
                    COALESCE(mp.codigo, '') AS codigo,
                    COALESCE(mp.nombre, '') AS nombre,
                    COALESCE(SUM(vp.monto), 0) AS total
                FROM balmanz_venta_pagos vp
                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                WHERE vp.id_turno_caja = $idTurno
                  AND vp.estado = 'aplicado'
                GROUP BY COALESCE(mp.codigo, ''), COALESCE(mp.nombre, '')");
            $efSistemaPagos = 0.0;
            if ($efPagosRes) {
                while ($efPagoRow = $efPagosRes->fetch_assoc()) {
                    if (!cajaEsFamiliaMetodo((string)($efPagoRow['codigo'] ?? ''), (string)($efPagoRow['nombre'] ?? ''), 'efectivo')) {
                        continue;
                    }
                    $efSistemaPagos = round($efSistemaPagos + (float)($efPagoRow['total'] ?? 0), 2);
                }
            }
            $ajusteEfectivo = obtenerAjusteEfectivoMovimientosConfirmados($conn, $idTurno);
            $efSistema = round((float)$efSistemaPagos + (float)$turno['fondo_inicial'] + (float)$ajusteEfectivo['neto'], 2);
            $diferencia = round($efectivoContado - $efSistema, 2);

            $efContadoSql = number_format($efectivoContado, 2, '.', '');
            $efSistemaSql = number_format($efSistema, 2, '.', '');
            $difSql       = number_format($diferencia, 2, '.', '');
            $conn->query("UPDATE balmanz_caja_turnos SET estado='cerrado', closed_at=NOW(), efectivo_sistema=$efSistemaSql, efectivo_contado=$efContadoSql, diferencia_efectivo=$difSql, observaciones_cierre='$obsCierre' WHERE id_turno_caja=$idTurno AND COALESCE(tipo_turno,'cajero')='cajero'");

            // Crear automÃƒÂ¡ticamente un movimiento tipo tirada_buzon con el cierre
            if ($efSistema > 0) {
                $nSobre = obtenerSiguienteNumeroSobre($conn);
                $efSistemaInsSql = number_format($efSistema, 2, '.', '');
                $resEf = $conn->query("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE codigo='efectivo' AND activo=1 LIMIT 1");
                $idMetodoEfectivo = ($resEf && $resEf->num_rows > 0) ? (int)$resEf->fetch_assoc()['id_metodo_pago'] : 0;
                $conn->query("INSERT INTO balmanz_movimientos_caja (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, numero_sobre, referencia, descripcion, estado)
                              VALUES ($idTurno, $idCajero, 'tirada_buzon', " . ($idMetodoEfectivo > 0 ? $idMetodoEfectivo : 'NULL') . ", $efSistemaInsSql, $nSobre, 'Cierre de turno automÃƒÂ¡tico', 'Tirada al buzÃƒÂ³n - Cierre de caja turno #$idTurno', 'confirmado')");
            }

            // Resumen por mÃƒÂ©todo
            $totRes = $conn->query("SELECT
                    COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0) AS id_metodo_pago,
                    COALESCE(mp.codigo, '') AS codigo,
                    COALESCE(mp.nombre, 'Pago') AS nombre,
                    COALESCE(mp.color_hex, '#667EEA') AS color_hex,
                    SUM(vp.monto) AS total
                FROM balmanz_venta_pagos vp
                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                WHERE vp.id_turno_caja = $idTurno AND vp.estado = 'aplicado'
                GROUP BY COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0), COALESCE(mp.codigo, ''), COALESCE(mp.nombre, 'Pago'), COALESCE(mp.color_hex, '#667EEA')
                ORDER BY COALESCE(mp.orden_visual, 999) ASC");
            $totales = [];
            $granTotal = 0;
            while ($tr = $totRes->fetch_assoc()) {
                $tr['total'] = round((float)$tr['total'], 2);
                $totales[] = $tr;
                $granTotal += $tr['total'];
            }
            $totVendRes = $conn->query("SELECT
                    COALESCE(v.codigo_vendedor_cierre, '') AS codigo_vendedor,
                    COALESCE(v.vendedor_cierre, 'Sin vendedor') AS vendedor,
                    COUNT(DISTINCT vp.venta_id) AS ventas,
                    COALESCE(SUM(vp.monto),0) AS total
                FROM balmanz_venta_pagos vp
                LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                WHERE vp.id_turno_caja = $idTurno AND vp.estado = 'aplicado'
                GROUP BY COALESCE(v.codigo_vendedor_cierre, ''), COALESCE(v.vendedor_cierre, 'Sin vendedor')
                ORDER BY total DESC, vendedor ASC");
            $totalesVendedor = [];
            if ($totVendRes) {
                while ($tv = $totVendRes->fetch_assoc()) {
                    $tv['ventas'] = (int)($tv['ventas'] ?? 0);
                    $tv['total'] = round((float)($tv['total'] ?? 0), 2);
                    $totalesVendedor[] = $tv;
                }
            }

            $ncTurno = ['total' => 0.0, 'por_metodo' => [], 'por_vendedor' => []];
            $granTotalNeto = round((float)$granTotal, 2);
            try {
                $ncTurno = obtenerEgresosNotaCreditoTurnoMysqli($conn, $idTurno);
                $totalesAjustados = restarNotasCreditoDeTotalesTurno($totales, (float)$granTotal, $totalesVendedor, $ncTurno);
                $totales = $totalesAjustados['totales'];
                $totalesVendedor = $totalesAjustados['totales_vendedor'];
                $granTotalNeto = $totalesAjustados['gran_total'];
            } catch (Throwable $eNcCierre) {
                // El turno ya está cerrado: no fallar el resumen por las NC.
            }

            $response['success'] = true;
            $response['data'] = [
                'id_turno_caja'     => $idTurno,
                'opened_at'         => $turno['opened_at'],
                'closed_at'         => date('Y-m-d H:i:s'),
                'nombre_cajero'     => $turno['nombre_cajero'],
                'fondo_inicial'     => (float)$turno['fondo_inicial'],
                'efectivo_sistema'  => $efSistema,
                'efectivo_contado'  => $efectivoContado,
                'diferencia'        => $diferencia,
                'totales_por_metodo' => $totales,
                'totales_por_vendedor' => $totalesVendedor,
                'gran_total'        => $granTotalNeto,
                'gran_total_bruto'  => round($granTotal, 2),
                'notas_credito_turno' => $ncTurno['total'],
                'ajuste_efectivo_movimientos' => $ajusteEfectivo,
            ];
            break;

        // ============== MOVIMIENTOS DE CAJA ==============
        case 'movimiento_caja_crear':
            asegurarTablaMovimientosCajaMysqli($conn);
            $payload       = json_decode(file_get_contents('php://input'), true);
            $idTurno       = (int)($payload['id_turno_caja'] ?? 0);
            $idCajero      = (int)($payload['id_cajero'] ?? 0);
            $tipo          = trim((string)($payload['tipo'] ?? ''));
            $idMetodoPago  = (int)($payload['id_metodo_pago'] ?? 0);
            $monto         = round((float)($payload['monto'] ?? 0), 2);
            $referencia    = $conn->real_escape_string(trim((string)($payload['referencia'] ?? '')));
            $descripcion   = $conn->real_escape_string(trim((string)($payload['descripcion'] ?? '')));

            // Procesar sub-transferencias desglosadas
            $rawSubsM = is_array($payload['subtransferencias'] ?? null) ? $payload['subtransferencias'] : [];
            $listSubM = [];
            foreach ($rawSubsM as $sItm) {
                $mSub = round((float)str_replace(',', '.', (string)($sItm['monto'] ?? 0)), 2);
                if ($mSub > 0) {
                    $listSubM[] = [
                        'monto' => $mSub,
                        'nro_comprobante' => trim((string)($sItm['nro_comprobante'] ?? $sItm['comprobante'] ?? '')),
                        'banco_origen' => trim((string)($sItm['banco_origen'] ?? $sItm['banco'] ?? ''))
                    ];
                }
            }
            $subJsonM = !empty($listSubM) ? json_encode($listSubM, JSON_UNESCAPED_UNICODE) : null;
            $subJsonMSql = $subJsonM !== null ? ("'" . $conn->real_escape_string($subJsonM) . "'") : 'NULL';
            if (!empty($listSubM)) {
                $sumSubM = array_sum(array_column($listSubM, 'monto'));
                if ($monto <= 0 || abs($monto - $sumSubM) > 0.01) {
                    $monto = round($sumSubM, 2);
                }
            }

            if ($idTurno <= 0 || $idCajero <= 0 || $monto <= 0) {
                $response['error'] = 'id_turno_caja, id_cajero y monto son requeridos';
                http_response_code(400);
                break;
            }
            if (!in_array($tipo, ['ingreso', 'egreso', 'tirada_buzon'], true)) {
                $response['error'] = 'tipo inválido';
                http_response_code(400);
                break;
            }

            $turnoOwn = $conn->query("SELECT id_turno_caja, fondo_inicial FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurno AND estado='abierto' AND id_cajero = $idCajero AND COALESCE(tipo_turno,'cajero')='cajero' LIMIT 1");
            if (!$turnoOwn || $turnoOwn->num_rows === 0) {
                $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                http_response_code(409);
                break;
            }
            $turnoOwnRow = $turnoOwn->fetch_assoc();
            $fondoInicial = round((float)($turnoOwnRow['fondo_inicial'] ?? 0), 2);

            if ($tipo === 'tirada_buzon' || $idMetodoPago <= 0) {
                $resEf = $conn->query("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE codigo='efectivo' AND activo=1 LIMIT 1");
                $idMetodoPago = ($resEf && $resEf->num_rows > 0) ? (int)$resEf->fetch_assoc()['id_metodo_pago'] : 0;
            }

            if ($tipo === 'tirada_buzon') {
                $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
                $codigoEfectivo = cajaSqlInTexto("LOWER(TRIM(" . cajaSqlCoalesceTexto(['mp.codigo', "''"]) . "))", ['efectivo', 'cash']);
                $resEfCobrado = $conn->query("SELECT COALESCE(SUM(vp.monto), 0) AS total
                                              FROM balmanz_venta_pagos vp
                                              LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                                              WHERE vp.id_turno_caja = $idTurno
                                                AND $estadoAplicado
                                                AND $codigoEfectivo");
                $efectivoCobrado = ($resEfCobrado && $rowEf = $resEfCobrado->fetch_assoc()) ? (float)$rowEf['total'] : 0.0;
                $ajusteEf = obtenerAjusteEfectivoMovimientosConfirmados($conn, $idTurno);
                $efectivoEsperado = round($fondoInicial + $efectivoCobrado + (float)($ajusteEf['neto'] ?? 0), 2);

                if ($efectivoEsperado <= 0) {
                    $response['error'] = 'No se puede realizar una tirada al buzón porque el efectivo esperado en caja es de $' . number_format($efectivoEsperado, 2, ',', '.') . '.';
                    http_response_code(400);
                    break;
                }
                if ($monto > ($efectivoEsperado + 0.001)) {
                    $response['error'] = 'El monto de la tirada ($' . number_format($monto, 2, ',', '.') . ') no puede superar el efectivo esperado en caja ($' . number_format($efectivoEsperado, 2, ',', '.') . ').';
                    http_response_code(400);
                    break;
                }
            }

            $numeroSobre = 'NULL';
            if ($tipo === 'tirada_buzon') {
                $intentos = 0;
                $okInsert = false;
                while ($intentos < 3 && !$okInsert) {
                    $nSobre = obtenerSiguienteNumeroSobre($conn);
                    $montoSql = number_format($monto, 2, '.', '');
                    $resIns = $conn->query("INSERT INTO balmanz_movimientos_caja (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, numero_sobre, referencia, descripcion, subtransferencias_json, estado)
                                           VALUES ($idTurno, $idCajero, '$tipo', " . ($idMetodoPago > 0 ? $idMetodoPago : 'NULL') . ", $montoSql, $nSobre, '$referencia', '$descripcion', $subJsonMSql, 'pendiente')");
                    if ($resIns) {
                        $okInsert = true;
                        $numeroSobre = $nSobre;
                    }
                    $intentos++;
                }
                if (!$okInsert) {
                    $response['error'] = 'No se pudo generar número de sobre';
                    http_response_code(500);
                    break;
                }
            } else {
                $montoSql = number_format($monto, 2, '.', '');
                $conn->query("INSERT INTO balmanz_movimientos_caja (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, subtransferencias_json, estado)
                              VALUES ($idTurno, $idCajero, '$tipo', " . ($idMetodoPago > 0 ? $idMetodoPago : 'NULL') . ", $montoSql, '$referencia', '$descripcion', $subJsonMSql, 'confirmado')");
            }

            $idMov = (int)$conn->insert_id;
            $mov = $conn->query("SELECT m.*, COALESCE(mp.nombre, 'Sin método') AS metodo_nombre
                                FROM balmanz_movimientos_caja m
                                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                WHERE m.id_movimiento = $idMov LIMIT 1")->fetch_assoc();

            $response['success'] = true;
            $response['data'] = [
                'movimiento' => $mov,
                'mensaje' => $tipo === 'tirada_buzon'
                    ? ('Tirada registrada en sobre #' . (int)($mov['numero_sobre'] ?? 0) . ' (pendiente de control admin)')
                    : 'Movimiento registrado correctamente'
            ];
            break;

        case 'movimientos_caja_turno':
            asegurarTablaMovimientosCajaMysqli($conn);
            $idTurno = (int)($_GET['id_turno_caja'] ?? 0);
            if ($idTurno <= 0) {
                $response['error'] = 'id_turno_caja requerido';
                http_response_code(400);
                break;
            }
            $resMov = $conn->query("SELECT m.*, COALESCE(mp.nombre, 'Sin mÃƒÂ©todo') AS metodo_nombre
                                    FROM balmanz_movimientos_caja m
                                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                    WHERE m.id_turno_caja = $idTurno
                                    ORDER BY m.id_movimiento DESC
                                    LIMIT 200");
            $movs = [];
            while ($resMov && ($row = $resMov->fetch_assoc())) {
                $row['monto'] = round((float)($row['monto'] ?? 0), 2);
                $movs[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $movs;
            break;

        case 'movimiento_caja_aprobar':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarTipoTurnoCajaMysqli($conn);
            $payload = json_decode(file_get_contents('php://input'), true);
            $idMov = (int)($payload['id_movimiento'] ?? 0);
            $idAdmin = (int)($payload['id_admin_control'] ?? 0);
            $obs = $conn->real_escape_string(trim((string)($payload['observacion_control'] ?? '')));
            if ($idMov <= 0 || $idAdmin <= 0) {
                $response['error'] = 'id_movimiento e id_admin_control son requeridos';
                http_response_code(400);
                break;
            }
            $turnoAdminRes = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=$idAdmin AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
            if (!$turnoAdminRes || $turnoAdminRes->num_rows === 0) {
                $response['error'] = 'No hay caja admin de buzÃƒÂ³n abierta para este usuario';
                http_response_code(409);
                break;
            }
            $idTurnoAdmin = (int)($turnoAdminRes->fetch_assoc()['id_turno_caja'] ?? 0);

            $upd = $conn->query("UPDATE balmanz_movimientos_caja
                                SET estado='confirmado', id_admin_control=$idAdmin, id_turno_admin_control=$idTurnoAdmin, observacion_control='$obs', controlado_at=NOW()
                                WHERE id_movimiento=$idMov AND estado='pendiente'");
            if (!$upd || $conn->affected_rows <= 0) {
                $response['error'] = 'No se pudo aprobar (no existe o no estÃƒÂ¡ pendiente)';
                http_response_code(409);
                break;
            }
            $response['success'] = true;
            $response['data'] = ['id_movimiento' => $idMov, 'estado' => 'confirmado'];
            break;

        case 'movimiento_caja_rechazar':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarTipoTurnoCajaMysqli($conn);
            $payload = json_decode(file_get_contents('php://input'), true);
            $idMov = (int)($payload['id_movimiento'] ?? 0);
            $idAdmin = (int)($payload['id_admin_control'] ?? 0);
            $obs = $conn->real_escape_string(trim((string)($payload['observacion_control'] ?? '')));
            if ($idMov <= 0 || $idAdmin <= 0 || $obs === '') {
                $response['error'] = 'id_movimiento, id_admin_control y observacion_control son requeridos';
                http_response_code(400);
                break;
            }
            $upd = $conn->query("UPDATE balmanz_movimientos_caja
                                SET estado='rechazado', id_admin_control=$idAdmin, id_turno_admin_control=NULL, observacion_control='$obs', controlado_at=NOW()
                                WHERE id_movimiento=$idMov AND estado='pendiente'");
            if (!$upd || $conn->affected_rows <= 0) {
                $response['error'] = 'No se pudo rechazar (no existe o no está pendiente)';
                http_response_code(409);
                break;
            }
            $response['success'] = true;
            $response['data'] = ['id_movimiento' => $idMov, 'estado' => 'rechazado'];
            break;

        case 'anular_movimiento_caja':
            asegurarTablaMovimientosCajaMysqli($conn);
            $payload = json_decode(file_get_contents('php://input'), true);
            $idMov = (int)($payload['id_movimiento'] ?? 0);
            $motivo = trim((string)($payload['motivo_anulacion'] ?? $payload['motivo'] ?? ''));
            $idUsuario = (int)($payload['id_usuario'] ?? $payload['id_cajero'] ?? 0);
            $nombreUsuario = trim((string)($payload['nombre_usuario'] ?? $payload['nombre_cajero'] ?? ''));

            if ($idMov <= 0) {
                $response['error'] = 'ID de movimiento inválido';
                http_response_code(400);
                break;
            }
            if ($motivo === '') {
                $response['error'] = 'Debe ingresar el motivo de anulación';
                http_response_code(400);
                break;
            }

            $resMov = $conn->query("SELECT * FROM balmanz_movimientos_caja WHERE id_movimiento = $idMov LIMIT 1");
            if (!$resMov || $resMov->num_rows === 0) {
                $response['error'] = 'Movimiento no encontrado';
                http_response_code(404);
                break;
            }
            $mov = $resMov->fetch_assoc();
            $estadoActual = strtolower(trim((string)($mov['estado'] ?? '')));
            if ($estadoActual === 'anulado') {
                $response['error'] = 'El movimiento ya se encuentra anulado';
                http_response_code(409);
                break;
            }

            $idTurnoMov = (int)($mov['id_turno_caja'] ?? 0);
            $tipoMov = (string)($mov['tipo'] ?? '');
            $refMov = (string)($mov['referencia'] ?? '');
            $descMov = (string)($mov['descripcion'] ?? '');
            $montoMov = round((float)($mov['monto'] ?? 0), 2);
            $montoMovSql = number_format($montoMov, 2, '.', '');

            // Verificar que el turno siga abierto
            $resTurno = $conn->query("SELECT id_turno_caja, estado, nombre_cajero FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoMov LIMIT 1");
            if (!$resTurno || $resTurno->num_rows === 0) {
                $response['error'] = 'Turno de caja no encontrado';
                http_response_code(404);
                break;
            }
            $rowTurno = $resTurno->fetch_assoc();
            if (strtolower(trim((string)($rowTurno['estado'] ?? ''))) !== 'abierto') {
                $response['error'] = 'Solo se pueden anular movimientos de una caja actualmente abierta';
                http_response_code(409);
                break;
            }

            if ($nombreUsuario === '') {
                if ($idUsuario > 0) {
                    $rU = $conn->query("SELECT nombre FROM usuario WHERE idUsuario = $idUsuario LIMIT 1");
                    if ($rU && $rU->num_rows > 0) {
                        $nombreUsuario = trim((string)($rU->fetch_assoc()['nombre'] ?? ''));
                    }
                }
                if ($nombreUsuario === '') {
                    $nombreUsuario = trim((string)($rowTurno['nombre_cajero'] ?? 'Cajero'));
                }
            }

            $conn->begin_transaction();
            try {
                // 1. Si es cobro de cuenta corriente de cliente
                if ($refMov === 'cobro_cta_cte' || strpos($descMov, 'Cobro cta.cte. cliente #') !== false) {
                    $idCliente = 0;
                    if (preg_match('/cliente\s*#(\d+)/i', $descMov, $mCli)) {
                        $idCliente = (int)$mCli[1];
                    }
                    if ($idCliente > 0 && $montoMov > 0) {
                        // Revertir saldo en clientes
                        $conn->query("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte, 0) + $montoMovSql, 2) WHERE idCliente = $idCliente");
                        // Registrar reversión en ctacte
                        $conceptoAnula = 'Anulación cobro cta.cte. (Mov #' . $idMov . '): ' . $motivo;
                        registrarMovimientoCtaCteMysqli($conn, $idCliente, $montoMov, 0, $conceptoAnula, 'anulacion_cobro_cajero', 'ANULA-MCJ-' . $idMov);
                        // Marcar cobros_clientes como anulado si existe
                        @$conn->query("UPDATE cobros_clientes SET estado = 'anulado', observacion = CONCAT(COALESCE(observacion,''), ' ANULADO: " . $conn->real_escape_string($motivo) . "') WHERE id_turno_admin = $idTurnoMov AND idCliente = $idCliente AND monto = $montoMovSql AND estado = 'activo' LIMIT 1");
                    }
                }

                // 2. Si es pago a proveedor
                if ($refMov === 'pago_proveedor' || strpos($descMov, 'Pago cta.cte. proveedor #') !== false || strpos($descMov, 'Pago proveedor #') !== false) {
                    $idProveedor = 0;
                    if (preg_match('/proveedor\s*#(\d+)/i', $descMov, $mProv)) {
                        $idProveedor = (int)$mProv[1];
                    }
                    if ($idProveedor > 0 && $montoMov > 0) {
                        // Revertir saldo en proveedores
                        $conn->query("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte, 0) - $montoMovSql, 2) WHERE idProveedor = $idProveedor");
                        // Registrar reversión en ctacte_proveedores
                        $conceptoAnulaProv = 'Anulación pago proveedor (Mov #' . $idMov . '): ' . $motivo;
                        $conceptoAnulaProvSql = $conn->real_escape_string($conceptoAnulaProv);
                        $conn->query("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES ($idProveedor, $montoMovSql, 0, '$conceptoAnulaProvSql', $idUsuario)");
                        // Marcar pagos_proveedores como anulado si existe
                        @$conn->query("UPDATE pagos_proveedores SET estado = 'anulado' WHERE id_turno_admin = $idTurnoMov AND idProveedor = $idProveedor AND monto = $montoMovSql AND estado = 'activo' LIMIT 1");
                    }
                }

                // 3. Si es nota de crédito
                if ($refMov === 'nota_credito' || strpos($descMov, 'Nota de crédito') !== false) {
                    @$conn->query("UPDATE balmanz_notas_credito SET estado = 'anulada' WHERE id_movimiento_caja = $idMov");
                }

                // 4. Actualizar movimiento de caja a 'anulado'
                $motivoSql = $conn->real_escape_string($motivo);
                $nombreUsuarioSql = $conn->real_escape_string($nombreUsuario);
                $conn->query("UPDATE balmanz_movimientos_caja SET
                    estado = 'anulado',
                    anulado_at = NOW(),
                    anulado_por = $idUsuario,
                    anulado_por_nombre = '$nombreUsuarioSql',
                    motivo_anulacion = '$motivoSql',
                    observacion_control = CONCAT(COALESCE(observacion_control, ''), CASE WHEN COALESCE(observacion_control, '') = '' THEN '' ELSE ' | ' END, 'ANULADO por $nombreUsuarioSql: ', '$motivoSql')
                WHERE id_movimiento = $idMov");

                $conn->commit();

                $response['success'] = true;
                $response['data'] = [
                    'id_movimiento' => $idMov,
                    'estado' => 'anulado',
                    'motivo_anulacion' => $motivo,
                    'anulado_por_nombre' => $nombreUsuario,
                    'mensaje' => 'Movimiento anulado correctamente. Queda el registro como anulado y no sumará en el balance.'
                ];
            } catch (Exception $eAnula) {
                $conn->rollback();
                $response['error'] = 'Error al anular movimiento: ' . $eAnula->getMessage();
                http_response_code(500);
            }
            break;

        // ============== COBRO CUENTA CORRIENTE DESDE CAJERO ==============
        case 'cobro_cta_cte_cajero':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarColumnaLimiteSaldoDeudorClientesMysqli($conn);
            $payload      = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            $idTurnoCobro = (int)($payload['id_turno_caja'] ?? 0);
            $idCajeroCobro = (int)($payload['id_cajero'] ?? 0);
            $idClienteCobro = (int)($payload['id_cliente'] ?? 0);
            $idMetodoCobro  = (int)($payload['id_metodo_pago'] ?? 0);
            $montoCobro     = round((float)str_replace(',', '.', (string)($payload['monto'] ?? 0)), 2);
            $descCobro      = trim((string)($payload['descripcion'] ?? ''));

            // Procesar sub-transferencias si se enviaron desglosadas (modo individual)
            $rawSubs = is_array($payload['subtransferencias'] ?? null) ? $payload['subtransferencias'] : [];
            $listSub = [];
            foreach ($rawSubs as $sItm) {
                $mSub = round((float)str_replace(',', '.', (string)($sItm['monto'] ?? 0)), 2);
                if ($mSub > 0) {
                    $listSub[] = [
                        'monto' => $mSub,
                        'nro_comprobante' => trim((string)($sItm['nro_comprobante'] ?? $sItm['comprobante'] ?? '')),
                        'banco_origen' => trim((string)($sItm['banco_origen'] ?? $sItm['banco'] ?? ''))
                    ];
                }
            }
            if (!empty($listSub)) {
                $sumSub = array_sum(array_column($listSub, 'monto'));
                if ($montoCobro <= 0 || abs($montoCobro - $sumSub) > 0.01) {
                    $montoCobro = round($sumSub, 2);
                }
            }

            // Procesar arreglo múltiple de pagos si fue enviado
            $rawPagos = is_array($payload['pagos'] ?? null) ? $payload['pagos'] : [];
            $pagosItems = [];
            if (!empty($rawPagos)) {
                foreach ($rawPagos as $pItm) {
                    $montoItm = round((float)str_replace(',', '.', (string)($pItm['monto'] ?? 0)), 2);
                    $idMetodoItm = (int)($pItm['id_metodo_pago'] ?? 0);
                    $refItm = trim((string)($pItm['referencia'] ?? ''));
                    $rawSubsItm = is_array($pItm['subtransferencias'] ?? null) ? $pItm['subtransferencias'] : [];
                    $listSubItm = [];
                    foreach ($rawSubsItm as $sItm) {
                        $mSub = round((float)str_replace(',', '.', (string)($sItm['monto'] ?? 0)), 2);
                        if ($mSub > 0) {
                            $listSubItm[] = [
                                'monto' => $mSub,
                                'nro_comprobante' => trim((string)($sItm['nro_comprobante'] ?? $sItm['comprobante'] ?? '')),
                                'banco_origen' => trim((string)($sItm['banco_origen'] ?? $sItm['banco'] ?? ''))
                            ];
                        }
                    }
                    if (!empty($listSubItm)) {
                        $sumSub = array_sum(array_column($listSubItm, 'monto'));
                        if ($montoItm <= 0 || abs($montoItm - $sumSub) > 0.01) {
                            $montoItm = round($sumSub, 2);
                        }
                    }
                    if ($montoItm > 0) {
                        $pagosItems[] = [
                            'id_metodo_pago' => $idMetodoItm,
                            'monto' => $montoItm,
                            'referencia' => $refItm,
                            'subtransferencias' => $listSubItm
                        ];
                    }
                }
            } else {
                if ($montoCobro > 0) {
                    $pagosItems[] = [
                        'id_metodo_pago' => $idMetodoCobro,
                        'monto' => $montoCobro,
                        'referencia' => '',
                        'subtransferencias' => $listSub
                    ];
                }
            }

            $montoCobroTotal = round(array_sum(array_column($pagosItems, 'monto')), 2);

            if ($idTurnoCobro <= 0 || $idCajeroCobro <= 0 || $idClienteCobro <= 0 || $montoCobroTotal <= 0) {
                $response['error'] = 'id_turno_caja, id_cajero, id_cliente y monto son requeridos';
                http_response_code(400);
                break;
            }

            // Validar turno abierto del cajero
            $turnoCobroRes = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoCobro AND estado='abierto' AND id_cajero = $idCajeroCobro AND COALESCE(tipo_turno,'cajero')='cajero' LIMIT 1");
            if (!$turnoCobroRes || $turnoCobroRes->num_rows === 0) {
                $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                http_response_code(409);
                break;
            }

            // Prevenir duplicados por doble click
            $montoCobSqlCheck = number_format($montoCobroTotal, 2, '.', '');
            $chkDupCob = $conn->query("SELECT id_movimiento, created_at FROM balmanz_movimientos_caja 
                WHERE id_turno_caja = $idTurnoCobro 
                  AND id_cajero = $idCajeroCobro 
                  AND referencia = 'cobro_cta_cte' 
                  AND monto = $montoCobSqlCheck 
                  AND descripcion LIKE 'Cobro cta.cte. cliente #$idClienteCobro%' 
                  AND created_at >= NOW() - INTERVAL 10 SECOND 
                ORDER BY id_movimiento DESC LIMIT 1");
            if ($chkDupCob && $chkDupCob->num_rows > 0) {
                $dupRow = $chkDupCob->fetch_assoc();
                $resCliCur = $conn->query("SELECT nombre, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idClienteCobro LIMIT 1");
                $rowCliCur = $resCliCur ? $resCliCur->fetch_assoc() : ['nombre' => '', 'saldoCtaCte' => 0];
                $response['success'] = true;
                $response['data'] = [
                    'id_movimiento'   => (int)$dupRow['id_movimiento'],
                    'id_cliente'      => $idClienteCobro,
                    'nombre_cliente'  => $rowCliCur['nombre'] ?? '',
                    'saldo_anterior'  => (float)($rowCliCur['saldoCtaCte'] ?? 0),
                    'saldo_nuevo'     => (float)($rowCliCur['saldoCtaCte'] ?? 0),
                    'monto'           => $montoCobroTotal,
                    'mensaje'         => 'Cobro ya registrado previamente'
                ];
                break;
            }

            // Obtener cliente con bloqueo
            $conn->begin_transaction();
            try {
                $resCliente = $conn->query("SELECT idCliente, nombre, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM clientes WHERE idCliente = $idClienteCobro LIMIT 1 FOR UPDATE");
                if (!$resCliente || $resCliente->num_rows === 0) {
                    throw new Exception('Cliente no encontrado');
                }
                $rowCliente = $resCliente->fetch_assoc();
                if ((int)($rowCliente['ctaCte'] ?? 0) !== 1) {
                    throw new Exception('El cliente no tiene cuenta corriente activa');
                }

                $saldoAnterior = round((float)($rowCliente['saldoCtaCte'] ?? 0), 2);
                $saldoNuevo    = round($saldoAnterior - $montoCobroTotal, 2);
                $saldoNuevoSql = number_format($saldoNuevo, 2, '.', '');

                // Reducir saldo total deudor del cliente
                $conn->query("UPDATE clientes SET saldoCtaCte = $saldoNuevoSql WHERE idCliente = $idClienteCobro");

                // Datos del cajero
                asegurarTablasSubtransferenciasMysqli($conn);
                $nombreCajeroCob = 'Cajero';
                $nombreCajeroRes = $conn->query("SELECT nombre_cajero FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoCobro LIMIT 1");
                if ($nombreCajeroRes && $nombreCajeroRes->num_rows > 0) {
                    $valNom = trim((string)($nombreCajeroRes->fetch_assoc()['nombre_cajero'] ?? ''));
                    if ($valNom !== '') {
                        $nombreCajeroCob = $valNom;
                    }
                }
                if ($nombreCajeroCob === 'Cajero') {
                    $rNomCaj = @$conn->query("SELECT nombre FROM usuario WHERE idUsuario = $idCajeroCobro LIMIT 1");
                    if ($rNomCaj && $rNomCaj->num_rows > 0) {
                        $valNom2 = trim((string)($rNomCaj->fetch_assoc()['nombre'] ?? ''));
                        if ($valNom2 !== '') {
                            $nombreCajeroCob = $valNom2;
                        }
                    }
                }
                $nombreCajeroSql = $conn->real_escape_string($nombreCajeroCob);
                $nombreClienteCobro = trim((string)($rowCliente['nombre'] ?? 'Cliente'));

                // Cache de métodos de pago activos
                $resMetodos = $conn->query("SELECT id_metodo_pago, codigo, nombre FROM balmanz_metodos_pago WHERE activo = 1");
                $mapMetodos = [];
                $idMetodoEfectivo = 0;
                if ($resMetodos) {
                    while ($mRow = $resMetodos->fetch_assoc()) {
                        $mapMetodos[(int)$mRow['id_metodo_pago']] = $mRow;
                        if (strtolower(trim((string)$mRow['codigo'])) === 'efectivo') {
                            $idMetodoEfectivo = (int)$mRow['id_metodo_pago'];
                        }
                    }
                }

                $idsMovimientos = [];
                $pagosRegistrados = [];

                foreach ($pagosItems as &$pItem) {
                    $idMetodoItem = (int)($pItem['id_metodo_pago'] ?? 0);
                    $montoItem = (float)$pItem['monto'];
                    $montoItemSql = number_format($montoItem, 2, '.', '');
                    $refItem = trim((string)($pItem['referencia'] ?? ''));

                    $metodoInfo = $mapMetodos[$idMetodoItem] ?? null;
                    // Evitar cuenta corriente para cobro de cuenta corriente
                    if ($metodoInfo && in_array(strtolower(trim((string)$metodoInfo['codigo'])), ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true)) {
                        $metodoInfo = null;
                    }
                    if (!$metodoInfo && $idMetodoEfectivo > 0) {
                        $metodoInfo = $mapMetodos[$idMetodoEfectivo] ?? null;
                        $idMetodoItem = $idMetodoEfectivo;
                    }

                    $metodoNombreCobro = (string)($metodoInfo['nombre'] ?? 'Efectivo');
                    $codigoMetodoCobro = strtolower(trim((string)($metodoInfo['codigo'] ?? 'efectivo')));
                    $metodoIdSql = $idMetodoItem > 0 ? $idMetodoItem : ($idMetodoEfectivo > 0 ? $idMetodoEfectivo : 'NULL');

                    $listSubItm = $pItem['subtransferencias'] ?? [];
                    $subJsonItm = !empty($listSubItm) ? json_encode($listSubItm, JSON_UNESCAPED_UNICODE) : null;
                    $subJsonSqlItm = $subJsonItm !== null ? ("'" . $conn->real_escape_string($subJsonItm) . "'") : 'NULL';

                    $descAutoCtaCte = 'Cobro cta.cte. cliente #' . $idClienteCobro . ' ' . $nombreClienteCobro;
                    if ($descCobro !== '') {
                        $descAutoCtaCte .= ' - ' . $descCobro;
                    }
                    if ($refItem !== '') {
                        $descAutoCtaCte .= ' (Ref: ' . $refItem . ')';
                    }
                    $descAutoCtaCteEsc = $conn->real_escape_string($descAutoCtaCte);

                    // Insertar movimiento de caja individual por método
                    $conn->query("INSERT INTO balmanz_movimientos_caja
                        (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, subtransferencias_json, estado)
                        VALUES ($idTurnoCobro, $idCajeroCobro, 'ingreso', $metodoIdSql, $montoItemSql,
                                'cobro_cta_cte', '$descAutoCtaCteEsc', $subJsonSqlItm, 'confirmado')");
                    $idMovCobro = (int)$conn->insert_id;
                    $idsMovimientos[] = $idMovCobro;

                    // Insertar en cobros_clientes
                    $conn->query("INSERT INTO cobros_clientes (idCliente, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin, subtransferencias_json, estado)
                        VALUES ($idClienteCobro, $montoItemSql, '$descAutoCtaCteEsc', '$metodoNombreCobro', $idCajeroCobro, '$nombreCajeroSql', $idTurnoCobro, $subJsonSqlItm, 'activo')");
                    $idCobroCli = (int)$conn->insert_id;

                    if ($idCobroCli > 0 && !empty($listSubItm)) {
                        foreach ($listSubItm as $sItem) {
                            $mSubSql = number_format((float)$sItem['monto'], 2, '.', '');
                            $compSql = $conn->real_escape_string((string)$sItem['nro_comprobante']);
                            $bancSql = $conn->real_escape_string((string)$sItem['banco_origen']);
                            $conn->query("INSERT INTO cobros_clientes_subtransferencias (idCobro, monto, nro_comprobante, banco_origen) VALUES ($idCobroCli, $mSubSql, '$compSql', '$bancSql')");
                        }
                    }

                    // Insertar en ctacte como Haber
                    $conceptoCta = 'Cobro cuenta corriente';
                    if ($descCobro !== '') {
                        $conceptoCta .= ' - ' . $descCobro;
                    }
                    if ($refItem !== '') {
                        $conceptoCta .= ' (Ref: ' . $refItem . ')';
                    }
                    $referenciaCta = $idMovCobro > 0 ? ('MCJ-' . $idMovCobro) : 'cobro_cta_cte';
                    registrarMovimientoCtaCteMysqli($conn, $idClienteCobro, 0, $montoItem, $conceptoCta . ' [' . $metodoNombreCobro . ']', 'cobro_cajero', $referenciaCta);

                    registrarArcaPendienteCobroCtaCteMysqli(
                        $conn,
                        $idClienteCobro,
                        $idCajeroCobro,
                        $montoItem,
                        $codigoMetodoCobro,
                        $metodoNombreCobro,
                        $referenciaCta
                    );

                    $pagosRegistrados[] = [
                        'id_movimiento'    => $idMovCobro,
                        'id_metodo_pago'   => $idMetodoItem,
                        'metodo_nombre'    => $metodoNombreCobro,
                        'codigo'           => $codigoMetodoCobro,
                        'monto'            => $montoItem,
                        'referencia'       => $refItem,
                        'subtransferencias'=> $listSubItm
                    ];
                }
                unset($pItem);

                $conn->commit();

                $primerMov = !empty($idsMovimientos) ? $idsMovimientos[0] : 0;
                $metodoResumen = count($pagosRegistrados) === 1 ? $pagosRegistrados[0]['metodo_nombre'] : 'Varios métodos';
                $subResumen = (count($pagosRegistrados) === 1) ? ($pagosRegistrados[0]['subtransferencias'] ?? []) : [];

                $response['success'] = true;
                $response['data'] = [
                    'id_movimiento'   => $primerMov,
                    'id_movimientos'  => $idsMovimientos,
                    'id_cliente'      => $idClienteCobro,
                    'nombre_cliente'  => $rowCliente['nombre'] ?? '',
                    'saldo_anterior'  => $saldoAnterior,
                    'saldo_nuevo'     => $saldoNuevo,
                    'monto'           => $montoCobroTotal,
                    'metodo_nombre'   => $metodoResumen,
                    'pagos'           => $pagosRegistrados,
                    'subtransferencias'=> $subResumen,
                    'mensaje'         => 'Cobro registrado correctamente'
                ];
            } catch (Exception $eCobro) {
                $conn->rollback();
                $response['error'] = $eCobro->getMessage();
                http_response_code(409);
            }
            break;

        // ============== PAGO A PROVEEDOR DESDE CAJERO ==============
        case 'pago_proveedor_cajero':
            asegurarTablaMovimientosCajaMysqli($conn);
            asegurarCtaCteProveedoresMysqli($conn);
            asegurarTablaPagosProveedoresMysqli($conn);
            $payload      = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) {
                $payload = [];
            }
            $idTurnoPago = (int)($payload['id_turno_caja'] ?? 0);
            $idCajeroPago = (int)($payload['id_cajero'] ?? 0);
            $idProveedorPago = (int)($payload['id_proveedor'] ?? $payload['idProveedor'] ?? 0);
            $idMetodoPagoProv  = (int)($payload['id_metodo_pago'] ?? 0);
            $montoPagoProv     = round((float)str_replace(',', '.', (string)($payload['monto'] ?? 0)), 2);
            $descPagoProv      = trim((string)($payload['descripcion'] ?? $payload['concepto'] ?? ''));
            $nombreCajeroPago  = trim((string)($payload['nombre_cajero'] ?? ''));

            // Sub-transferencias legacy
            $rawSubsP = is_array($payload['subtransferencias'] ?? null) ? $payload['subtransferencias'] : [];
            $listSubP = [];
            foreach ($rawSubsP as $sItm) {
                $mSub = round((float)str_replace(',', '.', (string)($sItm['monto'] ?? 0)), 2);
                if ($mSub > 0) {
                    $listSubP[] = [
                        'monto' => $mSub,
                        'nro_comprobante' => trim((string)($sItm['nro_comprobante'] ?? $sItm['comprobante'] ?? '')),
                        'banco_origen' => trim((string)($sItm['banco_origen'] ?? $sItm['banco'] ?? ''))
                    ];
                }
            }
            if (!empty($listSubP)) {
                $sumSubP = array_sum(array_column($listSubP, 'monto'));
                if ($montoPagoProv <= 0 || abs($montoPagoProv - $sumSubP) > 0.01) {
                    $montoPagoProv = round($sumSubP, 2);
                }
            }

            // Procesar arreglo múltiple de pagos si fue enviado
            $rawPagosProv = is_array($payload['pagos'] ?? null) ? $payload['pagos'] : [];
            $pagosProvItems = [];
            if (!empty($rawPagosProv)) {
                foreach ($rawPagosProv as $pItm) {
                    $montoItm = round((float)str_replace(',', '.', (string)($pItm['monto'] ?? 0)), 2);
                    $idMetodoItm = (int)($pItm['id_metodo_pago'] ?? 0);
                    $refItm = trim((string)($pItm['referencia'] ?? ''));
                    $rawSubsItm = is_array($pItm['subtransferencias'] ?? null) ? $pItm['subtransferencias'] : [];
                    $listSubItm = [];
                    foreach ($rawSubsItm as $sItm) {
                        $mSub = round((float)str_replace(',', '.', (string)($sItm['monto'] ?? 0)), 2);
                        if ($mSub > 0) {
                            $listSubItm[] = [
                                'monto' => $mSub,
                                'nro_comprobante' => trim((string)($sItm['nro_comprobante'] ?? $sItm['comprobante'] ?? '')),
                                'banco_origen' => trim((string)($sItm['banco_origen'] ?? $sItm['banco'] ?? ''))
                            ];
                        }
                    }
                    if (!empty($listSubItm)) {
                        $sumSub = array_sum(array_column($listSubItm, 'monto'));
                        if ($montoItm <= 0 || abs($montoItm - $sumSub) > 0.01) {
                            $montoItm = round($sumSub, 2);
                        }
                    }
                    if ($montoItm > 0) {
                        $pagosProvItems[] = [
                            'id_metodo_pago' => $idMetodoItm,
                            'monto' => $montoItm,
                            'referencia' => $refItm,
                            'subtransferencias' => $listSubItm
                        ];
                    }
                }
            } else {
                if ($montoPagoProv > 0) {
                    $pagosProvItems[] = [
                        'id_metodo_pago' => $idMetodoPagoProv,
                        'monto' => $montoPagoProv,
                        'referencia' => '',
                        'subtransferencias' => $listSubP
                    ];
                }
            }

            $montoPagoTotal = round(array_sum(array_column($pagosProvItems, 'monto')), 2);

            if ($idTurnoPago <= 0 || $idCajeroPago <= 0 || $idProveedorPago <= 0 || $montoPagoTotal <= 0) {
                $response['error'] = 'id_turno_caja, id_cajero, id_proveedor y monto son requeridos';
                http_response_code(400);
                break;
            }

            $turnoPagoRes = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoPago AND estado='abierto' AND id_cajero = $idCajeroPago AND COALESCE(tipo_turno,'cajero')='cajero' LIMIT 1");
            if (!$turnoPagoRes || $turnoPagoRes->num_rows === 0) {
                $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                http_response_code(409);
                break;
            }

            // Prevenir duplicados por doble click
            $montoPagoSqlCheck = number_format($montoPagoTotal, 2, '.', '');
            $chkDupPago = $conn->query("SELECT id_movimiento, created_at FROM balmanz_movimientos_caja 
                WHERE id_turno_caja = $idTurnoPago 
                  AND id_cajero = $idCajeroPago 
                  AND referencia = 'pago_proveedor' 
                  AND monto = $montoPagoSqlCheck 
                  AND descripcion LIKE 'Pago cta.cte. proveedor #$idProveedorPago%' 
                  AND created_at >= NOW() - INTERVAL 10 SECOND 
                ORDER BY id_movimiento DESC LIMIT 1");
            if ($chkDupPago && $chkDupPago->num_rows > 0) {
                $dupRowP = $chkDupPago->fetch_assoc();
                $resProvCur = $conn->query("SELECT nombre, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM proveedores WHERE idProveedor = $idProveedorPago LIMIT 1");
                $rowProvCur = $resProvCur ? $resProvCur->fetch_assoc() : ['nombre' => '', 'saldoCtaCte' => 0];
                $response['success'] = true;
                $response['data'] = [
                    'id_movimiento'   => (int)$dupRowP['id_movimiento'],
                    'id_proveedor'    => $idProveedorPago,
                    'nombre_proveedor'=> $rowProvCur['nombre'] ?? '',
                    'saldo_anterior'  => (float)($rowProvCur['saldoCtaCte'] ?? 0),
                    'saldo_nuevo'     => (float)($rowProvCur['saldoCtaCte'] ?? 0),
                    'monto'           => $montoPagoTotal,
                    'mensaje'         => 'Pago ya registrado previamente'
                ];
                break;
            }

            $conn->begin_transaction();
            try {
                $resProvPago = $conn->query("SELECT idProveedor, nombre, activo, COALESCE(ctaCte,0) AS ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte FROM proveedores WHERE idProveedor = $idProveedorPago LIMIT 1 FOR UPDATE");
                if (!$resProvPago || $resProvPago->num_rows === 0) {
                    throw new Exception('Proveedor no encontrado');
                }
                $rowProvPago = $resProvPago->fetch_assoc();
                if ((int)($rowProvPago['activo'] ?? 1) !== 1) {
                    throw new Exception('El proveedor no está activo');
                }

                $saldoAnteriorProv = round((float)($rowProvPago['saldoCtaCte'] ?? 0), 2);
                $saldoNuevoProv    = round($saldoAnteriorProv + $montoPagoTotal, 2);
                $saldoNuevoProvSql = number_format($saldoNuevoProv, 2, '.', '');
                $conn->query("UPDATE proveedores SET saldoCtaCte = $saldoNuevoProvSql WHERE idProveedor = $idProveedorPago");

                if ($nombreCajeroPago === '') {
                    $rNomCaj = $conn->query("SELECT nombre FROM usuario WHERE idUsuario = $idCajeroPago LIMIT 1");
                    if ($rNomCaj && $rNomCaj->num_rows > 0) {
                        $nombreCajeroPago = trim((string)($rNomCaj->fetch_assoc()['nombre'] ?? ''));
                    }
                }

                $nombreUsrSql = $conn->real_escape_string($nombreCajeroPago !== '' ? $nombreCajeroPago : 'Cajero');
                $nombreProvPago = trim((string)($rowProvPago['nombre'] ?? 'Proveedor'));
                $conceptoBase = $descPagoProv !== '' ? $descPagoProv : ('Pago a proveedor #' . $idProveedorPago . ' ' . $nombreProvPago);

                // Cache de métodos de pago
                $resMetodos = $conn->query("SELECT id_metodo_pago, codigo, nombre FROM balmanz_metodos_pago WHERE activo = 1");
                $mapMetodos = [];
                $idMetodoEfectivo = 0;
                if ($resMetodos) {
                    while ($mRow = $resMetodos->fetch_assoc()) {
                        $mapMetodos[(int)$mRow['id_metodo_pago']] = $mRow;
                        if (strtolower(trim((string)$mRow['codigo'])) === 'efectivo') {
                            $idMetodoEfectivo = (int)$mRow['id_metodo_pago'];
                        }
                    }
                }

                asegurarTablasSubtransferenciasMysqli($conn);
                $idsMovimientosProv = [];
                $pagosProvRegistrados = [];

                foreach ($pagosProvItems as &$pItem) {
                    $idMetodoItem = (int)($pItem['id_metodo_pago'] ?? 0);
                    $montoItem = (float)$pItem['monto'];
                    $montoItemSql = number_format($montoItem, 2, '.', '');
                    $refItem = trim((string)($pItem['referencia'] ?? ''));

                    $metodoInfo = $mapMetodos[$idMetodoItem] ?? null;
                    if ($metodoInfo && in_array(strtolower(trim((string)$metodoInfo['codigo'])), ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true)) {
                        $metodoInfo = null;
                    }
                    if (!$metodoInfo && $idMetodoEfectivo > 0) {
                        $metodoInfo = $mapMetodos[$idMetodoEfectivo] ?? null;
                        $idMetodoItem = $idMetodoEfectivo;
                    }

                    $metodoNombrePago = (string)($metodoInfo['nombre'] ?? 'Efectivo');
                    $codigoMetodoPago = strtolower(trim((string)($metodoInfo['codigo'] ?? 'efectivo')));
                    $metodoIdSqlPago = $idMetodoItem > 0 ? $idMetodoItem : ($idMetodoEfectivo > 0 ? $idMetodoEfectivo : 'NULL');

                    $listSubItm = $pItem['subtransferencias'] ?? [];
                    $subJsonItm = !empty($listSubItm) ? json_encode($listSubItm, JSON_UNESCAPED_UNICODE) : null;
                    $subJsonSqlItm = $subJsonItm !== null ? ("'" . $conn->real_escape_string($subJsonItm) . "'") : 'NULL';

                    $descAutoPago = 'Pago proveedor #' . $idProveedorPago . ' ' . $nombreProvPago;
                    if ($descPagoProv !== '') {
                        $descAutoPago .= ' - ' . $descPagoProv;
                    }
                    if ($refItem !== '') {
                        $descAutoPago .= ' (Ref: ' . $refItem . ')';
                    }
                    $descAutoPagoEsc = $conn->real_escape_string($descAutoPago);

                    $conn->query("INSERT INTO balmanz_movimientos_caja
                        (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, subtransferencias_json, estado)
                        VALUES ($idTurnoPago, $idCajeroPago, 'egreso', $metodoIdSqlPago, $montoItemSql,
                                'pago_proveedor', '$descAutoPagoEsc', $subJsonSqlItm, 'confirmado')");
                    $idMovPagoProv = (int)$conn->insert_id;
                    $idsMovimientosProv[] = $idMovPagoProv;

                    $conceptoCtaProv = $conceptoBase . ' [' . $metodoNombrePago . ']';
                    if ($refItem !== '') {
                        $conceptoCtaProv .= ' (Ref: ' . $refItem . ')';
                    }
                    $conceptoCtaProvSql = $conn->real_escape_string($conceptoCtaProv);
                    $conn->query("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario)
                        VALUES ($idProveedorPago, 0, $montoItemSql, '$conceptoCtaProvSql', $idCajeroPago)");

                    $conceptoPagoSql = $conn->real_escape_string($conceptoBase . ($refItem !== '' ? ' (Ref: ' . $refItem . ')' : ''));
                    $metodoPagoSql = $conn->real_escape_string($metodoNombrePago);
                    $idMovPagoSql = $idMovPagoProv > 0 ? (string)$idMovPagoProv : 'NULL';
                    $conn->query("INSERT INTO pagos_proveedores
                        (idProveedor, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_caja, id_movimiento_caja, subtransferencias_json)
                        VALUES ($idProveedorPago, $montoItemSql, '$conceptoPagoSql', '$metodoPagoSql', $idCajeroPago, '$nombreUsrSql', $idTurnoPago, $idMovPagoSql, $subJsonSqlItm)");
                    $idPagoProvCli = (int)$conn->insert_id;

                    if ($idPagoProvCli > 0 && !empty($listSubItm)) {
                        foreach ($listSubItm as $sItem) {
                            $mSubSql = number_format((float)$sItem['monto'], 2, '.', '');
                            $compSql = $conn->real_escape_string((string)$sItem['nro_comprobante']);
                            $bancSql = $conn->real_escape_string((string)$sItem['banco_origen']);
                            $conn->query("INSERT INTO pagos_proveedores_subtransferencias (idPago, monto, nro_comprobante, banco_origen) VALUES ($idPagoProvCli, $mSubSql, '$compSql', '$bancSql')");
                        }
                    }

                    $pagosProvRegistrados[] = [
                        'id_movimiento'    => $idMovPagoProv,
                        'id_metodo_pago'   => $idMetodoItem,
                        'metodo_nombre'    => $metodoNombrePago,
                        'codigo'           => $codigoMetodoPago,
                        'monto'            => $montoItem,
                        'referencia'       => $refItem,
                        'subtransferencias'=> $listSubItm
                    ];
                }
                unset($pItem);

                $conn->commit();

                $primerMovProv = !empty($idsMovimientosProv) ? $idsMovimientosProv[0] : 0;
                $metodoResumenProv = count($pagosProvRegistrados) === 1 ? $pagosProvRegistrados[0]['metodo_nombre'] : 'Varios métodos';
                $subResumenProv = (count($pagosProvRegistrados) === 1) ? ($pagosProvRegistrados[0]['subtransferencias'] ?? []) : [];

                $response['success'] = true;
                $response['data'] = [
                    'id_movimiento'    => $primerMovProv,
                    'id_movimientos'   => $idsMovimientosProv,
                    'id_proveedor'     => $idProveedorPago,
                    'nombre_proveedor' => $nombreProvPago,
                    'saldo_anterior'   => $saldoAnteriorProv,
                    'saldo_nuevo'      => $saldoNuevoProv,
                    'monto'            => $montoPagoTotal,
                    'metodo_nombre'    => $metodoResumenProv,
                    'pagos'            => $pagosProvRegistrados,
                    'subtransferencias'=> $subResumenProv,
                    'mensaje'          => 'Pago a proveedor registrado',
                ];
            } catch (Exception $ePagoProv) {
                $conn->rollback();
                $response['error'] = $ePagoProv->getMessage();
                http_response_code(409);
            }
            break;

        // ============== CANCELAR CARRITO ==============
        case 'cancelar_carrito':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigoVendedorInput = normalizarCodigoVendedorSimple(trim($payload['codigo_vendedor'] ?? ''));
            $codigoVendedor = $conn->real_escape_string($codigoVendedorInput);
            $anuladorCodigo = $codigoVendedor !== '' ? $codigoVendedor : 'SISTEMA';
            $anuladorNombre = 'Cancelacion general';
            if ($codigoVendedor !== '') {
                $whereCancel = whereCodigoVendedorSql($conn, 'codigo', $codigoVendedorInput);
                $vendorResult = $conn->query("SELECT nombre FROM balmanz_vendedores WHERE $whereCancel LIMIT 1");
                if ($vendorResult->num_rows > 0) {
                    $vendorData = $vendorResult->fetch_assoc();
                    $anuladorNombre = $conn->real_escape_string($vendorData['nombre']);
                }
            }

            $whereVendedor = '';
            if ($codigoVendedorInput !== '') {
                $whereCodigoCancelar = whereCodigoVendedorSql($conn, 'codigo_vendedor', $codigoVendedorInput);
                $whereVendedor = $whereCodigoCancelar !== '' ? " AND $whereCodigoCancelar" : '';
            }
            if ($conn->query("UPDATE balmanz_carrito_actual SET estado = 'anulado', anulado_at = NOW(), anulado_por_codigo = '$anuladorCodigo', anulado_por_nombre = '$anuladorNombre' WHERE estado = 'activo'$whereVendedor")) {
                $response['success'] = true;
                $response['data'] = [
                    'message' => 'Carrito cancelado',
                    'carrito' => obtenerCarritoCentral($conn, $codigoVendedor),
                ];
            } else {
                $response['error'] = 'Error al cancelar';
                http_response_code(500);
            }
            break;

        case 'prep_pedidos_obtener':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $response['success'] = true;
                $response['data'] = pedidosPrepObtenerActivos($pdo);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(500);
            }
            break;

        case 'prep_pedidos_cambiar_estado':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            $payloadPrep = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadPrep)) {
                $payloadPrep = $_POST;
            }
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $idPedidoPrep = (int)($payloadPrep['idPedidoPrep'] ?? 0);
                $estado = (string)($payloadPrep['estado'] ?? '');
                $response['success'] = true;
                $response['data'] = pedidosPrepCambiarEstado($pdo, $idPedidoPrep, $estado);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_actualizar_cantidad':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            $payloadPrep = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadPrep)) {
                $payloadPrep = $_POST;
            }
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $idPedidoPrep = (int)($payloadPrep['idPedidoPrep'] ?? 0);
                $idDetalle = (int)($payloadPrep['idDetalle'] ?? 0);
                $cantidad = (float)($payloadPrep['cantidad'] ?? 0);
                $idUnidad = array_key_exists('idUnidad', $payloadPrep) ? (int)$payloadPrep['idUnidad'] : null;
                $response['success'] = true;
                $response['data'] = pedidosPrepActualizarCantidad($pdo, $idPedidoPrep, $idDetalle, $cantidad, $idUnidad);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_marcar_sin_stock':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            $payloadPrep = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadPrep)) {
                $payloadPrep = $_POST;
            }
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $idPedidoPrep = (int)($payloadPrep['idPedidoPrep'] ?? 0);
                $idDetalle = (int)($payloadPrep['idDetalle'] ?? 0);
                $response['success'] = true;
                $response['data'] = pedidosPrepMarcarSinStock($pdo, $idPedidoPrep, $idDetalle);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_cancelar':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            $payloadPrep = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadPrep)) {
                $payloadPrep = $_POST;
            }
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $idPedidoPrep = (int)($payloadPrep['idPedidoPrep'] ?? 0);
                $response['success'] = true;
                $response['data'] = pedidosPrepCancelar($pdo, $idPedidoPrep);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_reactivar':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            $payloadPrep = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadPrep)) {
                $payloadPrep = $_POST;
            }
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $idPedidoPrep = (int)($payloadPrep['idPedidoPrep'] ?? 0);
                $response['success'] = true;
                $response['data'] = pedidosPrepReactivar($pdo, $idPedidoPrep);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'prep_pedidos_obtener_cancelados':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $response['success'] = true;
                $response['data'] = pedidosPrepObtenerCancelados($pdo);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(500);
            }
            break;

        case 'prep_pedidos_panel':
            require_once __DIR__ . '/sistema/clases/conexion.php';
            require_once __DIR__ . '/sistema/clases/pedidosPreparacion.php';
            try {
                pedidosPrepAsegurarEsquema($pdo);
                $limite = max(10, min(100, (int)($_GET['limite'] ?? $_POST['limite'] ?? 50)));
                $response['success'] = true;
                $response['data'] = pedidosPrepObtenerPanelCocina($pdo, $limite);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(500);
            }
            break;

        case 'turnero_estado':
            $response['success'] = true;
            $response['data'] = obtenerEstadoTurneroMysqli($conn);
            break;

        case 'turnero_guardar_config':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = [
                    'config' => guardarConfigTurneroMysqli($conn, $payloadTurnero),
                    'estado' => obtenerEstadoTurneroMysqli($conn),
                ];
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_llamar':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $ventanilla = (int)($payloadTurnero['ventanilla'] ?? 0);
            $numero = (int)($payloadTurnero['numero'] ?? 0);
            try {
                $response['success'] = true;
                $response['data'] = registrarLlamadoTurneroMysqli($conn, $ventanilla, $numero, 'llamar', false);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_siguiente':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $ventanilla = (int)($payloadTurnero['ventanilla'] ?? 0);
            $balanzaNumero = (int)($payloadTurnero['balanza'] ?? $payloadTurnero['balanza_numero'] ?? 0);
            if ($ventanilla <= 0 && $balanzaNumero > 0) {
                $ventanilla = resolverVentanillaDesdeBalanza($balanzaNumero);
            }
            try {
                $response['success'] = true;
                $response['data'] = llamarSiguienteTurneroMysqli($conn, $ventanilla);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_repetir':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $ventanilla = (int)($payloadTurnero['ventanilla'] ?? 0);
            try {
                $response['success'] = true;
                $response['data'] = repetirLlamadoTurneroMysqli($conn, $ventanilla);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_limpiar':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $ventanilla = (int)($payloadTurnero['ventanilla'] ?? 0);
            try {
                $response['success'] = true;
                $response['data'] = limpiarVentanillaTurneroMysqli($conn, $ventanilla);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_nuevo_rollo':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = [];
            }
            try {
                $response['success'] = true;
                $response['data'] = nuevoRolloTurneroMysqli($conn, $payloadTurnero);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'turnero_guardar_ventanilla':
            $payloadTurnero = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payloadTurnero)) {
                $payloadTurnero = $_POST;
            }
            $ventanilla = (int)($payloadTurnero['ventanilla'] ?? 0);
            $nombre = trim((string)($payloadTurnero['nombre'] ?? ''));
            try {
                $response['success'] = true;
                $response['data'] = guardarNombreVentanillaTurneroMysqli($conn, $ventanilla, $nombre);
            } catch (Throwable $e) {
                $response['error'] = $e->getMessage();
                http_response_code(400);
            }
            break;

        case 'lista_precios':
            asegurarColumnaProductoTvMysqli($conn);
            $tvActual = resolverTvSolicitadaMysqli($conn, $_GET['tv_id'] ?? '');
            $tvIdActual = (string)$tvActual['id_tv'];
            $cfgLp = loadBalmanzConfig();
            $cfgTvEfectiva = obtenerConfigTvEfectiva($cfgLp, $tvIdActual);
            $idsTv = obtenerIdsProductoPorTvMysqli($conn, $tvIdActual);
            $idsDestTv = obtenerIdsDestacadosPorTv($tvIdActual);
            $labelsDestTv = obtenerEtiquetasDestacadosPorTv($tvIdActual);
            $precioModosTv = obtenerModosPrecioProductoPorTv($tvIdActual);
            $tieneFiltroExplicitoTv = tvTieneFiltroProductosExplicito($tvIdActual);
            $destSet = [];
            foreach ($idsDestTv as $idDestTv) {
                $idDestTv = (int)$idDestTv;
                if ($idDestTv > 0) {
                    $destSet[$idDestTv] = true;
                }
            }
            $whereTv = '';
            if (count($idsTv) > 0) {
                $idsSql = implode(',', array_map('intval', $idsTv));
                $whereTv = " AND p.idProducto IN ($idsSql)";
            } elseif ($tieneFiltroExplicitoTv) {
                $whereTv = " AND 1 = 0";
            } else {
                $whereTv = " AND COALESCE(p.en_tv, 0) = 1";
            }

            asegurarColumnaPrecioOfertaMysqli($conn);
                $sqlLP = "SELECT p.idProducto, p.codProd, p.nombre, p.precio, p.precioAnterior, p.precioMayorista, COALESCE(p.precioOferta,0) AS precioOferta,
                        COALESCE(p.precioMayorista1, 0) AS precioMayorista1,
                        COALESCE(p.precioMayorista2, 0) AS precioMayorista2,
                        COALESCE(p.precioMayorista3, 0) AS precioMayorista3,
                        p.destacado, p.en_tv, p.descripcionCorta, p.detalle, p.idUnidad, c.nombre AS categoria, u.nombre AS unidad_nombre, u.simbolo AS unidad_simbolo,
                             (SELECT pf.nombre FROM producto_foto pf WHERE pf.idProducto = p.idProducto ORDER BY pf.orden ASC, pf.idProductoFoto ASC LIMIT 1) AS foto_nombre
                      FROM productos p
                      LEFT JOIN (
                          SELECT pc.idProducto, MIN(pc.idCategoria) AS idCategoria
                          FROM producto_categoria pc
                          GROUP BY pc.idProducto
                      ) pcmap ON pcmap.idProducto = p.idProducto
                      LEFT JOIN categorias c ON c.idCategoria = pcmap.idCategoria
                      LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                      WHERE p.activo = 1 $whereTv
                      ORDER BY c.nombre, p.orden, p.nombre";
            $resLP = $conn->query($sqlLP);
            if (!$resLP) {
                $response['error'] = 'Error al consultar precios: ' . $conn->error;
                http_response_code(500);
                break;
            }
            $grupos = [];
            while ($rowLP = $resLP->fetch_assoc()) {
                $catDb = trim((string)($rowLP['categoria'] ?? ''));
                $catDesc = trim((string)($rowLP['descripcionCorta'] ?? ''));
                $catDetalle = trim((string)($rowLP['detalle'] ?? ''));
                $cat = $catDb !== '' ? $catDb : ($catDesc !== '' ? $catDesc : ($catDetalle !== '' ? $catDetalle : 'Sin categorÃƒÂ­a'));
                $idProductoLp = (int)($rowLP['idProducto'] ?? 0);
                $tvPrecioTramo = strtolower(trim((string)($precioModosTv[(string)$idProductoLp] ?? 'minorista')));
                if (!in_array($tvPrecioTramo, ['minorista', 'mayorista', 'mayorista1', 'mayorista2', 'mayorista3'], true)) {
                    $tvPrecioTramo = 'minorista';
                }
                $precioMinorista = (float)($rowLP['precio'] ?? 0);
                $precioMostrar = $precioMinorista;
                if ($tvPrecioTramo === 'mayorista') {
                    $precioCand = (float)($rowLP['precioMayorista'] ?? 0);
                    if ($precioCand > 0) {
                        $precioMostrar = $precioCand;
                    }
                } elseif ($tvPrecioTramo === 'mayorista1') {
                    $precioCand = (float)($rowLP['precioMayorista1'] ?? 0);
                    if ($precioCand > 0) {
                        $precioMostrar = $precioCand;
                    }
                } elseif ($tvPrecioTramo === 'mayorista2') {
                    $precioCand = (float)($rowLP['precioMayorista2'] ?? 0);
                    if ($precioCand > 0) {
                        $precioMostrar = $precioCand;
                    }
                } elseif ($tvPrecioTramo === 'mayorista3') {
                    $precioCand = (float)($rowLP['precioMayorista3'] ?? 0);
                    if ($precioCand > 0) {
                        $precioMostrar = $precioCand;
                    }
                }

                $precioOfertaLp = (float)($rowLP['precioOferta'] ?? 0);
                $esOferta = $precioOfertaLp > 0;
                $precioAnteriorMostrar = null;
                if ($esOferta) {
                    $precioAnteriorMostrar = $precioMostrar > $precioOfertaLp ? $precioMostrar : ((float)($rowLP['precioAnterior'] ?? 0) > $precioOfertaLp ? (float)$rowLP['precioAnterior'] : null);
                    $precioMostrar = $precioOfertaLp;
                } else {
                    $esOferta = ($tvPrecioTramo === 'minorista') &&
                            (float)($rowLP['precioAnterior'] ?? 0) > 0 &&
                            (float)($rowLP['precioAnterior']) > $precioMostrar;
                    if ($esOferta) {
                        $precioAnteriorMostrar = (float)$rowLP['precioAnterior'];
                    }
                }
                $idUnidad = (int)($rowLP['idUnidad'] ?? 0);
                $simboloUnidad = strtoupper(trim((string)($rowLP['unidad_simbolo'] ?? '')));
                if ($simboloUnidad === '') {
                    $simboloUnidad = ($idUnidad === 2) ? 'KG' : 'UN';
                }
                $unidadTipo = ($simboloUnidad === 'KG') ? 'kg' : 'unidad';
                $fotoNombre = trim((string)($rowLP['foto_nombre'] ?? ''));
                $fotoUrl = $fotoNombre !== '' ? rutaPublicaApp('producto_foto/' . rawurlencode($fotoNombre)) : null;
                $grupos[$cat][] = [
                    'codigo'         => (int)$rowLP['codProd'],
                    'nombre'         => (string)$rowLP['nombre'],
                    'precio'         => $precioMostrar,
                    'precio_anterior'=> $esOferta ? $precioAnteriorMostrar : null,
                    'descripcion'    => (string)($rowLP['descripcionCorta'] ?? ''),
                    'id_unidad'      => $idUnidad,
                    'unidad_nombre'  => (string)($rowLP['unidad_nombre'] ?? ''),
                    'unidad_simbolo' => $simboloUnidad,
                    'unidad_tipo'    => $unidadTipo,
                    'foto_url'       => $fotoUrl,
                    'en_tv'          => (bool)(int)($rowLP['en_tv'] ?? 0),
                    'destacado'      => !empty($destSet[(int)($rowLP['idProducto'] ?? 0)]),
                    'destacado_label'=> (string)($labelsDestTv[(string)((int)($rowLP['idProducto'] ?? 0))] ?? ''),
                    'oferta'         => $esOferta,
                ];
            }
            $response['success'] = true;
            $response['data'] = [
                'grupos' => $grupos,
                'config' => $cfgTvEfectiva,
                'tv' => $tvActual,
                'filtro' => (count($idsTv) > 0 || $tieneFiltroExplicitoTv) ? 'tv_productos' : 'en_tv_global',
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            break;

        case 'tv_noticias':
            $tvActualNoticias = resolverTvSolicitadaMysqli($conn, $_GET['tv_id'] ?? '');
            $cfgNoticias = obtenerConfigTvEfectiva(loadBalmanzConfig(), (string)$tvActualNoticias['id_tv']);
            $activoNoticias = !empty($cfgNoticias['tv_noticias_activo']);
            $cantidadNoticias = max(1, min(10, (int)($cfgNoticias['tv_noticias_cantidad'] ?? 4)));
            $fuenteNoticias = strtolower(trim((string)($cfgNoticias['tv_noticias_fuente'] ?? 'auto')));
            $soloEspanol = !empty($cfgNoticias['tv_noticias_solo_es']);
            if (!in_array($fuenteNoticias, ['auto', 'hacker_news', 'google_rss'], true)) {
                $fuenteNoticias = 'auto';
            }

            $titulares = [];
            $source = '';
            if ($activoNoticias) {
                if ($fuenteNoticias === 'hacker_news') {
                    $titulares = obtenerTitularesNoticiasApiPublica($cantidadNoticias);
                    if ($soloEspanol) {
                        $titulares = filtrarTitularesSoloEspanol($titulares, $cantidadNoticias);
                        if (count($titulares) === 0) {
                            $rss = obtenerTitularesNoticiasRssFallback($cantidadNoticias);
                            $titulares = filtrarTitularesSoloEspanol($rss, $cantidadNoticias);
                            $source = count($titulares) > 0 ? 'Google News RSS (fallback ES)' : 'Sin fuente disponible';
                        } else {
                            $source = 'Hacker News API (filtrado ES)';
                        }
                    } else {
                        $source = count($titulares) > 0 ? 'Hacker News API' : 'Sin fuente disponible (Hacker News API)';
                    }
                } elseif ($fuenteNoticias === 'google_rss') {
                    $titulares = obtenerTitularesNoticiasRssFallback($cantidadNoticias);
                    if ($soloEspanol) {
                        $titulares = filtrarTitularesSoloEspanol($titulares, $cantidadNoticias);
                    }
                    $source = count($titulares) > 0 ? 'Google News RSS' : 'Sin fuente disponible (Google News RSS)';
                } else {
                    $titulares = obtenerTitularesNoticiasApiPublica($cantidadNoticias);
                    if ($soloEspanol) {
                        $titulares = filtrarTitularesSoloEspanol($titulares, $cantidadNoticias);
                    }
                    $source = $soloEspanol ? 'Hacker News API (filtrado ES)' : 'Hacker News API';
                    if (count($titulares) === 0) {
                        $rss = obtenerTitularesNoticiasRssFallback($cantidadNoticias);
                        $titulares = $soloEspanol ? filtrarTitularesSoloEspanol($rss, $cantidadNoticias) : $rss;
                        $source = count($titulares) > 0
                            ? ($soloEspanol ? 'Google News RSS (fallback ES)' : 'Google News RSS (fallback)')
                            : 'Sin fuente disponible';
                    }
                }
            }

            $response['success'] = true;
            $response['data'] = [
                'tv' => $tvActualNoticias,
                'activo' => $activoNoticias,
                'fuente_configurada' => $fuenteNoticias,
                'solo_espanol' => $soloEspanol,
                'titulares' => $titulares,
                'source' => $source,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            break;

        // ============== VENTA DIRECTA (MODO LEGACY) ==============
        case 'crear_venta_directa':
            $payload = json_decode(file_get_contents('php://input'), true);
            $items           = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            $vendedorNombreVD = $conn->real_escape_string(trim($payload['vendedor_nombre'] ?? 'Cajero'));
            $idCajeroVD      = (int)($payload['id_cajero'] ?? 0);
            $idClienteVDReq  = (int)($payload['id_cliente'] ?? 0);

            if (empty($items)) {
                $response['error'] = 'Sin ÃƒÂ­tems para crear la venta';
                http_response_code(400);
                break;
            }

            asegurarColumnasClienteBalmanzMysqli($conn);

            $idClienteVDFinal = 0;
            $nombreClienteVDSql = 'NULL';
            $nombreClienteVDOut = '';
            if ($idClienteVDReq > 0) {
                $cliVdRes = $conn->query("SELECT idCliente, nombre FROM clientes WHERE idCliente = $idClienteVDReq LIMIT 1");
                if (!$cliVdRes || $cliVdRes->num_rows === 0) {
                    $response['error'] = 'Cliente no encontrado';
                    http_response_code(404);
                    break;
                }
                $cliVd = $cliVdRes->fetch_assoc();
                $idClienteVDFinal = (int)($cliVd['idCliente'] ?? 0);
                $nombreClienteVDOut = trim((string)($cliVd['nombre'] ?? ''));
                $nombreClienteVDSql = "'" . $conn->real_escape_string($nombreClienteVDOut) . "'";
            }

            $itemsValidosVD  = [];
            $totalVentaVD    = 0.0;
            $cantidadTotalVD = 0.0;
            $modoVentaVD     = 'minorista';

            foreach ($items as $itm) {
                $codigoVD   = trim((string)($itm['codigo_producto'] ?? ''));
                $nombreVD   = trim((string)($itm['nombre'] ?? 'Producto'));
                $precioVD   = round((float)($itm['precio']   ?? 0), 2);
                $cantidadVD = round((float)($itm['cantidad'] ?? 0), 3);

                if ($codigoVD !== '') {
                    $prodVd = buscarProductoPorCodigoBalmanz($conn, $codigoVD, false);
                    if (!$prodVd) {
                        $prodVd = buscarProductoPorCodigoBalmanz($conn, $codigoVD, true);
                    }
                    if ($prodVd) {
                        $precioCotizadoVd = obtenerPrecioProductoPorModoYCliente(
                            $conn,
                            $prodVd,
                            $modoVentaVD,
                            $idClienteVDFinal,
                            $cantidadVD > 0 ? $cantidadVD : 1
                        );
                        if ($precioCotizadoVd > 0) {
                            $precioVD = round((float)$precioCotizadoVd, 2);
                        }
                        $nombreProdVd = trim((string)($prodVd['nombre'] ?? ''));
                        if ($nombreProdVd !== '' && ($nombreVD === '' || $nombreVD === 'Producto')) {
                            $nombreVD = $nombreProdVd;
                        }
                    }
                }

                $subtotalVD = round($precioVD * $cantidadVD, 2);

                if ($precioVD <= 0 || $cantidadVD <= 0) continue;

                // Claves estÃƒÂ¡ndar para que extraerDetalleVentaDesdeItemsJson + renderCobro las lean correctamente
                $itemsValidosVD[] = [
                    'codigo_producto' => $codigoVD,
                    'nombre'          => $nombreVD,
                    'precio'          => $precioVD,
                    'cantidad'        => $cantidadVD,
                    'subtotal'        => $subtotalVD,
                ];
                $totalVentaVD     += $subtotalVD;
                $cantidadTotalVD  += $cantidadVD;
            }

            if (empty($itemsValidosVD)) {
                $response['error'] = 'Sin ÃƒÂ­tems vÃƒÂ¡lidos (precio o cantidad cero)';
                http_response_code(400);
                break;
            }

            $totalVentaVD    = round($totalVentaVD, 2);
            $cantidadTotalVD = round($cantidadTotalVD, 3);
            $ventaIdVD       = 'VD' . date('YmdHis') . rand(100, 999);

            $conn->begin_transaction();
            try {
                $totalSqlVD   = number_format($totalVentaVD, 2, '.', '');
                $cantSqlVD    = number_format($cantidadTotalVD, 3, '.', '');
                $cantItemsVD  = count($itemsValidosVD);
                $idClienteSqlVD = $idClienteVDFinal > 0 ? (string)$idClienteVDFinal : 'NULL';

                $modoVentaVDSql = $conn->real_escape_string($modoVentaVD);

                $sqlVD = "INSERT INTO balmanz_ventas
                    (venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre, id_cliente, nombre_cliente, modo_venta,
                     items_count, cantidad_total, total, items_json)
                    VALUES ('$ventaIdVD', 0, 'CAJERO', '$vendedorNombreVD', $idClienteSqlVD, $nombreClienteVDSql, '$modoVentaVDSql',
                            $cantItemsVD, $cantSqlVD, $totalSqlVD, '')";

                if (!$conn->query($sqlVD)) {
                    throw new Exception('Error al crear venta directa: ' . $conn->error);
                }
                $numeroVentaVD = (int)$conn->insert_id;

                guardarDetalleVentaBalmanzMysqli($conn, $ventaIdVD, $itemsValidosVD, [], $vendedorNombreVD);

                $conn->commit();
                $response['success'] = true;
                $response['data'] = [
                    'venta_id'     => $ventaIdVD,
                    'numero_venta' => $numeroVentaVD,
                    'total'        => $totalVentaVD,
                    'items'        => $cantItemsVD,
                    'id_cliente'   => $idClienteVDFinal,
                    'nombre_cliente' => $nombreClienteVDOut,
                    'modo_venta'   => $modoVentaVD,
                    'cliente_estado_cuenta' => $idClienteVDFinal > 0 ? obtenerEstadoCuentaClienteMysqli($conn, $idClienteVDFinal) : null,
                ];
            } catch (Exception $eVD) {
                $conn->rollback();
                $response['error'] = $eVD->getMessage();
                http_response_code(500);
            }
            break;

        default:
            $response['data'] = [
                'endpoints' => [
                    'productos',
                    'configuracion',
                    'guardar_configuracion',
                    'panel_estado',
                    'vendedores',
                    'buscar_vendedor',
                    'guardar_vendedor',
                    'buscar',
                    'obtener_carrito',
                    'agregar_carrito',
                    'remover_carrito',
                    'finalizar_venta',
                    'cancelar_carrito',
                    'venta_detalle',
                    'nota_credito_venta',
                    'metodos_pago',
                    'abrir_turno',
                    'estado_turno',
                    'ventas_pendientes',
                    'ventas_historial',
                    'cobrar_venta',
                    'reserve_venta',
                    'release_venta',
                    'reserve_ingreso_lote',
                    'release_ingreso_lote',
                    'ctacte_proveedor_info',
                    'ctacte_proveedor_movimientos',
                    'ctacte_proveedor_movimiento_manual',
                    'ctacte_proveedor_habilitar',
                    'cerrar_turno',
                    'movimiento_caja_crear',
                    'movimientos_caja_turno',
                    'movimiento_caja_aprobar',
                    'movimiento_caja_rechazar',
                    'cobro_cta_cte_cajero',
                    'pago_proveedor_cajero',
                    'reparto_rendiciones_pendientes',
                    'reparto_rendicion_panel',
                    'reparto_rendicion_detalle',
                    'reparto_marcar_entregado',
                    'reparto_marcar_cobro',
                    'reparto_marcar_devolucion',
                    'reparto_cerrar_devolucion',
                    'reparto_reintentar_entrega',
                    'reparto_devolver_a_caja',
                    'reparto_cancelar_pedido',
                    'reparto_guardar_recordatorio',
                    'reparto_eliminar_recordatorio',
                    'rendir_reparto_caja',
                    'reparto_rendiciones_historial',
                    'reparto_rendicion_historial_detalle',
                    'lista_precios',
                    'tv_noticias',
                    'tvs_listar',
                    'tv_guardar',
                    'tv_configuracion',
                    'tv_guardar_configuracion',
                    'tv_productos',
                    'tv_destacados',
                    'tv_guardar_productos',
                    'tv_guardar_destacados',
                    'turnero_estado',
                    'turnero_guardar_config',
                    'turnero_llamar',
                    'turnero_siguiente',
                    'turnero_repetir',
                    'turnero_limpiar',
                    'turnero_nuevo_rollo',
                    'turnero_guardar_ventanilla',
                ]
            ];
            $response['success'] = true;
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
