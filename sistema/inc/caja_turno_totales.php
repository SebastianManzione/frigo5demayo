<?php

function cajaAliasCodigoMetodo(string $codigo, string $nombre = ''): string
{
  $c = strtolower(trim($codigo));
  $n = strtolower(trim($nombre));
  $blob = trim($c . ' ' . $n);

  if (in_array($c, ['qr', 'mercadopago', 'mercado_pago', 'mp', 'qr_mp'], true)
      || strpos($blob, 'qr') !== false
      || strpos($blob, 'mercado pago') !== false
      || strpos($blob, 'mercadopago') !== false) {
    return 'qr';
  }
  if (in_array($c, ['cuenta_dni', 'cuentadni', 'dni', 'transferencia', 'transfer', 'banco', 'cbu'], true)
      || strpos($blob, 'cuenta dni') !== false
      || strpos($blob, 'transfer') !== false) {
    return 'transferencia';
  }
  if (in_array($c, ['cuenta_corriente', 'cta_cte', 'cuentacorriente', 'ctacte'], true)
      || strpos($blob, 'cuenta corriente') !== false) {
    return 'cuenta_corriente';
  }
  if (in_array($c, ['efectivo', 'cash'], true) || $n === 'efectivo') {
    return 'efectivo';
  }
  if (in_array($c, ['tarjeta', 'debito', 'crédito', 'credito', 'visa', 'mastercard', 'naranja', 'card'], true)
      || strpos($blob, 'tarjeta') !== false) {
    return 'tarjeta';
  }
  if (in_array($c, ['cheque', 'cheques'], true) || strpos($blob, 'cheque') !== false) {
    return 'cheque';
  }
  return $c !== '' ? $c : preg_replace('/\s+/', '_', $n);
}

function cajaEsFamiliaMetodo(string $codigo, string $nombre, string $familia): bool
{
  return cajaAliasCodigoMetodo($codigo, $nombre) === $familia;
}

function cajaCodigosFamiliaMetodo(string $codigo, string $nombre = ''): array
{
  $alias = cajaAliasCodigoMetodo($codigo, $nombre);
  $familias = [
    'qr' => ['qr', 'mercadopago', 'mercado_pago', 'mp', 'qr_mp'],
    'efectivo' => ['efectivo', 'cash'],
    'transferencia' => ['cuenta_dni', 'cuentadni', 'dni', 'transferencia', 'transfer', 'banco', 'cbu'],
    'cuenta_corriente' => ['cuenta_corriente', 'cta_cte', 'cuentacorriente', 'ctacte'],
    'tarjeta' => ['tarjeta', 'debito', 'credito', 'crédito', 'visa', 'mastercard', 'naranja', 'card'],
    'cheque' => ['cheque', 'cheques'],
  ];
  $codigos = $familias[$alias] ?? [];
  $c = strtolower(trim($codigo));
  if ($c !== '' && !in_array($c, $codigos, true)) {
    $codigos[] = $c;
  }
  return $codigos !== [] ? array_values($codigos) : [$c !== '' ? $c : 'sin_metodo'];
}

function cajaCodigosExactosDeFiltro(string $codigoFiltro, string $nombreFiltro = ''): array
{
  $c = strtolower(trim($codigoFiltro));
  if ($c === '') {
    return [];
  }
  if (cajaEsFamiliaMetodo($c, $nombreFiltro, 'efectivo')) {
    return ['efectivo', 'cash'];
  }
  return [$c];
}

function cajaFilaCoincideCodigoMetodo(string $codigoFila, string $nombreFila, string $codigoFiltro, string $nombreFiltro = '', bool $vacioEsEfectivo = false): bool
{
  $filtro = strtolower(trim($codigoFiltro));
  if ($filtro === '') {
    return true;
  }
  $codigos = cajaCodigosExactosDeFiltro($filtro, $nombreFiltro);
  $fila = strtolower(trim($codigoFila));
  if ($fila !== '' && in_array($fila, $codigos, true)) {
    return true;
  }
  if ($vacioEsEfectivo && $fila === '' && cajaEsFamiliaMetodo($filtro, $nombreFiltro, 'efectivo')) {
    $n = strtolower(trim($nombreFila));
    return $n === '' || $n === 'sin metodo' || $n === 'sin método' || in_array($n, ['efectivo', 'cash'], true);
  }
  return false;
}

function cajaNormalizarMetodoMovimiento(array $row): array
{
  $codigo = strtolower(trim((string)($row['metodo_codigo'] ?? $row['codigo_metodo'] ?? $row['codigo'] ?? '')));
  $nombre = trim((string)($row['metodo_nombre'] ?? $row['nombre'] ?? ''));
  $tipo = (string)($row['tipo'] ?? '');
  $ref = strtolower(trim((string)($row['referencia'] ?? '')));
  $desc = strtolower(trim((string)($row['descripcion'] ?? $row['detalle_extra'] ?? '')));
  $blob = trim($ref . ' ' . $desc);
  $esNc = ($ref === 'nota_credito' || $ref === 'nota-credito' || $ref === 'nc' || strpos($blob, 'credit') !== false);
  if ($codigo === '' && !$esNc && in_array($tipo, ['ingreso', 'egreso', 'tirada_buzon'], true)) {
    $codigo = 'efectivo';
    if ($nombre === '' || strcasecmp($nombre, 'Sin metodo') === 0 || strcasecmp($nombre, 'Sin método') === 0) {
      $nombre = 'Efectivo';
    }
  }
  $row['metodo_codigo'] = $codigo;
  $row['codigo_metodo'] = $codigo;
  $row['metodo_nombre'] = $nombre !== '' ? $nombre : ($codigo !== '' ? $codigo : 'Sin metodo');
  return $row;
}

