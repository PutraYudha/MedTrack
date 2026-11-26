<?php
declare(strict_types=1);

namespace MedTrack\Core;

use PDO;
use PDOException;
use RuntimeException;
use DateTimeImmutable;
use DateTimeZone;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('The PHP pdo_mysql extension is required.');
        }

        $config = require dirname(__DIR__, 2) . '/config/database.php';
        if ($config['username'] === '') {
            throw new RuntimeException('Database credentials are not configured.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $timezone = new DateTimeZone((string) (require dirname(__DIR__, 2) . '/config/app.php')['timezone']);
            $offset = $timezone->getOffset(new DateTimeImmutable('now', $timezone));
            $hours = intdiv(abs($offset), 3600);
            $minutes = intdiv(abs($offset) % 3600, 60);
            $sign = $offset < 0 ? '-' : '+';
            self::$connection->exec(sprintf("SET time_zone = '%s%02d:%02d'", $sign, $hours, $minutes));
        } catch (PDOException $exception) {
            throw new RuntimeException('Database connection failed.', 0, $exception);
        }

        return self::$connection;
    }
}
