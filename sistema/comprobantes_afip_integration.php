<?php
/**
 * Funciones de integración entre comprobantes de pago y AFIP ARCA
 * Permite emitir facturas automáticamente cuando un comprobante es aprobado
 */

declare(strict_types=1);

require_once __DIR__ . '/afip/afip_ws.php';

/**
 * Emite una factura AFIP para un comprobante de pago aprobado
 * 
 * @param int $idComprobante ID del comprobante aprobado
 * @return array ['success' => bool, 'idFacturaArca' => int|null, 'cae' => string|null, 'error' => string|null]
 */
function emitirFacturaDesdeComprobante(int $idComprobante): array {
    try {
        // Obtener datos del comprobante
        $comprobante = consultar(
            ['idComprobante' => $idComprobante],
            "SELECT c.*, v.* FROM comprobantes_pago c 
             INNER JOIN ventas v ON v.idVenta = c.idVenta 
             WHERE c.idComprobante = :idComprobante LIMIT 1"
        );
        
        if (empty($comprobante)) {
            return ['success' => false, 'error' => 'Comprobante no encontrado'];
        }
        
        $comp = $comprobante[0];
        
        // Verificar que esté aprobado
        if ($comp['estado'] !== 'aprobado') {
            return ['success' => false, 'error' => 'Comprobante no está aprobado'];
        }
        
        // Verificar si ya tiene factura AFIP
        if (!empty($comp['idFacturaArca'])) {
            $factura = get('facturas_arca', $comp['idFacturaArca'], 'idFacturaArca');
            if (!empty($factura) && !empty($factura[0]['cae'])) {
                return ['success' => true, 'idFacturaArca' => $comp['idFacturaArca'], 'cae' => $factura[0]['cae'], 'already_exists' => true];
            }
        }
        
        // Obtener configuración AFIP
        $configData = consultar([], "SELECT * FROM config WHERE idConfig = 1 LIMIT 1");
        if (empty($configData)) {
            return ['success' => false, 'error' => 'Configuración no encontrada'];
        }
        $config = $configData[0];
        
        $cuit = $config['afip_cuit'] ?? null;
        $production = $config['afip_production'] ?? 1;
        $ptoVta = $config['afip_pto_vta'] ?? 1;
        
        if (!$cuit) {
            return ['success' => false, 'error' => 'CUIT no configurado en AFIP'];
        }
        
        // Preparar configuración WSFE
        $keysDir = $production ? __DIR__ . '/afip/keys_prod' : __DIR__ . '/afip/keys';
        
        $cfg = [
            'production' => (bool)$production,
            'service'    => 'wsfe',
            'cuit'       => (int)$cuit,
            'cert'       => $keysDir . '/certificado.crt',
            'key'        => $keysDir . '/MiClavePrivada.key',
            'key_pass'   => '',
            'cache_dir'  => __DIR__ . '/afip/afip_cache_shared',
        ];
        
        // Verificar que existan los certificados
        if (!file_exists($cfg['cert']) || !file_exists($cfg['key'])) {
            return ['success' => false, 'error' => 'Certificados AFIP no encontrados en: ' . $keysDir];
        }
        
        // Obtener datos del cliente
        $tipoDoc = 99; // 99 = Consumidor Final sin identificar
        $nroDoc = 0;
        
        // Si hay cliente identificado, usar sus datos
        if (!empty($comp['idCliente'])) {
            $cliente = get('clientes', $comp['idCliente'], 'idCliente');
            if (!empty($cliente)) {
                $cli = $cliente[0];
                if (!empty($cli['dni'])) {
                    $tipoDoc = 96; // DNI
                    $nroDoc = (int)$cli['dni'];
                } elseif (!empty($cli['cuit'])) {
                    $tipoDoc = 80; // CUIT
                    $nroDoc = (int)str_replace('-', '', $cli['cuit']);
                }
            }
        }
        
        // Determinar tipo de factura según condición IVA del cliente
        // Por defecto: Factura C (Consumidor Final)
        $tipoComprobante = 11; // 11 = Factura C
        
        // Si es responsable inscripto, Factura A
        if (!empty($comp['idCliente'])) {
            $cliente = get('clientes', $comp['idCliente'], 'idCliente');
            if (!empty($cliente)) {
                $condIVA = $cliente[0]['condicionIVA'] ?? null;
                if ($condIVA === 'Responsable Inscripto' || $condIVA === 1) {
                    $tipoComprobante = 1; // Factura A
                }
            }
        }
        
        // Obtener items de la venta
        $items = consultar(
            ['idVenta' => $comp['idVenta']],
            "SELECT * FROM venta_detalle WHERE idVenta = :idVenta"
        );
        
        if (empty($items)) {
            return ['success' => false, 'error' => 'Venta sin items'];
        }
        
        // Calcular totales
        $importeTotal = (float)($comp['monto'] ?? $comp['total'] ?? 0);
        $importeNeto = round($importeTotal / 1.21, 2); // Asumiendo IVA 21%
        $importeIVA = $importeTotal - $importeNeto;
        
        // Crear factura en tabla local
        $facturaData = [
            'idVenta' => $comp['idVenta'],
            'idComprobante' => null, // Se asigna después de consultar último número
            'idTipoFactura' => $tipoComprobante,
            'ptoVenta' => $ptoVta,
            'tipoDoc' => $tipoDoc,
            'nroDoc' => $nroDoc,
            'importeTotal' => $importeTotal,
            'importeNeto' => $importeNeto,
            'importeIVA' => $importeIVA,
            'concepto' => 1, // 1 = Productos
            'fechaEmision' => date('Y-m-d H:i:s'),
        ];
        
        // Obtener último número de comprobante
        try {
            $ultimoComp = afip_wsfe_ultimo_comprobante($cfg, $ptoVta, $tipoComprobante);
            $nroComprobante = $ultimoComp + 1;
            $facturaData['idComprobante'] = $nroComprobante;
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Error al obtener último comprobante: ' . $e->getMessage()];
        }
        
        // Autorizar comprobante en AFIP
        try {
            $resultado = afip_wsfe_autorizar_comprobante(
                $cfg,
                $tipoComprobante,
                $ptoVta,
                $nroComprobante,
                $tipoDoc,
                $nroDoc,
                $importeTotal,
                $importeNeto,
                $importeIVA,
                date('Ymd'), // Fecha actual
                [], // IVAs (se calcula automático)
                1  // Concepto: Productos
            );
            
            if ($resultado['success']) {
                $facturaData['cae'] = $resultado['cae'];
                $facturaData['caeFchVto'] = $resultado['vto_cae'];
                $facturaData['idComprobanteAfip'] = $nroComprobante;
                
                // Insertar factura en BD
                $idFacturaArca = insertar('facturas_arca', $facturaData);
                
                // Actualizar comprobante con la factura
                consultar(
                    ['idFacturaArca' => $idFacturaArca, 'idComprobante' => $idComprobante],
                    "UPDATE comprobantes_pago SET idFacturaArca = :idFacturaArca WHERE idComprobante = :idComprobante"
                );
                
                return [
                    'success' => true,
                    'idFacturaArca' => $idFacturaArca,
                    'cae' => $resultado['cae'],
                    'vto_cae' => $resultado['vto_cae'],
                    'nroComprobante' => $nroComprobante
                ];
            } else {
                // Guardar factura con error
                $facturaData['observaciones'] = 'Error AFIP: ' . ($resultado['error'] ?? 'Desconocido');
                $idFacturaArca = insertar('facturas_arca', $facturaData);
                
                return [
                    'success' => false,
                    'error' => $resultado['error'] ?? 'Error al autorizar en AFIP',
                    'idFacturaArca' => $idFacturaArca
                ];
            }
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Excepción AFIP: ' . $e->getMessage()];
        }
        
    } catch (Throwable $e) {
        return ['success' => false, 'error' => 'Error general: ' . $e->getMessage()];
    }
}

