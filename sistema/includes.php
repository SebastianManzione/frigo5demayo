<?php 
session_start();
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito']=array();  
    $_SESSION['cantCarrito']=0;

 


}else{

 $_SESSION['cantCarrito']=count($_SESSION['carrito']);
}


$host= gethostname();
$GLOBALS['productionMode']=0;

	if ($host!='sistemanzpc') {
	$GLOBALS['productionMode']=1;	
	}

$GLOBALS['navbarActivada']=1;

// carpeta dentro del server
if ($GLOBALS['productionMode']) {
	$_GLOBALS['path']=$_SERVER['DOCUMENT_ROOT'].''.'';
	$_GLOBALS['pathJS']='/';
}
else{
	$_GLOBALS['path']=$_SERVER['DOCUMENT_ROOT'].'/'.'frigo5demayo'.'';
	$_GLOBALS['pathJS']='/'.'frigo5demayo';
}

$GLOBALS['path']=$_GLOBALS['path'];
$GLOBALS['pathJS']=$_GLOBALS['pathJS'];

$archivo_actual = basename($_SERVER['SCRIPT_NAME']); //Regresa el nombre del archivo actual
include $_GLOBALS['path'].'/sistema/clases/sql.php';
include $_GLOBALS['path'].'/sistema/clases/config.php';
$config=getConfig();
//require($_GLOBALS['path']."/sistema/clases/barcode.php");
require($_GLOBALS['path']."/sistema/clases/fotos.php");
require($_GLOBALS['path']."/sistema/clases/impresion.php");
require($_GLOBALS['path']."/sistema/clases/functions.php");
require($_GLOBALS['path']."/sistema/clases/unidades.php");
require($_GLOBALS['path']."/sistema/clases/fraccionamiento.php");
require($_GLOBALS['path']."/sistema/clases/materiaPrima.php");
require($_GLOBALS['path']."/sistema/clases/pesadas.php");
require($_GLOBALS['path']."/sistema/clases/productos.php");
require($_GLOBALS['path']."/sistema/clases/formulas.php");
require($_GLOBALS['path']."/sistema/clases/ventas.php");
require($_GLOBALS['path']."/sistema/clases/carrito.php");
require($_GLOBALS['path']."/sistema/clases/rubros.php");
require($_GLOBALS['path']."/sistema/clases/marcas.php");
require($_GLOBALS['path']."/sistema/clases/banners.php");
require($_GLOBALS['path']."/sistema/clases/posts.php");
require($_GLOBALS['path']."/sistema/clases/quienesSomos.php");
require($_GLOBALS['path']."/sistema/clases/comoComprar.php");
require($_GLOBALS['path']."/sistema/clases/puntosDeVenta.php");
require($_GLOBALS['path']."/sistema/clases/sucursales.php");
require($_GLOBALS['path']."/sistema/clases/stockUbicaciones.php");
require($_GLOBALS['path']."/sistema/clases/precios.php");
require($_GLOBALS['path']."/sistema/clases/contacto.php");
require($_GLOBALS['path']."/sistema/clases/uploads.php");
require($_GLOBALS['path']."/sistema/clases/generadorAleatorio.php");
require($_GLOBALS['path']."/sistema/clases/usuario.php");
require($_GLOBALS['path']."/sistema/clases/email.php");
require($_GLOBALS['path']."/sistema/clases/categorias.php");
require($_GLOBALS['path']."/sistema/clases/condiciones_iva.php");
require($_GLOBALS['path']."/sistema/clases/visitas.php");
require($_GLOBALS['path']."/sistema/clases/localidades.php");
require($_GLOBALS['path']."/sistema/clases/iconos.php");
require($_GLOBALS['path']."/sistema/clases/sidebar.php");


