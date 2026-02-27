<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TargetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'value' => $this->value,
            'label' => $this->label,
            'is_active' => $this->is_active,
            'is_compromised' => $this->is_compromised,
            'total_mentions' => $this->total_mentions,
            'highest_risk_score' => $this->highest_risk_score,
            'first_seen_at' => $this->first_seen_at?->toISOString(),
            'last_seen_at' => $this->last_seen_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            'links' => [
                'self' => route('api.v1.targets.show', $this->id),
                'leaks' => route('api.v1.targets.leaks', $this->id),
                'keywords' => route('api.v1.targets.keywords', $this->id),
            ],
        ];
    }
}