<?php
declare(strict_types=1);

namespace MedTrack\Services;

use DateTimeImmutable;
use DateTimeZone;
use MedTrack\Core\Logger;
use PDO;
use Throwable;

final class ReminderService
{
    public function __construct(private readonly PDO $pdo, private readonly array $config)
    {
    }

    public function sendDueReminders(?DateTimeImmutable $now = null): array
    {
        if (!$this->config['reminders_enabled']) {
            throw new \RuntimeException('Email reminders are disabled in configuration.');
        }

        $timezone = new DateTimeZone((string) $this->config['timezone']);
        $now ??= new DateTimeImmutable('now', $timezone);
        $windowStart = $now->modify('-' . (int) $this->config['reminder_window_minutes'] . ' minutes');
        $statement = $this->pdo->prepare(
            "SELECT s.id AS schedule_id, s.schedule_date, s.schedule_time, p.id AS patient_id, u.email,
                    u.name, m.medication_name
             FROM medication_schedules s
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             JOIN therapies t ON t.id = tm.therapy_id AND t.status = 'active'
             JOIN patients p ON p.id = t.patient_id
             JOIN users u ON u.id = p.user_id AND u.status = 'active'
             JOIN medications m ON m.id = tm.medication_id
             LEFT JOIN medication_logs ml ON ml.schedule_id = s.id
             WHERE s.schedule_date = :schedule_date
               AND s.schedule_time BETWEEN :window_start AND :window_end
               AND ml.id IS NULL
             ORDER BY s.schedule_time, s.id"
        );
        $statement->execute([
            'schedule_date' => $now->format('Y-m-d'),
            'window_start' => $windowStart->format('H:i:s'),
            'window_end' => $now->format('H:i:s'),
        ]);
        $schedules = $statement->fetchAll();
        $insertDelivery = $this->pdo->prepare(
            "INSERT IGNORE INTO reminder_deliveries (schedule_id, patient_id, status, attempts)
             VALUES (:schedule_id, :patient_id, 'pending', 0)"
        );
        $claimDelivery = $this->pdo->prepare(
            "UPDATE reminder_deliveries
             SET status = 'sending', attempts = attempts + 1, last_attempt_at = :attempted_at, last_error = NULL
             WHERE schedule_id = :schedule_id
               AND attempts < :max_attempts
               AND (status IN ('pending', 'failed') OR (status = 'sending' AND last_attempt_at < :stale_before))
               AND NOT EXISTS (SELECT 1 FROM medication_logs WHERE schedule_id = :checked_schedule_id)"
        );
        $finishDelivery = $this->pdo->prepare(
            'UPDATE reminder_deliveries
             SET status = :status, sent_at = :sent_at, last_error = :last_error
             WHERE schedule_id = :schedule_id AND status = \'sending\''
        );
        $summary = ['matched' => count($schedules), 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        $baseUrl = rtrim((string) $this->config['base_url'], '/');

        foreach ($schedules as $schedule) {
            $insertDelivery->execute([
                'schedule_id' => (int) $schedule['schedule_id'],
                'patient_id' => (int) $schedule['patient_id'],
            ]);
            $attemptedAt = $now->format('Y-m-d H:i:s');
            $staleBefore = $now->modify('-' . (int) $this->config['reminder_stale_minutes'] . ' minutes')->format('Y-m-d H:i:s');
            $claimDelivery->execute([
                'attempted_at' => $attemptedAt,
                'schedule_id' => (int) $schedule['schedule_id'],
                'max_attempts' => (int) $this->config['reminder_max_attempts'],
                'stale_before' => $staleBefore,
                'checked_schedule_id' => (int) $schedule['schedule_id'],
            ]);
            if ($claimDelivery->rowCount() !== 1) {
                $summary['skipped']++;
                continue;
            }

            $body = 'Halo ' . $schedule['name'] . ",\n\n"
                . 'Ada jadwal MedTrack yang sudah masuk waktunya (' . substr((string) $schedule['schedule_time'], 0, 5) . ').'
                . "\nSilakan buka aplikasi untuk melihat rincian jadwal: " . $baseUrl . "/login\n\n"
                . "Pengingat ini hanya membantu mengingat jadwal yang dicatat. Ikuti arahan tenaga kesehatan.\n";
            try {
                $sent = MailService::send((string) $schedule['email'], 'Pengingat jadwal MedTrack', $body, $this->config);
                $finishDelivery->execute([
                    'status' => $sent ? 'sent' : 'failed',
                    'sent_at' => $sent ? $attemptedAt : null,
                    'last_error' => $sent ? null : 'mail_delivery_failed',
                    'schedule_id' => (int) $schedule['schedule_id'],
                ]);
                $summary[$sent ? 'sent' : 'failed']++;
            } catch (Throwable $exception) {
                $finishDelivery->execute([
                    'status' => 'failed',
                    'sent_at' => null,
                    'last_error' => 'mail_transport_error',
                    'schedule_id' => (int) $schedule['schedule_id'],
                ]);
                Logger::error('Schedule reminder delivery failed.', ['exception' => get_class($exception)]);
                $summary['failed']++;
            }
        }

        return $summary;
    }
}
