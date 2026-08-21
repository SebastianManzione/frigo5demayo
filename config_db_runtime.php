<?php

function frigoDbRuntimeConfig(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $host = getenv('FRIGO_DB_HOST');
    $dbname = getenv('FRIGO_DB_NAME');
    $user = getenv('FRIGO_DB_USER');
    $pass = getenv('FRIGO_DB_PASS');

    $config = [
        'host' => $host !== false && $host !== '' ? $host : 'localhost',
        'dbname' => $dbname !== false && $dbname !== '' ? $dbname : 'frigo5demayo',
        'user' => $user !== false ? $user : 'root',
        'pass' => $pass !== false ? $pass : '',
        'charset' => 'utf8mb4',
    ];

    return $config;
}

function frigoDbConfigFromEnv(string $prefix, array $defaults = [], bool $requireNamedDb = false): array
{
    $host = getenv($prefix . 'HOST');
    $dbname = getenv($prefix . 'NAME');
    $user = getenv($prefix . 'USER');
    $pass = getenv($prefix . 'PASS');
    $charset = getenv($prefix . 'CHARSET');

    $config = [
        'host' => $host !== false && $host !== '' ? $host : ($defaults['host'] ?? 'localhost'),
        'dbname' => $dbname !== false && $dbname !== '' ? $dbname : ($defaults['dbname'] ?? ''),
        'user' => $user !== false ? $user : ($defaults['user'] ?? ''),
        'pass' => $pass !== false ? $pass : ($defaults['pass'] ?? ''),
        'charset' => $charset !== false && $charset !== '' ? $charset : ($defaults['charset'] ?? 'utf8mb4'),
    ];

    if ($requireNamedDb) {
        $missing = [];
        foreach (['dbname' => 'NAME', 'user' => 'USER', 'pass' => 'PASS'] as $key => $suffix) {
            if ($config[$key] === '') {
                $missing[] = $prefix . $suffix;
            }
        }
        if (!empty($missing)) {
            throw new RuntimeException('Faltan variables de entorno: ' . implode(', ', $missing));
        }
    }

    return $config;
}

function frigoDbRuntimeDsn(): string
{
    $cfg = frigoDbRuntimeConfig();
    return 'mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['dbname'] . ';charset=' . $cfg['charset'];
}

function frigoDbRuntimePdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = frigoDbRuntimeConfig();
    $pdo = new PDO(frigoDbRuntimeDsn(), $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('SET NAMES utf8mb4');
    return $pdo;
}

function frigoPdoFromConfig(array $cfg): PDO
{
    $pdo = new PDO(
        'mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['dbname'] . ';charset=' . ($cfg['charset'] ?? 'utf8mb4'),
        $cfg['user'],
        $cfg['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $pdo->exec('SET NAMES ' . ($cfg['charset'] ?? 'utf8mb4'));
    return $pdo;
}

function frigoDbRuntimeMysqli(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    $cfg = frigoDbRuntimeConfig();
    $conn = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['dbname']);
    if ($conn->connect_error) {
        throw new RuntimeException('Conexión BD fallida: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function frigoMysqliFromConfig(array $cfg): mysqli
{
    $conn = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['dbname']);
    if ($conn->connect_error) {
        throw new RuntimeException('Conexión BD fallida: ' . $conn->connect_error);
    }
    $conn->set_charset($cfg['charset'] ?? 'utf8mb4');
    return $conn;
}