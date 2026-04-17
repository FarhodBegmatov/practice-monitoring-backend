<?php

namespace App\Http\Requests\Api\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreUserRequest extends FormRequest
{
    /**
     * Faqat adminlar foydalanuvchi qo'sha olishini tekshiramiz
     */
    public function authorize(): bool
    {
        return in_array(Auth::user()->role, ['admin', 'supervisor']);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:supervisor,student,officer,auditor',
            'phone' => 'required|string|max:20',

            'group_id' => [
                'nullable',
                'required_if:role,student',
                'exists:groups,id',
                // Xavfsizlik: Guruh aynan shu adminning tashkilotiga tegishli bo'lishi shart
                function ($attribute, $value, $fail) {
                    $exists = \DB::table('groups')
                        ->where('id', $value)
                        ->where('organization_id', Auth::user()->organization_id)
                        ->exists();
                    if (!$exists) {
                        $fail('Tanlangan guruh sizning tashkilotingizga tegishli emas.');
                    }
                },
            ],
            'face_descriptor' => 'nullable|string',
        ];
    }
}