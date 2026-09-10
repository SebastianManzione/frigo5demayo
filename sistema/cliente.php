<?php 
include('includes.php');

function asegurarColumnasClienteFiscalPdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';

  // CUIT
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'cuitCliente'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN cuitCliente VARCHAR(20) NULL AFTER limiteSaldoDeudor");
  }

  // Razón Social
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'razonSocialCliente'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN razonSocialCliente VARCHAR(255) NULL AFTER cuitCliente");
  }

  // Condición IVA
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'idCondicionIvaCliente'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN idCondicionIvaCliente INT NULL AFTER razonSocialCliente");
  }

  // Tipo Documento
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'tipoDocCliente'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN tipoDocCliente INT NULL AFTER idCondicionIvaCliente");
  }

  // Número Documento
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'nroDocCliente'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN nroDocCliente VARCHAR(20) NULL AFTER tipoDocCliente");
  }

  $verificada = true;
}

asegurarColumnasClienteFiscalPdo();

function asegurarColumnaLimiteSaldoDeudorClientePdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'limiteSaldoDeudor'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN limiteSaldoDeudor DOUBLE NOT NULL DEFAULT 0 AFTER saldoCtaCte");
  }

  $verificada = true;
}

asegurarColumnaLimiteSaldoDeudorClientePdo();

function asegurarColumnaActivoClientePdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'activo'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER fechaAlta");
  }

  $verificada = true;
}

asegurarColumnaActivoClientePdo();

function asegurarColumnaTipoCtaCteClientePdo(): void {
  static $verificada = false;
  if ($verificada) {
    return;
  }

  require __DIR__ . '/clases/conexion.php';
  $stmt = $pdo->query("SHOW COLUMNS FROM clientes LIKE 'tipoCtaCte'");
  if ($stmt && $stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN tipoCtaCte VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER ctaCte");
  }

  $verificada = true;
}

asegurarColumnaTipoCtaCteClientePdo();

require_once __DIR__ . '/clases/cliente_ops.php';

// Desactivar / reactivar cliente (soft-delete)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'toggle_activo') {
    try {
        $idCliente = intval($_POST['idCliente'] ?? 0);
        $activo = isset($_POST['activo']) ? (intval($_POST['activo']) ? 1 : 0) : 0;
        if ($idCliente <= 0) {
            throw new Exception('Cliente inválido');
        }

        $resul = insertarOActualizar(['activo' => $activo], 'clientes', 'idCliente', $idCliente);
        if ($resul) {
            if ($activo === 1) {
                alertarNew("Cliente reactivado", "El cliente volvió a estar disponible para ventas y búsquedas.", "success");
                redireccionarLento('cliente?idCliente=' . $idCliente);
            } else {
                alertarNew("Cliente desactivado", "El cliente ya no aparecerá en caja ni en búsquedas. El historial se conserva.", "success");
                redireccionarLento('clientes');
            }
            exit();
        }
        alertarNew("Error", "No se pudo cambiar el estado del cliente", "error");
    } catch (Exception $e) {
        alertarNew("Error", "Error al cambiar estado: " . $e->getMessage(), "error");
    }
}

// Eliminación definitiva (p.ej. duplicados sin historial)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_definitivo') {
    try {
        $idCliente = intval($_POST['idCliente'] ?? 0);
        eliminarClienteDefinitivo($idCliente);
        alertarNew("Cliente eliminado", "El cliente #{$idCliente} se eliminó definitivamente.", "success");
        redireccionarLento('clientes');
        exit();
    } catch (Exception $e) {
        alertarNew("No se pudo eliminar", $e->getMessage(), "error");
        $idRedirect = intval($_POST['idCliente'] ?? 0);
        if ($idRedirect > 0) {
            redireccionarLento('cliente?idCliente=' . $idRedirect);
        } else {
            redireccionarLento('clientes');
        }
        exit();
    }
}

