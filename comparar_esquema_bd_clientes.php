<?php

declare(strict_types=1);

function compareSchemaParams(): array
{
    $isCli = PHP_SAPI === 'cli';

    if ($isCli) {
        $options = getopt('', [
            'host::',
            'port::',
            'user::',
            'pass::',
            'source-db:',
            'target-db:',
        ]);

        return [
            'host' => (string)($options['host'] ?? getenv('DB_HOST') ?: 'localhost'),
            'port' => (int)($options['port'] ?? getenv('DB_PORT') ?: 3306),
            'user' => (string)($options['user'] ?? getenv('DB_USER') ?: 'root'),
            'pass' => (string)($options['pass'] ?? getenv('DB_PASS') ?: ''),
            'source_db' => (string)($options['source-db'] ?? ''),
            'target_db' => (string)($options['target-db'] ?? ''),
            'format' => 'text',
        ];
    }

    return [
        'host' => trim((string)($_GET['host'] ?? getenv('DB_HOST') ?: 'localhost')),
        'port' => (int)($_GET['port'] ?? getenv('DB_PORT') ?: 3306),
        'user' => trim((string)($_GET['user'] ?? getenv('DB_USER') ?: 'root')),
        'pass' => (string)($_GET['pass'] ?? getenv('DB_PASS') ?: ''),
        'source_db' => trim((string)($_GET['source_db'] ?? 'frigo5demayo')),
        'target_db' => trim((string)($_GET['target_db'] ?? 'sistemaxpollo')),
        'format' => 'html',
    ];
}

