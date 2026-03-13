<?php include('includes.php');

// Procesar actualización del cliente
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['telefono'])){
    $idCliente = intval($_POST['idCliente']);
    $ctaCte = isset($_POST['ctaCte']) ? 1 : 0;
    
    $data = [
        'nombre' => $_POST['nombre'],
        'telefono' => $_POST['telefono'],
        'direccion' => $_POST['direccion'],
        'idMetodoPago' => $_POST['idMetodoPago'],
        'ctaCte' => $ctaCte
    ];
    
    $resul = insertarOActualizar($data, 'clientes', 'idCliente', $idCliente);
    
    if($resul){
        alertarNew("Actualización Correcta", "Cliente actualizado correctamente", "success");
        redireccionarLento('cliente?idCliente=' . $idCliente);
        exit();
    }
}

// Obtener datos del cliente
if (isset($_GET['idCliente'])) {
    $idCliente = intval($_GET['idCliente']);
} else {
    alertarNew('Error', 'Debe especificar un cliente', 'danger');
    redireccionarLento('clientes');
    exit();
}

$dato = get('clientes', $idCliente, 'idCliente');

if (count($dato) != 1) {
    alertarNew('Error', 'Cliente no encontrado', 'danger');
    redireccionarLento('clientes');
    exit();
}

$cliente = $dato[0];

// Obtener estadísticas del cliente si tiene cuenta corriente
$estadisticas = [];
if ($cliente['ctaCte'] == 1) {
    $movimientos = get('ctaCte', $idCliente, 'idCliente');
    if ($movimientos && $movimientos != 'false') {
        $totalDebe = 0;
        $totalHaber = 0;
        foreach ($movimientos as $mov) {
            $totalDebe += (float)$mov['debe'];
            $totalHaber += (float)$mov['haber'];
        }
        $estadisticas = [
            'movimientos' => count($movimientos),
            'totalDebe' => $totalDebe,
            'totalHaber' => $totalHaber,
            'saldo' => $totalHaber - $totalDebe
        ];
    }
}

