<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;

final class AuditLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function record(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $description = null): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, ip_address)
             VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => mb_substr($action, 0, 100),
            'entity_type' => $entityType === null ? null : mb_substr($entityType, 0, 100),
            'entity_id' => $entityId,
            'description' => $description,
            'ip_address' => filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: null,
        ]);
    }

    public function recent(int $limit = 100): array
    {
        $limit = max(1, min($limit, 250));
        $statement = $this->pdo->query(
            "SELECT a.id, a.action, a.entity_type, a.entity_id, a.description, a.ip_address, a.created_at,
                    u.username, COALESCE(u.name, u.username, 'Sistem') AS actor_name
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT {$limit}"
        );
        return $statement->fetchAll();
    }
}
