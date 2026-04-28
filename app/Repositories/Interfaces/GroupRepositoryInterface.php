<?php

namespace App\Repositories\Interfaces;

use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;

interface GroupRepositoryInterface
{
    public function getAllByOrganization(int $orgId, ?int $supervisorId = null): Collection;
    public function findByIdAndOrg(int $id, int $orgId): Group;
    public function create(array $data): Group;
    public function update(Group $group, array $data): bool;
    public function delete(Group $group): bool;
}