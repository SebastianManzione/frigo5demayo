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
 *   buscar_por_codigo     POST  — busca pedido por codPedido / código escaneado (requiere sesión → cajero)
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Conexión (PDO) – sube 2 niveles desde ctrl/
require_once __DIR__ . '/../clases/conexion.php';
// Alinear con MySQL (America/Buenos_Aires). Sin esto, time()/strtotime inflan minutos ~5h.
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('America/Argentina/Buenos_Aires');
}
require_once __DIR__ . '/../clases/precios.php';
require_once __DIR__ . '/../clases/pedidosPreparacion.php';
require_once __DIR__ . '/../clases/entregaLocal.php';

$action = $_REQUEST['action'] ?? '';

// Acciones de tablet de entrega: sesión O token permanente (?k= / tablet_token)
$accionesTabletToken = ['obtener_listos_entregar', 'marcar_entregado'];
$accionesConSesion = [
    'crear_pedido', 'actualizar_pedido', 'obtener_pedido', 'crear_balmanz_venta',
    'vincular_venta', 'obtener_precios_carrito', 'buscar_por_codigo',
    'obtener_historial_entregas', 'obtener_detalle_entrega',
];

$tabletTokenReq = trim((string)($_REQUEST['tablet_token'] ?? $_REQUEST['k'] ?? $_SERVER['HTTP_X_ENTREGA_TOKEN'] ?? ''));
$accesoTabletOk = in_array($action, $accionesTabletToken, true) && entregaLocalValidarTokenTablet($tabletTokenReq, $pdo);

if (in_array($action, $accionesConSesion, true) || (in_array($action, $accionesTabletToken, true) && !$accesoTabletOk)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['login']['idUsuario']) && !$accesoTabletOk) {
        salir(false, null, 'No autorizado');
    }
}

