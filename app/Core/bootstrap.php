<?php
declare(strict_types=1);

use MedTrack\Core\Security;
use MedTrack\Core\Environment;

define('MEDTRACK_ROOT', dirname(__DIR__, 2));

require MEDTRACK_ROOT . '/app/Core/Environment.php';
Environment::load(MEDTRACK_ROOT . '/.env');

spl_autoload_register(static function (string $class): void {
    $prefix = 'MedTrack\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = MEDTRACK_ROOT . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require MEDTRACK_ROOT . '/app/Support/helpers.php';
$appConfig = require MEDTRACK_ROOT . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);
$showErrors = $appConfig['debug'] && $appConfig['environment'] !== 'production';
ini_set('display_errors', $showErrors ? '1' : '0');
ini_set('display_startup_errors', $showErrors ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
Security::startSession($appConfig);
Security::sendHeaders();
