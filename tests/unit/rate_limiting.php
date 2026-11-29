<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $directory = sys_get_temp_dir() . '/medtrack-rate-limit-test-' . bin2hex(random_bytes(8));
    $limiter = new \MedTrack\Services\LoginRateLimiter([
        'login_attempt_limit' => 2,
        'login_window_seconds' => 900,
    ], $directory . '/attempts.json');
    try {
        $assert(!$limiter->isLimited('TestUser', '192.0.2.10'), 'Allows attempts below the threshold.');
        $limiter->recordFailure('TestUser', '192.0.2.10');
        $limiter->recordFailure('testuser', '192.0.2.10');
        $assert($limiter->isLimited('TESTUSER', '192.0.2.10'), 'Rate limits identities case-insensitively.');
        $limiter->clear('TestUser', '192.0.2.10');
        $assert(!$limiter->isLimited('testuser', '192.0.2.10'), 'Clears failures after successful authentication.');
    } finally {
        if (is_file($directory . '/attempts.json')) {
            unlink($directory . '/attempts.json');
        }
        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
};
