<?php

namespace App\Jobs;

use App\Models\Leak;
use App\Models\AlertLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendLeakAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Leak $leak
    ) {
        $this->onQueue('alerts');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $team = $this->leak->team; // Relationship defined on Leak

        if (!$team || $team->status !== 'active') {
            Log::info("Skipping alert for inactive team: {$team?->id}");
            return;
        }

        try {
            // Polymorphic alert log creation
            $alertLog = AlertLog::create([
                'team_id' => $team->id,
                'alertable_type' => Leak::class,
                'alertable_id' => $this->leak->id,
                'channel' => 'email', // Could be config driven
                'recipient' => $team->email,
                'title' => "New {$this->leak->severity} severity leak detected",
                'message' => $this->buildAlertMessage(),
                'status' => 'pending',
                'priority' => $this->leak->severity,
                'payload' => $this->leak->toArray(),
            ]);

            // Simulate sending email (would implement Mailable here)
            // Mail::to($client->email)->send(new LeakDetectedMail($this->leak));

            $alertLog->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info("Alert sent for leak {$this->leak->id} to team {$team->id}");

        } catch (\Exception $e) {
            Log::error("Failed to send alert for leak {$this->leak->id}: {$e->getMessage()}");

            // Assuming $alertLog was created but update failed or email failed
            if (isset($alertLog)) {
                $alertLog->update(['status' => 'failed']);
            }

            throw $e;
        }
    }

    /**
     * Build the alert message.
     */
    protected function buildAlertMessage(): string
    {
        $targetValue = $this->leak->target ? $this->leak->target->value : 'Unknown Target';

        return sprintf(
            "A new leak has been detected for target '%s'.\n\n" .
            "Title: %s\n" .
            "Source: %s\n" .
            "Severity: %s\n" .
            "Discovered: %s\n\n" .
            "Description: %s",
            $targetValue,
            $this->leak->title,
            $this->leak->source_url,
            strtoupper($this->leak->severity),
            $this->leak->discovered_at->format('Y-m-d H:i:s'),
            $this->leak->description ?? 'N/A'
        );
    }
}
