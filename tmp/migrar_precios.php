<?php
/**
 * Ejecuta la migración de precios especiales:
 *   - crea listas_precios
 *   - crea lista_precios_detalle
 *   - crea producto_precio_proveedor
 *   - ALTER TABLE clientes ADD COLUMN idListaPrecio
 *   - inserta sidebar items
 */
$pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sqls = [

'listas_precios' => "CREATE TABLE IF NOT EXISTS listas_precios (
    idLista         INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(150) NOT NULL,
    descripcion     TEXT DEFAULT NULL,
    porcentajeBase  DECIMAL(6,2) NOT NULL DEFAULT 0,
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    fechaAlta       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'lista_default' => "INSERT IGNORE INTO listas_precios (idLista, nombre, descripcion, porcentajeBase, activo)
VALUES (1, 'Mayorista General', 'Lista mayorista estándar (usa precioMayorista del producto)', 0, 1)",

'lista_precios_detalle' => "CREATE TABLE IF NOT EXISTS lista_precios_detalle (
    idDetalle           INT AUTO_INCREMENT PRIMARY KEY,
    idLista             INT NOT NULL,
    idProducto          INT NOT NULL,
    precio              DECIMAL(12,2) DEFAULT NULL,
    descuentoPct        DECIMAL(5,2) NOT NULL DEFAULT 0,
    fechaModificacion   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_lista_producto (idLista, idProducto),
    CONSTRAINT fk_lpd_lista    FOREIGN KEY (idLista)    REFERENCES listas_precios(idLista) ON DELETE CASCADE,
    CONSTRAINT fk_lpd_producto FOREIGN KEY (idProducto) REFERENCES productos(idProducto)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'producto_precio_proveedor' => "CREATE TABLE IF NOT EXISTS producto_precio_proveedor (
    idPrecioProveedor   INT AUTO_INCREMENT PRIMARY KEY,
    idProducto          INT NOT NULL,
    idProveedor         INT NOT NULL,
    precio              DECIMAL(12,2) NOT NULL DEFAULT 0,
    precioUsd           DECIMAL(12,2) DEFAULT NULL,
    notas               TEXT DEFAULT NULL,
    fechaModificacion   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_prod_prov     (idProducto, idProveedor),
    CONSTRAINT fk_ppp_producto  FOREIGN KEY (idProducto)  REFERENCES productos(idProducto)   ON DELETE CASCADE,
    CONSTRAINT fk_ppp_proveedor FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'alter_clientes' => "ALTER TABLE clientes ADD COLUMN IF NOT EXISTS idListaPrecio INT DEFAULT NULL AFTER idMetodoPago",
];

foreach ($sqls as $key => $sql) {
    try {
        $pdo->exec($sql);
        echo "OK: $key\n";
    } catch (Exception $e) {
        echo "ERROR [$key]: " . $e->getMessage() . "\n";
    }
}

// Insertar sidebar: "Listas de Precios" bajo Ventas
$ventasParent = $pdo->query(
    "SELECT idItemSidebar FROM items_sidebar WHERE LOWER(nombre) LIKE '%venta%' LIMIT 1"
)->fetchColumn();

if ($ventasParent) {
    $maxOrden = (int)$pdo->query(
        "SELECT COALESCE(MAX(orden), 0) FROM items_sidebar_sub WHERE idItemSidebar = $ventasParent"
    )->fetchColumn();

    $existe = $pdo->query(
        "SELECT COUNT(*) FROM items_sidebar_sub WHERE filename = 'listas_precios'"
    )->fetchColumn();

    if (!$existe) {
        $stmt = $pdo->prepare(
            "INSERT INTO items_sidebar_sub (filename, nombre, icono, idItemSidebar, orden)
             VALUES (:fn, :nombre, :icono, :parent, :orden)"
        );
        $stmt->execute([
            ':fn'     => 'listas_precios',
            ':nombre' => 'Listas de Precios',
            ':icono'  => '<i class="nav-icon fas fa-tags"></i>',
            ':parent' => $ventasParent,
            ':orden'  => $maxOrden + 1,
        ]);
        echo "OK: sidebar 'Listas de Precios' insertado (idItemSidebar=$ventasParent, orden=" . ($maxOrden + 1) . ", idSub=" . $pdo->lastInsertId() . ")\n";
    } else {
        echo "OK: sidebar 'Listas de Precios' ya existía (sin cambios)\n";
    }
} else {
    echo "WARN: No se encontró elemento padre 'Ventas' en items_sidebar\n";
}

echo "\n=== Migración completada ===\n";