function cajaSqlTexto(string $expr): string
{
  return 'CONVERT((' . $expr . ') USING utf8mb4) COLLATE utf8mb4_unicode_ci';
}

function cajaSqlEqTexto(string $left, string $right): string
{
  return cajaSqlTexto($left) . ' = ' . cajaSqlTexto($right);
}

function cajaSqlInTexto(string $expr, array $valores): string
{
  $lits = [];
  foreach ($valores as $valor) {
    $lits[] = cajaSqlTexto("'" . str_replace("'", "''", (string)$valor) . "'");
  }
  if ($lits === []) {
    return '0';
  }
  return cajaSqlTexto($expr) . ' IN (' . implode(', ', $lits) . ')';
}

function cajaSqlLikeTexto(string $expr, string $patron): string
{
  return cajaSqlTexto($expr) . ' LIKE ' . cajaSqlTexto("'" . str_replace("'", "''", $patron) . "'");
}

function cajaSqlCoalesceTexto(array $exprs, string $fallback = "''"): string
{
  $partes = [];
  foreach ($exprs as $expr) {
    $partes[] = cajaSqlTexto((string)$expr);
  }
  $partes[] = cajaSqlTexto($fallback);
  return 'COALESCE(' . implode(', ', $partes) . ')';
}

function cajaSqlWhereNotasCreditoDelTurno(int $idTurno, string $alias = 'nc'): string
{
  $id = max(0, (int)$idTurno);
  $a = preg_replace('/[^a-zA-Z0-9_]+/', '', $alias);
  if ($a === '') {
    $a = 'nc';
  }
  $estadoAplicado = cajaSqlEqTexto("vp.estado", "'aplicado'");
  $ventaIn = cajaSqlEqTexto("{$a}.venta_id", 'vp.venta_id');
  return "(
    {$a}.id_turno_caja = {$id}
    OR (
      COALESCE({$a}.id_turno_caja, 0) = 0
      AND EXISTS (
        SELECT 1
        FROM balmanz_venta_pagos vp
        WHERE vp.id_turno_caja = {$id}
          AND $estadoAplicado
          AND $ventaIn
      )
    )
    OR EXISTS (
      SELECT 1
      FROM balmanz_caja_turnos t
      WHERE t.id_turno_caja = {$id}
        AND {$a}.created_at >= t.opened_at
        AND {$a}.created_at <= COALESCE(t.closed_at, NOW())
        AND (
          {$a}.id_cajero = t.id_cajero
          OR COALESCE({$a}.id_turno_caja, 0) = 0
        )
    )
  )";
}

function cajaSqlWhereMovimientoNotaCredito(string $alias = 'm'): string
{
  $a = preg_replace('/[^a-zA-Z0-9_]+/', '', $alias);
  if ($a === '') {
    $a = 'm';
  }
  $ref = cajaSqlTexto("COALESCE({$a}.referencia, '')");
  $desc = cajaSqlTexto("COALESCE({$a}.descripcion, '')");
  $blob = "CONCAT($ref, ' ', $desc)";
  return "(
    " . cajaSqlLikeTexto("LOWER($blob)", '%credit%') . "
    OR " . cajaSqlLikeTexto("LOWER($blob)", '%crédit%') . "
    OR " . cajaSqlLikeTexto("LOWER($blob)", '%crédito%') . "
    OR " . cajaSqlInTexto("LOWER(TRIM($ref))", ['nota_credito', 'nota-credito', 'nc', 'n/c']) . "
  )";
}

function cajaTextoEsNotaCredito(string $referencia, string $descripcion = ''): bool
{
  $blob = strtolower(trim($referencia . ' ' . $descripcion));
  $blob = strtr($blob, [
    'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
    'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u',
  ]);
  if ($blob === '') {
    return false;
  }
  return strpos($blob, 'credit') !== false
    || strpos($blob, 'nota de c') !== false
    || strpos($blob, 'n/c') !== false
    || (bool)preg_match('/(^|[^a-z])nc([^a-z]|$)/', $blob);
}

function cajaMontoCajaDeNota(array $nc): array
{
  $montoCaja = round((float)($nc['monto_caja'] ?? 0), 2);
  $montoCta = round((float)($nc['monto_cta'] ?? $nc['monto_cta_cte'] ?? 0), 2);
  $total = round((float)($nc['total'] ?? 0), 2);
  if ($montoCaja <= 0.001 && $montoCta <= 0.001 && $total > 0.001) {
    $montoCaja = $total;
  }
  return [$montoCaja, $montoCta, $total];
}

function cajaBrutoEfectivoDeMetodos(array $metodos): float
{
  $total = 0.0;
  foreach ($metodos as $metodo) {
    $codigo = (string)($metodo['codigo'] ?? $metodo['codigo_metodo'] ?? '');
    $nombre = (string)($metodo['nombre'] ?? $metodo['nombre_metodo'] ?? $metodo['metodo'] ?? '');
    if (!cajaEsFamiliaMetodo($codigo, $nombre, 'efectivo')) {
      continue;
    }
    $total += (float)($metodo['total_bruto'] ?? $metodo['total'] ?? 0);
  }
  return round($total, 2);
}

