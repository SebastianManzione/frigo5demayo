<?php
/**
 * Componente tarjeta de producto (modo incremental)
 * Uso: include 'includes/component_producto_card.php'; renderProductoCard($producto, 'destacado');
 * Mantiene lógica de stock por pieza y precios existentes.
 */

if(!function_exists('renderProductoCard')){
    function renderProductoCard(array $producto, string $modo='lista'){
        global $config;
        $idProducto = $producto['idProducto'] ?? null;
        if(!$idProducto){ return; }

        // Fotos
        $fotos = getFotosProducto($idProducto);
        $fotoNombre = isset($fotos[0]['nombre']) ? $fotos[0]['nombre'] : 'default.png';
        if($fotoNombre === '' || $fotoNombre === null){ $fotoNombre='default.png'; }
        $src = './producto_foto/'.$fotoNombre;

        // Precio: Prioridad USD mayorista -> precioMayorista -> precio
        $precioAnterior = (float)($producto['precioAnterior'] ?? 0);
        $precioMayorista = (float)($producto['precioMayorista'] ?? 0);
        $precioUsdMayorista = (float)($producto['precioUsdMayorista'] ?? 0);
        $precioNormal = (float)($producto['precio'] ?? 0);
        $precioBase = 0.0;
        if ($precioUsdMayorista > 0) {
            $cambio = (float)($config['cambioUsd'] ?? 0);
            if ($cambio > 0) {
                $precioBase = $precioUsdMayorista * $cambio;
            }
        } elseif ($precioMayorista > 0) {
            $precioBase = $precioMayorista;
        } elseif ($precioNormal > 0) {
            $precioBase = $precioNormal;
        }
        $precioBaseFmt = $precioBase > 0 ? '$'.number_format($precioBase,2) : 'Consultar';
        $oldPriceHtml = ($precioAnterior>0 && $precioAnterior>$precioBase) ? '<span class="old">$'.number_format($precioAnterior,2).'</span>' : '';

        // Stock / Estado
        $usaPieza = !empty($producto['stockPieza']);
        $tieneStock = tieneStockDisponible($idProducto);
        $badge = '';
        if(!$tieneStock){
            $badge = '<span class="badge-sm badge-stock-out" aria-label="Sin stock">Sin stock</span>';
        } elseif($usaPieza){
            $badge = '<span class="badge-sm badge-stock-piece" aria-label="Venta por pieza">Por pieza</span>';
        } else {
            $badge = '<span class="badge-sm badge-stock-ok" aria-label="Disponible">Disponible</span>';
        }

        // Modo
        $extraClass = $modo==='destacado' ? ' product-card-destacado' : '';

        // Acciones (solo ver por ahora)
        $urlProducto = 'producto?producto='.$idProducto;

        echo '<article class="product-card'.$extraClass.'" data-id-producto="'.$idProducto.'">';
        echo '  <div class="pc-badges">'.$badge.'</div>';
        echo '  <div class="pc-img-wrapper">';
        echo '    <img src="'.$src.'" loading="lazy" decoding="async" alt="'.htmlspecialchars($producto['nombre'] ?? 'Producto').'" title="'.htmlspecialchars($producto['nombre'] ?? 'Producto').'">';
        echo '  </div>';
        echo '  <h3>'.htmlspecialchars($producto['nombre'] ?? '').'</h3>';
        echo '  <div class="pc-price">'.$oldPriceHtml.'<span class="current">'.$precioBaseFmt.'</span></div>';
        echo '  <div class="pc-actions">';
        echo '    <a class="btn-view" href="'.$urlProducto.'" aria-label="Ver producto">Ver</a>';
        echo '  </div>';
        echo '</article>';
    }
}
