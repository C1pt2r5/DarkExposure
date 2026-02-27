<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class NotificationPreferenceController extends Controller
{
    /**
     * Show notification preferences page
     */
    public function index(): View
    {
        $user = Auth::user();
        $preferences = $user->notificationPreferences()->get();

        // Create preferences for all notification types if they don't exist
        foreach (NotificationPreference::getNotificationTypes() as $typeKey => $typeLabel) {
            $preferences->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'notification_type' => $typeKey,
                ],
                [
                    'team_id' => $user->team_id,
                    'email_enabled' => true,
                    'in_app_enabled' => true,
                ]
            );
        }

        return view('portal.notification-preferences', [
            'preferences' => $user->notificationPreferences()->get(),
            'notificationTypes' => NotificationPreference::getNotificationTypes(),
            'frequencies' => ['immediate', 'daily', 'weekly', 'never'],
            'channels' => ['email', 'sms', 'in_app', 'slack'],
        ]);
    }

    /**
     * Update notification preferences
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'preferences' => 'required|array',
            'preferences.*.notification_type' => 'required|string',
            'preferences.*.email_enabled' => 'boolean',
            'preferences.*.sms_enabled' => 'boolean',
            'preferences.*.in_app_enabled' => 'boolean',
            'preferences.*.slack_enabled' => 'boolean',
            'preferences.*.frequency' => 'required|in:immediate,daily,weekly,never',
        ]);

        foreach ($validated['preferences'] as $pref) {
            NotificationPreference::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'notification_type' => $pref['notification_type'],
                ],
                [
                    'team_id' => $user->team_id,
                    'email_enabled' => $pref['email_enabled'] ?? false,
                    'sms_enabled' => $pref['sms_enabled'] ?? false,
                    'in_app_enabled' => $pref['in_app_enabled'] ?? false,
                    'slack_enabled' => $pref['slack_enabled'] ?? false,
                    'frequency' => $pref['frequency'],
                ]
            );
        }

        return redirect()->back()->with('success', 'Notification preferences updated successfully.');
    }

    /**
     * Update a single notification preference via API
     */
    public function updateSingle(Request $request, string $notificationType)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'in_app_enabled' => 'boolean',
            'slack_enabled' => 'boolean',
            'frequency' => 'required|in:immediate,daily,weekly,never',
        ]);

        $pref = NotificationPreference::updateOrCreate(
            [
                'user_id' => $user->id,
                'notification_type' => $notificationType,
            ],
            [
                'team_id' => $user->team_id,
                ...$validated,
            ]
        );

        return response()->json([
            'success' => true,
            'preference' => $pref,
        ]);
    }
}
