<?php
/**
 * API endpoint para obtener condiciones IVA Receptor permitidas según AFIP
 * Retorna JSON para usar en selectores dinámicos
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/afip_ws.php';
$cfg = require __DIR__ . '/afip_config_prod.php';

try {
    $ta = (new AfipWsaa($cfg + ['service'=>'wsfe']))->getTA();
    $fe = new AfipWsfe($cfg, $ta);
    $conds = $fe->getCondicionesIvaReceptor();
    
    // Normalizar estructura para facilitar uso en frontend
    $resultado = [];
    foreach ($conds as $c) {
        $id = $c->Id ?? '';
        $desc = $c->Desc ?? '';
        $cbtes = [];
        
        if (isset($c->Cbtes)) {
            $cbtesList = is_array($c->Cbtes) ? $c->Cbtes : [$c->Cbtes];
            foreach ($cbtesList as $cx) {
                if (isset($cx->Cbte)) {
                    $items = is_array($cx->Cbte) ? $cx->Cbte : [$cx->Cbte];
                    foreach ($items as $cbteItem) {
                        $cbtes[] = (int)$cbteItem;
                    }
                }
            }
        }
        
        $resultado[] = [
            'id' => (int)$id,
            'descripcion' => (string)$desc,
            'cbtes_aplicables' => $cbtes
        ];
    }
    
    echo json_encode([
        'success' => true,
        'condiciones' => $resultado
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
