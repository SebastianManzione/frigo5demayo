<?php
/**
 * Asegura el ítem de menú Facturas ARCA.
 * Ejecutar una vez: sistema/migrations/2026_08_22_add_facturas_arca_menu.php
 */
include __DIR__ . '/../clases/conexion.php';

try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM items_sidebar_sub WHERE nombre_archivo = 'facturas_arca'");
    $st->execute();
    if ((int)$st->fetchColumn() > 0) {
        echo "OK: facturas_arca ya está en el menú\n";
        exit(0);
    }

    $idPadre = 0;
    $candidatos = $pdo->query("
        SELECT idItemSidebar FROM items_sidebar
        WHERE activo = 1 AND (
            nombre_archivo IN ('comprobantes', 'ventas', 'facturas_arca')
            OR LOWER(nombre) LIKE '%comprobante%'
            OR LOWER(nombre) LIKE '%venta%'
        )
        ORDER BY (nombre_archivo = 'comprobantes') DESC, orden ASC, idItemSidebar ASC
        LIMIT 1
    ");
    if ($candidatos) {
        $idPadre = (int)$candidatos->fetchColumn();
    }
    if ($idPadre <= 0) {
        $idPadre = (int)$pdo->query("SELECT COALESCE(MIN(idItemSidebar), 1) FROM items_sidebar WHERE activo = 1")->fetchColumn();
    }

    $maxOrden = (int)$pdo->query("SELECT COALESCE(MAX(orden), 0) FROM items_sidebar_sub WHERE idItemSidebar = " . (int)$idPadre)->fetchColumn();
    $ins = $pdo->prepare("
        INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
        VALUES (?, 'facturas_arca', 'Facturas ARCA', '<i class=\"fas fa-file-invoice-dollar\"></i>', ?, 1)
    ");
    $ins->execute([$idPadre, $maxOrden + 1]);
    echo "OK: facturas_arca insertado bajo idItemSidebar={$idPadre}\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
