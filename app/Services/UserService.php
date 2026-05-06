<?php

namespace App\Services;

use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Exception;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {
    }

    public function getOrganizationUsers(int $orgId, ?string $role, ?int $supervisorId = null, ?int $departmentId = null)
    {
        return $this->userRepository->getAllByOrganization($orgId, $role, $supervisorId, $departmentId);
    }

    public function createUser(array $data, int $orgId): User
    {
        $data['organization_id'] = $orgId;
        $data['password'] = Hash::make($data['password']);

        if (($data['role'] ?? null) !== 'student') {
            $data['group_id'] = null;
        }

        return $this->userRepository->create($data);
    }

    public function updateUser(int $id, array $data, int $orgId): User
    {
        $user = $this->userRepository->findByIdAndOrg($id, $orgId);

        if (!$user) {
            throw new Exception(__('messages.not_found'), 404);
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $this->userRepository->update($user, $data);
        return $user;
    }

    public function deleteUser(int $id, int $currentUserId, int $orgId): bool
    {
        $user = $this->userRepository->findByIdAndOrg($id, $orgId);

        if (!$user) {
            throw new Exception(__('messages.not_found'), 404);
        }

        if ($user->id === $currentUserId) {
            // "Ushbu amalni bajarish uchun ruxsatingiz yo‘q." (yoki maxsus kalit qo'shish mumkin)
            throw new Exception(__('messages.unauthorized'), 403);
        }

        return $this->userRepository->delete($user);
    }
}