?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Detalle de Cliente | Somelier Meats</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
  
  <style>
    .info-box {
      min-height: 90px;
      background: #fff;
      border-radius: 4px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
      margin-bottom: 15px;
    }
    
    .info-box-icon {
      border-radius: 4px 0 0 4px;
      display: block;
      float: left;
      height: 90px;
      width: 90px;
      text-align: center;
      font-size: 45px;
      line-height: 90px;
      background: rgba(0,0,0,0.2);
    }
    
    .info-box-content {
      padding: 5px 10px;
      margin-left: 90px;
    }
    
    .info-box-text {
      text-transform: uppercase;
      font-weight: bold;
      font-size: 12px;
    }
    
    .info-box-number {
      display: block;
      font-weight: bold;
      font-size: 24px;
    }
    
    .bg-green { background-color: #00a65a !important; color: white; }
    .bg-red { background-color: #dd4b39 !important; color: white; }
    .bg-blue { background-color: #3c8dbc !important; color: white; }
    .bg-yellow { background-color: #f39c12 !important; color: white; }
    .bg-aqua { background-color: #00c0ef !important; color: white; }
    
    .client-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      border-radius: 4px 4px 0 0;
      margin-bottom: 0;
    }
    
    .client-header h3 {
      margin: 0;
      font-size: 24px;
    }
    
    .client-header .client-info {
      margin-top: 5px;
      opacity: 0.9;
      font-size: 14px;
    }
    
    .form-group label {
      font-weight: 600;
      color: #555;
    }
    
    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    
    .btn-save {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
      padding: 10px 30px;
      font-weight: 600;
      transition: all 0.3s;
    }
    
    .btn-save:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
      color: white;
    }
    
    .btn-back {
      background: #6c757d;
      border: none;
      color: white;
      padding: 10px 30px;
      font-weight: 600;
      transition: all 0.3s;
    }
    
    .btn-back:hover {
      background: #5a6268;
      color: white;
      transform: translateY(-2px);
    }
    
    .badge-status {
      font-size: 12px;
      padding: 5px 10px;
      border-radius: 12px;
    }
    
    .section-title {
      font-size: 18px;
      font-weight: 600;
      color: #333;
      margin-bottom: 15px;
      padding-bottom: 10px;
      border-bottom: 2px solid #667eea;
    }
    
    .card {
      box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
      border: none;
    }
  </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include('inc/nav.php'); ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>
        <i class="fa fa-user"></i> Detalle de Cliente
        <small>Información y configuración</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="index"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li><a href="clientes"><i class="fa fa-users"></i> Clientes</a></li>
        <li class="active">Detalle</li>
      </ol>
    </section>

    <section class="content">
      <div class="row">
        <div class="col-md-12">
          <!-- Client Header Card -->
          <div class="box">
            <div class="client-header">
              <h3><i class="fa fa-user"></i> <?= htmlspecialchars($cliente['nombre']) ?></h3>
              <div class="client-info">
                <i class="fa fa-phone"></i> <?= htmlspecialchars($cliente['telefono']) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
                <i class="fa fa-map-marker"></i> <?= htmlspecialchars($cliente['direccion']) ?>
                <?php if ($cliente['ctaCte'] == 1): ?>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <span class="badge badge-status" style="background: #00c0ef;">
                    <i class="fa fa-credit-card"></i> Cuenta Corriente Activa
                  </span>
                <?php endif; ?>
              </div>
            </div>
            
            <!-- Statistics Boxes (only if ctaCte is active) -->
            <?php if ($cliente['ctaCte'] == 1 && !empty($estadisticas)): ?>
            <div class="box-body">
              <div class="row">
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-list"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Movimientos</span>
                      <span class="info-box-number"><?= $estadisticas['movimientos'] ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-red"><i class="fa fa-arrow-down"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Total Debe</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['totalDebe'], 2) ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-arrow-up"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Total Haber</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['totalHaber'], 2) ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon <?= $estadisticas['saldo'] >= 0 ? 'bg-green' : 'bg-yellow' ?>">
                      <i class="fa fa-balance-scale"></i>
                    </span>
                    <div class="info-box-content">
                      <span class="info-box-text">Saldo Actual</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['saldo'], 2) ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="row">
        <!-- Client Information Form -->
        <div class="col-md-8">
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-edit"></i> Información del Cliente</h3>
            </div>
            
            <form method="post" id="formu1">
              <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
              
              <div class="box-body">
                <div class="form-group">
                  <label><i class="fa fa-user"></i> Nombre Completo</label>
                  <input type="text" class="form-control" placeholder="Ingrese el nombre completo" 
                         name="nombre" value="<?= htmlspecialchars($cliente['nombre']) ?>" required>
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-phone"></i> Teléfono</label>
                  <input type="text" class="form-control" placeholder="Ingrese el teléfono" 
                         name="telefono" value="<?= htmlspecialchars($cliente['telefono']) ?>" required>
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-map-marker"></i> Dirección</label>
                  <input type="text" class="form-control" placeholder="Ingrese la dirección" 
                         name="direccion" value="<?= htmlspecialchars($cliente['direccion']) ?>">
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-credit-card"></i> Método de Pago</label>
                  <select name="idMetodoPago" class="form-control" required>
                    <?php
                    $metodosPago = get('metodos_pago');
                    foreach ($metodosPago as $metodoPago) {
                        $selected = ($metodoPago['idMetodoPago'] == $cliente['idMetodoPago']) ? 'selected' : '';
                        ?>
                        <option value="<?= $metodoPago['idMetodoPago'] ?>" <?= $selected ?>>
                          <?= htmlspecialchars($metodoPago['nombre']) ?>
                        </option>
                        <?php
                    }
                    ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="ctaCte" value="1" 
                             <?= $cliente['ctaCte'] ? 'checked' : '' ?>>
                      <strong>Habilitar Cuenta Corriente</strong>
                      <small class="text-muted">(Permite registrar debe/haber)</small>
                    </label>
                  </div>
                </div>
              </div>
              
              <div class="box-footer">
                <a href="clientes" class="btn btn-back">
                  <i class="fa fa-arrow-left"></i> Volver a Clientes
                </a>
                <button type="button" onclick="validarYGuardar()" class="btn btn-save pull-right">
                  <i class="fa fa-save"></i> Guardar Cambios
                </button>
              </div>
            </form>
          </div>
        </div>
        
        <!-- Quick Actions Panel -->
        <div class="col-md-4">
          <div class="box box-success">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-flash"></i> Acciones Rápidas</h3>
            </div>
            <div class="box-body">
              <?php if ($cliente['ctaCte'] == 1): ?>
                <a href="ctaCte?idCliente=<?= $idCliente ?>" class="btn btn-success btn-block btn-lg" style="margin-bottom: 10px;">
                  <i class="fa fa-credit-card"></i> Ver Cuenta Corriente
                </a>
              <?php else: ?>
                <div class="alert alert-info">
                  <i class="fa fa-info-circle"></i> 
                  La cuenta corriente está deshabilitada para este cliente.
                </div>
              <?php endif; ?>
              
              <a href="clientes" class="btn btn-default btn-block">
                <i class="fa fa-users"></i> Todos los Clientes
              </a>
              
              <hr>
              
              <div class="info">
                <p><strong><i class="fa fa-calendar"></i> Fecha de Alta:</strong><br>
                <?= isset($cliente['fechaAlta']) ? date('d/m/Y', strtotime($cliente['fechaAlta'])) : 'No registrada' ?>
                </p>
                
                <p><strong><i class="fa fa-hashtag"></i> ID Cliente:</strong><br>
                #<?= $idCliente ?>
                </p>
                
                <p><strong><i class="fa fa-info-circle"></i> Estado:</strong><br>
                <?php if ($cliente['ctaCte'] == 1): ?>
                  <span class="label label-success">Cuenta Corriente Activa</span>
                <?php else: ?>
                  <span class="label label-default">Sin Cuenta Corriente</span>
                <?php endif; ?>
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  }

