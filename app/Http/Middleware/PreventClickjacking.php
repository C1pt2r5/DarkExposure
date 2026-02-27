<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevent Clickjacking Middleware
 * 
 * Protects against clickjacking attacks using:
 * - X-Frame-Options header
 * - Content-Security-Policy frame-ancestors directive
 * - Frame busting JavaScript fallback
 */
class PreventClickjacking
{
    /**
     * Routes that can be embedded in frames (if any)
     */
    protected array $embeddableRoutes = [
        // Add routes that can be embedded in iframes
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $mode = 'deny'): Response
    {
        $response = $next($request);

        // Check if route is allowed to be embedded
        if ($this->isEmbeddable($request)) {
            // Allow embedding from same origin only
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            return $response;
        }

        // Apply frame protection based on mode
        $this->applyFrameProtection($response, $mode);

        return $response;
    }

    /**
     * Check if route can be embedded in frames
     */
    protected function isEmbeddable(Request $request): bool
    {
        foreach ($this->embeddableRoutes as $route) {
            if ($request->is($route)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apply frame protection headers
     */
    protected function applyFrameProtection(Response $response, string $mode): void
    {
        // X-Frame-Options header (legacy but still useful)
        $xFrameOptions = match (strtolower($mode)) {
            'sameorigin' => 'SAMEORIGIN',
            'allowfrom' => '', // Requires ALLOW-FROM with URL
            'deny' => 'DENY',
            default => 'DENY',
        };

        if ($xFrameOptions) {
            $response->headers->set('X-Frame-Options', $xFrameOptions);
        }

        // Content-Security-Policy frame-ancestors (modern approach)
        // This is also set by SecurityHeaders middleware, but we set it here for defense in depth
        $csp = $response->headers->get('Content-Security-Policy', '');
        
        if (!str_contains($csp, 'frame-ancestors')) {
            $frameAncestors = match (strtolower($mode)) {
                'sameorigin' => "'self'",
                'deny' => "'none'",
                default => "'none'",
            };

            $cspDirective = "frame-ancestors {$frameAncestors}";
            
            if ($csp) {
                $response->headers->set('Content-Security-Policy', $csp . '; ' . $cspDirective);
            } else {
                $response->headers->set('Content-Security-Policy', $cspDirective);
            }
        }
    }

    /**
     * Generate frame-busting JavaScript (for older browsers)
     */
    public static function getFrameBustingScript(): string
    {
        return <<<'HTML'
<script type="text/javascript">
(function() {
    if (window.self !== window.top) {
        // Page is being framed
        var style = document.createElement('style');
        style.innerHTML = 'body { display: none !important; }';
        document.head.appendChild(style);
        
        // Try to break out of frame
        try {
            window.top.location = window.self.location;
        } catch (e) {
            // Cross-origin restriction, show warning
            document.body.innerHTML = '<div style="padding:20px;font-family:sans-serif;"><h1>Security Warning</h1><p>This page cannot be displayed in a frame for security reasons.</p></div>';
        }
    }
})();
</script>
HTML;
    }

    /**
     * Check if request is from an iframe
     */
    public static function isFramedRequest(Request $request): bool
    {
        // Check Sec-Fetch-Dest header (modern browsers)
        $secFetchDest = $request->header('Sec-Fetch-Dest');
        if ($secFetchDest === 'iframe') {
            return true;
        }

        // Check for frame-related headers
        $secFetchMode = $request->header('Sec-Fetch-Mode');
        if ($secFetchMode === 'nested-navigate') {
            return true;
        }

        // Legacy check using referrer
        $referer = $request->header('Referer');
        if ($referer && !str_starts_with($referer, config('app.url'))) {
            // External referrer might indicate framing
            return true;
        }

        return false;
    }

    /**
     * Generate JavaScript framekiller for HTML head
     */
    public static function framekillerMeta(): string
    {
        return '<meta http-equiv="X-Frame-Options" content="deny">';
    }

    /**
     * Check if response should be protected from framing
     */
    public static function shouldProtect(Request $request, Response $response): bool
    {
        // Always protect HTML responses
        $contentType = $response->headers->get('Content-Type', '');
        
        if (str_contains($contentType, 'text/html')) {
            return true;
        }

        // Protect JSON responses containing sensitive data
        if (str_contains($contentType, 'application/json')) {
            $path = $request->path();
            $sensitivePatterns = [
                'api/user',
                'api/settings',
                'api/account',
                'api/team',
                'api/leaks',
            ];

            foreach ($sensitivePatterns as $pattern) {
                if (str_contains($path, $pattern)) {
                    return true;
                }
            }
        }

        return false;
    }
}