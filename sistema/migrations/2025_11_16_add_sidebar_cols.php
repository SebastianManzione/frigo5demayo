<?php
// Script de migración para agregar columnas 'orden' y 'activo' a items_sidebar e items_sidebar_sub
// Uso: abrir en el navegador /sistema/migrations/2025_11_16_add_sidebar_cols.php con usuario con acceso al filesystem del servidor
// Este script es idempotente: verifica la existencia de columnas antes de agregarlas.

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../clases/conexion.php';

function columnaExiste(PDO $pdo, $tabla, $columna){
    $sql = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':t'=>$tabla, ':c'=>$columna]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return isset($row['c']) && intval($row['c']) > 0;
}

function addColumnaSiNoExiste(PDO $pdo, $tabla, $columna, $definicion){
    if (!columnaExiste($pdo, $tabla, $columna)){
        $sql = "ALTER TABLE `{$tabla}` ADD COLUMN `{$columna}` {$definicion}";
        $pdo->exec($sql);
        echo "Agregada columna {$columna} en {$tabla}<br>\n";
    } else {
        echo "Columna {$columna} ya existe en {$tabla}<br>\n";
    }
}

try{
    $pdo->beginTransaction();

    // Tabla padre
    addColumnaSiNoExiste($pdo, 'items_sidebar', 'orden', 'INT NOT NULL DEFAULT 0');
    addColumnaSiNoExiste($pdo, 'items_sidebar', 'activo', 'TINYINT(1) NOT NULL DEFAULT 1');

    // Tabla subitems
    addColumnaSiNoExiste($pdo, 'items_sidebar_sub', 'orden', 'INT NOT NULL DEFAULT 0');
    addColumnaSiNoExiste($pdo, 'items_sidebar_sub', 'activo', 'TINYINT(1) NOT NULL DEFAULT 1');

    $pdo->commit();
    echo '<strong>Migración completada con éxito.</strong>';
} catch (Throwable $e){
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo 'Error en migración: '.htmlspecialchars($e->getMessage());
}
