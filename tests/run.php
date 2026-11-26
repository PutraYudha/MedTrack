<?php
declare(strict_types=1);

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Support/helpers.php';
require MEDTRACK_ROOT . '/app/Services/Validator.php';
require MEDTRACK_ROOT . '/app/Services/ScheduleBuilder.php';
require MEDTRACK_ROOT . '/app/Services/AdherenceService.php';
require MEDTRACK_ROOT . '/app/Services/LoginRateLimiter.php';
require MEDTRACK_ROOT . '/app/Core/Router.php';

use MedTrack\Core\Router;
use MedTrack\Services\AdherenceService;
use MedTrack\Services\LoginRateLimiter;
use MedTrack\Services\ScheduleBuilder;
use MedTrack\Services\Validator;

$checks = 0;
$failures = [];
$assert = static function (bool $condition, string $message) use (&$checks, &$failures): void {
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
};

$assert(Validator::username('patient-01') === null, 'Accepts a valid username.');
$assert(Validator::username('x<script>') !== null, 'Rejects unsafe username characters.');
$assert(Validator::email('not-an-email') !== null, 'Rejects malformed email.');
$assert(Validator::email(str_repeat('b', 60) . '@' . str_repeat('d', 40) . '.example') === null, 'Accepts valid email addresses longer than the old 100-character limit.');
$assert(Validator::password('short') !== null, 'Rejects a short password.');
$assert(Validator::password('a-longer-demo-password') === null, 'Accepts a sufficiently long password.');
$assert(Validator::date('2026-02-31', 'Date') !== null, 'Rejects an impossible calendar date.');
$assert(Validator::time('25:90') !== null, 'Rejects invalid time.');
$assert(Validator::text(str_repeat('n', 501), 'Note', 500, false) !== null, 'Rejects confirmation notes over 500 characters.');
$assert(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Encodes HTML output.');
$assert(display_datetime('2026-11-26 08:05:00') === '26 Nov 2026, 08:05', 'Displays server-recorded confirmation time.');
$assert(display_frequency('daily') === 'Setiap hari', 'Displays a daily medication schedule in Indonesian.');
$assert(display_frequency('weekly') === 'Hari tertentu setiap minggu', 'Displays an initial weekly medication frequency.');
$assert(display_frequency('weekly:1,3,5') === 'Setiap minggu: Senin, Rabu, Jumat', 'Displays selected weekly days in Indonesian.');
$assert(display_frequency('weekly:1,3,5@08:00,20:00') === 'Setiap minggu: Senin, Rabu, Jumat · pukul 08:00, 20:00', 'Displays weekly days and times in Indonesian.');
$_SESSION = [];
$token = csrf_token();
$_POST = ['_csrf' => $token];
$assert(csrf_is_valid(), 'Accepts a matching CSRF token.');
$_POST = ['_csrf' => 'invalid'];
$assert(!csrf_is_valid(), 'Rejects a mismatched CSRF token.');

$rateLimitDirectory = sys_get_temp_dir() . '/medtrack-rate-limit-test-' . bin2hex(random_bytes(8));
$rateLimiter = new LoginRateLimiter([
    'login_attempt_limit' => 2,
    'login_window_seconds' => 900,
], $rateLimitDirectory . '/attempts.json');
try {
    $assert(!$rateLimiter->isLimited('TestUser', '192.0.2.10'), 'Allows login attempts below the configured threshold.');
    $rateLimiter->recordFailure('TestUser', '192.0.2.10');
    $rateLimiter->recordFailure('testuser', '192.0.2.10');
    $assert($rateLimiter->isLimited('TESTUSER', '192.0.2.10'), 'Rate limits matching identities case-insensitively.');
    $rateLimiter->clear('TestUser', '192.0.2.10');
    $assert(!$rateLimiter->isLimited('testuser', '192.0.2.10'), 'Clears login failures after successful authentication.');
} finally {
    if (is_file($rateLimitDirectory . '/attempts.json')) {
        unlink($rateLimitDirectory . '/attempts.json');
    }
    if (is_dir($rateLimitDirectory)) {
        rmdir($rateLimitDirectory);
    }
}

$router = new Router();
$routeMatcher = new ReflectionMethod($router, 'match');
$routeMatcher->setAccessible(true);
$matchedRoute = $routeMatcher->invoke($router, '/doctor/patients/{patientId}', '/doctor/patients/42');
$assert($matchedRoute === ['patientId' => '42'], 'Matches a parameterized route.');
$assert($routeMatcher->invoke($router, '/doctor/patients/{patientId}', '/doctor/patients/42/extra') === null, 'Rejects a route with extra path segments.');
$assert(AdherenceService::percentage(0, 0) === null, 'Returns no percentage when no schedule is due.');
$assert(AdherenceService::percentage(2, 4) === 50.0, 'Calculates adherence percentage.');
$assert(AdherenceService::percentage(16, 21) === 76.2, 'Rounds taken schedules over all due schedules to one decimal place.');
$assert(AdherenceService::percentage(8, 4) === 100.0, 'Caps percentage at 100.');

$daily = ScheduleBuilder::build('2026-11-24', '2026-11-25', 'daily', [], ['08:00', '20:00'], 366);
$assert(count($daily) === 4, 'Creates all daily date/time combinations.');
$assert($daily[0]['time'] === '08:00:00', 'Normalizes a schedule time for MySQL.');

$weekly = ScheduleBuilder::build('2026-11-23', '2026-11-29', 'weekly', [1, 3, 5], ['09:00'], 366);
$assert(count($weekly) === 3, 'Creates only selected weekly days.');
$assert(ScheduleBuilder::build('2026-11-24', '2026-11-24', 'daily', [], ['08:00', '08:00'], 366) === [
    ['date' => '2026-11-24', 'time' => '08:00:00'],
], 'Avoids duplicate times in generated schedules.');

try {
    ScheduleBuilder::build('2026-11-23', '2026-11-29', 'weekly', [1, 8], ['09:00'], 366);
    $assert(false, 'Rejects invalid weekly day values instead of silently ignoring them.');
} catch (InvalidArgumentException) {
    $assert(true, 'Rejects invalid weekly day values instead of silently ignoring them.');
}

try {
    ScheduleBuilder::build('2026-11-24', '2026-11-24', 'daily', [], ['09:00', []], 366);
    $assert(false, 'Rejects non-string schedule time values.');
} catch (InvalidArgumentException) {
    $assert(true, 'Rejects non-string schedule time values.');
}

try {
    ScheduleBuilder::build('2026-02-31', '2026-03-01', 'daily', [], ['09:00'], 366);
    $assert(false, 'Rejects impossible schedule dates.');
} catch (InvalidArgumentException) {
    $assert(true, 'Rejects impossible schedule dates.');
}

try {
    ScheduleBuilder::build('2026-11-24', '2027-12-01', 'daily', [], ['08:00'], 366);
    $assert(false, 'Rejects schedule ranges beyond the configured limit.');
} catch (InvalidArgumentException) {
    $assert(true, 'Rejects schedule ranges beyond the configured limit.');
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, array_map(static fn (string $failure): string => 'FAIL: ' . $failure, $failures)) . PHP_EOL);
    fwrite(STDERR, count($failures) . " of {$checks} checks failed.\n");
    exit(1);
}

fwrite(STDOUT, "All {$checks} checks passed.\n");
