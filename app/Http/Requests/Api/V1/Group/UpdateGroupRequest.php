<?php

namespace App\Http\Requests\Api\V1\Group;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Faqat admin yoki guruhga biriktirilgan supervisor tahrirlay olishi mumkin (ixtiyoriy mantiq)
        return Auth::user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'supervisor_id' => [
                'sometimes',
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    $exists = \DB::table('users')
                        ->where('id', $value)
                        ->where('organization_id', Auth::user()->organization_id)
                        ->exists();
                    if (!$exists) {
                        $fail('Tanlangan mas’ul xodim ushbu tashkilotga tegishli emas.');
                    }
                },
            ],
            'lat' => 'sometimes|required|numeric|between:-90,90',
            'lng' => 'sometimes|required|numeric|between:-180,180',
            'radius' => 'sometimes|required|integer|min:10|max:1000',
            'total_days' => 'sometimes|required|integer|min:1|max:365',
        ];
    }
}