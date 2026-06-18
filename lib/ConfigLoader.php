<?php

declare(strict_types=1);

/**
 * Carga configuración desde .env y/o config.local.php.
 *
 * Prioridad (mayor gana): valores de .env > config.local.php > valores por defecto.
 * Puede usarse solo .env, solo config.local.php, o ambos a la vez.
 */
class ConfigLoader
{
    public static function load(string $configDir): array
    {
        $root = dirname($configDir);
        self::loadDotEnv($root);

        $defaults = self::defaults();
        $fromFile = self::loadLocalFile($configDir . '/config.local.php');
        $fromEnv = self::fromEnvironment();

        $config = self::mergeRecursive($defaults, $fromFile, $fromEnv);

        if (!self::isConfigured($config)) {
            self::failNotConfigured();
        }

        return $config;
    }

    private static function loadDotEnv(string $root): void
    {
        $files = [];
        if (is_file($root . '/.env')) {
            $files[] = '.env';
        }
        if (is_file($root . '/.env.local')) {
            $files[] = '.env.local';
        }

        // Sin .env no hace falta Composer (config.local.php basta para BD y estados).
        if (!$files) {
            return;
        }

        $autoload = $root . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            return;
        }

        require_once $autoload;

        if (!class_exists(\Dotenv\Dotenv::class)) {
            return;
        }

        try {
            $dotenv = \Dotenv\Dotenv::createImmutable($root, $files);
            $dotenv->safeLoad();
        } catch (\Dotenv\Exception\InvalidFileException $e) {
            throw new RuntimeException(
                'El archivo .env tiene formato invalido. Use solo lineas CLAVE=valor o comentarios con #. '
                . 'No pegue JSON. Detalle: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /** @return array<string, mixed> */
    private static function loadLocalFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $config = require $path;

        return is_array($config) ? $config : [];
    }

    /** @return array<string, mixed> */
    private static function fromEnvironment(): array
    {
        $config = [];

        $map = [
            'APP_ENV' => ['app', 'env'],
            'APP_BASE_URL' => ['app', 'base_url'],
            'APP_TIMEZONE' => ['app', 'timezone'],
            'DB_HOST' => ['db', 'host'],
            'DB_PORT' => ['db', 'port'],
            'DB_NAME' => ['db', 'name'],
            'DB_USER' => ['db', 'user'],
            'DB_PASS' => ['db', 'pass'],
            'DB_CHARSET' => ['db', 'charset'],
            'MAIL_SMTP_HOST' => ['mail', 'smtp_host'],
            'MAIL_SMTP_PORT' => ['mail', 'smtp_port'],
            'MAIL_SMTP_USER' => ['mail', 'smtp_user'],
            'MAIL_SMTP_PASS' => ['mail', 'smtp_pass'],
            'MAIL_FROM_EMAIL' => ['mail', 'from_email'],
            'MAIL_FROM_NAME' => ['mail', 'from_name'],
            'MAIL_NOTIFY_TO' => ['mail', 'notify_to'],
            'ADMIN_USERNAME' => ['admin', 'username'],
            'ADMIN_PASSWORD' => ['admin', 'password'],
            'ADMIN_EMAIL' => ['admin', 'email'],
            'TELEGRAM_BOT_TOKEN' => ['telegram', 'bot_token'],
            'PUSH_VAPID_PUBLIC' => ['push', 'vapid_public'],
            'PUSH_VAPID_PRIVATE' => ['push', 'vapid_private'],
            'PUSH_VAPID_SUBJECT' => ['push', 'vapid_subject'],
            'NOTIF_INTERVALO_HORAS' => ['notificaciones', 'intervalo_recordatorio_horas'],
            'CRON_SECRET' => ['cron', 'secret'],
        ];

        foreach ($map as $envKey => $path) {
            if (!self::envIsSet($envKey)) {
                continue;
            }
            self::setNested($config, $path, self::castEnvValue($envKey, self::env($envKey)));
        }

        return $config;
    }

    private static function envIsSet(string $key): bool
    {
        if (array_key_exists($key, $_ENV)) {
            return true;
        }

        $value = getenv($key);

        return $value !== false;
    }

    private static function env(string $key): string
    {
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }

        $value = getenv($key);

        return $value === false ? '' : (string) $value;
    }

    /** @return mixed */
    private static function castEnvValue(string $key, string $value)
    {
        if (in_array($key, ['DB_PORT', 'MAIL_SMTP_PORT', 'NOTIF_INTERVALO_HORAS'], true)) {
            return (int) $value;
        }

        return $value;
    }

    /** @param array<int, string> $path */
    private static function setNested(array &$config, array $path, $value): void
    {
        $ref = &$config;
        foreach ($path as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }

    /** @return array<string, mixed> */
    private static function defaults(): array
    {
        return [
            'db' => [
                'host' => '127.0.0.1',
                'port' => 3306,
                'name' => '',
                'user' => '',
                'pass' => '',
                'charset' => 'utf8mb4',
            ],
            'mail' => [
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_user' => '',
                'smtp_pass' => '',
                'from_email' => '',
                'from_name' => 'La Estación del Dominó',
                'notify_to' => '',
            ],
            'admin' => [
                'username' => 'admin',
                'password' => '',
                'email' => '',
            ],
            'telegram' => [
                'bot_token' => '',
            ],
            'push' => [
                'vapid_public' => '',
                'vapid_private' => '',
                'vapid_subject' => 'mailto:laestaciondeldomino@gmail.com',
            ],
            'notificaciones' => [
                'intervalo_recordatorio_horas' => 24,
            ],
            'cron' => [
                'secret' => '',
            ],
            'app' => [
                'env' => 'local',
                'timezone' => 'America/Caracas',
                'base_url' => '',
            ],
        ];
    }

    /** @param array<string, mixed> $config */
    private static function isConfigured(array $config): bool
    {
        return !empty($config['db']['name']) && !empty($config['app']['base_url']);
    }

    private static function failNotConfigured(): void
    {
        $message = 'Sistema no configurado. Use una de estas opciones:' . PHP_EOL
            . '  1) Copie .env.example a .env y complete las variables' . PHP_EOL
            . '  2) Copie config/config.local.php.example a config/config.local.php' . PHP_EOL
            . 'También puede usar ambos (.env tiene prioridad sobre config.local.php).';

        if (php_sapi_name() === 'cli') {
            fwrite(STDERR, $message . PHP_EOL);
            exit(1);
        }

        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Sistema no configurado. Configure .env o config/config.local.php',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** @param array<string, mixed> ...$arrays */
    private static function mergeRecursive(array ...$arrays): array
    {
        $result = [];
        foreach ($arrays as $array) {
            foreach ($array as $key => $value) {
                if (is_array($value) && isset($result[$key]) && is_array($result[$key])) {
                    $result[$key] = self::mergeRecursive($result[$key], $value);
                } else {
                    $result[$key] = $value;
                }
            }
        }

        return $result;
    }
}
