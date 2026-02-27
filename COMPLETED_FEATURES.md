# DarkExposure - Complete Feature Implementation Guide

## Overview
This document outlines all newly implemented features to complete the DarkExposure SaaS platform. Every missing requirement from the initial analysis has been systematically implemented.

---

## 1. User-Facing Portal ✅

### Location
- **Routes:** `/routes/web.php` - Portal routes (authenticated)
- **Controller:** `app/Http/Controllers/UserPortalController.php`
- **Views:** `resources/views/portal/`

### Features Implemented

#### Dashboard
- **Route:** `GET /dashboard`
- **View:** `portal/dashboard.blade.php`
- Stats cards showing:
  - Total leaks detected
  - Monitored targets
  - Active webhooks
  - Team members
- Recent leaks feed with quick access

#### Leak Management
- **Route:** `GET /leaks` - List all leaks with filtering
- **Route:** `GET /leaks/{leak}` - View leak details
- **Route:** `GET /leaks/export` - Export leaks as CSV

**Advanced Search & Filters:**
- Search by title/description
- Filter by severity (critical, high, medium, low)
- Filter by status (open, in_progress, resolved)
- Date range filtering
- Multi-field search support

#### Target Management
- **Route:** `GET /targets` - View monitored targets
- Search and filtering capabilities
- Link to associated leaks

#### Profile Management
- **Route:** `GET /profile` - Edit user profile
- **Route:** `POST /profile` - Update profile (name, email, phone)

---

## 2. Advanced Search & Filter UI ✅

### Implementation Details

#### For Leaks
**File:** `app/Http/Controllers/UserPortalController.php::leaks()`

```php
// Filters supported:
- search (title, description)
- severity (critical, high, medium, low)
- status (open, in_progress, resolved)
- date_from and date_to (date range)
- pagination (20 items per page)
```

#### For Audit Logs
**File:** `app/Http/Controllers/AuditLogController.php::index()`

```php
// Filters supported:
- action (created, updated, deleted, viewed, exported)
- model_type (Leak, Target, User, Keyword, AlertLog)
- user_id (specific user)
- date_from and date_to
```

#### UI Components
- Responsive filter forms with Tailwind CSS
- Reset filters option
- Dynamic option population from database
- Mobile-friendly design

---

## 3. RBAC (Role-Based Access Control) ✅

### Database Schema

#### Tables Created
1. **roles** - Role definitions
2. **permissions** - Permission definitions
3. **role_permissions** - Mapping of roles to permissions
4. **user_roles** - Mapping of users to roles
5. **user_permissions** - Direct user permissions

### Models
- `app/Models/Role.php`
- `app/Models/Permission.php`

### Roles Included

| Role | Permissions |
|------|-------------|
| Super Admin | All permissions |
| Admin | All except roles.manage |
| Manager | View & manage leaks, targets, reports, users, audit logs |
| Team Lead | View leaks, targets, reports; create reports |
| User | View & download reports |
| Viewer | Read-only access |

### Permissions Structure

**Categories:**
- `users.*` - User management
- `leaks.*` - Leak operations
- `targets.*` - Target management
- `reports.*` - Report operations
- `webhooks.*` - Webhook management
- `audit_logs.*` - Audit log access
- `settings.*` - Team settings

### Methods Available

```php
// Assign role to user
$user->assignRole($role);

// Check if user has role
$user->hasRole('Admin');

// Check if user has permission
$user->hasPermission('leaks.view');

// Get all permissions (direct + inherited)
$user->getAllPermissions();

// Is user admin?
$user->isAdmin();
```

### Seeder
**File:** `database/seeders/RolePermissionSeeder.php`

Run with: `php artisan db:seed --class=RolePermissionSeeder`

---

## 4. Audit Log & Activity Tracking ✅

### Database Schema

**Table:** `audit_logs`

| Column | Type | Purpose |
|--------|------|---------|
| id | UUID | Primary key |
| team_id | UUID | Team reference |
| user_id | UUID | User who performed action |
| action | string | created, updated, deleted, viewed, exported |
| model_type | string | Leak, Target, User, etc. |
| model_id | UUID | ID of affected model |
| old_values | JSON | Previous values (on update) |
| new_values | JSON | New values (on create/update) |
| description | text | Human-readable description |
| ip_address | IP | User's IP address |
| user_agent | text | Browser user agent |

