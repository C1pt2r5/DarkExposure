<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ScrapeLog;
use App\Services\LeakDetectionEngine;
use App\Services\TorCircuitManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ScrapeForumsJob - Scrape dark web forums for new leaks
 */
class ScrapeForumsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 300; // 5 minutes
    public int $timeout = 900; // 15 minutes

    public function __construct(
        public ?string $source = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        TorCircuitManager $torManager,
        LeakDetectionEngine $leakDetection
    ): void {
        $sources = $this->source 
            ? [$this->source] 
            : config('darkexposure.scraping.enabled_sources', []);

        $totalFound = 0;
        $totalMatched = 0;
        $totalCreated = 0;

        foreach ($sources as $source) {
            try {
                Log::info("Starting scrape for {$source}");
                
                $scrapeLog = ScrapeLog::startScrape($source);

                // Rotate circuit if needed
                $torManager->rotateIfNeeded();

                // Get posts from the scraper
                $posts = $this->scrapeSource($source);
                
                $totalFound += count($posts);

                // Process each post
                foreach ($posts as $post) {
                    $postsMatched = 0;
                    
                    try {
                        $leakDetection->processPost($post, $source);
                        $postsMatched++;
                        $totalMatched++;
                        $totalCreated++;
                    } catch (\Exception $e) {
                        Log::warning("Failed to process post", [
                            'source' => $source,
                            'exception' => $e->getMessage(),
                        ]);
                    }
                }

                // Update scrape log
                $leakDetection->logScrapeResults($scrapeLog, count($posts), $postsMatched, $postsMatched);

                // Wait between forums
                sleep(10);
                
            } catch (\Exception $e) {
                Log::error("Scrape failed for {$source}", [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        Log::info('ScrapeForumsJob completed', [
            'total_found' => $totalFound,
            'total_matched' => $totalMatched,
            'total_created' => $totalCreated,
        ]);
    }

    /**
     * Scrape a specific source.
     * This would normally instantiate the appropriate scraper.
     */
    protected function scrapeSource(string $source): array
    {
        // This is a placeholder - in production, this would use the scraper classes
        // For now, return empty array
        return [];
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ScrapeForumsJob permanently failed', [
            'source' => $this->source,
            'exception' => $exception->getMessage(),
        ]);
    }
}
