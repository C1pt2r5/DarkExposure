<?php

namespace App\Services;

use App\Models\Team;
use App\Models\Leak;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Illuminate\Support\Str;
use App\Services\ThreatIntelService;

class LeakReportGenerator
{
    /**
     * Generate a full report for a team for a specific period.
     */
    public function generate(Team $team, int $days = 30): string
    {
        $leaks = $team->leaks()
            ->where('discovered_at', '>=', now()->subDays($days))
            ->orderByDesc('risk_score')
            ->get();

        $topLeaks = $leaks->take(5);

        // Calculate average risk score
        $avgRisk = $leaks->avg('risk_score') ?? 0;

        // Group leaks by day for charting
        $timelineData = $leaks->groupBy(fn($leak) => $leak->discovered_at->format('Y-m-d'))
            ->map(fn($group) => $group->count());

        // Prepare PDF data
        $data = [
            'team' => $team,
            'period' => $days,
            'leaks' => $leaks,
            'topLeaks' => $topLeaks,
            'avgRisk' => $avgRisk,
            'timelineData' => $timelineData,
            'reportId' => 'DE-' . strtoupper(Str::random(8)),
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ];

        // Generate PDF
        $pdf = Pdf::loadView('reports.leak-report', $data);

        $filename = "reports/{$team->id}/Leak_Report_" . now()->format('Ymd') . ".pdf";
        Storage::disk('public')->put($filename, $pdf->output());

        return $filename;
    }

    /**
     * Generate a professional incident report for a single leak.
     */
    public function generateForSingleLeak(Leak $leak): string
    {
        $team = $leak->team;
        // Include intel tags if available or compute them
        $intelTags = [];
        try {
            $intel = new ThreatIntelService();
            $intelTags = $intel->analyze($leak);
        } catch (\Throwable $e) {
            // ignore
        }

        $data = [
            'team' => $team,
            'leak' => $leak->load(['snapshots', 'target']),
            'intelTags' => $intelTags,
            'reportId' => 'INCIDENT-' . strtoupper(Str::random(8)),
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ];

        $pdf = Pdf::loadView('reports.leak-incident', $data);
        $filename = "reports/{$team->id}/Incident_Report_{$leak->id}.pdf";
        Storage::disk('public')->put($filename, $pdf->output());

        return $filename;
    }

    /**
     * Generate a ZIP archive containing all evidence (screenshots & raw data).
     */
    public function generateEvidencePackage(Team $team, int $days = 30): string
    {
        $leaks = $team->leaks()
            ->where('discovered_at', '>=', now()->subDays($days))
            ->with(['snapshots'])
            ->get();

        $zip = new ZipArchive();
        $zipFilename = "evidence/{$team->id}/Evidence_Package_" . now()->format('Ymd') . ".zip";
        $absolutePath = storage_path("app/public/{$zipFilename}");

        if (!isset(pathinfo($absolutePath)['dirname'])) {
            mkdir(pathinfo($absolutePath)['dirname'], 0755, true);
        }

        if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($leaks as $leak) {
                // Add screenshots
                foreach ($leak->snapshots as $index => $snapshot) {
                    $imagePath = storage_path("app/public/{$snapshot->path}");
                    if (file_exists($imagePath)) {
                        $zip->addFile($imagePath, "leak_{$leak->id}/screenshot_{$index}.png");
                    }
                }

                // Add raw content as text file
                $zip->addFromString("leak_{$leak->id}/content_raw.txt", $leak->content ?? 'No content');

                // Add metadata as JSON
                $zip->addFromString("leak_{$leak->id}/metadata.json", json_encode([
                    'id' => $leak->id,
                    'title' => $leak->title,
                    'url' => $leak->source_url,
                    'risk_score' => $leak->risk_score,
                    'discovered_at' => $leak->discovered_at,
                ], JSON_PRETTY_PRINT));
            }
            $zip->close();
        }

        return $zipFilename;
    }
}
