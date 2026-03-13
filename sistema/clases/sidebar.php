<?php 






function getItemsSidebar(){


$itemsSidebar=get('items_sidebar');
return $itemsSidebar;

  
  }

function getSubItemsSidebar($idItemSidebar){
    $marcas=get('items_sidebar_sub', $idItemSidebar, 'idItemSidebar');
    return ($marcas);

  }



?>