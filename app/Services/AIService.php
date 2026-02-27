<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AIService - Multi-provider LLM integration for leak analysis
 * Supports Grok, Claude, and OpenAI
 */
class AIService
{
    protected string $provider;
    protected string $model;
    protected int $maxTokens;
    protected float $temperature;

    public function __construct()
    {
        $this->provider = config('darkexposure.ai.provider', 'grok');
        $this->model = config('darkexposure.ai.model', 'grok-beta');
        $this->maxTokens = config('darkexposure.ai.max_tokens', 1500);
        $this->temperature = config('darkexposure.ai.temperature', 0.3);
    }

    /**
     * Summarize a leak using the configured AI provider.
     */
    public function summarizeLeak(string $title, string $content): array
    {
        $prompt = $this->buildSummaryPrompt($title, $content);

        // Try the primary provider
        try {
            return match ($this->provider) {
                'grok' => $this->callGrok($prompt),
                'claude' => $this->callClaude($prompt),
                'openai' => $this->callOpenAI($prompt),
                default => $this->callGrok($prompt),
            };
        } catch (\Exception $e) {
            Log::warning('AI provider failed, trying fallback', [
                'provider' => $this->provider,
                'exception' => $e->getMessage(),
            ]);
        }

        // Try fallback providers
        $fallbackProvider = config('darkexposure.ai.fallback_provider', 'openai');
        
        if ($fallbackProvider !== $this->provider) {
            try {
                return match ($fallbackProvider) {
                    'grok' => $this->callGrok($prompt),
                    'claude' => $this->callClaude($prompt),
                    'openai' => $this->callOpenAI($prompt),
                    default => $this->fallbackSummary(),
                };
            } catch (\Exception $e) {
                Log::error('Fallback AI provider also failed', ['exception' => $e->getMessage()]);
            }
        }

        return $this->fallbackSummary();
    }

    /**
     * Build the prompt for leak summarization.
     */
    protected function buildSummaryPrompt(string $title, string $content): string
    {
        $truncatedContent = substr($content, 0, 8000);

        return <<<PROMPT
Analyze the following dark web leak data and provide a structured JSON response.

Title: {$title}

Content:
{$truncatedContent}

Provide a JSON response with the following structure:
{
    "executive_summary": "2-3 sentence summary of the leak",
    "risk_level": "critical|high|medium|low",
    "data_types": ["credentials", "database", "credit_cards", "source_code", "api_keys", "ssn", "crypto", "executive"],
    "affected_entities": ["list of affected companies/individuals if mentioned"],
    "recommended_actions": ["action 1", "action 2", "action 3"],
    "technical_details": "technical explanation of the data exposed",
    "estimated_records": "number or estimate of records exposed",
    "severity_score": 0-100
}

Only respond with valid JSON, no other text.
PROMPT;
    }

    /**
     * Call Grok API (xAI).
     */
    public function callGrok(string $prompt): array
    {
        $apiKey = config('services.xai.api_key', env('XAI_API_KEY'));

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://api.x.ai/v1/chat/completions', [
            'model' => 'grok-beta',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a cybersecurity expert analyzing dark web leaks.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => $this->temperature,
            'max_tokens' => $this->maxTokens,
        ]);

        if (!$response->successful()) {
            throw new \Exception('Grok API request failed: ' . $response->body());
        }

        $content = $response->json('choices.0.message.content');
        
        return $this->parseJsonResponse($content);
    }

    /**
     * Call Claude API (Anthropic).
     */
    public function callClaude(string $prompt): array
    {
        $apiKey = config('services.anthropic.api_key', env('ANTHROPIC_API_KEY'));

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => 'claude-3-sonnet-20240229',
            'max_tokens' => $this->maxTokens,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        if (!$response->successful()) {
            throw new \Exception('Claude API request failed: ' . $response->body());
        }

        $content = $response->json('content.0.text');
        
        return $this->parseJsonResponse($content);
    }

    /**
     * Call OpenAI API.
     */
    public function callOpenAI(string $prompt): array
    {
        $apiKey = config('services.openai.api_key', env('OPENAI_API_KEY'));

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4-turbo-preview',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a cybersecurity expert analyzing dark web leaks.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => $this->temperature,
            'max_tokens' => $this->maxTokens,
            'response_format' => ['type' => 'json_object'],
        ]);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API request failed: ' . $response->body());
        }

        $content = $response->json('choices.0.message.content');
        
        return $this->parseJsonResponse($content);
    }

    /**
     * Parse JSON response from AI provider.
     */
    protected function parseJsonResponse(string $content): array
    {
        // Try to extract JSON from response
        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        Log::warning('Failed to parse AI response as JSON', ['content' => $content]);
        
        return $this->fallbackSummary();
    }

    /**
     * Return a safe default summary when all providers fail.
     */
    public function fallbackSummary(): array
    {
        return [
            'executive_summary' => 'Analysis pending. Please review manually.',
            'risk_level' => 'unknown',
            'data_types' => [],
            'affected_entities' => [],
            'recommended_actions' => [
                'Manually review the leak content',
                'Verify the authenticity of the data',
                'Take appropriate remediation steps',
            ],
            'technical_details' => 'AI analysis failed. Manual review required.',
            'estimated_records' => 'Unknown',
            'severity_score' => 50,
        ];
    }
}
