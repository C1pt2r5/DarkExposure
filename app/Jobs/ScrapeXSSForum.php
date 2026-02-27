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

class ScrapeXSSForum implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HasTorScraping;

    public $timeout = 600;

    public function __construct(
        public Target $target
    ) {
    }

    public function handle(): void
    {
        Log::info("Starting XSS Forum scrape for: {$this->target->value}");

        if (!config('darkweb.scrapers.enabled', true)) {
            Log::info('Darkweb scrapers disabled by config; aborting XSS scrape.');
            return;
        }

        $this->rotateUserAgent();
        if (config('darkweb.tor.rotate_identity', true)) {
            $this->newTorIdentity();
        }

        // XSS Forum - Often requires login for full access, but public areas exist
        // Base URL changes, using placeholder
        $baseUrl = config('services.darkweb.xss_url', 'http://xssforumv3is7hkq4amzahk7k7rpsg65j7s7gnsdubm528vpxuukeyad.onion');
        $searchUrl = "{$baseUrl}/search/search"; // Assuming XenForo style

        try {
            $response = Http::tor()
                ->asForm() // XSS search is likely POST
                ->post($searchUrl, [
                    'keywords' => $this->target->value,
                    'order' => 'date',
                    'search_type' => 1,
                ]);

            $html = $response->body();

            // Check for Cloudflare/Anti-DDOS (very common on XSS)
            if (Str::contains($html, ['Checking your browser', 'ddos-guard', 'captcha', 'Just a moment'])) {
                $solvedHtml = $this->solveCloudflare($searchUrl);
                if (!$solvedHtml)
                    throw new \Exception("Failed to solve XSS anti-bot.");
                $html = $solvedHtml;
            }

            // Parse Results (XenForo Structure usually)
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

            $crawler->filter('li.searchResult')->each(function ($node) use ($baseUrl) {
                try {
                    $titleNode = $node->filter('h3.title a');
                    $title = $titleNode->text();
                    $link = $baseUrl . '/' . $titleNode->attr('href');

                    $hash = hash('sha256', $link . $title);

                    if (Leak::where('hash', $hash)->exists())
                        return;

                    $leak = Leak::create([
                        'client_id' => $this->target->client_id,
                        'target_id' => $this->target->id,
                        'source_type' => 'xss',
                        'source_forum' => 'XSS.is',
                        'source_url' => $link,
                        'title' => trim($title),
                        'author' => $node->filter('.username')->text(),
                        'content' => $node->filter('.snippet')->text(), // Preview content
                        'discovered_at' => now(),
                        'status' => 'new',
                        'severity' => 'high', // XSS is tech-focused
                        'hash' => $hash,
                        'targets_hit' => [$this->target->value],
                    ]);

                    Log::info("Found Leak on XSS: {$leak->id}");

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

                    // Post-Process
                    dispatch(new CaptureScreenshotWithOpenCV($leak));
                    dispatch(new SummarizeLeakWithLLM($leak));

                } catch (\Exception $e) {
                    Log::warning("Error parsing XSS node: " . $e->getMessage());
                }
            });

        } catch (\Exception $e) {
            Log::error("XSS Scraping Failed: " . $e->getMessage());
        }
    }
}
