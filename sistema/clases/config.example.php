<?php
/**
 * Archivo de configuración de ejemplo
 * Copiar este archivo como config.php y configurar con tus datos
 */

function getConfig() {
    return [
        'nombre_empresa' => 'Somelier Meats',
        'direccion' => 'Tu Dirección',
        'telefono' => 'Tu Teléfono',
        'email' => 'info@someliermeats.com',
        'urlWeb' => 'http://localhost/someliermeats',
        'cambioUsd' => 1000, // Tipo de cambio USD a ARS
        'colorPrimario' => '#d4af37',
        'colorTexto' => '#d4af37',
        'colorDorado' => '#d4af37',
        // Otras configuraciones...
    ];
}

$config = getConfig();
