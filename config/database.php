<?php
declare(strict_types=1);

return [
    'host' => getenv('MEDTRACK_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('MEDTRACK_DB_PORT') ?: '3306',
    'database' => getenv('MEDTRACK_DB_NAME') ?: 'medtrack',
    'username' => getenv('MEDTRACK_DB_USER') ?: '',
    'password' => getenv('MEDTRACK_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
