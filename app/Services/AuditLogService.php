<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Log an action to the audit log
     */
    public static function log(
        string $action,
        string $modelType,
        ?string $modelId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): AuditLog {
        $user = Auth::user();

        return AuditLog::create([
            'team_id' => $user?->team_id,
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Log model creation
     */
    public static function logCreated(string $modelType, string $modelId, array $data, ?string $description = null): AuditLog
    {
        return self::log('created', $modelType, $modelId, null, $data, $description);
    }

    /**
     * Log model update
     */
    public static function logUpdated(string $modelType, string $modelId, array $oldValues, array $newValues, ?string $description = null): AuditLog
    {
        return self::log('updated', $modelType, $modelId, $oldValues, $newValues, $description);
    }

    /**
     * Log model deletion
     */
    public static function logDeleted(string $modelType, string $modelId, array $data, ?string $description = null): AuditLog
    {
        return self::log('deleted', $modelType, $modelId, $data, null, $description);
    }

    /**
     * Log viewed action
     */
    public static function logViewed(string $modelType, string $modelId, ?string $description = null): AuditLog
    {
        return self::log('viewed', $modelType, $modelId, null, null, $description);
    }

    /**
     * Log exported action
     */
    public static function logExported(string $modelType, ?string $description = null): AuditLog
    {
        return self::log('exported', $modelType, null, null, null, $description);
    }
}
