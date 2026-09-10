<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$tabletJsTime = file_exists(__DIR__ . '/tablet.js') ? filemtime(__DIR__ . '/tablet.js') : 0;
$tabletCssTime = file_exists(__DIR__ . '/tablet.css') ? filemtime(__DIR__ . '/tablet.css') : 0;
$indexTime = file_exists(__DIR__ . '/index.php') ? filemtime(__DIR__ . '/index.php') : 0;
$versionHash = md5($tabletJsTime . '_' . $tabletCssTime . '_' . $indexTime);

echo json_encode([
    'success'   => true,
    'version'   => $versionHash,
    'timestamp' => max($tabletJsTime, $tabletCssTime, $indexTime),
    'now'       => time()
]);
