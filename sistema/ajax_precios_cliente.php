<?php
include('includes.php');
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit();
}

$accion = $_POST['accion'] ?? '';

if ($accion === 'guardar') {
    $idProducto = (int)($_POST['idProducto'] ?? 0);
    $idCliente = (int)($_POST['idCliente'] ?? 0);
    $precio = $_POST['precio'] ?? null;
    $descuentoPct = (float)($_POST['descuentoPct'] ?? 0);
    $notas = trim($_POST['notas'] ?? '');

    if ($idProducto <= 0 || $idCliente <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
        exit();
    }

    setPrecioCliente($idProducto, $idCliente, $precio, $descuentoPct, $notas);
    echo json_encode(['ok' => true]);
    exit();
}

if ($accion === 'borrar') {
    $idPrecioCliente = (int)($_POST['idPrecioCliente'] ?? 0);
    if ($idPrecioCliente <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit();
    }

    eliminarPrecioCliente($idPrecioCliente);
    echo json_encode(['ok' => true]);
    exit();
}

echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
