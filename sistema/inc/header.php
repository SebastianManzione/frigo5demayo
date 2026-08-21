<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=$config['nombre_empresa'];?></title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- Tempusdominus Bootstrap 4 -->
  <link rel="stylesheet" href="plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- iCheck -->
  <link rel="stylesheet" href="plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- JQVMap -->
  <link rel="stylesheet" href="plugins/jqvmap/jqvmap.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <!-- Daterange picker -->
  <link rel="stylesheet" href="plugins/daterangepicker/daterangepicker.css">
  <!-- summernote -->
  <link rel="stylesheet" href="plugins/summernote/summernote-bs4.min.css">
  <?php
    $brandBg = '#0b0b0b';
    $brandAccent = '#cba048';
    $brandMuted = '#a2a2a2';
    $brandHover = '#f5f0d0';

    if (isset($config['colorFondo']) && preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string)$config['colorFondo'])) {
      $brandBg = (string)$config['colorFondo'];
    }
    if (isset($config['colorTexto']) && preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string)$config['colorTexto'])) {
      $brandAccent = (string)$config['colorTexto'];
    }
    if (isset($config['colorTextoSecundario']) && preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string)$config['colorTextoSecundario'])) {
      $brandMuted = (string)$config['colorTextoSecundario'];
    }
    if (isset($config['colorTextoHover']) && preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string)$config['colorTextoHover'])) {
      $brandHover = (string)$config['colorTextoHover'];
    }
  ?>
  
  <!-- Estilos personalizados -->
  <style>
    :root {
      --brand-bg: <?=$brandBg?>;
      --brand-accent: <?=$brandAccent?>;
      --brand-muted: <?=$brandMuted?>;
      --brand-hover: <?=$brandHover?>;
      --brand-panel: #141414;
      --brand-border: rgba(203,160,72,.35);
    }

    body {
      font-family: "Segoe UI", Tahoma, Arial, sans-serif;
    }

    .main-header.navbar {
      background: linear-gradient(90deg, #111 0%, var(--brand-bg) 65%, #111 100%) !important;
      border-bottom: 1px solid var(--brand-border);
    }

    .main-header .nav-link,
    .main-header .navbar-nav .nav-link,
    .main-header .navbar-nav .nav-link i {
      color: var(--brand-accent) !important;
    }

    .main-header .nav-link:hover,
    .main-header .navbar-nav .nav-link:hover,
    .main-header .navbar-nav .nav-link:hover i {
      color: var(--brand-hover) !important;
    }

    .main-sidebar {
      background: linear-gradient(180deg, #090909 0%, #121212 55%, #0a0a0a 100%) !important;
      border-right: 1px solid var(--brand-border);
    }

    .brand-link {
      border-bottom: 1px solid var(--brand-border) !important;
    }

    .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link {
      color: var(--brand-muted) !important;
      border-radius: .35rem;
      margin: 0 .25rem .15rem;
    }

    .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active,
    .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link:hover,
    .sidebar-dark-primary .nav-treeview > .nav-item > .nav-link:hover {
      background: linear-gradient(90deg, rgba(203,160,72,.20), rgba(203,160,72,.06)) !important;
      color: var(--brand-hover) !important;
      box-shadow: inset 3px 0 0 var(--brand-accent);
    }

    .sidebar-dark-primary .nav-sidebar .nav-treeview > .nav-item > .nav-link {
      color: #c6c6c6 !important;
    }

    .content-wrapper,
    .main-footer {
      background: #f8f8f8;
    }

    .btn-primary,
    .btn-primary:focus,
    .btn-primary:active {
      background-color: var(--brand-accent) !important;
      border-color: var(--brand-accent) !important;
      color: #111 !important;
      box-shadow: none !important;
    }

    .btn-primary:hover {
      filter: brightness(1.05);
      color: #000 !important;
    }

    .card-primary:not(.card-outline) > .card-header,
    .card-outline.card-primary {
      border-color: var(--brand-accent) !important;
    }

    .card-primary:not(.card-outline) > .card-header {
      background: linear-gradient(90deg, #151515, #262626) !important;
      color: var(--brand-accent) !important;
    }

    /* Mejorar visualización de subitems en sidebar */
    .nav-treeview > .nav-item > .nav-link {
      padding-left: 2rem;
    }
    .nav-treeview > .nav-item > .nav-link p {
      font-size: 0.9rem;
    }
    .nav-treeview > .nav-item > .nav-link:hover {
      background-color: rgba(255,255,255,.05);
    }
    .nav-treeview > .nav-item > .nav-link .nav-icon {
      font-size: 0.85rem;
      margin-left: 0.25rem;
    }
    /* Logo en sidebar - más grande y centrado */
    .brand-link {
      display: block;
      padding: 1rem 0.5rem;
      border-bottom: 1px solid rgba(255,255,255,.1);
      min-height: 70px;
    }
    .main-sidebar {
      height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .main-sidebar .brand-link {
      flex: 0 0 auto;
    }
    .main-sidebar .sidebar {
      flex: 1 1 auto;
      min-height: 0;
      overflow-y: auto;
      overflow-x: hidden;
      padding-bottom: 2.5rem;
    }
    .main-sidebar .nav-sidebar {
      padding-bottom: 1.5rem;
    }
    /* Menú de usuario en navbar */
    .dropdown-menu-lg {
      min-width: 280px;
    }
    .dropdown-item.dropdown-footer {
      border-radius: 0 0 0.25rem 0.25rem;
    }
    .dropdown-item.dropdown-footer:hover {
      background-color: #c82333 !important;
    }

    /* Colores personalizados para iconos */
    .text-teal { color: #20c997 !important; }
    .text-cyan { color: #17a2b8 !important; }
    .text-yellow { color: #ffc107 !important; }
    .text-orange { color: #fd7e14 !important; }
    .text-purple { color: #6f42c1 !important; }
    .text-indigo { color: #6610f2 !important; }

    .progress-bar {
      width: 0;
      animation: progress 1.5s ease-in-out forwards;
    }

    .progress-bar .title {
      opacity: 0;
      animation: show 0.35s forwards ease-in-out 0.5s;
    }

    @keyframes progress {
      from {
        width: 0;
      }
      to {
        width: 100%;
      }
    }

    @keyframes show {
      from {
        opacity: 0;
      }
      to {
        opacity: 1;
      }
    }
  </style>
</head>

<script src="js/main.js"></script>




<link rel="stylesheet" href="plugins/dropzone/min/dropzone.min.css" type="text/css" />
<script src="plugins/dropzone/min/dropzone.min.js"></script>
<link rel="stylesheet" href="plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css">

<link rel="stylesheet" href="plugins/sweetalert2/sweetalert2.min.css">
<script src="plugins/sweetalert2/sweetalert2.all.min.js"></script>




<?php
  $archivoNormBody = strtolower(pathinfo((string)($archivo_actual ?? ''), PATHINFO_FILENAME));
  $bodyCajeroClass = ($archivoNormBody === 'cajero') ? ' sidebar-collapse cajero-compact' : '';
?>
<body class="hold-transition sidebar-mini layout-fixed<?=$bodyCajeroClass?>">
<div class="wrapper">
