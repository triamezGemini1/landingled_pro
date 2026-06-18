<?php
/**
 * Verifica .env / config.local.php y conexión MySQL.
 * Uso en servidor: php scripts/verify-env.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];
$warnings = [];

if (!is_file($root . '/.env') && !is_file($root . '/config/config.local.php')) {
    $errors[] = 'No existe .env ni config/config.local.php. Copie .env.production.example → .env';
}

try {
    $config = require $root . '/config/config.php';
} catch (Throwable $e) {
    fwrite(STDERR, 'Error cargando config: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$db = $config['db'] ?? [];
$app = $config['app'] ?? [];

echo 'APP_ENV: ' . ($app['env'] ?? '?') . PHP_EOL;
echo 'APP_BASE_URL: ' . ($app['base_url'] ?? '(vacío)') . PHP_EOL;
echo 'DB_NAME: ' . ($db['name'] ?? '(vacío)') . PHP_EOL;
echo 'DB_USER: ' . ($db['user'] ?? '(vacío)') . PHP_EOL;

$placeholders = ['CAMBIAR_', 'TU_', 'cambiar_'];
foreach (['pass' => 'DB_PASS', 'user' => 'DB_USER'] as $key => $label) {
    $val = (string) ($db[$key] ?? '');
    foreach ($placeholders as $p) {
        if (stripos($val, $p) !== false) {
            $warnings[] = "$label parece sin configurar (valor plantilla).";
            break;
        }
    }
}

if (($config['cron']['secret'] ?? '') === '' || stripos((string) $config['cron']['secret'], 'CAMBIAR') !== false) {
    $warnings[] = 'CRON_SECRET no configurado (recordatorios automáticos no funcionarán).';
}

if (($config['mail']['smtp_pass'] ?? '') === '' || stripos((string) $config['mail']['smtp_pass'], 'CAMBIAR') !== false) {
    $warnings[] = 'MAIL_SMTP_PASS no configurado (correos no se enviarán).';
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'] ?? '127.0.0.1',
        (int) ($db['port'] ?? 3306),
        $db['name'] ?? '',
        $db['charset'] ?? 'utf8mb4'
    );
    $pdo = new PDO($dsn, $db['user'] ?? '', $db['pass'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo 'MySQL: conexión OK' . PHP_EOL;

    $estados = (int) $pdo->query('SELECT COUNT(*) FROM estados')->fetchColumn();
    echo "Tabla estados: $estados filas" . PHP_EOL;
    if ($estados === 0) {
        $errors[] = 'Tabla estados vacía. Importe database/migrations/000_estados_venezuela.sql';
    }
} catch (PDOException $e) {
    $errors[] = 'MySQL: ' . $e->getMessage();
    if (strpos($e->getMessage(), 'Access denied') !== false) {
        $errors[] = 'Revise DB_USER y DB_PASS en .env. Si la clave tiene $, use comillas simples: DB_PASS=\'su_clave\'';
    }
}

foreach ($warnings as $w) {
    fwrite(STDERR, 'AVISO: ' . $w . PHP_EOL);
}
foreach ($errors as $e) {
    fwrite(STDERR, 'ERROR: ' . $e . PHP_EOL);
}

exit($errors ? 1 : 0);
