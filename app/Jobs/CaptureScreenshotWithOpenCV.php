<?php

namespace App\Jobs;

use App\Models\Leak;
use App\Models\LeakSnapshot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CaptureScreenshotWithOpenCV implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;

    public function __construct(
        public Leak $leak,
        public string $type = 'screenshot'
    ) {
    }

    public function handle(): void
    {
        Log::info("Requesting Capture Service for Leak {$this->leak->id}");

        $serviceUrl = config('services.screenshot.url', 'http://127.0.0.1:5000/capture');

        try {
            $response = Http::timeout(300) // generous timeout
                ->get($serviceUrl, [
                    'url' => $this->leak->source_url,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                // Success
                $this->leak->snapshots()->create([
                    'path' => $data['image_path'],
                    'ocr_text' => $data['ocr_text'],
                    'file_size' => $data['file_size'],
                    'url' => $this->leak->source_url,
                ]);

                if (!empty($data['ocr_text'])) {
                    // Update main Leak OCR for searchability
                    $this->leak->update(['ocr_text' => $data['ocr_text']]);
                }

                Log::info("Capture Success: {$data['image_path']}");

            } else {
                Log::error("Capture Service Failed: " . $response->body());
                // Fallback or retry logic
            }

        } catch (\Exception $e) {
            Log::error("Capture Service Connection Error: " . $e->getMessage());
        }
    }
}
