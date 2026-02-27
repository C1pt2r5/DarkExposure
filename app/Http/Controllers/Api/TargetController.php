<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Target;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TargetController - API controller for target management
 */
class TargetController extends Controller
{
    /**
     * Get list of targets.
     */
    public function index(Request $request): JsonResponse
    {
        $team = auth()->user()->currentTeam;
        
        $query = Target::where('team_id', $team->id);

        if ($request->has('type')) {
            $query->byType($request->input('type'));
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        $targets = $query->withCount('leaks')
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'data' => $targets->items(),
            'meta' => [
                'current_page' => $targets->currentPage(),
                'total' => $targets->total(),
            ],
        ]);
    }

    /**
     * Create a new target.
     */
    public function store(Request $request): JsonResponse
    {
        $team = auth()->user()->currentTeam;

        // Check domain limit
        if ($team->hasReachedDomainLimit()) {
            return response()->json([
                'error' => 'Domain limit reached',
                'limit' => $team->domain_limit,
                'message' => 'Upgrade your plan to add more targets',
            ], 403);
        }

        $request->validate([
            'type' => 'required|in:domain,email,username,keyword,ip_address,bitcoin_address,phone_number',
            'value' => 'required|string',
        ]);

        $target = Target::create([
            'team_id' => $team->id,
            'type' => $request->input('type'),
            'value' => $request->input('value'),
            'is_active' => true,
        ]);

        return response()->json([
            'data' => $target,
            'message' => 'Target created successfully',
        ], 201);
    }

    /**
     * Get a single target.
     */
    public function show(string $id): JsonResponse
    {
        $team = auth()->user()->currentTeam;
        
        $target = Target::where('team_id', $team->id)
            ->withCount('leaks')
            ->findOrFail($id);

        return response()->json([
            'data' => $target,
        ]);
    }

    /**
     * Update a target.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $team = auth()->user()->currentTeam;
        
        $target = Target::where('team_id', $team->id)->findOrFail($id);

        $request->validate([
            'value' => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $target->update($request->only(['value', 'is_active']));

        return response()->json([
            'data' => $target,
            'message' => 'Target updated successfully',
        ]);
    }

    /**
     * Delete a target.
     */
    public function destroy(string $id): JsonResponse
    {
        $team = auth()->user()->currentTeam;
        
        $target = Target::where('team_id', $team->id)->findOrFail($id);
        
        $target->delete();

        return response()->json([
            'message' => 'Target deleted successfully',
        ]);
    }
}
