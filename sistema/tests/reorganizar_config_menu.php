<?php
error_reporting(E_ALL); ini_set('display_errors',1);
$GLOBALS['path'] = 'c:/xampp/htdocs/someliermeats';
require($GLOBALS['path'].'/sistema/clases/sql.php');

// 1. Buscar y borrar Gestión Menú como item padre (si existe)
$rows = consultar([], "SELECT idItemSidebar FROM items_sidebar WHERE nombre LIKE '%Gesti%Men%'");
if (!empty($rows)) {
    foreach ($rows as $r) {
        borrar($r['idItemSidebar'], 'items_sidebar', 'idItemSidebar');
        echo "Borrado item padre Gestión Menú id=".$r['idItemSidebar']."\n";
    }
}

// 2. Buscar gestion_sidebar en subitems y actualizarlo o crearlo bajo Config (id 16)
$rows = consultar(['nombre_archivo'=>'gestion_sidebar'], "SELECT * FROM items_sidebar_sub WHERE nombre_archivo = :nombre_archivo");
if (!empty($rows)) {
    $id = $rows[0]['idItemSidebarSub'];
    insertarOActualizar(['idItemSidebar'=>16,'nombre'=>'Gestión Menú','icono'=>'<i class="fas fa-bars"></i>','orden'=>20,'activo'=>1], 'items_sidebar_sub', 'idItemSidebarSub', $id);
    echo "Actualizado Gestión Menú bajo Config, id=$id\n";
} else {
    $id = insertarOActualizar(['idItemSidebar'=>16,'nombre_archivo'=>'gestion_sidebar','nombre'=>'Gestión Menú','icono'=>'<i class="fas fa-bars"></i>','orden'=>20,'activo'=>1], 'items_sidebar_sub');
    echo "Insertado Gestión Menú bajo Config, id=$id\n";
}

// 3. Crear Estadísticas bajo Config
$rows = consultar(['nombre_archivo'=>'estadisticas'], "SELECT * FROM items_sidebar_sub WHERE nombre_archivo = :nombre_archivo");
if (empty($rows)) {
    $id = insertarOActualizar(['idItemSidebar'=>16,'nombre_archivo'=>'estadisticas','nombre'=>'Estadísticas','icono'=>'<i class="fas fa-chart-bar"></i>','orden'=>5,'activo'=>1], 'items_sidebar_sub');
    echo "Insertado Estadísticas bajo Config, id=$id\n";
} else {
    $id = $rows[0]['idItemSidebarSub'];
    insertarOActualizar(['idItemSidebar'=>16,'nombre'=>'Estadísticas','icono'=>'<i class="fas fa-chart-bar"></i>','orden'=>5,'activo'=>1], 'items_sidebar_sub', 'idItemSidebarSub', $id);
    echo "Actualizado Estadísticas bajo Config, id=$id\n";
}

echo "Listo!\n";
