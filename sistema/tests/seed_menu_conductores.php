<?php
error_reporting(E_ALL); ini_set('display_errors',1);
$GLOBALS['path'] = 'c:/xampp/htdocs/someliermeats';
require($GLOBALS['path'].'/sistema/clases/sql.php');

function upsert_sub($idItemSidebar,$nombre_archivo,$nombre,$icono,$orden){
  $rows = consultar(['idItemSidebar'=>$idItemSidebar,'nombre_archivo'=>$nombre_archivo], 'SELECT * FROM items_sidebar_sub WHERE idItemSidebar=:idItemSidebar AND nombre_archivo=:nombre_archivo');
  if (empty($rows)){
    $id = insertarOActualizar(['idItemSidebar'=>$idItemSidebar,'nombre_archivo'=>$nombre_archivo,'nombre'=>$nombre,'icono'=>$icono,'orden'=>$orden,'activo'=>1],'items_sidebar_sub');
    echo "Insertado $nombre ($nombre_archivo) id=$id\n";
  } else {
    $id = $rows[0]['idItemSidebarSub'];
    insertarOActualizar(['nombre'=>$nombre,'icono'=>$icono,'orden'=>$orden,'activo'=>1],'items_sidebar_sub','idItemSidebarSub',$id);
    echo "Actualizado $nombre ($nombre_archivo) id=$id\n";
  }
}

upsert_sub(5,'conductor_alta','Alta Chofer','<i class="fas fa-user-plus"></i>',12);
upsert_sub(5,'vehiculo_generar_link','Generar Link Chofer','<i class="fas fa-link"></i>',25);
upsert_sub(5,'vehiculo_clientes','Clientes por Vehiculo','<i class="fas fa-user-friends"></i>',22);
