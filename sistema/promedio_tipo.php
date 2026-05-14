<?php include('includes.php');

// ── Cargar productos activos para el selector ─────────────────────────────
$productos = consultar([], "SELECT idProducto, nombre FROM productos WHERE activo=1 ORDER BY nombre ASC");

// ── Determinar modo: editar tipo existente o crear nuevo ──────────────────
$idTipoPromedio = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tipoActual = null;
$itemsActuales = [];

if ($idTipoPromedio > 0) {
    $r = consultar(['id' => $idTipoPromedio], "SELECT * FROM tipo_promedio WHERE idTipoPromedio=:id");
    $tipoActual = $r ? $r[0] : null;
    if ($tipoActual) {
        $itemsActuales = consultar(['id' => $idTipoPromedio],
            "SELECT ptp.idPTP, ptp.idProducto, ptp.porcentajeMedia, ptp.precioMinorista, ptp.precioMayorista
             FROM producto_tipo_promedio ptp
             WHERE ptp.idTipoPromedio = :id
             ORDER BY (SELECT nombre FROM productos p WHERE p.idProducto=ptp.idProducto) ASC");
    }
}

$modoEdicion = ($tipoActual !== null);
$titulo = $modoEdicion ? 'Editar: ' . htmlspecialchars($tipoActual['nombre']) : 'Nuevo tipo de promedio';

// ── Manejo del formulario ─────────────────────────────────────────────────
if (isset($_POST['nombre_tipo'])) {
    $nombre     = trim($_POST['nombre_tipo']);
    $idsPost    = isset($_POST['idProducto'])    ? $_POST['idProducto']    : [];
    $porcsPost  = isset($_POST['porcentaje'])    ? $_POST['porcentaje']    : [];
    $pminPost   = isset($_POST['precioMin'])     ? $_POST['precioMin']     : [];
    $pmayPost   = isset($_POST['precioMay'])     ? $_POST['precioMay']     : [];

    $errores = [];
    if ($nombre === '') $errores[] = 'El nombre del tipo es obligatorio.';
    if (count($idsPost) === 0) $errores[] = 'Debe agregar al menos un producto.';

    // Verificar duplicados de producto en el formulario
    $idsUnicos = array_unique($idsPost);
    if (count($idsUnicos) !== count($idsPost)) $errores[] = 'Hay productos duplicados en la lista.';

    if (empty($errores)) {
        // Crear o actualizar tipo_promedio
        if ($modoEdicion) {
            consultar(['nombre' => $nombre, 'id' => $idTipoPromedio],
                "UPDATE tipo_promedio SET nombre=:nombre WHERE idTipoPromedio=:id");
        } else {
            consultar(['nombre' => $nombre],
                "INSERT INTO tipo_promedio (nombre, activo) VALUES (:nombre, 1)");
            $res = consultar([], "SELECT LAST_INSERT_ID() AS id");
            $idTipoPromedio = (int)$res[0]['id'];
        }

        // Sincronizar productos: borrar los que ya no están, insertar/actualizar los que sí
        $idsPtpExistentes = [];
        if ($modoEdicion) {
            $existing = consultar(['tipo' => $idTipoPromedio],
                "SELECT idPTP, idProducto FROM producto_tipo_promedio WHERE idTipoPromedio=:tipo");
            foreach ($existing as $e) { $idsPtpExistentes[(int)$e['idProducto']] = (int)$e['idPTP']; }
        }

        $idsEnviados = array_map('intval', $idsPost);

        // Borrar los que se quitaron
        foreach ($idsPtpExistentes as $idProd => $idPTP) {
            if (!in_array($idProd, $idsEnviados)) {
                consultar(['id' => $idPTP], "DELETE FROM producto_tipo_promedio WHERE idPTP=:id");
            }
        }

        // Insertar o actualizar los enviados
        foreach ($idsPost as $k => $idProd) {
            $idProd = (int)$idProd;
            $porc   = (float)$porcsPost[$k];
            $pm     = (float)$pminPost[$k];
            $pM     = (float)$pmayPost[$k];
            if (isset($idsPtpExistentes[$idProd])) {
                consultar(['pm'=>$pm,'pM'=>$pM,'prc'=>$porc,'id'=>$idsPtpExistentes[$idProd]],
                    "UPDATE producto_tipo_promedio SET porcentajeMedia=:prc, precioMinorista=:pm, precioMayorista=:pM WHERE idPTP=:id");
            } else {
                consultar(['idProducto'=>$idProd,'idTipo'=>$idTipoPromedio,'prc'=>$porc,'pm'=>$pm,'pM'=>$pM],
                    "INSERT INTO producto_tipo_promedio (idProducto, idTipoPromedio, porcentajeMedia, precioMinorista, precioMayorista)
                     VALUES (:idProducto, :idTipo, :prc, :pm, :pM)");
            }
        }

        alertarNew('Guardado', ($modoEdicion ? 'Tipo actualizado.' : 'Tipo creado.'), 'success');
        echo "<script>window.location='promedio.php?tipo={$idTipoPromedio}';</script>";
        exit;
    } else {
        foreach ($errores as $e) alertarNew('Error', $e, 'danger');
    }
}
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><?=$titulo?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="promedio.php">Promedios</a></li>
            <li class="breadcrumb-item active"><?=$modoEdicion ? 'Editar tipo' : 'Nuevo tipo'?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <form method="post" id="formTipo">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><?=$titulo?></h3>
          </div>
          <div class="card-body">

            <div class="form-group row">
              <label class="col-sm-2 col-form-label">Nombre del tipo</label>
              <div class="col-sm-4">
                <input type="text" name="nombre_tipo" class="form-control"
                  value="<?=$modoEdicion ? htmlspecialchars($tipoActual['nombre']) : ''?>"
                  placeholder="Ej: Deposte Parrillero" required>
              </div>
            </div>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0">Productos del tipo</h5>
              <button type="button" id="btnAgregarFila" class="btn btn-sm btn-success">
                <i class="fas fa-plus mr-1"></i>Agregar producto
              </button>
            </div>

            <table class="table table-sm table-bordered table-hover" id="tablaProductos">
              <thead class="thead-light">
                <tr>
                  <th style="min-width:220px">Producto</th>
                  <th style="width:110px">% Media</th>
                  <th style="width:130px">Precio Minorista</th>
                  <th style="width:130px">Precio Mayorista</th>
                  <th style="width:50px"></th>
                </tr>
              </thead>
              <tbody id="tbodyProductos">
                <?php foreach ($itemsActuales as $item): ?>
                <tr>
                  <td>
                    <select name="idProducto[]" class="form-control form-control-sm select-prod" required>
                      <option value="">-- seleccionar --</option>
                      <?php foreach ($productos as $p): ?>
                      <option value="<?=(int)$p['idProducto']?>"
                        <?=((int)$p['idProducto']===(int)$item['idProducto']?'selected':'')?>
                      ><?=htmlspecialchars($p['nombre'])?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td><input type="number" name="porcentaje[]" step="0.0001" min="0" max="100"
                    value="<?=(float)$item['porcentajeMedia']?>"
                    class="form-control form-control-sm" required></td>
                  <td><input type="number" name="precioMin[]" step="1" min="0"
                    value="<?=(float)$item['precioMinorista']?>"
                    class="form-control form-control-sm"></td>
                  <td><input type="number" name="precioMay[]" step="1" min="0"
                    value="<?=(float)$item['precioMayorista']?>"
                    class="form-control form-control-sm"></td>
                  <td class="text-center align-middle">
                    <button type="button" class="btn btn-xs btn-danger btn-quitar"><i class="fas fa-times"></i></button>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($itemsActuales)): ?>
                <!-- fila vacía inicial -->
                <tr>
                  <td>
                    <select name="idProducto[]" class="form-control form-control-sm select-prod" required>
                      <option value="">-- seleccionar --</option>
                      <?php foreach ($productos as $p): ?>
                      <option value="<?=(int)$p['idProducto']?>"><?=htmlspecialchars($p['nombre'])?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td><input type="number" name="porcentaje[]" step="0.0001" min="0" max="100" value="0" class="form-control form-control-sm" required></td>
                  <td><input type="number" name="precioMin[]" step="1" min="0" value="0" class="form-control form-control-sm"></td>
                  <td><input type="number" name="precioMay[]" step="1" min="0" value="0" class="form-control form-control-sm"></td>
                  <td class="text-center align-middle">
                    <button type="button" class="btn btn-xs btn-danger btn-quitar"><i class="fas fa-times"></i></button>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr class="table-light">
                  <td><strong>Suma % acumulado</strong></td>
                  <td><strong id="sumaPorc">0.00</strong> %</td>
                  <td colspan="3"></td>
                </tr>
              </tfoot>
            </table>

          </div>
          <div class="card-footer d-flex justify-content-between">
            <a href="promedio.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Cancelar</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Guardar tipo</button>
          </div>
        </div>
      </form>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
// Template de fila para clonar
var opcionesProductos = <?= json_encode(array_map(function($p){ return ['id'=>(int)$p['idProducto'],'nombre'=>$p['nombre']]; }, $productos)) ?>;

function buildFilaHtml() {
    var opts = '<option value="">-- seleccionar --</option>';
    opcionesProductos.forEach(function(p) {
        opts += '<option value="' + p.id + '">' + p.nombre.replace(/</g,'&lt;') + '</option>';
    });
    return '<tr>'
        + '<td><select name="idProducto[]" class="form-control form-control-sm select-prod" required>' + opts + '</select></td>'
        + '<td><input type="number" name="porcentaje[]" step="0.0001" min="0" max="100" value="0" class="form-control form-control-sm" required></td>'
        + '<td><input type="number" name="precioMin[]" step="1" min="0" value="0" class="form-control form-control-sm"></td>'
        + '<td><input type="number" name="precioMay[]" step="1" min="0" value="0" class="form-control form-control-sm"></td>'
        + '<td class="text-center align-middle"><button type="button" class="btn btn-xs btn-danger btn-quitar"><i class="fas fa-times"></i></button></td>'
        + '</tr>';
}

$(document).ready(function() {

    // Agregar fila
    $('#btnAgregarFila').on('click', function() {
        $('#tbodyProductos').append(buildFilaHtml());
        actualizarSuma();
    });

    // Quitar fila (delegado)
    $('#tbodyProductos').on('click', '.btn-quitar', function() {
        $(this).closest('tr').remove();
        actualizarSuma();
    });

    // Recalcular suma al cambiar porcentaje
    $('#tbodyProductos').on('input', 'input[name="porcentaje[]"]', function() {
        actualizarSuma();
    });

    function actualizarSuma() {
        var suma = 0;
        $('input[name="porcentaje[]"]').each(function() {
            suma += parseFloat($(this).val()) || 0;
        });
        var $span = $('#sumaPorc');
        $span.text(suma.toFixed(4));
        $span.closest('td').removeClass('text-danger text-success text-warning');
        if (Math.abs(suma - 100) < 0.001)      $span.closest('td').addClass('text-success');
        else if (suma > 100)                    $span.closest('td').addClass('text-danger');
        else                                    $span.closest('td').addClass('text-warning');
    }

    // Copiar precio min a may si may está en 0
    $('#tbodyProductos').on('change', 'input[name="precioMin[]"]', function() {
        var $row = $(this).closest('tr');
        var $may = $row.find('input[name="precioMay[]"]');
        if (!parseFloat($may.val())) {
            $may.val($(this).val());
        }
    });

    actualizarSuma();
});
</script>
