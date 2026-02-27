<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RenewTorCircuit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tor:renew';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Force Tor to create a new circuit (NEWNYM) to rotate outbound IP';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $host = config('services.tor.control_host', 'tor');
        $port = config('services.tor.control_port', 9051);
        $password = config('services.tor.control_password');

        $this->info("Connecting to Tor Control at {$host}:{$port}...");

        $handle = @fsockopen($host, $port, $errno, $errstr, 5);

        if (!$handle) {
            $error = "Tor control port unreachable at {$host}:{$port}. Error: {$errstr} ({$errno})";
            Log::error($error);
            return $this->error($error);
        }

        // Authenticate
        // If password is set, use it. Otherwise try empty string.
        $authCmd = "AUTHENTICATE " . ($password ? "\"{$password}\"" : "\"\"") . "\r\n";
        fwrite($handle, $authCmd);
        $response = fgets($handle, 512);

        if (!str_contains($response, '250')) {
            fclose($handle);
            return $this->error("Authentication failed: " . trim($response));
        }

        // Signal NEWNYM
        fwrite($handle, "SIGNAL NEWNYM\r\n");
        $response = fgets($handle, 512);

        fwrite($handle, "QUIT\r\n");
        fclose($handle);

        if (str_contains($response, '250')) {
            $this->info('Tor circuit renewed – New exit node will be used for next request.');
            Log::info('Tor circuit rotated manually via CLI.');
        } else {
            $this->error('Failed to signal NEWNYM: ' . trim($response));
        }
    }
}
