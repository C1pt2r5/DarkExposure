<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Register Tor HTTP client macro
        Http::macro('tor', function () {
            $torEnabled = config('services.tor.enabled', true);
            $torProxy = sprintf(
                'socks5h://%s:%s',
                config('services.tor.host', '127.0.0.1'),
                config('services.tor.port', '9050')
            );

            $client = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; rv:109.0) Gecko/20100101 Firefox/115.0',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
                'Accept-Encoding' => 'gzip, deflate, br',
                'DNT' => '1',
                'Connection' => 'keep-alive',
                'Upgrade-Insecure-Requests' => '1',
                'Sec-Fetch-Dest' => 'document',
                'Sec-Fetch-Mode' => 'navigate',
                'Sec-Fetch-Site' => 'none',
                'Sec-Fetch-User' => '?1',
            ])->withOptions([
                'timeout' => config('services.tor.timeout', 60),
                'connect_timeout' => 30,
                'verify' => config('services.tor.verify_ssl', false),
                'allow_redirects' => [
                    'max' => 5,
                    'strict' => false,
                    'referer' => true,
                    'protocols' => ['http', 'https'],
                ],
            ]);

            // Only use Tor proxy if enabled
            if ($torEnabled) {
                $client = $client->withOptions(['proxy' => $torProxy]);
            }

            return $client;
        });
    }
}
