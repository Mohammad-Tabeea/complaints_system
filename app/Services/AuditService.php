<?php
namespace App\Services;

use App\Models\SystemAudit;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(
        string $action,
        ?string $complaintId = null,
        ?int $userId = null,
        ?string $role = null,
        string $level = 'info',
        array $context = []
    ): void {
        SystemAudit::create([
            'complaint_id' => $complaintId,
            'user_id' => $userId,
            'user_role' => $role,
            'action' => $action,
            'level' => $level,
            'context' => $context,
            'ip_address' => request()->ip(),
            'route' => request()->path(),
        ]);
    }
}

