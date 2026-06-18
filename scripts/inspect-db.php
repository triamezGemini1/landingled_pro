<?php
$c = require __DIR__ . '/../config/config.php';
$pdo = new PDO(
    'mysql:host=' . $c['db']['host'] . ';dbname=' . $c['db']['name'] . ';charset=utf8mb4',
    $c['db']['user'],
    $c['db']['pass']
);

foreach (['estados', 'solicitudes', 'usuarios'] as $table) {
    echo "=== $table ===\n";
    try {
        $cols = $pdo->query("DESCRIBE $table")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            echo $col['Field'] . ' ' . $col['Type'] . "\n";
        }
        $count = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "rows: $count\n";
        if ($table === 'estados') {
            $rows = $pdo->query('SELECT * FROM estados ORDER BY id LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
            print_r($rows);
        }
    } catch (Throwable $e) {
        echo 'ERROR: ' . $e->getMessage() . "\n";
    }
    echo "\n";
}
