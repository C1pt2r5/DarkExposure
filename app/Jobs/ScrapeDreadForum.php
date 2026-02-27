<?php

namespace App\Jobs;

use App\Models\Leak;
use App\Models\Target;
use App\Traits\HasTorScraping;
use App\Services\ThreatIntelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ScrapeDreadForum implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HasTorScraping;

    public $timeout = 600; // 10 minutes (Tor is slow)
    public $tries = 3;

    public function __construct(
        public Target $target
    ) {
    }

    public function handle(): void
    {
        Log::info("Starting Dread Forum scrape for target: {$this->target->value}");

        if (!config('darkweb.scrapers.enabled', true)) {
            Log::info('Darkweb scrapers disabled by config; aborting Dread scrape.');
            return;
        }

        // 1. Rotate Identity
        $this->rotateUserAgent();
        if (config('darkweb.tor.rotate_identity', true)) {
            $this->newTorIdentity();
        }

        // 2. Define URL (Dread onion link - changing often, use config or known mirror)
        $baseUrl = config('services.darkweb.dread_url', 'http://dreadytofatroptsdj6io7l3xptbet6onoyno2yv7jicoxknyazubrad.onion');
        $searchUrl = "{$baseUrl}/search/all";

        // 3. Perform Request through Tor
        try {
            // Check for Cloudflare/DDoS-Guard
            $response = Http::tor()
                ->withHeaders([
                    'User-Agent' => $this->rotateUserAgent(),
                    'Referer' => $baseUrl,
                ])
                ->get($searchUrl, [
                    'q' => $this->target->value,
                    'sort' => 'new' // Sort by newest
                ]);

            $html = $response->body();

            // 4. Solve Anti-Bot if needed
            if (Str::contains($html, ['Checking your browser', 'ddos-guard', 'captcha'])) {
                Log::info("Anti-bot detected on Dread. Solving...");
                $params = ['q' => $this->target->value];
                $solvedHtml = $this->solveCloudflare($searchUrl . '?' . http_build_query($params));

                if (!$solvedHtml) {
                    throw new \Exception("Failed to solve Dread anti-bot.");
                }
                $html = $solvedHtml;
            }

            // 5. Parse Results (Pseudo-parsing logic, depends on actual HTML structure)
            // Example structure: <div class="search-result"> <h3><a href="...">Title</a></h3> ... </div>
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

            $crawler->filter('.post-list-item')->each(function ($node) {
                try {
                    $title = $node->filter('h3.post-title a')->text();
                    $link = $node->filter('h3.post-title a')->attr('href');
                    $author = $node->filter('.post-author')->text();
                    $dateStr = $node->filter('.post-date')->attr('data-timestamp'); // Assuming timestamp

                    // Deduplicate
                    $fullUrl = 'http://dread...' . $link;
                    $hash = hash('sha256', $fullUrl . $title);

                    if (Leak::where('hash', $hash)->exists()) {
                        return;
                    }

                    // Create Leak
                    $leak = Leak::create([
                        'client_id' => $this->target->client_id,
                        'target_id' => $this->target->id,
                        'source_type' => 'dread',
                        'source_forum' => 'Dread',
                        'source_url' => $fullUrl,
                        'title' => trim($title),
                        'author' => trim($author),
                        'content' => "Post by $author on Dread. Full content to be scraped.",
                        'discovered_at' => now(), // or convert $dateStr
                        'status' => 'new',
                        'severity' => 'medium', // Initial
                        'hash' => $hash,
                        'targets_hit' => [$this->target->value],
                    ]);

                    Log::info("Found Leak on Dread: {$leak->id}");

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

                    // 6. Post-Processing Pipeline
                    // Capture Screenshot
                    dispatch(new CaptureScreenshotWithOpenCV($leak));

                    // Summarize & Alert
                    dispatch(new SummarizeLeakWithLLM($leak));

                } catch (\Exception $e) {
                    Log::warning("Error parsing Dread node: " . $e->getMessage());
                }
            });

        } catch (\Exception $e) {
            Log::error("Dread Scraping Failed: " . $e->getMessage());
            // Retry via job settings
        }
    }
}
