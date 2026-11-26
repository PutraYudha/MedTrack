<?php
declare(strict_types=1);

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');
require MEDTRACK_ROOT . '/app/Core/Database.php';
require MEDTRACK_ROOT . '/app/Core/Logger.php';

use MedTrack\Core\Database;
use MedTrack\Core\Logger;

try {
    $result = Database::connection()->query('SELECT 1')->fetchColumn();
    if ((int) $result !== 1) {
        throw new RuntimeException('The database health check returned an unexpected result.');
    }

    fwrite(STDOUT, "Database connection successful.\n");
} catch (Throwable $exception) {
    Logger::error('Database connectivity check failed.', [
        'exception' => get_class($exception),
        'code' => $exception->getCode(),
    ]);
    fwrite(STDERR, "Database connection failed. Check .env, enable pdo_mysql, and confirm the database service is running.\n");
    exit(1);
}
