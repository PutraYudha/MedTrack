<?php
declare(strict_types=1);

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Support/helpers.php';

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

$checks = 0;
$failures = [];
$assert = static function (bool $condition, string $message) use (&$checks, &$failures): void {
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
};

$suites = glob(__DIR__ . '/unit/*.php') ?: [];
sort($suites, SORT_STRING);
foreach ($suites as $suitePath) {
    $suite = require $suitePath;
    if (!is_callable($suite)) {
        $failures[] = basename($suitePath) . ' must return a test-suite function.';
        continue;
    }
    $suite($assert);
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, array_map(static fn (string $failure): string => 'FAIL: ' . $failure, $failures)) . PHP_EOL);
    fwrite(STDERR, count($failures) . " of {$checks} checks failed.\n");
    exit(1);
}

fwrite(STDOUT, "All {$checks} checks passed across " . count($suites) . " suites.\n");
