<?php
declare(strict_types=1);

return [
    'driver' => getenv('DB_DRIVER') ?: 'mysql',
    'sqlite_path' => getenv('DB_SQLITE_PATH') ?: (__DIR__ . '/../database/cultural_2027.sqlite'),
    'host' => getenv('DB_HOST') ?: '10.53.20.21',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_DATABASE') ?: 'new_cultural',
    'username' => getenv('DB_USERNAME') ?: 'pbweb',
    'password' => getenv('DB_PASSWORD') ?: 'PBweb32',
    'charset' => 'utf8mb4',
];
