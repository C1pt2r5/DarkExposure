<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\LeakCollection;
use App\Http\Resources\V1\LeakResource;
use App\Models\Leak;
use App\Models\Webhook;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LeakController extends Controller
{
    protected WebhookDispatcher $webhookDispatcher;

    public function __construct(WebhookDispatcher $webhookDispatcher)
    {
        $this->webhookDispatcher = $webhookDispatcher;
    }

    /**
     * List leaks with filtering, sorting, pagination
     * GET /api/v1/leaks
     * 
     * Query params:
     * - filter[risk_score_min] (int, 0-100)
     * - filter[risk_score_max] (int, 0-100)
     * - filter[source_forum] (string)
     * - filter[status] (enum)
     * - filter[discovered_after] (ISO 8601 date)
     * - filter[discovered_before] (ISO 8601 date)
     * - filter[has_credentials] (boolean)
     * - filter[has_database] (boolean)
     * - sort (string, e.g., "-discovered_at,risk_score")
     * - include (string, e.g., "target,snapshots,attachments")
     * - fields[leaks] (sparse fieldsets, e.g., "id,title,risk_score")
     * - page[cursor] (cursor-based pagination)
     * - page[limit] (int, default 20, max 100)
     */
    public function index(Request $request): LeakCollection
    {
        $this->validatePagination($request);

        $query = Leak::query()
            ->where('team_id', $request->user()->currentTeam->id);

        // Apply filters
        $this->applyFilters($query, $request);

        // Apply sorting
        $this->applySorting($query, $request);

        // Apply includes (eager loading)
        if ($request->has('include')) {
            $query->with(explode(',', $request->input('include')));
        }

        // Cursor pagination
        $leaks = $query->cursorPaginate(
            $request->input('page.limit', 20)
        );

        return new LeakCollection($leaks);
    }

    /**
     * Get single leak
     * GET /api/v1/leaks/{id}
     * 
     * Headers:
     * - If-None-Match: "etag-value" (conditional request)
     */
    public function show(Request $request, string $id): LeakResource|JsonResponse
    {
        $leak = Leak::where('team_id', $request->user()->currentTeam->id)
            ->with($request->input('include', []))
            ->findOrFail($id);

        // ETag support
        $etag = md5($leak->updated_at->timestamp);
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304);
        }

        $leak->incrementViewCount();

        return (new LeakResource($leak))
            ->response()
            ->header('ETag', $etag)
            ->header('Cache-Control', 'private, max-age=300');
    }

    /**
     * Update leak status
     * PATCH /api/v1/leaks/{id}
     * 
     * Headers:
     * - Idempotency-Key: "unique-key" (prevent duplicate updates)
     * - If-Match: "etag-value" (optimistic locking)
     */
    public function update(Request $request, string $id): LeakResource|JsonResponse
    {
        $leak = Leak::where('team_id', $request->user()->currentTeam->id)
            ->findOrFail($id);

        // Optimistic locking
        $etag = md5($leak->updated_at->timestamp);
        if ($request->hasHeader('If-Match') && $request->header('If-Match') !== $etag) {
            return response()->json([
                'error' => 'Precondition Failed',
                'message' => 'Resource has been modified by another request',
            ], 412);
        }

        $validated = $request->validate([
            'status' => 'sometimes|in:confirmed,false_positive,remediated',
            'internal_notes' => 'sometimes|string|max:5000',
        ]);

        $leak->update($validated);

        // Dispatch webhook for leak status update
        $this->webhookDispatcher->dispatch('leak.updated', [
            'leak_id' => $leak->id,
            'status' => $leak->status,
            'internal_notes' => $leak->internal_notes,
            'updated_at' => $leak->updated_at->toISOString(),
        ], $request->user()->currentTeam);

        return new LeakResource($leak->fresh());
    }

    /**
     * Batch operations
     * POST /api/v1/leaks/batch
     * 
     * Body:
     * {
     *   "operations": [
     *     {"op": "update", "id": "uuid", "data": {"status": "confirmed"}},
     *     {"op": "delete", "id": "uuid"}
     *   ]
     * }
     */
    public function batch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operations' => 'required|array|max:100',
            'operations.*.op' => 'required|in:update,delete',
            'operations.*.id' => 'required|uuid',
            'operations.*.data' => 'sometimes|array',
        ]);

        $results = [];
        foreach ($validated['operations'] as $operation) {
            try {
                $leak = Leak::where('team_id', $request->user()->currentTeam->id)
                    ->findOrFail($operation['id']);

                match($operation['op']) {
                    'update' => $leak->update($operation['data']),
                    'delete' => $leak->delete(),
                };

                $results[] = ['id' => $operation['id'], 'status' => 'success'];
            } catch (\Exception $e) {
                $results[] = ['id' => $operation['id'], 'status' => 'error', 'message' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results], 200);
    }

    /**
     * Search leaks with full-text search
     * POST /api/v1/leaks/search
     */
    public function search(Request $request): LeakCollection
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2|max:255',
            'page' => 'sometimes|array',
            'page.limit' => 'sometimes|integer|min:1|max:100',
        ]);

        $query = Leak::search($validated['q'])
            ->where('team_id', $request->user()->currentTeam->id);

        $leaks = $query->paginate(
            $request->input('page.limit', 20)
        );

        return new LeakCollection($leaks);
    }

    /**
     * Create evidence package for leak
     * POST /api/v1/leaks/{id}/evidence
     */
    public function createEvidence(Request $request, string $id): JsonResponse
    {
        $leak = Leak::where('team_id', $request->user()->currentTeam->id)
            ->findOrFail($id);

        // Generate evidence package
        $evidencePackage = $leak->generateEvidencePackage();

        // Dispatch webhook for evidence ready
        $this->webhookDispatcher->dispatch('evidence.ready', [
            'leak_id' => $leak->id,
            'evidence_url' => $evidencePackage['download_url'],
            'evidence_size' => $evidencePackage['size'],
            'generated_at' => now()->toISOString(),
        ], $request->user()->currentTeam);

        return response()->json([
            'message' => 'Evidence package created successfully',
            'download_url' => $evidencePackage['download_url'],
            'expires_at' => $evidencePackage['expires_at'],
        ], 201);
    }

    /**
     * Get leak statistics
     * GET /api/v1/leaks/stats
     */
    public function stats(Request $request): JsonResponse
    {
        $team = $request->user()->currentTeam;
        
        $stats = Cache::remember("leak_stats_{$team->id}", now()->addMinutes(5), function () use ($team) {
            return [
                'total_leaks' => Leak::where('team_id', $team->id)->count(),
                'new_leaks' => Leak::where('team_id', $team->id)
                    ->where('status', 'new')
                    ->count(),
                'confirmed_leaks' => Leak::where('team_id', $team->id)
                    ->where('status', 'confirmed')
                    ->count(),
                'false_positives' => Leak::where('team_id', $team->id)
                    ->where('status', 'false_positive')
                    ->count(),
                'remediated_leaks' => Leak::where('team_id', $team->id)
                    ->where('status', 'remediated')
                    ->count(),
                'highest_risk_score' => Leak::where('team_id', $team->id)
                    ->max('risk_score') ?? 0,
                'average_risk_score' => round(Leak::where('team_id', $team->id)
                    ->avg('risk_score') ?? 0, 2),
            ];
        });

        return response()->json($stats);
    }

    /**
     * Apply filters to the query
     */
    private function applyFilters($query, Request $request): void
    {
        if ($request->has('filter.risk_score_min')) {
            $query->where('risk_score', '>=', $request->input('filter.risk_score_min'));
        }
        if ($request->has('filter.risk_score_max')) {
            $query->where('risk_score', '<=', $request->input('filter.risk_score_max'));
        }
        if ($request->has('filter.source_forum')) {
            $query->where('source_forum', $request->input('filter.source_forum'));
        }
        if ($request->has('filter.status')) {
            $query->where('status', $request->input('filter.status'));
        }
        if ($request->has('filter.discovered_after')) {
            $query->where('discovered_at', '>=', $request->input('filter.discovered_after'));
        }
        if ($request->has('filter.discovered_before')) {
            $query->where('discovered_at', '<=', $request->input('filter.discovered_before'));
        }
        if ($request->boolean('filter.has_credentials')) {
            $query->whereJsonContains('risk_factors->credentials->detected', true);
        }
        if ($request->boolean('filter.has_database')) {
            $query->whereJsonContains('risk_factors->database->detected', true);
        }
    }

    /**
     * Apply sorting to the query
     */
    private function applySorting($query, Request $request): void
    {
        if ($request->has('sort')) {
            foreach (explode(',', $request->input('sort')) as $sort) {
                $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
                $field = ltrim($sort, '-');
                $query->orderBy($field, $direction);
            }
        } else {
            $query->latest('discovered_at');
        }
    }

    /**
     * Validate pagination parameters
     */
    private function validatePagination(Request $request): void
    {
        if ($request->has('page.limit')) {
            $limit = $request->input('page.limit');
            if ($limit < 1 || $limit > 100) {
                throw ValidationException::withMessages([
                    'page.limit' => 'Page limit must be between 1 and 100.'
                ]);
            }
        }
    }
}