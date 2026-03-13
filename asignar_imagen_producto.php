<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('max_execution_time', 300);

require_once 'sistema/clases/conexion.php';

header('Content-Type: application/json');

// Obtener datos POST
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'No se recibieron datos']);
    exit;
}

// Función para buscar y descargar imagen de Unsplash (gratis)
function buscarImagenProducto($nombreProducto) {
    // Palabras clave para buscar imágenes relacionadas con carne
    $keywords = strtolower($nombreProducto);
    
    // Mapeo de términos comunes a palabras en inglés para mejor búsqueda
    $traducciones = [
        'asado' => 'roast beef',
        'bife' => 'steak beef',
        'costilla' => 'beef ribs',
        'vacio' => 'beef flank',
        'chorizo' => 'sausage',
        'bondiola' => 'pork shoulder',
        'matambre' => 'beef flank',
        'lomo' => 'beef tenderloin',
        'entraña' => 'beef skirt steak',
        'tira' => 'beef short ribs',
        'osobuco' => 'beef shank ossobuco',
        'falda' => 'beef plate',
        'cuadril' => 'beef rump',
        'nalga' => 'beef round',
        'paleta' => 'beef shoulder',
        'pollo' => 'chicken',
        'cerdo' => 'pork',
        'cordero' => 'lamb',
        'ternera' => 'veal',
        'carne' => 'raw beef meat'
    ];
    
    // Buscar coincidencias en el nombre
    $searchTerm = 'raw beef meat'; // Por defecto
    foreach ($traducciones as $espanol => $ingles) {
        if (stripos($keywords, $espanol) !== false) {
            $searchTerm = $ingles;
            break;
        }
    }
    
    // IMPORTANTE: Unsplash Source ya no funciona (devuelve HTML)
    // Usar Lorem Picsum con seed para imágenes consistentes
    $seed = md5($searchTerm . $nombreProducto);
    $imageUrl = 'https://picsum.photos/seed/' . $seed . '/800/600';
    
    return $imageUrl;
}

// Función para descargar imagen
function descargarImagen($url, $destino) {
    $ch = curl_init($url);
    $fp = fopen($destino, 'wb');
    
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $result = curl_exec($ch);
    curl_close($ch);
    fclose($fp);
    
    return $result;
}

try {
    if (isset($input['all']) && $input['all']) {
        // Procesar todos los productos
        $sql = "SELECT p.idProducto, p.nombre 
                FROM productos p 
                WHERE p.idProducto NOT IN (
                    SELECT DISTINCT idProducto FROM producto_foto WHERE idProducto IS NOT NULL AND nombre IS NOT NULL AND nombre != ''
                )
                ORDER BY p.nombre
                LIMIT 50";
        
        $stmt = $pdo->query($sql);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $count = 0;
        foreach ($productos as $producto) {
            $idProducto = $producto['idProducto'];
            $nombre = $producto['nombre'];
            
            // Buscar imagen
            $imageUrl = buscarImagenProducto($nombre);
            
            // Generar nombre de archivo único
            $timestamp = time();
            $nombreArchivo = $timestamp . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $nombre) . '.jpg';
            $rutaDestino = 'producto_foto/' . $nombreArchivo;
            
            // Descargar imagen
            if (descargarImagen($imageUrl, $rutaDestino)) {
                // Insertar en base de datos (igual que altaFotos)
                $sqlInsert = "INSERT INTO producto_foto (idProducto, nombre, idProductoVariante, orden) VALUES (:idProducto, :nombre, 0, 0)";
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute([
                    'idProducto' => $idProducto,
                    'nombre' => $nombreArchivo
                ]);
                
                $count++;
            }
            
            // Pequeña pausa para no saturar
            usleep(500000); // 0.5 segundos
        }
        
        echo json_encode(['success' => true, 'count' => $count]);
        
    } else {
        // Procesar un solo producto
        $idProducto = $input['idProducto'];
        $nombre = $input['nombre'];
        
        // Buscar imagen
        $imageUrl = buscarImagenProducto($nombre);
        
        // Generar nombre de archivo único
        $timestamp = time();
        $nombreArchivo = $timestamp . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $nombre) . '.jpg';
        $rutaDestino = 'producto_foto/' . $nombreArchivo;
        
        // Descargar imagen
        if (descargarImagen($imageUrl, $rutaDestino)) {
            // Insertar en base de datos (igual que altaFotos)
            $sqlInsert = "INSERT INTO producto_foto (idProducto, nombre, idProductoVariante, orden) VALUES (:idProducto, :nombre, 0, 0)";
            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([
                'idProducto' => $idProducto,
                'nombre' => $nombreArchivo
            ]);
            
            echo json_encode(['success' => true, 'imagen' => $nombreArchivo]);
        } else {
            throw new Exception('No se pudo descargar la imagen');
        }
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
