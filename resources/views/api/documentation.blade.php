@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-4xl">
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-white mb-2">API Documentation</h1>
        <p class="text-gray-400">Complete API reference for DarkExposure</p>
    </div>

    <!-- Authentication -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-6">
        <h2 class="text-2xl font-bold text-white mb-4">Authentication</h2>
        <p class="text-gray-300 mb-4">All API requests require authentication using an API key passed in the header:</p>
        <div class="bg-gray-900 p-4 rounded border border-gray-700 mb-4">
            <code class="text-green-400">Authorization: Bearer YOUR_API_KEY</code>
        </div>
    </div>

    <!-- Leaks Endpoint -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-6">
        <h3 class="text-xl font-bold text-white mb-4">GET /api/v1/leaks/search</h3>
        <p class="text-gray-300 mb-4">Search for detected leaks</p>
        <div class="bg-gray-900 p-4 rounded mb-4">
            <p class="text-gray-400 text-sm mb-2">Query Parameters:</p>
            <ul class="text-gray-300 text-sm space-y-1">
                <li><code class="text-yellow-400">search</code> - Search query string</li>
                <li><code class="text-yellow-400">severity</code> - Filter by severity (critical, high, medium, low)</li>
                <li><code class="text-yellow-400">page</code> - Pagination page number</li>
                <li><code class="text-yellow-400">per_page</code> - Results per page (default: 20)</li>
            </ul>
        </div>
        <div class="bg-gray-900 p-4 rounded">
            <p class="text-gray-400 text-sm mb-2">Example Response:</p>
            <pre class="text-gray-300 text-xs overflow-auto"><code>{
  "data": [
    {
      "id": "uuid",
      "title": "Data Breach Title",
      "severity": "high",
      "status": "open",
      "record_count": 1000,
      "created_at": "2026-02-16T10:00:00Z"
    }
  ],
  "pagination": {
    "total": 100,
    "per_page": 20,
    "current_page": 1
  }
}</code></pre>
        </div>
    </div>

    <!-- Domain Check Endpoint -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-6">
        <h3 class="text-xl font-bold text-white mb-4">GET /api/v1/breached-domains</h3>
        <p class="text-gray-300 mb-4">Check if a domain has been breached</p>
        <div class="bg-gray-900 p-4 rounded mb-4">
            <p class="text-gray-400 text-sm mb-2">Query Parameters:</p>
            <ul class="text-gray-300 text-sm space-y-1">
                <li><code class="text-yellow-400">domain</code> - Domain to check (required)</li>
            </ul>
        </div>
    </div>

    <!-- Webhooks -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-6">
        <h2 class="text-2xl font-bold text-white mb-4">Webhooks</h2>
        <p class="text-gray-300 mb-4">Webhooks are automatically sent to your configured endpoints when events occur.</p>
        
        <div class="space-y-4">
            <div>
                <h4 class="font-bold text-white mb-2">Webhook Events</h4>
                <ul class="text-gray-300 text-sm space-y-1">
                    <li><code class="text-yellow-400">leak.detected</code> - New leak detected</li>
                    <li><code class="text-yellow-400">leak.updated</code> - Leak information updated</li>
                    <li><code class="text-yellow-400">leak.resolved</code> - Leak marked as resolved</li>
                    <li><code class="text-yellow-400">alert.triggered</code> - Alert triggered for keyword</li>
                    <li><code class="text-yellow-400">report.generated</code> - Report generated</li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-white mb-2">Webhook Signature Verification</h4>
                <p class="text-gray-300 text-sm mb-2">Each webhook includes a signature in the <code class="text-yellow-400">X-Webhook-Signature</code> header. Verify it using:</p>
                <pre class="bg-gray-900 p-4 rounded text-gray-300 text-xs"><code>signature = HMAC-SHA256(payload, webhook_secret)</code></pre>
            </div>
        </div>
    </div>

    <!-- Rate Limiting -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6 mb-6">
        <h2 class="text-2xl font-bold text-white mb-4">Rate Limiting</h2>
        <p class="text-gray-300">API requests are rate limited to 1000 requests per hour. Rate limit information is included in response headers:</p>
        <ul class="text-gray-300 text-sm space-y-1 mt-4">
            <li><code class="text-yellow-400">X-RateLimit-Limit</code> - Maximum requests per hour</li>
            <li><code class="text-yellow-400">X-RateLimit-Remaining</code> - Remaining requests</li>
            <li><code class="text-yellow-400">X-RateLimit-Reset</code> - Time when limit resets (Unix timestamp)</li>
        </ul>
    </div>

    <!-- Error Handling -->
    <div class="bg-gray-800 rounded-lg border border-gray-700 p-6">
        <h2 class="text-2xl font-bold text-white mb-4">Error Handling</h2>
        <div class="space-y-4">
            <div>
                <h4 class="font-semibold text-white mb-2">Error Response Format</h4>
                <pre class="bg-gray-900 p-4 rounded text-gray-300 text-sm"><code>{
  "error": true,
  "message": "Error description",
  "code": "ERROR_CODE",
  "status": 400
}</code></pre>
            </div>
            <div>
                <h4 class="font-semibold text-white mb-2">Common Status Codes</h4>
                <ul class="text-gray-300 text-sm space-y-1">
                    <li><code class="text-yellow-400">200</code> - Success</li>
                    <li><code class="text-yellow-400">400</code> - Bad Request</li>
                    <li><code class="text-yellow-400">401</code> - Unauthorized</li>
                    <li><code class="text-yellow-400">429</code> - Rate Limited</li>
                    <li><code class="text-yellow-400">500</code> - Server Error</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
