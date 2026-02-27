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

class ScrapeBreachForums implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HasTorScraping;

    public $timeout = 600;

    public function __construct(
        public Target $target
    ) {
    }

    public function handle(): void
    {
        Log::info("Starting BreachForums scrape for: {$this->target->value}");

        if (!config('darkweb.scrapers.enabled', true)) {
            Log::info('Darkweb scrapers disabled by config; aborting scrape.');
            return;
        }

        $this->rotateUserAgent();
        if (config('darkweb.tor.rotate_identity', true)) {
            $this->newTorIdentity();
        }

        // 1. Config
        $baseUrl = config('services.darkweb.breachforums_url', 'http://breached65cip52wdrcd5tr7buuy6nf3tgk5cf345u6t6ph62uejk1aq.onion');
        $searchUrl = "{$baseUrl}/search.php"; // MyBB typically

        // 2. Request
        try {
            $response = Http::tor()
                ->asForm()
                ->post($searchUrl, [
                    'action' => 'do_search',
                    'keywords' => $this->target->value,
                    'postthread' => 1, // Only threads
                    'showresults' => 'threads',
                    'sortby' => 'lastpost',
                    'sortordr' => 'desc',
                    'submit' => 'Search', // MyBB requires this often
                ]);

            $html = $response->body();

            // 3. Cloudflare Check (BreachForums uses heavy CF protection)
            if (Str::contains($html, ['Checking your browser', 'Just a moment'])) {
                $solvedHtml = $this->solveCloudflare($searchUrl . '?q=' . urlencode($this->target->value));
                if (!$solvedHtml)
                    throw new \Exception("Failed to solve BreachForums anti-bot.");
                $html = $solvedHtml;
            }

            // 4. Parse (MyBB)
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

            $crawler->filter('tr.inline_row')->each(function ($node) use ($baseUrl) {
                try {
                    $titleNode = $node->filter('.subject_old a, .subject_new a');
                    if (!$titleNode->count())
                        return;

                    $title = $titleNode->text();
                    $link = $baseUrl . '/' . $titleNode->attr('href');

                    $hash = hash('sha256', $link);

                    if (Leak::where('hash', $hash)->exists())
                        return;

                    $leak = Leak::create([
                        'client_id' => $this->target->client_id,
                        'target_id' => $this->target->id,
                        'source_type' => 'breachforums',
                        'source_forum' => 'BreachForums',
                        'source_url' => $link,
                        'title' => trim($title),
                        'author' => $node->filter('.author a')->text(),
                        'content' => "Detected on BreachForums thread: $title",
                        'discovered_at' => now(),
                        'status' => 'new',
                        'severity' => 'critical', // BreachForums is usually sensitive
                        'hash' => $hash,
                        'targets_hit' => [$this->target->value],
                    ]);

                    // Run threat intel analysis and persist tags into metadata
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

                    Log::info("Found Leak on BreachForums: {$leak->id}");

                    // Post-Process
                    dispatch(new CaptureScreenshotWithOpenCV($leak));
                    dispatch(new SummarizeLeakWithLLM($leak));

                } catch (\Exception $e) {
                    Log::warning("Error parsing BreachForums node: " . $e->getMessage());
                }
            });

        } catch (\Exception $e) {
            Log::error("BreachForums Scraping Failed: " . $e->getMessage());
        }
    }
}
