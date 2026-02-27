<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ApiApiDocsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register OpenAPI/Swagger documentation
        $this->registerSwaggerDocs();
    }

    /**
     * Register API documentation
     */
    private function registerSwaggerDocs(): void
    {
        $docs = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'DarkExposure API',
                'description' => 'REST API for dark web monitoring and leak detection',
                'version' => '1.0.0',
                'contact' => [
                    'name' => 'DarkExposure Support',
                    'url' => 'https://darkexposure.io',
                ],
            ],
            'servers' => [
                [
                    'url' => env('APP_URL'),
                    'description' => 'Production server',
                ],
            ],
            'paths' => [
                '/api/v1/leaks/search' => [
                    'get' => [
                        'summary' => 'Search for leaks',
                        'tags' => ['Leaks'],
                        'parameters' => [
                            [
                                'name' => 'search',
                                'in' => 'query',
                                'description' => 'Search query',
                                'required' => false,
                                'schema' => ['type' => 'string'],
                            ],
                            [
                                'name' => 'severity',
                                'in' => 'query',
                                'description' => 'Filter by severity',
                                'required' => false,
                                'schema' => ['type' => 'string', 'enum' => ['critical', 'high', 'medium', 'low']],
                            ],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'Successful response',
                                'content' => [
                                    'application/json' => [
                                        'schema' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'data' => ['type' => 'array'],
                                                'pagination' => ['type' => 'object'],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                '/api/v1/breached-domains' => [
                    'get' => [
                        'summary' => 'Check if domain is breached',
                        'tags' => ['Domains'],
                        'parameters' => [
                            [
                                'name' => 'domain',
                                'in' => 'query',
                                'description' => 'Domain to check',
                                'required' => true,
                                'schema' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'ApiKeyAuth' => [
                        'type' => 'apiKey',
                        'in' => 'header',
                        'name' => 'Authorization',
                        'description' => 'API key for authentication (Bearer TOKEN)',
                    ],
                ],
            ],
            'security' => [
                ['ApiKeyAuth' => []],
            ],
        ];

        // Store in cache for API docs endpoint
        \Illuminate\Support\Facades\Cache::put('api_docs', $docs, now()->addDays(1));
    }
}
