
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-flex align-items-center">
        <a href="index" class="nav-link py-0" title="<?=$config['nombre_empresa'] ?? 'Empresa'?>">
          <img src="img/logo.png?ts=<?=time()?>" alt="Logo" style="height: 32px; width: auto; max-width: 130px; object-fit: contain;">
        </a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="index" class="nav-link">Inicio</a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="estadisticas_clientes" class="nav-link">Estadísticas Clientes</a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="estadisticas_proveedores" class="nav-link">Estadísticas Proveedores</a>
      </li>
     
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <!-- User Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#" aria-expanded="false">
          <i class="far fa-user"></i>
          <span class="d-none d-md-inline ml-1"><?=$_SESSION['login']['nombre']?></span>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <span class="dropdown-item dropdown-header">
            <i class="fas fa-user-circle fa-2x"></i><br>
            <strong><?=$_SESSION['login']['nombre']?></strong><br>
            <small class="text-muted"><?=$_SESSION['login']['email'] ?? ''?></small>
          </span>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item">
            <i class="fas fa-user mr-2"></i> Mi Perfil
          </a>
          <a href="#" class="dropdown-item">
            <i class="fas fa-cog mr-2"></i> Configuración
          </a>
          <div class="dropdown-divider"></div>
          <a href="logout.php" class="dropdown-item dropdown-footer bg-danger text-white">
            <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
          </a>
        </div>
      </li>
    

    </ul>
  </nav>
  <!-- /.navbar -->
