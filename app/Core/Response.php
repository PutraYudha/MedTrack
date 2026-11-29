<?php
declare(strict_types=1);

namespace MedTrack\Core;

use RuntimeException;

final class Response
{
    public static function setStatus(int $statusCode): void
    {
        http_response_code($statusCode);
    }

    public static function status(): int
    {
        $status = http_response_code();
        return is_int($status) ? $status : 200;
    }

    public static function html(string $html): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo $html;
    }

    public static function json(array $data, int $statusCode = 200): never
    {
        self::setStatus($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function csv(string $filename, array $headers, iterable $rows): never
    {
        if (!preg_match('/\A[a-zA-Z0-9._-]+\.csv\z/', $filename)) {
            throw new RuntimeException('Invalid CSV filename.');
        }
        self::setStatus(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, private');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Could not open CSV output.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($output, array_map(self::safeSpreadsheetCell(...), $row), ',', '"', '');
        }
        fclose($output);
        exit;
    }

    public static function redirect(string $path, int $statusCode = 303): never
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, "\r") || str_contains($path, "\n")) {
            $path = '/';
        }
        header('Location: ' . $path, true, $statusCode);
        exit;
    }

    private static function safeSpreadsheetCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        if ($cell !== '' && preg_match('/\A[\s\x00-\x1f]*[=+\-@]/u', $cell)) {
            return "'" . $cell;
        }
        return $cell;
    }
}
