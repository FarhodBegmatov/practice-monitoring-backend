<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function getAllByOrganization(int $orgId, ?string $role, ?int $supervisorId = null, ?int $departmentId = null): Collection
    {
        return User::where('organization_id', $orgId)
            ->when($role, fn($q) => $q->where('role', $role))
            ->when($supervisorId && $role === 'student', function($q) use ($supervisorId) {
                $q->whereHas('group', function($q) use ($supervisorId) {
                    $q->where('supervisor_id', $supervisorId);
                });
            })
            ->when($departmentId && $role === 'supervisor', function($q) use ($departmentId) {
                $q->whereHas('supervisedGroups', function($q) use ($departmentId) {
                    $q->where('department_id', $departmentId);
                });
            })
            ->get();
    }

    public function findByIdAndOrg(int $id, int $orgId): User
    {
        return User::where('organization_id', $orgId)->findOrFail($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): bool
    {
        return $user->update($data);
    }

    public function delete(User $user): bool
    {
        return $user->delete();
    }
}