<?php

namespace App\Jobs;

use App\Models\Target;
use App\Models\Leak;
use App\Models\LeakSnapshot;
use App\Models\Keyword;
use App\Services\ThreatIntelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ScrapeTargetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;
    public $backoff = [60, 300, 900];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Target $target
    ) {
        $this->onQueue('scraping');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Starting scrape for target: {$this->target->id} ({$this->target->value})");

        try {
            if (!config('darkweb.scrapers.enabled', true)) {
                Log::info('Darkweb scrapers disabled by config; aborting target scrape.');
                return;
            }

            // Update last checked timestamp
            $this->target->update(['last_checked_at' => now()]);

            // Get target keywords
            $keywords = $this->target->keywords()->get();

            // Example: Search logic
            // In a real scenario, this would iterate through multiple dorks or sources
            // For now, we simulate a response
            $query = $this->target->value;
            if ($keywords->isNotEmpty()) {
                $query .= ' ' . $keywords->pluck('keyword')->implode(' OR ');
            }

            // Using the new DarkWebScraperService for multi-engine search
            $scraper = new \App\Services\DarkWebScraperService();
            $results = $scraper->search($query, [
                'limit' => 20,
            ]);

            // If we got no real results and we're in a demo/local environment, 
            // we can fallback to simulation to show how it looks
            if (empty($results) && app()->environment('local')) {
                $results = [
                    [
                        'url' => 'http://pastebin-clone.onion/raw/xyz123',
                        'title' => 'Database Dump - ' . $this->target->value,
                        'content' => "User data including emails and passwords for {$this->target->value}...\nadmin:password123",
                        'type' => 'pastebin',
                    ]
                ];
            }

            if (!empty($results)) {
                $this->processResults(['items' => $results]);
            }

        } catch (\Exception $e) {
            Log::error("Error scraping target {$this->target->id}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Process scraping results and create leak records.
     */
    protected function processResults(array $results): void
    {
        foreach ($results['items'] ?? [] as $item) {
            $hash = hash('sha256', ($item['url'] ?? '') . ($item['title'] ?? ''));

            if (Leak::where('hash', $hash)->exists()) {
                continue;
            }

            // Calculate Severity & Flags based on Content
            $analysis = $this->analyzeContent($item['content'] ?? '', $item['title'] ?? '');

            $leak = Leak::create([
                'team_id' => $this->target->team_id,
                'target_id' => $this->target->id,
                'source_url' => $item['url'] ?? 'unknown',
                'source_type' => $item['type'] ?? 'unknown',
                'title' => $item['title'] ?? 'Unknown Leak',
                'description' => $item['description'] ?? null,
                'content' => $item['content'] ?? null,
                'ocr_text' => null, // Would come from image processing service
                'discovered_at' => now(),
                'severity' => $analysis['severity'],
                'status' => 'new',
                'hash' => $hash,
                'has_credentials' => $analysis['has_credentials'],
                'has_source_code' => $analysis['has_source_code'],
                'has_pii' => $analysis['has_pii'],
                'metadata' => $item['metadata'] ?? [],
            ]);

            // Threat intel analysis
            try {
                $intel = new ThreatIntelService();
                $tags = $intel->analyze($leak);
                $meta = $leak->metadata ?? [];
                $meta['intel_tags'] = $tags;
                $leak->metadata = $meta;
                $leak->saveQuietly();
            } catch (\Throwable $e) {
                Log::warning('ThreatIntelService analysis failed: ' . $e->getMessage());
            }

            // Capture snapshot
            if (isset($item['url'])) {
                $this->captureSnapshot($leak, $item['url']);
            }

            // Dispatch alert notification
            if ($leak->severity === 'critical' || $leak->severity === 'high') {
                dispatch(new SendLeakAlertJob($leak));
            }

            Log::info("Created new leak: {$leak->id} for target: {$this->target->id}");
        }
    }

    /**
     * Analyze content for keywords, patterns, and severity.
     */
    protected function analyzeContent(string $content, string $title): array
    {
        $text = Str::lower($content . ' ' . $title);
        $keywords = $this->target->keywords; // Collection

        $hasCredentials = false;
        $hasPii = false;
        $hasSourceCode = false;

        $severity = 'low';
        $score = 0;

        // check standard patterns
        if (Str::contains($text, ['password', 'passwd', 'credential', 'login', 'db_dump'])) {
            $hasCredentials = true;
            $score += 3;
        }

        if (Str::contains($text, ['ssn', 'social security', 'credit card', 'cvv', 'passport'])) {
            $hasPii = true;
            $score += 4;
        }

        if (Str::contains($text, ['function', 'class', 'public void', '<?php', 'import ', 'var '])) {
            $hasSourceCode = true;
            $score += 1; // source code might not always be critical
        }

        // Check custom keywords from Target
        foreach ($keywords as $k) {
            $match = false;

            if ($k->exact_match) {
                // simple check (in production use regex for word boundaries)
                if (Str::contains($text, Str::lower($k->keyword))) {
                    $match = true;
                }
            } else {
                if (Str::contains($text, Str::lower($k->keyword))) {
                    $match = true;
                }
            }

            if ($match) {
                // Add priority (1-5) to score
                $score += $k->priority;
            }
        }

        // Determine severity
        if ($score >= 5)
            $severity = 'critical';
        elseif ($score >= 3)
            $severity = 'high';
        elseif ($score >= 1)
            $severity = 'medium';

        return [
            'severity' => $severity,
            'has_credentials' => $hasCredentials,
            'has_pii' => $hasPii,
            'has_source_code' => $hasSourceCode,
        ];
    }

    /**
     * Capture screenshot and HTML snapshot.
     */
    protected function captureSnapshot(Leak $leak, string $url): void
    {
        try {
            // Initiate the capture via Python Service
            $service = new \App\Services\ScreenshotService();
            $result = $service->capture($url);

            if ($result && $result['status'] === 'success') {
                $leak->snapshots()->create([
                    'path' => $result['image_path'],
                    'url' => $url,
                    'html_content' => null, // OCR text is available, HTML skip for now
                    'file_size' => 0, // In production, check disk size
                ]);

                // Update leak with OCR text if found
                if (!empty($result['ocr_text'])) {
                    $leak->update(['ocr_text' => $result['ocr_text']]);
                }
            } else {
                // If it fails, we still create a placeholder record
                $leak->snapshots()->create([
                    'path' => 'failed_to_capture',
                    'url' => $url,
                    'html_content' => null,
                    'file_size' => 0,
                ]);
            }

        } catch (\Exception $e) {
            Log::warning("Failed to capture snapshot for leak {$leak->id}: {$e->getMessage()}");
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed for target {$this->target->id}: {$exception->getMessage()}");
    }
}
