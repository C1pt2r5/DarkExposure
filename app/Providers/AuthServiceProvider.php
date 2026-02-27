<?php

namespace App\Providers;

use App\Models\Webhook;
use App\Models\AuditLog;
use App\Policies\WebhookPolicy;
use App\Policies\AuditLogPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Webhook::class => WebhookPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define authorization gates for permissions
        \Illuminate\Support\Facades\Gate::define('view-audit-logs', function ($user) {
            return $user->hasPermission('audit_logs.view');
        });

        \Illuminate\Support\Facades\Gate::define('export-audit-logs', function ($user) {
            return $user->hasPermission('audit_logs.export');
        });

        \Illuminate\Support\Facades\Gate::define('manage-webhooks', function ($user) {
            return $user->hasPermission('webhooks.create') || 
                   $user->hasPermission('webhooks.edit') ||
                   $user->hasPermission('webhooks.delete');
        });

        \Illuminate\Support\Facades\Gate::define('view-leaks', function ($user) {
            return $user->hasPermission('leaks.view');
        });

        \Illuminate\Support\Facades\Gate::define('export-leaks', function ($user) {
            return $user->hasPermission('leaks.export');
        });
    }
}
