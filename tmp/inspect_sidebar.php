<?php
$pdo = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '');
$cols = $pdo->query('DESCRIBE items_sidebar_sub')->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['Field'].' ['.$c['Type'].']'."\n";
echo "\n--- muestra ---\n";
$rows = $pdo->query('SELECT * FROM items_sidebar_sub LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r) print_r($r);
echo "\n--- items_sidebar ---\n";
$rows2 = $pdo->query('SELECT * FROM items_sidebar')->fetchAll(PDO::FETCH_ASSOC);
foreach($rows2 as $r) print_r($r);
