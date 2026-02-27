<?php

use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\UserPortalController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

// Serve Vue SPA for root and public routes
Route::get('/', function () {
    return file_get_contents(public_path('index.html'));
});

// Magic Link Auth
Route::get('/login', [MagicLinkController::class, 'show'])->name('login');
Route::post('/login', [MagicLinkController::class, 'request']);
Route::get('/magic-login', [MagicLinkController::class, 'login'])->name('magic.login');

// Search Engine (Shodan of Leaks)
Route::get('/search', [\App\Http\Controllers\SearchEngineController::class, 'index'])->name('search.index');
Route::get('/search/results', [\App\Http\Controllers\SearchEngineController::class, 'results'])->name('search.results');

// Telegram Bot Webhook
Route::post('/webhook/telegram', function (\Illuminate\Http\Request $request, \App\Services\TelegramBotService $bot) {
    $bot->handleUpdate($request->all());
    return response()->json(['status' => 'ok']);
});

// API Documentation
Route::get('/api/docs', function () {
    return view('api.documentation');
})->name('api.docs');

// Client Portal (Tenant Scoped) - requires auth
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [UserPortalController::class, 'dashboard'])->name('dashboard');
    
    // User Portal
    Route::get('/profile', [UserPortalController::class, 'profile'])->name('profile');
    Route::post('/profile', [UserPortalController::class, 'updateProfile'])->name('profile.update');
    
    // Leaks Management
    Route::get('/leaks', [UserPortalController::class, 'leaks'])->name('leaks.index');
    Route::get('/leaks/{leak}', [UserPortalController::class, 'leakDetail'])->name('leaks.show');
    Route::get('/leaks/export', [UserPortalController::class, 'exportLeaks'])->name('leaks.export');
    
    // Targets Management
    Route::get('/targets', [UserPortalController::class, 'targets'])->name('targets.index');
    
    // Webhooks Management
    Route::prefix('/webhooks')->group(function () {
        Route::get('/', [WebhookController::class, 'index'])->name('webhooks.index');
        Route::get('/create', [WebhookController::class, 'create'])->name('webhooks.create');
        Route::post('/', [WebhookController::class, 'store'])->name('webhooks.store');
        Route::get('/{webhook}/edit', [WebhookController::class, 'edit'])->name('webhooks.edit');
        Route::put('/{webhook}', [WebhookController::class, 'update'])->name('webhooks.update');
        Route::delete('/{webhook}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
        Route::post('/{webhook}/test', [WebhookController::class, 'test'])->name('webhooks.test');
        Route::get('/{webhook}/deliveries', [WebhookController::class, 'deliveries'])->name('webhooks.deliveries');
    });
    
    // Notification Preferences
    Route::prefix('/notification-preferences')->group(function () {
        Route::get('/', [NotificationPreferenceController::class, 'index'])->name('notification-preferences.index');
        Route::post('/', [NotificationPreferenceController::class, 'update'])->name('notification-preferences.update');
        Route::post('/{notificationType}', [NotificationPreferenceController::class, 'updateSingle'])->name('notification-preferences.update-single');
    });
    
    // Audit Logs
    Route::prefix('/audit-logs')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
        Route::get('/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    });

    // Stripe Billing
    Route::get('/billing', function () {
        return redirect()->route('dashboard');
    })->name('billing');
});
