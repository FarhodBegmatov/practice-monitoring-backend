<?php

namespace App\Http\Resources\Api\V1\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class UserCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'users' => $this->collection,
            'meta' => [
                'count' => $this->collection->count(),
                'role_filter' => $request->query('role', 'all'),
                'organization' => $request->user()->organization->name ?? null,
            ],
        ];
    }
}