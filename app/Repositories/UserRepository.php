<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;
use RuntimeException;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActiveById(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT u.id, u.username, u.email, u.status, u.session_version, r.role_name,
                    COALESCE(u.name, u.username) AS display_name,
                    p.id AS patient_id, d.id AS doctor_id
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN patients p ON p.user_id = u.id
             LEFT JOIN doctors d ON d.user_id = u.id
             WHERE u.id = :id AND u.status = 'active'
             LIMIT 1"
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function findByIdentity(string $identity): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.username, u.email, u.name AS full_name, u.password_hash, u.session_version, u.role_id, u.status, r.role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.username = :identity OR u.email = :identity_email LIMIT 1'
        );
        $statement->execute(['identity' => $identity, 'identity_email' => $identity]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function findById(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT u.id, u.username, u.email, u.name AS full_name, u.status, r.role_name,
                    p.patient_code, p.date_of_birth AS birth_date, p.gender,
                    d.doctor_code
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN patients p ON p.user_id = u.id
             LEFT JOIN doctors d ON d.user_id = u.id
             WHERE u.id = :id LIMIT 1"
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function all(): array
    {
        return $this->pdo->query(
            "SELECT u.id, u.username, u.email, u.name AS full_name, u.status, u.created_at,
                    r.role_name, p.patient_code, d.doctor_code
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN patients p ON p.user_id = u.id
             LEFT JOIN doctors d ON d.user_id = u.id
             ORDER BY u.created_at DESC, u.id DESC"
        )->fetchAll();
    }

    public function create(array $data): int
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $roleId = $this->roleId((string) $data['role_name']);
            $statement = $this->pdo->prepare(
                "INSERT INTO users (username, email, name, password_hash, role_id, status)
                 VALUES (:username, :email, :full_name, :password_hash, :role_id, 'active')"
            );
            $statement->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'password_hash' => $data['password_hash'],
                'role_id' => $roleId,
            ]);
            $userId = (int) $this->pdo->lastInsertId();
            $this->ensureProfile($userId, $data);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
            return $userId;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function update(int $userId, array $data): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $existing = $this->findById($userId);
            if ($existing === null) {
                throw new RuntimeException('User not found.');
            }
            if ($existing['role_name'] === 'admin' && $data['role_name'] !== 'admin' && $existing['status'] === 'active') {
                $statement = $this->pdo->query(
                    "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                     WHERE r.role_name = 'admin' AND u.status = 'active'"
                );
                if ((int) $statement->fetchColumn() <= 1) {
                    throw new RuntimeException('Setidaknya satu akun Admin aktif harus tersedia.');
                }
            }
            $roleId = $this->roleId((string) $data['role_name']);
            $statement = $this->pdo->prepare(
                'UPDATE users SET username = :username, email = :email, name = :full_name,
                    role_id = :role_id WHERE id = :id'
            );
            $statement->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'role_id' => $roleId,
                'id' => $userId,
            ]);
            $this->ensureProfile($userId, $data);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :hash, session_version = session_version + 1 WHERE id = :id');
        $statement->execute(['hash' => $passwordHash, 'id' => $userId]);
    }

    public function setStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new RuntimeException('Invalid account status.');
        }

        $user = $this->findById($userId);
        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        if ($user['role_name'] === 'admin' && $status === 'inactive') {
            $statement = $this->pdo->query(
                "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE r.role_name = 'admin' AND u.status = 'active'"
            );
            if ((int) $statement->fetchColumn() <= 1) {
                throw new RuntimeException('Setidaknya satu akun Admin aktif harus tersedia.');
            }
        }

        $statement = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
        $statement->execute(['status' => $status, 'id' => $userId]);
    }

    public function usernameOrEmailExists(string $username, string $email, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users
                WHERE (username IN (:username, :email_as_username)
                    OR email IN (:email, :username_as_email))';
        $parameters = [
            'username' => $username,
            'email_as_username' => $email,
            'email' => $email,
            'username_as_email' => $username,
        ];
        if ($exceptUserId !== null) {
            $sql .= ' AND id <> :except_id';
            $parameters['except_id'] = $exceptUserId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn() > 0;
    }

    private function roleId(string $roleName): int
    {
        $statement = $this->pdo->prepare('SELECT id FROM roles WHERE role_name = :role');
        $statement->execute(['role' => $roleName]);
        $roleId = $statement->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('Role tidak ditemukan.');
        }

        return (int) $roleId;
    }

    private function ensureProfile(int $userId, array $data): void
    {
        if ($data['role_name'] === 'patient') {
            $statement = $this->pdo->prepare(
                'INSERT INTO patients (user_id, patient_code, date_of_birth, gender)
                 VALUES (:user_id, :code, :birth_date, :gender)
                 ON DUPLICATE KEY UPDATE patient_code = VALUES(patient_code),
                    date_of_birth = VALUES(date_of_birth), gender = VALUES(gender)'
            );
            $statement->execute([
                'user_id' => $userId,
                'code' => $data['patient_code'],
                'birth_date' => $data['birth_date'] ?: null,
                'gender' => $data['gender'] ?: null,
            ]);
        }

        if ($data['role_name'] === 'doctor') {
            $statement = $this->pdo->prepare(
                'INSERT INTO doctors (user_id, doctor_code)
                 VALUES (:user_id, :code)
                 ON DUPLICATE KEY UPDATE doctor_code = VALUES(doctor_code)'
            );
            $statement->execute([
                'user_id' => $userId,
                'code' => $data['doctor_code'],
            ]);
        }
    }
}
