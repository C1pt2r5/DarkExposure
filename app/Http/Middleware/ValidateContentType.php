<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validate Content Type Middleware
 * 
 * Validates Content-Type headers to prevent:
 * - Content-type sniffing attacks
 * - Invalid MIME type submissions
 * - Forceful browsing attacks
 */
class ValidateContentType
{
    /**
     * Allowed content types for POST/PUT/PATCH requests
     */
    protected array $allowedContentTypes = [
        'application/json',
        'application/x-www-form-urlencoded',
        'multipart/form-data',
    ];

    /**
     * Routes exempt from content type validation
     */
    protected array $except = [
        'webhook/*',
        'stripe/*',
        'health',
        'health/*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only validate for state-changing methods
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        // Skip exempt routes
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        // Validate Content-Type header
        $contentType = $request->header('Content-Type');

        if (!$contentType) {
            return $this->invalidContentTypeResponse($request, 'Content-Type header is required');
        }

        // Parse content type (remove charset, boundary, etc.)
        $mimeType = $this->parseMimeType($contentType);

        if (!$this->isValidContentType($mimeType)) {
            return $this->invalidContentTypeResponse($request, "Invalid Content-Type: {$mimeType}");
        }

        // Validate content matches declared type
        if (!$this->contentMatchesType($request, $mimeType)) {
            return $this->invalidContentTypeResponse($request, 'Content does not match declared Content-Type');
        }

        $response = $next($request);

        // Set X-Content-Type-Options header on response
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * Check if route should skip validation
     */
    protected function shouldSkip(Request $request): bool
    {
        foreach ($this->except as $except) {
            if ($request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse MIME type from Content-Type header
     */
    protected function parseMimeType(string $contentType): string
    {
        $parts = explode(';', $contentType);
        return strtolower(trim($parts[0]));
    }

    /**
     * Check if content type is valid
     */
    protected function isValidContentType(string $mimeType): bool
    {
        return in_array($mimeType, $this->allowedContentTypes, true);
    }

    /**
     * Validate that content matches declared type
     */
    protected function contentMatchesType(Request $request, string $mimeType): bool
    {
        $content = $request->getContent();

        if (empty($content)) {
            return true; // Empty content is allowed
        }

        switch ($mimeType) {
            case 'application/json':
                return $this->isValidJson($content);

            case 'application/x-www-form-urlencoded':
                return $this->isValidFormData($content);

            case 'multipart/form-data':
                return true; // PHP handles this automatically

            default:
                return true;
        }
    }

    /**
     * Check if content is valid JSON
     */
    protected function isValidJson(string $content): bool
    {
        if (empty(trim($content))) {
            return true;
        }

        json_decode($content);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Check if content is valid form data
     */
    protected function isValidFormData(string $content): bool
    {
        if (empty(trim($content))) {
            return true;
        }

        // Parse the string as form data
        parse_str($content, $result);

        // Check if parsing succeeded
        return !empty($result) || empty(trim($content));
    }

    /**
     * Return invalid content type response
     */
    protected function invalidContentTypeResponse(Request $request, string $message): Response
    {
        LogSecurityEvent::log('security.invalid_content_type', [
            'content_type' => $request->header('Content-Type'),
            'message' => $message,
            'path' => $request->path(),
        ], 'warning', 'security');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Invalid Content-Type',
                'message' => $message,
                'allowed_types' => $this->allowedContentTypes,
            ], 415);
        }

        return response()->view('errors.415', [
            'message' => $message,
        ], 415);
    }

    /**
     * Add allowed content type
     */
    public static function addAllowedContentType(string $mimeType): void
    {
        $instance = new self();
        $instance->allowedContentTypes[] = strtolower($mimeType);
    }

    /**
     * Validate file upload MIME type
     */
    public static function validateFileMimeType(
        \Illuminate\Http\UploadedFile $file,
        array $allowedMimes
    ): bool {
        $mimeType = $file->getMimeType();

        if (!$mimeType) {
            return false;
        }

        return in_array(strtolower($mimeType), array_map('strtolower', $allowedMimes), true);
    }

    /**
     * Validate file extension
     */
    public static function validateFileExtension(
        \Illuminate\Http\UploadedFile $file,
        array $allowedExtensions
    ): bool {
        $extension = $file->getClientOriginalExtension();

        if (!$extension) {
            return false;
        }

        return in_array(strtolower($extension), array_map('strtolower', $allowedExtensions), true);
    }

    /**
     * Get file's actual MIME type from magic bytes
     */
    public static function getActualMimeType(string $filePath): ?string
    {
        if (!file_exists($filePath)) {
            return null;
        }

        // Check using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        return $mimeType ?: null;
    }

    /**
     * Validate file content matches extension
     */
    public static function fileContentMatchesExtension(
        \Illuminate\Http\UploadedFile $file
    ): bool {
        $extension = strtolower($file->getClientOriginalExtension());
        $actualMime = self::getActualMimeType($file->getRealPath());

        if (!$actualMime) {
            return false;
        }

        // Map extensions to expected MIME types
        $extensionMimeMap = config('security.file_upload.mime_type_map', [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'pdf' => ['application/pdf'],
            'csv' => ['text/csv', 'text/plain', 'application/csv'],
            'txt' => ['text/plain'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
        ]);

        if (!isset($extensionMimeMap[$extension])) {
            return true; // Unknown extension, allow
        }

        return in_array($actualMime, $extensionMimeMap[$extension], true);
    }
}