<?php

namespace App\Jobs;

use App\Models\Leak;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SummarizeLeakWithLLM implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;

    public function __construct(
        public Leak $leak
    ) {
    }

    public function handle(): void
    {
        Log::info("Summarizing Leak via LLM: {$this->leak->id}");

        $prompt = "Analyze the following leak content and provide a summary emphasizing risks (credentials, PII, source code, financial data). Calculate a Risk Score (0-100).\n\n" .
            "Title: {$this->leak->title}\n" .
            "Content:\n" . substr($this->leak->content ?? '', 0, 5000); // Limit context window

        try {
            // Using Grok API as requested (Simulation)
            $response = Http::withToken(config('services.grok.api_key', 'mock_key'))
                ->post('https://api.grok.ai/v1/chat/completions', [
                    'model' => 'grok-1',
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a cybersecurity expert summarizing data breaches.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'max_tokens' => 300,
                ]);

            // Mock Response for Development without API Key
            if (config('app.env') === 'local' && !$response->successful()) {
                $summary = "Simulated Summary: This leak appears to contain credentials for {$this->leak->client?->name}. Potential PII detected.";
                $riskScore = rand(70, 95);
            } else {
                $json = $response->json();
                $summary = $json['choices'][0]['message']['content'] ?? 'Failed to generate summary.';
                // Basic extraction of score from text if not structured
                preg_match('/Risk Score:\s*(\d+)/i', $summary, $matches);
                $riskScore = isset($matches[1]) ? (int) $matches[1] : 50;
            }

            // Update Leak
            $this->leak->update([
                'summary' => $summary,
                'risk_score' => max($this->leak->risk_score, $riskScore), // Keep higher score
            ]);

            // If Risk > 60, Trigger Notification
            if ($this->leak->risk_score > 60) {
                dispatch(new SendAlertNotification($this->leak));
            }

        } catch (\Exception $e) {
            Log::error("LLM Summary Failed: " . $e->getMessage());
        }
    }
}
