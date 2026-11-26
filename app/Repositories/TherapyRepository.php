<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class TherapyRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forPatient(int $patientId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT t.id, t.therapy_name, t.notes AS description, t.start_date, t.end_date, t.status,
                    t.created_at, doctor_user.name AS doctor_name, d.doctor_code
             FROM therapies t JOIN doctors d ON d.id = t.doctor_id
             JOIN users doctor_user ON doctor_user.id = d.user_id
             WHERE t.patient_id = :patient_id
             ORDER BY FIELD(t.status, 'active', 'completed', 'cancelled'), t.start_date DESC"
        );
        $statement->execute(['patient_id' => $patientId]);
        return $statement->fetchAll();
    }

    public function forDoctorPatient(int $patientId, int $doctorUserId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT t.id, t.therapy_name, t.notes AS description, t.start_date, t.end_date, t.status,
                    t.created_at, doctor_user.name AS doctor_name
             FROM therapies t
             JOIN doctors d ON d.id = t.doctor_id
             JOIN users doctor_user ON doctor_user.id = d.user_id
             JOIN patients p ON p.id = t.patient_id
             JOIN doctor_patients dp ON dp.patient_id = t.patient_id AND dp.doctor_id = d.id
             JOIN users pu ON pu.id = p.user_id
             JOIN roles pr ON pr.id = pu.role_id
             WHERE t.patient_id = :patient_id AND d.user_id = :doctor_user_id
               AND pu.status = 'active' AND pr.role_name = 'patient'
             ORDER BY t.start_date DESC"
        );
        $statement->execute(['patient_id' => $patientId, 'doctor_user_id' => $doctorUserId]);
        return $statement->fetchAll();
    }

    public function findForDoctor(int $therapyId, int $doctorUserId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT t.*, t.notes AS description, p.patient_code, pu.name AS patient_name, p.id AS patient_id
             FROM therapies t
             JOIN patients p ON p.id = t.patient_id
             JOIN doctor_patients dp ON dp.patient_id = p.id AND dp.doctor_id = t.doctor_id
             JOIN doctors d ON d.id = t.doctor_id
             JOIN users pu ON pu.id = p.user_id
             JOIN roles pr ON pr.id = pu.role_id
             WHERE t.id = :therapy_id AND d.user_id = :doctor_user_id
               AND pu.status = 'active' AND pr.role_name = 'patient' LIMIT 1"
        );
        $statement->execute(['therapy_id' => $therapyId, 'doctor_user_id' => $doctorUserId]);
        $therapy = $statement->fetch();
        return $therapy === false ? null : $therapy;
    }

    public function create(int $patientId, int $doctorId, array $data): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO therapies (patient_id, doctor_id, therapy_name, notes, start_date, end_date, status)
             VALUES (:patient_id, :doctor_id, :therapy_name, :description, :start_date, :end_date, 'active')"
        );
        $statement->execute([
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'therapy_name' => $data['therapy_name'],
            'description' => $data['description'] ?: null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function hasChildDataOutsideRange(int $therapyId, string $startDate, ?string $endDate): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM therapy_medications tm
             LEFT JOIN medication_schedules s ON s.therapy_medication_id = tm.id
             WHERE tm.therapy_id = :therapy_id
               AND (
                    tm.start_date < :new_start_for_medication
                    OR s.schedule_date < :new_start_for_schedule
                    OR (
                        :new_end_for_medication IS NOT NULL
                        AND (
                            tm.start_date > :new_end_for_start
                            OR (tm.end_date IS NOT NULL AND tm.end_date > :new_end_for_end)
                            OR s.schedule_date > :new_end_for_schedule
                        )
                    )
               )
             LIMIT 1'
        );
        $statement->execute([
            'therapy_id' => $therapyId,
            'new_start_for_medication' => $startDate,
            'new_start_for_schedule' => $startDate,
            'new_end_for_medication' => $endDate,
            'new_end_for_start' => $endDate,
            'new_end_for_end' => $endDate,
            'new_end_for_schedule' => $endDate,
        ]);
        return $statement->fetchColumn() !== false;
    }

    public function update(int $therapyId, int $doctorUserId, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE therapies t JOIN doctors d ON d.id = t.doctor_id
             JOIN doctor_patients dp ON dp.patient_id = t.patient_id AND dp.doctor_id = t.doctor_id
             SET t.therapy_name = :therapy_name, t.notes = :description,
                 t.start_date = :start_date, t.end_date = :end_date, t.status = :status
             WHERE t.id = :therapy_id AND d.user_id = :doctor_user_id'
        );
        $statement->execute([
            'therapy_name' => $data['therapy_name'],
            'description' => $data['description'] ?: null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?: null,
            'status' => $data['status'],
            'therapy_id' => $therapyId,
            'doctor_user_id' => $doctorUserId,
        ]);
        return $statement->rowCount() > 0;
    }
}
