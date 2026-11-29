<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');
if (getenv('MEDTRACK_MIGRATION_DB_USER') !== false && getenv('MEDTRACK_MIGRATION_DB_USER') !== '') {
    putenv('MEDTRACK_DB_USER=' . getenv('MEDTRACK_MIGRATION_DB_USER'));
    putenv('MEDTRACK_DB_PASSWORD=' . (getenv('MEDTRACK_MIGRATION_DB_PASSWORD') ?: ''));
}
require MEDTRACK_ROOT . '/app/Core/Database.php';

use MedTrack\Core\Database;
function migrationTableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name');
    $statement->execute(['table_name' => $table]);
    return (int) $statement->fetchColumn() > 0;
}

function migrationColumns(PDO $pdo, string $table): array
{
    return array_column($pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(), 'Field');
}

function markBaseline(PDO $pdo, string $version, string $path): void
{
    $statement = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version, checksum) VALUES (:version, :checksum)');
    $statement->execute(['version' => $version, 'checksum' => hash_file('sha256', $path)]);
}

try {
    $pdo = Database::connection();
    $migrationDirectory = MEDTRACK_ROOT . '/database/migrations';
    $migrationFiles = glob($migrationDirectory . '/*.sql') ?: [];
    sort($migrationFiles, SORT_STRING);
    if ($migrationFiles === []) {
        throw new RuntimeException('No migration files were found.');
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(190) NOT NULL PRIMARY KEY,
            checksum CHAR(64) NOT NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $trackedCount = (int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
    if ($trackedCount === 0 && migrationTableExists($pdo, 'users') && migrationTableExists($pdo, 'roles')) {
        $userColumns = migrationColumns($pdo, 'users');
        $roleColumns = migrationColumns($pdo, 'roles');
        $roleNames = array_column($pdo->query('SELECT role_name FROM roles')->fetchAll(), 'role_name');
        $isStage3 = in_array('name', $userColumns, true)
            && in_array('notes', migrationColumns($pdo, 'therapies'))
            && in_array('doctor', $roleNames, true)
            && in_array('patient', $roleNames, true);
        $isLegacy = in_array('full_name', $userColumns, true)
            && in_array('admin', $roleNames, true)
            && in_array('dokter', $roleNames, true)
            && in_array('pasien', $roleNames, true);

        if ($isStage3) {
            foreach (['001_initial_schema.sql', '002_erd_attributes.sql', '003_stage3_schema.sql'] as $baselineFile) {
                $baselinePath = $migrationDirectory . '/' . $baselineFile;
                if (is_file($baselinePath)) {
                    markBaseline($pdo, $baselineFile, $baselinePath);
                }
            }
            $hasResetTokens = migrationTableExists($pdo, 'password_reset_tokens');
            $hasReminderDeliveries = migrationTableExists($pdo, 'reminder_deliveries');
            $hasSessionVersion = in_array('session_version', $userColumns, true);
            if ($hasResetTokens && $hasReminderDeliveries && $hasSessionVersion) {
                $baselinePath = $migrationDirectory . '/004_resets_reminders.sql';
                if (is_file($baselinePath)) {
                    markBaseline($pdo, '004_resets_reminders.sql', $baselinePath);
                }
            } elseif ($hasResetTokens || $hasReminderDeliveries || $hasSessionVersion) {
                throw new RuntimeException('Migration 004 appears partially applied. Inspect the schema and restore a backup before continuing.');
            }
        } elseif ($isLegacy) {
            markBaseline($pdo, '001_initial_schema.sql', $migrationDirectory . '/001_initial_schema.sql');
            if (in_array('description', $roleColumns, true)) {
                markBaseline($pdo, '002_erd_attributes.sql', $migrationDirectory . '/002_erd_attributes.sql');
            }
        } else {
            throw new RuntimeException('An unrecognized existing schema was found. Back it up and inspect it before migrating.');
        }
    }

    $applied = 0;
    foreach ($migrationFiles as $path) {
        $version = basename($path);
        $checksum = hash_file('sha256', $path);
        $lookup = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = :version');
        $lookup->execute(['version' => $version]);
        $existingChecksum = $lookup->fetchColumn();
        if ($existingChecksum !== false) {
            if (!hash_equals((string) $existingChecksum, $checksum)) {
                throw new RuntimeException("Applied migration checksum changed: {$version}.");
            }
            continue;
        }

        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException("Could not read migration: {$version}.");
        }
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $statements = array_filter(array_map('trim', explode(';', $sql)), static fn (string $statement): bool => $statement !== '');
        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }
        $record = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)');
        $record->execute(['version' => $version, 'checksum' => $checksum]);
        $applied++;
        fwrite(STDOUT, "Applied {$version}\n");
    }

    fwrite(STDOUT, $applied === 0 ? "Database schema is already up to date.\n" : "Applied {$applied} migration(s).\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration stopped. Check the database and make a backup before manual recovery. No migration after the failure was applied.\n");
    exit(1);
}
