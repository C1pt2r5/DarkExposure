<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check Suspended Account Middleware
 * 
 * Blocks access for suspended/banned accounts
 * Provides audit logging for suspension enforcement
 */
class CheckSuspendedAccount
{
    /**
     * Routes exempt from suspension check
     */
    protected array $except = [
        'logout',
        'api/user',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        // Check if user is suspended
        if ($user->is_suspended ?? false) {
            return $this->suspendedResponse($request, $user);
        }

        // Check if user's team is suspended
        $team = $user->currentTeam;
        if ($team && ($team->is_suspended ?? false)) {
            return $this->teamSuspendedResponse($request, $user, $team);
        }

        // Check if user is pending deletion
        if ($user->deleted_at !== null) {
            return $this->deletedResponse($request);
        }

        // Check if user needs to verify email (for new accounts)
        if ($this->requiresEmailVerification($user) && !$user->hasVerifiedEmail()) {
            return $this->unverifiedResponse($request);
        }

        return $next($request);
    }

    /**
     * Check if route is exempt from suspension check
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
     * Check if user requires email verification
     */
    protected function requiresEmailVerification($user): bool
    {
        return config('security.require_email_verification', true);
    }

    /**
     * Return suspended response
     */
    protected function suspendedResponse(Request $request, $user): Response
    {
        // Log the suspension enforcement
        LogSecurityEvent::log('auth.suspension.enforced', [
            'user_id' => $user->id,
            'reason' => $user->suspension_reason ?? 'Not specified',
        ], 'warning', 'authentication');

        // Logout the user
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Your account has been suspended.';
        
        if ($user->suspension_reason) {
            $message .= ' Reason: ' . $user->suspension_reason;
        }

        if ($user->suspension_ends_at) {
            $message .= ' Your suspension will end on ' . $user->suspension_ends_at->format('Y-m-d H:i:s') . ' UTC.';
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Account Suspended',
                'message' => $message,
                'contact' => config('security.compliance.gdpr.data_controller_contact'),
            ], 403);
        }

        return response()->view('auth.suspended', [
            'message' => $message,
            'reason' => $user->suspension_reason,
            'ends_at' => $user->suspension_ends_at,
        ], 403);
    }

    /**
     * Return team suspended response
     */
    protected function teamSuspendedResponse(Request $request, $user, $team): Response
    {
        LogSecurityEvent::log('auth.suspension.team_enforced', [
            'user_id' => $user->id,
            'team_id' => $team->id,
            'reason' => $team->suspension_reason ?? 'Not specified',
        ], 'warning', 'authentication');

        $message = 'Your team account has been suspended.';

        if ($team->suspension_reason) {
            $message .= ' Reason: ' . $team->suspension_reason;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Team Suspended',
                'message' => $message,
            ], 403);
        }

        return response()->view('auth.team-suspended', [
            'message' => $message,
            'team' => $team,
        ], 403);
    }

    /**
     * Return deleted response
     */
    protected function deletedResponse(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Account Deleted',
                'message' => 'This account has been deleted.',
            ], 403);
        }

        return response()->view('auth.deleted', [], 403);
    }

    /**
     * Return unverified response
     */
    protected function unverifiedResponse(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Email Verification Required',
                'message' => 'Please verify your email address to continue.',
            ], 403);
        }

        return response()->view('auth.verify-email', [], 403);
    }
}