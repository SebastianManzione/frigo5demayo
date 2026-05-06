<?php 






function getItemsSidebar(){

    require __DIR__ . "/conexion.php";
    $stmt = $pdo->query("SELECT * FROM items_sidebar WHERE activo = 1 ORDER BY orden ASC");
    $itemsSidebar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $itemsSidebar;

  
  }

function getSubItemsSidebar($idItemSidebar){
    $marcas=get('items_sidebar_sub', $idItemSidebar, 'idItemSidebar');
    return ($marcas);

  }



?>