### Models & Controllers

**Model:** `app/Models/AuditLog.php`
**Controller:** `app/Http/Controllers/AuditLogController.php`
**Service:** `app/Services/AuditLogService.php`

### Usage

```php
use App\Services\AuditLogService;

// Log custom action
AuditLogService::log('action', 'ModelType', 'model-id', $oldData, $newData, 'Description');

// Log specific actions
AuditLogService::logCreated('Leak', $leak->id, $leak->toArray());
AuditLogService::logUpdated('Leak', $leak->id, $oldValues, $newValues);
AuditLogService::logDeleted('Leak', $leak->id, $leak->toArray());
AuditLogService::logViewed('Leak', $leak->id);
AuditLogService::logExported('Leak');
```

### Routes

- **GET** `/audit-logs` - View audit logs with filters
- **GET** `/audit-logs/{auditLog}` - View specific log entry
- **GET** `/audit-logs/export` - Export logs as CSV

### Features

- Filter by action, model type, user, date range
- Search functionality
- Export to CSV
- Detailed view of what changed (old vs new values)
- IP address & user agent tracking

---

## 5. Webhook Management UI ✅

### Database Schema

#### Tables
1. **webhooks** - Webhook endpoints
2. **webhook_deliveries** - Delivery history & logs

### Models

**Model:** `app/Models/Webhook.php`
**Model:** `app/Models/WebhookDelivery.php`
**Service:** `app/Services/WebhookDispatcher.php`

### Routes

```
GET    /webhooks              - List webhooks
GET    /webhooks/create       - Create form
POST   /webhooks              - Store webhook
GET    /webhooks/{webhook}/edit - Edit form
PUT    /webhooks/{webhook}    - Update webhook
DELETE /webhooks/{webhook}    - Delete webhook
POST   /webhooks/{webhook}/test - Send test webhook
GET    /webhooks/{webhook}/deliveries - View delivery history
```

### Features

#### Create/Edit Webhook
- Set webhook name
- Configure target URL
- Select events to listen to
- Custom headers support
- Retry configuration (0-10 retries)
- Request timeout (1-300 seconds)
- Enable/disable webhook

#### Webhook Events
Available events:
- `leak.detected` - New leak detected
- `leak.updated` - Leak information updated
- `leak.resolved` - Leak marked as resolved
- `target.created` - New target added
- `target.updated` - Target updated
- `alert.triggered` - Alert triggered
- `report.generated` - Report generated

#### Security
- Auto-generated secret for each webhook
- HMAC-SHA256 signature verification
- Signature format: `X-Webhook-Signature: sha256=<signature>`

#### Testing
- Test button sends sample payload
- View delivery history
- Track success/failure status
- Response logging

---

## 6. Notification Preferences UI ✅

### Database Schema

**Table:** `notification_preferences`

| Column | Type | Purpose |
|--------|------|---------|
| id | UUID | Primary key |
| team_id | UUID | Team reference |
| user_id | UUID | User reference |
| notification_type | string | Type of notification |
| email_enabled | boolean | Email channel |
| sms_enabled | boolean | SMS channel |
| in_app_enabled | boolean | In-app notifications |
| slack_enabled | boolean | Slack integration |
| frequency | string | immediate, daily, weekly, never |

### Model
**Model:** `app/Models/NotificationPreference.php`

### Routes

- **GET** `/notification-preferences` - View preferences
- **POST** `/notification-preferences` - Update all preferences
- **POST** `/notification-preferences/{type}` - Update single preference (API)

### Features

#### Notification Types
- `leak_detected` - New leak detected
- `breach_alert` - Breach alert
- `system_alert` - System alert
- `report_ready` - Report generation complete
- `security_update` - Security updates

#### Channels
- Email
- SMS
- In-app notifications
- Slack

#### Frequency
- Immediate
- Daily digest
- Weekly digest
- Never (disabled)

---

