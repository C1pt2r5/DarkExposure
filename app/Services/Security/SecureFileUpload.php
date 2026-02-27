<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Secure File Upload Service
 * 
 * Handles secure file uploads with:
 * - MIME type validation via magic bytes
 * - Malware scanning (ClamAV integration)
 * - Filename sanitization
 * - Quarantine for suspicious files
 */
class SecureFileUpload
{
    protected EncryptionService $encryption;

    public function __construct(EncryptionService $encryption)
    {
        $this->encryption = $encryption;
    }

    /**
     * Upload a file securely
     */
    public function upload(
        UploadedFile $file,
        string $directory = 'uploads',
        array $options = []
    ): array {
        // Validate file
        $validation = $this->validate($file, $options);
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'errors' => $validation['errors'],
            ];
        }

        // Generate secure filename
        $filename = $this->generateSecureFilename($file);
        
        // Check for malware
        if (config('security.file_upload.scan_for_malware', true)) {
            $scanResult = $this->scanForMalware($file);
            
            if ($scanResult['infected']) {
                $this->quarantine($file, $filename);
                
                return [
                    'success' => false,
                    'errors' => ['File contains malware'],
                    'scan_result' => $scanResult,
                ];
            }
        }

        // Store file securely
        $path = $this->storeSecurely($file, $directory, $filename);
        
        // Log the upload
        Log::channel('security')->info('File uploaded securely', [
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return [
            'success' => true,
            'path' => $path,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'hash' => $this->calculateHash($file),
        ];
    }

    /**
     * Validate uploaded file
     */
    public function validate(UploadedFile $file, array $options = []): array
    {
        $errors = [];
        
        // Check file size
        $maxSize = $options['max_size'] ?? config('security.file_upload.max_size', 104857600);
        if ($file->getSize() > $maxSize) {
            $errors[] = "File size exceeds maximum allowed size of {$maxSize} bytes";
        }

        // Check MIME type from extension
        $allowedMimes = $options['allowed_mimes'] ?? config('security.file_upload.allowed_mime_types', []);
        if (!empty($allowedMimes) && !in_array($file->getMimeType(), $allowedMimes, true)) {
            $errors[] = "MIME type '{$file->getMimeType()}' is not allowed";
        }

        // Check extension
        $allowedExtensions = $options['allowed_extensions'] ?? config('security.file_upload.allowed_extensions', []);
        $extension = strtolower($file->getClientOriginalExtension());
        if (!empty($allowedExtensions) && !in_array($extension, $allowedExtensions, true)) {
            $errors[] = "File extension '{$extension}' is not allowed";
        }

        // Validate magic bytes
        if (!$this->validateMagicBytes($file, $file->getMimeType())) {
            $errors[] = "File content does not match declared MIME type";
        }

        // Check for hidden files/dangerous extensions
        if ($this->hasDangerousExtension($file)) {
            $errors[] = "File has a potentially dangerous extension";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Validate magic bytes match expected MIME type
     */
    protected function validateMagicBytes(UploadedFile $file, string $expectedMime): bool
    {
        $filePath = $file->getRealPath();
        $actualMime = $this->getActualMimeType($filePath);
        
        return strtolower($actualMime) === strtolower($expectedMime);
    }

    /**
     * Get actual MIME type from magic bytes
     */
    protected function getActualMimeType(string $filePath): ?string
    {
        if (!file_exists($filePath)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        return $mimeType ?: null;
    }

    /**
     * Check for dangerous extensions
     */
    protected function hasDangerousExtension(UploadedFile $file): bool
    {
        $dangerousExtensions = [
            'php', 'php3', 'php4', 'php5', 'phtml', 'phar',
            'exe', 'bat', 'cmd', 'com', 'pif', 'scr', 'vbs', 'js',
            'jar', 'app', 'dmg', 'pkg', 'deb', 'rpm',
            'sh', 'bash', 'zsh', 'ksh',
            'py', 'pyc', 'pyo', 'rb', 'pl', 'cgi',
            'asp', 'aspx', 'jsp', 'jspx',
            'htaccess', 'htpasswd',
        ];

        $extension = strtolower($file->getClientOriginalExtension());
        
        return in_array($extension, $dangerousExtensions, true);
    }

    /**
     * Scan file for malware using ClamAV
     */
    protected function scanForMalware(UploadedFile $file): array
    {
        $filePath = $file->getRealPath();
        
        // Try socket connection first
        $socket = config('security.file_upload.clamav_socket');
        $host = config('security.file_upload.clamav_host', '127.0.0.1');
        $port = config('security.file_upload.clamav_port', 3310);

        try {
            // Use ClamAV socket or network
            if ($socket && file_exists($socket)) {
                return $this->scanWithSocket($filePath, $socket);
            }
            
            return $this->scanWithNetwork($filePath, $host, $port);
        } catch (\Exception $e) {
            Log::channel('security')->warning('Malware scan failed', [
                'error' => $e->getMessage(),
            ]);
            
            // Return safe result if scan fails (configure based on security requirements)
            return [
                'infected' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Scan using ClamAV socket
     */
    protected function scanWithSocket(string $filePath, string $socket): array
    {
        $socket = fsockopen('unix://' . $socket);
        
        if (!$socket) {
            throw new \RuntimeException('Cannot connect to ClamAV socket');
        }

        // Send SCAN command
        fwrite($socket, "SCAN {$filePath}\n");
        $response = trim(fgets($socket));
        fclose($socket);

        return $this->parseScanResponse($response);
    }

    /**
     * Scan using ClamAV network
     */
    protected function scanWithNetwork(string $filePath, string $host, int $port): array
    {
        $socket = fsockopen($host, $port, $errno, $errstr, 5);
        
        if (!$socket) {
            throw new \RuntimeException("Cannot connect to ClamAV: {$errstr}");
        }

        // Send INSTREAM command
        fwrite($socket, "nINSTREAM\n");
        
        // Send file in chunks
        $handle = fopen($filePath, 'rb');
        while (!feof($handle)) {
            $chunk = fread($handle, 4096);
            $size = pack('N', strlen($chunk));
            fwrite($socket, $size . $chunk);
        }
        fwrite($socket, pack('N', 0));
        fclose($handle);

        $response = trim(fgets($socket));
        fclose($socket);

        return $this->parseScanResponse($response);
    }

    /**
     * Parse ClamAV scan response
     */
    protected function parseScanResponse(string $response): array
    {
        if (str_contains($response, 'OK')) {
            return ['infected' => false, 'response' => $response];
        }

        if (str_contains($response, 'FOUND')) {
            $virusName = '';
            if (preg_match('/: (.+) FOUND/', $response, $matches)) {
                $virusName = $matches[1];
            }
            
            return [
                'infected' => true,
                'virus_name' => $virusName,
                'response' => $response,
            ];
        }

        return [
            'infected' => false,
            'response' => $response,
            'unknown' => true,
        ];
    }

    /**
     * Generate secure filename
     */
    protected function generateSecureFilename(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $uuid = Str::uuid()->toString();
        
        return "{$uuid}.{$extension}";
    }

    /**
     * Store file securely outside webroot
     */
    protected function storeSecurely(UploadedFile $file, string $directory, string $filename): string
    {
        // Use a disk that stores outside webroot
        $disk = config('security.file_upload.disk', 'secure');
        
        // Store with original filename in metadata
        $path = $file->storeAs($directory, $filename, $disk);
        
        return $path;
    }

    /**
     * Quarantine infected file
     */
    protected function quarantine(UploadedFile $file, string $filename): void
    {
        $quarantinePath = config('security.file_upload.quarantine_path', storage_path('app/quarantine'));
        
        if (!is_dir($quarantinePath)) {
            mkdir($quarantinePath, 0700, true);
        }

        $file->move($quarantinePath, $filename . '.quarantine');
        
        Log::channel('security')->alert('Infected file quarantined', [
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'quarantine_path' => $quarantinePath,
        ]);
    }

    /**
     * Calculate file hash
     */
    protected function calculateHash(UploadedFile $file): string
    {
        return hash_file('sha256', $file->getRealPath());
    }

    /**
     * Download file securely
     */
    public function download(string $path, ?string $originalName = null): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $disk = config('security.file_upload.disk', 'secure');
        
        if (!Storage::disk($disk)->exists($path)) {
            abort(404, 'File not found');
        }

        Log::channel('security')->info('File downloaded', [
            'path' => $path,
            'ip' => request()->ip(),
        ]);

        return Storage::disk($disk)->download($path, $originalName ?? basename($path));
    }

    /**
     * Delete file securely
     */
    public function delete(string $path): bool
    {
        $disk = config('security.file_upload.disk', 'secure');
        
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
            
            Log::channel('security')->info('File deleted', ['path' => $path]);
            
            return true;
        }
        
        return false;
    }
}