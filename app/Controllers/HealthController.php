<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\Database;
use MedTrack\Core\Logger;
use MedTrack\Core\Response;
use Throwable;

final class HealthController
{
    public function status(): void
    {
        try {
            $statement = Database::connection()->query('SELECT 1');
            if ((int) $statement->fetchColumn() !== 1) {
                throw new \RuntimeException('Database readiness check failed.');
            }
            Response::json(['status' => 'ok']);
        } catch (Throwable $exception) {
            Logger::error('Application health check failed.', ['exception' => get_class($exception)]);
            Response::json(['status' => 'unavailable'], 503);
        }
    }
}
