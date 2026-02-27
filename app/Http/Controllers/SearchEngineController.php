<?php

namespace App\Http\Controllers;

use App\Models\Leak;
use App\Models\SearchLog;
use Illuminate\Http\Request;

class SearchEngineController extends Controller
{
    /**
     * Show the search home page.
     */
    public function index()
    {
        return view('search.index');
    }

    /**
     * Execute a search and show results.
     */
    public function results(Request $request)
    {
        $query = $request->query('q');
        if (!$query)
            return redirect()->route('search.index');

        $leaks = Leak::search($query)
            ->when($request->boolean('has_credentials'), fn($q) => $q->where('has_credentials', true))
            ->when($request->boolean('has_sourcecode'), fn($q) => $q->where('has_source_code', true))
            ->when($request->integer('min_risk'), fn($q, $val) => $q->where('risk_score', '>=', $val))
            ->orderByDesc('discovered_at')
            ->paginate(20)
            ->withQueryString();

        // Log search activity
        SearchLog::create([
            'query' => $query,
            'results_count' => $leaks->total(),
            'source' => 'web_search',
        ]);

        return view('search.results', [
            'leaks' => $leaks,
            'query' => $query
        ]);
    }
}
