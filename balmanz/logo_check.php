<?php
$log = '';
if (!function_exists('imagecreatefrompng')) { $log .= "NO_GD\n"; } else { $log .= "GD_OK\n"; }
$f = __DIR__ . '/logo_frigo5demayo.png';
$log .= "exists=" . (is_file($f) ? 'Y' : 'N') . "\n";
if (is_file($f)) {
    $src = @imagecreatefrompng($f);
    $log .= "load=" . ($src ? 'Y' : 'N') . "\n";
    if ($src) {
        $log .= "W=" . imagesx($src) . " H=" . imagesy($src) . "\n";
        $isT = imageistruecolor($src);
        $log .= "truecolor=" . ($isT ? 'Y' : 'N') . "\n";
        imagedestroy($src);
    }
}
file_put_contents(__DIR__ . '/logo_check_result.txt', $log);
