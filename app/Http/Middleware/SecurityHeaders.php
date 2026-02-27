<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security Headers Middleware
 * 
 * Implements comprehensive security headers for SOC2, GDPR, ISO 27001 compliance
 * Includes CSP, HSTS, X-Frame-Options, and all OWASP recommended headers
 * 
 * @see https://owasp.org/www-project-secure-headers/
 */
class SecurityHeaders
{
    /**
     * Security headers to apply to all responses
     */
    protected array $securityHeaders = [];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Generate nonce for inline scripts (if needed)
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        // Apply security headers
        $this->applyContentSecurityPolicy($response, $nonce);
        $this->applyStrictTransportSecurity($response);
        $this->applyFrameOptions($response);
        $this->applyContentTypeOptions($response);
        $this->applyXSSProtection($response);
        $this->applyReferrerPolicy($response);
        $this->applyPermissionsPolicy($response);
        $this->applyCrossOriginPolicies($response);
        $this->applyCacheControl($response);

        // Add Onion-Location header for Tor hidden service
        $this->applyOnionLocation($response);

        return $response;
    }

    /**
     * Apply Content-Security-Policy header
     */
    protected function applyContentSecurityPolicy(Response $response, string $nonce): void
    {
        $config = config('security.headers.content_security_policy', []);

        if (!($config['enabled'] ?? true)) {
            return;
        }

        $directives = [
            "default-src " . implode(' ', $config['default_src'] ?? ["'none'"]),
            "script-src " . implode(' ', array_merge($config['script_src'] ?? ["'self'"], ["'nonce-{$nonce}'"])),
            "style-src " . implode(' ', array_merge($config['style_src'] ?? ["'self'"], ["'nonce-{$nonce}'"])),
            "img-src " . implode(' ', $config['img_src'] ?? ["'self'", "data:"]),
            "font-src " . implode(' ', $config['font_src'] ?? ["'self'"]),
            "connect-src " . implode(' ', $config['connect_src'] ?? ["'self'"]),
            "frame-src " . implode(' ', $config['frame_src'] ?? ["'none'"]),
            "frame-ancestors " . implode(' ', $config['frame_ancestors'] ?? ["'none'"]),
            "base-uri " . implode(' ', $config['base_uri'] ?? ["'self'"]),
            "form-action " . implode(' ', $config['form_action'] ?? ["'self'"]),
            "object-src 'none'",
            "plugin-types 'none'",
        ];

        // Add upgrade-insecure-requests if enabled
        if ($config['upgrade_insecure_requests'] ?? true) {
            $directives[] = 'upgrade-insecure-requests';
        }

        // Add report-uri if configured
        if (!empty($config['report_uri'])) {
            $directives[] = "report-uri {$config['report_uri']}";
            $directives[] = "report-to csp-endpoint";
            
            // Add Report-To header for CSP reporting
            $reportTo = json_encode([
                'group' => 'csp-endpoint',
                'max_age' => 31536000,
                'endpoints' => [['url' => $config['report_uri']]],
            ]);
            $response->headers->set('Report-To', $reportTo);
        }

        $cspHeader = implode('; ', $directives);

        $headerName = $config['report_only'] ?? false
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        $response->headers->set($headerName, $cspHeader);
    }

    /**
     * Apply Strict-Transport-Security header (HSTS)
     */
    protected function applyStrictTransportSecurity(Response $response): void
    {
        $config = config('security.headers.strict_transport_security', []);

        if (!($config['enabled'] ?? true)) {
            return;
        }

        $hsts = "max-age={$config['max_age']}";

        if ($config['include_subdomains'] ?? true) {
            $hsts .= '; includeSubDomains';
        }

        if ($config['preload'] ?? true) {
            $hsts .= '; preload';
        }

        $response->headers->set('Strict-Transport-Security', $hsts);
    }

    /**
     * Apply X-Frame-Options header
     */
    protected function applyFrameOptions(Response $response): void
    {
        $frameOptions = config('security.headers.x_frame_options', 'DENY');
        $response->headers->set('X-Frame-Options', $frameOptions);
    }

    /**
     * Apply X-Content-Type-Options header
     */
    protected function applyContentTypeOptions(Response $response): void
    {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
    }

    /**
     * Apply X-XSS-Protection header
     * Note: Deprecated in modern browsers but still recommended for legacy support
     */
    protected function applyXSSProtection(Response $response): void
    {
        $xssProtection = config('security.headers.x_xss_protection', '1; mode=block');
        $response->headers->set('X-XSS-Protection', $xssProtection);
    }

    /**
     * Apply Referrer-Policy header
     */
    protected function applyReferrerPolicy(Response $response): void
    {
        $referrerPolicy = config('security.headers.referrer_policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Referrer-Policy', $referrerPolicy);
    }

    /**
     * Apply Permissions-Policy header
     */
    protected function applyPermissionsPolicy(Response $response): void
    {
        $policies = config('security.headers.permissions_policy', []);

        $directives = [];
        foreach ($policies as $directive => $values) {
            if (empty($values)) {
                $directives[] = "{$directive}=()";
            } else {
                $directives[] = "{$directive}=(" . implode(' ', $values) . ")";
            }
        }

        if (!empty($directives)) {
            $response->headers->set('Permissions-Policy', implode(', ', $directives));
        }
    }

    /**
     * Apply Cross-Origin policies
     */
    protected function applyCrossOriginPolicies(Response $response): void
    {
        $crossOrigin = config('security.headers.cross_origin', []);

        if (!empty($crossOrigin['embedder_policy'])) {
            $response->headers->set('Cross-Origin-Embedder-Policy', $crossOrigin['embedder_policy']);
        }

        if (!empty($crossOrigin['opener_policy'])) {
            $response->headers->set('Cross-Origin-Opener-Policy', $crossOrigin['opener_policy']);
        }

        if (!empty($crossOrigin['resource_policy'])) {
            $response->headers->set('Cross-Origin-Resource-Policy', $crossOrigin['resource_policy']);
        }
    }

    /**
     * Apply Cache-Control header for security
     */
    protected function applyCacheControl(Response $response): void
    {
        // Don't override existing cache control if already set
        if ($response->headers->has('Cache-Control')) {
            return;
        }

        // For sensitive pages, prevent caching
        $noCacheRoutes = [
            'login',
            'register',
            'password/*',
            'settings/*',
            'account/*',
            'admin/*',
            'api/*',
        ];

        $path = request()->path();
        $shouldNoCache = false;

        foreach ($noCacheRoutes as $route) {
            if (Str::is($route, $path)) {
                $shouldNoCache = true;
                break;
            }
        }

        if ($shouldNoCache || request()->isSecure()) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
    }

    /**
     * Apply Onion-Location header for Tor hidden service
     */
    protected function applyOnionLocation(Response $response): void
    {
        $onionAddress = env('TOR_HIDDEN_SERVICE_ADDRESS');

        if (!$onionAddress) {
            return;
        }

        // Only add Onion-Location for regular (non-onion) requests
        $host = request()->host();
        
        if (!str_ends_with($host, '.onion')) {
            $onionUrl = "http://{$onionAddress}" . request()->getRequestUri();
            $response->headers->set('Onion-Location', $onionUrl);
        }
    }

    /**
     * Add Clear-Site-Data header (typically used on logout)
     */
    public static function clearSiteData(Response $response, array $types = ['cache', 'cookies', 'storage']): void
    {
        $dataTypes = array_map(fn($type) => '"$type"', $types);
        $response->headers->set('Clear-Site-Data', implode(', ', $dataTypes));
    }
}