<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeakResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fields = $request->input('fields.leaks', null);
        $include = $request->input('include', []);

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'content_preview' => $this->content_preview,
            'source_forum' => $this->source_forum,
            'source_url' => $this->source_url,
            'author_username' => $this->author_username,
            'risk_score' => $this->risk_score,
            'risk_level' => $this->risk_level,
            'status' => $this->status,
            'discovered_at' => $this->discovered_at->toISOString(),
            'posted_at' => $this->posted_at?->toISOString(),
            'ai_summary' => $this->ai_summary,
            'extracted_data' => $this->extracted_data,
            'view_count' => $this->view_count,
            'is_compromised' => $this->is_compromised,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];

        // Apply sparse fieldsets if specified
        if ($fields) {
            $allowedFields = explode(',', $fields);
            $data = array_intersect_key($data, array_flip($allowedFields));
        }

        // Add relationships
        $relationships = [];

        if (in_array('target', $include)) {
            $relationships['target'] = new TargetResource($this->whenLoaded('target'));
        }

        if (in_array('snapshots', $include)) {
            $relationships['snapshots'] = LeakSnapshotResource::collection($this->whenLoaded('snapshots'));
        }

        if (in_array('attachments', $include)) {
            $relationships['attachments'] = LeakAttachmentResource::collection($this->whenLoaded('attachments'));
        }

        if (in_array('alert_logs', $include)) {
            $relationships['alert_logs'] = AlertLogResource::collection($this->whenLoaded('alert_logs'));
        }

        // Add HATEOAS links
        $links = [
            'self' => route('api.v1.leaks.show', $this->id),
            'target' => $this->target ? route('api.v1.targets.show', $this->target->id) : null,
            'evidence' => route('api.v1.leaks.evidence', $this->id),
            'related' => [
                'comments' => route('api.v1.leaks.comments', $this->id),
                'similar' => route('api.v1.leaks.similar', $this->id),
            ],
        ];

        return array_merge(
            $data,
            $relationships ? ['relationships' => $relationships] : [],
            ['links' => $links]
        );
    }
}