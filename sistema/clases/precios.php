<?php
/**
 * precios.php — Lógica de listas de precios y precios por proveedor/cliente
 *
 * Funciones:
 *   getListasPrecios()
 *   getListaPrecio($idLista)
 *   crearListaPrecio($nombre, $descripcion, $porcentajeBase)
 *   actualizarListaPrecio($idLista, $nombre, $descripcion, $porcentajeBase, $activo)
 *   getDetalleLista($idLista)  — todos los productos con su precio en la lista
 *   setPrecioProductoEnLista($idLista, $idProducto, $precio, $descuentoPct)
 *   getPrecioParaCliente($idProducto, $idCliente)  — precio final para un cliente
 *   getPreciosProductoCliente($idCliente)
 *   setPrecioCliente($idProducto, $idCliente, $precio, $descuentoPct, $notas)
 *   getPreciosProveedor($idProducto)
 *   getPreciosProductoProveedor($idProveedor)
 *   setPrecioProveedor($idProducto, $idProveedor, $precio, $precioUsd, $notas)
 *   getProveedoresDisponiblesParaProducto($idProducto)
 */

// --------------------------------------------------------------------------
// Listas de precios
// --------------------------------------------------------------------------

function getListasPrecios() {
    return consultarNodata("SELECT * FROM listas_precios ORDER BY activo DESC, nombre");
}

function getListaPrecio($idLista) {
    $r = consultar([':id' => (int)$idLista], "SELECT * FROM listas_precios WHERE idLista = :id");
    return $r[0] ?? null;
}

function crearListaPrecio($nombre, $descripcion, $porcentajeBase) {
    return insertarOActualizar([
        'nombre'         => trim($nombre),
        'descripcion'    => trim($descripcion),
        'porcentajeBase' => (float)$porcentajeBase,
    ], 'listas_precios');
}

function actualizarListaPrecio($idLista, $nombre, $descripcion, $porcentajeBase, $activo) {
    return insertarOActualizar([
        'nombre'         => trim($nombre),
        'descripcion'    => trim($descripcion),
        'porcentajeBase' => (float)$porcentajeBase,
        'activo'         => (int)(bool)$activo,
    ], 'listas_precios', 'idLista', (int)$idLista);
}

// --------------------------------------------------------------------------
// Detalle de lista (precios por producto)
// --------------------------------------------------------------------------

/**
 * Devuelve todos los productos activos con su precio en la lista indicada.
 * Si el producto no tiene precio específico en la lista, precio y descuentoPct son NULL.
 */
function getDetalleLista($idLista) {
    return consultar(
        [':idLista' => (int)$idLista],
        "SELECT p.idProducto, p.nombre, p.precio AS precioMinorista, p.precioMayorista,
                lpd.idDetalle, lpd.precio AS precioEspecial, lpd.descuentoPct,
                lpd.fechaModificacion
         FROM productos p
         LEFT JOIN lista_precios_detalle lpd
               ON lpd.idProducto = p.idProducto AND lpd.idLista = :idLista
         WHERE p.activo = 1
         ORDER BY p.nombre"
    );
}

/**
 * Guarda o actualiza el precio de un producto en una lista.
 * Si $precio es NULL o '', se elimina el precio fijo (queda usando precioMayorista).
 */
