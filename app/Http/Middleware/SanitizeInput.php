<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanitize Input Middleware
 * 
 * Recursively sanitizes all input data using HTML Purifier
 * Prevents XSS attacks through form submissions
 */
class SanitizeInput
{
    /**
     * Fields that should not be sanitized (rich text, code, etc.)
     */
    protected array $skipSanitization = [
        'content',
        'body',
        'description',
        'markdown',
        'html',
        'code',
        'script',
        'notes',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip sanitization for safe methods
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        // Sanitize all input data
        $sanitized = $this->sanitizeRecursive($request->all());
        $request->replace($sanitized);

        return $next($request);
    }

    /**
     * Recursively sanitize array data
     */
    protected function sanitizeRecursive(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            // Skip sanitization for specific fields
            if ($this->shouldSkipSanitization($key)) {
                $sanitized[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeRecursive($value);
            } else {
                $sanitized[$key] = $this->sanitize($value);
            }
        }

        return $sanitized;
    }

    /**
     * Check if field should skip sanitization
     */
    protected function shouldSkipSanitization(string $key): bool
    {
        return in_array(strtolower($key), $this->skipSanitization, true);
    }

    /**
     * Sanitize a single value
     */
    protected function sanitize(mixed $value): mixed
    {
        if (is_null($value) || is_numeric($value) || is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return $this->sanitizeString($value);
        }

        return $value;
    }

    /**
     * Sanitize a string value
     */
    protected function sanitizeString(string $value): string
    {
        // Remove null bytes
        $value = str_replace("\0", '', $value);

        // Remove control characters except newlines and tabs
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);

        // Trim whitespace
        $value = trim($value);

        // Strip tags for non-rich content
        $value = strip_tags($value);

        // Convert special characters to HTML entities
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);

        return $value;
    }

    /**
     * Strip dangerous tags and attributes
     */
    public static function stripDangerousTags(string $content): string
    {
        // Remove script tags and their content
        $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);

        // Remove style tags and their content
        $content = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $content);

        // Remove event handlers (onclick, onload, etc.)
        $content = preg_replace('/\s*on\w+\s*=\s*["\'][^"\']*["\']/i', '', $content);

        // Remove javascript: URLs
        $content = preg_replace('/javascript\s*:/i', '', $content);

        // Remove data: URLs (can contain malicious content)
        $content = preg_replace('/data\s*:/i', '', $content);

        // Remove vbscript: URLs
        $content = preg_replace('/vbscript\s*:/i', '', $content);

        return $content;
    }

    /**
     * Sanitize HTML content with allowed tags
     */
    public static function sanitizeHtml(string $content, array $allowedTags = []): string
    {
        if (empty($allowedTags)) {
            $allowedTags = [
                'p', 'br', 'strong', 'em', 'u', 's',
                'ul', 'ol', 'li',
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
                'a', 'blockquote', 'code', 'pre',
            ];
        }

        $allowedTagsString = '<' . implode('><', $allowedTags) . '>';
        
        // First strip dangerous tags
        $content = self::stripDangerousTags($content);
        
        // Then strip all tags except allowed ones
        $content = strip_tags($content, $allowedTagsString);

        // Remove dangerous attributes
        $content = preg_replace('/(<[^>]+)\s*on\w+\s*=\s*["\'][^"\']*["\']/i', '$1', $content);
        $content = preg_replace('/(<[^>]+)\s*href\s*=\s*["\']?\s*javascript:[^"\']*["\']?/i', '$1', $content);

        return $content;
    }

    /**
     * Sanitize URL
     */
    public static function sanitizeUrl(string $url): string
    {
        // Remove whitespace
        $url = trim($url);

        // Check for dangerous protocols
        $dangerousProtocols = [
            'javascript:',
            'vbscript:',
            'data:text/html',
            'data:application',
        ];

        $urlLower = strtolower($url);
        foreach ($dangerousProtocols as $protocol) {
            if (str_starts_with($urlLower, $protocol)) {
                return '';
            }
        }

        // Only allow safe protocols
        $safeProtocols = ['http://', 'https://', 'mailto:', 'tel:', 'ftp://', 'sftp://'];
        $isSafe = false;
        
        foreach ($safeProtocols as $protocol) {
            if (str_starts_with($urlLower, $protocol)) {
                $isSafe = true;
                break;
            }
        }

        // Allow relative URLs
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            $isSafe = true;
        }

        // Allow protocol-relative URLs
        if (str_starts_with($url, '//')) {
            $isSafe = true;
        }

        // If no protocol specified, assume http
        if (!$isSafe && !str_contains($url, ':')) {
            $url = 'https://' . $url;
            $isSafe = true;
        }

        return $isSafe ? filter_var($url, FILTER_SANITIZE_URL) ?: '' : '';
    }

    /**
     * Sanitize filename
     */
    public static function sanitizeFilename(string $filename): string
    {
        // Remove path separators
        $filename = str_replace(['/', '\\'], '', $filename);

        // Remove null bytes
        $filename = str_replace("\0", '', $filename);

        // Remove control characters
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename);

        // Remove potentially dangerous characters
        $filename = preg_replace('/[<>:"|?*]/', '', $filename);

        // Remove leading dots (hidden files)
        $filename = ltrim($filename, '.');

        // Limit length
        $filename = substr($filename, 0, 255);

        return $filename;
    }

    /**
     * Sanitize JSON input
     */
    public static function sanitizeJson(string $json): ?array
    {
        // Decode JSON
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        // Recursively sanitize
        $instance = new self();
        return $instance->sanitizeRecursive($data);
    }

    /**
     * Escape output for different contexts
     */
    public static function escapeForContext(string $value, string $context): string
    {
        return match ($context) {
            'html' => htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'html_attr' => htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'javascript' => json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            'css' => preg_replace('/[^a-zA-Z0-9_-]/', '', $value),
            'url' => rawurlencode($value),
            'sql' => addslashes($value), // Should use prepared statements instead
            default => htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        };
    }
}