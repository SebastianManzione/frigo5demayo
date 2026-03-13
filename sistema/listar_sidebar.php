<?php
include('includes.php');
$items = get('items_sidebar');
echo "Items principales de la sidebar:\n";
foreach($items as $i) { 
    echo $i['idItemSidebar'].' - '.$i['nombre']." (archivo: ".$i['nombre_archivo'].")\n"; 
}
?>
