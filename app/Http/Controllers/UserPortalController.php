<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Team;
use App\Models\Leak;
use App\Models\Target;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserPortalController extends Controller
{
    /**
     * Show user dashboard
     */
    public function dashboard(): View
    {
        $user = Auth::user();
        $team = $user->team;

        return view('portal.dashboard', [
            'user' => $user,
            'team' => $team,
            'leaksCount' => $team->leaks()->count(),
            'targetsCount' => $team->targets()->count(),
            'recentLeaks' => $team->leaks()->latest()->take(5)->get(),
        ]);
    }

    /**
     * Show user profile page
     */
    public function profile(): View
    {
        return view('portal.profile', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'phone' => 'nullable|string|max:20',
        ]);

        Auth::user()->update($validated);

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Show leaks list with advanced search/filter
     */
    public function leaks(Request $request): View
    {
        $query = Auth::user()->team->leaks();

        // Advanced filters
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $leaks = $query->paginate(20);

        return view('portal.leaks', [
            'leaks' => $leaks,
            'severities' => Leak::SEVERITIES ?? ['critical', 'high', 'medium', 'low'],
            'statuses' => Leak::STATUSES ?? ['open', 'in_progress', 'resolved'],
        ]);
    }

    /**
     * Show leak details
     */
    public function leakDetail(Leak $leak): View
    {
        if ($leak->team_id !== Auth::user()->team_id) {
            abort(403);
        }

        return view('portal.leak-detail', [
            'leak' => $leak->load('snapshots', 'attachments', 'team'),
        ]);
    }

    /**
     * Export leaks as CSV
     */
    public function exportLeaks(Request $request)
    {
        $team = Auth::user()->team;
        $query = $team->leaks();

        // Apply same filters as leaks view
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $leaks = $query->get();

        $filename = 'leaks_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
        ];

        $callback = function () use ($leaks) {
            $file = fopen('php://output', 'w');
            // Header row
            fputcsv($file, ['ID', 'Title', 'Severity', 'Status', 'Detected At', 'Description']);
            // Data rows
            foreach ($leaks as $leak) {
                fputcsv($file, [
                    $leak->id,
                    $leak->title,
                    $leak->severity,
                    $leak->status,
                    $leak->created_at->format('Y-m-d H:i:s'),
                    substr($leak->description, 0, 100),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show targets list
     */
    public function targets(Request $request): View
    {
        $query = Auth::user()->team->targets();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $targets = $query->paginate(20);

        return view('portal.targets', [
            'targets' => $targets,
        ]);
    }
}