?>

<style>
  .info-box {
    min-height: 90px;
    background: #fff;
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
    margin-bottom: 15px;
  }
  
  .info-box-icon {
    border-radius: 4px 0 0 4px;
    display: block;
    float: left;
    height: 90px;
    width: 90px;
    text-align: center;
    font-size: 45px;
    line-height: 90px;
    background: rgba(0,0,0,0.2);
  }
  
  .info-box-content {
    padding: 5px 10px;
    margin-left: 90px;
  }
  
  .info-box-text {
    text-transform: uppercase;
    font-weight: bold;
    font-size: 12px;
  }
  
  .info-box-number {
    display: block;
    font-weight: bold;
    font-size: 24px;
  }
  
  .bg-green { background-color: #00a65a !important; color: white; }
  .bg-red { background-color: #dd4b39 !important; color: white; }
  .bg-blue { background-color: #3c8dbc !important; color: white; }
  .bg-yellow { background-color: #f39c12 !important; color: white; }
  .bg-aqua { background-color: #00c0ef !important; color: white; }
  
  .client-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 4px 4px 0 0;
    margin-bottom: 0;
  }
  
  .client-header h3 {
    margin: 0;
    font-size: 24px;
  }
  
  .client-header .client-info {
    margin-top: 5px;
    opacity: 0.9;
    font-size: 14px;
  }
  
  .form-group label {
    font-weight: 600;
    color: #555;
  }
  
  .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
  }
  
  .btn-save {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    padding: 10px 30px;
    font-weight: 600;
    transition: all 0.3s;
  }
  
  .btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    color: white;
  }
  
  .btn-back {
    background: #6c757d;
    border: none;
    color: white;
    padding: 10px 30px;
    font-weight: 600;
    transition: all 0.3s;
  }
  
  .btn-back:hover {
    background: #5a6268;
    color: white;
    transform: translateY(-2px);
  }
  
  .badge-status {
    font-size: 12px;
    padding: 5px 10px;
    border-radius: 12px;
  }
  
  .section-title {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #667eea;
  }
  
  .box {
    box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
    border: none;
  }
</style>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fa fa-user"></i> Detalle de Cliente</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="clientes">Clientes</a></li>
            <li class="breadcrumb-item active">Detalle</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <!-- /.content-header -->

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-12">
          <!-- Client Header Card -->
          <div class="box">
            <div class="client-header">
              <h3><i class="fa fa-user"></i> <?= htmlspecialchars($cliente['nombre']) ?></h3>
              <div class="client-info">
                <i class="fa fa-phone"></i> <?= htmlspecialchars($cliente['telefono']) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
                <i class="fa fa-map-marker"></i> <?= htmlspecialchars($cliente['direccion']) ?>
                <?php if ($cliente['ctaCte'] == 1): ?>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <span class="badge badge-status" style="background: #00c0ef;">
                    <i class="fa fa-credit-card"></i> Cuenta Corriente Activa
                  </span>
                <?php endif; ?>
              </div>
            </div>
            
            <!-- Statistics Boxes (only if ctaCte is active) -->
            <?php if ($cliente['ctaCte'] == 1 && !empty($estadisticas)): ?>
            <div class="box-body">
              <div class="row">
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-list"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Movimientos</span>
                      <span class="info-box-number"><?= $estadisticas['movimientos'] ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-red"><i class="fa fa-arrow-down"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Total Debe</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['totalDebe'], 2) ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-arrow-up"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Total Haber</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['totalHaber'], 2) ?></span>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-3 col-sm-6 col-xs-12">
                  <div class="info-box">
                    <span class="info-box-icon <?= $estadisticas['saldo'] >= 0 ? 'bg-green' : 'bg-yellow' ?>">
                      <i class="fa fa-balance-scale"></i>
                    </span>
                    <div class="info-box-content">
                      <span class="info-box-text">Saldo Actual</span>
                      <span class="info-box-number">$<?= number_format($estadisticas['saldo'], 2) ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="row">
        <!-- Client Information Form -->
        <div class="col-md-8">
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-edit"></i> Información del Cliente</h3>
            </div>
            
            <form method="post" id="formu1">
              <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
              
              <div class="box-body">
                <div class="form-group">
                  <label><i class="fa fa-user"></i> Nombre Completo</label>
                  <input type="text" class="form-control" placeholder="Ingrese el nombre completo" 
                         name="nombre" value="<?= htmlspecialchars($cliente['nombre']) ?>" required>
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-phone"></i> Teléfono</label>
                  <input type="text" class="form-control" placeholder="Ingrese el teléfono" 
                         name="telefono" value="<?= htmlspecialchars($cliente['telefono']) ?>" required>
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-map-marker"></i> Dirección</label>
                  <input type="text" class="form-control" placeholder="Ingrese la dirección" 
                         name="direccion" value="<?= htmlspecialchars($cliente['direccion']) ?>">
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-credit-card"></i> Método de Pago</label>
                  <select name="idMetodoPago" class="form-control" required>
                    <?php
                    $metodosPago = get('metodos_pago');
                    foreach ($metodosPago as $metodoPago) {
                        $selected = ($metodoPago['idMetodoPago'] == $cliente['idMetodoPago']) ? 'selected' : '';
                        ?>
                        <option value="<?= $metodoPago['idMetodoPago'] ?>" <?= $selected ?>>
                          <?= htmlspecialchars($metodoPago['nombre']) ?>
                        </option>
                        <?php
                    }
                    ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="ctaCte" value="1" 
                             <?= $cliente['ctaCte'] ? 'checked' : '' ?>>
                      <strong>Habilitar Cuenta Corriente</strong>
                      <small class="text-muted">(Permite registrar debe/haber)</small>
                    </label>
                  </div>
                </div>
              </div>
              
              <div class="box-footer">
                <a href="clientes" class="btn btn-back">
                  <i class="fa fa-arrow-left"></i> Volver a Clientes
                </a>
                <button type="button" onclick="validarYGuardar()" class="btn btn-save pull-right">
                  <i class="fa fa-save"></i> Guardar Cambios
                </button>
              </div>
            </form>
          </div>
        </div>
        
        <!-- Quick Actions Panel -->
        <div class="col-md-4">
          <div class="box box-success">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-flash"></i> Acciones Rápidas</h3>
            </div>
            <div class="box-body">
              <?php if ($cliente['ctaCte'] == 1): ?>
                <a href="ctaCte?idCliente=<?= $idCliente ?>" class="btn btn-success btn-block btn-lg" style="margin-bottom: 10px;">
                  <i class="fa fa-credit-card"></i> Ver Cuenta Corriente
                </a>
              <?php else: ?>
                <div class="alert alert-info">
                  <i class="fa fa-info-circle"></i> 
                  La cuenta corriente está deshabilitada para este cliente.
                </div>
              <?php endif; ?>
              
              <a href="clientes" class="btn btn-default btn-block">
                <i class="fa fa-users"></i> Todos los Clientes
              </a>
              
              <hr>
              
              <div class="info">
                <p><strong><i class="fa fa-calendar"></i> Fecha de Alta:</strong><br>
                <?= isset($cliente['fechaAlta']) ? date('d/m/Y', strtotime($cliente['fechaAlta'])) : 'No registrada' ?>
                </p>
                
                <p><strong><i class="fa fa-hashtag"></i> ID Cliente:</strong><br>
                #<?= $idCliente ?>
                </p>
                
                <p><strong><i class="fa fa-info-circle"></i> Estado:</strong><br>
                <?php if ($cliente['ctaCte'] == 1): ?>
                  <span class="label label-success">Cuenta Corriente Activa</span>
                <?php else: ?>
                  <span class="label label-default">Sin Cuenta Corriente</span>
                <?php endif; ?>
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- /.content -->
</div>

<?php include('inc/footer.php'); ?>

<script>
function validarYGuardar() {
    const nombre = document.querySelector('input[name="nombre"]').value.trim();
    const telefono = document.querySelector('input[name="telefono"]').value.trim();
    
    if (nombre === '') {
        alert('Por favor, ingrese el nombre del cliente.');
        return false;
    }
    
    if (telefono === '') {
        alert('Por favor, ingrese el teléfono del cliente.');
        return false;
    }
    
    if (confirm('¿Está seguro de guardar los cambios?')) {
        document.getElementById('formu1').submit();
    }
}
</script>
</div>

<script>
function validarYGuardar() {
    const nombre = document.querySelector('input[name="nombre"]').value.trim();
    const telefono = document.querySelector('input[name="telefono"]').value.trim();
    
    if (nombre === '') {
        alert('Por favor, ingrese el nombre del cliente.');
        return false;
    }
    
    if (telefono === '') {
        alert('Por favor, ingrese el teléfono del cliente.');
        return false;
    }
    
    if (confirm('¿Está seguro de guardar los cambios?')) {
        document.getElementById('formu1').submit();
    }
}
</script>
</body>
</html>