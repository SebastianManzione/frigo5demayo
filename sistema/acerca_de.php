<?php include('includes.php');

$tituloPage = 'Acerca de...';

// Info técnica del sistema
$phpVersion   = PHP_VERSION;
$mysqlVersion = '';
try {
    global $pdo;
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT VERSION() AS v");
        $row  = $stmt->fetch(PDO::FETCH_ASSOC);
        $mysqlVersion = $row['v'] ?? '';
    }
} catch (Exception $e) {
    $mysqlVersion = 'N/D';
}

$os          = PHP_OS;
$serverSw    = $_SERVER['SERVER_SOFTWARE'] ?? 'N/D';
$nombreEmp   = $config['nombre_empresa'] ?? 'Premium Sommelier Meats';
$anioActual  = date('Y');
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><?= htmlspecialchars($tituloPage) ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Acerca de...</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <!-- /.content-header -->

  <section class="content">
    <div class="container-fluid">
      <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-10">

          <!-- Caja estilo diálogo clásico -->
          <div class="acerca-dialog">

            <!-- Barra de título estilo Windows 9x/XP -->
            <div class="acerca-titlebar">
              <span class="acerca-titlebar-icon">
                <i class="fas fa-info-circle"></i>
              </span>
              <span class="acerca-titlebar-text">Acerca de <?= htmlspecialchars($nombreEmp) ?></span>
              <span class="acerca-titlebar-btns">
                <span class="acerca-btn-titwin">&#8212;</span>
                <span class="acerca-btn-titwin">&#9633;</span>
                <span class="acerca-btn-titwin acerca-btn-close">&#10005;</span>
              </span>
            </div>

            <!-- Cuerpo del diálogo -->
            <div class="acerca-body">

              <!-- Logo / ícono grande -->
              <div class="acerca-logo-wrap">
                <div class="acerca-logo-circle">
                  <i class="fas fa-store-alt acerca-logo-icon"></i>
                </div>
              </div>

              <!-- Nombre e info del sistema -->
              <div class="acerca-info">
                <div class="acerca-sistema-nombre"><?= htmlspecialchars($nombreEmp) ?></div>
                <div class="acerca-sistema-sub">Sistema de Gestión Comercial</div>
                <div class="acerca-version-badge">
                  <i class="fas fa-tag"></i> Versión 1.0
                </div>
              </div>

              <hr class="acerca-sep">

              <!-- Créditos -->
              <div class="acerca-creditos">
                <div class="acerca-creditos-linea">
                  <i class="fas fa-code acerca-ci"></i>
                  Desarrollado por <strong><a href="https://sistemanz.com.ar" target="_blank" rel="noopener">SisteMANZ</a></strong>
                </div>
                <div class="acerca-creditos-linea">
                  <i class="fas fa-copyright acerca-ci"></i>
                  Copyright &copy; 2020&ndash;<?= $anioActual ?> SisteMANZ. Todos los derechos reservados.
                </div>
                <div class="acerca-creditos-linea">
                  <i class="fas fa-envelope acerca-ci"></i>
                  <a href="https://sistemanz.com.ar" target="_blank" rel="noopener">sistemanz.com.ar</a>
                </div>
              </div>

              <hr class="acerca-sep">

              <!-- Info técnica -->
              <div class="acerca-tecnica">
                <div class="acerca-tec-titulo">Información del sistema</div>
                <table class="acerca-tec-tabla">
                  <tr>
                    <td><i class="fab fa-php acerca-ci"></i> PHP</td>
                    <td><?= htmlspecialchars($phpVersion) ?></td>
                  </tr>
                  <?php if ($mysqlVersion): ?>
                  <tr>
                    <td><i class="fas fa-database acerca-ci"></i> MySQL / MariaDB</td>
                    <td><?= htmlspecialchars($mysqlVersion) ?></td>
                  </tr>
                  <?php endif; ?>
                  <tr>
                    <td><i class="fas fa-server acerca-ci"></i> Servidor</td>
                    <td><?= htmlspecialchars($serverSw) ?></td>
                  </tr>
                  <tr>
                    <td><i class="fas fa-desktop acerca-ci"></i> Sistema operativo</td>
                    <td><?= htmlspecialchars($os) ?></td>
                  </tr>
                  <tr>
                    <td><i class="fas fa-calendar-alt acerca-ci"></i> Fecha del servidor</td>
                    <td><?= date('d/m/Y H:i:s') ?></td>
                  </tr>
                </table>
              </div>

              <hr class="acerca-sep">

              <!-- Botón Aceptar clásico -->
              <div class="acerca-footer-btns">
                <a href="javascript:history.back()" class="acerca-btn-aceptar">
                  <i class="fas fa-check"></i>&nbsp; Aceptar
                </a>
              </div>

            </div>
            <!-- /.acerca-body -->
          </div>
          <!-- /.acerca-dialog -->

        </div>
      </div>
    </div>
  </section>
</div>
<!-- /.content-wrapper -->

