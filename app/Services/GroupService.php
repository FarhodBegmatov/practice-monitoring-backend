<?php

namespace App\Services;

use App\Repositories\Interfaces\GroupRepositoryInterface;
use App\Models\Group;
use Illuminate\Support\Facades\Auth;
use Exception;

class GroupService
{
    public function __construct(
        protected GroupRepositoryInterface $groupRepository
    ) {
    }

    public function getOrganizationGroups(int $orgId, ?int $supervisorId = null)
    {
        return $this->groupRepository->getAllByOrganization($orgId, $supervisorId);
    }

    public function createGroup(array $data, int $orgId): Group
    {
        $data['organization_id'] = $orgId;
        
        // Agar foydalanuvchi supervisor bo'lsa, uni avtomatik guruhga mas'ul qilamiz
        if (Auth::user()->role === 'supervisor') {
            $data['supervisor_id'] = Auth::id();
        }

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

        // Agar foydalanuvchi supervisor bo'lsa, supervisor_id ni o'zgartirishiga yo'l qo'ymaymiz
        if (Auth::user()->role === 'supervisor') {
            $data['supervisor_id'] = Auth::id();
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