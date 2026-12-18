<?php
// Database settings. Same defaults as the Java app (forms/DB.java).
// Override with environment variables, or create includes/config.local.php returning an array.
$config = [
    'db_host' => getenv('EMS_DB_HOST') ?: 'localhost',
    'db_port' => getenv('EMS_DB_PORT') ?: '3306',
    'db_name' => getenv('EMS_DB_NAME') ?: 'eventmanagement2',
    'db_user' => getenv('EMS_DB_USER') ?: 'root',
    'db_pass' => getenv('EMS_DB_PASSWORD') !== false ? getenv('EMS_DB_PASSWORD') : '',
    'timezone' => 'Asia/Manila',
];
if (file_exists(__DIR__ . '/config.local.php')) {
    $local = require __DIR__ . '/config.local.php';
    if (is_array($local)) { $config = array_merge($config, $local); }
}
return $config;
