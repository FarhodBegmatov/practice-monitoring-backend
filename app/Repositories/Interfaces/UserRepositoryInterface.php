<?php

namespace App\Repositories\Interfaces;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function getAllByOrganization(int $orgId, ?string $role, ?int $supervisorId = null, ?int $departmentId = null): Collection;
    public function findByIdAndOrg(int $id, int $orgId): User;
    public function create(array $data): User;
    public function update(User $user, array $data): bool;
    public function delete(User $user): bool;
}