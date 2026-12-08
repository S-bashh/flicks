<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class ActivityLog
{
    public static function log(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
    {
        try {
            Database::pdo()->prepare('INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:u,:a,:t,:i,:d,:ip)')
                ->execute(['u' => $userId, 'a' => $action, 't' => $entityType, 'i' => $entityId, 'd' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null, 'ip' => ip_bin()]);
        } catch (\Throwable $e) {
            error_log('activity log failed: ' . $e->getMessage());   // logging must never break the request
        }
    }
}
