<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Leak;
use App\Models\Team;
use App\Services\AIService;
use App\Services\AlertService;
use App\Services\ScreenshotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ProcessLeakJob - Process a newly discovered leak
 * 
 * Steps:
 * 1. Capture screenshot (if team tier allows)
 * 2. AI summarization
 * 3. Determine if alert should be sent
 * 4. Dispatch alert if needed
 */
class ProcessLeakJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 300; // 5 minutes

    public function __construct(
        public Leak $leak
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        ScreenshotService $screenshotService,
        AIService $aiService,
        AlertService $alertService
    ): void {
        $team = $this->leak->team;
        
        if (!$team) {
            Log::warning('ProcessLeakJob: No team found for leak', ['leak_id' => $this->leak->id]);
            return;
        }

        try {
            // Step 1: Capture screenshot (if team tier allows)
            $this->captureScreenshot($screenshotService, $team);

            // Step 2: AI summarization
            $this->summarizeWithAI($aiService);

            // Step 3 & 4: Determine if alert should be sent and send it
            $this->sendAlertIfNeeded($alertService, $team);

        } catch (\Exception $e) {
            Log::error('ProcessLeakJob failed', [
                'leak_id' => $this->leak->id,
                'exception' => $e->getMessage(),
            ]);
            
            $this->leak->update(['status' => Leak::STATUS_PROCESSING_FAILED]);
            throw $e;
        }
    }

    /**
     * Capture screenshot if team tier allows.
     */
    protected function captureScreenshot(ScreenshotService $screenshotService, Team $team): void
    {
        // Check if team can view screenshots
        $limits = $team->tier_limits;
        
        if (!$limits['screenshots']) {
            Log::debug('ProcessLeakJob: Team tier does not allow screenshots', ['team_id' => $team->id]);
            return;
        }

        if (empty($this->leak->source_url)) {
            return;
        }

        try {
            $screenshotService->captureFullPage($this->leak->source_url, $this->leak);
        } catch (\Exception $e) {
            Log::warning('Screenshot capture failed', [
                'leak_id' => $this->leak->id,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Generate AI summary for the leak.
     */
    protected function summarizeWithAI(AIService $aiService): void
    {
        try {
            $summary = $aiService->summarizeLeak(
                $this->leak->title,
                $this->leak->content
            );

            $this->leak->update(['ai_summary' => $summary]);

            // Recalculate risk score based on AI severity
            if (isset($summary['severity_score'])) {
                $this->leak->update(['risk_score' => $summary['severity_score']]);
            }

            Log::info('Leak summarized with AI', ['leak_id' => $this->leak->id]);
        } catch (\Exception $e) {
            Log::warning('AI summarization failed', [
                'leak_id' => $this->leak->id,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send alert if needed based on tier and risk score.
     */
    protected function sendAlertIfNeeded(AlertService $alertService, Team $team): void
    {
        $limits = $team->tier_limits;

        // Free tier: never send real-time alerts
        if ($team->tier === 'free') {
            Log::debug('ProcessLeakJob: Free tier does not receive real-time alerts', ['team_id' => $team->id]);
            return;
        }

        // Determine threshold based on tier
        $threshold = match ($team->tier) {
            'basic' => 70,
            'pro', 'enterprise' => 50,
            default => 100,
        };

        // Check if risk score exceeds threshold
        if ($this->leak->risk_score >= $threshold) {
            $alertType = is_bool($limits['real_time_alerts']) 
                ? ($limits['real_time_alerts'] ? 'real-time' : 'none')
                : $limits['real_time_alerts'];

            if ($alertType !== 'none') {
                Log::info('Sending alert for leak', [
                    'leak_id' => $this->leak->id,
                    'risk_score' => $this->leak->risk_score,
                    'threshold' => $threshold,
                ]);

                SendAlertJob::dispatch($this->leak, $team)->onQueue('alerts');
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessLeakJob permanently failed', [
            'leak_id' => $this->leak->id,
            'exception' => $exception->getMessage(),
        ]);

        $this->leak->update(['status' => Leak::STATUS_PROCESSING_FAILED]);
    }
}
