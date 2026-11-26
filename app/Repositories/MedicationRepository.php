<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class MedicationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createForTherapy(int $therapyId, array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO medications (medication_name, description) VALUES (:name, :description)'
            );
            $statement->execute(['name' => $data['medication_name'], 'description' => $data['description'] ?: null]);
            $medicationId = (int) $this->pdo->lastInsertId();

            $statement = $this->pdo->prepare(
                'INSERT INTO therapy_medications
                    (therapy_id, medication_id, dosage, instructions, frequency, start_date, end_date)
                 VALUES (:therapy_id, :medication_id, :dosage, :instructions, :frequency, :start_date, :end_date)'
            );
            $statement->execute([
                'therapy_id' => $therapyId,
                'medication_id' => $medicationId,
                'dosage' => $data['dosage'],
                'instructions' => $data['instructions'] ?: null,
                'frequency' => $data['frequency'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?: null,
            ]);
            $therapyMedicationId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $therapyMedicationId;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function forTherapy(int $therapyId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT tm.id AS therapy_medication_id, tm.dosage, tm.instructions,
                    tm.frequency, tm.start_date AS usage_start_date, tm.end_date AS usage_end_date,
                    m.id AS medication_id, m.medication_name, m.description AS medication_description
             FROM therapy_medications tm JOIN medications m ON m.id = tm.medication_id
             WHERE tm.therapy_id = :therapy_id ORDER BY m.medication_name'
        );
        $statement->execute(['therapy_id' => $therapyId]);
        return $statement->fetchAll();
    }

    public function belongsToTherapy(int $therapyMedicationId, int $therapyId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM therapy_medications WHERE id = :id AND therapy_id = :therapy_id'
        );
        $statement->execute(['id' => $therapyMedicationId, 'therapy_id' => $therapyId]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function findForTherapy(int $therapyMedicationId, int $therapyId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, frequency, start_date, end_date
             FROM therapy_medications
             WHERE id = :id AND therapy_id = :therapy_id LIMIT 1'
        );
        $statement->execute(['id' => $therapyMedicationId, 'therapy_id' => $therapyId]);
        $medication = $statement->fetch();
        return $medication === false ? null : $medication;
    }

    public function schedulesForTherapyMedication(int $therapyMedicationId, int $limit = 60): array
    {
        $limit = max(1, min($limit, 200));
        $statement = $this->pdo->prepare(
            "SELECT s.schedule_date, s.schedule_time, ml.status AS log_status, ml.confirmed_at, ml.notes
             FROM medication_schedules s
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             LEFT JOIN medication_logs ml ON ml.schedule_id = s.id
             WHERE s.therapy_medication_id = :id
               AND (tm.start_date IS NULL OR s.schedule_date >= tm.start_date)
               AND (tm.end_date IS NULL OR s.schedule_date <= tm.end_date)
             ORDER BY s.schedule_date DESC, s.schedule_time DESC LIMIT {$limit}"
        );
        $statement->execute(['id' => $therapyMedicationId]);
        return $statement->fetchAll();
    }
}
