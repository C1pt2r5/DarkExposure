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

class ScrapeTelegramChannels implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HasTorScraping;

    public $timeout = 300;

    protected array $channels = [
        'breach_secdb',
        'leak_base',
        'database_leaks'
    ]; // Can move to config

    public function __construct(
        public Target $target
    ) {
    }

    public function handle(): void
    {
        Log::info("Starting Telegram Web scrape for: {$this->target->value}");

        if (!config('darkweb.scrapers.enabled', true)) {
            Log::info('Darkweb scrapers disabled by config; aborting Telegram scrape.');
            return;
        }

        $this->rotateUserAgent();
        if (config('darkweb.tor.rotate_identity', true)) {
            $this->newTorIdentity();
        }

        foreach ($this->channels as $channel) {
            $url = "https://t.me/s/{$channel}"; // Web preview URL

            try {
                $response = Http::tor()
                    ->withHeaders(['User-Agent' => $this->rotateUserAgent()])
                    ->get($url);

                $html = $response->body();

                // Parse Telegram Web Preview
                $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

                $crawler->filter('.tgme_widget_message')->each(function ($node) use ($channel) {
                    $text = $node->filter('.tgme_widget_message_text')->count() ? $node->filter('.tgme_widget_message_text')->text() : '';

                    // Simple check if target is mentioned
                    if (stripos($text, $this->target->value) === false) {
                        return;
                    }

                    $msgId = $node->attr('data-post');
                    $link = "https://t.me/{$msgId}";
                    $dateStr = $node->filter('.tgme_widget_message_date time')->attr('datetime');

                    $hash = hash('sha256', $link);

                    if (Leak::where('hash', $hash)->exists())
                        return;

                    $leak = Leak::create([
                        'client_id' => $this->target->client_id,
                        'target_id' => $this->target->id,
                        'source_type' => 'telegram',
                        'source_forum' => "Telegram: @{$channel}",
                        'source_url' => $link,
                        'title' => "Telegram Leak in @{$channel}",
                        'author' => $channel,
                        'content' => $text,
                        'discovered_at' => \Carbon\Carbon::parse($dateStr),
                        'status' => 'new',
                        'severity' => 'medium',
                        'hash' => $hash,
                        'targets_hit' => [$this->target->value],
                    ]);

                    Log::info("Found Leak on Telegram @{$channel}: {$leak->id}");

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
                    // Screenshotting Telegram Web is useful
                    dispatch(new CaptureScreenshotWithOpenCV($leak));
                    dispatch(new SummarizeLeakWithLLM($leak));

                });

            } catch (\Exception $e) {
                Log::warning("Telegram Scraping Failed for {$channel}: " . $e->getMessage());
            }
        }
    }
}
