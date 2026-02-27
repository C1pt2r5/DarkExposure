# DarkExposure - Quick Reference Guide

## 🚀 All Routes Added to Web Portal

```
AUTHENTICATION
==============
GET  /login                                 Login page (magic link)
POST /login                                 Send magic link

USER PORTAL - PUBLIC
====================
GET  /                                      Redirect to dashboard
GET  /search                                Public leak search
GET  /search/results                        Search results

USER PORTAL - AUTHENTICATED
===========================
GET  /dashboard                             Main dashboard
GET  /profile                               User profile page
POST /profile                               Update profile

LEAKS MANAGEMENT
================
GET  /leaks                                 List leaks with filters
GET  /leaks/{leak}                          View leak details
GET  /leaks/export                          Export leaks as CSV

TARGETS MANAGEMENT
==================
GET  /targets                               List monitored targets

WEBHOOKS MANAGEMENT
===================
GET    /webhooks                            List webhooks
GET    /webhooks/create                     Create webhook form
POST   /webhooks                            Store new webhook
GET    /webhooks/{webhook}/edit             Edit webhook form
PUT    /webhooks/{webhook}                  Update webhook
DELETE /webhooks/{webhook}                  Delete webhook
POST   /webhooks/{webhook}/test             Send test webhook
GET    /webhooks/{webhook}/deliveries       View delivery history

NOTIFICATION PREFERENCES
========================
GET  /notification-preferences              View preferences form
POST /notification-preferences              Update all preferences
POST /notification-preferences/{type}       Update single preference (API)

AUDIT LOGS
==========
GET  /audit-logs                            List audit logs
GET  /audit-logs/{auditLog}                 View log details
GET  /audit-logs/export                     Export logs as CSV

API DOCUMENTATION
=================
GET  /api/docs                              View API documentation

EXISTING ROUTES
===============
GET  /webhook/telegram                      Telegram webhook handler
GET  /billing                               Stripe billing redirect

FILAMENT ADMIN PANEL
====================
GET  /admin                                 Filament dashboard (existing)
```

---

## 🔧 Key Classes & Methods

### User Model Methods (RBAC)
```php
$user->assignRole(Role $role)                    // Assign role
$user->removeRole(Role $role)                    // Remove role
$user->hasRole(string $name): bool               // Check role
$user->hasPermission(string $name): bool         // Check permission
$user->getAllPermissions()                       // Get all permissions
$user->isAdmin(): bool                           // Check if admin
```

### Audit Logging
```php
AuditLogService::log($action, $modelType, $modelId, $oldValues, $newValues, $description)
AuditLogService::logCreated($modelType, $modelId, $data, $description)
AuditLogService::logUpdated($modelType, $modelId, $oldValues, $newValues, $description)
AuditLogService::logDeleted($modelType, $modelId, $data, $description)
AuditLogService::logViewed($modelType, $modelId, $description)
AuditLogService::logExported($modelType, $description)
```

### Webhook Management
```php
Webhook::generateSecret(): string                // Generate webhook secret
$webhook->listensTo(string $event): bool        // Check if listens to event
$webhook->getSignature(string $payload): string // Get HMAC signature
WebhookDispatcher::dispatch($teamId, $event, $payload) // Dispatch webhook
```

### Permissions
```php
$role->grantPermission(Permission $permission)  // Add permission to role
$role->revokePermission(Permission $permission) // Remove permission
$role->hasPermission(string $name): bool        // Check role permission
```

---

## 📊 Available Query Filters

### Leaks List (/leaks)
```
GET /leaks?search=breach&severity=high&status=open&date_from=2026-01-01&date_to=2026-02-16&page=1
```

**Parameters:**
- `search` - Search title/description
- `severity` - critical, high, medium, low
- `status` - open, in_progress, resolved
- `date_from` - Start date (YYYY-MM-DD)
- `date_to` - End date (YYYY-MM-DD)
- `page` - Page number (default: 1)

### Audit Logs (/audit-logs)
```
GET /audit-logs?action=created&model_type=Leak&user_id=uuid&date_from=2026-01-01&page=1
```

**Parameters:**
- `action` - created, updated, deleted, viewed, exported
- `model_type` - Leak, Target, User, Keyword, AlertLog
- `user_id` - Filter by specific user
- `date_from` - Start date (YYYY-MM-DD)
- `date_to` - End date (YYYY-MM-DD)
- `page` - Page number (default: 1)

### Export Leaks
```
GET /leaks/export?search=breach&severity=high&status=open&date_from=2026-01-01
```

### Export Audit Logs
```
GET /audit-logs/export?action=created&model_type=Leak&date_from=2026-01-01
```

---

## 🗄️ Database Tables

### New Tables
```sql
-- Audit logging
CREATE TABLE audit_logs {
    id (UUID), team_id, user_id, action, model_type, 
    model_id, old_values (JSON), new_values (JSON), 
    description, ip_address, user_agent, timestamps
}

-- RBAC
CREATE TABLE roles {
    id, name, description, guard_name, timestamps
}

CREATE TABLE permissions {
    id, name, description, guard_name, category, timestamps
}

CREATE TABLE role_permissions {
    role_id, permission_id PRIMARY KEY
}

CREATE TABLE user_roles {
    user_id, role_id PRIMARY KEY
}

CREATE TABLE user_permissions {
    user_id, permission_id PRIMARY KEY
}

-- Webhooks
CREATE TABLE webhooks {
    id, team_id, name, url, secret, events (JSON),
    is_active, headers (JSON), retry_count, timeout, timestamps
}

CREATE TABLE webhook_deliveries {
    id, webhook_id, event, payload (JSON),
    response_status, response_body (JSON),
    attempt, next_retry_at, completed_at, timestamps
}

-- Notifications
CREATE TABLE notification_preferences {
    id, team_id, user_id, notification_type,
    email_enabled, sms_enabled, in_app_enabled, slack_enabled,
    frequency, settings (JSON), timestamps
}
```

