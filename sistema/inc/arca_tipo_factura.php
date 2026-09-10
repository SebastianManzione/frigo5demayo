<?php
declare(strict_types=1);

/**
 * Reglas fiscales ARCA compartidas entre caja (api_servidor) y facturas_arca.php.
 * Emisor RI: Factura A (RI + CUIT) o B (resto). Emisor monotributo: Factura C.
 * El monto a facturar es siempre el del comprobante/pago, no el total de la venta.
 */

function arca_emisor_es_monotributo(string $condicionEmisor = ''): bool
{
    return stripos($condicionEmisor, 'Monotributo') !== false;
}

function arca_calcular_importes_iva(float $importeTotal): array
{
    $total = round($importeTotal, 2);
    $neto = round($total / 1.21, 2);
    $iva = round($total - $neto, 2);
    return [
        'total' => $total,
        'neto' => $neto,
        'iva' => $iva,
    ];
}

function arca_monto_desde_factura(array $factura): float
{
    foreach (['ImpTotal', 'importeTotal'] as $col) {
        $v = round((float)($factura[$col] ?? 0), 2);
        if ($v > 0) {
            return $v;
        }
    }
    return 0.0;
}

function arca_decidir_tipo_factura(?array $cliente, string $condicionEmisor = 'Responsable Inscripto'): array
{
    $emisorMono = arca_emisor_es_monotributo($condicionEmisor);
    $cf = [
        'idTipoFactura' => $emisorMono ? '11' : '6',
        'tipoDoc' => '99',
        'nroDoc' => '0',
        'rSocial' => 'Consumidor Final',
        'CondicionIVAReceptorId' => 5,
    ];

    if (empty($cliente) || !is_array($cliente)) {
        return $cf;
    }

    $cuit = preg_replace('/\D/', '', (string)($cliente['cuitCliente'] ?? ''));
    $dni = preg_replace('/\D/', '', (string)($cliente['nroDocCliente'] ?? ''));
    $rSocial = trim((string)($cliente['razonSocialCliente'] ?? ''));
    if ($rSocial === '') {
        $rSocial = trim((string)($cliente['nombre'] ?? ''));
    }
    if ($rSocial === '') {
        $rSocial = 'Consumidor Final';
    }

    $condIva = (int)($cliente['idCondicionIvaCliente'] ?? 0);
    $tieneCuit = strlen($cuit) === 11;
    $tipoDocCliente = (int)($cliente['tipoDocCliente'] ?? 0);

    $docTipo = '99';
    $docNro = '0';
    if ($tieneCuit) {
        $docTipo = '80';
        $docNro = $cuit;
    } elseif ($tipoDocCliente === 80 && strlen($dni) === 11) {
        $docTipo = '80';
        $docNro = $dni;
        $tieneCuit = true;
    } elseif (strlen($dni) >= 7) {
        $docTipo = (string)($tipoDocCliente > 0 ? $tipoDocCliente : 96);
        $docNro = $dni;
    }

    if ($emisorMono) {
        return [
            'idTipoFactura' => '11',
            'tipoDoc' => $docTipo,
            'nroDoc' => $docNro,
            'rSocial' => $rSocial,
            'CondicionIVAReceptorId' => $condIva === 1 ? 1 : 5,
        ];
    }

    // Emisor RI: A solo si el cliente es RI con CUIT de 11 dígitos.
    if ($condIva === 1 && $tieneCuit) {
        return [
            'idTipoFactura' => '1',
            'tipoDoc' => '80',
            'nroDoc' => $docNro,
            'rSocial' => $rSocial,
            'CondicionIVAReceptorId' => 1,
        ];
    }

    $condReceptor = 5;
    if ($tieneCuit && ($condIva === 9 || $condIva === 4)) {
        $condReceptor = 4;
    }

    return [
        'idTipoFactura' => '6',
        'tipoDoc' => $docTipo,
        'nroDoc' => $docNro,
        'rSocial' => $rSocial,
        'CondicionIVAReceptorId' => $condReceptor,
    ];
}

function arca_cargar_cliente_por_id(int $idCliente): ?array
{
    if ($idCliente <= 0 || !function_exists('get')) {
        return null;
    }
    $rows = get('clientes', $idCliente, 'idCliente');
    if (empty($rows) || !is_array($rows[0])) {
        return null;
    }
    return $rows[0];
}

function arca_es_metodo_efectivo(string $codigo): bool
{
    $codigo = strtolower(trim($codigo));
    return in_array($codigo, ['efectivo', 'cash', 'efvo'], true);
}

function arca_es_metodo_cuenta_corriente(string $codigo): bool
{
    $codigo = strtolower(trim($codigo));
    return in_array($codigo, ['cuenta_corriente', 'cta_cte', 'cuentacorriente'], true);
}

