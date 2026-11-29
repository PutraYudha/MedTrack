<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');

$config = require MEDTRACK_ROOT . '/config/database.php';
$database = (string) $config['database'];
$dumpBinary = getenv('MEDTRACK_MYSQLDUMP_BINARY') ?: (is_executable('/usr/bin/mariadb-dump') ? '/usr/bin/mariadb-dump' : 'mysqldump');
$configuredBackupDirectory = getenv('MEDTRACK_BACKUP_DIRECTORY');
$backupDirectory = !is_string($configuredBackupDirectory) || $configuredBackupDirectory === ''
    ? MEDTRACK_ROOT . '/storage/backups'
    : (str_starts_with($configuredBackupDirectory, DIRECTORY_SEPARATOR)
        ? $configuredBackupDirectory
        : MEDTRACK_ROOT . '/' . $configuredBackupDirectory);
$temporaryDefaults = null;
$backupPath = null;
$diagnostic = '';

try {
    if ($config['username'] === '' || preg_match('/\A[a-zA-Z0-9_-]+\z/', $database) !== 1) {
        throw new RuntimeException('Database configuration is incomplete.');
    }
    if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0700, true) && !is_dir($backupDirectory)) {
        throw new RuntimeException('Could not prepare the private backup directory.');
    }
    if (is_link($backupDirectory)) {
        throw new RuntimeException('The backup directory must not be a symbolic link.');
    }
    $privateBackupDirectory = realpath($backupDirectory);
    $publicDirectory = realpath(MEDTRACK_ROOT . '/public');
    if ($privateBackupDirectory === false || $publicDirectory === false
        || str_starts_with($privateBackupDirectory . DIRECTORY_SEPARATOR, $publicDirectory . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('The backup directory must be outside the web root.');
    }
    chmod($backupDirectory, 0700);

    $temporaryDefaults = tempnam(sys_get_temp_dir(), 'medtrack-mysql-');
    if ($temporaryDefaults === false) {
        throw new RuntimeException('Could not create temporary database credentials.');
    }
    chmod($temporaryDefaults, 0600);
    $quoteOption = static function (string $value): string {
        if (str_contains($value, "\n") || str_contains($value, "\r")) {
            throw new RuntimeException('Database settings contain an invalid line break.');
        }
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    };
    $defaults = "[client]\n"
        . 'host=' . $quoteOption((string) $config['host']) . "\n"
        . 'port=' . (int) $config['port'] . "\n"
        . 'user=' . $quoteOption((string) $config['username']) . "\n"
        . 'password=' . $quoteOption((string) $config['password']) . "\n"
        . "default-character-set=utf8mb4\n";
    if (file_put_contents($temporaryDefaults, $defaults, LOCK_EX) === false) {
        throw new RuntimeException('Could not write temporary database credentials.');
    }

    $timestamp = (new DateTimeImmutable('now', new DateTimeZone((string) (require MEDTRACK_ROOT . '/config/app.php')['timezone'])))->format('Ymd-His');
    $backupPath = $backupDirectory . '/medtrack-' . $timestamp . '-' . bin2hex(random_bytes(3)) . '.sql';
    $output = fopen($backupPath, 'x+b');
    if ($output === false) {
        throw new RuntimeException('Could not create the backup file.');
    }
    chmod($backupPath, 0600);

    $command = [
        $dumpBinary,
        '--defaults-extra-file=' . $temporaryDefaults,
        '--single-transaction',
        '--skip-lock-tables',
        '--no-tablespaces',
        '--default-character-set=utf8mb4',
        $database,
    ];
    $descriptors = [0 => ['file', '/dev/null', 'r'], 1 => $output, 2 => ['pipe', 'w']];
    $processEnvironment = ['LC_ALL' => 'C'];
    $pathEnvironment = getenv('PATH');
    if (is_string($pathEnvironment)) {
        $processEnvironment['PATH'] = $pathEnvironment;
    }
    $process = proc_open($command, $descriptors, $pipes, MEDTRACK_ROOT, $processEnvironment);
    if (!is_resource($process)) {
        fclose($output);
        throw new RuntimeException('Could not start mysqldump.');
    }
    $diagnostic = trim((string) stream_get_contents($pipes[2]));
    $diagnostic = preg_replace('/(?i)using password:\s*(?:YES|NO)/', 'using password: [redacted]', $diagnostic) ?? $diagnostic;
    fclose($pipes[2]);
    fclose($output);
    $exitCode = proc_close($process);
    if ($exitCode !== 0 || !is_file($backupPath) || filesize($backupPath) === 0) {
        throw new RuntimeException('Database dump did not complete successfully.');
    }

    fwrite(STDOUT, 'Private database backup created: ' . basename($backupPath) . "\n");
} catch (Throwable $exception) {
    if (is_string($backupPath) && is_file($backupPath)) {
        unlink($backupPath);
    }
    fwrite(STDERR, "Database backup failed. Check the database settings, mysqldump availability, and storage permissions.\n");
    if ($diagnostic !== '') {
        fwrite(STDERR, $diagnostic . "\n");
    }
    exit(1);
} finally {
    if (is_string($temporaryDefaults) && is_file($temporaryDefaults)) {
        unlink($temporaryDefaults);
    }
}
