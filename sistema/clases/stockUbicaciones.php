<?php

require_once __DIR__ . "/sql.php";
require_once __DIR__ . "/productos.php";

function asegurarEstructuraStockUbicaciones(){
    require __DIR__ . "/conexion.php";

    static $estructuraAsegurada = false;
    if ($estructuraAsegurada) {
        return;
    }

    $sql = [];
    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ubicaciones (
        idUbicacion INT NOT NULL AUTO_INCREMENT,
        tipo ENUM('deposito','sucursal') NOT NULL,
        nombre VARCHAR(120) NOT NULL,
        direccion VARCHAR(255) DEFAULT NULL,
        observaciones VARCHAR(255) DEFAULT NULL,
        idReferencia INT DEFAULT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idUbicacion),
        UNIQUE KEY uq_stock_ubicaciones_tipo_referencia (tipo, idReferencia),
        KEY idx_stock_ubicaciones_tipo (tipo),
        KEY idx_stock_ubicaciones_activo (activo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ubicaciones_productos (
        idStockUbicacionProducto INT NOT NULL AUTO_INCREMENT,
        idUbicacion INT NOT NULL,
        idProducto INT NOT NULL,
        cantidad DECIMAL(12,3) NOT NULL DEFAULT 0.000,
        fechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (idStockUbicacionProducto),
        UNIQUE KEY uq_stock_ubicacion_producto (idUbicacion, idProducto),
        KEY idx_stock_ubicaciones_productos_producto (idProducto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ubicaciones_piezas (
        idStockUbicacionPieza INT NOT NULL AUTO_INCREMENT,
        idProductoStock INT NOT NULL,
        idUbicacion INT NOT NULL,
        unidades DECIMAL(12,3) NOT NULL DEFAULT 0.000,
        estado ENUM('disponible','salida') NOT NULL DEFAULT 'disponible',
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idStockUbicacionPieza),
        UNIQUE KEY uq_stock_ubicacion_pieza (idProductoStock),
        KEY idx_stock_ubicaciones_piezas_ubicacion (idUbicacion)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ingresos_mercaderia (
        idIngresoStock INT NOT NULL AUTO_INCREMENT,
        idProducto INT NOT NULL,
        idUbicacion INT NOT NULL,
        idProductoStock INT DEFAULT NULL,
        tipoStock ENUM('normal','pieza') NOT NULL DEFAULT 'normal',
        cantidad DECIMAL(12,3) NOT NULL,
        detalle VARCHAR(500) DEFAULT NULL,
        idUsuario INT DEFAULT NULL,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idIngresoStock),
        KEY idx_stock_ingresos_producto (idProducto),
        KEY idx_stock_ingresos_ubicacion (idUbicacion),
        KEY idx_stock_ingresos_fecha (fechaAlta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_transferencias_mercaderia (
        idTransferenciaStock INT NOT NULL AUTO_INCREMENT,
        idProducto INT NOT NULL,
        idUbicacionOrigen INT NOT NULL,
        idUbicacionDestino INT NOT NULL,
        idProductoStock INT DEFAULT NULL,
        tipoStock ENUM('normal','pieza') NOT NULL DEFAULT 'normal',
        cantidad DECIMAL(12,3) NOT NULL,
        detalle VARCHAR(500) DEFAULT NULL,
        idUsuario INT DEFAULT NULL,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idTransferenciaStock),
        KEY idx_stock_transferencias_producto (idProducto),
        KEY idx_stock_transferencias_origen (idUbicacionOrigen),
        KEY idx_stock_transferencias_destino (idUbicacionDestino),
        KEY idx_stock_transferencias_fecha (fechaAlta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_salidas_mercaderia (
        idSalidaStock INT NOT NULL AUTO_INCREMENT,
        idVenta INT DEFAULT NULL,
        idProducto INT NOT NULL,
        idProductoStock INT DEFAULT NULL,
        cantidad DECIMAL(12,3) NOT NULL,
        precioVenta DECIMAL(12,2) DEFAULT NULL,
        costoUnitario DECIMAL(12,2) DEFAULT NULL,
        costoTotal DECIMAL(14,2) DEFAULT NULL,
        idUsuario INT DEFAULT NULL,
        detalle VARCHAR(500) DEFAULT NULL,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSalidaStock),
        KEY idx_stock_salidas_producto (idProducto),
        KEY idx_stock_salidas_venta (idVenta),
        KEY idx_stock_salidas_fecha (fechaAlta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ingreso_lotes (
        idLote INT NOT NULL AUTO_INCREMENT,
        pc_id VARCHAR(120) DEFAULT NULL,
        fuente_sistema VARCHAR(50) NOT NULL DEFAULT 'manual',
        idUsuario INT DEFAULT NULL,
        estado ENUM('abierto','cerrado','procesado') NOT NULL DEFAULT 'abierto',
        idProveedor INT DEFAULT NULL,
        idUbicacion INT DEFAULT NULL,
        observacion VARCHAR(500) DEFAULT NULL,
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fechaCierre TIMESTAMP NULL DEFAULT NULL,
        fechaProcesado TIMESTAMP NULL DEFAULT NULL,
        PRIMARY KEY (idLote),
        KEY idx_ingreso_lotes_estado (estado),
        KEY idx_ingreso_lotes_pc (pc_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sql[] = "CREATE TABLE IF NOT EXISTS stock_ingreso_lotes_items (
        idItem INT NOT NULL AUTO_INCREMENT,
        idLote INT NOT NULL,
        idProducto INT NOT NULL,
        nombreProducto VARCHAR(255) DEFAULT NULL,
        codigoProducto VARCHAR(50) DEFAULT NULL,
        cantidad DECIMAL(12,3) NOT NULL,
        cantidadCorreccion DECIMAL(12,3) NULL DEFAULT NULL,
        precioCosto DECIMAL(12,2) DEFAULT NULL,
        orden INT NOT NULL DEFAULT 0,
        anulado TINYINT(1) NOT NULL DEFAULT 0,
        es_manual TINYINT(1) NOT NULL DEFAULT 0,
        origen_peso VARCHAR(20) NOT NULL DEFAULT 'balanza',
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idItem),
        KEY idx_ingreso_lotes_items_lote (idLote),
        KEY idx_ingreso_lotes_items_producto (idProducto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    foreach ($sql as $sentencia) {
        $pdo->exec($sentencia);
    }

    $agregarColumnaSiFalta = function($tabla, $columna, $definicionSql) use ($pdo) {
        try {
            $st = $pdo->prepare("SHOW COLUMNS FROM `$tabla` LIKE :col");
            $st->execute([':col' => $columna]);
            if (!$st->fetch()) {
                $pdo->exec("ALTER TABLE `$tabla` ADD COLUMN `$columna` $definicionSql");
            }
        } catch (Throwable $e) {}
    };

    try { $pdo->exec("ALTER TABLE stock_ingreso_lotes MODIFY COLUMN fuente_sistema VARCHAR(50) NOT NULL DEFAULT 'manual'"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE stock_ingresos_mercaderia MODIFY COLUMN fuente_sistema VARCHAR(50) NULL DEFAULT NULL"); } catch (Throwable $e) {}

    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'idProveedor', "INT NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'idCliente', "INT NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'tipo_movimiento', "ENUM('ingreso_proveedor','devolucion_cliente','ajuste') NOT NULL DEFAULT 'ingreso_proveedor'");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'precioCosto', "DECIMAL(12,2) NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'fuente_sistema', "VARCHAR(50) NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'unidades', "DECIMAL(12,3) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('stock_ingresos_mercaderia', 'peso_kg', "DECIMAL(12,3) NOT NULL DEFAULT 0");

    $agregarColumnaSiFalta('stock_ingreso_lotes', 'tipo_entidad', "ENUM('proveedor','cliente') NOT NULL DEFAULT 'proveedor'");
    $agregarColumnaSiFalta('stock_ingreso_lotes', 'idCliente', "INT NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingreso_lotes', 'nombreCliente', "VARCHAR(255) NULL DEFAULT NULL");

    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'cantidadCorreccion', "DECIMAL(12,3) NULL DEFAULT NULL");
    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'unidades', "DECIMAL(12,3) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'peso_kg', "DECIMAL(12,3) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'peso_por_unidad', "DECIMAL(12,3) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'es_manual', "TINYINT(1) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('stock_ingreso_lotes_items', 'origen_peso', "VARCHAR(20) NOT NULL DEFAULT 'balanza'");

    $agregarColumnaSiFalta('productos', 'precioCosto', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    $agregarColumnaSiFalta('productos', 'pago_merma_peso', "TINYINT(1) NOT NULL DEFAULT 0");

    $agregarColumnaSiFalta('venta_detalle', 'costoUnitario', "DECIMAL(12,2) NULL DEFAULT NULL");
    $agregarColumnaSiFalta('venta_detalle', 'costoTotal', "DECIMAL(14,2) NULL DEFAULT NULL");

    $pdo->exec("INSERT INTO stock_ubicaciones (tipo, nombre, direccion, observaciones, idReferencia, activo)
        SELECT 'deposito', 'Deposito Central', '', 'Alta automatica para ingresos de stock', NULL, 1
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM stock_ubicaciones WHERE tipo = 'deposito' AND nombre = 'Deposito Central'
        )");

    sincronizarSucursalesStockUbicaciones();
    $estructuraAsegurada = true;
}

function sincronizarSucursalesStockUbicaciones(){
    require __DIR__ . "/conexion.php";

    $sucursales = consultarNodata("SELECT idSucursal, nombre, direccion FROM puntos_de_venta ORDER BY nombre ASC");
    if (!is_array($sucursales)) {
        return;
    }

    $consultaExiste = $pdo->prepare("SELECT idUbicacion FROM stock_ubicaciones WHERE tipo = 'sucursal' AND idReferencia = :idReferencia LIMIT 1");
    $insertar = $pdo->prepare("INSERT INTO stock_ubicaciones (tipo, nombre, direccion, observaciones, idReferencia, activo)
        VALUES ('sucursal', :nombre, :direccion, 'Sincronizada desde puntos de venta', :idReferencia, 1)");
    $actualizar = $pdo->prepare("UPDATE stock_ubicaciones SET nombre = :nombre, direccion = :direccion, activo = 1
        WHERE tipo = 'sucursal' AND idReferencia = :idReferencia");

    foreach ($sucursales as $sucursal) {
        $consultaExiste->execute(['idReferencia' => $sucursal['idSucursal']]);
        $existente = $consultaExiste->fetch(PDO::FETCH_ASSOC);
        $payload = [
            'nombre' => $sucursal['nombre'],
            'direccion' => $sucursal['direccion'],
            'idReferencia' => $sucursal['idSucursal'],
        ];

        if ($existente) {
            $actualizar->execute($payload);
        } else {
            $insertar->execute($payload);
        }
    }
}

function getUbicacionesStock($soloActivas = true){
    asegurarEstructuraStockUbicaciones();
    $consulta = "SELECT * FROM stock_ubicaciones";
    if ($soloActivas) {
        $consulta .= " WHERE activo = 1";
    }
    $consulta .= " ORDER BY FIELD(tipo, 'deposito', 'sucursal'), nombre ASC";
    return consultarNodata($consulta);
}

function getUbicacionStock($idUbicacion){
    asegurarEstructuraStockUbicaciones();
    $resultado = consultar(['idUbicacion' => $idUbicacion], "SELECT * FROM stock_ubicaciones WHERE idUbicacion = :idUbicacion LIMIT 1");
    return !empty($resultado) ? $resultado[0] : null;
}

function crearUbicacionStock($tipo, $nombre, $direccion = '', $observaciones = '', $idReferencia = null){
    asegurarEstructuraStockUbicaciones();
    require __DIR__ . "/conexion.php";

    $tipo = strtolower(trim((string)$tipo));
    $nombre = trim((string)$nombre);
    $direccion = trim((string)$direccion);
    $observaciones = trim((string)$observaciones);
    $idReferencia = ($idReferencia !== null && $idReferencia !== '') ? (int)$idReferencia : null;

    if (!in_array($tipo, ['deposito', 'sucursal'], true)) {
        return ['exito' => false, 'mensaje' => 'El tipo de ubicacion no es valido'];
    }

    if ($nombre === '') {
        return ['exito' => false, 'mensaje' => 'Debe indicar un nombre para la ubicacion'];
    }

    if ($idReferencia !== null) {
        $existe = consultar([
            'tipo' => $tipo,
            'idReferencia' => $idReferencia,
        ], "SELECT idUbicacion FROM stock_ubicaciones WHERE tipo = :tipo AND idReferencia = :idReferencia LIMIT 1");
        if (!empty($existe)) {
            return ['exito' => true, 'mensaje' => 'La ubicacion ya existia', 'idUbicacion' => $existe[0]['idUbicacion']];
        }
    }

    $existeNombre = consultar([
        'tipo' => $tipo,
        'nombre' => $nombre,
    ], "SELECT idUbicacion FROM stock_ubicaciones WHERE tipo = :tipo AND nombre = :nombre LIMIT 1");
    if (!empty($existeNombre)) {
        return ['exito' => false, 'mensaje' => 'Ya existe una ubicacion con ese nombre'];
    }

    $insert = $pdo->prepare("INSERT INTO stock_ubicaciones (tipo, nombre, direccion, observaciones, idReferencia, activo)
        VALUES (:tipo, :nombre, :direccion, :observaciones, :idReferencia, 1)");
    $insert->execute([
        'tipo' => $tipo,
        'nombre' => $nombre,
        'direccion' => $direccion,
        'observaciones' => $observaciones,
        'idReferencia' => $idReferencia,
    ]);

    return ['exito' => true, 'mensaje' => 'Ubicacion creada correctamente', 'idUbicacion' => $pdo->lastInsertId()];
}

function registrarIngresoStockMercaderia($idProducto, $cantidad, $idUbicacion, $idUsuario, $detalle = '', $idProveedor = 0, $precioCosto = 0.0, $fuenteSistema = null, $unidades = 0.0, $pesoKg = 0.0, $idCliente = 0, $tipoMovimiento = 'ingreso_proveedor'){
    asegurarEstructuraStockUbicaciones();
    require __DIR__ . "/conexion.php";

    $idProducto = (int)$idProducto;
    $idUbicacion = (int)$idUbicacion;
    $idUsuario = (int)$idUsuario;
    $cantidad = (float)$cantidad;
    $idProveedor = (int)$idProveedor;
    $idCliente = (int)$idCliente;
    $precioCosto = (float)$precioCosto;
    $unidades = (float)$unidades;
    $pesoKg = (float)$pesoKg;
    $detalle = trim((string)$detalle);
    $fuentesValidas = ['minorista', 'mayorista', 'manual', 'tablet', 'cocina', 'otro'];
    $fuenteSistema = in_array((string)$fuenteSistema, $fuentesValidas, true) ? (string)$fuenteSistema : null;
    $tiposMovValidos = ['ingreso_proveedor', 'devolucion_cliente', 'ajuste'];
    $tipoMovimiento = in_array((string)$tipoMovimiento, $tiposMovValidos, true) ? (string)$tipoMovimiento : ($idCliente > 0 ? 'devolucion_cliente' : 'ingreso_proveedor');

    if ($idProducto <= 0) {
        return ['exito' => false, 'mensaje' => 'Debe seleccionar un producto'];
    }

    if ($idUbicacion <= 0) {
        return ['exito' => false, 'mensaje' => 'Debe seleccionar un deposito o sucursal'];
    }

    if ($cantidad <= 0) {
        return ['exito' => false, 'mensaje' => 'La cantidad ingresada debe ser mayor a cero'];
    }

    $producto = getProducto($idProducto);
    if (!$producto) {
        return ['exito' => false, 'mensaje' => 'Producto no encontrado'];
    }

    $ubicacion = getUbicacionStock($idUbicacion);
    if (!$ubicacion || (int)$ubicacion['activo'] !== 1) {
        return ['exito' => false, 'mensaje' => 'La ubicacion seleccionada no esta disponible'];
    }

    $tipoStock = !empty($producto['stockPieza']) ? 'pieza' : 'normal';
    $detalleMovimiento = $detalle !== '' ? $detalle : 'Ingreso manual a ' . $ubicacion['nombre'];
    $idProductoStock = null;

    try {
        $pdo->beginTransaction();

        if ($tipoStock === 'pieza') {
            $insertPieza = $pdo->prepare("INSERT INTO producto_stock (idProducto, unidades, vendido, detalle)
                VALUES (:idProducto, :unidades, 0, :detalle)");
            $insertPieza->execute([
                'idProducto' => $idProducto,
                'unidades' => $cantidad,
                'detalle' => $detalleMovimiento,
            ]);
            $idProductoStock = (int)$pdo->lastInsertId();

            $insertImpresion = $pdo->prepare("INSERT INTO producto_stock_impresion (idProducto, idProductoStock, unidades)
                VALUES (:idProducto, :idProductoStock, :unidades)");
            $insertImpresion->execute([
                'idProducto' => $idProducto,
                'idProductoStock' => $idProductoStock,
                'unidades' => $cantidad,
            ]);

            $insertPiezaUbicacion = $pdo->prepare("INSERT INTO stock_ubicaciones_piezas (idProductoStock, idUbicacion, unidades, estado)
                VALUES (:idProductoStock, :idUbicacion, :unidades, 'disponible')");
            $insertPiezaUbicacion->execute([
                'idProductoStock' => $idProductoStock,
                'idUbicacion' => $idUbicacion,
                'unidades' => $cantidad,
            ]);
        }

        $updateStock = $pdo->prepare("UPDATE productos SET stock = COALESCE(stock, 0) + :cantidad WHERE idProducto = :idProducto");
        $updateStock->execute([
            'cantidad' => $cantidad,
            'idProducto' => $idProducto,
        ]);

        $upsertUbicacion = $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
            VALUES (:idUbicacion, :idProducto, :cantidad)
            ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)");
        $upsertUbicacion->execute([
            'idUbicacion' => $idUbicacion,
            'idProducto' => $idProducto,
            'cantidad' => $cantidad,
        ]);

        $insertIngreso = $pdo->prepare("INSERT INTO stock_ingresos_mercaderia (idProducto, idUbicacion, idProductoStock, tipoStock, cantidad, unidades, peso_kg, detalle, idUsuario, idProveedor, idCliente, tipo_movimiento, precioCosto, fuente_sistema)
            VALUES (:idProducto, :idUbicacion, :idProductoStock, :tipoStock, :cantidad, :unidades, :peso_kg, :detalle, :idUsuario, :idProveedor, :idCliente, :tipoMovimiento, :precioCosto, :fuenteSistema)");
        $insertIngreso->execute([
            'idProducto' => $idProducto,
            'idUbicacion' => $idUbicacion,
            'idProductoStock' => $idProductoStock,
            'tipoStock' => $tipoStock,
            'cantidad' => $cantidad,
            'unidades' => $unidades,
            'peso_kg' => $pesoKg,
            'detalle' => $detalleMovimiento,
            'idUsuario' => $idUsuario,
            'idProveedor' => $idProveedor > 0 ? $idProveedor : null,
            'idCliente' => $idCliente > 0 ? $idCliente : null,
            'tipoMovimiento' => $tipoMovimiento,
            'precioCosto' => $precioCosto > 0 ? $precioCosto : null,
            'fuenteSistema' => $fuenteSistema,
        ]);

        $pdo->commit();

        $mensaje = $tipoStock === 'pieza'
            ? 'Pieza ingresada correctamente en ' . $ubicacion['nombre']
            : 'Stock ingresado correctamente en ' . $ubicacion['nombre'];

        return [
            'exito' => true,
            'mensaje' => $mensaje,
            'tipoStock' => $tipoStock,
            'idProductoStock' => $idProductoStock,
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['exito' => false, 'mensaje' => 'No se pudo guardar el ingreso: ' . $e->getMessage()];
    }
}

function getIngresosMercaderiaRecientes($limite = 20){
    asegurarEstructuraStockUbicaciones();
    $limite = max(1, (int)$limite);
    $consulta = "SELECT sim.*, prod.nombre AS producto, su.nombre AS ubicacion, su.tipo AS tipoUbicacion,
        COALESCE(u.nombre, 'Sistema') AS usuarioNombre,
        COALESCE(prov.nombre, NULL) AS proveedorNombre
        FROM stock_ingresos_mercaderia sim
        INNER JOIN productos prod ON prod.idProducto = sim.idProducto
        INNER JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
        LEFT JOIN usuario u ON u.idUsuario = sim.idUsuario
        LEFT JOIN proveedores prov ON prov.idProveedor = sim.idProveedor
        ORDER BY sim.idIngresoStock DESC
        LIMIT {$limite}";
    return consultarNodata($consulta);
}

function getResumenIngresadoPorUbicacion(){
    asegurarEstructuraStockUbicaciones();
    $consulta = "SELECT su.idUbicacion, su.nombre, su.tipo,
        COUNT(sip.idStockUbicacionProducto) AS productos,
        SUM(sip.cantidad) AS cantidadTotal
        FROM stock_ubicaciones su
        LEFT JOIN stock_ubicaciones_productos sip ON sip.idUbicacion = su.idUbicacion
        WHERE su.activo = 1
        GROUP BY su.idUbicacion, su.nombre, su.tipo
        ORDER BY FIELD(su.tipo, 'deposito', 'sucursal'), su.nombre ASC";
    return consultarNodata($consulta);
}

function getStockProductoEnUbicacion($idUbicacion, $idProducto){
    asegurarEstructuraStockUbicaciones();
    $resultado = consultar([
        'idUbicacion' => (int)$idUbicacion,
        'idProducto' => (int)$idProducto,
    ], "SELECT * FROM stock_ubicaciones_productos WHERE idUbicacion = :idUbicacion AND idProducto = :idProducto LIMIT 1");

    return !empty($resultado) ? $resultado[0] : null;
}

function getPiezasDisponiblesUbicacionProducto($idUbicacion, $idProducto){
    asegurarEstructuraStockUbicaciones();
    $consulta = "SELECT sup.idStockUbicacionPieza, sup.idProductoStock, sup.unidades, ps.detalle, ps.fechaAlta
        FROM stock_ubicaciones_piezas sup
        INNER JOIN producto_stock ps ON ps.idProductoStock = sup.idProductoStock
        WHERE sup.idUbicacion = :idUbicacion
          AND ps.idProducto = :idProducto
          AND sup.estado = 'disponible'
          AND ps.vendido = 0
        ORDER BY sup.idProductoStock ASC";

    return consultar([
        'idUbicacion' => (int)$idUbicacion,
        'idProducto' => (int)$idProducto,
    ], $consulta);
}

function transferirStockEntreUbicaciones($idProducto, $idUbicacionOrigen, $idUbicacionDestino, $cantidad, $idUsuario, $detalle = '', $idProductoStock = null){
    asegurarEstructuraStockUbicaciones();
    require __DIR__ . "/conexion.php";

    $idProducto = (int)$idProducto;
    $idUbicacionOrigen = (int)$idUbicacionOrigen;
    $idUbicacionDestino = (int)$idUbicacionDestino;
    $idUsuario = (int)$idUsuario;
    $cantidad = (float)$cantidad;
    $detalle = trim((string)$detalle);
    $idProductoStock = ($idProductoStock !== null && $idProductoStock !== '') ? (int)$idProductoStock : null;

    if ($idProducto <= 0) {
        return ['exito' => false, 'mensaje' => 'Debe seleccionar un producto'];
    }

    if ($idUbicacionOrigen <= 0 || $idUbicacionDestino <= 0) {
        return ['exito' => false, 'mensaje' => 'Debe seleccionar origen y destino'];
    }

    if ($idUbicacionOrigen === $idUbicacionDestino) {
        return ['exito' => false, 'mensaje' => 'La ubicacion de origen y destino no pueden ser la misma'];
    }

    if ($cantidad <= 0) {
        return ['exito' => false, 'mensaje' => 'La cantidad debe ser mayor a cero'];
    }

    $producto = getProducto($idProducto);
    if (!$producto) {
        return ['exito' => false, 'mensaje' => 'Producto no encontrado'];
    }

    $ubicacionOrigen = getUbicacionStock($idUbicacionOrigen);
    $ubicacionDestino = getUbicacionStock($idUbicacionDestino);
    if (!$ubicacionOrigen || !$ubicacionDestino) {
        return ['exito' => false, 'mensaje' => 'No se encontraron las ubicaciones seleccionadas'];
    }
    if ((int)$ubicacionOrigen['activo'] !== 1 || (int)$ubicacionDestino['activo'] !== 1) {
        return ['exito' => false, 'mensaje' => 'Una de las ubicaciones seleccionadas esta inactiva'];
    }

    $tipoStock = !empty($producto['stockPieza']) ? 'pieza' : 'normal';
    $detalleMovimiento = $detalle !== '' ? $detalle : ('Transferencia de ' . $ubicacionOrigen['nombre'] . ' a ' . $ubicacionDestino['nombre']);

    try {
        $pdo->beginTransaction();

        if ($tipoStock === 'pieza') {
            if ($idProductoStock === null || $idProductoStock <= 0) {
                return ['exito' => false, 'mensaje' => 'Debe seleccionar una pieza para transferir'];
            }

            $consultaPieza = $pdo->prepare("SELECT sup.idStockUbicacionPieza, sup.unidades, ps.vendido, ps.idProducto
                FROM stock_ubicaciones_piezas sup
                INNER JOIN producto_stock ps ON ps.idProductoStock = sup.idProductoStock
                WHERE sup.idProductoStock = :idProductoStock
                  AND sup.idUbicacion = :idUbicacionOrigen
                  AND sup.estado = 'disponible'
                LIMIT 1 FOR UPDATE");
            $consultaPieza->execute([
                'idProductoStock' => $idProductoStock,
                'idUbicacionOrigen' => $idUbicacionOrigen,
            ]);
            $pieza = $consultaPieza->fetch(PDO::FETCH_ASSOC);

            if (!$pieza) {
                return ['exito' => false, 'mensaje' => 'La pieza seleccionada no esta disponible en la ubicacion de origen'];
            }

            if ((int)$pieza['idProducto'] !== $idProducto) {
                return ['exito' => false, 'mensaje' => 'La pieza no corresponde al producto seleccionado'];
            }

            if ((int)$pieza['vendido'] === 1) {
                return ['exito' => false, 'mensaje' => 'La pieza seleccionada ya fue vendida'];
            }

            $cantidad = (float)$pieza['unidades'];
            if ($cantidad <= 0) {
                return ['exito' => false, 'mensaje' => 'La pieza seleccionada no tiene unidades validas'];
            }

            $updatePiezaUbicacion = $pdo->prepare("UPDATE stock_ubicaciones_piezas
                SET idUbicacion = :idUbicacionDestino
                WHERE idStockUbicacionPieza = :idStockUbicacionPieza");
            $updatePiezaUbicacion->execute([
                'idUbicacionDestino' => $idUbicacionDestino,
                'idStockUbicacionPieza' => $pieza['idStockUbicacionPieza'],
            ]);
        } else {
            $consultaStockOrigen = $pdo->prepare("SELECT cantidad
                FROM stock_ubicaciones_productos
                WHERE idUbicacion = :idUbicacionOrigen AND idProducto = :idProducto
                LIMIT 1 FOR UPDATE");
            $consultaStockOrigen->execute([
                'idUbicacionOrigen' => $idUbicacionOrigen,
                'idProducto' => $idProducto,
            ]);
            $stockOrigen = $consultaStockOrigen->fetch(PDO::FETCH_ASSOC);
            $cantidadOrigen = $stockOrigen ? (float)$stockOrigen['cantidad'] : 0.0;

            if ($cantidadOrigen < $cantidad) {
                return ['exito' => false, 'mensaje' => 'Stock insuficiente en origen. Disponible: ' . number_format($cantidadOrigen, 3, ',', '.')];
            }
        }

        $asegurarOrigen = $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
            VALUES (:idUbicacion, :idProducto, 0)
            ON DUPLICATE KEY UPDATE cantidad = cantidad");
        $asegurarOrigen->execute([
            'idUbicacion' => $idUbicacionOrigen,
            'idProducto' => $idProducto,
        ]);

        $descontarOrigen = $pdo->prepare("UPDATE stock_ubicaciones_productos
            SET cantidad = cantidad - :cantidad
            WHERE idUbicacion = :idUbicacionOrigen AND idProducto = :idProducto");
        $descontarOrigen->execute([
            'cantidad' => $cantidad,
            'idUbicacionOrigen' => $idUbicacionOrigen,
            'idProducto' => $idProducto,
        ]);

        $acreditarDestino = $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
            VALUES (:idUbicacionDestino, :idProducto, :cantidad)
            ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)");
        $acreditarDestino->execute([
            'idUbicacionDestino' => $idUbicacionDestino,
            'idProducto' => $idProducto,
            'cantidad' => $cantidad,
        ]);

        $limpiarOrigen = $pdo->prepare("DELETE FROM stock_ubicaciones_productos
            WHERE idUbicacion = :idUbicacionOrigen AND idProducto = :idProducto AND cantidad <= 0");
        $limpiarOrigen->execute([
            'idUbicacionOrigen' => $idUbicacionOrigen,
            'idProducto' => $idProducto,
        ]);

        $insertTransferencia = $pdo->prepare("INSERT INTO stock_transferencias_mercaderia
            (idProducto, idUbicacionOrigen, idUbicacionDestino, idProductoStock, tipoStock, cantidad, detalle, idUsuario)
            VALUES
            (:idProducto, :idUbicacionOrigen, :idUbicacionDestino, :idProductoStock, :tipoStock, :cantidad, :detalle, :idUsuario)");
        $insertTransferencia->execute([
            'idProducto' => $idProducto,
            'idUbicacionOrigen' => $idUbicacionOrigen,
            'idUbicacionDestino' => $idUbicacionDestino,
            'idProductoStock' => $idProductoStock,
            'tipoStock' => $tipoStock,
            'cantidad' => $cantidad,
            'detalle' => $detalleMovimiento,
            'idUsuario' => $idUsuario,
        ]);

        $pdo->commit();

        return [
            'exito' => true,
            'mensaje' => 'Transferencia realizada correctamente',
            'tipoStock' => $tipoStock,
            'cantidad' => $cantidad,
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['exito' => false, 'mensaje' => 'No se pudo transferir el stock: ' . $e->getMessage()];
    }
}

function getTransferenciasMercaderiaRecientes($limite = 20){
    asegurarEstructuraStockUbicaciones();
    $limite = max(1, (int)$limite);
    $consulta = "SELECT stm.*, prod.nombre AS producto,
        uo.nombre AS origenNombre,
        ud.nombre AS destinoNombre,
        uo.tipo AS origenTipo,
        ud.tipo AS destinoTipo,
        COALESCE(u.nombre, 'Sistema') AS usuarioNombre
        FROM stock_transferencias_mercaderia stm
        INNER JOIN productos prod ON prod.idProducto = stm.idProducto
        INNER JOIN stock_ubicaciones uo ON uo.idUbicacion = stm.idUbicacionOrigen
        INNER JOIN stock_ubicaciones ud ON ud.idUbicacion = stm.idUbicacionDestino
        LEFT JOIN usuario u ON u.idUsuario = stm.idUsuario
        ORDER BY stm.idTransferenciaStock DESC
        LIMIT {$limite}";
    return consultarNodata($consulta);
}

// ============================================================
//  LOTES DE INGRESO  (flujo carrito operador → cajero)
// ============================================================

function abrirOObtenerLoteIngreso($pcId, $fuenteSistema = 'manual', $idUsuario = 1, $forzarNuevo = false) {
    require __DIR__ . "/conexion.php";
    $fuenteNormalizada = strtolower(trim((string)$fuenteSistema));
    if (empty($fuenteNormalizada) || $fuenteNormalizada === 'manual') {
        if (stripos((string)$pcId, 'tablet') !== false) {
            $fuenteNormalizada = 'tablet';
        } elseif (stripos((string)$pcId, 'cocina') !== false) {
            $fuenteNormalizada = 'cocina';
        }
    }
    if ($fuenteNormalizada === 'balmanz_tablet') {
        $fuenteNormalizada = 'tablet';
    }
    if ($fuenteNormalizada === '') {
        $fuenteNormalizada = 'manual';
    }
    $fuenteSistema = $fuenteNormalizada;

    // Limpiar lotes abiertos viejos vacíos sin ítems (más de 12 horas abandonados)
    try {
        $pdo->query("DELETE l FROM stock_ingreso_lotes l
            LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote AND i.anulado = 0
            WHERE l.estado = 'abierto' AND i.idItem IS NULL AND l.fechaAlta < NOW() - INTERVAL 12 HOUR");
    } catch (Throwable $e) {}

    // Si no se fuerza nuevo, buscar si ya hay un lote abierto para esta PC
    if (!$forzarNuevo) {
        $stmt = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE pc_id = :pc_id AND estado = 'abierto' ORDER BY idLote DESC LIMIT 1");
        $stmt->execute([':pc_id' => $pcId]);
        $lote = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($lote) {
            $items = getLoteIngresoItems((int)$lote['idLote']);
            return ['exito' => true, 'lote' => $lote, 'items' => $items, 'nuevo' => false];
        }
    } else {
        // Si se fuerza nuevo pero el último lote abierto de esta PC está vacío (0 ítems), lo reutilizamos
        $stmtUlt = $pdo->prepare("SELECT l.* FROM stock_ingreso_lotes l
            LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote AND i.anulado = 0
            WHERE l.pc_id = :pc_id AND l.estado = 'abierto'
            GROUP BY l.idLote
            HAVING COUNT(i.idItem) = 0
            ORDER BY l.idLote DESC LIMIT 1");
        $stmtUlt->execute([':pc_id' => $pcId]);
        $loteVacio = $stmtUlt->fetch(PDO::FETCH_ASSOC);
        if ($loteVacio) {
            return ['exito' => true, 'lote' => $loteVacio, 'items' => [], 'nuevo' => false];
        }
    }

    // Crear nuevo lote
    $stmt = $pdo->prepare("INSERT INTO stock_ingreso_lotes (pc_id, fuente_sistema, idUsuario, estado) VALUES (:pc_id, :fuente, :idUsuario, 'abierto')");
    $stmt->execute([':pc_id' => $pcId, ':fuente' => $fuenteSistema, ':idUsuario' => $idUsuario]);
    $idLote = (int)$pdo->lastInsertId();

    $stmt2 = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmt2->execute([':id' => $idLote]);
    $lote = $stmt2->fetch(PDO::FETCH_ASSOC);

    return ['exito' => true, 'lote' => $lote, 'nuevo' => true];
}

function getLoteIngreso($idLote) {
    require __DIR__ . "/conexion.php";
    $stmt = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmt->execute([':id' => (int)$idLote]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getLoteIngresoItems($idLote) {
    require __DIR__ . "/conexion.php";
    $stmt = $pdo->prepare("SELECT * FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0 ORDER BY orden ASC, idItem ASC");
    $stmt->execute([':idLote' => (int)$idLote]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function agregarItemALote($idLote, $idProducto, $nombreProducto, $codigoProducto, $cantidad, $precioCosto = null, $unidades = 0, $pesoKg = 0, $pesoPorUnidad = 0, $esManual = 0, $origenPeso = 'balanza') {
    require __DIR__ . "/conexion.php";

    $stmtLote = $pdo->prepare("SELECT estado FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmtLote->execute([':id' => (int)$idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote || $lote['estado'] !== 'abierto') {
        return ['exito' => false, 'mensaje' => 'El lote no está abierto', 'codigo_error' => 'LOTE_NO_ABIERTO'];
    }

    $idProducto = (int)$idProducto;
    if ($idProducto > 0 && ($precioCosto === null || (float)$precioCosto <= 0)) {
        $stP = $pdo->prepare("SELECT precioCosto, precioMayorista, precio FROM productos WHERE idProducto = :id LIMIT 1");
        $stP->execute([':id' => $idProducto]);
        $rowP = $stP->fetch(PDO::FETCH_ASSOC);
        if ($rowP) {
            $costoProd = (float)($rowP['precioCosto'] ?? 0);
            if ($costoProd <= 0) $costoProd = (float)($rowP['precioMayorista'] ?? 0);
            if ($costoProd <= 0) $costoProd = (float)($rowP['precio'] ?? 0);
            if ($costoProd > 0) $precioCosto = $costoProd;
        }
    }

    $stmtOrden = $pdo->prepare("SELECT COALESCE(MAX(orden),0)+1 AS sig FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
    $stmtOrden->execute([':idLote' => (int)$idLote]);
    $orden = (int)($stmtOrden->fetchColumn() ?: 1);

    $esManualInt = (!empty($esManual) || strtolower(trim((string)$origenPeso)) === 'manual') ? 1 : 0;
    $origenPesoStr = $esManualInt === 1 ? 'manual' : 'balanza';

    $stmtIns = $pdo->prepare("INSERT INTO stock_ingreso_lotes_items (idLote, idProducto, nombreProducto, codigoProducto, cantidad, unidades, peso_kg, peso_por_unidad, precioCosto, orden, es_manual, origen_peso) VALUES (:idLote, :idProducto, :nombre, :codigo, :cantidad, :unidades, :peso_kg, :peso_por_unidad, :precio, :orden, :es_manual, :origen_peso)");
    $stmtIns->execute([
        ':idLote'          => (int)$idLote,
        ':idProducto'      => (int)$idProducto,
        ':nombre'          => $nombreProducto,
        ':codigo'          => $codigoProducto,
        ':cantidad'        => (float)$cantidad,
        ':unidades'        => (float)$unidades,
        ':peso_kg'         => (float)$pesoKg,
        ':peso_por_unidad' => (float)$pesoPorUnidad,
        ':precio'          => $precioCosto,
        ':orden'           => $orden,
        ':es_manual'       => $esManualInt,
        ':origen_peso'     => $origenPesoStr,
    ]);
    $idItem = (int)$pdo->lastInsertId();
    return ['exito' => true, 'idItem' => $idItem, 'orden' => $orden];
}

function quitarItemDeLote($idItem, $idLote) {
    require __DIR__ . "/conexion.php";

    $idItem = (int)$idItem;
    $idLote = (int)$idLote;
    if ($idItem <= 0 || $idLote <= 0) {
        return ['exito' => false, 'mensaje' => 'Parámetros inválidos'];
    }

    $stmtLote = $pdo->prepare("SELECT estado FROM stock_ingreso_lotes WHERE idLote = :id LIMIT 1");
    $stmtLote->execute([':id' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado'];
    }
    $estado = strtolower(trim((string)($lote['estado'] ?? '')));
    if ($estado === 'procesado') {
        return ['exito' => false, 'mensaje' => 'No se puede eliminar ítems de un lote ya procesado'];
    }

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET anulado = 1 WHERE idItem = :idItem AND idLote = :idLote AND anulado = 0");
    $stmt->execute([':idItem' => $idItem, ':idLote' => $idLote]);
    $afectados = $stmt->rowCount();

    // Contar cuántos ítems activos quedan en el lote
    $stmtActivos = $pdo->prepare("SELECT COUNT(*) FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
    $stmtActivos->execute([':idLote' => $idLote]);
    $activosRestantes = (int)$stmtActivos->fetchColumn();

    $loteDescartado = false;
    if ($activosRestantes === 0 && $estado === 'cerrado') {
        // Al anular todos los ítems de un lote cerrado pendiente, se descarta el lote de la lista
        $stmtDel = $pdo->prepare("DELETE FROM stock_ingreso_lotes WHERE idLote = :idLote AND estado = 'cerrado'");
        $stmtDel->execute([':idLote' => $idLote]);
        $loteDescartado = ($stmtDel->rowCount() > 0);
    }

    return [
        'exito' => $afectados > 0,
        'mensaje' => $loteDescartado ? 'Se eliminó la última línea y se descartó el lote vacío' : ($afectados > 0 ? 'Ítem eliminado' : 'No se pudo eliminar el ítem'),
        'loteEliminado' => $loteDescartado,
        'activos' => $activosRestantes,
    ];
}

function vaciarLoteIngreso($idLote) {
    require __DIR__ . "/conexion.php";

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET anulado = 1 WHERE idLote = :id");
    $stmt->execute([':id' => (int)$idLote]);
    return ['exito' => true, 'mensaje' => 'Lote vaciado'];
}

function cerrarLoteIngreso($idLote, $itemsBackup = []) {
    require __DIR__ . "/conexion.php";

    $idLote = (int)$idLote;
    $stmtLote = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmtLote->execute([':id' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);

    // Si el lote no existe o ID es inválido y traemos items de respaldo, crear un nuevo lote abierto para recuperar los datos
    if ((!$lote || $idLote <= 0) && !empty($itemsBackup) && is_array($itemsBackup)) {
        $stmtInsLote = $pdo->prepare("INSERT INTO stock_ingreso_lotes (pc_id, fuente_sistema, idUsuario, estado) VALUES ('tablet_recuperado', 'tablet', 1, 'abierto')");
        $stmtInsLote->execute();
        $idLote = (int)$pdo->lastInsertId();

        $stmtLote = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id");
        $stmtLote->execute([':id' => $idLote]);
        $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    }

    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado'];
    }

    $stmtItems = $pdo->prepare("SELECT COUNT(*) FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
    $stmtItems->execute([':idLote' => $idLote]);
    $cant = (int)$stmtItems->fetchColumn();

    // Si en BD no hay ítems pero el frontend envió pesadas de respaldo, insertarlas automáticamente
    if ($cant === 0 && !empty($itemsBackup) && is_array($itemsBackup)) {
        foreach ($itemsBackup as $it) {
            $idProd = (int)($it['idProducto'] ?? $it['id_producto'] ?? 0);
            $nombre = trim((string)($it['nombreProducto'] ?? $it['nombre'] ?? $it['descripcion'] ?? ''));
            $codigo = trim((string)($it['codigoProducto'] ?? $it['codigo'] ?? ''));
            $cantidad = (float)($it['cantidad'] ?? $it['peso_kg'] ?? $it['pesoKg'] ?? 0);
            $pesoKg = (float)($it['peso_kg'] ?? $it['pesoKg'] ?? $cantidad);
            $unidades = (float)($it['unidades'] ?? 0);
            $precioCosto = isset($it['precioCosto']) ? (float)$it['precioCosto'] : null;
            $esManual = !empty($it['es_manual']) || (strtolower(trim((string)($it['origen_peso'] ?? ''))) === 'manual') ? 1 : 0;
            $origenPeso = $esManual === 1 ? 'manual' : 'balanza';

            if ($idProd > 0 || $nombre !== '' || $cantidad > 0) {
                agregarItemALote($idLote, $idProd, $nombre, $codigo, $cantidad, $precioCosto, $unidades, $pesoKg, 0, $esManual, $origenPeso);
            }
        }

        $stmtItems->execute([':idLote' => $idLote]);
        $cant = (int)$stmtItems->fetchColumn();
    }

    if ($cant === 0) {
        return ['exito' => false, 'mensaje' => 'El lote no tiene ítems activos'];
    }

    if ($lote['estado'] === 'cerrado') {
        return ['exito' => true, 'mensaje' => 'El lote ya se encontraba cerrado', 'idLote' => $idLote];
    }

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes SET estado = 'cerrado', fechaCierre = NOW() WHERE idLote = :id AND estado = 'abierto'");
    $stmt->execute([':id' => $idLote]);
    $ok = $stmt->rowCount() > 0;
    return [
        'exito' => $ok,
        'mensaje' => $ok ? 'Lote cerrado' : 'No se pudo cerrar el lote',
        'idLote' => $idLote
    ];
}

function reabrirLoteIngreso($idLote) {
    require __DIR__ . "/conexion.php";

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes
        SET estado = 'abierto',
            fechaCierre = NULL,
            reservado_por_cajero_id = NULL,
            reservado_por_cajero_nombre = NULL,
            reservado_at = NULL
        WHERE idLote = :id AND estado = 'cerrado'");
    $stmt->execute([':id' => (int)$idLote]);

    return [
        'exito' => $stmt->rowCount() > 0,
        'mensaje' => $stmt->rowCount() > 0 ? 'Lote reabierto' : 'No se pudo reabrir el lote',
    ];
}

function getLotesPendientesIngreso() {
    $consulta = "SELECT l.*,
        COALESCE(p.nombre, '') AS nombreProveedor,
        COALESCE(c.nombre, l.nombreCliente, '') AS nombreCliente,
        u.nombre AS nombreUbicacion,
        COUNT(CASE WHEN i.anulado=0 THEN 1 END) AS cantItems,
        COALESCE(SUM(CASE WHEN i.anulado=0 THEN i.cantidad END),0) AS cantidadTotal
        FROM stock_ingreso_lotes l
        LEFT JOIN proveedores p ON p.idProveedor = l.idProveedor
        LEFT JOIN clientes c ON c.idCliente = l.idCliente
        LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
        LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote
        WHERE l.estado IN ('cerrado', 'abierto')
        GROUP BY l.idLote
        HAVING cantItems > 0
        ORDER BY CASE WHEN l.estado = 'cerrado' THEN 0 ELSE 1 END, COALESCE(l.fechaCierre, l.fechaAlta) ASC";
    return consultarNodata($consulta);
}

function esProductoPagoMermaStock($nombreProducto = '', $idProducto = 0, $pagoMermaPeso = null) {
    if ($pagoMermaPeso !== null && $pagoMermaPeso !== '') {
        return ((int)$pagoMermaPeso === 1);
    }
    if ((int)$idProducto > 0) {
        require __DIR__ . "/conexion.php";
        try {
            $stmt = $pdo->prepare("SELECT pago_merma_peso FROM productos WHERE idProducto = ? LIMIT 1");
            $stmt->execute([(int)$idProducto]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['pago_merma_peso'])) {
                return ((int)$row['pago_merma_peso'] === 1);
            }
        } catch (Throwable $e) {}
    }
    $nom = mb_strtoupper(trim((string)$nombreProducto), 'UTF-8');
    return (strpos($nom, 'TERNER') !== false);
}

function esProductoTerneroStock($nombreProducto = '', $idProducto = 0) {
    return esProductoPagoMermaStock($nombreProducto, $idProducto);
}

/**
 * Historial de lotes ya procesados (incluye totales balanza vs stock corregido).
 */
function getLotesHistorialIngreso($limit = 100, $estado = 'todos') {
    if (function_exists('asegurarEstructuraStockUbicaciones')) {
        asegurarEstructuraStockUbicaciones();
    }
    $limit = max(1, min(1000, (int)$limit));
    $estadoNorm = strtolower(trim((string)$estado));
    $whereEstado = "";
    if ($estadoNorm === 'procesado') {
        $whereEstado = "WHERE l.estado = 'procesado'";
    } elseif ($estadoNorm === 'cerrado' || $estadoNorm === 'pendiente') {
        $whereEstado = "WHERE l.estado = 'cerrado'";
    } elseif ($estadoNorm === 'abierto') {
        $whereEstado = "WHERE l.estado = 'abierto'";
    } elseif ($estadoNorm === 'todos' || $estadoNorm === 'activos' || $estadoNorm === '') {
        $whereEstado = "WHERE l.estado IN ('procesado', 'cerrado') OR (l.estado = 'abierto' AND EXISTS (SELECT 1 FROM stock_ingreso_lotes_items WHERE idLote = l.idLote AND anulado = 0))";
    }

    $consulta = "SELECT l.*,
        COUNT(CASE WHEN i.anulado = 0 THEN 1 END) AS cantItems,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN i.cantidad END), 0) AS cantidadBalanza,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS cantidadStock,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS cantidadPago,
        SUM(CASE
            WHEN i.anulado = 0
             AND i.cantidadCorreccion IS NOT NULL
             AND ABS(i.cantidadCorreccion - i.cantidad) >= 0.001
            THEN 1 ELSE 0
        END) AS itemsConCorreccion,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.precioCosto, 0) * COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS totalCosto,
        MAX(COALESCE(p.nombre, '')) AS nombreProveedor,
        MAX(COALESCE(c.nombre, l.nombreCliente, '')) AS nombreCliente,
        MAX(COALESCE(u.nombre, '')) AS nombreUbicacion
        FROM stock_ingreso_lotes l
        LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote
        LEFT JOIN productos prod ON prod.idProducto = i.idProducto
        LEFT JOIN proveedores p ON p.idProveedor = l.idProveedor
        LEFT JOIN clientes c ON c.idCliente = l.idCliente
        LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
        {$whereEstado}
        GROUP BY l.idLote
        ORDER BY l.idLote DESC, COALESCE(l.fechaProcesado, l.fechaCierre, l.fechaAlta) DESC
        LIMIT {$limit}";
    try {
        return consultarNodata($consulta);
    } catch (Throwable $e) {
        $consultaFallback = "SELECT l.*,
            COUNT(CASE WHEN i.anulado = 0 THEN 1 END) AS cantItems,
            COALESCE(SUM(CASE WHEN i.anulado = 0 THEN i.cantidad END), 0) AS cantidadBalanza,
            COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS cantidadStock,
            COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS cantidadPago,
            SUM(CASE
                WHEN i.anulado = 0
                 AND i.cantidadCorreccion IS NOT NULL
                 AND ABS(i.cantidadCorreccion - i.cantidad) >= 0.001
                THEN 1 ELSE 0
            END) AS itemsConCorreccion,
            COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.precioCosto, 0) * COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS totalCosto,
            MAX(COALESCE(p.nombre, '')) AS nombreProveedor,
            MAX(COALESCE(c.nombre, l.nombreCliente, '')) AS nombreCliente,
            MAX(COALESCE(u.nombre, '')) AS nombreUbicacion
            FROM stock_ingreso_lotes l
            LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote
            LEFT JOIN proveedores p ON p.idProveedor = l.idProveedor
            LEFT JOIN clientes c ON c.idCliente = l.idCliente
            LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
            {$whereEstado}
            GROUP BY l.idLote
            ORDER BY l.idLote DESC, COALESCE(l.fechaProcesado, l.fechaCierre, l.fechaAlta) DESC
            LIMIT {$limit}";
        return consultarNodata($consultaFallback);
    }
}

function enriquecerItemsLoteIngreso($items, $idProveedor = 0, $idCliente = 0) {
    require __DIR__ . "/conexion.php";

    $items = is_array($items) ? $items : [];
    if (empty($items)) {
        return ['items' => [], 'totales' => ['cantidadTotal' => 0.0, 'totalKg' => 0.0, 'totalUn' => 0.0, 'totalCosto' => 0.0, 'cantidadItems' => 0]];
    }

    $idsProducto = [];
    foreach ($items as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        if ($idProducto > 0) {
            $idsProducto[$idProducto] = $idProducto;
        }
    }

    $productosMap = [];
    $proveedorMap = [];
    $clienteMap = [];
    if (!empty($idsProducto)) {
        $placeholders = implode(',', array_fill(0, count($idsProducto), '?'));

        $stmtProd = $pdo->prepare("SELECT p.idProducto, p.nombre, p.idUnidad, COALESCE(p.pago_merma_peso, 0) AS pago_merma_peso, UPPER(COALESCE(u.simbolo, 'KG')) AS unidad, COALESCE(p.precioMayorista, 0) AS precioMayorista, COALESCE(p.precio, 0) AS precioBase, COALESCE(p.precioCosto, 0) AS precioCostoBase, COALESCE(p.peso_por_unidad, 0) AS peso_por_unidad FROM productos p LEFT JOIN unidades u ON u.idUnidad = p.idUnidad WHERE p.idProducto IN ($placeholders)");
        $stmtProd->execute(array_values($idsProducto));
        while ($row = $stmtProd->fetch(PDO::FETCH_ASSOC)) {
            $productosMap[(int)$row['idProducto']] = $row;
        }

        if ((int)$idProveedor > 0) {
            $paramsProv = array_merge([(int)$idProveedor], array_values($idsProducto));
            $stmtProv = $pdo->prepare("SELECT idProducto, COALESCE(precio, 0) AS precioProveedor, precioUsd FROM producto_precio_proveedor WHERE idProveedor = ? AND idProducto IN ($placeholders)");
            $stmtProv->execute($paramsProv);
            while ($row = $stmtProv->fetch(PDO::FETCH_ASSOC)) {
                $proveedorMap[(int)$row['idProducto']] = $row;
            }
        }

        if ((int)$idCliente > 0) {
            $paramsCli = array_merge([(int)$idCliente], array_values($idsProducto));
            $stmtCli = $pdo->prepare("SELECT idProducto, COALESCE(precio, 0) AS precioCliente FROM producto_precio_cliente WHERE idCliente = ? AND idProducto IN ($placeholders)");
            $stmtCli->execute($paramsCli);
            while ($row = $stmtCli->fetch(PDO::FETCH_ASSOC)) {
                $clienteMap[(int)$row['idProducto']] = $row;
            }
        }
    }

    $cantidadTotal = 0.0;
    $totalKg = 0.0;
    $totalUn = 0.0;
    $totalCosto = 0.0;
    $itemsEnriquecidos = [];

    foreach ($items as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        $cantidadCorreccionRaw = $item['cantidadCorreccion'] ?? null;
        $tieneCorreccion = $cantidadCorreccionRaw !== null && $cantidadCorreccionRaw !== '';
        $cantidadCorreccion = $tieneCorreccion ? (float)$cantidadCorreccionRaw : null;
        $productoInfo = $productosMap[$idProducto] ?? [];

        $nombreProd = (string)($item['nombreProducto'] ?? ($productoInfo['nombre'] ?? ''));
        $pagoMermaVal = isset($productoInfo['pago_merma_peso']) ? (int)$productoInfo['pago_merma_peso'] : null;
        $esPagoMerma = esProductoPagoMermaStock($nombreProd, $idProducto, $pagoMermaVal);

        $cantidadBalanza = $cantidad;
        $cantidadPago = ($cantidadCorreccion !== null && $cantidadCorreccion > 0) ? $cantidadCorreccion : $cantidad;
        $cantidadStock = ($tieneCorreccion && (float)$cantidadCorreccion > 0) ? (float)$cantidadCorreccion : ($esPagoMerma ? $cantidadBalanza : $cantidadPago);

        $precioMayorista = (float)($productoInfo['precioMayorista'] ?? 0);
        $precioBase = (float)($productoInfo['precioBase'] ?? 0);
        $precioCostoBase = (float)($productoInfo['precioCostoBase'] ?? 0);
        $precioCostoProveedor = (float)(($proveedorMap[$idProducto] ?? [])['precioProveedor'] ?? 0);
        $precioCliente = (float)(($clienteMap[$idProducto] ?? [])['precioCliente'] ?? 0);
        $precioCostoItem = isset($item['precioCosto']) ? (float)$item['precioCosto'] : 0.0;

        $precioCostoResuelto = 0.0;
        $origenCosto = 'sin_costo';

        if ((int)$idCliente > 0) {
            if ($precioCliente > 0) {
                $precioCostoResuelto = $precioCliente;
                $origenCosto = 'cliente';
            } elseif ($precioCostoItem > 0) {
                $precioCostoResuelto = $precioCostoItem;
                $origenCosto = 'item';
            } elseif ($precioMayorista > 0) {
                $precioCostoResuelto = $precioMayorista;
                $origenCosto = 'mayorista';
            } elseif ($precioBase > 0) {
                $precioCostoResuelto = $precioBase;
                $origenCosto = 'producto';
            }
        } else {
            if ($precioCostoProveedor > 0) {
                $precioCostoResuelto = $precioCostoProveedor;
                $origenCosto = 'proveedor';
            } elseif ($precioCostoItem > 0) {
                $precioCostoResuelto = $precioCostoItem;
                $origenCosto = 'item';
            } elseif ($precioCostoBase > 0) {
                $precioCostoResuelto = $precioCostoBase;
                $origenCosto = 'producto';
            }
        }

        $subtotalCosto = round($cantidadPago * $precioCostoResuelto, 2);
        $cantidadTotal += $cantidadStock;
        $totalCosto += $subtotalCosto;

        $unidadesItem = (float)($item['unidades'] ?? 0);
        $pesoKgItem = (float)($item['peso_kg'] ?? 0);
        $pesoPorUnidadItem = (float)(($item['peso_por_unidad'] ?? 0) ?: ($productoInfo['peso_por_unidad'] ?? 0));
        $unidadItem = $productoInfo['unidad'] ?? 'KG';

        $esKg = ($unidadItem === 'KG');
        if ($esKg) {
            $totalKg += $cantidadStock;
        } else {
            $totalUn += $cantidadStock;
            if ($pesoKgItem > 0.005) {
                $totalKg += $pesoKgItem;
            }
        }

        $item['unidades'] = $unidadesItem;
        $item['peso_kg'] = $pesoKgItem;
        $item['peso_por_unidad'] = $pesoPorUnidadItem;
        $item['unidad'] = $unidadItem;
        $item['pago_merma_peso'] = $esPagoMerma ? 1 : 0;
        $item['esPagoMerma'] = $esPagoMerma;
        $item['esTernero'] = $esPagoMerma;
        $item['cantidadBalanza'] = round($cantidadBalanza, 3);
        $item['cantidadPago'] = round($cantidadPago, 3);
        $item['cantidadCorreccion'] = $cantidadCorreccion;
        $item['cantidadStock'] = round($cantidadStock, 3);
        $item['precioMayorista'] = $precioMayorista;
        $item['precioBase'] = $precioBase;
        $item['precioCliente'] = $precioCliente;
        $item['precioCostoBase'] = $precioCostoBase;
        $item['precioCostoProveedor'] = $precioCostoProveedor;
        $item['precioCostoResuelto'] = $precioCostoResuelto;
        $item['precioCosto'] = $precioCostoResuelto;
        $item['subtotalCosto'] = $subtotalCosto;
        $item['origenCosto'] = $origenCosto;
        $item['es_manual'] = isset($item['es_manual']) ? (int)$item['es_manual'] : 0;
        $item['origen_peso'] = !empty($item['origen_peso']) ? (string)$item['origen_peso'] : ($item['es_manual'] ? 'manual' : 'balanza');
        $itemsEnriquecidos[] = $item;
    }

    return [
        'items' => $itemsEnriquecidos,
        'totales' => [
            'cantidadTotal' => round($cantidadTotal, 3),
            'totalKg' => round($totalKg, 3),
            'totalUn' => round($totalUn, 3),
            'totalCosto' => round($totalCosto, 2),
            'cantidadItems' => count($itemsEnriquecidos),
        ],
    ];
}

function getLoteConItems($idLote, $idProveedor = 0, $idCliente = 0) {
    require __DIR__ . "/conexion.php";
    $stmtLote = $pdo->prepare("SELECT l.*,
        COALESCE(p.nombre, '') AS nombreProveedor,
        COALESCE(c.nombre, l.nombreCliente, '') AS nombreCliente,
        COALESCE(u.nombre, '') AS nombreUbicacion
        FROM stock_ingreso_lotes l
        LEFT JOIN proveedores p ON p.idProveedor = l.idProveedor
        LEFT JOIN clientes c ON c.idCliente = l.idCliente
        LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
        WHERE l.idLote = :id");
    $stmtLote->execute([':id' => (int)$idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) return null;

    $stmtItems = $pdo->prepare("SELECT * FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0 ORDER BY orden ASC, idItem ASC");
    $stmtItems->execute([':idLote' => (int)$idLote]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    $tipoEntidad = (string)($lote['tipo_entidad'] ?? ((!empty($lote['idCliente']) && (int)$lote['idCliente'] > 0) ? 'cliente' : 'proveedor'));
    $idProvEfectivo = ((int)$idProveedor > 0) ? (int)$idProveedor : (int)($lote['idProveedor'] ?? 0);
    $idCliEfectivo = ((int)$idCliente > 0) ? (int)$idCliente : (int)($lote['idCliente'] ?? 0);

    if ($idCliEfectivo > 0 || $tipoEntidad === 'cliente') {
        $detalle = enriquecerItemsLoteIngreso($items, 0, $idCliEfectivo);
    } else {
        $detalle = enriquecerItemsLoteIngreso($items, $idProvEfectivo, 0);
    }

    return ['lote' => $lote, 'items' => $detalle['items'], 'totales' => $detalle['totales']];
}

/**
 * Resuelve el mapa idItem => cantidadCorreccion desde el payload del cajero.
 * Acepta array asociativo o lista de { idItem, cantidadCorreccion }.
 */
function normalizarCorreccionesLoteIngreso($correcciones) {
    $mapa = [];
    if (!is_array($correcciones)) {
        return $mapa;
    }
    $esLista = array_keys($correcciones) === range(0, count($correcciones) - 1);
    if ($esLista) {
        foreach ($correcciones as $fila) {
            if (!is_array($fila)) {
                continue;
            }
            $idItem = (int)($fila['idItem'] ?? $fila['id_item'] ?? 0);
            if ($idItem <= 0 || (!array_key_exists('cantidadCorreccion', $fila) && !array_key_exists('cantidad_correccion', $fila))) {
                continue;
            }
            $valor = $fila['cantidadCorreccion'] ?? $fila['cantidad_correccion'];
            if ($valor === null || $valor === '') {
                continue;
            }
            $mapa[$idItem] = round((float)$valor, 3);
        }
        return $mapa;
    }
    foreach ($correcciones as $idItemKey => $valor) {
        $idItem = (int)$idItemKey;
        if ($idItem <= 0 || $valor === null || $valor === '') {
            continue;
        }
        $mapa[$idItem] = round((float)$valor, 3);
    }
    return $mapa;
}

/**
 * Guarda correcciones de kg (Balanza → Kg stock) sin procesar el lote.
 * Conserva cantidad (balanza) y actualiza cantidadCorreccion.
 */
function guardarCorreccionesLoteIngreso($idLote, $correcciones = [], $idProveedor = null, $idCliente = null, $tipoEntidad = null) {
    require __DIR__ . "/conexion.php";

    $idLote = (int)$idLote;
    if ($idLote <= 0) {
        return ['exito' => false, 'mensaje' => 'idLote inválido'];
    }

    $stmtLote = $pdo->prepare("SELECT idLote, estado, tipo_entidad, idProveedor, idCliente FROM stock_ingreso_lotes WHERE idLote = :id LIMIT 1");
    $stmtLote->execute([':id' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado'];
    }

    $estado = strtolower(trim((string)($lote['estado'] ?? '')));
    if ($estado === 'procesado') {
        $mapaCorrecciones = normalizarCorreccionesLoteIngreso($correcciones);
        $stmtItems = $pdo->prepare("SELECT * FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
        $stmtItems->execute([':idLote' => $idLote]);
        $itemsExistentes = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        $itemsPayload = [];
        foreach ($itemsExistentes as $it) {
            $idItem = (int)$it['idItem'];
            $cantCorr = isset($mapaCorrecciones[$idItem]) ? $mapaCorrecciones[$idItem] : ($it['cantidadCorreccion'] ?? $it['cantidad']);
            $itemsPayload[] = [
                'idItem' => $idItem,
                'idProducto' => (int)$it['idProducto'],
                'nombreProducto' => $it['nombreProducto'],
                'codigoProducto' => $it['codigoProducto'],
                'cantidad' => (float)$it['cantidad'],
                'cantidadCorreccion' => (float)$cantCorr,
                'precioCosto' => (float)($it['precioCosto'] ?? 0),
                'anulado' => 0,
                'orden' => (int)($it['orden'] ?? 1),
                'es_manual' => (int)($it['es_manual'] ?? 0),
                'origen_peso' => (string)($it['origen_peso'] ?? 'balanza')
            ];
        }
        $datosLote = [];
        if ($idProveedor !== null && (int)$idProveedor > 0) {
            $datosLote['idProveedor'] = (int)$idProveedor;
        }
        if ($idCliente !== null && (int)$idCliente > 0) {
            $datosLote['idCliente'] = (int)$idCliente;
        }
        if ($tipoEntidad !== null && in_array($tipoEntidad, ['proveedor', 'cliente'], true)) {
            $datosLote['tipo_entidad'] = $tipoEntidad;
        }
        $resAdmin = editarLoteIngresoAdmin($idLote, $datosLote, $itemsPayload, 1);
        $idProvActual = ($idProveedor !== null && (int)$idProveedor > 0) ? (int)$idProveedor : (int)($lote['idProveedor'] ?? 0);
        $idCliActual = ($idCliente !== null && (int)$idCliente > 0) ? (int)$idCliente : (int)($lote['idCliente'] ?? 0);
        $detalle = getLoteConItems($idLote, $idProvActual, $idCliActual);
        return [
            'exito' => !empty($resAdmin['exito']),
            'mensaje' => $resAdmin['mensaje'] ?? 'Cambios guardados',
            'actualizados' => count($itemsPayload),
            'items' => $detalle['items'] ?? [],
            'totales' => $detalle['totales'] ?? ['cantidadTotal' => 0, 'totalCosto' => 0, 'cantidadItems' => 0],
        ];
    }
    if (!in_array($estado, ['cerrado', 'abierto'], true)) {
        return ['exito' => false, 'mensaje' => 'Estado de lote no editable'];
    }

    $tipoEntidadEfectivo = $tipoEntidad ?: ($lote['tipo_entidad'] ?? 'proveedor');
    if ($idCliente !== null && (int)$idCliente > 0) {
        $tipoEntidadEfectivo = 'cliente';
    } elseif ($idProveedor !== null && (int)$idProveedor > 0) {
        $tipoEntidadEfectivo = 'proveedor';
    }

    $updFields = [];
    $updParams = [':idLote' => $idLote];

    if ($tipoEntidadEfectivo === 'cliente') {
        $updFields[] = "tipo_entidad = 'cliente'";
        if ($idCliente !== null && (int)$idCliente > 0) {
            $updFields[] = "idCliente = :idCli";
            $updFields[] = "idProveedor = NULL";
            $updParams[':idCli'] = (int)$idCliente;

            try {
                $stmtUpdPreciosCli = $pdo->prepare("
                    UPDATE stock_ingreso_lotes_items i
                    INNER JOIN producto_precio_cliente ppc ON ppc.idProducto = i.idProducto AND ppc.idCliente = :idCli
                    SET i.precioCosto = ppc.precio
                    WHERE i.idLote = :idLote AND i.anulado = 0 AND ppc.precio > 0
                ");
                $stmtUpdPreciosCli->execute([':idCli' => (int)$idCliente, ':idLote' => $idLote]);
            } catch (Throwable $tPreciosCli) {}
        }
    } else {
        $updFields[] = "tipo_entidad = 'proveedor'";
        if ($idProveedor !== null && (int)$idProveedor > 0) {
            $updFields[] = "idProveedor = :idProv";
            $updFields[] = "idCliente = NULL";
            $updParams[':idProv'] = (int)$idProveedor;

            try {
                $stmtUpdPrecios = $pdo->prepare("
                    UPDATE stock_ingreso_lotes_items i
                    INNER JOIN producto_precio_proveedor ppp ON ppp.idProducto = i.idProducto AND ppp.idProveedor = :idProv
                    SET i.precioCosto = ppp.precio
                    WHERE i.idLote = :idLote AND i.anulado = 0 AND ppp.precio > 0
                ");
                $stmtUpdPrecios->execute([':idProv' => (int)$idProveedor, ':idLote' => $idLote]);
            } catch (Throwable $tPrecios) {}
        }
    }

    if (!empty($updFields)) {
        $sqlUpd = "UPDATE stock_ingreso_lotes SET " . implode(', ', $updFields) . " WHERE idLote = :idLote";
        $pdo->prepare($sqlUpd)->execute($updParams);
    }

    $mapaCorrecciones = normalizarCorreccionesLoteIngreso($correcciones);
    $actualizados = 0;
    if (!empty($mapaCorrecciones)) {
        $stmtActivos = $pdo->prepare("SELECT idItem, cantidad FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
        $stmtActivos->execute([':idLote' => $idLote]);
        $activos = $stmtActivos->fetchAll(PDO::FETCH_ASSOC);
        if (empty($activos)) {
            return ['exito' => false, 'mensaje' => 'El lote no tiene ítems activos'];
        }

        $idsActivos = [];
        foreach ($activos as $row) {
            $idsActivos[(int)$row['idItem']] = (float)$row['cantidad'];
        }

        foreach ($mapaCorrecciones as $idItem => $cantidadCorr) {
            if (!isset($idsActivos[$idItem])) {
                return ['exito' => false, 'mensaje' => 'Ítem #' . $idItem . ' no pertenece al lote o está anulado'];
            }
            if (!($cantidadCorr > 0)) {
                return ['exito' => false, 'mensaje' => 'La cantidad de corrección debe ser mayor a 0 (ítem #' . $idItem . ')'];
            }
        }

        $stmtCorr = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET cantidadCorreccion = :corr WHERE idItem = :idItem AND idLote = :idLote AND anulado = 0");
        foreach ($mapaCorrecciones as $idItem => $cantidadCorr) {
            $stmtCorr->execute([
                ':corr' => round((float)$cantidadCorr, 3),
                ':idItem' => (int)$idItem,
                ':idLote' => $idLote,
            ]);
            $actualizados++;
        }
    }

    $idProvActual = ($idProveedor !== null && (int)$idProveedor > 0) ? (int)$idProveedor : (int)($lote['idProveedor'] ?? 0);
    $idCliActual = ($idCliente !== null && (int)$idCliente > 0) ? (int)$idCliente : (int)($lote['idCliente'] ?? 0);
    $detalle = getLoteConItems($idLote, $idProvActual, $idCliActual);
    return [
        'exito' => true,
        'mensaje' => 'Cambios guardados',
        'actualizados' => $actualizados,
        'items' => $detalle['items'] ?? [],
        'totales' => $detalle['totales'] ?? ['cantidadTotal' => 0, 'totalCosto' => 0, 'cantidadItems' => 0],
    ];
}

function procesarLoteIngreso($idLote, $idProveedor, $idUbicacion, $idUsuario = 1, $observacion = '', $correcciones = [], $idCliente = 0, $tipoEntidad = 'proveedor') {
    require __DIR__ . "/conexion.php";

    $idProveedor = (int)$idProveedor;
    $idCliente = (int)$idCliente;
    $tipoEntidad = strtolower(trim((string)$tipoEntidad));
    if ($tipoEntidad !== 'cliente' && $idCliente > 0) {
        $tipoEntidad = 'cliente';
    }
    if ($tipoEntidad !== 'cliente') {
        $tipoEntidad = 'proveedor';
    }

    if ($tipoEntidad === 'cliente') {
        $detalleLote = getLoteConItems((int)$idLote, 0, (int)$idCliente);
    } else {
        $detalleLote = getLoteConItems((int)$idLote, (int)$idProveedor, 0);
    }

    $lote = $detalleLote['lote'] ?? null;
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado o no está en estado cerrado'];
    }

    $estadoActual = strtolower(trim((string)($lote['estado'] ?? '')));
    if (!in_array($estadoActual, ['cerrado', 'abierto'], true)) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado o no está en estado válido para procesar'];
    }

    if ($estadoActual === 'abierto') {
        $stmtCerrarAuto = $pdo->prepare("UPDATE stock_ingreso_lotes SET estado = 'cerrado', fechaCierre = NOW() WHERE idLote = :id AND estado = 'abierto'");
        $stmtCerrarAuto->execute([':id' => (int)$idLote]);
    }

    $items = is_array($detalleLote['items'] ?? null) ? $detalleLote['items'] : [];

    if (empty($items)) {
        return ['exito' => false, 'mensaje' => 'El lote no tiene ítems activos'];
    }

    $mapaCorrecciones = normalizarCorreccionesLoteIngreso($correcciones);
    $stmtCorr = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET cantidadCorreccion = :corr, precioCosto = COALESCE(:precio, precioCosto) WHERE idItem = :idItem AND idLote = :idLote AND anulado = 0");

    $procesados = 0;
    $errores = [];
    $fuenteSistema = (string)($lote['fuente_sistema'] ?? 'manual');
    if (($fuenteSistema === '' || $fuenteSistema === 'manual') && stripos((string)($lote['pc_id'] ?? ''), 'tablet') !== false) {
        $fuenteSistema = 'tablet';
    } elseif (($fuenteSistema === '' || $fuenteSistema === 'manual') && stripos((string)($lote['pc_id'] ?? ''), 'cocina') !== false) {
        $fuenteSistema = 'cocina';
    }
    if ($fuenteSistema === 'balmanz_tablet') {
        $fuenteSistema = 'tablet';
    }
    $totalCostoProcesado = 0.0;
    $itemsProcesados = [];

    foreach ($items as $item) {
        try {
            $idItem = (int)($item['idItem'] ?? 0);
            $cantidadOriginal = (float)($item['cantidad'] ?? 0);
            $nombreProd = (string)($item['nombreProducto'] ?? '');
            $esPagoMerma = esProductoPagoMermaStock($nombreProd, (int)($item['idProducto'] ?? 0));

            $cantidadPago = $cantidadOriginal;
            if ($idItem > 0 && array_key_exists($idItem, $mapaCorrecciones)) {
                $cantidadPago = (float)$mapaCorrecciones[$idItem];
            } elseif (isset($item['cantidadCorreccion']) && $item['cantidadCorreccion'] !== null && $item['cantidadCorreccion'] !== '') {
                $cantidadPago = (float)$item['cantidadCorreccion'];
            }

            if ($cantidadPago <= 0) {
                $errores[] = 'Item #' . $idItem . ': la cantidad debe ser mayor a 0';
                continue;
            }

            $cantidadPago = round($cantidadPago, 3);
            // Si tiene activo el modo de pago por merma, a stock físico ingresa el peso real de Balanza
            $cantidadStock = $esPagoMerma ? round($cantidadOriginal, 3) : $cantidadPago;
            $costoItem = (float)($item['precioCostoResuelto'] ?? $item['precioCosto'] ?? 0);

            if ($idItem > 0) {
                $stmtCorr->execute([
                    ':corr' => $cantidadPago,
                    ':precio' => $costoItem > 0 ? $costoItem : null,
                    ':idItem' => $idItem,
                    ':idLote' => (int)$idLote,
                ]);
            }

            $detalle = $observacion ? $observacion : ('Lote #' . $idLote);
            if (abs($cantidadPago - $cantidadOriginal) >= 0.001) {
                if ($esPagoMerma) {
                    $detalle .= ' [Merma: Balanza ' . number_format($cantidadStock, 3, '.', '') . ' kg (Stock) → Pago ' . number_format($cantidadPago, 3, '.', '') . ' kg]';
                } else {
                    $detalle .= ' (orig: ' . number_format($cantidadOriginal, 3, '.', '') . ' → stock: ' . number_format($cantidadStock, 3, '.', '') . ')';
                }
            }
            $tipoMovIngreso = ($tipoEntidad === 'cliente') ? 'devolucion_cliente' : 'ingreso_proveedor';
            $res = registrarIngresoStockMercaderia(
                (int)$item['idProducto'],
                $cantidadStock,
                (int)$idUbicacion,
                (int)$idUsuario,
                $detalle,
                $tipoEntidad === 'proveedor' ? (int)$idProveedor : 0,
                $costoItem > 0 ? $costoItem : null,
                $fuenteSistema,
                (float)($item['unidades'] ?? 0),
                (float)($item['peso_kg'] ?? 0),
                $tipoEntidad === 'cliente' ? (int)$idCliente : 0,
                $tipoMovIngreso
            );
            if (!empty($res['exito'])) {
                $procesados++;
                $subtotalItem = round($cantidadPago * $costoItem, 2);
                $totalCostoProcesado += $subtotalItem;
                $itemsProcesados[] = [
                    'idItem' => $idItem,
                    'idProducto' => (int)$item['idProducto'],
                    'nombreProducto' => $nombreProd,
                    'esPagoMerma' => $esPagoMerma,
                    'esTernero' => $esPagoMerma,
                    'cantidad' => $cantidadOriginal,
                    'cantidadBalanza' => $cantidadOriginal,
                    'cantidadPago' => $cantidadPago,
                    'cantidadCorreccion' => $cantidadPago,
                    'cantidadStock' => $cantidadStock,
                    'precioCosto' => $costoItem,
                    'precioCostoResuelto' => $costoItem,
                    'subtotalCosto' => $subtotalItem,
                ];
            } else {
                $errores[] = 'Item #' . $idItem . ': ' . ($res['mensaje'] ?? 'error');
            }
        } catch (Exception $e) {
            $errores[] = 'Item #' . ($item['idItem'] ?? '?') . ': ' . $e->getMessage();
        }
    }

    // Marcar lote como procesado
    $stmtUpd = $pdo->prepare("UPDATE stock_ingreso_lotes SET 
        estado = 'procesado', 
        tipo_entidad = :tipoEnt,
        idProveedor = :idP, 
        idCliente = :idCli,
        idUbicacion = :idU, 
        observacion = :obs, 
        fechaProcesado = NOW() 
        WHERE idLote = :id");
    $stmtUpd->execute([
        ':tipoEnt' => $tipoEntidad,
        ':idP' => ($tipoEntidad === 'proveedor' && $idProveedor > 0) ? (int)$idProveedor : null,
        ':idCli' => ($tipoEntidad === 'cliente' && $idCliente > 0) ? (int)$idCliente : null,
        ':idU' => (int)$idUbicacion,
        ':obs' => $observacion,
        ':id'  => (int)$idLote,
    ]);

    if ($tipoEntidad === 'proveedor' && (int)$idProveedor > 0) {
        try {
            $stmtUpdPrecios = $pdo->prepare("
                UPDATE stock_ingreso_lotes_items i
                INNER JOIN producto_precio_proveedor ppp ON ppp.idProducto = i.idProducto AND ppp.idProveedor = :idProv
                SET i.precioCosto = ppp.precio
                WHERE i.idLote = :idLote AND i.anulado = 0 AND ppp.precio > 0 AND (i.precioCosto IS NULL OR i.precioCosto <= 0)
            ");
            $stmtUpdPrecios->execute([':idProv' => (int)$idProveedor, ':idLote' => (int)$idLote]);
        } catch (Throwable $tProcPrecios) {}
    } elseif ($tipoEntidad === 'cliente' && (int)$idCliente > 0) {
        try {
            $stmtUpdPreciosCli = $pdo->prepare("
                UPDATE stock_ingreso_lotes_items i
                INNER JOIN producto_precio_cliente ppc ON ppc.idProducto = i.idProducto AND ppc.idCliente = :idCli
                SET i.precioCosto = ppc.precio
                WHERE i.idLote = :idLote AND i.anulado = 0 AND ppc.precio > 0 AND (i.precioCosto IS NULL OR i.precioCosto <= 0)
            ");
            $stmtUpdPreciosCli->execute([':idCli' => (int)$idCliente, ':idLote' => (int)$idLote]);
        } catch (Throwable $tProcPreciosCli) {}
    }

    $saldoClienteAntes = 0.0;
    $saldoClienteActual = 0.0;

    // Si es devolución de cliente: impactar en Cuenta Corriente (ctacte y clientes.saldoCtaCte)
    if ($tipoEntidad === 'cliente' && $idCliente > 0 && $totalCostoProcesado > 0) {
        try {
            $stSaldoAntes = $pdo->prepare("SELECT saldoCtaCte, nombre FROM clientes WHERE idCliente = :idCli LIMIT 1");
            $stSaldoAntes->execute([':idCli' => $idCliente]);
            $rowCli = $stSaldoAntes->fetch(PDO::FETCH_ASSOC);
            $saldoClienteAntes = (float)($rowCli['saldoCtaCte'] ?? 0);

            $conceptoDev = $observacion !== '' ? $observacion : ('Devolución mercadería - Lote #' . $idLote);
            $totalMontoCredito = round($totalCostoProcesado, 2);

            $stInsCta = $pdo->prepare("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
                VALUES (:idCli, 0, :haber, NOW(), :concepto, 'devolucion_sucursal', :referencia)");
            $stInsCta->execute([
                ':idCli' => $idCliente,
                ':haber' => $totalMontoCredito,
                ':concepto' => $conceptoDev,
                ':referencia' => 'LOTE-' . $idLote,
            ]);

            $stUpdSaldo = $pdo->prepare("UPDATE clientes SET ctaCte = 1, saldoCtaCte = ROUND(COALESCE(saldoCtaCte, 0) - :monto, 2) WHERE idCliente = :idCli");
            $stUpdSaldo->execute([
                ':monto' => $totalMontoCredito,
                ':idCli' => $idCliente,
            ]);

            $saldoClienteActual = round($saldoClienteAntes - $totalMontoCredito, 2);
        } catch (Throwable $tCtaCli) {
            $errores[] = 'Error al registrar en Cta Cte del cliente: ' . $tCtaCli->getMessage();
        }
    }

    return [
        'exito'     => empty($errores),
        'procesados'=> $procesados,
        'tipoEntidad' => $tipoEntidad,
        'tipo_entidad' => $tipoEntidad,
        'idCliente' => $idCliente,
        'idProveedor' => $idProveedor,
        'totalCosto' => round($totalCostoProcesado, 2),
        'total_costo' => round($totalCostoProcesado, 2),
        'saldoClienteAntes' => $saldoClienteAntes,
        'saldoClienteActual' => $saldoClienteActual,
        'errores'   => $errores,
        'items'     => $itemsProcesados,
        'mensaje'   => empty($errores) ? "Lote procesado: {$procesados} ítems" : "Procesados: {$procesados}, errores: " . count($errores),
    ];
}

/**
 * Permite al administrador editar un lote (cabecera e ítems) tanto en estado abierto/cerrado como procesado.
 * Si el lote ya está procesado, actualiza también el movimiento de ctacte_proveedores y el saldo de proveedor.
 */
function editarLoteIngresoAdmin($idLote, array $datosLote, array $itemsPayload, $idUsuarioAdmin = 1) {
    require __DIR__ . "/conexion.php";

    $idLote = (int)$idLote;
    if ($idLote <= 0) {
        return ['exito' => false, 'mensaje' => 'ID de lote inválido'];
    }

    $stmtLote = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id LIMIT 1");
    $stmtLote->execute([':id' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado'];
    }

    $estadoLote = (string)($lote['estado'] ?? '');
    $tipoEntAnterior = (string)($lote['tipo_entidad'] ?? ((!empty($lote['idCliente']) && (int)$lote['idCliente'] > 0) ? 'cliente' : 'proveedor'));
    $idProvAnterior = (int)($lote['idProveedor'] ?? 0);
    $idCliAnterior = (int)($lote['idCliente'] ?? 0);
    $idUbicAnterior = (int)($lote['idUbicacion'] ?? 0);

    $tipoEntNuevo = !empty($datosLote['tipo_entidad']) ? strtolower(trim((string)$datosLote['tipo_entidad'])) : $tipoEntAnterior;
    $idProvNuevo = isset($datosLote['idProveedor']) ? (int)$datosLote['idProveedor'] : $idProvAnterior;
    $idCliNuevo = isset($datosLote['idCliente']) ? (int)$datosLote['idCliente'] : $idCliAnterior;

    if ($tipoEntNuevo === 'cliente' || $idCliNuevo > 0) {
        $tipoEntNuevo = 'cliente';
        $idProvNuevo = 0;
    } else {
        $tipoEntNuevo = 'proveedor';
        $idCliNuevo = 0;
    }

    $idUbicNuevo = isset($datosLote['idUbicacion']) ? (int)$datosLote['idUbicacion'] : $idUbicAnterior;
    $obsNueva = isset($datosLote['observacion']) ? trim((string)$datosLote['observacion']) : (string)($lote['observacion'] ?? '');
    $fechaProcNueva = !empty($datosLote['fechaProcesado']) ? trim((string)$datosLote['fechaProcesado']) : null;

    $pdo->beginTransaction();
    try {
        // 1. Obtener ítems existentes del lote
        $stmtItems = $pdo->prepare("SELECT * FROM stock_ingreso_lotes_items WHERE idLote = :idLote");
        $stmtItems->execute([':idLote' => $idLote]);
        $itemsExistentes = [];
        while ($rowIt = $stmtItems->fetch(PDO::FETCH_ASSOC)) {
            $itemsExistentes[(int)$rowIt['idItem']] = $rowIt;
        }

        // 2. Procesar ítems enviados
        $itemsProcesadosIds = [];
        $totalCostoNuevo = 0.0;
        $totalKgStockNuevo = 0.0;
        $totalKgBalanzaNuevo = 0.0;

        $stmtUpdItem = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET 
            idProducto = :idProd,
            nombreProducto = :nom,
            codigoProducto = :cod,
            cantidad = :cant,
            cantidadCorreccion = :cantCorr,
            precioCosto = :precio,
            anulado = :anulado,
            orden = :orden,
            es_manual = :es_manual,
            origen_peso = :origen_peso
            WHERE idItem = :idItem AND idLote = :idLote");

        $stmtInsItem = $pdo->prepare("INSERT INTO stock_ingreso_lotes_items 
            (idLote, idProducto, nombreProducto, codigoProducto, cantidad, cantidadCorreccion, precioCosto, anulado, orden, es_manual, origen_peso)
            VALUES (:idLote, :idProd, :nom, :cod, :cant, :cantCorr, :precio, :anulado, :orden, :es_manual, :origen_peso)");

        $ordenIdx = 1;
        foreach ($itemsPayload as $it) {
            $idItem = (int)($it['idItem'] ?? $it['id_item'] ?? 0);
            $idProd = (int)($it['idProducto'] ?? $it['id_producto'] ?? 0);
            $nombre = trim((string)($it['nombreProducto'] ?? $it['nombre'] ?? ''));
            $codigo = trim((string)($it['codigoProducto'] ?? $it['codigo'] ?? ''));
            $cantBalanza = round((float)($it['cantidad'] ?? $it['peso_balanza'] ?? 0), 3);
            $cantStockCorr = isset($it['cantidadCorreccion']) && $it['cantidadCorreccion'] !== null && $it['cantidadCorreccion'] !== ''
                ? round((float)$it['cantidadCorreccion'], 3)
                : (isset($it['cantidad_stock']) ? round((float)$it['cantidad_stock'], 3) : $cantBalanza);
            $precioCosto = round((float)($it['precioCosto'] ?? $it['precio_costo'] ?? 0), 2);
            $anulado = !empty($it['anulado']) ? 1 : 0;
            $esManualItem = isset($it['es_manual']) ? (int)$it['es_manual'] : (isset($itemsExistentes[$idItem]) ? (int)$itemsExistentes[$idItem]['es_manual'] : 1);
            $origenPesoItem = !empty($it['origen_peso']) ? (string)$it['origen_peso'] : (isset($itemsExistentes[$idItem]) ? (string)$itemsExistentes[$idItem]['origen_peso'] : ($esManualItem ? 'manual' : 'balanza'));

            if ($idProd <= 0 && $idItem > 0 && isset($itemsExistentes[$idItem])) {
                $idProd = (int)$itemsExistentes[$idItem]['idProducto'];
            }
            if ($nombre === '' && $idItem > 0 && isset($itemsExistentes[$idItem])) {
                $nombre = (string)$itemsExistentes[$idItem]['nombreProducto'];
            }

            if ($idItem > 0 && isset($itemsExistentes[$idItem])) {
                // Actualizar item existente
                $stmtUpdItem->execute([
                    ':idProd'      => $idProd,
                    ':nom'         => $nombre,
                    ':cod'         => $codigo,
                    ':cant'        => $cantBalanza,
                    ':cantCorr'    => $cantStockCorr,
                    ':precio'      => $precioCosto > 0 ? $precioCosto : null,
                    ':anulado'     => $anulado,
                    ':orden'       => $ordenIdx++,
                    ':es_manual'   => $esManualItem,
                    ':origen_peso' => $origenPesoItem,
                    ':idItem'      => $idItem,
                    ':idLote'      => $idLote,
                ]);
                $itemsProcesadosIds[] = $idItem;

                // Ajustar stock si el lote ya estaba procesado y cambiaron los kg
                if ($estadoLote === 'procesado' && $idProd > 0) {
                    $viejoAnulado = (int)$itemsExistentes[$idItem]['anulado'];
                    $viejoKg = $viejoAnulado === 0
                        ? (isset($itemsExistentes[$idItem]['cantidadCorreccion']) && $itemsExistentes[$idItem]['cantidadCorreccion'] !== null ? (float)$itemsExistentes[$idItem]['cantidadCorreccion'] : (float)$itemsExistentes[$idItem]['cantidad'])
                        : 0.0;
                    $nuevoKg = $anulado === 0 ? $cantStockCorr : 0.0;
                    $difStock = round($nuevoKg - $viejoKg, 3);
                    if ($difStock != 0) {
                        $pdo->prepare("UPDATE productos SET stock = COALESCE(stock,0) + :dif WHERE idProducto = :id")
                            ->execute([':dif' => $difStock, ':id' => $idProd]);
                        if ($idUbicNuevo > 0) {
                            $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
                                VALUES (:idU, :idP, :cant)
                                ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)")
                                ->execute([':idU' => $idUbicNuevo, ':idP' => $idProd, ':cant' => $difStock]);
                        }
                    }
                }
            } else {
                // Nuevo ítem agregado al lote
                if ($cantBalanza > 0 || $cantStockCorr > 0) {
                    $stmtInsItem->execute([
                        ':idLote'      => $idLote,
                        ':idProd'      => $idProd,
                        ':nom'         => $nombre,
                        ':cod'         => $codigo,
                        ':cant'        => $cantBalanza > 0 ? $cantBalanza : $cantStockCorr,
                        ':cantCorr'    => $cantStockCorr,
                        ':precio'      => $precioCosto > 0 ? $precioCosto : null,
                        ':anulado'     => $anulado,
                        ':orden'       => $ordenIdx++,
                        ':es_manual'   => $esManualItem,
                        ':origen_peso' => $origenPesoItem,
                    ]);
                    $newId = (int)$pdo->lastInsertId();
                    $itemsProcesadosIds[] = $newId;

                    if ($estadoLote === 'procesado' && $anulado === 0 && $idProd > 0 && $cantStockCorr > 0) {
                        $pdo->prepare("UPDATE productos SET stock = COALESCE(stock,0) + :dif WHERE idProducto = :id")
                            ->execute([':dif' => $cantStockCorr, ':id' => $idProd]);
                        if ($idUbicNuevo > 0) {
                            $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
                                VALUES (:idU, :idP, :cant)
                                ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)")
                                ->execute([':idU' => $idUbicNuevo, ':idP' => $idProd, ':cant' => $cantStockCorr]);
                        }
                    }
                }
            }

            if ($anulado === 0) {
                $totalCostoNuevo += round($cantStockCorr * $precioCosto, 2);
                $totalKgStockNuevo += $cantStockCorr;
                $totalKgBalanzaNuevo += $cantBalanza;
            }
        }

        // Sincronizar precios de proveedor o cliente si corresponde
        if ($tipoEntNuevo === 'cliente' && $idCliNuevo > 0) {
            try {
                $stmtUpdPreciosCli = $pdo->prepare("
                    UPDATE stock_ingreso_lotes_items i
                    INNER JOIN producto_precio_cliente ppc ON ppc.idProducto = i.idProducto AND ppc.idCliente = :idCli
                    SET i.precioCosto = ppc.precio
                    WHERE i.idLote = :idLote AND i.anulado = 0 AND ppc.precio > 0 AND (i.precioCosto IS NULL OR i.precioCosto <= 0 OR :cliCambio = 1)
                ");
                $stmtUpdPreciosCli->execute([
                    ':idCli' => $idCliNuevo,
                    ':idLote' => $idLote,
                    ':cliCambio' => ($idCliNuevo !== $idCliAnterior || $tipoEntNuevo !== $tipoEntAnterior ? 1 : 0),
                ]);
            } catch (Throwable $tAdminPreciosCli) {}
        } elseif ($tipoEntNuevo === 'proveedor' && $idProvNuevo > 0) {
            try {
                $stmtUpdPrecios = $pdo->prepare("
                    UPDATE stock_ingreso_lotes_items i
                    INNER JOIN producto_precio_proveedor ppp ON ppp.idProducto = i.idProducto AND ppp.idProveedor = :idProv
                    SET i.precioCosto = ppp.precio
                    WHERE i.idLote = :idLote AND i.anulado = 0 AND ppp.precio > 0 AND (i.precioCosto IS NULL OR i.precioCosto <= 0 OR :provCambio = 1)
                ");
                $stmtUpdPrecios->execute([
                    ':idProv' => $idProvNuevo,
                    ':idLote' => $idLote,
                    ':provCambio' => ($idProvNuevo !== $idProvAnterior || $tipoEntNuevo !== $tipoEntAnterior ? 1 : 0),
                ]);
            } catch (Throwable $tAdminPrecios) {}
        }

        // Recalcular totales con los costos reales de los ítems
        try {
            $stCostoDB = $pdo->prepare("SELECT COALESCE(SUM(COALESCE(precioCosto, 0) * COALESCE(cantidadCorreccion, cantidad)), 0) AS totalCosto,
                COALESCE(SUM(COALESCE(cantidadCorreccion, cantidad)), 0) AS totalKgStock,
                COALESCE(SUM(cantidad), 0) AS totalKgBalanza
                FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
            $stCostoDB->execute([':idLote' => $idLote]);
            $rowCostoDB = $stCostoDB->fetch(PDO::FETCH_ASSOC);
            if ($rowCostoDB) {
                $totalCostoNuevo = round((float)$rowCostoDB['totalCosto'], 2);
                $totalKgStockNuevo = (float)$rowCostoDB['totalKgStock'];
                $totalKgBalanzaNuevo = (float)$rowCostoDB['totalKgBalanza'];
            }
        } catch (Throwable $tRecalc) {}

        // 3. Actualizar cabecera del lote
        $sqlUpdLote = "UPDATE stock_ingreso_lotes SET 
            tipo_entidad = :tipoEnt,
            idProveedor = :idP,
            idCliente = :idCli,
            idUbicacion = :idU,
            observacion = :obs";
        $paramsLote = [
            ':tipoEnt' => $tipoEntNuevo,
            ':idP' => ($tipoEntNuevo === 'proveedor' && $idProvNuevo > 0) ? $idProvNuevo : null,
            ':idCli' => ($tipoEntNuevo === 'cliente' && $idCliNuevo > 0) ? $idCliNuevo : null,
            ':idU' => $idUbicNuevo > 0 ? $idUbicNuevo : null,
            ':obs' => $obsNueva,
            ':id'  => $idLote,
        ];
        if ($fechaProcNueva !== null && $fechaProcNueva !== '') {
            $sqlUpdLote .= ", fechaProcesado = :fProc";
            $paramsLote[':fProc'] = $fechaProcNueva;
        }
        $sqlUpdLote .= " WHERE idLote = :id";
        $pdo->prepare($sqlUpdLote)->execute($paramsLote);

        // 4. Si el lote está procesado, sincronizar Cta Cte y saldos
        if ($estadoLote === 'procesado') {
            $totalCostoNuevo = round($totalCostoNuevo, 2);
            $totalCostoSql = number_format($totalCostoNuevo, 2, '.', '');

            if ($tipoEntNuevo === 'cliente' && $idCliNuevo > 0) {
                // Sincronizar en ctacte cliente
                $refDev = 'LOTE-' . $idLote;
                $stMovCli = $pdo->prepare("SELECT idMovimiento, idCliente, haber, concepto FROM ctacte WHERE origen = 'devolucion_sucursal' AND (referencia = :ref OR concepto LIKE :concLike) LIMIT 1");
                $stMovCli->execute([':ref' => $refDev, ':concLike' => '%Lote #' . $idLote . '%']);
                $movCli = $stMovCli->fetch(PDO::FETCH_ASSOC);

                if ($movCli) {
                    $idMovCli = (int)$movCli['idMovimiento'];
                    $idCliAntMov = (int)$movCli['idCliente'];
                    $haberAnt = round((float)$movCli['haber'], 2);
                    $conceptoCliMov = (string)($movCli['concepto'] ?? ($obsNueva !== '' ? $obsNueva : ('Devolución mercadería - Lote #' . $idLote)));

                    if ($idCliNuevo !== $idCliAntMov) {
                        // Revertir crédito en cliente anterior
                        $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :montoAnt, 2) WHERE idCliente = :idOld")
                            ->execute([':montoAnt' => $haberAnt, ':idOld' => $idCliAntMov]);
                        // Aplicar en nuevo cliente
                        $pdo->prepare("UPDATE ctacte SET idCliente = :idNew, haber = :nuevoHaber, concepto = :conc, referencia = :ref WHERE idMovimiento = :idMov")
                            ->execute([':idNew' => $idCliNuevo, ':nuevoHaber' => $totalCostoSql, ':conc' => $conceptoCliMov, ':ref' => $refDev, ':idMov' => $idMovCli]);
                        $pdo->prepare("UPDATE clientes SET ctaCte = 1, saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :nuevoMonto, 2) WHERE idCliente = :idNew")
                            ->execute([':nuevoMonto' => $totalCostoNuevo, ':idNew' => $idCliNuevo]);
                    } else {
                        $difCli = round($totalCostoNuevo - $haberAnt, 2);
                        $pdo->prepare("UPDATE ctacte SET haber = :nuevoHaber, concepto = :conc, referencia = :ref WHERE idMovimiento = :idMov")
                            ->execute([':nuevoHaber' => $totalCostoSql, ':conc' => $conceptoCliMov, ':ref' => $refDev, ':idMov' => $idMovCli]);
                        if ($difCli != 0) {
                            $pdo->prepare("UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :dif, 2) WHERE idCliente = :idCli")
                                ->execute([':dif' => $difCli, ':idCli' => $idCliNuevo]);
                        }
                    }
                } else if ($totalCostoNuevo > 0) {
                    $concCli = $obsNueva !== '' ? $obsNueva : ('Devolución mercadería - Lote #' . $idLote);
                    $pdo->prepare("INSERT INTO ctacte (idCliente, debe, haber, fecha, concepto, origen, referencia)
                        VALUES (:idCli, 0, :haber, NOW(), :concepto, 'devolucion_sucursal', :referencia)")
                        ->execute([
                            ':idCli' => $idCliNuevo,
                            ':haber' => $totalCostoSql,
                            ':concepto' => $concCli,
                            ':referencia' => $refDev,
                        ]);
                    $pdo->prepare("UPDATE clientes SET ctaCte = 1, saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :monto, 2) WHERE idCliente = :idCli")
                        ->execute([':monto' => $totalCostoNuevo, ':idCli' => $idCliNuevo]);
                }
            } else {
                // Proveedor: Buscar si existe movimiento en ctacte_proveedores para este lote
                $stMovCta = $pdo->prepare("SELECT idMovimiento, idProveedor, debe, haber, concepto FROM ctacte_proveedores WHERE id_lote = :idLote LIMIT 1");
                $stMovCta->execute([':idLote' => $idLote]);
                $movCta = $stMovCta->fetch(PDO::FETCH_ASSOC);

                if ($movCta) {
                    $idMov = (int)$movCta['idMovimiento'];
                    $idProvMovAnt = (int)$movCta['idProveedor'];
                    $debeAnt = round((float)$movCta['debe'], 2);
                    $conceptoMov = (string)($movCta['concepto'] ?? ('Lote #' . $idLote));

                    if ($idProvNuevo > 0 && $idProvNuevo !== $idProvMovAnt) {
                        // Cambio de proveedor: revertir en el anterior y aplicar en el nuevo
                        $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :debeAnt, 2) WHERE idProveedor = :idOld")
                            ->execute([':debeAnt' => $debeAnt, ':idOld' => $idProvMovAnt]);

                        $pdo->prepare("UPDATE ctacte_proveedores SET idProveedor = :idNew, debe = :nuevoDebe, concepto = :conc WHERE idMovimiento = :idMov")
                            ->execute([':idNew' => $idProvNuevo, ':nuevoDebe' => $totalCostoSql, ':conc' => $conceptoMov, ':idMov' => $idMov]);

                        $pdo->prepare("UPDATE proveedores SET ctaCte = 1, saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :nuevoDebe, 2) WHERE idProveedor = :idNew")
                            ->execute([':nuevoDebe' => $totalCostoNuevo, ':idNew' => $idProvNuevo]);
                    } else {
                        // Mismo proveedor: ajustar la diferencia
                        $difCosto = round($totalCostoNuevo - $debeAnt, 2);
                        $pdo->prepare("UPDATE ctacte_proveedores SET debe = :nuevoDebe WHERE idMovimiento = :idMov")
                            ->execute([':nuevoDebe' => $totalCostoSql, ':idMov' => $idMov]);

                        if ($idProvNuevo > 0 && $difCosto != 0) {
                            $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :dif, 2) WHERE idProveedor = :idP")
                                ->execute([':dif' => $difCosto, ':idP' => $idProvNuevo]);
                        }
                    }
                } elseif ($idProvNuevo > 0 && $totalCostoNuevo > 0) {
                    // No existía registro en ctacte_proveedores, insertarlo
                    $conc = $obsNueva !== '' ? $obsNueva : ('Lote #' . $idLote);
                    $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_lote, id_usuario)
                        VALUES (:idP, :debe, 0, :conc, :idLote, :idU)")
                        ->execute([
                            ':idP'    => $idProvNuevo,
                            ':debe'   => $totalCostoSql,
                            ':conc'   => $conc,
                            ':idLote' => $idLote,
                            ':idU'    => (int)$idUsuarioAdmin,
                        ]);
                    $pdo->prepare("UPDATE proveedores SET ctaCte = 1, saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :debe, 2) WHERE idProveedor = :idP")
                        ->execute([':debe' => $totalCostoNuevo, ':idP' => $idProvNuevo]);
                }
            }
        }

        $pdo->commit();

        $detalleActualizado = getLoteConItems($idLote, $idProvNuevo, $idCliNuevo);
        return [
            'exito' => true,
            'mensaje' => 'Lote #' . $idLote . ' actualizado exitosamente.',
            'lote' => $detalleActualizado['lote'] ?? null,
            'items' => $detalleActualizado['items'] ?? [],
            'totales' => $detalleActualizado['totales'] ?? [],
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'exito' => false,
            'mensaje' => 'Error al editar el lote: ' . $e->getMessage(),
        ];
    }
}

?>