/**
 * Emite una Nota de Crédito AFIP para anular un comprobante rechazado
 * 
 * @param int $idFacturaArca ID de la factura AFIP a anular
 * @param string $motivo Motivo de la NC
 * @return array ['success' => bool, 'idFacturaArca' => int|null, 'cae' => string|null, 'error' => string|null]
 */
function emitirNotaCreditoFactura(int $idFacturaArca, string $motivo = ''): array {
    try {
        // Obtener factura original
        $factura = get('facturas_arca', $idFacturaArca, 'idFacturaArca');
        if (empty($factura)) {
            return ['success' => false, 'error' => 'Factura no encontrada'];
        }
        
        $fact = $factura[0];
        
        // Verificar que tenga CAE
        if (empty($fact['cae'])) {
            return ['success' => false, 'error' => 'Factura original no tiene CAE'];
        }
        
        // Verificar que no tenga ya una NC
        $ncExistente = consultar(
            ['idFacturaReferencia' => $idFacturaArca],
            "SELECT * FROM facturas_arca WHERE idFacturaReferencia = :idFacturaReferencia AND idTipoFactura IN (3,8,13) LIMIT 1"
        );
        
        if (!empty($ncExistente)) {
            return ['success' => false, 'error' => 'Ya existe una Nota de Crédito para esta factura'];
        }
        
        // Obtener configuración
        $configData = consultar([], "SELECT * FROM config WHERE idConfig = 1 LIMIT 1");
        if (empty($configData)) {
            return ['success' => false, 'error' => 'Configuración no encontrada'];
        }
        $config = $configData[0];
        
        $cuit = $config['afip_cuit'];
        $production = $config['afip_production'];
        $keysDir = $production ? __DIR__ . '/afip/keys_prod' : __DIR__ . '/afip/keys';
        
        $cfg = [
            'production' => (bool)$production,
            'service'    => 'wsfe',
            'cuit'       => (int)$cuit,
            'cert'       => $keysDir . '/certificado.crt',
            'key'        => $keysDir . '/MiClavePrivada.key',
            'key_pass'   => '',
            'cache_dir'  => __DIR__ . '/afip/afip_cache_shared',
        ];
        
        // Determinar tipo de NC según tipo de factura original
        $tipoNC = match($fact['idTipoFactura']) {
            1 => 3,   // FA -> NCA
            6 => 8,   // FB -> NCB
            11 => 13, // FC -> NCC
            default => 13 // Default a NCC
        };
        
        // Obtener último número de NC
        $ultimoComp = afip_wsfe_ultimo_comprobante($cfg, $fact['ptoVenta'], $tipoNC);
        $nroNC = $ultimoComp + 1;
        
        // Autorizar NC en AFIP
        $resultado = afip_wsfe_autorizar_comprobante(
            $cfg,
            $tipoNC,
            $fact['ptoVenta'],
            $nroNC,
            $fact['tipoDoc'],
            $fact['nroDoc'],
            $fact['importeTotal'],
            $fact['importeNeto'],
            $fact['importeIVA'],
            date('Ymd'),
            [],
            1,
            [ // Comprobante asociado
                'tipo' => $fact['idTipoFactura'],
                'pto_vta' => $fact['ptoVenta'],
                'nro' => $fact['idComprobanteAfip']
            ]
        );
        
        if ($resultado['success']) {
            // Guardar NC en BD
            $ncData = [
                'idVenta' => $fact['idVenta'],
                'idComprobante' => $nroNC,
                'idComprobanteAfip' => $nroNC,
                'idTipoFactura' => $tipoNC,
                'ptoVenta' => $fact['ptoVenta'],
                'cae' => $resultado['cae'],
                'caeFchVto' => $resultado['vto_cae'],
                'tipoDoc' => $fact['tipoDoc'],
                'nroDoc' => $fact['nroDoc'],
                'importeTotal' => $fact['importeTotal'],
                'importeNeto' => $fact['importeNeto'],
                'importeIVA' => $fact['importeIVA'],
                'concepto' => 1,
                'idFacturaReferencia' => $idFacturaArca,
                'observaciones' => $motivo ?: 'Nota de Crédito automática'
            ];
            
            $idNC = insertar('facturas_arca', $ncData);
            
            return [
                'success' => true,
                'idFacturaArca' => $idNC,
                'cae' => $resultado['cae'],
                'vto_cae' => $resultado['vto_cae']
            ];
        } else {
            return ['success' => false, 'error' => $resultado['error'] ?? 'Error al autorizar NC'];
        }
        
    } catch (Throwable $e) {
        return ['success' => false, 'error' => 'Error: ' . $e->getMessage()];
    }
}
