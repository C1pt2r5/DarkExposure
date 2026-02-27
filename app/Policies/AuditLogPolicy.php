<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AuditLog;

class AuditLogPolicy
{
    /**
     * Determine if the user can view audit logs.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('audit_logs.view') || $user->isAdmin();
    }

    /**
     * Determine if the user can view the audit log.
     */
    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->team_id === $auditLog->team_id && 
               ($user->hasPermission('audit_logs.view') || $user->isAdmin());
    }

    /**
     * Determine if the user can export audit logs.
     */
    public function export(User $user): bool
    {
        return $user->hasPermission('audit_logs.export') || $user->isAdmin();
    }
}
