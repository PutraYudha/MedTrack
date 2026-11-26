<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class DoctorRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT d.id, d.user_id, d.doctor_code, u.name AS full_name
             FROM doctors d JOIN users u ON u.id = d.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE d.user_id = :user_id AND u.status = 'active' AND r.role_name = 'doctor' LIMIT 1"
        );
        $statement->execute(['user_id' => $userId]);
        $doctor = $statement->fetch();
        return $doctor === false ? null : $doctor;
    }

    public function allForAssignment(): array
    {
        return $this->pdo->query(
            "SELECT d.id, d.doctor_code, u.name AS full_name
             FROM doctors d JOIN users u ON u.id = d.user_id JOIN roles r ON r.id = u.role_id
             WHERE r.role_name = 'doctor' AND u.status = 'active'
             ORDER BY u.name"
        )->fetchAll();
    }
}
