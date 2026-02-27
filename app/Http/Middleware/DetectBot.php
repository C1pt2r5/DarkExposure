<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detect Bot Middleware
 * 
 * Detects and blocks malicious bots using multiple techniques:
 * - User-Agent analysis
 * - Behavioral analysis
 * - Honeypot fields
 * - Timing analysis
 * - Known bad bot signatures
 */
class DetectBot
{
    /**
     * Known bad bot user agents
     */
    protected array $badBots = [
        // Scraping tools
        'scrape', 'scraper', 'harvest', 'extractor', 'grabber',
        // Automated tools
        'nikto', 'nmap', 'sqlmap', 'masscan', 'zap', 'burp',
        // Spam bots
        'spam', 'email', 'collector', 'crawler4j',
        // Malicious scanners
        'crowsnest', 'zgrab', 'gobuster', 'dirbuster', 'wfuzz',
        // Generic bots (require more analysis)
        'bot', 'spider', 'crawler',
    ];

    /**
     * Legitimate bots that should be allowed
     */
    protected array $allowedBots = [
        'googlebot', 'bingbot', 'slurp', 'duckduckbot', 'baiduspider',
        'yandexbot', 'facebookexternalhit', 'twitterbot', 'linkedinbot',
        'applebot', 'embedly', 'pinterest', 'discordbot', 'telegrambot',
    ];

    /**
     * Headless browser indicators
     */
    protected array $headlessIndicators = [
        'headless', 'phantomjs', 'selenium', 'webdriver', 'puppeteer',
        'playwright', 'chrome-lighthouse', 'chrome/headless',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check honeypot field
        if ($this->checkHoneypot($request)) {
            return $this->blockBot($request, 'honeypot_triggered');
        }

        // Check timing (form submitted too quickly)
        if ($this->checkTiming($request)) {
            return $this->blockBot($request, 'timing_anomaly');
        }

        // Check user agent
        $userAgent = $request->userAgent();
        
        if ($this->isBadBot($userAgent)) {
            return $this->blockBot($request, 'bad_user_agent');
        }

        // Check for headless browser
        if ($this->isHeadlessBrowser($userAgent)) {
            // Log but don't block (legitimate testing tools might use headless)
            $this->logHeadlessAccess($request);
        }

        // Behavioral analysis
        if ($this->detectBehavioralAnomaly($request)) {
            return $this->blockBot($request, 'behavioral_anomaly');
        }

        return $next($request);
    }

    /**
     * Check honeypot field for bot submissions
     */
    protected function checkHoneypot(Request $request): bool
    {
        if (!config('security.honeypot.enabled', true)) {
            return false;
        }

        $fieldName = config('security.honeypot.field_name', 'website');
        
        // Check if honeypot field is filled (bots often fill all fields)
        if ($request->has($fieldName) && !empty($request->input($fieldName))) {
            return true;
        }

        return false;
    }

