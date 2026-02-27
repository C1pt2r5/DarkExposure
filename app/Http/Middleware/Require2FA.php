<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Require 2FA Middleware
 * 
 * Enforces two-factor authentication for:
 * - Specific user roles
 * - Sensitive actions
 * - High-security routes
 */
class Require2FA
{
    /**
     * Routes exempt from 2FA requirement
     */
    protected array $except = [
        'two-factor/*',
        'logout',
        'api/user',
    ];

    /**
     * Actions that require 2FA verification
     */
    protected array $sensitiveActions = [
        'evidence.download',
        'team.delete',
        'team.settings',
        'user.suspend',
        'user.delete',
        'api_key.create',
        'api_key.delete',
        'webhook.create',
        'webhook.delete',
        'settings.security',
        'settings.billing',
        'data.export',
        'data.delete',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $action = null): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        // Check if route is exempt
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        // Check if 2FA is enabled globally
        if (!config('security.two_factor.enabled', true)) {
            return $next($request);
        }

        // Check if user has 2FA enabled
        if (!$this->userHas2FA($user)) {
            // Check if user role requires 2FA
            if ($this->roleRequires2FA($user)) {
                return $this->setup2FAResponse($request);
            }
            
            // If action is specified, check if it requires 2FA
            if ($action && $this->actionRequires2FA($action)) {
                return $this->require2FAResponse($request, $action);
            }

            return $next($request);
        }

        // Check if user has verified 2FA for this session
        if (!$this->hasVerified2FA($request)) {
            // Check if this action requires re-verification
            if ($action && $this->actionRequires2FA($action)) {
                return $this->challengeResponse($request, $action);
            }

            // Check if route requires 2FA
            if ($this->routeRequires2FA($request)) {
                return $this->challengeResponse($request, null);
            }
        }

        // Check if action requires 2FA even if already verified
        if ($action && $this->actionRequiresRecent2FA($action)) {
            $last2FA = $request->session()->get('two_factor_verified_at', 0);
            $requiredTime = config('security.two_factor.recent_verification_minutes', 5) * 60;

            if (time() - $last2FA > $requiredTime) {
                return $this->challengeResponse($request, $action);
            }
        }

        return $next($request);
    }

    /**
     * Check if route should skip 2FA check
     */
    protected function shouldSkip(Request $request): bool
    {
        foreach ($this->except as $except) {
            if ($request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has 2FA configured
     */
    protected function userHas2FA($user): bool
    {
        return !empty($user->two_factor_secret) || 
               !empty($user->webauthn_keys) ||
               !empty($user->two_factor_confirmed_at);
    }

    /**
     * Check if user's role requires 2FA
     */
    protected function roleRequires2FA($user): bool
    {
        $requiredRoles = config('security.two_factor.enforce_for_roles', []);
        $userRole = $user->role ?? $user->currentTeam?->user_role ?? null;

        if (!$userRole) {
            return false;
        }

        return in_array($userRole, $requiredRoles, true);
    }

    /**
     * Check if action requires 2FA
     */
    protected function actionRequires2FA(string $action): bool
    {
        $enforcedActions = config('security.two_factor.enforce_for_actions', $this->sensitiveActions);
        return in_array($action, $enforcedActions, true);
    }

    /**
     * Check if action requires recent 2FA verification
     */
    protected function actionRequiresRecent2FA(string $action): bool
    {
        $recentRequiredActions = [
            'team.delete',
            'user.suspend',
            'user.delete',
            'data.delete',
        ];

        return in_array($action, $recentRequiredActions, true);
    }

    /**
     * Check if current route requires 2FA
     */
    protected function routeRequires2FA(Request $request): bool
    {
        $protectedRoutes = [
            'admin/*',
            'settings/security/*',
            'team/*/delete',
            'evidence/*/download',
        ];

        foreach ($protectedRoutes as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has verified 2FA this session
     */
    protected function hasVerified2FA(Request $request): bool
    {
        return (bool)$request->session()->get('two_factor_verified', false);
    }

    /**
     * Return response requiring 2FA setup
     */
    protected function setup2FAResponse(Request $request): Response
    {
        LogSecurityEvent::log('auth.two_factor.required_setup', [
            'user_id' => Auth::id(),
        ], 'info', 'authentication');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => '2FA Setup Required',
                'message' => 'Your account requires two-factor authentication to be enabled.',
                'setup_url' => route('two-factor.setup'),
            ], 403);
        }

        return response()->view('auth.two-factor.required-setup', [], 403);
    }

    /**
     * Return response requiring 2FA verification
     */
    protected function require2FAResponse(Request $request, string $action): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => '2FA Required',
                'message' => 'This action requires two-factor authentication.',
                'action' => $action,
            ], 403);
        }

        return redirect()->route('two-factor.challenge')
            ->with('action', $action)
            ->with('intended', $request->fullUrl());
    }

    /**
     * Return 2FA challenge response
     */
    protected function challengeResponse(Request $request, ?string $action): Response
    {
        LogSecurityEvent::log('auth.two_factor.challenge', [
            'user_id' => Auth::id(),
            'action' => $action,
        ], 'info', 'authentication');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => '2FA Verification Required',
                'message' => 'Please verify your two-factor authentication.',
                'challenge_url' => route('two-factor.challenge'),
            ], 403);
        }

        return redirect()->route('two-factor.challenge')
            ->with('action', $action)
            ->with('intended', $request->fullUrl());
    }

    /**
     * Mark 2FA as verified for this session
     */
    public static function markVerified(Request $request, bool $rememberDevice = false): void
    {
        $request->session()->put('two_factor_verified', true);
        $request->session()->put('two_factor_verified_at', time());

        if ($rememberDevice) {
            $rememberDays = config('security.two_factor.remember_device_days', 30);
            $request->session()->put('two_factor_remember_until', time() + ($rememberDays * 86400));
        }
    }

    /**
     * Clear 2FA verification for this session
     */
    public static function clearVerification(Request $request): void
    {
        $request->session()->forget([
            'two_factor_verified',
            'two_factor_verified_at',
            'two_factor_remember_until',
        ]);
    }

    /**
     * Check if device is remembered for 2FA
     */
    public static function isDeviceRemembered(Request $request): bool
    {
        $rememberUntil = $request->session()->get('two_factor_remember_until', 0);
        return time() < $rememberUntil;
    }
}