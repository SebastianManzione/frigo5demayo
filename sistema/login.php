<?php

 require('clases/config.php');
  require('clases/functions.php');
 require('clases/usuario.php');
$config=getconfig();

 ?>

<!DOCTYPE html>
<html lang="en">
<head>

<script src="js/sweetalert2.all.min.js"></script> 

<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css
" rel="stylesheet">

<module src="js/main.js"></script>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=$config['nombre_empresa'];?></title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- icheck bootstrap -->
  <link rel="stylesheet" href="plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <style>
    :root {
      --brand-bg: #0b0b0b;
      --brand-accent: #cba048;
      --brand-hover: #f5f0d0;
      --brand-border: rgba(203,160,72,.35);
      --brand-panel: #151515;
    }

    body.login-page {
      background:
        radial-gradient(circle at 20% 18%, rgba(203,160,72,.18), transparent 36%),
        radial-gradient(circle at 85% 75%, rgba(203,160,72,.10), transparent 38%),
        #090909;
    }

    .login-box .card {
      background: linear-gradient(180deg, #161616, #101010);
      border: 1px solid var(--brand-border);
      box-shadow: 0 18px 38px rgba(0,0,0,.45);
    }

    .login-box .card-header {
      border-bottom: 1px solid var(--brand-border);
      color: var(--brand-accent);
    }

    .login-logo-img {
      max-width: 230px;
      max-height: 110px;
      width: auto;
      height: auto;
      object-fit: contain;
      display: inline-block;
      margin-bottom: .35rem;
    }

    .login-box .form-control,
    .login-box .input-group-text {
      background: #222;
      border-color: #3a3a3a;
      color: #f0f0f0;
    }

    .login-box .form-control:focus {
      border-color: var(--brand-accent);
      box-shadow: 0 0 0 .2rem rgba(203,160,72,.18);
    }

    .login-box .btn-primary,
    .login-box .btn-primary:focus,
    .login-box .btn-primary:active {
      background-color: var(--brand-accent) !important;
      border-color: var(--brand-accent) !important;
      color: #111 !important;
      font-weight: 700;
      box-shadow: none !important;
    }

    .login-box .btn-primary:hover {
      color: #000 !important;
      filter: brightness(1.06);
    }
  </style>
</head>


<body class="hold-transition login-page">
<div class="login-box">
  <!-- /.login-logo -->
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <div>
        <img src="img/logo.png?ts=<?=time()?>" alt="Logo" class="login-logo-img">
      </div>
      <a class="h1"><b><?=$config['nombre_empresa'];?></b></a>
    </div>
    <div class="card-body">

<?php if ( isset($_POST['usuario'])&& isset( $_POST['clave'])) {
 
  if(login($_POST['usuario'],md5($_POST['clave']))){
  alertar("Bienvenido a {".$config['nombre_empresa']."} ".$_POST["usuario"],"success");

  $rolLogin = (int)($_SESSION['login']['rol'] ?? 0);
  if ($rolLogin === 5) {
    redireccionarLento('cajero');
  } elseif ($rolLogin === 10) {
    redireccionarLento('caja_admin');
  } elseif ($rolLogin === 22) {
    redireccionarLento('panel_central');
  } else {
    redireccionarLento('index');
  }
  }
  else{
    alertar("Usuario o Contraseña incorrecots", "warning");
  }
} ?>
      <form action="" method="post">
        <div class="input-group mb-3">
          <input type="text" class="form-control" placeholder="Usuario" name="usuario">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-envelope"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" class="form-control" placeholder="Contraseña" name="clave" id="clave">
          <div class="input-group-append">
            <div class="input-group-text" onclick="mostrarContrasena()">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-8">
        
          </div>
          <!-- /.col -->
          <div class="col-4">
            <button type="submit" class="btn btn-primary btn-block">Login</button>
          </div>
          <!-- /.col -->
        </div>
      </form>

 
      <!-- /.social-auth-links -->

    </div>
    <!-- /.card-body -->
  </div>
  <!-- /.card -->
</div>
<!-- /.login-box -->

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

</body>
</html>
   <script type="text/javascript">
      function mostrarContrasena(){
      var tipo = document.getElementById("clave");
      if(tipo.type == "password"){
          tipo.type = "text";
      }else{
          tipo.type = "password";
      }
  }
    </script>