<style>
/* =====================================================
   ACERCA DE — Estilo diálogo clásico retro
   ===================================================== */
.acerca-dialog {
  background: #f0f0f0;
  border: 2px solid #7b7b7b;
  border-top-color: #dfdfdf;
  border-left-color: #dfdfdf;
  box-shadow: 3px 3px 8px rgba(0,0,0,.45), inset 1px 1px 0 #fff;
  font-family: "Segoe UI", Tahoma, Arial, sans-serif;
  font-size: 13px;
  color: #1a1a1a;
  user-select: none;
}

/* Barra de título */
.acerca-titlebar {
  background: linear-gradient(to right, #003082, #1466c8 60%, #003082);
  color: #fff;
  padding: 5px 6px;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .02em;
}
.acerca-titlebar-icon { font-size: 13px; }
.acerca-titlebar-text { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.acerca-titlebar-btns { display: flex; gap: 3px; }
.acerca-btn-titwin {
  display: inline-block;
  width: 18px; height: 16px;
  background: #c8c8c8;
  border: 1px solid #7b7b7b;
  border-top-color: #fff;
  border-left-color: #fff;
  font-size: 10px;
  line-height: 14px;
  text-align: center;
  color: #1a1a1a;
  cursor: default;
}
.acerca-btn-close { background: #c04040; color: #fff; }

/* Cuerpo */
.acerca-body {
  padding: 20px 24px 16px;
}

/* Logo */
.acerca-logo-wrap {
  display: flex;
  justify-content: center;
  margin-bottom: 14px;
}
.acerca-logo-circle {
  width: 72px; height: 72px;
  border-radius: 50%;
  background: linear-gradient(135deg, #003082 0%, #1466c8 100%);
  display: flex; align-items: center; justify-content: center;
  border: 3px solid #dfdfdf;
  box-shadow: 0 3px 10px rgba(0,0,90,.3);
}
.acerca-logo-icon {
  color: #fff;
  font-size: 32px;
}

/* Nombre */
.acerca-info { text-align: center; margin-bottom: 10px; }
.acerca-sistema-nombre {
  font-size: 19px;
  font-weight: 700;
  color: #003082;
  letter-spacing: -.01em;
}
.acerca-sistema-sub {
  font-size: 12px;
  color: #5a5a5a;
  margin-top: 2px;
}
.acerca-version-badge {
  display: inline-block;
  margin-top: 7px;
  background: #e8eef8;
  border: 1px solid #b0bcd8;
  color: #2255a0;
  border-radius: 10px;
  padding: 2px 12px;
  font-size: 12px;
  font-weight: 600;
}

/* Separador */
.acerca-sep {
  border: none;
  border-top: 1px solid #c0c0c0;
  margin: 12px 0;
}

/* Créditos */
.acerca-creditos { font-size: 13px; line-height: 1.9; }
.acerca-creditos-linea { display: flex; align-items: center; gap: 8px; }
.acerca-ci { width: 16px; text-align: center; color: #1466c8; }
.acerca-creditos a { color: #0046b0; text-decoration: none; }
.acerca-creditos a:hover { text-decoration: underline; }

/* Info técnica */
.acerca-tecnica { font-size: 12px; }
.acerca-tec-titulo {
  font-weight: 700;
  color: #444;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .06em;
  margin-bottom: 7px;
}
.acerca-tec-tabla { width: 100%; border-collapse: collapse; }
.acerca-tec-tabla tr td {
  padding: 3px 6px;
  border-bottom: 1px dotted #ddd;
}
.acerca-tec-tabla tr td:first-child {
  white-space: nowrap;
  color: #555;
  width: 45%;
  display: flex;
  align-items: center;
  gap: 6px;
}
.acerca-tec-tabla tr:last-child td { border-bottom: none; }

/* Botón Aceptar */
.acerca-footer-btns { text-align: center; padding-top: 4px; }
.acerca-btn-aceptar {
  display: inline-block;
  padding: 5px 26px;
  font-size: 13px;
  font-family: "Segoe UI", Tahoma, Arial, sans-serif;
  background: linear-gradient(to bottom, #f6f6f6 0%, #e0e0e0 100%);
  border: 2px solid #7b7b7b;
  border-top-color: #dfdfdf;
  border-left-color: #dfdfdf;
  color: #1a1a1a;
  text-decoration: none;
  box-shadow: 1px 1px 0 rgba(0,0,0,.15);
  cursor: pointer;
  transition: background .1s;
  font-weight: 600;
}
.acerca-btn-aceptar:hover {
  background: linear-gradient(to bottom, #e8f0ff 0%, #c8d8f8 100%);
  color: #003082;
  text-decoration: none;
  border-color: #1466c8;
}
.acerca-btn-aceptar:active {
  border-color: #7b7b7b;
  border-top-color: #7b7b7b;
  border-left-color: #7b7b7b;
  border-bottom-color: #dfdfdf;
  border-right-color: #dfdfdf;
  box-shadow: none;
}
</style>
