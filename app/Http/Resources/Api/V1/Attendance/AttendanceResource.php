<?php

namespace App\Http\Resources\Api\V1\Attendance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student' => $this->student->name ?? 'Noma’lum',
            'status' => $this->status,
            'distance' => ($this->distance ?? 0) . " metr",
            'date' => $this->date,
            'time' => $this->created_at ? $this->created_at->format('H:i') : '--:--',
            'check_in' => $this->check_in ? \Carbon\Carbon::parse($this->check_in)->format('H:i') : null,
            'check_out' => $this->check_out ? \Carbon\Carbon::parse($this->check_out)->format('H:i') : null,
            'coordinates' => [
                'lat' => (float) ($this->lat ?? 0),
                'lng' => (float) ($this->lng ?? 0),
            ]
        ];
    }
}