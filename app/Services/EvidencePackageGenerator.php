<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Leak;
use App\Models\LeakAttachment;
use App\Models\LeakSnapshot;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * EvidencePackageGenerator - Generates downloadable evidence packages
 */
class EvidencePackageGenerator
{
    /**
     * Generate an evidence package for a leak.
     * Returns the S3 path to the generated package.
     */
    public function generate(Leak $leak): string
    {
        $tempDir = storage_path('app/temp/evidence/' . $leak->id);
        File::makeDirectory($tempDir, 0755, true, true);

        try {
            // Create README.txt
            $this->createReadme($leak, $tempDir);

            // Create REPORT.txt
            $this->createReport($leak, $tempDir);

            // Create original_post.html
            $this->createOriginalPost($leak, $tempDir);

            // Create extracted_data.json
            $this->createExtractedData($leak, $tempDir);

            // Create ai_analysis.json
            $this->createAiAnalysis($leak, $tempDir);

            // Create screenshots directory and download OCR text
            $this->createScreenshots($leak, $tempDir);

            // Create attachments directory
            $this->createAttachments($leak, $tempDir);

            // Create PASSWORD.txt
            $this->createPasswordFile($tempDir);

            // Create ZIP archive
            $zipPath = $this->createZip($leak, $tempDir);

            // Upload to S3
            $s3Path = $this->uploadToS3($leak, $zipPath);

            // Clean up temp files
            File::deleteDirectory($tempDir);

            return $s3Path;
        } catch (\Exception $e) {
            // Clean up on error
            if (File::exists($tempDir)) {
                File::deleteDirectory($tempDir);
            }
            throw $e;
        }
    }

    /**
     * Create README.txt
     */
    protected function createReadme(Leak $leak, string $tempDir): void
    {
        $content = <<<TEXT
DARKEXPOSURE EVIDENCE PACKAGE
=============================

Leak ID: {$leak->id}
Generated: {$leak->discovered_at}
Risk Score: {$leak->risk_score}/100

WARNING: This package contains potentially sensitive data discovered from
dark web sources. Handle with appropriate care and comply with all
applicable laws and regulations regarding data handling.

PACKAGE CONTENTS:
----------------
- README.txt (this file)
- REPORT.txt (full text report)
- original_post.html (styled HTML of the original post)
- extracted_data.json (extracted data in JSON format)
- ai_analysis.json (AI-generated analysis)
- screenshots/ (screenshot images with OCR text)
- attachments/ (files attached to the leak)
- PASSWORD.txt (archive password - read before opening)

PASSWORD PROTECTION:
-------------------
This archive is password protected. The password is: infected
This is to prevent accidental opening and to comply with security best
practices for handling potentially malicious content.

DISCLAIMER:
----------
This evidence was automatically collected from dark web sources. The
authenticity and accuracy of the data cannot be guaranteed. DarkExposure
is not responsible for any damages caused by the use of this data.

For questions, contact your security team.
TEXT;

        File::put($tempDir . '/README.txt', $content);
    }

    /**
     * Create REPORT.txt
     */
    protected function createReport(Leak $leak, string $tempDir): void
    {
        $dataTypes = implode(', ', $leak->ai_summary['data_types'] ?? []);
        $affectedEntities = implode("\n  - ", $leak->ai_summary['affected_entities'] ?? []);
        $recommendedActions = implode("\n  - ", $leak->ai_summary['recommended_actions'] ?? []);

        $content = <<<TEXT
EVIDENCE REPORT - Leak ID: {$leak->id}
=========================================

EXECUTIVE SUMMARY
-----------------
{$leak->ai_summary['executive_summary'] ?? 'No summary available'}

RISK ASSESSMENT
---------------
Risk Level: {$leak->ai_summary['risk_level'] ?? 'Unknown'}
Severity Score: {$leak->ai_summary['severity_score'] ?? 0}/100

DATA TYPES EXPOSED
-----------------
{$dataTypes}

AFFECTED ENTITIES
-----------------
  - {$affectedEntities}

TECHNICAL DETAILS
-----------------
{$leak->ai_summary['technical_details'] ?? 'No technical details available'}

ESTIMATED RECORDS
-----------------
{$leak->ai_summary['estimated_records'] ?? 'Unknown'}

RECOMMENDED ACTIONS
------------------
  - {$recommendedActions}

SOURCE INFORMATION
------------------
Source Forum: {$leak->source_forum}
Source URL: {$leak->source_url ?? 'N/A'}
Author: {$leak->author_username ?? 'Unknown'}
Posted At: {$leak->posted_at ?? 'Unknown'}
Discovered At: {$leak->discovered_at}

EXTRACTED DATA SUMMARY
---------------------
Emails Found: {$leak->extracted_data['emails_count'] ?? 0}
IP Addresses Found: {$leak->extracted_data['ip_addresses_count'] ?? 0}
Domains Found: {$leak->extracted_data['domains_count'] ?? 0}
Bitcoin Addresses: {$leak->extracted_data['bitcoin_addresses_count'] ?? 0}
Credit Cards: {$leak->extracted_data['credit_cards_count'] ?? 0}
Passwords: {$leak->extracted_data['passwords_count'] ?? 0}

CLASSIFICATION: CONFIDENTIAL
Generated: {$leak->discovered_at}
TEXT;

        File::put($tempDir . '/REPORT.txt', $content);
    }

