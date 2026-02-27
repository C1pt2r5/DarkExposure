<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Process as SymfonyProcess;

trait HasTorScraping
{
    /**
     * Rotate User-Agent from a diverse pool.
     */
    protected function rotateUserAgent(): string
    {
        $agents = [
            'Mozilla/5.0 (Windows NT 10.0; rv:102.0) Gecko/20100101 Firefox/102.0.0', // Tor Browser Standard
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/15.6.1 Safari/605.1.15',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.96 Safari/537.36',
        ];

        return $agents[array_rand($agents)];
    }

    /**
     * Request a new Tor identity via Tor Control Port (default 9051).
     */
    protected function newTorIdentity(): void
    {
        if (!config('darkweb.tor.rotate_identity', true)) {
            Log::info('Tor identity rotation disabled by config.');
            return;
        }

        try {
            // Signal NEWNYM via telnet/netcat simulation or direct socket
            $host = config('services.tor.control_host', '127.0.0.1');
            $port = config('services.tor.control_port', 9051);
            $fp = fsockopen($host, $port, $errno, $errstr, 2);
            if ($fp) {
                // Authenticate (assuming standard cookie or no password in dev)
                // In production, you'd AUTHENTICATE "password"
                fwrite($fp, "AUTHENTICATE \"\"\r\n");
                $response = fread($fp, 1024);

                fwrite($fp, "SIGNAL NEWNYM\r\n");
                $response = fread($fp, 1024);

                fclose($fp);
                Log::info("Tor Identity Rotated Successfully: " . trim($response));

                // Wait for circuit build
                sleep(5);
            } else {
                Log::warning("Could not connect to Tor Control Port: $errstr ($errno)");
            }
        } catch (\Exception $e) {
            Log::error("Failed to rotate Tor identity: " . $e->getMessage());
        }
    }

    /**
     * Solve Cloudflare IUAM challenge using OpenCV script.
     * 
     * @param string $url Target URL
     * @return string|null Cookie jar string or solved HTML
     */
    protected function solveCloudflare(string $url): ?string
    {
        if (!config('darkweb.scrapers.cloudflare_solver.enabled', false)) {
            Log::info('Cloudflare solver disabled by config.');
            return null;
        }

        Log::info("Attempting to solve Cloudflare for: $url");

        // Execute python script
        $cmd = [
            config('darkweb.scrapers.cloudflare_solver.python_binary', 'python3'),
            base_path(config('darkweb.scrapers.cloudflare_solver.script_path', 'scripts/solve_captcha.py')),
            '--url', $url
        ];

        $process = new SymfonyProcess($cmd);
        $process->setTimeout(config('darkweb.scrapers.cloudflare_solver.timeout', 120));
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error("Cloudflare solver failed: " . $process->getErrorOutput());
            return null;
        }

        return $process->getOutput(); // Return solved cookies or HTML
    }
}
