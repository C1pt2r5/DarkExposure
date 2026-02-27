<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeakAttachmentResource extends JsonResource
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
            'filename' => $this->filename,
            'original_filename' => $this->original_filename,
            'file_size' => $this->file_size,
            'file_type' => $this->file_type,
            'download_url' => $this->download_url,
            'is_encrypted' => $this->is_encrypted,
            'encryption_method' => $this->encryption_method,
            'created_at' => $this->created_at->toISOString(),
            'links' => [
                'self' => route('api.v1.leaks.attachments.show', [$this->leak_id, $this->id]),
                'download' => route('api.v1.leaks.attachments.download', [$this->leak_id, $this->id]),
            ],
        ];
    }
}