<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    \MedTrack\Core\Response::redirect($path);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $messages = \MedTrack\Core\Session::get('_flash', []);
        $messages = is_array($messages) ? $messages : [];
        $messages[$key] = $message;
        \MedTrack\Core\Session::set('_flash', $messages);
        return null;
    }

    $messages = \MedTrack\Core\Session::get('_flash', []);
    $messages = is_array($messages) ? $messages : [];
    $value = $messages[$key] ?? null;
    unset($messages[$key]);
    \MedTrack\Core\Session::set('_flash', $messages);
    return is_string($value) ? $value : null;
}

function csrf_token(): string
{
    $token = \MedTrack\Core\Session::get('_csrf');
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        \MedTrack\Core\Session::set('_csrf', $token);
    }

    return $token;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    $submitted = \MedTrack\Core\Request::current()->post('_csrf');
    $stored = \MedTrack\Core\Session::get('_csrf');
    return is_string($submitted)
        && is_string($stored)
        && hash_equals($stored, $submitted);
}

function current_user_id(): ?int
{
    $id = \MedTrack\Core\Session::get('user_id');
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

