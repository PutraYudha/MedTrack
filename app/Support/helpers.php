<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function csrf_token(): string
{
    if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    $submitted = $_POST['_csrf'] ?? null;
    return is_string($submitted)
        && isset($_SESSION['_csrf'])
        && is_string($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], $submitted);
}

function current_user_id(): ?int
{
    $id = $_SESSION['user_id'] ?? null;
    return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
}

function display_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($date))->format('d M Y');
    } catch (Throwable) {
        return '—';
    }
}

function display_time(?string $time): string
{
    return $time === null || $time === '' ? '—' : substr($time, 0, 5);
}

function display_datetime(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($datetime))->format('d M Y, H:i');
    } catch (Throwable) {
        return '—';
    }
}

function display_frequency(?string $frequency): string
{
    if ($frequency === null || $frequency === '') {
        return 'Belum diatur';
    }
    $parts = explode('@', $frequency, 2);
    $pattern = $parts[0];
    $times = $parts[1] ?? null;
    if ($pattern === 'daily') {
        $label = 'Setiap hari';
    } elseif ($pattern === 'weekly') {
        $label = 'Hari tertentu setiap minggu';
    } elseif (preg_match('/\Aweekly:([1-7](?:,[1-7])*)\z/', $pattern, $matches)) {
        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $days = array_unique(array_map('intval', explode(',', $matches[1])));
        $label = 'Setiap minggu: ' . implode(', ', array_map(static fn (int $day): string => $dayNames[$day], $days));
    } else {
        return 'Jadwal khusus';
    }

    if ($times !== null) {
        if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d(?:,(?:[01]\d|2[0-3]):[0-5]\d)*\z/', $times)) {
            return 'Jadwal khusus';
        }
        $label .= ' · pukul ' . str_replace(',', ', ', $times);
    }

    return $label;
}

