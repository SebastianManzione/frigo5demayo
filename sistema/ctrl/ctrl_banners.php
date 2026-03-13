<?php 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['selectedLanguage']) ) {

  require("../clases/sql.php");
 
foreach ($_POST['selectedLanguage'] as $key => $value) {
 
 $data=["orden"=>$key];
 insertarOActualizar($data, 'marca_banners', 'idBanner', $value);

}

}


 ?>