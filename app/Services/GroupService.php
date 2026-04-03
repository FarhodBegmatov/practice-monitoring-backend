<?php

namespace App\Services;

use App\Repositories\Interfaces\GroupRepositoryInterface;
use App\Models\Group;
use Exception;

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

        // Senior Tip: Bu yerda koordinatalar validatsiyasini tekshirish mumkin
        if (!isset($data['lat']) || !isset($data['lng'])) {
            throw new Exception(__('messages.group_not_found'), 422);
        }

        return $this->groupRepository->create($data);
    }

    public function updateGroup(int $id, array $data, int $orgId): Group
    {
        $group = $this->groupRepository->findByIdAndOrg($id, $orgId);

        if (!$group) {
            throw new Exception(__('messages.not_found'), 404);
        }

        $this->groupRepository->update($group, $data);
        return $group;
    }

    public function deleteGroup(int $id, int $orgId): bool
    {
        $group = $this->groupRepository->findByIdAndOrg($id, $orgId);

        if (!$group) {
            throw new Exception(__('messages.not_found'), 404);
        }

        // Agar guruhda talabalar bo'lsa o'chirmaslik mantiqi (ixtiyoriy)
        if ($group->users()->exists()) {
            throw new Exception(__('messages.error'), 400);
        }

        return $this->groupRepository->delete($group);
    }
}