function compareSchemaPdo(array $params): PDO
{
    $dsn = 'mysql:host=' . $params['host'] . ';port=' . (int)$params['port'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $params['user'], $params['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('SET NAMES utf8mb4');
    return $pdo;
}

function compareSchemaFetchTables(PDO $pdo, string $dbName): array
{
    $stmt = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME');
    $stmt->execute([$dbName]);
    return array_map(static fn(array $row): string => (string)$row['TABLE_NAME'], $stmt->fetchAll());
}

function compareSchemaFetchColumns(PDO $pdo, string $dbName): array
{
    $stmt = $pdo->prepare(
        'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ?
         ORDER BY TABLE_NAME, ORDINAL_POSITION'
    );
    $stmt->execute([$dbName]);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $table = (string)$row['TABLE_NAME'];
        $column = (string)$row['COLUMN_NAME'];
        $map[$table][$column] = [
            'type' => (string)$row['COLUMN_TYPE'],
            'nullable' => (string)$row['IS_NULLABLE'],
            'default' => $row['COLUMN_DEFAULT'] === null ? 'NULL' : (string)$row['COLUMN_DEFAULT'],
            'extra' => (string)$row['EXTRA'],
        ];
    }

    return $map;
}

function compareSchemaBuildReport(array $sourceTables, array $targetTables, array $sourceColumns, array $targetColumns): array
{
    $onlySourceTables = array_values(array_diff($sourceTables, $targetTables));
    $onlyTargetTables = array_values(array_diff($targetTables, $sourceTables));
    $sharedTables = array_values(array_intersect($sourceTables, $targetTables));

    $tableDiffs = [];
    foreach ($sharedTables as $table) {
        $sourceCols = array_keys($sourceColumns[$table] ?? []);
        $targetCols = array_keys($targetColumns[$table] ?? []);

        $missingInTarget = array_values(array_diff($sourceCols, $targetCols));
        $missingInSource = array_values(array_diff($targetCols, $sourceCols));
        $typeDiffs = [];

        foreach (array_intersect($sourceCols, $targetCols) as $column) {
            $src = $sourceColumns[$table][$column];
            $dst = $targetColumns[$table][$column];
            if ($src !== $dst) {
                $typeDiffs[$column] = [
                    'source' => $src,
                    'target' => $dst,
                ];
            }
        }

        if ($missingInTarget || $missingInSource || $typeDiffs) {
            $tableDiffs[$table] = [
                'missing_in_target' => $missingInTarget,
                'missing_in_source' => $missingInSource,
                'column_diffs' => $typeDiffs,
            ];
        }
    }

    return [
        'only_source_tables' => $onlySourceTables,
        'only_target_tables' => $onlyTargetTables,
        'table_diffs' => $tableDiffs,
    ];
}

function compareSchemaRenderText(array $params, array $report): void
{
    echo "Comparacion de esquema\n";
    echo "Origen: {$params['source_db']}\n";
    echo "Destino: {$params['target_db']}\n\n";

    echo 'Tablas solo en origen: ' . count($report['only_source_tables']) . "\n";
    foreach ($report['only_source_tables'] as $table) {
        echo '  - ' . $table . "\n";
    }
    echo "\n";

    echo 'Tablas solo en destino: ' . count($report['only_target_tables']) . "\n";
    foreach ($report['only_target_tables'] as $table) {
        echo '  - ' . $table . "\n";
    }
    echo "\n";

    echo 'Tablas con diferencias de columnas: ' . count($report['table_diffs']) . "\n\n";
    foreach ($report['table_diffs'] as $table => $diff) {
        echo '[' . $table . "]\n";
        foreach ($diff['missing_in_target'] as $column) {
            echo '  - falta en destino: ' . $column . "\n";
        }
        foreach ($diff['missing_in_source'] as $column) {
            echo '  - sobra en destino: ' . $column . "\n";
        }
        foreach ($diff['column_diffs'] as $column => $colDiff) {
            echo '  - distinta: ' . $column . "\n";
            echo '    origen: ' . json_encode($colDiff['source'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            echo '    destino: ' . json_encode($colDiff['target'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        }
        echo "\n";
    }
}

function compareSchemaRenderHtml(array $params, array $report): void
{
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Comparacion de esquema</title>';
    echo '<style>body{font-family:Segoe UI,Arial,sans-serif;padding:20px;line-height:1.4}code{background:#f3f3f3;padding:2px 4px}pre{background:#f7f7f7;padding:12px;overflow:auto}h2{margin-top:28px}</style>';
    echo '</head><body>';
    echo '<h1>Comparacion de esquema</h1>';
    echo '<p>Origen: <code>' . htmlspecialchars($params['source_db']) . '</code><br>Destino: <code>' . htmlspecialchars($params['target_db']) . '</code></p>';

    echo '<h2>Tablas solo en origen</h2><pre>';
    foreach ($report['only_source_tables'] as $table) {
        echo htmlspecialchars($table) . "\n";
    }
    echo '</pre>';

    echo '<h2>Tablas solo en destino</h2><pre>';
    foreach ($report['only_target_tables'] as $table) {
        echo htmlspecialchars($table) . "\n";
    }
    echo '</pre>';

    echo '<h2>Tablas con diferencias</h2>';
    foreach ($report['table_diffs'] as $table => $diff) {
        echo '<h3><code>' . htmlspecialchars($table) . '</code></h3><pre>';
        foreach ($diff['missing_in_target'] as $column) {
            echo 'falta en destino: ' . htmlspecialchars($column) . "\n";
        }
        foreach ($diff['missing_in_source'] as $column) {
            echo 'sobra en destino: ' . htmlspecialchars($column) . "\n";
        }
        foreach ($diff['column_diffs'] as $column => $colDiff) {
            echo 'distinta: ' . htmlspecialchars($column) . "\n";
            echo '  origen: ' . htmlspecialchars(json_encode($colDiff['source'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . "\n";
            echo '  destino: ' . htmlspecialchars(json_encode($colDiff['target'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . "\n";
        }
        echo '</pre>';
    }

    echo '</body></html>';
}

$params = compareSchemaParams();

if ($params['source_db'] === '' || $params['target_db'] === '') {
    $msg = 'Debes indicar source_db y target_db.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $msg . PHP_EOL);
        exit(1);
    }
    header('Content-Type: text/plain; charset=utf-8', true, 400);
    echo $msg;
    exit;
}

try {
    $pdo = compareSchemaPdo($params);
    $sourceTables = compareSchemaFetchTables($pdo, $params['source_db']);
    $targetTables = compareSchemaFetchTables($pdo, $params['target_db']);
    $sourceColumns = compareSchemaFetchColumns($pdo, $params['source_db']);
    $targetColumns = compareSchemaFetchColumns($pdo, $params['target_db']);
    $report = compareSchemaBuildReport($sourceTables, $targetTables, $sourceColumns, $targetColumns);

    if ($params['format'] === 'text') {
        compareSchemaRenderText($params, $report);
    } else {
        compareSchemaRenderHtml($params, $report);
    }
} catch (Throwable $e) {
    $message = 'Error al comparar esquemas: ' . $e->getMessage();
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    echo $message;
}