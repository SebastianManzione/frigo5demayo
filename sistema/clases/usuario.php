<?php



function getUsuarios(){


    require("conexion.php");
    $consulta = "select * from usuario";
    $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    // Imprimir en pantalla
    return $resultado;

    }







function getRolesSistema(){
    return [
        22 => 'Administrativo',
        10 => 'Operativo',
        5  => 'Cajero',
        6  => 'Reparto',
    ];
}

function getNombreRol($rol){
    $roles = getRolesSistema();
    $rol = (int)$rol;
    return isset($roles[$rol]) ? $roles[$rol] : 'Sin rol';
}

function getCatalogoModulos(){
    return [
        'cajero'              => ['label' => 'Caja / Cobro',          'icono' => 'fas fa-cash-register', 'paginas' => ['cajero', 'rendicion_chofer', 'historial_rendiciones_chofer', 'ingreso_lotes_historial']],
        'caja_reportes'       => ['label' => 'Reportes de Caja',      'icono' => 'fas fa-chart-bar',     'paginas' => ['caja_reportes', 'caja_actual', 'caja_historica', 'caja_reporte_turno', 'caja_reporte_metodo']],
        'panel_central'       => ['label' => 'Panel Central',         'icono' => 'fas fa-tachometer-alt','paginas' => ['panel_central', 'index', 'turnero_operador']],
        'carritos_cerrados'   => ['label' => 'Ventas Cerradas',       'icono' => 'fas fa-shopping-bag',  'paginas' => ['carritos_cerrados']],
        'pedidos_preparacion' => ['label' => 'Preparación de Pedidos','icono' => 'fas fa-clipboard-list','paginas' => ['pedidos_preparacion', 'pedidos_preparacion_cocina', 'pedidos_preparacion_panel', 'pedidos_preparacion_historial', 'pedidos_entrega', 'pedidos_entrega_historial']],
        'clientes'            => ['label' => 'Clientes',              'icono' => 'fas fa-users',         'paginas' => ['clientes', 'cliente', 'cliente_alta', 'ctaCte', 'ctacte_saldo_inicial']],
        'ventas'              => ['label' => 'Historial de Ventas',   'icono' => 'fas fa-receipt',       'paginas' => ['ventas', 'venta', 'venta_ticket', 'imprimeVenta', 'venta_alta']],
        'productos'           => ['label' => 'Catálogo de Productos', 'icono' => 'fas fa-box',           'paginas' => ['productos', 'producto', 'productoImprimePrecio']],
        'stock_general'       => ['label' => 'Stock y Etiquetas',     'icono' => 'fas fa-warehouse',     'paginas' => ['stock_general', 'stock', 'etiquetas_pendientes', 'producto_stock', 'marcar_etiqueta_impresa']],
        'ingreso_stock'       => ['label' => 'Ingreso de Stock',      'icono' => 'fas fa-truck',         'paginas' => ['ingreso_stock_historial', 'ingreso_lotes_historial', 'producto_stock_alta', 'producto_stock_lector']],
        'config'              => ['label' => 'Configuración / TVs',   'icono' => 'fas fa-cog',           'paginas' => ['config', 'tvs_admin', 'lista_precios_tv', 'turnero_operador', 'turnero_pantalla']],
        'arca'                => ['label' => 'ARCA / Facturación',    'icono' => 'fas fa-file-invoice-dollar', 'paginas' => ['facturas_arca', 'iva_ventas', 'factura_arca', 'config_arca']],
        'proveedores'         => ['label' => 'Proveedores',            'icono' => 'fas fa-building',        'paginas' => ['proveedores', 'proveedor', 'proveedor_alta', 'ctaCte_proveedor', 'ctacte_proveedor_saldo_inicial']],
        'pago_proveedores'    => ['label' => 'Pago a Proveedores',    'icono' => 'fas fa-money-bill-wave','paginas' => ['pago_proveedores']],
        'caja_admin'          => ['label' => 'Caja Administrativo',    'icono' => 'fas fa-briefcase',      'paginas' => ['caja_admin', 'buzon_admin_historico']],
        'listas_precios'      => ['label' => 'Listas de Precios',      'icono' => 'fas fa-tags',           'paginas' => ['listas_precios', 'lista_precios_detalle', 'ajax_precios_cliente', 'ajax_precios_proveedor', 'productos_precios']],
        'cobro_mayorista'     => ['label' => 'Cobro Mayorista',        'icono' => 'fas fa-hand-holding-usd','paginas' => ['cajero', 'rendicion_chofer', 'historial_rendiciones_chofer', 'ingreso_lotes_historial', 'carritos_cerrados', 'caja_reportes', 'caja_actual', 'caja_historica', 'caja_reporte_turno', 'caja_reporte_metodo']],
        'tvs'                 => ['label' => 'TVs / Config',           'icono' => 'fas fa-tv',             'paginas' => ['tvs_admin', 'lista_precios_tv', 'config', 'turnero_operador', 'turnero_pantalla']],
    ];
}

