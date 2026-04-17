<?php

namespace App\Repositories;

use App\Models\Group;
use App\Repositories\Interfaces\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class GroupRepository implements GroupRepositoryInterface
{
    public function getAllByOrganization(int $orgId): Collection
    {
        $query = Group::where('organization_id', $orgId)
            ->with('supervisor:id,name');

        if (auth()->check() && auth()->user()->role === 'supervisor') {
            $query->where('supervisor_id', auth()->id());
        }

        return $query->get();
    }

    public function findByIdAndOrg(int $id, int $orgId): Group
    {
        return Group::where('organization_id', $orgId)->findOrFail($id);
    }

    public function create(array $data): Group
    {
        return Group::create($data);
    }

    public function update(Group $group, array $data): bool
    {
        return $group->update($data);
    }

    public function delete(Group $group): bool
    {
        return $group->delete();
    }
}