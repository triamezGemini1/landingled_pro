<?php
$c = require __DIR__ . '/../config/config.php';
echo 'db=' . $c['db']['name'] . PHP_EOL;
echo 'url=' . $c['app']['base_url'] . PHP_EOL;
echo 'source=ok' . PHP_EOL;
