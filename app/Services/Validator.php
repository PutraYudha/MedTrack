<?php
declare(strict_types=1);

namespace MedTrack\Services;

final class Validator
{
    public static function text(mixed $value, string $label, int $maxLength, bool $required = true): ?string
    {
        if (!is_string($value)) {
            return $required ? "{$label} wajib diisi." : null;
        }

        $value = trim($value);
        if ($value === '') {
            return $required ? "{$label} wajib diisi." : null;
        }

        if (mb_strlen($value) > $maxLength) {
            return "{$label} terlalu panjang (maksimal {$maxLength} karakter).";
        }

        return null;
    }

    public static function username(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/\A[a-zA-Z0-9._-]{3,50}\z/', trim($value))) {
            return 'Username harus terdiri dari 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        return null;
    }

    public static function email(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 150 || filter_var(trim($value), FILTER_VALIDATE_EMAIL) === false) {
            return 'Format email tidak valid.';
        }
        return null;
    }

    public static function password(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) < 12 || strlen($value) > 255) {
            return 'Password harus memiliki panjang 12–255 karakter.';
        }
        return null;
    }

    public static function date(mixed $value, string $label, bool $required = true): ?string
    {
        if ((!is_string($value) || $value === '') && !$required) {
            return null;
        }
        if (!is_string($value)) {
            return "{$label} tidak valid.";
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            return "{$label} tidak valid.";
        }
        return null;
    }

    public static function time(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $value)) {
            return 'Format waktu harus HH:MM.';
        }
        return null;
    }

    public static function oneOf(mixed $value, array $allowed, string $label): ?string
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            return "{$label} tidak valid.";
        }
        return null;
    }
}
