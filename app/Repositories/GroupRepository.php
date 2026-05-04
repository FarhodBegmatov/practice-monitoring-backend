<?php

namespace App\Repositories;

use App\Models\Group;
use App\Repositories\Interfaces\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class GroupRepository implements GroupRepositoryInterface
{
    public function getAllByOrganization(int $orgId, ?int $supervisorId = null): Collection
    {
        $query = Group::where('organization_id', $orgId)
            ->with('supervisor:id,name')
            ->withCount('students');

        if ($supervisorId) {
            $query->where('supervisor_id', $supervisorId);
        }

        $groups = $query->get();
        $today = now()->toDateString();

        foreach ($groups as $group) {
            $presentToday = \App\Models\Attendance::whereDate('date', $today)
                ->where('group_id', $group->id)
                ->where('status', 'present')
                ->count();
            
            $group->attendance_percentage = $group->students_count > 0 
                ? round(($presentToday / $group->students_count) * 100, 1) 
                : 0;
        }

        return $groups;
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