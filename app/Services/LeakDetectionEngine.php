<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\ProcessLeakJob;
use App\Models\Leak;
use App\Models\ScrapeLog;
use App\Models\Target;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * LeakDetectionEngine - The core brain that detects leaks from scraped data
 */
class LeakDetectionEngine
{
    /**
     * Process a scraped post and check for matches against targets.
     */
    public function processPost(array $postData, string $source): void
    {
        // Step 1: Generate content hash and check for duplicates
        $contentHash = Leak::generateHash($postData['content'] ?? '');
        
        if (Leak::where('content_hash', $contentHash)->exists()) {
            Log::debug('Duplicate leak detected, skipping', ['hash' => $contentHash]);
            return;
        }

        // Step 2: Load all active targets with their keywords
        $targets = Target::with('keywords')
            ->where('is_active', true)
            ->get();

        // Step 3: Find matches
        $matches = $this->findMatches($postData, $targets);

        if ($matches->isEmpty()) {
            return;
        }

        // Step 4: Group matches by team (avoid duplicate leaks per team)
        $matchesByTeam = $this->deduplicateMatches($matches);

        // Step 5: Create leak for each team
        foreach ($matchesByTeam as $teamId => $teamMatches) {
            $team = Team::find($teamId);
            
            if (!$team) {
                continue;
            }

            $target = $teamMatches['target'];
            
            try {
                $leak = $this->createLeak($postData, $team, $target, $source);
                
                // Step 6: Dispatch processing job
                ProcessLeakJob::dispatch($leak)->onQueue('high-priority');
                
                Log::info('Leak created', [
                    'leak_id' => $leak->id,
                    'team_id' => $team->id,
                    'target_id' => $target->id,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to create leak', [
                    'team_id' => $team->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Find all target matches in the post data.
     */
    public function findMatches(array $postData, Collection $targets): Collection
    {
        $matches = collect();
        $content = ($postData['title'] ?? '') . ' ' . ($postData['content'] ?? '');

        foreach ($targets as $target) {
            if ($target->matches($content)) {
                $matches->push([
                    'team' => $target->team,
                    'target' => $target,
                ]);

                // Record the mention on the target
                $target->recordMention();
            }
        }

        return $matches;
    }

    /**
     * Create a new leak record.
     */
    public function createLeak(array $data, Team $team, Target $target, string $source): Leak
    {
        $content = $data['content'] ?? '';
        $title = $data['title'] ?? 'Untitled';

        // Generate content hash
        $contentHash = Leak::generateHash($content);

        // Create the leak
        $leak = Leak::create([
            'team_id' => $team->id,
            'target_id' => $target->id,
            'title' => $title,
            'content' => $content,
            'content_hash' => $contentHash,
            'source_forum' => $source,
            'source_url' => $data['url'] ?? null,
            'author_username' => $data['author'] ?? null,
            'risk_score' => 0,
            'risk_factors' => [],
            'status' => Leak::STATUS_NEW,
            'posted_at' => $data['posted_at'] ?? null,
            'discovered_at' => now(),
        ]);

        // Calculate initial risk score
        $leak->calculateRiskScore();

        // Extract data from content
        $leak->extractData();

        $leak->save();

        return $leak;
    }

    /**
     * Deduplicate matches to avoid creating multiple leaks for the same team.
     */
    protected function deduplicateMatches(Collection $matches): array
    {
        $deduplicated = [];

        foreach ($matches as $match) {
            $teamId = $match['team']->id;
            
            // Only keep the first match per team
            if (!isset($deduplicated[$teamId])) {
                $deduplicated[$teamId] = $match;
            }
        }

        return $deduplicated;
    }

    /**
     * Log scrape results.
     */
    public function logScrapeResults(ScrapeLog $scrapeLog, int $postsFound, int $postsMatched, int $leaksCreated): void
    {
        $scrapeLog->posts_found = $postsFound;
        $scrapeLog->posts_matched = $postsMatched;
        $scrapeLog->leaks_created = $leaksCreated;
        $scrapeLog->markCompleted();

        Log::info('Scrape completed', [
            'source' => $scrapeLog->source,
            'found' => $postsFound,
            'matched' => $postsMatched,
            'created' => $leaksCreated,
        ]);
    }
}
