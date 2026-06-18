<?php

require_once __DIR__ . '/../lib/ConfigLoader.php';

$config = ConfigLoader::load(__DIR__);

date_default_timezone_set($config['app']['timezone'] ?? 'America/Caracas');

return $config;
