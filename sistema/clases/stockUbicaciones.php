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
        fuente_sistema ENUM('minorista','mayorista','manual','otro') NOT NULL DEFAULT 'manual',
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
        fechaAlta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idItem),
        KEY idx_ingreso_lotes_items_lote (idLote),
        KEY idx_ingreso_lotes_items_producto (idProducto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    foreach ($sql as $sentencia) {
        $pdo->exec($sentencia);
    }

    // Migraciones: agregar columnas si no existen (seguro ejecutar siempre)
    $migraciones = [
        "ALTER TABLE stock_ingresos_mercaderia ADD COLUMN IF NOT EXISTS idProveedor INT NULL DEFAULT NULL AFTER idUsuario",
        "ALTER TABLE stock_ingresos_mercaderia ADD COLUMN IF NOT EXISTS precioCosto DECIMAL(12,2) NULL DEFAULT NULL AFTER idProveedor",
        "ALTER TABLE stock_ingresos_mercaderia ADD COLUMN IF NOT EXISTS fuente_sistema ENUM('minorista','mayorista','manual','otro') NULL DEFAULT NULL AFTER precioCosto",
        "ALTER TABLE stock_ingreso_lotes ADD COLUMN IF NOT EXISTS idCliente INT NULL DEFAULT NULL AFTER idUbicacion",
        "ALTER TABLE stock_ingreso_lotes ADD COLUMN IF NOT EXISTS nombreCliente VARCHAR(255) NULL DEFAULT NULL AFTER idCliente",
        "ALTER TABLE stock_ingreso_lotes_items ADD COLUMN IF NOT EXISTS cantidadCorreccion DECIMAL(12,3) NULL DEFAULT NULL AFTER cantidad",
        "ALTER TABLE productos ADD COLUMN IF NOT EXISTS precioCosto DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER precioUsdMayorista",
        "ALTER TABLE venta_detalle ADD COLUMN IF NOT EXISTS costoUnitario DECIMAL(12,2) NULL DEFAULT NULL AFTER precio",
        "ALTER TABLE venta_detalle ADD COLUMN IF NOT EXISTS costoTotal DECIMAL(14,2) NULL DEFAULT NULL AFTER costoUnitario",
    ];
    foreach ($migraciones as $m) {
        try { $pdo->exec($m); } catch (Exception $e) { /* ignorar si ya existe */ }
    }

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

function registrarIngresoStockMercaderia($idProducto, $cantidad, $idUbicacion, $idUsuario, $detalle = '', $idProveedor = 0, $precioCosto = 0.0, $fuenteSistema = null){
    asegurarEstructuraStockUbicaciones();
    require __DIR__ . "/conexion.php";

    $idProducto = (int)$idProducto;
    $idUbicacion = (int)$idUbicacion;
    $idUsuario = (int)$idUsuario;
    $cantidad = (float)$cantidad;
    $idProveedor = (int)$idProveedor;
    $precioCosto = (float)$precioCosto;
    $detalle = trim((string)$detalle);
    $fuentesValidas = ['minorista', 'mayorista', 'manual', 'otro'];
    $fuenteSistema = in_array((string)$fuenteSistema, $fuentesValidas, true) ? (string)$fuenteSistema : null;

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
        } else {
            $updateStock = $pdo->prepare("UPDATE productos SET stock = stock + :cantidad WHERE idProducto = :idProducto");
            $updateStock->execute([
                'cantidad' => $cantidad,
                'idProducto' => $idProducto,
            ]);
        }

        $upsertUbicacion = $pdo->prepare("INSERT INTO stock_ubicaciones_productos (idUbicacion, idProducto, cantidad)
            VALUES (:idUbicacion, :idProducto, :cantidad)
            ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)");
        $upsertUbicacion->execute([
            'idUbicacion' => $idUbicacion,
            'idProducto' => $idProducto,
            'cantidad' => $cantidad,
        ]);

        $insertIngreso = $pdo->prepare("INSERT INTO stock_ingresos_mercaderia (idProducto, idUbicacion, idProductoStock, tipoStock, cantidad, detalle, idUsuario, idProveedor, precioCosto, fuente_sistema)
            VALUES (:idProducto, :idUbicacion, :idProductoStock, :tipoStock, :cantidad, :detalle, :idUsuario, :idProveedor, :precioCosto, :fuenteSistema)");
        $insertIngreso->execute([
            'idProducto' => $idProducto,
            'idUbicacion' => $idUbicacion,
            'idProductoStock' => $idProductoStock,
            'tipoStock' => $tipoStock,
            'cantidad' => $cantidad,
            'detalle' => $detalleMovimiento,
            'idUsuario' => $idUsuario,
            'idProveedor' => $idProveedor > 0 ? $idProveedor : null,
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

function abrirOObtenerLoteIngreso($pcId, $fuenteSistema = 'manual', $idUsuario = 1) {
    require __DIR__ . "/conexion.php";
    $fuenteSistema = in_array($fuenteSistema, ['minorista','mayorista','manual','otro']) ? $fuenteSistema : 'manual';

    // Buscar lote abierto para esta PC
    $stmt = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE pc_id = :pc_id AND estado = 'abierto' ORDER BY idLote DESC LIMIT 1");
    $stmt->execute([':pc_id' => $pcId]);
    $lote = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lote) {
        return ['exito' => true, 'lote' => $lote, 'nuevo' => false];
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

function agregarItemALote($idLote, $idProducto, $nombreProducto, $codigoProducto, $cantidad, $precioCosto = null) {
    require __DIR__ . "/conexion.php";

    $stmtLote = $pdo->prepare("SELECT estado FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmtLote->execute([':id' => (int)$idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote || $lote['estado'] !== 'abierto') {
        return ['exito' => false, 'mensaje' => 'El lote no está abierto'];
    }

    $stmtOrden = $pdo->prepare("SELECT COALESCE(MAX(orden),0)+1 AS sig FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
    $stmtOrden->execute([':idLote' => (int)$idLote]);
    $orden = (int)($stmtOrden->fetchColumn() ?: 1);

    $stmtIns = $pdo->prepare("INSERT INTO stock_ingreso_lotes_items (idLote, idProducto, nombreProducto, codigoProducto, cantidad, precioCosto, orden) VALUES (:idLote, :idProducto, :nombre, :codigo, :cantidad, :precio, :orden)");
    $stmtIns->execute([
        ':idLote'    => (int)$idLote,
        ':idProducto'=> (int)$idProducto,
        ':nombre'    => $nombreProducto,
        ':codigo'    => $codigoProducto,
        ':cantidad'  => $cantidad,
        ':precio'    => $precioCosto,
        ':orden'     => $orden,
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

    // En lote cerrado (procesar desde cajero) no dejar vacío. En abierto (editar) sí se pueden quitar todos.
    if ($estado === 'cerrado') {
        $stmtActivos = $pdo->prepare("SELECT COUNT(*) FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
        $stmtActivos->execute([':idLote' => $idLote]);
        $activos = (int)$stmtActivos->fetchColumn();
        if ($activos <= 1) {
            return ['exito' => false, 'mensaje' => 'No se puede dejar el lote sin ítems'];
        }
    }

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET anulado = 1 WHERE idItem = :idItem AND idLote = :idLote AND anulado = 0");
    $stmt->execute([':idItem' => $idItem, ':idLote' => $idLote]);
    return [
        'exito' => $stmt->rowCount() > 0,
        'mensaje' => $stmt->rowCount() > 0 ? 'Ítem eliminado' : 'No se pudo eliminar el ítem',
    ];
}

function cerrarLoteIngreso($idLote) {
    require __DIR__ . "/conexion.php";

    $stmtItems = $pdo->prepare("SELECT COUNT(*) FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0");
    $stmtItems->execute([':idLote' => (int)$idLote]);
    $cant = (int)$stmtItems->fetchColumn();
    if ($cant === 0) {
        return ['exito' => false, 'mensaje' => 'El lote no tiene ítems activos'];
    }

    $stmt = $pdo->prepare("UPDATE stock_ingreso_lotes SET estado = 'cerrado', fechaCierre = NOW() WHERE idLote = :id AND estado = 'abierto'");
    $stmt->execute([':id' => (int)$idLote]);
    return ['exito' => $stmt->rowCount() > 0, 'mensaje' => $stmt->rowCount() > 0 ? 'Lote cerrado' : 'No se pudo cerrar'];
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
        COUNT(CASE WHEN i.anulado=0 THEN 1 END) AS cantItems,
        COALESCE(SUM(CASE WHEN i.anulado=0 THEN i.cantidad END),0) AS cantidadTotal
        FROM stock_ingreso_lotes l
        LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote
        WHERE l.estado = 'cerrado'
        GROUP BY l.idLote
        ORDER BY l.fechaCierre ASC";
    return consultarNodata($consulta);
}

/**
 * Historial de lotes ya procesados (incluye totales balanza vs stock corregido).
 */
function getLotesHistorialIngreso($limit = 50) {
    $limit = max(1, min(200, (int)$limit));
    $consulta = "SELECT l.*,
        COUNT(CASE WHEN i.anulado = 0 THEN 1 END) AS cantItems,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN i.cantidad END), 0) AS cantidadBalanza,
        COALESCE(SUM(CASE WHEN i.anulado = 0 THEN COALESCE(i.cantidadCorreccion, i.cantidad) END), 0) AS cantidadStock,
        SUM(CASE
            WHEN i.anulado = 0
             AND i.cantidadCorreccion IS NOT NULL
             AND ABS(i.cantidadCorreccion - i.cantidad) >= 0.001
            THEN 1 ELSE 0
        END) AS itemsConCorreccion,
        MAX(COALESCE(p.nombre, '')) AS nombreProveedor,
        MAX(COALESCE(u.nombre, '')) AS nombreUbicacion
        FROM stock_ingreso_lotes l
        LEFT JOIN stock_ingreso_lotes_items i ON i.idLote = l.idLote
        LEFT JOIN proveedores p ON p.idProveedor = l.idProveedor
        LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
        WHERE l.estado = 'procesado'
        GROUP BY l.idLote
        ORDER BY COALESCE(l.fechaProcesado, l.fechaCierre, l.fechaAlta) DESC
        LIMIT {$limit}";
    return consultarNodata($consulta);
}

function enriquecerItemsLoteIngreso($items, $idProveedor = 0) {
    require __DIR__ . "/conexion.php";

    $items = is_array($items) ? $items : [];
    if (empty($items)) {
        return ['items' => [], 'totales' => ['cantidadTotal' => 0.0, 'totalCosto' => 0.0, 'cantidadItems' => 0]];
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
    if (!empty($idsProducto)) {
        $placeholders = implode(',', array_fill(0, count($idsProducto), '?'));

        $stmtProd = $pdo->prepare("SELECT idProducto, COALESCE(precioMayorista, 0) AS precioMayorista, COALESCE(precioCosto, 0) AS precioCostoBase FROM productos WHERE idProducto IN ($placeholders)");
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
    }

    $cantidadTotal = 0.0;
    $totalCosto = 0.0;
    $itemsEnriquecidos = [];

    foreach ($items as $item) {
        $idProducto = (int)($item['idProducto'] ?? 0);
        $cantidad = (float)($item['cantidad'] ?? 0);
        $cantidadCorreccionRaw = $item['cantidadCorreccion'] ?? null;
        $tieneCorreccion = $cantidadCorreccionRaw !== null && $cantidadCorreccionRaw !== '';
        $cantidadCorreccion = $tieneCorreccion ? (float)$cantidadCorreccionRaw : null;
        $cantidadStock = ($cantidadCorreccion !== null && $cantidadCorreccion > 0) ? $cantidadCorreccion : $cantidad;
        $productoInfo = $productosMap[$idProducto] ?? [];
        $precioMayorista = (float)($productoInfo['precioMayorista'] ?? 0);
        $precioCostoBase = (float)($productoInfo['precioCostoBase'] ?? 0);
        $precioCostoProveedor = (float)(($proveedorMap[$idProducto] ?? [])['precioProveedor'] ?? 0);
        $precioCostoItem = isset($item['precioCosto']) ? (float)$item['precioCosto'] : 0.0;

        // Prioridad: precio del proveedor seleccionado > costo del ítem > costo base del producto.
        // El ítem suele traer precioCosto del producto (Balmanz lo graba sin id_proveedor);
        // si el cajero elige proveedor, debe prevalecer producto_precio_proveedor.
        $precioCostoResuelto = 0.0;
        $origenCosto = 'sin_costo';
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

        $subtotalCosto = round($cantidadStock * $precioCostoResuelto, 2);
        $cantidadTotal += $cantidadStock;
        $totalCosto += $subtotalCosto;

        $item['cantidadCorreccion'] = $cantidadCorreccion;
        $item['cantidadStock'] = round($cantidadStock, 3);
        $item['precioMayorista'] = $precioMayorista;
        $item['precioCostoBase'] = $precioCostoBase;
        $item['precioCostoProveedor'] = $precioCostoProveedor;
        $item['precioCostoResuelto'] = $precioCostoResuelto;
        $item['subtotalCosto'] = $subtotalCosto;
        $item['origenCosto'] = $origenCosto;
        $itemsEnriquecidos[] = $item;
    }

    return [
        'items' => $itemsEnriquecidos,
        'totales' => [
            'cantidadTotal' => round($cantidadTotal, 3),
            'totalCosto' => round($totalCosto, 2),
            'cantidadItems' => count($itemsEnriquecidos),
        ],
    ];
}

function getLoteConItems($idLote, $idProveedor = 0) {
    require __DIR__ . "/conexion.php";
    $stmtLote = $pdo->prepare("SELECT * FROM stock_ingreso_lotes WHERE idLote = :id");
    $stmtLote->execute([':id' => (int)$idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) return null;

    $stmtItems = $pdo->prepare("SELECT * FROM stock_ingreso_lotes_items WHERE idLote = :idLote AND anulado = 0 ORDER BY orden ASC, idItem ASC");
    $stmtItems->execute([':idLote' => (int)$idLote]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    $detalle = enriquecerItemsLoteIngreso($items, (int)$idProveedor);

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
function guardarCorreccionesLoteIngreso($idLote, $correcciones = []) {
    require __DIR__ . "/conexion.php";

    $idLote = (int)$idLote;
    if ($idLote <= 0) {
        return ['exito' => false, 'mensaje' => 'idLote inválido'];
    }

    $stmtLote = $pdo->prepare("SELECT idLote, estado FROM stock_ingreso_lotes WHERE idLote = :id LIMIT 1");
    $stmtLote->execute([':id' => $idLote]);
    $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado'];
    }

    $estado = strtolower(trim((string)($lote['estado'] ?? '')));
    if ($estado === 'procesado') {
        return ['exito' => false, 'mensaje' => 'No se pueden corregir ítems de un lote ya procesado'];
    }
    if (!in_array($estado, ['cerrado', 'abierto'], true)) {
        return ['exito' => false, 'mensaje' => 'Estado de lote no editable'];
    }

    $mapaCorrecciones = normalizarCorreccionesLoteIngreso($correcciones);
    if (empty($mapaCorrecciones)) {
        return ['exito' => false, 'mensaje' => 'No hay correcciones para guardar'];
    }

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
    $actualizados = 0;
    foreach ($mapaCorrecciones as $idItem => $cantidadCorr) {
        $stmtCorr->execute([
            ':corr' => round((float)$cantidadCorr, 3),
            ':idItem' => (int)$idItem,
            ':idLote' => $idLote,
        ]);
        if ($stmtCorr->rowCount() > 0) {
            $actualizados++;
        } else {
            // rowCount 0 si el valor es idéntico: igual cuenta como ok
            $actualizados++;
        }
    }

    $detalle = getLoteConItems($idLote, 0);
    return [
        'exito' => true,
        'mensaje' => 'Correcciones guardadas',
        'actualizados' => $actualizados,
        'items' => $detalle['items'] ?? [],
        'totales' => $detalle['totales'] ?? ['cantidadTotal' => 0, 'totalCosto' => 0, 'cantidadItems' => 0],
    ];
}

function procesarLoteIngreso($idLote, $idProveedor, $idUbicacion, $idUsuario = 1, $observacion = '', $correcciones = []) {
    require __DIR__ . "/conexion.php";

    $detalleLote = getLoteConItems((int)$idLote, (int)$idProveedor);
    $lote = $detalleLote['lote'] ?? null;
    if (!$lote) {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado o no está en estado cerrado'];
    }

    if ((string)($lote['estado'] ?? '') !== 'cerrado') {
        return ['exito' => false, 'mensaje' => 'Lote no encontrado o no está en estado cerrado'];
    }

    $items = is_array($detalleLote['items'] ?? null) ? $detalleLote['items'] : [];

    if (empty($items)) {
        return ['exito' => false, 'mensaje' => 'El lote no tiene ítems activos'];
    }

    $mapaCorrecciones = normalizarCorreccionesLoteIngreso($correcciones);
    $stmtCorr = $pdo->prepare("UPDATE stock_ingreso_lotes_items SET cantidadCorreccion = :corr WHERE idItem = :idItem AND idLote = :idLote AND anulado = 0");

    $procesados = 0;
    $errores = [];
    $fuenteSistema = $lote['fuente_sistema'];
    $totalCostoProcesado = 0.0;
    $itemsProcesados = [];

    foreach ($items as $item) {
        try {
            $idItem = (int)($item['idItem'] ?? 0);
            $cantidadOriginal = (float)($item['cantidad'] ?? 0);
            $cantidadStock = $cantidadOriginal;
            if ($idItem > 0 && array_key_exists($idItem, $mapaCorrecciones)) {
                $cantidadStock = (float)$mapaCorrecciones[$idItem];
            } elseif (isset($item['cantidadCorreccion']) && $item['cantidadCorreccion'] !== null && $item['cantidadCorreccion'] !== '') {
                $cantidadStock = (float)$item['cantidadCorreccion'];
            }

            if ($cantidadStock <= 0) {
                $errores[] = 'Item #' . $idItem . ': la cantidad de corrección debe ser mayor a 0';
                continue;
            }

            $cantidadStock = round($cantidadStock, 3);
            if ($idItem > 0) {
                $stmtCorr->execute([
                    ':corr' => $cantidadStock,
                    ':idItem' => $idItem,
                    ':idLote' => (int)$idLote,
                ]);
            }

            $detalle = $observacion ? $observacion : ('Lote #' . $idLote);
            if (abs($cantidadStock - $cantidadOriginal) >= 0.001) {
                $detalle .= ' (orig: ' . number_format($cantidadOriginal, 3, '.', '') . ' → stock: ' . number_format($cantidadStock, 3, '.', '') . ')';
            }
            $costoItem = (float)($item['precioCostoResuelto'] ?? 0);
            $res = registrarIngresoStockMercaderia(
                (int)$item['idProducto'],
                $cantidadStock,
                (int)$idUbicacion,
                (int)$idUsuario,
                $detalle,
                (int)$idProveedor,
                $costoItem > 0 ? $costoItem : null,
                $fuenteSistema
            );
            if (!empty($res['exito'])) {
                $procesados++;
                $totalCostoProcesado += round($cantidadStock * $costoItem, 2);
                $itemsProcesados[] = [
                    'idItem' => $idItem,
                    'idProducto' => (int)$item['idProducto'],
                    'cantidad' => $cantidadOriginal,
                    'cantidadCorreccion' => $cantidadStock,
                    'cantidadStock' => $cantidadStock,
                ];
            } else {
                $errores[] = 'Item #' . $idItem . ': ' . ($res['mensaje'] ?? 'error');
            }
        } catch (Exception $e) {
            $errores[] = 'Item #' . ($item['idItem'] ?? '?') . ': ' . $e->getMessage();
        }
    }

    // Marcar lote como procesado aunque haya habido errores parciales
    $stmtUpd = $pdo->prepare("UPDATE stock_ingreso_lotes SET estado = 'procesado', idProveedor = :idP, idUbicacion = :idU, observacion = :obs, fechaProcesado = NOW() WHERE idLote = :id");
    $stmtUpd->execute([
        ':idP' => (int)$idProveedor,
        ':idU' => (int)$idUbicacion,
        ':obs' => $observacion,
        ':id'  => (int)$idLote,
    ]);

    return [
        'exito'     => empty($errores),
        'procesados'=> $procesados,
        'totalCosto' => round($totalCostoProcesado, 2),
        'errores'   => $errores,
        'items'     => $itemsProcesados,
        'mensaje'   => empty($errores) ? "Lote procesado: {$procesados} ítems" : "Procesados: {$procesados}, errores: " . count($errores),
    ];
}

?>