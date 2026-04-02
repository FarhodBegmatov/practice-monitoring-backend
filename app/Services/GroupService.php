<?php

namespace App\Services;

use App\Repositories\Interfaces\GroupRepositoryInterface;
use App\Models\Group;

class GroupService
{
    public function __construct(
        protected GroupRepositoryInterface $groupRepository
    ) {
    }

    public function getOrganizationGroups(int $orgId)
    {
        return $this->groupRepository->getAllByOrganization($orgId);
    }

    public function createGroup(array $data, int $orgId): Group
    {
        $data['organization_id'] = $orgId;
        // Bu yerda qo'shimcha mantiq bo'lishi mumkin (masalan: koordinatalarni tekshirish)
        return $this->groupRepository->create($data);
    }

    public function updateGroup(int $id, array $data, int $orgId): Group
    {
        $group = $this->groupRepository->findByIdAndOrg($id, $orgId);
        $this->groupRepository->update($group, $data);
        return $group;
    }

    public function deleteGroup(int $id, int $orgId): bool
    {
        $group = $this->groupRepository->findByIdAndOrg($id, $orgId);
        return $this->groupRepository->delete($group);
    }
}