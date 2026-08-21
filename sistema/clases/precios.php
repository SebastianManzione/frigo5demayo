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
 * Determina el precio de venta mayorista de un producto para un cliente específico.
 * Orden de prioridad:
 *   1. Precio fijo del cliente para ese producto (producto_precio_cliente)
 *   2. precioMayorista global del producto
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

    // Precio mayorista del producto (base)
    $prods = consultar(
        [':id' => (int)$idProducto],
        "SELECT precioMayorista FROM productos WHERE idProducto = :id"
    );
    $precioMayorista = (float)($prods[0]['precioMayorista'] ?? 0);

    return $precioMayorista;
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