    /**
     * Create original_post.html
     */
    protected function createOriginalPost(Leak $leak, string $tempDir): void
    {
        $content = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{$leak->title}</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #0a0a0a; color: #00ff00; padding: 20px; }
        .header { border-bottom: 1px solid #00ff00; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-size: 24px; font-weight: bold; }
        .meta { color: #888; margin-top: 10px; }
        .content { white-space: pre-wrap; line-height: 1.6; }
        .warning { color: #ff0000; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{$leak->title}</div>
        <div class="meta">
            Source: {$leak->source_forum}<br>
            Author: {$leak->author_username ?? 'Unknown'}<br>
            Posted: {$leak->posted_at ?? 'Unknown'}<br>
            Discovered: {$leak->discovered_at}
        </div>
    </div>
    <div class="warning">WARNING: This content was collected from dark web sources.</div>
    <div class="content">{$leak->content}</div>
</body>
</html>
HTML;

        File::put($tempDir . '/original_post.html', $content);
    }

    /**
     * Create extracted_data.json
     */
    protected function createExtractedData(Leak $leak, string $tempDir): void
    {
        $data = [
            'leak_id' => $leak->id,
            'generated_at' => now()->toIso8601String(),
            'emails' => $leak->extracted_data['emails'] ?? [],
            'ip_addresses' => $leak->extracted_data['ip_addresses'] ?? [],
            'domains' => $leak->extracted_data['domains'] ?? [],
            'bitcoin_addresses' => $leak->extracted_data['bitcoin_addresses'] ?? [],
            'ethereum_addresses' => $leak->extracted_data['ethereum_addresses'] ?? [],
            'phone_numbers' => $leak->extracted_data['phone_numbers'] ?? [],
            'credit_cards_count' => $leak->extracted_data['credit_cards_count'] ?? 0,
            'passwords_count' => $leak->extracted_data['passwords_count'] ?? 0,
        ];

        File::put($tempDir . '/extracted_data.json', json_encode($data, JSON_PRETTY_PRINT));
    }

    /**
     * Create ai_analysis.json
     */
    protected function createAiAnalysis(Leak $leak, string $tempDir): void
    {
        File::put($tempDir . '/ai_analysis.json', json_encode($leak->ai_summary, JSON_PRETTY_PRINT));
    }

    /**
     * Create screenshots directory with OCR text files
     */
    protected function createScreenshots(Leak $leak, string $tempDir): void
    {
        $screenshotsDir = $tempDir . '/screenshots';
        File::makeDirectory($screenshotsDir, 0755, true, true);

        foreach ($leak->snapshots as $snapshot) {
            // Create OCR text file
            $ocrFile = $screenshotsDir . '/' . $snapshot->filename . '_ocr.txt';
            File::put($ocrFile, $snapshot->ocr_text ?? 'No OCR text available');
        }
    }

    /**
     * Create attachments directory
     */
    protected function createAttachments(Leak $leak, string $tempDir): void
    {
        $attachmentsDir = $tempDir . '/attachments';
        File::makeDirectory($attachmentsDir, 0755, true, true);

        foreach ($leak->attachments as $attachment) {
            if (!$attachment->is_safe) {
                // Create warning file instead of downloading malware
                File::put(
                    $attachmentsDir . '/WARNING_' . $attachment->original_filename . '.txt',
                    "This file was flagged as potentially malicious and was not included.\n\nScan result: " . json_encode($attachment->malware_scan_result)
                );
            }
        }
    }

    /**
     * Create PASSWORD.txt
     */
    protected function createPasswordFile(string $tempDir): void
    {
        File::put($tempDir . '/PASSWORD.txt', "This archive is protected with password: infected\n");
    }

    /**
     * Create ZIP archive
     */
    protected function createZip(Leak $leak, string $tempDir): string
    {
        $zipPath = $tempDir . '/evidence_package.zip';
        
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        
        // Add all files from temp directory
        $files = File::allFiles($tempDir);
        foreach ($files as $file) {
            if ($file->getFilename() !== 'evidence_package.zip') {
                $zip->addFile($file->getPathname(), $file->getRelativePathname());
            }
        }
        
        $zip->setPassword('infected');
        $zip->close();
        
        return $zipPath;
    }

    /**
     * Upload ZIP to S3
     */
    protected function uploadToS3(Leak $leak, string $zipPath): string
    {
        $s3Path = 'evidence_packages/' . $leak->id . '_' . Str::random(8) . '.zip';
        
        Storage::disk('s3')->put($s3Path, file_get_contents($zipPath));
        
        return $s3Path;
    }
}
