<?php


print_r($_POST);
if(isset($_POST['idProducto']) ){
    echo "asdf";
  $_SESSION['carrito'][]= ['idProducto'=>$_POST['idProducto']];
}

if(isset($_GET['add'])){
$_SESSION['carrito']=['prueba'=>'test'];

}
print_r($_SESSION['carrito']);
echo "<pre><a href='tienda'>volver</a></pre>";
echo "<pre><a href='carrito_dev'>ver carrito</a></pre>";