function cajaRepartirMontoNcEntrePagos(array $pagos, float $monto): array
{
  $monto = round($monto, 2);
  if ($monto <= 0.001) {
    return [];
  }
  $suma = 0.0;
  foreach ($pagos as $pago) {
    $suma = round($suma + (float)($pago['total'] ?? $pago['monto'] ?? 0), 2);
  }
  if ($suma <= 0.001) {
    return [[
      'id_metodo_pago' => 0,
      'codigo' => '',
      'nombre' => 'Pago',
      'total' => $monto,
    ]];
  }
  $rows = [];
  $asignado = 0.0;
  $ultimo = count($pagos) - 1;
  foreach ($pagos as $idx => $pago) {
    $partePago = (float)($pago['total'] ?? $pago['monto'] ?? 0);
    $parte = ($idx === $ultimo)
      ? round($monto - $asignado, 2)
      : round($monto * ($partePago / $suma), 2);
    if ($parte <= 0.001) {
      continue;
    }
    $asignado = round($asignado + $parte, 2);
    $rows[] = [
      'id_metodo_pago' => (int)($pago['id_metodo_pago'] ?? 0),
      'codigo' => strtolower(trim((string)($pago['codigo'] ?? ''))),
      'nombre' => (string)($pago['nombre'] ?? $pago['metodo'] ?? 'Pago'),
      'total' => $parte,
    ];
  }
  return $rows !== [] ? $rows : [[
    'id_metodo_pago' => 0,
    'codigo' => '',
    'nombre' => 'Pago',
    'total' => $monto,
  ]];
}

function cajaSqlsNotasCreditoDelTurno(int $idTurno): array
{
  $id = max(0, (int)$idTurno);
  $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
  $ventaEq = cajaSqlEqTexto('pagos.venta_id', 'nc.venta_id');
  return [
    "SELECT nc.* FROM balmanz_notas_credito nc WHERE nc.id_turno_caja = {$id}",
    "SELECT nc.* FROM balmanz_notas_credito nc
      INNER JOIN (
        SELECT DISTINCT vp.venta_id
        FROM balmanz_venta_pagos vp
        WHERE vp.id_turno_caja = {$id} AND $estadoAplicado
      ) pagos ON $ventaEq",
    "SELECT nc.* FROM balmanz_notas_credito nc
      INNER JOIN balmanz_movimientos_caja m ON m.id_movimiento = nc.id_movimiento_caja
      WHERE m.id_turno_caja = {$id}",
    "SELECT nc.* FROM balmanz_notas_credito nc
      INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = {$id}
      WHERE nc.id_cajero = t.id_cajero
        AND nc.created_at >= t.opened_at
        AND nc.created_at <= COALESCE(t.closed_at, NOW())
        AND COALESCE(nc.id_turno_caja, 0) IN (0, {$id})",
  ];
}

function cajaNotaEstaAnulada(array $nc): bool
{
  $estado = strtolower(trim((string)($nc['estado'] ?? 'confirmada')));
  return in_array($estado, ['anulada', 'anulado', 'cancelada', 'cancelado'], true);
}

function cajaRecolectarNotasCreditoTurnoPdo(PDO $pdo, int $idTurno): array
{
  $porId = [];
  if ($idTurno <= 0) {
    return [];
  }
  foreach (cajaSqlsNotasCreditoDelTurno($idTurno) as $sql) {
    try {
      $stmt = $pdo->query($sql);
      if (!$stmt) {
        continue;
      }
      foreach ($stmt->fetchAll() ?: [] as $row) {
        if (cajaNotaEstaAnulada($row)) {
          continue;
        }
        $idNc = (int)($row['id_nota_credito'] ?? 0);
        $key = $idNc > 0 ? ('id:' . $idNc) : ('row:' . count($porId));
        $porId[$key] = $row;
      }
    } catch (Exception $eNcSql) {
      continue;
    }
  }
  return array_values($porId);
}

function cajaRecolectarNotasCreditoTurnoMysqli(mysqli $conn, int $idTurno): array
{
  $porId = [];
  if ($idTurno <= 0) {
    return [];
  }
  foreach (cajaSqlsNotasCreditoDelTurno($idTurno) as $sql) {
    try {
      $res = $conn->query($sql);
      if (!$res) {
        continue;
      }
      while ($row = $res->fetch_assoc()) {
        if (cajaNotaEstaAnulada($row)) {
          continue;
        }
        $idNc = (int)($row['id_nota_credito'] ?? 0);
        $key = $idNc > 0 ? ('id:' . $idNc) : ('row:' . count($porId));
        $porId[$key] = $row;
      }
    } catch (Throwable $eNcSql) {
      continue;
    }
  }
  return array_values($porId);
}

function cajaPagosVentaParaNcPdo(PDO $pdo, string $ventaId): array
{
  if ($ventaId === '') {
    return [];
  }
  $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
  $ventaEq = cajaSqlEqTexto('vp.venta_id', $pdo->quote($ventaId));
  $codigo = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
  $nombre = cajaSqlCoalesceTexto(['mp.nombre', "'Pago'"]);
  $stmtPagos = $pdo->query("SELECT COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0) AS id_metodo_pago,
                                     LOWER(TRIM($codigo)) AS codigo,
                                     $nombre AS nombre,
                                     COALESCE(SUM(vp.monto), 0) AS total
                              FROM balmanz_venta_pagos vp
                              LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                              WHERE $ventaEq AND $estadoAplicado
                              GROUP BY COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0),
                                       LOWER(TRIM($codigo)),
                                       $nombre");
  return $stmtPagos ? ($stmtPagos->fetchAll() ?: []) : [];
}