---

## 🧪 Test Commands

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/ExportLeaksTest.php

# Run tests with verbose output
php artisan test --verbose

# Run tests and stop on first failure
php artisan test --stop-on-failure

# Run tests with code coverage
php artisan test --coverage
```

---

## 🛡️ Security & Authorization

### Gates (Can be used in controllers/views)
```php
Gate::allows('view-audit-logs')      // Check permission
Gate::denies('view-audit-logs')      // Denied?
auth()->user()->can('view-audit-logs') // In middleware

// In views
@can('view-audit-logs')
    <!-- Content -->
@endcan
```

### Policies (Model-based authorization)
```php
// Webhook policy
$this->authorize('view', $webhook)     // Uses WebhookPolicy
$this->authorize('create', Webhook::class)
$this->authorize('update', $webhook)
$this->authorize('delete', $webhook)

// Audit log policy
$this->authorize('view', $auditLog)
$this->authorize('viewAny', AuditLog::class)
$this->authorize('export', AuditLog::class)
```

---

## 📝 Common Tasks

### Add User to Team
```php
$user = User::find($userId);
$team = Team::find($teamId);
$user->team_id = $team->id;
$user->save();
```

### Create & Assign Role
```php
$role = Role::firstOrCreate([
    'name' => 'Editor',
    'description' => 'Can edit content'
]);

$user->assignRole($role);
```

### Add Permission to Role
```php
$permission = Permission::firstOrCreate([
    'name' => 'leaks.edit',
    'description' => 'Edit leaks'
]);

$role->grantPermission($permission);
```

### Create Webhook
```php
$webhook = Webhook::create([
    'team_id' => $team->id,
    'name' => 'Slack Alerts',
    'url' => 'https://hooks.slack.com/...',
    'secret' => Webhook::generateSecret(),
    'events' => ['leak.detected', 'alert.triggered'],
    'is_active' => true,
]);
```

### Dispatch Webhook Event
```php
WebhookDispatcher::dispatch($team->id, 'leak.detected', [
    'leak_id' => $leak->id,
    'title' => $leak->title,
    'severity' => $leak->severity,
    'timestamp' => now()->toIso8601String(),
]);
```

### Log Audit Action
```php
AuditLogService::logUpdated(
    'Leak',
    $leak->id,
    ['status' => 'open'],
    ['status' => 'resolved'],
    'Leak marked as resolved'
);
```

---

## 🎨 UI Components

### Filter Form (in views)
```blade
<form method="GET" action="{{ route('resource.index') }}">
    <input type="text" name="search" value="{{ request('search') }}">
    <select name="status">
        <option value="">All</option>
        @foreach($statuses as $status)
            <option value="{{ $status }}" @selected(request('status') === $status)>
                {{ $status }}
            </option>
        @endforeach
    </select>
    <button type="submit">Filter</button>
    <a href="{{ route('resource.index') }}">Reset</a>
</form>
```

### Export Button
```blade
<a href="{{ route('resource.export', request()->query()) }}" 
   class="btn btn-primary">
    Export as CSV
</a>
```

### Pagination
```blade
{{ $items->links('pagination::tailwind') }}
```

---

## 📊 Available Filters Summary

| Endpoint | Filter Type | Values |
|----------|-------------|--------|
| /leaks | severity | critical, high, medium, low |
| /leaks | status | open, in_progress, resolved |
| /leaks | date_from, date_to | YYYY-MM-DD |
| /leaks | search | string (title/desc) |
| /audit-logs | action | created, updated, deleted, viewed, exported |
| /audit-logs | model_type | Leak, Target, User, Keyword, AlertLog |
| /audit-logs | user_id | UUID |
| /audit-logs | date_from, date_to | YYYY-MM-DD |

---

## 🔴 Common Errors & Solutions

### "User not authorized"
- Check user has required role: `$user->hasRole('Admin')`
- Check user has permission: `$user->hasPermission('leaks.view')`
- Assign role/permission as needed

### "Webhook secret not found"
- Webhook secret is auto-generated on creation
- Available at: `$webhook->secret`
- Never regenerate - it breaks verification

### "Audit log not created"
- Call `AuditLogService::log()` explicitly
- Ensure user is authenticated
- Check team_id is set correctly

### "Export returns empty"
- Verify user is authenticated
- Check user belongs to correct team
- Ensure data exists matching filters

---

## 📚 File Locations Quick Reference

| Feature | Main File |
|---------|-----------|
| User Portal | `app/Http/Controllers/UserPortalController.php` |
| Webhooks | `app/Http/Controllers/WebhookController.php` |
| Notifications | `app/Http/Controllers/NotificationPreferenceController.php` |
| Audit Logs | `app/Http/Controllers/AuditLogController.php` |
| RBAC | `app/Models/Role.php`, `app/Models/Permission.php` |
| Audit Service | `app/Services/AuditLogService.php` |
| Webhook Service | `app/Services/WebhookDispatcher.php` |
| Views | `resources/views/portal/` |
| Tests | `tests/Feature/` |
| Migrations | `database/migrations/` |

---

**Last Updated:** February 16, 2026

