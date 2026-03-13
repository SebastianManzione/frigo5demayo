
<?php



if (isset($_GET['marca']) && is_numeric($_GET['marca'])) {
    $idMarca=$_GET['marca'];
    $_SESSION['marca']=$idMarca;

}

if (!isset($_SESSION['marca'])) {
    $_SESSION['marca']=2;  
 
$ip=($_SERVER['REMOTE_ADDR']);
 nuevaVisita($ip);
}



 if ($archivo_actual=="index.php") {
    $marca['nombre']="Somelier Premium Meats";
 }


$marcaSel=get('marcas',$_SESSION['marca'],'idMarca');
$marcaSel=$marcaSel[0];

$idMarca=$_SESSION['marca'];

if (isset($_GET['volver'])) {
  redireccionar($_GET['volver']);
}
 ?>

<!DOCTYPE html>
<html  lang="es">

<!-- belle/home8-jewellery.html   11 Nov 2019 12:30:11 GMT -->
<head>

<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="x-ua-compatible" content="ie=edge">
<title><?=$config['nombre_empresa']?></title>
<meta name="description" content="description">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Favicon -->
<link rel="shortcut icon" href="assets/images/favicon.png" />
<!-- Plugins CSS -->
<link rel="stylesheet" href="assets/css/plugins.css">
<!-- Bootstap CSS -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/fontawesome6.css">
<!-- Main Style CSS -->
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/responsive.css">
<!-- Modern Store CSS (incremental UI for tienda) -->
<link rel="stylesheet" href="assets/css/store-modern.css?v=<?=time()?>">
<?php
// Inyectar variables CSS de color (dorado) globales para todo el sitio
try {
  $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
    (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
      (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : '#4b5563'
    )
  );
  $hex = trim($primaryColor);
  if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
  if (strlen($hex) === 4) { $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2); }
  $r=75;$g=85;$b=99;
  if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) { $rgb=$m[1]; $r=hexdec(substr($rgb,0,2)); $g=hexdec(substr($rgb,2,2)); $b=hexdec(substr($rgb,4,2)); }
  $lum = 0.299*$r + 0.587*$g + 0.114*$b; $contrast = ($lum > 186) ? '#111111' : '#ffffff';
  echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}
?>
 <link rel="stylesheet" href="sistema/js/ckeditor.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.1/umd/popper.min.js" integrity="sha512-ubuT8Z88WxezgSqf3RLuNi5lmjstiJcyezx34yIU2gAHonIi27Na7atqzUZCOoY4CExaoFumzOsFQ2Ch+I/HCw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
   <script src="sistema/js/sweetalert2.all.min.js
"></script> 
<!--<link href="sistema/js/sweetalert2.min.css
" rel="stylesheet">-->
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@4/dark.css" rel="stylesheet">

</head>
 <style type="text/css">
/*Estilos generales del boton whatsapp*/
.whatsapp-btn {
  position: fixed;
  bottom: 20px;
  right: 20px;
  z-index: 9999;
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background-color: #25D366;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
  animation: breathe 2s ease-in-out infinite;
}

/*Estilos solo al icono whatsapp*/
.whatsapp-btn i {
  color: #fff;
  font-size: 24px;
  animation: beat 2s ease-in-out infinite;
  text-decoration: none;
}

/*Estilos con animation contorno respirando*/
@keyframes breathe {
  0% {
    box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.5);
  }
  70% {
    box-shadow: 0 0 0 15px rgba(37, 211, 102, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(0, 0, 0, 0);
  }
}

/*Estilos de animacion del icono latiendo*/
@keyframes beat {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.2);
  }
  100% {
    transform: scale(1);
  }
}
 </style>