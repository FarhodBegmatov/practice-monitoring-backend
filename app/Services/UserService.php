<?php

namespace App\Services;

use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {
    }

    public function getOrganizationUsers(int $orgId, ?string $role)
    {
        return $this->userRepository->getAllByOrganization($orgId, $role);
    }

    public function createUser(array $data, int $orgId): User
    {
        $data['organization_id'] = $orgId;
        $data['password'] = Hash::make($data['password']);

        if ($data['role'] !== 'student') {
            $data['group_id'] = null;
        }

        return $this->userRepository->create($data);
    }

    public function updateUser(int $id, array $data, int $orgId): User
    {
        $user = $this->userRepository->findByIdAndOrg($id, $orgId);

        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $this->userRepository->update($user, $data);
        return $user;
    }

    public function deleteUser(int $id, int $currentUserId, int $orgId): bool
    {
        $user = $this->userRepository->findByIdAndOrg($id, $orgId);

        if ($user->id === $currentUserId) {
            throw new \Exception("O'z profilingizni o'chira olmaysiz", 403);
        }

        return $this->userRepository->delete($user);
    }
}