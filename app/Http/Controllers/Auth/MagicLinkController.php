<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MagicLinkController extends Controller
{
    /**
     * Handle the magic login link callback.
     */
    public function login(Request $request)
    {
        $token = $request->query('token');

        if (!$token) {
            return redirect('/login')->with('error', 'Token is missing.');
        }

        $team = Team::where('magic_link_token', $token)
            ->where('token_expires_at', '>', now())
            ->first();

        if (!$team) {
            return redirect('/login')->with('error', 'Invalid or expired magic link.');
        }

        // Find the primary admin/account owner for this team
        $user = $team->users()->where('role', 'admin')->first();

        if (!$user) {
            // Create a temporary user or handle error
            return redirect('/login')->with('error', 'No user found for this team.');
        }

        // Clear the token
        $team->update([
            'magic_link_token' => null,
            'token_expires_at' => null,
        ]);

        Auth::login($user);

        return redirect('/dashboard');
    }

    /**
     * Show the login form (request magic link).
     */
    public function show()
    {
        return view('auth.login');
    }

    /**
     * Request a new magic link.
     */
    public function request(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $link = $user->team->generateMagicLink();

            // In production, send via Email/Telegram
            // Mail::to($user->email)->send(new \App\Mail\MagicLinkMail($link));

            return back()->with('status', 'If your account exists, a magic link has been sent to your email.');
        }

        return back()->with('status', 'Link sent.');
    }
}
