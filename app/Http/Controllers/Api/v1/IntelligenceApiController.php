<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Leak;
use App\Models\SearchLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IntelligenceApiController extends Controller
{
    /**
     * Search across indexed leaks.
     */
    public function search(Request $request)
    {
        $query = $request->query('q');
        $riskThreshold = $request->query('risk', 0);
        $team = $request->get('team');

        if (!$query) {
            return response()->json(['error' => 'Query parameter "q" required.'], 400);
        }

        $results = Leak::search($query)
            ->where('risk_score', '>=', $riskThreshold)
            ->with(['snapshots', 'team'])
            ->paginate(50);

        // Log the search
        SearchLog::create([
            'team_id' => $team?->id,
            'query' => $query,
            'filters' => ['risk' => $riskThreshold],
            'results_count' => $results->total(),
            'source' => 'api',
        ]);

        return response()->json([
            'status' => 'success',
            'query' => $query,
            'total' => $results->total(),
            'data' => $results->map(fn($leak) => [
                'id' => $leak->id,
                'title' => $leak->title,
                'source' => $leak->source_forum,
                'discovered_at' => $leak->discovered_at,
                'risk_score' => $leak->risk_score,
                'severity' => $leak->severity,
                'has_credentials' => $leak->has_credentials,
                'evidence_zip' => $leak->risk_score >= 70 ? $this->getEvidenceUrl($leak) : null,
            ]),
        ]);
    }

    /**
     * Check if a domain has been breached.
     */
    public function checkDomain(Request $request)
    {
        $domain = $request->query('domain');
        if (!$domain)
            return response()->json(['error' => 'Domain required.'], 400);

        $leaks = Leak::where('source_url', 'LIKE', "%{$domain}%")
            ->orWhere('content', 'LIKE', "%{$domain}%")
            ->orderByDesc('discovered_at')
            ->limit(10)
            ->get();

        return response()->json([
            'domain' => $domain,
            'breach_count' => $leaks->count(),
            'high_risk' => $leaks->where('risk_score', '>', 80)->count() > 0,
            'recent_leaks' => $leaks->map(fn($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'date' => $l->discovered_at
            ]),
        ]);
    }

    private function getEvidenceUrl(Leak $leak): ?string
    {
        // Check if package already exists, else return instructions to generate
        $path = "evidence/{$leak->team_id}/Leak_Evidence_{$leak->id}.zip";
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }
        return null;
    }
}
