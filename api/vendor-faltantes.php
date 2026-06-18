<?php

/**
 * Lista archivos criticos de vendor/ sin cargar Composer.
 * GET .../api/vendor-faltantes.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$root = dirname(__DIR__);
require_once $root . '/lib/vendor-check.php';

$status = landing_vendor_status($root);
$present = [];

foreach (landing_vendor_critical_files($root) as $rel) {
    $path = $root . '/' . $rel;
    if (is_file($path) && is_readable($path)) {
        $present[] = $rel;
    }
}

$topLevel = [];
$vendorDir = $root . '/vendor';
if (is_dir($vendorDir)) {
    foreach (scandir($vendorDir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $topLevel[] = $entry . (is_dir($vendorDir . '/' . $entry) ? '/' : '');
    }
    sort($topLevel);
}

echo json_encode([
    'ok' => $status['ok'],
    'missing' => $status['missing'],
    'present_count' => count($present),
    'critical_count' => count(landing_vendor_critical_files($root)),
    'vendor_top_level' => $topLevel,
    'hint' => $status['ok']
        ? 'vendor/ completo en archivos criticos.'
        : 'Suba las partes faltantes desde deploy/vendor-partes/ (LEEME.txt). Extraiga en dominoled_pro/, no solo en vendor/.',
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
