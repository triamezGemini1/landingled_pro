<?php
$c = require __DIR__ . '/../config/config.php';
$pdo = new PDO('mysql:host=' . $c['db']['host'] . ';dbname=' . $c['db']['name'], $c['db']['user'], $c['db']['pass']);
foreach ($pdo->query('SELECT id, nombre FROM estados ORDER BY id') as $row) {
    echo $row['id'] . "\t" . $row['nombre'] . "\n";
}
