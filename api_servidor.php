<?php
/**
 * API SERVIDOR FRIGO 5 DE MAYO
 * Gestiona carrito compartido entre múltiples balanzas
 * 
 * Endpoints:
 * - GET productos           → Listar todas prodcutos
 * - GET buscar              → Buscar producto por código
 * - GET obtener_carrito     → Obtener carrito actual (compartido)
 * - POST agregar_carrito    → Agregar item al carrito compartido
 * - GET remover_carrito     → Remover item por índice
 * - POST finalizar_venta    → Finalizar venta (vacía carrito, guarda en historial)
 * - POST cancelar_carrito   → Cancelar sin guardar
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

// Conexión a BD
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'frigo5demayo';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'error' => 'Conexión BD fallida: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');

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

    // API pública sin key (Hacker News via Algolia)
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

    if (preg_match('/[áéíóúñ¿¡]/u', $t)) {
        return true;
    }

    $pistas = [
        ' de ', ' la ', ' el ', ' los ', ' las ', ' para ', ' con ', ' sin ', ' por ', ' del ', ' una ', ' un ',
        ' argentina', ' gobierno', ' economía', ' fútbol', ' clima', ' salud', ' hoy '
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

    $result = $conn->query("SELECT c.id, c.id_vendedor, c.codigo_vendedor, c.vendedor_nombre, c.codigo_producto, c.nombre, c.precio, c.cantidad, c.subtotal, c.vendedor, c.pc_origen, c.estado, c.added_at, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad FROM balmanz_carrito_actual c LEFT JOIN productos p ON p.codProd = CAST(c.codigo_producto AS UNSIGNED) LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE c.estado = 'activo'$whereVendedor ORDER BY c.added_at ASC");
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

function obtenerCarritosAgrupadosPorVendedor($conn) {
    $result = $conn->query("SELECT c.id, c.id_vendedor, c.codigo_vendedor, c.vendedor_nombre, c.codigo_producto, c.nombre, c.precio, c.cantidad, c.subtotal, c.vendedor, c.pc_origen, c.added_at, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, COALESCE(v.color_hex, '#667EEA') AS vendedor_color, COALESCE(v.icono, 'fa-user-circle') AS vendedor_icono FROM balmanz_carrito_actual c LEFT JOIN productos p ON p.codProd = CAST(c.codigo_producto AS UNSIGNED) LEFT JOIN unidades u ON u.idUnidad = p.idUnidad LEFT JOIN balmanz_vendedores v ON v.id_vendedor = c.id_vendedor WHERE c.estado = 'activo' ORDER BY CAST(c.codigo_vendedor AS UNSIGNED), c.codigo_vendedor ASC, c.added_at ASC");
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
        tipo ENUM('ingreso','egreso','tirada_buzon') NOT NULL,
        id_metodo_pago INT DEFAULT NULL,
        monto DECIMAL(12,2) NOT NULL,
        numero_sobre INT DEFAULT NULL,
        referencia VARCHAR(150) DEFAULT NULL,
        descripcion TEXT DEFAULT NULL,
        observacion_control TEXT DEFAULT NULL,
        estado ENUM('pendiente','confirmado','rechazado') NOT NULL DEFAULT 'pendiente',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        controlado_at TIMESTAMP NULL DEFAULT NULL,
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
                $cols[$name] = true;
            }
        }
    }

    if (!isset($cols['id_admin_control'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_admin_control INT DEFAULT NULL AFTER id_cajero");
    }
    if (!isset($cols['numero_sobre'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN numero_sobre INT DEFAULT NULL AFTER monto");
    }
    if (!isset($cols['observacion_control'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN observacion_control TEXT DEFAULT NULL AFTER descripcion");
    }
    if (!isset($cols['controlado_at'])) {
        $conn->query("ALTER TABLE balmanz_movimientos_caja ADD COLUMN controlado_at TIMESTAMP NULL DEFAULT NULL AFTER created_at");
    }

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
    $sql = "SELECT tipo, COALESCE(SUM(monto),0) AS total
            FROM balmanz_movimientos_caja
            WHERE id_turno_caja = $idTurno
              AND estado = 'confirmado'
              AND (id_metodo_pago IS NULL OR id_metodo_pago IN (
                    SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE codigo = 'efectivo'
                  ))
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

function obtenerSiguienteNumeroSobre(mysqli $conn): int {
    asegurarTablaMovimientosCajaMysqli($conn);
    $row = $conn->query("SELECT COALESCE(MAX(numero_sobre), 0) + 1 AS next_sobre FROM balmanz_movimientos_caja WHERE tipo = 'tirada_buzon'")->fetch_assoc();
    return max(1, (int)($row['next_sobre'] ?? 1));
}

function mapearOrigenComprobantePorMetodo(string $codigoMetodo): int {
    $codigo = strtolower(trim($codigoMetodo));
    if ($codigo === 'efectivo') return 1;
    if ($codigo === 'qr') return 2;
    return 0;
}

function asegurarVentaLegacyDesdeBalmanz(mysqli $conn, string $ventaId): array {
    $ventaId = trim($ventaId);
    if ($ventaId === '') {
        return ['ok' => false, 'error' => 'venta_id vacío'];
    }

    $ventaIdSafe = $conn->real_escape_string($ventaId);

    $resExiste = $conn->query("SELECT idVenta FROM ventas WHERE codVenta = '$ventaIdSafe' LIMIT 1");
    if ($resExiste && $resExiste->num_rows > 0) {
        $row = $resExiste->fetch_assoc();
        return ['ok' => true, 'idVenta' => (int)($row['idVenta'] ?? 0), 'created' => false];
    }

    $resBal = $conn->query("SELECT venta_id, vendedor_cierre, items_count, cantidad_total, total, created_at FROM balmanz_ventas WHERE venta_id = '$ventaIdSafe' LIMIT 1");
    if (!$resBal || $resBal->num_rows === 0) {
        return ['ok' => false, 'error' => 'No existe venta balmanz para sincronizar'];
    }
    $ventaBal = $resBal->fetch_assoc();

    $colsVentas = obtenerColumnasTablaMysqli($conn, 'ventas');
    if (empty($colsVentas)) {
        return ['ok' => false, 'error' => 'No se pudo leer estructura de tabla ventas'];
    }

    $insertCols = [];
    $insertVals = [];
    $addCol = function (string $col, string $valSql) use (&$insertCols, &$insertVals, $colsVentas) {
        if (in_array($col, $colsVentas, true)) {
            $insertCols[] = "`$col`";
            $insertVals[] = $valSql;
        }
    };

    $nombreCliente = $conn->real_escape_string((string)($ventaBal['vendedor_cierre'] ?? 'Mostrador Balmanz'));
    $nota = $conn->real_escape_string('Balmanz cierre ' . $ventaId);
    $createdAt = $conn->real_escape_string((string)($ventaBal['created_at'] ?? date('Y-m-d H:i:s')));
    $totalSql = number_format((float)($ventaBal['total'] ?? 0), 2, '.', '');

    $addCol('codVenta', "'$ventaIdSafe'");
    $addCol('nombre', "'$nombreCliente'");
    $addCol('total', "$totalSql");
    $addCol('fechaAlta', "'$createdAt'");
    $addCol('origen', "'vendedor'");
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

    $colsVD = obtenerColumnasTablaMysqli($conn, 'venta_detalle');
    if (!empty($colsVD)) {
        $detRes = $conn->query("SELECT codigo_producto, nombre, precio, cantidad, subtotal FROM balmanz_ventas_detalles WHERE venta_id = '$ventaIdSafe'");
        if ($detRes) {
            while ($det = $detRes->fetch_assoc()) {
                $codigoProd = (int)($det['codigo_producto'] ?? 0);
                $prodRes = $conn->query("SELECT idProducto, codProd, codSubProd, detalle FROM productos WHERE codProd = $codigoProd LIMIT 1");
                $prod = ($prodRes && $prodRes->num_rows > 0) ? $prodRes->fetch_assoc() : null;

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
                $addVD('idProducto', isset($prod['idProducto']) ? (string)((int)$prod['idProducto']) : '0');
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

    return ['ok' => true, 'idVenta' => $idVenta, 'created' => true];
}

function registrarComprobanteDesdePagoBalmanz(mysqli $conn, int $idVentaLegacy, string $ventaIdBalmanz, array $pago, int $idCajero): void {
    if ($idVentaLegacy <= 0) return;

    $idMetodo = (int)($pago['id_metodo_pago'] ?? 0);
    if ($idMetodo <= 0) return;

    $metRes = $conn->query("SELECT codigo, nombre FROM balmanz_metodos_pago WHERE id_metodo_pago = $idMetodo LIMIT 1");
    if (!$metRes || $metRes->num_rows === 0) return;
    $met = $metRes->fetch_assoc();
    $codigoMetodo = (string)($met['codigo'] ?? 'otro');
    $nombreMetodo = (string)($met['nombre'] ?? 'Método');

    $colsComp = obtenerColumnasTablaMysqli($conn, 'comprobantes_pago');
    if (empty($colsComp)) return;

    $monto = round((float)($pago['monto'] ?? 0), 2);
    if ($monto <= 0) return;

    $origen = mapearOrigenComprobantePorMetodo($codigoMetodo);
    $ref = $conn->real_escape_string((string)($pago['referencia'] ?? ''));
    $detalleOtro = $conn->real_escape_string((string)($pago['detalle_otro'] ?? ''));
    $datosMp = $conn->real_escape_string(json_encode([
        'venta_id_balmanz' => $ventaIdBalmanz,
        'metodo_codigo' => $codigoMetodo,
        'metodo_nombre' => $nombreMetodo,
        'referencia' => $ref,
        'detalle_otro' => $detalleOtro,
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
    $addC('observaciones', "'Cobro automático Balmanz: $nombreMetodo'");
    $addC('idOrigenComprobante', (string)$origen);
    $addC('referenciaPago', $ref !== '' ? "'$ref'" : "'BAL-$ventaIdBalmanz'");
    $addC('monto', number_format($monto, 2, '.', ''));
    $addC('datosMercadoPago', "'$datosMp'");

    if (empty($insCols)) return;

    $sqlComp = "INSERT INTO comprobantes_pago (" . implode(',', $insCols) . ") VALUES (" . implode(',', $insVals) . ")";
    $conn->query($sqlComp);
}

function obtenerVentasRecientes($conn, $limit = 8) {
    $limit = max(1, (int)$limit);
    $result = $conn->query("SELECT id AS numero_venta, venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, items_json, created_at FROM balmanz_ventas ORDER BY created_at DESC LIMIT $limit");
    $ventas = [];
    while ($row = $result->fetch_assoc()) {
        $row['numero_venta'] = (int)($row['numero_venta'] ?? 0);
        $row['anulados_count'] = 0;
        $row['anulados_total'] = 0;

        $detalle = extraerDetalleVentaDesdeItemsJson($row['items_json'] ?? '');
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

        unset($row['items_json']);
        $ventas[] = $row;
    }
    return $ventas;
}

function obtenerVendedoresActivosConColor($conn) {
    $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono FROM balmanz_vendedores WHERE activo = 1 ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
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

try {
    asegurarColumnaVendedorIconoMysqli($conn);

    switch ($action) {
        case 'vendedores':
            $soloActivos = empty($_GET['include_inactive']);
            $where = $soloActivos ? 'WHERE activo = 1' : '';
            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, activo FROM balmanz_vendedores $where ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
            $vendedores = [];
            while ($row = $result->fetch_assoc()) {
                $row['codigo'] = normalizarCodigoVendedorSimple((string)$row['codigo']);
                $row['icono'] = escaparIconoVendedor((string)($row['icono'] ?? 'fa-user-circle'));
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
            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, activo FROM balmanz_vendedores WHERE activo = 1 AND $whereCodigo LIMIT 1");
            if ($result->num_rows > 0) {
                $response['success'] = true;
                $vendor = $result->fetch_assoc();
                $vendor['codigo'] = normalizarCodigoVendedorSimple((string)$vendor['codigo']);
                $vendor['icono'] = escaparIconoVendedor((string)($vendor['icono'] ?? 'fa-user-circle'));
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
            $activo = !empty($payload['activo']) ? 1 : 0;

            if ($codigo === '' || $nombre === '') {
                $response['error'] = 'Codigo y nombre son obligatorios';
                http_response_code(400);
                break;
            }

            if ($idVendedor > 0) {
                $sql = "UPDATE balmanz_vendedores SET codigo = '$codigo', nombre = '$nombre', color_hex = '$colorHex', icono = '$icono', activo = $activo WHERE id_vendedor = $idVendedor";
            } else {
                $sql = "INSERT INTO balmanz_vendedores (codigo, nombre, color_hex, icono, activo) VALUES ('$codigo', '$nombre', '$colorHex', '$icono', $activo)";
            }

            if (!$conn->query($sql)) {
                $response['error'] = 'No se pudo guardar vendedor: ' . $conn->error;
                http_response_code(500);
                break;
            }

            $result = $conn->query("SELECT id_vendedor, codigo, nombre, COALESCE(color_hex, '#667EEA') AS color_hex, COALESCE(icono, 'fa-user-circle') AS icono, activo FROM balmanz_vendedores ORDER BY CAST(codigo AS UNSIGNED), codigo ASC");
            $vendedores = [];
            while ($row = $result->fetch_assoc()) {
                $row['codigo'] = normalizarCodigoVendedorSimple((string)$row['codigo']);
                $row['icono'] = escaparIconoVendedor((string)($row['icono'] ?? 'fa-user-circle'));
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
            $ventaId = $conn->real_escape_string(trim($_GET['venta_id'] ?? ''));
            if ($ventaId === '') {
                $response['error'] = 'venta_id requerido';
                http_response_code(400);
                break;
            }

            $result = $conn->query("SELECT id AS numero_venta, venta_id, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, items_json, created_at FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
            if (!$result || $result->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }

            $venta = $result->fetch_assoc();
            $detalle = extraerDetalleVentaDesdeItemsJson($venta['items_json'] ?? '');
            $activos = $detalle['activos'];
            $anulados = $detalle['anulados'];

            $response['success'] = true;
            $response['data'] = [
                'numero_venta' => (int)($venta['numero_venta'] ?? 0),
                'venta_id' => $venta['venta_id'],
                'codigo_vendedor_cierre' => $venta['codigo_vendedor_cierre'],
                'vendedor_cierre' => $venta['vendedor_cierre'],
                'items_count' => (int)$venta['items_count'],
                'cantidad_total' => (float)$venta['cantidad_total'],
                'total' => (float)$venta['total'],
                'created_at' => $venta['created_at'],
                'activos' => $activos,
                'anulados' => $anulados,
            ];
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

            $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
            $sql = "SELECT v.id AS numero_venta, v.venta_id, v.codigo_vendedor_cierre, v.vendedor_cierre, v.items_count, v.cantidad_total, v.total, v.estado_cobro, v.total_pagado, v.saldo_pendiente, v.created_at, COALESCE(v.nombre_cajero_cobro, '') AS nombre_cajero_cobro, v.cobrado_at, v.items_json, COALESCE(vend.color_hex,'#667EEA') AS color_hex FROM balmanz_ventas v LEFT JOIN balmanz_vendedores vend ON vend.codigo = v.codigo_vendedor_cierre $whereSql ORDER BY v.created_at DESC LIMIT $limit OFFSET $offset";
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
                $row['anulados_count'] = 0;
                $row['anulados_total'] = 0;

                $detalle = extraerDetalleVentaDesdeItemsJson($row['items_json'] ?? '');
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
            $result = $conn->query("SELECT p.idProducto, LPAD(p.codProd, 3, '0') AS codigo, p.nombre, p.precio, p.stock, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, p.activo FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE p.activo = 1 ORDER BY p.codProd, p.codSubProd, p.nombre");
            $productos = [];
            while ($row = $result->fetch_assoc()) {
                $productos[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $productos;
            break;

        // ============== BUSCAR PRODUCTO ==============
        case 'buscar':
            $codigo = $conn->real_escape_string($_GET['codigo'] ?? '');
            if (!$codigo) {
                $response['error'] = 'Código requerido';
                http_response_code(400);
                break;
            }
            
            $codigoNumerico = (int)ltrim($codigo, '0');
            $result = $conn->query("SELECT p.idProducto, LPAD(p.codProd, 3, '0') AS codigo, p.nombre, p.precio, p.stock, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, p.activo FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE p.activo = 1 AND (LPAD(p.codProd, 3, '0') = '$codigo' OR p.codProd = $codigoNumerico OR p.cb = '$codigo') LIMIT 1");
            if ($result->num_rows > 0) {
                $response['success'] = true;
                $response['data'] = $result->fetch_assoc();
            } else {
                $response['error'] = 'Producto no encontrado';
                http_response_code(404);
            }
            break;

        // ============== OBTENER CARRITO COMPARTIDO ==============
        case 'obtener_carrito':
            $codigoVendedor = trim($_GET['codigo_vendedor'] ?? '');
            $response['success'] = true;
            $response['data'] = obtenerCarritoCentral($conn, $codigoVendedor);
            break;

        // ============== AGREGAR AL CARRITO COMPARTIDO ==============
        case 'agregar_carrito':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigo = $payload['codigo'] ?? '';
            $peso = (float)($payload['peso'] ?? 0);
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
            
            // Buscar producto
            $codigoEscapado = $conn->real_escape_string($codigo);
            $codigoNumerico = (int)ltrim($codigoEscapado, '0');
            $result = $conn->query("SELECT p.idProducto, LPAD(p.codProd, 3, '0') AS codigo, p.nombre, p.precio, p.stock, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE p.activo = 1 AND (LPAD(p.codProd, 3, '0') = '$codigoEscapado' OR p.codProd = $codigoNumerico OR p.cb = '$codigoEscapado') LIMIT 1");
            if ($result->num_rows === 0) {
                $response['error'] = 'Producto no encontrado';
                http_response_code(404);
                break;
            }
            
            $producto = $result->fetch_assoc();
            $subtotal = $producto['precio'] * $peso;
            
            // Insertar en carrito compartido
            $nombre = $conn->real_escape_string($producto['nombre']);
            $precio = $producto['precio'];
            $vendedor = $conn->real_escape_string($vendedorData['nombre']);
            $pc = $conn->real_escape_string($pc);
            
                $sql = "INSERT INTO balmanz_carrito_actual (id_vendedor, codigo_vendedor, vendedor_nombre, codigo_producto, nombre, precio, cantidad, subtotal, vendedor, pc_origen, estado)
                    VALUES ({$vendedorData['id_vendedor']}, '{$vendedorData['codigo']}', '$vendedor', '{$producto['codigo']}', '$nombre', $precio, $peso, $subtotal, '$vendedor', '$pc', 'activo')";
            
            if ($conn->query($sql)) {
                $response['success'] = true;
                $response['data'] = [
                    'message' => 'Producto agregado al carrito compartido',
                    'item' => [
                        'codigo_producto' => $producto['codigo'],
                        'nombre' => $producto['nombre'],
                        'precio' => $producto['precio'],
                        'cantidad' => $peso,
                        'subtotal' => round($subtotal, 2),
                        'id_vendedor' => $vendedorData['id_vendedor'],
                        'codigo_vendedor' => $vendedorData['codigo'],
                        'vendedor_nombre' => $vendedorData['nombre'],
                        'color_hex' => $vendedorData['color_hex'] ?? '#667EEA',
                        'vendedor' => $vendedorData['nombre'],
                        'pc_origen' => $payload['pc'] ?? 'unknown',
                    ],
                    'carrito' => obtenerCarritoCentral($conn, $vendedorData['codigo']),
                ];
            } else {
                $response['error'] = 'Error al agregar: ' . $conn->error;
                http_response_code(500);
            }
            break;

        // ============== REMOVER DEL CARRITO ==============
        case 'remover_carrito':
            $index = (int)($_GET['index'] ?? -1);
            $codigoAnuladorInput = normalizarCodigoVendedorSimple(trim($_GET['codigo_vendedor'] ?? ''));
            $codigoAnulador = $conn->real_escape_string($codigoAnuladorInput);
            
            if ($index < 0) {
                $response['error'] = 'Índice inválido';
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

        // ============== FINALIZAR VENTA ==============
        case 'finalizar_venta':
            $payload = json_decode(file_get_contents('php://input'), true);
            $codigoVendedorInput = normalizarCodigoVendedorSimple(trim($payload['codigo_vendedor'] ?? ''));
            $codigoVendedor = $conn->real_escape_string($codigoVendedorInput);

            $whereVendedorCierre = whereCodigoVendedorSql($conn, 'codigo', $codigoVendedorInput);
            $vendedorResult = $conn->query("SELECT id_vendedor, codigo, nombre FROM balmanz_vendedores WHERE activo = 1 AND $whereVendedorCierre LIMIT 1");
            if ($vendedorResult->num_rows === 0) {
                $response['error'] = 'Vendedor de cierre no encontrado';
                http_response_code(404);
                break;
            }

            $vendedorData = $vendedorResult->fetch_assoc();
            $vendedor = $vendedorData['nombre'];
            
            // Obtener items del carrito
            $codigoVendedorVenta = $conn->real_escape_string($vendedorData['codigo']);
            $whereCarritoCierre = whereCodigoVendedorSql($conn, 'codigo_vendedor', $vendedorData['codigo']);
            $result = $conn->query("SELECT * FROM balmanz_carrito_actual WHERE estado = 'activo' AND $whereCarritoCierre ORDER BY added_at ASC");
            $items = [];
            $cantidadTotal = 0;
            $total = 0;
            
            while ($row = $result->fetch_assoc()) {
                $items[] = $row;
                $cantidadTotal += $row['cantidad'];
                $total += $row['subtotal'];
            }
            
            if (empty($items)) {
                $response['error'] = 'Carrito vacío';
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

            // Traer anulados de la sesión actual del carrito (desde el primer item activo del cierre)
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
            
            // Generar ID de venta único
            $venta_id = 'V' . date('YmdHis') . rand(100, 999);
            $vendedor = $conn->real_escape_string($vendedor);
            $payloadCierre = [
                'activos' => $items,
                'anulados' => $anulados,
            ];
            $items_json = $conn->real_escape_string(json_encode($payloadCierre));

            $balmanzCfg = loadBalmanzConfig();
            $permitirSinStock = !empty($balmanzCfg['permitir_venta_sin_stock']);

            $numeroVenta = 0;
            $conn->begin_transaction();
            try {
                $sql = "INSERT INTO balmanz_ventas (venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre, items_count, cantidad_total, total, items_json)
                    VALUES ('$venta_id', {$vendedorData['id_vendedor']}, '{$vendedorData['codigo']}', '$vendedor', " . count($items) . ", $cantidadTotal, $total, '$items_json')";
                if (!$conn->query($sql)) {
                    throw new Exception('Error al guardar venta: ' . $conn->error);
                }

                $numeroVenta = (int)$conn->insert_id;

                foreach ($items as $item) {
                    $item_codigo = $conn->real_escape_string($item['codigo_producto']);
                    $item_nombre = $conn->real_escape_string($item['nombre']);
                    $item_precio = (float)$item['precio'];
                    $item_cantidad = (float)$item['cantidad'];
                    $item_subtotal = (float)$item['subtotal'];
                    $item_vendedor = $conn->real_escape_string($item['vendedor']);
                    $item_id_vendedor = isset($item['id_vendedor']) ? (int)$item['id_vendedor'] : 0;
                    $item_codigo_vendedor = $conn->real_escape_string($item['codigo_vendedor'] ?? '');

                    $item_precio_sql = number_format($item_precio, 2, '.', '');
                    $item_cantidad_sql = number_format($item_cantidad, 3, '.', '');
                    $item_subtotal_sql = number_format($item_subtotal, 2, '.', '');

                    $okDetalle = $conn->query("INSERT INTO balmanz_ventas_detalles (venta_id, id_vendedor, codigo_vendedor, codigo_producto, nombre, precio, cantidad, subtotal, vendedor)
                            VALUES ('$venta_id', $item_id_vendedor, '$item_codigo_vendedor', '$item_codigo', '$item_nombre', $item_precio_sql, $item_cantidad_sql, $item_subtotal_sql, '$item_vendedor')");
                    if (!$okDetalle) {
                        throw new Exception('Error al guardar detalle de venta: ' . $conn->error);
                    }
                }

                foreach ($productosDescuento as $codigoProd => $prodInfo) {
                    $cantidadDescontar = (float)$prodInfo['cantidad'];
                    if ($cantidadDescontar <= 0) {
                        continue;
                    }

                    $checkProd = $conn->query("SELECT idProducto, nombre, stock FROM productos WHERE codProd = " . (int)$codigoProd . " LIMIT 1 FOR UPDATE");
                    if (!$checkProd || $checkProd->num_rows === 0) {
                        throw new Exception('Producto no encontrado para descontar stock (código ' . (int)$codigoProd . ')');
                    }

                    $prodRow = $checkProd->fetch_assoc();
                    $stockActual = (float)($prodRow['stock'] ?? 0);
                    if (!$permitirSinStock && $stockActual < $cantidadDescontar) {
                        $nombreProd = (string)($prodRow['nombre'] ?? $prodInfo['nombre']);
                        throw new Exception('Stock insuficiente para ' . $nombreProd . ' (código ' . (int)$codigoProd . '). Disponible: ' . round($stockActual, 3) . ', requerido: ' . round($cantidadDescontar, 3));
                    }

                    $cantidadDescontarSql = number_format($cantidadDescontar, 3, '.', '');
                    $okStock = $conn->query("UPDATE productos SET stock = stock - $cantidadDescontarSql WHERE idProducto = " . (int)$prodRow['idProducto']);
                    if (!$okStock) {
                        throw new Exception('Error al descontar stock: ' . $conn->error);
                    }
                }

                $okDelete = $conn->query("DELETE FROM balmanz_carrito_actual WHERE estado = 'activo' AND $whereCarritoCierre");
                if (!$okDelete) {
                    throw new Exception('Error al limpiar carrito luego del cierre: ' . $conn->error);
                }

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
            $response['data'] = [
                'numero_venta' => $numeroVenta,
                'venta_id' => $venta_id,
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

        // ============== MÉTODOS DE PAGO ==============
        case 'metodos_pago':
            $result = $conn->query("SELECT id_metodo_pago, codigo, nombre, requiere_referencia, permite_vuelto, color_hex, orden_visual FROM balmanz_metodos_pago WHERE activo = 1 ORDER BY orden_visual ASC");
            $metodos = [];
            while ($row = $result->fetch_assoc()) {
                $metodos[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $metodos;
            break;

        // ============== ABRIR TURNO DE CAJA ==============
        case 'abrir_turno':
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
            $existing = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado = 'abierto' AND id_cajero = $idCajero LIMIT 1");
            if ($existing->num_rows > 0) {
                $ea = $existing->fetch_assoc();
                $response['error'] = 'Ya hay un turno abierto para este cajero (id ' . $ea['id_turno_caja'] . ')';
                http_response_code(409);
                break;
            }

            $conn->query("INSERT INTO balmanz_caja_turnos (estado, id_cajero, nombre_cajero, codigo_vendedor, fondo_inicial, observaciones_apertura)
                          VALUES ('abierto', $idCajero, '$nombreCajero', '$codigoVend', $fondoSafe, '$obsApertura')");
            $nuevoId = $conn->insert_id;
            $turno = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE id_turno_caja = $nuevoId")->fetch_assoc();
            $response['success'] = true;
            $response['data'] = $turno;
            break;

        // ============== ESTADO TURNO ACTUAL ==============
        case 'estado_turno':
            asegurarTablaMovimientosCajaMysqli($conn);
            $idCajero = (int)($_GET['id_cajero'] ?? 0);
            $whereCajero = $idCajero > 0 ? " AND id_cajero = $idCajero" : '';
            $result = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE estado = 'abierto'$whereCajero ORDER BY opened_at DESC LIMIT 1");
            if ($result->num_rows === 0) {
                $response['success'] = true;
                $response['data'] = null;
            } else {
                $turno = $result->fetch_assoc();
                // Totales del turno
                $idTurno = (int)$turno['id_turno_caja'];
                $totRes = $conn->query("SELECT mp.codigo, mp.nombre, mp.color_hex, SUM(vp.monto) AS total
                    FROM balmanz_venta_pagos vp
                    JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                    WHERE vp.id_turno_caja = $idTurno AND vp.estado = 'aplicado'
                    GROUP BY mp.id_metodo_pago ORDER BY mp.orden_visual ASC");
                $totales = [];
                $granTotal = 0;
                while ($tr = $totRes->fetch_assoc()) {
                    $tr['total'] = round((float)$tr['total'], 2);
                    $totales[] = $tr;
                    $granTotal += $tr['total'];
                }
                $ventasCount = $conn->query("SELECT COUNT(DISTINCT venta_id) AS c FROM balmanz_venta_pagos WHERE id_turno_caja = $idTurno AND estado='aplicado'")->fetch_assoc()['c'] ?? 0;
                $ajusteEfectivo = obtenerAjusteEfectivoMovimientosConfirmados($conn, $idTurno);
                $movPend = $conn->query("SELECT COUNT(*) AS c FROM balmanz_movimientos_caja WHERE id_turno_caja = $idTurno AND estado = 'pendiente'")->fetch_assoc()['c'] ?? 0;
                $movRes = $conn->query("SELECT m.id_movimiento, m.tipo, m.estado, m.monto, m.numero_sobre, m.referencia, m.descripcion, m.created_at,
                                               COALESCE(mp.nombre, 'Sin método') AS metodo_nombre
                                        FROM balmanz_movimientos_caja m
                                        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                        WHERE m.id_turno_caja = $idTurno
                                        ORDER BY m.id_movimiento DESC
                                        LIMIT 12");
                $movs = [];
                if ($movRes) {
                    while ($mr = $movRes->fetch_assoc()) {
                        $mr['monto'] = round((float)($mr['monto'] ?? 0), 2);
                        $movs[] = $mr;
                    }
                }
                $turno['totales_por_metodo'] = $totales;
                $turno['gran_total'] = round($granTotal, 2);
                $turno['ventas_cobradas'] = (int)$ventasCount;
                $turno['ajuste_efectivo_movimientos'] = $ajusteEfectivo;
                $efectivoCobrado = 0.0;
                foreach ($totales as $tmpTotal) {
                    if (strtolower((string)($tmpTotal['codigo'] ?? '')) === 'efectivo') {
                        $efectivoCobrado = (float)($tmpTotal['total'] ?? 0);
                        break;
                    }
                }
                $turno['efectivo_esperado'] = round(
                    (float)($turno['fondo_inicial'] ?? 0)
                    + $efectivoCobrado
                    + (float)$ajusteEfectivo['neto'],
                    2
                );
                $turno['movimientos_pendientes'] = (int)$movPend;
                $turno['movimientos_turno'] = $movs;
                $response['success'] = true;
                $response['data'] = $turno;
            }
            break;

        // ============== VENTAS PENDIENTES DE COBRO ==============
        case 'ventas_pendientes':
            $soloHoy   = !empty($_GET['solo_hoy']);
            $whereHoy  = $soloHoy ? " AND DATE(v.created_at) = CURDATE()" : '';
            $codigoFilt = normalizarCodigoVendedorSimple(trim($_GET['codigo_vendedor'] ?? ''));
            $whereVend = '';
            if ($codigoFilt !== '') {
                $cfs = $conn->real_escape_string($codigoFilt);
                $whereVend = " AND (v.codigo_vendedor_cierre = '$cfs' OR CAST(v.codigo_vendedor_cierre AS UNSIGNED) = " . (int)$cfs . ")";
            }
            $result = $conn->query("SELECT v.id AS numero_venta, v.venta_id, v.codigo_vendedor_cierre, v.vendedor_cierre, v.items_count, v.cantidad_total, v.total, v.total_pagado, v.saldo_pendiente, v.estado_cobro, v.created_at, COALESCE(vend.color_hex,'#667EEA') AS color_hex FROM balmanz_ventas v LEFT JOIN balmanz_vendedores vend ON vend.codigo = v.codigo_vendedor_cierre WHERE v.estado_cobro IN ('pendiente','parcial')$whereHoy$whereVend ORDER BY v.created_at DESC LIMIT 100");
            $ventas = [];
            while ($row = $result->fetch_assoc()) {
                $row['numero_venta'] = (int)($row['numero_venta'] ?? 0);
                $row['total'] = (float)$row['total'];
                $row['total_pagado'] = (float)$row['total_pagado'];
                $row['saldo_pendiente'] = (float)$row['saldo_pendiente'];
                $ventas[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $ventas;
            break;

        // ============== COBRAR VENTA ==============
        case 'cobrar_venta':
            $payload      = json_decode(file_get_contents('php://input'), true);
            $ventaId      = $conn->real_escape_string(trim($payload['venta_id'] ?? ''));
            $idTurnoCaja  = (int)($payload['id_turno_caja'] ?? 0);
            $idCajero     = (int)($payload['id_cajero'] ?? 0);
            $nombreCajero = $conn->real_escape_string(trim($payload['nombre_cajero'] ?? ''));
            $pagos        = is_array($payload['pagos'] ?? null) ? $payload['pagos'] : [];

            if ($ventaId === '' || empty($pagos)) {
                $response['error'] = 'venta_id y pagos son requeridos';
                http_response_code(400);
                break;
            }

            // Traer venta
            $ventaRes = $conn->query("SELECT id, total, total_pagado, saldo_pendiente, estado_cobro FROM balmanz_ventas WHERE venta_id = '$ventaId' LIMIT 1");
            if ($ventaRes->num_rows === 0) {
                $response['error'] = 'Venta no encontrada';
                http_response_code(404);
                break;
            }
            $venta = $ventaRes->fetch_assoc();
            if ($venta['estado_cobro'] === 'pagado') {
                $response['error'] = 'Esta venta ya fue cobrada';
                http_response_code(409);
                break;
            }

            $saldoAnterior = (float)$venta['saldo_pendiente'];
            if ($saldoAnterior <= 0) {
                $saldoAnterior = (float)$venta['total'] - (float)$venta['total_pagado'];
            }

            // Validar y sumar pagos
            $sumaPagos = 0;
            $pagosValidados = [];
            foreach ($pagos as $pago) {
                $idMetodo = (int)($pago['id_metodo_pago'] ?? 0);
                $monto    = round((float)($pago['monto'] ?? 0), 2);
                $ref      = $conn->real_escape_string(trim($pago['referencia'] ?? ''));
                $detalle  = $conn->real_escape_string(trim($pago['detalle_otro'] ?? ''));
                if ($idMetodo <= 0 || $monto <= 0) {
                    continue;
                }
                $metodoRes = $conn->query("SELECT id_metodo_pago, permite_vuelto FROM balmanz_metodos_pago WHERE id_metodo_pago = $idMetodo AND activo = 1 LIMIT 1");
                if ($metodoRes->num_rows === 0) {
                    continue;
                }
                $metodo = $metodoRes->fetch_assoc();
                $sumaPagos += $monto;
                $pagosValidados[] = ['id_metodo_pago' => $idMetodo, 'monto' => $monto, 'referencia' => $ref, 'detalle_otro' => $detalle, 'permite_vuelto' => (bool)$metodo['permite_vuelto']];
            }

            if (empty($pagosValidados)) {
                $response['error'] = 'Sin pagos válidos';
                http_response_code(400);
                break;
            }

            // Validar que el turno pertenezca al cajero logueado
            if ($idTurnoCaja > 0) {
                $whereCajeroTurno = $idCajero > 0 ? " AND id_cajero = $idCajero" : '';
                $turnoOwn = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurnoCaja AND estado='abierto'$whereCajeroTurno LIMIT 1");
                if ($turnoOwn->num_rows === 0) {
                    $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                    http_response_code(409);
                    break;
                }
            }

            // Calcular vuelto y monto real a acreditar (no se acredita demás)
            $vuelto = max(0, round($sumaPagos - $saldoAnterior, 2));
            $montoAcreditar = round(min($sumaPagos, $saldoAnterior), 2);

            // Insertar pagos
            $idTurnoSql = $idTurnoCaja > 0 ? $idTurnoCaja : 'NULL';
            foreach ($pagosValidados as $pv) {
                $montoP = number_format($pv['monto'], 2, '.', '');
                $conn->query("INSERT INTO balmanz_venta_pagos (venta_id, id_metodo_pago, id_turno_caja, monto, referencia, detalle_otro, estado)
                              VALUES ('$ventaId', {$pv['id_metodo_pago']}, $idTurnoSql, $montoP, '{$pv['referencia']}', '{$pv['detalle_otro']}', 'aplicado')");
            }

            // Actualizar venta
            $nuevoTotalPagado   = round((float)$venta['total_pagado'] + $montoAcreditar, 2);
            $nuevoSaldo         = round((float)$venta['total'] - $nuevoTotalPagado, 2);
            $nuevoSaldo         = max(0, $nuevoSaldo);
            $nuevoEstado        = $nuevoSaldo <= 0.001 ? 'pagado' : 'parcial';
            $cobradoAt          = $nuevoEstado === 'pagado' ? ", cobrado_at = NOW()" : '';
            $cajeroSql          = $nombreCajero !== '' ? ", nombre_cajero_cobro = '$nombreCajero'" : '';
            $turnoSql           = $idTurnoCaja > 0 ? ", id_turno_caja = $idTurnoCaja" : '';
            $nuevoTotalPagadoSql = number_format($nuevoTotalPagado, 2, '.', '');
            $nuevoSaldoSql       = number_format($nuevoSaldo, 2, '.', '');

            $conn->query("UPDATE balmanz_ventas SET total_pagado = $nuevoTotalPagadoSql, saldo_pendiente = $nuevoSaldoSql, estado_cobro = '$nuevoEstado'$cobradoAt$cajeroSql$turnoSql WHERE venta_id = '$ventaId'");

            $syncLegacy = asegurarVentaLegacyDesdeBalmanz($conn, $ventaId);
            $idVentaLegacy = (int)($syncLegacy['idVenta'] ?? 0);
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

                foreach ($pagosValidados as $pv) {
                    registrarComprobanteDesdePagoBalmanz($conn, $idVentaLegacy, $ventaId, $pv, $idCajero);
                }
            }

            $stockDescontado = [];
            $stockRes = $conn->query("SELECT codigo_producto, nombre, SUM(cantidad) AS cantidad_total FROM balmanz_ventas_detalles WHERE venta_id = '$ventaId' GROUP BY codigo_producto, nombre ORDER BY codigo_producto ASC");
            if ($stockRes) {
                while ($stockRow = $stockRes->fetch_assoc()) {
                    $stockDescontado[] = [
                        'codigo_producto' => (int)($stockRow['codigo_producto'] ?? 0),
                        'nombre' => (string)($stockRow['nombre'] ?? 'Producto'),
                        'cantidad' => round((float)($stockRow['cantidad_total'] ?? 0), 3),
                    ];
                }
            }

            $response['success'] = true;
            $response['data'] = [
                'venta_id'      => $ventaId,
                'idVenta'       => $idVentaLegacy,
                'estado_cobro'  => $nuevoEstado,
                'total'         => (float)$venta['total'],
                'total_pagado'  => $nuevoTotalPagado,
                'saldo_pendiente' => $nuevoSaldo,
                'vuelto'        => $vuelto,
                'stock_descontado' => $stockDescontado,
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
            $turnoRes = $conn->query("SELECT * FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurno AND estado = 'abierto'$whereCajeroTurno LIMIT 1");
            if ($turnoRes->num_rows === 0) {
                $response['error'] = 'Turno no encontrado, no pertenece al cajero o ya cerrado';
                http_response_code(404);
                break;
            }
            $turno = $turnoRes->fetch_assoc();

            // Calcular efectivo del sistema (pagos efectivo + fondo + ajustes confirmados)
            $efSistemaPagos = $conn->query("SELECT COALESCE(SUM(vp.monto),0) AS total FROM balmanz_venta_pagos vp JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago WHERE vp.id_turno_caja = $idTurno AND vp.estado = 'aplicado' AND mp.codigo = 'efectivo'")->fetch_assoc()['total'];
            $ajusteEfectivo = obtenerAjusteEfectivoMovimientosConfirmados($conn, $idTurno);
            $efSistema = round((float)$efSistemaPagos + (float)$turno['fondo_inicial'] + (float)$ajusteEfectivo['neto'], 2);
            $diferencia = round($efectivoContado - $efSistema, 2);

            $efContadoSql = number_format($efectivoContado, 2, '.', '');
            $efSistemaSql = number_format($efSistema, 2, '.', '');
            $difSql       = number_format($diferencia, 2, '.', '');
            $conn->query("UPDATE balmanz_caja_turnos SET estado='cerrado', closed_at=NOW(), efectivo_sistema=$efSistemaSql, efectivo_contado=$efContadoSql, diferencia_efectivo=$difSql, observaciones_cierre='$obsCierre' WHERE id_turno_caja=$idTurno");

            // Resumen por método
            $totRes = $conn->query("SELECT mp.codigo, mp.nombre, mp.color_hex, SUM(vp.monto) AS total
                FROM balmanz_venta_pagos vp JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                WHERE vp.id_turno_caja = $idTurno AND vp.estado = 'aplicado'
                GROUP BY mp.id_metodo_pago ORDER BY mp.orden_visual ASC");
            $totales = [];
            $granTotal = 0;
            while ($tr = $totRes->fetch_assoc()) {
                $tr['total'] = round((float)$tr['total'], 2);
                $totales[] = $tr;
                $granTotal += $tr['total'];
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
                'gran_total'        => round($granTotal, 2),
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

            $turnoOwn = $conn->query("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja = $idTurno AND estado='abierto' AND id_cajero = $idCajero LIMIT 1");
            if (!$turnoOwn || $turnoOwn->num_rows === 0) {
                $response['error'] = 'El turno no pertenece al cajero actual o no está abierto';
                http_response_code(409);
                break;
            }

            if ($tipo === 'tirada_buzon' || $idMetodoPago <= 0) {
                $resEf = $conn->query("SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE codigo='efectivo' AND activo=1 LIMIT 1");
                $idMetodoPago = ($resEf && $resEf->num_rows > 0) ? (int)$resEf->fetch_assoc()['id_metodo_pago'] : 0;
            }

            $numeroSobre = 'NULL';
            if ($tipo === 'tirada_buzon') {
                $intentos = 0;
                $okInsert = false;
                while ($intentos < 3 && !$okInsert) {
                    $nSobre = obtenerSiguienteNumeroSobre($conn);
                    $montoSql = number_format($monto, 2, '.', '');
                    $resIns = $conn->query("INSERT INTO balmanz_movimientos_caja (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, numero_sobre, referencia, descripcion, estado)
                                           VALUES ($idTurno, $idCajero, '$tipo', " . ($idMetodoPago > 0 ? $idMetodoPago : 'NULL') . ", $montoSql, $nSobre, '$referencia', '$descripcion', 'pendiente')");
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
                $conn->query("INSERT INTO balmanz_movimientos_caja (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, estado)
                              VALUES ($idTurno, $idCajero, '$tipo', " . ($idMetodoPago > 0 ? $idMetodoPago : 'NULL') . ", $montoSql, '$referencia', '$descripcion', 'pendiente')");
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
                    : 'Movimiento registrado (pendiente de control admin)'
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
            $resMov = $conn->query("SELECT m.*, COALESCE(mp.nombre, 'Sin método') AS metodo_nombre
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
            $payload = json_decode(file_get_contents('php://input'), true);
            $idMov = (int)($payload['id_movimiento'] ?? 0);
            $idAdmin = (int)($payload['id_admin_control'] ?? 0);
            $obs = $conn->real_escape_string(trim((string)($payload['observacion_control'] ?? '')));
            if ($idMov <= 0 || $idAdmin <= 0) {
                $response['error'] = 'id_movimiento e id_admin_control son requeridos';
                http_response_code(400);
                break;
            }
            $upd = $conn->query("UPDATE balmanz_movimientos_caja
                                SET estado='confirmado', id_admin_control=$idAdmin, observacion_control='$obs', controlado_at=NOW()
                                WHERE id_movimiento=$idMov AND estado='pendiente'");
            if (!$upd || $conn->affected_rows <= 0) {
                $response['error'] = 'No se pudo aprobar (no existe o no está pendiente)';
                http_response_code(409);
                break;
            }
            $response['success'] = true;
            $response['data'] = ['id_movimiento' => $idMov, 'estado' => 'confirmado'];
            break;

        case 'movimiento_caja_rechazar':
            asegurarTablaMovimientosCajaMysqli($conn);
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
                                SET estado='rechazado', id_admin_control=$idAdmin, observacion_control='$obs', controlado_at=NOW()
                                WHERE id_movimiento=$idMov AND estado='pendiente'");
            if (!$upd || $conn->affected_rows <= 0) {
                $response['error'] = 'No se pudo rechazar (no existe o no está pendiente)';
                http_response_code(409);
                break;
            }
            $response['success'] = true;
            $response['data'] = ['id_movimiento' => $idMov, 'estado' => 'rechazado'];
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

        case 'lista_precios':
            asegurarColumnaProductoTvMysqli($conn);
            $sqlLP = "SELECT p.idProducto, p.codProd, p.nombre, p.precio, p.precioAnterior, p.destacado, p.en_tv, p.descripcionCorta, p.detalle, p.idUnidad, c.nombre AS categoria, u.nombre AS unidad_nombre, u.simbolo AS unidad_simbolo,
                             (SELECT pf.nombre FROM producto_foto pf WHERE pf.idProducto = p.idProducto ORDER BY pf.orden ASC, pf.idProductoFoto ASC LIMIT 1) AS foto_nombre
                      FROM productos p
                      LEFT JOIN (
                          SELECT pc.idProducto, MIN(pc.idCategoria) AS idCategoria
                          FROM producto_categoria pc
                          GROUP BY pc.idProducto
                      ) pcmap ON pcmap.idProducto = p.idProducto
                      LEFT JOIN categorias c ON c.idCategoria = pcmap.idCategoria
                      LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                      WHERE p.activo = 1 AND COALESCE(p.en_tv, 0) = 1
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
                $cat = $catDb !== '' ? $catDb : ($catDesc !== '' ? $catDesc : ($catDetalle !== '' ? $catDetalle : 'Sin categoría'));
                $esOferta = (float)($rowLP['precioAnterior'] ?? 0) > 0 &&
                            (float)($rowLP['precioAnterior']) > (float)($rowLP['precio']);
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
                    'precio'         => (float)$rowLP['precio'],
                    'precio_anterior'=> $esOferta ? (float)$rowLP['precioAnterior'] : null,
                    'descripcion'    => (string)($rowLP['descripcionCorta'] ?? ''),
                    'id_unidad'      => $idUnidad,
                    'unidad_nombre'  => (string)($rowLP['unidad_nombre'] ?? ''),
                    'unidad_simbolo' => $simboloUnidad,
                    'unidad_tipo'    => $unidadTipo,
                    'foto_url'       => $fotoUrl,
                    'en_tv'          => (bool)(int)($rowLP['en_tv'] ?? 0),
                    'destacado'      => (bool)(int)($rowLP['destacado'] ?? 0),
                    'oferta'         => $esOferta,
                ];
            }
            $response['success'] = true;
            $response['data'] = [
                'grupos' => $grupos,
                'config' => loadBalmanzConfig(),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            break;

        case 'tv_noticias':
            $cfgNoticias = loadBalmanzConfig();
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
                'activo' => $activoNoticias,
                'fuente_configurada' => $fuenteNoticias,
                'solo_espanol' => $soloEspanol,
                'titulares' => $titulares,
                'source' => $source,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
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
                    'metodos_pago',
                    'abrir_turno',
                    'estado_turno',
                    'ventas_pendientes',
                    'ventas_historial',
                    'cobrar_venta',
                    'cerrar_turno',
                    'movimiento_caja_crear',
                    'movimientos_caja_turno',
                    'movimiento_caja_aprobar',
                    'movimiento_caja_rechazar',
                    'lista_precios',
                    'tv_noticias',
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