function getModulosDefault($rol){
    $defaults = [
        5  => ['cajero', 'caja_reportes', 'panel_central', 'carritos_cerrados', 'pedidos_preparacion', 'ventas'],
        6  => [],
        10 => ['caja_admin', 'listas_precios', 'cobro_mayorista', 'tvs', 'clientes', 'proveedores', 'pago_proveedores'],
        22 => [], // administrador: sin restricción de módulos
    ];
    return $defaults[(int)$rol] ?? [];
}

function getModulosUsuario($idUsuario){
    require("conexion.php");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuario_modulos (
        id        INT AUTO_INCREMENT PRIMARY KEY,
        idUsuario INT NOT NULL,
        modulo    VARCHAR(100) NOT NULL,
        UNIQUE KEY uk_usuario_modulo (idUsuario, modulo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $data = ["idUsuario" => (int)$idUsuario];
    $cmd  = $pdo->prepare("SELECT modulo FROM usuario_modulos WHERE idUsuario = :idUsuario");
    $cmd->execute($data);
    return array_column($cmd->fetchAll(PDO::FETCH_ASSOC), 'modulo');
}

function setModulosUsuario($idUsuario, array $modulos){
    require("conexion.php");
    $idUsuario = (int)$idUsuario;
    $pdo->prepare("DELETE FROM usuario_modulos WHERE idUsuario = :idUsuario")->execute(['idUsuario' => $idUsuario]);
    if (!empty($modulos)) {
        $catalogo = getCatalogoModulos();
        $stmt = $pdo->prepare("INSERT INTO usuario_modulos (idUsuario, modulo) VALUES (:idUsuario, :modulo)");
        foreach ($modulos as $m) {
            $m = trim($m);
            if ($m !== '' && isset($catalogo[$m])) {
                $stmt->execute(['idUsuario' => $idUsuario, 'modulo' => $m]);
            }
        }
    }
}

    function getUsuario($idUsuario){


    require("conexion.php");
    $data=["idUsuario"=>$idUsuario];
    $consulta = "select * from usuario WHERE idUsuario=:idUsuario";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;



    }



    function getUsuariosVendedores(){
    require("conexion.php");

    

    $consulta = "select * from usuario WHERE idVendedor>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }




    function getUsuariosCobradores(){
    require("conexion.php");
    $consulta = "select * from usuario WHERE idCobrador>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }

    function getUsuariosPrestadores(){

require("conexion.php");
    $consulta = "select * from usuario WHERE idPrestador>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }





    function getUsuarioEmail($email){

    require("conexion.php");
    $data=["email"=>$email];
    $consulta = "select * from usuario WHERE email=:email";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }

    function getUsuarioEmailYCodRecuperacion($email, $codigoRecuperacion){

    require("conexion.php");
    $data=["email"=>$email, "codigoRecuperacion"=>$codigoRecuperacion];
    $consulta = 'SELECT * from usuario   WHERE (email=:email AND codigoRecuperacion=:codigoRecuperacion) AND codigoRecuperacion != ""';
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }



function login($email, $clave){

    require("conexion.php");
    // Buscar primero por email; si no tiene @ buscar también por nombre
    $data=["email"=>$email, "clave"=>$clave];
    $consulta = "SELECT * FROM usuario WHERE `email` LIKE :email AND clave LIKE :clave";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

    // Si no encontró y no tiene @, intentar por nombre
    if (count($resultado) === 0 && strpos($email, '@') === false) {
        $data2 = ["nombre" => $email, "clave" => $clave];
        $consulta2 = "SELECT * FROM usuario WHERE `nombre` LIKE :nombre AND clave LIKE :clave";
        $comando2 = $pdo->prepare($consulta2);
        $comando2->execute($data2);
        $resultado = $comando2->fetchAll(PDO::FETCH_ASSOC);
    }

    if (count($resultado)==1) {
if (!isset($_SESSION)) {
    session_start();
}

    $_SESSION["login"]['active']=true;
    $_SESSION["login"]['idUsuario']= $resultado[0]['idUsuario'];
    $_SESSION["login"]['nombre']=$resultado[0]['nombre'];
    $_SESSION["login"]['rol']=$resultado[0]['rol'];
        $_SESSION["login"]['email']=$resultado[0]['email'];
        $_SESSION["login"]['mayorista']=$resultado[0]['mayorista'];





            return true;

    }

            return false;



}









    function loginUsuario($idUsuario){



    require("conexion.php");
    $data=["idUsuario"=>$idUsuario];
    $consulta = "select * from usuario WHERE idUsuario=:idUsuario WHERE status=1";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }


function habilitarUsuario($idUsuario, $habilitado){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "habilitado"=>$habilitado];

$consulta = "UPDATE usuario SET status=:habilitado WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}

function habilitarUsuarioMayorista($idUsuario){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario];

$consulta = "UPDATE usuario SET mayorista=1 WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}

function revocarUsuarioMayorista($idUsuario){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario];

$consulta = "UPDATE usuario SET mayorista=0 WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}

function setRolUsuario($idUsuario, $rol){

require("conexion.php");
 $data=[
"idUsuario"=>(int)$idUsuario, "rol"=>(int)$rol];

$consulta = "UPDATE usuario SET rol=:rol WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

return $rowCount;

}


function habilitarCobrador($idUsuario, $idCobrador){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "idCobrador"=>$idCobrador];
$consulta = "UPDATE usuario SET idCobrador=:idCobrador WHERE idUsuario = :idUsuario ";

$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;

}







function habilitarVendedor($idUsuario, $idVendedor){

require("conexion.php");
 $data=["idUsuario"=>$idUsuario, "idVendedor"=>$idVendedor];
$consulta = "UPDATE usuario SET idVendedor=:idVendedor WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}







function updatePrestadorUsuario($idUsuario, $idPrestador){

require("conexion.php");
 $data=["idUsuario"=>$idUsuario, "idPrestador"=>$idPrestador];
$consulta = "UPDATE usuario SET idPrestador=:idPrestador WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;


}

  function altaUsuario($nombre, $email, $contrasena, $rol = 5){
      $data=["nombre"=>$nombre, "email"=>$email, "clave"=>md5($contrasena), "rol"=>$rol];
        $consulta=insertarOActualizar($data,'usuario'); //esto inserta
return $consulta;
        }

  function updateFotoUsuario($fotos, $idUsuario){


        $cantArchivos= count($fotos['file']['name']);
        $ds          = DIRECTORY_SEPARATOR;  //1
        $storeFolder = 'imgUsuario';   //2



            if (!empty($fotos)) {

                for ($i=0; $i < $cantArchivos ; $i++) { 
                $tempFile = $fotos['file']['tmp_name'][$i];          //3             
                $targetPath = dirname( __FILE__ ) . $ds. $storeFolder . $ds;  //4
                 $filename=$idUsuario."_img". $fotos['file']['name'][$i];
                $targetFile =  $targetPath.$idUsuario."_img". $i.".jpg";  //5
                  $targetFileBDD=$idUsuario."_img". $i.".jpg";
                move_uploaded_file($tempFile,$targetFile); //6



require("conexion.php");
        $data=["idUsuario"=> $idUsuario, "ruta"=>$targetFileBDD];
        $consulta = "UPDATE usuario SET fotoUsuario=:ruta WHERE idUsuario=:idUsuario";
        $comando = $pdo->prepare($consulta);
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

                }
}

        return $id;

        }











function setCodigoRecuperacion($idUsuario, $codigoRecuperacion){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "codigoRecuperacion"=>$codigoRecuperacion];
$consulta = "UPDATE usuario SET codigoRecuperacion=:codigoRecuperacion WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;

}

function setActivo($idUsuario, $codigoRecuperacion){
 $data=[
 "activo"=>1, "codigoRecuperacion"=>0];
 
 $consulta=insertarOActualizar($data,'usuario', "idUsuario", $idUsuario); //esto actualiza

return $consulta;

}

function setEstadoUsuario($idUsuario, $activo){
require("conexion.php");
 $data=[
"idUsuario"=>(int)$idUsuario, "activo"=>(int)$activo];

$consulta = "UPDATE usuario SET activo=:activo WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);

return $comando->rowCount();

}



function setPassword($idUsuario, $clave){
require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "clave"=>$clave];

$consulta = "UPDATE usuario SET clave=:clave WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;






}

function limpiarCodigoRecuperacionUsuario($idUsuario){
require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "codigoRecuperacion"=>""];

$consulta = "UPDATE usuario SET codigoRecuperacion=:codigoRecuperacion WHERE idUsuario = :idUsuario "; 
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;






}

function updateUsuario($idUsuario, $nombre, $email, $clave, $rol = null){


$data=[ "nombre"=>$nombre, "email"=>$email,]; 
if (strlen($clave)>=3) {
   $data=[ "nombre"=>$nombre, "email"=>$email, "clave"=>md5($clave)]; 
}

if ($rol !== null) {
  $data['rol'] = (int)$rol;
}
   
 
 $consulta=insertarOActualizar($data,'usuario', "idUsuario", $idUsuario); //esto actualiza

return $consulta;  
}



function getUsuariosMayoristaSolicitudes(){
    $datos=get('usuario_mayorista_solicitud');
    return $datos;

}
function getUsuarioMayoristaSolicitudId($idUsuario){
    $datos=get('usuario_mayorista_solicitud', $idUsuario, 'idUsuario');
    return $datos;

}
?>