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
$_projectRoot = realpath(__DIR__.'/..');
$_documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

if ($_projectRoot === false) {
	$_projectRoot = dirname(__DIR__);
}

$_GLOBALS['path'] = $_projectRoot;

if ($_documentRoot !== false) {
	$_projectRootNorm = str_replace('\\', '/', $_projectRoot);
	$_documentRootNorm = rtrim(str_replace('\\', '/', $_documentRoot), '/');

	if (strpos($_projectRootNorm, $_documentRootNorm) === 0) {
		$_relativeWebPath = substr($_projectRootNorm, strlen($_documentRootNorm));
		$_GLOBALS['pathJS'] = $_relativeWebPath === '' ? '/' : $_relativeWebPath;
	} else {
		$_GLOBALS['pathJS'] = '/';
	}
} else {
	$_GLOBALS['pathJS'] = '/';
}

$GLOBALS['path']=$_GLOBALS['path'];
$GLOBALS['pathJS']=$_GLOBALS['pathJS'];

if (!function_exists('appHostEsPrivado')) {
	function appHostEsPrivado($host){
		$host = strtolower(trim((string)$host));
		$host = preg_replace('/:\d+$/', '', $host);
		if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
			return true;
		}
		if (substr($host, -6) === '.local' || strpos($host, '.') === false) {
			return true;
		}
		if (filter_var($host, FILTER_VALIDATE_IP)) {
			return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
		}
		return false;
	}
}

if (!function_exists('appModoSinInternet')) {
	function appModoSinInternet(){
		foreach (['APP_OFFLINE_MODE', 'FRIGO_OFFLINE_MODE'] as $envKey) {
			$envValue = getenv($envKey);
			if ($envValue !== false) {
				$envValue = strtolower(trim((string)$envValue));
				if (in_array($envValue, ['1', 'true', 'si', 'yes', 'on'], true)) {
					return true;
				}
			}
		}

		if (!empty($_SERVER['HTTP_HOST']) && appHostEsPrivado($_SERVER['HTTP_HOST'])) {
			return true;
		}

		if (!empty($_SERVER['SERVER_ADDR']) && appHostEsPrivado($_SERVER['SERVER_ADDR'])) {
			return true;
		}

		return false;
	}
}

if (!function_exists('appRecaptchaActiva')) {
	function appRecaptchaActiva(){
		return !appModoSinInternet();
	}
}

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
	$esPantallaTvPublica = in_array($archivoNorm, ['lista_precios_tv', 'turnero_pantalla'], true);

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
					$_paginasPermitidas = ['cajero', 'caja_reportes', 'caja_actual', 'caja_historica', 'caja_reporte_turno', 'caja_reporte_metodo', 'logout', 'panel_central', 'carritos_cerrados', 'pedidos_preparacion', 'pedidos_preparacion_cocina', 'pedidos_preparacion_panel', 'pedidos_preparacion_historial', 'pedidos_entrega', 'pedidos_entrega_historial', 'ventas', 'venta', 'venta_ticket', 'imprimeVenta', 'venta_alta', 'lista_precios_tv', 'tvs_admin', 'turnero_operador', 'turnero_pantalla'];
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

if (!function_exists('fmtSaldoClientePantalla')) {
    function fmtSaldoClientePantalla($saldo): string
    {
        $n = round((float)$saldo, 2);
        if ($n < -0.009) {
            return '-$' . number_format(abs($n), 2, ',', '.');
        }
        return '$' . number_format(abs($n), 2, ',', '.');
    }
}

if (!function_exists('fmtSaldoProveedorPantalla')) {
    /**
     * Deuda / le debemos (negativo): -$X, se pinta en rojo.
     * Nos deben / a favor (positivo): $X, se pinta en verde.
     */
    function fmtSaldoProveedorPantalla($saldo): string
    {
        $n = round((float)$saldo, 2);
        if ($n < -0.009) {
            return '-$' . number_format(abs($n), 2, ',', '.');
        }
        return '$' . number_format(abs($n), 2, ',', '.');
    }
}

if (!function_exists('fmtSaldoProveedorHtml')) {
    function fmtSaldoProveedorHtml($saldo): string
    {
        $n = round((float)$saldo, 2);
        if ($n < -0.009) {
            $clase = 'text-danger font-weight-bold';
        } elseif ($n > 0.009) {
            $clase = 'text-success font-weight-bold';
        } else {
            $clase = 'text-muted';
        }
        return '<span class="' . $clase . '">' . htmlspecialchars(fmtSaldoProveedorPantalla($n), ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

if (!function_exists('fmtSaldoCtaCteHtml')) {
    function fmtSaldoCtaCteHtml($saldo): string
    {
        $n = round((float)$saldo, 2);
        if ($n > 0.009) {
            $clase = 'text-danger font-weight-bold';
        } elseif ($n < -0.009) {
            $clase = 'text-success font-weight-bold';
        } else {
            $clase = 'text-muted';
        }
        return '<span class="' . $clase . '">' . htmlspecialchars(fmtSaldoClientePantalla($n), ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

?>

