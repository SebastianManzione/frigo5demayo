<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=$config['nombre_empresa'];?></title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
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
  
  <!-- Estilos personalizados -->
  <style>
    /* Mejorar visualización de subitems en sidebar */
    .nav-treeview > .nav-item > .nav-link {
      padding-left: 2rem;
    }
    .nav-treeview > .nav-item > .nav-link p {
      font-size: 0.9rem;
    }
    .nav-treeview > .nav-item > .nav-link:hover {
      background-color: rgba(255,255,255,.05);
    .nav-treeview > .nav-item > .nav-link .nav-icon {
      font-size: 0.85rem;
      margin-left: 0.25rem;
    }
    }
    /* Logo en sidebar - más grande y centrado */
    .brand-link {
      display: block;
      padding: 1rem 0.5rem;
      border-bottom: 1px solid rgba(255,255,255,.1);
      min-height: 70px;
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
  /* Colores personalizados para iconos */
  .text-teal { color: #20c997 !important; }
  .text-cyan { color: #17a2b8 !important; }
  .text-yellow { color: #ffc107 !important; }
  .text-orange { color: #fd7e14 !important; }
  .text-purple { color: #6f42c1 !important; }
  .text-indigo { color: #6610f2 !important; }
    }
  </style>
</head>

<script src="js/main.js
"></script>




<link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" type="text/css" />
<script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>
<link rel="stylesheet" href="plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>




<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
<style type="text/css">
         .progress-bar {
  width: 0;
  animation: progress 1.5s ease-in-out forwards;
  
  .title {
    opacity: 0;
    animation: show 0.35s forwards ease-in-out 0.5s;
  }
} 

@keyframes progress {
  from {
    width: 0;
  }
  to {
    width: 100%;
  }
} 
@keyframes show  {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}
</style>
