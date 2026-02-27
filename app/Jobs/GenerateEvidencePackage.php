<?php

namespace App\Jobs;

use App\Models\Leak;
use App\Models\Team;
use App\Services\LeakReportGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use ZipArchive;

class GenerateEvidencePackage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Leak $leak
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(LeakReportGenerator $reportGenerator): void
    {
        $team = $this->leak->team;
        $pwd = $team->evidence_password ?? 'infected';

        Log::info("Generating automated evidence package for Leak {$this->leak->id} (Team: {$team->name})");

        $zip = new ZipArchive();
        $zipFilename = "evidence/{$team->id}/Leak_Evidence_{$this->leak->id}_" . now()->format('Ymd') . ".zip";
        $absolutePath = storage_path("app/public/{$zipFilename}");

        if (!isset(pathinfo($absolutePath)['dirname'])) {
            mkdir(pathinfo($absolutePath)['dirname'], 0755, true);
        }

        if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            // Set password
            $zip->setPassword($pwd);

            // 1. Add Main Report
            $pdfPath = $reportGenerator->generateForSingleLeak($this->leak);
            $zip->addFile(storage_path("app/public/{$pdfPath}"), "REPORT_INCIDENT.pdf");

            // 2. Add screenshots
            foreach ($this->leak->snapshots as $index => $snapshot) {
                $imagePath = storage_path("app/public/{$snapshot->path}");
                if (file_exists($imagePath)) {
                    $zip->addFile($imagePath, "SCREENSHOTS/capture_{$index}.png");
                    $zip->setEncryptionName("SCREENSHOTS/capture_{$index}.png", ZipArchive::EM_AES_256, $pwd);
                }
            }

            // 3. Add Raw Data
            $zip->addFromString("RAW/leak_content.txt", $this->leak->content);
            $zip->setEncryptionName("RAW/leak_content.txt", ZipArchive::EM_AES_256, $pwd);

            $zip->addFromString("PASSWORD.txt", "This archive is protected with password: {$pwd}");

            $zip->close();
        }

        // Upload to S3 if configured
        if (config('filesystems.disks.s3.bucket')) {
            $s3Path = "packages/{$team->id}/" . basename($zipFilename);
            Storage::disk('s3')->put($s3Path, file_get_contents($absolutePath));
            $signedUrl = Storage::disk('s3')->temporaryUrl($s3Path, now()->addDays(7));
        } else {
            $signedUrl = Storage::disk('public')->url($zipFilename);
        }

        // Notify Client
        // In a real SaaS, this would send a Magic Link to the portal or an email with the package
        Log::info("Evidence package ready at: {$signedUrl}");
    }
}