/**
 * Imputar una venta a cta cte no factura.
 * Factura un cobro posterior de esa deuda si el medio no es efectivo
 * (salvo que esté activo facturar_cobros_efectivo).
 */
function arca_debe_facturar_metodo(string $codigo, bool $facturarEfectivo = false, ?string $metodosJsonConfig = null): bool
{
    $codigo = strtolower(trim($codigo));
    if (arca_es_metodo_cuenta_corriente($codigo)) {
        return false;
    }

    if (!empty($metodosJsonConfig)) {
        $arr = json_decode($metodosJsonConfig, true);
        if (is_array($arr)) {
            $permitidosNorm = array_map(function($c) { return strtolower(trim((string)$c)); }, $arr);
            if (arca_es_metodo_efectivo($codigo)) {
                return in_array('efectivo', $permitidosNorm, true) || in_array('cash', $permitidosNorm, true) || in_array('efvo', $permitidosNorm, true);
            }
            return in_array($codigo, $permitidosNorm, true);
        }
    }

    if (arca_es_metodo_efectivo($codigo)) {
        return $facturarEfectivo;
    }
    return true;
}

function arca_resolver_cliente_desde_factura(array $factura): ?array
{
    $idVenta = (int)($factura['idVenta'] ?? 0);
    if ($idVenta > 0 && function_exists('getVenta')) {
        $venta = getVenta($idVenta);
        if (!empty($venta[0])) {
            $idCliente = (int)($venta[0]['idCliente'] ?? 0);
            if ($idCliente > 0) {
                $cli = arca_cargar_cliente_por_id($idCliente);
                if ($cli) {
                    return $cli;
                }
            }
            $codVenta = trim((string)($venta[0]['codVenta'] ?? ''));
            if ($codVenta !== '' && function_exists('consultar')) {
                try {
                    $bal = consultar(
                        ['venta_id' => $codVenta],
                        'SELECT id_cliente FROM balmanz_ventas WHERE venta_id = :venta_id LIMIT 1'
                    );
                    $idBal = (int)($bal[0]['id_cliente'] ?? 0);
                    if ($idBal > 0) {
                        return arca_cargar_cliente_por_id($idBal);
                    }
                } catch (Throwable $e) {
                    // sin tabla o sin columna
                }
            }
        }
    }

    $idComp = (int)($factura['idComprobante'] ?? 0);
    if ($idComp > 0 && function_exists('consultar')) {
        try {
            $comp = consultar(
                ['idComprobante' => $idComp],
                'SELECT datosMercadoPago FROM comprobantes_pago WHERE idComprobante = :idComprobante LIMIT 1'
            );
            $json = (string)($comp[0]['datosMercadoPago'] ?? '');
            if ($json !== '') {
                $datos = json_decode($json, true);
                $idCliComp = (int)($datos['id_cliente'] ?? 0);
                if ($idCliComp > 0) {
                    $cli = arca_cargar_cliente_por_id($idCliComp);
                    if ($cli) {
                        return $cli;
                    }
                }
            }
        } catch (Throwable $e) {
            // sin tabla
        }
    }

    $doc = preg_replace('/\D/', '', (string)($factura['DocNro'] ?? ($factura['nroDoc'] ?? '')));
    if (strlen($doc) === 11 && function_exists('consultar')) {
        try {
            $porCuit = consultar(
                ['cuit' => $doc],
                'SELECT * FROM clientes WHERE REPLACE(REPLACE(REPLACE(cuitCliente, "-", ""), " ", ""), ".", "") = :cuit LIMIT 1'
            );
            if (!empty($porCuit[0])) {
                return $porCuit[0];
            }
        } catch (Throwable $e) {
            // sin columna
        }
    }

    return null;
}

function arca_nombre_tipo_factura(int $idTipo): string
{
    return match ($idTipo) {
        1 => 'Factura A',
        2 => 'Nota de Débito A',
        3 => 'Nota de Crédito A',
        6 => 'Factura B',
        7 => 'Nota de Débito B',
        8 => 'Nota de Crédito B',
        11 => 'Factura C',
        12 => 'Nota de Débito C',
        13 => 'Nota de Crédito C',
        default => 'Tipo ' . $idTipo,
    };
}

/**
 * Pendiente ARCA para un cobro de cuenta corriente (caja admin, PDO).
 * No interrumpe el cobro si falla.
 */
