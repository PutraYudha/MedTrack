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
    $pdo = Database::connection();
    $result = $pdo->query('SELECT 1')->fetchColumn();
    if ((int) $result !== 1) {
        throw new RuntimeException('The database health check returned an unexpected result.');
    }

    $requiredTables = [
        'users', 'roles', 'patients', 'doctors', 'doctor_patients', 'medications',
        'therapies', 'therapy_medications', 'medication_schedules', 'medication_logs', 'audit_logs',
        'password_reset_tokens', 'reminder_deliveries',
    ];
    $existingTables = array_column($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM), 0);
    $missingTables = array_values(array_diff($requiredTables, $existingTables));
    if ($missingTables !== []) {
        fwrite(STDERR, 'Database connected, but the schema is incomplete. Missing tables: ' . implode(', ', $missingTables) . ".\n");
        exit(1);
    }

    fwrite(STDOUT, "Database connection and MedTrack schema check successful (13 required tables).\n");
} catch (Throwable $exception) {
    Logger::error('Database connection or schema check failed.', [
        'exception' => get_class($exception),
        'code' => $exception->getCode(),
    ]);
    fwrite(STDERR, "Database check failed. Check .env, enable pdo_mysql, confirm the database service is running, and verify that the MedTrack schema is imported.\n");
    exit(1);
}