// mostramos errores para dev $display_errors=1, apagado $display_errors0
if ($GLOBALS['productionMode']==false) {
	ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
}

	


 /*
   if (isset($_SESSION['login']) ) {
    	   $idUsuario=$_SESSION['login']['idUsuario'];
    	      $carritoUsuario=getCarritoUsuario($idUsuario);
    	      if (count($carritoUsuario)==0){
    	      	$resul=crearCarritoUsuario($idUsuario);
    	      		$_SESSION['idCarrito']=($resul);
    	      }else{
    	      	$carritoUsu=getCarritoUsuario($idUsuario);
    	      $_SESSION['carrito']=array();
    	      	$_SESSION['idCarrito']=($carritoUsu[0]['idCarrito']);
    	      		$carritoUsu=getDetalleCarritoUsuario($_SESSION['idCarrito']);

    	      	foreach ($carritoUsu as $key4 => $value3) {
    	      		array_push($_SESSION['carrito'],['idProducto'=>$value3['idProducto'], 'cantidad'=>$value3['cantidad']]);
    	      	}
    	      }

    }
*/











if (isset($web)) {

	include($_GLOBALS['path']."/includes/header.php");

	include($_GLOBALS['path']."/includes/navbar.php");
	include($_GLOBALS['path']."/includes/navbar_movile.php");
} else if (isset($mantenimiento)){
//include($_GLOBALS['path']."/includes/header.php");
	//include($_GLOBALS['path']."/includes/navbar.php");
	//	include($_GLOBALS['path']."/includes/navbar_movile.php");
}else if (isset($login)){
include($_GLOBALS['path']."/includes/header.php");
	include($_GLOBALS['path']."/includes/navbar.php");
	//	include($_GLOBALS['path']."/includes/navbar_movile.php");
}
else{
	$archivoNorm = strtolower(pathinfo($archivo_actual, PATHINFO_FILENAME));
	$esPantallaTvPublica = ($archivoNorm === 'lista_precios_tv');

	if (!$esPantallaTvPublica && !isset($_SESSION['login'])) {
		header('Location: login');
		exit();
	}

require($_GLOBALS['path']."/sistema/inc/header.php");

	if (!$esPantallaTvPublica) {
		if (!isset($_SESSION['login'])) {
			alertar('Debe iniciar sesión para utilizar el sistema', "error");
			redireccionarLento('login');
			exit();
		}

		$rolUsuario = (int)($_SESSION['login']['rol'] ?? 0);

		if ($rolUsuario !== 22) {
			if ($rolUsuario === 5 || $rolUsuario === 10) {
				// Construir lista de páginas permitidas según módulos asignados al usuario
				$_modulosUsuario  = getModulosUsuario($_SESSION['login']['idUsuario']);
				$_catalogoModulos = getCatalogoModulos();
				$_paginasPermitidas = ['logout', 'debug_session', 'index'];
				// Combinar módulos del usuario con defaults del rol (los defaults siempre se aplican)
				$_modsCombinados = array_unique(array_merge($_modulosUsuario, getModulosDefault($rolUsuario)));
				foreach ($_modsCombinados as $_mod) {
					if (isset($_catalogoModulos[$_mod])) {
						$_paginasPermitidas = array_merge($_paginasPermitidas, $_catalogoModulos[$_mod]['paginas']);
					}
				}
				if (count($_paginasPermitidas) <= 2 && $rolUsuario === 5) {
					$_paginasPermitidas = ['cajero', 'caja_reportes', 'caja_reporte_turno', 'caja_reporte_metodo', 'logout', 'panel_central', 'carritos_cerrados', 'lista_precios_tv', 'tvs_admin'];
				}
				if (!in_array($archivoNorm, $_paginasPermitidas, true)) {
					alertar('Acceso restringido', "warning");
					redireccionarLento($rolUsuario === 10 ? 'caja_admin' : 'cajero');
					exit();
				}
			} else {
				alertar('Usted no esta autorizado a utilizar el sistema', "error");
				redireccionarLento('login');
				exit();
			}
		}

		require($_GLOBALS['path']."/sistema/inc/navbar.php");
		require($_GLOBALS['path']."/sistema/inc/mainSidebar.php");
	}




	}
		$marcas=getMarcas();

?>

