<?php  include('includes.php');




if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idTipoMovimiento'])){
$idClientePost = (int)($_POST['idCliente'] ?? 0);
$valor = round((float)($_POST['valor'] ?? 0), 2);
$concepto = trim((string)($_POST['concepto'] ?? ''));
$referencia = trim((string)($_POST['referencia'] ?? ''));
$idTipoMovimiento = (int)($_POST['idTipoMovimiento'] ?? 0);
$idAdmin = (int)($_SESSION['login']['idUsuario'] ?? 0);
$nombreAdmin = trim((string)($_SESSION['login']['nombre'] ?? 'Admin'));

asegurarColumnasDetalleCtaCte();

if ($idClientePost <= 0) {
  alertar("Cliente inválido", "danger");
} elseif ($valor <= 0) {
  alertar("El monto debe ser mayor a cero", "danger");
} elseif ($idTipoMovimiento !== 1 && $idTipoMovimiento !== 2) {
  alertar("Tipo de movimiento inválido", "danger");
} elseif ($idAdmin <= 0) {
  alertar("Sesión inválida", "danger");
} else {
  if ($concepto === '') {
    $concepto = ($idTipoMovimiento === 1) ? 'Cargo manual' : 'Pago manual';
  }

  require __DIR__ . '/clases/conexion.php';
  try {
    // Obligatorio: caja admin abierta del operador (mismo criterio que caja_admin)
    $stTA = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos
      WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon'
      ORDER BY opened_at DESC LIMIT 1");
    $stTA->execute([':id' => $idAdmin]);
    $taRow = $stTA->fetch(PDO::FETCH_ASSOC);
    $idTurnoActual = $taRow ? (int)$taRow['id_turno_caja'] : 0;
    if ($idTurnoActual <= 0) {
      throw new Exception('Abrí la Caja Administrativa antes de cargar movimientos de cuenta corriente.');
    }

    $stCli = $pdo->prepare('SELECT nombre FROM clientes WHERE idCliente=:c LIMIT 1');
    $stCli->execute([':c' => $idClientePost]);
    $nombreCliente = trim((string)($stCli->fetchColumn() ?: ('Cliente #' . $idClientePost)));

    // Método de pago: resolver ANTES de la transacción.
    // CREATE TABLE / DDL en MySQL hace commit implícito y rompe el commit final.
    $metodo = 'Efectivo';
    if ($idTipoMovimiento === 2) {
      try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS caja_admin_metodos_pago (
            id_metodo INT(11) NOT NULL AUTO_INCREMENT,
            codigo VARCHAR(40) NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            orden INT(11) NOT NULL DEFAULT 0,
            fecha_alta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_metodo),
            UNIQUE KEY uk_codigo (codigo),
            INDEX idx_activo_orden (activo, orden)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $stMet = $pdo->query("SELECT nombre FROM caja_admin_metodos_pago WHERE activo=1 ORDER BY orden ASC, nombre ASC");
        $nombresMet = $stMet ? $stMet->fetchAll(PDO::FETCH_COLUMN) : [];
        if (!empty($nombresMet)) {
          $metodo = (string)$nombresMet[0];
          foreach ($nombresMet as $nm) {
            if (strcasecmp((string)$nm, 'Efectivo') === 0) {
              $metodo = (string)$nm;
              break;
            }
          }
        }
      } catch (Exception $eMet) {
        $metodo = 'Efectivo';
      }
    }

    $pdo->beginTransaction();

    // Debe = aumenta deuda; Haber = reduce deuda / pago.
    if ($idTipoMovimiento === 1) {
      $data = ['idCliente' => $idClientePost, 'debe' => $valor, 'haber' => 0, 'concepto' => $concepto, 'origen' => 'manual', 'referencia' => $referencia];
    } else {
      $data = ['idCliente' => $idClientePost, 'debe' => 0, 'haber' => $valor, 'concepto' => $concepto, 'origen' => 'manual', 'referencia' => $referencia];
    }

    $idMovimiento = insertarOActualizar($data, 'ctacte');
    if (!$idMovimiento) {
      throw new Exception('No se pudo insertar el movimiento en ctacte');
    }

    // Mantener clientes.saldoCtaCte alineado con cobro/anulación de caja_admin
    if ($idTipoMovimiento === 1) {
      $pdo->prepare('UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :m, 2) WHERE idCliente = :c')
        ->execute([':m' => $valor, ':c' => $idClientePost]);
    } else {
      $pdo->prepare('UPDATE clientes SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :m, 2) WHERE idCliente = :c')
        ->execute([':m' => $valor, ':c' => $idClientePost]);
    }

    if ($idTipoMovimiento === 2) {
      // Haber / pago: figura en caja como cobro del turno
      $conceptoCobro = $concepto;
      $pdo->prepare("INSERT INTO cobros_clientes
          (idCliente, monto, concepto, metodo_pago, id_usuario, nombre_usuario, id_turno_admin, estado)
          VALUES (:c,:m,:conc,:met,:u,:n,:t,'activo')")
        ->execute([
          ':c' => $idClientePost,
          ':m' => $valor,
          ':conc' => $conceptoCobro,
          ':met' => $metodo,
          ':u' => $idAdmin,
          ':n' => $nombreAdmin ?: ("Admin #$idAdmin"),
          ':t' => $idTurnoActual,
        ]);
      $idCobro = (int)$pdo->lastInsertId();
      // Actualizar referencia ctacte para trazabilidad con el cobro de caja
      if ($idCobro > 0) {
        $refCob = ($referencia !== '' ? $referencia . ' | ' : '') . 'COB-' . $idCobro;
        $pdo->prepare("UPDATE ctacte SET referencia=:r, origen='cobro_admin', concepto=:conc WHERE idMovimiento=:id")
          ->execute([
            ':r' => $refCob,
            ':conc' => $conceptoCobro . ' [' . $metodo . ']',
            ':id' => (int)$idMovimiento,
          ]);
      }
    } else {
      // Debe / cargo: figura en movimientos del turno (sin afectar efectivo de cierre)
      $descCaja = 'Cargo cta cte · ' . $nombreCliente . ' · ' . $concepto;
      if ($referencia !== '') {
        $descCaja .= ' [' . $referencia . ']';
      }
      $pdo->prepare("INSERT INTO balmanz_movimientos_caja
          (id_turno_caja, id_cajero, tipo, id_metodo_pago, monto, referencia, descripcion, estado,
           id_admin_control, id_turno_admin_control, observacion_control, controlado_at)
          VALUES
          (:t,:c,'egreso',NULL,:m,:ref,:des,'confirmado',:admin,:ta,:obs,NOW())")
        ->execute([
          ':t' => $idTurnoActual,
          ':c' => $idAdmin,
          ':m' => $valor,
          ':ref' => 'CTACTE-CARGO-' . (int)$idMovimiento,
          ':des' => $descCaja,
          ':admin' => $idAdmin,
          ':ta' => $idTurnoActual,
          ':obs' => 'Ajuste cta cte (no mueve efectivo)',
        ]);
    }

    if ($pdo->inTransaction()) {
      $pdo->commit();
    }
    alertar('Movimiento guardado y registrado en la caja administrativa', 'success');
    redireccionarLento('ctaCte?idCliente=' . $idClientePost);
    exit();
  } catch (Exception $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
      $pdo->rollBack();
    }
    $msg = $e->getMessage();
    // Evitar mostrar el error técnico de commit tras DDL
    if (stripos($msg, 'no active transaction') !== false) {
      $msg = 'No se pudo guardar el movimiento. Reintentá.';
    }
    alertar($msg !== '' ? $msg : 'No se pudo guardar el movimiento', 'danger');
  }
}

}
$dato;
if (isset($_GET['idCliente'])) {
  $idCliente = (int)$_GET['idCliente'];
} elseif (isset($_POST['idCliente'])) {
  $idCliente = (int)$_POST['idCliente'];
} else {
  $idCliente = 0;
}
  $dato=get('clientes',$idCliente,'idCliente');

  if (count($dato)!=1) {
   
    alertarNew('Error', 'Cliente no encontrado', 'danger');
    redireccionarLento('clientes');
    exit();
  }
 // print_r($usuario);
 $dato=$dato[0];

  // Estado de caja admin del operador (solo informativo en el formulario)
  $cajaAdminAbierta = false;
  $idTurnoCajaInfo = 0;
  try {
    require __DIR__ . '/clases/conexion.php';
    $idAdminInfo = (int)($_SESSION['login']['idUsuario'] ?? 0);
    if ($idAdminInfo > 0) {
      $stInfo = $pdo->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos
        WHERE estado='abierto' AND id_cajero=:id AND COALESCE(tipo_turno,'cajero')='admin_buzon'
        ORDER BY opened_at DESC LIMIT 1");
      $stInfo->execute([':id' => $idAdminInfo]);
      $idTurnoCajaInfo = (int)($stInfo->fetchColumn() ?: 0);
      $cajaAdminAbierta = $idTurnoCajaInfo > 0;
    }
  } catch (Exception $eInfo) {
    $cajaAdminAbierta = false;
  }
  
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Nuevo Movimiento Cliente: <?=$dato['nombre']?></li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
        <div class="row">
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Nuevo Movimiento Cliente: <?=$dato['nombre']?></h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" id="formu1">
                <div class="card-body">
                    <input type="hidden" name="idCliente" value="<?=$idCliente?>">
                <?php if ($cajaAdminAbierta): ?>
                <div class="alert alert-info">
                  <i class="fas fa-cash-register"></i>
                  Caja administrativa abierta (turno #<?= (int)$idTurnoCajaInfo ?>).
                  El <strong>Haber</strong> se registra como cobro del turno; el <strong>Debe</strong> figura en movimientos del turno (sin mover efectivo).
                </div>
                <?php else: ?>
                <div class="alert alert-danger">
                  <i class="fas fa-exclamation-triangle"></i>
                  No hay caja administrativa abierta.
                  <a href="caja_admin" class="alert-link">Abrí la caja</a> antes de cargar movimientos.
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="">Tipo Movimiento</label>
                    <select name="idTipoMovimiento" id="" class="form-control" <?= $cajaAdminAbierta ? '' : 'disabled' ?>>
                        <option value="1">Debe — Cargo (aumenta la deuda del cliente)</option>
                        <option value="2">Haber — Pago / crédito (reduce la deuda)</option>
                    </select>
                </div>  
                <div class="form-group">
                    <label for="exampleInputEmail1">Cantidad</label>
                    <input type="number" class="form-control"  step="0.01" min="0.01" name="valor" required <?= $cajaAdminAbierta ? '' : 'disabled' ?>>
                  </div>
                <div class="form-group">
                    <label for="concepto">Concepto</label>
                    <input type="text" class="form-control" name="concepto" maxlength="500" placeholder="Ej: Ajuste manual, cobranza, nota de credito" <?= $cajaAdminAbierta ? '' : 'disabled' ?>>
                  </div>
                <div class="form-group">
                    <label for="referencia">Referencia</label>
                    <input type="text" class="form-control" name="referencia" maxlength="120" placeholder="Ej: recibo 123, remito 456" <?= $cajaAdminAbierta ? '' : 'disabled' ?>>
                  </div>

               
                   
                


                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="ctaCte?idCliente=<?=$idCliente?>"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button class="btn btn-primary" <?= $cajaAdminAbierta ? '' : 'disabled' ?>><i class="fas fa-save"></i> Guardar</button>
                </div>
              </form>
            </div>
         
     
          <!-- ./col -->
        </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
