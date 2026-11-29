<?php
declare(strict_types=1);

return [
    'name' => getenv('MEDTRACK_APP_NAME') ?: 'MedTrack',
    'base_url' => rtrim(getenv('MEDTRACK_APP_URL') ?: 'http://127.0.0.1:8000', '/'),
    'mail_from' => getenv('MEDTRACK_MAIL_FROM') ?: '',
    'mail_host' => getenv('MEDTRACK_MAIL_HOST') ?: '',
    'mail_port' => max(1, min(65535, (int) (getenv('MEDTRACK_MAIL_PORT') ?: 587))),
    'mail_encryption' => strtolower(getenv('MEDTRACK_MAIL_ENCRYPTION') ?: 'tls'),
    'mail_username' => getenv('MEDTRACK_MAIL_USERNAME') ?: '',
    'mail_password' => getenv('MEDTRACK_MAIL_PASSWORD') ?: '',
    'reminders_enabled' => filter_var(getenv('MEDTRACK_REMINDERS_ENABLED') ?: 'false', FILTER_VALIDATE_BOOL),
    'reminder_window_minutes' => max(1, (int) (getenv('MEDTRACK_REMINDER_WINDOW_MINUTES') ?: 10)),
    'reminder_max_attempts' => max(1, (int) (getenv('MEDTRACK_REMINDER_MAX_ATTEMPTS') ?: 3)),
    'reminder_stale_minutes' => max(5, (int) (getenv('MEDTRACK_REMINDER_STALE_MINUTES') ?: 15)),
    'export_max_rows' => max(100, min(50000, (int) (getenv('MEDTRACK_EXPORT_MAX_ROWS') ?: 10000))),
    'password_reset_token_minutes' => 30,
    'environment' => strtolower(getenv('MEDTRACK_ENV') ?: 'development'),
    'debug' => filter_var(getenv('MEDTRACK_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
    'timezone' => getenv('MEDTRACK_TIMEZONE') ?: 'Asia/Jakarta',
    'force_secure_cookies' => filter_var(getenv('MEDTRACK_FORCE_SECURE_COOKIES') ?: 'false', FILTER_VALIDATE_BOOL),
    'session_timeout_seconds' => 1800,
    'login_attempt_limit' => 5,
    'login_window_seconds' => 900,
    'schedule_generation_limit_days' => 366,
    'max_daily_schedule_times' => 12,
    'adherence_period_days' => 30,
];
