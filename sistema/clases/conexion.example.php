<?php
/**
 * Archivo de configuración de ejemplo
 * Copiar este archivo como conexion.php y configurar con tus datos
 */

// Configuración de base de datos
$host = "localhost";
$dbname = "someliermeats";
$username = "root";
$password = "";

// Configuración PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
