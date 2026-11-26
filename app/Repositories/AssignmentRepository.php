<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class AssignmentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT dp.id, dp.assigned_at, d.doctor_code, doctor_user.name AS doctor_name,
                    p.patient_code, patient_user.name AS patient_name, assigned_user.name AS assigned_by_name
             FROM doctor_patients dp
             JOIN doctors d ON d.id = dp.doctor_id
             JOIN users doctor_user ON doctor_user.id = d.user_id
             JOIN patients p ON p.id = dp.patient_id
             JOIN users patient_user ON patient_user.id = p.user_id
             LEFT JOIN users assigned_user ON assigned_user.id = dp.assigned_by
             ORDER BY dp.assigned_at DESC'
        )->fetchAll();
    }

    public function assign(int $doctorId, int $patientId, int $assignedBy): ?int
    {
        $statement = $this->pdo->prepare(
            "INSERT IGNORE INTO doctor_patients (doctor_id, patient_id, assigned_by)
             SELECT d.id, p.id, :assigned_by
             FROM doctors d
             JOIN users du ON du.id = d.user_id
             JOIN roles dr ON dr.id = du.role_id
             JOIN patients p ON p.id = :patient_id
             JOIN users pu ON pu.id = p.user_id
             JOIN roles pr ON pr.id = pu.role_id
             WHERE d.id = :doctor_id AND du.status = 'active' AND pu.status = 'active'
               AND dr.role_name = 'doctor' AND pr.role_name = 'patient'"
        );
        $statement->execute([
            'doctor_id' => $doctorId,
            'patient_id' => $patientId,
            'assigned_by' => $assignedBy,
        ]);
        return $statement->rowCount() === 1 ? (int) $this->pdo->lastInsertId() : null;
    }

    public function revoke(int $assignmentId): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM doctor_patients WHERE id = :id');
        $statement->execute(['id' => $assignmentId]);
        return $statement->rowCount() === 1;
    }
}