// Procesar actualización del cliente
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['telefono'])){
    try {
        $idCliente = intval($_POST['idCliente']);
        $idMetodoPago = intval($_POST['idMetodoPago']);
        $ctaCte = isset($_POST['ctaCte']) ? 1 : 0;
        $tipoCtaCte = isset($_POST['tipoCtaCte']) && in_array($_POST['tipoCtaCte'], ['normal', 'reparto'], true) ? $_POST['tipoCtaCte'] : 'normal';
        $activo = isset($_POST['activo']) ? 1 : 0;
    $limiteSaldoDeudor = isset($_POST['limiteSaldoDeudor']) ? round((float)str_replace(',', '.', (string)$_POST['limiteSaldoDeudor']), 2) : 0;
    if ($limiteSaldoDeudor < 0) {
      $limiteSaldoDeudor = 0;
    }
    if ($ctaCte !== 1) {
      $limiteSaldoDeudor = 0;
      $tipoCtaCte = 'normal';
    }
        
        $data = [
            'nombre'        => $_POST['nombre'],
            'telefono'      => $_POST['telefono'],
            'direccion'     => $_POST['direccion'],
          'idMetodoPago'  => $idMetodoPago,
            'idListaPrecio' => !empty($_POST['idListaPrecio']) ? intval($_POST['idListaPrecio']) : null,
            'ctaCte'        => $ctaCte,
            'tipoCtaCte'    => $tipoCtaCte,
            'activo'        => $activo,
      'limiteSaldoDeudor' => $limiteSaldoDeudor,
      'cuitCliente'       => !empty($_POST['cuitCliente']) ? trim($_POST['cuitCliente']) : null,
      'razonSocialCliente' => !empty($_POST['razonSocialCliente']) ? trim($_POST['razonSocialCliente']) : null,
      'idCondicionIvaCliente' => !empty($_POST['idCondicionIvaCliente']) ? intval($_POST['idCondicionIvaCliente']) : null,
        ];
        
        $resul = insertarOActualizar($data, 'clientes', 'idCliente', $idCliente);
        
        if($resul){
            alertarNew("Actualización Correcta", "Cliente actualizado correctamente", "success");
            redireccionarLento('cliente?idCliente=' . $idCliente);
            exit();
        } else {
            alertarNew("Error", "No se pudo actualizar el cliente", "error");
        }
    } catch (Exception $e) {
        alertarNew("Error", "Error al actualizar: " . $e->getMessage(), "error");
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

try {
    $dato = get('clientes', $idCliente, 'idCliente');
    
    if (!$dato || !is_array($dato) || count($dato) != 1) {
        alertarNew('Error', 'Cliente no encontrado (ID: ' . $idCliente . ')', 'danger');
        redireccionarLento('clientes');
        exit();
    }
    
    $cliente = $dato[0];
    $clienteActivo = !isset($cliente['activo']) || (int)$cliente['activo'] === 1;
    $motivosBloqueoEliminar = motivosBloqueoEliminarCliente($idCliente);
    $puedeEliminarDefinitivo = empty($motivosBloqueoEliminar);

    // Posibles duplicados (mismo nombre, ignorando mayúsculas/espacios)
    $duplicados = [];
    try {
        $duplicados = consultar(
            [':id' => $idCliente, ':nombre' => trim((string)($cliente['nombre'] ?? ''))],
            "SELECT idCliente, nombre, telefono, direccion, ctaCte, saldoCtaCte, COALESCE(activo,1) AS activo
             FROM clientes
             WHERE idCliente <> :id
               AND LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre))
             ORDER BY idCliente ASC"
        ) ?: [];
    } catch (Throwable $e) {
        $duplicados = [];
    }

    $saldoCtaCteCliente = round((float)($cliente['saldoCtaCte'] ?? 0), 2);
    $limiteSaldoDeudorCliente = max(0, round((float)($cliente['limiteSaldoDeudor'] ?? 0), 2));
    $saldoNivelClase = 'label-success';
    $saldoNivelTexto = 'En rango';
    if ($limiteSaldoDeudorCliente > 0) {
      if ($saldoCtaCteCliente > $limiteSaldoDeudorCliente + 0.001) {
        $saldoNivelClase = 'label-danger';
        $saldoNivelTexto = 'Excedido';
      } elseif ($saldoCtaCteCliente >= ($limiteSaldoDeudorCliente * 0.85)) {
        $saldoNivelClase = 'label-warning';
        $saldoNivelTexto = 'Alto';
      }
    } else {
      $saldoNivelClase = 'label-primary';
      $saldoNivelTexto = 'Sin límite';
    }
    
    // Obtener estadísticas del cliente si tiene cuenta corriente
    $estadisticas = [];
    if (isset($cliente['ctaCte']) && $cliente['ctaCte'] == 1) {
        $movimientos = get('ctacte', $idCliente, 'idCliente');
        if ($movimientos && is_array($movimientos) && count($movimientos) > 0) {
            $totalDebe = 0;
            $totalHaber = 0;
            foreach ($movimientos as $mov) {
                $totalDebe += isset($mov['debe']) ? (float)$mov['debe'] : 0;
                $totalHaber += isset($mov['haber']) ? (float)$mov['haber'] : 0;
            }
            $estadisticas = [
                'movimientos' => count($movimientos),
                'totalDebe' => $totalDebe,
                'totalHaber' => $totalHaber,
                'saldo' => $totalHaber - $totalDebe
            ];
        }
    }
} catch (Exception $e) {
    alertarNew('Error', 'Error al cargar cliente: ' . $e->getMessage(), 'danger');
    redireccionarLento('clientes');
    exit();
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
                <i class="fa fa-phone"></i> <?= isset($cliente['telefono']) ? htmlspecialchars($cliente['telefono']) : 'Sin teléfono' ?> &nbsp;&nbsp;|&nbsp;&nbsp;
                <i class="fa fa-map-marker"></i> <?= isset($cliente['direccion']) ? htmlspecialchars($cliente['direccion']) : 'Sin dirección' ?>
                <?php if (!$clienteActivo): ?>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <span class="badge badge-status" style="background: #6c757d;">
                    <i class="fa fa-ban"></i> Cliente desactivado
                  </span>
                <?php endif; ?>
                <?php if (isset($cliente['ctaCte']) && $cliente['ctaCte'] == 1): 
                  $tipoCtaActual = ($cliente['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal';
                ?>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <?php if ($tipoCtaActual === 'reparto'): ?>
                    <span class="badge badge-status" style="background: #f59e0b; color: #1e293b;" title="Cuenta corriente de reparto (genera avisos y recordatorios diarios de deuda)">
                      <i class="fa fa-truck"></i> Cta. Cte. De Reparto
                    </span>
                  <?php else: ?>
                    <span class="badge badge-status" style="background: #0284c7;" title="Cuenta corriente normal (sin avisos diarios de deuda)">
                      <i class="fa fa-user"></i> Cta. Cte. Normal
                    </span>
                  <?php endif; ?>
                  &nbsp;&nbsp;
                  <span class="label <?= $saldoNivelClase ?>" style="font-size:11px;vertical-align:middle;">
                    <?= $saldoNivelTexto ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>
            
            <!-- Statistics Boxes (only if ctaCte is active) -->
            <?php if (isset($cliente['ctaCte']) && $cliente['ctaCte'] == 1 && !empty($estadisticas)): ?>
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
                         name="nombre" value="<?= isset($cliente['nombre']) ? htmlspecialchars($cliente['nombre']) : '' ?>" required>
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-phone"></i> Teléfono</label>
                  <input type="text" class="form-control" placeholder="Ingrese el teléfono" 
                         name="telefono" value="<?= isset($cliente['telefono']) ? htmlspecialchars($cliente['telefono']) : '' ?>">
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-map-marker"></i> Dirección</label>
                  <input type="text" class="form-control" placeholder="Ingrese la dirección" 
                         name="direccion" value="<?= isset($cliente['direccion']) ? htmlspecialchars($cliente['direccion']) : '' ?>">
                </div>
                
                <div class="form-group">
                  <label><i class="fa fa-credit-card"></i> Método de Pago</label>
                  <select id="idMetodoPago" name="idMetodoPago" class="form-control" required>
                    <?php
                    $metodosPago = get('metodos_pago');
                    if ($metodosPago && is_array($metodosPago)) {
                        foreach ($metodosPago as $metodoPago) {
                            $selected = (isset($cliente['idMetodoPago']) && $metodoPago['idMetodoPago'] == $cliente['idMetodoPago']) ? 'selected' : '';
                            ?>
                            <option value="<?= $metodoPago['idMetodoPago'] ?>" <?= $selected ?>>
                              <?= htmlspecialchars($metodoPago['nombre']) ?>
                            </option>
                            <?php
                        }
                    } else {
                        echo '<option value="">Error al cargar métodos de pago</option>';
                    }
                    ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <label><i class="fas fa-tags"></i> Lista de Precios Mayorista</label>
                  <select name="idListaPrecio" class="form-control">
                    <option value="">— Sin lista asignada (usa precio mayorista general) —</option>
                    <?php
                    $listasPrecios = getListasPrecios();
                    foreach ($listasPrecios as $lp):
                        if (!$lp['activo']) continue;
                        $sel = (isset($cliente['idListaPrecio']) && $cliente['idListaPrecio'] == $lp['idLista']) ? 'selected' : '';
                    ?>
                    <option value="<?= $lp['idLista'] ?>" <?= $sel ?>>
                      <?= htmlspecialchars($lp['nombre']) ?>
                      <?php if ((float)$lp['porcentajeBase'] != 0): ?>
                        (<?= $lp['porcentajeBase'] > 0 ? '+' : '' ?><?= number_format($lp['porcentajeBase'], 1) ?>%)
                      <?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                  <small class="form-text text-muted">Asigná una lista para que este cliente tenga precios mayoristas especiales.</small>
                </div>

                <div class="form-group">
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="ctaCte" id="ctaCte" value="1"
                             <?= (isset($cliente['ctaCte']) && $cliente['ctaCte']) ? 'checked' : '' ?>>
                      <strong>Habilitar Cuenta Corriente</strong>
                      <small class="text-muted">(Permite cobrar a cuenta en caja y registrar debe/haber)</small>
                    </label>
                  </div>
                  <small class="form-text text-muted">Independiente del método de pago preferido del cliente.</small>
                </div>

                <div class="form-group" id="grupo-tipo-ctacte" style="<?= (isset($cliente['ctaCte']) && $cliente['ctaCte']) ? '' : 'display:none;' ?>">
                  <label><i class="fa fa-tags"></i> Tipo de Cuenta Corriente</label>
                  <?php $tipoCtaVal = ($cliente['tipoCtaCte'] ?? 'normal') === 'reparto' ? 'reparto' : 'normal'; ?>
                  <select class="form-control" name="tipoCtaCte" id="tipoCtaCte">
                    <option value="normal" <?= $tipoCtaVal === 'normal' ? 'selected' : '' ?>>
                      🔵 Normal (Sin avisos diarios de deuda al chofer ni al cajero)
                    </option>
                    <option value="reparto" <?= $tipoCtaVal === 'reparto' ? 'selected' : '' ?>>
                      🚚 De Reparto (Con avisos y recordatorios diarios de deuda al chofer y cajero)
                    </option>
                  </select>
                  <small class="form-text text-muted">Las cuentas normales pueden operar y cobrarse normalmente, pero no generan avisos diarios de cobro.</small>
                </div>

                <div class="form-group">
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="activo" value="1" <?= $clienteActivo ? 'checked' : '' ?>>
                      <strong>Cliente activo</strong>
                      <small class="text-muted">(Si se desmarca, no aparecerá en caja ni en búsquedas; el historial se conserva)</small>
                    </label>
                  </div>
                </div>

                <div class="form-group">
                  <label><i class="fa fa-exclamation-triangle"></i> Límite de saldo deudor</label>
                  <input
                    type="number"
                    class="form-control"
                    name="limiteSaldoDeudor"
                    min="0"
                    step="0.01"
                    value="<?= number_format($limiteSaldoDeudorCliente, 2, '.', '') ?>"
                    <?= (isset($cliente['ctaCte']) && (int)$cliente['ctaCte'] === 1) ? '' : 'disabled' ?>
                  >
                  <small class="form-text text-muted">0 = sin límite. Si el saldo deudor supera este valor, en caja no se podrá cobrar a cuenta corriente.</small>
                </div>

                <?php if (isset($cliente['ctaCte']) && (int)$cliente['ctaCte'] === 1): ?>
                <div class="alert <?= $saldoNivelClase === 'label-danger' ? 'alert-danger' : ($saldoNivelClase === 'label-warning' ? 'alert-warning' : 'alert-success') ?>" style="margin-top:10px;">
                  <strong>Saldo deudor actual:</strong> $<?= number_format($saldoCtaCteCliente, 2) ?>
                  <?php if ($limiteSaldoDeudorCliente > 0): ?>
                    &nbsp;|&nbsp;
                    <strong>Límite:</strong> $<?= number_format($limiteSaldoDeudorCliente, 2) ?>
                  <?php else: ?>
                    &nbsp;|&nbsp;
                    <strong>Sin límite configurado</strong>
                  <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- DATOS FISCALES (para ARCA) -->
                <hr>
                <h5 style="margin-top: 15px; margin-bottom: 10px;"><i class="fa fa-file-invoice-dollar"></i> Datos Fiscales (para Emisión de Facturas)</h5>
                
                <div class="form-group">
                  <label>CUIT (11 dígitos)</label>
                  <input type="text" class="form-control" placeholder="ej: 20123456789" 
                         name="cuitCliente" value="<?= isset($cliente['cuitCliente']) ? htmlspecialchars($cliente['cuitCliente']) : '' ?>">
                  <small class="form-text text-muted">Dejar vacío si el cliente no tiene CUIT</small>
                </div>

                <div class="form-group">
                  <label>Razón Social</label>
                  <input type="text" class="form-control" placeholder="ej: Juan Pérez SRL" 
                         name="razonSocialCliente" value="<?= isset($cliente['razonSocialCliente']) ? htmlspecialchars($cliente['razonSocialCliente']) : '' ?>">
                  <small class="form-text text-muted">Nombre comercial o legal para emisión de facturas</small>
                </div>

                <div class="form-group">
                  <label>Condición Fiscal para IVA</label>
                  <select name="idCondicionIvaCliente" class="form-control">
                    <option value="">— Sin definir (será Consumidor Final) —</option>
                    <option value="1" <?= (isset($cliente['idCondicionIvaCliente']) && $cliente['idCondicionIvaCliente'] == 1) ? 'selected' : '' ?>>Responsable Inscripto (Factura A)</option>
                    <option value="2" <?= (isset($cliente['idCondicionIvaCliente']) && $cliente['idCondicionIvaCliente'] == 2) ? 'selected' : '' ?>>Responsable No Inscripto (Factura B)</option>
                    <option value="3" <?= (isset($cliente['idCondicionIvaCliente']) && $cliente['idCondicionIvaCliente'] == 3) ? 'selected' : '' ?>>No Responsable (Factura B)</option>
                    <option value="9" <?= (isset($cliente['idCondicionIvaCliente']) && $cliente['idCondicionIvaCliente'] == 9) ? 'selected' : '' ?>>Exento (Factura B)</option>
                  </select>
                  <small class="form-text text-muted"><strong>Sin CUIT:</strong> Factura B (consumidor final). <strong>Responsable Inscripto + CUIT:</strong> Factura A. El resto con CUIT: Factura B.</small>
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
              <?php if (isset($cliente['ctaCte']) && $cliente['ctaCte'] == 1): ?>
                <a href="ctaCte?idCliente=<?= $idCliente ?>" class="btn btn-success btn-block btn-lg" style="margin-bottom: 10px;">
                  <i class="fa fa-credit-card"></i> Ver Cuenta Corriente
                </a>
              <?php else: ?>
                <div class="alert alert-info">
                  <i class="fa fa-info-circle"></i> 
                  La cuenta corriente está deshabilitada para este cliente.
                </div>
              <?php endif; ?>

              <a href="cliente_precios?idCliente=<?= $idCliente ?>" class="btn btn-primary btn-block" style="margin-bottom: 10px;">
                <i class="fas fa-tags"></i> Precios por Producto (Cliente)
              </a>
              
              <a href="clientes" class="btn btn-default btn-block" style="margin-bottom: 10px;">
                <i class="fa fa-users"></i> Todos los Clientes
              </a>

              <?php if ($clienteActivo): ?>
                <form method="post" id="formDesactivarCliente" style="margin-bottom: 10px;"
                      onsubmit="return confirm('¿Desactivar este cliente?\n\nNo aparecerá en caja ni en búsquedas. El historial de ventas y cuenta corriente se conserva.');">
                  <input type="hidden" name="accion" value="toggle_activo">
                  <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                  <input type="hidden" name="activo" value="0">
                  <button type="submit" class="btn btn-warning btn-block">
                    <i class="fa fa-ban"></i> Desactivar
                  </button>
                </form>
              <?php else: ?>
                <form method="post" id="formReactivarCliente" style="margin-bottom: 10px;"
                      onsubmit="return confirm('¿Reactivar este cliente? Volverá a estar disponible en caja y búsquedas.');">
                  <input type="hidden" name="accion" value="toggle_activo">
                  <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                  <input type="hidden" name="activo" value="1">
                  <button type="submit" class="btn btn-success btn-block">
                    <i class="fa fa-undo"></i> Reactivar Cliente
                  </button>
                </form>
              <?php endif; ?>

              <?php if ($puedeEliminarDefinitivo): ?>
                <form method="post" style="margin-bottom: 10px;"
                      onsubmit="return confirm('¿ELIMINAR DEFINITIVAMENTE este cliente?\n\nEsta acción no se puede deshacer. Solo usalo para duplicados sin historial.');">
                  <input type="hidden" name="accion" value="eliminar_definitivo">
                  <input type="hidden" name="idCliente" value="<?= $idCliente ?>">
                  <button type="submit" class="btn btn-danger btn-block">
                    <i class="fa fa-trash"></i> Eliminar definitivamente
                  </button>
                </form>
              <?php else: ?>
                <div class="alert alert-warning" style="font-size: 12px; margin-bottom: 10px;">
                  <strong><i class="fa fa-lock"></i> No se puede borrar:</strong>
                  <ul style="margin: 6px 0 0 16px; padding: 0;">
                    <?php foreach ($motivosBloqueoEliminar as $motivo): ?>
                      <li><?= htmlspecialchars($motivo) ?></li>
                    <?php endforeach; ?>
                  </ul>
                  <small>Para esos casos usá <strong>Desactivar</strong>.</small>
                </div>
              <?php endif; ?>

              <?php if (!empty($duplicados)): ?>
                <div class="alert alert-danger" style="font-size: 12px; margin-bottom: 10px;">
                  <strong><i class="fa fa-copy"></i> Posibles duplicados (mismo nombre):</strong>
                  <ul style="margin: 6px 0 0 0; padding-left: 16px;">
                    <?php foreach ($duplicados as $dup): ?>
                      <li>
                        <a href="cliente?idCliente=<?= (int)$dup['idCliente'] ?>">
                          #<?= (int)$dup['idCliente'] ?> — <?= htmlspecialchars($dup['nombre']) ?>
                        </a>
                        <?php if ((int)($dup['activo'] ?? 1) !== 1): ?>
                          <span class="label label-default">Inactivo</span>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>
              
              <hr>
              
              <div class="info">
                <p><strong><i class="fa fa-calendar"></i> Fecha de Alta:</strong><br>
                <?= isset($cliente['fechaAlta']) ? date('d/m/Y', strtotime($cliente['fechaAlta'])) : 'No registrada' ?>
                </p>
                
                <p><strong><i class="fa fa-hashtag"></i> ID Cliente:</strong><br>
                #<?= $idCliente ?>
                </p>

                <p><strong><i class="fa fa-power-off"></i> Disponibilidad:</strong><br>
                <?php if ($clienteActivo): ?>
                  <span class="label label-success">Activo</span>
                <?php else: ?>
                  <span class="label label-default">Desactivado</span>
                <?php endif; ?>
                </p>
                
                <p><strong><i class="fa fa-info-circle"></i> Estado:</strong><br>
                <?php if (isset($cliente['ctaCte']) && $cliente['ctaCte'] == 1): ?>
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
  const ctaCte = document.querySelector('input[name="ctaCte"]');
  const limiteInput = document.querySelector('input[name="limiteSaldoDeudor"]');
    
    if (nombre === '') {
        alert('Por favor, ingrese el nombre del cliente.');
        return false;
    }
    
    if (limiteInput) {
      limiteInput.disabled = false;
      const limiteVal = parseFloat(limiteInput.value || '0');
      if (limiteVal < 0) {
        alert('El límite de saldo deudor no puede ser negativo.');
        return false;
      }
      if (!ctaCte || !ctaCte.checked) {
        limiteInput.value = '0';
      }
    }
    
    if (confirm('¿Está seguro de guardar los cambios?')) {
        document.getElementById('formu1').submit();
    }
}

  (function () {
    const ctaCte = document.querySelector('input[name="ctaCte"]');
    const limiteInput = document.querySelector('input[name="limiteSaldoDeudor"]');
    const grupoTipoCta = document.getElementById('grupo-tipo-ctacte');
    if (!ctaCte) return;

    function syncEstadoLimite() {
      if (limiteInput) {
        limiteInput.disabled = !ctaCte.checked;
        if (!ctaCte.checked) {
          limiteInput.value = '0.00';
        }
      }
      if (grupoTipoCta) {
        grupoTipoCta.style.display = ctaCte.checked ? '' : 'none';
      }
    }

    ctaCte.addEventListener('change', syncEstadoLimite);
    syncEstadoLimite();
  })();
</script>
