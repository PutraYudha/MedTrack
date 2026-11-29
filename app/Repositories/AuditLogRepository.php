<?php
declare(strict_types=1);

namespace MedTrack\Repositories;

use PDO;
use MedTrack\Core\Request;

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
            'ip_address' => Request::current()->clientIp() === '0.0.0.0' ? null : Request::current()->clientIp(),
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

    public function exportRows(?string $search, ?string $fromDate, ?string $toDate, int $limit): array
    {
        $limit = max(1, min($limit, 50000));
        $conditions = [];
        $parameters = [];
        if ($search !== null && $search !== '') {
            $conditions[] = "CONCAT_WS(' ', u.username, u.name, a.action, a.entity_type, a.entity_id, a.created_at, a.description, a.ip_address) LIKE :search";
            $parameters['search'] = '%' . $search . '%';
        }
        if ($fromDate !== null) {
            $conditions[] = 'a.created_at >= :from_date';
            $parameters['from_date'] = $fromDate . ' 00:00:00';
        }
        if ($toDate !== null) {
            $conditions[] = 'a.created_at < :to_date';
            $parameters['to_date'] = (new \DateTimeImmutable($toDate))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $statement = $this->pdo->prepare(
            "SELECT a.created_at, COALESCE(u.name, u.username, 'Sistem') AS actor_name,
                    a.action, a.entity_type, a.entity_id, a.description, a.ip_address
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id{$where}
             ORDER BY a.created_at DESC, a.id DESC LIMIT {$limit}"
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }
}
