<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Leak;
use App\Models\Search;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * LeakController - API controller for leak management
 */
class LeakController extends Controller
{
    /**
     * Get paginated list of leaks for the current team.
     */
    public function index(Request $request): JsonResponse
    {
        $team = Auth::user()->currentTeam;
        
        $query = Leak::where('team_id', $team->id)
            ->with(['target', 'snapshots']);

        // Apply filters
        if ($request->has('risk_min')) {
            $query->where('risk_score', '>=', $request->input('risk_min'));
        }

        if ($request->has('risk_max')) {
            $query->where('risk_score', '<=', $request->input('risk_max'));
        }

        if ($request->has('source')) {
            $query->where('source_forum', $request->input('source'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('from_date')) {
            $query->where('discovered_at', '>=', $request->input('from_date'));
        }

        if ($request->has('to_date')) {
            $query->where('discovered_at', '<=', $request->input('to_date'));
        }

        if ($request->boolean('has_credentials')) {
            $query->hasCredentials();
        }

        if ($request->boolean('has_database')) {
            $query->hasDatabase();
        }

        $leaks = $query->orderBy('discovered_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'data' => $leaks->items(),
            'meta' => [
                'current_page' => $leaks->currentPage(),
                'last_page' => $leaks->lastPage(),
                'total' => $leaks->total(),
                'per_page' => $leaks->perPage(),
            ],
        ]);
    }

    /**
     * Get a single leak with details.
     */
    public function show(string $id): JsonResponse
    {
        $team = Auth::user()->currentTeam;
        
        $leak = Leak::where('team_id', $team->id)
            ->with(['target', 'snapshots', 'attachments'])
            ->findOrFail($id);

        $leak->incrementViewCount();

        return response()->json([
            'data' => $leak,
        ]);
    }

    /**
     * Full-text search via Scout.
     */
    public function search(Request $request): JsonResponse
    {
        $team = Auth::user()->currentTeam;
        
        // Check daily search limit
        if ($team->hasReachedDailySearchLimit()) {
            return response()->json([
                'error' => 'Daily search limit reached',
                'limit' => $team->getDailySearchLimit(),
                'retry_after' => now()->endOfDay()->diffInSeconds(now()),
            ], 429);
        }

        // Validate search query
        $request->validate([
            'q' => 'required|string|min:3|max:500',
        ]);

        $query = $request->input('q');

        // Log the search
        Search::create([
            'team_id' => $team->id,
            'query' => $query,
            'results_count' => 0,
        ]);

        // Perform search
        $leaks = Leak::where('team_id', $team->id)
            ->search($query)
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'data' => $leaks->items(),
            'meta' => [
                'current_page' => $leaks->currentPage(),
                'last_page' => $leaks->lastPage(),
                'total' => $leaks->total(),
            ],
        ]);
    }

    /**
     * Update leak status.
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $team = Auth::user()->currentTeam;
        
        $leak = Leak::where('team_id', $team->id)->findOrFail($id);

        $request->validate([
            'status' => 'required|in:new,reviewing,confirmed,false_positive,remediated',
        ]);

        $status = $request->input('status');

        match ($status) {
            'confirmed' => $leak->markAsConfirmed(),
            'false_positive' => $leak->markAsFalsePositive(),
            'remediated' => $leak->markAsRemediated(),
            default => $leak->markAsReviewed(),
        };

        return response()->json([
            'data' => $leak,
            'message' => 'Leak status updated',
        ]);
    }

    /**
     * Check if email has been found in any leaks.
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');

        $leaks = Leak::where('content', 'LIKE', "%{$email}%")
            ->orderBy('discovered_at', 'desc')
            ->limit(10)
            ->get();

        $breachCount = $leaks->count();
        $riskScore = $leaks->max('risk_score') ?? 0;

        return response()->json([
            'data' => [
                'email' => $email,
                'breach_count' => $breachCount,
                'risk_score' => $riskScore,
                'breaches' => $leaks->map(fn($l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'source' => $l->source_forum,
                    'risk' => $l->risk_score,
                    'date' => $l->discovered_at,
                ]),
            ],
        ]);
    }

    /**
     * Check if domain has been found in any leaks.
     */
    public function checkDomain(Request $request): JsonResponse
    {
        $request->validate([
            'domain' => 'required|string',
        ]);

        $domain = $request->input('domain');

        $leaks = Leak::where('content', 'LIKE', "%{$domain}%")
            ->orderBy('discovered_at', 'desc')
            ->limit(10)
            ->get();

        $breachCount = $leaks->count();
        $riskScore = $leaks->max('risk_score') ?? 0;

        return response()->json([
            'data' => [
                'domain' => $domain,
                'breach_count' => $breachCount,
                'risk_score' => $riskScore,
                'breaches' => $leaks->map(fn($l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'source' => $l->source_forum,
                    'risk' => $l->risk_score,
                    'date' => $l->discovered_at,
                ]),
            ],
        ]);
    }

    /**
     * Get team statistics.
     */
    public function stats(): JsonResponse
    {
        $team = Auth::user()->currentTeam;

        $totalLeaks = Leak::where('team_id', $team->id)->count();
        $criticalCount = Leak::where('team_id', $team->id)->critical()->count();
        
        $sourcesBreakdown = Leak::where('team_id', $team->id)
            ->selectRaw('source_forum, COUNT(*) as count')
            ->groupBy('source_forum')
            ->pluck('count', 'source_forum')
            ->toArray();

        $riskDistribution = [
            'critical' => Leak::where('team_id', $team->id)->where('risk_score', '>=', 80)->count(),
            'high' => Leak::where('team_id', $team->id)->whereBetween('risk_score', [60, 79])->count(),
            'medium' => Leak::where('team_id', $team->id)->whereBetween('risk_score', [40, 59])->count(),
            'low' => Leak::where('team_id', $team->id)->where('risk_score', '<', 40)->count(),
        ];

        $recent24h = Leak::where('team_id', $team->id)
            ->where('discovered_at', '>=', now()->subHours(24))
            ->count();

        return response()->json([
            'data' => [
                'total_leaks' => $totalLeaks,
                'critical_count' => $criticalCount,
                'sources_breakdown' => $sourcesBreakdown,
                'risk_distribution' => $riskDistribution,
                'recent_24h_count' => $recent24h,
            ],
        ]);
    }
}
