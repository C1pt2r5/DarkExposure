<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Leak;
use App\Models\Target;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FreeTierController extends Controller
{
    /**
     * Check if email/username has been breached
     * Free tier: 3 searches per day
     */
    public function checkBreach(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');
        $ip = $request->ip();
        
        // Rate limiting by IP for free tier
        $cacheKey = "free_search:{$ip}:" . date('Y-m-d');
        $searchCount = Cache::get($cacheKey, 0);
        
        if ($searchCount >= 3) {
            return response()->json([
                'success' => false,
                'error' => 'Daily limit reached',
                'limit' => 3,
                'upgrade_url' => '/pricing'
            ], 429);
        }
        
        // Increment search count
        Cache::put($cacheKey, $searchCount + 1, now()->endOfDay());
        
        // Search for breaches (mock data for demo)
        $breaches = $this->searchBreaches($email);
        
        return response()->json([
            'success' => true,
            'email' => $email,
            'breached' => count($breaches) > 0,
            'breach_count' => count($breaches),
            'breaches' => $breaches,
            'searches_remaining' => 3 - ($searchCount + 1),
            'risk_score' => $this->calculateRiskScore($breaches)
        ]);
    }
    
    /**
     * Calculate exposure risk score
     * Free tier: Unlimited (data enrichment)
     */
    public function riskScore(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);
        
        $email = $request->input('email');
        
        // Calculate risk based on breaches found
        $breaches = $this->searchBreaches($email);
        $score = $this->calculateRiskScore($breaches);
        
        // Mock exposure data
        $exposure = [
            'social_media' => [
                ['platform' => 'LinkedIn', 'found' => true, 'data' => 'Profile, employment history'],
                ['platform' => 'Twitter', 'found' => true, 'data' => 'Username, bio'],
                ['platform' => 'GitHub', 'found' => rand(0, 1) === 1, 'data' => 'Email, repositories'],
            ],
            'data_brokers' => [
                ['name' => 'PeopleFinder', 'found' => true, 'data' => 'Address, phone'],
                ['name' => 'Spokeo', 'found' => rand(0, 1) === 1, 'data' => 'Demographics'],
            ]
        ];
        
        return response()->json([
            'success' => true,
            'email' => $email,
            'risk_score' => $score,
            'risk_level' => $this->getRiskLevel($score),
            'exposure' => $exposure,
            'breach_count' => count($breaches)
        ]);
    }
    
    /**
     * Dark web search - Free tier: 5 results, 5 searches per day
     */
    public function darkWebSearch(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2',
        ]);
        
        $query = $request->input('query');
        $ip = $request->ip();
        
        // Rate limiting
        $cacheKey = "free_darkweb:{$ip}:" . date('Y-m-d');
        $searchCount = Cache::get($cacheKey, 0);
        
        if ($searchCount >= 5) {
            return response()->json([
                'success' => false,
                'error' => 'Daily limit reached',
                'limit' => 5,
                'upgrade_url' => '/pricing'
            ], 429);
        }
        
        Cache::put($cacheKey, $searchCount + 1, now()->endOfDay());
        
        // Mock search results
        $results = $this->performDarkWebSearch($query);
        
        return response()->json([
            'success' => true,
            'query' => $query,
            'results' => array_slice($results, 0, 5), // Free tier: 5 results
            'total_found' => count($results),
            'showing' => min(5, count($results)),
            'searches_remaining' => 5 - ($searchCount + 1),
            'upgrade_notice' => count($results) > 5 ? 'Upgrade to Pro for unlimited results' : null
        ]);
    }
    
    /**
     * Add domain to monitoring - Free tier: 1 domain
     */
    public function addDomainMonitor(Request $request)
    {
        $request->validate([
            'domain' => 'required|domain',
        ]);
        
        $domain = $request->input('domain');
        
        // In real implementation, create target and start monitoring
        // For free tier, only 1 domain allowed
        
        return response()->json([
            'success' => true,
            'domain' => $domain,
            'monitoring' => true,
            'alert_frequency' => 'weekly',
            'upgrade_url' => '/pricing',
            'message' => 'Domain added to weekly monitoring digest'
        ]);
    }
    
    /**
     * Get public breach database
     */
    public function getBreaches(Request $request)
    {
        $year = $request->input('year');
        $dataType = $request->input('data_type');
        
        $query = Leak::query();
        
        if ($year) {
            $query->where('discovered_at', 'like', $year . '%');
        }
        
        if ($dataType) {
            $query->where('data_types', 'like', '%' . $dataType . '%');
        }
        
        $breaches = $query->orderBy('discovered_at', 'desc')
            ->limit(20)
            ->get();
        
        return response()->json([
            'success' => true,
            'breaches' => $breaches,
            'total' => $breaches->count()
        ]);
    }
    
    // Helper methods
    
    private function searchBreaches($email)
    {
        // Mock breach data - in production, search database
        $mockBreaches = [
            [
                'name' => 'LinkedIn',
                'year' => 2021,
                'data_types' => ['Email', 'Name', 'Job Title'],
                'severity' => 'high'
            ],
            [
                'name' => 'COMB',
                'year' => 2024,
                'data_types' => ['Email', 'Password'],
                'severity' => 'critical'
            ],
            [
                'name' => 'Adobe',
                'year' => 2013,
                'data_types' => ['Email', 'Encrypted Password'],
                'severity' => 'medium'
            ]
        ];
        
        // Randomly return breaches for demo
        if (rand(1, 10) > 3) {
            return array_slice($mockBreaches, 0, rand(1, 3));
        }
        
        return [];
    }
    
    private function calculateRiskScore($breaches)
    {
        $baseScore = 30;
        
        foreach ($breaches as $breach) {
            switch ($breach['severity']) {
                case 'critical':
                    $baseScore += 25;
                    break;
                case 'high':
                    $baseScore += 20;
                    break;
                case 'medium':
                    $baseScore += 15;
                    break;
                default:
                    $baseScore += 10;
            }
        }
        
        return min(100, $baseScore);
    }
    
    private function getRiskLevel($score)
    {
        if ($score >= 80) return 'CRITICAL';
        if ($score >= 60) return 'HIGH';
        if ($score >= 40) return 'MEDIUM';
        return 'LOW';
    }
    
    private function performDarkWebSearch($query)
    {
        // Mock dark web search results
        return [
            [
                'id' => 1,
                'title' => 'Database dump - ' . $query,
                'source' => 'BreachForums',
                'date' => '2026-02-15',
                'severity' => 'critical',
                'price' => rand(10, 100)
            ],
            [
                'id' => 2,
                'title' => 'Credentials collection - ' . $query,
                'source' => 'XSS.is',
                'date' => '2026-02-10',
                'severity' => 'high',
                'price' => rand(5, 50)
            ],
            [
                'id' => 3,
                'title' => 'Email list - ' . $query,
                'source' => 'Dread',
                'date' => '2026-02-08',
                'severity' => 'medium',
                'price' => rand(1, 20)
            ],
            [
                'id' => 4,
                'title' => 'Corporate documents - ' . $query,
                'source' => 'Telegram',
                'date' => '2026-02-05',
                'severity' => 'high',
                'price' => rand(20, 200)
            ],
            [
                'id' => 5,
                'title' => 'API keys leak - ' . $query,
                'source' => 'BreachForums',
                'date' => '2026-02-01',
                'severity' => 'critical',
                'price' => rand(50, 500)
            ],
            [
                'id' => 6,
                'title' => 'User database - ' . $query,
                'source' => 'XSS.is',
                'date' => '2026-01-28',
                'severity' => 'high',
                'price' => rand(15, 150)
            ]
        ];
    }
}
