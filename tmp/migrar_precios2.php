<?php
$pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// idItemSidebar=24 = Ventas
$ventasParent = 24;

$maxOrden = (int)$pdo->query(
    "SELECT COALESCE(MAX(orden), 0) FROM items_sidebar_sub WHERE idItemSidebar = $ventasParent"
)->fetchColumn();

$existe = (int)$pdo->query(
    "SELECT COUNT(*) FROM items_sidebar_sub WHERE nombre_archivo = 'listas_precios'"
)->fetchColumn();

if (!$existe) {
    $stmt = $pdo->prepare(
        "INSERT INTO items_sidebar_sub (idItemSidebar, nombre_archivo, nombre, icono, orden, activo)
         VALUES (:parent, :arch, :nombre, :icono, :orden, 1)"
    );
    $stmt->execute([
        ':parent' => $ventasParent,
        ':arch'   => 'listas_precios',
        ':nombre' => 'Listas de Precios',
        ':icono'  => '<i class="nav-icon fas fa-tags"></i>',
        ':orden'  => $maxOrden + 1,
    ]);
    echo "OK: sidebar 'Listas de Precios' insertado (parent=Ventas, orden=" . ($maxOrden + 1) . ", idSub=" . $pdo->lastInsertId() . ")\n";
} else {
    echo "OK: 'Listas de Precios' ya existía en sidebar\n";
}

echo "\nTablas existentes relacionadas:\n";
foreach (['listas_precios','lista_precios_detalle','producto_precio_proveedor'] as $t) {
    $n = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    echo "  $t: $n registros\n";
}
echo "\nColumna idListaPrecio en clientes:\n";
$cols = $pdo->query("DESCRIBE clientes")->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) {
    if ($c['Field'] === 'idListaPrecio') { echo "  EXISTE: ".$c['Field']." ".$c['Type']."\n"; }
}
