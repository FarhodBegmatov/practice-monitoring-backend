<?php

namespace App\Http\Resources\Api\V1\Group;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    /**
     * Model ma'lumotlarini JSON formatiga o'girish
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'faculty_id' => $this->faculty_id,
            'department_id' => $this->department_id,
            'faculty' => [
                'id' => $this->faculty->id ?? null,
                'name' => $this->faculty->name ?? null,
            ],
            'department' => [
                'id' => $this->department->id ?? null,
                'name' => $this->department->name ?? null,
            ],
            'organization' => $this->organization->name ?? null, // Faqat nomi
            'supervisor' => [
                'id' => $this->supervisor->id ?? null,
                'name' => $this->supervisor->name ?? 'Tayinlanmagan',
            ],
            'location' => [
                'latitude' => (float) $this->lat,
                'longitude' => (float) $this->lng,
                'radius' => (int) $this->radius,
            ],
            'total_days' => (int) $this->total_days,
            'start_date' => $this->start_date ? date('Y-m-d', strtotime($this->start_date)) : null,
            'end_date' => $this->end_date ? date('Y-m-d', strtotime($this->end_date)) : null,
            'start_time' => $this->start_time ? date('H:i', strtotime($this->start_time)) : null,
            'end_time' => $this->end_time ? date('H:i', strtotime($this->end_time)) : null,
            'students_count' => (int) ($this->students_count ?? 0),
            'attendance_percentage' => (float) ($this->attendance_percentage ?? 0),
            'created_date' => $this->created_at->format('d.m.Y H:i'),
        ];
    }
}