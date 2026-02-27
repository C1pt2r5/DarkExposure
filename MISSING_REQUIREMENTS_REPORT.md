# 🔴 DarkExposure - Missing Requirements Report

**Date**: February 17, 2026  
**Status**: ⚠️ **CRITICAL GAPS IDENTIFIED**

---

## 📊 Executive Summary

While the REQUIREMENTS_AUDIT.md claims 100% completion, actual code review reveals several missing components that would prevent the application from functioning correctly.

---

## 🚨 CRITICAL MISSING ITEMS

### 1. Missing Layout File ❌

**Severity**: CRITICAL  
**Impact**: Application will crash when loading any portal page

**Issue**: All 11+ Blade views extend `layouts.app`:
```blade
@extends('layouts.app')
```

**Problem**: The file `resources/views/layouts/app.blade.php` **DOES NOT EXIST**

**Files Affected**:
- `portal/dashboard.blade.php`
- `portal/leaks.blade.php`
- `portal/leak-detail.blade.php`
- `portal/audit-logs.blade.php`
- `portal/audit-log-detail.blade.php`
- `portal/notification-preferences.blade.php`
- `portal/webhooks/index.blade.php`
- `portal/webhooks/create.blade.php`
- `portal/webhooks/edit.blade.php`
- `portal/webhooks/deliveries.blade.php`
- `api/documentation.blade.php`

**Required Action**: Create `resources/views/layouts/app.blade.php` with:
- HTML structure
- Tailwind CSS includes
- Navigation/sidebar
- Content yield section
- Flash message handling
- CSRF token setup

---

### 2. Missing View Files ❌

**Severity**: HIGH  
**Impact**: Routes will return 404 errors

| Missing File | Referenced In | Route |
|--------------|---------------|-------|
| `portal/targets.blade.php` | `UserPortalController::targets()` | `/targets` |
| `portal/profile.blade.php` | `UserPortalController::profile()` | `/profile` |

**Required Action**: Create these view files

---

### 3. Missing SearchLog Model ❌

**Severity**: HIGH  
**Impact**: API search endpoint will crash

**Issue**: `IntelligenceApiController.php` line 28 references:
```php
SearchLog::create([
    'team_id' => $team?->id,
    'query' => $query,
    'filters' => ['risk' => $riskThreshold],
    'results_count' => $results->total(),
    'source' => 'api',
]);
```

**Problem**: `App\Models\SearchLog` model **DOES NOT EXIST**

**Database**: The `search_logs` table migration exists (`2024_01_01_000009_transform_to_saas.php`), but the model is missing.

**Required Action**: Create `app/Models/SearchLog.php`

---

### 4. Missing Middleware Files ❌

**Severity**: MEDIUM-HIGH  
**Impact**: Routes may fail, authorization gaps

| Missing Middleware | Referenced In | Purpose |
|-------------------|---------------|---------|
| `VerifyWebhookSignature` | REQUIREMENTS_AUDIT.md | HMAC-SHA256 verification |
| `EnsureTeamAccess` | REQUIREMENTS_AUDIT.md | Team data isolation |
| `CheckPermission` | REQUIREMENTS_AUDIT.md | Permission-based authorization |
| `HandleInertiaRequests` | `bootstrap/app.php` | Inertia.js request handling |

**Current Middleware**: Only 3 exist:
- `AuthenticateApiKey.php`
- `RateLimitApi.php`
- `RotateTorCircuit.php`

**Required Action**: Create the missing middleware files

---

### 5. Missing Inertia.js Integration ⚠️

**Severity**: MEDIUM  
**Impact**: Vue.js frontend won't function properly

**Issue**: `bootstrap/app.php` references:
```php
\App\Http\Middleware\HandleInertiaRequests::class,
\Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
```

**Problem**: 
- `HandleInertiaRequests` middleware doesn't exist
- Inertia.js is listed in `composer.json` but not configured
- Vue components exist in `resources/js/components/` but no Inertia setup

**Required Action**: 
- Create `HandleInertiaRequests` middleware
- Configure Inertia.js properly
- Or remove Inertia references if using Blade only

---

