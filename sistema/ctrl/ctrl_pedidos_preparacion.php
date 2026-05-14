<?php
/**
 * ctrl_pedidos_preparacion.php
 * Controller AJAX para el módulo de Pedidos de Preparación.
 * Ruta: sistema/ctrl/ctrl_pedidos_preparacion.php
 *
 * Acciones:
 *   crear_pedido          POST  — crea pedido + detalle (requiere sesión)
 *   obtener_pedidos       GET   — lista pedidos activos (sin sesión → cocina)
 *   cambiar_estado        POST  — actualiza estado (sin sesión → cocina)
 *   actualizar_item_cantidad POST — actualiza peso/cantidad de un ítem (sin sesión → cocina)
 *   obtener_pedido        GET   — detalle de 1 pedido (requiere sesión → cajero)
 *   crear_balmanz_venta   POST  — convierte pedido en balmanz_venta (requiere sesión → cajero)
 *   vincular_venta        POST  — vincula idVenta y marca vendido (requiere sesión)
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Conexión (PDO) – sube 2 niveles desde ctrl/
require_once __DIR__ . '/../clases/conexion.php';
require_once __DIR__ . '/../clases/precios.php';

$action = $_REQUEST['action'] ?? '';
const PEDIDOS_PREP_RESERVA_TIMEOUT = 900;

// ── Acciones que requieren sesión ──────────────────────────────────────────
$accionesConSesion = ['crear_pedido', 'obtener_pedido', 'crear_balmanz_venta', 'vincular_venta', 'obtener_precios_carrito'];
if (in_array($action, $accionesConSesion, true)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['login']['idUsuario'])) {
        salir(false, null, 'No autorizado');
    }
}

// ── Router ─────────────────────────────────────────────────────────────────
try {
    try {
        asegurarEsquemaPedidosPreparacion($pdo);
    } catch (Throwable $e) {
        // No bloquear la operación principal por permisos de DDL en producción.
    }

    switch ($action) {

        // ------------------------------------------------------------------
        case 'crear_pedido':
            $idCliente = max(0, (int)($_POST['idCliente'] ?? 0));
            $nombreCliente = trim((string)($_POST['nombreCliente'] ?? ''));
            $tipoPrecioRaw = strtolower(trim((string)($_POST['tipoPrecio'] ?? 'minorista')));
            $tipoPrecio    = ($tipoPrecioRaw === 'mayorista') ? 'mayorista' : 'minorista';
            $observaciones = trim(htmlspecialchars($_POST['observaciones'] ?? '', ENT_QUOTES, 'UTF-8')) ?: null;
            $carritoJson   = $_POST['carritoData'] ?? '[]';
            $idUsuario     = (int)$_SESSION['login']['idUsuario'];

            $carrito = json_decode($carritoJson, true);
            if (!is_array($carrito) || empty($carrito)) {
                salir(false, null, 'El carrito está vacío');
            }

            $carritoCalculado = recalcularCarrito($pdo, $carrito, $tipoPrecio, $idCliente);
            $carritoFinal = $carritoCalculado['items'];
            $totalPedido  = (float)$carritoCalculado['total'];
            if (empty($carritoFinal)) {
                salir(false, null, 'El carrito no tiene productos válidos');
            }

            if ($idCliente > 0) {
                $stmtCli = $pdo->prepare("SELECT nombre FROM clientes WHERE idCliente = ? LIMIT 1");
                $stmtCli->execute([$idCliente]);
                $cliRow = $stmtCli->fetch(PDO::FETCH_ASSOC);
                if ($cliRow && !empty($cliRow['nombre'])) {
                    $nombreCliente = trim((string)$cliRow['nombre']);
                }
            }
            if ($nombreCliente === '') $nombreCliente = 'Cliente';
            $nombreCliente = htmlspecialchars($nombreCliente, ENT_QUOTES, 'UTF-8');

            // Generar codPedido único: 4 letras + 4 números (P-ABCD1234)
            $intentos = 0;
            do {
                $letras  = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4);
                $numeros = str_pad((string)rand(0, 9999), 4, '0', STR_PAD_LEFT);
                $codPedido = 'P' . $letras . $numeros;
                $chk = $pdo->prepare("SELECT COUNT(*) FROM pedidos_preparacion WHERE codPedido = ?");
                $chk->execute([$codPedido]);
                $existe = (int)$chk->fetchColumn();
                $intentos++;
            } while ($existe > 0 && $intentos < 10);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO pedidos_preparacion
                    (codPedido, nombreCliente, tipoPrecio, idCliente, observaciones, idUsuario, total, estado)
                VALUES
                    (:cod, :cli, :tipo, :idc, :obs, :uid, :total, 'pendiente')
            ");
            $stmt->execute([
                ':cod'   => $codPedido,
                ':cli'   => $nombreCliente,
                ':tipo'  => $tipoPrecio,
                ':idc'   => $idCliente > 0 ? $idCliente : null,
                ':obs'   => $observaciones,
                ':uid'   => $idUsuario,
                ':total' => $totalPedido,
            ]);
            $idPedidoPrep = (int)$pdo->lastInsertId();

            $stmtDet = $pdo->prepare("
                INSERT INTO pedidos_preparacion_detalle
                    (idPedidoPrep, idProducto, nombre, cantidad, precio, subtotal)
                VALUES
                    (:idpp, :idp, :nom, :cant, :precio, :sub)
            ");
            foreach ($carritoFinal as $item) {
                $stmtDet->execute([
                    ':idpp'   => $idPedidoPrep,
                    ':idp'    => ($item['idProducto'] ?? null) ? (int)$item['idProducto'] : null,
                    ':nom'    => htmlspecialchars(substr($item['nombre'] ?? '', 0, 200), ENT_QUOTES, 'UTF-8'),
                    ':cant'   => abs((float)($item['cantidad'] ?? 1)),
                    ':precio' => abs((float)($item['precio']   ?? 0)),
                    ':sub'    => abs((float)($item['subtotal'] ?? 0)),
                ]);
            }

            $pdo->commit();
            salir(true, ['idPedidoPrep' => $idPedidoPrep, 'codPedido' => $codPedido]);
            break;

        // ------------------------------------------------------------------
        case 'obtener_precios_carrito':
            $idCliente = max(0, (int)($_POST['idCliente'] ?? 0));
            $tipoPrecioRaw = strtolower(trim((string)($_POST['tipoPrecio'] ?? 'minorista')));
            $tipoPrecio    = ($tipoPrecioRaw === 'mayorista') ? 'mayorista' : 'minorista';
            $carritoJson   = $_POST['carritoData'] ?? '[]';
            $carrito       = json_decode($carritoJson, true);
            if (!is_array($carrito)) {
                salir(false, null, 'Carrito inválido');
            }
            $recalc = recalcularCarrito($pdo, $carrito, $tipoPrecio, $idCliente);
            salir(true, [
                'items'      => $recalc['items'],
                'total'      => $recalc['total'],
                'tipoPrecio' => $tipoPrecio,
                'idCliente'  => $idCliente,
            ]);
            break;

        // ------------------------------------------------------------------
        case 'obtener_pedidos':
            // Sin sesión requerida — para cocina
            limpiarReservasExpiradasPdo($pdo, 'pedidos_preparacion', "estado != 'vendido'");
            $stmt = $pdo->query("
                SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                      p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta, p.fechaPreparado,
                      p.reservado_por_cajero_id, p.reservado_por_cajero_nombre, p.reservado_at
                FROM pedidos_preparacion p
                WHERE p.estado != 'vendido'
                ORDER BY p.fechaAlta ASC
            ");
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Cargar detalle por pedido
            $stmtDet = $pdo->prepare("
                SELECT d.idDetalle, d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
                       COALESCE(p.idUnidad, 1) AS idUnidad,
                       UPPER(TRIM(COALESCE(u.simbolo, ''))) AS unidad_simbolo,
                       COALESCE(u.nombre, '') AS unidad_nombre
                FROM pedidos_preparacion_detalle d
                LEFT JOIN productos p ON p.idProducto = d.idProducto
                LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                WHERE d.idPedidoPrep = ?
                ORDER BY idDetalle ASC
            ");
            foreach ($pedidos as &$p) {
                $stmtDet->execute([$p['idPedidoPrep']]);
                $p['detalle'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
            }
            unset($p);

            salir(true, $pedidos);
            break;

        // ------------------------------------------------------------------
        case 'cambiar_estado':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            $nuevoEstado  = $_POST['estado'] ?? '';
            $estadosValidos = ['pendiente', 'en_preparacion', 'preparado'];

            if ($idPedidoPrep <= 0 || !in_array($nuevoEstado, $estadosValidos, true)) {
                salir(false, null, 'Datos inválidos');
            }

            // Verificar que el pedido existe y no está vendido
            $chk = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ?");
            $chk->execute([$idPedidoPrep]);
            $row = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$row || $row['estado'] === 'vendido') {
                salir(false, null, 'Pedido no disponible para cambio de estado');
            }

            $fechaPrep = ($nuevoEstado === 'preparado') ? ', fechaPreparado = NOW()' : '';
            $stmt = $pdo->prepare("
                UPDATE pedidos_preparacion
                SET estado = ? $fechaPrep
                WHERE idPedidoPrep = ?
            ");
            $stmt->execute([$nuevoEstado, $idPedidoPrep]);

            salir(true, ['idPedidoPrep' => $idPedidoPrep, 'estado' => $nuevoEstado]);
            break;

        // ------------------------------------------------------------------
        case 'liberar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            $idCajero     = (int)($_POST['idCajero'] ?? 0);
            if ($idPedidoPrep <= 0) salir(false, null, 'ID inválido');

            // Libera la reserva del pedido
            $stmt = $pdo->prepare("UPDATE pedidos_preparacion
                SET reservado_por_cajero_id = NULL,
                    reservado_por_cajero_nombre = NULL,
                    reservado_at = NULL
                WHERE idPedidoPrep = ?");
            $stmt->execute([$idPedidoPrep]);

            // También libera la balmanz_venta vinculada a este pedido (si existe)
            try {
                $colsV = $pdo->query("SHOW COLUMNS FROM balmanz_ventas LIKE 'id_pedido_prep'")->fetchAll();
                if (!empty($colsV)) {
                    $stmtV = $pdo->prepare("UPDATE balmanz_ventas
                        SET reservado_por_cajero_id = NULL,
                            reservado_por_cajero_nombre = NULL,
                            reservado_at = NULL
                        WHERE id_pedido_prep = ?
                          AND estado_cobro IN ('pendiente','parcial')");
                    $stmtV->execute([$idPedidoPrep]);
                }
            } catch (Throwable $e) { /* columna no existe aún, ignorar */ }

            salir(true, ['idPedidoPrep' => $idPedidoPrep]);
            break;

        // ------------------------------------------------------------------
        case 'actualizar_item_cantidad':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            $idDetalle = (int)($_POST['idDetalle'] ?? 0);
            $cantidadRaw = (float)($_POST['cantidad'] ?? 0);
            $cantidad = round($cantidadRaw, 3);

            if ($idPedidoPrep <= 0 || $idDetalle <= 0 || $cantidad <= 0) {
                salir(false, null, 'Datos inválidos para actualizar cantidad');
            }

            $chkPedido = $pdo->prepare("SELECT estado FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
            $chkPedido->execute([$idPedidoPrep]);
            $pedidoRow = $chkPedido->fetch(PDO::FETCH_ASSOC);
            if (!$pedidoRow) {
                salir(false, null, 'Pedido no encontrado');
            }
            if (($pedidoRow['estado'] ?? '') === 'vendido') {
                salir(false, null, 'No se puede editar un pedido vendido');
            }

            $stmtItem = $pdo->prepare("SELECT precio FROM pedidos_preparacion_detalle WHERE idDetalle = ? AND idPedidoPrep = ? LIMIT 1");
            $stmtItem->execute([$idDetalle, $idPedidoPrep]);
            $item = $stmtItem->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                salir(false, null, 'Ítem no encontrado para ese pedido');
            }

            $precio = (float)($item['precio'] ?? 0);
            $subtotal = round($precio * $cantidad, 2);

            $pdo->beginTransaction();
            $updDet = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET cantidad = ?, subtotal = ? WHERE idDetalle = ? AND idPedidoPrep = ?");
            $updDet->execute([$cantidad, $subtotal, $idDetalle, $idPedidoPrep]);

            $updTotal = $pdo->prepare("UPDATE pedidos_preparacion SET total = (SELECT COALESCE(SUM(subtotal),0) FROM pedidos_preparacion_detalle WHERE idPedidoPrep = ?) WHERE idPedidoPrep = ?");
            $updTotal->execute([$idPedidoPrep, $idPedidoPrep]);

            $selTotal = $pdo->prepare("SELECT total FROM pedidos_preparacion WHERE idPedidoPrep = ? LIMIT 1");
            $selTotal->execute([$idPedidoPrep]);
            $totalPedido = (float)($selTotal->fetchColumn() ?: 0);
            $pdo->commit();

            salir(true, [
                'idPedidoPrep' => $idPedidoPrep,
                'idDetalle' => $idDetalle,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
                'total' => $totalPedido,
            ]);
            break;

        // ------------------------------------------------------------------
        case 'obtener_pedido':
            $idPedidoPrep = (int)($_GET['idPedidoPrep'] ?? $_POST['idPedidoPrep'] ?? 0);
            if ($idPedidoPrep <= 0) salir(false, null, 'ID inválido');

            $stmt = $pdo->prepare("
                SELECT p.idPedidoPrep, p.codPedido, p.nombreCliente, p.observaciones,
                      p.tipoPrecio, p.idCliente, p.estado, p.total, p.fechaAlta, p.idVenta,
                      p.reservado_por_cajero_id, p.reservado_por_cajero_nombre, p.reservado_at
                FROM pedidos_preparacion p
                WHERE p.idPedidoPrep = ?
                LIMIT 1
            ");
            $stmt->execute([$idPedidoPrep]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pedido) salir(false, null, 'Pedido no encontrado');

            $stmtDet = $pdo->prepare("
                SELECT d.idDetalle, d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
                       COALESCE(p.idUnidad, 1) AS idUnidad,
                       UPPER(TRIM(COALESCE(u.simbolo, ''))) AS unidad_simbolo,
                       COALESCE(u.nombre, '') AS unidad_nombre
                FROM pedidos_preparacion_detalle d
                LEFT JOIN productos p ON p.idProducto = d.idProducto
                LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
                WHERE d.idPedidoPrep = ?
                ORDER BY idDetalle ASC
            ");
            $stmtDet->execute([$idPedidoPrep]);
            $pedido['detalle'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            salir(true, $pedido);
            break;

        // ------------------------------------------------------------------
        case 'crear_balmanz_venta':
            /**
             * Convierte un pedido preparado en una balmanz_venta para que el cajero
             * pueda procesarlo en su panel de cobro.
             * Devuelve: { venta_id }
             */
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            if ($idPedidoPrep <= 0) salir(false, null, 'ID inválido');

            $nombreCajero = trim((string)($_SESSION['login']['nombre'] ?? 'Cajero'));
            $idCajero     = (int)($_SESSION['login']['idUsuario'] ?? 0);
            if ($idCajero <= 0) salir(false, null, 'No autorizado');

            limpiarReservasExpiradasPdo($pdo, 'pedidos_preparacion', "estado != 'vendido'");
            asegurarColumnasReservaBalmanzVentasPdo($pdo);
            limpiarReservasExpiradasPdo($pdo, 'balmanz_ventas', "estado_cobro IN ('pendiente','parcial')");

            $reservaPedido = reservarRegistroPdo($pdo, 'pedidos_preparacion', 'idPedidoPrep', $idPedidoPrep, true, $idCajero, $nombreCajero, "estado = 'preparado'", 'El pedido');
            if (empty($reservaPedido['ok'])) {
                salir(false, null, $reservaPedido['mensaje'] ?? 'No se pudo reservar el pedido');
            }

            // Obtener pedido
            $stmt = $pdo->prepare("
                SELECT idPedidoPrep, codPedido, nombreCliente, total, estado, tipoPrecio, idCliente
                FROM pedidos_preparacion
                WHERE idPedidoPrep = ? AND estado = 'preparado'
                LIMIT 1
            ");
            $stmt->execute([$idPedidoPrep]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pedido) salir(false, null, 'Pedido no disponible (debe estar en estado "preparado")');

            // Obtener detalle
            $stmtDet = $pdo->prepare("
                SELECT idProducto, nombre, cantidad, precio, subtotal
                FROM pedidos_preparacion_detalle
                WHERE idPedidoPrep = ? ORDER BY idDetalle ASC
            ");
            $stmtDet->execute([$idPedidoPrep]);
            $detalle = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            // Recotizar detalle para evitar precios/costos desactualizados o en cero
            $tipoPrecioPedido = strtolower(trim((string)($pedido['tipoPrecio'] ?? 'minorista')));
            $tipoPrecioPedido = ($tipoPrecioPedido === 'mayorista') ? 'mayorista' : 'minorista';
            $idClientePedido = max(0, (int)($pedido['idCliente'] ?? 0));
            $carritoRecalc = [];
            foreach ($detalle as $d) {
                $idProductoDet = (int)($d['idProducto'] ?? 0);
                $cantidadDet = (float)($d['cantidad'] ?? 0);
                if ($idProductoDet <= 0 || $cantidadDet <= 0) {
                    continue;
                }
                $carritoRecalc[] = [
                    'idProducto' => $idProductoDet,
                    'cantidad' => $cantidadDet,
                    'nombre' => (string)($d['nombre'] ?? ''),
                ];
            }

            $recalc = recalcularCarrito($pdo, $carritoRecalc, $tipoPrecioPedido, $idClientePedido);
            $itemsRecalc = is_array($recalc['items'] ?? null) ? $recalc['items'] : [];
            $mapRecalc = [];
            foreach ($itemsRecalc as $itRecalc) {
                $idProdMap = (int)($itRecalc['idProducto'] ?? 0);
                if ($idProdMap > 0) {
                    $mapRecalc[$idProdMap] = $itRecalc;
                }
            }

            $detalleCotizado = [];
            foreach ($detalle as $d) {
                $idProductoDet = (int)($d['idProducto'] ?? 0);
                $cantidadDet = round((float)($d['cantidad'] ?? 0), 3);
                if ($cantidadDet <= 0) {
                    continue;
                }

                if ($idProductoDet > 0 && isset($mapRecalc[$idProductoDet])) {
                    $rr = $mapRecalc[$idProductoDet];
                    $precio = round((float)($rr['precio'] ?? 0), 2);
                    $subtotal = round((float)($rr['subtotal'] ?? ($precio * $cantidadDet)), 2);
                    $detalleCotizado[] = [
                        'idProducto' => $idProductoDet,
                        'nombre' => (string)($rr['nombre'] ?? $d['nombre'] ?? 'Producto'),
                        'cantidad' => $cantidadDet,
                        'precio' => $precio,
                        'subtotal' => $subtotal,
                    ];
                    continue;
                }

                $precioFallback = round((float)($d['precio'] ?? 0), 2);
                $subtotalFallback = round((float)($d['subtotal'] ?? ($precioFallback * $cantidadDet)), 2);
                $detalleCotizado[] = [
                    'idProducto' => $idProductoDet > 0 ? $idProductoDet : null,
                    'nombre' => (string)($d['nombre'] ?? 'Producto'),
                    'cantidad' => $cantidadDet,
                    'precio' => $precioFallback,
                    'subtotal' => $subtotalFallback,
                ];
            }

            if (!empty($detalleCotizado)) {
                $detalle = $detalleCotizado;
            }

            // Verificar si ya tiene balmanz_venta
            $colsCheck = $pdo->query("SHOW COLUMNS FROM balmanz_ventas")->fetchAll(PDO::FETCH_COLUMN);
            $tieneIdPedido = in_array('id_pedido_prep', $colsCheck, true);
            if ($tieneIdPedido) {
                $dup = $pdo->prepare("SELECT venta_id FROM balmanz_ventas WHERE id_pedido_prep = ? LIMIT 1");
                $dup->execute([$idPedidoPrep]);
                $dupRow = $dup->fetch(PDO::FETCH_ASSOC);
                if ($dupRow) {
                    // Ya ganamos la reserva del pedido: forzar la toma de la venta vinculada
                    // sin importar quién la tenía reservada antes.
                    $pdo->prepare("UPDATE balmanz_ventas
                        SET reservado_por_cajero_id = ?,
                            reservado_por_cajero_nombre = ?,
                            reservado_at = NOW()
                        WHERE venta_id = ?
                          AND estado_cobro IN ('pendiente','parcial')")
                        ->execute([$idCajero, $nombreCajero, (string)$dupRow['venta_id']]);
                    salir(true, ['venta_id' => $dupRow['venta_id'], 'ya_existia' => true]);
                }
            }

            // Agregar columna id_pedido_prep si no existe
            if (!$tieneIdPedido) {
                try {
                    $pdo->exec("ALTER TABLE balmanz_ventas ADD COLUMN id_pedido_prep INT DEFAULT NULL AFTER items_json");
                } catch (PDOException $e) { /* ya existe */ }
            }

            $cantItems  = count($detalle);
            $cantTotal  = array_sum(array_column($detalle, 'cantidad'));
            $totalVenta = round(array_sum(array_map(static function ($it) {
                return (float)($it['subtotal'] ?? 0);
            }, $detalle)), 2);
            $idClienteVenta = max(0, (int)($pedido['idCliente'] ?? 0));
            $modoVentaPedido = $idClienteVenta > 0 ? 'mayorista' : ($tipoPrecioPedido === 'mayorista' ? 'mayorista' : 'minorista');
            $venta_id   = 'PED-' . $pedido['codPedido'] . '-' . time();
            $itemsJson  = json_encode($detalle, JSON_UNESCAPED_UNICODE);

            $pdo->beginTransaction();

            $sqlInsert = "INSERT INTO balmanz_ventas
                (venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre,
                 id_cliente, nombre_cliente, modo_venta, items_count, cantidad_total, total, items_json, id_pedido_prep,
                 reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at)
                VALUES
                (:vid, :idc, :cod, :vend, :id_cli, :cli, :modo_venta, :items, :cant, :total, :json, :idpp, :res_id, :res_nombre, NOW())";
            $stmtV = $pdo->prepare($sqlInsert);
            $stmtV->execute([
                ':vid'   => $venta_id,
                ':idc'   => $idCajero,
                ':cod'   => (string)$idCajero,
                ':vend'  => $nombreCajero,
                ':id_cli' => $idClienteVenta > 0 ? $idClienteVenta : null,
                ':cli'   => $pedido['nombreCliente'],
                ':modo_venta' => $modoVentaPedido,
                ':items' => $cantItems,
                ':cant'  => $cantTotal,
                ':total' => $totalVenta,
                ':json'  => $itemsJson,
                ':idpp'  => $idPedidoPrep,
                ':res_id' => $idCajero,
                ':res_nombre' => $nombreCajero,
            ]);

            // Insertar líneas en balmanz_ventas_detalles
            $stmtDd = $pdo->prepare("INSERT INTO balmanz_ventas_detalles
                (venta_id, id_vendedor, codigo_vendedor, codigo_producto, nombre, precio, cantidad, subtotal, vendedor)
                VALUES (:vid, :idv, :codv, :codp, :nom, :precio, :cant, :sub, :vend)");
            foreach ($detalle as $item) {
                $stmtDd->execute([
                    ':vid'   => $venta_id,
                    ':idv'   => $idCajero,
                    ':codv'  => (string)$idCajero,
                    ':codp'  => $item['idProducto'] ? (string)$item['idProducto'] : '0',
                    ':nom'   => $item['nombre'],
                    ':precio'=> (float)$item['precio'],
                    ':cant'  => (float)$item['cantidad'],
                    ':sub'   => (float)$item['subtotal'],
                    ':vend'  => $nombreCajero,
                ]);
            }

            // Sincronizar detalle y total recotizados en el pedido de preparación
            $stmtUpdDet = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET precio = :precio, subtotal = :subtotal WHERE idPedidoPrep = :idpp AND idProducto = :idp");
            foreach ($detalle as $item) {
                $idProdSync = (int)($item['idProducto'] ?? 0);
                if ($idProdSync <= 0) {
                    continue;
                }
                $stmtUpdDet->execute([
                    ':precio' => (float)($item['precio'] ?? 0),
                    ':subtotal' => (float)($item['subtotal'] ?? 0),
                    ':idpp' => $idPedidoPrep,
                    ':idp' => $idProdSync,
                ]);
            }
            $stmtUpdTotal = $pdo->prepare("UPDATE pedidos_preparacion SET total = :total WHERE idPedidoPrep = :idpp");
            $stmtUpdTotal->execute([
                ':total' => $totalVenta,
                ':idpp' => $idPedidoPrep,
            ]);

            $pdo->commit();
            salir(true, ['venta_id' => $venta_id]);
            break;

        // ------------------------------------------------------------------
        case 'vincular_venta':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            $idVenta      = (int)($_POST['idVenta']      ?? 0);
            if ($idPedidoPrep <= 0) salir(false, null, 'ID de pedido inválido');

            $stmt = $pdo->prepare("
                UPDATE pedidos_preparacion
                SET estado = 'vendido',
                    idVenta = :idv,
                    reservado_por_cajero_id = NULL,
                    reservado_por_cajero_nombre = NULL,
                    reservado_at = NULL
                WHERE idPedidoPrep = :idpp AND estado != 'vendido'
            ");
            $stmt->execute([':idv' => $idVenta > 0 ? $idVenta : null, ':idpp' => $idPedidoPrep]);

            salir(true, ['idPedidoPrep' => $idPedidoPrep, 'estado' => 'vendido']);
            break;

        // ------------------------------------------------------------------
        default:
            salir(false, null, 'Acción no reconocida');
    }
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    try {
        $logMsg = '[' . date('Y-m-d H:i:s') . '] '
            . 'action=' . ($action ?? '')
            . ' | error=' . $e->getMessage()
            . ' | file=' . $e->getFile()
            . ' | line=' . $e->getLine()
            . PHP_EOL;
        file_put_contents(__DIR__ . '/../tmp_pedidos_preparacion_error.log', $logMsg, FILE_APPEND);
    } catch (Throwable $logErr) {
        // Ignorar errores de logging
    }
    salir(false, null, 'Error de base de datos');
} catch (Exception $e) {
    salir(false, null, $e->getMessage());
}

// ── Helper ────────────────────────────────────────────────────────────────
function salir(bool $success, $data = null, string $error = ''): void {
    echo json_encode(['success' => $success, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function asegurarEsquemaPedidosPreparacion(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_preparacion (
        idPedidoPrep INT NOT NULL AUTO_INCREMENT,
        codPedido VARCHAR(20) NOT NULL,
        nombreCliente VARCHAR(200) NOT NULL DEFAULT 'Cliente',
        tipoPrecio ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista',
        idCliente INT NULL,
        observaciones TEXT NULL,
        estado ENUM('pendiente','en_preparacion','preparado','vendido') NOT NULL DEFAULT 'pendiente',
        idUsuario INT NULL,
        idUsuarioPrep INT NULL,
        idVenta INT NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fechaPreparado TIMESTAMP NULL,
        PRIMARY KEY (idPedidoPrep),
        UNIQUE KEY uq_codPedido (codPedido),
        KEY idx_idCliente (idCliente),
        KEY idx_estado (estado),
        KEY idx_fechaAlta (fechaAlta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_preparacion_detalle (
        idDetalle INT NOT NULL AUTO_INCREMENT,
        idPedidoPrep INT NOT NULL,
        idProducto INT NULL,
        nombre VARCHAR(200) NOT NULL DEFAULT '',
        cantidad DECIMAL(12,3) NOT NULL DEFAULT 1.000,
        precio DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (idDetalle),
        KEY idx_idPedidoPrep (idPedidoPrep)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_preparacion' AND COLUMN_NAME = ?");

    $stmtCol->execute(['tipoPrecio']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN tipoPrecio ENUM('minorista','mayorista') NOT NULL DEFAULT 'minorista' AFTER nombreCliente");
    }

    $stmtCol->execute(['idCliente']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN idCliente INT NULL AFTER tipoPrecio");
    }

    $stmtCol->execute(['reservado_por_cajero_id']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_por_cajero_id INT NULL DEFAULT NULL AFTER idVenta");
    }

    $stmtCol->execute(['reservado_por_cajero_nombre']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_por_cajero_nombre VARCHAR(120) NULL DEFAULT NULL AFTER reservado_por_cajero_id");
    }

    $stmtCol->execute(['reservado_at']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN reservado_at DATETIME NULL DEFAULT NULL AFTER reservado_por_cajero_nombre");
    }
}

function asegurarColumnasReservaBalmanzVentasPdo(PDO $pdo): void {
    $stmtCol = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'balmanz_ventas' AND COLUMN_NAME = ?");

    $stmtCol->execute(['reservado_por_cajero_id']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE balmanz_ventas ADD COLUMN reservado_por_cajero_id INT NULL DEFAULT NULL AFTER id_pedido_prep");
    }

    $stmtCol->execute(['reservado_por_cajero_nombre']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE balmanz_ventas ADD COLUMN reservado_por_cajero_nombre VARCHAR(120) NULL DEFAULT NULL AFTER reservado_por_cajero_id");
    }

    $stmtCol->execute(['reservado_at']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE balmanz_ventas ADD COLUMN reservado_at DATETIME NULL DEFAULT NULL AFTER reservado_por_cajero_nombre");
    }
}

function limpiarReservasExpiradasPdo(PDO $pdo, string $tabla, string $condicionExtra = '1=1'): void {
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    if ($tablaSafe === '') {
        return;
    }
    $pdo->exec("UPDATE $tablaSafe
        SET reservado_por_cajero_id = NULL,
            reservado_por_cajero_nombre = NULL,
            reservado_at = NULL
        WHERE reservado_at IS NOT NULL
          AND TIMESTAMPDIFF(SECOND, reservado_at, NOW()) > " . PEDIDOS_PREP_RESERVA_TIMEOUT . "
          AND ($condicionExtra)");
}

function reservarRegistroPdo(PDO $pdo, string $tabla, string $idCampo, $idValor, bool $esNumerico, int $idCajero, string $nombreCajero, string $condicionExtra, string $descripcion): array {
    $tablaSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $tabla);
    $idCampoSafe = preg_replace('/[^a-zA-Z0-9_]+/', '', $idCampo);
    if ($tablaSafe === '' || $idCampoSafe === '') {
        return ['ok' => false, 'mensaje' => 'Tabla inválida'];
    }

    $sql = "UPDATE $tablaSafe
        SET reservado_por_cajero_id = :idCajero,
            reservado_por_cajero_nombre = :nombreCajero,
            reservado_at = NOW()
        WHERE $idCampoSafe = :idRegistro
          AND ($condicionExtra)
          AND (
            reservado_por_cajero_id IS NULL
            OR reservado_at IS NULL
            OR TIMESTAMPDIFF(SECOND, reservado_at, NOW()) > " . PEDIDOS_PREP_RESERVA_TIMEOUT . "
            OR reservado_por_cajero_id = :idCajeroMismo
          )";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':idCajero', $idCajero, PDO::PARAM_INT);
    $stmt->bindValue(':nombreCajero', $nombreCajero, PDO::PARAM_STR);
    if ($esNumerico) {
        $stmt->bindValue(':idRegistro', (int)$idValor, PDO::PARAM_INT);
    } else {
        $stmt->bindValue(':idRegistro', (string)$idValor, PDO::PARAM_STR);
    }
    $stmt->bindValue(':idCajeroMismo', $idCajero, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        return ['ok' => true];
    }

    $stmtEstado = $pdo->prepare("SELECT reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at FROM $tablaSafe WHERE $idCampoSafe = :idRegistro LIMIT 1");
    if ($esNumerico) {
        $stmtEstado->bindValue(':idRegistro', (int)$idValor, PDO::PARAM_INT);
    } else {
        $stmtEstado->bindValue(':idRegistro', (string)$idValor, PDO::PARAM_STR);
    }
    $stmtEstado->execute();
    $estado = $stmtEstado->fetch(PDO::FETCH_ASSOC) ?: null;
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

function puedeResolverPrecioCliente(PDO $pdo): bool {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto_precio_cliente'");
        $stmt->execute();
        $cache = ((int)$stmt->fetchColumn() > 0);
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

function recalcularCarrito(PDO $pdo, array $carrito, string $tipoPrecio, int $idCliente): array {
    $ids = [];
    foreach ($carrito as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        if ($idProducto > 0) $ids[$idProducto] = true;
    }
    if (empty($ids)) return ['items' => [], 'total' => 0.0];

    $idsList = array_keys($ids);
    $placeholders = implode(',', array_fill(0, count($idsList), '?'));
    $stmtProd = $pdo->prepare("SELECT idProducto, nombre, precio, precioMayorista FROM productos WHERE idProducto IN ($placeholders)");
    $stmtProd->execute($idsList);
    $rows = $stmtProd->fetchAll(PDO::FETCH_ASSOC);
    $map = [];
    foreach ($rows as $row) {
        $map[(int)$row['idProducto']] = $row;
    }

    $items = [];
    $total = 0.0;
    foreach ($carrito as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        if ($idProducto <= 0 || $cantidad <= 0 || !isset($map[$idProducto])) continue;

        $prod = $map[$idProducto];
        $precioMinorista = (float)($prod['precio'] ?? 0);
        $precioMayorista = (float)($prod['precioMayorista'] ?? 0);

        $precio = 0.0;
        if ($idCliente > 0 && puedeResolverPrecioCliente($pdo)) {
            try {
                $precio = (float)getPrecioParaCliente($idProducto, $idCliente);
            } catch (Throwable $e) {
                $precio = 0.0;
            }
        }

        if ($precio <= 0) {
            if ($tipoPrecio === 'mayorista') {
                $precio = $precioMayorista > 0 ? $precioMayorista : $precioMinorista;
            } else {
                $precio = $precioMinorista;
            }
        }

        $precio = round(max(0, $precio), 2);
        $cantidad = round(max(0.001, $cantidad), 3);
        $subtotal = round($precio * $cantidad, 2);
        $total += $subtotal;

        $items[] = [
            'idProducto' => $idProducto,
            'nombre'     => (string)($prod['nombre'] ?? ($item['nombre'] ?? 'Producto')),
            'cantidad'   => $cantidad,
            'precio'     => $precio,
            'subtotal'   => $subtotal,
        ];
    }

    return ['items' => $items, 'total' => round($total, 2)];
}
