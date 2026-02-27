<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateExportJob;
use App\Models\Export;
use App\Models\Leak;
use App\Models\Target;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExportController extends Controller
{
    /**
     * List all exports for the current team
     */
    public function index(Request $request): JsonResource
    {
        $exports = Export::where('team_id', $request->user()->current_team_id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return JsonResource::collection($exports);
    }

    /**
     * Create a new export
     */
    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string|in:leaks,targets,alerts,evidence,all',
            'format' => 'required|string|in:json,csv,xml,pdf,excel',
            'filters' => 'nullable|array',
            'filters.date_from' => 'nullable|date',
            'filters.date_to' => 'nullable|date',
            'filters.status' => 'nullable|string',
            'filters.severity' => 'nullable|array',
            'filters.target_id' => 'nullable|uuid',
            'include_evidence' => 'nullable|boolean',
            'include_snapshots' => 'nullable|boolean',
            'notify_on_complete' => 'nullable|boolean',
        ]);

        $export = Export::create([
            'id' => Str::uuid()->toString(),
            'team_id' => $request->user()->current_team_id,
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'format' => $validated['format'],
            'filters' => $validated['filters'] ?? [],
            'status' => 'pending',
            'notify_on_complete' => $validated['notify_on_complete'] ?? true,
        ]);

        // Dispatch export job
        dispatch(new GenerateExportJob($export->id));

        return response()->json([
            'message' => 'Export created successfully',
            'data' => $export,
        ], 202);
    }

    /**
     * Show a specific export
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $export = Export::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'data' => $export,
        ]);
    }

    /**
     * Download an export
     */
    public function download(Request $request, string $id): JsonResponse
    {
        $export = Export::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->where('status', 'completed')
            ->firstOrFail();

        if (!$export->file_path || !Storage::exists($export->file_path)) {
            return response()->json([
                'message' => 'Export file not found',
            ], 404);
        }

        // Generate signed URL for download
        $url = Storage::temporaryUrl(
            $export->file_path,
            now()->addHours(24)
        );

        return response()->json([
            'download_url' => $url,
            'expires_at' => now()->addHours(24)->toISOString(),
            'file_size' => Storage::size($export->file_path),
            'file_name' => $export->file_name,
        ]);
    }

    /**
     * Delete an export
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $export = Export::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        // Delete file if exists
        if ($export->file_path && Storage::exists($export->file_path)) {
            Storage::delete($export->file_path);
        }

        $export->delete();

        return response()->json([
            'message' => 'Export deleted successfully',
        ]);
    }

    /**
     * Quick export leaks
     */
    public function quickExportLeaks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'format' => 'required|string|in:json,csv',
            'leak_ids' => 'nullable|array',
            'leak_ids.*' => 'uuid',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $query = Leak::where('team_id', $request->user()->current_team_id);

        if (!empty($validated['leak_ids'])) {
            $query->whereIn('id', $validated['leak_ids']);
        }

        if (!empty($validated['date_from'])) {
            $query->where('created_at', '>=', $validated['date_from']);
        }

        if (!empty($validated['date_to'])) {
            $query->where('created_at', '<=', $validated['date_to']);
        }

        $leaks = $query->get();

        switch ($validated['format']) {
            case 'csv':
                return $this->exportToCsv($leaks, 'leaks');
            case 'json':
            default:
                return response()->json([
                    'data' => $leaks,
                    'count' => $leaks->count(),
                    'exported_at' => now()->toISOString(),
                ]);
        }
    }

    /**
     * Quick export targets
     */
    public function quickExportTargets(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'format' => 'required|string|in:json,csv',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'uuid',
        ]);

        $query = Target::where('team_id', $request->user()->current_team_id);

        if (!empty($validated['target_ids'])) {
            $query->whereIn('id', $validated['target_ids']);
        }

        $targets = $query->get();

        switch ($validated['format']) {
            case 'csv':
                return $this->exportToCsv($targets, 'targets');
            case 'json':
            default:
                return response()->json([
                    'data' => $targets,
                    'count' => $targets->count(),
                    'exported_at' => now()->toISOString(),
                ]);
        }
    }

    /**
     * Export to CSV
     */
    protected function exportToCsv($data, string $type): JsonResponse
    {
        $headers = [];
        $rows = [];

        if ($data->isEmpty()) {
            return response()->json([
                'data' => [],
                'count' => 0,
                'exported_at' => now()->toISOString(),
            ]);
        }

        // Get headers from first item
        $firstItem = $data->first()->toArray();
        $headers = array_keys($firstItem);

        // Build rows
        foreach ($data as $item) {
            $rows[] = array_values($item->toArray());
        }

        $csv = implode(',', $headers) . "\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(function ($field) {
                return '"' . str_replace('"', '""', $field ?? '') . '"';
            }, $row)) . "\n";
        }

        return response()->json([
            'data' => $csv,
            'format' => 'csv',
            'count' => $data->count(),
            'exported_at' => now()->toISOString(),
        ]);
    }

    /**
     * Cancel a pending export
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $export = Export::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->whereIn('status', ['pending', 'processing'])
            ->firstOrFail();

        $export->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Export cancelled successfully',
        ]);
    }

    /**
     * Get export templates
     */
    public function templates(): JsonResponse
    {
        return response()->json([
            'templates' => [
                [
                    'id' => 'leaks_summary',
                    'name' => 'Leaks Summary Report',
                    'description' => 'Summary of all leaks with key metrics',
                    'type' => 'leaks',
                    'format' => 'pdf',
                    'fields' => ['title', 'severity', 'status', 'detected_at', 'source'],
                ],
                [
                    'id' => 'full_evidence',
                    'name' => 'Full Evidence Package',
                    'description' => 'Complete evidence package with screenshots',
                    'type' => 'evidence',
                    'format' => 'pdf',
                    'fields' => ['leak', 'screenshots', 'snapshots', 'attachments'],
                ],
                [
                    'id' => 'compliance_report',
                    'name' => 'Compliance Report',
                    'description' => 'GDPR/CCPA compliance report',
                    'type' => 'all',
                    'format' => 'pdf',
                    'fields' => ['leaks', 'targets', 'remediation_actions'],
                ],
                [
                    'id' => 'targets_monitoring',
                    'name' => 'Target Monitoring Report',
                    'description' => 'Status of all monitored targets',
                    'type' => 'targets',
                    'format' => 'excel',
                    'fields' => ['name', 'type', 'status', 'last_checked', 'leaks_found'],
                ],
            ],
        ]);
    }

    /**
     * Schedule recurring export
     */
    public function schedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string|in:leaks,targets,alerts,all',
            'format' => 'required|string|in:json,csv,pdf,excel',
            'schedule' => 'required|string|in:daily,weekly,monthly',
            'email' => 'required|email',
            'filters' => 'nullable|array',
        ]);

        // Store scheduled export configuration
        $schedule = \App\Models\ExportSchedule::create([
            'team_id' => $request->user()->current_team_id,
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'format' => $validated['format'],
            'schedule' => $validated['schedule'],
            'email' => $validated['email'],
            'filters' => $validated['filters'] ?? [],
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Export scheduled successfully',
            'data' => $schedule,
        ], 201);
    }
}