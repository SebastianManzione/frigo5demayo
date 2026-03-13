<?php 




function getBanners(){

	$marcas=consultarNoData("SELECT * FROM banners ORDER BY orden");

		return ($marcas);

	}



 ?>