function setPrecioProductoEnLista($idLista, $idProducto, $precio, $descuentoPct) {
    require __DIR__ . "/conexion.php";
    $precioFinal = ($precio === '' || $precio === null) ? null : (float)$precio;

    $stmt = $pdo->prepare("
        INSERT INTO lista_precios_detalle (idLista, idProducto, precio, descuentoPct)
        VALUES (:idLista, :idProducto, :precio, :descuento)
        ON DUPLICATE KEY UPDATE precio = :precio2, descuentoPct = :descuento2
    ");
    $stmt->execute([
        ':idLista'    => (int)$idLista,
        ':idProducto' => (int)$idProducto,
        ':precio'     => $precioFinal,
        ':descuento'  => (float)$descuentoPct,
        ':precio2'    => $precioFinal,
        ':descuento2' => (float)$descuentoPct,
    ]);
    return true;
}

function eliminarPrecioProductoEnLista($idLista, $idProducto) {
    consultar(
        [':idLista' => (int)$idLista, ':idProducto' => (int)$idProducto],
        "DELETE FROM lista_precios_detalle WHERE idLista = :idLista AND idProducto = :idProducto"
    );
    return true;
}

// --------------------------------------------------------------------------
// Precios por cliente (override específico)
// --------------------------------------------------------------------------

function getPreciosProductoCliente($idCliente) {
    return consultar(
        [':idCliente' => (int)$idCliente],
        "SELECT ppc.*, p.nombre AS nombreProducto, p.precio AS precioMinorista, p.precioMayorista
         FROM producto_precio_cliente ppc
         JOIN productos p ON p.idProducto = ppc.idProducto
         WHERE ppc.idCliente = :idCliente
         ORDER BY p.nombre"
    );
}

function setPrecioCliente($idProducto, $idCliente, $precio, $descuentoPct = 0, $notas = '') {
    require __DIR__ . "/conexion.php";
    $precioFinal = ($precio === '' || $precio === null) ? null : (float)$precio;

    $stmt = $pdo->prepare(" 
        INSERT INTO producto_precio_cliente (idProducto, idCliente, precio, descuentoPct, notas)
        VALUES (:idProducto, :idCliente, :precio, :descuentoPct, :notas)
        ON DUPLICATE KEY UPDATE precio = :precio2, descuentoPct = :descuentoPct2, notas = :notas2
    ");
    $stmt->execute([
        ':idProducto'     => (int)$idProducto,
        ':idCliente'      => (int)$idCliente,
        ':precio'         => $precioFinal,
        ':descuentoPct'   => (float)$descuentoPct,
        ':notas'          => (string)$notas,
        ':precio2'        => $precioFinal,
        ':descuentoPct2'  => (float)$descuentoPct,
        ':notas2'         => (string)$notas,
    ]);
    return true;
}

function eliminarPrecioCliente($idPrecioCliente) {
    consultar(
        [':id' => (int)$idPrecioCliente],
        "DELETE FROM producto_precio_cliente WHERE idPrecioCliente = :id"
    );
    return true;
}

// --------------------------------------------------------------------------
// Resolución de precio para un cliente
// --------------------------------------------------------------------------

/**
 * Determina el precio de venta de un producto para un cliente específico.
 * Orden de prioridad:
 *   1. Precio fijo del cliente para ese producto (producto_precio_cliente) — pisa el resto
 *   2. Precio minorista del producto
 *
 * @return float precio final
 */
function getPrecioParaCliente($idProducto, $idCliente) {
    asegurarColumnasPreciosProducto();
    $prodsOferta = consultar(
        [':id' => (int)$idProducto],
        "SELECT COALESCE(precioOferta, 0) AS precioOferta FROM productos WHERE idProducto = :id"
    );
    $precioOferta = (float)($prodsOferta[0]['precioOferta'] ?? 0);
    if ($precioOferta > 0) {
        return round($precioOferta, 2);
    }

    // 1) Prioridad máxima: precio específico cliente-producto
    $precioCliente = consultar(
        [':idCliente' => (int)$idCliente, ':idProducto' => (int)$idProducto],
        "SELECT precio, descuentoPct
         FROM producto_precio_cliente
         WHERE idCliente = :idCliente AND idProducto = :idProducto"
    );

    if ($precioCliente) {
        $row   = $precioCliente[0];
        $base  = ($row['precio'] !== null) ? (float)$row['precio'] : 0;
        $final = $base * (1 - (float)$row['descuentoPct'] / 100);
        return round($final, 2);
    }

    // Sin precio fijo del cliente: minorista (ya no se usa precioMayorista).
    $prods = consultar(
        [':id' => (int)$idProducto],
        "SELECT precio FROM productos WHERE idProducto = :id"
    );
    return round((float)($prods[0]['precio'] ?? 0), 2);
}

// --------------------------------------------------------------------------
// Precios de costo por proveedor
// --------------------------------------------------------------------------

/**
 * Devuelve todos los precios de costo cargados para un producto (con nombre de proveedor).
 */
function getPreciosProveedor($idProducto) {
    return consultar(
        [':idProducto' => (int)$idProducto],
        "SELECT ppp.*, prov.nombre AS nombreProveedor
         FROM producto_precio_proveedor ppp
         JOIN proveedores prov ON prov.idProveedor = ppp.idProveedor
         WHERE ppp.idProducto = :idProducto
         ORDER BY prov.nombre"
    );
}

/**
 * Devuelve todos los productos con precio cargado para un proveedor.
 */
function getPreciosProductoProveedor($idProveedor) {
    return consultar(
        [':idProveedor' => (int)$idProveedor],
        "SELECT ppp.*, p.nombre AS nombreProducto, p.precio AS precioMinorista, p.precioMayorista
         FROM producto_precio_proveedor ppp
         JOIN productos p ON p.idProducto = ppp.idProducto
         WHERE ppp.idProveedor = :idProveedor
         ORDER BY p.nombre"
    );
}

/**
 * Devuelve los proveedores activos que AÚN no tienen precio cargado para el producto.
 */
function getProveedoresDisponiblesParaProducto($idProducto) {
    return consultar(
        [':idProducto' => (int)$idProducto],
        "SELECT p.idProveedor, p.nombre
         FROM proveedores p
         WHERE p.activo = 1
           AND p.idProveedor NOT IN (
               SELECT idProveedor FROM producto_precio_proveedor WHERE idProducto = :idProducto
           )
         ORDER BY p.nombre"
    );
}

/**
 * Guarda o actualiza el precio de costo de un producto para un proveedor.
 */
function setPrecioProveedor($idProducto, $idProveedor, $precio, $precioUsd = null, $notas = '') {
    require __DIR__ . "/conexion.php";
    $usdFinal = ($precioUsd === '' || $precioUsd === null) ? null : (float)$precioUsd;
    $precio = (float)$precio;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO producto_precio_proveedor (idProducto, idProveedor, precio, precioUsd, notas)
            VALUES (:idProducto, :idProveedor, :precio, :precioUsd, :notas)
            ON DUPLICATE KEY UPDATE precio = :precio2, precioUsd = :precioUsd2, notas = :notas2
        ");
        $stmt->execute([
            ':idProducto'  => (int)$idProducto,
            ':idProveedor' => (int)$idProveedor,
            ':precio'      => $precio,
            ':precioUsd'   => $usdFinal,
            ':notas'       => (string)$notas,
            ':precio2'     => $precio,
            ':precioUsd2'  => $usdFinal,
            ':notas2'      => (string)$notas,
        ]);
    } catch (Throwable $e) {
        // Compatibilidad con esquemas viejos sin precioUsd/notas.
        $stmtLegacy = $pdo->prepare("
            INSERT INTO producto_precio_proveedor (idProducto, idProveedor, precio)
            VALUES (:idProducto, :idProveedor, :precio)
            ON DUPLICATE KEY UPDATE precio = :precio2
        ");
        $stmtLegacy->execute([
            ':idProducto'  => (int)$idProducto,
            ':idProveedor' => (int)$idProveedor,
            ':precio'      => $precio,
            ':precio2'     => $precio,
        ]);
    }

    $stmtProd = $pdo->prepare("UPDATE productos SET precioCosto = :precioCosto WHERE idProducto = :idProducto");
    $stmtProd->execute([
        ':precioCosto' => $precio,
        ':idProducto' => (int)$idProducto,
    ]);
    return true;
}

function eliminarPrecioProveedor($idPrecioProveedor) {
    consultar(
        [':id' => (int)$idPrecioProveedor],
        "DELETE FROM producto_precio_proveedor WHERE idPrecioProveedor = :id"
    );
    return true;
}

// --------------------------------------------------------------------------
// Auditoría e Historial de Cambios de Precios
// --------------------------------------------------------------------------

/**
 * Registra un cambio de precio de producto en la tabla de auditoría.
 */
function registrarCambioPrecio(
    int $idProducto,
    array $nuevosValores,
    string $origen = 'Edición manual',
    ?string $motivo = null,
    ?int $idUsuario = null,
    ?string $usuarioNombre = null
): bool {
    $idProducto = (int)$idProducto;
    if ($idProducto <= 0) return false;

    // Obtener datos actuales del producto antes del cambio
    $productoActual = getProducto($idProducto);
    if (!$productoActual) return false;

    $nombreProducto = (string)($productoActual['nombre'] ?? '');
    $codProd = isset($productoActual['codProd']) ? (int)$productoActual['codProd'] : null;
    $codigoVisible = trim((string)($productoActual['cb'] ?? ''));
    if ($codigoVisible === '' && $codProd !== null) {
        $codigoVisible = (string)$codProd;
    }

    $precioMinAnt = (float)($productoActual['precio'] ?? 0);
    $precioMayAnt = (float)($productoActual['precioMayorista'] ?? 0);
    $precioCostoAnt = (float)($productoActual['precioCosto'] ?? 0);
    $precioOfertaAnt = (float)($productoActual['precioOferta'] ?? 0);

    // Nuevos valores (si no se envían, mantienen el anterior)
    $precioMinNuevo = array_key_exists('precio', $nuevosValores) ? round((float)$nuevosValores['precio'], 2) : $precioMinAnt;
    $precioMayNuevo = array_key_exists('precioMayorista', $nuevosValores) ? round((float)$nuevosValores['precioMayorista'], 2) : $precioMayAnt;
    $precioCostoNuevo = array_key_exists('precioCosto', $nuevosValores) ? round((float)$nuevosValores['precioCosto'], 2) : $precioCostoAnt;
    $precioOfertaNuevo = array_key_exists('precioOferta', $nuevosValores) ? round((float)$nuevosValores['precioOferta'], 2) : $precioOfertaAnt;

    // Comprobar si realmente hubo variación en algún precio
    $cambioMin = abs($precioMinNuevo - $precioMinAnt) >= 0.009;
    $cambioMay = abs($precioMayNuevo - $precioMayAnt) >= 0.009;
    $cambioCosto = abs($precioCostoNuevo - $precioCostoAnt) >= 0.009;
    $cambioOferta = abs($precioOfertaNuevo - $precioOfertaAnt) >= 0.009;

    if (!$cambioMin && !$cambioMay && !$cambioCosto && !$cambioOferta) {
        return false;
    }

    // Identificar usuario responsable
    if ($idUsuario === null && isset($_SESSION['login']['idUsuario'])) {
        $idUsuario = (int)$_SESSION['login']['idUsuario'];
    }
    if ($usuarioNombre === null && isset($_SESSION['login']['nombre'])) {
        $usuarioNombre = (string)$_SESSION['login']['nombre'];
    } elseif ($usuarioNombre === null && isset($_SESSION['login']['usuario'])) {
        $usuarioNombre = (string)$_SESSION['login']['usuario'];
    }
    if ($usuarioNombre === null || trim($usuarioNombre) === '') {
        $usuarioNombre = 'admin';
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $dataInsert = [
        'idProducto'                => $idProducto,
        'codProd'                   => $codProd,
        'codigo'                    => $codigoVisible,
        'nombre'                    => $nombreProducto,
        'precio_anterior'           => $precioMinAnt,
        'precio_nuevo'              => $precioMinNuevo,
        'precio_mayorista_anterior' => $precioMayAnt,
        'precio_mayorista_nuevo'    => $precioMayNuevo,
        'precio_costo_anterior'     => $precioCostoAnt,
        'precio_costo_nuevo'        => $precioCostoNuevo,
        'precio_oferta_anterior'    => $precioOfertaAnt,
        'precio_oferta_nuevo'       => $precioOfertaNuevo,
        'origen'                    => $origen,
        'idUsuario'                 => $idUsuario,
        'usuario_nombre'            => $usuarioNombre,
        'motivo'                    => $motivo,
        'ip'                        => $ip
    ];

    try {
        insertarOActualizar($dataInsert, 'productos_precios_historial');
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Consulta el historial de cambios de precios con filtros.
 */
function getHistorialPrecios(array $filtros = [], int $limite = 500): array {
    $whereParts = [];
    $params = [];

    if (!empty($filtros['idProducto']) && (int)$filtros['idProducto'] > 0) {
        $whereParts[] = "idProducto = :idProducto";
        $params[':idProducto'] = (int)$filtros['idProducto'];
    }

    if (!empty($filtros['idUsuario']) && (int)$filtros['idUsuario'] > 0) {
        $whereParts[] = "idUsuario = :idUsuario";
        $params[':idUsuario'] = (int)$filtros['idUsuario'];
    }

    if (!empty($filtros['fechaDesde'])) {
        $whereParts[] = "DATE(created_at) >= :fechaDesde";
        $params[':fechaDesde'] = $filtros['fechaDesde'];
    }

    if (!empty($filtros['fechaHasta'])) {
        $whereParts[] = "DATE(created_at) <= :fechaHasta";
        $params[':fechaHasta'] = $filtros['fechaHasta'];
    }

    if (!empty($filtros['origen'])) {
        $whereParts[] = "origen = :origen";
        $params[':origen'] = $filtros['origen'];
    }

    $whereSql = !empty($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : "";
    $limite = max(1, min(2000, $limite));

    return consultar($params, "SELECT * FROM productos_precios_historial $whereSql ORDER BY created_at DESC, idHistorial DESC LIMIT $limite");
}

/**
 * Consulta el historial de un producto específico.
 */
function getHistorialPreciosProducto(int $idProducto, int $limite = 100): array {
    return getHistorialPrecios(['idProducto' => $idProducto], $limite);
}

