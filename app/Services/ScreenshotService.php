<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ScreenshotService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.screenshot.url', 'http://127.0.0.1:5000');
    }

    /**
     * Request a screenshot and OCR extraction from the Python service.
     */
    public function capture(string $url): ?array
    {
        try {
            $response = Http::timeout(150) // High timeout for Tor/Cloudflare solving
                ->get("{$this->baseUrl}/capture", [
                    'url' => $url,
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error("Screenshot service error: " . $response->body());
        } catch (\Exception $e) {
            Log::error("Failed to connect to screenshot service: " . $e->getMessage());
        }

        return null;
    }
}
