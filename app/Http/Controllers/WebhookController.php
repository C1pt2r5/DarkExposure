<?php

namespace App\Http\Controllers;

use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class WebhookController extends Controller
{
    /**
     * Show webhooks list
     */
    public function index(): View
    {
        $webhooks = Auth::user()->team->webhooks()->get();

        return view('portal.webhooks.index', [
            'webhooks' => $webhooks,
        ]);
    }

    /**
     * Show create webhook form
     */
    public function create(): View
    {
        return view('portal.webhooks.create', [
            'availableEvents' => $this->getAvailableEvents(),
        ]);
    }

    /**
     * Store a new webhook
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|url|max:2048',
            'events' => 'required|array|min:1',
            'events.*' => 'string|in:' . implode(',', array_keys($this->getAvailableEvents())),
            'is_active' => 'boolean',
            'headers' => 'nullable|json',
            'retry_count' => 'integer|min:0|max:10',
            'timeout' => 'integer|min:1|max:300',
        ]);

        $validated['team_id'] = Auth::user()->team_id;
        $validated['secret'] = Webhook::generateSecret();
        $validated['headers'] = $validated['headers'] ? json_decode($validated['headers'], true) : [];

        Webhook::create($validated);

        return redirect()->route('webhooks.index')->with('success', 'Webhook created successfully.');
    }

    /**
     * Show edit webhook form
     */
    public function edit(Webhook $webhook): View
    {
        $this->authorize('update', $webhook);

        return view('portal.webhooks.edit', [
            'webhook' => $webhook,
            'availableEvents' => $this->getAvailableEvents(),
        ]);
    }

    /**
     * Update a webhook
     */
    public function update(Request $request, Webhook $webhook)
    {
        $this->authorize('update', $webhook);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|url|max:2048',
            'events' => 'required|array|min:1',
            'is_active' => 'boolean',
            'headers' => 'nullable|json',
            'retry_count' => 'integer|min:0|max:10',
            'timeout' => 'integer|min:1|max:300',
        ]);

        $validated['headers'] = $validated['headers'] ? json_decode($validated['headers'], true) : [];

        $webhook->update($validated);

        return redirect()->route('webhooks.index')->with('success', 'Webhook updated successfully.');
    }

    /**
     * Delete a webhook
     */
    public function destroy(Webhook $webhook)
    {
        $this->authorize('delete', $webhook);

        $webhook->delete();

        return redirect()->route('webhooks.index')->with('success', 'Webhook deleted successfully.');
    }

    /**
     * Show webhook deliveries
     */
    public function deliveries(Webhook $webhook): View
    {
        $this->authorize('view', $webhook);

        $deliveries = $webhook->deliveries()->latest()->paginate(20);

        return view('portal.webhooks.deliveries', [
            'webhook' => $webhook,
            'deliveries' => $deliveries,
        ]);
    }

    /**
     * Test webhook by sending a test payload
     */
    public function test(Webhook $webhook)
    {
        $this->authorize('update', $webhook);

        $payload = [
            'event' => 'test',
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'message' => 'This is a test webhook delivery',
            ],
        ];

        try {
            $response = \Illuminate\Support\Facades\Http::timeout($webhook->timeout)
                ->retry(1, 100)
                ->post($webhook->url, $payload, [
                    'X-Webhook-Signature' => 'sha256=' . $webhook->getSignature(json_encode($payload)),
                    'X-Webhook-Event' => 'test',
                    ...$webhook->headers ?? [],
                ]);

            WebhookDelivery::create([
                'webhook_id' => $webhook->id,
                'event' => 'test',
                'payload' => $payload,
                'response_status' => $response->status(),
                'response_body' => $response->json(),
                'completed_at' => now(),
            ]);

            return redirect()->back()->with('success', 'Test webhook sent successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to send test webhook: ' . $e->getMessage());
        }
    }

    /**
     * Get available webhook events
     */
    private function getAvailableEvents(): array
    {
        return [
            'leak.detected' => 'Leak Detected',
            'leak.updated' => 'Leak Updated',
            'leak.resolved' => 'Leak Resolved',
            'target.created' => 'Target Created',
            'target.updated' => 'Target Updated',
            'alert.triggered' => 'Alert Triggered',
            'report.generated' => 'Report Generated',
        ];
    }
}
