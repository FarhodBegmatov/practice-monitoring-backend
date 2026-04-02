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
            'role' => [
                'slug' => $this->role,
                'label' => ucfirst($this->role), // Masalan: "Student"
            ],
            'organization' => [
                'id' => $this->organization_id,
                'name' => $this->organization->name ?? null,
            ],
            // Agar foydalanuvchi talaba bo'lsa, uning guruhi haqida ma'lumot (keyinroq qo'shamiz)
            'group' => $this->when($this->role === 'student', function () {
                return $this->group_id ? [
                    'id' => $this->group_id,
                    'name' => $this->group->name ?? null,
                ] : null;
            }),
            'joined_at' => $this->created_at->format('d.m.Y'),
        ];
    }
}