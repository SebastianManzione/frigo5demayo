<?php
// Script temporal de emergencia - liberar reservas trabadas
// Eliminar después de usar
session_start();
if (empty($_SESSION['login']['idUsuario'])) {
    die('No autorizado');
}
require_once __DIR__ . '/sistema/clases/conexion.php';
$pdo = Conexion::conectar();

$r1 = $pdo->exec("UPDATE balmanz_ventas SET reservado_por_cajero_id=NULL, reservado_por_cajero_nombre=NULL, reservado_at=NULL WHERE estado_cobro IN ('pendiente','parcial') AND reservado_at IS NOT NULL");
$r2 = $pdo->exec("UPDATE pedidos_preparacion SET reservado_por_cajero_id=NULL, reservado_por_cajero_nombre=NULL, reservado_at=NULL WHERE estado != 'vendido' AND reservado_at IS NOT NULL");

echo "<pre>Ventas liberadas: $r1\nPedidos liberados: $r2\n\nListo. Podés cerrar esta pestaña y recargaar el cajero.</pre>";
