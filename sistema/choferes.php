<?php
$target = 'usuarios';
if (isset($_GET['idVehiculo']) && (int)$_GET['idVehiculo'] > 0) {
    $target .= '?idVehiculo=' . (int)$_GET['idVehiculo'];
}
header('Location: ' . $target);
exit;