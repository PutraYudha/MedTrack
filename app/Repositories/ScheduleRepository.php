<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use DateTimeImmutable;
use PDO;

final class ScheduleRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createMany(
        int $therapyMedicationId,
        array $schedules,
        string $frequency
    ): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO medication_schedules (therapy_medication_id, schedule_date, schedule_time)
             VALUES (:therapy_medication_id, :schedule_date, :schedule_time)
             ON DUPLICATE KEY UPDATE id = id'
        );
        $created = 0;
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $existingPlanStatement = $this->pdo->prepare(
                'SELECT frequency
                 FROM therapy_medications
                 WHERE id = :therapy_medication_id
                 FOR UPDATE'
            );
            $existingPlanStatement->execute(['therapy_medication_id' => $therapyMedicationId]);
            $existingPlan = $existingPlanStatement->fetch();
            if ($existingPlan === false) {
                throw new \RuntimeException('Therapy medication was not found while saving its schedule.');
            }

            foreach ($schedules as $schedule) {
                $statement->execute([
                    'therapy_medication_id' => $therapyMedicationId,
                    'schedule_date' => $schedule['date'],
                    'schedule_time' => $schedule['time'],
                ]);
                $created += $statement->rowCount();
            }
            if ($created > 0) {
                $storedFrequency = in_array($existingPlan['frequency'], ['daily', 'weekly'], true)
                    || $existingPlan['frequency'] === $frequency
                    ? $frequency
                    : 'custom';
                $planStatement = $this->pdo->prepare(
                    'UPDATE therapy_medications SET frequency = :frequency
                     WHERE id = :therapy_medication_id'
                );
                $planStatement->execute([
                    'frequency' => $storedFrequency,
                    'therapy_medication_id' => $therapyMedicationId,
                ]);
            }
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $created;
    }

    public function forPatient(int $patientId, string $fromDate, string $toDate): array
    {
        $statement = $this->pdo->prepare(
            "SELECT s.id AS schedule_id, s.schedule_date, s.schedule_time,
                    t.id AS therapy_id, t.therapy_name, t.status AS therapy_status,
                    m.medication_name, tm.dosage, tm.instructions,
                    ml.status AS log_status, ml.confirmed_at, ml.notes
             FROM medication_schedules s
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             JOIN therapies t ON t.id = tm.therapy_id
             JOIN medications m ON m.id = tm.medication_id
             LEFT JOIN medication_logs ml ON ml.schedule_id = s.id AND ml.patient_id = :log_patient_id
             WHERE t.patient_id = :patient_id AND t.status <> 'cancelled'
               AND s.schedule_date BETWEEN :from_date AND :to_date
               AND s.schedule_date >= t.start_date
               AND (t.end_date IS NULL OR s.schedule_date <= t.end_date)
               AND (tm.start_date IS NULL OR s.schedule_date >= tm.start_date)
               AND (tm.end_date IS NULL OR s.schedule_date <= tm.end_date)
             ORDER BY s.schedule_date, s.schedule_time"
        );
        $statement->execute([
            'log_patient_id' => $patientId,
            'patient_id' => $patientId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
        ]);
        return $statement->fetchAll();
    }

    public function confirmForPatient(
        int $scheduleId,
        int $patientId,
        string $status,
        ?string $notes,
        DateTimeImmutable $now
    ): bool
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO medication_logs (schedule_id, patient_id, status, confirmed_at, notes)
             SELECT s.id, p.id, :status, :confirmed_at, :notes
             FROM medication_schedules s
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             JOIN therapies t ON t.id = tm.therapy_id
             JOIN patients p ON p.id = t.patient_id
             WHERE s.id = :schedule_id AND p.id = :patient_id AND t.status = 'active'
               AND s.schedule_date >= t.start_date
               AND (t.end_date IS NULL OR s.schedule_date <= t.end_date)
               AND (tm.start_date IS NULL OR s.schedule_date >= tm.start_date)
               AND (tm.end_date IS NULL OR s.schedule_date <= tm.end_date)
               AND (s.schedule_date < :today OR (s.schedule_date = :today_time AND s.schedule_time <= :current_time))
               AND NOT EXISTS (SELECT 1 FROM medication_logs existing WHERE existing.schedule_id = s.id)"
        );
        $statement->execute([
            'status' => $status,
            'confirmed_at' => $now->format('Y-m-d H:i:s'),
            'notes' => $notes,
            'schedule_id' => $scheduleId,
            'patient_id' => $patientId,
            'today' => $now->format('Y-m-d'),
            'today_time' => $now->format('Y-m-d'),
            'current_time' => $now->format('H:i:s'),
        ]);
        if ($statement->rowCount() !== 1) {
            return false;
        }

        $cancelReminder = $this->pdo->prepare(
            "UPDATE reminder_deliveries SET status = 'cancelled'
             WHERE schedule_id = :schedule_id AND status <> 'sent'"
        );
        $cancelReminder->execute(['schedule_id' => $scheduleId]);
        return true;
    }

    public function recentLogsForPatient(int $patientId, int $limit = 20): array
    {
        $limit = max(1, min($limit, 100));
        $statement = $this->pdo->prepare(
            "SELECT s.schedule_date, s.schedule_time, m.medication_name, tm.dosage,
                    ml.status, ml.confirmed_at, ml.notes
             FROM medication_logs ml
             JOIN medication_schedules s ON s.id = ml.schedule_id
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             JOIN medications m ON m.id = tm.medication_id
             WHERE ml.patient_id = :patient_id
             ORDER BY ml.confirmed_at DESC LIMIT {$limit}"
        );
        $statement->execute(['patient_id' => $patientId]);
        return $statement->fetchAll();
    }
}
