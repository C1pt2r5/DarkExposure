<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerClient;
use App\Models\Leak;
use App\Models\Target;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PartnerController extends Controller
{
    /**
     * Get partner profile
     */
    public function profile(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        return response()->json([
            'data' => $partner,
            'stats' => [
                'total_clients' => $partner->clients()->count(),
                'active_clients' => $partner->clients()->where('status', 'active')->count(),
                'total_revenue' => $partner->total_revenue,
                'commission_rate' => $partner->commission_rate,
            ],
        ]);
    }

    /**
     * List partner clients
     */
    public function clients(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $clients = $partner->clients()
            ->with(['team'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return response()->json($clients);
    }

    /**
     * Create new client under partner
     */
    public function createClient(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'plan' => 'required|string|in:starter,professional,enterprise',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'custom_pricing' => 'nullable|array',
        ]);

        // Create client
        $client = $partner->clients()->create([
            'company_name' => $validated['company_name'],
            'contact_name' => $validated['contact_name'],
            'email' => $validated['email'],
            'plan' => $validated['plan'],
            'discount_percent' => $validated['discount_percent'] ?? $partner->default_discount,
            'custom_pricing' => $validated['custom_pricing'] ?? null,
            'status' => 'pending',
            'api_key' => Str::random(32),
        ]);

        return response()->json([
            'message' => 'Client created successfully',
            'data' => $client,
        ], 201);
    }

    /**
     * Get partner client details
     */
    public function getClient(Request $request, string $clientId): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $client = $partner->clients()->with(['team', 'usage'])->findOrFail($clientId);

        return response()->json([
            'data' => $client,
        ]);
    }

    /**
     * Get partner API credentials
     */
    public function apiCredentials(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        return response()->json([
            'api_key' => $partner->api_key,
            'api_secret' => $partner->api_secret,
            'webhook_url' => route('api.v1.partner.webhook', $partner->id),
            'endpoints' => [
                'list_clients' => route('api.v1.partner.clients'),
                'create_client' => route('api.v1.partner.clients.create'),
                'get_client' => route('api.v1.partner.clients.show', ['clientId' => ':id']),
                'client_usage' => route('api.v1.partner.clients.usage', ['clientId' => ':id']),
            ],
        ]);
    }

    /**
     * Get client usage statistics
     */
    public function clientUsage(Request $request, string $clientId): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $client = $partner->clients()->findOrFail($clientId);

        $usage = [
            'api_calls' => [
                'current' => $client->api_calls_current ?? 0,
                'limit' => $client->api_calls_limit ?? 1000,
                'percent_used' => ($client->api_calls_current ?? 0) / ($client->api_calls_limit ?? 1000) * 100,
            ],
            'targets' => [
                'current' => Target::where('team_id', $client->team_id)->count(),
                'limit' => $client->targets_limit ?? 10,
            ],
            'leaks' => [
                'total' => Leak::where('team_id', $client->team_id)->count(),
                'critical' => Leak::where('team_id', $client->team_id)
                    ->where('severity', 'critical')
                    ->count(),
            ],
            'billing' => [
                'current_plan' => $client->plan,
                'monthly_cost' => $client->monthly_cost,
                'next_billing_date' => $client->next_billing_date?->toISOString(),
            ],
        ];

        return response()->json([
            'data' => $usage,
        ]);
    }

    /**
     * Handle partner webhook
     */
    public function handleWebhook(Request $request, string $partnerId): JsonResponse
    {
        $partner = Partner::where('id', $partnerId)
            ->where('is_active', true)
            ->firstOrFail();

        // Validate signature
        $signature = $request->header('X-Partner-Signature');
        $expectedSignature = hash_hmac('sha256', $request->getContent(), $partner->webhook_secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'error' => 'Invalid signature',
            ], 401);
        }

        $event = $request->input('event');
        $data = $request->input('data');

        // Process webhook
        switch ($event) {
            case 'client.provisioned':
                // Handle client provisioned
                break;
            case 'client.suspended':
                // Handle client suspended
                break;
            case 'client.cancelled':
                // Handle client cancelled
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook processed',
        ]);
    }

    /**
     * Generate partner invoice
     */
    public function generateInvoice(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $validated = $request->validate([
            'period_start' => 'required|date',
            'period_end' => 'required|date',
        ]);

        // Generate invoice logic
        $invoice = [
            'id' => Str::uuid()->toString(),
            'partner_id' => $partner->id,
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'status' => 'generated',
            'items' => [],
            'total' => 0,
        ];

        return response()->json([
            'message' => 'Invoice generated',
            'data' => $invoice,
        ], 201);
    }

    /**
     * Get partner resources/white-label settings
     */
    public function whiteLabelSettings(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        return response()->json([
            'data' => [
                'brand_name' => $partner->brand_name,
                'logo_url' => $partner->logo_url,
                'primary_color' => $partner->primary_color,
                'custom_domain' => $partner->custom_domain,
                'support_email' => $partner->support_email,
                'terms_url' => $partner->terms_url,
                'privacy_url' => $partner->privacy_url,
            ],
        ]);
    }

    /**
     * Update white-label settings
     */
    public function updateWhiteLabel(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        if (!$partner) {
            return response()->json([
                'error' => 'Not a partner account',
            ], 403);
        }

        $validated = $request->validate([
            'brand_name' => 'nullable|string|max:100',
            'logo_url' => 'nullable|url|max:500',
            'primary_color' => 'nullable|string|max:7',
            'custom_domain' => 'nullable|string|max:255',
            'support_email' => 'nullable|email|max:255',
            'terms_url' => 'nullable|url|max:500',
            'privacy_url' => 'nullable|url|max:500',
        ]);

        $partner->update($validated);

        return response()->json([
            'message' => 'White-label settings updated',
            'data' => $partner->fresh(),
        ]);
    }
}