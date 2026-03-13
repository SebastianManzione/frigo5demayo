<?php include('includes.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  alertar('ID inválido','error');
  redireccionarLento('promedio_historial');
  exit;
}

// Traer detalles del snapshot
$detalles = consultar(['id' => $id], "SELECT d.idCorte, d.porcentaje, d.precio_minorista, d.precio_mayorista
  FROM promedio_detalle d 
  WHERE d.idPromedioCabecera = :id");

if (!$detalles) {
  alertar('No se encontraron datos para aplicar','error');
  redireccionarLento('promedio_historial');
  exit;
}

// Aplicar a cortes
foreach ($detalles as $row) {
  $data = [
    'precioMinorista' => $row['precio_minorista'],
    'precioMayorista' => $row['precio_mayorista'],
    'porcentajeMedia' => $row['porcentaje'],
    'idCorte' => $row['idCorte']
  ];
  consultar($data, "UPDATE cortes SET precioMinorista=:precioMinorista, precioMayorista=:precioMayorista, porcentajeMedia=:porcentajeMedia WHERE idCorte=:idCorte");
}

// Marcar snapshot como aplicado
consultar(['id' => $id], "UPDATE promedio_cabecera SET aplicado_a_cortes = 1 WHERE idPromedioCabecera = :id");

alertarNew('Aplicación exitosa', 'Se aplicaron los valores del snapshot a la tabla de cortes', 'success');
redireccionarLento('promedio_historial');
