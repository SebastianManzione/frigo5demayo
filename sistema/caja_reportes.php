<?php
$clavesHistoricas = ['desde', 'hasta', 'fecha_diario', 'estado', 'codigo_metodo', 'id_turno', 'tipo_turno'];
$esHistorica = false;
foreach ($clavesHistoricas as $clave) {
  if (isset($_GET[$clave]) && (string)$_GET[$clave] !== '') {
    $esHistorica = true;
    break;
  }
}

$destino = $esHistorica ? 'caja_historica' : 'caja_actual';
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . $destino . ($query !== '' ? ('?' . $query) : ''));
exit;
