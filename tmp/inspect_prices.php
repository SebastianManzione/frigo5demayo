<?php
require_once dirname(__DIR__) . '/config_db_runtime.php';
$pdo = frigoDbRuntimePdo();

echo "=== TABLA PRODUCTOS ===\n";
$cols = $pdo->query('DESCRIBE productos')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['Field'].' ['.$c['Type'].'] NULL:'.$c['Null'].' DEF:'.$c['Default']."\n";

echo "\n=== TABLA CLIENTES ===\n";
$cols2 = $pdo->query('DESCRIBE clientes')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols2 as $c) echo $c['Field'].' ['.$c['Type'].'] NULL:'.$c['Null'].' DEF:'.$c['Default']."\n";

echo "\n=== TABLA PROVEEDORES ===\n";
$cols3 = $pdo->query('DESCRIBE proveedores')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols3 as $c) echo $c['Field'].' ['.$c['Type'].'] NULL:'.$c['Null'].' DEF:'.$c['Default']."\n";

echo "\n=== TABLAS RELACIONADAS CON PRECIO ===\n";
$tbls = $pdo->query("SHOW TABLES LIKE '%precio%'")->fetchAll(PDO::FETCH_COLUMN);
foreach($tbls as $t) echo $t."\n";
if(empty($tbls)) echo "(ninguna)\n";

echo "\n=== TABLAS RELACIONADAS CON MAYORISTA ===\n";
$tbls2 = $pdo->query("SHOW TABLES LIKE '%mayorista%'")->fetchAll(PDO::FETCH_COLUMN);
foreach($tbls2 as $t) echo $t."\n";
if(empty($tbls2)) echo "(ninguna)\n";

echo "\n=== TODAS LAS TABLAS ===\n";
$all = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach($all as $t) echo $t."\n";
