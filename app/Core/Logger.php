<?php
declare(strict_types=1);

namespace MedTrack\Core;

final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        $logDirectory = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0750, true);
        }

        $entry = [
            'time' => date(DATE_ATOM),
            'level' => 'error',
            'message' => $message,
            'context' => self::removeSensitiveKeys($context),
        ];

        file_put_contents(
            $logDirectory . '/app.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        chmod($logDirectory . '/app.log', 0640);
    }

    private static function removeSensitiveKeys(array $context): array
    {
        foreach ($context as $key => $value) {
            if (preg_match('/password|token|secret|credential|authorization/i', (string) $key)) {
                unset($context[$key]);
            } elseif (is_array($value)) {
                $context[$key] = self::removeSensitiveKeys($value);
            }
        }

        return $context;
    }
}
