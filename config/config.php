<?php

$configLocalPath = __DIR__ . '/config.local.php';

if (!file_exists($configLocalPath)) {
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "Falta config/config.local.php. Copia config.local.php.example y configúralo.\n");
        exit(1);
    }
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'Sistema no configurado. Copia config/config.local.php.example a config.local.php',
    ]);
    exit;
}

$config = require $configLocalPath;

date_default_timezone_set($config['app']['timezone'] ?? 'America/Caracas');

return $config;