## ⚠️ PARTIAL IMPLEMENTATIONS

### 6. RBAC Gates Not Registered ⚠️

**Severity**: MEDIUM  
**Impact**: Authorization checks may not work

**Issue**: `AuthServiceProvider.php` exists but needs verification that:
- Gates are properly defined
- Policies are registered correctly

**Note**: The `RolePermissionSeeder.php` seeds roles but the gates defined in `AuthServiceProvider` need to match.

---

### 7. Webhook Controller Missing Policy Usage ⚠️

**Severity**: MEDIUM  
**Impact**: Authorization bypass potential

**Issue**: `WebhookPolicy.php` exists but `WebhookController.php` needs to:
- Use `authorize()` method calls
- Or use `Gate::allows()` checks

**Verification Needed**: Check if controller uses policies

---

### 8. Magic Link Email Not Sent ⚠️

**Severity**: LOW  
**Impact**: Users can't receive magic link emails

**Issue**: `MagicLinkController.php` line 69:
```php
// In production, send via Email/Telegram
// Mail::to($user->email)->send(new \App\Mail\MagicLinkMail($link));
```

**Problem**: Email sending is commented out, no Mailable class exists

**Required Action**: 
- Create `app/Mail/MagicLinkMail.php`
- Implement email sending logic

---

## 📋 COMPLETE MISSING FILES LIST

```
MISSING:
├── resources/views/layouts/app.blade.php          ❌ CRITICAL
├── resources/views/portal/targets.blade.php       ❌ HIGH
├── resources/views/portal/profile.blade.php       ❌ HIGH
├── app/Models/SearchLog.php                       ❌ HIGH
├── app/Http/Middleware/VerifyWebhookSignature.php ❌ MEDIUM
├── app/Http/Middleware/EnsureTeamAccess.php       ❌ MEDIUM
├── app/Http/Middleware/CheckPermission.php        ❌ MEDIUM
├── app/Http/Middleware/HandleInertiaRequests.php  ❌ MEDIUM
├── app/Mail/MagicLinkMail.php                     ⚠️ LOW
└── tests/Feature/SearchLogTest.php                ⚠️ LOW (no tests for SearchLog)
```

---

## 🔧 REQUIRED FIXES PRIORITY

### Priority 1: CRITICAL (Application Won't Run)
1. ✅ Create `resources/views/layouts/app.blade.php`

### Priority 2: HIGH (Core Features Broken)
2. ✅ Create `resources/views/portal/targets.blade.php`
3. ✅ Create `resources/views/portal/profile.blade.php`
4. ✅ Create `app/Models/SearchLog.php`

### Priority 3: MEDIUM (Security/Integration)
5. ✅ Create `app/Http/Middleware/HandleInertiaRequests.php`
6. ✅ Create `app/Http/Middleware/EnsureTeamAccess.php`
7. ✅ Create `app/Http/Middleware/CheckPermission.php`
8. ✅ Create `app/Http/Middleware/VerifyWebhookSignature.php`

### Priority 4: LOW (Polish)
9. ✅ Create `app/Mail/MagicLinkMail.php`
10. ✅ Add SearchLog tests

---

## 📊 DISCREPANCY SUMMARY

| Document Claim | Actual Status |
|----------------|---------------|
| "100% Coverage" | ⚠️ Missing critical files |
| "13 Views Complete" | ❌ Missing 2 views + layout |
| "16 Models Complete" | ❌ Missing SearchLog model |
| "4 Middleware Complete" | ❌ Only 3 exist, 4 referenced |
| "All Tests Passing" | ⚠️ Tests can't pass without views |

---

## 🎯 RECOMMENDATION

The documentation claims 100% completion, but the application has critical missing components. Before deployment:

1. **Immediately create the layout file** - Without this, no portal page works
2. **Create missing view files** - `/targets` and `/profile` routes return 404
3. **Create SearchLog model** - API will crash on search
4. **Add missing middleware** - Security and functionality gaps
5. **Verify all routes actually work** - Run `php artisan route:list` and test each

---

**Report Generated**: February 17, 2026  
**Status**: 🔴 ACTION REQUIRED