function cajaPagosVentaParaNcMysqli(mysqli $conn, string $ventaId): array
{
  $pagos = [];
  $ventaId = $conn->real_escape_string($ventaId);
  if ($ventaId === '') {
    return $pagos;
  }
  $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
  $ventaEq = cajaSqlEqTexto('vp.venta_id', "'$ventaId'");
  $codigo = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
  $nombre = cajaSqlCoalesceTexto(['mp.nombre', "'Pago'"]);
  $resP = $conn->query("SELECT COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0) AS id_metodo_pago,
                               LOWER(TRIM($codigo)) AS codigo,
                               $nombre AS nombre,
                               COALESCE(SUM(vp.monto), 0) AS total
                        FROM balmanz_venta_pagos vp
                        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                        WHERE $ventaEq AND $estadoAplicado
                        GROUP BY COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0),
                                 LOWER(TRIM($codigo)),
                                 $nombre");
  if ($resP) {
    while ($pago = $resP->fetch_assoc()) {
      $pagos[] = $pago;
    }
  }
  return $pagos;
}

function cajaDevolucionesDeNotaPdo(PDO $pdo, int $idNota): array
{
  if ($idNota <= 0) {
    return [];
  }
  try {
    $codigo = cajaSqlCoalesceTexto(['d.codigo_metodo', 'mp.codigo', "''"]);
    $nombre = cajaSqlCoalesceTexto(['d.nombre_metodo', 'mp.nombre', "'Pago'"]);
    $tipo = cajaSqlCoalesceTexto(['d.tipo', "''"]);
    $stmt = $pdo->prepare("SELECT COALESCE(d.id_metodo_pago, 0) AS id_metodo_pago,
                                  LOWER(TRIM($codigo)) AS codigo,
                                  $nombre AS nombre,
                                  COALESCE(d.monto, 0) AS total,
                                  LOWER(TRIM($tipo)) AS tipo
                           FROM balmanz_notas_credito_devoluciones d
                           LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = d.id_metodo_pago
                           WHERE d.id_nota_credito = :idNota");
    $stmt->execute([':idNota' => $idNota]);
    return $stmt->fetchAll() ?: [];
  } catch (Exception $eDev) {
    return [];
  }
}

function cajaDevolucionesDeNotaMysqli(mysqli $conn, int $idNota): array
{
  $rows = [];
  if ($idNota <= 0) {
    return $rows;
  }
  $codigo = cajaSqlCoalesceTexto(['d.codigo_metodo', 'mp.codigo', "''"]);
  $nombre = cajaSqlCoalesceTexto(['d.nombre_metodo', 'mp.nombre', "'Pago'"]);
  $tipo = cajaSqlCoalesceTexto(['d.tipo', "''"]);
  $res = $conn->query("SELECT COALESCE(d.id_metodo_pago, 0) AS id_metodo_pago,
                              LOWER(TRIM($codigo)) AS codigo,
                              $nombre AS nombre,
                              COALESCE(d.monto, 0) AS total,
                              LOWER(TRIM($tipo)) AS tipo
                       FROM balmanz_notas_credito_devoluciones d
                       LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = d.id_metodo_pago
                       WHERE d.id_nota_credito = $idNota");
  if ($res) {
    while ($row = $res->fetch_assoc()) {
      $rows[] = $row;
    }
  }
  return $rows;
}

function cajaAsignarNcAMetodosDesdeNotas(array $notas, callable $pagosDeVenta, callable $devsDeNota): array
{
  $rows = [];
  foreach ($notas as $nc) {
    $idNc = (int)($nc['id_nota_credito'] ?? 0);
    $devs = $idNc > 0 ? (array)$devsDeNota($idNc) : [];
    $devsConMonto = [];
    foreach ($devs as $dev) {
      $montoDev = round((float)($dev['total'] ?? $dev['monto'] ?? 0), 2);
      if ($montoDev > 0.001) {
        $devsConMonto[] = $dev;
      }
    }
    if ($devsConMonto !== []) {
      foreach ($devsConMonto as $dev) {
        $rows[] = [
          'id_metodo_pago' => (int)($dev['id_metodo_pago'] ?? 0),
          'codigo' => strtolower(trim((string)($dev['codigo'] ?? $dev['codigo_metodo'] ?? ''))),
          'nombre' => (string)($dev['nombre'] ?? $dev['nombre_metodo'] ?? 'Pago'),
          'total' => round((float)($dev['total'] ?? $dev['monto'] ?? 0), 2),
        ];
      }
      continue;
    }
    [$montoCaja, $montoCta] = cajaMontoCajaDeNota($nc);
    $pagos = $pagosDeVenta((string)($nc['venta_id'] ?? ''));
    foreach (cajaRepartirMontoNcEntrePagos($pagos, $montoCaja) as $rowNc) {
      $rows[] = $rowNc;
    }
    if ($montoCta > 0.001) {
      $rows[] = [
        'id_metodo_pago' => 0,
        'codigo' => 'cuenta_corriente',
        'nombre' => 'Cuenta corriente',
        'total' => $montoCta,
      ];
    }
  }
  return $rows;
}

function cajaNcRowsDesdeNotasDelTurnoPdo(PDO $pdo, int $idTurno): array
{
  $notas = cajaRecolectarNotasCreditoTurnoPdo($pdo, $idTurno);
  return cajaAsignarNcAMetodosDesdeNotas(
    $notas,
    static function (string $ventaId) use ($pdo): array {
      return cajaPagosVentaParaNcPdo($pdo, $ventaId);
    },
    static function (int $idNota) use ($pdo): array {
      return cajaDevolucionesDeNotaPdo($pdo, $idNota);
    }
  );
}

function cajaNcRowsDesdeNotasDelTurnoMysqli(mysqli $conn, int $idTurno): array
{
  $notas = cajaRecolectarNotasCreditoTurnoMysqli($conn, $idTurno);
  return cajaAsignarNcAMetodosDesdeNotas(
    $notas,
    static function (string $ventaId) use ($conn): array {
      return cajaPagosVentaParaNcMysqli($conn, $ventaId);
    },
    static function (int $idNota) use ($conn): array {
      return cajaDevolucionesDeNotaMysqli($conn, $idNota);
    }
  );
}

function cajaNcRowsDesdeMovimientosTurnoPdo(PDO $pdo, int $idTurno): array
{
  if ($idTurno <= 0) {
    return [];
  }
  try {
    $idsMovNc = [];
    try {
      $stmtIds = $pdo->query("SELECT DISTINCT id_movimiento_caja FROM balmanz_notas_credito WHERE COALESCE(id_movimiento_caja, 0) > 0");
      foreach (($stmtIds ? $stmtIds->fetchAll() : []) as $rowId) {
        $idsMovNc[(int)($rowId['id_movimiento_caja'] ?? 0)] = true;
      }
    } catch (Exception $eIds) {
      $idsMovNc = [];
    }
    $estadoConfirmado = cajaSqlEqTexto('m.estado', "'confirmado'");
    $tipoEgreso = cajaSqlEqTexto('m.tipo', "'egreso'");
    $codigo = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
    $nombre = cajaSqlCoalesceTexto(['mp.nombre', "'Pago'"]);
    $stmt = $pdo->query("SELECT COALESCE(m.id_movimiento, 0) AS id_movimiento,
                                COALESCE(m.id_metodo_pago, 0) AS id_metodo_pago,
                                COALESCE(m.referencia, '') AS referencia,
                                COALESCE(m.descripcion, '') AS descripcion,
                                COALESCE(m.monto, 0) AS total,
                                LOWER(TRIM($codigo)) AS codigo,
                                $nombre AS nombre
                         FROM balmanz_movimientos_caja m
                         LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                         WHERE m.id_turno_caja = {$idTurno}
                           AND $estadoConfirmado
                           AND $tipoEgreso");
    $agrupado = [];
    foreach (($stmt ? $stmt->fetchAll() : []) as $row) {
      $idMov = (int)($row['id_movimiento'] ?? 0);
      if (!cajaTextoEsNotaCredito((string)($row['referencia'] ?? ''), (string)($row['descripcion'] ?? '')) && empty($idsMovNc[$idMov])) {
        continue;
      }
      $monto = round((float)($row['total'] ?? 0), 2);
      if ($monto <= 0.001) {
        continue;
      }
      $key = ((int)($row['id_metodo_pago'] ?? 0)) . '|' . strtolower(trim((string)($row['codigo'] ?? ''))) . '|' . (string)($row['nombre'] ?? 'Pago');
      if (!isset($agrupado[$key])) {
        $agrupado[$key] = [
          'id_metodo_pago' => (int)($row['id_metodo_pago'] ?? 0),
          'codigo' => strtolower(trim((string)($row['codigo'] ?? ''))),
          'nombre' => (string)($row['nombre'] ?? 'Pago'),
          'total' => 0.0,
        ];
      }
      $agrupado[$key]['total'] = round($agrupado[$key]['total'] + $monto, 2);
    }
    return array_values($agrupado);
  } catch (Exception $eNcMov) {
    return [];
  }
}

function cajaNcRowsDesdeMovimientosTurnoMysqli(mysqli $conn, int $idTurno): array
{
  $rows = [];
  if ($idTurno <= 0) {
    return $rows;
  }
  $idsMovNc = [];
  $resIds = $conn->query("SELECT DISTINCT id_movimiento_caja FROM balmanz_notas_credito WHERE COALESCE(id_movimiento_caja, 0) > 0");
  if ($resIds) {
    while ($rowId = $resIds->fetch_assoc()) {
      $idsMovNc[(int)($rowId['id_movimiento_caja'] ?? 0)] = true;
    }
  }
  $estadoConfirmado = cajaSqlEqTexto('m.estado', "'confirmado'");
  $tipoEgreso = cajaSqlEqTexto('m.tipo', "'egreso'");
  $codigo = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
  $nombre = cajaSqlCoalesceTexto(['mp.nombre', "'Pago'"]);
  $res = $conn->query("SELECT COALESCE(m.id_movimiento, 0) AS id_movimiento,
                              COALESCE(m.id_metodo_pago, 0) AS id_metodo_pago,
                              COALESCE(m.referencia, '') AS referencia,
                              COALESCE(m.descripcion, '') AS descripcion,
                              COALESCE(m.monto, 0) AS total,
                              LOWER(TRIM($codigo)) AS codigo,
                              $nombre AS nombre
                       FROM balmanz_movimientos_caja m
                       LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                       WHERE m.id_turno_caja = $idTurno
                         AND $estadoConfirmado
                         AND $tipoEgreso");
  $agrupado = [];
  if ($res) {
    while ($row = $res->fetch_assoc()) {
      $idMov = (int)($row['id_movimiento'] ?? 0);
      if (!cajaTextoEsNotaCredito((string)($row['referencia'] ?? ''), (string)($row['descripcion'] ?? '')) && empty($idsMovNc[$idMov])) {
        continue;
      }
      $monto = round((float)($row['total'] ?? 0), 2);
      if ($monto <= 0.001) {
        continue;
      }
      $key = ((int)($row['id_metodo_pago'] ?? 0)) . '|' . strtolower(trim((string)($row['codigo'] ?? ''))) . '|' . (string)($row['nombre'] ?? 'Pago');
      if (!isset($agrupado[$key])) {
        $agrupado[$key] = [
          'id_metodo_pago' => (int)($row['id_metodo_pago'] ?? 0),
          'codigo' => strtolower(trim((string)($row['codigo'] ?? ''))),
          'nombre' => (string)($row['nombre'] ?? 'Pago'),
          'total' => 0.0,
        ];
      }
      $agrupado[$key]['total'] = round($agrupado[$key]['total'] + $monto, 2);
    }
  }
  return array_values($agrupado);
}

function cajaNcRowsDelTurnoPdo(PDO $pdo, int $idTurno): array
{
  $rows = cajaNcRowsDesdeNotasDelTurnoPdo($pdo, $idTurno);
  if (!empty($rows)) {
    return $rows;
  }
  return cajaNcRowsDesdeMovimientosTurnoPdo($pdo, $idTurno);
}

function cajaNcRowsDelTurnoMysqli(mysqli $conn, int $idTurno): array
{
  $rows = cajaNcRowsDesdeNotasDelTurnoMysqli($conn, $idTurno);
  if (!empty($rows)) {
    return $rows;
  }
  return cajaNcRowsDesdeMovimientosTurnoMysqli($conn, $idTurno);
}

function cajaAplicarNcAListaMetodos(array $metodos, array $ncRows): array
{
  $restantesNc = [];
  foreach ($ncRows as $row) {
    $codigo = strtolower(trim((string)($row['codigo'] ?? $row['codigo_metodo'] ?? '')));
    $nombre = strtolower(trim((string)($row['nombre'] ?? $row['nombre_metodo'] ?? $row['metodo'] ?? '')));
    $restantesNc[] = [
      'id' => (int)($row['id_metodo_pago'] ?? 0),
      'codigo' => $codigo,
      'nombre' => $nombre,
      'alias' => cajaAliasCodigoMetodo($codigo, $nombre),
      'total' => round((float)($row['total'] ?? $row['monto'] ?? 0), 2),
    ];
  }

  foreach ($metodos as &$metodo) {
    $bruto = round((float)($metodo['total'] ?? 0), 2);
    $metodo['total_bruto'] = $bruto;
    $metodo['notas_credito'] = 0.0;
    $metodo['total'] = $bruto;
  }
  unset($metodo);

  $aplicar = static function (array &$metodos, array &$restantesNc, string $modo): void {
    foreach ($metodos as &$metodo) {
      $idMet = (int)($metodo['id_metodo_pago'] ?? 0);
      $codigo = strtolower(trim((string)($metodo['codigo'] ?? $metodo['codigo_metodo'] ?? '')));
      $nombre = strtolower(trim((string)($metodo['nombre'] ?? $metodo['nombre_metodo'] ?? $metodo['metodo'] ?? '')));
      $alias = cajaAliasCodigoMetodo($codigo, $nombre);
      foreach ($restantesNc as $idxNc => $ncRow) {
        if ((float)($ncRow['total'] ?? 0) <= 0.001) {
          continue;
        }
        $match = false;
        if ($modo === 'id') {
          $match = ($ncRow['id'] > 0 && $idMet > 0 && $ncRow['id'] === $idMet);
        } elseif ($modo === 'codigo') {
          $match = ($ncRow['codigo'] !== '' && $codigo !== '' && $ncRow['codigo'] === $codigo);
        } elseif ($modo === 'alias') {
          $match = ($ncRow['alias'] !== '' && $alias !== '' && $ncRow['alias'] === $alias);
        } elseif ($modo === 'nombre') {
          $match = ($ncRow['nombre'] !== '' && $ncRow['nombre'] === $nombre);
        }
        if (!$match) {
          continue;
        }
        $metodo['notas_credito'] = round((float)$metodo['notas_credito'] + (float)$ncRow['total'], 2);
        unset($restantesNc[$idxNc]);
      }
      $metodo['total'] = round(max(0, (float)$metodo['total_bruto'] - (float)$metodo['notas_credito']), 2);
    }
    unset($metodo);
  };

  $aplicar($metodos, $restantesNc, 'id');
  $aplicar($metodos, $restantesNc, 'codigo');
  $aplicar($metodos, $restantesNc, 'alias');
  $aplicar($metodos, $restantesNc, 'nombre');

  foreach ($restantesNc as $idxNc => $ncRow) {
    $aliasNc = strtolower(trim((string)($ncRow['alias'] ?? '')));
    $sinMedio = ((int)($ncRow['id'] ?? 0) <= 0)
      && trim((string)($ncRow['codigo'] ?? '')) === ''
      && ($aliasNc === '' || $aliasNc === 'pago' || $aliasNc === 'sin_metodo');
    if (!$sinMedio) {
      continue;
    }
    $ncRow['alias'] = 'qr';
    $restantesNc[$idxNc] = $ncRow;
  }
  $aplicar($metodos, $restantesNc, 'alias');

  $leftover = 0.0;
  foreach ($restantesNc as $ncRow) {
    $leftover = round($leftover + (float)($ncRow['total'] ?? 0), 2);
  }
  if ($leftover > 0.001) {
    $aplicadoQr = false;
    foreach ($metodos as &$metodo) {
      $alias = cajaAliasCodigoMetodo(
        (string)($metodo['codigo'] ?? $metodo['codigo_metodo'] ?? ''),
        (string)($metodo['nombre'] ?? $metodo['nombre_metodo'] ?? $metodo['metodo'] ?? '')
      );
      if ($alias !== 'qr') {
        continue;
      }
      $metodo['notas_credito'] = round((float)$metodo['notas_credito'] + $leftover, 2);
      $metodo['total'] = round(max(0, (float)$metodo['total_bruto'] - (float)$metodo['notas_credito']), 2);
      $aplicadoQr = true;
      break;
    }
    unset($metodo);
    if (!$aplicadoQr) {
      $metodos[] = [
        'id_metodo_pago' => 0,
        'codigo' => 'nota_credito',
        'codigo_metodo' => 'nota_credito',
        'nombre' => 'NC sin medio asignado',
        'metodo' => 'NC sin medio asignado',
        'color_hex' => '#fdba74',
        'total_bruto' => 0.0,
        'notas_credito' => $leftover,
        'total' => round(-$leftover, 2),
      ];
    }
  }

  return $metodos;
}

function cajaAjusteEfectivoConfirmadoPdo(PDO $pdo, int $idTurno): array
{
  $vacio = [
    'ingresos_efectivo' => 0.0,
    'egresos_efectivo' => 0.0,
    'tiradas_efectivo' => 0.0,
    'neto' => 0.0,
  ];
  if ($idTurno <= 0) {
    return $vacio;
  }

  $whereNcMov = cajaSqlWhereMovimientoNotaCredito('m');
  $estadoConfirmado = cajaSqlEqTexto('m.estado', "'confirmado'");
  $codigoEfectivo = cajaSqlInTexto('LOWER(TRIM(' . cajaSqlTexto('codigo') . '))', ['efectivo', 'cash']);
  $stmt = $pdo->prepare("SELECT m.tipo, COALESCE(SUM(m.monto), 0) AS total
                         FROM balmanz_movimientos_caja m
                         WHERE m.id_turno_caja = :idTurno
                           AND $estadoConfirmado
                           AND (
                                 m.id_metodo_pago IN (
                                   SELECT id_metodo_pago FROM balmanz_metodos_pago WHERE $codigoEfectivo
                                 )
                                 OR (
                                   m.id_metodo_pago IS NULL
                                   AND NOT ($whereNcMov)
                                 )
                               )
                         GROUP BY m.tipo");
  $stmt->execute([':idTurno' => $idTurno]);
  $ingresos = 0.0;
  $egresos = 0.0;
  $tiradas = 0.0;
  foreach ($stmt->fetchAll() as $row) {
    $tipo = (string)($row['tipo'] ?? '');
    $tot = round((float)($row['total'] ?? 0), 2);
    if ($tipo === 'ingreso') {
      $ingresos += $tot;
    } elseif ($tipo === 'egreso') {
      $egresos += $tot;
    } elseif ($tipo === 'tirada_buzon') {
      $tiradas += $tot;
    }
  }

  return [
    'ingresos_efectivo' => round($ingresos, 2),
    'egresos_efectivo' => round($egresos, 2),
    'tiradas_efectivo' => round($tiradas, 2),
    'neto' => round($ingresos - $egresos - $tiradas, 2),
  ];
}

function cajaNotasCreditoTotalPdo(PDO $pdo, int $idTurno): float
{
  $total = 0.0;
  foreach (cajaNcRowsDelTurnoPdo($pdo, $idTurno) as $row) {
    $total = round($total + (float)($row['total'] ?? 0), 2);
  }
  return $total;
}

function cajaPagosTurnoPdo(PDO $pdo, int $idTurno): array
{
  $vacio = [
    'ventas' => 0,
    'cobrado' => 0.0,
    'efectivo' => 0.0,
    'no_efectivo' => 0.0,
    'cuenta_corriente' => 0.0,
  ];
  if ($idTurno <= 0) {
    return $vacio;
  }
  $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
  $codigo = cajaSqlCoalesceTexto(['mp.codigo', "''"]);
  $stmt = $pdo->prepare("SELECT
                           COUNT(DISTINCT vp.venta_id) AS ventas,
                           COALESCE(SUM(vp.monto), 0) AS cobrado,
                           COALESCE(SUM(CASE WHEN " . cajaSqlInTexto("LOWER($codigo)", ['efectivo', 'cash']) . " THEN vp.monto ELSE 0 END), 0) AS efectivo,
                           COALESCE(SUM(CASE WHEN NOT (" . cajaSqlInTexto("LOWER($codigo)", ['efectivo', 'cash']) . ") THEN vp.monto ELSE 0 END), 0) AS no_efectivo,
                           COALESCE(SUM(CASE WHEN " . cajaSqlInTexto("LOWER($codigo)", ['cuenta_corriente', 'cta_cte', 'cuentacorriente', 'ctacte']) . " THEN vp.monto ELSE 0 END), 0) AS cuenta_corriente
                         FROM balmanz_venta_pagos vp
                         LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                         WHERE vp.id_turno_caja = :idTurno
                           AND $estadoAplicado");
  $stmt->execute([':idTurno' => $idTurno]);
  $row = $stmt->fetch() ?: [];
  return [
    'ventas' => (int)($row['ventas'] ?? 0),
    'cobrado' => round((float)($row['cobrado'] ?? 0), 2),
    'efectivo' => round((float)($row['efectivo'] ?? 0), 2),
    'no_efectivo' => round((float)($row['no_efectivo'] ?? 0), 2),
    'cuenta_corriente' => round((float)($row['cuenta_corriente'] ?? 0), 2),
  ];
}

function cajaPagosMetodoNetoPdo(PDO $pdo, int $idTurno): array
{
  if ($idTurno <= 0) {
    return [];
  }

  $estadoAplicado = cajaSqlEqTexto('vp.estado', "'aplicado'");
  $codigo = cajaSqlCoalesceTexto(['mp.codigo', "'sin_metodo'"]);
  $nombre = cajaSqlCoalesceTexto(['mp.nombre', "'Sin metodo'"]);
  $stmt = $pdo->prepare("SELECT COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0) AS id_metodo_pago,
                                $nombre AS metodo,
                                LOWER(TRIM($codigo)) AS codigo,
                                COALESCE(SUM(vp.monto), 0) AS total
                         FROM balmanz_venta_pagos vp
                         LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                         WHERE vp.id_turno_caja = :idTurno AND $estadoAplicado
                         GROUP BY COALESCE(mp.id_metodo_pago, vp.id_metodo_pago, 0), $nombre, LOWER(TRIM($codigo))
                         ORDER BY total DESC");
  $stmt->execute([':idTurno' => $idTurno]);
  $metodos = $stmt->fetchAll() ?: [];

  $ncRows = cajaNcRowsDelTurnoPdo($pdo, $idTurno);

  return cajaAplicarNcAListaMetodos($metodos, $ncRows);
}

function cajaTurnoAbiertoDeCajeroPdo(PDO $pdo, int $idCajero): ?array
{
  if ($idCajero <= 0) {
    return null;
  }
  $stmt = $pdo->prepare("SELECT *
                         FROM balmanz_caja_turnos
                         WHERE estado = 'abierto'
                           AND id_cajero = :idCajero
                           AND COALESCE(tipo_turno, 'cajero') = 'cajero'
                         ORDER BY id_turno_caja DESC
                         LIMIT 1");
  $stmt->execute([':idCajero' => $idCajero]);
  $row = $stmt->fetch();
  return $row ?: null;
}

function cajaAgruparMetodosQr(array $metodos): array
{
  $qr = null;
  $out = [];
  foreach ($metodos as $metodo) {
    $alias = cajaAliasCodigoMetodo(
      (string)($metodo['codigo'] ?? $metodo['codigo_metodo'] ?? ''),
      (string)($metodo['nombre'] ?? $metodo['nombre_metodo'] ?? $metodo['metodo'] ?? '')
    );
    if ($alias !== 'qr') {
      $out[] = $metodo;
      continue;
    }
    if ($qr === null) {
      $qr = $metodo;
      $qr['codigo'] = 'qr';
      $qr['codigo_metodo'] = 'qr';
      $qr['nombre'] = 'QR';
      $qr['metodo'] = 'QR';
      $qr['total'] = 0.0;
      $qr['total_bruto'] = 0.0;
      $qr['notas_credito'] = 0.0;
    }
    $qr['total'] = round((float)$qr['total'] + (float)($metodo['total'] ?? 0), 2);
    $qr['total_bruto'] = round((float)$qr['total_bruto'] + (float)($metodo['total_bruto'] ?? $metodo['total'] ?? 0), 2);
    $qr['notas_credito'] = round((float)$qr['notas_credito'] + (float)($metodo['notas_credito'] ?? 0), 2);
    if (empty($qr['color_hex']) && !empty($metodo['color_hex'])) {
      $qr['color_hex'] = $metodo['color_hex'];
    }
  }
  if ($qr !== null) {
    array_unshift($out, $qr);
  }
  return $out;
}

function cajaAplicarTotalesAFila(array $turno, array $calc): array
{
  $turno['ventas'] = $calc['ventas'];
  $turno['cobrado'] = $calc['cobrado'];
  $turno['efectivo_cobrado'] = $calc['efectivo_cobrado'];
  $turno['efectivo_esperado'] = $calc['efectivo_esperado'];
  $turno['no_efectivo'] = $calc['no_efectivo'];
  $turno['cuenta_corriente'] = $calc['cuenta_corriente'];
  $turno['fondo_inicial'] = $calc['fondo_inicial'];
  $turno['notas_credito'] = $calc['notas_credito'];
  return $turno;
}

function cajaTotalesComoCajeroPdo(PDO $pdo, array $turno): array
{
  $idTurno = (int)($turno['id_turno_caja'] ?? 0);
  $fondo = round((float)($turno['fondo_inicial'] ?? 0), 2);
  $pagos = cajaPagosTurnoPdo($pdo, $idTurno);
  $ajuste = cajaAjusteEfectivoConfirmadoPdo($pdo, $idTurno);
  $nc = cajaNotasCreditoTotalPdo($pdo, $idTurno);
  $metodos = cajaPagosMetodoNetoPdo($pdo, $idTurno);
  $cobradoNeto = 0.0;
  $noEfectivoNeto = 0.0;
  $ctaNeto = 0.0;
  foreach ($metodos as $metodo) {
    $alias = cajaAliasCodigoMetodo(
      (string)($metodo['codigo'] ?? ''),
      (string)($metodo['metodo'] ?? $metodo['nombre'] ?? '')
    );
    $neto = round((float)($metodo['total'] ?? 0), 2);
    $cobradoNeto = round($cobradoNeto + $neto, 2);
    if ($alias === 'efectivo' || $alias === 'nota_credito') {
      continue;
    }
    if ($alias === 'cuenta_corriente') {
      $ctaNeto = round($ctaNeto + $neto, 2);
    } else {
      $noEfectivoNeto = round($noEfectivoNeto + $neto, 2);
    }
  }
  $desdeMetodos = !empty($metodos);
  if (!$desdeMetodos) {
    $cobradoNeto = round(max(0, $pagos['cobrado'] - $nc), 2);
  }
  $efectivoBruto = cajaBrutoEfectivoDeMetodos($metodos);
  if (!$desdeMetodos) {
    $efectivoBruto = $pagos['efectivo'];
  }
  $efectivoEsperado = round($fondo + $efectivoBruto + (float)$ajuste['neto'], 2);

  return [
    'ventas' => $pagos['ventas'],
    'cobrado' => $cobradoNeto,
    'cobrado_bruto' => $pagos['cobrado'],
    'efectivo_cobrado' => $efectivoBruto,
    'efectivo_esperado' => $efectivoEsperado,
    'no_efectivo' => $desdeMetodos ? $noEfectivoNeto : $pagos['no_efectivo'],
    'cuenta_corriente' => $desdeMetodos ? $ctaNeto : $pagos['cuenta_corriente'],
    'fondo_inicial' => $fondo,
    'ajuste' => $ajuste,
    'notas_credito' => $nc,
  ];
}

