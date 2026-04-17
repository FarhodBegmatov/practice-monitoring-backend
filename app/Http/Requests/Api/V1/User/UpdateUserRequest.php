<?php

namespace App\Http\Requests\Api\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = Auth::user();

        return $user && in_array($user->role, ['admin', 'supervisor']);
    }

    public function rules(): array
    {
        // Route ichidagi ID ni olish (groups/{id} kabi)
        $userId = $this->route('user');

        return [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $userId,
            'password' => 'sometimes|nullable|string|min:8',
            'role' => 'sometimes|in:supervisor,student,officer,auditor',
            'phone' => 'nullable|string|max:20',
            'group_id' => 'nullable|exists:groups,id',
            'face_descriptor' => 'nullable|string',
        ];
    }
}