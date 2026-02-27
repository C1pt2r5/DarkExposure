<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class StartScreenshotServer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'screenshot:server {--port=5000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start the Python Screenshot Service with Tor Proxy and OpenCV Solver';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $port = $this->option('port');
        $pythonScript = base_path('app/Python/screenshot_service.py');

        // Try to locate python in virtualenv first
        $venvPython = base_path('../.venv/Scripts/python.exe');
        $python = file_exists($venvPython) ? $venvPython : 'python';

        $this->info("Starting Screenshot Service using $python on port $port...");

        $process = new Process([$python, $pythonScript]);
        $process->setEnv(['FLASK_APP' => 'screenshot_service.py', 'FLASK_ENV' => 'development']);
        $process->setTimeout(null);

        $process->start();

        $this->info("Server is running at http://127.0.0.1:$port");
        $this->info("Monitoring logs (Press Ctrl+C to stop)...");

        foreach ($process as $type => $data) {
            if ($process::OUT === $type) {
                $this->line("<info>[PYTHON] OUT:</info> " . trim($data));
            } else {
                $this->line("<error>[PYTHON] ERR:</error> " . trim($data));
            }
        }
    }
}
