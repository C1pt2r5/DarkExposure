<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Log Security Event Middleware
 * 
 * Creates immutable audit logs for all security-relevant events
 * Complies with SOC2, GDPR, ISO 27001 audit trail requirements
 */
class LogSecurityEvent
{
    /**
     * Events that should always be logged
     */
    protected array $loggedEvents = [
        // Authentication events
        'auth.login' => ['severity' => 'info', 'category' => 'authentication'],
        'auth.logout' => ['severity' => 'info', 'category' => 'authentication'],
        'auth.login.failed' => ['severity' => 'warning', 'category' => 'authentication'],
        'auth.login.suspicious' => ['severity' => 'critical', 'category' => 'authentication'],
        'auth.password.reset' => ['severity' => 'info', 'category' => 'authentication'],
        'auth.password.change' => ['severity' => 'info', 'category' => 'authentication'],
        'auth.two_factor.enabled' => ['severity' => 'info', 'category' => 'authentication'],
        'auth.two_factor.disabled' => ['severity' => 'warning', 'category' => 'authentication'],
        'auth.two_factor.failed' => ['severity' => 'warning', 'category' => 'authentication'],

        // Authorization events
        'authz.denied' => ['severity' => 'warning', 'category' => 'authorization'],
        'authz.elevated' => ['severity' => 'info', 'category' => 'authorization'],

        // Data access events
        'data.leak.view' => ['severity' => 'info', 'category' => 'data_access'],
        'data.leak.download' => ['severity' => 'warning', 'category' => 'data_access'],
        'data.export' => ['severity' => 'warning', 'category' => 'data_access'],
        'data.delete' => ['severity' => 'warning', 'category' => 'data_access'],

        // Admin events
        'admin.user.suspend' => ['severity' => 'warning', 'category' => 'admin'],
        'admin.user.unsuspend' => ['severity' => 'info', 'category' => 'admin'],
        'admin.team.delete' => ['severity' => 'critical', 'category' => 'admin'],
        'admin.settings.change' => ['severity' => 'info', 'category' => 'admin'],

        // Security events
        'security.rate_limit.exceeded' => ['severity' => 'warning', 'category' => 'security'],
        'security.bot.detected' => ['severity' => 'warning', 'category' => 'security'],
        'security.attack.blocked' => ['severity' => 'critical', 'category' => 'security'],
        'security.anomaly.detected' => ['severity' => 'warning', 'category' => 'security'],
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Log the request if it's a security-relevant action
        $this->logRequest($request, $response);

        return $response;
    }

    /**
     * Log a security event
     */
    public static function log(
        string $event,
        array $context = [],
        ?string $severity = null,
        ?string $category = null
    ): void {
        $instance = new self();
        $eventConfig = $instance->loggedEvents[$event] ?? null;

        $severity = $severity ?? $eventConfig['severity'] ?? 'info';
        $category = $category ?? $eventConfig['category'] ?? 'general';

        $user = Auth::user();
        $request = request();

        $logData = [
            'event' => $event,
            'severity' => $severity,
            'category' => $category,
            'user_id' => $user?->id,
            'team_id' => $user?->currentTeam?->id,
            'ip_hash' => $request->attributes->get('anonymized_ip'),
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'user_agent_hash' => $request->userAgent() ? hash('sha256', $request->userAgent()) : null,
            'path' => $request->path(),
            'method' => $request->method(),
            'context' => $instance->sanitizeContext($context),
            'timestamp' => now()->toIso8601String(),
        ];

        // Write to security log channel
        \Illuminate\Support\Facades\Log::channel('security')->{$severity}(
            "Security Event: {$event}",
            $logData
        );

        // Also write to audit database if configured
        if (config('security.audit.enabled', true)) {
            $instance->writeToAuditLog($logData);
        }
    }

    /**
     * Log request details
     */
    protected function logRequest(Request $request, Response $response): void
    {
        // Only log state-changing requests
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $user = Auth::user();

        // Skip logging for health checks, etc.
        if ($this->shouldSkipLogging($request)) {
            return;
        }

        $event = $this->determineEvent($request, $response);
        
        if ($event) {
            static::log($event, [
                'status_code' => $response->getStatusCode(),
                'route' => $request->route()?->getName(),
            ]);
        }
    }

