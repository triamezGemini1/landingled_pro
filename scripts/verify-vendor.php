<?php

/**
 * Comprueba que vendor/ esté completo (sin cargar autoload.php).
 * Uso: php scripts/verify-vendor.php
 */

require_once dirname(__DIR__) . '/lib/vendor-check.php';

$root = dirname(__DIR__);
$status = landing_vendor_status($root);

if (!$status['ok']) {
    fwrite(STDERR, "vendor/ INCOMPLETO o sin permisos. Faltan:\n");
    foreach ($status['missing'] as $item) {
        fwrite(STDERR, "  - {$item}\n");
    }
    fwrite(STDERR, "\nSolucion cPanel: borre vendor/, suba dominoled_pro-vendor-solo.zip y extraiga.\n");
    exit(1);
}

echo 'vendor/ OK (' . count(landing_vendor_critical_files($root)) . " archivos criticos verificados).\n";
exit(0);
