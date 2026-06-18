<?php

/**
 * Archivos que Composer carga al iniciar autoload.php.
 * Si falta alguno, api/diagnostico y el panel fallan aunque exista symfony/.
 */
function landing_vendor_critical_files(string $root): array
{
    return [
        'vendor/autoload.php',
        'vendor/symfony/deprecation-contracts/function.php',
        'vendor/symfony/polyfill-php80/bootstrap.php',
        'vendor/symfony/polyfill-ctype/bootstrap.php',
        'vendor/symfony/polyfill-mbstring/bootstrap.php',
        'vendor/ralouphie/getallheaders/src/getallheaders.php',
        'vendor/guzzlehttp/guzzle/src/functions_include.php',
        'vendor/phpmailer/phpmailer/src/PHPMailer.php',
        'vendor/vlucas/phpdotenv/src/Dotenv.php',
        'vendor/minishlink/web-push/src/WebPush.php',
    ];
}

/** @return array{ok: bool, missing: string[]} */
function landing_vendor_status(string $root): array
{
    $missing = [];
    foreach (landing_vendor_critical_files($root) as $rel) {
        $path = $root . '/' . $rel;
        if (!is_file($path) || !is_readable($path)) {
            $missing[] = $rel;
        }
    }

    return ['ok' => $missing === [], 'missing' => $missing];
}