    /**
     * Determine the event type from request
     */
    protected function determineEvent(Request $request, Response $response): ?string
    {
        $route = $request->route()?->getName() ?? '';
        $method = $request->method();
        $statusCode = $response->getStatusCode();

        // Authentication events
        if (str_contains($route, 'login')) {
            return $statusCode === 302 || $statusCode === 200 ? 'auth.login' : 'auth.login.failed';
        }

        if (str_contains($route, 'logout')) {
            return 'auth.logout';
        }

        if (str_contains($route, 'password') && str_contains($route, 'reset')) {
            return 'auth.password.reset';
        }

        if (str_contains($route, 'password') && $method === 'PUT') {
            return 'auth.password.change';
        }

        if (str_contains($route, 'two-factor')) {
            if (str_contains($route, 'enable')) {
                return 'auth.two_factor.enabled';
            }
            if (str_contains($route, 'disable')) {
                return 'auth.two_factor.disabled';
            }
        }

        // Authorization failures
        if ($statusCode === 403) {
            return 'authz.denied';
        }

        // Data access events
        if (str_contains($route, 'leak') && str_contains($route, 'download')) {
            return 'data.leak.download';
        }

        if (str_contains($route, 'leak') && $method === 'GET') {
            return 'data.leak.view';
        }

        if (str_contains($route, 'export')) {
            return 'data.export';
        }

        if ($method === 'DELETE') {
            return 'data.delete';
        }

        return null;
    }

    /**
     * Check if request should skip logging
     */
    protected function shouldSkipLogging(Request $request): bool
    {
        $skipPatterns = [
            'health',
            'health/*',
            'horizon/*',
            '_debugbar/*',
            'telescope/*',
        ];

        foreach ($skipPatterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sanitize context data before logging
     */
    protected function sanitizeContext(array $context): array
    {
        $sensitiveFields = config('security.audit.sensitive_fields', [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'two_factor_secret',
            'recovery_codes',
            'api_key',
            'token',
            'credit_card',
            'ssn',
        ]);

        foreach ($sensitiveFields as $field) {
            if (isset($context[$field])) {
                $context[$field] = '[REDACTED]';
            }
        }

        // Also check nested arrays
        array_walk_recursive($context, function (&$value, $key) use ($sensitiveFields) {
            if (in_array($key, $sensitiveFields, true)) {
                $value = '[REDACTED]';
            }
        });

        return $context;
    }

    /**
     * Write to audit log database
     */
    protected function writeToAuditLog(array $logData): void
    {
        try {
            \App\Models\AuditLog::create([
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'user_id' => $logData['user_id'],
                'team_id' => $logData['team_id'],
                'action' => $logData['event'],
                'category' => $logData['category'],
                'severity' => $logData['severity'],
                'ip_hash' => $logData['ip_hash'],
                'user_agent_hash' => $logData['user_agent_hash'],
                'session_id' => $logData['session_id'],
                'path' => $logData['path'],
                'method' => $logData['method'],
                'metadata' => $logData['context'],
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Don't fail the request if audit logging fails
            \Illuminate\Support\Facades\Log::error('Failed to write audit log', [
                'error' => $e->getMessage(),
                'log_data' => $logData,
            ]);
        }
    }

    /**
     * Log a custom security alert
     */
    public static function alert(
        string $message,
        array $context = [],
        string $severity = 'warning'
    ): void {
        static::log('security.alert', array_merge($context, ['message' => $message]), $severity, 'security');
    }

    /**
     * Log an attack detection
     */
    public static function attackDetected(
        string $attackType,
        array $context = []
    ): void {
        static::log('security.attack.blocked', array_merge($context, [
            'attack_type' => $attackType,
        ]), 'critical', 'security');
    }

    /**
     * Log anomaly detection
     */
    public static function anomalyDetected(
        string $anomalyType,
        array $context = []
    ): void {
        static::log('security.anomaly.detected', array_merge($context, [
            'anomaly_type' => $anomalyType,
        ]), 'warning', 'security');
    }
}