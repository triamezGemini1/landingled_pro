<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$root = dirname(__DIR__);
require_once $root . '/lib/vendor-check.php';

$vendorStatus = landing_vendor_status($root);

$checks = [
    'php' => PHP_VERSION,
    'config_php' => is_file($root . '/config/config.php'),
    'config_loader' => is_file($root . '/lib/ConfigLoader.php'),
    'database_lib' => is_file($root . '/lib/Database.php'),
    'estado_service' => is_file($root . '/lib/EstadoService.php'),
    'vendor_autoload' => is_file($root . '/vendor/autoload.php'),
    'env_file' => is_file($root . '/.env'),
    'config_local' => is_file($root . '/config/config.local.php'),
    'vendor_complete' => $vendorStatus['ok'],
    'vendor_missing' => $vendorStatus['missing'],
];

$dbName = null;
$dbOk = false;
$estadosCount = null;
$error = null;
$hint = null;

if (!$vendorStatus['ok']) {
    $hint = 'vendor/ INCOMPLETO en el servidor (cPanel): 1) Borre la carpeta vendor/ entera. '
        . '2) Suba deploy/dominoled_pro-vendor-solo.zip a dominoled_pro/. '
        . '3) Extraiga el ZIP. 4) Permisos: carpetas 755, archivos 644. '
        . 'No mezcle subidas parciales; debe existir vendor/ralouphie/getallheaders/src/getallheaders.php';
} elseif ($checks['env_file'] && $checks['config_local']) {
    $hint = 'Tiene .env y config.local.php: .env tiene prioridad. Revise DB_HOST=localhost y DB_NAME de cPanel.';
}

if ($vendorStatus['ok']) {
    try {
        $config = require $root . '/config/config.php';
        $dbName = $config['db']['name'] ?? null;
        require_once $root . '/lib/Database.php';
        $pdo = Database::connection($config['db']);
        $dbOk = true;
        $estadosCount = (int) $pdo->query('SELECT COUNT(*) FROM estados')->fetchColumn();
    } catch (Throwable $e) {
        $error = $e->getMessage();
        if (str_contains($e->getMessage(), 'Connection refused') || str_contains($e->getMessage(), '2002')) {
            $hint = 'MySQL: use DB_HOST=localhost (no 127.0.0.1), usuario y base de cPanel (ej. laestaci2_dominoled_crm).';
        } elseif (str_contains($e->getMessage(), 'dotenv') || str_contains($e->getMessage(), '.env')) {
            $hint = 'Edite .env en cPanel: solo lineas NOMBRE=valor. Sin JSON, sin [{. Copie .env.production.example y complete DB_* y ADMIN_*.';
        } elseif (str_contains($e->getMessage(), 'Access denied')) {
            $hint = 'Clave o usuario MySQL incorrectos. Revise DB_USER y DB_PASS en .env.';
        }
    }
}

echo json_encode([
    'ok' => $dbOk && $estadosCount > 0,
    'checks' => $checks,
    'db' => $dbName,
    'db_ok' => $dbOk,
    'estados_count' => $estadosCount,
    'error' => $error,
    'hint' => $hint,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
