<?php

declare(strict_types=1);

$config = require dirname(__DIR__, 2) . '/config/config.php';

require_once dirname(__DIR__, 2) . '/lib/Database.php';
require_once dirname(__DIR__, 2) . '/lib/SolicitudService.php';

$pdo = Database::connection($config['db']);
$service = new SolicitudService($pdo, $config['app'] ?? []);

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function adminBaseUrl(array $config): string
{
    return rtrim($config['app']['base_url'] ?? '', '/') . '/admin';
}
