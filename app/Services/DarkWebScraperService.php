<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DarkWebScraperService
{
    /**
     * Supported Onion Search Engines
     * Note: URLs are illustrative. In production, these should be updated
     * with current working .onion addresses from config.
     */
    protected array $engines = [
        'ahmia' => [
            'url' => 'http://msydqihllut266sh.onion/search/',
            'query_param' => 'q',
        ],
        'torch' => [
            'url' => 'http://torchdeed6i2pcy6.onion/search',
            'query_param' => 'q',
        ],
        'candle' => [
            'url' => 'http://gjobavk7xc6u2szu.onion/search',
            'query_param' => 'q',
        ],
    ];

    /**
     * Scrape multiple engines for a specific query.
     */
    public function search(string $query, array $options = []): array
    {
        $allResults = [];
        $limit = $options['limit'] ?? 10;
        $enginesToUse = $options['engines'] ?? array_keys($this->engines);

        foreach ($enginesToUse as $engineKey) {
            if (!isset($this->engines[$engineKey]))
                continue;

            try {
                $engine = $this->engines[$engineKey];

                // Route through Tor Macro
                $response = Http::tor()
                    ->timeout(30)
                    ->get($engine['url'], [
                        $engine['query_param'] => $query,
                    ]);

                if ($response->successful()) {
                    $results = $this->parseResults($response->body(), $engineKey, $engine['url']);
                    $allResults = array_merge($allResults, $results);
                }
            } catch (\Exception $e) {
                Log::error("Failed to scrape {$engineKey}: " . $e->getMessage());
            }

            if (count($allResults) >= $limit)
                break;
        }

        return array_slice($allResults, 0, $limit);
    }

    /**
     * Parse HTML response into normalized result format.
     * In a real implementation, this would use a DOM crawler (like Symfony Panther or Goutte).
     */
    protected function parseResults(string $html, string $engine, string $baseUrl): array
    {
        $results = [];

        // Use Symfony DomCrawler for real content extraction
        try {
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html, $baseUrl);
            $crawler->filter('a')->each(function ($node) use (&$results, $engine) {
                $url = $node->attr('href');
                if (preg_match('/^http:\/\/[a-z2-7]{16,56}\.onion/', $url)) {
                    // Try to extract context text from the link's parent or surrounding text
                    $parentText = $node->ancestors()->first() ? $node->ancestors()->first()->text() : '';
                    $content = trim($parentText) ?: trim($node->text());
                    $results[] = [
                        'url' => $url,
                        'title' => 'Discovered on ' . ucfirst($engine),
                        'content' => $content,
                        'type' => 'website',
                        'engine' => $engine,
                        'discovered_at' => now(),
                    ];
                }
            });
        } catch (\Exception $e) {
            // Fallback to regex if DomCrawler fails
            preg_match_all('/<a href="(http:\/\/[a-z2-7]{16,56}\.onion[^"]*)">/', $html, $matches);
            $urls = array_unique($matches[1] ?? []);
            foreach ($urls as $url) {
                $results[] = [
                    'url' => $url,
                    'title' => 'Discovered on ' . ucfirst($engine),
                    'content' => 'Content extraction failed for ' . $url,
                    'type' => 'website',
                    'engine' => $engine,
                    'discovered_at' => now(),
                ];
            }
        }
        return $results;
    }
}
