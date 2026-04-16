<?php

namespace App\Http\Resources\Api\V1\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,

            // Relation orqali guruh ma'lumotlarini chiqaramiz
            'group' => $this->when($this->role === 'student' && $this->group_id, function () {
                return [
                    'id' => $this->group_id,
                    'name' => $this->group->name ?? null,
                    'lat' => $this->group->lat ?? null,
                    'lng' => $this->group->lng ?? null,
                    'radius' => $this->group->radius ?? 500,
                ];
            }),

            'face_descriptor' => $this->face_descriptor,
            'joined_at' => $this->created_at->format('d.m.Y'),
        ];
    }
}