function arca_insertar_pendiente_cobro_ctacte_pdo(
    PDO $pdo,
    int $idCliente,
    float $monto,
    string $codigoMetodo,
    string $nombreMetodo,
    string $referencia,
    bool $facturarEfectivo = false
): void {
    if ($idCliente <= 0 || $monto <= 0 || !arca_debe_facturar_metodo($codigoMetodo, $facturarEfectivo)) {
        return;
    }

    try {
        $ptoVta = 1;
        $condicionEmisor = 'Responsable Inscripto';
        $cfg = $pdo->query('SELECT afip_pto_vta, afip_condicion_iva FROM config WHERE idConfig = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (is_array($cfg)) {
            if ((int)($cfg['afip_pto_vta'] ?? 0) > 0) {
                $ptoVta = (int)$cfg['afip_pto_vta'];
            }
            $condicionEmisor = (string)($cfg['afip_condicion_iva'] ?? $condicionEmisor);
        }

    $stCli = $pdo->prepare('SELECT nombre, cuitCliente, razonSocialCliente, idCondicionIvaCliente, tipoDocCliente, nroDocCliente FROM clientes WHERE idCliente = :id LIMIT 1');
    $stCli->execute([':id' => $idCliente]);
    $cliente = $stCli->fetch(PDO::FETCH_ASSOC) ?: null;
    $tipo = arca_decidir_tipo_factura($cliente, $condicionEmisor);
    $imps = arca_calcular_importes_iva($monto);

    $datosMp = json_encode([
        'fuente' => 'cobro_cta_cte',
        'id_cliente' => $idCliente,
        'metodo_codigo' => $codigoMetodo,
        'metodo_nombre' => $nombreMetodo,
        'referencia' => $referencia,
    ], JSON_UNESCAPED_UNICODE);

    $stComp = $pdo->prepare("INSERT INTO comprobantes_pago
        (idVenta, archivo, estado, fechaAprobacion, observaciones, idOrigenComprobante, referenciaPago, monto, datosMercadoPago)
        VALUES (0, '', 'aprobado', NOW(), :obs, 0, :ref, :monto, :mp)");
    $stComp->execute([
        ':obs' => 'Cobro cuenta corriente: ' . $nombreMetodo,
        ':ref' => $referencia !== '' ? $referencia : ('CTA-' . $idCliente),
        ':monto' => number_format($monto, 2, '.', ''),
        ':mp' => $datosMp,
    ]);
    $idComprobante = (int)$pdo->lastInsertId();
    if ($idComprobante <= 0) {
        return;
    }

    $obs = 'Pendiente ARCA (auto) - metodo: ' . trim($nombreMetodo) . ' [' . trim($codigoMetodo) . '] - cobro cuenta corriente';
    if ($referencia !== '') {
        $obs .= ' ref: ' . $referencia;
    }

    $stFa = $pdo->prepare("INSERT INTO facturas_arca
        (idVenta, idComprobante, idTipoFactura, ptoVenta, PtoVta, CbteTipo, tipoDoc, DocTipo, nroDoc, DocNro,
         importeTotal, ImpTotal, importeNeto, ImpNeto, importeIVA, ImpIva, fechaEmision, fecha, concepto,
         observaciones, observacion, rSocial, moneda, cae)
        VALUES (0, :idComp, :tipo1, :pto1, :pto2, :tipo2, :docTipo1, :docTipo2, :docNro1, :docNro2,
         :total1, :total2, :neto1, :neto2, :iva1, :iva2, NOW(), NOW(), 1,
         :obs1, :obs2, :rSocial, 'PES', '')");
    $stFa->execute([
        ':idComp' => $idComprobante,
        ':tipo1' => (int)$tipo['idTipoFactura'],
        ':tipo2' => (int)$tipo['idTipoFactura'],
        ':pto1' => $ptoVta,
        ':pto2' => $ptoVta,
        ':docTipo1' => (int)$tipo['tipoDoc'],
        ':docTipo2' => (int)$tipo['tipoDoc'],
        ':docNro1' => (string)$tipo['nroDoc'],
        ':docNro2' => (string)$tipo['nroDoc'],
        ':total1' => $imps['total'],
        ':total2' => $imps['total'],
        ':neto1' => $imps['neto'],
        ':neto2' => $imps['neto'],
        ':iva1' => $imps['iva'],
        ':iva2' => $imps['iva'],
        ':obs1' => $obs,
        ':obs2' => $obs,
        ':rSocial' => (string)$tipo['rSocial'],
    ]);

    $idFa = (int)$pdo->lastInsertId();
    if ($idFa > 0) {
        try {
            $pdo->prepare('UPDATE comprobantes_pago SET idFacturaArca = :fa WHERE idComprobante = :c')
                ->execute([':fa' => $idFa, ':c' => $idComprobante]);
        } catch (Throwable $e) {
            // columna opcional
        }
    }
    } catch (Throwable $e) {
        // El cobro de cta cte no debe fallar por ARCA.
    }
}
