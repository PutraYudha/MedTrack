<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class PatientRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.user_id, p.patient_code, u.name AS full_name, p.date_of_birth AS birth_date, p.gender
             FROM patients p JOIN users u ON u.id = p.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE p.user_id = :user_id AND u.status = \'active\' AND r.role_name = \'patient\' LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $patient = $statement->fetch();
        return $patient === false ? null : $patient;
    }

    public function listForDoctor(int $doctorUserId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT p.id, p.patient_code, u.name AS full_name, p.date_of_birth AS birth_date, p.gender,
                    u.email, u.status AS account_status, dp.assigned_at
             FROM doctor_patients dp
             JOIN doctors d ON d.id = dp.doctor_id
             JOIN patients p ON p.id = dp.patient_id
             JOIN users u ON u.id = p.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE d.user_id = :doctor_user_id AND r.role_name = 'patient' AND u.status = 'active'
             ORDER BY u.name"
        );
        $statement->execute(['doctor_user_id' => $doctorUserId]);
        return $statement->fetchAll();
    }

    public function findAssignedToDoctor(int $patientId, int $doctorUserId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT p.id, p.user_id, p.patient_code, u.name AS full_name, p.date_of_birth AS birth_date, p.gender,
                    u.email, u.status AS account_status, d.id AS doctor_id
             FROM patients p
             JOIN users u ON u.id = p.user_id
             JOIN roles r ON r.id = u.role_id
             JOIN doctor_patients dp ON dp.patient_id = p.id
             JOIN doctors d ON d.id = dp.doctor_id
             WHERE p.id = :patient_id AND d.user_id = :doctor_user_id
               AND r.role_name = 'patient' AND u.status = 'active'
             LIMIT 1"
        );
        $statement->execute(['patient_id' => $patientId, 'doctor_user_id' => $doctorUserId]);
        $patient = $statement->fetch();
        return $patient === false ? null : $patient;
    }

    public function allForAssignment(): array
    {
        return $this->pdo->query(
            "SELECT p.id, p.patient_code, u.name AS full_name
             FROM patients p JOIN users u ON u.id = p.user_id JOIN roles r ON r.id = u.role_id
             WHERE r.role_name = 'patient' AND u.status = 'active'
             ORDER BY u.name"
        )->fetchAll();
    }
}
