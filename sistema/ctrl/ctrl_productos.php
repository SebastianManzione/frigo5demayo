<?php 
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['datatable_productos'])) {
  header('Content-Type: application/json; charset=utf-8');
  require("../clases/sql.php");
  require("../clases/productos.php");
  require("../clases/conexion.php");

  asegurarColumnaProductoTv();

  $draw = (int)($_POST['draw'] ?? 1);
  $start = max(0, (int)($_POST['start'] ?? 0));
  $length = (int)($_POST['length'] ?? 25);
  if ($length < 1) $length = 25;
  if ($length > 200) $length = 200;

  $searchValue = trim((string)($_POST['search']['value'] ?? ''));
  $orderCol = (int)($_POST['order'][0]['column'] ?? 1);
  $orderDir = strtolower((string)($_POST['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

  $orderMap = [
    1 => 'p.codProd',
    2 => 'p.nombre',
    3 => 'p.detalle',
    4 => 'p.precio',
    5 => 'p.precioCosto',
  ];
  $orderBy = $orderMap[$orderCol] ?? 'p.nombre';

  $whereSql = '';
  $params = [];
  if ($searchValue !== '') {
    $whereSql = " WHERE (p.nombre LIKE :q OR p.detalle LIKE :q OR CAST(p.codProd AS CHAR) LIKE :q OR p.cb LIKE :q)";
    $params[':q'] = '%' . $searchValue . '%';
  }

  $stTotal = $pdo->prepare("SELECT COUNT(*) AS c FROM productos p");
  $stTotal->execute();
  $recordsTotal = (int)$stTotal->fetch()['c'];

  $stFiltered = $pdo->prepare("SELECT COUNT(*) AS c FROM productos p $whereSql");
  foreach ($params as $k => $v) $stFiltered->bindValue($k, $v, PDO::PARAM_STR);
  $stFiltered->execute();
  $recordsFiltered = (int)$stFiltered->fetch()['c'];

  $sql = "SELECT p.idProducto, p.codProd, p.codSubProd, p.cb, p.peso_por_unidad, p.idUnidad, UPPER(COALESCE(u.simbolo, 'UN')) AS unidad_simbolo,
                 p.nombre, p.detalle, p.precio, p.precioCosto, p.stock, p.stockPieza, p.activo, p.destacado, p.en_tv, p.tienda
          FROM productos p
          LEFT JOIN unidades u ON u.idUnidad = p.idUnidad
          $whereSql
          ORDER BY $orderBy $orderDir
          LIMIT :start, :length";
  $st = $pdo->prepare($sql);
  foreach ($params as $k => $v) $st->bindValue($k, $v, PDO::PARAM_STR);
  $st->bindValue(':start', $start, PDO::PARAM_INT);
  $st->bindValue(':length', $length, PDO::PARAM_INT);
  $st->execute();
  $rows = $st->fetchAll();

  $data = [];
  foreach ($rows as $value) {
    $idProducto = (int)$value['idProducto'];

    $codProd = trim((string)($value['codProd'] ?? ''));
    $codSubProd = trim((string)($value['codSubProd'] ?? ''));
    $cb = trim((string)($value['cb'] ?? ''));
    $pesoPorUnidad = (float)($value['peso_por_unidad'] ?? 0);
    $codigoDisplay = $codProd !== '' ? $codProd : '-';
    if ($codSubProd !== '' && $codSubProd !== '0' && $codSubProd !== '1') {
      $codigoDisplay .= '-' . $codSubProd;
    }
    $codigoHtml = '<div><strong>' . htmlspecialchars($codigoDisplay, ENT_QUOTES, 'UTF-8') . '</strong></div>';
    if ($cb !== '') {
      $codigoHtml .= '<div class="mt-1"><span class="badge badge-light border text-monospace text-truncate d-inline-block" style="max-width:140px;" title="CB/QR: ' . htmlspecialchars($cb, ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-barcode"></i> ' . htmlspecialchars($cb, ENT_QUOTES, 'UTF-8') . '</span></div>';
    }
    if ($pesoPorUnidad > 0) {
      $codigoHtml .= '<div class="mt-1"><span class="badge badge-info" title="1 unidad = ' . number_format($pesoPorUnidad, 3, '.', '') . ' kg"><i class="fas fa-weight-hanging"></i> ' . number_format($pesoPorUnidad, 3, '.', '') . ' kg/un</span></div>';
    }

    $fotos = getFotosProducto($idProducto);
    $fotoUrl = count($fotos) > 0 ? "../producto_foto/" . $fotos[0]['nombre'] : "../producto_foto/default.png";
    $simboloUnidad = trim((string)($value['unidad_simbolo'] ?? ''));
    if ($simboloUnidad === '') {
      $simboloUnidad = 'UN';
    }
    $esStockPieza = ((int)($value['stockPieza'] ?? 0) === 1);
    if ($esStockPieza) {
      $piezas = getStockProducto($idProducto);
      $cantPiezas = count($piezas);
      $totalKgPiezas = 0.0;
      foreach ($piezas as $pz) {
        $totalKgPiezas += (float)($pz['unidades'] ?? 0);
      }
      if ($cantPiezas > 0) {
        $badgeStock = '<span class="badge badge-info p-2" title="' . $cantPiezas . ' piezas"><i class="fas fa-layer-group"></i> ' . $cantPiezas . ' pz (' . number_format($totalKgPiezas, 3, ',', '.') . ' kg)</span>';
      } else {
        $badgeStock = '<span class="badge badge-secondary p-2">0 piezas</span>';
      }
    } else {
      $stockNum = (float)($value['stock'] ?? 0);
      $stockFmt = number_format($stockNum, 3, ',', '.');
      if ($stockNum > 0.0001) {
        $badgeStock = '<span class="badge badge-success p-2" style="font-size:0.9rem;" title="Stock disponible"><i class="fas fa-cubes"></i> ' . $stockFmt . ' ' . htmlspecialchars($simboloUnidad, ENT_QUOTES, 'UTF-8') . '</span>';
      } elseif ($stockNum < -0.0001) {
        $badgeStock = '<span class="badge badge-danger p-2 font-weight-bold" style="font-size:0.9rem;" title="Stock negativo (vendido sin stock)"><i class="fas fa-exclamation-triangle"></i> ' . $stockFmt . ' ' . htmlspecialchars($simboloUnidad, ENT_QUOTES, 'UTF-8') . '</span>';
      } else {
        $badgeStock = '<span class="badge badge-warning p-2" style="font-size:0.9rem;" title="Stock en cero">0,000 ' . htmlspecialchars($simboloUnidad, ENT_QUOTES, 'UTF-8') . '</span>';
      }
    }

    if ((int)$value['activo'] === 1) {
      $activo = '<button type="button" class="btn btn-sm btn-success js-prod-action" data-action="activo" data-value="0" data-id="' . $idProducto . '" title="Activo - Click para desactivar"><i class="fas fa-check-circle"></i></button>';
    } else {
      $activo = '<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="activo" data-value="1" data-id="' . $idProducto . '" title="Inactivo - Click para activar"><i class="fas fa-times-circle"></i></button>';
    }

    if ((int)$value['tienda'] === 1) {
      $tienda = '<button type="button" class="btn btn-sm btn-info js-prod-action" data-action="tienda" data-value="0" data-id="' . $idProducto . '" title="En tienda - Click para ocultar"><i class="fas fa-store"></i></button>';
    } else {
      $tienda = '<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="tienda" data-value="1" data-id="' . $idProducto . '" title="No visible - Click para mostrar"><i class="fas fa-store-slash"></i></button>';
    }

    if ((int)$value['tienda'] !== 1) {
      $destacado = "<span class='text-muted'>-</span>";
    } else if ((int)$value['destacado'] === 1) {
      $destacado = '<button type="button" class="btn btn-sm btn-warning js-prod-action" data-action="destacado" data-value="0" data-id="' . $idProducto . '" title="Destacado - Click para quitar"><i class="fas fa-star"></i></button>';
    } else {
      $destacado = '<button type="button" class="btn btn-sm btn-outline-warning js-prod-action" data-action="destacado" data-value="1" data-id="' . $idProducto . '" title="No destacado - Click para destacar"><i class="far fa-star"></i></button>';
    }

    $precioMinorista = (float)($value['precio'] ?? 0);
    $precioCosto = (float)($value['precioCosto'] ?? 0);
    $tdPrecio = '<div class="input-group input-group-sm precio-input-group">'
      . '<div class="input-group-prepend"><span class="input-group-text bg-success">$</span></div>'
      . '<input type="number" name="precio[' . $idProducto . ']" value="' . htmlspecialchars(number_format($precioMinorista, 2, '.', ''), ENT_QUOTES, 'UTF-8') . '" step="0.01" onchange="updatePrecioMinoristaProducto(' . $idProducto . ', this.value)" class="form-control form-control-sm precio-input" title="Precio Minorista (Tienda Online)">'
      . '</div>';
    $tdPrecioCosto = '<span class="font-weight-bold text-success">$ ' . number_format($precioCosto, 2, '.', '') . '</span>';

    $nombreProductoAttr = htmlspecialchars((string)$value['nombre'], ENT_QUOTES, 'UTF-8');

    $acciones = '<div class="btn-group btn-group-sm">'
      . '<a class="btn btn-info" href="producto?idProducto=' . $idProducto . '&volver=productos" title="Editar producto" data-toggle="tooltip"><i class="fas fa-edit"></i></a>'
      . '<a class="btn btn-dark" href="historial_precios.php?idProducto=' . $idProducto . '" title="Ver historial de precios" data-toggle="tooltip"><i class="fas fa-history"></i></a>'
      . '<button type="button" class="btn btn-primary btn-ver-ventas-producto" data-id="' . $idProducto . '" data-nombre="' . $nombreProductoAttr . '" title="Ver ventas del producto" data-toggle="tooltip"><i class="fas fa-shopping-cart"></i></button>'
      . '<button type="button" class="btn btn-warning btn-precio-cliente" data-id="' . $idProducto . '" data-nombre="' . $nombreProductoAttr . '" title="Precios por cliente" data-toggle="tooltip"><i class="fas fa-user-tag"></i></button>'
      . '<button type="button" class="btn btn-secondary btn-precio-proveedor" data-id="' . $idProducto . '" data-nombre="' . $nombreProductoAttr . '" title="Precios por proveedor" data-toggle="tooltip"><i class="fas fa-truck"></i></button>'
      . (((int)$value['stockPieza'] === 1)
        ? '<a class="btn btn-warning" href="producto_stock?idProducto=' . $idProducto . '&volver=productos" title="Gestionar stock por pieza" data-toggle="tooltip"><i class="fas fa-weight"></i> Piezas</a>'
        : '')
      . '<a class="btn btn-secondary" href="fotos_alta?idProducto=' . $idProducto . '" title="Administrar fotos" data-toggle="tooltip"><i class="fas fa-images"></i></a>'
      . '</div>';

    $data[] = [
      '<img src="' . htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') . '" alt="Foto" style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;">',
      $codigoHtml,
      '<strong>' . htmlspecialchars((string)$value['nombre'], ENT_QUOTES, 'UTF-8') . '</strong>',
      '<small class="text-muted">' . htmlspecialchars((string)$value['detalle'], ENT_QUOTES, 'UTF-8') . '</small>',
      $tdPrecio,
      $tdPrecioCosto,
      $badgeStock,
      '<div class="col-ajax-activo">' . $activo . '</div>',
      '<div class="col-ajax-destacado">' . $destacado . '</div>',
      '<div class="col-ajax-tienda">' . $tienda . '</div>',
      $acciones,
    ];
  }

  echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data,
  ]);
  exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
  header('Content-Type: application/json; charset=utf-8');
  require("../clases/productos.php");
  require("../clases/sql.php");

  asegurarColumnaProductoTv();

  $accion = trim((string)($_POST['accion'] ?? ''));
  $idProducto = (int)($_POST['idProducto'] ?? 0);
  $valor = (int)($_POST['valor'] ?? 0);

  if ($idProducto <= 0) {
    echo json_encode(['ok' => false, 'error' => 'idProducto inválido']);
    exit;
  }

  $ok = false;
  switch ($accion) {
    case 'activo':
      setProductoActivo($valor, $idProducto);
      $ok = true;
      break;
    case 'tienda':
      setProductoTienda($valor, $idProducto);
      $ok = true;
      break;
    case 'destacado':
      setProductoDestacado($valor, $idProducto);
      $ok = true;
      break;
    case 'enviar_tv':
      setProductoEnTv($valor, $idProducto);
      $ok = true;
      break;
    case 'eliminar':
      $ok = (bool)borraProducto($idProducto);
      break;
    default:
      echo json_encode(['ok' => false, 'error' => 'Acción no soportada']);
      exit;
  }

  if (!$ok) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo aplicar la acción']);
    exit;
  }

  if ($accion === 'eliminar') {
    echo json_encode(['ok' => true, 'deleted' => true]);
    exit;
  }

  $producto = getProducto($idProducto);
  if (!$producto) {
    echo json_encode(['ok' => false, 'error' => 'Producto no encontrado']);
    exit;
  }

  echo json_encode([
    'ok' => true,
    'estado' => [
      'idProducto' => (int)$producto['idProducto'],
      'activo' => (int)$producto['activo'],
      'tienda' => (int)$producto['tienda'],
      'destacado' => (int)$producto['destacado'],
      'en_tv' => (int)($producto['en_tv'] ?? 0),
    ]
  ]);
  exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['updatePrecioMinorista'])) {
  require("../clases/productos.php");
  require("../clases/sql.php");
  $idProducto = (int)($_POST['updatePrecioMinorista'] ?? 0);
  $precio = $_POST['precio'] ?? 0;
  $producto = getProducto($idProducto);
  if (empty($producto) || $idProducto <= 0) {
    echo 0;
    exit;
  }
  echo updatePrecioMinoristaProducto($idProducto, $precio);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['precioMayorista'])) {
  require("../clases/productos.php");
  require("../clases/sql.php");
	$producto=getProducto($_POST['updatePrecioProducto']);

	
$idProducto=$_POST['updatePrecioProducto'];
$precioMayorista=$_POST['precioMayorista'];
$resu1=updatePrecioProducto($idProducto, $precioMayorista);

echo $resu1;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['precioUsdMayorista'])) {
  require("../clases/productos.php");
  require("../clases/sql.php");
	$producto=getProducto($_POST['updatePrecioProducto']);

	
$idProducto=$_POST['updatePrecioProducto'];
$precioUsdMayorista=$_POST['precioUsdMayorista'];
$resu1=updatePrecioProductoUsd($idProducto, $precioUsdMayorista);

echo $resu1;
}
 ?>