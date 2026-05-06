<?php
include __DIR__ . '/../clases/conexion.php';

try {
    $pdo->beginTransaction();

    $idPadre = null;

    $stPadreArchivo = $pdo->prepare("SELECT idItemSidebar FROM items_sidebar WHERE nombre_archivo = :arch LIMIT 1");
    $stPadreArchivo->execute([':arch' => 'stock']);
    $rowPadreArchivo = $stPadreArchivo->fetch(PDO::FETCH_ASSOC);
    if (!empty($rowPadreArchivo)) {
        $idPadre = (int)$rowPadreArchivo['idItemSidebar'];
    }

    if (!$idPadre) {
        $stPadreNombre = $pdo->prepare("SELECT idItemSidebar FROM items_sidebar WHERE LOWER(nombre) LIKE :nombre LIMIT 1");
        $stPadreNombre->execute([':nombre' => '%stock%']);
        $rowPadreNombre = $stPadreNombre->fetch(PDO::FETCH_ASSOC);
        if (!empty($rowPadreNombre)) {
            $idPadre = (int)$rowPadreNombre['idItemSidebar'];
        }
    }

    if ($idPadre) {
        $updPadre = $pdo->prepare("UPDATE items_sidebar SET nombre=:n, nombre_archivo=:a, icono=:i, orden=:o, activo=:ac WHERE idItemSidebar=:id");
        $updPadre->execute([
            ':n' => 'Stock',
            ':a' => '',
            ':i' => '<i class="nav-icon fas fa-warehouse"></i>',
            ':o' => 45,
            ':ac' => 1,
            ':id' => $idPadre,
        ]);
    } else {
        $insPadre = $pdo->prepare("INSERT INTO items_sidebar (nombre, nombre_archivo, icono, orden, activo) VALUES (:n,:a,:i,:o,:ac)");
        $insPadre->execute([
            ':n' => 'Stock',
            ':a' => '',
            ':i' => '<i class="nav-icon fas fa-warehouse"></i>',
            ':o' => 45,
            ':ac' => 1,
        ]);
        $idPadre = (int)$pdo->lastInsertId();
    }

    $subItemsObjetivo = [
        [
            'archivo' => 'stock',
            'nombre' => 'Panel de Stock',
            'icono' => '<i class="fas fa-th-large"></i>',
            'orden' => 1,
        ],
        [
            'archivo' => 'pasaje_stock_sucursales',
            'nombre' => 'Pasaje entre sucursales',
            'icono' => '<i class="fas fa-exchange-alt"></i>',
            'orden' => 2,
        ],
        [
            'archivo' => 'stock_general',
            'nombre' => 'Stock general',
            'icono' => '<i class="fas fa-boxes"></i>',
            'orden' => 3,
        ],
        [
            'archivo' => 'producto_stock',
            'nombre' => 'Producto por pieza',
            'icono' => '<i class="fas fa-cubes"></i>',
            'orden' => 4,
        ],
        [
            'archivo' => 'vehiculo_stock',
            'nombre' => 'Stock por vehículo',
            'icono' => '<i class="fas fa-truck"></i>',
            'orden' => 5,
        ],
    ];

    $stSubGlobal = $pdo->prepare("SELECT idItemSidebarSub FROM items_sidebar_sub WHERE nombre_archivo = :arch ORDER BY (idItemSidebar = :idPadre) DESC, activo DESC, orden ASC, idItemSidebarSub ASC");
    $updSub = $pdo->prepare("UPDATE items_sidebar_sub SET idItemSidebar=:idPadre, nombre=:n, icono=:i, orden=:o, activo=:ac WHERE idItemSidebarSub=:idSub");
    $insSub = $pdo->prepare("INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo) VALUES (:idPadre,:arch,:n,:i,:o,:ac)");
    $desactivarDuplicados = $pdo->prepare("UPDATE items_sidebar_sub SET activo=0 WHERE nombre_archivo=:arch AND idItemSidebarSub<>:idSub");

    foreach ($subItemsObjetivo as $sub) {
        $idSub = null;

        $stSubGlobal->execute([
            ':arch' => $sub['archivo'],
            ':idPadre' => $idPadre,
        ]);
        $rowsSubGlobal = $stSubGlobal->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rowsSubGlobal)) {
            $idSub = (int)$rowsSubGlobal[0]['idItemSidebarSub'];
        }

        if ($idSub) {
            $updSub->execute([
                ':idPadre' => $idPadre,
                ':n' => $sub['nombre'],
                ':i' => $sub['icono'],
                ':o' => (int)$sub['orden'],
                ':ac' => 1,
                ':idSub' => $idSub,
            ]);
            $desactivarDuplicados->execute([
                ':arch' => $sub['archivo'],
                ':idSub' => $idSub,
            ]);
        } else {
            $insSub->execute([
                ':idPadre' => $idPadre,
                ':arch' => $sub['archivo'],
                ':n' => $sub['nombre'],
                ':i' => $sub['icono'],
                ':o' => (int)$sub['orden'],
                ':ac' => 1,
            ]);
            $idSubInsertado = (int)$pdo->lastInsertId();
            $desactivarDuplicados->execute([
                ':arch' => $sub['archivo'],
                ':idSub' => $idSubInsertado,
            ]);
        }
    }

    // Apagar cualquier entrada heredada del módulo dado de baja.
    $pdo->prepare("UPDATE items_sidebar_sub SET activo=0 WHERE nombre_archivo='ingreso_stock_mercaderia'")->execute();

    $pdo->commit();
    echo 'OK: menú Stock actualizado en sidebar (idPadre=' . $idPadre . ').';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}
