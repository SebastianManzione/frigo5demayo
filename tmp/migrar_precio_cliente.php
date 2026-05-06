<?php
$pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sql = "CREATE TABLE IF NOT EXISTS producto_precio_cliente (
    idPrecioCliente     INT AUTO_INCREMENT PRIMARY KEY,
    idProducto          INT NOT NULL,
    idCliente           INT NOT NULL,
    precio              DECIMAL(12,2) DEFAULT NULL,
    descuentoPct        DECIMAL(5,2) NOT NULL DEFAULT 0,
    notas               VARCHAR(250) DEFAULT NULL,
    fechaModificacion   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_prod_cli (idProducto, idCliente),
    CONSTRAINT fk_ppc_producto FOREIGN KEY (idProducto) REFERENCES productos(idProducto) ON DELETE CASCADE,
    CONSTRAINT fk_ppc_cliente  FOREIGN KEY (idCliente)  REFERENCES clientes(idCliente)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$pdo->exec($sql);
echo "OK: tabla producto_precio_cliente creada/verificada\n";
