<?php
// Exporta un snapshot de promedios a CSV
// Uso: promedio_exportar.php?id=123

// Evitar HTML del sistema: usar conexión directa
require_once __DIR__ . '/clases/conexion.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header('HTTP/1.1 400 Bad Request');
  echo 'Falta parámetro id';
  exit;
}

// Traer cabecera
$stmt = $pdo->prepare("SELECT idPromedioCabecera, fecha, kg_media, precio_kg_media, precio_total_media, porcentaje_total FROM promedio_cabecera WHERE idPromedioCabecera = :id");
$stmt->execute([':id' => $id]);
$cab = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cab) {
  header('HTTP/1.1 404 Not Found');
  echo 'Snapshot no encontrado';
  exit;
}

// Traer detalle con nombre de corte
$sql = "SELECT d.idCorte, COALESCE(c.nombre,'') AS nombre_corte, d.porcentaje, d.kg_calculado, d.precio_minorista, d.total_minorista, d.precio_mayorista, d.total_mayorista
        FROM promedio_detalle d LEFT JOIN cortes c ON c.idCorte = d.idCorte
        WHERE d.idPromedioCabecera = :id ORDER BY d.idCorte ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = sprintf('promedios_snapshot_%d_%s.csv', $cab['idPromedioCabecera'], preg_replace('/[:\s-]/','', $cab['fecha']));
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// BOM UTF-8 para Excel en Windows
fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));

// Encabezado informativo
fputcsv($out, ['Snapshot', $cab['idPromedioCabecera']]);
fputcsv($out, ['Fecha', $cab['fecha']]);
fputcsv($out, ['KG media', $cab['kg_media']]);
fputcsv($out, ['Precio/KG', $cab['precio_kg_media']]);
fputcsv($out, ['Precio total media', $cab['precio_total_media']]);
fputcsv($out, ['Porcentaje total', $cab['porcentaje_total']]);
// Línea en blanco
fputcsv($out, []);

// Encabezados de detalle
fputcsv($out, ['idCorte','Corte','%','KG','Precio minorista','Total minorista','Precio mayorista','Total mayorista']);
foreach ($rows as $r) {
  fputcsv($out, [
    $r['idCorte'],
    $r['nombre_corte'],
    number_format((float)$r['porcentaje'], 2, '.', ''),
    number_format((float)$r['kg_calculado'], 2, '.', ''),
    number_format((float)$r['precio_minorista'], 2, '.', ''),
    number_format((float)$r['total_minorista'], 2, '.', ''),
    number_format((float)$r['precio_mayorista'], 2, '.', ''),
    number_format((float)$r['total_mayorista'], 2, '.', ''),
  ]);
}

fclose($out);
exit;
