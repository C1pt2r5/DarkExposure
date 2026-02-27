<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeakSnapshotResource extends JsonResource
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
            'image_url' => $this->image_url,
            'thumbnail_url' => $this->thumbnail_url,
            'width' => $this->width,
            'height' => $this->height,
            'file_size' => $this->file_size,
            'file_type' => $this->file_type,
            'created_at' => $this->created_at->toISOString(),
            'links' => [
                'self' => route('api.v1.leaks.snapshots.show', [$this->leak_id, $this->id]),
                'download' => route('api.v1.leaks.snapshots.download', [$this->leak_id, $this->id]),
            ],
        ];
    }
}