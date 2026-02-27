<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Leak;
use App\Models\Target;
use App\Models\AlertLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileController extends Controller
{
    /**
     * Get mobile dashboard summary
     */
    public function dashboard(Request $request): JsonResponse
    {
        $teamId = $request->user()->current_team_id;

        $totalLeaks = Leak::where('team_id', $teamId)->count();
        $criticalLeaks = Leak::where('team_id', $teamId)
            ->where('severity', 'critical')
            ->where('status', '!=', 'resolved')
            ->count();
        $newLeaksToday = Leak::where('team_id', $teamId)
            ->whereDate('detected_at', today())
            ->count();
        $activeTargets = Target::where('team_id', $teamId)
            ->where('status', 'active')
            ->count();

        $recentLeaks = Leak::where('team_id', $teamId)
            ->orderBy('detected_at', 'desc')
            ->limit(5)
            ->get(['id', 'title', 'severity', 'status', 'detected_at']);

        return response()->json([
            'summary' => [
                'total_leaks' => $totalLeaks,
                'critical_leaks' => $criticalLeaks,
                'new_leaks_today' => $newLeaksToday,
                'active_targets' => $activeTargets,
            ],
            'recent_leaks' => $recentLeaks,
            'last_updated' => now()->toISOString(),
        ]);
    }

    /**
     * Get mobile notifications
     */
    public function notifications(Request $request): JsonResponse
    {
        $teamId = $request->user()->current_team_id;

        $notifications = AlertLog::where('team_id', $teamId)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($notifications);
    }

    /**
     * Register push notification token
     */
    public function registerPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'platform' => 'required|string|in:ios,android',
            'device_id' => 'required|string',
        ]);

        $request->user()->pushTokens()->updateOrCreate(
            ['device_id' => $validated['device_id']],
            [
                'token' => $validated['token'],
                'platform' => $validated['platform'],
                'active' => true,
            ]
        );

        return response()->json([
            'message' => 'Push token registered successfully',
        ]);
    }

    /**
     * Unregister push notification token
     */
    public function unregisterPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
        ]);

        $request->user()->pushTokens()
            ->where('device_id', $validated['device_id'])
            ->update(['active' => false]);

        return response()->json([
            'message' => 'Push token unregistered successfully',
        ]);
    }

    /**
     * Update notification preferences
     */
    public function notificationPreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'push_enabled' => 'boolean',
            'critical_only' => 'boolean',
            'quiet_hours_start' => 'nullable|string',
            'quiet_hours_end' => 'nullable|string',
        ]);

        $request->user()->notificationPreferences()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json([
            'message' => 'Notification preferences updated',
        ]);
    }

    /**
     * Quick action: Confirm leak
     */
    public function quickConfirm(Request $request, string $id): JsonResponse
    {
        $leak = Leak::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $leak->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Leak confirmed',
            'leak' => $leak,
        ]);
    }

    /**
     * Quick action: Resolve leak
     */
    public function quickResolve(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $leak = Leak::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $leak->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolution_notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'Leak resolved',
            'leak' => $leak,
        ]);
    }

    /**
     * Get mobile app configuration
     */
    public function config(): JsonResponse
    {
        return response()->json([
            'version' => config('app.version', '1.0.0'),
            'min_version' => '1.0.0',
            'features' => [
                'push_notifications' => true,
                'biometric_auth' => true,
                'offline_mode' => true,
                'dark_mode' => true,
            ],
            'refresh_intervals' => [
                'dashboard' => 60,
                'notifications' => 30,
                'leaks' => 120,
            ],
            'support' => [
                'email' => 'support@darkexposure.io',
                'docs_url' => 'https://docs.darkexposure.io',
            ],
        ]);
    }
}