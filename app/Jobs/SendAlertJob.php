<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Leak;
use App\Models\Team;
use App\Services\AlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendAlertJob - Send alerts for a leak to configured channels
 */
class SendAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public Leak $leak,
        public Team $team
    ) {}

    /**
     * Execute the job.
     */
    public function handle(AlertService $alertService): void
    {
        try {
            $alertService->sendAlert($this->leak, $this->team);
            
            Log::info('Alert sent successfully', [
                'leak_id' => $this->leak->id,
                'team_id' => $this->team->id,
            ]);
        } catch (\Exception $e) {
            Log::error('SendAlertJob failed', [
                'leak_id' => $this->leak->id,
                'team_id' => $this->team->id,
                'exception' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendAlertJob permanently failed', [
            'leak_id' => $this->leak->id,
            'team_id' => $this->team->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
