<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\LeakController;
use App\Http\Controllers\API\V1\TargetController;
use App\Http\Controllers\API\V1\TeamController;
use App\Http\Controllers\API\V1\SearchController;
use App\Http\Controllers\API\V1\EvidenceController;
use App\Http\Controllers\API\V1\WebhookController;
use App\Http\Controllers\API\V1\ExportController;
use App\Http\Controllers\API\V1\StatsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// API Version 1
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['api', 'auth:sanctum'])
    ->group(function () {
        
        // Leaks
        Route::apiResource('leaks', LeakController::class);
        Route::post('leaks/batch', [LeakController::class, 'batch']);
        Route::post('leaks/search', [LeakController::class, 'search']);
        Route::post('leaks/{id}/evidence', [LeakController::class, 'createEvidence']);
        Route::get('leaks/{id}/evidence/download', [LeakController::class, 'downloadEvidence']);
        Route::get('leaks/stats', [LeakController::class, 'stats']);

        // Targets
        Route::apiResource('targets', TargetController::class);
        Route::get('targets/{id}/leaks', [TargetController::class, 'leaks']);
        Route::get('targets/{id}/keywords', [TargetController::class, 'keywords']);
        Route::post('targets/batch', [TargetController::class, 'batch']);

        // Teams
        Route::get('teams', [TeamController::class, 'index']);
        Route::get('teams/{id}', [TeamController::class, 'show']);
        Route::put('teams/{id}', [TeamController::class, 'update']);
        Route::get('teams/{id}/members', [TeamController::class, 'members']);
        Route::post('teams/{id}/members', [TeamController::class, 'addMember']);
        Route::delete('teams/{id}/members/{userId}', [TeamController::class, 'removeMember']);

        // Search
        Route::post('search', [SearchController::class, 'search']);
        Route::get('search/history', [SearchController::class, 'history']);

        // Evidence
        Route::get('evidence/{id}', [EvidenceController::class, 'show']);
        Route::get('evidence/{id}/download', [EvidenceController::class, 'download']);
        Route::delete('evidence/{id}', [EvidenceController::class, 'destroy']);

        // Webhooks
        Route::apiResource('webhooks', WebhookController::class);
        Route::post('webhooks/{id}/test', [WebhookController::class, 'test']);
        Route::post('webhooks/{id}/replay', [WebhookController::class, 'replay']);
        Route::get('webhooks/{id}/deliveries', [WebhookController::class, 'deliveries']);
        Route::get('webhooks/{id}/stats', [WebhookController::class, 'stats']);

        // Exports
        Route::post('exports', [ExportController::class, 'create']);
        Route::get('exports', [ExportController::class, 'index']);
        Route::get('exports/{id}', [ExportController::class, 'show']);
        Route::get('exports/{id}/download', [ExportController::class, 'download']);
        Route::delete('exports/{id}', [ExportController::class, 'destroy']);

        // Stats and Analytics
        Route::get('stats/overview', [StatsController::class, 'overview']);
        Route::get('stats/usage', [StatsController::class, 'usage']);
        Route::get('stats/billing', [StatsController::class, 'billing']);

        // Account and Settings
        Route::get('user', function (Request $request) {
            return $request->user();
        });
        Route::put('user', [TeamController::class, 'updateUser']);
        Route::get('user/notifications', [TeamController::class, 'notifications']);
        Route::put('user/notifications', [TeamController::class, 'updateNotifications']);

        // API Keys
        Route::get('api-keys', [TeamController::class, 'apiKeys']);
        Route::post('api-keys', [TeamController::class, 'createApiKey']);
        Route::delete('api-keys/{id}', [TeamController::class, 'revokeApiKey']);

        // Rate Limit Info
        Route::get('rate-limit', function (Request $request) {
            return response()->json([
                'limit' => $request->user()->currentTeam->plan->api_rate_limit ?? 1000,
                'remaining' => $request->user()->currentTeam->api_rate_limit_remaining ?? 1000,
                'reset_at' => now()->addMinutes(15)->toISOString(),
            ]);
        });
    });

// API Version 2 (Future)
Route::prefix('v2')
    ->name('api.v2.')
    ->middleware(['api', 'auth:sanctum'])
    ->group(function () {
        // Version 2 endpoints will go here
        // This is where you'd add breaking changes or major improvements
        
        Route::get('status', function () {
            return response()->json([
                'version' => '2.0.0',
                'status' => 'development',
                'message' => 'API v2 is under development',
            ]);
        });
    });

// API Documentation
Route::get('docs', function () {
    return response()->json([
        'title' => 'DarkExposure API',
        'version' => '1.0.0',
        'documentation' => route('api.docs.openapi'),
        'postman' => route('api.docs.postman'),
        'changelog' => route('api.docs.changelog'),
    ]);
})->name('api.docs');

Route::get('docs/openapi', function () {
    return response()->file(storage_path('api/openapi.yaml'));
})->name('api.docs.openapi');

Route::get('docs/postman', function () {
    return response()->file(storage_path('api/postman-collection.json'));
})->name('api.docs.postman');

Route::get('docs/changelog', function () {
    return response()->json([
        'v1.0.0' => [
            'date' => '2025-01-01',
            'changes' => [
                'Initial API release',
                'Leak detection endpoints',
                'Target management',
                'Webhook system',
                'OAuth2 authentication',
            ],
        ],
    ]);
})->name('api.docs.changelog');

// API Health Check
Route::get('health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
        'version' => config('app.version'),
        'database' => DB::connection()->getPdo() ? 'connected' : 'disconnected',
        'redis' => app('redis')->ping() ? 'connected' : 'disconnected',
    ]);
})->name('api.health');

// API Rate Limit Exceeded
Route::fallback(function () {
    return response()->json([
        'error' => 'Too Many Requests',
        'message' => 'Rate limit exceeded. Please try again later.',
        'retry_after' => 60,
    ], 429);
});