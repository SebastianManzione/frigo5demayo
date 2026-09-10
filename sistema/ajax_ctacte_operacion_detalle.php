<?php
/**
 * ajax_ctacte_operacion_detalle.php
 * Endpoint AJAX para consultar el detalle de una operación de cuenta corriente de clientes,
 * incluyendo desglose de métodos de pago, comprobantes, subtransferencias y artículos / productos (ventas, repartos, devoluciones de lotes, etc).
 */
$mantenimiento = true;
ob_start();
include('includes.php');
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (function_exists('frigoDbRuntimePdo')) {
        $pdo = frigoDbRuntimePdo();
    } else {
        require_once __DIR__ . '/clases/conexion.php';
    }
}

$idMovimiento = isset($_GET['idMovimiento']) ? (int)$_GET['idMovimiento'] : 0;
if ($idMovimiento <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'ID de movimiento inválido']);
    exit;
}

try {
    $stmtMov = $pdo->prepare("SELECT * FROM ctacte WHERE idMovimiento = :id LIMIT 1");
    $stmtMov->execute([':id' => $idMovimiento]);
    $mov = $stmtMov->fetch(PDO::FETCH_ASSOC);
    if (!$mov) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Movimiento de cuenta corriente no encontrado']);
        exit;
    }

    $idCliente = (int)($mov['idCliente'] ?? 0);
    $stmtCli = $pdo->prepare("SELECT idCliente, nombre, telefono, direccion, COALESCE(saldoCtaCte, 0) AS saldoCtaCte FROM clientes WHERE idCliente = :id LIMIT 1");
    $stmtCli->execute([':id' => $idCliente]);
    $cliente = $stmtCli->fetch(PDO::FETCH_ASSOC) ?: [
        'idCliente' => $idCliente,
        'nombre' => 'Cliente #' . $idCliente,
        'telefono' => '',
        'direccion' => '',
        'saldoCtaCte' => 0
    ];

    $debe = round((float)($mov['debe'] ?? 0), 2);
    $haber = round((float)($mov['haber'] ?? 0), 2);
    $origen = strtolower(trim((string)($mov['origen'] ?? '')));
    $referencia = trim((string)($mov['referencia'] ?? ''));
    $concepto = trim((string)($mov['concepto'] ?? ''));
    $fechaMov = (string)($mov['fecha'] ?? '');
    $fechaDia = substr($fechaMov, 0, 10);

    $operacion = [
        'idMovimiento' => $idMovimiento,
        'idCliente' => $idCliente,
        'clienteNombre' => (string)($cliente['nombre'] ?? ''),
        'clienteTelefono' => (string)($cliente['telefono'] ?? ''),
        'clienteDireccion' => (string)($cliente['direccion'] ?? ''),
        'saldoCliente' => (float)($cliente['saldoCtaCte'] ?? 0),
        'fecha' => $fechaMov,
        'concepto' => $concepto,
        'origen' => $origen,
        'referencia' => $referencia,
        'debe' => $debe,
        'haber' => $haber,
        'impacto' => round($haber - $debe, 2),
        'tipoCategoria' => 'ajuste', // 'venta', 'cobro', 'reparto', 'devolucion', 'ajuste'
        'tipoLabel' => 'Movimiento',
        'usuario' => '',
        'estado' => 'activo',
        'motivoAnulacion' => '',
        'ventaId' => null,
        'numeroVenta' => null,
        'loteId' => null,
        'montoTotalOperacion' => ($debe > 0) ? $debe : $haber,
    ];

    $pagos = [];
    $subtransferencias = [];
    $items = [];
    $repartoInfo = null;

    // ─── 1. RESOLVER SI ES DEVOLUCIÓN DE MERCADERÍA / SUCURSAL ────────────────
    $esDevolucion = in_array($origen, ['devolucion_sucursal', 'devolucion_cliente', 'ingreso_devolucion'], true)
                 || (strpos($referencia, 'LOTE-') === 0)
                 || (stripos($concepto, 'devoluci') !== false && stripos($concepto, 'lote') !== false);

    if ($esDevolucion) {
        $operacion['tipoCategoria'] = 'devolucion';
        $operacion['tipoLabel'] = 'Devolución de Mercadería';

        $idLoteRef = 0;
        if (preg_match('/LOTE-(\d+)/i', $referencia, $mLote)) {
            $idLoteRef = (int)$mLote[1];
        } elseif (preg_match('/#(\d+)/', $concepto, $mLote)) {
            $idLoteRef = (int)$mLote[1];
        } elseif (is_numeric($referencia)) {
            $idLoteRef = (int)$referencia;
        }

        $stmtLote = $pdo->prepare("SELECT l.*, u.nombre as ubicacion_nombre, p.nombre as usuario_nombre
            FROM stock_ingreso_lotes l
            LEFT JOIN stock_ubicaciones u ON u.idUbicacion = l.idUbicacion
            LEFT JOIN usuario p ON p.idUsuario = l.idUsuario
            WHERE (l.idLote = :id AND :id > 0)
               OR (l.idCliente = :cli AND DATE(COALESCE(l.fechaProcesado, l.fechaAlta)) = :f)
            ORDER BY l.idLote DESC LIMIT 1");
        $stmtLote->execute([':id' => $idLoteRef, ':cli' => $idCliente, ':f' => $fechaDia]);
        $lote = $stmtLote->fetch(PDO::FETCH_ASSOC);

        if ($lote) {
            $idLoteEncontrado = (int)$lote['idLote'];
            $operacion['loteId'] = $idLoteEncontrado;
            $operacion['usuario'] = (string)($lote['usuario_nombre'] ?? $lote['pc_id'] ?? '');
            $operacion['estado'] = (string)($lote['estado'] ?? 'procesado');
            $operacion['ubicacion'] = (string)($lote['ubicacion_nombre'] ?? '');

            $stmtLItems = $pdo->prepare("SELECT i.*, prod.nombre as prod_nombre, prod.codProd as prod_codigo, u.simbolo as unidad_simbolo
                FROM stock_ingreso_lotes_items i
                LEFT JOIN productos prod ON prod.idProducto = i.idProducto
                LEFT JOIN unidades u ON u.idUnidad = prod.idUnidad
                WHERE i.idLote = :idLote AND i.anulado = 0
                ORDER BY i.orden ASC, i.idItem ASC");
            $stmtLItems->execute([':idLote' => $idLoteEncontrado]);
            $itemsLoteRaw = $stmtLItems->fetchAll(PDO::FETCH_ASSOC);

            $totalLoteMonto = 0.0;
            foreach ($itemsLoteRaw as $il) {
                $nomItem = trim((string)($il['nombreProducto'] ?? ''));
                $nomProd = trim((string)($il['prod_nombre'] ?? ''));
                $nombreP = $nomItem !== '' ? $nomItem : ($nomProd !== '' ? $nomProd : ('Producto #' . $il['idProducto']));

                $codItem = trim((string)($il['codigoProducto'] ?? ''));
                $codProd = trim((string)($il['prod_codigo'] ?? ''));
                $codP = $codItem !== '' ? $codItem : ($codProd !== '' ? $codProd : '—');
                $cant = (float)($il['cantidadCorreccion'] !== null && $il['cantidadCorreccion'] !== '' ? $il['cantidadCorreccion'] : ($il['cantidad'] ?: $il['peso_kg']));
                $precio = (float)($il['precioCosto'] ?? 0);
                $subt = round($cant * $precio, 2);
                $totalLoteMonto += $subt;
                $unSimbolo = (string)($il['unidad_simbolo'] ?: 'kg');
                $esManual = !empty($il['es_manual']) || (strtolower(trim((string)($il['origen_peso'] ?? ''))) === 'manual');

                $items[] = [
                    'producto' => $nombreP . ($esManual ? ' (MANUAL)' : ''),
                    'codigo' => $codP,
                    'cantidad' => round($cant, 3),
                    'unidad' => $unSimbolo,
                    'precio' => round($precio, 2),
                    'subtotal' => $subt
                ];
            }

            if ($totalLoteMonto > 0 && empty($operacion['montoTotalOperacion'])) {
                $operacion['montoTotalOperacion'] = round($totalLoteMonto, 2);
            }

            $pagos[] = [
                'metodo' => 'Crédito Cta. Cte. (Devolución)',
                'monto' => $haber > 0 ? $haber : ($debe > 0 ? $debe : $totalLoteMonto),
                'referencia' => 'LOTE-' . $idLoteEncontrado,
                'detalle' => 'Acreditación por devolución de mercadería',
                'color' => '#10B981',
                'estado' => 'aplicado'
            ];
        }
    }

    // ─── 2. RESOLVER SI ES VENTA / REPARTO ─────────────────────────────────────
    $esVenta = in_array($origen, ['venta', 'venta_cajero', 'reparto', 'reparto_retorno_caja'], true)
               || ($debe > 0 && stripos($concepto, 'venta') !== false);

    if ($esVenta && empty($items)) {
        $operacion['tipoCategoria'] = (stripos($origen, 'reparto') !== false || stripos($concepto, 'reparto') !== false) ? 'reparto' : 'venta';
        $operacion['tipoLabel'] = ($origen === 'reparto_retorno_caja')
            ? 'Reverso de Reparto'
            : (($operacion['tipoCategoria'] === 'reparto') ? 'Venta por Reparto' : 'Venta en Caja');

        // Extraer número de venta del concepto si existe (ej. "Venta caja #172" o "Venta #172")
        $numVentaConcepto = 0;
        if (preg_match('/#(\d+)/', $concepto, $matches)) {
            $numVentaConcepto = (int)$matches[1];
        }

        // 2.a. Buscar en balmanz_ventas
        $stmtV = $pdo->prepare("SELECT * FROM balmanz_ventas 
            WHERE (venta_id = :ref AND :ref != '')
               OR (id = :numRef AND :numRef > 0)
               OR (id = :numConc AND :numConc > 0)
               OR (id_cliente = :cli AND (total = :debe OR total = :haber) AND DATE(created_at) = :f)
            ORDER BY id DESC LIMIT 1");
        $stmtV->execute([
            ':ref' => $referencia,
            ':numRef' => is_numeric($referencia) ? (int)$referencia : 0,
            ':numConc' => $numVentaConcepto,
            ':cli' => $idCliente,
            ':debe' => $debe,
            ':haber' => $haber,
            ':f' => $fechaDia
        ]);
        $bv = $stmtV->fetch(PDO::FETCH_ASSOC);

        if ($bv) {
            $operacion['ventaId'] = (string)$bv['venta_id'];
            $operacion['numeroVenta'] = (int)$bv['id'];
            $operacion['montoTotalOperacion'] = round((float)$bv['total'], 2);
            $operacion['usuario'] = trim((string)($bv['nombre_cajero_cobro'] ?: $bv['vendedor_cierre']));
            $operacion['modoVenta'] = (string)($bv['modo_venta'] ?? 'minorista');
            $operacion['estado'] = (string)($bv['estado'] ?? 'finalizada');

            // Pagos de la venta desde balmanz_venta_pagos
            $stmtBP = $pdo->prepare("SELECT vp.*, COALESCE(mp.nombre, 'Otro') AS metodo_nombre, COALESCE(mp.color_hex, '#6c757d') AS color_hex, mp.codigo AS metodo_codigo
                FROM balmanz_venta_pagos vp
                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                WHERE vp.venta_id = :vid AND (vp.estado IS NULL OR vp.estado != 'anulado')
                ORDER BY vp.id_venta_pago ASC");
            $stmtBP->execute([':vid' => $bv['venta_id']]);
            $pagosRaw = $stmtBP->fetchAll(PDO::FETCH_ASSOC);

            $tieneCtaCte = false;
            foreach ($pagosRaw as $p) {
                $montoPago = round((float)$p['monto'], 2);
                $codMet = strtolower(trim((string)($p['metodo_codigo'] ?? '')));
                if (in_array($codMet, ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true)) {
                    $tieneCtaCte = true;
                }
                $pagos[] = [
                    'metodo' => (string)$p['metodo_nombre'],
                    'monto' => $montoPago,
                    'referencia' => trim((string)($p['referencia'] ?? '')),
                    'detalle' => trim((string)($p['detalle_otro'] ?? '')),
                    'color' => (string)$p['color_hex'],
                    'estado' => (string)($p['estado'] ?? 'aplicado')
                ];
            }

            // Si la venta no tiene registrado el pago a cuenta corriente explícito pero generó deuda:
            if (!$tieneCtaCte && $debe > 0) {
                $pagos[] = [
                    'metodo' => 'Cuenta Corriente',
                    'monto' => $debe,
                    'referencia' => 'A crédito',
                    'detalle' => 'Cargado a cta. cte.',
                    'color' => '#7c3aed',
                    'estado' => 'aplicado'
                ];
            }

            // Artículos desde balmanz_ventas_detalles
            $stmtDet = $pdo->prepare("SELECT * FROM balmanz_ventas_detalles 
                WHERE venta_id = :vid AND (estado_item IS NULL OR estado_item != 'anulado')
                ORDER BY id ASC");
            $stmtDet->execute([':vid' => $bv['venta_id']]);
            $detallesRaw = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($detallesRaw)) {
                foreach ($detallesRaw as $d) {
                    $items[] = [
                        'producto' => (string)($d['nombre'] ?? 'Sin nombre'),
                        'codigo' => (string)($d['codigo_producto'] ?? '—'),
                        'cantidad' => round((float)($d['cantidad'] ?? 0), 3),
                        'unidad' => (string)($d['unidad'] ?? 'kg'),
                        'precio' => round((float)($d['precio'] ?? 0), 2),
                        'subtotal' => round((float)($d['subtotal'] ?? 0), 2)
                    ];
                }
            } elseif (!empty($bv['items_json'])) {
                // Fallback items_json
                $jsonItems = json_decode($bv['items_json'], true);
                if (is_array($jsonItems)) {
                    foreach ($jsonItems as $ji) {
                        $items[] = [
                            'producto' => (string)($ji['nombre'] ?? 'Sin nombre'),
                            'codigo' => (string)($ji['codProd'] ?? $ji['codigo'] ?? '—'),
                            'cantidad' => round((float)($ji['cantidad'] ?? 0), 3),
                            'unidad' => (string)($ji['unidad'] ?? 'kg'),
                            'precio' => round((float)($ji['precio'] ?? 0), 2),
                            'subtotal' => round((float)($ji['subtotal'] ?? 0), 2)
                        ];
                    }
                }
            }
        }

        // 2.b. Buscar en ventas_chofer (datos de reparto)
        $stmtRep = $pdo->prepare("SELECT vc.*, u.nombre as chofer_nombre, veh.patente as vehiculo_patente, veh.descripcion as vehiculo_descripcion
            FROM ventas_chofer vc
            LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer
            LEFT JOIN vehiculos veh ON veh.idVehiculo = vc.idVehiculo
            WHERE (vc.venta_id_balmanz = :ref AND :ref != '')
               OR (vc.idVentaConductor = :numRef AND :numRef > 0)
               OR (vc.numero_venta_balmanz = :numConc AND :numConc > 0)
               OR (vc.id_cliente = :cli AND vc.total = :monto AND DATE(vc.fecha) = :f)
            ORDER BY vc.idVentaConductor DESC LIMIT 1");
        $stmtRep->execute([
            ':ref' => $referencia,
            ':numRef' => is_numeric($referencia) ? (int)$referencia : 0,
            ':numConc' => $numVentaConcepto,
            ':cli' => $idCliente,
            ':monto' => ($debe > 0 ? $debe : $haber),
            ':f' => $fechaDia
        ]);
        $vc = $stmtRep->fetch(PDO::FETCH_ASSOC);

        if ($vc) {
            if (!$operacion['ventaId'] && !empty($vc['venta_id_balmanz'])) {
                $operacion['ventaId'] = (string)$vc['venta_id_balmanz'];
            }
            if (!$operacion['numeroVenta'] && !empty($vc['numero_venta_balmanz'])) {
                $operacion['numeroVenta'] = (int)$vc['numero_venta_balmanz'];
            }
            if (empty($operacion['usuario']) && !empty($vc['chofer_nombre'])) {
                $operacion['usuario'] = (string)$vc['chofer_nombre'];
            }

            $repartoInfo = [
                'idVentaConductor' => (int)$vc['idVentaConductor'],
                'chofer' => (string)($vc['chofer_nombre'] ?? 'Chofer'),
                'vehiculo' => trim(($vc['vehiculo_descripcion'] ?? '') . ' ' . ($vc['vehiculo_patente'] ?? '')),
                'direccionEntrega' => (string)($vc['direccion_entrega'] ?? ''),
                'formaCobro' => (string)($vc['forma_cobro'] ?? ''),
                'montoCobrar' => round((float)($vc['monto_cobrar'] ?? 0), 2),
                'montoCobrado' => round((float)($vc['monto_cobrado'] ?? 0), 2),
                'estadoEntrega' => (string)($vc['estado_entrega'] ?? ''),
                'nota' => (string)($vc['nota'] ?? '')
            ];

            // Si aún no tenemos items, buscamos en detalle_venta_chofer
            if (empty($items)) {
                $stmtDetCh = $pdo->prepare("SELECT * FROM detalle_venta_chofer WHERE idVentaConductor = :id ORDER BY idDetalleVentaConductor ASC");
                $stmtDetCh->execute([':id' => $vc['idVentaConductor']]);
                $detChRaw = $stmtDetCh->fetchAll(PDO::FETCH_ASSOC);
                foreach ($detChRaw as $dc) {
                    $items[] = [
                        'producto' => (string)($dc['nombre_producto'] ?? 'Sin nombre'),
                        'codigo' => (string)($dc['codigo_producto'] ?? '—'),
                        'cantidad' => round((float)($dc['cantidad'] ?? 0), 3),
                        'unidad' => (string)($dc['unidad'] ?? 'kg'),
                        'precio' => round((float)($dc['precio'] ?? 0), 2),
                        'subtotal' => round((float)($dc['subtotal'] ?? 0), 2)
                    ];
                }
            }

            // Si aún no hay pagos agregados:
            if (empty($pagos)) {
                $pagos[] = [
                    'metodo' => ucwords(str_replace('_', ' ', (string)($vc['forma_cobro'] ?: 'cuenta_corriente'))),
                    'monto' => $debe > 0 ? $debe : (float)$vc['total'],
                    'referencia' => 'Reparto #' . (int)$vc['idVentaConductor'],
                    'detalle' => (string)($vc['nota'] ?? ''),
                    'color' => '#7c3aed',
                    'estado' => 'aplicado'
                ];
            }
        }

        // 2.c. Fallback tabla legacy `ventas` si aún no tenemos items
        if (empty($items) && $numVentaConcepto > 0) {
            $stmtOldV = $pdo->prepare("SELECT * FROM ventas WHERE idVenta = :id LIMIT 1");
            $stmtOldV->execute([':id' => $numVentaConcepto]);
            $oldV = $stmtOldV->fetch(PDO::FETCH_ASSOC);
            if ($oldV) {
                $stmtOldD = $pdo->prepare("SELECT * FROM venta_detalle WHERE idVenta = :id");
                $stmtOldD->execute([':id' => $numVentaConcepto]);
                $oldD = $stmtOldD->fetchAll(PDO::FETCH_ASSOC);
                foreach ($oldD as $od) {
                    $items[] = [
                        'producto' => (string)($od['nombre'] ?? 'Sin nombre'),
                        'codigo' => (string)($od['codProd'] ?? '—'),
                        'cantidad' => round((float)($od['cantidad'] ?? 0), 3),
                        'unidad' => 'un',
                        'precio' => round((float)($od['precio'] ?? 0), 2),
                        'subtotal' => round((float)($od['totalLinea'] ?? 0), 2)
                    ];
                }
            }
        }
    }

    // ─── 3. RESOLVER SI ES COBRO / PAGO ───────────────────────────────────────
    $esCobro = in_array($origen, ['cobro_admin', 'cobro_cajero', 'cobro_chofer'], true)
               || ($haber > 0 && (stripos($concepto, 'cobro') !== false || stripos($concepto, 'pago') !== false));

    if (($esCobro || (!$esVenta && !$esDevolucion && $haber > 0)) && empty($pagos)) {
        $operacion['tipoCategoria'] = 'cobro';
        $operacion['tipoLabel'] = ($origen === 'cobro_admin')
            ? 'Cobro Administrativo'
            : (($origen === 'cobro_cajero') ? 'Cobro en Caja' : 'Cobro / Pago');

        $idCobroRef = (strpos($referencia, 'COB-') === 0) ? (int)str_replace('COB-', '', $referencia) : (is_numeric($referencia) ? (int)$referencia : 0);
        $idMcjRef = (strpos($referencia, 'MCJ-') === 0) ? (int)str_replace('MCJ-', '', $referencia) : 0;

        // 3.a. Buscar en cobros_clientes
        $stmtC = $pdo->prepare("SELECT * FROM cobros_clientes 
            WHERE (idCobro = :id AND :id > 0)
               OR (idCliente = :cli AND monto = :haber AND DATE(fecha) = :f)
            ORDER BY idCobro DESC LIMIT 1");
        $stmtC->execute([':id' => $idCobroRef, ':cli' => $idCliente, ':haber' => $haber, ':f' => $fechaDia]);
        $cob = $stmtC->fetch(PDO::FETCH_ASSOC);

        if ($cob) {
            $operacion['usuario'] = (string)($cob['nombre_usuario'] ?? '');
            $operacion['estado'] = (string)($cob['estado'] ?? 'activo');
            $operacion['motivoAnulacion'] = (string)($cob['motivo_anulacion'] ?? '');
            $metodoNombre = trim((string)($cob['metodo_pago'] ?: 'Efectivo'));

            $pagos[] = [
                'metodo' => $metodoNombre,
                'monto' => round((float)$cob['monto'], 2),
                'referencia' => 'COB-' . (int)$cob['idCobro'],
                'detalle' => (string)($cob['concepto'] ?? ''),
                'color' => (stripos($metodoNombre, 'efectivo') !== false) ? '#16A34A' : ((stripos($metodoNombre, 'transf') !== false) ? '#0EA5E9' : '#F59E0B'),
                'estado' => (string)($cob['estado'] ?? 'activo')
            ];

            // Subtransferencias desde cobros_clientes_subtransferencias
            $stmtSub = $pdo->prepare("SELECT * FROM cobros_clientes_subtransferencias WHERE idCobro = :id ORDER BY idSubtransferencia ASC");
            $stmtSub->execute([':id' => $cob['idCobro']]);
            $subsRaw = $stmtSub->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($subsRaw)) {
                foreach ($subsRaw as $s) {
                    $subtransferencias[] = [
                        'monto' => round((float)$s['monto'], 2),
                        'nroComprobante' => (string)($s['nro_comprobante'] ?? '—'),
                        'banco' => (string)($s['banco_origen'] ?? '—'),
                        'observacion' => (string)($s['observacion'] ?? '')
                    ];
                }
            } elseif (!empty($cob['subtransferencias_json'])) {
                $subJ = json_decode($cob['subtransferencias_json'], true);
                if (is_array($subJ)) {
                    foreach ($subJ as $s) {
                        $subtransferencias[] = [
                            'monto' => round((float)($s['monto'] ?? 0), 2),
                            'nroComprobante' => (string)($s['nro_comprobante'] ?? $s['comprobante'] ?? '—'),
                            'banco' => (string)($s['banco_origen'] ?? $s['banco'] ?? '—'),
                            'observacion' => (string)($s['observacion'] ?? '')
                        ];
                    }
                }
            }
        }

        // 3.b. Buscar en balmanz_movimientos_caja
        if (empty($pagos)) {
            $stmtM = $pdo->prepare("SELECT m.*, mp.nombre as metodo_nombre, mp.color_hex, u.nombre as cajero_nombre
                FROM balmanz_movimientos_caja m
                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                LEFT JOIN usuario u ON u.idUsuario = m.id_cajero
                WHERE (m.id_movimiento = :id AND :id > 0)
                   OR (m.referencia = 'cobro_cta_cte' AND m.monto = :haber AND DATE(m.created_at) = :f)
                ORDER BY m.id_movimiento DESC LIMIT 1");
            $stmtM->execute([':id' => $idMcjRef, ':haber' => $haber, ':f' => $fechaDia]);
            $mcj = $stmtM->fetch(PDO::FETCH_ASSOC);

            if ($mcj) {
                if (empty($operacion['usuario']) && !empty($mcj['cajero_nombre'])) {
                    $operacion['usuario'] = (string)$mcj['cajero_nombre'];
                }
                $metodoNombre = trim((string)($mcj['metodo_nombre'] ?: 'Efectivo'));

                $pagos[] = [
                    'metodo' => $metodoNombre,
                    'monto' => round((float)$mcj['monto'], 2),
                    'referencia' => 'MCJ-' . (int)$mcj['id_movimiento'],
                    'detalle' => (string)($mcj['descripcion'] ?? ''),
                    'color' => (string)$mcj['color_hex'] ?: '#16A34A',
                    'estado' => (string)($mcj['estado'] ?? 'confirmado')
                ];

                if (!empty($mcj['subtransferencias_json'])) {
                    $subJ = json_decode($mcj['subtransferencias_json'], true);
                    if (is_array($subJ)) {
                        foreach ($subJ as $s) {
                            $subtransferencias[] = [
                                'monto' => round((float)($s['monto'] ?? 0), 2),
                                'nroComprobante' => (string)($s['nro_comprobante'] ?? $s['comprobante'] ?? '—'),
                                'banco' => (string)($s['banco_origen'] ?? $s['banco'] ?? '—'),
                                'observacion' => (string)($s['observacion'] ?? '')
                            ];
                        }
                    }
                }
            }
        }

        // 3.c. Fallback de método si no se encontró registro externo
        if (empty($pagos)) {
            $metodoDetectado = 'Efectivo';
            if (preg_match('/\[([^\]]+)\]/', $concepto, $mBracket)) {
                $metodoDetectado = trim($mBracket[1]);
            }
            $pagos[] = [
                'metodo' => $metodoDetectado,
                'monto' => $haber,
                'referencia' => $referencia ?: ('Mov. #' . $idMovimiento),
                'detalle' => $concepto,
                'color' => (stripos($metodoDetectado, 'efectivo') !== false) ? '#16A34A' : ((stripos($metodoDetectado, 'transf') !== false) ? '#0EA5E9' : '#F59E0B'),
                'estado' => 'activo'
            ];
        }
    }

    // ─── 4. AJUSTE / SALDO INICIAL / MANUAL ──────────────────────────────────
    if (empty($pagos)) {
        if ($origen === 'saldo_inicial') {
            $operacion['tipoLabel'] = 'Saldo Inicial';
        } elseif ($origen === 'cierre_ctacte') {
            $operacion['tipoLabel'] = 'Cierre de Saldo';
        } else {
            $operacion['tipoLabel'] = ($debe > 0) ? 'Cargo Manual' : 'Pago Manual';
        }

        $pagos[] = [
            'metodo' => ($debe > 0) ? 'Cargo Cuenta Corriente' : 'Acreditación Cuenta Corriente',
            'monto' => ($debe > 0) ? $debe : $haber,
            'referencia' => $referencia ?: ('Mov. #' . $idMovimiento),
            'detalle' => $concepto,
            'color' => '#6B7280',
            'estado' => 'activo'
        ];
    }

    // Totales calculados
    $totalPagos = 0.0;
    foreach ($pagos as $p) {
        $totalPagos += (float)$p['monto'];
    }

    $cantItems = count($items);
    $cantTotalProd = 0.0;
    $totalProdMonto = 0.0;
    foreach ($items as $it) {
        $cantTotalProd += (float)$it['cantidad'];
        $totalProdMonto += (float)$it['subtotal'];
    }

    echo json_encode([
        'ok' => true,
        'operacion' => $operacion,
        'pagos' => $pagos,
        'subtransferencias' => $subtransferencias,
        'items' => $items,
        'reparto' => $repartoInfo,
        'totales' => [
            'totalPagos' => round($totalPagos, 2),
            'cantidadItems' => $cantItems,
            'cantidadTotalProd' => round($cantTotalProd, 3),
            'totalProdMonto' => round($totalProdMonto, 2)
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'msg' => 'Error al cargar detalle de operación: ' . $e->getMessage()
    ]);
}