    /**
     * Check timing for automated submissions
     */
    protected function checkTiming(Request $request): bool
    {
        if (!$request->isMethod('post')) {
            return false;
        }

        $threshold = config('security.honeypot.time_threshold_seconds', 2);
        $formTime = $request->header('X-Form-Time') ?? $request->input('_form_time');

        if ($formTime) {
            $elapsed = time() - (int)$formTime;
            
            // Form submitted faster than threshold (likely automated)
            if ($elapsed < $threshold) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user agent matches bad bot patterns
     */
    protected function isBadBot(?string $userAgent): bool
    {
        if (empty($userAgent)) {
            // Empty user agent is suspicious
            return true;
        }

        $userAgentLower = strtolower($userAgent);

        // Check if it's an allowed bot
        foreach ($this->allowedBots as $allowedBot) {
            if (str_contains($userAgentLower, $allowedBot)) {
                // Verify legitimate bots via reverse DNS (optional)
                return false;
            }
        }

        // Check against bad bot patterns
        foreach ($this->badBots as $badBot) {
            if (str_contains($userAgentLower, $badBot)) {
                return true;
            }
        }

        // Check for suspicious patterns
        if ($this->hasSuspiciousPatterns($userAgent)) {
            return true;
        }

        return false;
    }

    /**
     * Check for suspicious patterns in user agent
     */
    protected function hasSuspiciousPatterns(string $userAgent): bool
    {
        $suspiciousPatterns = [
            // Generic patterns
            '/^$/i', // Empty
            '/^[-\s]*$/i', // Only dashes/spaces
            '/^mozilla\/[0-9.]+$/i', // Generic Mozilla without details
            '/^\(\)/i', // Empty parentheses
            
            // Script/user patterns
            '/^(python|perl|php|ruby|java|curl|wget|libwww)/i',
            
            // Obviously fake browsers
            '/compatible; msie [0-9.]+; windows/i', // Old IE patterns
            '/mozilla\/[0-9.]+ \(compatible\)$/i',
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if request is from a headless browser
     */
    protected function isHeadlessBrowser(?string $userAgent): bool
    {
        if (empty($userAgent)) {
            return false;
        }

        $userAgentLower = strtolower($userAgent);

        foreach ($this->headlessIndicators as $indicator) {
            if (str_contains($userAgentLower, $indicator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect behavioral anomalies
     */
    protected function detectBehavioralAnomaly(Request $request): bool
    {
        $ip = $request->ip();
        
        if (!$ip) {
            return false;
        }

        $key = "bot_behavior:{$ip}";

        // Get behavior metrics
        $metrics = $this->getBehaviorMetrics($key);

        // Update metrics for this request
        $this->updateBehaviorMetrics($key, $request);

        // Analyze patterns

        // Too many requests in short time
        if ($metrics['request_count'] > 100 && $metrics['time_span'] < 60) {
            return true;
        }

        // High ratio of 404 errors
        if ($metrics['total_requests'] > 10 && $metrics['error_rate'] > 0.8) {
            return true;
        }

        // Accessing sequential URLs (scraping)
        if ($metrics['sequential_patterns'] > 5) {
            return true;
        }

        // No JavaScript interaction on JS-required pages
        if ($metrics['js_requests'] === 0 && $metrics['total_requests'] > 3) {
            // This would require client-side JS to send a signal
            // For now, just log this
        }

        return false;
    }

    /**
     * Get behavior metrics for an IP
     */
    protected function getBehaviorMetrics(string $key): array
    {
        $data = Redis::hgetall($key);

        return [
            'request_count' => (int)($data['request_count'] ?? 0),
            'time_span' => (int)($data['time_span'] ?? 0),
            'total_requests' => (int)($data['total_requests'] ?? 0),
            'error_rate' => (float)($data['error_rate'] ?? 0),
            'sequential_patterns' => (int)($data['sequential_patterns'] ?? 0),
            'js_requests' => (int)($data['js_requests'] ?? 0),
        ];
    }

    /**
     * Update behavior metrics for an IP
     */
    protected function updateBehaviorMetrics(string $key, Request $request): void
    {
        $now = time();
        $ip = $request->ip();

        // Increment request count
        Redis::hincrby($key, 'request_count', 1);
        Redis::hset($key, 'last_request', $now);

        // Track time span
        $firstRequest = Redis::hget($key, 'first_request');
        if (!$firstRequest) {
            Redis::hset($key, 'first_request', $now);
        } else {
            Redis::hset($key, 'time_span', $now - (int)$firstRequest);
        }

        // Track paths for sequential pattern detection
        $pathKey = "{$key}:paths";
        Redis::lpush($pathKey, $request->path());
        Redis::ltrim($pathKey, 0, 99); // Keep last 100 paths
        Redis::expire($pathKey, 3600);

        // Set expiry on main key
        Redis::expire($key, 3600);
    }

    /**
     * Log headless browser access
     */
    protected function logHeadlessAccess(Request $request): void
    {
        \Illuminate\Support\Facades\Log::channel('security')->info('Headless browser access detected', [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'path' => $request->path(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Block the bot and log
     */
    protected function blockBot(Request $request, string $reason): Response
    {
        $ip = $request->ip();

        // Log the bot detection
        \Illuminate\Support\Facades\Log::channel('security')->warning('Bot blocked', [
            'reason' => $reason,
            'ip' => $ip,
            'user_agent' => $request->userAgent(),
            'path' => $request->path(),
            'method' => $request->method(),
            'timestamp' => now()->toIso8601String(),
        ]);

        // Block IP temporarily
        if (config('security.honeypot.block_ip', true)) {
            $blockDuration = config('security.honeypot.block_duration_hours', 24);
            $blockKey = "blocked:bot:{$ip}";
            Cache::put($blockKey, true, now()->addHours($blockDuration));
        }

        // Return a generic error (don't reveal detection method)
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Access Denied',
                'message' => 'Your request has been blocked.',
            ], 403);
        }

        return response()->view('errors.403', [
            'message' => 'Your request has been blocked.',
        ], 403);
    }

    /**
     * Check if an IP is blocked for bot activity
     */
    public static function isBlocked(string $ip): bool
    {
        return Cache::has("blocked:bot:{$ip}");
    }

    /**
     * Unblock an IP
     */
    public static function unblock(string $ip): void
    {
        Cache::forget("blocked:bot:{$ip}");
    }

    /**
     * Record JavaScript interaction (called from client-side)
     */
    public static function recordJsInteraction(Request $request): void
    {
        $ip = $request->ip();
        if (!$ip) {
            return;
        }

        $key = "bot_behavior:{$ip}";
        Redis::hincrby($key, 'js_requests', 1);
    }
}