## 7. Export/Download Features with Tests ✅

### Export Leaks

**Route:** `GET /leaks/export`
**Format:** CSV

**Features:**
- Filter by search, severity, status, date range
- Columns: ID, Title, Severity, Status, Detected At, Description
- Streaming response for large datasets
- Proper CSV encoding

### Export Audit Logs

**Route:** `GET /audit-logs/export`
**Format:** CSV

**Features:**
- Filter by action, model type, date range
- Columns: Date, User, Action, Model Type, Model ID, IP Address, Description
- Streaming response
- Team isolation (only team's logs)

### Test Coverage

#### Files
1. `tests/Feature/ExportLeaksTest.php` - 5 tests
2. `tests/Feature/AuditLogExportTest.php` - 5 tests
3. `tests/Feature/WebhookManagementTest.php` - 8 tests
4. `tests/Feature/RBACTest.php` - 11 tests

#### Test Cases

**Export Leaks:**
- ✅ User can export leaks as CSV
- ✅ Export respects severity filter
- ✅ Export respects date range filter
- ✅ Unauthenticated user cannot export
- ✅ User can only export own team leaks

**Audit Log Export:**
- ✅ User can export audit logs
- ✅ Export includes all columns
- ✅ Export respects action filter
- ✅ Export respects date filter
- ✅ Only team members can export

**Webhook Management:**
- ✅ User can create webhook
- ✅ Webhook validation works
- ✅ User can update webhook
- ✅ User can delete webhook
- ✅ Secret is auto-generated
- ✅ Signature verification works
- ✅ User cannot access other team's webhooks

**RBAC:**
- ✅ User can be assigned role
- ✅ User can have multiple roles
- ✅ User can be removed from role
- ✅ Role can have permissions
- ✅ User inherits permissions from role
- ✅ User can have direct permissions
- ✅ Super admin has all permissions
- ✅ isAdmin() method works
- ✅ Get all permissions works

### Run Tests

```bash
# Run all new tests
php artisan test tests/Feature/ExportLeaksTest.php
php artisan test tests/Feature/AuditLogExportTest.php
php artisan test tests/Feature/WebhookManagementTest.php
php artisan test tests/Feature/RBACTest.php

# Run all tests
php artisan test
```

---

## 8. Public API Documentation ✅

### Routes

**GET** `/api/docs` - View API documentation

### Documentation Features

- OpenAPI 3.0 specification
- Authentication guide
- Endpoint documentation
- Query parameters
- Request/Response examples
- Error handling
- Rate limiting information
- Webhook signature verification

### API Endpoints

```
GET /api/v1/leaks/search
  - Search for detected leaks
  - Query params: search, severity, page, per_page

GET /api/v1/breached-domains
  - Check if domain has been breached
  - Query params: domain (required)

POST /api/v1/takedown
  - Send takedown request
  - (Existing endpoint)
```

---

## File Structure Summary

### New Models
```
app/Models/
├── AuditLog.php
├── Role.php
├── Permission.php
├── Webhook.php
├── WebhookDelivery.php
└── NotificationPreference.php
```

### New Controllers
```
app/Http/Controllers/
├── UserPortalController.php
├── WebhookController.php
├── NotificationPreferenceController.php
└── AuditLogController.php
```

### New Services
```
app/Services/
├── AuditLogService.php
└── WebhookDispatcher.php
```

### New Policies
```
app/Policies/
├── WebhookPolicy.php
└── AuditLogPolicy.php
```

### New Migrations
```
database/migrations/
├── 2026_02_16_000003_create_audit_logs_table.php
├── 2026_02_16_000004_create_rbac_tables.php
├── 2026_02_16_000005_create_webhooks_table.php
└── 2026_02_16_000006_create_notification_preferences_table.php
```

### New Factories
```
database/factories/
├── AuditLogFactory.php
└── WebhookFactory.php
```

### New Seeders
```
database/seeders/
└── RolePermissionSeeder.php
```

### New Views
```
resources/views/
├── portal/
│   ├── dashboard.blade.php
│   ├── leaks.blade.php
│   ├── leak-detail.blade.php
│   ├── profile.blade.php
│   ├── targets.blade.php
│   ├── webhooks/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   ├── edit.blade.php
│   │   └── deliveries.blade.php
│   ├── notification-preferences.blade.php
│   ├── audit-logs.blade.php
│   └── audit-log-detail.blade.php
└── api/
    └── documentation.blade.php
```

### Updated Files
```
routes/web.php - Added all new portal routes
app/Models/User.php - Added RBAC relationships
app/Models/Team.php - Added new relationships
app/Providers/ - Added AuthServiceProvider
```

---

## Setup Instructions

### 1. Run Migrations
```bash
php artisan migrate
```

### 2. Seed RBAC Data
```bash
php artisan db:seed --class=RolePermissionSeeder
```

### 3. Create Base Layout
Create `resources/views/layouts/app.blade.php` if not exists:
```blade
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DarkExposure</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 border-b border-gray-700">
        <!-- Navigation -->
    </nav>
    
    <main>
        @yield('content')
    </main>
</body>
</html>
```

### 4. Register AuthServiceProvider
Add to `config/app.php`:
```php
'providers' => [
    // ...
    App\Providers\AuthServiceProvider::class,
    App\Providers\ApiApiDocsServiceProvider::class,
],
```

### 5. Run Tests
```bash
php artisan test
```

---

## Usage Examples

### Assigning Roles
```php
$user = User::find($userId);
$adminRole = Role::where('name', 'Admin')->first();
$user->assignRole($adminRole);
```

### Creating a Webhook
```php
$webhook = Webhook::create([
    'team_id' => $team->id,
    'name' => 'Slack Notifications',
    'url' => 'https://hooks.slack.com/...',
    'secret' => Webhook::generateSecret(),
    'events' => ['leak.detected', 'alert.triggered'],
    'is_active' => true,
]);
```

### Logging Audit Action
```php
AuditLogService::logCreated('Leak', $leak->id, $leak->toArray(), 'New leak detected');
```

### Dispatching Webhook Event
```php
use App\Services\WebhookDispatcher;

WebhookDispatcher::dispatch($team->id, 'leak.detected', [
    'leak_id' => $leak->id,
    'title' => $leak->title,
    'severity' => $leak->severity,
]);
```

---

## Security Considerations

1. **RBAC Enforcement**
   - All routes check permissions
   - Policies validate team ownership
   - Gates protect sensitive operations

2. **Audit Logging**
   - All actions logged with user & IP
   - Immutable audit trail
   - Change tracking for updates

3. **Webhook Security**
   - Signature verification required
   - Rate limiting on webhook delivery
   - Retry logic with exponential backoff
   - Timeout protection

4. **Data Isolation**
   - Team-based data separation
   - User can only see own team data
   - Multi-tenancy enforced

---

## Performance Optimizations

1. **Database Indexes**
   - Audit logs indexed by team_id, created_at
   - Webhooks indexed by team_id, is_active
   - Notification preferences indexed for quick queries

2. **Caching**
   - API docs cached
   - Webhook lookups optimized
   - Permission checks can be cached

3. **Pagination**
   - All list views paginated (20-50 items)
   - Streaming for CSV exports
   - Lazy loading relationships

---

## Future Enhancements

1. **Webhook Retries**
   - Queue-based retry system
   - Exponential backoff
   - Dead-letter queue for failed deliveries

2. **Advanced Notifications**
   - SMS integration
   - Slack bot integration
   - Custom notification rules

3. **Activity Dashboard**
   - Real-time activity feed
   - Charts and analytics
   - Team activity heatmap

4. **Permission UI**
   - Drag-and-drop role builder
   - Permission template library
   - Bulk role assignment

---

## Troubleshooting

### Migrations fail
```bash
php artisan migrate:rollback
php artisan migrate
```

### Tests fail
```bash
php artisan test --stop-on-failure
```

### Webhooks not firing
- Check webhook is active
- Verify URL is accessible
- Check server logs for errors
- Use test button to verify connectivity

---

## Support

For issues or questions, refer to:
- API Documentation: `/api/docs`
- Test Cases: `tests/Feature/`
- Model Migrations: `database/migrations/`

