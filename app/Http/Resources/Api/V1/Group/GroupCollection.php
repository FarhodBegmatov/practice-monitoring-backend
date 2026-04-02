<?php

namespace App\Http\Resources\Api\V1\Group;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class GroupCollection extends ResourceCollection
{
    /**
     * To'plamni (Collection) massivga aylantirish
     */
    public function toArray(Request $request): array
    {
        return [
            // Har bir elementni GroupResource orqali o'tkazamiz (DRY!)
            'groups' => $this->collection,

            // Qo'shimcha statistika yoki meta ma'lumotlar
            'meta' => [
                'total_groups' => $this->collection->count(),
                'organization' => $request->user()->organization->name ?? 'Noma’lum',
                'server_time' => now()->toDateTimeString(),
            ],
        ];
    }
}