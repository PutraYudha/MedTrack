<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');
require MEDTRACK_ROOT . '/app/Core/Database.php';
require MEDTRACK_ROOT . '/app/Core/Logger.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'MedTrack\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = MEDTRACK_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

try {
    $config = require MEDTRACK_ROOT . '/config/app.php';
    $summary = (new \MedTrack\Services\ReminderService(\MedTrack\Core\Database::connection(), $config))->sendDueReminders();
    fwrite(STDOUT, sprintf(
        "Reminder run complete: matched=%d sent=%d failed=%d skipped=%d\n",
        $summary['matched'],
        $summary['sent'],
        $summary['failed'],
        $summary['skipped']
    ));
} catch (Throwable $exception) {
    \MedTrack\Core\Logger::error('Reminder job could not run.', ['exception' => get_class($exception)]);
    fwrite(STDERR, "Reminder job did not complete. Check the database, reminder settings, and PHP mail transport.\n");
    exit(1);
}
