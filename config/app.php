<?php
declare(strict_types=1);

return [
    'name' => getenv('MEDTRACK_APP_NAME') ?: 'MedTrack',
    'timezone' => getenv('MEDTRACK_TIMEZONE') ?: 'Asia/Jakarta',
    'force_secure_cookies' => filter_var(getenv('MEDTRACK_FORCE_SECURE_COOKIES') ?: 'false', FILTER_VALIDATE_BOOL),
    'session_timeout_seconds' => 1800,
    'login_attempt_limit' => 5,
    'login_window_seconds' => 900,
    'schedule_generation_limit_days' => 366,
    'max_daily_schedule_times' => 12,
    'adherence_period_days' => 30,
];