// ── Router ─────────────────────────────────────────────────────────────────
try {
    try {
        pedidosPrepAsegurarEsquema($pdo);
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
            $fechaProgramada = pedidosPrepNormalizarFechaProgramada($_POST['fechaProgramada'] ?? null);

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
                    (codPedido, nombreCliente, tipoPrecio, idCliente, observaciones, idUsuario, total, estado, fechaProgramada)
                VALUES
                    (:cod, :cli, :tipo, :idc, :obs, :uid, :total, 'pendiente', :fprog)
            ");
            $stmt->execute([
                ':cod'   => $codPedido,
                ':cli'   => $nombreCliente,
                ':tipo'  => $tipoPrecio,
                ':idc'   => $idCliente > 0 ? $idCliente : null,
                ':obs'   => $observaciones,
                ':uid'   => $idUsuario,
                ':total' => $totalPedido,
                ':fprog' => $fechaProgramada,
            ]);
            $idPedidoPrep = (int)$pdo->lastInsertId();

            pedidosPrepInsertarDetalleDesdeCarrito($pdo, $idPedidoPrep, $carritoFinal);

            $pdo->commit();
            salir(true, [
                'idPedidoPrep' => $idPedidoPrep,
                'codPedido' => $codPedido,
                'fechaProgramada' => $fechaProgramada,
            ]);
            break;

        // ------------------------------------------------------------------
        case 'actualizar_pedido':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
            if ($idPedidoPrep <= 0) salir(false, null, 'ID de pedido inválido');

            $idCliente = max(0, (int)($_POST['idCliente'] ?? 0));
            $nombreCliente = trim((string)($_POST['nombreCliente'] ?? ''));
            $tipoPrecioRaw = strtolower(trim((string)($_POST['tipoPrecio'] ?? 'minorista')));
            $tipoPrecio = ($tipoPrecioRaw === 'mayorista') ? 'mayorista' : 'minorista';
            $observaciones = trim(htmlspecialchars($_POST['observaciones'] ?? '', ENT_QUOTES, 'UTF-8')) ?: null;
            $carritoJson = $_POST['carritoData'] ?? '[]';
            $fechaProgramada = pedidosPrepNormalizarFechaProgramada($_POST['fechaProgramada'] ?? null);
            $carrito = json_decode($carritoJson, true);
            if (!is_array($carrito) || empty($carrito)) {
                salir(false, null, 'El carrito está vacío');
            }

            $carritoCalculado = recalcularCarrito($pdo, $carrito, $tipoPrecio, $idCliente);
            $carritoFinal = $carritoCalculado['items'];
            $totalPedido = (float)$carritoCalculado['total'];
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
            if ($nombreCliente === '') {
                $nombreCliente = 'Cliente';
            }

            try {
                $data = pedidosPrepActualizarPedido(
                    $pdo,
                    $idPedidoPrep,
                    $nombreCliente,
                    $idCliente,
                    $tipoPrecio,
                    $observaciones,
                    $carritoFinal,
                    $totalPedido,
                    $fechaProgramada
                );
                salir(true, $data);
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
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
            salir(true, pedidosPrepObtenerActivos($pdo));
            break;

        case 'obtener_pedidos_cancelados':
            salir(true, pedidosPrepObtenerCancelados($pdo));
            break;

        case 'obtener_panel':
            $limite = max(10, min(100, (int)($_GET['limite'] ?? $_POST['limite'] ?? 50)));
            salir(true, pedidosPrepObtenerPanelCocina($pdo, $limite));
            break;

        case 'obtener_historial':
            $desde = trim((string)($_GET['desde'] ?? $_POST['desde'] ?? date('Y-m-d', strtotime('-7 days'))));
            $hasta = trim((string)($_GET['hasta'] ?? $_POST['hasta'] ?? date('Y-m-d')));
            $estado = trim((string)($_GET['estado'] ?? $_POST['estado'] ?? 'todos'));
            $busqueda = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
            $limite = max(20, min(500, (int)($_GET['limite'] ?? $_POST['limite'] ?? 200)));
            salir(true, pedidosPrepObtenerHistorial($pdo, $desde, $hasta, $estado, $busqueda, $limite));
            break;

        case 'buscar_por_codigo':
            $codigoRaw = trim((string)($_POST['codigo'] ?? $_GET['codigo'] ?? ''));
            if ($codigoRaw === '') {
                salir(false, null, 'Código requerido');
            }
            $pedido = pedidosPrepBuscarPorCodigo($pdo, $codigoRaw);
            if (!$pedido) {
                salir(false, null, 'Pedido no encontrado');
            }
            salir(true, $pedido);
            break;

        case 'cancelar_pedido':
            try {
                $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
                if (!empty($_POST['borrar'])) {
                    salir(true, pedidosPrepEliminar($pdo, $idPedidoPrep));
                } else {
                    salir(true, pedidosPrepCancelar($pdo, $idPedidoPrep));
                }
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
            break;

        case 'borrar_pedido':
        case 'eliminar_pedido':
            try {
                $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
                salir(true, pedidosPrepEliminar($pdo, $idPedidoPrep));
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
            break;

        case 'borrar_cancelados':
        case 'purgar_cancelados':
            try {
                salir(true, pedidosPrepPurgarCancelados($pdo));
            } catch (Throwable $e) {
                salir(false, null, 'Error al purgar pedidos cancelados: ' . $e->getMessage());
            }
            break;

        case 'reactivar_pedido':
            try {
                $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
                salir(true, pedidosPrepReactivar($pdo, $idPedidoPrep));
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
            break;

        // ------------------------------------------------------------------
        case 'cambiar_estado':
            try {
                $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
                $nuevoEstado  = (string)($_POST['estado'] ?? '');
                salir(true, pedidosPrepCambiarEstado($pdo, $idPedidoPrep, $nuevoEstado));
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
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
            try {
                $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? 0);
                $idDetalle = (int)($_POST['idDetalle'] ?? 0);
                $cantidad = (float)($_POST['cantidad'] ?? 0);
                $idUnidad = isset($_POST['idUnidad']) ? (int)$_POST['idUnidad'] : null;
                salir(true, pedidosPrepActualizarCantidad($pdo, $idPedidoPrep, $idDetalle, $cantidad, $idUnidad));
            } catch (InvalidArgumentException $e) {
                salir(false, null, $e->getMessage());
            } catch (RuntimeException $e) {
                salir(false, null, $e->getMessage());
            }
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
                       COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
                       COALESCE(d.idUnidad, p.idUnidad, 1) AS idUnidad,
                       UPPER(TRIM(COALESCE(u.simbolo, ''))) AS unidad_simbolo,
                       COALESCE(u.nombre, '') AS unidad_nombre
                FROM pedidos_preparacion_detalle d
                LEFT JOIN productos p ON p.idProducto = d.idProducto
                LEFT JOIN unidades u ON u.idUnidad = COALESCE(d.idUnidad, p.idUnidad, 1)
                WHERE d.idPedidoPrep = ?
                ORDER BY idDetalle ASC
            ");
            $stmtDet->execute([$idPedidoPrep]);
            $pedido['detalle'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            $ventaVinculada = pedidosPrepObtenerVentaVinculada($pdo, $idPedidoPrep);
            $pedido['venta_id'] = $ventaVinculada ? (string)($ventaVinculada['venta_id'] ?? '') : '';
            $pedido['estado_cobro_venta'] = $ventaVinculada ? (string)($ventaVinculada['estado_cobro'] ?? '') : '';
            $pedido['bloqueado_cocina'] = pedidosPrepVentaBloqueaCocina($ventaVinculada) ? 1 : 0;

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

            pedidosPrepLimpiarReservas($pdo, 'pedidos_preparacion', "estado NOT IN ('vendido','cancelado','listo_para_entregar','entregado')");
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
                SELECT d.idDetalle, d.idProducto, d.nombre, d.cantidad, d.precio, d.subtotal,
                       COALESCE(d.estadoItem, 'pendiente') AS estadoItem,
                       COALESCE(p.codProd, d.idProducto) AS codProd
                FROM pedidos_preparacion_detalle d
                LEFT JOIN productos p ON p.idProducto = d.idProducto
                WHERE d.idPedidoPrep = ? ORDER BY d.idDetalle ASC
            ");
            $stmtDet->execute([$idPedidoPrep]);
            $filasDetalle = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            $cotizado = pedidosPrepDetalleCotizadoDesdeFilas($filasDetalle);
            $detalle = $cotizado['items'];
            if (empty($detalle)) {
                salir(false, null, 'El pedido no tiene ítems válidos');
            }

            $tipoPrecioPedido = strtolower(trim((string)($pedido['tipoPrecio'] ?? 'minorista')));
            $tipoPrecioPedido = ($tipoPrecioPedido === 'mayorista') ? 'mayorista' : 'minorista';
            $idClientePedido = max(0, (int)($pedido['idCliente'] ?? 0));

            // Solo recotizar desde catálogo ítems que quedaron sin precio (pesado en cocina tiene prioridad)
            $carritoSinPrecio = [];
            $idxsSinPrecio = [];
            foreach ($detalle as $idx => $item) {
                if ((float)($item['precio'] ?? 0) > 0) {
                    continue;
                }
                $idProductoDet = (int)($item['idProducto'] ?? 0);
                if ($idProductoDet <= 0) {
                    continue;
                }
                $idxsSinPrecio[] = $idx;
                $carritoSinPrecio[] = [
                    'idProducto' => $idProductoDet,
                    'cantidad' => (float)($item['cantidad'] ?? 0),
                    'nombre' => (string)($item['nombre'] ?? ''),
                ];
            }
            if (!empty($carritoSinPrecio)) {
                $recalc = recalcularCarrito($pdo, $carritoSinPrecio, $tipoPrecioPedido, $idClientePedido);
                $recalcItems = (array)($recalc['items'] ?? []);
                foreach ($idxsSinPrecio as $i => $idx) {
                    if (!isset($recalcItems[$i])) {
                        continue;
                    }
                    $rr = $recalcItems[$i];
                    $cantidadDet = round((float)($detalle[$idx]['cantidad'] ?? 0), 3);
                    $precio = round((float)($rr['precio'] ?? 0), 2);
                    $detalle[$idx]['precio'] = $precio;
                    $detalle[$idx]['subtotal'] = round((float)($rr['subtotal'] ?? ($precio * $cantidadDet)), 2);
                    $detalle[$idx]['nombre'] = (string)($rr['nombre'] ?? $detalle[$idx]['nombre'] ?? 'Producto');
                }
            }

            $totalVenta = round(array_sum(array_map(static function ($it) {
                return (float)($it['subtotal'] ?? 0);
            }, $detalle)), 2);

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
                    $ventaIdDup = (string)$dupRow['venta_id'];
                    $pdo->prepare("UPDATE balmanz_ventas
                        SET reservado_por_cajero_id = ?,
                            reservado_por_cajero_nombre = ?,
                            reservado_at = NOW(),
                            estado_cobro = CASE
                                WHEN estado_cobro IS NULL OR TRIM(estado_cobro) = '' THEN 'pendiente'
                                ELSE estado_cobro
                            END,
                            saldo_pendiente = CASE
                                WHEN (saldo_pendiente IS NULL OR saldo_pendiente <= 0) AND total > COALESCE(total_pagado, 0)
                                    THEN ROUND(total - COALESCE(total_pagado, 0), 2)
                                ELSE saldo_pendiente
                            END
                        WHERE venta_id = ?
                          AND estado_cobro IN ('pendiente','parcial')")
                        ->execute([$idCajero, $nombreCajero, $ventaIdDup]);
                    $sync = pedidosPrepSincronizarBalmanzVentaPdo($pdo, $ventaIdDup, $idPedidoPrep, $idCajero, $nombreCajero);
                    if (empty($sync['success'])) {
                        salir(false, null, $sync['error'] ?? 'No se pudo sincronizar la venta con el pedido');
                    }
                    salir(true, [
                        'venta_id' => $ventaIdDup,
                        'ya_existia' => true,
                        'total' => (float)($sync['total'] ?? 0),
                    ]);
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
            $idClienteVenta = max(0, (int)($pedido['idCliente'] ?? 0));
            $modoVentaPedido = $idClienteVenta > 0 ? 'mayorista' : ($tipoPrecioPedido === 'mayorista' ? 'mayorista' : 'minorista');
            $venta_id   = 'PED-' . $pedido['codPedido'] . '-' . time();
            $itemsJson  = json_encode($detalle, JSON_UNESCAPED_UNICODE);

            $pdo->beginTransaction();

            $sqlInsert = "INSERT INTO balmanz_ventas
                (venta_id, id_vendedor_cierre, codigo_vendedor_cierre, vendedor_cierre,
                 id_cliente, nombre_cliente, modo_venta, items_count, cantidad_total, total, total_pagado, saldo_pendiente, estado_cobro,
                 items_json, id_pedido_prep, reservado_por_cajero_id, reservado_por_cajero_nombre, reservado_at)
                VALUES
                (:vid, :idc, :cod, :vend, :id_cli, :cli, :modo_venta, :items, :cant, :total, 0, :saldo, 'pendiente',
                 :json, :idpp, :res_id, :res_nombre, NOW())";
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
                ':saldo' => $totalVenta,
                ':json'  => $itemsJson,
                ':idpp'  => $idPedidoPrep,
                ':res_id' => $idCajero,
                ':res_nombre' => $nombreCajero,
            ]);

            // Insertar líneas en balmanz_ventas_detalles
            $stmtDd = $pdo->prepare("INSERT INTO balmanz_ventas_detalles
                (venta_id, id_vendedor, codigo_vendedor, codigo_producto, id_producto, nombre, precio, cantidad, subtotal, vendedor)
                VALUES (:vid, :idv, :codv, :codp, :idp, :nom, :precio, :cant, :sub, :vend)");
            foreach ($detalle as $item) {
                $idP = !empty($item['idProducto']) ? (int)$item['idProducto'] : null;
                $codP = !empty($item['codProd']) ? (string)$item['codProd'] : ($idP ? (string)$idP : '0');
                $stmtDd->execute([
                    ':vid'   => $venta_id,
                    ':idv'   => $idCajero,
                    ':codv'  => (string)$idCajero,
                    ':codp'  => $codP,
                    ':idp'   => $idP,
                    ':nom'   => $item['nombre'],
                    ':precio'=> (float)$item['precio'],
                    ':cant'  => (float)$item['cantidad'],
                    ':sub'   => (float)$item['subtotal'],
                    ':vend'  => $nombreCajero,
                ]);
            }

            // Sincronizar detalle y total recotizados en el pedido de preparación (por línea)
            $stmtUpdDet = $pdo->prepare("UPDATE pedidos_preparacion_detalle SET precio = :precio, subtotal = :subtotal WHERE idPedidoPrep = :idpp AND idDetalle = :idd");
            foreach ($detalle as $item) {
                $idDetSync = (int)($item['idDetalle'] ?? 0);
                if ($idDetSync <= 0) {
                    continue;
                }
                $stmtUpdDet->execute([
                    ':precio' => (float)($item['precio'] ?? 0),
                    ':subtotal' => (float)($item['subtotal'] ?? 0),
                    ':idpp' => $idPedidoPrep,
                    ':idd' => $idDetSync,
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
                SET estado = 'listo_para_entregar',
                    idVenta = :idv,
                    reservado_por_cajero_id = NULL,
                    reservado_por_cajero_nombre = NULL,
                    reservado_at = NULL
                WHERE idPedidoPrep = :idpp
                  AND estado NOT IN ('entregado', 'listo_para_entregar', 'cancelado')
            ");
            $stmt->execute([':idv' => $idVenta > 0 ? $idVenta : null, ':idpp' => $idPedidoPrep]);

            try {
                if (pedidosPrepTieneColumnaVentaPrep($pdo)) {
                    $pdo->prepare("
                        UPDATE balmanz_ventas
                        SET estado_entrega_local = 'listo_para_entregar'
                        WHERE id_pedido_prep = ?
                          AND LOWER(TRIM(COALESCE(estado_cobro,''))) = 'pagado'
                          AND LOWER(TRIM(COALESCE(estado_entrega_local,'ninguno'))) NOT IN ('entregado')
                    ")->execute([$idPedidoPrep]);
                }
            } catch (Throwable $e) {
            }

            salir(true, ['idPedidoPrep' => $idPedidoPrep, 'estado' => 'listo_para_entregar']);
            break;

        // ------------------------------------------------------------------
        case 'obtener_listos_entregar':
            $limite = (int)($_GET['limite'] ?? $_POST['limite'] ?? 80);
            $data = entregaLocalObtenerListos($pdo, $limite);
            salir(true, $data);
            break;

        case 'marcar_entregado':
            $idPedidoPrep = (int)($_POST['idPedidoPrep'] ?? $_POST['id_pedido_prep'] ?? 0);
            $ventaId = trim((string)($_POST['venta_id'] ?? $_POST['ventaId'] ?? ''));
            // Preferir carnicero elegido en tablet (chips); si no, sesión logueada
            $nombreUsuario = trim((string)($_POST['entregado_por_nombre'] ?? $_POST['nombre_operador'] ?? ''));
            $idUsuario = (int)($_POST['entregado_por_id'] ?? 0);
            if ($nombreUsuario === '' && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['login']['idUsuario'])) {
                $idUsuario = (int)$_SESSION['login']['idUsuario'];
                $nombreUsuario = trim((string)($_SESSION['login']['nombre'] ?? ''));
                if ($nombreUsuario === '') {
                    $nombreUsuario = trim((string)($_SESSION['login']['usuario'] ?? ''));
                }
            }
            if ($nombreUsuario === '') {
                salir(false, null, 'Indicá quién entrega (elegí un carnicero)');
            }
            $res = entregaLocalMarcarEntregado($pdo, $idPedidoPrep, $ventaId, $idUsuario, $nombreUsuario);
            if (empty($res['exito'])) {
                salir(false, $res, $res['mensaje'] ?? 'No se pudo marcar entregado');
            }
            salir(true, $res);
            break;

        case 'obtener_historial_entregas':
            $desde = (string)($_GET['desde'] ?? $_POST['desde'] ?? date('Y-m-d', strtotime('-7 days')));
            $hasta = (string)($_GET['hasta'] ?? $_POST['hasta'] ?? date('Y-m-d'));
            $estado = (string)($_GET['estado'] ?? $_POST['estado'] ?? 'todos');
            $q = (string)($_GET['q'] ?? $_POST['q'] ?? $_GET['busqueda'] ?? '');
            $limite = (int)($_GET['limite'] ?? $_POST['limite'] ?? 200);
            $data = entregaLocalObtenerHistorial($pdo, $desde, $hasta, $estado, $q, $limite);
            salir(true, $data);
            break;

        case 'obtener_detalle_entrega':
            $idPrep = (int)($_GET['idPedidoPrep'] ?? $_POST['idPedidoPrep'] ?? 0);
            $ventaId = trim((string)($_GET['venta_id'] ?? $_POST['venta_id'] ?? ''));
            $det = entregaLocalObtenerDetalleOperacion($pdo, $idPrep, $ventaId);
            if (empty($det['exito'])) {
                salir(false, null, (string)($det['mensaje'] ?? 'No encontrado'));
            }
            salir(true, $det['item'] ?? $det);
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
        fechaProgramada DATE NULL,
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

    $stmtCol->execute(['fechaProgramada']);
    if ((int)$stmtCol->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE pedidos_preparacion ADD COLUMN fechaProgramada DATE NULL AFTER fechaAlta");
        try {
            $pdo->exec("UPDATE pedidos_preparacion SET fechaProgramada = DATE(fechaAlta) WHERE fechaProgramada IS NULL");
        } catch (Throwable $ignored) {
        }
        try {
            $pdo->exec("ALTER TABLE pedidos_preparacion ADD KEY idx_fechaProgramada (fechaProgramada)");
        } catch (Throwable $ignored) {
        }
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
    $cantidadesPorProducto = [];
    foreach ($carrito as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        if ($idProducto > 0 && $cantidad > 0) {
            $ids[$idProducto] = true;
            $cantidadesPorProducto[$idProducto] = ($cantidadesPorProducto[$idProducto] ?? 0.0) + $cantidad;
        }
    }
    if (empty($ids)) return ['items' => [], 'total' => 0.0];

    $tipoPrecio = strtolower(trim($tipoPrecio)) === 'mayorista' ? 'mayorista' : 'minorista';
    $items = [];
    $total = 0.0;
    foreach ($carrito as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        if ($idProducto <= 0 || $cantidad <= 0) continue;

        $cantidad = round(max(0.001, $cantidad), 3);
        $cantTotalProd = (float)($cantidadesPorProducto[$idProducto] ?? $cantidad);
        $precio = pedidosPrepResolverPrecioUnitario($pdo, $idProducto, $cantTotalProd, $tipoPrecio, $idCliente);

        $nombre = trim((string)($item['nombre'] ?? ''));
        try {
            $stn = $pdo->prepare("SELECT nombre FROM productos WHERE idProducto = ? LIMIT 1");
            $stn->execute([$idProducto]);
            $nombreDb = $stn->fetchColumn();
            if ($nombreDb === false) {
                continue; // producto inexistente
            }
            if ($nombre === '') {
                $nombre = (string)$nombreDb;
            }
        } catch (Throwable $e) {
            if ($nombre === '') {
                $nombre = 'Producto';
            }
        }

        $precio = round(max(0, $precio), 2);
        $subtotal = round($precio * $cantidad, 2);
        $total += $subtotal;

        $items[] = [
            'idProducto' => $idProducto,
            'nombre'     => $nombre !== '' ? $nombre : 'Producto',
            'cantidad'   => $cantidad,
            'precio'     => $precio,
            'subtotal'   => $subtotal,
            'idUnidad'   => pedidosPrepNormalizarIdUnidadItem($item),
        ];
    }

    return ['items' => $items, 'total' => round($total, 2)];
}
