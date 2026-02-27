<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertLogResource extends JsonResource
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
            'leak_id' => $this->leak_id,
            'target_id' => $this->target_id,
            'alert_type' => $this->alert_type,
            'alert_method' => $this->alert_method,
            'status' => $this->status,
            'sent_at' => $this->sent_at?->toISOString(),
            'delivered_at' => $this->delivered_at?->toISOString(),
            'failed_at' => $this->failed_at?->toISOString(),
            'error_message' => $this->error_message,
            'created_at' => $this->created_at->toISOString(),
            'links' => [
                'self' => route('api.v1.alerts.show', $this->id),
                'leak' => route('api.v1.leaks.show', $this->leak_id),
                'target' => route('api.v1.targets.show', $this->target_id),
            ],
        ];
    }
}