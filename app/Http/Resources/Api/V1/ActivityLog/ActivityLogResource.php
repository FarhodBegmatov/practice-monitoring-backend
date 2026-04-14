<?php

namespace App\Http\Resources\Api\V1\ActivityLog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ActivityLogResource extends JsonResource
{
    /**
     * Resursni massivga aylantirish
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_id' => $this->attendance_id,
            'description' => $this->description,
            'file_url' => $this->image_path ? Storage::url($this->image_path) : null,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
