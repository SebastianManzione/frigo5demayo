<?php
header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/barcode.php';

$textRaw = trim((string)($_GET['text'] ?? ''));
$text = preg_replace('/[^A-Za-z0-9\-_.:]/', '', $textRaw);
if ($text === '') {
    $text = 'SIN-CODIGO';
}
if (strlen($text) > 80) {
    $text = substr($text, 0, 80);
}

$size = (int)($_GET['size'] ?? 62);
if ($size < 40) {
    $size = 40;
}
if ($size > 120) {
    $size = 120;
}

$sizeFactor = (int)($_GET['sf'] ?? 2);
if ($sizeFactor < 1) {
    $sizeFactor = 1;
}
if ($sizeFactor > 4) {
    $sizeFactor = 4;
}

barcode('', $text, (string)$size, 'horizontal', 'code128', true, $sizeFactor);
