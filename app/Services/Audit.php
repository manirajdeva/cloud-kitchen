<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/** Writes important administrative actions to admin_audit_log. Never throws. */
final class Audit
{
    public static function log(string $action, ?int $adminId, ?string $entityType = null, ?int $entityId = null, array $details = []): void
    {
        try {
            Database::insert('admin_audit_log', [
                'admin_user_id' => $adminId,
                'action'        => $action,
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'details'       => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Audit log write failed', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
